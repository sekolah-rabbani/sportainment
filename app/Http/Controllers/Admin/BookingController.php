<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Sesi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'semua');
        $cari = $request->query('q');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $query = Order::with(['orderDetail.lapangan', 'orderDetail.sesi'])
            ->cari($cari)
            ->when($status === 'menunggu', fn ($q) => $q->where('status_approval', 1))
            ->when($status === 'disetujui', fn ($q) => $q->where('status_approval', 2))
            ->when($status === 'ditolak', fn ($q) => $q->where('status_approval', 3))
            ->when($status === 'belum_bayar', fn ($q) => $q->where('status_bayar', 0))
            ->when($dari, fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->latest('created_at');

        $order = $query->paginate(15)->withQueryString();

        $hitung = [
            'semua' => Order::count(),
            'menunggu' => Order::where('status_approval', 1)->count(),
            'disetujui' => Order::where('status_approval', 2)->count(),
            'ditolak' => Order::where('status_approval', 3)->count(),
            'belum_bayar' => Order::where('status_bayar', 0)->count(),
        ];

        return view('admin.booking.index', compact('order', 'status', 'cari', 'dari', 'sampai', 'hitung'));
    }

    public function show(string $id)
    {
        $order = Order::with(['orderDetail.lapangan', 'orderDetail.sesi', 'user'])->findOrFail($id);

        return view('admin.booking.show', compact('order'));
    }

    public function approve(Request $request, string $id)
    {
        $order = Order::findOrFail($id);

        $order->update([
            'status_approval' => 2,
            'approved_by' => auth()->user()->name,
            'tgl_approval' => now('Asia/Jakarta'),
            'updated_by' => auth()->user()->name,
        ]);

        OrderDetail::where('id_booking', $id)->update([
            'status_approval' => 2,
            'tgl_approval' => now('Asia/Jakarta'),
            'approved_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Booking '.$id.' disetujui dan slot dikunci.');
    }

    public function reject(Request $request, string $id)
    {
        $request->validate(['alasan' => 'nullable|string|max:500']);

        $order = Order::findOrFail($id);

        $order->update([
            'status_approval' => 3,
            'catatan_admin' => $request->alasan,
            'approved_by' => auth()->user()->name,
            'tgl_approval' => now('Asia/Jakarta'),
            'updated_by' => auth()->user()->name,
        ]);

        OrderDetail::where('id_booking', $id)->update(['status_approval' => 3]);

        return back()->with('success', 'Booking '.$id.' ditolak dan slot dilepas.');
    }

    public function bayar(Request $request, string $id)
    {
        $request->validate([
            'status_bayar' => 'required|in:0,1,2',
            'dp' => 'nullable|numeric|min:0',
        ]);

        $order = Order::findOrFail($id);
        $statusBayar = (int) $request->status_bayar;

        $dp = $request->filled('dp') ? (int) $request->dp : (int) $order->dp;

        if ($statusBayar === 2) {
            $dp = $order->totalBayar();
        }

        $order->update([
            'status_bayar' => $statusBayar,
            'dp' => $dp,
            'tgl_dp' => $statusBayar > 0 ? now('Asia/Jakarta')->toDateString() : $order->tgl_dp,
            'sisa_bayar' => max(0, $order->totalBayar() - $dp),
            'updated_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function catatan(Request $request, string $id)
    {
        $request->validate(['catatan_admin' => 'nullable|string|max:1000']);

        Order::findOrFail($id)->update([
            'catatan_admin' => $request->catatan_admin,
            'updated_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Catatan admin disimpan.');
    }

    public function destroy(string $id)
    {
        $order = Order::findOrFail($id);

        DB::transaction(function () use ($order) {
            OrderDetail::where('id_booking', $order->id)->delete();
            $order->delete();
        });

        return redirect()->route('admin.booking.index')->with('success', 'Booking dihapus permanen.');
    }

    /**
     * Buat booking manual (acara internal / sekolah / walk-in).
     */
    public function create()
    {
        $lapangan = Lapangan::orderBy('urutan')->orderBy('id')->get();
        $sesi = Sesi::where('status', 1)->orderBy('sesi')->get();

        return view('admin.booking.create', compact('lapangan', 'sesi'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_penyewa' => 'required|string|max:150',
            'no_hp' => 'nullable|string|max:20',
            'asal_instansi' => 'nullable|string|max:150',
            'sumber' => 'required|in:online,internal,sekolah,walkin',
            'tanggal' => 'required|date',
            'lapangan' => 'required|array|min:1',
            'lapangan.*' => 'integer|exists:m_lapangan,id',
            'sesi' => 'required|array|min:1',
            'sesi.*' => 'integer|exists:m_sesi,id',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $sesiList = Sesi::whereIn('id', $data['sesi'])->get()->keyBy('id');
        $lapanganList = Lapangan::whereIn('id', $data['lapangan'])->get()->keyBy('id');

        $weekend = \Carbon\Carbon::parse($data['tanggal'])->isWeekend();

        // Tolak bila ada slot yang sudah terisi atau diblokir.
        $konflik = $this->konflikSlot($data['lapangan'], $sesiList->keys()->all(), $data['tanggal']);

        if ($konflik) {
            return back()->withInput()->with('error', 'Slot berikut sudah terisi atau diblokir: '.implode(', ', $konflik));
        }

        $idBooking = 'SRA'.now('Asia/Jakarta')->format('Ymd').mt_rand(100, 999);

        $total = 0;
        foreach ($data['lapangan'] as $idLap) {
            foreach ($sesiList as $sesi) {
                $lap = $lapanganList[$idLap] ?? null;
                if (! $lap) {
                    continue;
                }
                $total += $lap->hargaUntuk($weekend, (int) $sesi->sesi);
            }
        }

        DB::transaction(function () use ($data, $sesiList, $lapanganList, $idBooking, $total, $weekend) {
            Order::create([
                'id' => $idBooking,
                'id_user' => auth()->id(),
                'nama_penyewa' => $data['nama_penyewa'],
                'no_hp' => $data['no_hp'] ?? null,
                'asal_instansi' => $data['asal_instansi'] ?? null,
                'dp' => 0,
                'tgl_dp' => now('Asia/Jakarta')->toDateString(),
                'total_harga' => $total,
                'diskon' => 0,
                'sisa_bayar' => $total,
                'status_bayar' => 0,
                'status_approval' => 2,
                'sumber' => $data['sumber'],
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'approved_by' => auth()->user()->name,
                'tgl_approval' => now('Asia/Jakarta'),
                'updated_by' => auth()->user()->name,
            ]);

            foreach ($data['lapangan'] as $idLap) {
                foreach ($sesiList as $sesi) {
                    OrderDetail::create([
                        'id_booking' => $idBooking,
                        'id_lapangan' => $idLap,
                        'id_sesi' => $sesi->id,
                        'jam_mulai' => $sesi->jam_mulai,
                        'jam_selesai' => $sesi->jam_selesai,
                        'tgl_mulai' => $data['tanggal'],
                        'tgl_selesai' => $data['tanggal'],
                        'total_harga_sewa' => $lapanganList[$idLap]->hargaUntuk($weekend, (int) $sesi->sesi),
                        'status_approval' => 2,
                        'tgl_approval' => now('Asia/Jakarta'),
                        'approved_by' => auth()->user()->name,
                    ]);
                }
            }
        });

        return redirect()->route('admin.booking.show', $idBooking)
            ->with('success', 'Booking manual '.$idBooking.' dibuat.');
    }

    /**
     * Cek slot yang sudah dipakai booking atau diblokir.
     *
     * @param  array<int>  $lapanganIds
     * @param  array<int>  $sesiIds
     * @return array<int, string>
     */
    protected function konflikSlot(array $lapanganIds, array $sesiIds, string $tanggal): array
    {
        $konflik = [];

        $terpakai = OrderDetail::query()
            ->whereIn('id_lapangan', $lapanganIds)
            ->whereIn('id_sesi', $sesiIds)
            ->whereDate('tgl_mulai', $tanggal)
            ->whereIn('status_approval', [1, 2])
            ->with(['lapangan', 'sesi'])
            ->get();

        foreach ($terpakai as $row) {
            $konflik[] = ($row->lapangan->nama ?? 'Lapangan').' sesi '.($row->sesi->sesi ?? $row->id_sesi);
        }

        $blok = \App\Models\LapanganBlok::query()
            ->aktif()
            ->rentang($tanggal, $tanggal)
            ->get();

        foreach ($blok as $item) {
            $cocok = $item->id_lapangan
                ? in_array((int) $item->id_lapangan, array_map('intval', $lapanganIds), true)
                : true;

            if ($cocok) {
                $konflik[] = 'Blokir: '.$item->judul;
            }
        }

        return array_values(array_unique($konflik));
    }
}
