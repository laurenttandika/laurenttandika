<?php

use App\Models\Participant;
use App\Models\Payment;

beforeEach(function () {
    $participant = Participant::factory()->create(['full_name' => '=HYPERLINK("http://evil.test")', 'phone_number' => '+255712000111']);
    Payment::factory()->for($participant)->create(['amount' => 15000]);
});

test('administrators can download each report', function (string $route, string $extension) {
    actingAsAdmin();

    $response = $this->get(route($route));

    $response->assertOk()->assertDownload();
    expect($response->headers->get('Content-Disposition'))->toContain('.'.$extension)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'excel' => ['admin.exports.excel', 'xlsx'],
    'csv' => ['admin.exports.csv', 'csv'],
    'pdf' => ['admin.exports.pdf', 'pdf'],
    'payment history' => ['admin.exports.payments', 'xlsx'],
]);

test('exports are logged', function () {
    actingAsAdmin();

    $this->get(route('admin.exports.pdf'))->assertOk();

    $this->assertDatabaseHas('activity_logs', ['action' => 'export.pdf']);
});

test('the CSV export is UTF-8 and neutralises formulas', function () {
    actingAsAdmin();

    $response = $this->get(route('admin.exports.csv'))->assertOk();
    $content = file_get_contents($response->baseResponse->getFile()->getPathname());

    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Namba ya Usajili')
        ->toContain("'=HYPERLINK")
        ->toContain('0712 000 111')
        ->not->toContain('identity');
});
