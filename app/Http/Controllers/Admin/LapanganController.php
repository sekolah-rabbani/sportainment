<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LapanganController extends Controller
{
    public function index()
    {
        $lapangan = Lapangan::with('jenis')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $jenis = JenisLapangan::orderBy('id')->get();

        return view('admin.lapangan.index', compact('lapangan', 'jenis'));
    }

    public function create()
    {
        $jenis = JenisLapangan::orderBy('id')->get();

        return view('admin.lapangan.form', [
            'lapangan' => new Lapangan(['status' => 1, 'urutan' => 0]),
            'jenis' => $jenis,
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $lapangan = Lapangan::create($data);

        $this->simpanFoto($request, $lapangan);

        return redirect()->route('admin.lapangan.index')
            ->with('success', 'Lapangan "'.$lapangan->nama.'" ditambahkan.');
    }

    public function edit(int $id)
    {
        $lapangan = Lapangan::findOrFail($id);
        $jenis = JenisLapangan::orderBy('id')->get();

        return view('admin.lapangan.form', [
            'lapangan' => $lapangan,
            'jenis' => $jenis,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, int $id)
    {
        $lapangan = Lapangan::findOrFail($id);
        $data = $this->validated($request);

        $lapangan->update($data);

        $this->simpanFoto($request, $lapangan);

        return redirect()->route('admin.lapangan.index')
            ->with('success', 'Lapangan "'.$lapangan->nama.'" diperbarui.');
    }

    public function destroy(int $id)
    {
        $lapangan = Lapangan::findOrFail($id);

        if ($lapangan->blok()->exists()) {
            return back()->with('error', 'Lapangan masih punya data blokir. Hapus blokir terlebih dahulu.');
        }

        $lapangan->delete();

        return back()->with('success', 'Lapangan dihapus.');
    }

    public function toggle(int $id)
    {
        $lapangan = Lapangan::findOrFail($id);
        $lapangan->update(['status' => (int) $lapangan->status === 1 ? 0 : 1]);

        return back()->with('success', 'Status lapangan diubah menjadi '.$lapangan->labelStatus().'.');
    }

    public function hapusFoto(int $id, string $slot)
    {
        abort_unless(in_array($slot, ['img_1', 'img_2', 'img_3'], true), 404);

        $lapangan = Lapangan::findOrFail($id);
        $lapangan->update([$slot => null]);

        return back()->with('success', 'Foto dihapus.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'id_jenis_lapang' => 'required|integer|exists:m_jenis_lapang,id_lapang',
            'status' => 'required|in:0,1',
            'urutan' => 'nullable|integer|min:0',
            'catatan' => 'nullable|string|max:1000',
            'harga_weekday_perjam_1' => 'required|integer|min:0',
            'harga_weekday_perjam_2' => 'required|integer|min:0',
            'harga_weekend_perjam_1' => 'required|integer|min:0',
            'harga_weekend_perjam_2' => 'required|integer|min:0',
            'foto_1' => 'nullable|image|max:4096',
            'foto_2' => 'nullable|image|max:4096',
            'foto_3' => 'nullable|image|max:4096',
        ]);

        unset($data['foto_1'], $data['foto_2'], $data['foto_3']);

        $data['urutan'] = $data['urutan'] ?? 0;

        return $data;
    }

    protected function simpanFoto(Request $request, Lapangan $lapangan): void
    {
        $updates = [];

        foreach (['foto_1' => 'img_1', 'foto_2' => 'img_2', 'foto_3' => 'img_3'] as $input => $kolom) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $file = $request->file($input);
            $nama = Str::slug($lapangan->nama).'-'.$kolom.'-'.time().'.'.$file->getClientOriginalExtension();

            // Disimpan di public/assets/img agar langsung bisa dipakai asset().
            $dir = public_path('assets/img/lapangan');

            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $nama);

            $updates[$kolom] = 'assets/img/lapangan/'.$nama;
        }

        if ($updates) {
            $lapangan->update($updates);
        }
    }
}
