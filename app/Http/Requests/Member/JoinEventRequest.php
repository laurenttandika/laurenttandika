<?php

namespace App\Http\Requests\Member;

use App\Enums\ContributionMode;
use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class JoinEventRequest extends FormRequest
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
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'expected_amount' => $event->contribution_mode === ContributionMode::Pledge
                ? ['required', 'integer', 'min:1', 'max:100000000']
                : ['exclude'],
            'document' => $event->requires_id ? $this->documentRules(required: true) : ['exclude'],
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
            'privacy_consent.accepted' => 'Lazima ukubali matumizi ya taarifa zako.',
            'expected_amount.required' => 'Weka kiasi cha ahadi yako.',
        ];
    }
}
