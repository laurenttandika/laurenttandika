@props(['label', 'value', 'icon' => null, 'tone' => 'default'])
@php
    $toneClasses = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-700',
        'warning' => 'bg-amber-50 text-amber-700',
        'gold' => 'bg-gold-50 text-gold-700',
        'neutral' => 'bg-stone-100 text-stone-600',
        default => 'bg-burgundy-50 text-burgundy-700',
    };
@endphp
<div {{ $attributes->merge(['class' => 'card min-w-0 p-4 sm:p-5']) }}>
    <div class="flex items-center gap-2">
        @if ($icon)
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $toneClasses }}">
                <x-icon :name="$icon" class="size-4" />
            </span>
        @endif
        <p class="min-w-0 text-sm leading-tight font-medium text-stone-600">{{ $label }}</p>
    </div>
    <p class="mt-3 text-base font-bold whitespace-nowrap text-ink tabular-nums sm:text-xl xl:text-2xl">{{ $value }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 text-xs text-stone-500">{{ $slot }}</div>
    @endif
</div>
