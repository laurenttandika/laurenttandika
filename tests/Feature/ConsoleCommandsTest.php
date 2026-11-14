<?php

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Participant;
use App\Services\IdentityDocuments;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('the create admin command provisions a super administrator', function () {
    $this->artisan('uwaka:create-admin', ['--name' => 'Mwenyekiti', '--email' => 'mwenyekiti@example.test'])
        ->expectsQuestion('Nenosiri (angalau herufi 10, likiwa na herufi na namba)', 'SecretPass2026')
        ->expectsQuestion('Rudia nenosiri', 'SecretPass2026')
        ->assertSuccessful();

    $admin = Admin::sole();

    expect($admin->role)->toBe(AdminRole::SuperAdmin)
        ->and(Hash::check('SecretPass2026', $admin->password))->toBeTrue();
});

test('the create admin command rejects weak passwords', function () {
    $this->artisan('uwaka:create-admin', ['--name' => 'Mwenyekiti', '--email' => 'mwenyekiti@example.test'])
        ->expectsQuestion('Nenosiri (angalau herufi 10, likiwa na herufi na namba)', 'weak')
        ->expectsQuestion('Rudia nenosiri', 'weak')
        ->assertFailed();

    expect(Admin::count())->toBe(0);
});

test('identity documents are purged per event after its retention deadline', function () {
    Storage::fake('identity_documents');
    $expired = selfRegistrationEvent(['retention_deadline' => now()->subDay()->toDateString()]);
    $current = selfRegistrationEvent(['retention_deadline' => now()->addDay()->toDateString()]);

    $expiredParticipant = Participant::factory()->forEvent($expired)->create();
    $currentParticipant = Participant::factory()->forEvent($current)->create();
    $expiredDocument = app(IdentityDocuments::class)->store($expiredParticipant, fakeIdImage());
    $currentDocument = app(IdentityDocuments::class)->store($currentParticipant, fakeIdImage());

    $this->artisan('uwaka:purge-expired-documents', ['--force' => true])->assertSuccessful();

    Storage::disk('identity_documents')->assertMissing($expiredDocument->storage_path);
    Storage::disk('identity_documents')->assertExists($currentDocument->storage_path);
    expect($expiredParticipant->fresh())->not->toBeNull()
        ->and($expiredParticipant->fresh()->identityDocument)->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['action' => 'retention.documents_purged', 'subject_id' => $expired->id]);
});
