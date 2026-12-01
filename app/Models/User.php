<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CASHIER = 'cashier';
    public const ROLE_MECHANIC = 'mechanic';

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function mechanic(): HasOne
    {
        return $this->hasOne(Mechanic::class);
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isCashier(): bool { return $this->role === self::ROLE_CASHIER; }
    public function isMechanic(): bool { return $this->role === self::ROLE_MECHANIC; }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_CASHIER => 'Kasir',
            self::ROLE_MECHANIC => 'Mekanik',
            default => ucfirst($this->role),
        };
    }

    public function homeUrl(): string
    {
        return $this->isMechanic() ? route('mechanic.dashboard') : route('admin.dashboard');
    }
}