<x-layouts.public title="Nenosiri" narrow>
    @if ($member->must_change_password)
        <h1 class="heading-serif mb-2 text-3xl">Karibu, {{ strtok($member->full_name, ' ') }}</h1>
        <p class="mb-6 text-sm text-stone-600">Weka nenosiri lako jipya ili kuendelea.</p>
    @else
        <x-member-nav />
    @endif

    <form method="POST" action="{{ route('member.password.update') }}" class="card space-y-4 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="current_password" class="form-label">Nenosiri la sasa</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   @class(['form-input', 'form-input-error' => $errors->has('current_password')])>
            <x-field-error name="current_password" />
        </div>
        <div>
            <label for="password" class="form-label">Nenosiri jipya</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                   @class(['form-input', 'form-input-error' => $errors->has('password')])>
            <p class="form-hint">Angalau herufi 8. Lisiwe jina lako.</p>
            <x-field-error name="password" />
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Rudia nenosiri jipya</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
        </div>
        <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="key-round" class="size-4" /> Hifadhi</button>
    </form>

    @if ($member->must_change_password)
        <form method="POST" action="{{ route('member.logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm text-stone-500 hover:text-burgundy-700">Toka</button>
        </form>
    @endif
</x-layouts.public>
