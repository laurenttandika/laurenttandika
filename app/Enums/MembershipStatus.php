<?php

namespace App\Enums;

/**
 * Status of a member's place in an event. Self-registrations start as
 * pending; only approved participants count as confirmed event members.
 */
enum MembershipStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Inasubiri Idhini',
            self::Approved => 'Ameidhinishwa',
            self::Rejected => 'Imekataliwa',
        };
    }

    /**
     * Tailwind classes for the status badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-300',
            self::Approved => 'bg-emerald-50 text-emerald-800 ring-emerald-300',
            self::Rejected => 'bg-red-50 text-red-800 ring-red-300',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Approved => 'circle-check',
            self::Rejected => 'circle-x',
        };
    }
}
