<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Expense;
use App\Support\ContributionTotals;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ParticipantsExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  Collection<int, Expense>  $expenses
     */
    public function __construct(
        private Event $event,
        private Collection $rows,
        private ContributionTotals $totals,
        private Collection $expenses,
    ) {}

    /**
     * A single-sheet variant for CSV downloads.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public static function csv(Event $event, Collection $rows): ParticipantsSheet
    {
        return new ParticipantsSheet($event, $rows, forCsv: true);
    }

    /**
     * @return array<int, SummarySheet|ParticipantsSheet|ExpensesSheet>
     */
    public function sheets(): array
    {
        return [
            new SummarySheet($this->event, $this->totals),
            new ParticipantsSheet($this->event, $this->rows),
            new ExpensesSheet($this->expenses),
        ];
    }
}
