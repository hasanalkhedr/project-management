<?php

namespace App\Filament\Resources\ExpenseResource\RelationManagers;

use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $recordTitleAttribute = 'material_id';

    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->is_purchase_invoice === true || $ownerRecord->is_purchase_invoice === 1;
    }

    public function form(Form $form): Form
    {
        return $form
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
                Forms\Components\TextInput::make('unit')
                    ->label('الوحدة')
                    ->required()
                    ->maxLength(255),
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
                    ->dehydrated()
                    ->afterStateUpdated(function ($state) {
                        $this->updateExpenseAmount();
                    }),
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('material.name_ar')
            ->columns([
                Tables\Columns\TextColumn::make('material.name_ar')
                    ->label('المادة')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.code')
                    ->label('الكود')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('الكمية')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('unit')
                    ->label('الوحدة')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('سعر الوحدة')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_price')
                    ->label('الإجمالي')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(30)
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(function () {
                        $this->updateExpenseAmount();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(function () {
                        $this->updateExpenseAmount();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->after(function () {
                        $this->updateExpenseAmount();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(function () {
                            $this->updateExpenseAmount();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function updateExpenseAmount(): void
    {
        $expense = $this->getOwnerRecord();
        if (!$expense->is_purchase_invoice) {
            return;
        }

        $total = $expense->materials()->sum('total_price');
        $expense->update(['amount' => $total]);
    }
}
