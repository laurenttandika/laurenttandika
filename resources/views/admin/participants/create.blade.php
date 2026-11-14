@php use App\Enums\ContributionMode; use App\Enums\PaymentMethod; $mode = $event->contribution_mode; @endphp
<x-layouts.admin title="Ongeza Mchangiaji">
    <x-event-tabs :event="$event" />

    <p class="mb-4 text-sm text-stone-600">
        Una orodha ndefu?
        <a href="{{ route('admin.events.participants.import', $event) }}" class="font-semibold text-burgundy-700 hover:underline">Pakia kutoka Excel/CSV</a>
    </p>

    <form method="POST" action="{{ route('admin.events.participants.store', $event) }}" enctype="multipart/form-data"
          class="card max-w-2xl space-y-5 p-6 sm:p-8"
          x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        <input type="hidden" name="uuid" value="{{ old('uuid', (string) \Illuminate\Support\Str::uuid()) }}">

        <div x-data="{ memberId: @js(old('member_id', '')) }" class="space-y-5">
        <div>
            <label for="member_id" class="form-label">Mwanachama</label>
            <select id="member_id" name="member_id" x-model="memberId" class="form-input">
                <option value="">+ Mpya</option>
                @foreach ($members as $member)
                    <option value="{{ $member->uuid }}">{{ $member->full_name }}@if ($member->phone_number) · {{ $member->displayPhoneNumber() }}@endif</option>
                @endforeach
            </select>
            <x-field-error name="member_id" />
        </div>

        <div x-show="memberId === ''" class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="full_name" class="form-label">Jina</label>
                <input id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="150" autocomplete="off"
                       @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
                <x-field-error name="full_name" />
            </div>
            <div>
                <label for="phone_number" class="form-label">Simu</label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" maxlength="20" placeholder="07XX XXX XXX"
                       @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
                <x-field-error name="phone_number" />
            </div>
        </div>
        </div>

        @if ($mode->hasObligation())
            <div>
                <label for="expected_amount" class="form-label">{{ $mode->expectedLabel() }} (TZS)</label>
                <input id="expected_amount" name="expected_amount" inputmode="numeric" value="{{ old('expected_amount', $mode === ContributionMode::Fixed ? $event->default_amount : null) }}"
                       @class(['form-input sm:max-w-xs', 'form-input-error' => $errors->has('expected_amount')])>
                <x-field-error name="expected_amount" />
            </div>
        @endif

        <fieldset class="rounded-xl bg-ivory p-4">
            <legend class="sr-only">Mchango</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="payment_amount" class="form-label">Mchango (TZS) <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="payment_amount" name="payment_amount" inputmode="numeric" value="{{ old('payment_amount') }}" placeholder="mf. 10000"
                           @class(['form-input', 'form-input-error' => $errors->has('payment_amount')])>
                    <x-field-error name="payment_amount" />
                </div>
                <div>
                    <label for="payment_method" class="form-label">Njia</label>
                    <select id="payment_method" name="payment_method" class="form-input">
                        @foreach (PaymentMethod::cases() as $method)
                            <option value="{{ $method->value }}" @selected(old('payment_method', 'cash') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="payment_date" class="form-label">Tarehe</label>
                    <input id="payment_date" name="payment_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('payment_date', now()->toDateString()) }}" class="form-input">
                    <x-field-error name="payment_date" />
                </div>
                <div>
                    <label for="payment_reference" class="form-label">Kumbukumbu <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100" class="form-input">
                </div>
            </div>
        </fieldset>

        @foreach ($event->requiredDocumentTypes() as $type)
            @include('member._document-input', ['event' => $event, 'type' => $type, 'required' => false])
        @endforeach

        <label class="flex items-center gap-3 text-sm">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent', true))>
            Onyesha jina hadharani
        </label>

        <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="submitting">
            <x-icon name="plus" class="size-4" /> Ongeza
        </button>
    </form>
</x-layouts.admin>
