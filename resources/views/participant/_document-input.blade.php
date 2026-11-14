{{-- Shared identification document picker. --}}
@php($maxBytes = config('uwaka.documents.max_kilobytes') * 1024)
<div x-data="filePicker({{ $maxBytes }})">
    <span class="form-label">Kitambulisho @if ($required) <span class="text-red-700">*</span> @endif</span>
    <label for="document" @class(['flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-8 text-center transition hover:border-burgundy-400 hover:bg-burgundy-50/50', 'border-red-400 bg-red-50/40' => $errors->has('document'), 'border-stone-300 bg-ivory' => ! $errors->has('document')])>
        <x-icon name="upload" class="size-8 text-burgundy-600" />
        <span class="text-sm font-semibold text-burgundy-800" x-text="fileName ?? '{{ $required ? 'Chagua picha au PDF ya kitambulisho' : 'Chagua kitambulisho kipya (si lazima)' }}'">{{ $required ? 'Chagua picha au PDF ya kitambulisho' : 'Chagua kitambulisho kipya (si lazima)' }}</span>
        <span class="text-xs text-stone-500">Upande mmoja tu · JPG, PNG au PDF · Hadi MB 10</span>
        <input id="document" name="document" type="file" class="sr-only" accept="image/jpeg,image/png,application/pdf,.jpg,.jpeg,.png,.pdf"
               @if ($required) required @endif @change="pick"
               @error('document') aria-invalid="true" aria-describedby="document-error" @enderror>
    </label>
    <p x-show="tooLarge" x-cloak class="form-error">Faili hili ni kubwa kuliko MB 10. Tafadhali chagua faili dogo zaidi.</p>
    <x-field-error name="document" />
    <p class="form-hint">Unaweza kupiga picha kwa kamera ya simu au kuchagua kutoka kwenye picha zako. Hakikisha maandishi yanasomeka vizuri.</p>
</div>
