<?php

namespace App\Services;

use App\Models\User;

class MessageAccess
{
    public function recipients(User $viewer)
    {
        return User::query()->where('id', '!=', $viewer->id)->where(function ($q) use ($viewer) {
            if ($viewer->isStudent()) {
                $q->whereIn('role_id', [1,5]);
                if ($viewer->assigned_pic_id) $q->orWhere('id', $viewer->assigned_pic_id);
            } elseif (!$viewer->isAdmin() && !$viewer->isAdministrationOfficer()) {
                $q->where('role_id', '!=', 4)->orWhere('assigned_pic_id', $viewer->id);
            } else {
                $q->whereIn('role_id', [1,2,3,4,5,6]);
            }
        });
    }
    public function allows(User $sender, User $recipient): bool
    {
        // Require both sides of a pair to be eligible. A student cannot reply into an unrestricted staff directory.
        return $this->recipients($sender)->whereKey($recipient->id)->exists();
    }
}
