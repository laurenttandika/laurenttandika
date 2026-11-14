@php use App\Support\Money; @endphp
<x-layouts.admin title="Matukio">
    <x-page-heading title="Matukio" subtitle="{{ number_format($memberCount) }} wanachama">
        @can('create', App\Models\Event::class)
            <x-slot:actions>
                <a href="{{ route('admin.events.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Tukio Jipya</a>
            </x-slot:actions>
        @endcan
    </x-page-heading>

    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($events as $event)
            @php($eventTotals = $totals[$event->id])
            @php($progress = $eventTotals->progressPercentage())
            <a href="{{ route('admin.events.show', $event) }}" class="card block p-5 transition hover:border-burgundy-300 hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="heading-serif text-xl">{{ $event->name }}</h2>
                    <x-mode-badge :mode="$event->contribution_mode" />
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="text-xs text-stone-500">Washiriki</dt><dd class="font-semibold">{{ number_format($eventTotals->participants) }}</dd></div>
                    <div><dt class="text-xs text-stone-500">Imepokelewa</dt><dd class="font-semibold whitespace-nowrap">{{ Money::tzs($eventTotals->receivedTotal) }}</dd></div>
                    <div><dt class="text-xs text-stone-500">Iliyobaki</dt><dd class="font-semibold whitespace-nowrap">{{ Money::tzs($eventTotals->remaining()) }}</dd></div>
                </dl>
                @if ($progress !== null)
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-stone-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-burgundy-700 to-gold-500" style="width: {{ $progress }}%"></div>
                    </div>
                @endif
                <x-deadlines :event="$event" :registration="false" class="mt-3" />
                <p class="mt-3 flex flex-wrap gap-2 text-xs">
                    @unless ($event->is_published)<span class="rounded-full bg-stone-100 px-2 py-0.5 text-stone-600">Halionekani</span>@endunless
                    @if ($event->self_registration)
                        <span @class(['rounded-full px-2 py-0.5', 'bg-emerald-50 text-emerald-700' => $event->isRegistrationOpen(), 'bg-stone-100 text-stone-600' => ! $event->isRegistrationOpen()])>
                            {{ $event->isRegistrationOpen() ? 'Usajili wazi' : 'Usajili umefungwa' }}
                        </span>
                    @endif
                </p>
            </a>
        @empty
            <div class="card p-8 text-center text-stone-500 md:col-span-2">
                Hakuna matukio bado.
            </div>
        @endforelse
    </div>
</x-layouts.admin>
