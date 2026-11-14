<?php

use App\Models\Participant;
use App\Models\Payment;
use App\Services\Settings;

test('the public contribution page is available without a password', function () {
    $this->get(route('contributions.public'))
        ->assertOk()
        ->assertSee('Orodha ya Michango ya Safari')
        ->assertSee('TZS 40,000');
});

test('only participants who consented are listed by name', function () {
    Participant::factory()->publiclyListed()->create(['full_name' => 'Petro Mwakyusa']);
    Participant::factory()->create(['full_name' => 'Siri Faragha']);

    $this->get(route('contributions.public'))
        ->assertSee('Petro Mwakyusa')
        ->assertDontSee('Siri Faragha');
});

test('private details are never shown publicly', function () {
    $participant = Participant::factory()->publiclyListed()->create([
        'full_name' => 'Petro Mwakyusa',
        'phone_number' => '+255713222333',
        'registration_reference' => 'UWK-PUBL1C',
    ]);
    Payment::factory()->for($participant)->create(['amount' => 15000, 'notes' => 'Siri ya ndani']);

    $this->get(route('contributions.public'))
        ->assertSee('Petro Mwakyusa')
        ->assertDontSee('713222333')
        ->assertDontSee('0713 222 333')
        ->assertDontSee('UWK-PUBL1C')
        ->assertDontSee($participant->uuid)
        ->assertDontSee('Siri ya ndani')
        ->assertDontSee('/admin/participants/', false);
});

test('public rows show amounts, balances and statuses', function () {
    $participant = Participant::factory()->publiclyListed()->create(['full_name' => 'Petro Mwakyusa']);
    Payment::factory()->for($participant)->create(['amount' => 15000]);

    $this->get(route('contributions.public'))
        ->assertSeeInOrder(['Petro Mwakyusa', 'TZS 40,000', 'TZS 15,000', 'TZS 25,000', 'Sehemu']);
});

test('visitors can search participants by name', function () {
    Participant::factory()->publiclyListed()->create(['full_name' => 'Petro Mwakyusa']);
    Participant::factory()->publiclyListed()->create(['full_name' => 'Anna Lyimo']);

    $this->get(route('contributions.public', ['q' => 'anna']))
        ->assertSee('Anna Lyimo')
        ->assertDontSee('Petro Mwakyusa');
});

test('searching does not reveal hidden participants', function () {
    Participant::factory()->create(['full_name' => 'Siri Faragha', 'phone_number' => '+255713222333']);

    $this->get(route('contributions.public', ['q' => 'Siri']))->assertDontSee('Siri Faragha');
    $this->get(route('contributions.public', ['q' => '0713222333']))->assertDontSee('Siri Faragha');
});

test('search input is escaped in the page output', function () {
    $this->get(route('contributions.public', ['q' => '<script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('statistics include hidden participants only when enough exist to stay anonymous', function () {
    $listed = Participant::factory()->publiclyListed()->create();
    Payment::factory()->for($listed)->create(['amount' => 40000]);
    $hidden = Participant::factory()->create();
    Payment::factory()->for($hidden)->create(['amount' => 20000]);

    $this->get(route('contributions.public'))
        ->assertSee('Takwimu hizi zinahusu washiriki walioonyeshwa kwenye orodha hii pekee')
        ->assertSee('TZS 40,000')
        ->assertDontSee('TZS 60,000');

    Participant::factory(2)->create();

    $this->get(route('contributions.public'))
        ->assertSee('Takwimu hizi zinajumuisha washiriki wote waliosajiliwa (4)')
        ->assertSee('TZS 60,000');
});

test('administrators can hide the public contribution list', function () {
    Participant::factory()->publiclyListed()->create(['full_name' => 'Petro Mwakyusa']);
    app(Settings::class)->set('public_contributions_visible', '0');

    $this->get(route('contributions.public'))
        ->assertOk()
        ->assertSee('haipatikani kwa umma')
        ->assertDontSee('Petro Mwakyusa');
});

test('the public cannot modify contribution data', function () {
    $participant = Participant::factory()->publiclyListed()->create();
    $payment = Payment::factory()->for($participant)->create();

    $this->post(route('admin.participants.payments.store', $participant), ['amount' => 40000])->assertRedirect(route('admin.login'));
    $this->post(route('admin.payments.reverse', $payment), ['reason' => 'hack'])->assertRedirect(route('admin.login'));
    $this->post(route('contributions.public'))->assertMethodNotAllowed();

    expect(Payment::count())->toBe(1)->and($payment->fresh()->reversed_at)->toBeNull();
});

test('the home page links to the three main sections', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Tumsifu Yesu Kristo!')
        ->assertSee('Safari ya Uinjilishaji kwa Njia ya Uimbaji')
        ->assertSee(route('participant.register'))
        ->assertSee(route('contributions.public'))
        ->assertSee(route('admin.login'));
});
