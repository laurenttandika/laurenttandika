@php use App\Enums\MembershipStatus; use App\Support\Money; @endphp
<x-layouts.public :title="$event->name" narrow>
    <x-member-nav />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="heading-serif text-3xl">{{ $event->name }}</h1>
        <x-status-badge :status="$participant->status" />
    </div>

    @if ($participant->status === MembershipStatus::Pending)
        <div class="card mb-6 flex items-start gap-3 border-amber-200 bg-amber-50/60 p-5">
            <x-icon name="clock" class="mt-0.5 size-6 text-amber-700" />
            <div>
                <p class="font-semibold text-amber-900">Inasubiri Idhini</p>
                <p class="mt-1 text-sm text-amber-900">Maombi yako ya kujiunga yamepokelewa. Tafadhali subiri idhini ya msimamizi.</p>
            </div>
        </div>
    @elseif ($participant->status === MembershipStatus::Rejected)
        <div class="card mb-6 flex items-start gap-3 border-red-200 bg-red-50/60 p-5">
            <x-icon name="circle-x" class="mt-0.5 size-6 text-red-700" />
            <div>
                <p class="font-semibold text-red-900">Maombi hayakukubaliwa</p>
                @if ($participant->rejection_reason)
                    <p class="mt-1 text-sm text-red-900">Sababu: {{ $participant->rejection_reason }}</p>
                @endif
                <p class="mt-1 text-sm text-red-900">Kwa maswali, wasiliana na msimamizi.</p>
            </div>
        </div>
    @endif

    @if ($missingDocuments !== [] && ! $participant->isRejected())
        <form method="POST" action="{{ route('member.events.update', $event) }}" enctype="multipart/form-data"
              class="card mb-6 space-y-4 border-gold-300 p-5 sm:p-6" x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="public_display_consent" value="{{ $participant->public_display_consent ? 1 : 0 }}">
            <div class="flex items-start gap-3">
                <x-icon name="upload" class="mt-0.5 size-6 text-gold-600" />
                <div>
                    <h2 class="font-semibold">Pakia nyaraka zinazohitajika</h2>
                    <p class="text-sm text-stone-600">Tukio hili linahitaji nyaraka ambazo bado hujapakia.</p>
                </div>
            </div>
            @foreach ($missingDocuments as $type)
                @include('member._document-input', ['event' => $event, 'type' => $type, 'required' => true])
            @endforeach
            <button type="submit" class="btn-primary w-full py-3 text-base" :disabled="submitting"><x-icon name="upload" class="size-5" /> Pakia</button>
        </form>
    @endif

    @if ($participant->isApproved())
        <x-deadlines :event="$event" :registration="false" class="mb-4" />

        <div class="card mb-6 grid grid-cols-3 divide-x divide-stone-100 text-center">
            <div class="p-4">
                <p class="text-xs text-stone-500">Kilicholipwa</p>
                <p class="mt-1 font-bold text-emerald-700 tabular-nums">{{ Money::tzs($summary->paidAmount) }}</p>
            </div>
            @if ($summary->hasObligation())
                <div class="p-4">
                    <p class="text-xs text-stone-500">{{ $event->contribution_mode->expectedLabel() }}</p>
                    <p class="mt-1 font-bold tabular-nums">{{ Money::tzs($summary->expectedAmount) }}</p>
                </div>
                <div class="p-4">
                    <p class="text-xs text-stone-500">{{ $summary->credit() > 0 ? 'Ziada' : 'Salio' }}</p>
                    <p class="mt-1 font-bold tabular-nums">{{ Money::tzs($summary->credit() ?: $summary->balance()) }}</p>
                </div>
            @endif
        </div>

        @if ($summary->status())
            <p class="mb-4 text-sm">Hali ya mchango: <x-status-badge :status="$summary->status()" /></p>
        @endif

        <section class="card mb-6">
            <h2 class="border-b border-stone-200 px-4 py-3 font-semibold">Malipo</h2>
            <ul class="divide-y divide-stone-100">
                @forelse ($participant->payments as $payment)
                    <li class="flex items-center justify-between px-4 py-3 text-sm">
                        <span>{{ $payment->payment_date->format('d/m/Y') }} · {{ $payment->payment_method->label() }}</span>
                        <span class="font-semibold tabular-nums">{{ Money::tzs($payment->amount) }}</span>
                    </li>
                @empty
                    <li class="px-4 py-5 text-center text-sm text-stone-500">Hakuna malipo bado.</li>
                @endforelse
            </ul>
        </section>
    @endif

    <form method="POST" action="{{ route('member.events.update', $event) }}" enctype="multipart/form-data" class="card space-y-4 p-5 sm:p-6" x-data="submitOnce()" @submit="submit">
        @csrf
        @method('PUT')
        <p class="text-xs text-stone-500">Namba ya usajili: <span class="font-mono">{{ $participant->registration_reference }}</span></p>

        <label class="flex items-start gap-3 text-sm">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox mt-0.5" @checked(old('public_display_consent', $participant->public_display_consent))>
            <span>Onyesha jina langu kwenye orodha ya michango</span>
        </label>

        @foreach ($event->requiredDocumentTypes() as $type)
            @continue(in_array($type, $missingDocuments, true))
            <div class="rounded-xl bg-ivory px-4 py-3 text-sm">
                <p class="flex items-center gap-2 text-emerald-700"><x-icon name="check" class="size-4" /> {{ $event->documentLabel($type) }}: imepokelewa</p>
                @if ($canReplaceDocuments)
                    <div class="mt-3">
                        @include('member._document-input', ['event' => $event, 'type' => $type, 'required' => false, 'label' => 'Badilisha '.mb_strtolower($event->documentLabel($type))])
                    </div>
                @else
                    <p class="mt-1 text-xs text-stone-500">Kwa usalama, kubadilisha nyaraka zilizopakiwa kunafanywa kwa msaada wa msimamizi.</p>
                @endif
            </div>
        @endforeach

        <button type="submit" class="btn-secondary" :disabled="submitting">Hifadhi</button>
    </form>
</x-layouts.public>
