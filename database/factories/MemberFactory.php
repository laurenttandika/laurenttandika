<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            'phone_number' => '+2557'.fake()->unique()->numerify('########'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A verified member with their own personal password.
     */
    public function activated(string $password = 'Siri2026!'): static
    {
        return $this->state(fn () => ['password' => $password, 'uses_default_password' => false, 'verified_at' => now()]);
    }

    /**
     * A member with a personal password who has not been verified
     * (e.g. they changed the shared default password themselves).
     */
    public function unverified(string $password = 'Siri2026!'): static
    {
        return $this->state(fn () => ['password' => $password, 'uses_default_password' => false, 'verified_at' => null]);
    }

    public function withoutPhone(): static
    {
        return $this->state(fn () => ['phone_number' => null]);
    }
}
