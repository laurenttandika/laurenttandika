@php use App\Support\Money; @endphp
<x-layouts.admin :title="$participant->full_name">
    <a href="{{ route('admin.participants.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-stone-600 hover:text-burgundy-700"><x-icon name="arrow-left" class="size-4" /> Washiriki</a>

    <x-page-heading :title="$participant->full_name" subtitle="Namba ya usajili: {{ $participant->registration_reference }}">
        <x-slot:actions>
            <a href="{{ route('admin.participants.payments.index', $participant) }}" class="btn-primary"><x-icon name="banknote" class="size-4" /> Rekodi Mchango</a>
            <a href="{{ route('admin.participants.edit', $participant) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" /> Hariri Taarifa</a>
        </x-slot:actions>
    </x-page-heading>

    @if ($newEditLink)
        <div class="mb-6 rounded-2xl border border-gold-300 bg-gold-50 p-5" x-data="copyText(@js($newEditLink))">
            <h2 class="flex items-center gap-2 font-bold text-burgundy-800"><x-icon name="link" class="size-4" /> Kiungo Kipya cha Kuhariri</h2>
            <p class="mt-1 text-sm text-stone-700">Kiungo hiki kinaonyeshwa mara moja tu. Mpatie mshiriki kwa njia binafsi (si kwenye kundi).</p>
            <div class="mt-3 rounded-lg border border-stone-200 bg-white px-3 py-2 font-mono text-xs break-all select-all">{{ $newEditLink }}</div>
            <button type="button" class="btn-gold mt-3" @click="copy"><x-icon name="copy" class="size-4" /><span x-text="copied ? 'Kimenakiliwa!' : 'Nakili Kiungo'">Nakili Kiungo</span></button>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5 sm:p-6">
                <h2 class="heading-serif text-xl">Taarifa za Mshiriki</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs text-stone-500 uppercase">Jina Kamili</dt><dd class="font-medium">{{ $participant->full_name }}</dd></div>
                    <div><dt class="text-xs text-stone-500 uppercase">Namba ya Simu</dt><dd class="font-medium"><a href="tel:{{ $participant->phone_number }}" class="hover:underline">{{ $participant->displayPhoneNumber() }}</a></dd></div>
                    <div><dt class="text-xs text-stone-500 uppercase">Namba ya Usajili</dt><dd class="font-mono font-semibold text-burgundy-800">{{ $participant->registration_reference }}</dd></div>
                    <div><dt class="text-xs text-stone-500 uppercase">Tarehe ya Usajili</dt><dd class="font-medium">{{ $participant->registered_at->translatedFormat('j F Y, H:i') }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-stone-500 uppercase">Ridhaa ya Kuonyeshwa Hadharani</dt>
                        <dd class="font-medium">{{ $participant->public_display_consent ? 'Ndiyo' : 'Hapana' }}
                            @if ($participant->consent_recorded_at)<span class="text-xs text-stone-500">(ilirekodiwa {{ $participant->consent_recorded_at->format('d/m/Y H:i') }})</span>@endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="card p-5 sm:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="heading-serif text-xl">Kitambulisho</h2>
                    @if ($participant->identityDocument)
                        <div class="flex gap-2">
                            <a href="{{ route('admin.participants.document', $participant) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" class="size-4" /> Fungua</a>
                            <a href="{{ route('admin.participants.document', [$participant, 'download' => 1]) }}" class="btn-secondary btn-sm"><x-icon name="download" class="size-4" /> Pakua</a>
                        </div>
                    @endif
                </div>
                @if ($document = $participant->identityDocument)
                    <p class="mt-1 text-xs text-stone-500">{{ $document->original_filename }} · {{ $document->humanFileSize() }} · kilipakiwa {{ $document->uploaded_at->format('d/m/Y H:i') }}</p>
                    <div class="mt-4 overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                        @if ($document->isImage())
                            <img src="{{ route('admin.participants.document', $participant) }}" alt="Kitambulisho cha {{ $participant->full_name }}" class="mx-auto max-h-[28rem] w-auto object-contain" loading="lazy">
                        @else
                            <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                                <x-icon name="file-text" class="size-10 text-burgundy-600" />
                                <p class="text-sm text-stone-600">Kitambulisho ni faili la PDF.</p>
                                <a href="{{ route('admin.participants.document', $participant) }}" target="_blank" rel="noopener" class="btn-primary btn-sm">Fungua PDF</a>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="mt-3 text-sm text-stone-500">Hakuna kitambulisho kilichopakiwa.</p>
                @endif
            </section>

            <section class="card">
                <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                    <h2 class="heading-serif text-xl">Historia ya Malipo</h2>
                    <a href="{{ route('admin.participants.payments.index', $participant) }}" class="text-sm font-semibold text-burgundy-700 hover:underline">Simamia malipo</a>
                </div>
                @include('admin.payments._list', ['payments' => $participant->payments, 'actions' => false])
            </section>

            <section class="card">
                <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Historia ya Shughuli</h2>
                <ul class="divide-y divide-stone-100">
                    @forelse ($activity as $log)
                        <li class="px-5 py-3 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="font-medium">{{ $log->actionLabel() }}</p>
                                <p class="text-xs text-stone-500">{{ $log->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <p class="text-xs text-stone-500">{{ $log->admin?->name ?? 'Mshiriki mwenyewe' }}</p>
                            @include('admin.activity._changes', ['log' => $log])
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-stone-500">Hakuna shughuli zilizorekodiwa.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="heading-serif text-xl">Mchango</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Kinachotakiwa</dt><dd class="font-semibold">{{ Money::tzs($summary->requiredAmount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Kilicholipwa</dt><dd class="font-semibold text-emerald-700">{{ Money::tzs($summary->paidAmount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Salio</dt><dd class="font-semibold">{{ Money::tzs($summary->balance()) }}</dd></div>
                    @if ($summary->credit() > 0)
                        <div class="flex justify-between"><dt class="text-stone-500">Ziada (credit)</dt><dd class="font-semibold text-emerald-700">{{ Money::tzs($summary->credit()) }}</dd></div>
                    @endif
                    <div class="flex items-center justify-between border-t border-stone-100 pt-3"><dt class="text-stone-500">Hali</dt><dd><x-status-badge :status="$summary->status()" /></dd></div>
                </dl>
            </section>

            <section class="card p-5">
                <h2 class="heading-serif text-xl">Kiungo cha Kuhariri</h2>
                <p class="mt-2 text-sm text-stone-600">
                    @if ($activeEditToken)
                        Kipo kiungo kinachofanya kazi
                        @if ($activeEditToken->expires_at) hadi {{ $activeEditToken->expires_at->format('d/m/Y') }}@endif.
                    @else
                        Hakuna kiungo kinachofanya kazi kwa sasa.
                    @endif
                </p>

                <form method="POST" action="{{ route('admin.participants.edit-link.store', $participant) }}" class="mt-4 space-y-3"
                      x-data="submitOnce('Kutengeneza kiungo kipya kutasitisha viungo vyote vya zamani. Endelea?')" @submit="submit">
                    @csrf
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="identity_verified" value="1" class="form-checkbox" required>
                        <span>Nimethibitisha utambulisho wa mshiriki (mf. kwa kupiga simu kwenye namba iliyosajiliwa au kuonana ana kwa ana).</span>
                    </label>
                    <x-field-error name="identity_verified" />
                    <button type="submit" class="btn-gold w-full" :disabled="submitting"><x-icon name="refresh-ccw" class="size-4" /> Tengeneza Kiungo Kipya</button>
                </form>

                @if ($activeEditToken)
                    <form method="POST" action="{{ route('admin.participants.edit-link.destroy', $participant) }}" class="mt-2"
                          x-data="submitOnce('Sitisha viungo vyote vya kuhariri vya mshiriki huyu?')" @submit="submit">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary w-full" :disabled="submitting"><x-icon name="x" class="size-4" /> Sitisha Kiungo</button>
                    </form>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.admin>
