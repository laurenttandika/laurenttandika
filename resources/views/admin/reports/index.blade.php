@php use App\Support\Money; @endphp
<x-layouts.admin title="Ripoti">
    <x-page-heading title="Ripoti na Upakuaji" subtitle="Ripoti hazijumuishi vitambulisho vya washiriki." />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-stat-card label="Washiriki" :value="number_format($totals->participants)" icon="users" />
        <x-stat-card label="Inayotakiwa" :value="Money::tzs($totals->requiredTotal)" icon="clipboard-list" tone="neutral" />
        <x-stat-card label="Imepokelewa" :value="Money::tzs($totals->receivedTotal)" icon="banknote" tone="gold" />
        <x-stat-card label="Salio" :value="Money::tzs($totals->outstandingTotal)" icon="wallet" />
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['route' => 'admin.exports.excel', 'label' => 'Pakua Excel', 'icon' => 'file-spreadsheet', 'text' => 'Washiriki na michango (.xlsx) pamoja na karatasi ya muhtasari.'],
            ['route' => 'admin.exports.pdf', 'label' => 'Pakua PDF', 'icon' => 'file-text', 'text' => 'Taarifa rasmi ya michango kwa ajili ya kuchapisha au kushirikisha viongozi.'],
            ['route' => 'admin.exports.csv', 'label' => 'Pakua CSV', 'icon' => 'download', 'text' => 'Rekodi za washiriki na michango kwa UTF-8.'],
            ['route' => 'admin.exports.payments', 'label' => 'Historia ya Malipo', 'icon' => 'history', 'text' => 'Kila muamala uliorekodiwa pamoja na tarehe, njia na kumbukumbu (.xlsx).'],
        ] as $export)
            <div class="card flex flex-col p-5" x-data="downloadLink()">
                <span class="flex size-11 items-center justify-center rounded-xl bg-burgundy-50 text-burgundy-700"><x-icon :name="$export['icon']" /></span>
                <h2 class="mt-3 font-semibold">{{ $export['label'] }}</h2>
                <p class="mt-1 flex-1 text-sm text-stone-600">{{ $export['text'] }}</p>
                <a href="{{ route($export['route']) }}" class="btn-primary mt-4" @click="start" :class="loading && 'pointer-events-none opacity-70'">
                    <x-icon name="download" class="size-4" />
                    <span x-text="loading ? 'Inaandaa...' : 'Pakua'">Pakua</span>
                </a>
            </div>
        @endforeach
    </section>

    <section class="card mt-6">
        <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Michango kwa Njia ya Malipo</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200">
                <thead class="bg-ivory">
                    <tr>
                        <th class="table-th">Njia ya Malipo</th>
                        <th class="table-th text-right">Idadi ya Malipo</th>
                        <th class="table-th text-right">Jumla</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($methodTotals as $row)
                        <tr>
                            <td class="table-td">{{ \App\Enums\PaymentMethod::from($row->payment_method)->label() }}</td>
                            <td class="table-td text-right">{{ number_format($row->payments_count) }}</td>
                            <td class="table-td text-right font-semibold">{{ Money::tzs($row->total_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="table-td text-center text-stone-500">Hakuna malipo bado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-stone-100 px-5 py-3 text-xs text-stone-500">Malipo halali: {{ number_format($paymentCount) }} · Yaliyobatilishwa: {{ number_format($reversedCount) }}</p>
    </section>
</x-layouts.admin>
