<?php

namespace App\Services;

use App\Enums\ContributionStatus;
use App\Models\Participant;
use App\Support\ContributionSummary;
use App\Support\ContributionTotals;
use Illuminate\Database\Eloquent\Builder;

class ContributionStatistics
{
    /**
     * Aggregate contribution figures for the given participant query.
     *
     * @param  Builder<Participant>|null  $query
     */
    public function totals(?Builder $query = null): ContributionTotals
    {
        $query ??= Participant::query();

        $rows = $query->clone()
            ->select('participants.id')
            ->withContributionTotals()
            ->toBase()
            ->get();

        $totals = [
            'participants' => 0,
            'required' => 0,
            'received' => 0,
            'outstanding' => 0,
            'credit' => 0,
            ContributionStatus::Completed->value => 0,
            ContributionStatus::Partial->value => 0,
            ContributionStatus::Unpaid->value => 0,
        ];

        foreach ($rows as $row) {
            $summary = new ContributionSummary((int) $row->required_amount, (int) $row->paid_amount);

            $totals['participants']++;
            $totals['required'] += $summary->requiredAmount;
            $totals['received'] += $summary->paidAmount;
            $totals['outstanding'] += $summary->balance();
            $totals['credit'] += $summary->credit();
            $totals[$summary->status()->value]++;
        }

        return new ContributionTotals(
            participants: $totals['participants'],
            requiredTotal: $totals['required'],
            receivedTotal: $totals['received'],
            outstandingTotal: $totals['outstanding'],
            creditTotal: $totals['credit'],
            completedCount: $totals[ContributionStatus::Completed->value],
            partialCount: $totals[ContributionStatus::Partial->value],
            unpaidCount: $totals[ContributionStatus::Unpaid->value],
        );
    }
}
