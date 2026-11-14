<?php

use App\Enums\DocumentType;
use App\Models\Participant;
use App\Services\IdentityDocuments;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('identity_documents');
    $this->event = selfRegistrationEvent();
    $this->participant = Participant::factory()->forEvent($this->event)->create();
    app(IdentityDocuments::class)->store($this->participant, fakeIdImage());
});

test('guests cannot view identification documents', function () {
    $this->get(route('admin.participants.document', $this->participant))->assertRedirect(route('admin.login'));
});

test('members cannot use the administrator document route, even for their own ID', function () {
    actingAsMember($this->participant->member);

    $this->get(route('admin.participants.document', $this->participant))->assertRedirect(route('admin.login'));
});

test('administrators can preview documents with no-cache headers', function () {
    actingAsAdmin();

    $response = $this->get(route('admin.participants.document', $this->participant));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($response->headers->get('Content-Disposition'))->toContain($this->participant->registration_reference);
});

test('viewing a document is recorded in the activity log', function () {
    actingAsAdmin();

    $this->get(route('admin.participants.document', $this->participant))->assertOk();

    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.document_viewed', 'subject_id' => $this->participant->id]);
});

test('documents are stored outside the public web root', function () {
    $path = $this->participant->identityDocument->storage_path;

    expect(config('filesystems.disks.identity_documents.root'))->toStartWith(storage_path('app/private'))
        ->and($path)->not->toContain('/');

    $this->get('/storage/'.$path)->assertNotFound();
});

test('a missing participant document returns not found', function () {
    actingAsAdmin();
    $other = Participant::factory()->forEvent($this->event)->create();

    $this->get(route('admin.participants.document', $other))->assertNotFound();
});

test('regular administrators cannot replace documents', function () {
    actingAsAdmin();
    $originalPath = $this->participant->identityDocument->storage_path;

    $this->put(route('admin.participants.update', $this->participant), [
        'full_name' => $this->participant->member->full_name,
        'phone_number' => $this->participant->member->phone_number,
        'expected_amount' => 40000,
        'document' => fakeIdPdf(),
    ])->assertForbidden();

    expect($this->participant->fresh()->identityDocument->storage_path)->toBe($originalPath);
});

test('super administrators can replace documents', function () {
    actingAsSuperAdmin();
    $originalPath = $this->participant->identityDocument->storage_path;

    $this->put(route('admin.participants.update', $this->participant), [
        'full_name' => $this->participant->member->full_name,
        'phone_number' => $this->participant->member->phone_number,
        'expected_amount' => 40000,
        'document' => fakeIdPdf(),
    ])->assertRedirect(route('admin.participants.show', $this->participant));

    Storage::disk('identity_documents')->assertMissing($originalPath);
    expect($this->participant->fresh()->identityDocument->mime_type)->toBe('application/pdf');
    $this->assertDatabaseHas('activity_logs', ['action' => 'participant.document_replaced']);
});

test('members cannot view or download documents, even their own', function () {
    actingAsMember($this->participant->member);

    $this->get(route('member.events.show', $this->event))
        ->assertOk()
        ->assertDontSee($this->participant->identityDocument->storage_path)
        ->assertDontSee(route('admin.participants.document', $this->participant), false);
});

test('the shared default password is not enough to replace an uploaded document', function () {
    $member = $this->participant->member;
    $originalPath = $this->participant->identityDocument->storage_path;

    $this->post(route('member.login.store'), ['phone_number' => $member->phone_number, 'password' => '12345678'])->assertRedirect();
    $this->assertAuthenticatedAs($member, 'member');

    $this->get(route('member.events.show', $this->event))->assertSee('kwa msaada wa msimamizi');
    $this->put(route('member.events.update', $this->event), ['public_display_consent' => '0', 'document' => fakeIdPdf()])
        ->assertSessionHasErrors('document');

    expect($this->participant->fresh()->identityDocument->storage_path)->toBe($originalPath);
});

test('changing away from the default password does not unlock document replacement', function () {
    $member = $this->participant->member;
    $originalPath = $this->participant->identityDocument->storage_path;
    actingAsMember($member);

    $this->put(route('member.password.update'), ['current_password' => '12345678', 'password' => 'Mvamizi', 'password_confirmation' => 'Mvamizi']);
    $this->put(route('member.events.update', $this->event), ['public_display_consent' => '0', 'document' => fakeIdPdf()])
        ->assertSessionHasErrors('document');

    expect($this->participant->fresh()->identityDocument->storage_path)->toBe($originalPath);
});

test('verified members can replace their own document', function () {
    $member = $this->participant->member;
    $member->forceFill(['password' => 'Binafsi2026', 'uses_default_password' => false, 'verified_at' => now()])->save();
    actingAsMember($member->fresh());

    $this->put(route('member.events.update', $this->event), ['public_display_consent' => '0', 'document' => fakeIdPdf()])
        ->assertSessionHasNoErrors();

    expect($this->participant->fresh()->identityDocument->mime_type)->toBe('application/pdf');
});

test('the default password is not enough to change the account phone number', function () {
    $member = $this->participant->member;
    $phone = $member->phone_number;
    actingAsMember($member);

    $this->get(route('member.profile.edit'))->assertSee('kwa msaada wa msimamizi');
    $this->put(route('member.profile.update'), ['full_name' => 'Jina Jipya', 'phone_number' => '0699000111'])->assertRedirect();

    expect($member->fresh())->phone_number->toBe($phone)->full_name->toBe('Jina Jipya');
});

test('other documents are opened through the authorised document route', function () {
    actingAsAdmin();
    app(IdentityDocuments::class)->store($this->participant, fakeIdPdf('barua.pdf'), DocumentType::Other);

    $this->get(route('admin.participants.document', [$this->participant, 'aina' => 'other']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('admin.participants.document', [$this->participant, 'aina' => 'kitu']))->assertNotFound();
});
