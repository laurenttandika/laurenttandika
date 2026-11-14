@php use App\Support\Money; @endphp
<x-layouts.public>
    <section class="text-center">
        <x-cross class="mx-auto h-12 w-9 text-burgundy-700" />
        <p class="mt-4 text-xs font-semibold tracking-[0.25em] text-gold-600 uppercase">Tumsifu Yesu Kristo</p>
        <h1 class="heading-serif mt-2 text-4xl sm:text-5xl">{{ $appName }}</h1>
        <p class="mt-2 text-stone-600">Matukio na michango</p>
    </section>

    <section class="mt-10 grid gap-4 md:grid-cols-2" aria-label="Matukio">
        @forelse ($events as $event)
            @php($eventTotals = $totals[$event->id])
            @php($progress = $eventTotals->progressPercentage())
            <article class="card flex flex-col p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="heading-serif text-2xl">{{ $event->name }}</h2>
                        @if ($event->event_date)
                            <p class="mt-0.5 text-sm text-stone-500">{{ $event->event_date->translatedFormat('j F Y') }}</p>
                        @endif
                    </div>
                    <x-mode-badge :mode="$event->contribution_mode" />
                </div>
                <x-deadlines :event="$event" class="mt-3" />

                <p class="mt-4 text-2xl font-bold tabular-nums">{{ Money::tzs($eventTotals->receivedTotal) }}</p>
                <p class="text-sm text-stone-500">imepokelewa · washiriki {{ number_format($eventTotals->participants) }}</p>

                @if ($progress !== null)
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-stone-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-burgundy-700 to-gold-500" style="width: {{ $progress }}%"></div>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="{{ route('events.show', $event) }}" class="btn-secondary flex-1">Angalia</a>
                    @if ($event->acceptsSelfRegistration())
                        <a href="{{ route('member.events.join', $event) }}" class="btn-primary flex-1"><x-icon name="user-plus" class="size-4" /> Jisajili</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="card p-8 text-center text-stone-500 md:col-span-2">Hakuna matukio kwa sasa.</p>
        @endforelse
    </section>
</x-layouts.public>
