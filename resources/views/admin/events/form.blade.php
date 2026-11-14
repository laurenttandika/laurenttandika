@php
    use App\Enums\ContributionMode;
    use App\Enums\DocumentRequirement;
    use App\Models\Event;
    $documentRequirement = old('document_requirement', $event->document_requirement?->value ?? 'none');
    $otherTypes = old('other_document_types', array_filter(explode(',', (string) $event->other_document_types)) ?: Event::DOCUMENT_FILE_TYPES);
    $isNew = ! $event->exists;
    $mode = old('contribution_mode', $event->contribution_mode?->value ?? 'voluntary');
    $toggle = fn (string $key) => (bool) old($key, $event->{$key});
@endphp
<x-layouts.admin :title="$isNew ? 'Tukio Jipya' : 'Mipangilio'">
    @if ($isNew)
        <x-page-heading title="Tukio Jipya" />
    @else
        <x-event-tabs :event="$event" />
    @endif

    <div>
        <form method="POST" action="{{ $isNew ? route('admin.events.store') : route('admin.events.update', $event) }}"
              class="card max-w-3xl space-y-6 p-6 sm:p-8"
              x-data="{ mode: @js($mode), selfReg: @js($toggle('self_registration')), documents: @js($documentRequirement) }" novalidate>
            @csrf
            @unless ($isNew) @method('PUT') @endunless

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Jina la tukio</label>
                    <input id="name" name="name" value="{{ old('name', $event->name) }}" required maxlength="150" placeholder="mf. Twende Zetu Visiga" class="form-input">
                    <x-field-error name="name" />
                </div>
                <div class="sm:col-span-2">
                    <label for="slug" class="form-label">Kiungo cha usajili <span class="font-normal text-stone-500">(hiari)</span></label>
                    <div class="flex items-stretch">
                        <span class="inline-flex items-center rounded-l-xl border border-r-0 border-stone-300 bg-stone-50 px-3 text-sm text-stone-500">/jisajili/</span>
                        <input id="slug" name="slug" value="{{ old('slug', $event->slug) }}" maxlength="120" placeholder="mf. safari-morogoro" class="form-input rounded-l-none">
                    </div>
                    <p class="form-hint">Herufi ndogo, namba na vistari tu. Ukiacha wazi, kitatengenezwa kutoka jina la tukio.@unless ($isNew) Ukibadilisha, viungo vya zamani havitafanya kazi.@endunless</p>
                    <x-field-error name="slug" />
                </div>
                <div>
                    <label for="event_date" class="form-label">Tarehe <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="event_date" name="event_date" type="date" value="{{ old('event_date', $event->event_date?->toDateString()) }}" class="form-input">
                    <x-field-error name="event_date" />
                </div>
                <div>
                    <label for="target_amount" class="form-label">Lengo (TZS) <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="target_amount" name="target_amount" inputmode="numeric" value="{{ old('target_amount', $event->target_amount) }}" class="form-input">
                    <x-field-error name="target_amount" />
                </div>
                <div>
                    <label for="contribution_deadline" class="form-label">Mwisho wa michango <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="contribution_deadline" name="contribution_deadline" type="date" value="{{ old('contribution_deadline', $event->contribution_deadline?->toDateString()) }}" class="form-input">
                    <p class="form-hint">Wasiolipa kikamilifu baada ya tarehe hii wataonekana "Amechelewa".</p>
                    <x-field-error name="contribution_deadline" />
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="form-label">Maelezo mafupi <span class="font-normal text-stone-500">(hiari)</span></label>
                    <input id="description" name="description" value="{{ old('description', $event->description) }}" maxlength="500" class="form-input">
                </div>
            </div>

            <fieldset>
                <legend class="form-label">Aina ya mchango</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (ContributionMode::cases() as $case)
                        <label class="cursor-pointer rounded-xl border border-stone-200 p-4 transition hover:border-stone-300 has-checked:border-burgundy-600 has-checked:bg-burgundy-50 has-checked:ring-1 has-checked:ring-burgundy-600 has-focus-visible:outline-2 has-focus-visible:outline-gold-500">
                            <input type="radio" name="contribution_mode" value="{{ $case->value }}" x-model="mode" @checked($mode === $case->value) class="sr-only">
                            <span class="block font-semibold">{{ $case->label() }}</span>
                            <span class="mt-1 block text-xs text-stone-500">{{ $case->hint() }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="contribution_mode" />
            </fieldset>

            <div x-show="mode === 'fixed'" x-cloak>
                <label for="default_amount" class="form-label">Kiasi kwa kila mshiriki (TZS)</label>
                <input id="default_amount" name="default_amount" inputmode="numeric" value="{{ old('default_amount', $event->default_amount) }}" class="form-input sm:max-w-xs">
                <x-field-error name="default_amount" />
                @unless ($isNew)
                    <label class="mt-2 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="apply_to_existing" value="1" class="form-checkbox">
                        Tumia kwa washiriki waliopo pia
                    </label>
                @endunless
            </div>

            <fieldset class="space-y-2">
                <legend class="form-label">Chaguo</legend>
                @foreach ([
                    'is_published' => 'Onyesha tukio kwa umma',
                    'public_list' => 'Onyesha orodha ya wachangiaji',
                    'show_expenses' => 'Onyesha matumizi kwa umma',
                ] as $key => $label)
                    <label class="flex items-center gap-3 text-sm">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <input type="checkbox" name="{{ $key }}" value="1" class="form-checkbox" @checked($toggle($key))>
                        {{ $label }}
                    </label>
                @endforeach
                <label class="flex items-center gap-3 text-sm">
                    <input type="hidden" name="self_registration" value="0">
                    <input type="checkbox" name="self_registration" value="1" class="form-checkbox" x-model="selfReg">
                    Watu wajiunge wenyewe kupitia kiungo cha usajili (Jiunge)
                </label>
                <div x-show="selfReg" x-cloak class="ml-8 space-y-2 border-l-2 border-stone-200 pl-4">
                    @foreach ([
                        'registration_open' => 'Usajili uko wazi',
                        'editing_enabled' => 'Wanaweza kuhariri taarifa zao',
                    ] as $key => $label)
                        <label class="flex items-center gap-3 text-sm">
                            <input type="hidden" name="{{ $key }}" value="0">
                            <input type="checkbox" name="{{ $key }}" value="1" class="form-checkbox" @checked($toggle($key))>
                            {{ $label }}
                        </label>
                    @endforeach
                    <div class="pt-2">
                        <label for="registration_deadline" class="form-label">Mwisho wa usajili <span class="font-normal text-stone-500">(hiari)</span></label>
                        <input id="registration_deadline" name="registration_deadline" type="date" value="{{ old('registration_deadline', $event->registration_deadline?->toDateString()) }}" class="form-input sm:max-w-xs">
                        <p class="form-hint">Usajili utafungwa wenyewe baada ya tarehe hii.</p>
                        <x-field-error name="registration_deadline" />
                    </div>
                    <div class="pt-2">
                        <label for="retention_deadline" class="form-label">Futa nyaraka tarehe</label>
                        <input id="retention_deadline" name="retention_deadline" type="date" value="{{ old('retention_deadline', $event->retention_deadline?->toDateString()) }}" class="form-input sm:max-w-xs">
                        <x-field-error name="retention_deadline" />
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="form-label">Nyaraka zinazohitajika</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (DocumentRequirement::cases() as $case)
                        <label class="cursor-pointer rounded-xl border border-stone-200 p-3 text-sm transition hover:border-stone-300 has-checked:border-burgundy-600 has-checked:bg-burgundy-50 has-checked:ring-1 has-checked:ring-burgundy-600 has-focus-visible:outline-2 has-focus-visible:outline-gold-500">
                            <input type="radio" name="document_requirement" value="{{ $case->value }}" x-model="documents" @checked($documentRequirement === $case->value) class="sr-only">
                            <span class="font-semibold">{{ $case->label() }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="document_requirement" />
                <p class="form-hint" x-show="documents === 'id' || documents === 'both'" x-cloak>Picha ya upande mmoja wa kitambulisho · JPG, PNG au PDF · hadi MB 10.</p>
                <div x-show="documents === 'other' || documents === 'both'" x-cloak class="ml-1 space-y-3 border-l-2 border-stone-200 pl-4">
                    <div>
                        <label for="other_document_label" class="form-label">Jina la nyaraka</label>
                        <input id="other_document_label" name="other_document_label" value="{{ old('other_document_label', $event->other_document_label) }}" maxlength="150" placeholder="mf. Barua ya utambulisho kutoka Parokia" class="form-input">
                        <x-field-error name="other_document_label" />
                    </div>
                    <div>
                        <span class="form-label">Aina za faili zinazokubalika</span>
                        <div class="flex flex-wrap gap-4">
                            @foreach (Event::DOCUMENT_FILE_TYPES as $fileType)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="other_document_types[]" value="{{ $fileType }}" class="form-checkbox" @checked(in_array($fileType, $otherTypes, true))>
                                    {{ mb_strtoupper($fileType) }}
                                </label>
                            @endforeach
                        </div>
                        <x-field-error name="other_document_types" />
                    </div>
                </div>
            </fieldset>

            <details class="text-sm">
                <summary class="cursor-pointer font-semibold text-burgundy-800">Taarifa ya faragha ya tukio (hiari)</summary>
                <textarea name="privacy_notice" rows="4" maxlength="3000" class="form-input mt-2" placeholder="Ikiachwa wazi, taarifa ya jumla itatumika.">{{ old('privacy_notice', $event->privacy_notice) }}</textarea>
            </details>

            <button type="submit" class="btn-primary"><x-icon name="check" class="size-4" /> {{ $isNew ? 'Unda Tukio' : 'Hifadhi' }}</button>
        </form>

    </div>
</x-layouts.admin>
