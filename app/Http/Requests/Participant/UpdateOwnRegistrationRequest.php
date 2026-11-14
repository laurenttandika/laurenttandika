<?php

namespace App\Http\Requests\Participant;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\ParticipantEditToken;
use App\Services\EditTokens;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOwnRegistrationRequest extends FormRequest
{
    use ParticipantDetailsRules;

    private ?ParticipantEditToken $editToken = null;

    /**
     * The private edit token in the URL is the participant's authorization.
     * Unknown, expired or revoked tokens respond with 404.
     */
    public function authorize(EditTokens $tokens): bool
    {
        $this->editToken = $tokens->resolve((string) $this->route('token'));

        abort_if($this->editToken === null, 404);

        return true;
    }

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
            ...$this->participantDetailsRules(documentRequired: false, ignoreParticipantId: $this->editToken?->participant_id),
            'public_display_consent' => ['nullable', 'boolean'],
        ];
    }

    public function editToken(): ParticipantEditToken
    {
        return $this->editToken;
    }
}
