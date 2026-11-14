<x-layouts.public title="Fungua Akaunti" narrow>
    <div class="card mx-auto max-w-md p-6 sm:p-8">
        <h1 class="heading-serif text-center text-3xl">Fungua Akaunti</h1>

        <form method="POST" action="{{ route('member.signup.store') }}" class="mt-6 space-y-4" x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            <div>
                <label for="full_name" class="form-label">Jina Kamili</label>
                <input id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="150" autocomplete="name"
                       @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
                <x-field-error name="full_name" />
            </div>
            <div>
                <label for="phone_number" class="form-label">Namba ya Simu</label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" required maxlength="20" autocomplete="tel" placeholder="07XX XXX XXX"
                       @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
                <x-field-error name="phone_number" />
            </div>
            <div>
                <label for="password" class="form-label">Nenosiri <span class="font-normal text-stone-500">(hiari)</span></label>
                <input id="password" name="password" type="password" minlength="{{ \App\Models\Member::MIN_PASSWORD_LENGTH }}" autocomplete="new-password"
                       @class(['form-input', 'form-input-error' => $errors->has('password')])>
                <p class="form-hint">Ukiacha wazi, nenosiri litakuwa <strong>{{ \App\Models\Member::DEFAULT_PASSWORD }}</strong>. Angalau herufi {{ \App\Models\Member::MIN_PASSWORD_LENGTH }}.</p>
                <x-field-error name="password" />
            </div>
            <details class="rounded-xl bg-ivory px-4 py-3 text-sm text-stone-700">
                <summary class="cursor-pointer font-semibold text-burgundy-800">Faragha</summary>
                <p class="mt-2 leading-relaxed whitespace-pre-line">{{ app(\App\Services\Settings::class)->privacyNotice() }}</p>
            </details>
            <button type="submit" class="btn-primary w-full" :disabled="submitting">Fungua Akaunti</button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">
            Una akaunti? <a href="{{ route('member.login') }}" class="font-semibold text-burgundy-700 hover:underline">Ingia</a>
        </p>
    </div>
</x-layouts.public>
