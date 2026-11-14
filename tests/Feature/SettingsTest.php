<?php

use App\Models\Participant;
use App\Services\Settings;
use Illuminate\Support\Facades\Hash;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function settingsData(array $overrides = []): array
{
    return [
        'app_name' => 'UWAKA SAFARI MOROGORO',
        'contribution_amount' => '45,000',
        'registration_open' => '0',
        'participant_editing_enabled' => '1',
        'public_contributions_visible' => '1',
        'trip_date' => '2026-12-20',
        'retention_deadline' => '2027-02-28',
        'privacy_notice' => 'Taarifa zako zitatumika kwa safari pekee.',
        ...$overrides,
    ];
}

test('regular administrators cannot manage settings', function () {
    actingAsAdmin();

    $this->get(route('admin.settings.edit'))->assertForbidden();
    $this->put(route('admin.settings.update'), settingsData())->assertForbidden();
    $this->put(route('admin.settings.participant-password'), [
        'participant_password' => 'NewSecret2026',
        'participant_password_confirmation' => 'NewSecret2026',
    ])->assertForbidden();
});

test('super administrators can update settings', function () {
    actingAsSuperAdmin();

    $this->get(route('admin.settings.edit'))->assertOk();
    $this->put(route('admin.settings.update'), settingsData())->assertRedirect(route('admin.settings.edit'));

    $settings = app(Settings::class);
    $settings->flush();

    expect($settings->contributionAmount())->toBe(45000)
        ->and($settings->registrationOpen())->toBeFalse()
        ->and($settings->retentionDeadline()->toDateString())->toBe('2027-02-28');

    $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);
});

test('a new contribution amount can be applied to existing participants', function () {
    actingAsSuperAdmin();
    $participant = Participant::factory()->create();
    $untouched = Participant::factory()->create();

    $this->put(route('admin.settings.update'), settingsData(['contribution_amount' => '50000']));
    expect($participant->contribution->fresh()->required_amount)->toBe(40000);

    $this->put(route('admin.settings.update'), settingsData(['contribution_amount' => '50000', 'apply_to_existing' => '1']));
    expect($participant->contribution->fresh()->required_amount)->toBe(50000)
        ->and($untouched->contribution->fresh()->required_amount)->toBe(50000);
});

test('the participant password is stored as a hash', function () {
    actingAsSuperAdmin();

    $this->put(route('admin.settings.participant-password'), [
        'participant_password' => 'NewSecret2026',
        'participant_password_confirmation' => 'NewSecret2026',
    ])->assertRedirect(route('admin.settings.edit'));

    $stored = app(Settings::class)->participantPasswordHash();

    expect($stored)->not->toBe('NewSecret2026')
        ->and(Hash::check('NewSecret2026', $stored))->toBeTrue();
    $this->assertDatabaseMissing('settings', ['value' => 'NewSecret2026']);
});

test('the participant password must be confirmed and long enough', function () {
    actingAsSuperAdmin();

    $this->put(route('admin.settings.participant-password'), [
        'participant_password' => 'short',
        'participant_password_confirmation' => 'short',
    ])->assertSessionHasErrors('participant_password');
});

test('the retention deadline cannot be before the trip date', function () {
    actingAsSuperAdmin();

    $this->put(route('admin.settings.update'), settingsData(['retention_deadline' => '2026-12-01']))
        ->assertSessionHasErrors('retention_deadline');
});
