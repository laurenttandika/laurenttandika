<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case MPesa = 'mpesa';
    case AirtelMoney = 'airtel_money';
    case MixxByYas = 'mixx_by_yas';
    case BankTransfer = 'bank_transfer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Taslimu (Cash)',
            self::MPesa => 'M-Pesa',
            self::AirtelMoney => 'Airtel Money',
            self::MixxByYas => 'Mixx by Yas',
            self::BankTransfer => 'Uhamisho wa Benki',
            self::Other => 'Njia Nyingine',
        };
    }
}
