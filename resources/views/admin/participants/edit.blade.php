<x-layouts.admin title="Hariri Mshiriki">
    <a href="{{ route('admin.participants.show', $participant) }}" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-stone-600 hover:text-burgundy-700"><x-icon name="arrow-left" class="size-4" /> {{ $participant->full_name }}</a>

    <x-page-heading title="Hariri Taarifa" subtitle="{{ $participant->registration_reference }}" />

    <form method="POST" action="{{ route('admin.participants.update', $participant) }}" enctype="multipart/form-data"
          class="card max-w-2xl space-y-6 p-6 sm:p-8"
          x-data="submitOnce('Hifadhi mabadiliko ya taarifa za mshiriki huyu?')" @submit="submit" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="full_name" class="form-label">Jina Kamili</label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $participant->full_name) }}" required maxlength="150"
                   @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
            <x-field-error name="full_name" />
        </div>

        <div>
            <label for="phone_number" class="form-label">Namba ya Simu</label>
            <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number', $participant->displayPhoneNumber()) }}" required maxlength="20"
                   @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
            <x-field-error name="phone_number" />
        </div>

        <div>
            <label for="required_amount" class="form-label">Kiasi Kinachotakiwa (TZS)</label>
            <input id="required_amount" name="required_amount" type="text" inputmode="numeric" value="{{ old('required_amount', $participant->contribution?->required_amount ?? 0) }}" required
                   @class(['form-input', 'form-input-error' => $errors->has('required_amount')])>
            <p class="form-hint">Badilisha tu kwa makubaliano maalum (mf. msamaha au punguzo).</p>
            <x-field-error name="required_amount" />
        </div>

        <label class="flex items-start gap-3">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent', $participant->public_display_consent))>
            <span class="text-sm">Mshiriki amekubali jina lake na mchango wake vionyeshwe hadharani. Badilisha tu kwa ombi la mshiriki mwenyewe.</span>
        </label>

        @can('replaceDocument', $participant)
            @include('participant._document-input', ['required' => false])
        @else
            <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm text-stone-600">Kubadilisha kitambulisho kunaruhusiwa kwa Msimamizi Mkuu pekee.</p>
        @endcan

        <div class="flex flex-col gap-3 sm:flex-row">
            <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi Mabadiliko</button>
            <a href="{{ route('admin.participants.show', $participant) }}" class="btn-secondary">Ghairi</a>
        </div>
    </form>
</x-layouts.admin>
