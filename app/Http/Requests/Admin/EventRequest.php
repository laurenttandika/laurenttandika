<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContributionMode;
use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    use ParticipantDetailsRules;

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event
            ? $this->user()->can('update', $event)
            : $this->user()->can('create', Event::class);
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
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'event_date' => ['nullable', 'date'],
            'contribution_mode' => ['required', Rule::enum(ContributionMode::class)],
            'default_amount' => ['nullable', 'required_if:contribution_mode,fixed', 'integer', 'min:0', 'max:100000000'],
            'target_amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'apply_to_existing' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'self_registration' => ['nullable', 'boolean'],
            'requires_id' => ['nullable', 'boolean'],
            'registration_open' => ['nullable', 'boolean'],
            'editing_enabled' => ['nullable', 'boolean'],
            'public_list' => ['nullable', 'boolean'],
            'show_expenses' => ['nullable', 'boolean'],
            'privacy_notice' => ['nullable', 'string', 'max:3000'],
            'retention_deadline' => ['nullable', 'date', 'after_or_equal:event_date'],
            'registration_deadline' => ['nullable', 'date'],
            'contribution_deadline' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'default_amount.required_if' => 'Weka kiasi cha mchango kwa kila mshiriki.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        $mode = ContributionMode::from($this->validated('contribution_mode'));
        $selfRegistration = $this->boolean('self_registration');

        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
            'event_date' => $this->validated('event_date'),
            'contribution_mode' => $mode,
            'default_amount' => $mode === ContributionMode::Fixed ? (int) $this->validated('default_amount') : null,
            'target_amount' => $this->validated('target_amount'),
            'is_published' => $this->boolean('is_published'),
            'self_registration' => $selfRegistration,
            'requires_id' => $selfRegistration && $this->boolean('requires_id'),
            'registration_open' => $this->boolean('registration_open'),
            'editing_enabled' => $this->boolean('editing_enabled'),
            'public_list' => $this->boolean('public_list'),
            'show_expenses' => $this->boolean('show_expenses'),
            'privacy_notice' => $this->validated('privacy_notice'),
            'retention_deadline' => $this->validated('retention_deadline'),
            'registration_deadline' => $selfRegistration ? $this->validated('registration_deadline') : null,
            'contribution_deadline' => $this->validated('contribution_deadline'),
        ];
    }
}
