<?php

use App\Enums\MembershipStatus;
use App\Models\Event;
use App\Models\IdentityDocument;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\IdentityDocuments;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('identity_documents');
    $this->member = actingAsMember(Member::factory()->activated()->create(['full_name' => 'Maria Mushi', 'phone_number' => '+255712345678']));
});

test('the dashboard shows my events and events I can join', function () {
    $mine = Event::factory()->fixed()->create(['name' => 'Safari ya Morogoro']);
    Payment::factory()->for(Participant::factory()->forEvent($mine)->for($this->member))->create(['amount' => 15000]);
    selfRegistrationEvent(['name' => 'Mafungo ya Kwaresima']);
    Event::factory()->create(['name' => 'Tukio la Wasimamizi Tu']);

    $this->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Safari ya Morogoro')
        ->assertSee('TZS 15,000')
        ->assertSee('Mafungo ya Kwaresima')
        ->assertDontSee('Tukio la Wasimamizi Tu');
});

test('members can update their profile and add an email', function () {
    $this->put(route('member.profile.update'), [
        'full_name' => 'Maria G. Mushi',
        'phone_number' => '0712345678',
        'email' => 'Maria@Example.test',
    ])->assertRedirect(route('member.profile.edit'));

    expect($this->member->fresh())->full_name->toBe('Maria G. Mushi')->email->toBe('maria@example.test');
});

test('emails and phone numbers stay unique', function () {
    Member::factory()->create(['email' => 'taken@example.test', 'phone_number' => '+255713000111']);

    $this->put(route('member.profile.update'), ['full_name' => 'Maria', 'phone_number' => '0713000111', 'email' => 'taken@example.test'])
        ->assertSessionHasErrors(['phone_number', 'email']);
});

test('members can apply to join an open event with their ID', function () {
    $event = selfRegistrationEvent();

    $this->get(route('events.join', $event))->assertOk()->assertSee('Maria Mushi');

    $this->post(route('events.join.member', $event), [
        'document' => fakeIdImage(),
        'public_display_consent' => '1',
    ])->assertRedirect(route('member.events.show', $event));

    $participant = Participant::sole();
    expect($participant)
        ->member_id->toBe($this->member->id)
        ->expected_amount->toBe(40000)
        ->status->toBe(MembershipStatus::Pending)
        ->public_display_consent->toBeTrue()
        ->and($participant->identityDocument)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.registered', 'member_id' => $this->member->id, 'admin_id' => null]);
});

test('joining validates the ID document', function () {
    $event = selfRegistrationEvent();

    $this->post(route('events.join.member', $event), [])->assertSessionHasErrors(['document']);

    expect(Participant::count())->toBe(0);
});

test('pledge events ask for the ahadi', function () {
    $event = Event::factory()->pledge()->withSelfRegistration(requiresId: false)->create();

    $this->post(route('events.join.member', $event), [])->assertSessionHasErrors('expected_amount');
    $this->post(route('events.join.member', $event), ['expected_amount' => '75,000'])->assertRedirect();

    expect(Participant::sole()->expected_amount)->toBe(75000);
});

test('joining twice just opens the existing participation', function () {
    $event = selfRegistrationEvent(requiresId: false);
    Participant::factory()->forEvent($event)->for($this->member)->create();

    $this->get(route('events.join', $event))->assertRedirect(route('member.events.show', $event));
    $this->post(route('events.join.member', $event))->assertRedirect(route('member.events.show', $event));

    expect(Participant::count())->toBe(1);
});

test('members cannot join closed, hidden or admin-only events', function () {
    $closed = selfRegistrationEvent(['registration_open' => false]);
    $hidden = selfRegistrationEvent(['is_published' => false]);
    $adminOnly = Event::factory()->create();

    $this->get(route('events.join', $closed))->assertOk()->assertSee('Usajili Umefungwa');
    $this->post(route('events.join.member', $closed), ['document' => fakeIdImage()])->assertNotFound();
    $this->get(route('events.join', $hidden))->assertNotFound();
    $this->get(route('events.join', $adminOnly))->assertNotFound();

    expect(Participant::count())->toBe(0);
});

test('members see only their own valid payments', function () {
    $event = Event::factory()->fixed()->create();
    $participant = Participant::factory()->forEvent($event)->for($this->member)->create();
    Payment::factory()->for($participant)->create(['amount' => 12000]);
    Payment::factory()->for($participant)->reversed()->create(['amount' => 7000]);
    Payment::factory()->for(Participant::factory()->forEvent($event))->create(['amount' => 33000]);

    $this->get(route('member.events.show', $event))
        ->assertOk()
        ->assertSee('TZS 12,000')
        ->assertDontSee('TZS 7,000')
        ->assertDontSee('TZS 33,000');
});

test('members cannot open events they have not joined', function () {
    $event = Event::factory()->create();
    Participant::factory()->forEvent($event)->create();

    $this->get(route('member.events.show', $event))->assertNotFound();
});

test('members can change their public consent and replace their ID', function () {
    $event = selfRegistrationEvent();
    $participant = Participant::factory()->forEvent($event)->for($this->member)->create(['public_display_consent' => true]);

    $this->put(route('member.events.update', $event), ['public_display_consent' => '0', 'document' => fakeIdPdf()])
        ->assertRedirect(route('member.events.show', $event));

    expect($participant->fresh()->public_display_consent)->toBeFalse()
        ->and(IdentityDocument::sole()->mime_type)->toBe('application/pdf');
});

test('ID replacement is blocked when the event disables editing', function () {
    $event = selfRegistrationEvent(['editing_enabled' => false]);
    $participant = Participant::factory()->forEvent($event)->for($this->member)->create();
    app(IdentityDocuments::class)->store($participant, fakeIdImage());

    $this->put(route('member.events.update', $event), ['public_display_consent' => '1', 'document' => fakeIdPdf()])
        ->assertSessionHasErrors('document');

    expect(IdentityDocument::sole()->mime_type)->toBe('image/jpeg');
});
