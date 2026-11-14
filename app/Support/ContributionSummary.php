<?php

namespace App\Support;

use App\Enums\ContributionStatus;

/**
 * Derived contribution figures for a single participant.
 */
final readonly class ContributionSummary
{
    public function __construct(
        public int $requiredAmount,
        public int $paidAmount,
    ) {}

    public function balance(): int
    {
        return max(0, $this->requiredAmount - $this->paidAmount);
    }

    public function credit(): int
    {
        return max(0, $this->paidAmount - $this->requiredAmount);
    }

    public function status(): ContributionStatus
    {
        return ContributionStatus::fromAmounts($this->requiredAmount, $this->paidAmount);
    }
}
