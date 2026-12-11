<?php

namespace App\Models;

use Database\Factories\SesiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sesi extends Model
{
    /** @use HasFactory<SesiFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $table = 'm_sesi';

    public static function get_sesi($sesi)
    {
        return Sesi::whereIn('sesi', [$sesi])->get();
    }

    public function orderDetail()
    {
        return $this->hasMany(OrderDetail::class, 'id_sesi');
    }
}
