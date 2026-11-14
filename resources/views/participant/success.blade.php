<x-layouts.public title="Usajili Umefanikiwa" narrow>
    <div class="card overflow-hidden">
        <div class="bg-burgundy-700 px-6 py-8 text-center text-white">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-white/15"><x-icon name="circle-check" class="size-8" /></span>
            <h1 class="mt-4 font-serif text-3xl font-semibold">Usajili Wako Umefanikiwa!</h1>
            <p class="mt-2 text-burgundy-100">Tumsifu Yesu Kristo, {{ $participant->full_name }}.</p>
        </div>

        <div class="space-y-6 p-6 sm:p-8">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-ivory p-4">
                    <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">Namba ya Usajili</dt>
                    <dd class="mt-1 font-mono text-xl font-bold tracking-wider text-burgundy-800">{{ $participant->registration_reference }}</dd>
                </div>
                <div class="rounded-xl bg-ivory p-4">
                    <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">Jina la Mshiriki</dt>
                    <dd class="mt-1 text-lg font-semibold">{{ $participant->full_name }}</dd>
                </div>
            </dl>

            <p class="text-sm text-stone-700">Usajili wako umepokelewa. Wasimamizi watarekodi michango yako kadri unavyolipa. Hifadhi namba yako ya usajili kwa kumbukumbu.</p>

            <div class="rounded-2xl border border-gold-300 bg-gold-50 p-4 sm:p-5" x-data="copyText(@js($editUrl))">
                <h2 class="flex items-center gap-2 text-sm font-bold text-burgundy-800"><x-icon name="link" class="size-4" /> Kiungo Chako Binafsi cha Kuhariri</h2>
                <p class="mt-1 text-sm text-stone-700">Tumia kiungo hiki kuhariri jina, namba ya simu au kitambulisho chako baadaye.</p>
                <div class="mt-3 rounded-lg border border-stone-200 bg-white px-3 py-2 font-mono text-xs break-all text-stone-700 select-all">{{ $editUrl }}</div>
                <button type="button" class="btn-gold mt-3 w-full sm:w-auto" @click="copy">
                    <x-icon name="copy" class="size-4" />
                    <span x-text="copied ? 'Kimenakiliwa!' : 'Nakili Kiungo'">Nakili Kiungo</span>
                </button>
                <p class="mt-3 flex items-start gap-2 text-xs text-red-800">
                    <x-icon name="triangle-alert" class="mt-0.5 size-4" />
                    <span><strong>Muhimu:</strong> Weka kiungo hiki kwa siri. Mtu yeyote mwenye kiungo hiki na nenosiri la usajili anaweza kuhariri taarifa zako. Usikishiriki kwenye makundi ya WhatsApp. Kikipotea, wasiliana na msimamizi.</span>
                </p>
            </div>

            <a href="{{ route('home') }}" class="btn-secondary w-full"><x-icon name="house" class="size-4" /> Rudi Mwanzo</a>
        </div>
    </div>
</x-layouts.public>
