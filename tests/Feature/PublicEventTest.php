<?php

use App\Models\Event;
use App\Models\Expense;
use App\Models\Participant;
use App\Models\Payment;

test('the home page lists published events only', function () {
    Event::factory()->create(['name' => 'Twende Zetu Visiga']);
    Event::factory()->create(['name' => 'Rasimu ya Siri', 'is_published' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Twende Zetu Visiga')
        ->assertDontSee('Rasimu ya Siri')
        ->assertSee(route('admin.login'));
});

test('unpublished events are not reachable', function () {
    $event = Event::factory()->create(['is_published' => false]);

    $this->get(route('events.show', $event))->assertNotFound();
});

test('the register button only shows for open self-registration events', function () {
    $open = selfRegistrationEvent(['name' => 'Safari Wazi']);
    $voluntary = Event::factory()->create();

    $this->get(route('events.show', $open))->assertSee(route('events.join', $open))->assertSee('Jiunge');
    $this->get(route('events.show', $voluntary))->assertDontSee('/jisajili', false);
});

test('only participants who consented are listed by name', function () {
    $event = Event::factory()->fixed()->create();
    Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed()->create();
    Participant::factory()->forEvent($event)->named('Siri Faragha')->create();

    $this->get(route('events.show', $event))->assertSee('Petro Mwakyusa')->assertDontSee('Siri Faragha');
});

test('private details are never shown publicly', function () {
    $event = Event::factory()->fixed()->create();
    $participant = Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed()->create(['registration_reference' => 'UWK-PUBL1C']);
    $participant->member->update(['phone_number' => '+255713222333']);
    Payment::factory()->for($participant)->create(['amount' => 15000, 'notes' => 'Siri ya ndani']);

    $this->get(route('events.show', $event))
        ->assertSee('Petro Mwakyusa')
        ->assertDontSee('713222333')
        ->assertDontSee('0713 222 333')
        ->assertDontSee('UWK-PUBL1C')
        ->assertDontSee($participant->uuid)
        ->assertDontSee($participant->member->uuid)
        ->assertDontSee('Siri ya ndani');
});

test('fixed events show amounts, balances and statuses', function () {
    $event = Event::factory()->fixed()->create();
    $participant = Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed()->create();
    Payment::factory()->for($participant)->create(['amount' => 15000]);

    $this->get(route('events.show', $event))
        ->assertSeeInOrder(['Petro Mwakyusa', 'TZS 40,000', 'TZS 15,000', 'TZS 25,000', 'Sehemu']);
});

test('pledge events show each ahadi', function () {
    $event = Event::factory()->pledge()->create();
    $participant = Participant::factory()->forEvent($event)->named('Anna Lyimo')->publiclyListed()->create(['expected_amount' => 100000]);
    Payment::factory()->for($participant)->create(['amount' => 100000]);

    $this->get(route('events.show', $event))
        ->assertSee('Ahadi')
        ->assertSeeInOrder(['Anna Lyimo', 'TZS 100,000', 'TZS 100,000', 'Amekamilisha']);
});

test('voluntary events show contributions without balances or statuses', function () {
    $event = Event::factory()->create(['target_amount' => 1000000]);
    $participant = Participant::factory()->forEvent($event)->named('Anna Lyimo')->publiclyListed()->create();
    Payment::factory()->for($participant)->create(['amount' => 25000]);

    $this->get(route('events.show', $event))
        ->assertSee('Anna Lyimo')
        ->assertSee('TZS 25,000')
        ->assertSee('Lengo')
        ->assertDontSee('Salio')
        ->assertDontSee('Bado');
});

test('expenses and the remaining balance are shown publicly when enabled', function () {
    $event = Event::factory()->create();
    Payment::factory()->for(Participant::factory()->forEvent($event)->publiclyListed())->create(['amount' => 500000]);
    Expense::factory()->for($event)->create(['amount' => 120000, 'description' => 'Nauli ya basi']);
    Expense::factory()->for($event)->reversed()->create(['amount' => 99000, 'description' => 'Iliyobatilishwa']);

    $this->get(route('events.show', $event))
        ->assertSee('Nauli ya basi')
        ->assertDontSee('Iliyobatilishwa')
        ->assertSee('TZS 380,000');

    $event->update(['show_expenses' => false]);

    $this->get(route('events.show', $event))->assertDontSee('Nauli ya basi');
});

test('the contributor list can be hidden while totals remain', function () {
    $event = Event::factory()->create(['public_list' => false]);
    Payment::factory()->for(Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed())->create(['amount' => 30000]);

    $this->get(route('events.show', $event))
        ->assertSee('TZS 30,000')
        ->assertDontSee('Petro Mwakyusa');
});

test('visitors can search contributors by name only', function () {
    $event = Event::factory()->create();
    Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed()->create();
    $anna = Participant::factory()->forEvent($event)->named('Anna Lyimo')->publiclyListed()->create();
    $anna->member->update(['phone_number' => '+255713222333']);

    $this->get(route('events.show', [$event, 'q' => 'anna']))->assertSee('Anna Lyimo')->assertDontSee('Petro Mwakyusa');
    $this->get(route('events.show', [$event, 'q' => '0713222333']))->assertDontSee('Anna Lyimo');
});

test('search input is escaped in the page output', function () {
    $event = Event::factory()->create();

    $this->get(route('events.show', [$event, 'q' => '<script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('statistics include hidden participants only when enough exist to stay anonymous', function () {
    $event = Event::factory()->fixed()->create();
    Payment::factory()->for(Participant::factory()->forEvent($event)->publiclyListed())->create(['amount' => 40000]);
    Payment::factory()->for(Participant::factory()->forEvent($event))->create(['amount' => 20000]);

    $this->get(route('events.show', $event))
        ->assertSee('Takwimu ni za walioorodheshwa pekee.')
        ->assertDontSee('TZS 60,000');

    Participant::factory(2)->forEvent($event)->create();

    $this->get(route('events.show', $event))
        ->assertSee('Takwimu zinajumuisha 3 wasiotajwa majina.')
        ->assertSee('TZS 60,000');
});

test('the old contributions address redirects home', function () {
    $this->get('/michango')->assertRedirect('/');
});
