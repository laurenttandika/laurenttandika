@php use App\Enums\ContributionStatus; use App\Support\Money; @endphp
<x-layouts.admin title="Washiriki">
    <x-page-heading title="Washiriki" subtitle="Jumla ya {{ number_format($participants->total()) }} kwa vigezo ulivyochagua." />

    <form method="GET" action="{{ route('admin.participants.index') }}" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row" role="search">
        <div class="relative flex-1">
            <label for="q" class="sr-only">Tafuta Mshiriki</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
            <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100" placeholder="Tafuta kwa jina, namba ya simu au namba ya usajili" class="form-input pl-10">
        </div>
        <label for="status" class="sr-only">Hali ya mchango</label>
        <select id="status" name="status" class="form-input sm:w-48">
            <option value="">Hali zote</option>
            @foreach (ContributionStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary">Tafuta</button>
        @if ($search !== '' || $status)
            <a href="{{ route('admin.participants.index') }}" class="btn-secondary">Ondoa</a>
        @endif
    </form>

    @if ($participants->isEmpty())
        <div class="card p-8 text-center text-stone-600">Hakuna mshiriki aliyepatikana.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200">
                <thead class="bg-ivory">
                    <tr>
                        <th scope="col" class="table-th">Namba ya Usajili</th>
                        <th scope="col" class="table-th">Jina Kamili</th>
                        <th scope="col" class="table-th">Namba ya Simu</th>
                        <th scope="col" class="table-th">Tarehe ya Usajili</th>
                        <th scope="col" class="table-th">Kitambulisho</th>
                        <th scope="col" class="table-th text-right">Kilicholipwa</th>
                        <th scope="col" class="table-th text-right">Salio</th>
                        <th scope="col" class="table-th">Hali</th>
                        <th scope="col" class="table-th text-right">Vitendo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($participants as $participant)
                        @php($summary = $participant->contributionSummary())
                        <tr class="hover:bg-ivory">
                            <td class="table-td font-mono text-xs font-semibold text-burgundy-800">{{ $participant->registration_reference }}</td>
                            <td class="table-td font-medium">
                                <a href="{{ route('admin.participants.show', $participant) }}" class="hover:text-burgundy-700 hover:underline">{{ $participant->full_name }}</a>
                            </td>
                            <td class="table-td">{{ $participant->displayPhoneNumber() }}</td>
                            <td class="table-td text-stone-600">{{ $participant->registered_at->format('d/m/Y') }}</td>
                            <td class="table-td">
                                @if ($participant->identityDocument)
                                    <span class="inline-flex items-center gap-1 text-emerald-700"><x-icon name="check" class="size-4" /> Kimepakiwa</span>
                                @else
                                    <span class="text-stone-400">Hakuna</span>
                                @endif
                            </td>
                            <td class="table-td text-right">{{ Money::tzs($summary->paidAmount) }}</td>
                            <td class="table-td text-right">
                                {{ Money::tzs($summary->balance()) }}
                                @if ($summary->credit() > 0)
                                    <span class="block text-xs text-emerald-700">Ziada {{ Money::tzs($summary->credit()) }}</span>
                                @endif
                            </td>
                            <td class="table-td"><x-status-badge :status="$summary->status()" /></td>
                            <td class="table-td">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.participants.show', $participant) }}" class="btn-secondary btn-sm" title="Angalia"><x-icon name="eye" class="size-4" /><span class="sr-only">Angalia</span></a>
                                    <a href="{{ route('admin.participants.edit', $participant) }}" class="btn-secondary btn-sm" title="Hariri"><x-icon name="pencil" class="size-4" /><span class="sr-only">Hariri</span></a>
                                    @if ($participant->identityDocument)
                                        <a href="{{ route('admin.participants.document', $participant) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm" title="Angalia Kitambulisho"><x-icon name="id-card" class="size-4" /><span class="sr-only">Angalia Kitambulisho</span></a>
                                    @endif
                                    <a href="{{ route('admin.participants.payments.index', $participant) }}" class="btn-primary btn-sm" title="Rekodi Mchango / Historia ya Malipo"><x-icon name="banknote" class="size-4" /><span class="hidden xl:inline">Malipo</span></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $participants->links() }}</div>
    @endif
</x-layouts.admin>
