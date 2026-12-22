<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'foto'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Pencatatan riwayat otomatis
    protected static function booted(): void
    {
        static::created(function (User $u) {
            if ($u->role === 'admin') {
                ActivityLog::catat('akun', 'Akun admin ' . $u->name . ' ditambahkan.');
            }
        });

        static::updated(function (User $u) {
            if ($u->wasChanged('is_active')) {
                $ket = 'Akun ' . $u->name . ($u->is_active ? ' diaktifkan.' : ' dinonaktifkan.');
                ActivityLog::catat('akun', $ket, $u->tenant);
            }
        });
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}