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

class ReportController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $now = $this->attendance->now();

        $dari = $request->filled('dari')
            ? Carbon::parse($request->query('dari'), 'Asia/Jakarta')->startOfDay()
            : $now->copy()->startOfMonth();

        $sampai = $request->filled('sampai')
            ? Carbon::parse($request->query('sampai'), 'Asia/Jakarta')->endOfDay()
            : $now->copy()->endOfDay();

        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }

        // Ringkasan presensi
        $presensi = [
            'total' => AqwaAttendance::whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
            'selesai' => AqwaAttendance::whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))
                ->whereNotNull('checked_out_at')->count(),
            'unik' => AqwaAttendance::whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))
                ->distinct('user_id')->count('user_id'),
        ];

        $rataMenit = (int) round(
            AqwaAttendance::whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))
                ->whereNotNull('checked_out_at')
                ->get()
                ->avg(fn ($a) => $a->duration_minutes) ?: 0
        );

        // Ringkasan penjualan
        $penjualan = [
            'order' => AqwaOrder::whereBetween('created_at', [$dari, $sampai])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
            'lunas' => AqwaOrder::where('status', 'paid')->whereBetween('paid_at', [$dari, $sampai])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
            'pendapatan' => (int) AqwaOrder::where('status', 'paid')->whereBetween('paid_at', [$dari, $sampai])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))->sum('total'),
            'diskon' => (int) AqwaOrder::where('status', 'paid')->whereBetween('paid_at', [$dari, $sampai])
                ->whereHas('user', fn ($q) => $q->where('is_demo', false))->sum('discount'),
        ];

        // Per hari
        $harian = [];
        $cursor = $dari->copy()->startOfDay();
        $guard = 0;

        while ($cursor->lte($sampai) && $guard < 400) {
            $tgl = $cursor->toDateString();
            $harian[] = [
                'tanggal' => $tgl,
                'label' => $cursor->locale('id')->isoFormat('D MMM'),
                'checkin' => AqwaAttendance::whereDate('date', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
                'order' => AqwaOrder::whereDate('created_at', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->count(),
                'nilai' => (int) AqwaOrder::where('status', 'paid')->whereDate('paid_at', $tgl)
                    ->whereHas('user', fn ($q) => $q->where('is_demo', false))->sum('total'),
            ];
            $cursor->addDay();
            $guard++;
        }

        $maxCheckin = max(1, collect($harian)->max('checkin') ?: 1);

        // Per paket
        $perPaket = AqwaOrder::query()
            ->select('plan_id', DB::raw('count(*) as jumlah'), DB::raw('sum(total) as nilai'))
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$dari, $sampai])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->groupBy('plan_id')
            ->with('plan')
            ->orderByDesc('nilai')
            ->get();

        // Per metode bayar
        $perMetode = AqwaOrder::query()
            ->select('payment_type', DB::raw('count(*) as jumlah'), DB::raw('sum(total) as nilai'))
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$dari, $sampai])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->groupBy('payment_type')
            ->get();

        // Member teraktif
        $memberTeraktif = AqwaAttendance::query()
            ->select('user_id', DB::raw('count(*) as jumlah'))
            ->whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->groupBy('user_id')
            ->orderByDesc('jumlah')
            ->limit(10)
            ->with('user')
            ->get();

        // Distribusi gender
        $gender = AqwaUser::query()
            ->select('gender', DB::raw('count(*) as jumlah'))
            ->where('is_demo', false)
            ->groupBy('gender')
            ->get();

        return view('admin.aqwa.report.index', compact(
            'dari',
            'sampai',
            'presensi',
            'rataMenit',
            'penjualan',
            'harian',
            'maxCheckin',
            'perPaket',
            'perMetode',
            'memberTeraktif',
            'gender'
        ));
    }
}
