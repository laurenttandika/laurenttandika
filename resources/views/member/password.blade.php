<x-layouts.public title="Nenosiri" narrow>
    <x-member-nav />

    <p class="mb-4 text-sm text-stone-600">Si lazima kubadilisha nenosiri. Ukipenda, chagua nenosiri lako binafsi hapa.</p>

    <form method="POST" action="{{ route('member.password.update') }}" class="card space-y-4 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="current_password" class="form-label">Nenosiri la sasa</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   @class(['form-input', 'form-input-error' => $errors->has('current_password')])>
            @if ($member->uses_default_password)
                <p class="form-hint">Kama hukuchagua nenosiri, ni <strong>{{ \App\Models\Member::DEFAULT_PASSWORD }}</strong>.</p>
            @endif
            <x-field-error name="current_password" />
        </div>
        <div>
            <label for="password" class="form-label">Nenosiri jipya</label>
            <input id="password" name="password" type="password" required minlength="{{ \App\Models\Member::MIN_PASSWORD_LENGTH }}" autocomplete="new-password"
                   @class(['form-input', 'form-input-error' => $errors->has('password')])>
            <p class="form-hint">Angalau herufi {{ \App\Models\Member::MIN_PASSWORD_LENGTH }}. Lisiwe {{ \App\Models\Member::DEFAULT_PASSWORD }} wala jina lako.</p>
            <x-field-error name="password" />
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Rudia nenosiri jipya</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
        </div>
        <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="key-round" class="size-4" /> Hifadhi</button>
    </form>
</x-layouts.public>
