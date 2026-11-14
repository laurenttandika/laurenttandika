<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Event;

class EventPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->is_active;
    }

    public function view(Admin $admin, Event $event): bool
    {
        return $admin->is_active;
    }

    /**
     * Creating events and changing their settings is for super administrators.
     */
    public function create(Admin $admin): bool
    {
        return $admin->is_active && $admin->isSuperAdmin();
    }

    public function update(Admin $admin, Event $event): bool
    {
        return $this->create($admin);
    }

    public function addParticipant(Admin $admin, Event $event): bool
    {
        return $admin->is_active;
    }

    public function manageExpenses(Admin $admin, Event $event): bool
    {
        return $admin->is_active;
    }

    public function export(Admin $admin, Event $event): bool
    {
        return $admin->is_active;
    }
}
