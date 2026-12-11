<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmLead extends Model
{
    protected $table = 't_crm_lead';

    protected $guarded = ['id'];

    protected $casts = [
        'next_follow_up' => 'date',
        'nilai_potensi' => 'integer',
    ];

    public const STATUS = [
        'baru' => 'Baru',
        'dihubungi' => 'Sudah Dihubungi',
        'prospek' => 'Prospek',
        'negosiasi' => 'Negosiasi',
        'deal' => 'Deal',
        'batal' => 'Batal',
    ];

    public const SUMBER = [
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'walkin' => 'Datang Langsung',
        'sekolah' => 'Sekolah / Instansi',
        'referral' => 'Referral',
        'website' => 'Website',
        'lainnya' => 'Lainnya',
    ];

    public function aktivitas()
    {
        return $this->hasMany(CrmAktivitas::class, 'id_lead')->latest();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? ucfirst($this->status);
    }

    public function labelSumber(): string
    {
        return self::SUMBER[$this->sumber] ?? ucfirst($this->sumber);
    }

    public function isOverdue(): bool
    {
        return $this->next_follow_up
            && $this->next_follow_up->isPast()
            && ! in_array($this->status, ['deal', 'batal'], true);
    }
}
