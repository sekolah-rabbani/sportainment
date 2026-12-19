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
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->distinct('user_id')
            ->count('user_id');

        $memberBaru = AqwaUser::where('is_demo', false)->where('created_at', '>=', $bulanIni)->count();
        $totalMember = AqwaUser::where('is_demo', false)->count();

        // Presensi
        $checkinHariIni = AqwaAttendance::whereDate('date', $today)
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();
        $diDalam = AqwaAttendance::whereDate('date', $today)->whereNull('checked_out_at')
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();
        $checkinBulanIni = AqwaAttendance::whereDate('date', '>=', $bulanIni->toDateString())
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();

        // Pesanan
        $orderBulanIni = AqwaOrder::where('created_at', '>=', $bulanIni)
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();
        $orderBulanLalu = AqwaOrder::whereBetween('created_at', [$bulanLalu, $bulanIni])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();

        $pendapatanBulanIni = (int) AqwaOrder::where('status', 'paid')
            ->where('paid_at', '>=', $bulanIni)
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->sum('total');

        $pendapatanBulanLalu = (int) AqwaOrder::where('status', 'paid')
            ->whereBetween('paid_at', [$bulanLalu, $bulanIni])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->sum('total');

        $menungguVerifikasi = AqwaOrder::where('status', 'unpaid')
            ->whereIn('payment_type', ['cash', 'manual'])
            ->whereNotNull('claimed_paid_at')
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->count();

        $belumBayar = AqwaOrder::where('status', 'unpaid')
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count();

        // Tren 14 hari
        $tren = [];
        for ($i = 13; $i >= 0; $i--) {
            $tgl = $now->copy()->subDays($i)->toDateString();
            $tren[] = [
                'tanggal' => $tgl,
                'label' => Carbon::parse($tgl)->locale('id')->isoFormat('D MMM'),
                'checkin' => AqwaAttendance::whereDate('date', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
                'order' => AqwaOrder::whereDate('created_at', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
                'nilai' => (int) AqwaOrder::where('status', 'paid')->whereDate('paid_at', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->sum('total'),
            ];
        }

        $maxCheckin = max(1, collect($tren)->max('checkin'));

        // Member yang sedang di dalam
        $sedangDiDalam = AqwaAttendance::with('user')
            ->whereDate('date', $today)
            ->whereNull('checked_out_at')
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('checked_in_at')
            ->limit(8)
            ->get();

        // Order terbaru
        $orderTerbaru = AqwaOrder::with('user', 'plan')
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->latest('created_at')
            ->limit(6)
            ->get();

        // Membership akan berakhir 7 hari
        $akanBerakhir = AqwaMembership::with('user', 'plan')
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $today)
            ->whereDate('ends_at', '<=', $now->copy()->addDays(7)->toDateString())
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderBy('ends_at')
            ->limit(6)
            ->get();

        // Distribusi paket
        $distribusiPaket = AqwaMembership::query()
            ->select('plan_id', DB::raw('count(*) as jumlah'))
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $today)
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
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
