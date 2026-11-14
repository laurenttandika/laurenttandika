@props(['event', 'totals', 'showExpenses' => true])
@php
    use App\Support\Money;
    $mode = $event->contribution_mode;
    $progress = $totals->progressPercentage();
    $cardCount = 2 + (int) $mode->hasObligation() + (int) (bool) $event->target_amount + ($showExpenses ? 2 : 0);
    $columns = match (true) {
        $cardCount <= 3 => 'md:grid-cols-3',
        $cardCount === 4 => 'md:grid-cols-4',
        default => 'md:grid-cols-3 xl:grid-cols-'.min($cardCount, 6),
    };
@endphp
<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    {{-- xl:grid-cols-5 xl:grid-cols-6 --}}
    <div class="grid grid-cols-2 gap-3 {{ $columns }} [&>*:last-child:nth-child(odd)]:col-span-2 md:[&>*:last-child:nth-child(odd)]:col-span-1">
        <x-stat-card label="Washiriki" :value="number_format($totals->participants)" icon="users" />
        <x-stat-card label="Imepokelewa" :value="Money::tzs($totals->receivedTotal)" icon="banknote" tone="gold" />
        @if ($mode->hasObligation())
            <x-stat-card label="Salio" :value="Money::tzs($totals->outstandingTotal)" icon="wallet" />
        @endif
        @if ($event->target_amount)
            <x-stat-card label="Lengo" :value="Money::tzs($event->target_amount)" icon="circle-dot" tone="neutral" />
        @endif
        @if ($showExpenses)
            <x-stat-card label="Matumizi" :value="Money::tzs($totals->expensesTotal)" icon="receipt" tone="neutral" />
            <x-stat-card label="Iliyobaki" :value="Money::tzs($totals->remaining())" icon="piggy-bank" tone="success" />
        @endif
    </div>

    @if ($progress !== null)
        <div class="card p-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="font-medium text-stone-600">{{ Money::tzs($totals->receivedTotal - ($event->target_amount ? 0 : $totals->creditTotal)) }} / {{ Money::tzs($totals->progressGoal()) }}</span>
                <span class="font-semibold text-burgundy-700">{{ $progress }}%</span>
            </div>
            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-gradient-to-r from-burgundy-700 to-gold-500" style="width: {{ $progress }}%"></div>
            </div>
            @if ($mode->hasObligation())
                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-500">
                    <span><span class="font-semibold text-emerald-700">{{ $totals->completedCount }}</span> wamekamilisha</span>
                    @if ($event->isPastContributionDeadline())
                        <span><span class="font-semibold text-red-700">{{ $totals->overdueCount }}</span> wamechelewa</span>
                    @else
                        <span><span class="font-semibold text-amber-700">{{ $totals->partialCount }}</span> sehemu</span>
                        <span><span class="font-semibold text-stone-700">{{ $totals->unpaidCount }}</span> bado</span>
                    @endif
                </p>
            @endif
        </div>
    @endif
</div>
