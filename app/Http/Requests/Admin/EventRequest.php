<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContributionMode;
use App\Enums\DocumentRequirement;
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

        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => mb_strtolower(trim($this->input('slug'))) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $event = $this->route('event');

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(['jipya']), Rule::unique('events', 'slug')->ignore($event instanceof Event ? $event->id : null)],
            'description' => ['nullable', 'string', 'max:500'],
            'event_date' => ['nullable', 'date'],
            'contribution_mode' => ['required', Rule::enum(ContributionMode::class)],
            'default_amount' => ['nullable', 'required_if:contribution_mode,fixed', 'integer', 'min:0', 'max:100000000'],
            'target_amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'apply_to_existing' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'self_registration' => ['nullable', 'boolean'],
            'document_requirement' => ['nullable', Rule::enum(DocumentRequirement::class)],
            'other_document_label' => ['nullable', 'string', 'max:150'],
            'other_document_types' => ['nullable', 'array', 'required_if:document_requirement,other,both'],
            'other_document_types.*' => ['string', Rule::in(Event::DOCUMENT_FILE_TYPES)],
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
            'slug.regex' => 'Kiungo kitumie herufi ndogo, namba na vistari tu (mf. safari-morogoro).',
            'slug.unique' => 'Kiungo hiki tayari kinatumika na tukio jingine.',
            'other_document_types.required_if' => 'Chagua aina za faili zinazokubalika kwa nyaraka.',
        ];
    }

    /**
     * The registration link slug, when the administrator set one.
     */
    public function slug(): ?string
    {
        return $this->validated('slug');
    }

    /**
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        $mode = ContributionMode::from($this->validated('contribution_mode'));
        $selfRegistration = $this->boolean('self_registration');
        $documentRequirement = DocumentRequirement::tryFrom((string) $this->validated('document_requirement')) ?? DocumentRequirement::None;

        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
            'event_date' => $this->validated('event_date'),
            'contribution_mode' => $mode,
            'default_amount' => $mode === ContributionMode::Fixed ? (int) $this->validated('default_amount') : null,
            'target_amount' => $this->validated('target_amount'),
            'is_published' => $this->boolean('is_published'),
            'self_registration' => $selfRegistration,
            'document_requirement' => $documentRequirement,
            'other_document_label' => $documentRequirement->requiresOtherDocument() ? $this->validated('other_document_label') : null,
            'other_document_types' => $documentRequirement->requiresOtherDocument()
                ? implode(',', array_values(array_intersect(Event::DOCUMENT_FILE_TYPES, $this->validated('other_document_types') ?? [])))
                : null,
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
