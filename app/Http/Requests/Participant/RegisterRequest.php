<?php

namespace App\Http\Requests\Participant;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            ...$this->participantDetailsRules(documentRequired: true),
            'privacy_consent' => ['accepted'],
            'public_display_consent' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'privacy_consent.accepted' => 'Lazima ukubali matumizi ya taarifa zako ili kujisajili.',
        ];
    }
}
