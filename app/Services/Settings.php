<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;

/**
 * Typed access to administrator-managed settings stored in the "settings" table.
 */
class Settings
{
    public const DEFAULT_PRIVACY_NOTICE = 'Taarifa zako (jina, namba ya simu na kitambulisho) zinakusanywa kwa ajili ya kuandaa Safari ya UWAKA kwenda Morogoro pekee, ikiwemo usajili, usafiri na malazi. Taarifa hizi zinaonekana kwa wasimamizi walioidhinishwa wa safari tu na hazitatolewa kwa mtu mwingine yeyote. Vitambulisho na taarifa binafsi vitafutwa baada ya safari kukamilika, kwa mujibu wa tarehe ya mwisho ya uhifadhi iliyowekwa na wasimamizi.';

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
        return $this->get('app_name') ?: 'UWAKA SAFARI MOROGORO';
    }

    public function contributionAmount(): int
    {
        return (int) ($this->get('contribution_amount') ?? config('uwaka.default_contribution_amount'));
    }

    public function registrationOpen(): bool
    {
        return $this->bool('registration_open', true);
    }

    public function participantEditingEnabled(): bool
    {
        return $this->bool('participant_editing_enabled', true);
    }

    public function publicContributionsVisible(): bool
    {
        return $this->bool('public_contributions_visible', true);
    }

    public function tripDate(): ?CarbonImmutable
    {
        return $this->date('trip_date');
    }

    public function retentionDeadline(): ?CarbonImmutable
    {
        return $this->date('retention_deadline');
    }

    public function privacyNotice(): string
    {
        return $this->get('privacy_notice') ?: self::DEFAULT_PRIVACY_NOTICE;
    }

    public function participantPasswordHash(): ?string
    {
        return $this->get('participant_password_hash');
    }

    public function hasParticipantPassword(): bool
    {
        return filled($this->participantPasswordHash());
    }

    public function setParticipantPassword(string $password): void
    {
        $this->set('participant_password_hash', Hash::make($password));
    }

    public function checkParticipantPassword(string $password): bool
    {
        $hash = $this->participantPasswordHash();

        return $hash !== null && $hash !== '' && Hash::check($password, $hash);
    }

    /**
     * A value that changes whenever the participant password changes, used to
     * invalidate existing participant sessions after a password change.
     */
    public function participantPasswordFingerprint(): ?string
    {
        $hash = $this->participantPasswordHash();

        return $hash ? hash_hmac('sha256', $hash, (string) config('app.key')) : null;
    }

    private function bool(string $key, bool $default): bool
    {
        $value = $this->get($key);

        return $value === null ? $default : $value === '1';
    }

    private function date(string $key): ?CarbonImmutable
    {
        $value = $this->get($key);

        return $value ? CarbonImmutable::parse($value) : null;
    }
}
