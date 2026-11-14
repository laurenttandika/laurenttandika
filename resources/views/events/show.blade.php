@php
    use App\Support\Money;
    $mode = $event->contribution_mode;
@endphp
<x-layouts.public :title="$event->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="heading-serif text-3xl sm:text-4xl">{{ $event->name }}</h1>
                <x-mode-badge :mode="$mode" />
            </div>
            <p class="mt-1 text-sm text-stone-600">
                @if ($event->event_date){{ $event->event_date->translatedFormat('j F Y') }}@endif
                @if ($event->event_date && $mode === \App\Enums\ContributionMode::Fixed) · @endif
                @if ($mode === \App\Enums\ContributionMode::Fixed){{ Money::tzs($event->default_amount) }} kwa kila mshiriki @endif
            </p>
            @if ($event->description)
                <p class="mt-2 max-w-2xl text-sm text-stone-600">{{ $event->description }}</p>
            @endif
            <x-deadlines :event="$event" class="mt-3" />
        </div>
        @if ($event->acceptsSelfRegistration())
            <a href="{{ route('member.events.join', $event) }}" class="btn-primary"><x-icon name="user-plus" class="size-4" /> Jisajili</a>
        @endif
    </div>

    <x-event-stats :event="$event" :totals="$totals" :show-expenses="$event->show_expenses && $totals->expensesTotal > 0" />

    @if ($statisticsScope === 'public')
        <p class="mt-2 text-xs text-stone-500">Takwimu ni za walioorodheshwa pekee.</p>
    @elseif ($hiddenCount > 0)
        <p class="mt-2 text-xs text-stone-500">Takwimu zinajumuisha {{ number_format($hiddenCount) }} wasiotajwa majina.</p>
    @endif

    @if ($participants !== null)
        <section class="mt-8" aria-labelledby="list-heading">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="list-heading" class="heading-serif text-2xl">Wachangiaji</h2>
                <form method="GET" action="{{ route('events.show', $event) }}" class="flex w-full gap-2 sm:w-auto" role="search">
                    <label for="q" class="sr-only">Tafuta</label>
                    <div class="relative flex-1 sm:w-64">
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
                        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Tafuta jina" maxlength="100" class="form-input pl-10">
                    </div>
                    <button type="submit" class="btn-primary">Tafuta</button>
                </form>
            </div>

            @if ($participants->isEmpty())
                <div class="card p-8 text-center text-stone-500">
                    {{ $search !== '' ? 'Hakuna aliyepatikana.' : 'Bado hakuna wachangiaji.' }}
                </div>
            @else
                <div class="card overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200">
                        <thead class="bg-ivory">
                            <tr>
                                <th scope="col" class="table-th w-12">Na.</th>
                                <th scope="col" class="table-th">Jina</th>
                                @if ($mode->hasObligation())
                                    <th scope="col" class="table-th hidden text-right sm:table-cell">{{ $mode->expectedLabel() }}</th>
                                @endif
                                <th scope="col" class="table-th text-right">{{ $mode->hasObligation() ? 'Kilicholipwa' : 'Mchango' }}</th>
                                @if ($mode->hasObligation())
                                    <th scope="col" class="table-th hidden text-right md:table-cell">Salio</th>
                                    <th scope="col" class="table-th">Hali</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($participants as $participant)
                                @php($summary = $participant->contributionSummary())
                                <tr>
                                    <td class="table-td text-stone-400">{{ $participants->firstItem() + $loop->index }}</td>
                                    <td class="table-td font-medium whitespace-normal">{{ $participant->member->full_name }}</td>
                                    @if ($mode->hasObligation())
                                        <td class="table-td hidden text-right tabular-nums sm:table-cell">{{ Money::tzs($summary->expectedAmount) }}</td>
                                    @endif
                                    <td class="table-td text-right font-semibold text-emerald-700 tabular-nums">{{ Money::tzs($summary->paidAmount) }}</td>
                                    @if ($mode->hasObligation())
                                        <td class="table-td hidden text-right tabular-nums md:table-cell">{{ Money::tzs($summary->balance()) }}</td>
                                        <td class="table-td"><x-status-badge :status="$summary->status()" /></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">{{ $participants->links() }}</div>
            @endif
        </section>
    @endif

    @if ($event->show_expenses && $expenses->isNotEmpty())
        <section class="mt-8" aria-labelledby="expenses-heading">
            <h2 id="expenses-heading" class="heading-serif mb-4 text-2xl">Matumizi</h2>
            <div class="card divide-y divide-stone-100">
                @foreach ($expenses as $expense)
                    <div class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $expense->description }}</p>
                            <p class="text-xs text-stone-500">{{ $expense->spent_on->format('d/m/Y') }}</p>
                        </div>
                        <p class="font-semibold whitespace-nowrap tabular-nums">{{ Money::tzs($expense->amount) }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
