<x-layouts.admin title="Mipangilio">
    <x-page-heading title="Mipangilio" subtitle="Simamia usajili, mchango na faragha." />

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="card space-y-6 p-6 sm:p-8 xl:col-span-2"
              x-data="submitOnce('Hifadhi mabadiliko ya mipangilio?')" @submit="submit">
            @csrf
            @method('PUT')

            <div>
                <label for="app_name" class="form-label">Jina la Mfumo</label>
                <input id="app_name" name="app_name" type="text" maxlength="100" required value="{{ old('app_name', $settings->appName()) }}" class="form-input">
                <x-field-error name="app_name" />
            </div>

            <div>
                <label for="contribution_amount" class="form-label">Mchango kwa Kila Mshiriki (TZS)</label>
                <input id="contribution_amount" name="contribution_amount" type="text" inputmode="numeric" required value="{{ old('contribution_amount', $settings->contributionAmount()) }}" class="form-input">
                <x-field-error name="contribution_amount" />
                <label class="mt-3 flex items-start gap-3 text-sm">
                    <input type="checkbox" name="apply_to_existing" value="1" class="form-checkbox">
                    <span>Tumia kiasi hiki kwa washiriki wote waliokwisha sajiliwa ({{ number_format($participantCount) }}). Bila kuchagua, kiasi kipya kinatumika kwa usajili mpya tu.</span>
                </label>
            </div>

            <fieldset class="space-y-3">
                <legend class="form-label">Upatikanaji</legend>
                @foreach ([
                    'registration_open' => ['Usajili uko wazi', $settings->registrationOpen(), 'Ukifunga, ukurasa wa usajili utaonyesha "Usajili wa Safari Umefungwa." Usajili uliopo hautafutwa.'],
                    'participant_editing_enabled' => ['Washiriki wanaweza kuhariri usajili wao', $settings->participantEditingEnabled(), 'Kupitia viungo vyao binafsi vya kuhariri.'],
                    'public_contributions_visible' => ['Onyesha orodha ya michango kwa umma', $settings->publicContributionsVisible(), 'Ni washiriki waliotoa ridhaa pekee wanaoonyeshwa kwa majina.'],
                ] as $key => [$label, $checked, $hint])
                    <label class="flex items-start gap-3 rounded-xl border border-stone-200 p-4">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <input type="checkbox" name="{{ $key }}" value="1" class="form-checkbox" @checked(old($key, $checked))>
                        <span class="text-sm"><span class="font-semibold">{{ $label }}</span><span class="block text-stone-500">{{ $hint }}</span></span>
                    </label>
                @endforeach
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="trip_date" class="form-label">Tarehe ya Safari <span class="font-normal text-stone-500">(si lazima)</span></label>
                    <input id="trip_date" name="trip_date" type="date" value="{{ old('trip_date', $settings->tripDate()?->toDateString()) }}" class="form-input">
                    <x-field-error name="trip_date" />
                </div>
                <div>
                    <label for="retention_deadline" class="form-label">Tarehe ya Mwisho ya Uhifadhi</label>
                    <input id="retention_deadline" name="retention_deadline" type="date" value="{{ old('retention_deadline', $settings->retentionDeadline()?->toDateString()) }}" class="form-input">
                    <p class="form-hint">Baada ya tarehe hii vitambulisho vitafutwa kiotomatiki (kama ratiba ya mfumo imewashwa).</p>
                    <x-field-error name="retention_deadline" />
                </div>
            </div>

            <div>
                <label for="privacy_notice" class="form-label">Taarifa ya Faragha</label>
                <textarea id="privacy_notice" name="privacy_notice" rows="6" maxlength="3000" required class="form-input">{{ old('privacy_notice', $settings->privacyNotice()) }}</textarea>
                <x-field-error name="privacy_notice" />
            </div>

            <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi Mipangilio</button>
        </form>

        <form method="POST" action="{{ route('admin.settings.participant-password') }}" class="card h-fit space-y-5 p-6"
              x-data="submitOnce('Kubadilisha nenosiri kutawalazimu washiriki wote kuweka nenosiri jipya. Endelea?')" @submit="submit">
            @csrf
            @method('PUT')
            <div>
                <h2 class="heading-serif flex items-center gap-2 text-xl"><x-icon name="key-round" /> Nenosiri la Washiriki</h2>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $settings->hasParticipantPassword() ? 'Nenosiri limewekwa. Weka jipya kulibadilisha.' : 'Nenosiri bado halijawekwa — washiriki hawawezi kujisajili.' }}
                    Nenosiri huhifadhiwa kama hash salama na haliwezi kuonyeshwa tena.
                </p>
            </div>
            <div>
                <label for="participant_password" class="form-label">Nenosiri Jipya</label>
                <input id="participant_password" name="participant_password" type="password" minlength="8" required autocomplete="new-password" class="form-input">
                <x-field-error name="participant_password" />
            </div>
            <div>
                <label for="participant_password_confirmation" class="form-label">Rudia Nenosiri</label>
                <input id="participant_password_confirmation" name="participant_password_confirmation" type="password" required autocomplete="new-password" class="form-input">
            </div>
            <button type="submit" class="btn-gold w-full" :disabled="submitting"><x-icon name="key-round" class="size-4" /> Badilisha Nenosiri</button>
        </form>
    </div>
</x-layouts.admin>
