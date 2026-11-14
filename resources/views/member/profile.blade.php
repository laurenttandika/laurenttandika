<x-layouts.public title="Wasifu" narrow>
    <x-member-nav />

    <form method="POST" action="{{ route('member.profile.update') }}" class="card space-y-4 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="full_name" class="form-label">Jina Kamili</label>
            <input id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required maxlength="150"
                   @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
            <x-field-error name="full_name" />
        </div>
        <div>
            <label for="phone_number" class="form-label">Namba ya Simu</label>
            @if ($member->canManageSensitiveDetails())
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number', $member->displayPhoneNumber()) }}" required maxlength="20"
                       @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
                <p class="form-hint">Unaitumia kuingia. Haionyeshwi hadharani.</p>
            @else
                <input id="phone_number" type="tel" value="{{ $member->displayPhoneNumber() }}" disabled class="form-input bg-stone-50 text-stone-500">
                <p class="form-hint">Kwa usalama, kubadilisha namba ya simu kunafanywa kwa msaada wa msimamizi.</p>
            @endif
            <x-field-error name="phone_number" />
        </div>
        <div>
            <label for="email" class="form-label">Barua Pepe <span class="font-normal text-stone-500">(hiari)</span></label>
            <input id="email" name="email" type="email" value="{{ old('email', $member->email) }}" maxlength="255" autocomplete="email"
                   @class(['form-input', 'form-input-error' => $errors->has('email')])>
            <x-field-error name="email" />
        </div>
        <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi</button>
    </form>
</x-layouts.public>
