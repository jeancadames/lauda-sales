<?php

namespace App\Policies;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->tenant_id;
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->tenant_id === $sale->tenant_id;
    }

    public function createDirect(User $user): bool
    {
        return $user->canSellDirectly();
    }

    public function createCounter(User $user): bool
    {
        return $user->canCreateCounterOrder();
    }

    /**
     * El clerk puede editar su propia orden pendiente.
     * Owner/admin pueden editar cualquier orden pendiente de la empresa.
     */
    public function updateCounter(User $user, Sale $sale): bool
    {
        if ($user->tenant_id !== $sale->tenant_id) {
            return false;
        }
        if ($sale->status !== SaleStatus::PendingPayment) {
            return false;
        }
        if ($user->isPrivileged()) {
            return true;
        }
        // El clerk solo edita órdenes que él mismo creó
        return $user->canCreateCounterOrder() && $sale->user_id === $user->id;
    }

    public function cancelCounter(User $user, Sale $sale): bool
    {
        // Mismas reglas que editar
        return $this->updateCounter($user, $sale);
    }

    public function cashCounter(User $user, Sale $sale): bool
    {
        if ($user->tenant_id !== $sale->tenant_id) {
            return false;
        }
        if ($sale->status !== SaleStatus::PendingPayment) {
            return false;
        }
        return $user->canCashCounterOrder();
    }

    public function viewQueue(User $user): bool
    {
        return $user->canCashCounterOrder();
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $user->tenant_id === $sale->tenant_id && $user->isPrivileged();
    }
}
