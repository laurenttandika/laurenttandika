@php use App\Support\Money; @endphp
@if ($payments->isEmpty())
    <p class="px-5 py-6 text-center text-sm text-stone-500">Hakuna malipo yaliyorekodiwa bado.</p>
@else
    <ul class="divide-y divide-stone-100">
        @foreach ($payments as $payment)
            @php($open = old('target') === $payment->uuid ? ($errors->correction->any() ? 'correct' : 'reverse') : null)
            <li class="px-5 py-4" x-data="{ mode: @js($open) }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p @class(['text-base font-bold', 'text-stone-400 line-through' => $payment->isReversed(), 'text-ink' => ! $payment->isReversed()])>{{ Money::tzs($payment->amount) }}</p>
                        <p class="text-sm text-stone-600">{{ $payment->payment_method->label() }} · {{ $payment->payment_date->format('d/m/Y') }}
                            @if ($payment->payment_reference) · <span class="font-mono text-xs">{{ $payment->payment_reference }}</span>@endif
                        </p>
                        @if ($payment->notes)<p class="mt-1 text-sm text-stone-500">{{ $payment->notes }}</p>@endif
                        <p class="mt-1 text-xs text-stone-500">Imerekodiwa na {{ $payment->recorder->name }}, {{ $payment->created_at->format('d/m/Y H:i') }}</p>
                        @if ($payment->replaces_payment_id)
                            <p class="mt-1 text-xs text-gold-700">Marekebisho ya malipo ya awali.</p>
                        @endif
                        @if ($payment->isReversed())
                            <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-800">
                                <strong>Imebatilishwa</strong> na {{ $payment->reverser?->name }} tarehe {{ $payment->reversed_at->format('d/m/Y H:i') }}.<br>
                                Sababu: {{ $payment->reversal_reason }}
                            </p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($payment->isReversed())
                            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">Imebatilishwa</span>
                        @else
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Halali</span>
                            @if ($actions)
                                <button type="button" class="btn-secondary btn-sm" @click="mode = mode === 'correct' ? null : 'correct'"><x-icon name="pencil" class="size-3.5" /> Sahihisha</button>
                                <button type="button" class="btn-secondary btn-sm" @click="mode = mode === 'reverse' ? null : 'reverse'"><x-icon name="undo-2" class="size-3.5" /> Batilisha</button>
                            @endif
                        @endif
                    </div>
                </div>

                @if ($actions && ! $payment->isReversed())
                    <form x-show="mode === 'reverse'" x-cloak method="POST" action="{{ route('admin.payments.reverse', $payment) }}"
                          class="mt-4 space-y-3 rounded-xl border border-red-200 bg-red-50/50 p-4"
                          x-data="submitOnce('Batilisha malipo haya ya {{ Money::tzs($payment->amount) }}? Rekodi itabaki kwenye historia.')" @submit="submit">
                        @csrf
                        <input type="hidden" name="target" value="{{ $payment->uuid }}">
                        <label for="reason-{{ $payment->uuid }}" class="form-label">Sababu ya kubatilisha</label>
                        <textarea id="reason-{{ $payment->uuid }}" name="reason" rows="2" required minlength="5" maxlength="500" class="form-input">{{ old('target') === $payment->uuid ? old('reason') : '' }}</textarea>
                        @if (old('target') === $payment->uuid && $errors->reversal->has('reason'))<p class="form-error">{{ $errors->reversal->first('reason') }}</p>@endif
                        <button type="submit" class="btn-danger btn-sm" :disabled="submitting"><x-icon name="undo-2" class="size-4" /> Thibitisha Kubatilisha</button>
                    </form>

                    <form x-show="mode === 'correct'" x-cloak method="POST" action="{{ route('admin.payments.correct', $payment) }}"
                          class="mt-4 space-y-4 rounded-xl border border-gold-300 bg-gold-50/50 p-4"
                          x-data="submitOnce('Sahihisha malipo haya? Rekodi ya awali itabatilishwa na mpya kurekodiwa.')" @submit="submit">
                        @csrf
                        <input type="hidden" name="target" value="{{ $payment->uuid }}">
                        <p class="text-sm text-stone-700">Weka taarifa sahihi. Malipo ya awali yatabatilishwa na kubaki kwenye historia.</p>
                        @include('admin.payments._fields', [
                            'bag' => 'correction',
                            'prefix' => 'c-'.$payment->uuid.'-',
                            'target' => $payment->uuid,
                            'defaults' => [
                                'amount' => $payment->amount,
                                'payment_date' => $payment->payment_date->toDateString(),
                                'payment_method' => $payment->payment_method->value,
                                'payment_reference' => $payment->payment_reference,
                                'notes' => $payment->notes,
                            ],
                        ])
                        <div>
                            <label for="creason-{{ $payment->uuid }}" class="form-label">Sababu ya marekebisho</label>
                            <textarea id="creason-{{ $payment->uuid }}" name="reason" rows="2" required minlength="5" maxlength="500" class="form-input">{{ old('target') === $payment->uuid ? old('reason') : '' }}</textarea>
                            @if (old('target') === $payment->uuid && $errors->correction->has('reason'))<p class="form-error">{{ $errors->correction->first('reason') }}</p>@endif
                        </div>
                        <button type="submit" class="btn-primary btn-sm" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi Marekebisho</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif
