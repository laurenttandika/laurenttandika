<?php

namespace App\Http\Requests\Member;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use Illuminate\Foundation\Http\FormRequest;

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
            'password' => $this->memberPasswordRules(required: false),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.min' => 'Nenosiri liwe na angalau herufi :min.',
        ];
    }
}
