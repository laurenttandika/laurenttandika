@props(['name'])
@error($name)
    <p class="form-error" id="{{ $name }}-error">{{ $message }}</p>
@enderror
