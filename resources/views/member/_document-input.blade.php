@php($maxBytes = config('uwaka.documents.max_kilobytes') * 1024)
<div x-data="filePicker({{ $maxBytes }})">
    <span class="form-label">Kitambulisho @if ($required)<span class="text-red-700">*</span>@endif</span>
    <label for="document" @class(['flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed px-4 py-6 text-center transition hover:border-burgundy-400 hover:bg-burgundy-50/50', 'border-red-400 bg-red-50/40' => $errors->has('document'), 'border-stone-300 bg-ivory' => ! $errors->has('document')])>
        <x-icon name="upload" class="size-7 text-burgundy-600" />
        <span class="text-sm font-semibold text-burgundy-800" x-text="fileName ?? 'Chagua picha au PDF'">Chagua picha au PDF</span>
        <span class="text-xs text-stone-500">Upande mmoja · JPG, PNG, PDF · hadi MB 10</span>
        <input id="document" name="document" type="file" class="sr-only" accept="image/jpeg,image/png,application/pdf,.jpg,.jpeg,.png,.pdf"
               @if ($required) required @endif @change="pick">
    </label>
    <p x-show="tooLarge" x-cloak class="form-error">Faili ni kubwa kuliko MB 10.</p>
    <x-field-error name="document" />
</div>
