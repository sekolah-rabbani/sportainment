<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $type = (string) $request->query('tipe', '');

        $query = AqwaPlan::orderBy('sort_order')->orderBy('id');

        if (in_array($type, ['membership', 'visit', 'pt'], true)) {
            $query->where('type', $type);
        }

        $plans = $query->get();

        $stats = [
            'membership' => AqwaPlan::where('type', 'membership')->count(),
            'visit' => AqwaPlan::where('type', 'visit')->count(),
            'pt' => AqwaPlan::where('type', 'pt')->count(),
        ];

        return view('admin.aqwa.plan.index', compact('plans', 'type', 'stats'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['code'] = $this->uniqueCode($data['code'] ?? $data['name']);

        AqwaPlan::create($data);

        return back()->with('success', 'Paket baru ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $plan = AqwaPlan::findOrFail($id);

        $data = $this->validated($request, $plan->id);

        if (! empty($data['code'])) {
            $data['code'] = $this->uniqueCode($data['code'], $plan->id);
        } else {
            unset($data['code']);
        }

        $plan->update($data);

        return back()->with('success', 'Paket diperbarui.');
    }

    public function destroy(int $id)
    {
        $plan = AqwaPlan::findOrFail($id);

        if ($plan->orders()->exists() || $plan->memberships()->exists()) {
            return back()->with('error', 'Paket tidak bisa dihapus karena sudah dipakai di pesanan/membership. Nonaktifkan saja.');
        }

        $plan->delete();

        return back()->with('success', 'Paket dihapus.');
    }

    public function toggle(int $id)
    {
        $plan = AqwaPlan::findOrFail($id);
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('success', 'Paket '.($plan->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:40'],
            'type' => ['required', 'in:membership,visit,pt'],
            'name' => ['required', 'string', 'max:255'],
            'duration_months' => ['required', 'integer', 'min:0', 'max:60'],
            'session_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'validity_months' => ['nullable', 'integer', 'min:1', 'max:60'],
            'session_duration_minutes' => ['nullable', 'integer', 'min:15', 'max:240'],
            'price_unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:0'],
            'promo_price' => ['nullable', 'integer', 'min:0'],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date', 'after_or_equal:promo_starts_at'],
            'compare_price' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'features' => ['nullable', 'string', 'max:2000'],
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'is_purchasable' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'type.required' => 'Tipe paket wajib dipilih.',
            'name.required' => 'Nama paket wajib diisi.',
            'duration_months.required' => 'Durasi wajib diisi (0 untuk paket visit).',
            'price.required' => 'Harga normal wajib diisi.',
            'promo_price.integer' => 'Harga promo harus berupa angka.',
            'promo_ends_at.after_or_equal' => 'Tanggal akhir promo tidak boleh sebelum tanggal mulai.',
            'session_count.required_if' => 'Jumlah sesi wajib diisi untuk paket PT.',
            'validity_months.required_if' => 'Masa berlaku wajib diisi untuk paket PT.',
        ]);

        // Fitur: satu per baris
        if (isset($data['features'])) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $data['features']) ?: [];
            $data['features'] = array_values(array_filter(array_map('trim', $lines), fn ($v) => $v !== ''));
        }

        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_active'] = $request->boolean('is_active');
        $data['is_purchasable'] = $request->boolean('is_purchasable');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['compare_price'] = $data['compare_price'] ?? null;

        // Harga promo kosong / 0 berarti tidak ada promo.
        if (empty($data['promo_price'])) {
            $data['promo_price'] = null;
            $data['promo_starts_at'] = null;
            $data['promo_ends_at'] = null;
        }

        if ($data['type'] === 'visit') {
            $data['duration_months'] = 0;
            $data['session_count'] = null;
            $data['validity_months'] = null;
        }

        if ($data['type'] === 'pt') {
            // Paket PT tidak memakai durasi bulanan; pakai jumlah sesi +
            // masa berlaku (bulan) supaya jelas di halaman publik.
            $data['duration_months'] = 0;
            $data['session_count'] = (int) ($data['session_count'] ?? 0) ?: null;
            $data['validity_months'] = (int) ($data['validity_months'] ?? 0) ?: null;
            $data['session_duration_minutes'] = (int) ($data['session_duration_minutes'] ?? 60) ?: 60;

            if (! $data['session_count'] || ! $data['validity_months']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'session_count' => 'Paket PT wajib punya jumlah sesi dan masa berlaku.',
                ]);
            }
        } else {
            $data['session_count'] = null;
            $data['validity_months'] = null;
            $data['session_duration_minutes'] = 60;
        }

        return $data;
    }

    protected function uniqueCode(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source, '_');
        $base = $base !== '' ? $base : 'paket';

        $code = $base;
        $i = 1;

        while (AqwaPlan::where('code', $code)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $code = $base.'_'.$i;
            $i++;
        }

        return $code;
    }
}
