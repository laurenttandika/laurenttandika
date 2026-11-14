{{-- Payment detail fields. $bag selects the error bag; $prefix keeps ids unique. --}}
@php
    $errorsBag = $errors->getBag($bag);
    $isTarget = old('target') === ($target ?? null);
    $value = fn (string $field, $default = null) => $isTarget ? old($field, $default) : $default;
@endphp
<input type="hidden" name="uuid" value="{{ $value('uuid', (string) \Illuminate\Support\Str::uuid()) }}">
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}amount" class="form-label">Kiasi (TZS)</label>
        <input id="{{ $prefix }}amount" name="amount" type="text" inputmode="numeric" required value="{{ $value('amount', $defaults['amount'] ?? null) }}" placeholder="mf. 15000"
               @class(['form-input', 'form-input-error' => $isTarget && $errorsBag->has('amount')])>
        @if ($isTarget && $errorsBag->has('amount'))<p class="form-error">{{ $errorsBag->first('amount') }}</p>@endif
    </div>
    <div>
        <label for="{{ $prefix }}payment_date" class="form-label">Tarehe ya Malipo</label>
        <input id="{{ $prefix }}payment_date" name="payment_date" type="date" required max="{{ now()->toDateString() }}" value="{{ $value('payment_date', $defaults['payment_date'] ?? now()->toDateString()) }}"
               @class(['form-input', 'form-input-error' => $isTarget && $errorsBag->has('payment_date')])>
        @if ($isTarget && $errorsBag->has('payment_date'))<p class="form-error">{{ $errorsBag->first('payment_date') }}</p>@endif
    </div>
    <div>
        <label for="{{ $prefix }}payment_method" class="form-label">Njia ya Malipo</label>
        <select id="{{ $prefix }}payment_method" name="payment_method" required class="form-input">
            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                <option value="{{ $method->value }}" @selected($value('payment_method', $defaults['payment_method'] ?? 'cash') === $method->value)>{{ $method->label() }}</option>
            @endforeach
        </select>
        @if ($isTarget && $errorsBag->has('payment_method'))<p class="form-error">{{ $errorsBag->first('payment_method') }}</p>@endif
    </div>
    <div>
        <label for="{{ $prefix }}payment_reference" class="form-label">Kumbukumbu ya Malipo <span class="font-normal text-stone-500">(si lazima)</span></label>
        <input id="{{ $prefix }}payment_reference" name="payment_reference" type="text" maxlength="100" value="{{ $value('payment_reference', $defaults['payment_reference'] ?? null) }}" placeholder="mf. namba ya muamala"
               class="form-input">
        @if ($isTarget && $errorsBag->has('payment_reference'))<p class="form-error">{{ $errorsBag->first('payment_reference') }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <label for="{{ $prefix }}notes" class="form-label">Maelezo <span class="font-normal text-stone-500">(si lazima)</span></label>
        <textarea id="{{ $prefix }}notes" name="notes" rows="2" maxlength="1000" class="form-input">{{ $value('notes', $defaults['notes'] ?? null) }}</textarea>
        @if ($isTarget && $errorsBag->has('notes'))<p class="form-error">{{ $errorsBag->first('notes') }}</p>@endif
    </div>
</div>
