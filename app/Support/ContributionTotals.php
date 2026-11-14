<?php

namespace App\Support;

final readonly class ContributionTotals
{
    public function __construct(
        public int $participants,
        public int $expectedTotal,
        public int $receivedTotal,
        public int $outstandingTotal,
        public int $creditTotal,
        public int $completedCount,
        public int $partialCount,
        public int $unpaidCount,
        public int $overdueCount = 0,
        public int $expensesTotal = 0,
        public ?int $targetAmount = null,
    ) {}

    /**
     * Money left after matumizi (may be negative when overspent).
     */
    public function remaining(): int
    {
        return $this->receivedTotal - $this->expensesTotal;
    }

    /**
     * Progress towards the event target, or towards the sum of expected
     * amounts when there is no target. Null when neither exists.
     */
    public function progressPercentage(): ?int
    {
        if ($this->targetAmount) {
            return (int) min(100, floor($this->receivedTotal / $this->targetAmount * 100));
        }

        if ($this->expectedTotal === 0) {
            return null;
        }

        return (int) min(100, floor(($this->receivedTotal - $this->creditTotal) / $this->expectedTotal * 100));
    }

    public function progressGoal(): int
    {
        return $this->targetAmount ?: $this->expectedTotal;
    }
}
