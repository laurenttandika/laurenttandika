<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Payment;

class PaymentPolicy
{
    public function reverse(Admin $admin, Payment $payment): bool
    {
        return $admin->is_active && ! $payment->isReversed();
    }

    public function correct(Admin $admin, Payment $payment): bool
    {
        return $this->reverse($admin, $payment);
    }
}
