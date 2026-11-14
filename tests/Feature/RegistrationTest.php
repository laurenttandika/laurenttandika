<?php

use App\Models\IdentityDocument;
use App\Models\Participant;
use App\Models\ParticipantEditToken;
use App\Services\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('identity_documents');
    withParticipantAccess();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registrationData(array $overrides = []): array
{
    return [
        'full_name' => 'Maria Goreti Mushi',
        'phone_number' => '0712 345 678',
        'document' => fakeIdImage(),
        'privacy_consent' => '1',
        ...$overrides,
    ];
}

test('a participant can register with an identification document', function () {
    $response = $this->post(route('participant.register.store'), registrationData(['public_display_consent' => '1']));

    $participant = Participant::sole();

    $response->assertRedirect(route('participant.success', $participant->registration_reference));

    expect($participant)
        ->full_name->toBe('Maria Goreti Mushi')
        ->phone_number->toBe('+255712345678')
        ->public_display_consent->toBeTrue()
        ->registration_reference->toMatch('/^UWK-[A-Z2-9]{6}$/')
        ->and($participant->contribution->required_amount)->toBe(40000);

    $document = $participant->identityDocument;

    expect($document->storage_disk)->toBe('identity_documents')
        ->and($document->storage_path)->not->toContain('kitambulisho')
        ->and($document->mime_type)->toBe('image/jpeg');

    Storage::disk('identity_documents')->assertExists($document->storage_path);
});

test('the confirmation page shows the reference and private edit link once registered', function () {
    $this->post(route('participant.register.store'), registrationData());

    $participant = Participant::sole();

    $this->get(route('participant.success', $participant->registration_reference))
        ->assertOk()
        ->assertSee('Usajili Wako Umefanikiwa!')
        ->assertSee($participant->registration_reference)
        ->assertSee('/usajili/hariri/', false)
        ->assertDontSee('identity-documents');
});

test('only a hash of the edit token is stored', function () {
    $this->post(route('participant.register.store'), registrationData());

    $participant = Participant::sole();
    $page = $this->get(route('participant.success', $participant->registration_reference))->getContent();

    preg_match('#/usajili/hariri/([A-Za-z0-9]{64})#', $page, $matches);
    $rawToken = $matches[1];

    expect(ParticipantEditToken::sole()->token_hash)
        ->toBe(hash('sha256', $rawToken))
        ->not->toBe($rawToken);
});

test('the confirmation page cannot be reached by guessing a reference', function () {
    $other = Participant::factory()->create(['registration_reference' => 'UWK-ABCDEF']);

    $this->get(route('participant.success', $other->registration_reference))->assertNotFound();
});

test('a public display consent is optional and defaults to hidden', function () {
    $this->post(route('participant.register.store'), registrationData())->assertRedirect();

    expect(Participant::sole()->public_display_consent)->toBeFalse();
});

test('phone numbers are normalised to the international format', function (string $input) {
    $this->post(route('participant.register.store'), registrationData(['phone_number' => $input]))->assertRedirect();

    expect(Participant::sole()->phone_number)->toBe('+255652345678');
})->with([
    '06XXXXXXXX' => '0652345678',
    '+255 with spaces' => '+255 652 345 678',
    '255 prefix' => '255652345678',
    'dashes' => '0652-345-678',
]);

test('registration validates the required fields', function (array $overrides, string $field) {
    $this->post(route('participant.register.store'), registrationData($overrides))
        ->assertSessionHasErrors($field);

    expect(Participant::count())->toBe(0);
})->with([
    'missing name' => [['full_name' => ''], 'full_name'],
    'name too long' => [['full_name' => str_repeat('a', 151)], 'full_name'],
    'missing phone' => [['phone_number' => ''], 'phone_number'],
    'landline number' => [['phone_number' => '0222123456'], 'phone_number'],
    'too short' => [['phone_number' => '071234'], 'phone_number'],
    'foreign number' => [['phone_number' => '+254712345678'], 'phone_number'],
    'missing document' => [['document' => null], 'document'],
    'privacy consent not given' => [['privacy_consent' => null], 'privacy_consent'],
]);

test('extra whitespace in names is trimmed', function () {
    $this->post(route('participant.register.store'), registrationData(['full_name' => '  Yohana    Paulo  ']));

    expect(Participant::sole()->full_name)->toBe('Yohana Paulo');
});

test('a phone number can only be registered once', function () {
    Participant::factory()->create(['phone_number' => '+255712345678']);

    $this->post(route('participant.register.store'), registrationData(['phone_number' => '0712345678']))
        ->assertSessionHasErrors(['phone_number' => 'Namba hii ya simu tayari imesajiliwa. Kama ni yako, tumia kiungo chako binafsi kuhariri usajili au wasiliana na msimamizi.']);
});

test('PDF identification documents are accepted', function () {
    $this->post(route('participant.register.store'), registrationData(['document' => fakeIdPdf()]))->assertRedirect();

    expect(IdentityDocument::sole())
        ->mime_type->toBe('application/pdf')
        ->storage_path->toEndWith('.pdf');
});

test('documents whose contents are not a real image or PDF are rejected', function (UploadedFile $file) {
    $this->post(route('participant.register.store'), registrationData(['document' => $file]))
        ->assertSessionHasErrors('document');

    expect(Participant::count())->toBe(0);
    expect(Storage::disk('identity_documents')->allFiles())->toBeEmpty();
})->with([
    'php script renamed to jpg' => fn () => UploadedFile::fake()->createWithContent('id.jpg', '<?php echo "hacked"; ?>'),
    'html renamed to pdf' => fn () => UploadedFile::fake()->createWithContent('id.pdf', '<html><script>alert(1)</script></html>'),
    'text file' => fn () => UploadedFile::fake()->createWithContent('id.txt', 'just text'),
    'gif image' => fn () => UploadedFile::fake()->image('id.gif'),
]);

test('documents larger than 10 MB are rejected', function () {
    $file = UploadedFile::fake()->image('big.jpg')->size(10241);

    $this->post(route('participant.register.store'), registrationData(['document' => $file]))
        ->assertSessionHasErrors('document');
});

test('new registrations use the configured contribution amount', function () {
    app(Settings::class)->set('contribution_amount', '55000');

    $this->post(route('participant.register.store'), registrationData());

    expect(Participant::sole()->contribution->required_amount)->toBe(55000);
});

test('registration is blocked while closed but existing records remain', function () {
    $existing = Participant::factory()->create();
    app(Settings::class)->set('registration_open', '0');

    $this->get(route('participant.register'))
        ->assertOk()
        ->assertSee('Usajili wa Safari Umefungwa.');

    $this->post(route('participant.register.store'), registrationData())->assertRedirect(route('participant.register'));

    expect(Participant::count())->toBe(1)
        ->and($existing->fresh())->not->toBeNull();
});
