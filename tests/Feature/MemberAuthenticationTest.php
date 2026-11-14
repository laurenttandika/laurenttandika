<?php

use App\Models\Member;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->member = Member::factory()->create(['full_name' => 'Maria Goreti Mushi', 'phone_number' => '+255712345678']);
});

test('new accounts start with the default password 12345678 and go straight in', function () {
    $this->post(route('member.login.store'), ['phone_number' => '0712 345 678', 'password' => '12345678'])
        ->assertRedirect(route('member.dashboard'));

    $this->assertAuthenticatedAs($this->member, 'member');
});

test('members are never forced to change their password', function () {
    actingAsMember($this->member->fresh());

    expect($this->member->fresh()->uses_default_password)->toBeTrue();

    $this->get(route('member.dashboard'))->assertOk();
    $this->get(route('member.profile.edit'))->assertOk();
    $this->get(route('member.password.edit'))->assertOk()->assertSee('Si lazima kubadilisha nenosiri');
});

test('members can change their password voluntarily', function () {
    actingAsMember($this->member->fresh());

    $this->put(route('member.password.update'), [
        'current_password' => '12345678',
        'password' => 'Mwanga',
        'password_confirmation' => 'Mwanga',
    ])->assertRedirect(route('member.dashboard'));

    expect($this->member->fresh())
        ->uses_default_password->toBeFalse()
        // Changing away from a shared default password does not prove identity on its own.
        ->canManageSensitiveDetails()->toBeFalse();
});

test('the new password must be at least 6 characters and not the default or first name', function (string $password) {
    actingAsMember($this->member->fresh());

    $this->put(route('member.password.update'), [
        'current_password' => '12345678',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');

    expect($this->member->fresh()->uses_default_password)->toBeTrue();
})->with(['maria', 'MARIA', 'abc', 'Imani']);

test('accounts created before the 12345678 default keep their old password', function () {
    $legacy = Member::factory()->create(['full_name' => 'Yusufu Kombo', 'phone_number' => '+255713222333', 'password' => 'YUSUFU']);

    $this->post(route('member.login.store'), ['phone_number' => '0713222333', 'password' => 'YUSUFU'])
        ->assertRedirect(route('member.dashboard'));

    expect($legacy->isDefaultPassword('YUSUFU'))->toBeTrue();
});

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
    expect($member)
        ->uses_default_password->toBeFalse()
        ->canManageSensitiveDetails()->toBeTrue();
    $this->assertAuthenticatedAs($member, 'member');
});

test('creating an account without a password uses the default 12345678', function () {
    $this->post(route('member.signup.store'), [
        'full_name' => 'Yohana Paulo',
        'phone_number' => '0654 111 222',
    ])->assertRedirect(route('member.dashboard'));

    $member = Member::where('phone_number', '+255654111222')->sole();
    expect(Hash::check('12345678', $member->password))->toBeTrue()
        ->and($member->uses_default_password)->toBeTrue()
        ->and($member->canManageSensitiveDetails())->toBeFalse();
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
