<?php

use App\Enums\DocumentRequirement;
use App\Enums\DocumentType;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Member\JoinController;
use App\Models\Event;
use App\Models\IdentityDocument;
use App\Models\Member;
use App\Models\Participant;
use App\Services\ContributionStatistics;
use App\Services\IdentityDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('identity_documents');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registrationData(array $overrides = []): array
{
    return [
        'full_name' => 'Maria Joseph Mushi',
        'phone_number' => '0712 345 678',
        ...$overrides,
    ];
}

test('every event has its own registration link with the event already selected', function () {
    $event = selfRegistrationEvent(['name' => 'Safari ya Morogoro', 'slug' => 'safari-morogoro'], requiresId: false);

    expect($event->registrationUrl())->toBe(url('/jisajili/safari-morogoro'));

    $this->get('/jisajili/safari-morogoro')
        ->assertOk()
        ->assertSee('Safari ya Morogoro')
        ->assertSee('Jina Kamili')
        ->assertSee('Namba ya Simu')
        ->assertSee('Nenosiri')
        ->assertDontSee('Kitambulisho');
});

test('the Jiunge button opens the same registration page', function () {
    $event = selfRegistrationEvent(['name' => 'Safari ya Morogoro'], requiresId: false);

    $this->get(route('home'))->assertSee('Jiunge')->assertSee(route('events.join', $event), false);
    $this->get(route('events.show', $event))->assertSee('Jiunge')->assertSee(route('events.join', $event), false);

    $this->get('/matukio/'.$event->slug.'/jisajili')->assertRedirect('/jisajili/'.$event->slug);
});

test('a new participant registers from the event link and waits for approval', function () {
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.store', $event), registrationData(['public_display_consent' => '1']))
        ->assertRedirect(route('member.events.show', $event))
        ->assertSessionHas('success', JoinController::APPLICATION_RECEIVED);

    $member = Member::sole();
    $participant = Participant::sole();

    expect($member)->full_name->toBe('Maria Joseph Mushi')->phone_number->toBe('+255712345678')
        ->and($participant)
        ->event_id->toBe($event->id)
        ->member_id->toBe($member->id)
        ->status->toBe(MembershipStatus::Pending)
        ->expected_amount->toBe(40000)
        ->public_display_consent->toBeTrue();

    $this->assertAuthenticatedAs($member, 'member');
    $this->get(route('member.events.show', $event))
        ->assertOk()
        ->assertSee('Inasubiri Idhini')
        ->assertSee('Maombi yako ya kujiunga yamepokelewa. Tafadhali subiri idhini ya msimamizi.');
});

test('the password defaults to 12345678 when left blank', function () {
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.store', $event), registrationData(['password' => '']))->assertRedirect();

    $member = Member::sole();
    expect(Hash::check('12345678', $member->password))->toBeTrue()
        ->and($member->uses_default_password)->toBeTrue()
        ->and($member->canManageSensitiveDetails())->toBeFalse();

    $this->post(route('member.logout'));
    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => '12345678'])
        ->assertRedirect(route('member.dashboard'));
});

test('participants can choose their own password of at least 6 characters', function (string $password) {
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.store', $event), registrationData(['password' => $password]))->assertRedirect();

    $member = Member::sole();
    expect(Hash::check($password, $member->password))->toBeTrue()
        ->and($member->uses_default_password)->toBeFalse()
        ->and($member->canManageSensitiveDetails())->toBeTrue();
})->with(['six characters' => ['Mwanga'], 'longer' => ['Siri-Yangu-2026'], 'minimum' => ['abcdef']]);

test('passwords shorter than 6 characters are rejected', function (string $password) {
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.store', $event), registrationData(['password' => $password]))->assertSessionHasErrors('password');

    expect(Member::count())->toBe(0);
})->with(['three' => ['abc'], 'five' => ['Imani']]);

test('passwords are stored hashed and never shown to administrators', function () {
    $event = selfRegistrationEvent(requiresId: false);
    $this->post(route('events.join.store', $event), registrationData(['password' => 'Siri-Yangu']));
    $member = Member::sole();

    expect($member->getRawOriginal('password'))->not->toBe('Siri-Yangu')
        ->and($member->toArray())->not->toHaveKey('password');

    $this->post(route('member.logout'));
    actingAsAdmin();

    $this->get(route('admin.applications.index'))->assertOk()->assertDontSee('Siri-Yangu')->assertDontSee($member->password);
    $this->get(route('admin.members.show', $member))->assertOk()->assertDontSee('Siri-Yangu')->assertDontSee($member->password);
});

