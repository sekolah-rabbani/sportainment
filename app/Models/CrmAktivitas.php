<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmAktivitas extends Model
{
    protected $table = 't_crm_aktivitas';

    protected $guarded = ['id'];

    public const TIPE = [
        'catatan' => 'Catatan',
        'telepon' => 'Telepon',
        'whatsapp' => 'WhatsApp',
        'kunjungan' => 'Kunjungan',
        'penawaran' => 'Penawaran',
        'deal' => 'Deal',
    ];

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'id_lead');
    }

    public function labelTipe(): string
    {
        return self::TIPE[$this->tipe] ?? ucfirst($this->tipe);
    }
}
