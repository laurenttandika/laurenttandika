<x-layouts.admin title="Mipangilio">
    <x-page-heading title="Mipangilio" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="card max-w-2xl space-y-5 p-6 sm:p-8" x-data="submitOnce()" @submit="submit">
        @csrf
        @method('PUT')
        <div>
            <label for="app_name" class="form-label">Jina la mfumo</label>
            <input id="app_name" name="app_name" maxlength="100" required value="{{ old('app_name', $settings->appName()) }}" class="form-input">
            <x-field-error name="app_name" />
        </div>
        <div>
            <label for="privacy_notice" class="form-label">Taarifa ya faragha (ya jumla)</label>
            <textarea id="privacy_notice" name="privacy_notice" rows="6" maxlength="3000" required class="form-input">{{ old('privacy_notice', $settings->privacyNotice()) }}</textarea>
            <x-field-error name="privacy_notice" />
        </div>
        <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi</button>
    </form>
</x-layouts.admin>
