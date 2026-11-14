@php use App\Support\Money; @endphp
<x-layouts.admin title="Matumizi">
    <x-event-tabs :event="$event" />

    <div class="mb-6 grid grid-cols-3 gap-3">
        <x-stat-card label="Imepokelewa" :value="Money::tzs($totals->receivedTotal)" />
        <x-stat-card label="Matumizi" :value="Money::tzs($totals->expensesTotal)" />
        <x-stat-card label="Iliyobaki" :value="Money::tzs($totals->remaining())" />
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <form method="POST" action="{{ route('admin.events.expenses.store', $event) }}" class="card h-fit space-y-4 p-5 sm:p-6 lg:col-span-2"
              x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            <h2 class="heading-serif text-xl">Rekodi Matumizi</h2>
            <input type="hidden" name="uuid" value="{{ old('uuid', (string) \Illuminate\Support\Str::uuid()) }}">
            <div>
                <label for="description" class="form-label">Maelezo</label>
                <input id="description" name="description" value="{{ old('description') }}" required maxlength="200" placeholder="mf. Nauli ya basi"
                       @class(['form-input', 'form-input-error' => $errors->has('description')])>
                <x-field-error name="description" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="amount" class="form-label">Kiasi (TZS)</label>
                    <input id="amount" name="amount" inputmode="numeric" value="{{ old('amount') }}" required
                           @class(['form-input', 'form-input-error' => $errors->has('amount')])>
                    <x-field-error name="amount" />
                </div>
                <div>
                    <label for="spent_on" class="form-label">Tarehe</label>
                    <input id="spent_on" name="spent_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('spent_on', now()->toDateString()) }}" required class="form-input">
                    <x-field-error name="spent_on" />
                </div>
            </div>
            <div>
                <label for="reference" class="form-label">Risiti / Kumbukumbu <span class="font-normal text-stone-500">(hiari)</span></label>
                <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="100" class="form-input">
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="plus" class="size-4" /> Rekodi</button>
        </form>

        <section class="card lg:col-span-3">
            <ul class="divide-y divide-stone-100">
                @forelse ($expenses as $expense)
                    <li class="px-5 py-4" x-data="{ open: @js(old('target') === $expense->uuid) }">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p @class(['font-semibold', 'text-stone-400 line-through' => $expense->isReversed()])>{{ $expense->description }}</p>
                                <p class="text-xs text-stone-500">
                                    {{ $expense->spent_on->format('d/m/Y') }} · {{ $expense->recorder->name }}
                                    @if ($expense->reference) · <span class="font-mono">{{ $expense->reference }}</span>@endif
                                </p>
                                @if ($expense->isReversed())
                                    <p class="mt-1 text-xs text-red-800">Imebatilishwa na {{ $expense->reverser?->name }}: {{ $expense->reversal_reason }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <span @class(['font-semibold whitespace-nowrap tabular-nums', 'text-stone-400 line-through' => $expense->isReversed()])>{{ Money::tzs($expense->amount) }}</span>
                                @unless ($expense->isReversed())
                                    <button type="button" class="btn-secondary btn-sm" @click="open = ! open" title="Batilisha"><x-icon name="undo-2" class="size-3.5" /><span class="sr-only">Batilisha</span></button>
                                @endunless
                            </div>
                        </div>
                        @unless ($expense->isReversed())
                            <form x-show="open" x-cloak method="POST" action="{{ route('admin.expenses.reverse', $expense) }}" class="mt-3 flex flex-col gap-2 sm:flex-row"
                                  x-data="submitOnce('Batilisha matumizi haya?')" @submit="submit">
                                @csrf
                                <input type="hidden" name="target" value="{{ $expense->uuid }}">
                                <input name="reason" required minlength="5" maxlength="500" placeholder="Sababu" class="form-input flex-1" value="{{ old('target') === $expense->uuid ? old('reason') : '' }}">
                                <button type="submit" class="btn-danger" :disabled="submitting">Batilisha</button>
                            </form>
                            @if (old('target') === $expense->uuid && $errors->reversal->has('reason'))<p class="form-error">{{ $errors->reversal->first('reason') }}</p>@endif
                        @endunless
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-stone-500">Hakuna matumizi bado.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
