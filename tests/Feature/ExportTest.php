<?php

use App\Enums\DocumentType;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\IdentityDocuments;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->event = Event::factory()->fixed()->create();
    $participant = Participant::factory()->forEvent($this->event)
        ->for(Member::factory()->state(['full_name' => '=HYPERLINK("http://evil.test")', 'phone_number' => '+255712000111']))
        ->create();
    Payment::factory()->for($participant)->create(['amount' => 15000]);
    Expense::factory()->for($this->event)->create(['amount' => 5000]);
});

test('administrators can download each report for an event', function (string $route, string $extension) {
    actingAsAdmin();

    $response = $this->get(route($route, $this->event));

    $response->assertOk()->assertDownload();
    expect($response->headers->get('Content-Disposition'))->toContain($this->event->slug)->toContain('.'.$extension)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'excel' => ['admin.events.exports.excel', 'xlsx'],
    'csv' => ['admin.events.exports.csv', 'csv'],
    'pdf' => ['admin.events.exports.pdf', 'pdf'],
    'payment history' => ['admin.events.exports.payments', 'xlsx'],
]);

test('exports are logged', function () {
    actingAsAdmin();

    $this->get(route('admin.events.exports.pdf', $this->event))->assertOk();

    $this->assertDatabaseHas('activity_logs', ['action' => 'export.pdf', 'subject_id' => $this->event->id]);
});

test('the CSV export is UTF-8, neutralises formulas and only covers the event', function () {
    actingAsAdmin();
    Participant::factory()->named('Mtu wa Tukio Jingine')->create();

    $response = $this->get(route('admin.events.exports.csv', $this->event))->assertOk();
    $content = file_get_contents($response->baseResponse->getFile()->getPathname());

    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Namba ya Usajili')
        ->toContain("'=HYPERLINK")
        ->toContain('0712 000 111')
        ->not->toContain('Mtu wa Tukio Jingine');
});

test('the Excel export includes summary, participants and expenses sheets', function () {
    actingAsAdmin();

    $response = $this->get(route('admin.events.exports.excel', $this->event))->assertOk();
    $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());

    expect($spreadsheet->getSheetNames())->toBe(['Muhtasari', 'Washiriki', 'Matumizi']);
});

test('Excel embeds uploaded images beside the correct participant', function (bool $voluntary) {
    Storage::fake('identity_documents');
    actingAsAdmin();
    $event = $voluntary ? Event::factory()->voluntary()->create() : $this->event;
    $participant = Participant::factory()->forEvent($event)->named('A Image Member')->create();
    $documents = app(IdentityDocuments::class);
    $documents->store($participant, fakeIdImage(), DocumentType::Id);
    $documents->store($participant, fakeIdImage('nyaraka.png'), DocumentType::Other);
    $pdfParticipant = Participant::factory()->forEvent($event)->named('B PDF Member')->create();
    $documents->store($pdfParticipant, fakeIdPdf());
    $missing = Participant::factory()->forEvent($event)->named('C Missing Image')->create();
    $document = $documents->store($missing, fakeIdImage());
    Storage::disk($document->storage_disk)->delete($document->storage_path);
    $outsideEvent = Participant::factory()->create();
    $documents->store($outsideEvent, fakeIdImage());

    $response = $this->get(route('admin.events.exports.excel', $event))->assertOk();
    $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $spreadsheet->getSheetByName('Washiriki');
    $column = $voluntary ? 'F' : 'J';
    $otherColumn = $voluntary ? 'G' : 'K';
    $drawings = $sheet->getDrawingCollection();

    expect($sheet->getCell($column.'1')->getValue())->toBe('Kitambulisho')
        ->and($sheet->getCell($otherColumn.'1')->getValue())->toBe('Nyaraka')
        ->and($sheet->getCell('A2')->getValue())->toBe($participant->registration_reference)
        ->and($drawings)->toHaveCount(2)
        ->and($drawings[0]->getCoordinates())->toBe($column.'2')
        ->and($drawings[1]->getCoordinates())->toBe($otherColumn.'2')
        ->and($drawings[0]->getWidth())->toBeLessThanOrEqual(140)
        ->and($drawings[0]->getHeight())->toBeLessThanOrEqual(100)
        ->and($sheet->getRowDimension(2)->getRowHeight())->toBe(84.0)
        ->and($sheet->getColumnDimension($column)->getWidth())->toBe(22.0);

    $csv = $this->get(route('admin.events.exports.csv', $event))->assertOk();
    expect(file_get_contents($csv->baseResponse->getFile()->getPathname()))
        ->not->toContain('Kitambulisho')->not->toContain('Nyaraka')->not->toContain($document->storage_path);
    $spreadsheet->disconnectWorksheets();
})->with([false, true]);
