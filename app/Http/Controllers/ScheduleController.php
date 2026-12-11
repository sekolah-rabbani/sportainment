<?php

namespace App\Http\Controllers;

use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(protected AvailabilityService $availability) {}

    /**
     * Halaman jadwal penuh (weekly time-grid).
     */
    public function index(Request $request)
    {
        $list_lapangan = Lapangan::orderBy('urutan')->orderBy('id')->get();
        $jenis_lapangan = JenisLapangan::rentableActivities();

        return view('jadwal', compact('list_lapangan', 'jenis_lapangan'));
    }

    /**
     * Data kalender untuk rentang tanggal tertentu.
     *
     * GET /api/jadwal?start=YYYY-MM-DD&end=YYYY-MM-DD&lapangan=ID
     */
    public function data(Request $request): JsonResponse
    {
        $start = $request->filled('start')
            ? Carbon::parse($request->query('start'), 'Asia/Jakarta')->startOfDay()
            : Carbon::today('Asia/Jakarta');

        $end = $request->filled('end')
            ? Carbon::parse($request->query('end'), 'Asia/Jakarta')->endOfDay()
            : $start->copy()->addDays(6)->endOfDay();

        // Batasi rentang agar tidak membebani server.
        if ($start->diffInDays($end) > 31) {
            $end = $start->copy()->addDays(31)->endOfDay();
        }

        $lapanganId = $request->filled('lapangan') ? (int) $request->query('lapangan') : null;

        return response()->json($this->availability->forRange($start, $end, $lapanganId));
    }
}
