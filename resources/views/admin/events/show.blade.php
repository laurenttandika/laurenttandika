@php use App\Support\Money; @endphp
<x-layouts.admin :title="$event->name">
    <x-event-tabs :event="$event" />
    <x-deadlines :event="$event" class="-mt-2 mb-4" />

    <div class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.events.participants.create', $event) }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Ongeza Mchangiaji</a>
        <a href="{{ route('admin.events.expenses.index', $event) }}" class="btn-secondary"><x-icon name="receipt" class="size-4" /> Matumizi</a>
        @if ($event->is_published)
            <a href="{{ route('events.show', $event) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="size-4" /> Ukurasa wa Umma</a>
        @endif
    </div>

    <x-event-stats :event="$event" :totals="$totals" />

    <section class="card mt-6">
        <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Malipo ya karibuni</h2>
        <ul class="divide-y divide-stone-100">
            @forelse ($recentPayments as $payment)
                <li>
                    <a href="{{ route('admin.participants.payments.index', $payment->participant) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-ivory">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $payment->participant->member->full_name }}</p>
                            <p class="text-xs text-stone-500">{{ $payment->payment_method->label() }} · {{ $payment->payment_date->format('d/m/Y') }}</p>
                        </div>
                        <span @class(['font-semibold whitespace-nowrap tabular-nums', 'text-stone-400 line-through' => $payment->isReversed()])>{{ Money::tzs($payment->amount) }}</span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-stone-500">Hakuna malipo bado.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.admin>
