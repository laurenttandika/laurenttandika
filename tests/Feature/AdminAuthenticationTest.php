<?php

use App\Models\Admin;
use App\Models\Event;

test('guests are redirected away from every administrator page', function (string $method, string $path) {
    Event::factory()->create(['name' => 'Visiga']);

    $this->call($method, '/admin'.$path)->assertRedirect(route('admin.login'));
})->with([
    ['GET', ''],
    ['GET', '/matukio/jipya'],
    ['POST', '/matukio'],
    ['GET', '/matukio/visiga'],
    ['GET', '/matukio/visiga/washiriki'],
    ['POST', '/matukio/visiga/washiriki'],
    ['GET', '/matukio/visiga/matumizi'],
    ['GET', '/matukio/visiga/ripoti/excel'],
    ['GET', '/matukio/visiga/ripoti/csv'],
    ['GET', '/matukio/visiga/ripoti/pdf'],
    ['GET', '/matukio/visiga/ripoti/malipo'],
    ['GET', '/wanachama'],
    ['GET', '/settings'],
    ['GET', '/activity'],
    ['GET', '/admins'],
]);

test('an administrator can log in with valid credentials', function () {
    $admin = Admin::factory()->create(['email' => 'katibu@example.test', 'password' => 'SecretPass2026']);

    $this->post(route('admin.login.store'), ['email' => 'katibu@example.test', 'password' => 'SecretPass2026'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    expect($admin->fresh()->last_login_at)->not->toBeNull();

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Matukio');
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
