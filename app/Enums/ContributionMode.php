<?php

namespace App\Enums;

enum ContributionMode: string
{
    case Fixed = 'fixed';
    case Pledge = 'pledge';
    case Voluntary = 'voluntary';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Kiasi Maalum',
            self::Pledge => 'Ahadi',
            self::Voluntary => 'Hiari',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Fixed => 'Kila mshiriki anachangia kiasi kilekile.',
            self::Pledge => 'Kila mtu anaahidi kiasi chake, analipa kidogo kidogo.',
            self::Voluntary => 'Mchango wowote, bila kiasi maalum.',
        };
    }

    /**
     * Whether each participant has an amount they are expected to pay.
     */
    public function hasObligation(): bool
    {
        return $this !== self::Voluntary;
    }

    public function expectedLabel(): string
    {
        return $this === self::Pledge ? 'Ahadi' : 'Kinachotakiwa';
    }
}