test('the ID upload is shown and required when the event requires an ID image', function () {
    $event = selfRegistrationEvent(requiresId: true);

    $this->get(route('events.join', $event))->assertOk()->assertSee('Kitambulisho')->assertSee('name="document"', false);

    $this->post(route('events.join.store', $event), registrationData())->assertSessionHasErrors('document');
    expect(Member::count())->toBe(0);

    $this->post(route('events.join.store', $event), registrationData(['document' => fakeIdImage()]))->assertRedirect();

    expect(Participant::sole()->identityDocument)
        ->not->toBeNull()
        ->type->toBe(DocumentType::Id);
});

test('ID images accept JPG, PNG and PDF up to 10 MB', function (Closure $file, bool $accepted) {
    $event = selfRegistrationEvent(requiresId: true);

    $response = $this->post(route('events.join.store', $event), registrationData(['document' => $file()]));

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('document');
})->with([
    'jpg' => [fn () => fakeIdImage('id.jpg'), true],
    'png' => [fn () => UploadedFile::fake()->image('id.png', 600, 400), true],
    'pdf' => [fn () => fakeIdPdf(), true],
    'word document' => [fn () => UploadedFile::fake()->create('id.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'), false],
    'over 10 MB' => [fn () => UploadedFile::fake()->image('id.jpg')->size(10241), false],
]);

test('no document field is shown when the event does not require one', function () {
    $event = selfRegistrationEvent(requiresId: false);

    $this->get(route('events.join', $event))->assertOk()->assertDontSee('name="document"', false)->assertDontSee('name="other_document"', false);

    $this->post(route('events.join.store', $event), registrationData(['document' => fakeIdImage()]))->assertRedirect();

    expect(IdentityDocument::count())->toBe(0);
});

test('events can require other documents with their own file types', function () {
    $event = Event::factory()->fixed()->withSelfRegistration()
        ->requiringDocuments(DocumentRequirement::Both, 'Barua ya Parokia', ['pdf'])
        ->create()->fresh();

    $this->get(route('events.join', $event))->assertOk()->assertSee('Barua ya Parokia')->assertSee('name="other_document"', false);

    $this->post(route('events.join.store', $event), registrationData(['document' => fakeIdImage(), 'other_document' => fakeIdImage('barua.jpg')]))
        ->assertSessionHasErrors('other_document');

    $this->post(route('events.join.store', $event), registrationData(['document' => fakeIdImage(), 'other_document' => fakeIdPdf('barua.pdf')]))
        ->assertRedirect();

    $participant = Participant::sole();
    expect($participant->identityDocument)->not->toBeNull()
        ->and($participant->otherDocument)->mime_type->toBe('application/pdf')
        ->and($participant->hasAllRequiredDocuments())->toBeTrue();
});

test('an existing phone number is sent to log in instead of creating a second account', function () {
    $member = Member::factory()->activated('Mwanga2026')->create(['phone_number' => '+255712345678']);
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.store', $event), registrationData(['password' => 'kitu-kingine']))
        ->assertRedirect(route('member.login', ['tukio' => $event->slug]))
        ->assertSessionHas('status');

    expect(Member::count())->toBe(1)
        ->and(Participant::count())->toBe(0)
        ->and(Hash::check('Mwanga2026', $member->fresh()->password))->toBeTrue();

    $this->get(route('member.login', ['tukio' => $event->slug]))->assertOk()->assertSee($event->name);
});

test('after logging in, joining continues automatically', function () {
    $member = Member::factory()->activated('Mwanga2026')->create(['phone_number' => '+255712345678']);
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'Mwanga2026', 'tukio' => $event->slug])
        ->assertRedirect(route('member.events.show', $event))
        ->assertSessionHas('success', JoinController::APPLICATION_RECEIVED);

    expect(Participant::sole())->member_id->toBe($member->id)->status->toBe(MembershipStatus::Pending);
});

