@php use App\Support\Money; @endphp
<x-layouts.admin title="Wanachama">
    <x-page-heading title="Wanachama" />

    <form method="GET" class="mb-4 flex gap-2" role="search">
        <label for="q" class="sr-only">Tafuta</label>
        <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100" placeholder="Jina au simu" class="form-input flex-1">
        <button type="submit" class="btn-primary">Tafuta</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200">
            <thead class="bg-ivory">
                <tr>
                    <th scope="col" class="table-th">Jina</th>
                    <th scope="col" class="table-th hidden sm:table-cell">Simu</th>
                    <th scope="col" class="table-th hidden md:table-cell">Akaunti</th>
                    <th scope="col" class="table-th text-right">Matukio</th>
                    <th scope="col" class="table-th text-right">Jumla</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($members as $member)
                    <tr class="hover:bg-ivory">
                        <td class="table-td"><a href="{{ route('admin.members.show', $member) }}" class="font-medium hover:text-burgundy-700 hover:underline">{{ $member->full_name }}</a></td>
                        <td class="table-td hidden sm:table-cell">{{ $member->displayPhoneNumber() ?: '—' }}</td>
                        <td class="table-td hidden md:table-cell">
                            @if (! $member->canLogIn())<span class="text-xs text-stone-400">—</span>
                            @elseif ($member->canManageSensitiveDetails())<span class="text-xs font-semibold text-emerald-700">Imethibitishwa</span>
                            @elseif (! $member->uses_default_password)<span class="text-xs text-stone-600">Nenosiri binafsi</span>
                            @else<span class="text-xs text-gold-700">Nenosiri la mwanzo</span>@endif
                        </td>
                        <td class="table-td text-right">{{ $member->participations_count }}</td>
                        <td class="table-td text-right font-semibold tabular-nums">{{ Money::tzs($member->total_paid) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td text-center text-stone-500">Hakuna wanachama.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $members->links() }}</div>
</x-layouts.admin>
