<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sesi;
use Illuminate\Http\Request;

class SesiController extends Controller
{
    public function index()
    {
        $sesi = Sesi::orderByRaw('CAST(sesi AS UNSIGNED)')->get();

        return view('admin.sesi.index', compact('sesi'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sesi' => 'required|string|max:10|unique:m_sesi,sesi',
            'kel_sesi' => 'required|integer|min:1',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'status' => 'required|in:0,1',
        ]);

        Sesi::create($data);

        return back()->with('success', 'Sesi baru ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $sesi = Sesi::findOrFail($id);

        $data = $request->validate([
            'sesi' => 'required|string|max:10|unique:m_sesi,sesi,'.$id,
            'kel_sesi' => 'required|integer|min:1',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'status' => 'required|in:0,1',
        ]);

        $sesi->update($data);

        return back()->with('success', 'Sesi diperbarui.');
    }

    public function destroy(int $id)
    {
        $sesi = Sesi::findOrFail($id);

        if ($sesi->orderDetail()->exists()) {
            return back()->with('error', 'Sesi sudah dipakai pada booking. Nonaktifkan saja.');
        }

        $sesi->delete();

        return back()->with('success', 'Sesi dihapus.');
    }
    public function toggle(int $id)
    {
        $sesi = Sesi::findOrFail($id);
        $sesi->update(['status' => (int) $sesi->status === 1 ? 0 : 1]);

        return back()->with('success', 'Status sesi diperbarui.');
    }
}
