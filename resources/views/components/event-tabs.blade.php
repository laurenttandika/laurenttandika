@props(['event'])
@php
    $tabs = [
        ['route' => 'admin.events.show', 'match' => 'admin.events.show', 'label' => 'Muhtasari', 'icon' => 'layout-dashboard', 'visible' => true],
        ['route' => 'admin.events.participants.index', 'match' => 'admin.events.participants.index', 'label' => 'Washiriki', 'icon' => 'users', 'visible' => true],
        ['route' => 'admin.events.participants.create', 'match' => 'admin.events.participants.create', 'label' => 'Ongeza', 'icon' => 'plus', 'visible' => true],
        ['route' => 'admin.events.expenses.index', 'match' => 'admin.events.expenses.*', 'label' => 'Matumizi', 'icon' => 'receipt', 'visible' => true],
        ['route' => 'admin.events.reports', 'match' => 'admin.events.reports', 'label' => 'Ripoti', 'icon' => 'download', 'visible' => true],
        ['route' => 'admin.events.edit', 'match' => 'admin.events.edit', 'label' => 'Mipangilio', 'icon' => 'settings', 'visible' => auth('admin')->user()->can('update', $event)],
    ];
@endphp
<div class="mb-6">
    <div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1">
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-stone-500 hover:text-burgundy-700">Matukio</a>
        <span class="text-stone-300">/</span>
        <h1 class="heading-serif text-2xl sm:text-3xl">{{ $event->name }}</h1>
        <x-mode-badge :mode="$event->contribution_mode" />
        @unless ($event->is_published)
            <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-600">Halionekani</span>
        @endunless
    </div>
    <nav class="-mx-4 flex gap-1 overflow-x-auto border-b border-stone-200 px-4 sm:mx-0 sm:px-0" aria-label="Tukio">
        @foreach ($tabs as $tab)
            @continue(! $tab['visible'])
            @php($active = request()->routeIs($tab['match']))
            <a href="{{ route($tab['route'], $event) }}"
               @class(['-mb-px inline-flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap', 'border-burgundy-700 text-burgundy-800' => $active, 'border-transparent text-stone-500 hover:text-burgundy-700' => ! $active])
               @if ($active) aria-current="page" @endif>
                <x-icon :name="$tab['icon']" class="size-4" /> {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
</div>
