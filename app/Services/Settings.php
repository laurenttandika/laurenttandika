<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Global settings. Event-specific options live on the Event model.
 */
class Settings
{
    public const DEFAULT_PRIVACY_NOTICE = 'Taarifa zako zinatumika kwa ajili ya kuandaa tukio hili pekee. Zinaonekana kwa wasimamizi walioidhinishwa tu na hazitatolewa kwa mtu mwingine. Namba ya simu haionyeshwi hadharani. Vitambulisho vitafutwa baada ya tukio kukamilika.';

    /**
     * @var array<string, ?string>|null
     */
    private ?array $values = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $this->values ??= Setting::query()->pluck('value', 'key')->all();

        return $this->values[$key] ?? $default;
    }

    public function set(string $key, ?string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        if ($this->values !== null) {
            $this->values[$key] = $value;
        }
    }

    public function flush(): void
    {
        $this->values = null;
    }

    public function appName(): string
    {
        return $this->get('app_name') ?: 'UWAKA';
    }

    public function privacyNotice(): string
    {
        return $this->get('privacy_notice') ?: self::DEFAULT_PRIVACY_NOTICE;
    }
}
