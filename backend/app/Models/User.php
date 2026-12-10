<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'role', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEMO_USERNAMES = ['admin', 'loket', 'perawat', 'dokter', 'dokter.umum', 'farmasi', 'kasir'];

    /**
     * Role labels used across the hospital system.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'admin' => 'Administrator Sistem',
        'loket' => 'Petugas Loket Pendaftaran',
        'perawat' => 'Perawat Poliklinik',
        'dokter' => 'Dokter Pemeriksa',
        'farmasi' => 'Apoteker Depo Farmasi IRJ',
        'kasir' => 'Petugas Kasir & Klaim JKN',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function hasRole(string ...$roles): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst($this->role);
    }
}
