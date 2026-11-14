<?php

namespace App\Http\Requests\Member;

use App\Enums\ContributionMode;
use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A logged-in member applying to join another event.
 */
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
            ...$this->eventDocumentRules($event, fn () => true),
            'public_display_consent' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expected_amount.required' => 'Weka kiasi cha ahadi yako.',
            'document.required' => 'Pakia picha ya kitambulisho chako.',
            'other_document.required' => 'Pakia nyaraka zinazohitajika.',
        ];
    }
}
