<?php

use App\Enums\DocumentRequirement;
use App\Enums\MembershipStatus;
use App\Exports\ContributionReport;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\IdentityDocuments;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('identity_documents');
    $this->event = selfRegistrationEvent(['name' => 'Safari ya Morogoro']);
    $this->application = Participant::factory()->forEvent($this->event)->named('Maria Mushi')->pending()->create();
    app(IdentityDocuments::class)->store($this->application, fakeIdImage());
});

test('administrators see pending applications with details and documents', function () {
    actingAsAdmin();
    Participant::factory()->forEvent($this->event)->named('Yohana Tayari')->create();

    $this->get(route('admin.applications.index'))
        ->assertOk()
        ->assertSee('Maombi ya Kujiunga')
        ->assertSee('Maria Mushi')
        ->assertSee($this->application->member->displayPhoneNumber())
        ->assertSee('Safari ya Morogoro')
        ->assertSee(route('admin.participants.document', [$this->application, 'aina' => 'id']), false)
        ->assertDontSee('Yohana Tayari');

    $this->get(route('admin.participants.document', [$this->application, 'aina' => 'id']))->assertOk();
});

test('applications can be filtered by event and status', function () {
    actingAsAdmin();
    $other = selfRegistrationEvent(['name' => 'Mafungo']);
    Participant::factory()->forEvent($other)->named('Petro Mwingine')->pending()->create();
    Participant::factory()->forEvent($other)->named('Ana Amekataliwa')->rejected()->create();

    $this->get(route('admin.applications.index', ['tukio' => $other->slug]))
        ->assertSee('Petro Mwingine')
        ->assertDontSee('Maria Mushi');

    $this->get(route('admin.applications.index', ['hali' => 'rejected']))
        ->assertSee('Ana Amekataliwa')
        ->assertDontSee('Petro Mwingine');
});

test('administrators can approve an application', function () {
    $admin = actingAsAdmin();

    $this->post(route('admin.applications.approve', $this->application))->assertRedirect()->assertSessionHas('success');

    expect($this->application->fresh())
        ->status->toBe(MembershipStatus::Approved)
        ->reviewed_by->toBe($admin->id)
        ->reviewed_at->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.approved', 'subject_id' => $this->application->id]);

    $this->get(route('admin.events.participants.index', $this->event))->assertSee('Maria Mushi');
});

test('administrators can reject an application with a reason', function () {
    actingAsAdmin();

    $this->post(route('admin.applications.reject', $this->application), [])->assertSessionHasErrors('rejection_reason');
    $this->post(route('admin.applications.reject', $this->application), ['rejection_reason' => 'Nafasi zimejaa'])->assertSessionHas('success');

    expect($this->application->fresh())
        ->status->toBe(MembershipStatus::Rejected)
        ->rejection_reason->toBe('Nafasi zimejaa');
    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.rejected']);
});

test('approved members cannot be rejected afterwards', function () {
    actingAsAdmin();
    $approved = Participant::factory()->forEvent($this->event)->create();

    $this->post(route('admin.applications.reject', $approved), ['rejection_reason' => 'Kosa'])->assertSessionHas('status');

    expect($approved->fresh()->status)->toBe(MembershipStatus::Approved);
});

test('only approved participants count as confirmed members', function () {
    actingAsAdmin();
    Payment::factory()->for(Participant::factory()->forEvent($this->event)->named('Yohana Tayari'))->create(['amount' => 40000]);

    $this->get(route('admin.events.participants.index', $this->event))
        ->assertSee('Yohana Tayari')
        ->assertDontSee('Maria Mushi')
        ->assertSee('Maombi yanayosubiri: 1');

    $this->get(route('admin.events.exports.csv', $this->event))->assertOk();
    expect(app(ContributionReport::class)->rows($this->event)->pluck('name')->all())->toBe(['Yohana Tayari']);
});

test('payments cannot be recorded for applications that are not approved', function () {
    actingAsAdmin();

    $this->post(route('admin.participants.payments.store', $this->application), [
        'uuid' => (string) Str::uuid(),
        'amount' => '10000',
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
    ])->assertForbidden();

    expect(Payment::count())->toBe(0);
});

test('members and guests cannot approve applications', function () {
    $this->post(route('admin.applications.approve', $this->application))->assertRedirect(route('admin.login'));

    actingAsMember($this->application->member);
    $this->post(route('admin.applications.approve', $this->application))->assertRedirect(route('admin.login'));

    expect($this->application->fresh()->status)->toBe(MembershipStatus::Pending);
});

test('the event page shows a shareable registration link', function () {
    actingAsAdmin();

    $this->get(route('admin.events.show', $this->event))
        ->assertOk()
        ->assertSee($this->event->registrationUrl())
        ->assertSee('https://wa.me/?text=', false)
        ->assertSee('Nakili');
});

test('the safari contribution is TZS 40,000 with Bado, Sehemu and Amekamilisha statuses', function () {
    $event = Event::factory()->fixed(40000)->create();
    $unpaid = Participant::factory()->forEvent($event)->create();
    $partial = Participant::factory()->forEvent($event)->create();
    $complete = Participant::factory()->forEvent($event)->create();
    Payment::factory()->for($partial)->create(['amount' => 15000]);
    Payment::factory()->for($complete)->create(['amount' => 40000]);

    expect($unpaid->fresh()->contributionSummary()->status()->label())->toBe('Bado')
        ->and($partial->fresh()->contributionSummary()->status()->label())->toBe('Sehemu')
        ->and($complete->fresh()->contributionSummary()->status()->label())->toBe('Amekamilisha');
});

test('the participant page offers approval for pending applications', function () {
    actingAsAdmin();

    $this->get(route('admin.participants.show', $this->application))
        ->assertOk()
        ->assertSee('Inasubiri Idhini')
        ->assertSee(route('admin.applications.approve', $this->application), false);

    $this->get(route('admin.participants.payments.index', $this->application))
        ->assertOk()
        ->assertSee('Michango inarekodiwa kwa washiriki walioidhinishwa tu');
});

test('the event settings show the document requirement options', function () {
    actingAsSuperAdmin();
    $event = Event::factory()->withSelfRegistration()->requiringDocuments(DocumentRequirement::Both)->create();

    $this->get(route('admin.events.edit', $event))
        ->assertOk()
        ->assertSee('Nyaraka zinazohitajika')
        ->assertSee('Kitambulisho na nyaraka nyingine')
        ->assertSee('Barua ya Parokia')
        ->assertSee('/jisajili/');
});
