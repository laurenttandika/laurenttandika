<?php

namespace App\Http\Requests\Member;

use App\Enums\ContributionMode;
use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use App\Models\Member;
use App\Rules\TanzanianPhoneNumber;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * A new person applying to join an event from its registration link:
 * name, phone number, an optional password and the event's documents.
 */
class RegisterForEventRequest extends FormRequest
{
    use ParticipantDetailsRules;

    /**
     * Existing accounts are never duplicated or changed here: someone whose
     * phone number is already registered is asked to log in, and joining
     * continues automatically afterwards.
     */
    protected function prepareForValidation(): void
    {
        $this->prepareParticipantDetails();

        /** @var Event $event */
        $event = $this->route('event');

        if ($this->user('member') !== null) {
            throw new HttpResponseException(redirect()->route('events.join', $event));
        }

        $phone = PhoneNumber::normalize(is_string($this->input('phone_number')) ? $this->input('phone_number') : null);

        if ($phone !== null && Member::query()->where('phone_number', $phone)->exists()) {
            throw new HttpResponseException(
                redirect()->route('member.login', ['tukio' => $event->slug])
                    ->withInput(['phone_number' => $this->input('phone_number')])
                    ->with('status', 'Namba hii tayari ina akaunti. Ingia kwa nenosiri lako ili kuendelea kujiunga na '.$event->name.'.'),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'full_name' => $this->nameRules(),
            'phone_number' => ['required', 'string', 'max:20', new TanzanianPhoneNumber],
            'password' => $this->memberPasswordRules(required: false),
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
            'full_name.required' => 'Andika jina lako kamili.',
            'phone_number.required' => 'Andika namba yako ya simu.',
            'password.min' => 'Nenosiri liwe na angalau herufi :min.',
            'expected_amount.required' => 'Weka kiasi cha ahadi yako.',
            'document.required' => 'Pakia picha ya kitambulisho chako.',
            'other_document.required' => 'Pakia nyaraka zinazohitajika.',
        ];
    }
}
