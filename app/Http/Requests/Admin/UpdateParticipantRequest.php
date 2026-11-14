<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Participant;
use Illuminate\Foundation\Http\FormRequest;

class UpdateParticipantRequest extends FormRequest
{
    use ParticipantDetailsRules;

    public function authorize(): bool
    {
        /** @var Participant $participant */
        $participant = $this->route('participant');

        foreach ($participant->event->requiredDocumentTypes() as $type) {
            if ($this->hasFile($type->inputName()) && $participant->document($type) !== null && ! $this->user()->can('replaceDocument', $participant)) {
                return false;
            }
        }

        return $this->user()->can('update', $participant);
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
        /** @var Participant $participant */
        $participant = $this->route('participant');
        $hasObligation = $participant->event->contribution_mode->hasObligation();

        return [
            'full_name' => $this->nameRules(),
            'phone_number' => $this->phoneRules(required: false, ignoreMemberId: $participant->member_id),
            'expected_amount' => $hasObligation ? ['required', 'integer', 'min:0', 'max:100000000'] : ['exclude'],
            'public_display_consent' => ['nullable', 'boolean'],
            ...$this->eventDocumentRules($participant->event, fn () => false),
        ];
    }
}
