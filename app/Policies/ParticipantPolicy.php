<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Participant;

class ParticipantPolicy
{
    public function view(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active;
    }

    public function update(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active;
    }

    public function viewDocument(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active;
    }

    /**
     * Replacing an identification document is restricted to super administrators.
     */
    public function replaceDocument(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active && $admin->isSuperAdmin();
    }

    /**
     * Payments are only recorded for confirmed (approved) event members.
     */
    public function recordPayment(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active && $participant->isApproved();
    }

    /**
     * Approving or rejecting applications to join an event.
     */
    public function review(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active;
    }

    public function regenerateEditLink(Admin $admin, Participant $participant): bool
    {
        return $admin->is_active;
    }
}
