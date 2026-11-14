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
            'phone_number' => $this->phoneRules(required: true, ignoreMemberId: $member->id),
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('members', 'email')->ignore($member->id)],
        ];
    }
}
