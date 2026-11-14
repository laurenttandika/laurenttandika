<?php

namespace App\Exports;

use App\Models\Participant;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;

/**
 * Builds participant contribution rows shared by the Excel, CSV and PDF
 * reports. Rows never contain identification documents or edit links.
 */
class ContributionReport
{
    /**
     * @return Collection<int, array{reference: string, name: string, phone: string, registered_at: string, required: int, paid: int, balance: int, credit: int, status: string}>
     */
    public function rows(): Collection
    {
        return Participant::query()
            ->select(['participants.id', 'registration_reference', 'full_name', 'phone_number', 'registered_at'])
            ->withContributionTotals()
            ->orderBy('full_name')
            ->get()
            ->map(function (Participant $participant) {
                $summary = $participant->contributionSummary();

                return [
                    'reference' => $participant->registration_reference,
                    'name' => $participant->full_name,
                    'phone' => PhoneNumber::display($participant->phone_number),
                    'registered_at' => $participant->registered_at->format('d/m/Y H:i'),
                    'required' => $summary->requiredAmount,
                    'paid' => $summary->paidAmount,
                    'balance' => $summary->balance(),
                    'credit' => $summary->credit(),
                    'status' => $summary->status()->label(),
                ];
            });
    }
}
