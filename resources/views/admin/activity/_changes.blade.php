@php
    $format = fn ($value) => is_bool($value) ? ($value ? 'Ndiyo' : 'Hapana') : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value);
    $keys = array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? [])));
@endphp
@if ($keys !== [])
    <dl class="mt-2 space-y-0.5 rounded-lg bg-stone-50 px-3 py-2 text-xs text-stone-600">
        @foreach ($keys as $key)
            <div class="flex flex-wrap gap-1">
                <dt class="font-semibold">{{ str_replace('_', ' ', $key) }}:</dt>
                <dd>
                    @if (array_key_exists($key, $log->old_values ?? []))
                        <span class="text-red-700 line-through">{{ $format($log->old_values[$key]) }}</span> →
                    @endif
                    <span class="text-emerald-800">{{ $format($log->new_values[$key] ?? '') }}</span>
                </dd>
            </div>
        @endforeach
    </dl>
@endif
