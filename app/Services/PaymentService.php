<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Participant;
use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records, reverses and corrects manual contribution payments. Financial
 * history is append-only: payments are never deleted, only reversed.
 */
class PaymentService
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * Record a payment. The submission UUID makes the operation idempotent so
     * double-submitted forms do not create duplicate payments.
     *
     * @param  array{uuid: string, amount: int, payment_method: string, payment_date: string, payment_reference?: ?string, notes?: ?string}  $data
     * @return array{payment: Payment, duplicate: bool}
     */
    public function record(Participant $participant, Admin $admin, array $data): array
    {
        $existing = Payment::query()->where('uuid', $data['uuid'])->first();

        if ($existing !== null) {
            return ['payment' => $existing, 'duplicate' => true];
        }

        try {
            $payment = DB::transaction(function () use ($participant, $admin, $data) {
                $payment = $this->createPayment($participant, $admin, $data);

                $this->activity->log('payment.recorded', $participant, newValues: $this->auditValues($payment), admin: $admin);

                return $payment;
            });
        } catch (UniqueConstraintViolationException) {
            return ['payment' => Payment::query()->where('uuid', $data['uuid'])->firstOrFail(), 'duplicate' => true];
        }

        return ['payment' => $payment, 'duplicate' => false];
    }

    public function reverse(Payment $payment, Admin $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $payment = $this->lockValidPayment($payment);

            $this->markReversed($payment, $admin, $reason);

            $this->activity->log('payment.reversed', $payment->loadMissing('participant')->participant, $this->auditValues($payment), [
                'payment_uuid' => $payment->uuid,
                'reversal_reason' => $reason,
            ], $admin);

            return $payment;
        });
    }

    /**
     * Reverse the original payment and record the corrected entry in its place.
     *
     * @param  array{uuid: string, amount: int, payment_method: string, payment_date: string, payment_reference?: ?string, notes?: ?string}  $data
     */
    public function correct(Payment $payment, Admin $admin, string $reason, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason, $data) {
            $original = $this->lockValidPayment($payment)->load('participant');

            $this->markReversed($original, $admin, $reason);

            $replacement = $this->createPayment($original->participant, $admin, [
                ...$data,
                'replaces_payment_id' => $original->id,
            ]);

            $this->activity->log('payment.corrected', $original->participant, $this->auditValues($original), [
                ...$this->auditValues($replacement),
                'reason' => $reason,
            ], $admin);

            return $replacement;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createPayment(Participant $participant, Admin $admin, array $data): Payment
    {
        $payment = new Payment([
            'uuid' => $data['uuid'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'],
            'payment_reference' => $data['payment_reference'] ?? null,
            'payment_date' => $data['payment_date'],
            'notes' => $data['notes'] ?? null,
            'replaces_payment_id' => $data['replaces_payment_id'] ?? null,
        ]);

        $payment->participant()->associate($participant);
        $payment->recorder()->associate($admin);
        $payment->save();

        return $payment;
    }

    private function lockValidPayment(Payment $payment): Payment
    {
        $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->isReversed()) {
            throw ValidationException::withMessages([
                'reason' => 'Malipo haya tayari yamebatilishwa.',
            ]);
        }

        return $locked;
    }

    private function markReversed(Payment $payment, Admin $admin, string $reason): void
    {
        $payment->forceFill([
            'reversed_at' => now(),
            'reversed_by' => $admin->getKey(),
            'reversal_reason' => $reason,
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Payment $payment): array
    {
        return [
            'payment_uuid' => $payment->uuid,
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method->value,
            'payment_date' => $payment->payment_date->toDateString(),
            'payment_reference' => $payment->payment_reference,
        ];
    }
}
