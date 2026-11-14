<?php

use App\Enums\MembershipStatus;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    Storage::fake('identity_documents');
    $this->event = selfRegistrationEvent(['name' => 'Safari ya Morogoro']);
});

function participantsCsv(string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent('washiriki.csv', $contents);
}

test('administrators can import participants who are approved straight away', function () {
    $admin = actingAsAdmin();

    $this->get(route('admin.events.participants.import', $this->event))->assertOk()->assertSee('Pakia');

    $this->post(route('admin.events.participants.import.store', $this->event), [
        'file' => participantsCsv("Jina,Simu\nMaria Mushi,0712345678\nYohana Paulo,+255 654 111 222\n"),
    ])->assertRedirect(route('admin.events.participants.import', $this->event))->assertSessionHas('success');

    expect(Member::count())->toBe(2)
        ->and(Participant::where('status', MembershipStatus::Approved)->count())->toBe(2)
        ->and(Participant::first()->registered_by)->toBe($admin->id)
        ->and(Participant::first()->expected_amount)->toBe(40000);

    $maria = Member::where('phone_number', '+255712345678')->sole();
    expect(Hash::check('12345678', $maria->password))->toBeTrue()
        ->and($maria->uses_default_password)->toBeTrue();

    $this->assertDatabaseHas('activity_logs', ['action' => 'participants.imported']);
});

test('imported participants do not need to apply again', function () {
    actingAsAdmin();
    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv("Jina,Simu\nMaria Mushi,0712345678\n")]);
    $this->post(route('admin.logout'));

    $this->post(route('member.login.store'), ['phone_number' => '0712345678', 'password' => '12345678', 'tukio' => $this->event->slug])
        ->assertRedirect(route('member.events.show', $this->event));

    $this->get(route('member.events.show', $this->event))->assertOk()->assertSee('Ameidhinishwa')->assertDontSee('Inasubiri Idhini');
    $this->get(route('events.join', $this->event))->assertRedirect(route('member.events.show', $this->event));
});

test('existing accounts are matched by phone number and keep their password', function () {
    actingAsAdmin();
    $member = Member::factory()->activated('Mwanga2026')->create(['full_name' => 'Maria G. Mushi', 'phone_number' => '+255712345678']);

    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv("Jina,Simu\nMaria Mushi,712345678\n")]);

    expect(Member::count())->toBe(1)
        ->and($member->fresh()->full_name)->toBe('Maria G. Mushi')
        ->and(Hash::check('Mwanga2026', $member->fresh()->password))->toBeTrue()
        ->and(Participant::sole()->member_id)->toBe($member->id);
});

test('imports never create duplicate accounts or memberships', function () {
    actingAsAdmin();
    $file = "Jina,Simu\nMaria Mushi,0712345678\nMaria Mushi,+255712345678\n";

    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv($file)]);
    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv($file)]);

    expect(Member::count())->toBe(1)->and(Participant::count())->toBe(1);
});

test('importing someone with a pending application approves it', function () {
    actingAsAdmin();
    $pending = Participant::factory()->forEvent($this->event)->pending()->create();

    $this->post(route('admin.events.participants.import.store', $this->event), [
        'file' => participantsCsv("Jina,Simu\n{$pending->member->full_name},{$pending->member->phone_number}\n"),
    ]);

    expect(Participant::count())->toBe(1)->and($pending->fresh()->status)->toBe(MembershipStatus::Approved);
});

test('rows with invalid phone numbers are skipped and reported', function () {
    actingAsAdmin();

    $this->post(route('admin.events.participants.import.store', $this->event), [
        'file' => participantsCsv("Jina,Simu\nMaria Mushi,12345\nYohana Paulo,0654111222\n"),
    ])->assertSessionHas('skippedRows', [2 => 'namba ya simu si sahihi']);

    expect(Participant::count())->toBe(1);
});

test('the file needs Jina and Simu headings', function () {
    actingAsAdmin();

    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv("A,B\nMaria,0712345678\n")])
        ->assertSessionHasErrors('file');
    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => UploadedFile::fake()->create('orodha.pdf', 10)])
        ->assertSessionHasErrors('file');

    expect(Participant::count())->toBe(0);
});

test('pledge amounts can be imported from Excel files', function () {
    actingAsAdmin();
    $event = Event::factory()->pledge()->create();

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray([['Jina Kamili', 'Namba ya Simu', 'Ahadi'], ['Maria Mushi', 712345678, 75000]]);
    $path = tempnam(sys_get_temp_dir(), 'uwaka').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    $this->post(route('admin.events.participants.import.store', $event), ['file' => new UploadedFile($path, 'washiriki.xlsx', null, null, true)])
        ->assertSessionHasNoErrors();

    expect(Participant::sole())->expected_amount->toBe(75000)->status->toBe(MembershipStatus::Approved);

    @unlink($path);
});

test('imported participants are asked to upload a missing required document', function () {
    actingAsAdmin();
    $this->post(route('admin.events.participants.import.store', $this->event), ['file' => participantsCsv("Jina,Simu\nMaria Mushi,0712345678\n")]);
    $participant = Participant::sole();
    $this->post(route('admin.logout'));
    actingAsMember($participant->member);

    $this->get(route('member.dashboard'))->assertSee('Pakia nyaraka zinazohitajika');
    $this->get(route('member.events.show', $this->event))->assertOk()->assertSee('Pakia nyaraka zinazohitajika')->assertSee('name="document"', false);

    $this->put(route('member.events.update', $this->event), ['public_display_consent' => '0', 'document' => fakeIdImage()])
        ->assertRedirect(route('member.events.show', $this->event));

    expect($participant->fresh())
        ->status->toBe(MembershipStatus::Approved)
        ->hasAllRequiredDocuments()->toBeTrue();
    $this->get(route('member.events.show', $this->event))->assertDontSee('Pakia nyaraka zinazohitajika');
});

test('a missing document never removes an approved membership', function () {
    actingAsAdmin();
    $participant = Participant::factory()->forEvent($this->event)->named('Bila Kitambulisho')->create();

    expect($participant->hasAllRequiredDocuments())->toBeFalse()->and($participant->isApproved())->toBeTrue();

    $this->get(route('admin.events.participants.index', $this->event))->assertSee('Bila Kitambulisho')->assertSee('Hazijakamilika');
});
