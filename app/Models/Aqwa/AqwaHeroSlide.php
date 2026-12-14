<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Slide hero / banner halaman publik AQWA.
 * Tabel: aq_mst_hero_slides
 */
class AqwaHeroSlide extends Model
{
    protected $table = 'aq_mst_hero_slides';

    protected $fillable = [
        'title',
        'type',
        'image',
        'image_url',
        'image_alt',
        'eyebrow',
        'heading_line_1',
        'heading_line_2',
        'blurb',
        'primary_label',
        'primary_url',
        'secondary_label',
        'secondary_url',
        'link_url',
        'link_aria_label',
        'is_active',
        'sort_order',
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
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * URL gambar untuk ditampilkan di admin.
     *
     * File bisa berada di project ini (di-upload dari admin) atau di project
     * aqwa (data lama). image_url menyimpan alamat lengkapnya.
     */
    public function getImageSrcAttribute(): ?string
    {
        if ($this->image_url) {
            return $this->image_url;
        }

        return $this->image ? asset($this->image) : null;
    }
}
