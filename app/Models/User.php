<?php

namespace App\Models;

use App\Support\Access;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'photo_path',
        'is_active',
        'has_login',
        'username',
        'email',
        'google_id',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'has_login' => 'boolean',
        ];
    }

    public function driverProfile(): HasOne
    {
        return $this->hasOne(UserDriverProfile::class);
    }

    public function labourProfile(): HasOne
    {
        return $this->hasOne(UserLabourProfile::class);
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function allows(string $ability): bool
    {
        return Access::allows($this->role, $ability);
    }

    public function allowsAny(array $abilities): bool
    {
        return Access::any($this->role, $abilities);
    }
}
