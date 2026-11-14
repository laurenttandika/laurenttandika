<?php

use App\Enums\ContributionStatus;
use App\Models\ActivityLog;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\ContributionStatistics;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->participant = Participant::factory()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentData(array $overrides = []): array
{
    return [
        'uuid' => (string) Str::uuid(),
        'amount' => '15,000',
        'payment_method' => 'mpesa',
        'payment_date' => now()->toDateString(),
        'payment_reference' => 'QK12AB34CD',
        ...$overrides,
    ];
}

test('an administrator can record a payment', function () {
    $admin = actingAsAdmin();

    $this->post(route('admin.participants.payments.store', $this->participant), paymentData())
        ->assertRedirect(route('admin.participants.payments.index', $this->participant))
        ->assertSessionHas('success');

    expect(Payment::sole())
        ->amount->toBe(15000)
        ->recorded_by->toBe($admin->id)
        ->payment_reference->toBe('QK12AB34CD');

    expect(ActivityLog::where('action', 'payment.recorded')->sole()->admin_id)->toBe($admin->id);
});

test('guests cannot record payments', function () {
    $this->post(route('admin.participants.payments.store', $this->participant), paymentData())
        ->assertRedirect(route('admin.login'));

    expect(Payment::count())->toBe(0);
});

test('payment input is validated', function (array $overrides, string $field) {
    actingAsAdmin();

    $this->post(route('admin.participants.payments.store', $this->participant), paymentData($overrides))
        ->assertSessionHasErrors($field);

    expect(Payment::count())->toBe(0);
})->with([
    'zero amount' => [['amount' => '0'], 'amount'],
    'negative amount' => [['amount' => '-5000'], 'amount'],
    'decimal amount' => [['amount' => '1000.50'], 'amount'],
    'unknown method' => [['payment_method' => 'bitcoin'], 'payment_method'],
    'future date' => [['payment_date' => now()->addDay()->toDateString()], 'payment_date'],
    'missing submission id' => [['uuid' => ''], 'uuid'],
]);

test('submitting the same payment form twice records one payment', function () {
    actingAsAdmin();
    $data = paymentData();

    $this->post(route('admin.participants.payments.store', $this->participant), $data);
    $this->post(route('admin.participants.payments.store', $this->participant), $data)
        ->assertSessionHas('status', 'Malipo haya yalisharekodiwa awali; hayakurudiwa.');

    expect(Payment::count())->toBe(1);
});

test('contribution status is derived from valid payments', function (array $amounts, ContributionStatus $status, int $balance, int $credit) {
    foreach ($amounts as $amount) {
        Payment::factory()->for($this->participant)->create(['amount' => $amount]);
    }

    $summary = $this->participant->fresh()->contributionSummary();

    expect($summary->status())->toBe($status)
        ->and($summary->paidAmount)->toBe(array_sum($amounts))
        ->and($summary->balance())->toBe($balance)
        ->and($summary->credit())->toBe($credit);
})->with([
    'no payments' => [[], ContributionStatus::Unpaid, 40000, 0],
    'partial payment' => [[15000], ContributionStatus::Partial, 25000, 0],
    'two payments completing' => [[15000, 25000], ContributionStatus::Completed, 0, 0],
    'overpayment shows credit' => [[30000, 20000], ContributionStatus::Completed, 0, 10000],
]);

test('reversed payments are excluded from totals', function () {
    Payment::factory()->for($this->participant)->create(['amount' => 40000]);
    Payment::factory()->for($this->participant)->reversed()->create(['amount' => 40000]);

    $summary = $this->participant->fresh()->contributionSummary();

    expect($summary->paidAmount)->toBe(40000)
        ->and($summary->status())->toBe(ContributionStatus::Completed);
});

test('an administrator can reverse a payment with a reason while keeping history', function () {
    $admin = actingAsAdmin();
    $payment = Payment::factory()->for($this->participant)->create(['amount' => 15000]);

    $this->post(route('admin.payments.reverse', $payment), ['reason' => 'Imerekodiwa mara mbili'])
        ->assertRedirect(route('admin.participants.payments.index', $this->participant));

    expect($payment->fresh())
        ->reversed_at->not->toBeNull()
        ->reversed_by->toBe($admin->id)
        ->reversal_reason->toBe('Imerekodiwa mara mbili')
        ->amount->toBe(15000);

    expect($this->participant->fresh()->contributionSummary()->paidAmount)->toBe(0);
    expect(ActivityLog::where('action', 'payment.reversed')->exists())->toBeTrue();
});

