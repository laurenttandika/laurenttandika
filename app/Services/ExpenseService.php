<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Expense;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records matumizi. Entries are never deleted, only reversed with a reason.
 */
class ExpenseService
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array{uuid: string, amount: int, spent_on: string, description: string, reference?: ?string, notes?: ?string}  $data
     * @return array{expense: Expense, duplicate: bool}
     */
    public function record(Event $event, Admin $admin, array $data): array
    {
        if ($existing = Expense::query()->where('uuid', $data['uuid'])->first()) {
            return ['expense' => $existing, 'duplicate' => true];
        }

        try {
            $expense = DB::transaction(function () use ($event, $admin, $data) {
                $expense = new Expense($data);
                $expense->event()->associate($event);
                $expense->recorder()->associate($admin);
                $expense->save();

                $this->activity->log('expense.recorded', $event, newValues: [
                    'amount' => $expense->amount,
                    'description' => $expense->description,
                    'spent_on' => $expense->spent_on->toDateString(),
                ], admin: $admin);

                return $expense;
            });
        } catch (UniqueConstraintViolationException) {
            return ['expense' => Expense::query()->where('uuid', $data['uuid'])->firstOrFail(), 'duplicate' => true];
        }

        return ['expense' => $expense, 'duplicate' => false];
    }

    public function reverse(Expense $expense, Admin $admin, string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $admin, $reason) {
            $expense = Expense::query()->whereKey($expense->getKey())->lockForUpdate()->with('event')->firstOrFail();

            if ($expense->isReversed()) {
                throw ValidationException::withMessages(['reason' => 'Matumizi haya tayari yamebatilishwa.']);
            }

            $expense->forceFill([
                'reversed_at' => now(),
                'reversed_by' => $admin->id,
                'reversal_reason' => $reason,
            ])->save();

            $this->activity->log('expense.reversed', $expense->event, [
                'amount' => $expense->amount,
                'description' => $expense->description,
            ], ['reversal_reason' => $reason], $admin);

            return $expense;
        });
    }
}
