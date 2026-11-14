<?php

namespace App\Http\Requests\Member;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class SignupRequest extends FormRequest
{
    use ParticipantDetailsRules;

    protected function prepareForValidation(): void
    {
        $this->prepareParticipantDetails();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => $this->nameRules(),
            'phone_number' => $this->phoneRules(required: true),
            'password' => ['required', 'confirmed', Password::min(8)],
            'privacy_consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'privacy_consent.accepted' => 'Lazima ukubali matumizi ya taarifa zako.',
        ];
    }
}
