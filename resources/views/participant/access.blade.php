<x-layouts.public title="Ingia kwa Usajili" narrow>
    <div class="card p-6 sm:p-8">
        <div class="text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-burgundy-50 text-burgundy-700"><x-icon name="key-round" class="size-7" /></span>
            <h1 class="heading-serif mt-4 text-3xl">Nenosiri la Usajili</h1>
            <p class="mt-2 text-sm text-stone-600">Weka nenosiri ulilopewa na viongozi wa UWAKA ili kujisajili au kuhariri usajili wako.</p>
        </div>

        @if (! $registrationOpen)
            <p class="mt-6 rounded-xl bg-gold-50 px-4 py-3 text-sm text-gold-700">Usajili wa Safari Umefungwa. Washiriki waliokwisha jisajili bado wanaweza kuhariri taarifa zao kwa kutumia kiungo chao binafsi.</p>
        @endif

        @if (! $isConfigured)
            <p class="mt-6 rounded-xl bg-stone-100 px-4 py-3 text-sm text-stone-700">Usajili bado haujaandaliwa na wasimamizi. Tafadhali jaribu tena baadaye.</p>
        @else
            <form method="POST" action="{{ route('participant.access.store') }}" class="mt-6 space-y-5" x-data="submitOnce()" @submit="submit">
                @csrf
                <div>
                    <label for="password" class="form-label">Nenosiri</label>
                    <input id="password" name="password" type="password" required autocomplete="off" autofocus
                           @class(['form-input', 'form-input-error' => $errors->has('password')])
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <x-field-error name="password" />
                </div>
                <button type="submit" class="btn-primary w-full" :disabled="submitting">
                    <x-icon name="log-in" class="size-4" />
                    <span x-text="submitting ? 'Inaingia...' : 'Endelea'">Endelea</span>
                </button>
            </form>
        @endif
    </div>
</x-layouts.public>
