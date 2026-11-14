@php use App\Support\Money; @endphp
<x-layouts.public title="Michango ya Safari">
    <x-page-heading title="Orodha ya Michango ya Safari"
                    subtitle="Mchango uliokubaliwa ni {{ Money::tzs($contributionAmount) }} kwa kila mshiriki." />

    <section aria-labelledby="stats-heading">
        <h2 id="stats-heading" class="sr-only">Takwimu za michango</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            <x-stat-card label="Washiriki" :value="number_format($totals->participants)" icon="users" />
            <x-stat-card label="Wamekamilisha" :value="number_format($totals->completedCount)" icon="circle-check" tone="success" />
            <x-stat-card label="Sehemu" :value="number_format($totals->partialCount)" icon="circle-dot" tone="warning" />
            <x-stat-card label="Bado" :value="number_format($totals->unpaidCount)" icon="circle" tone="neutral" />
            <x-stat-card label="Imepokelewa" :value="Money::tzs($totals->receivedTotal)" icon="banknote" tone="gold" />
            <x-stat-card label="Salio" :value="Money::tzs($totals->outstandingTotal)" icon="wallet" />
        </div>

        <div class="card mt-4 p-5">
            <div class="flex items-center justify-between text-sm">
                <span class="font-semibold">Maendeleo ya michango</span>
                <span class="font-semibold text-burgundy-700">{{ $totals->progressPercentage() }}%</span>
            </div>
            <div class="mt-2 h-3 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-valuenow="{{ $totals->progressPercentage() }}" aria-valuemin="0" aria-valuemax="100" aria-label="Maendeleo ya michango">
                <div class="h-full rounded-full bg-gradient-to-r from-burgundy-700 to-gold-500" style="width: {{ $totals->progressPercentage() }}%"></div>
            </div>
            <p class="mt-3 text-xs text-stone-500">
                @if ($statisticsScope === 'all')
                    Takwimu hizi zinajumuisha washiriki wote waliosajiliwa ({{ number_format($totals->participants) }}).
                    @if ($hiddenCount > 0)
                        Kati yao, {{ number_format($hiddenCount) }} hawakuchagua majina yao kuonyeshwa hadharani.
                    @endif
                @else
                    Takwimu hizi zinahusu washiriki walioonyeshwa kwenye orodha hii pekee, ili kulinda faragha ya washiriki wachache ambao hawakuchagua kuonyeshwa.
                @endif
            </p>
        </div>
    </section>

    <section class="mt-8" aria-labelledby="list-heading">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="list-heading" class="heading-serif text-2xl">Washiriki</h2>
            <form method="GET" action="{{ route('contributions.public') }}" class="flex w-full gap-2 sm:w-auto" role="search">
                <label for="q" class="sr-only">Tafuta Mshiriki</label>
                <div class="relative flex-1 sm:w-72">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Tafuta Mshiriki" maxlength="100" class="form-input pl-10">
                </div>
                <button type="submit" class="btn-primary">Tafuta</button>
            </form>
        </div>

        @if ($participants->isEmpty())
            <div class="card p-8 text-center text-stone-600">
                @if ($search !== '')
                    Hakuna mshiriki aliyepatikana kwa jina "{{ $search }}".
                @else
                    Bado hakuna washiriki walioorodheshwa hadharani.
                @endif
            </div>
        @else
            {{-- Mobile cards --}}
            <ul class="space-y-3 md:hidden">
                @foreach ($participants as $participant)
                    @php($summary = $participant->contributionSummary())
                    <li class="card p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold"><span class="text-stone-400">{{ $participants->firstItem() + $loop->index }}.</span> {{ $participant->full_name }}</p>
                            <x-status-badge :status="$summary->status()" />
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                            <div><dt class="text-stone-500">Kinachotakiwa</dt><dd class="font-semibold">{{ Money::tzs($summary->requiredAmount) }}</dd></div>
                            <div><dt class="text-stone-500">Kilicholipwa</dt><dd class="font-semibold text-emerald-700">{{ Money::tzs($summary->paidAmount) }}</dd></div>
                            <div><dt class="text-stone-500">Salio</dt><dd class="font-semibold">{{ Money::tzs($summary->balance()) }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>

            {{-- Desktop table --}}
            <div class="card hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-stone-200">
                    <thead class="bg-ivory">
                        <tr>
                            <th scope="col" class="table-th w-14">Na.</th>
                            <th scope="col" class="table-th">Jina la Mshiriki</th>
                            <th scope="col" class="table-th text-right">Kiasi Kinachotakiwa</th>
                            <th scope="col" class="table-th text-right">Kiasi Kilicholipwa</th>
                            <th scope="col" class="table-th text-right">Salio</th>
                            <th scope="col" class="table-th">Hali ya Mchango</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($participants as $participant)
                            @php($summary = $participant->contributionSummary())
                            <tr class="hover:bg-ivory">
                                <td class="table-td text-stone-500">{{ $participants->firstItem() + $loop->index }}</td>
                                <td class="table-td font-medium">{{ $participant->full_name }}</td>
                                <td class="table-td text-right">{{ Money::tzs($summary->requiredAmount) }}</td>
                                <td class="table-td text-right text-emerald-700">{{ Money::tzs($summary->paidAmount) }}</td>
                                <td class="table-td text-right">{{ Money::tzs($summary->balance()) }}</td>
                                <td class="table-td"><x-status-badge :status="$summary->status()" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">{{ $participants->links() }}</div>
        @endif
    </section>
</x-layouts.public>
