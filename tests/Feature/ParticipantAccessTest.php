<?php

use App\Models\Participant;
use App\Services\Settings;

test('registration pages require the shared participant password', function () {
    setParticipantPassword();

    $this->get(route('participant.register'))->assertRedirect(route('participant.access'));
    $this->post(route('participant.register.store'))->assertRedirect(route('participant.access'));

    expect(Participant::count())->toBe(0);
});

test('a wrong participant password is rejected', function () {
    setParticipantPassword('Morogoro2026');

    $this->from(route('participant.access'))
        ->post(route('participant.access.store'), ['password' => 'wrong-password'])
        ->assertRedirect(route('participant.access'))
        ->assertSessionHasErrors('password');

    $this->get(route('participant.register'))->assertRedirect(route('participant.access'));
});

test('the correct participant password opens the registration form', function () {
    setParticipantPassword('Morogoro2026');

    $this->post(route('participant.access.store'), ['password' => 'Morogoro2026'])
        ->assertRedirect(route('participant.register'));

    $this->get(route('participant.register'))
        ->assertOk()
        ->assertSee('Jisajili kwa Safari')
        ->assertSee('name="_token"', false);
});

test('participants are returned to the page they originally requested', function () {
    setParticipantPassword('Morogoro2026');

    $this->get('/usajili/hariri/'.str_repeat('a', 64))->assertRedirect(route('participant.access'));

    $this->post(route('participant.access.store'), ['password' => 'Morogoro2026'])
        ->assertRedirect(url('/usajili/hariri/'.str_repeat('a', 64)));
});

test('changing the participant password invalidates existing participant sessions', function () {
    withParticipantAccess();
    $this->get(route('participant.register'))->assertOk();

    app(Settings::class)->setParticipantPassword('NewPassword2026');

    $this->get(route('participant.register'))->assertRedirect(route('participant.access'));
});

test('participant access expires after the configured lifetime', function () {
    withParticipantAccess();

    $this->travel(config('uwaka.participant_access_lifetime') + 1)->minutes();

    $this->get(route('participant.register'))->assertRedirect(route('participant.access'));
});

test('registration is unavailable until administrators set a participant password', function () {
    $this->get(route('participant.access'))
        ->assertOk()
        ->assertSee('Usajili bado haujaandaliwa');

    $this->post(route('participant.access.store'), ['password' => 'anything'])
        ->assertSessionHasErrors('password');
});

test('participant password attempts are rate limited', function () {
    setParticipantPassword('Morogoro2026');

    foreach (range(1, 5) as $attempt) {
        $this->post(route('participant.access.store'), ['password' => 'wrong'.$attempt])->assertSessionHasErrors('password');
    }

    $this->post(route('participant.access.store'), ['password' => 'Morogoro2026'])->assertTooManyRequests();
});

test('participant access does not grant administrator access', function () {
    withParticipantAccess();

    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.participants.index'))->assertRedirect(route('admin.login'));
});
