@php use App\Enums\ContributionMode; use App\Models\Member; use App\Support\Money; @endphp
<x-layouts.public :title="'Jiunge: '.$event->name" narrow>
    <div class="mb-6 text-center">
        <x-cross class="mx-auto h-10 w-7 text-gold-500" />
        <p class="mt-3 text-xs font-semibold tracking-[0.2em] text-gold-600 uppercase">Jiunge</p>
        <h1 class="heading-serif mt-1 text-3xl sm:text-4xl">{{ $event->name }}</h1>
        <p class="mt-2 text-sm text-stone-600">
            @if ($event->event_date){{ $event->event_date->translatedFormat('j F Y') }}@endif
            @if ($event->event_date && $event->contribution_mode === ContributionMode::Fixed) · @endif
            @if ($event->contribution_mode === ContributionMode::Fixed)Mchango {{ Money::tzs($event->default_amount) }}@endif
        </p>
        <x-deadlines :event="$event" class="mt-3 justify-center" />
    </div>

    @if ($member)
        <form method="POST" action="{{ route('events.join.member', $event) }}" enctype="multipart/form-data"
              class="card space-y-5 p-5 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            <p class="rounded-xl bg-ivory px-4 py-3 text-sm text-stone-700">
                Unajiunga kama <strong>{{ $member->full_name }}</strong>.
            </p>
    @else
        <form method="POST" action="{{ route('events.join.store', $event) }}" enctype="multipart/form-data"
              class="card space-y-5 p-5 sm:p-8" x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            <div>
                <label for="full_name" class="form-label">Jina Kamili <span class="text-red-700">*</span></label>
                <input id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="150" autocomplete="name" placeholder="mf. Maria Joseph Mushi"
                       @class(['form-input text-base', 'form-input-error' => $errors->has('full_name')])>
                <x-field-error name="full_name" />
            </div>
            <div>
                <label for="phone_number" class="form-label">Namba ya Simu <span class="text-red-700">*</span></label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" required maxlength="20" autocomplete="tel" placeholder="07XX XXX XXX"
                       @class(['form-input text-base', 'form-input-error' => $errors->has('phone_number')])>
                <p class="form-hint">Utaitumia kuingia. Haionyeshwi hadharani.</p>
                <x-field-error name="phone_number" />
            </div>
            <div x-data="{ show: false }">
                <label for="password" class="form-label">Nenosiri <span class="font-normal text-stone-500">(hiari)</span></label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" minlength="{{ Member::MIN_PASSWORD_LENGTH }}" autocomplete="new-password"
                           @class(['form-input pr-20 text-base', 'form-input-error' => $errors->has('password')])>
                    <button type="button" class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-burgundy-700" @click="show = ! show" x-text="show ? 'Ficha' : 'Onyesha'">Onyesha</button>
                </div>
                <p class="form-hint">Ukiacha wazi, nenosiri lako litakuwa <strong>{{ Member::DEFAULT_PASSWORD }}</strong>. Angalau herufi {{ Member::MIN_PASSWORD_LENGTH }}.</p>
                <x-field-error name="password" />
            </div>
    @endif

        @if ($event->contribution_mode === ContributionMode::Pledge)
            <div>
                <label for="expected_amount" class="form-label">Ahadi yako (TZS) <span class="text-red-700">*</span></label>
                <input id="expected_amount" name="expected_amount" inputmode="numeric" value="{{ old('expected_amount') }}" required placeholder="mf. 50000"
                       @class(['form-input text-base', 'form-input-error' => $errors->has('expected_amount')])>
                <x-field-error name="expected_amount" />
            </div>
        @endif

        @foreach ($event->requiredDocumentTypes() as $type)
            @include('member._document-input', ['event' => $event, 'type' => $type, 'required' => true])
        @endforeach

        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox mt-0.5" @checked(old('public_display_consent'))>
            <span>Onyesha jina langu kwenye orodha ya michango <span class="text-stone-500">(si lazima)</span></span>
        </label>

        <button type="submit" class="btn-primary w-full py-3 text-base" :disabled="submitting">
            <x-icon name="check" class="size-5" />
            <span x-show="! submitting">Tuma Maombi</span>
            <span x-show="submitting" x-cloak>Inatuma…</span>
        </button>

        <details class="text-xs text-stone-600">
            <summary class="cursor-pointer font-semibold text-burgundy-800">Faragha ya taarifa zako</summary>
            <p class="mt-2 leading-relaxed whitespace-pre-line">{{ $event->privacyNoticeText() }}</p>
            @if ($event->retention_deadline && $event->requiresDocuments())
                <p class="mt-2">Nyaraka zitafutwa: <strong>{{ $event->retention_deadline->translatedFormat('j F Y') }}</strong></p>
            @endif
        </details>
    </form>

    @guest('member')
        <p class="mt-6 text-center text-sm text-stone-600">
            Una akaunti tayari?
            <a href="{{ route('member.login', ['tukio' => $event->slug]) }}" class="font-semibold text-burgundy-700 hover:underline">Ingia ili ujiunge</a>
        </p>
    @endguest
</x-layouts.public>
