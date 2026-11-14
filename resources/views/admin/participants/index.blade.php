@php use App\Enums\ContributionStatus; use App\Support\Money; $mode = $event->contribution_mode; @endphp
<x-layouts.admin title="Washiriki">
    <x-event-tabs :event="$event" />

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.events.participants.import', $event) }}" class="btn-secondary btn-sm"><x-icon name="file-spreadsheet" class="size-4" /> Pakia Excel/CSV</a>
        @if ($pendingCount > 0)
            <a href="{{ route('admin.applications.index', ['tukio' => $event->slug]) }}" class="btn-gold btn-sm"><x-icon name="inbox" class="size-4" /> Maombi yanayosubiri: {{ $pendingCount }}</a>
        @endif
    </div>

    <form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row" role="search">
        <div class="relative flex-1">
            <label for="q" class="sr-only">Tafuta</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
            <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100" placeholder="Jina, simu au namba ya usajili" class="form-input pl-10">
        </div>
        @if ($mode->hasObligation())
            <label for="status" class="sr-only">Hali</label>
            <select id="status" name="status" class="form-input sm:w-40">
                <option value="">Zote</option>
                @foreach (array_filter(ContributionStatus::cases(), fn ($case) => $event->isPastContributionDeadline() ? ! in_array($case, [ContributionStatus::Partial, ContributionStatus::Unpaid], true) : $case !== ContributionStatus::Overdue) as $case)
                    <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="btn-primary">Tafuta</button>
    </form>

    @if ($participants->isEmpty())
        <div class="card p-8 text-center text-stone-500">
            Hakuna washiriki. <a href="{{ route('admin.events.participants.create', $event) }}" class="font-semibold text-burgundy-700 underline">Ongeza</a>
        </div>
    @else
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200">
                <thead class="bg-ivory">
                    <tr>
                        <th scope="col" class="table-th">Jina</th>
                        <th scope="col" class="table-th hidden md:table-cell">Simu</th>
                        @if ($event->requiresDocuments())<th scope="col" class="table-th hidden lg:table-cell">Nyaraka</th>@endif
                        @if ($mode->hasObligation())<th scope="col" class="table-th hidden text-right sm:table-cell">{{ $mode->expectedLabel() }}</th>@endif
                        <th scope="col" class="table-th text-right">Kilicholipwa</th>
                        @if ($mode->hasObligation())
                            <th scope="col" class="table-th hidden text-right lg:table-cell">Salio</th>
                            <th scope="col" class="table-th">Hali</th>
                        @endif
                        <th scope="col" class="table-th"><span class="sr-only">Vitendo</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($participants as $participant)
                        @php($summary = $participant->contributionSummary())
                        <tr class="hover:bg-ivory">
                            <td class="table-td">
                                <a href="{{ route('admin.participants.show', $participant) }}" class="font-medium hover:text-burgundy-700 hover:underline">{{ $participant->member->full_name }}</a>
                                <span class="block font-mono text-xs text-stone-400">{{ $participant->registration_reference }}</span>
                            </td>
                            <td class="table-td hidden md:table-cell">{{ $participant->member->displayPhoneNumber() ?: '—' }}</td>
                            @if ($event->requiresDocuments())
                                <td class="table-td hidden lg:table-cell">
                                    @if ($participant->hasAllRequiredDocuments())
                                        <x-icon name="check" class="size-4 text-emerald-700" />
                                    @else
                                        <span class="text-xs font-semibold text-gold-700">Hazijakamilika</span>
                                    @endif
                                </td>
                            @endif
                            @if ($mode->hasObligation())<td class="table-td hidden text-right tabular-nums sm:table-cell">{{ Money::tzs($summary->expectedAmount) }}</td>@endif
                            <td class="table-td text-right font-semibold tabular-nums">{{ Money::tzs($summary->paidAmount) }}</td>
                            @if ($mode->hasObligation())
                                <td class="table-td hidden text-right tabular-nums lg:table-cell">
                                    {{ Money::tzs($summary->balance()) }}
                                    @if ($summary->credit() > 0)<span class="block text-xs text-emerald-700">+{{ number_format($summary->credit()) }}</span>@endif
                                </td>
                                <td class="table-td"><x-status-badge :status="$summary->status()" /></td>
                            @endif
                            <td class="table-td text-right">
                                <a href="{{ route('admin.participants.payments.index', $participant) }}" class="btn-primary btn-sm"><x-icon name="banknote" class="size-4" /><span class="hidden sm:inline">Malipo</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $participants->links() }}</div>
    @endif
</x-layouts.admin>
