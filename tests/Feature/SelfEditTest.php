<?php

use App\Models\ActivityLog;
use App\Models\Participant;
use App\Services\EditTokens;
use App\Services\IdentityDocuments;
use App\Services\Settings;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('identity_documents');

    $this->participant = Participant::factory()->create([
        'full_name' => 'Agnes Kimaro',
        'phone_number' => '+255754000111',
    ]);
    app(IdentityDocuments::class)->store($this->participant, fakeIdImage());
    $this->token = app(EditTokens::class)->issue($this->participant);
});

test('the edit link requires the participant password', function () {
    setParticipantPassword();

    $this->get(route('participant.edit', $this->token))->assertRedirect(route('participant.access'));
    $this->put(route('participant.update', $this->token), ['full_name' => 'Hacker'])->assertRedirect(route('participant.access'));

    expect($this->participant->fresh()->full_name)->toBe('Agnes Kimaro');
});

test('a participant can view their own registration through the edit link', function () {
    withParticipantAccess();

    $this->get(route('participant.edit', $this->token))
        ->assertOk()
        ->assertSee('Agnes Kimaro')
        ->assertSee('0754 000 111')
        ->assertHeader('Referrer-Policy', 'no-referrer');
});

test('a participant can update their own details while keeping their phone number', function () {
    withParticipantAccess();

    $this->put(route('participant.update', $this->token), [
        'full_name' => 'Agnes Joseph Kimaro',
        'phone_number' => '0754000111',
        'public_display_consent' => '1',
    ])->assertRedirect(route('participant.edit', $this->token))->assertSessionHasNoErrors();

    expect($this->participant->fresh())
        ->full_name->toBe('Agnes Joseph Kimaro')
        ->public_display_consent->toBeTrue();

    expect(ActivityLog::where('action', 'participant.self_updated')->sole())
        ->admin_id->toBeNull()
        ->new_values->toHaveKey('full_name', 'Agnes Joseph Kimaro');
});

test('a participant cannot take another participant\'s phone number', function () {
    Participant::factory()->create(['phone_number' => '+255754999888']);
    withParticipantAccess();

    $this->put(route('participant.update', $this->token), [
        'full_name' => 'Agnes Kimaro',
        'phone_number' => '0754999888',
    ])->assertSessionHasErrors('phone_number');
});

test('replacing the identification document removes the previous file', function () {
    withParticipantAccess();
    $oldPath = $this->participant->identityDocument->storage_path;

    $this->put(route('participant.update', $this->token), [
        'full_name' => 'Agnes Kimaro',
        'phone_number' => '0754000111',
        'document' => fakeIdPdf(),
    ])->assertSessionHasNoErrors();

    $document = $this->participant->fresh()->identityDocument;

    expect($document->mime_type)->toBe('application/pdf');
    Storage::disk('identity_documents')->assertMissing($oldPath);
    Storage::disk('identity_documents')->assertExists($document->storage_path);
    expect(Storage::disk('identity_documents')->allFiles())->toHaveCount(1);
});

test('unknown, revoked and expired edit links are rejected', function (string $case) {
    $tokens = app(EditTokens::class);

    $token = match ($case) {
        'unknown' => str_repeat('x', 64),
        'malformed' => 'not-a-valid-token',
        'revoked' => tap($tokens->issue($this->participant), fn () => $tokens->revokeAll($this->participant)),
        'expired' => tap($tokens->issue($this->participant), fn () => $this->travel(config('uwaka.edit_link_lifetime_days') + 1)->days()),
    };

    withParticipantAccess();

    $this->get(route('participant.edit', $token))->assertNotFound();
    $this->put(route('participant.update', $token), ['full_name' => 'X Y Z', 'phone_number' => '0754000111'])->assertNotFound();

    expect($this->participant->fresh()->full_name)->toBe('Agnes Kimaro');
})->with(['unknown', 'malformed', 'revoked', 'expired']);

test('issuing a new edit link revokes the previous one', function () {
    withParticipantAccess();

    $newToken = app(EditTokens::class)->issue($this->participant);

    $this->get(route('participant.edit', $this->token))->assertNotFound();
    $this->get(route('participant.edit', $newToken))->assertOk();
});

test('participants cannot edit when administrators disable editing', function () {
    withParticipantAccess();
    app(Settings::class)->set('participant_editing_enabled', '0');

    $this->get(route('participant.edit', $this->token))->assertOk()->assertSee('Uhariri Umesitishwa');

    $this->put(route('participant.update', $this->token), [
        'full_name' => 'Changed Name',
        'phone_number' => '0754000111',
    ])->assertForbidden();

    expect($this->participant->fresh()->full_name)->toBe('Agnes Kimaro');
});

test('existing participants can still edit when registration is closed', function () {
    withParticipantAccess();
    app(Settings::class)->set('registration_open', '0');

    $this->get(route('participant.edit', $this->token))->assertOk()->assertSee('Hariri Taarifa');
});