test('a reversal requires a reason', function () {
    actingAsAdmin();
    $payment = Payment::factory()->for($this->participant)->create();

    $this->post(route('admin.payments.reverse', $payment), ['reason' => ''])
        ->assertSessionHasErrorsIn('reversal', 'reason');

    expect($payment->fresh()->reversed_at)->toBeNull();
});

test('a payment cannot be reversed twice', function () {
    actingAsAdmin();
    $payment = Payment::factory()->for($this->participant)->reversed()->create();

    $this->post(route('admin.payments.reverse', $payment), ['reason' => 'Jaribio la pili'])->assertForbidden();
});

test('correcting a payment reverses the original and records the replacement', function () {
    actingAsAdmin();
    $original = Payment::factory()->for($this->participant)->create(['amount' => 1500]);

    $this->post(route('admin.payments.correct', $original), paymentData([
        'amount' => '15000',
        'reason' => 'Kiasi kiliandikwa vibaya',
    ]))->assertRedirect(route('admin.participants.payments.index', $this->participant));

    $replacement = Payment::whereKeyNot($original->id)->sole();

    expect($original->fresh()->reversal_reason)->toBe('Kiasi kiliandikwa vibaya')
        ->and($replacement->amount)->toBe(15000)
        ->and($replacement->replaces_payment_id)->toBe($original->id)
        ->and($this->participant->fresh()->contributionSummary()->paidAmount)->toBe(15000);

    expect(ActivityLog::where('action', 'payment.corrected')->sole()->old_values)->toHaveKey('amount', 1500);
});

test('payment routes do not accept sequential identifiers', function () {
    actingAsAdmin();
    $payment = Payment::factory()->for($this->participant)->create();

    $this->post('/admin/payments/'.$payment->id.'/reverse', ['reason' => 'Jaribio'])->assertNotFound();
    $this->get('/admin/participants/'.$this->participant->id)->assertNotFound();
});

test('the payment history page lists payments and their reversals', function () {
    actingAsAdmin();
    Payment::factory()->for($this->participant)->create(['amount' => 12000]);
    Payment::factory()->for($this->participant)->reversed()->create(['amount' => 7000]);

    $this->get(route('admin.participants.payments.index', $this->participant))
        ->assertOk()
        ->assertSee('TZS 12,000')
        ->assertSee('TZS 7,000')
        ->assertSee('Imebatilishwa')
        ->assertSee('Rekodi Mchango');
});

test('contribution totals are calculated per event', function () {
    $event = $this->participant->event;
    $other = Participant::factory()->forEvent($event)->create();
    $third = Participant::factory()->forEvent($event)->create();
    Payment::factory()->for(Participant::factory())->create(['amount' => 70000]);
    Payment::factory()->for($this->participant)->create(['amount' => 40000]);
    Payment::factory()->for($other)->create(['amount' => 10000]);
    Payment::factory()->for($third)->create(['amount' => 50000]);
    Payment::factory()->for($third)->reversed()->create(['amount' => 99999]);

    $totals = app(ContributionStatistics::class)->totals($event);

    expect($totals)
        ->participants->toBe(3)
        ->expectedTotal->toBe(120000)
        ->receivedTotal->toBe(100000)
        ->outstandingTotal->toBe(30000)
        ->creditTotal->toBe(10000)
        ->completedCount->toBe(2)
        ->partialCount->toBe(1)
        ->unpaidCount->toBe(0);
});

test('administrators can filter participants by contribution status', function () {
    actingAsAdmin();
    $event = $this->participant->event;
    $paid = Participant::factory()->forEvent($event)->named('Amekamilisha Kabisa')->create();
    Payment::factory()->for($paid)->create(['amount' => 40000]);
    Participant::factory()->forEvent($event)->named('Hajalipa Bado')->create();

    $this->get(route('admin.events.participants.index', [$event, 'status' => 'amekamilisha']))
        ->assertOk()
        ->assertSee('Amekamilisha Kabisa')
        ->assertDontSee('Hajalipa Bado');
});
