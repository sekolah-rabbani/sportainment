<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Diskon;
use Illuminate\Http\Request;

class DiskonController extends Controller
{
    public function index()
    {
        $diskon = Diskon::latest('id')->get();

        return view('admin.diskon.index', compact('diskon'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_diskon' => 'required|string|max:100',
            'kode_diskon' => 'required|string|max:15|unique:m_diskon,kode_diskon',
            'persentase' => 'required|numeric|min:1|max:100',
            'maks_potongan' => 'required|numeric|min:0',
            'limit' => 'required|integer|min:1',
            'status' => 'required|in:0,1',
        ]);

        Diskon::create($data);

        return back()->with('success', 'Voucher "'.$data['kode_diskon'].'" dibuat.');
    }

    public function update(Request $request, int $id)
    {
        $diskon = Diskon::findOrFail($id);

        $data = $request->validate([
            'nama_diskon' => 'required|string|max:100',
            'kode_diskon' => 'required|string|max:15|unique:m_diskon,kode_diskon,'.$id,
            'persentase' => 'required|numeric|min:1|max:100',
            'maks_potongan' => 'required|numeric|min:0',
            'limit' => 'required|integer|min:1',
            'status' => 'required|in:0,1',
        ]);

        $diskon->update($data);

        return back()->with('success', 'Voucher diperbarui.');
    }

    public function destroy(int $id)
    {
        Diskon::findOrFail($id)->delete();

        return back()->with('success', 'Voucher dihapus.');
    }

    public function toggle(int $id)
    {
        $diskon = Diskon::findOrFail($id);
        $diskon->update(['status' => (int) $diskon->status === 1 ? 0 : 1]);

        return back()->with('success', 'Status voucher diperbarui.');
    }
}
