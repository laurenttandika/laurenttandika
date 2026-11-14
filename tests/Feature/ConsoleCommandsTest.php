<?php

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Participant;
use App\Services\IdentityDocuments;
use App\Services\Settings;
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

test('the participant password command stores a hash', function () {
    $this->artisan('uwaka:participant-password')
        ->expectsQuestion('Nenosiri jipya la washiriki (angalau herufi 8)', 'Morogoro2026')
        ->expectsQuestion('Rudia nenosiri', 'Morogoro2026')
        ->assertSuccessful();

    expect(app(Settings::class)->checkParticipantPassword('Morogoro2026'))->toBeTrue();
});

test('identity documents are purged only after the retention deadline', function () {
    Storage::fake('identity_documents');
    $participant = Participant::factory()->create();
    $document = app(IdentityDocuments::class)->store($participant, fakeIdImage());
    app(Settings::class)->set('retention_deadline', now()->addDay()->toDateString());

    $this->artisan('uwaka:purge-expired-documents', ['--force' => true])->assertSuccessful();
    Storage::disk('identity_documents')->assertExists($document->storage_path);

    app(Settings::class)->set('retention_deadline', now()->subDay()->toDateString());

    $this->artisan('uwaka:purge-expired-documents', ['--force' => true])->assertSuccessful();

    Storage::disk('identity_documents')->assertMissing($document->storage_path);
    expect($participant->fresh()->identityDocument)->toBeNull()
        ->and($participant->fresh())->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['action' => 'retention.documents_purged']);
});
