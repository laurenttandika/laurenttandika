<?php

namespace App\Http\Requests\Member;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use ParticipantDetailsRules;

    protected function prepareForValidation(): void
    {
        $this->prepareParticipantDetails();

        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email'))) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->user('member');

        return [
            'full_name' => $this->nameRules(),
            // The phone number identifies the account, so only verified account holders may change it.
            'phone_number' => $member->canManageSensitiveDetails()
                ? $this->phoneRules(required: true, ignoreMemberId: $member->id)
                : ['exclude'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('members', 'email')->ignore($member->id)],
        ];
    }
}
