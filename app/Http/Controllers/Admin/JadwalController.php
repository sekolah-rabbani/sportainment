<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\LapanganBlok;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function __construct(protected AvailabilityService $availability) {}

    public function index(Request $request)
    {
        $start = $request->filled('start')
            ? Carbon::parse($request->query('start'), 'Asia/Jakarta')->startOfDay()
            : Carbon::today('Asia/Jakarta');

        $end = $start->copy()->addDays(6)->endOfDay();

        $lapanganId = $request->filled('lapangan') ? (int) $request->query('lapangan') : null;

        $kalender = $this->availability->forRange($start, $end, $lapanganId);
        $ringkasan = $this->availability->summary($kalender);

        $lapangan = Lapangan::orderBy('urutan')->orderBy('id')->get();
        $jenis = JenisLapangan::orderBy('id')->get();

        $blok = LapanganBlok::with(['lapangan', 'jenisLapangan'])
            ->where('tgl_selesai', '>=', $start->toDateString())
            ->orderBy('tgl_mulai')
            ->get();

        return view('admin.jadwal.index', compact(
            'kalender',
            'ringkasan',
            'lapangan',
            'jenis',
            'blok',
            'start',
            'lapanganId'
        ));
    }

    public function storeBlok(Request $request)
    {
        $data = $request->validate([
            'tipe' => 'required|in:maintenance,internal,sekolah,event,hold',
            'judul' => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:1000',
            'target' => 'required|string',
            'tgl_mulai' => 'required|date',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
            'is_all_day' => 'nullable|boolean',
            'jam_mulai' => 'nullable|required_if:is_all_day,0|date_format:H:i',
            'jam_selesai' => 'nullable|required_if:is_all_day,0|date_format:H:i|after:jam_mulai',
        ]);

        [$idLapangan, $idJenis] = $this->parseTarget($data['target']);

        LapanganBlok::create([
            'id_lapangan' => $idLapangan,
            'id_jenis_lapang' => $idJenis,
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'keterangan' => $data['keterangan'] ?? null,
            'tgl_mulai' => $data['tgl_mulai'],
            'tgl_selesai' => $data['tgl_selesai'],
            'jam_mulai' => $request->boolean('is_all_day') ? null : $data['jam_mulai'],
            'jam_selesai' => $request->boolean('is_all_day') ? null : $data['jam_selesai'],
            'is_all_day' => $request->boolean('is_all_day'),
            'status' => 1,
            'created_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Blokir jadwal ditambahkan. Slot terkait otomatis tidak tersedia.');
    }

    public function updateBlok(Request $request, int $id)
    {
        $blok = LapanganBlok::findOrFail($id);

        $data = $request->validate([
            'tipe' => 'required|in:maintenance,internal,sekolah,event,hold',
            'judul' => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:1000',
            'target' => 'required|string',
            'tgl_mulai' => 'required|date',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
            'is_all_day' => 'nullable|boolean',
            'jam_mulai' => 'nullable|required_if:is_all_day,0|date_format:H:i',
            'jam_selesai' => 'nullable|required_if:is_all_day,0|date_format:H:i|after:jam_mulai',
        ]);

        [$idLapangan, $idJenis] = $this->parseTarget($data['target']);

        $blok->update([
            'id_lapangan' => $idLapangan,
            'id_jenis_lapang' => $idJenis,
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'keterangan' => $data['keterangan'] ?? null,
            'tgl_mulai' => $data['tgl_mulai'],
            'tgl_selesai' => $data['tgl_selesai'],
            'jam_mulai' => $request->boolean('is_all_day') ? null : $data['jam_mulai'],
            'jam_selesai' => $request->boolean('is_all_day') ? null : $data['jam_selesai'],
            'is_all_day' => $request->boolean('is_all_day'),
            'updated_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Blokir jadwal diperbarui.');
    }

    public function destroyBlok(int $id)
    {
        LapanganBlok::findOrFail($id)->delete();

        return back()->with('success', 'Blokir dihapus. Slot kembali sesuai status booking.');
    }

    public function toggleBlok(int $id)
    {
        $blok = LapanganBlok::findOrFail($id);
        $blok->update(['status' => ! $blok->status, 'updated_by' => auth()->user()->name]);

        return back()->with('success', 'Status blokir diubah menjadi '.($blok->status ? 'aktif' : 'nonaktif').'.');
    }

    /**
     * Target blokir: "all", "lap:ID", atau "jenis:ID".
     *
     * @return array{0:?int,1:?int}
     */
    protected function parseTarget(string $target): array
    {
        if (str_starts_with($target, 'lap:')) {
            return [(int) substr($target, 4), null];
        }

        if (str_starts_with($target, 'jenis:')) {
            return [null, (int) substr($target, 6)];
        }

        return [null, null];
    }
}
