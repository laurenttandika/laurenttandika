<?php

namespace App\Enums;

enum ContributionStatus: string
{
    case Unpaid = 'bado';
    case Partial = 'sehemu';
    case Completed = 'amekamilisha';
    case Overdue = 'amechelewa';

    /**
     * Derive the status from the obligation and the sum of valid payments.
     * Anyone who still owes after the contribution deadline is overdue.
     */
    public static function fromAmounts(int $requiredAmount, int $paidAmount, bool $pastDeadline = false): self
    {
        if ($paidAmount >= $requiredAmount) {
            return self::Completed;
        }

        if ($pastDeadline) {
            return self::Overdue;
        }

        return $paidAmount > 0 ? self::Partial : self::Unpaid;
    }

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Bado',
            self::Partial => 'Sehemu',
            self::Completed => 'Amekamilisha',
            self::Overdue => 'Amechelewa',
        };
    }

    /**
     * Tailwind classes for the status badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Unpaid => 'bg-stone-100 text-stone-700 ring-stone-300',
            self::Partial => 'bg-amber-50 text-amber-800 ring-amber-300',
            self::Completed => 'bg-emerald-50 text-emerald-800 ring-emerald-300',
            self::Overdue => 'bg-red-50 text-red-800 ring-red-300',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Unpaid => 'circle',
            self::Partial => 'circle-dot',
            self::Completed => 'circle-check',
            self::Overdue => 'clock',
        };
    }
}
