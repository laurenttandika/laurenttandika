@props(['title' => null, 'narrow' => false])
<!DOCTYPE html>
<html lang="sw">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-screen flex-col">
    <div class="h-1 bg-gradient-to-r from-burgundy-700 via-gold-500 to-burgundy-700"></div>

    <header class="border-b border-stone-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-cross class="h-8 w-6 text-burgundy-700" />
                <span class="leading-tight">
                    <span class="block font-serif text-lg font-bold tracking-wide text-burgundy-800 sm:text-xl">{{ $appName }}</span>
                    <span class="hidden text-xs text-stone-500 italic sm:block">Tumsifu Yesu Kristo</span>
                </span>
            </a>

            <nav class="flex items-center gap-1" aria-label="Menyu kuu">
                <a href="{{ route('home') }}" @class(['hidden rounded-lg px-3 py-2 text-sm font-medium sm:inline-flex', 'bg-burgundy-50 text-burgundy-800' => request()->routeIs('home'), 'text-stone-700 hover:bg-stone-100' => ! request()->routeIs('home')])>Mwanzo</a>
                @auth('member')
                    <a href="{{ route('member.dashboard') }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-burgundy-700 px-3 text-sm font-medium text-white hover:bg-burgundy-800">
                        <x-icon name="user" class="size-4" /> Akaunti
                    </a>
                @else
                    <a href="{{ route('member.login') }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-burgundy-700 px-3 text-sm font-medium text-white hover:bg-burgundy-800">
                        <x-icon name="log-in" class="size-4" /> Ingia
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main @class(['mx-auto w-full flex-1 px-4 py-8 sm:px-6 sm:py-12', 'max-w-2xl' => $narrow, 'max-w-6xl' => ! $narrow])>
        <x-flash />
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-2 px-4 py-6 text-center text-sm text-stone-500 sm:px-6">
            <x-cross class="h-5 w-4 text-gold-500" />
            <p class="font-serif text-base text-burgundy-800 italic">Tumsifu Yesu Kristo — Milele Amina</p>
            <a href="{{ route('admin.login') }}" class="inline-flex items-center gap-1 text-xs text-stone-400 hover:text-burgundy-700"><x-icon name="lock" class="size-3" /> Msimamizi</a>
        </div>
    </footer>
</body>
</html>
