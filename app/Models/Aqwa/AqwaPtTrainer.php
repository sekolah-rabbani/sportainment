<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Personal Trainer.
 * Tabel: aq_pt_trainers
 */
class AqwaPtTrainer extends Model
{
    protected $table = 'aq_pt_trainers';

    protected $fillable = [
        'name',
        'gender',
        'phone',
        'email',
        'photo_path',
        'photo_url',
        'bio',
        'specialization',
        'is_active',
        'sort_order',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeGender(Builder $query, string $gender): Builder
    {
        return $query->where('gender', $gender);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(AqwaPtPackage::class, 'trainer_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AqwaPtSession::class, 'trainer_id');
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'ikhwan' => 'Laki-laki',
            'akhwat' => 'Perempuan',
            default => '-',
        };
    }

    public function getWhatsappAttribute(): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) $this->phone);

        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '62')) {
            $phone = '0'.substr($phone, 2);
        }

        return $phone;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        $wa = $this->whatsapp;

        return $wa ? 'https://wa.me/62'.ltrim($wa, '0') : null;
    }

    public function getPhotoSrcAttribute(): ?string
    {
        if ($this->photo_url) {
            return $this->photo_url;
        }

        if ($this->photo_path) {
            return asset($this->photo_path);
        }

        return null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'PT';
    }
}
