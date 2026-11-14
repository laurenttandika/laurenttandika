@php
    $type ??= \App\Enums\DocumentType::Id;
    $field = $type->inputName();
    $maxBytes = config('uwaka.documents.max_kilobytes') * 1024;
    $extensions = $event->allowedDocumentExtensions($type);
    $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
    $accept = collect($extensions)->flatMap(fn ($extension) => [$mimes[$extension], '.'.$extension])->unique()->implode(',');
    $typesLabel = collect($extensions)->reject(fn ($extension) => $extension === 'jpeg')->map(fn ($extension) => mb_strtoupper($extension))->implode(', ');
    $label ??= $event->documentLabel($type);
@endphp
<div x-data="filePicker({{ $maxBytes }})">
    <span class="form-label">{{ $label }} @if ($required)<span class="text-red-700">*</span>@endif</span>
    <label for="{{ $field }}" @class(['flex min-h-28 cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed px-4 py-6 text-center transition hover:border-burgundy-400 hover:bg-burgundy-50/50', 'border-red-400 bg-red-50/40' => $errors->has($field), 'border-stone-300 bg-ivory' => ! $errors->has($field)])>
        <x-icon :name="$type === \App\Enums\DocumentType::Id ? 'id-card' : 'file-text'" class="size-8 text-burgundy-600" />
        <span class="text-base font-semibold text-burgundy-800" x-text="fileName ?? 'Gusa hapa kuchagua faili'">Gusa hapa kuchagua faili</span>
        <span class="text-xs text-stone-500">
            @if ($type === \App\Enums\DocumentType::Id)Upande mmoja wa kitambulisho · @endif{{ $typesLabel }} · hadi MB 10
        </span>
        <input id="{{ $field }}" name="{{ $field }}" type="file" class="sr-only" accept="{{ $accept }}"
               @if ($required) required @endif @change="pick">
    </label>
    <p x-show="tooLarge" x-cloak class="form-error">Faili ni kubwa kuliko MB 10.</p>
    <x-field-error :name="$field" />
</div>
