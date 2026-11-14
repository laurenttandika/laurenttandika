<?php

namespace App\Support;

final readonly class ContributionTotals
{
    public function __construct(
        public int $participants,
        public int $requiredTotal,
        public int $receivedTotal,
        public int $outstandingTotal,
        public int $creditTotal,
        public int $completedCount,
        public int $partialCount,
        public int $unpaidCount,
    ) {}

    /**
     * Percentage of the required total that has been received (0-100).
     */
    public function progressPercentage(): int
    {
        if ($this->requiredTotal === 0) {
            return 0;
        }

        return (int) min(100, floor(($this->receivedTotal - $this->creditTotal) / $this->requiredTotal * 100));
    }
}
