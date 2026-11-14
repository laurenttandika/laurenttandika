@php use App\Support\Money; $mode = $event->contribution_mode; @endphp
<x-layouts.admin :title="$participant->member->full_name">
    @include('admin.participants._header')


    @unless ($participant->isApproved())
        <section class="card mb-6 flex flex-col gap-4 border-amber-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-status-badge :status="$participant->status" />
                @if ($participant->rejection_reason)
                    <p class="mt-2 text-sm text-stone-600">Sababu: {{ $participant->rejection_reason }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.applications.approve', $participant) }}" x-data="submitOnce()" @submit="submit">
                    @csrf
                    <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Idhinisha</button>
                </form>
                @if ($participant->isPending())
                    <a href="{{ route('admin.applications.index', ['tukio' => $event->slug]) }}" class="btn-secondary">Kataa kwenye Maombi</a>
                @endif
            </div>
        </section>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5 sm:p-6">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs text-stone-500">Simu</dt><dd class="font-medium">{{ $participant->member->displayPhoneNumber() ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-stone-500">Namba ya usajili</dt><dd class="font-mono font-semibold text-burgundy-800">{{ $participant->registration_reference }}</dd></div>
                    <div><dt class="text-xs text-stone-500">Tarehe</dt><dd class="font-medium">{{ $participant->registered_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-stone-500">Jina hadharani</dt><dd class="font-medium">{{ $participant->public_display_consent ? 'Ndiyo' : 'Hapana' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-stone-500">Mwanachama</dt><dd><a href="{{ route('admin.members.show', $participant->member) }}" class="font-medium text-burgundy-700 hover:underline">Angalia matukio yote ya mwanachama</a></dd></div>
                </dl>
            </section>

            @foreach ($event->requiredDocumentTypes() as $type)
                @php($document = $participant->document($type))
                <section class="card p-5 sm:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="heading-serif text-xl">{{ $event->documentLabel($type) }}</h2>
                        @if ($document)
                            <div class="flex gap-2">
                                <a href="{{ route('admin.participants.document', [$participant, 'aina' => $type->value]) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" class="size-4" /> Fungua</a>
                                <a href="{{ route('admin.participants.document', [$participant, 'aina' => $type->value, 'download' => 1]) }}" class="btn-secondary btn-sm"><x-icon name="download" class="size-4" /></a>
                            </div>
                        @endif
                    </div>
                    @if ($document)
                        <div class="mt-4 overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                            @if ($document->isImage())
                                <img src="{{ route('admin.participants.document', [$participant, 'aina' => $type->value]) }}" alt="{{ $event->documentLabel($type) }}" class="mx-auto max-h-[28rem] w-auto object-contain" loading="lazy">
                            @else
                                <div class="flex flex-col items-center gap-2 px-4 py-8">
                                    <x-icon name="file-text" class="size-10 text-burgundy-600" />
                                    <a href="{{ route('admin.participants.document', [$participant, 'aina' => $type->value]) }}" target="_blank" rel="noopener" class="btn-primary btn-sm">Fungua PDF</a>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="mt-2 text-sm text-gold-700">Haijapakiwa. Mshiriki ataombwa kuipakia akiingia.</p>
                    @endif
                </section>
            @endforeach

            <section class="card">
                <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Historia</h2>
                <ul class="divide-y divide-stone-100">
                    @forelse ($activity as $log)
                        <li class="px-5 py-3 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="font-medium">{{ $log->actionLabel() }}</p>
                                <p class="text-xs text-stone-500">{{ $log->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <p class="text-xs text-stone-500">{{ $log->actorName() }}</p>
                            @include('admin.activity._changes', ['log' => $log])
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-stone-500">Hakuna.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <dl class="space-y-3 text-sm">
                    @if ($summary->hasObligation())
                        <div class="flex justify-between"><dt class="text-stone-500">{{ $mode->expectedLabel() }}</dt><dd class="font-semibold">{{ Money::tzs($summary->expectedAmount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-stone-500">Kilicholipwa</dt><dd class="font-semibold text-emerald-700">{{ Money::tzs($summary->paidAmount) }}</dd></div>
                    @if ($summary->hasObligation())
                        <div class="flex justify-between"><dt class="text-stone-500">Salio</dt><dd class="font-semibold">{{ Money::tzs($summary->balance()) }}</dd></div>
                        @if ($summary->credit() > 0)
                            <div class="flex justify-between"><dt class="text-stone-500">Ziada</dt><dd class="font-semibold text-emerald-700">{{ Money::tzs($summary->credit()) }}</dd></div>
                        @endif
                        <div class="flex items-center justify-between border-t border-stone-100 pt-3"><dt class="text-stone-500">Hali</dt><dd><x-status-badge :status="$summary->status()" /></dd></div>
                    @endif
                </dl>
                <a href="{{ route('admin.participants.payments.index', $participant) }}" class="btn-primary mt-4 w-full"><x-icon name="banknote" class="size-4" /> Rekodi Mchango</a>
            </section>

        </aside>
    </div>
</x-layouts.admin>
