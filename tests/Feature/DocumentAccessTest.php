<?php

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
