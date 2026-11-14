@php
    $links = [
        ['member.dashboard', 'Matukio yangu', ['member.dashboard', 'member.events.*']],
        ['member.profile.edit', 'Wasifu', ['member.profile.*']],
        ['member.password.edit', 'Nenosiri', ['member.password.*']],
    ];
@endphp
<nav class="-mx-4 mb-6 flex items-center gap-1 overflow-x-auto border-b border-stone-200 px-4 sm:mx-0 sm:px-0" aria-label="Akaunti">
    @foreach ($links as [$route, $label, $match])
        @php($active = request()->routeIs(...$match))
        <a href="{{ route($route) }}" @class(['-mb-px shrink-0 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap', 'border-burgundy-700 text-burgundy-800' => $active, 'border-transparent text-stone-500 hover:text-burgundy-700' => ! $active])>{{ $label }}</a>
    @endforeach
    <form method="POST" action="{{ route('member.logout') }}" class="ml-auto">
        @csrf
        <button type="submit" class="inline-flex shrink-0 items-center gap-1 px-3 py-2.5 text-sm font-medium text-stone-500 hover:text-burgundy-700"><x-icon name="log-out" class="size-4" /> Toka</button>
    </form>
</nav>
