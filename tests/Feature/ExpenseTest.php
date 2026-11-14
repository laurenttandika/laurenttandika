<?php

use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\ContributionStatistics;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->event = Event::factory()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function expenseData(array $overrides = []): array
{
    return [
        'uuid' => (string) Str::uuid(),
        'description' => 'Nauli ya basi',
        'amount' => '250,000',
        'spent_on' => now()->toDateString(),
        'reference' => 'RISITI-12',
        ...$overrides,
    ];
}

test('administrators can record expenses', function () {
    $admin = actingAsAdmin();

    $this->get(route('admin.events.expenses.index', $this->event))->assertOk();
    $this->post(route('admin.events.expenses.store', $this->event), expenseData())
        ->assertRedirect(route('admin.events.expenses.index', $this->event));

    expect(Expense::sole())->amount->toBe(250000)->recorded_by->toBe($admin->id)->event_id->toBe($this->event->id);
    expect(ActivityLog::where('action', 'expense.recorded')->exists())->toBeTrue();
});

test('expense input is validated', function (array $overrides, string $field) {
    actingAsAdmin();

    $this->post(route('admin.events.expenses.store', $this->event), expenseData($overrides))->assertSessionHasErrors($field);
})->with([
    'missing description' => [['description' => ''], 'description'],
    'zero amount' => [['amount' => '0'], 'amount'],
    'future date' => [['spent_on' => now()->addDay()->toDateString()], 'spent_on'],
]);

test('submitting the same expense twice records it once', function () {
    actingAsAdmin();
    $data = expenseData();

    $this->post(route('admin.events.expenses.store', $this->event), $data);
    $this->post(route('admin.events.expenses.store', $this->event), $data);

    expect(Expense::count())->toBe(1);
});

test('expenses are reversed with a reason, never deleted', function () {
    $admin = actingAsAdmin();
    $expense = Expense::factory()->for($this->event)->create();

    $this->post(route('admin.expenses.reverse', $expense), ['reason' => ''])->assertSessionHasErrorsIn('reversal', 'reason');
    $this->post(route('admin.expenses.reverse', $expense), ['reason' => 'Imerudiwa kimakosa'])->assertRedirect();

    expect($expense->fresh())->reversed_by->toBe($admin->id)->reversal_reason->toBe('Imerudiwa kimakosa');
    $this->post(route('admin.expenses.reverse', $expense), ['reason' => 'Mara ya pili'])->assertForbidden();
});

test('remaining money is received minus valid expenses', function () {
    Payment::factory()->for(Participant::factory()->forEvent($this->event))->create(['amount' => 500000]);
    Expense::factory()->for($this->event)->create(['amount' => 200000]);
    Expense::factory()->for($this->event)->reversed()->create(['amount' => 90000]);
    Expense::factory()->create(['amount' => 70000]);

    $totals = app(ContributionStatistics::class)->totals($this->event);

    expect($totals->expensesTotal)->toBe(200000)->and($totals->remaining())->toBe(300000);
});

test('guests cannot record expenses', function () {
    $this->post(route('admin.events.expenses.store', $this->event), expenseData())->assertRedirect(route('admin.login'));

    expect(Expense::count())->toBe(0);
});
