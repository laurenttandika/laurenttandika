<?php

use App\Enums\ContributionMode;
use App\Enums\DocumentRequirement;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Payment;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function eventData(array $overrides = []): array
{
    return [
        'name' => 'Twende Zetu Visiga',
        'contribution_mode' => 'voluntary',
        'target_amount' => '1,500,000',
        'is_published' => '1',
        'public_list' => '1',
        'show_expenses' => '1',
        'self_registration' => '0',
        ...$overrides,
    ];
}

test('super administrators can create an event', function () {
    actingAsSuperAdmin();

    $this->get(route('admin.events.create'))->assertOk();
    $this->post(route('admin.events.store'), eventData())->assertRedirect(route('admin.events.show', 'twende-zetu-visiga'));

    expect(Event::sole())
        ->slug->toBe('twende-zetu-visiga')
        ->contribution_mode->toBe(ContributionMode::Voluntary)
        ->target_amount->toBe(1500000)
        ->default_amount->toBeNull();

    $this->assertDatabaseHas('activity_logs', ['action' => 'event.created']);
});

test('regular administrators cannot create or configure events', function () {
    actingAsAdmin();
    $event = Event::factory()->create();

    $this->get(route('admin.events.create'))->assertForbidden();
    $this->post(route('admin.events.store'), eventData())->assertForbidden();
    $this->get(route('admin.events.edit', $event))->assertForbidden();
    $this->put(route('admin.events.update', $event), eventData())->assertForbidden();

    $this->get(route('admin.events.show', $event))->assertOk();
});

test('fixed events require an amount', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), eventData(['contribution_mode' => 'fixed']))->assertSessionHasErrors('default_amount');
    $this->post(route('admin.events.store'), eventData(['contribution_mode' => 'fixed', 'default_amount' => '40000']))->assertRedirect();

    expect(Event::sole()->default_amount)->toBe(40000);
});

test('slugs are unique and never collide with admin pages', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), eventData(['name' => 'Jipya']));
    $this->post(route('admin.events.store'), eventData(['name' => 'Jipya']));

    expect(Event::pluck('slug')->all())->toBe(['jipya-2', 'jipya-3']);
});

test('document requirements are configured per event, independently of self-registration', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), eventData([
        'self_registration' => '0',
        'document_requirement' => 'both',
        'other_document_label' => 'Barua ya Parokia',
        'other_document_types' => ['pdf', 'exe'],
    ]))->assertSessionHasErrors('other_document_types.1');

    $this->post(route('admin.events.store'), eventData([
        'self_registration' => '0',
        'document_requirement' => 'both',
        'other_document_label' => 'Barua ya Parokia',
        'other_document_types' => ['pdf'],
    ]))->assertRedirect();

    expect(Event::sole())
        ->document_requirement->toBe(DocumentRequirement::Both)
        ->other_document_label->toBe('Barua ya Parokia')
        ->other_document_types->toBe('pdf');
});

test('events without a document setting require no documents', function () {
    actingAsSuperAdmin();

    $this->post(route('admin.events.store'), eventData())->assertRedirect();

    expect(Event::sole()->document_requirement)->toBe(DocumentRequirement::None);
});

test('administrators can choose the registration link', function () {
    actingAsSuperAdmin();
    Event::factory()->create(['slug' => 'imechukuliwa']);

    $this->post(route('admin.events.store'), eventData(['slug' => 'Safari Morogoro']))->assertSessionHasErrors('slug');
    $this->post(route('admin.events.store'), eventData(['slug' => 'imechukuliwa']))->assertSessionHasErrors('slug');
    $this->post(route('admin.events.store'), eventData(['name' => 'Safari ya Morogoro', 'slug' => 'safari-morogoro']))
        ->assertRedirect(route('admin.events.show', 'safari-morogoro'));

    expect(Event::where('slug', 'safari-morogoro')->sole()->registrationUrl())->toEndWith('/jisajili/safari-morogoro');
});

test('a new fixed amount can be applied to existing participants', function () {
    actingAsSuperAdmin();
    $event = Event::factory()->fixed(40000)->create();
    $participant = Participant::factory()->forEvent($event)->create();

    $this->put(route('admin.events.update', $event), eventData(['name' => $event->name, 'contribution_mode' => 'fixed', 'default_amount' => '50000']));
    expect($participant->fresh()->expected_amount)->toBe(40000);

    $this->put(route('admin.events.update', $event), eventData(['name' => $event->name, 'contribution_mode' => 'fixed', 'default_amount' => '50000', 'apply_to_existing' => '1']));
    expect($participant->fresh()->expected_amount)->toBe(50000);
});

test('the dashboard lists every event with real totals', function () {
    actingAsAdmin();
    $event = Event::factory()->create(['name' => 'Twende Zetu Visiga']);
    Payment::factory()->for(Participant::factory()->forEvent($event))->create(['amount' => 125000]);
    Event::factory()->create(['name' => 'Rasimu', 'is_published' => false]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Twende Zetu Visiga')
        ->assertSee('TZS 125,000')
        ->assertSee('Rasimu');
});

test('super administrators can update global settings', function () {
    actingAsSuperAdmin();

    $this->put(route('admin.settings.update'), ['app_name' => 'UWAKA Parokia', 'privacy_notice' => 'Taarifa fupi.'])
        ->assertRedirect(route('admin.settings.edit'));

    $this->get(route('home'))->assertSee('UWAKA Parokia');
});

test('regular administrators cannot change global settings', function () {
    actingAsAdmin();

    $this->get(route('admin.settings.edit'))->assertForbidden();
    $this->put(route('admin.settings.update'), ['app_name' => 'X', 'privacy_notice' => 'Y'])->assertForbidden();
});
