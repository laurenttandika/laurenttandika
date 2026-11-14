<?php

namespace App\Support;

use App\Enums\ContributionStatus;

/**
 * Derived contribution figures for one participant. The expected amount is
 * null for voluntary contributions, which have no balance or status.
 */
final readonly class ContributionSummary
{
    public function __construct(
        public ?int $expectedAmount,
        public int $paidAmount,
        public bool $pastDeadline = false,
    ) {}

    public function hasObligation(): bool
    {
        return $this->expectedAmount !== null;
    }

    public function balance(): int
    {
        return $this->hasObligation() ? max(0, $this->expectedAmount - $this->paidAmount) : 0;
    }

    public function credit(): int
    {
        return $this->hasObligation() ? max(0, $this->paidAmount - $this->expectedAmount) : 0;
    }

    public function status(): ?ContributionStatus
    {
        return $this->hasObligation()
            ? ContributionStatus::fromAmounts($this->expectedAmount, $this->paidAmount, $this->pastDeadline)
            : null;
    }
}
