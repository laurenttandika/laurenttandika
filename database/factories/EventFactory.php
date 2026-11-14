<?php

namespace Database\Factories;

use App\Enums\ContributionMode;
use App\Enums\DocumentRequirement;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tukio '.fake()->unique()->words(2, true),
            'contribution_mode' => ContributionMode::Voluntary,
            'default_amount' => null,
            'is_published' => true,
            'self_registration' => false,
            'document_requirement' => DocumentRequirement::None,
            'registration_open' => true,
            'editing_enabled' => true,
            'public_list' => true,
            'show_expenses' => true,
        ];
    }

    public function fixed(int $amount = 40000): static
    {
        return $this->state(fn () => ['contribution_mode' => ContributionMode::Fixed, 'default_amount' => $amount]);
    }

    public function pledge(): static
    {
        return $this->state(fn () => ['contribution_mode' => ContributionMode::Pledge]);
    }

    /**
     * Members can join this event themselves, optionally uploading an ID.
     */
    public function withSelfRegistration(bool $requiresId = true): static
    {
        return $this->state(fn () => [
            'self_registration' => true,
            'document_requirement' => $requiresId ? DocumentRequirement::IdImage : DocumentRequirement::None,
        ]);
    }

    /**
     * @param  list<string>  $fileTypes
     */
    public function requiringDocuments(DocumentRequirement $requirement, string $otherLabel = 'Barua ya Parokia', array $fileTypes = ['pdf']): static
    {
        return $this->state(fn () => [
            'document_requirement' => $requirement,
            'other_document_label' => $requirement->requiresOtherDocument() ? $otherLabel : null,
            'other_document_types' => $requirement->requiresOtherDocument() ? implode(',', $fileTypes) : null,
        ]);
    }
}
