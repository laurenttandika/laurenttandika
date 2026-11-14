@props(['title' => null])
@php
    $admin = auth('admin')->user();
    $pendingApplications = \App\Models\Participant::query()->withStatus(\App\Enums\MembershipStatus::Pending)->count();
    $navigation = [
        ['route' => 'admin.dashboard', 'match' => ['admin.dashboard', 'admin.events.*', 'admin.participants.*'], 'label' => 'Matukio', 'icon' => 'calendar-days', 'visible' => true],
        ['route' => 'admin.applications.index', 'match' => ['admin.applications.*'], 'label' => 'Maombi ya Kujiunga', 'icon' => 'inbox', 'visible' => true, 'badge' => $pendingApplications],
        ['route' => 'admin.members.index', 'match' => ['admin.members.*'], 'label' => 'Wanachama', 'icon' => 'contact', 'visible' => true],
        ['route' => 'admin.activity.index', 'match' => ['admin.activity.*'], 'label' => 'Kumbukumbu', 'icon' => 'history', 'visible' => $admin->can('view-activity-logs')],
        ['route' => 'admin.settings.edit', 'match' => ['admin.settings.*'], 'label' => 'Mipangilio', 'icon' => 'settings', 'visible' => $admin->can('manage-settings')],
        ['route' => 'admin.admins.index', 'match' => ['admin.admins.*'], 'label' => 'Wasimamizi', 'icon' => 'shield-check', 'visible' => $admin->can('viewAny', \App\Models\Admin::class)],
    ];
@endphp
<!DOCTYPE html>
<html lang="sw">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-screen bg-parchment/40" x-data="{ nav: false }">
    <div class="h-1 bg-gradient-to-r from-burgundy-700 via-gold-500 to-burgundy-700"></div>

    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-stone-200 bg-white px-4 py-3 lg:hidden">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <x-cross class="h-7 w-5 text-burgundy-700" />
            <span class="font-serif text-lg font-bold text-burgundy-800">{{ $appName }}</span>
        </a>
        <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-burgundy-800 hover:bg-burgundy-50" @click="nav = true" aria-label="Fungua menyu">
            <x-icon name="menu" class="size-6" />
        </button>
    </header>

    {{-- Mobile drawer backdrop --}}
    <div x-show="nav" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="nav = false"></div>

    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform lg:translate-x-0"
           aria-label="Menyu ya msimamizi">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <x-cross class="h-9 w-7 text-burgundy-700" />
                <span class="leading-tight">
                    <span class="block font-serif text-lg font-bold text-burgundy-800">{{ $appName }}</span>
                    <span class="block text-xs text-stone-500">Msimamizi</span>
                </span>
            </a>
            <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg text-stone-500 hover:bg-stone-100 lg:hidden" @click="nav = false" aria-label="Funga menyu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @foreach ($navigation as $item)
                @continue(! $item['visible'])
                @php($active = request()->routeIs(...$item['match']))
                <a href="{{ route($item['route']) }}"
                   @class(['flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors', 'bg-burgundy-700 text-white' => $active, 'text-stone-700 hover:bg-burgundy-50 hover:text-burgundy-800' => ! $active])
                   @if ($active) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="size-5" />
                    {{ $item['label'] }}
                    @if (($item['badge'] ?? 0) > 0)
                        <span @class(['ml-auto rounded-full px-2 py-0.5 text-xs font-bold', 'bg-white text-burgundy-800' => $active, 'bg-gold-100 text-gold-700' => ! $active])>{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-stone-700 hover:bg-burgundy-50 hover:text-burgundy-800">
                <x-icon name="eye" class="size-5" /> Ukurasa wa Umma
            </a>
        </nav>

        <div class="border-t border-stone-200 p-4">
            <div class="mb-3 flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-full bg-gold-100 text-sm font-bold text-gold-700">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $admin->name }}</p>
                    <p class="truncate text-xs text-stone-500">{{ $admin->role->label() }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full">
                    <x-icon name="log-out" class="size-4" /> Toka
                </button>
            </form>
        </div>
    </aside>

    <main class="px-4 py-6 sm:px-6 lg:ml-72 lg:px-10 lg:py-10">
        <div class="mx-auto max-w-7xl">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</body>
</html>
