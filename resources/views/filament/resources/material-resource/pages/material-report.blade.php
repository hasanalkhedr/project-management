<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        <x-filament::section>
            <x-slot name="heading">
                {{ __('Material Report') }}
            </x-slot>

            <div class="grid grid-cols-3 gap-4 mb-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600">إجمالي الكمية</div>
                    <div class="text-2xl font-bold text-blue-600">{{ number_format($this->getSummary()['total_quantity'] ?? 0, 2) }}</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600">إجمالي المبلغ</div>
                    <div class="text-2xl font-bold text-green-600">{{ number_format($this->getSummary()['total_amount'] ?? 0, 2) }}</div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600">عدد المواد</div>
                    <div class="text-2xl font-bold text-purple-600">{{ $this->getSummary()['materials_count'] ?? 0 }}</div>
                </div>
            </div>

            {{ $this->table }}
        </x-filament::section>
    </div>
</x-filament-panels::page>
