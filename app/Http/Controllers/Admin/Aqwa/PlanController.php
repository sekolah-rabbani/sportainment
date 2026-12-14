<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index()
    {
        $plans = AqwaPlan::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.plan.index', compact('plans'));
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
            'type' => ['required', 'in:membership,visit'],
            'name' => ['required', 'string', 'max:255'],
            'duration_months' => ['required', 'integer', 'min:0', 'max:60'],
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
