<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Participant;
use App\Support\ContributionSummary;
use App\Support\ContributionTotals;
use Illuminate\Database\Eloquent\Builder;

class ContributionStatistics
{
    /**
     * Aggregate contribution figures for an event's approved participants,
     * optionally restricted to a subset of them.
     *
     * @param  Builder<Participant>|null  $participants
     */
    public function totals(Event $event, ?Builder $participants = null): ContributionTotals
    {
        $participants ??= $event->approvedParticipants()->getQuery();

        $rows = $participants->clone()
            ->select(['participants.id', 'participants.expected_amount'])
            ->withPaidAmount()
            ->toBase()
            ->get();

        $count = $expected = $received = $outstanding = $credit = $completed = $partial = $unpaid = $overdue = 0;
        $pastDeadline = $event->isPastContributionDeadline();

        foreach ($rows as $row) {
            $summary = new ContributionSummary(
                $row->expected_amount === null ? null : (int) $row->expected_amount,
                (int) $row->paid_amount,
                $pastDeadline,
            );

            $count++;
            $expected += $summary->expectedAmount ?? 0;
            $received += $summary->paidAmount;
            $outstanding += $summary->balance();
            $credit += $summary->credit();

            match ($summary->status()?->value) {
                'amekamilisha' => $completed++,
                'sehemu' => $partial++,
                'bado' => $unpaid++,
                'amechelewa' => $overdue++,
                default => null,
            };
        }

        return new ContributionTotals(
            participants: $count,
            expectedTotal: $expected,
            receivedTotal: $received,
            outstandingTotal: $outstanding,
            creditTotal: $credit,
            completedCount: $completed,
            partialCount: $partial,
            unpaidCount: $unpaid,
            overdueCount: $overdue,
            expensesTotal: (int) $event->expenses()->valid()->sum('amount'),
            targetAmount: $event->target_amount,
        );
    }
}
