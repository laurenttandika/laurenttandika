<?php

use App\Models\ActivityLog;
use App\Models\Participant;
use App\Models\ParticipantEditToken;
use App\Services\EditTokens;

test('administrators can list and search participants', function () {
    actingAsAdmin();
    Participant::factory()->create(['full_name' => 'Yohana Massawe', 'phone_number' => '+255715111222']);
    Participant::factory()->create(['full_name' => 'Elisha Mrema']);

    $this->get(route('admin.participants.index'))->assertOk()->assertSee('Yohana Massawe')->assertSee('Elisha Mrema');

    $this->get(route('admin.participants.index', ['q' => '0715111222']))
        ->assertSee('Yohana Massawe')
        ->assertDontSee('Elisha Mrema');
});

test('administrators can view participant details', function () {
    actingAsAdmin();
    $participant = Participant::factory()->create(['full_name' => 'Yohana Massawe']);

    $this->get(route('admin.participants.show', $participant))
        ->assertOk()
        ->assertSee('Yohana Massawe')
        ->assertSee($participant->registration_reference)
        ->assertSee('Historia ya Malipo');
});

test('administrators can edit participant details with an audit entry', function () {
    $admin = actingAsAdmin();
    $participant = Participant::factory()->create(['full_name' => 'Yohana Massawe']);

    $this->get(route('admin.participants.edit', $participant))->assertOk();

    $this->put(route('admin.participants.update', $participant), [
        'full_name' => 'Yohana P. Massawe',
        'phone_number' => '0715 111 222',
        'required_amount' => '30,000',
        'public_display_consent' => '1',
    ])->assertRedirect(route('admin.participants.show', $participant));

    expect($participant->fresh())
        ->full_name->toBe('Yohana P. Massawe')
        ->phone_number->toBe('+255715111222')
        ->and($participant->fresh()->contribution->required_amount)->toBe(30000);

    $log = ActivityLog::where('action', 'participant.updated')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->old_values)->toHaveKey('required_amount', 40000)
        ->and($log->new_values)->toHaveKey('full_name', 'Yohana P. Massawe');
});

test('regenerating an edit link requires identity verification', function () {
    actingAsAdmin();
    $participant = Participant::factory()->create();

    $this->post(route('admin.participants.edit-link.store', $participant))
        ->assertSessionHasErrors('identity_verified');

    expect(ParticipantEditToken::count())->toBe(0);
});

test('regenerating an edit link revokes old links and shows the new one once', function () {
    actingAsAdmin();
    $participant = Participant::factory()->create();
    $oldToken = app(EditTokens::class)->issue($participant);

    $this->post(route('admin.participants.edit-link.store', $participant), ['identity_verified' => '1'])
        ->assertRedirect(route('admin.participants.show', $participant))
        ->assertSessionHas('new_edit_link');

    expect(app(EditTokens::class)->resolve($oldToken))->toBeNull()
        ->and(ParticipantEditToken::query()->active()->count())->toBe(1);

    $this->get(route('admin.participants.show', $participant))->assertSee('Kiungo Kipya cha Kuhariri');
    $this->get(route('admin.participants.show', $participant))->assertDontSee('Kiungo Kipya cha Kuhariri');
    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.edit_link_regenerated']);
});

test('administrators can revoke all edit links', function () {
    actingAsAdmin();
    $participant = Participant::factory()->create();
    $token = app(EditTokens::class)->issue($participant);

    $this->delete(route('admin.participants.edit-link.destroy', $participant))->assertRedirect();

    expect(app(EditTokens::class)->resolve($token))->toBeNull();
});

test('the activity log hides secrets', function () {
    actingAsSuperAdmin();
    $this->put(route('admin.settings.participant-password'), [
        'participant_password' => 'NewSecret2026',
        'participant_password_confirmation' => 'NewSecret2026',
    ]);

    $this->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('Nenosiri la washiriki limebadilishwa')
        ->assertDontSee('NewSecret2026');

    expect(ActivityLog::all()->toJson())->not->toContain('NewSecret2026');
});

test('the dashboard shows real statistics', function () {
    actingAsAdmin();
    Participant::factory(3)->create();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Vitambulisho')
        ->assertSee('TZS 120,000');
});
