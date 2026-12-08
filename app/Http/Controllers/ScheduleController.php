<?php

namespace App\Http\Controllers;

use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\OrderDetail;
use App\Models\Sesi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Halaman jadwal penuh (weekly time-grid).
     */
    public function index(Request $request)
    {
        $list_lapangan = Lapangan::orderBy('id')->get();
        $jenis_lapangan = JenisLapangan::rentableActivities();

        return view('jadwal', compact('list_lapangan', 'jenis_lapangan'));
    }

    /**
     * Data kalender untuk rentang tanggal tertentu.
     *
     * GET /api/jadwal?start=YYYY-MM-DD&end=YYYY-MM-DD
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

        $lapangan = Lapangan::orderBy('id')->get();
        $sesi = Sesi::orderBy('sesi')->get();

        // Waktu sekarang menurut zona operasional arena (WIB), bukan zona server.
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $nowTime = $now->format('H:i:s');

        // Booking yang sudah ada pada rentang tanggal.
        $booked = OrderDetail::query()
            ->whereBetween('tgl_mulai', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status_approval', [1, 2])
            ->get(['id_lapangan', 'id_sesi', 'tgl_mulai', 'jam_mulai', 'jam_selesai', 'id_booking']);

        $bookedMap = [];
        foreach ($booked as $row) {
            $key = $row->tgl_mulai.'|'.$row->id_lapangan.'|'.$row->id_sesi;
            $bookedMap[$key] = $row->id_booking;
        }

        $days = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dateStr = $cursor->toDateString();
            $slots = [];

            foreach ($lapangan as $lap) {
                if ((int) $lap->status !== 1) {
                    continue;
                }

                foreach ($sesi as $s) {
                    if ((int) $s->status !== 1) {
                        continue;
                    }

                    $key = $dateStr.'|'.$lap->id.'|'.$s->id;
                    $isBooked = isset($bookedMap[$key]);

                    $jamMulai = substr((string) $s->jam_mulai, 0, 5);
                    $jamSelesai = substr((string) $s->jam_selesai, 0, 5);

                    // Slot dianggap lewat bila tanggalnya sudah berlalu, atau
                    // tanggalnya hari ini tetapi jam mulainya sudah terlewati.
                    $isPast = $dateStr < $today
                        || ($dateStr === $today && substr((string) $s->jam_mulai, 0, 8) <= $nowTime);

                    if ($isBooked) {
                        $status = 'booked';
                    } elseif ($isPast) {
                        $status = 'past';
                    } else {
                        $status = 'available';
                    }

                    $slots[] = [
                        'lapangan_id' => (int) $lap->id,
                        'lapangan' => $lap->nama,
                        'jenis_id' => (int) $lap->id_jenis_lapang,
                        'sesi_id' => (int) $s->id,
                        'sesi' => $s->sesi,
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'status' => $status,
                        'booking_id' => $isBooked ? $bookedMap[$key] : null,
                    ];
                }
            }

            $days[] = [
                'date' => $dateStr,
                'label' => $cursor->locale('id')->isoFormat('ddd'),
                'day' => $cursor->day,
                'month' => $cursor->locale('id')->isoFormat('MMM'),
                'is_today' => $cursor->isToday(),
                'is_past' => $dateStr < $today,
                'slots' => $slots,
            ];

            $cursor->addDay();
        }

        return response()->json([
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'today' => $today,
            'now' => $now->format('H:i'),
            'days' => $days,
        ]);
    }
}
