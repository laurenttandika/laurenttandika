<x-layouts.public>
    <section class="relative overflow-hidden rounded-3xl border border-stone-200 bg-white px-6 py-12 text-center shadow-sm sm:px-12 sm:py-16">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-gold-50 to-transparent"></div>
        <div class="relative">
            <x-cross class="mx-auto h-14 w-10 text-burgundy-700" />
            <p class="mt-6 text-sm font-semibold tracking-[0.25em] text-gold-600 uppercase">Tumsifu Yesu Kristo (TYK)</p>
            <h1 class="heading-serif mt-3 text-4xl sm:text-6xl">{{ $appName }}</h1>
            <p class="mt-3 font-serif text-xl text-stone-600 italic sm:text-2xl">Safari ya Uinjilishaji kwa Njia ya Uimbaji</p>

            <div class="mx-auto mt-8 max-w-xl border-t border-gold-300/60 pt-8 text-base leading-relaxed text-stone-700 sm:text-lg">
                <p class="font-serif text-2xl font-semibold text-burgundy-800">Tumsifu Yesu Kristo!</p>
                <p class="mt-2">Karibu kwenye mfumo wa usajili na ufuatiliaji wa michango ya Safari ya UWAKA kwenda Morogoro.</p>
            </div>

            <dl class="mx-auto mt-8 flex max-w-md flex-wrap justify-center gap-3 text-sm">
                <div class="rounded-full bg-burgundy-50 px-4 py-2 text-burgundy-800">
                    <dt class="sr-only">Mchango</dt>
                    <dd>Mchango: <strong>{{ \App\Support\Money::tzs($contributionAmount) }}</strong></dd>
                </div>
                @if ($tripDate)
                    <div class="rounded-full bg-gold-50 px-4 py-2 text-gold-700">
                        <dt class="sr-only">Tarehe ya safari</dt>
                        <dd>Safari: <strong>{{ $tripDate->translatedFormat('j F Y') }}</strong></dd>
                    </div>
                @endif
            </dl>
        </div>
    </section>

    <section class="mt-8 grid gap-4 sm:grid-cols-3" aria-label="Chaguo kuu">
        <a href="{{ route('participant.register') }}" class="group card flex flex-col p-6 transition hover:border-burgundy-300 hover:shadow-md">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-burgundy-700 text-white"><x-icon name="user-plus" class="size-6" /></span>
            <h2 class="heading-serif mt-4 text-2xl">Jisajili</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">
                @if ($registrationOpen)
                    Jisajili kwa ajili ya safari. Utahitaji nenosiri la usajili.
                @else
                    Usajili wa Safari Umefungwa.
                @endif
            </p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-burgundy-700 group-hover:gap-2">Endelea <x-icon name="arrow-right" class="size-4" /></span>
        </a>

        <a href="{{ route('contributions.public') }}" class="group card flex flex-col p-6 transition hover:border-burgundy-300 hover:shadow-md">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-gold-500 text-burgundy-900"><x-icon name="wallet" class="size-6" /></span>
            <h2 class="heading-serif mt-4 text-2xl">Michango ya Safari</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">Angalia maendeleo ya michango ya washiriki.</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-burgundy-700 group-hover:gap-2">Angalia <x-icon name="arrow-right" class="size-4" /></span>
        </a>

        <a href="{{ route('admin.login') }}" class="group card flex flex-col p-6 transition hover:border-burgundy-300 hover:shadow-md">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-stone-800 text-white"><x-icon name="lock" class="size-6" /></span>
            <h2 class="heading-serif mt-4 text-2xl">Msimamizi</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">Kuingia kwa wasimamizi walioidhinishwa pekee.</p>
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-burgundy-700 group-hover:gap-2">Ingia <x-icon name="arrow-right" class="size-4" /></span>
        </a>
    </section>
</x-layouts.public>
