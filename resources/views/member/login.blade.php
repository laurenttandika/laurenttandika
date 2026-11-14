<x-layouts.public title="Ingia" narrow>
    <div class="card mx-auto max-w-md p-6 sm:p-8">
        <div class="text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-burgundy-50 text-burgundy-700"><x-icon name="user" class="size-6" /></span>
            <h1 class="heading-serif mt-4 text-3xl">Ingia</h1>
            @php($joining = $joiningEvent ?? null)
            @if ($joining)
                <p class="mt-1 text-sm text-stone-600">Ingia ili ujiunge na <strong>{{ $joining->name }}</strong>.</p>
            @endif
        </div>

        <form method="POST" action="{{ route('member.login.store') }}" class="mt-6 space-y-4" x-data="submitOnce()" @submit="submit">
            @csrf
            @if ($joining)<input type="hidden" name="tukio" value="{{ $joining->slug }}">@endif
            <div>
                <label for="phone_number" class="form-label">Namba ya Simu</label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" required autofocus autocomplete="username" placeholder="07XX XXX XXX"
                       @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
                <x-field-error name="phone_number" />
            </div>
            <div>
                <label for="password" class="form-label">Nenosiri</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input">
                <p class="form-hint">Kama hukuchagua nenosiri, tumia <strong>{{ \App\Models\Member::DEFAULT_PASSWORD }}</strong>.</p>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="form-checkbox"> Nikumbuke
            </label>
            <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="log-in" class="size-4" /> Ingia</button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">
            Huna akaunti?
            @if ($joining)
                <a href="{{ route('events.join', $joining) }}" class="font-semibold text-burgundy-700 hover:underline">Jiunge hapa</a>
            @else
                <a href="{{ route('member.signup') }}" class="font-semibold text-burgundy-700 hover:underline">Fungua akaunti</a>
            @endif
        </p>
        <p class="mt-2 text-center text-xs text-stone-500">Umesahau nenosiri? Wasiliana na msimamizi.</p>
    </div>
</x-layouts.public>
