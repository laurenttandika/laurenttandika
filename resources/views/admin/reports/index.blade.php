@php use App\Support\Money; @endphp
<x-layouts.admin title="Ripoti">
    <x-event-tabs :event="$event" />

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['admin.events.exports.excel', 'Excel', 'file-spreadsheet'],
            ['admin.events.exports.pdf', 'PDF', 'file-text'],
            ['admin.events.exports.csv', 'CSV', 'download'],
            ['admin.events.exports.payments', 'Malipo (Excel)', 'history'],
        ] as [$route, $label, $icon])
            <a href="{{ route($route, $event) }}" class="card flex flex-col items-center gap-2 p-5 text-center transition hover:border-burgundy-300 hover:shadow-md"
               x-data="downloadLink()" @click="start" :class="loading && 'pointer-events-none opacity-60'">
                <span class="flex size-11 items-center justify-center rounded-xl bg-burgundy-50 text-burgundy-700"><x-icon :name="$icon" /></span>
                <span class="font-semibold" x-text="loading ? 'Inaandaa...' : @js($label)">{{ $label }}</span>
            </a>
        @endforeach
    </section>
    <p class="mt-2 text-xs text-stone-500">Ripoti hazina vitambulisho.</p>

    <section class="card mt-6">
        <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Kwa njia ya malipo</h2>
        <table class="min-w-full divide-y divide-stone-200">
            <tbody class="divide-y divide-stone-100">
                @forelse ($methodTotals as $row)
                    <tr>
                        <td class="table-td">{{ \App\Enums\PaymentMethod::from($row->payment_method)->label() }}</td>
                        <td class="table-td text-right text-stone-500">{{ number_format($row->payments_count) }}</td>
                        <td class="table-td text-right font-semibold tabular-nums">{{ Money::tzs($row->total_amount) }}</td>
                    </tr>
                @empty
                    <tr><td class="table-td text-center text-stone-500">Hakuna malipo bado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.admin>
