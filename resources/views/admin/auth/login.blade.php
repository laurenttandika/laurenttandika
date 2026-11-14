<x-layouts.public title="Kuingia kwa Msimamizi" narrow>
    <div class="card mx-auto max-w-md p-6 sm:p-8">
        <div class="text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-stone-800 text-white"><x-icon name="lock" class="size-7" /></span>
            <h1 class="heading-serif mt-4 text-3xl">Msimamizi</h1>
            <p class="mt-2 text-sm text-stone-600">Ingia kwa akaunti yako binafsi ya msimamizi.</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5" x-data="submitOnce()" @submit="submit">
            @csrf
            <div>
                <label for="email" class="form-label">Barua Pepe</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       @class(['form-input', 'form-input-error' => $errors->has('email')])>
                <x-field-error name="email" />
            </div>
            <div>
                <label for="password" class="form-label">Nenosiri</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       @class(['form-input', 'form-input-error' => $errors->has('password')])>
                <x-field-error name="password" />
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="submitting">
                <x-icon name="log-in" class="size-4" />
                <span x-text="submitting ? 'Inaingia...' : 'Ingia'">Ingia</span>
            </button>
        </form>
    </div>
</x-layouts.public>
