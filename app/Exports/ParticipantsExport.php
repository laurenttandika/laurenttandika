<?php

namespace App\Exports;

use App\Support\ContributionTotals;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ParticipantsExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private Collection $rows, private ContributionTotals $totals) {}

    /**
     * A single-sheet variant for CSV downloads.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public static function csv(Collection $rows): ParticipantsSheet
    {
        return new ParticipantsSheet($rows, forCsv: true);
    }

    /**
     * @return array<int, ParticipantsSheet|SummarySheet>
     */
    public function sheets(): array
    {
        return [
            new SummarySheet($this->totals),
            new ParticipantsSheet($this->rows),
        ];
    }
}
