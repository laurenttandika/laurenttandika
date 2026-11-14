<x-layouts.public title="Jisajili" narrow>
    <div class="mb-6 text-center">
        <p class="text-sm font-semibold tracking-[0.2em] text-gold-600 uppercase">Tumsifu Yesu Kristo</p>
        <h1 class="heading-serif mt-2 text-4xl">Jisajili kwa Safari</h1>
        <p class="mt-2 text-sm text-stone-600">Jaza taarifa zako kwa usahihi. Sehemu zenye <span class="text-red-700">*</span> ni lazima.</p>
    </div>

    <form method="POST" action="{{ route('participant.register.store') }}" enctype="multipart/form-data"
          class="card space-y-6 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf

        <div>
            <label for="full_name" class="form-label">Jina Kamili <span class="text-red-700">*</span></label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="150" autocomplete="name"
                   @class(['form-input', 'form-input-error' => $errors->has('full_name')])
                   @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror>
            <x-field-error name="full_name" />
        </div>

        <div>
            <label for="phone_number" class="form-label">Namba ya Simu <span class="text-red-700">*</span></label>
            <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" required maxlength="20" autocomplete="tel" placeholder="07XX XXX XXX"
                   @class(['form-input', 'form-input-error' => $errors->has('phone_number')])
                   aria-describedby="phone_number-hint @error('phone_number') phone_number-error @enderror">
            <p id="phone_number-hint" class="form-hint">Mfano: 0712345678, 0612345678 au +255712345678</p>
            <x-field-error name="phone_number" />
        </div>

        @include('participant._document-input', ['required' => true])

        <div class="rounded-2xl border border-gold-300/60 bg-gold-50/60 p-4 sm:p-5">
            <h2 class="flex items-center gap-2 text-sm font-bold text-burgundy-800"><x-icon name="shield-check" class="size-4" /> Taarifa ya Faragha</h2>
            <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-stone-700">{{ $privacyNotice }}</p>
            @if ($retentionDeadline)
                <p class="mt-2 text-sm text-stone-700">Taarifa zitafutwa ifikapo: <strong>{{ $retentionDeadline->translatedFormat('j F Y') }}</strong>.</p>
            @endif
        </div>

        <div class="space-y-4">
            <label class="flex items-start gap-3">
                <input type="checkbox" name="privacy_consent" value="1" class="form-checkbox" required @checked(old('privacy_consent'))>
                <span class="text-sm">
                    <strong>Ninakubali</strong> taarifa zangu za usajili na kitambulisho changu vikusanywe na kutumika kwa ajili ya kuandaa Safari ya UWAKA kwenda Morogoro. <span class="text-red-700">*</span>
                </span>
            </label>
            <x-field-error name="privacy_consent" />

            <label class="flex items-start gap-3">
                <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent'))>
                <span class="text-sm">
                    <strong>(Si lazima)</strong> Ninakubali jina langu na maendeleo ya mchango wangu ({{ \App\Support\Money::tzs($contributionAmount) }}) yaonyeshwe kwenye orodha ya umma ya michango. Namba ya simu na kitambulisho havitaonyeshwa kamwe.
                </span>
            </label>
        </div>

        <button type="submit" class="btn-primary w-full text-base" :disabled="submitting">
            <x-icon name="check" class="size-5" />
            <span x-text="submitting ? 'Inawasilisha...' : 'Wasilisha'">Wasilisha</span>
        </button>
    </form>
</x-layouts.public>
