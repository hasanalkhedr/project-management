<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialResource\Pages;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationLabel = 'المواد';

    protected static ?string $modelLabel = 'مادة';

    protected static ?string $pluralModelLabel = 'المواد';

    protected static ?string $navigationGroup = 'إدارة المواد';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات المادة')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('الكود')
                            ->required()
                            ->maxLength(255)
                            ->unique()
                            ->helperText('رمز تعريفي فريد للمادة'),
                        Forms\Components\TextInput::make('name_ar')
                            ->label('الاسم (عربي)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_en')
                            ->label('الاسم (إنكليزي)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('material_category_id')
                            ->label('التصنيف')
                            ->relationship('category', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('unit')
                            ->label('الوحدة')
                            ->options([
                                'piece' => 'قطعة',
                                'meter' => 'متر',
                                'square_meter' => 'متر مربع',
                                'cubic_meter' => 'متر مكعب',
                                'ton' => 'طن',
                                'kg' => 'كيلوغرام',
                                'bag' => 'كيس',
                                'liter' => 'لتر',
                                'box' => 'صندوق',
                                'roll' => 'لفة',
                                'set' => 'مجموعة',
                            ])
                            ->required()
                            ->default('piece'),
                        Forms\Components\TextInput::make('reference_price')
                            ->label('السعر المرجعي')
                            ->numeric()
                            ->step(0.01)
                            ->helperText('للمقارنة فقط - لا يؤثر على الفواتير')
                            ->nullable(),
                        Forms\Components\Textarea::make('description')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('نشط')
                            ->default(true),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('الكود')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_ar')
                    ->label('الاسم (عربي)')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_en')
                    ->label('الاسم (إنكليزي)')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('category.name_ar')
                    ->label('التصنيف')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('unit')
                    ->label('الوحدة')
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'piece' => 'قطعة',
                        'meter' => 'متر',
                        'square_meter' => 'متر مربع',
                        'cubic_meter' => 'متر مكعب',
                        'ton' => 'طن',
                        'kg' => 'كيلوغرام',
                        'bag' => 'كيس',
                        'liter' => 'لتر',
                        'box' => 'صندوق',
                        'roll' => 'لفة',
                        'set' => 'مجموعة',
                        default => $state,
                    })
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('reference_price')
                    ->label('السعر المرجعي')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('التصنيف')
                    ->relationship('category', 'name_ar')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('unit')
                    ->label('الوحدة')
                    ->options([
                        'piece' => 'قطعة',
                        'meter' => 'متر',
                        'square_meter' => 'متر مربع',
                        'cubic_meter' => 'متر مكعب',
                        'ton' => 'طن',
                        'kg' => 'كيلوغرام',
                        'bag' => 'كيس',
                        'liter' => 'لتر',
                        'box' => 'صندوق',
                        'roll' => 'لفة',
                        'set' => 'مجموعة',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('الحالة')
                    ->placeholder('الكل')
                    ->trueLabel('نشط')
                    ->falseLabel('غير نشط'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('material_report')
                    ->label('تقرير')
                    ->icon('heroicon-o-document-chart-bar')
                    ->url(fn ($record) => Pages\MaterialReport::getUrl(['material_id' => $record->id])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
            'material_report' => Pages\MaterialReport::route('/{material_id}/report'),
        ];
    }
}
