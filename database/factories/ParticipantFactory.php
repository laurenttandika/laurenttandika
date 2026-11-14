<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    /**
     * Participants default to a fixed TZS 40,000 event, like the original trip.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory()->fixed(),
            'member_id' => Member::factory(),
            'status' => MembershipStatus::Approved,
            'registration_reference' => 'UWK-'.Str::upper(Str::random(6)),
            'expected_amount' => 40000,
            'public_display_consent' => false,
            'consent_recorded_at' => now(),
            'registered_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => MembershipStatus::Pending]);
    }

    public function rejected(string $reason = 'Nafasi zimejaa'): static
    {
        return $this->state(fn () => ['status' => MembershipStatus::Rejected, 'rejection_reason' => $reason, 'reviewed_at' => now()]);
    }

    public function publiclyListed(): static
    {
        return $this->state(fn () => ['public_display_consent' => true]);
    }

    /**
     * Join the given event, using its default amount as the expected amount.
     */
    public function forEvent(Event $event): static
    {
        return $this->state(fn () => [
            'event_id' => $event->id,
            'expected_amount' => $event->contribution_mode->hasObligation() ? $event->default_amount : null,
        ]);
    }

    public function named(string $name): static
    {
        return $this->for(Member::factory()->state(['full_name' => $name]));
    }
}
