<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'organiser']);
    }

    public function view(User $user, Event $event): bool
    {
        return $user->hasRole('admin') || $this->owns($user, $event);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('organiser');
    }

    public function update(User $user, Event $event): bool
    {
        return $user->hasRole('admin') || ($this->owns($user, $event) && $event->status !== 'cancelled');
    }

    /** Events with registrations are protected. Only an admin can remove a cancelled one. */
    public function delete(User $user, Event $event): bool
    {
        if ($event->status === 'cancelled') {
            return $user->hasRole('admin');
        }

        return ($user->hasRole('admin') || $this->owns($user, $event)) && ! $event->attendee()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    private function owns(User $user, Event $event): bool
    {
        return (int) $event->user_id === (int) $user->id;
    }
}
