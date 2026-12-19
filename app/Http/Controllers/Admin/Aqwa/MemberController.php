<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaMemberDocument;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $query = AqwaUser::query();

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->query('gender'));
        }

        if ($request->query('status') === 'active') {
            $today = $this->attendance->now()->toDateString();
            $query->whereHas('memberships', function ($m) use ($today) {
                $m->where('status', 'active')
                    ->whereDate('starts_at', '<=', $today)
                    ->whereDate('ends_at', '>=', $today);
            });
        } elseif ($request->query('status') === 'none') {
            $query->whereDoesntHave('memberships');
        }

        $members = $query->latest('created_at')->paginate(20)->withQueryString();

        $hitung = [
            'all' => AqwaUser::count(),
            'active' => AqwaUser::whereHas('memberships', function ($m) {
                $today = $this->attendance->now()->toDateString();
                $m->where('status', 'active')
                    ->whereDate('starts_at', '<=', $today)
                    ->whereDate('ends_at', '>=', $today);
            })->count(),
            'none' => AqwaUser::whereDoesntHave('memberships')->count(),
        ];

        return view('admin.aqwa.member.index', compact('members', 'hitung'));
    }

    public function show(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $memberships = AqwaMembership::with('plan')
            ->where('user_id', $user->id)
            ->orderByDesc('starts_at')
            ->get();

        $orders = AqwaOrder::with('plan')
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(20)
            ->get();

        $attendances = AqwaAttendance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at')
            ->limit(20)
            ->get();

        $status = $this->attendance->todayStatus($user);

        $documents = AqwaMemberDocument::query()
            ->where('user_id', $user->id)
            ->orderByDesc('sequence')
            ->get();

        $statistik = [
            'total_kunjungan' => AqwaAttendance::where('user_id', $user->id)->count(),
            'total_order' => AqwaOrder::where('user_id', $user->id)->count(),
            'total_belanja' => (int) AqwaOrder::where('user_id', $user->id)->where('status', 'paid')->sum('total'),
        ];

        // Data karyawan kalau akun ini terhubung ke NIK.
        $employeeLink = \App\Models\Aqwa\AqwaEmployeeLink::where('user_id', $user->id)->first();
        $employee = $employeeLink
            ? (app(\App\Services\Aqwa\AqwaEmployeeService::class)->byNiks([$employeeLink->nik])[$employeeLink->nik] ?? null)
            : null;

        // Riwayat tagihan KPK (pesanan dengan NIK) untuk pemantauan bulanan.
        $kpkOrders = AqwaOrder::with('plan')
            ->where('user_id', $user->id)
            ->whereNotNull('employee_nik')
            ->orderByDesc('created_at')
            ->limit(24)
            ->get();

        return view('admin.aqwa.member.show', compact(
            'user',
            'memberships',
            'orders',
            'attendances',
            'status',
            'statistik',
            'documents',
            'employeeLink',
            'employee',
            'kpkOrders'
        ));
    }

    public function update(Request $request, int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:aq_users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20', new \App\Rules\PhoneNumberRule, 'unique:aq_users,phone,'.$user->id],
            'gender' => ['nullable', 'in:ikhwan,akhwat'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_name' => ['nullable', 'string', 'max:255'],
            'emergency_relation' => ['nullable', 'string', 'max:60'],
            'emergency_phone' => ['nullable', 'string', 'max:20', new \App\Rules\PhoneNumberRule],
        ]);

        $user->update($data);

        return back()->with('success', 'Data member diperbarui.');
    }

    /**
     * Unduh dokumen keanggotaan (PDF) dari sisi admin.
     */
    public function downloadDocument(int $id)
    {
        $document = AqwaMemberDocument::with('user')->findOrFail($id);

        $user = $document->user;

        abort_unless($user, 404, 'Member tidak ditemukan.');

        $pdf = app(\App\Services\Aqwa\AqwaMemberDocumentPdfService::class)->pdf($user, $document);

        $filename = 'surat-pernyataan-aqwa-'
            .preg_replace('/[^A-Za-z0-9]/', '', (string) $document->member_code_label)
            .'-'.$document->document_number.'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Pratinjau dokumen (inline PDF).
     */
    public function previewDocument(int $id)
    {
        $document = AqwaMemberDocument::with('user')->findOrFail($id);

        $user = $document->user;

        abort_unless($user, 404, 'Member tidak ditemukan.');

        $pdf = app(\App\Services\Aqwa\AqwaMemberDocumentPdfService::class)->pdf($user, $document);

        return $pdf->stream('surat-pernyataan-aqwa.pdf');
    }

    /**
     * Simpan foto member (diambil admin saat kunjungan pertama).
     */
    public function uploadPhoto(Request $request, int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'photo' => ['nullable', 'string'],
            'photo_file' => ['nullable', 'image', 'max:8192', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'photo_file.image' => 'File harus berupa gambar.',
            'photo_file.max' => 'Ukuran foto maksimal 8 MB.',
        ]);

        $raw = (string) ($data['photo'] ?? '');

        // Terima data URL (dari kamera) atau file upload.
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $raw, $m)) {
            $binary = base64_decode(substr($raw, strlen($m[0])), true);

            if ($binary === false || strlen($binary) < 1000) {
                return back()->with('error', 'Foto kosong. Silakan ambil ulang.');
            }

            $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        } elseif ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $binary = @file_get_contents($file->getRealPath());

            if ($binary === false || strlen($binary) < 1000) {
                return back()->with('error', 'File foto tidak bisa dibaca. Coba file lain.');
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? ($ext === 'jpeg' ? 'jpg' : $ext) : 'jpg';
        } else {
            return back()->with('error', 'Pilih foto dari perangkat atau ambil lewat kamera.');
        }

        $dir = public_path('assets/img/aqwa/members');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'member-'.$user->id.'-'.now('Asia/Jakarta')->format('YmdHis').'.'.$ext;
        file_put_contents($dir.'/'.$filename, $binary);

        $path = 'assets/img/aqwa/members/'.$filename;

        // Hapus foto lama.
        if ($user->member_photo_path) {
            $old = public_path(ltrim($user->member_photo_path, '/'));

            if (is_file($old)) {
                @unlink($old);
            }
        }

        $user->update([
            'member_photo_path' => $path,
            'member_photo_url' => asset($path),
            'member_photo_at' => now('Asia/Jakarta'),
        ]);

        // Tandai dokumen lengkap kalau tanda tangan juga sudah ada.
        if ($user->hasCompleteDocuments() && $user->documents_completed_at === null) {
            $user->update(['documents_completed_at' => now('Asia/Jakarta')]);
        }

        return back()->with('success', 'Foto member tersimpan.');
    }

    /**
     * Hapus foto member (supaya bisa diambil ulang).
     */
    public function deletePhoto(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        if ($user->member_photo_path) {
            $old = public_path(ltrim($user->member_photo_path, '/'));

            if (is_file($old)) {
                @unlink($old);
            }
        }

        $user->update([
            'member_photo_path' => null,
            'member_photo_url' => null,
            'member_photo_at' => null,
            'documents_completed_at' => null,
        ]);

        return back()->with('success', 'Foto member dihapus. Presensi diblokir sampai foto diambil ulang.');
    }

    /**
     * Simpan tanda tangan yang digores langsung dari halaman admin.
     *
     * Dipakai kalau member tidak bisa tanda tangan sendiri di aplikasi AQWA
     * (mis. tidak punya HP saat mendaftar di gym). Formatnya sama dengan yang
     * dikirim aplikasi aqwa: data URL PNG dari canvas.
     */
    public function uploadSignature(Request $request, int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'signature' => ['required', 'string'],
        ], [
            'signature.required' => 'Tanda tangan wajib diisi. Silakan coret di area yang disediakan.',
        ]);

        $raw = (string) $data['signature'];

        if (! preg_match('/^data:image\/(png|jpeg);base64,/', $raw, $m)) {
            return back()->with('error', 'Format tanda tangan tidak dikenali. Coba coret ulang.');
        }

        $binary = base64_decode(substr($raw, strlen($m[0])), true);

        if ($binary === false || strlen($binary) < 500) {
            return back()->with('error', 'Tanda tangan kosong. Silakan coret di area yang disediakan.');
        }

        $dir = public_path('assets/img/aqwa/signatures');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'signature-'.$user->id.'-'.now('Asia/Jakarta')->format('YmdHis').'.png';
        file_put_contents($dir.'/'.$filename, $binary);

        $path = 'assets/img/aqwa/signatures/'.$filename;

        // Hapus tanda tangan lama (bisa di public/ atau storage/ dari aqwa).
        if ($user->signature_path) {
            foreach ([
                public_path(ltrim($user->signature_path, '/')),
                storage_path('app/public/'.ltrim($user->signature_path, '/')),
            ] as $old) {
                if (is_file($old)) {
                    @unlink($old);
                }
            }
        }

        $user->update([
            'signature_path' => $path,
            'signature_url' => asset($path),
            'signature_signed_at' => now('Asia/Jakarta'),
        ]);

        if ($user->hasCompleteDocuments() && $user->documents_completed_at === null) {
            $user->update(['documents_completed_at' => now('Asia/Jakarta')]);
        }

        return back()->with('success', 'Tanda tangan tersimpan.');
    }

    /**
     * Hapus tanda tangan member (supaya bisa tanda tangan ulang).
     */
    public function deleteSignature(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        if ($user->signature_path) {
            $old = public_path(ltrim($user->signature_path, '/'));

            if (is_file($old)) {
                @unlink($old);
            }

            $storage = storage_path('app/public/'.ltrim($user->signature_path, '/'));

            if (is_file($storage)) {
                @unlink($storage);
            }
        }

        $user->update([
            'signature_path' => null,
            'signature_url' => null,
            'signature_signed_at' => null,
            'documents_completed_at' => null,
        ]);

        return back()->with('success', 'Tanda tangan dihapus. Member perlu tanda tangan ulang.');
    }

    public function resetPassword(Request $request, int $id)    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
            'password_set_at' => now(),
        ]);

        return back()->with('success', 'Password member berhasil direset.');
    }

    public function destroy(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $user->delete();

        return redirect()
            ->route('admin.aqwa.member.index')
            ->with('success', 'Member dihapus.');
    }
}
