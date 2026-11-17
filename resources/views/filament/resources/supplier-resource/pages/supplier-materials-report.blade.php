<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex justify-end">
            <x-filament::button wire:click="exportToPdf" icon="heroicon-o-arrow-down-tray">
                تصدير PDF
            </x-filament::button>
        </div>

        {{ $this->form }}

        @php $summary = $this->getSummary(); @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">عدد المواد</div>
                <div class="text-2xl font-bold text-blue-600">{{ $summary['materials_count'] }}</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">عدد الفواتير</div>
                <div class="text-2xl font-bold text-green-600">{{ $summary['invoices_count'] }}</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">إجمالي الكمية</div>
                <div class="text-2xl font-bold text-purple-600">{{ number_format($summary['total_quantity'], 2) }}</div>
            </div>
            <div class="bg-amber-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">إجمالي المبلغ</div>
                <div class="text-2xl font-bold text-amber-600">{{ number_format($summary['total_amount'], 2) }}</div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
