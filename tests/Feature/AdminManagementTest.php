<?php

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

test('regular administrators cannot manage administrators', function () {
    actingAsAdmin();

    $this->get(route('admin.admins.index'))->assertForbidden();
    $this->post(route('admin.admins.store'), [
        'name' => 'Mtu Mpya',
        'email' => 'mpya@example.test',
        'role' => 'superadmin',
        'password' => 'SecretPass2026',
        'password_confirmation' => 'SecretPass2026',
    ])->assertForbidden();

    expect(Admin::count())->toBe(1);
});

test('super administrators can add administrators with hashed passwords', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.admins.store'), [
        'name' => 'Mweka Hazina',
        'email' => 'hazina@example.test',
        'role' => 'admin',
        'password' => 'SecretPass2026',
        'password_confirmation' => 'SecretPass2026',
    ])->assertRedirect(route('admin.admins.index'));

    $admin = Admin::where('email', 'hazina@example.test')->sole();

    expect($admin->role)->toBe(AdminRole::Admin)
        ->and($admin->password)->not->toBe('SecretPass2026')
        ->and(Hash::check('SecretPass2026', $admin->password))->toBeTrue();
});

test('administrator passwords must be strong', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.admins.store'), [
        'name' => 'Mweka Hazina',
        'email' => 'hazina@example.test',
        'role' => 'admin',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');
});

test('super administrators can deactivate other administrators', function () {
    actingAsSuperAdmin();
    $other = Admin::factory()->create();

    $this->put(route('admin.admins.update', $other), [
        'name' => $other->name,
        'email' => $other->email,
        'role' => 'admin',
        'is_active' => '0',
    ])->assertRedirect(route('admin.admins.index'));

    expect($other->fresh()->is_active)->toBeFalse();
});

test('super administrators cannot lock themselves out', function () {
    $self = actingAsSuperAdmin();

    $this->put(route('admin.admins.update', $self), [
        'name' => $self->name,
        'email' => $self->email,
        'role' => 'admin',
        'is_active' => '1',
    ])->assertSessionHasErrors('role');

    expect($self->fresh()->role)->toBe(AdminRole::SuperAdmin);
});
