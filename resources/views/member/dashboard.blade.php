@php use App\Support\Money; @endphp
<x-layouts.public title="Akaunti" narrow>
    <x-member-nav />

    <h1 class="heading-serif mb-4 text-3xl">Tumsifu Yesu Kristo, {{ strtok($member->full_name, ' ') }}</h1>

    <section class="space-y-3">
        @forelse ($participations as $participation)
            @php($summary = $participation->contributionSummary())
            <a href="{{ route('member.events.show', $participation->event) }}" class="card flex items-center justify-between gap-3 p-4 transition hover:border-burgundy-300">
                <div class="min-w-0">
                    <p class="font-semibold">{{ $participation->event->name }}</p>
                    <x-deadlines :event="$participation->event" :registration="false" class="mt-1" />
                    @if ($participation->isApproved())
                        <p class="mt-1 text-sm text-stone-600">
                            {{ Money::tzs($summary->paidAmount) }}
                            @if ($summary->hasObligation())<span class="text-stone-400">/ {{ Money::tzs($summary->expectedAmount) }}</span>@endif
                        </p>
                    @endif
                    @if ($participation->missingDocumentTypes() !== [] && ! $participation->isRejected())
                        <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-gold-700"><x-icon name="upload" class="size-3.5" /> Pakia nyaraka zinazohitajika</p>
                    @endif
                </div>
                @if (! $participation->isApproved())
                    <x-status-badge :status="$participation->status" />
                @elseif ($summary->status())
                    <x-status-badge :status="$summary->status()" />
                @endif
            </a>
        @empty
            <p class="card p-6 text-center text-sm text-stone-500">Bado hujajiunga na tukio lolote.</p>
        @endforelse
    </section>

    @if ($openEvents->isNotEmpty())
        <h2 class="heading-serif mt-8 mb-3 text-2xl">Jiunge</h2>
        <section class="space-y-3">
            @foreach ($openEvents as $event)
                <div class="card flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="font-semibold">{{ $event->name }}</p>
                        <p class="text-xs text-stone-500">{{ $event->contribution_mode->label() }}@if ($event->event_date) · {{ $event->event_date->translatedFormat('j F Y') }}@endif</p>
                        <x-deadlines :event="$event" class="mt-1" />
                    </div>
                    <a href="{{ route('events.join', $event) }}" class="btn-primary btn-sm"><x-icon name="user-plus" class="size-4" /> Jiunge</a>
                </div>
            @endforeach
        </section>
    @endif
</x-layouts.public>
