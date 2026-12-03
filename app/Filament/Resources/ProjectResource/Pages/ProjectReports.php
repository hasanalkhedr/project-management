<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Project;
use DB;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectReports extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = ProjectResource::class;
    protected static string $view = 'filament.resources.project-resource.pages.project-reports';

    public Project $record;
    public array $data = [];
    public function getBreadcrumb(): ?string
    {
        return __('Project Report');
    }
    public function getHeading(): string
    {
        return __('Project Report');
    }
    public function mount(Project $record): void
    {
        $this->record = $record;
        $this->form->fill([
            'start_date' => now()->subYears(5),
            'end_date' => now()->addYears(5),
            'currency_id' => 'all',
            'report_type' => 'both',
        ]);
    }
    public function form(Form $form): Form
    {
        $currencyOptions = \App\Models\Currency::query()
            ->whereIn('id', function ($query) {
                $query->select('currency_id')
                    ->from('expenses')
                    ->whereNull('deleted_at')
                    ->where('project_id', $this->record->id);
            })
            ->orWhereIn('id', function ($query) {
                $query->select('currency_id')
                    ->from('payments')
                    ->whereNull('deleted_at')
                    ->where('project_id', $this->record->id);
            })
            ->pluck('name', 'id')
            ->prepend(__('All Currencies'), 'all');

        $materialOptions = \App\Models\Material::query()
            ->whereHas('expenseMaterials.expense', fn($q) => $q->where('project_id', $this->record->id))
            ->pluck('name_ar', 'id')
            ->prepend(__('All Materials'), 'all');

        return $form
            ->schema([
                Select::make('currency_id')
                    ->label(__('Select Currency'))
                    ->options($currencyOptions)
                    ->required()
                    ->default('all'),
                Select::make('material_id')
                    ->label('المادة')
                    ->options($materialOptions)
                    ->default('all'),
                Select::make('report_type')
                    ->label(__('Report Type'))
                    ->options([
                        'both' => __('Both Payments and Expenses'),
                        'payments' => __('Payments Only'),
                        'expenses' => __('Expenses Only'),
                    ])
                    ->required()
                    ->default('both'),
                DatePicker::make('start_date')
                    ->label(__('From Date'))
                    ->required(),
                DatePicker::make('end_date')
                    ->label(__('To Date'))
                    ->required(),
            ])
            ->columns(3)
            ->statePath('data');
    }
    protected function getTableQuery()
    {
        $expenses = Expense::query()
            ->where('project_id', $this->record->id)
            ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
            ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
            ->when(
                ($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all',
                fn($q) => $q->where('currency_id', $this->data['currency_id'])
            )
            ->when(
                ($this->data['material_id'] ?? null) && $this->data['material_id'] !== 'all',
                fn($q) => $q->whereHas('materials', fn($mq) => $mq->where('material_id', $this->data['material_id']))
            )
            ->when(
                ($this->data['report_type'] ?? 'both') === 'payments',
                fn($q) => $q->whereRaw('1 = 0') // Exclude expenses if only payments selected
            )
            ->leftJoin('suppliers', 'expenses.supplier_id', '=', 'suppliers.id')
            ->selectRaw("expenses.id, expenses.date, expenses.description, expenses.amount, expenses.currency_id,
                 COALESCE(suppliers.name, expenses.supplier) as supplier,
                 expenses.invoice_number, expenses.is_purchase_invoice, '" . __('Expense') . "' as type")
            ->with('materials.material');
        $payments = Payment::query()
            ->where('project_id', $this->record->id)
            ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
            ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
            ->when(
                ($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all',
                fn($q) => $q->where('currency_id', $this->data['currency_id'])
            )
            ->when(
                ($this->data['report_type'] ?? 'both') === 'expenses',
                fn($q) => $q->whereRaw('1 = 0') // Exclude payments if only expenses selected
            )
            ->selectRaw("id, date, description, amount, currency_id, payment_method as supplier, reference as invoice_number, '" . __('true') . "' as is_purchase_invoice, '". __('Payment') . "' as type");

        $combined = $expenses->unionAll($payments);

        // Inner queries already exclude soft-deleted rows; the outer query reads from an alias with no deleted_at
        return Expense::query()
            ->withoutGlobalScopes()
            ->from(DB::raw("({$combined->toSql()}) as combined"))
            ->mergeBindings($combined->getQuery())
            ->orderBy('date', 'asc')
            ->with('currency');
    }
    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('date')
                ->translateLabel()
                ->date(),
            //->sortable(),
            Tables\Columns\TextColumn::make('description')
                ->translateLabel()
                ->searchable(),
            Tables\Columns\TextColumn::make('type')
                ->translateLabel()
                ->label('Type')
                ->formatStateUsing(fn(string $state) => ucfirst($state))
                ->color(fn(string $state) => $state === __('Expense') ? 'danger' : 'success'),
            Tables\Columns\TextColumn::make('supplier')
                ->translateLabel()
                ->label('المورد/الطريقة')
                ->formatStateUsing(fn(string $state) => ucfirst($state)),
            Tables\Columns\TextColumn::make('amount')
                ->numeric(decimalPlaces: 2)
                ->translateLabel()
                //->sortable()
                ->color(fn(string $state, $record) => $record->type === __('Expense') ? 'danger' : 'success'),
            Tables\Columns\TextColumn::make('currency.code')
                ->translateLabel()
                ->label('Currency'),
            Tables\Columns\TextColumn::make('materials')
                ->label('المواد')
                ->formatStateUsing(function ($record) {
                    if (!$record->is_purchase_invoice || !$record->materials) {
                        return '-';
                    }
                    return $record->materials->map(function($material) {
                        return $material->material->name_ar . ' (' . $material->quantity . ' ' . $material->unit . ')';
                    })->implode(', ');
                })
                ->limit(50)
                ->toggleable(),
        ];
    }
    protected function getTableDefaultSortColumn(): ?string
    {
        return 'date';
    }

    protected function getTableDefaultSortDirection(): ?string
    {
        return 'desc';
    }

    public function generateReport(): void
    {
        // This will trigger the table and summary to refresh
        $this->resetTable();
    }

    public function getSummary(): array
    {
        $reportType = $this->data['report_type'] ?? 'both';

        // Get expenses grouped by currency
        $expensesByCurrency = collect();
        if ($reportType === 'both' || $reportType === 'expenses') {
            $expensesByCurrency = $this->record->expenses()
                ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
                ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
                ->when(
                    ($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all',
                    fn($q) => $q->where('currency_id', $this->data['currency_id'])
                )
                ->when(
                    ($this->data['material_id'] ?? null) && $this->data['material_id'] !== 'all',
                    fn($q) => $q->whereHas('materials', fn($mq) => $mq->where('material_id', $this->data['material_id']))
                )
                ->with(['currency', 'materials.material'])
                ->get()
                ->groupBy('currency.code');
        }

        // Get payments grouped by currency
        $paymentsByCurrency = collect();
        if ($reportType === 'both' || $reportType === 'payments') {
            $paymentsByCurrency = $this->record->payments()
                ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
                ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
                ->when(
                    ($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all',
                    fn($q) => $q->where('currency_id', $this->data['currency_id'])
                )
                ->with('currency')
                ->get()
                ->groupBy('currency.code');
        }

        // Project totals (always include both payments and expenses, regardless of report type / material filter)
        $applyTotalsFilters = fn($q) => $q
            ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
            ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
            ->when(
                ($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all',
                fn($q) => $q->where('currency_id', $this->data['currency_id'])
            );

        $totalExpensesByCurrency = $applyTotalsFilters($this->record->expenses())
            ->with('currency')
            ->get()
            ->groupBy('currency.code');

        $totalPaymentsByCurrency = $applyTotalsFilters($this->record->payments())
            ->with('currency')
            ->get()
            ->groupBy('currency.code');

        // Calculate totals for each currency
        $currencySummaries = [];

        // Get all unique currency codes from both collections
        $allCurrencies = collect()
            ->merge($totalExpensesByCurrency->keys())
            ->merge($totalPaymentsByCurrency->keys())
            ->unique();

        foreach ($allCurrencies as $currencyCode) {
            $expenses = $totalExpensesByCurrency->get($currencyCode, collect());
            $payments = $totalPaymentsByCurrency->get($currencyCode, collect());

            $currencySummaries[$currencyCode] = [
                'expenses' => $expenses->sum('amount'),
                'payments' => $payments->sum('amount'),
                'profit' => $payments->sum('amount') - $expenses->sum('amount')
            ];
        }

        // Calculate materials summary
        $materialsSummary = collect();
        if ($reportType === 'both' || $reportType === 'expenses') {
            $materialsSummary = $expensesByCurrency->flatten()
                ->filter(fn($expense) => $expense->is_purchase_invoice)
                ->flatMap(fn($expense) => $expense->materials)
                ->groupBy('material_id')
                ->map(function($materials) {
                    $material = $materials->first()->material;
                    return [
                        'material' => $material,
                        'total_quantity' => $materials->sum('quantity'),
                        'total_amount' => $materials->sum('total_price'),
                        'unit' => $materials->first()->unit,
                    ];
                })
                ->sortBy('material.name_ar');
        }

        return [
            'by_currency' => $currencySummaries,
            'total_expenses' => $totalExpensesByCurrency->flatten()->sum('amount'),
            'total_payments' => $totalPaymentsByCurrency->flatten()->sum('amount'),
            'total_profit' => $totalPaymentsByCurrency->flatten()->sum('amount') - $totalExpensesByCurrency->flatten()->sum('amount'),
            'report_type' => $reportType,
            'materials_summary' => $materialsSummary,
        ];
    }
    public function exportToPdf(): StreamedResponse
    {
        // Get selected currency details if filtering
        $selectedCurrency = null;
        if (($this->data['currency_id'] ?? null) && $this->data['currency_id'] !== 'all') {
            $selectedCurrency = \App\Models\Currency::find($this->data['currency_id']);
        }

        $selectedMaterial = null;
        if (($this->data['material_id'] ?? null) && $this->data['material_id'] !== 'all') {
            $selectedMaterial = \App\Models\Material::find($this->data['material_id']);
        }

        $reportType = $this->data['report_type'] ?? 'both';
        $reportTypeLabel = match ($reportType) {
            'payments' => __('Payments Only'),
            'expenses' => __('Expenses Only'),
            default => __('Payments and Expenses'),
        };
        $filename = "كشف حساب ";
        switch ($reportType) {
            case 'both':
                $filename .= "النفقات والدفعات ";
                break;
            case 'payments':
                $filename .= "الدفعات ";
                break;
            case 'expenses':
                $filename .= "النفقات ";
                break;
        }

        $filename .= ($selectedCurrency ? "بال{$selectedCurrency->name} - " :
            "بكل العملات - ") .
            ($selectedMaterial ? "للمادة {$selectedMaterial->name_ar} - " : "") .
            $this->record->name . ' - ' . now()->format('Y-m-d') . '.pdf';

        return new StreamedResponse(function () use ($selectedCurrency, $selectedMaterial, $reportType) {
            $summary = $this->getSummary();

            $data = [
                'project' => $this->record,
                'start_date' => $this->data['start_date'] ?? null,
                'end_date' => $this->data['end_date'] ?? null,
                'currency_filter' => $selectedCurrency ? $selectedCurrency->name : __('All Currencies'),
                'material_filter' => $selectedMaterial ? $selectedMaterial->name_ar : __('All Materials'),
                'report_type' => $reportType,
                'by_currency' => $summary['by_currency'],
                'total_expenses' => $summary['total_expenses'],
                'total_payments' => $summary['total_payments'],
                'total_profit' => $summary['total_profit'],
                'materials_summary' => $summary['materials_summary'],
                'transactions' => $this->getTableQuery()->get(),
                'logo' => 'file://' . public_path('images/alr-logo-reports.png'),
                'stamp' => 'file://' . public_path('images/stamp.png'),
                'company_name' => 'file://' . public_path('images/name.png'),
                'report_date' => now()->translatedFormat('j F Y'),
            ];

            // Default font configuration (keep your existing mpdf configuration)
            $defaultConfig = (new ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];

            $defaultFontConfig = (new FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];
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

            // Set footer with page number on left
            $footerContent = '<div style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%; margin: 0; padding: 0;">
                    <img src="file://' . public_path('images/new-footer.png') . '" style="width: 100%; height: auto; display: block; margin: 0; padding: 0;" />
                </div>';

$mpdf->SetHTMLFooter($footerContent);

            $html = view('filament.resources.project-resource.pages.project-report-pdf', $data)->render();
            $mpdf->WriteHTML($html);
            $mpdf->Output('', 'I');
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
    protected function getReportData(): array
    {
        $expenses = $this->record->expenses()
            ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
            ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
            ->with(['currency', 'materials.material'])
            ->get()
            ->groupBy('currency.code');

        $payments = $this->record->payments()
            ->when($this->data['start_date'] ?? null, fn($q, $date) => $q->where('date', '>=', $date))
            ->when($this->data['end_date'] ?? null, fn($q, $date) => $q->where('date', '<=', $date))
            ->with('currency')
            ->get()
            ->groupBy('currency.code');

        return [
            'project' => $this->record,
            'expenses_by_currency' => $expenses,
            'payments_by_currency' => $payments,
            'start_date' => $this->data['start_date'] ?? null,
            'end_date' => $this->data['end_date'] ?? null,
        ];
    }
}
