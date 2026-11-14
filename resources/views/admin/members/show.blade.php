@php use App\Support\Money; @endphp
<x-layouts.admin :title="$member->full_name">
    <a href="{{ route('admin.members.index') }}" class="text-sm text-stone-500 hover:text-burgundy-700">Wanachama</a>
    <x-page-heading :title="$member->full_name" :subtitle="$member->displayPhoneNumber() ?: null" class="mt-1" />

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Matukio</h2>
            <ul class="divide-y divide-stone-100">
                @forelse ($participations as $participation)
                    @php($summary = $participation->contributionSummary())
                    <li>
                        <a href="{{ route('admin.participants.show', $participation) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-ivory">
                            <div class="min-w-0">
                                <p class="font-medium">{{ $participation->event->name }}</p>
                                <p class="text-xs text-stone-500">{{ $participation->event->contribution_mode->label() }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold whitespace-nowrap tabular-nums">{{ Money::tzs($summary->paidAmount) }}@if ($summary->hasObligation())<span class="font-normal text-stone-400"> / {{ number_format($summary->expectedAmount) }}</span>@endif</span>
                                @if (! $participation->isApproved())
                                    <x-status-badge :status="$participation->status" />
                                @elseif ($summary->status())
                                    <x-status-badge :status="$summary->status()" />
                                @endif
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-stone-500">Hajashiriki tukio lolote.</li>
                @endforelse
            </ul>
            <p class="border-t border-stone-100 px-5 py-3 text-sm">Jumla: <strong>{{ Money::tzs($participations->sum(fn ($p) => $p->contributionSummary()->paidAmount)) }}</strong></p>
        </section>

        <div class="space-y-6">
        <section class="card p-6">
            <h2 class="heading-serif text-xl">Akaunti</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-stone-500">Hali</dt>
                    <dd>
                        @if (! $member->canLogIn())
                            <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-600">Haina simu</span>
                        @elseif ($member->uses_default_password)
                            <span class="rounded-full bg-gold-50 px-2.5 py-0.5 text-xs font-semibold text-gold-700">Nenosiri la mwanzo</span>
                        @else
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Nenosiri binafsi</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-stone-500">Uthibitisho</dt>
                    <dd>
                        @if ($member->canManageSensitiveDetails())
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Imethibitishwa</span>
                        @else
                            <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-600">Haijathibitishwa</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Barua pepe</dt><dd>{{ $member->email ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Ameingia mwisho</dt><dd>{{ $member->last_login_at?->format('d/m/Y H:i') ?? 'Bado' }}</dd></div>
            </dl>
            @if ($member->canLogIn())
                <form method="POST" action="{{ route('admin.members.reset-password', $member) }}" class="mt-4"
                      x-data="submitOnce('Rudisha nenosiri kuwa {{ \App\Models\Member::DEFAULT_PASSWORD }}?')" @submit="submit">
                    @csrf
                    <button type="submit" class="btn-gold w-full" :disabled="submitting"><x-icon name="refresh-ccw" class="size-4" /> Rudisha Nenosiri</button>
                </form>
                <p class="mt-2 text-xs text-stone-500">Litakuwa {{ \App\Models\Member::DEFAULT_PASSWORD }}. Hatalazimika kulibadilisha.</p>

                @if (! $member->canManageSensitiveDetails())
                    <form method="POST" action="{{ route('admin.members.verify', $member) }}" class="mt-4"
                          x-data="submitOnce('Umethibitisha kuwa huyu ndiye mwenye akaunti na anatumia nenosiri lake binafsi?')" @submit="submit">
                        @csrf
                        <button type="submit" class="btn-secondary w-full" :disabled="submitting"><x-icon name="shield-check" class="size-4" /> Thibitisha Akaunti</button>
                    </form>
                    <p class="mt-2 text-xs text-stone-500">Thibitisha baada ya kuongea na mwanachama mwenyewe (ana kwa ana au kwa simu yake). Akaunti iliyothibitishwa inaweza kubadilisha nyaraka na namba ya simu.</p>
                @endif
            @endif
        </section>

        <form method="POST" action="{{ route('admin.members.update', $member) }}" class="card h-fit space-y-4 p-6" x-data="submitOnce()" @submit="submit">
            @csrf
            @method('PUT')
            <h2 class="heading-serif text-xl">Hariri</h2>
            <div>
                <label for="full_name" class="form-label">Jina</label>
                <input id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required maxlength="150" class="form-input">
                <x-field-error name="full_name" />
            </div>
            <div>
                <label for="phone_number" class="form-label">Simu <span class="font-normal text-stone-500">(hiari)</span></label>
                <input id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number', $member->displayPhoneNumber()) }}" maxlength="20" class="form-input">
                <x-field-error name="phone_number" />
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="submitting">Hifadhi</button>
        </form>
        </div>
    </div>
</x-layouts.admin>
