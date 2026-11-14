<div class="mb-6">
    <p class="flex flex-wrap items-center gap-2 text-sm text-stone-500">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-burgundy-700">Matukio</a>
        <span class="text-stone-300">/</span>
        <a href="{{ route('admin.events.participants.index', $event) }}" class="hover:text-burgundy-700">{{ $event->name }}</a>
    </p>
    <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
        <h1 class="heading-serif text-3xl">{{ $participant->member->full_name }}</h1>
        <nav class="flex flex-wrap gap-2">
            @foreach ([
                ['admin.participants.show', 'Taarifa', 'user'],
                ['admin.participants.payments.index', 'Malipo', 'banknote'],
                ['admin.participants.edit', 'Hariri', 'pencil'],
            ] as [$route, $label, $icon])
                <a href="{{ route($route, $participant) }}" @class(['btn-sm', 'btn-primary' => request()->routeIs($route), 'btn-secondary' => ! request()->routeIs($route)])><x-icon :name="$icon" class="size-4" /> {{ $label }}</a>
            @endforeach
        </nav>
    </div>
</div>
