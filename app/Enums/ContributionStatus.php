<?php

namespace App\Enums;

enum ContributionStatus: string
{
    case Unpaid = 'bado';
    case Partial = 'sehemu';
    case Completed = 'amekamilisha';

    /**
     * Derive the status from the obligation and the sum of valid payments.
     */
    public static function fromAmounts(int $requiredAmount, int $paidAmount): self
    {
        if ($paidAmount >= $requiredAmount) {
            return self::Completed;
        }

        return $paidAmount > 0 ? self::Partial : self::Unpaid;
    }

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Bado',
            self::Partial => 'Sehemu',
            self::Completed => 'Amekamilisha',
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
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Unpaid => 'circle',
            self::Partial => 'circle-dot',
            self::Completed => 'circle-check',
        };
    }
}
