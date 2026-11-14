<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'event_id' => Event::factory(),
            'amount' => 50000,
            'spent_on' => now()->toDateString(),
            'description' => 'Nauli ya basi',
            'recorded_by' => Admin::factory(),
        ];
    }

    public function reversed(): static
    {
        return $this->state(fn () => [
            'reversed_at' => now(),
            'reversed_by' => Admin::factory(),
            'reversal_reason' => 'Imerekodiwa kimakosa',
        ]);
    }
}
