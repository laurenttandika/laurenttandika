<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Expense;
use App\Models\Participant;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;

/**
 * Rows shared by the Excel, CSV and PDF reports (approved participants only).
 * Never includes documents, passwords or edit links.
 */
class ContributionReport
{
    /**
     * @return Collection<int, array{reference: string, name: string, phone: string, registered_at: string, expected: ?int, paid: int, balance: int, credit: int, status: string}>
     */
    public function rows(Event $event): Collection
    {
        return $event->approvedParticipants()
            ->withPaidAmount()
            ->with('member:id,full_name,phone_number')
            ->orderByMemberName()
            ->get()
            ->map(function (Participant $participant) {
                $summary = $participant->contributionSummary();

                return [
                    'reference' => $participant->registration_reference,
                    'name' => $participant->member->full_name,
                    'phone' => PhoneNumber::display($participant->member->phone_number),
                    'registered_at' => $participant->registered_at->format('d/m/Y'),
                    'expected' => $summary->expectedAmount,
                    'paid' => $summary->paidAmount,
                    'balance' => $summary->balance(),
                    'credit' => $summary->credit(),
                    'status' => $summary->status()?->label() ?? '',
                ];
            });
    }

    /**
     * @return Collection<int, Expense>
     */
    public function expenses(Event $event): Collection
    {
        return $event->expenses()->valid()->with('recorder:id,name')->orderBy('spent_on')->orderBy('id')->get();
    }
}
