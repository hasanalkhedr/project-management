<?php

namespace App\Filament\Resources\SupplierResource\Pages;

use App\Filament\Resources\SupplierResource;
use App\Models\ExpenseMaterial;
use App\Models\Supplier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierMaterialsReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = SupplierResource::class;
    protected static string $view = 'filament.resources.supplier-resource.pages.supplier-materials-report';

    public Supplier $record;
    public array $data = [];

    public function getBreadcrumb(): ?string
    {
        return 'تقرير المواد';
    }

    public function getHeading(): string
    {
        return 'تقرير المواد المورّدة - ' . $this->record->name;
    }

    public function mount(Supplier $record): void
    {
        $this->record = $record;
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
                ->where('supplier_id', $this->record->id)
                ->where('is_purchase_invoice', true)
                ->when($this->data['start_date'] ?? null, fn($q2, $date) => $q2->where('date', '>=', $date))
                ->when($this->data['end_date'] ?? null, fn($q2, $date) => $q2->where('date', '<=', $date))
            )
            ->with(['material.category', 'expense.project', 'expense.currency'])
            ->orderBy('created_at', 'desc');
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('expense.date')
                ->label('التاريخ')
                ->date('d/m/Y')
                ->sortable(),
            Tables\Columns\TextColumn::make('expense.invoice_number')
                ->label('رقم الفاتورة')
                ->default('-')
                ->toggleable(),
            Tables\Columns\TextColumn::make('expense.project.name')
                ->label('المشروع')
                ->default('-')
                ->sortable(),
            Tables\Columns\TextColumn::make('material.code')
                ->label('الكود')
                ->searchable()
                ->toggleable(),
            Tables\Columns\TextColumn::make('material.name_ar')
                ->label('المادة')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('material.category.name_ar')
                ->label('التصنيف')
                ->default('-')
                ->toggleable(),
            Tables\Columns\TextColumn::make('quantity')
                ->label('الكمية')
                ->numeric(decimalPlaces: 2)
                ->sortable(),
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
            'invoices_count' => $materials->pluck('expense_id')->unique()->count(),
        ];
    }

    public function exportToPdf(): StreamedResponse
    {
        $filename = "تقرير المواد المورّدة - {$this->record->name} - " . now()->format('Y-m-d') . '.pdf';

        return new StreamedResponse(function () {
            $materials = $this->getTableQuery()->get();
            $summary = $this->getSummary();

            $data = [
                'supplier' => $this->record,
                'materials' => $materials,
                'summary' => $summary,
                'start_date' => $this->data['start_date'] ?? null,
                'end_date' => $this->data['end_date'] ?? null,
                'report_date' => now()->translatedFormat('j F Y'),
                'logo' => 'file://' . public_path('images/alr-logo-reports.png'),
                'stamp' => 'file://' . public_path('images/stamp.png'),
                'company_name' => 'file://' . public_path('images/name.png'),
            ];

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'direction' => 'rtl',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'fontDir' => [
                    base_path('vendor/mpdf/mpdf/ttfonts'),
                    storage_path('fonts'),
                ],
                'fontdata' => [
                    'almarai' => [
                        'R' => 'Almarai-Regular.ttf',
                        'B' => 'Almarai-ExtraBold.ttf',
                        'useOTL' => 0xFF,
                        'useKashida' => 75,
                    ]
                ],
                'default_font' => 'almarai',
                'margin_top' => 5,
                'margin_bottom' => 40,
                'margin_left' => 10,
                'margin_right' => 10,
                'tempDir' => storage_path('app/mpdf/tmp'),
                'allow_output_buffering' => true,
            ]);

            $footerContent = '<div style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%; margin: 0; padding: 0;">
                    <img src="file://' . public_path('images/new-footer.png') . '" style="width: 100%; height: auto; display: block; margin: 0; padding: 0;" />
                </div>';

            $mpdf->SetHTMLFooter($footerContent);

            $html = view('filament.resources.supplier-resource.pages.supplier-materials-report-pdf', $data)->render();
            $mpdf->WriteHTML($html);
            $mpdf->Output('', 'I');
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
