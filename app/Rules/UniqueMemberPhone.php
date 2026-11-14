<?php

namespace App\Rules;

use App\Models\Member;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Ensures a member does not take a phone number that belongs to another member.
 */
class UniqueMemberPhone implements ValidationRule
{
    public function __construct(private ?int $ignoreMemberId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = PhoneNumber::normalize(is_string($value) ? $value : null);

        if ($normalized === null) {
            return;
        }

        $exists = Member::query()
            ->where('phone_number', $normalized)
            ->when($this->ignoreMemberId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($exists) {
            $fail('Namba hii ya simu tayari inatumiwa na mwanachama mwingine.');
        }
    }
}
