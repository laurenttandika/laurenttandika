<?php

use App\Enums\ContributionStatus;
use App\Support\ContributionSummary;
use App\Support\SpreadsheetSafe;

test('statuses follow the agreed thresholds', function (int $required, int $paid, ContributionStatus $status) {
    expect(ContributionStatus::fromAmounts($required, $paid))->toBe($status);
})->with([
    [40000, 0, ContributionStatus::Unpaid],
    [40000, 1, ContributionStatus::Partial],
    [40000, 39999, ContributionStatus::Partial],
    [40000, 40000, ContributionStatus::Completed],
    [40000, 45000, ContributionStatus::Completed],
    [0, 0, ContributionStatus::Completed],
]);

test('overpayments are reported as credit, never a negative balance', function () {
    $summary = new ContributionSummary(40000, 52000);

    expect($summary->balance())->toBe(0)
        ->and($summary->credit())->toBe(12000);
});

test('voluntary contributions have no balance or status', function () {
    $summary = new ContributionSummary(null, 25000);

    expect($summary->status())->toBeNull()
        ->and($summary->balance())->toBe(0)
        ->and($summary->credit())->toBe(0);
});

test('spreadsheet formulas in user text are neutralised', function () {
    expect(SpreadsheetSafe::text('=SUM(A1)'))->toBe("'=SUM(A1)")
        ->and(SpreadsheetSafe::text('@cmd'))->toBe("'@cmd")
        ->and(SpreadsheetSafe::text('Maria'))->toBe('Maria');
});
