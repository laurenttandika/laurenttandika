<?php

namespace App\Http\Requests\Member;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class UpdateParticipationRequest extends FormRequest
{
    use ParticipantDetailsRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'public_display_consent' => ['nullable', 'boolean'],
            'document' => $event->requires_id && $event->editing_enabled ? $this->documentRules(required: false) : ['exclude'],
        ];
    }
}
