<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Participant;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'participant_id' => Participant::factory(),
            'amount' => 10000,
            'payment_method' => PaymentMethod::MPesa,
            'payment_reference' => Str::upper(Str::random(10)),
            'payment_date' => now()->toDateString(),
            'notes' => null,
            'recorded_by' => Admin::factory(),
        ];
    }

    public function reversed(?Admin $by = null): static
    {
        return $this->state(fn () => [
            'reversed_at' => now(),
            'reversed_by' => $by?->id ?? Admin::factory(),
            'reversal_reason' => 'Imerekodiwa kimakosa',
        ]);
    }
}
