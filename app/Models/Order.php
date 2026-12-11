<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $primaryKey = 'id';

    protected $table = 't_sewa';

    protected $fillable = [
        'id',
        'id_user',
        'nama_penyewa',
        'no_hp',
        'asal_instansi',
        'dp',
        'tgl_dp',
        'total_harga',
        'diskon',
        'sisa_bayar',
        'cara_bayar',
        'total_bayar',
        'bukti_bayar',
        'catatan_admin',
        'sumber',
        'status_bayar',
        'status_approval',
        'approved_by',
        'tgl_approval',
        'updated_by',
    ];

    public const STATUS_APPROVAL = [
        1 => 'Menunggu konfirmasi',
        2 => 'Disetujui',
        3 => 'Ditolak',
    ];

    public const STATUS_BAYAR = [
        0 => 'Belum bayar',
        1 => 'DP diterima',
        2 => 'Lunas',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    public function orderDetail()
    {
        return $this->hasMany(OrderDetail::class, 'id_booking');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function labelApproval(): string
    {
        return self::STATUS_APPROVAL[(int) $this->status_approval] ?? 'Status '.(int) $this->status_approval;
    }

    public function labelBayar(): string
    {
        return self::STATUS_BAYAR[(int) $this->status_bayar] ?? 'Status '.(int) $this->status_bayar;
    }

    public function totalBayar(): int
    {
        return (int) $this->total_harga - (int) $this->diskon;
    }

    public function scopeCari($query, ?string $kata)
    {
        if (! $kata) {
            return $query;
        }

        return $query->where(function ($q) use ($kata) {
            $q->where('id', 'like', '%'.$kata.'%')
                ->orWhere('nama_penyewa', 'like', '%'.$kata.'%')
                ->orWhere('no_hp', 'like', '%'.$kata.'%');
        });
    }

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class, 'id_lapangan');
    }

    public function sesi()
    {
        return $this->belongsTo(Sesi::class, 'id_sesi');
    }

    public static function get_all()
    {
        $data = Order::all();

        return $data;
    }

    public static function get_by_id($id)
    {
        $data = Order::where('id_user', $id)->get();
        // dd($data);

        return $data;
    }

    public static function get_by_id_detail($id)
    {
        $data = static::with(['orderDetail', 'lapangan', 'sesi'])
            ->where('id', $id)
            ->get();

        return $data[0];
    }

    public static function get_order_with_detail()
    {
        $data = static::with('orderDetail')
            ->where('status_approval', 1)
            ->get();

        return $data;
    }
}
