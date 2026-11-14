<?php

namespace App\Http\Requests\Concerns;

use App\Rules\IdentityDocumentFile;
use App\Rules\TanzanianPhoneNumber;
use App\Rules\UniqueMemberPhone;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;

/**
 * Shared validation for member name, phone number, ID document and amounts.
 */
trait ParticipantDetailsRules
{
    protected function prepareParticipantDetails(): void
    {
        if (is_string($this->input('full_name'))) {
            $this->merge(['full_name' => Str::squish($this->input('full_name'))]);
        }

        foreach (['expected_amount', 'payment_amount', 'amount', 'default_amount', 'target_amount'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => str_replace([',', ' ', 'TZS', 'tzs'], '', $this->input($field))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function nameRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'min:2', 'max:150'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function phoneRules(bool $required, ?int $ignoreMemberId = null, bool $unique = true): array
    {
        return array_values(array_filter([
            $required ? 'required' : 'nullable',
            'string',
            'max:20',
            new TanzanianPhoneNumber,
            $unique ? new UniqueMemberPhone($ignoreMemberId) : null,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function documentRules(bool $required): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'max:'.config('uwaka.documents.max_kilobytes'),
            'mimes:jpg,jpeg,png,pdf',
            'extensions:jpg,jpeg,png,pdf',
            new IdentityDocumentFile,
        ];
    }

    public function normalizedPhoneNumber(): ?string
    {
        return PhoneNumber::normalize($this->validated('phone_number'));
    }
}
