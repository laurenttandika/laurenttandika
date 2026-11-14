<?php

use App\Enums\MembershipStatus;
use App\Models\Event;
use App\Models\IdentityDocument;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function quickEntryData(array $overrides = []): array
{
    return [
        'uuid' => (string) Str::uuid(),
        'full_name' => 'Bibi Rehema',
        'phone_number' => '0713 000 999',
        'public_display_consent' => '1',
        'payment_amount' => '20,000',
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->event = Event::factory()->create(['name' => 'Twende Zetu Visiga']);
});

test('an administrator can add a new member and record their payment', function () {
    $admin = actingAsAdmin();

    $this->get(route('admin.events.participants.create', $this->event))->assertOk();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData())
        ->assertRedirect(route('admin.events.participants.create', $this->event))
        ->assertSessionHas('success');

    $participant = Participant::sole();

    expect($participant->member)->full_name->toBe('Bibi Rehema')->phone_number->toBe('+255713000999')->uses_default_password->toBeTrue()
        ->and($participant->status)->toBe(MembershipStatus::Approved)
        ->and($participant->expected_amount)->toBeNull()
        ->and($participant->registered_by)->toBe($admin->id)
        ->and($participant->contributionSummary()->paidAmount)->toBe(20000);

    $this->get(route('events.show', $this->event))->assertSee('Bibi Rehema')->assertSee('TZS 20,000');
});

test('new members need a phone number so they can log in', function () {
    actingAsAdmin();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['phone_number' => '']))
        ->assertSessionHasErrors('phone_number');

    expect(Participant::count())->toBe(0);
});

test('a member added by an administrator can log in with the default password', function () {
    actingAsAdmin();
    $this->post(route('admin.events.participants.store', $this->event), quickEntryData());
    $this->post(route('admin.logout'));

    $this->post(route('member.login.store'), ['phone_number' => '0713000999', 'password' => '12345678'])
        ->assertRedirect(route('member.dashboard'));
});

test('an existing member can be picked for another event', function () {
    actingAsAdmin();
    $member = Member::factory()->create(['full_name' => 'Maria Mushi']);
    Participant::factory()->for($member)->create();

    $this->get(route('admin.events.participants.create', $this->event))->assertSee('Maria Mushi');

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['member_id' => $member->uuid, 'full_name' => '', 'phone_number' => '']))
        ->assertSessionHasNoErrors();

    expect(Member::count())->toBe(1)
        ->and($member->participations()->count())->toBe(2);
});

test('a matching phone number reuses the existing member', function () {
    actingAsAdmin();
    $member = Member::factory()->create(['phone_number' => '+255712345678']);

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['phone_number' => '0712345678']));

    expect(Member::count())->toBe(1)->and(Participant::sole()->member_id)->toBe($member->id);
});

test('a member cannot be added to the same event twice', function () {
    actingAsAdmin();
    $member = Member::factory()->create();
    Participant::factory()->forEvent($this->event)->for($member)->create();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['member_id' => $member->uuid]))
        ->assertSessionHasErrors('member_id');

    expect(Payment::count())->toBe(0);
});

test('resubmitting the same form does not add the contributor twice', function () {
    actingAsAdmin();
    $data = quickEntryData();

    $this->post(route('admin.events.participants.store', $this->event), $data);
    $this->post(route('admin.events.participants.store', $this->event), $data)->assertSessionHas('status');

    expect(Participant::count())->toBe(1)->and(Payment::count())->toBe(1);
});

test('a failed submission can be corrected and resent', function () {
    actingAsAdmin();
    $data = quickEntryData(['payment_method' => 'bitcoin']);

    $this->post(route('admin.events.participants.store', $this->event), $data)->assertSessionHasErrors('payment_method');
    $this->post(route('admin.events.participants.store', $this->event), [...$data, 'payment_method' => 'mpesa'])->assertSessionHasNoErrors();

    expect(Participant::count())->toBe(1);
});

test('the payment is optional', function () {
    actingAsAdmin();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['payment_amount' => '']))->assertSessionHasNoErrors();

    expect(Participant::count())->toBe(1)->and(Payment::count())->toBe(0);
});

test('pledge events require an ahadi', function () {
    actingAsAdmin();
    $event = Event::factory()->pledge()->create();

    $this->post(route('admin.events.participants.store', $event), quickEntryData())->assertSessionHasErrors('expected_amount');
    $this->post(route('admin.events.participants.store', $event), quickEntryData(['expected_amount' => '100,000']))->assertSessionHasNoErrors();

    $summary = Participant::sole()->contributionSummary();
    expect($summary->expectedAmount)->toBe(100000)->and($summary->balance())->toBe(80000);
});

test('fixed events default to the event amount', function () {
    actingAsAdmin();
    $event = Event::factory()->fixed(40000)->create();

    $this->post(route('admin.events.participants.store', $event), quickEntryData(['payment_amount' => '']));

    expect(Participant::sole()->expected_amount)->toBe(40000);
});

test('a name or member is required', function () {
    actingAsAdmin();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['full_name' => '']))
        ->assertSessionHasErrors('full_name');
});

test('documents are ignored for events that do not take IDs', function () {
    Storage::fake('identity_documents');
    actingAsAdmin();

    $this->post(route('admin.events.participants.store', $this->event), quickEntryData(['document' => fakeIdImage()]))->assertSessionHasNoErrors();

    expect(IdentityDocument::count())->toBe(0);
});
