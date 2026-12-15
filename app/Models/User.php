<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'no_hp',
        'is_admin',
        'role_id',
        'verification_code',
        'is_verified',
        'asal_instansi',
    ];

    protected $primaryKey = 'id';

    protected $table = 'users';

    public function role(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isAdmin(): bool
    {
        // Admin = punya role, atau kolom is_admin = 1 (data lama).
        return $this->role_id !== null || (int) $this->is_admin === 1;
    }

    /**
     * Apakah user punya izin tertentu?
     *
     * Superadmin otomatis punya semua izin.
     */
    public function hasPermission(string $code): bool
    {
        $role = $this->role;

        if (! $role) {
            // Data lama tanpa role: anggap admin penuh supaya tidak terkunci.
            return (int) $this->is_admin === 1;
        }

        return $role->hasPermission($code);
    }

    /**
     * Apakah user punya salah satu dari izin yang diberikan?
     *
     * @param  array<int, string>  $codes
     */
    public function hasAnyPermission(array $codes): bool
    {
        foreach ($codes as $code) {
            if ($this->hasPermission($code)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperadmin(): bool
    {
        return $this->role?->is_superadmin === true;
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'id_user');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'password' => 'hashed',
        ];
    }
}
