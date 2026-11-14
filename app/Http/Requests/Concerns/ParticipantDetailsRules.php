<?php

namespace App\Http\Requests\Concerns;

use App\Rules\IdentityDocumentFile;
use App\Rules\TanzanianPhoneNumber;
use App\Rules\UniqueParticipantPhone;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;

/**
 * Shared validation for participant name, phone number and ID document.
 */
trait ParticipantDetailsRules
{
    protected function prepareParticipantDetails(): void
    {
        if (is_string($this->input('full_name'))) {
            $this->merge(['full_name' => Str::squish($this->input('full_name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function participantDetailsRules(bool $documentRequired, ?int $ignoreParticipantId = null): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone_number' => ['required', 'string', 'max:20', new TanzanianPhoneNumber, new UniqueParticipantPhone($ignoreParticipantId)],
            'document' => [
                $documentRequired ? 'required' : 'nullable',
                'file',
                'max:'.config('uwaka.documents.max_kilobytes'),
                'mimes:jpg,jpeg,png,pdf',
                'extensions:jpg,jpeg,png,pdf',
                new IdentityDocumentFile,
            ],
        ];
    }

    public function normalizedPhoneNumber(): string
    {
        return (string) PhoneNumber::normalize($this->validated('phone_number'));
    }
}
