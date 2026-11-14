<?php

use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;

test('administrators can list members with their totals across events', function () {
    actingAsAdmin();
    $member = Member::factory()->create(['full_name' => 'Maria Mushi']);
    Payment::factory()->for(Participant::factory()->for($member))->create(['amount' => 40000]);
    Payment::factory()->for(Participant::factory()->forEvent(Event::factory()->create())->for($member))->create(['amount' => 15000]);

    $this->get(route('admin.members.index'))
        ->assertOk()
        ->assertSeeInOrder(['Maria Mushi', '2', 'TZS 55,000']);
});

test('a member page shows their history across events', function () {
    actingAsAdmin();
    $member = Member::factory()->create();
    $visiga = Event::factory()->create(['name' => 'Twende Zetu Visiga']);
    Participant::factory()->forEvent($visiga)->for($member)->create();
    Participant::factory()->forEvent(Event::factory()->fixed()->create(['name' => 'Safari ya Morogoro']))->for($member)->create();

    $this->get(route('admin.members.show', $member))
        ->assertOk()
        ->assertSee('Twende Zetu Visiga')
        ->assertSee('Safari ya Morogoro');
});

test('administrators can update a member', function () {
    actingAsAdmin();
    $member = Member::factory()->withoutPhone()->create();

    $this->put(route('admin.members.update', $member), ['full_name' => 'Maria G. Mushi', 'phone_number' => '0712345678'])
        ->assertRedirect(route('admin.members.show', $member));

    expect($member->fresh())->full_name->toBe('Maria G. Mushi')->phone_number->toBe('+255712345678');
    $this->assertDatabaseHas('activity_logs', ['action' => 'member.updated']);
});

test('two members cannot share a phone number', function () {
    actingAsAdmin();
    Member::factory()->create(['phone_number' => '+255712345678']);
    $member = Member::factory()->create();

    $this->put(route('admin.members.update', $member), ['full_name' => 'X Y', 'phone_number' => '0712345678'])
        ->assertSessionHasErrors('phone_number');
});

test('member routes do not accept sequential identifiers', function () {
    actingAsAdmin();
    $member = Member::factory()->create();

    $this->get('/admin/wanachama/'.$member->id)->assertNotFound();
});

test('administrators can reset a member password back to the default', function () {
    actingAsAdmin();
    $member = Member::factory()->activated('Mwanga2026')->create(['full_name' => 'Maria Mushi', 'phone_number' => '+255712345678']);

    $this->post(route('admin.members.reset-password', $member))
        ->assertRedirect(route('admin.members.show', $member))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, '12345678'));

    expect($member->fresh())
        ->uses_default_password->toBeTrue()
        ->canManageSensitiveDetails()->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['action' => 'member.password_reset']);

    $this->post(route('admin.logout'));
    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'Mwanga2026'])->assertSessionHasErrors('phone_number');
    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => '12345678'])->assertRedirect(route('member.dashboard'));
});

test('administrators can verify an account that has a personal password', function () {
    actingAsAdmin();
    $onDefault = Member::factory()->create();
    $personal = Member::factory()->unverified()->create();

    $this->post(route('admin.members.verify', $onDefault))->assertSessionHas('status');
    $this->post(route('admin.members.verify', $personal))->assertSessionHas('success');

    expect($onDefault->fresh()->canManageSensitiveDetails())->toBeFalse()
        ->and($personal->fresh()->canManageSensitiveDetails())->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['action' => 'member.verified', 'subject_id' => $personal->id]);
});

test('a reset signs the member out of existing sessions', function () {
    $member = Member::factory()->activated()->create();
    $this->post(route('member.login.store'), ['phone_number' => $member->phone_number, 'password' => 'Siri2026!']);
    $this->get(route('member.dashboard'))->assertOk();

    $member->resetToDefaultPassword();
    $this->app['auth']->forgetGuards();

    $this->get(route('member.dashboard'))->assertRedirect(route('member.login'));
});
