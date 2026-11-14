<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Member;

class MemberPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function view(Admin $admin, Member $member): bool
    {
        return $admin->is_active;
    }

    public function update(Admin $admin, Member $member): bool
    {
        return $admin->is_active;
    }
}
