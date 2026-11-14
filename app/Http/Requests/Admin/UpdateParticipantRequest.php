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

        if ($this->hasFile('document') && ! $this->user()->can('replaceDocument', $participant)) {
            return false;
        }

        return $this->user()->can('update', $participant);
    }

    protected function prepareForValidation(): void
    {
        $this->prepareParticipantDetails();

        if (is_string($this->input('required_amount'))) {
            $this->merge(['required_amount' => str_replace([',', ' '], '', $this->input('required_amount'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Participant $participant */
        $participant = $this->route('participant');

        return [
            ...$this->participantDetailsRules(documentRequired: false, ignoreParticipantId: $participant->id),
            'public_display_consent' => ['nullable', 'boolean'],
            'required_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
