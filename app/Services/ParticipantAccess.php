<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;

/**
 * Session-based gate for the shared participant registration password.
 *
 * This is completely independent from administrator authentication: it only
 * stores a short-lived marker in the session and never logs anyone in.
 */
class ParticipantAccess
{
    private const SESSION_KEY = 'participant_access';

    public function __construct(private Settings $settings) {}

    public function grant(Session $session): void
    {
        $session->regenerate();

        $session->put(self::SESSION_KEY, [
            'granted_at' => now()->getTimestamp(),
            'fingerprint' => $this->settings->participantPasswordFingerprint(),
        ]);
    }

    public function revoke(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    public function isGranted(Session $session): bool
    {
        $access = $session->get(self::SESSION_KEY);

        if (! is_array($access) || ! isset($access['granted_at'], $access['fingerprint'])) {
            return false;
        }

        $fingerprint = $this->settings->participantPasswordFingerprint();

        if ($fingerprint === null || ! hash_equals($fingerprint, (string) $access['fingerprint'])) {
            return false;
        }

        $lifetimeSeconds = config('uwaka.participant_access_lifetime') * 60;

        return now()->getTimestamp() - (int) $access['granted_at'] <= $lifetimeSeconds;
    }
}
