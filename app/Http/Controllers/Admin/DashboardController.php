<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmLead;
use App\Models\Lapangan;
use App\Models\LapanganBlok;
use App\Models\Order;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(protected AvailabilityService $availability) {}

    public function index(Request $request)
    {
        $now = $this->availability->now();
        $bulanIni = $now->copy()->startOfMonth();
        $bulanLalu = $now->copy()->subMonthNoOverflow()->startOfMonth();

        $totalBooking = Order::count();
        $bookingBulanIni = Order::where('created_at', '>=', $bulanIni)->count();
        $bookingBulanLalu = Order::whereBetween('created_at', [$bulanLalu, $bulanIni])->count();

        $pendapatanBulanIni = (int) Order::where('created_at', '>=', $bulanIni)
            ->where('status_approval', 2)
            ->sum(DB::raw('total_harga - diskon'));

        $menunggu = Order::where('status_approval', 1)->count();
        $belumBayar = Order::where('status_bayar', 0)->where('status_approval', 2)->count();

        $totalUser = User::where('is_admin', 0)->count();
        $userBaru = User::where('is_admin', 0)->where('created_at', '>=', $bulanIni)->count();

        // Tren 14 hari terakhir.
        $tren = [];
        for ($i = 13; $i >= 0; $i--) {
            $tgl = $now->copy()->subDays($i)->toDateString();
            $tren[] = [
                'tanggal' => $tgl,
                'label' => Carbon::parse($tgl)->locale('id')->isoFormat('D MMM'),
                'booking' => Order::whereDate('created_at', $tgl)->count(),
                'nilai' => (int) Order::whereDate('created_at', $tgl)->sum(DB::raw('total_harga - diskon')),
            ];
        }

        // Okupansi 7 hari ke depan.
        $mulai = $now->copy()->startOfDay();
        $selesai = $now->copy()->addDays(6)->endOfDay();
        $kalender = $this->availability->forRange($mulai, $selesai);
        $ringkasan = $this->availability->summary($kalender);

        $okupansi = [];
        foreach ($kalender['days'] as $day) {
            $total = count($day['slots']);
            $terisi = 0;
            foreach ($day['slots'] as $slot) {
                if (in_array($slot['status'], ['booked', 'pending'], true)) {
                    $terisi++;
                }
            }
            $okupansi[] = [
                'label' => Carbon::parse($day['date'])->locale('id')->isoFormat('ddd D'),
                'persen' => $total > 0 ? round($terisi / $total * 100) : 0,
                'terisi' => $terisi,
                'total' => $total,
            ];
        }

        $approvalTerbaru = Order::with('orderDetail')
            ->where('status_approval', 1)
            ->latest('created_at')
            ->limit(6)
            ->get();

        $blokMendatang = LapanganBlok::with(['lapangan', 'jenisLapangan'])
            ->aktif()
            ->where('tgl_selesai', '>=', $now->toDateString())
            ->orderBy('tgl_mulai')
            ->limit(6)
            ->get();

        $leadBaru = CrmLead::where('status', 'baru')->latest()->limit(5)->get();

        $lapanganAktif = Lapangan::where('status', 1)->count();
        $lapanganTotal = Lapangan::count();

        return view('admin.dashboard', compact(
            'totalBooking',
            'bookingBulanIni',
            'bookingBulanLalu',
            'pendapatanBulanIni',
            'menunggu',
            'belumBayar',
            'totalUser',
            'userBaru',
            'tren',
            'ringkasan',
            'okupansi',
            'approvalTerbaru',
            'blokMendatang',
            'leadBaru',
            'lapanganAktif',
            'lapanganTotal'
        ));
    }
}
