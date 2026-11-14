<?php

namespace App\Enums;

enum AdminRole: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Msimamizi Mkuu',
            self::Admin => 'Msimamizi',
        };
    }
}
