@props(['title' => null, 'narrow' => false])
<!DOCTYPE html>
<html lang="sw">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-screen flex-col">
    <div class="h-1 bg-gradient-to-r from-burgundy-700 via-gold-500 to-burgundy-700"></div>

    <header x-data="{ open: false }" class="border-b border-stone-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-cross class="h-8 w-6 text-burgundy-700" />
                <span class="leading-tight">
                    <span class="block font-serif text-lg font-bold tracking-wide text-burgundy-800 sm:text-xl">{{ $appName }}</span>
                    <span class="hidden text-xs text-stone-500 italic sm:block">Safari ya Uinjilishaji kwa Njia ya Uimbaji</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Menyu kuu">
                @php
                    $links = [
                        ['route' => 'home', 'label' => 'Mwanzo', 'active' => request()->routeIs('home')],
                        ['route' => 'participant.register', 'label' => 'Jisajili', 'active' => request()->routeIs('participant.*')],
                        ['route' => 'contributions.public', 'label' => 'Michango ya Safari', 'active' => request()->routeIs('contributions.public')],
                    ];
                @endphp
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}"
                       @class(['rounded-lg px-3 py-2 text-sm font-medium transition-colors', 'bg-burgundy-50 text-burgundy-800' => $link['active'], 'text-stone-700 hover:bg-stone-100' => ! $link['active']])
                       @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ route('admin.login') }}" class="ml-2 inline-flex items-center gap-1.5 rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:border-burgundy-300 hover:text-burgundy-800">
                    <x-icon name="lock" class="size-4" /> Msimamizi
                </a>
            </nav>

            <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-burgundy-800 hover:bg-burgundy-50 md:hidden"
                    @click="open = ! open" :aria-expanded="open" aria-controls="mobile-nav" aria-label="Fungua menyu">
                <span x-show="! open"><x-icon name="menu" class="size-6" /></span>
                <span x-show="open" x-cloak><x-icon name="x" class="size-6" /></span>
            </button>
        </div>

        <nav id="mobile-nav" x-show="open" x-cloak x-transition.opacity class="border-t border-stone-200 bg-white px-4 pb-4 md:hidden" aria-label="Menyu ya simu">
            <a href="{{ route('home') }}" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-base font-medium text-stone-800 hover:bg-stone-100"><x-icon name="house" /> Mwanzo</a>
            <a href="{{ route('participant.register') }}" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-base font-medium text-stone-800 hover:bg-stone-100"><x-icon name="user-plus" /> Jisajili</a>
            <a href="{{ route('contributions.public') }}" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-base font-medium text-stone-800 hover:bg-stone-100"><x-icon name="wallet" /> Michango ya Safari</a>
            <a href="{{ route('admin.login') }}" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-base font-medium text-stone-800 hover:bg-stone-100"><x-icon name="lock" /> Msimamizi</a>
        </nav>
    </header>

    <main @class(['mx-auto w-full flex-1 px-4 py-8 sm:px-6 sm:py-12', 'max-w-2xl' => $narrow, 'max-w-6xl' => ! $narrow])>
        <x-flash />
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-2 px-4 py-6 text-center text-sm text-stone-500 sm:px-6">
            <x-cross class="h-5 w-4 text-gold-500" />
            <p class="font-serif text-base text-burgundy-800 italic">Tumsifu Yesu Kristo — Milele Amina</p>
            <p>&copy; {{ now()->year }} {{ $appName }}</p>
        </div>
    </footer>
</body>
</html>
