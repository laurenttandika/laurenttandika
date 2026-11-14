<?php

namespace App\Http\Requests\Concerns;

use App\Enums\DocumentType;
use App\Models\Event;
use App\Models\Member;
use App\Rules\IdentityDocumentFile;
use App\Rules\TanzanianPhoneNumber;
use App\Rules\UniqueMemberPhone;
use App\Support\PhoneNumber;
use Illuminate\Http\UploadedFile;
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
     * @param  list<string>|null  $extensions
     * @return array<string, mixed>
     */
    protected function documentRules(bool $required, ?array $extensions = null): array
    {
        $extensions ??= ['jpg', 'jpeg', 'png', 'pdf'];

        return [
            $required ? 'required' : 'nullable',
            'file',
            'max:'.config('uwaka.documents.max_kilobytes'),
            'mimes:'.implode(',', $extensions),
            'extensions:'.implode(',', $extensions),
            new IdentityDocumentFile($extensions),
        ];
    }

    /**
     * Upload rules for every document type the event requires, keyed by field name.
     * Types the event does not require are excluded.
     *
     * @param  callable(DocumentType): bool  $isRequired
     * @return array<string, mixed>
     */
    protected function eventDocumentRules(Event $event, callable $isRequired): array
    {
        $rules = [];

        foreach (DocumentType::cases() as $type) {
            $rules[$type->inputName()] = in_array($type, $event->requiredDocumentTypes(), true)
                ? $this->documentRules($isRequired($type), $event->allowedDocumentExtensions($type))
                : ['exclude'];
        }

        return $rules;
    }

    /**
     * Validated uploads keyed by document type value.
     *
     * @return array<string, UploadedFile>
     */
    public function uploadedDocuments(): array
    {
        $documents = [];

        foreach (DocumentType::cases() as $type) {
            $file = $this->validated($type->inputName());

            if ($file !== null) {
                $documents[$type->value] = $file;
            }
        }

        return $documents;
    }

    /**
     * Participant passwords: short and simple on purpose (at least 4 characters).
     *
     * @return array<string, mixed>
     */
    protected function memberPasswordRules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'min:'.Member::MIN_PASSWORD_LENGTH, 'max:255'];
    }

    public function normalizedPhoneNumber(): ?string
    {
        return PhoneNumber::normalize($this->validated('phone_number'));
    }
}
