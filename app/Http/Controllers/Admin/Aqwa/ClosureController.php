<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaGymClosure;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Penutupan gym: libur nasional, maintenance/cleaning, acara internal.
 *
 * Penutupan dipakai untuk:
 *  - menandai kalender member (tanggal tutup / tutup sebagian jam)
 *  - memberi peringatan pada pembelian paket Per Visit
 */
class ClosureController extends Controller
{
    public function index(Request $request)
    {
        $filter = (string) $request->query('filter', 'upcoming');
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $query = AqwaGymClosure::query()->orderByDesc('start_date')->orderBy('start_time');

        $query = match ($filter) {
            'past' => $query->whereDate('end_date', '<', $today->toDateString()),
            'all' => $query,
            default => $query->whereDate('end_date', '>=', $today->toDateString()),
        };

        $items = $query->paginate(20)->withQueryString();

        $stats = [
            'upcoming' => AqwaGymClosure::query()->active()
                ->whereDate('end_date', '>=', $today->toDateString())->count(),
            'ongoing' => AqwaGymClosure::query()->active()
                ->whereDate('start_date', '<=', $today->toDateString())
                ->whereDate('end_date', '>=', $today->toDateString())->count(),
            'total' => AqwaGymClosure::query()->count(),
        ];

        return view('admin.aqwa.closure.index', [
            'items' => $items,
            'filter' => $filter,
            'stats' => $stats,
            'typeOptions' => AqwaGymClosure::typeOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateClosure($request);
        $data['created_by'] = $request->user()?->name;

        AqwaGymClosure::create($data);

        return back()->with('success', 'Penutupan gym ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $item = AqwaGymClosure::findOrFail($id);
        $data = $this->validateClosure($request);
        $data['updated_by'] = $request->user()?->name;

        $item->update($data);

        return back()->with('success', 'Penutupan gym diperbarui.');
    }

    public function destroy(int $id)
    {
        AqwaGymClosure::findOrFail($id)->delete();

        return back()->with('success', 'Penutupan gym dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateClosure(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', 'in:holiday,maintenance,event,other'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'required_if:is_all_day,0', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:is_all_day,0', 'date_format:H:i', 'after:start_time'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'start_time.required_if' => 'Jam mulai wajib diisi kalau tidak tutup sepanjang hari.',
            'end_time.required_if' => 'Jam selesai wajib diisi kalau tidak tutup sepanjang hari.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $isAllDay = $request->boolean('is_all_day');

        $data['is_all_day'] = $isAllDay;
        $data['is_active'] = $request->boolean('is_active');
        $data['start_time'] = $isAllDay ? null : ($data['start_time'] ?? null);
        $data['end_time'] = $isAllDay ? null : ($data['end_time'] ?? null);

        return $data;
    }
}
