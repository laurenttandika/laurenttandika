<?php

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Participant;

beforeEach(function () {
    $this->event = selfRegistrationEvent();
});

test('administrators can list and search an event\'s participants', function () {
    actingAsAdmin();
    $yohana = Participant::factory()->forEvent($this->event)->named('Yohana Massawe')->create();
    $yohana->member->update(['phone_number' => '+255715111222']);
    Participant::factory()->forEvent($this->event)->named('Elisha Mrema')->create();
    Participant::factory()->named('Mtu wa Tukio Jingine')->create();

    $this->get(route('admin.events.participants.index', $this->event))
        ->assertOk()
        ->assertSee('Yohana Massawe')
        ->assertSee('Elisha Mrema')
        ->assertDontSee('Mtu wa Tukio Jingine');

    $this->get(route('admin.events.participants.index', [$this->event, 'q' => '0715111222']))
        ->assertSee('Yohana Massawe')
        ->assertDontSee('Elisha Mrema');
});

test('administrators can view participant details', function () {
    actingAsAdmin();
    $participant = Participant::factory()->forEvent($this->event)->named('Yohana Massawe')->create();

    $this->get(route('admin.participants.show', $participant))
        ->assertOk()
        ->assertSee('Yohana Massawe')
        ->assertSee($participant->registration_reference);
});

test('administrators can edit participant details with an audit entry', function () {
    $admin = actingAsAdmin();
    $participant = Participant::factory()->forEvent($this->event)->named('Yohana Massawe')->create();

    $this->get(route('admin.participants.edit', $participant))->assertOk();

    $this->put(route('admin.participants.update', $participant), [
        'full_name' => 'Yohana P. Massawe',
        'phone_number' => '0715 111 222',
        'expected_amount' => '30,000',
        'public_display_consent' => '1',
    ])->assertRedirect(route('admin.participants.show', $participant));

    $participant->refresh();
    expect($participant->expected_amount)->toBe(30000)
        ->and($participant->member->full_name)->toBe('Yohana P. Massawe')
        ->and($participant->member->phone_number)->toBe('+255715111222');

    $log = ActivityLog::where('action', 'participant.updated')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->old_values)->toHaveKey('expected_amount', 40000)
        ->and($log->new_values)->toHaveKey('full_name', 'Yohana P. Massawe');
});

test('the activity log hides secrets', function () {
    $member = Member::factory()->create(['full_name' => 'Maria Mushi']);
    actingAsMember($member);
    $this->put(route('member.password.update'), [
        'current_password' => Member::DEFAULT_PASSWORD,
        'password' => 'NewSecret2026',
        'password_confirmation' => 'NewSecret2026',
    ]);

    actingAsSuperAdmin();

    $this->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('Mwanachama amebadilisha nenosiri')
        ->assertSee('Maria Mushi')
        ->assertDontSee('NewSecret2026');

    expect(ActivityLog::all()->toJson())->not->toContain('NewSecret2026');
});
