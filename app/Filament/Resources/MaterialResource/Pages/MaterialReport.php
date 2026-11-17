<?php

namespace App\Filament\Resources\MaterialResource\Pages;

use App\Filament\Resources\MaterialResource;
use App\Models\ExpenseMaterial;
use App\Models\Material;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;

class MaterialReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = MaterialResource::class;
    protected static string $view = 'filament.resources.material-resource.pages.material-report';

    public array $data = [];
    public ?Material $material = null;

    public function getBreadcrumb(): ?string
    {
        return 'تقرير المادة';
    }

    public function getHeading(): string
    {
        return $this->material ? "تقرير: {$this->material->name_ar}" : 'تقرير المواد';
    }

    public function mount(?Material $record = null, ?int $material_id = null): void
    {
        $this->material = $record ?? Material::find($material_id);
        $this->form->fill([
            'start_date' => now()->subYear(),
            'end_date' => now(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('start_date')
                    ->label('من تاريخ')
                    ->required(),
                DatePicker::make('end_date')
                    ->label('إلى تاريخ')
                    ->required(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    protected function getTableQuery()
    {
        return ExpenseMaterial::query()
            ->whereHas('expense', fn($q) => $q
                ->when($this->data['start_date'] ?? null, fn($q2, $date) => $q2->where('date', '>=', $date))
                ->when($this->data['end_date'] ?? null, fn($q2, $date) => $q2->where('date', '<=', $date))
            )
            ->when($this->material, fn($q) => $q->where('material_id', $this->material->id))
            ->with(['material', 'expense.project', 'expense.currency'])
            ->orderBy('created_at', 'desc');
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('material.name_ar')
                ->label('المادة')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('expense.project.name')
                ->label('المشروع')
                ->sortable()
                ->toggleable(),
            Tables\Columns\TextColumn::make('expense.date')
                ->label('التاريخ')
                ->date('d/m/Y')
                ->sortable(),
            Tables\Columns\TextColumn::make('quantity')
                ->label('الكمية')
                ->numeric(decimalPlaces: 2)
                ->sortable(),
            Tables\Columns\TextColumn::make('unit')
                ->label('الوحدة')
                ->sortable(),
            Tables\Columns\TextColumn::make('unit_price')
                ->label('سعر الوحدة')
                ->numeric(decimalPlaces: 2)
                ->sortable(),
            Tables\Columns\TextColumn::make('total_price')
                ->label('الإجمالي')
                ->numeric(decimalPlaces: 2)
                ->sortable()
                ->weight('bold'),
            Tables\Columns\TextColumn::make('expense.currency.code')
                ->label('العملة')
                ->sortable()
                ->toggleable(),
        ];
    }

    public function getSummary(): array
    {
        $materials = $this->getTableQuery()->get();
        return [
            'total_quantity' => $materials->sum('quantity'),
            'total_amount' => $materials->sum('total_price'),
            'materials_count' => $materials->pluck('material_id')->unique()->count(),
        ];
    }
}
