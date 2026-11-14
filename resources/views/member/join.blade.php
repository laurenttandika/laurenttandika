@php use App\Enums\ContributionMode; use App\Support\Money; @endphp
<x-layouts.public :title="$event->name" narrow>
    <div class="mb-6 text-center">
        <h1 class="heading-serif text-4xl">{{ $event->name }}</h1>
        <p class="mt-1 text-sm text-stone-600">
            Jisajili kama <strong>{{ auth('member')->user()->full_name }}</strong>
            @if ($event->contribution_mode === ContributionMode::Fixed) · mchango {{ Money::tzs($event->default_amount) }} @endif
        </p>
        <x-deadlines :event="$event" class="mt-3 justify-center" />
    </div>

    <form method="POST" action="{{ route('member.events.join.store', $event) }}" enctype="multipart/form-data"
          class="card space-y-5 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf

        @if ($event->contribution_mode === ContributionMode::Pledge)
            <div>
                <label for="expected_amount" class="form-label">Ahadi yako (TZS)</label>
                <input id="expected_amount" name="expected_amount" inputmode="numeric" value="{{ old('expected_amount') }}" required placeholder="mf. 50000"
                       @class(['form-input', 'form-input-error' => $errors->has('expected_amount')])>
                <x-field-error name="expected_amount" />
            </div>
        @endif

        @if ($event->requires_id)
            @include('member._document-input', ['required' => true])
        @endif

        <details class="rounded-xl bg-ivory px-4 py-3 text-sm text-stone-700">
            <summary class="cursor-pointer font-semibold text-burgundy-800">Faragha</summary>
            <p class="mt-2 leading-relaxed whitespace-pre-line">{{ $event->privacyNoticeText() }}</p>
            @if ($event->retention_deadline)
                <p class="mt-2">Vitambulisho vitafutwa: <strong>{{ $event->retention_deadline->translatedFormat('j F Y') }}</strong></p>
            @endif
        </details>

        <div class="space-y-3">
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="privacy_consent" value="1" class="form-checkbox" @checked(old('privacy_consent'))>
                <span>Nakubali taarifa zangu zitumike kwa tukio hili.</span>
            </label>
            <x-field-error name="privacy_consent" />
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent'))>
                <span>Onyesha jina langu kwenye orodha ya michango <span class="text-stone-500">(si lazima)</span></span>
            </label>
        </div>

        <button type="submit" class="btn-primary w-full text-base" :disabled="submitting"><x-icon name="check" class="size-5" /> Jisajili</button>
    </form>
</x-layouts.public>
