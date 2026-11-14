<x-layouts.admin title="Hariri">
    @include('admin.participants._header')

    <form method="POST" action="{{ route('admin.participants.update', $participant) }}" enctype="multipart/form-data"
          class="card max-w-2xl space-y-5 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="full_name" class="form-label">Jina</label>
                <input id="full_name" name="full_name" value="{{ old('full_name', $participant->member->full_name) }}" required maxlength="150"
                       @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
                <x-field-error name="full_name" />
            </div>
            <div>
                <label for="phone_number" class="form-label">Simu <span class="font-normal text-stone-500">(hiari)</span></label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number', $participant->member->displayPhoneNumber()) }}" maxlength="20"
                       @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
                <x-field-error name="phone_number" />
            </div>
        </div>
        <p class="-mt-2 text-xs text-stone-500">Jina na simu ni za mwanachama — zinabadilika kwenye matukio yote.</p>

        @if ($event->contribution_mode->hasObligation())
            <div>
                <label for="expected_amount" class="form-label">{{ $event->contribution_mode->expectedLabel() }} (TZS)</label>
                <input id="expected_amount" name="expected_amount" inputmode="numeric" value="{{ old('expected_amount', $participant->expected_amount) }}" required
                       @class(['form-input sm:max-w-xs', 'form-input-error' => $errors->has('expected_amount')])>
                <x-field-error name="expected_amount" />
            </div>
        @endif

        <label class="flex items-center gap-3 text-sm">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent', $participant->public_display_consent))>
            Onyesha jina hadharani
        </label>

        @foreach ($event->requiredDocumentTypes() as $type)
            @if (! $participant->document($type) || auth('admin')->user()->can('replaceDocument', $participant))
                @include('member._document-input', ['event' => $event, 'type' => $type, 'required' => false])
            @else
                <p class="text-sm text-stone-500">Kubadilisha {{ mb_strtolower($event->documentLabel($type)) }}: Msimamizi Mkuu pekee.</p>
            @endif
        @endforeach

        <div class="flex gap-2">
            <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi</button>
            <a href="{{ route('admin.participants.show', $participant) }}" class="btn-secondary">Ghairi</a>
        </div>
    </form>
</x-layouts.admin>
