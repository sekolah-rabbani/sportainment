<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaVoucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = AqwaVoucher::orderByDesc('created_at')->get();

        return view('admin.aqwa.voucher.index', compact('vouchers'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        AqwaVoucher::create($data);

        return back()->with('success', 'Voucher baru ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $voucher = AqwaVoucher::findOrFail($id);

        $data = $this->validated($request, $voucher->id);

        $voucher->update($data);

        return back()->with('success', 'Voucher diperbarui.');
    }

    public function destroy(int $id)
    {
        $voucher = AqwaVoucher::findOrFail($id);

        if ($voucher->orders()->exists()) {
            return back()->with('error', 'Voucher tidak bisa dihapus karena sudah dipakai. Nonaktifkan saja.');
        }

        $voucher->delete();

        return back()->with('success', 'Voucher dihapus.');
    }

    public function toggle(int $id)
    {
        $voucher = AqwaVoucher::findOrFail($id);
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', 'Voucher '.($voucher->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:aq_mst_vouchers,code'.($ignoreId ? ','.$ignoreId : '')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:0'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Kode voucher wajib diisi.',
            'code.unique' => 'Kode voucher sudah dipakai.',
            'name.required' => 'Nama voucher wajib diisi.',
            'value.required' => 'Nilai diskon wajib diisi.',
            'ends_at.after_or_equal' => 'Tanggal berakhir harus setelah tanggal mulai.',
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');
        $data['max_discount'] = $data['max_discount'] ?? null;
        $data['min_purchase'] = $data['min_purchase'] ?? 0;
        $data['quota'] = $data['quota'] ?? null;
        $data['per_user_limit'] = $data['per_user_limit'] ?? 1;

        if ($data['type'] === 'percent' && $data['value'] > 100) {
            $data['value'] = 100;
        }

        return $data;
    }
}
