<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    // ---- Helpers de rol ---------------------------------------------------

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPrivileged(): bool
    {
        return $this->role instanceof UserRole && $this->role->isPrivileged();
    }

    public function canSellDirectly(): bool
    {
        return $this->role instanceof UserRole && $this->role->canSellDirectly();
    }

    public function canCreateCounterOrder(): bool
    {
        return $this->role instanceof UserRole && $this->role->canCreateCounterOrder();
    }

    public function canCashCounterOrder(): bool
    {
        return $this->role instanceof UserRole && $this->role->canCashCounterOrder();
    }
}
