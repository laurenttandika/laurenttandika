<?php

namespace Database\Factories;

use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_reference' => 'UWK-'.Str::upper(Str::random(6)),
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            'phone_number' => '+2557'.fake()->unique()->numerify('########'),
            'public_display_consent' => false,
            'consent_recorded_at' => now(),
            'registered_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Participant $participant) {
            if (! $participant->contribution()->exists()) {
                $participant->contribution()->create(['required_amount' => 40000]);
            }
        });
    }

    public function publiclyListed(): static
    {
        return $this->state(fn () => ['public_display_consent' => true]);
    }

    public function requiring(int $amount): static
    {
        return $this->afterCreating(fn (Participant $participant) => $participant->contribution()->updateOrCreate([], ['required_amount' => $amount]));
    }
}
