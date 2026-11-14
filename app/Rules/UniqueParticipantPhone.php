<?php

namespace App\Rules;

use App\Models\Participant;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Ensures the normalised phone number is not already registered.
 */
class UniqueParticipantPhone implements ValidationRule
{
    public function __construct(private ?int $ignoreParticipantId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = PhoneNumber::normalize(is_string($value) ? $value : null);

        if ($normalized === null) {
            return;
        }

        $exists = Participant::query()
            ->where('phone_number', $normalized)
            ->when($this->ignoreParticipantId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($exists) {
            $fail('Namba hii ya simu tayari imesajiliwa. Kama ni yako, tumia kiungo chako binafsi kuhariri usajili au wasiliana na msimamizi.');
        }
    }
}
