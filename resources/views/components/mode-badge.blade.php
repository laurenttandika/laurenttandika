@props(['mode'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-gold-50 px-2.5 py-0.5 text-xs font-semibold text-gold-700 ring-1 ring-gold-300/60 ring-inset']) }}>{{ $mode->label() }}</span>
