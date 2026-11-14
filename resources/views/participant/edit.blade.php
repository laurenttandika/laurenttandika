@php use App\Support\Money; @endphp
<x-layouts.public title="Hariri Taarifa" narrow>
    <div class="mb-6 text-center">
        <h1 class="heading-serif text-4xl">Hariri Taarifa</h1>
        <p class="mt-2 text-sm text-stone-600">Namba ya usajili: <strong class="font-mono text-burgundy-800">{{ $participant->registration_reference }}</strong></p>
    </div>

    <div class="card mb-6 flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="text-sm">
            <p class="text-stone-500">Mchango wako</p>
            <p class="font-semibold">{{ Money::tzs($summary->paidAmount) }} kati ya {{ Money::tzs($summary->requiredAmount) }}</p>
        </div>
        <x-status-badge :status="$summary->status()" />
    </div>

    <form method="POST" action="{{ route('participant.update', $token) }}" enctype="multipart/form-data"
          class="card space-y-6 p-6 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="full_name" class="form-label">Jina Kamili</label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $participant->full_name) }}" required maxlength="150" autocomplete="name"
                   @class(['form-input', 'form-input-error' => $errors->has('full_name')])>
            <x-field-error name="full_name" />
        </div>

        <div>
            <label for="phone_number" class="form-label">Namba ya Simu</label>
            <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number', $participant->displayPhoneNumber()) }}" required maxlength="20" autocomplete="tel"
                   @class(['form-input', 'form-input-error' => $errors->has('phone_number')])>
            <x-field-error name="phone_number" />
        </div>

        <div>
            @if ($participant->identityDocument)
                <p class="mb-3 flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <x-icon name="id-card" class="size-4" />
                    Kitambulisho kimepokelewa tarehe {{ $participant->identityDocument->uploaded_at->translatedFormat('j F Y') }}. Pakia kipya tu kama unataka kukibadilisha.
                </p>
            @else
                <p class="mb-3 rounded-xl bg-gold-50 px-4 py-3 text-sm text-gold-700">Hakuna kitambulisho kilichohifadhiwa. Tafadhali pakia kitambulisho chako.</p>
            @endif
            @include('participant._document-input', ['required' => false])
        </div>

        <label class="flex items-start gap-3">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent', $participant->public_display_consent))>
            <span class="text-sm">Ninakubali jina langu na maendeleo ya mchango wangu yaonyeshwe kwenye orodha ya umma ya michango. Unaweza kuondoa ridhaa hii wakati wowote.</span>
        </label>

        <button type="submit" class="btn-primary w-full text-base" :disabled="submitting">
            <x-icon name="check" class="size-5" />
            <span x-text="submitting ? 'Inahifadhi...' : 'Hifadhi Mabadiliko'">Hifadhi Mabadiliko</span>
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-stone-500">Weka kiungo cha ukurasa huu kwa siri.</p>
</x-layouts.public>
