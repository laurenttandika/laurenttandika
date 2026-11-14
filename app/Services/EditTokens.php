<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\ParticipantEditToken;
use Illuminate\Support\Str;

/**
 * Issues and resolves private participant edit links. Only a SHA-256 hash of
 * each token is stored; the raw token is shown once and never persisted.
 */
class EditTokens
{
    /**
     * Revoke any active tokens for the participant and issue a fresh one.
     * Returns the raw token.
     */
    public function issue(Participant $participant): string
    {
        $this->revokeAll($participant);

        $token = Str::random(64);

        $participant->editTokens()->create([
            'token_hash' => self::hash($token),
            'expires_at' => now()->addDays(config('uwaka.edit_link_lifetime_days')),
        ]);

        return $token;
    }

    public function revokeAll(Participant $participant): void
    {
        $participant->editTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /**
     * Resolve an active token, or null when unknown, expired or revoked.
     */
    public function resolve(string $token): ?ParticipantEditToken
    {
        if (strlen($token) !== 64 || ! ctype_alnum($token)) {
            return null;
        }

        return ParticipantEditToken::query()
            ->active()
            ->where('token_hash', self::hash($token))
            ->with('participant')
            ->first();
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
