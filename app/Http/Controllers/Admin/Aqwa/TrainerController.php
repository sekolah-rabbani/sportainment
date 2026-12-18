<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaPtSession;
use App\Models\Aqwa\AqwaPtTrainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pengelolaan Personal Trainer (PT).
 *
 * Admin mengelola data PT (nama, gender, kontak, foto) dan melihat
 * member binaan masing-masing PT.
 */
class TrainerController extends Controller
{
    public function index(Request $request)
    {
        $gender = (string) $request->query('gender', '');
        $status = (string) $request->query('status', '');

        $query = AqwaPtTrainer::query()->orderBy('sort_order')->orderBy('name');

        if (in_array($gender, ['ikhwan', 'akhwat'], true)) {
            $query->where('gender', $gender);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $items = $query->withCount([
            'packages as active_packages_count' => fn ($q) => $q->whereIn('status', [
                AqwaPtPackage::STATUS_PENDING,
                AqwaPtPackage::STATUS_ACTIVE,
            ]),
        ])->get();

        $stats = [
            'total' => AqwaPtTrainer::count(),
            'ikhwan' => AqwaPtTrainer::where('gender', 'ikhwan')->count(),
            'akhwat' => AqwaPtTrainer::where('gender', 'akhwat')->count(),
            'active' => AqwaPtTrainer::where('is_active', true)->count(),
        ];

        return view('admin.aqwa.trainer.index', [
            'items' => $items,
            'stats' => $stats,
            'gender' => $gender,
            'status' => $status,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateTrainer($request);
        $data['photo_path'] = $this->storePhoto($request);

        AqwaPtTrainer::create($data);

        return back()->with('success', 'Personal Trainer ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $trainer = AqwaPtTrainer::findOrFail($id);
        $data = $this->validateTrainer($request);

        $photo = $this->storePhoto($request);

        if ($photo) {
            $this->deletePhoto($trainer);
            $data['photo_path'] = $photo;
            $data['photo_url'] = null;
        }

        $trainer->update($data);

        return back()->with('success', 'Data Personal Trainer diperbarui.');
    }

    public function destroy(int $id)
    {
        $trainer = AqwaPtTrainer::findOrFail($id);

        $active = AqwaPtPackage::where('trainer_id', $trainer->id)
            ->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE])
            ->count();

        if ($active > 0) {
            return back()->with('error', 'PT ini masih membina '.$active.' member aktif. Pindahkan member ke PT lain dulu.');
        }

        $this->deletePhoto($trainer);
        $trainer->delete();

        return back()->with('success', 'Personal Trainer dihapus.');
    }

    /**
     * Detail PT: member binaan + sesi mendatang.
     */
    public function show(int $id)
    {
        $trainer = AqwaPtTrainer::findOrFail($id);

        $packages = AqwaPtPackage::where('trainer_id', $trainer->id)
            ->with(['user', 'plan'])
            ->orderByDesc('id')
            ->get();

        $sessions = AqwaPtSession::where('trainer_id', $trainer->id)
            ->with(['user', 'package'])
            ->whereDate('session_date', '>=', now('Asia/Jakarta')->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->limit(30)
            ->get();

        return view('admin.aqwa.trainer.show', [
            'trainer' => $trainer,
            'packages' => $packages,
            'sessions' => $sessions,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateTrainer(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'gender' => ['required', 'in:ikhwan,akhwat'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'specialization' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama PT wajib diisi.',
            'gender.required' => 'Gender PT wajib dipilih.',
            'phone.required' => 'Nomor WhatsApp PT wajib diisi.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        // Normalisasi nomor HP ke format 08xxx.
        $phone = preg_replace('/\D+/', '', (string) $data['phone']);

        if (str_starts_with($phone, '62')) {
            $phone = '0'.substr($phone, 2);
        }

        $data['phone'] = $phone;

        return $data;
    }

    protected function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $path = $request->file('photo')->store('aqwa/trainers', 'public');

        return $path ? 'storage/'.$path : null;
    }

    protected function deletePhoto(AqwaPtTrainer $trainer): void
    {
        if (! $trainer->photo_path) {
            return;
        }

        $relative = preg_replace('#^storage/#', '', $trainer->photo_path);

        if ($relative && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }
}
