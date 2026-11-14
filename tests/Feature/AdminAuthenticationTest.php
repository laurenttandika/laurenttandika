<?php

use App\Models\Admin;

test('guests are redirected away from every administrator page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('admin.login'));
})->with([
    ['GET', '/admin'],
    ['GET', '/admin/participants'],
    ['GET', '/admin/reports'],
    ['GET', '/admin/exports/excel'],
    ['GET', '/admin/exports/csv'],
    ['GET', '/admin/exports/pdf'],
    ['GET', '/admin/exports/payments'],
    ['GET', '/admin/settings'],
    ['PUT', '/admin/settings'],
    ['GET', '/admin/activity'],
    ['GET', '/admin/admins'],
]);

test('an administrator can log in with valid credentials', function () {
    $admin = Admin::factory()->create(['email' => 'katibu@example.test', 'password' => 'SecretPass2026']);

    $this->post(route('admin.login.store'), ['email' => 'katibu@example.test', 'password' => 'SecretPass2026'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    expect($admin->fresh()->last_login_at)->not->toBeNull();

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashibodi');
});

test('invalid administrator credentials are rejected', function () {
    Admin::factory()->create(['email' => 'katibu@example.test', 'password' => 'SecretPass2026']);

    $this->post(route('admin.login.store'), ['email' => 'katibu@example.test', 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

test('inactive administrators cannot log in', function () {
    Admin::factory()->inactive()->create(['email' => 'zamani@example.test', 'password' => 'SecretPass2026']);

    $this->post(route('admin.login.store'), ['email' => 'zamani@example.test', 'password' => 'SecretPass2026'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

test('administrators deactivated during a session are signed out', function () {
    $admin = actingAsAdmin();
    $admin->update(['is_active' => false]);

    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    $this->assertGuest('admin');
});

test('administrator login attempts are rate limited', function () {
    Admin::factory()->create(['email' => 'katibu@example.test', 'password' => 'SecretPass2026']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.login.store'), ['email' => 'katibu@example.test', 'password' => 'wrong'.$attempt]);
    }

    $this->post(route('admin.login.store'), ['email' => 'katibu@example.test', 'password' => 'SecretPass2026'])
        ->assertTooManyRequests();
});

test('an administrator can log out', function () {
    actingAsAdmin();

    $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

    $this->assertGuest('admin');
});

test('the login form includes a CSRF token', function () {
    $this->get(route('admin.login'))->assertOk()->assertSee('name="_token"', false);
});

test('administrator pages are not cached by browsers', function () {
    actingAsAdmin();

    expect($this->get(route('admin.dashboard'))->headers->get('Cache-Control'))->toContain('no-store');
});
