<?php

use App\Enums\ContributionStatus;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\ContributionStatistics;
use Illuminate\Support\Str;

test('registration closes automatically after its deadline', function () {
    $event = selfRegistrationEvent(['registration_deadline' => today()->toDateString()], requiresId: false);
    actingAsMember();

    $this->get(route('member.events.join', $event))->assertOk()->assertSee('Jisajili');
    $this->get(route('member.dashboard'))->assertSee($event->name);

    $this->travel(1)->days();

    $this->get(route('member.events.join', $event))->assertOk()->assertSee('Usajili Umefungwa');
    $this->post(route('member.events.join.store', $event), ['privacy_consent' => '1'])->assertNotFound();
    $this->get(route('member.dashboard'))->assertDontSee($event->name);
    $this->get(route('events.show', $event))->assertSee('Usajili umefungwa')->assertDontSee(route('member.events.join', $event));

    expect(Participant::count())->toBe(0);
});

test('people who still owe after the contribution deadline are overdue', function () {
    $event = Event::factory()->fixed(40000)->create(['contribution_deadline' => today()->toDateString()]);
    $paid = Participant::factory()->forEvent($event)->named('Amelipa Wote')->publiclyListed()->create();
    $partial = Participant::factory()->forEvent($event)->named('Amelipa Nusu')->publiclyListed()->create();
    Participant::factory()->forEvent($event)->named('Hajalipa Kabisa')->publiclyListed()->create();
    Payment::factory()->for($paid)->create(['amount' => 40000]);
    Payment::factory()->for($partial)->create(['amount' => 10000]);

    expect($partial->fresh()->contributionSummary()->status())->toBe(ContributionStatus::Partial);

    $this->travel(1)->days();

    expect($partial->fresh()->contributionSummary()->status())->toBe(ContributionStatus::Overdue)
        ->and($paid->fresh()->contributionSummary()->status())->toBe(ContributionStatus::Completed);

    $totals = app(ContributionStatistics::class)->totals($event);
    expect($totals)->overdueCount->toBe(2)->completedCount->toBe(1)->partialCount->toBe(0)->unpaidCount->toBe(0);

    $this->get(route('events.show', $event))
        ->assertSeeInOrder(['Amelipa Nusu', 'Amechelewa'])
        ->assertSee('Mwisho wa michango ulikuwa');
});

test('administrators can filter overdue participants', function () {
    actingAsAdmin();
    $event = Event::factory()->fixed(40000)->create(['contribution_deadline' => today()->subDay()->toDateString()]);
    Payment::factory()->for(Participant::factory()->forEvent($event)->named('Amelipa Wote'))->create(['amount' => 40000]);
    Participant::factory()->forEvent($event)->named('Hajalipa Kabisa')->create();

    $this->get(route('admin.events.participants.index', [$event, 'status' => 'amechelewa']))
        ->assertOk()
        ->assertSee('Hajalipa Kabisa')
        ->assertDontSee('Amelipa Wote');

    $this->get(route('admin.events.participants.index', [$event, 'status' => 'bado']))->assertDontSee('Hajalipa Kabisa');
});

test('voluntary contributions are never overdue', function () {
    $event = Event::factory()->create(['contribution_deadline' => today()->subDay()->toDateString()]);
    $participant = Participant::factory()->forEvent($event)->create();

    expect($participant->contributionSummary()->status())->toBeNull();
});

test('the countdown shows the days left', function () {
    $event = Event::factory()->fixed()->create(['contribution_deadline' => today()->addDays(12)->toDateString()]);

    $this->get(route('events.show', $event))->assertSee('siku 12');

    $this->travel(12)->days();

    $this->get(route('events.show', $event))->assertSee('Leo ni mwisho wa michango');
});

test('payments are still accepted after the deadline', function () {
    actingAsAdmin();
    $event = Event::factory()->fixed(40000)->create(['contribution_deadline' => today()->subDays(3)->toDateString()]);
    $participant = Participant::factory()->forEvent($event)->create();

    $this->post(route('admin.participants.payments.store', $participant), [
        'uuid' => (string) Str::uuid(),
        'amount' => '40000',
        'payment_method' => 'cash',
        'payment_date' => today()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($participant->fresh()->contributionSummary()->status())->toBe(ContributionStatus::Completed);
});

test('super administrators can set both deadlines', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), [
        'name' => 'Safari ya Bagamoyo',
        'contribution_mode' => 'fixed',
        'default_amount' => '30000',
        'self_registration' => '1',
        'registration_open' => '1',
        'registration_deadline' => '2026-12-10',
        'contribution_deadline' => '2026-12-20',
    ])->assertRedirect();

    expect(Event::sole())
        ->registration_deadline->toDateString()->toBe('2026-12-10')
        ->contribution_deadline->toDateString()->toBe('2026-12-20');
});

test('a registration deadline is ignored without self-registration', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), [
        'name' => 'Visiga',
        'contribution_mode' => 'voluntary',
        'self_registration' => '0',
        'registration_deadline' => '2026-12-10',
    ]);

    expect(Event::sole()->registration_deadline)->toBeNull();
});
