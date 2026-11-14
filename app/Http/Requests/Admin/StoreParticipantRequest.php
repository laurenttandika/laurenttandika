<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContributionMode;
use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Quick entry by an administrator: pick an existing member or type a new
 * name, optionally record the first contribution in the same step.
 */
class StoreParticipantRequest extends FormRequest
{
    use ParticipantDetailsRules;

    public function authorize(): bool
    {
        return $this->user()->can('addParticipant', $this->route('event'));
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
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'member_id' => ['nullable', 'uuid', Rule::exists('members', 'uuid')],
            'full_name' => ['required_without:member_id', 'nullable', 'string', 'min:2', 'max:150'],
            'phone_number' => ['required_without:member_id', ...$this->phoneRules(required: false, unique: false)],
            'expected_amount' => match ($event->contribution_mode) {
                ContributionMode::Pledge => ['required', 'integer', 'min:1', 'max:100000000'],
                ContributionMode::Fixed => ['nullable', 'integer', 'min:0', 'max:100000000'],
                ContributionMode::Voluntary => ['exclude'],
            },
            'public_display_consent' => ['nullable', 'boolean'],
            'document' => $event->requires_id ? $this->documentRules(required: false) : ['exclude'],
            'uuid' => ['required', 'uuid'],
            'payment_amount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'payment_method' => ['required_with:payment_amount', 'nullable', Rule::enum(PaymentMethod::class)],
            'payment_date' => ['required_with:payment_amount', 'nullable', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required_without' => 'Andika jina au chagua mwanachama.',
            'phone_number.required_without' => 'Weka namba ya simu ya mwanachama mpya.',
            'expected_amount.required' => 'Weka kiasi cha ahadi.',
        ];
    }

    public function selectedMember(): ?Member
    {
        $uuid = $this->validated('member_id');

        return $uuid ? Member::query()->where('uuid', $uuid)->firstOrFail() : null;
    }
}
