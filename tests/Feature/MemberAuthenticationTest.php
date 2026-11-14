<?php

use App\Models\Member;

beforeEach(function () {
    $this->member = Member::factory()->create(['full_name' => 'Maria Goreti Mushi', 'phone_number' => '+255712345678']);
});

test('new members start with their first name in capitals as the password', function () {
    $this->post(route('member.login.store'), ['phone_number' => '0712 345 678', 'password' => 'MARIA'])
        ->assertRedirect(route('member.password.edit'));

    $this->assertAuthenticatedAs($this->member, 'member');
});

test('members using the default password must change it before anything else', function () {
    actingAsMember($this->member->fresh());

    $this->get(route('member.dashboard'))->assertRedirect(route('member.password.edit'));
    $this->get(route('member.profile.edit'))->assertRedirect(route('member.password.edit'));
    $this->get(route('member.password.edit'))->assertOk()->assertSee('Weka nenosiri lako jipya');
});

test('changing the password unlocks the account', function () {
    actingAsMember($this->member->fresh());

    $this->put(route('member.password.update'), [
        'current_password' => 'MARIA',
        'password' => 'Mwanga2026',
        'password_confirmation' => 'Mwanga2026',
    ])->assertRedirect(route('member.dashboard'));

    expect($this->member->fresh()->must_change_password)->toBeFalse();
    $this->get(route('member.dashboard'))->assertOk();
});

test('the new password cannot be the first name or too short', function (string $password) {
    actingAsMember($this->member->fresh());

    $this->put(route('member.password.update'), [
        'current_password' => 'MARIA',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');

    expect($this->member->fresh()->must_change_password)->toBeTrue();
})->with(['maria', 'MARIA', 'short']);

test('the current password is required to change it', function () {
    actingAsMember($this->member->fresh());

    $this->put(route('member.password.update'), [
        'current_password' => 'wrong',
        'password' => 'Mwanga2026',
        'password_confirmation' => 'Mwanga2026',
    ])->assertSessionHasErrors('current_password');
});

test('a wrong password is rejected', function () {
    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'GORETI'])
        ->assertSessionHasErrors('phone_number');

    $this->assertGuest('member');
});

test('members without a phone number cannot log in', function () {
    Member::factory()->withoutPhone()->create(['full_name' => 'Yusufu Bila']);

    $this->post(route('member.login.store'), ['phone_number' => '', 'password' => 'YUSUFU'])->assertSessionHasErrors('phone_number');
    $this->assertGuest('member');
});

test('member login attempts are rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'wrong'.$attempt]);
    }

    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'MARIA'])->assertTooManyRequests();
});

test('member and administrator logins are separate', function () {
    actingAsMember();

    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

    $this->app['auth']->forgetGuards();
    actingAsAdmin();

    $this->get(route('member.dashboard'))->assertRedirect(route('member.login'));
});

test('guests are sent to the member login', function (string $route) {
    $this->get(route($route))->assertRedirect(route('member.login'));
})->with(['member.dashboard', 'member.profile.edit', 'member.password.edit']);

test('anyone can create an account with their own password', function () {
    $this->post(route('member.signup.store'), [
        'full_name' => 'Yohana Paulo',
        'phone_number' => '0654 111 222',
        'password' => 'Mwanga2026',
        'password_confirmation' => 'Mwanga2026',
        'privacy_consent' => '1',
    ])->assertRedirect(route('member.dashboard'));

    $member = Member::where('phone_number', '+255654111222')->sole();
    expect($member->must_change_password)->toBeFalse();
    $this->assertAuthenticatedAs($member, 'member');
});

test('an existing phone number cannot be used to create another account', function () {
    $this->post(route('member.signup.store'), [
        'full_name' => 'Mtu Mwingine',
        'phone_number' => '0712345678',
        'password' => 'Mwanga2026',
        'password_confirmation' => 'Mwanga2026',
        'privacy_consent' => '1',
    ])->assertSessionHasErrors('phone_number');

    expect(Member::count())->toBe(1);
});

test('members can log out', function () {
    actingAsMember();

    $this->post(route('member.logout'))->assertRedirect(route('home'));

    $this->assertGuest('member');
});
