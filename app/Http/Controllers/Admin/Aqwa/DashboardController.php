<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $now = $this->attendance->now();
        $today = $now->toDateString();
        $bulanIni = $now->copy()->startOfMonth();
        $bulanLalu = $now->copy()->subMonthNoOverflow()->startOfMonth();

        // Member aktif hari ini
        $memberAktif = AqwaMembership::query()
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->distinct('user_id')
            ->count('user_id');

        $memberBaru = AqwaUser::where('created_at', '>=', $bulanIni)->count();
        $totalMember = AqwaUser::count();

        // Presensi
        $checkinHariIni = AqwaAttendance::whereDate('date', $today)->count();
        $diDalam = AqwaAttendance::whereDate('date', $today)->whereNull('checked_out_at')->count();
        $checkinBulanIni = AqwaAttendance::whereDate('date', '>=', $bulanIni->toDateString())->count();

        // Pesanan
        $orderBulanIni = AqwaOrder::where('created_at', '>=', $bulanIni)->count();
        $orderBulanLalu = AqwaOrder::whereBetween('created_at', [$bulanLalu, $bulanIni])->count();

        $pendapatanBulanIni = (int) AqwaOrder::where('status', 'paid')
            ->where('paid_at', '>=', $bulanIni)
            ->sum('total');

        $pendapatanBulanLalu = (int) AqwaOrder::where('status', 'paid')
            ->whereBetween('paid_at', [$bulanLalu, $bulanIni])
            ->sum('total');

        $menungguVerifikasi = AqwaOrder::where('status', 'unpaid')
            ->whereIn('payment_type', ['cash', 'manual'])
            ->whereNotNull('claimed_paid_at')
            ->count();

        $belumBayar = AqwaOrder::where('status', 'unpaid')->count();

        // Tren 14 hari
        $tren = [];
        for ($i = 13; $i >= 0; $i--) {
            $tgl = $now->copy()->subDays($i)->toDateString();
            $tren[] = [
                'tanggal' => $tgl,
                'label' => Carbon::parse($tgl)->locale('id')->isoFormat('D MMM'),
                'checkin' => AqwaAttendance::whereDate('date', $tgl)->count(),
                'order' => AqwaOrder::whereDate('created_at', $tgl)->count(),
                'nilai' => (int) AqwaOrder::where('status', 'paid')->whereDate('paid_at', $tgl)->sum('total'),
            ];
        }

        $maxCheckin = max(1, collect($tren)->max('checkin'));

        // Member yang sedang di dalam
        $sedangDiDalam = AqwaAttendance::with('user')
            ->whereDate('date', $today)
            ->whereNull('checked_out_at')
            ->orderByDesc('checked_in_at')
            ->limit(8)
            ->get();

        // Order terbaru
        $orderTerbaru = AqwaOrder::with('user', 'plan')
            ->latest('created_at')
            ->limit(6)
            ->get();

        // Membership akan berakhir 7 hari
        $akanBerakhir = AqwaMembership::with('user', 'plan')
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $today)
            ->whereDate('ends_at', '<=', $now->copy()->addDays(7)->toDateString())
            ->orderBy('ends_at')
            ->limit(6)
            ->get();

        // Distribusi paket
        $distribusiPaket = AqwaMembership::query()
            ->select('plan_id', DB::raw('count(*) as jumlah'))
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $today)
            ->groupBy('plan_id')
            ->with('plan')
            ->get();

        return view('admin.aqwa.dashboard', compact(
            'now',
            'memberAktif',
            'memberBaru',
            'totalMember',
            'checkinHariIni',
            'diDalam',
            'checkinBulanIni',
            'orderBulanIni',
            'orderBulanLalu',
            'pendapatanBulanIni',
            'pendapatanBulanLalu',
            'menungguVerifikasi',
            'belumBayar',
            'tren',
            'maxCheckin',
            'sedangDiDalam',
            'orderTerbaru',
            'akanBerakhir',
            'distribusiPaket'
        ));
    }
}
