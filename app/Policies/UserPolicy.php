<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPrivileged();
    }

    public function view(User $user, User $target): bool
    {
        return $user->tenant_id === $target->tenant_id && $user->isPrivileged();
    }

    public function create(User $user): bool
    {
        return $user->isPrivileged();
    }

    public function update(User $user, User $target): bool
    {
        if ($user->tenant_id !== $target->tenant_id) {
            return false;
        }

        // Nadie puede editar al owner excepto el owner mismo.
        if ($target->isOwner() && ! $user->isOwner()) {
            return false;
        }

        return $user->isPrivileged();
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->tenant_id !== $target->tenant_id) {
            return false;
        }

        // El owner es indestructible. Un usuario no puede borrarse a sí mismo.
        if ($target->isOwner() || $user->id === $target->id) {
            return false;
        }

        return $user->isPrivileged();
    }
}
