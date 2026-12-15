<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Role / user group.
 * Tabel: roles
 */
class Role extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Role superadmin otomatis punya semua izin.
     */
    public function getIsSuperadminAttribute(): bool
    {
        return $this->code === 'superadmin';
    }

    /**
     * Daftar kode izin milik role ini.
     *
     * @return array<int, string>
     */
    public function permissionCodes(): array
    {
        if ($this->is_superadmin) {
            return Permission::pluck('code')->all();
        }

        return $this->permissions()->pluck('code')->all();
    }

    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }
}
