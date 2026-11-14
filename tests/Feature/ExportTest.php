<?php

use App\Models\Event;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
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