test('after logging in, members are taken to the form when the event needs documents', function () {
    Member::factory()->activated('Mwanga2026')->create(['phone_number' => '+255712345678']);
    $event = selfRegistrationEvent(requiresId: true);

    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => 'Mwanga2026', 'tukio' => $event->slug])
        ->assertRedirect(route('events.join', $event));

    $this->get(route('events.join', $event))->assertOk()->assertSee('Unajiunga kama');
    expect(Participant::count())->toBe(0);
});

test('enrolled members who click Jiunge see their current status', function () {
    $member = actingAsMember();
    $event = selfRegistrationEvent(requiresId: false);
    Participant::factory()->forEvent($event)->for($member)->pending()->create();

    $this->get(route('events.join', $event))->assertRedirect(route('member.events.show', $event));
    $this->get(route('member.events.show', $event))->assertSee('Inasubiri Idhini');

    $this->post(route('member.logout'));
    $this->post(route('member.login.store'), ['phone_number' => $member->phone_number, 'password' => 'Siri2026!', 'tukio' => $event->slug])
        ->assertRedirect(route('member.events.show', $event));

    expect(Participant::count())->toBe(1);
});

test('rejected applicants see the reason', function () {
    $member = actingAsMember();
    $event = selfRegistrationEvent(requiresId: false);
    Participant::factory()->forEvent($event)->for($member)->rejected('Nafasi zimejaa')->create();

    $this->get(route('member.events.show', $event))->assertOk()->assertSee('Imekataliwa')->assertSee('Nafasi zimejaa');
});

test('an existing participant can join another event without a new account', function () {
    $member = actingAsMember();
    $first = selfRegistrationEvent(['name' => 'Safari ya Kwanza'], requiresId: false);
    $second = selfRegistrationEvent(['name' => 'Safari ya Pili'], requiresId: false);
    Participant::factory()->forEvent($first)->for($member)->create();

    $this->get(route('events.join', $second))->assertOk()->assertSee($member->full_name);
    $this->post(route('events.join.member', $second))->assertRedirect(route('member.events.show', $second));

    expect(Member::count())->toBe(1)
        ->and($member->participations()->count())->toBe(2)
        ->and($member->participations()->where('event_id', $second->id)->sole()->status)->toBe(MembershipStatus::Pending);
});

test('an existing participant cannot be registered twice for the same event', function () {
    $member = actingAsMember();
    $event = selfRegistrationEvent(requiresId: false);

    $this->post(route('events.join.member', $event))->assertRedirect();
    $this->post(route('events.join.member', $event))->assertRedirect(route('member.events.show', $event));
    $this->post(route('events.join.store', $event), registrationData(['phone_number' => $member->phone_number]))
        ->assertRedirect(route('events.join', $event));

    expect(Participant::count())->toBe(1)->and(Member::count())->toBe(1);
});

test('registration requests are rate limited', function () {
    $event = selfRegistrationEvent(requiresId: false);

    foreach (range(1, 10) as $attempt) {
        $this->post(route('events.join.store', $event), registrationData(['phone_number' => 'si-namba']));
    }

    $this->post(route('events.join.store', $event), registrationData())->assertTooManyRequests();
});

test('pending applicants are not confirmed members and are never listed publicly', function () {
    $event = selfRegistrationEvent(requiresId: false);
    Participant::factory()->forEvent($event)->named('Anasubiri Bado')->publiclyListed()->pending()->create();
    Participant::factory()->forEvent($event)->named('Ameidhinishwa Tayari')->publiclyListed()->create();

    $this->get(route('events.show', $event))
        ->assertSee('Ameidhinishwa Tayari')
        ->assertDontSee('Anasubiri Bado');

    expect(app(ContributionStatistics::class)->totals($event)->participants)->toBe(1);
});

test('the public list never shows phone numbers or documents', function () {
    $event = selfRegistrationEvent();
    $participant = Participant::factory()->forEvent($event)->named('Petro Mwakyusa')->publiclyListed()->create();
    app(IdentityDocuments::class)->store($participant, fakeIdImage());

    $this->get(route('events.show', $event))
        ->assertSee('Petro Mwakyusa')
        ->assertDontSee($participant->member->phone_number)
        ->assertDontSee($participant->member->displayPhoneNumber())
        ->assertDontSee('/document', false);
});
