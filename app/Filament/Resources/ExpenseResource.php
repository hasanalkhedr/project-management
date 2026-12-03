<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpenseResource\Pages;
use App\Filament\Resources\ExpenseResource\RelationManagers;
use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $navigationIcon = 'heroicon-s-arrow-trending-down';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationGroup = 'إدارة المشاريع';
    public static function getModelLabel(): string
    {
        return __('Expense');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Expenses');
    }

    public static function getNavigationLabel(): string
    {
        return __('Expenses');
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->when(
                request()->has('project_id'),
                fn($query) => $query->where('project_id', request('project_id'))
            );
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('project_id')
                    ->default(request('project_id'))
                    ->translateLabel(),
                Forms\Components\Select::make('project_id')
                    ->relationship('project', 'name')
                    ->required()->translateLabel(),
                Forms\Components\Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->required()->translateLabel(),
                Forms\Components\TextInput::make('amount')
                    ->required()
                    ->numeric()->translateLabel(),
                Forms\Components\TextInput::make('description')
                    ->required()
                    ->maxLength(255)->translateLabel(),
                Forms\Components\DatePicker::make('date')
                    ->required()->translateLabel(),
                Forms\Components\TextInput::make('invoice_number')
                    ->maxLength(255)->translateLabel(),
                Forms\Components\Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->label('Supplier'),
                Forms\Components\TextInput::make('category')
                    ->maxLength(255)->translateLabel(),
                Forms\Components\Toggle::make('is_purchase_invoice')
                    ->label('فاتورة شراء مواد؟')
                    ->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('amount', 0))
                    ->helperText('فعّل هذا الخيار لإضافة مواد للفاتورة'),
                Repeater::make('materials')
                    ->label('المواد')
                    ->relationship()
                    ->columnSpanFull()
                    ->schema([
                        Forms\Components\Select::make('material_id')
                            ->label('المادة')
                            ->relationship('material', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                if ($state) {
                                    $material = \App\Models\Material::find($state);
                                    if ($material) {
                                        $set('unit', $material->unit);
                                        $set('unit_price', $material->reference_price ?? 0);
                                        $quantity = $get('quantity') ?? 1;
                                        $set('total_price', $quantity * $material->reference_price ?? 0);
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('quantity')
                            ->label('الكمية')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.01)
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $unitPrice = $get('unit_price') ?? 0;
                                $set('total_price', $state * $unitPrice);
                            }),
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
                            ->live(),
                        Forms\Components\TextInput::make('unit_price')
                            ->label('سعر الوحدة')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $quantity = $get('quantity') ?? 1;
                                $set('total_price', $quantity * $state);
                            }),
                        Forms\Components\TextInput::make('total_price')
                            ->label('الإجمالي')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(5)
                    ->visible(fn (Get $get) => $get('is_purchase_invoice'))
                    ->collapsible()
                    ->collapsed()
                    ->itemLabel(fn (array $state): ?string => $state['material_id'] ? \App\Models\Material::find($state['material_id'])?->name_ar : null)
                    ->defaultItems(1)
                    ->addActionLabel('إضافة مادة')
                    ->reorderable(false)
                    ->afterStateUpdated(function ($state, Set $set) {
                        if (is_array($state)) {
                            $total = collect($state)->sum('total_price');
                            $set('amount', $total);
                        }
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('project.name')
                    ->sortable()->translateLabel(),
                Tables\Columns\TextColumn::make('currency.code')
                    ->sortable()->translateLabel(),
                Tables\Columns\TextColumn::make('amount')
                    ->numeric()
                    ->sortable()->translateLabel(),
                Tables\Columns\TextColumn::make('description')
                    ->searchable()->translateLabel(),
                Tables\Columns\TextColumn::make('date')
                    ->date()->translateLabel()
                    ->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->searchable()
                    ->sortable()
                    ->label('Supplier')
                    ->translateLabel(),
                Tables\Columns\BadgeColumn::make('is_purchase_invoice')
                    ->label('النوع')
                    ->colors([
                        'success' => true,
                        'gray' => false,
                    ])
                    ->formatStateUsing(fn (bool $state): string => $state ? 'فاتورة مواد' : 'نفقة عادية')
                    ->sortable(),
                Tables\Columns\TextColumn::make('materials_count')
                    ->label('عدد المواد')
                    ->counts('materials')
                    ->badge()
                    ->color('primary')
                    ->visible(fn ($record) => $record?->is_purchase_invoice),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('project')->translateLabel()
                    ->relationship('project', 'name'),
                Tables\Filters\SelectFilter::make('currency')->translateLabel()
                    ->relationship('currency', 'name'),
                Tables\Filters\SelectFilter::make('materials')
                    ->label('المادة')
                    ->relationship('materials.material', 'name_ar')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('is_purchase_invoice')
                    ->label('نوع النفقة')
                    ->options([
                        '1' => 'فاتورة شراء مواد',
                        '0' => 'نفقة عادية',
                    ])
                    ->query(fn (Builder $query, array $data): Builder =>
                        $query->when(
                            $data['value'] !== null && $data['value'] !== '',
                            fn ($q) => $q->where('is_purchase_invoice', $data['value'])
                        )
                    ),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
