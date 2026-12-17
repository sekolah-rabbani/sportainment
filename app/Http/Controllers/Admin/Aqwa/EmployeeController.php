<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaEmployeeLink;
use App\Models\Aqwa\AqwaOrder;
use App\Services\Aqwa\AqwaEmployeeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelolaan relasi NIK karyawan dengan akun AQWA + rekap KPK.
 *
 * Dipakai untuk:
 *  - melihat akun AQWA mana saja yang terhubung ke satu NIK,
 *  - memantau pesanan KPK yang belum diverifikasi,
 *  - menarik rekap bulanan untuk disetor ke HCD.
 */
class EmployeeController extends Controller
{
    public function __construct(protected AqwaEmployeeService $employees) {}

    public function index(Request $request)
    {
        $keyword = trim((string) $request->query('q', ''));

        $links = AqwaEmployeeLink::with('user')
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('nik', 'like', '%'.$keyword.'%')
                        ->orWhere('employee_name', 'like', '%'.$keyword.'%')
                        ->orWhereHas('user', function ($u) use ($keyword) {
                            $u->where('name', 'like', '%'.$keyword.'%')
                                ->orWhere('email', 'like', '%'.$keyword.'%');
                        });
                });
            })
            ->orderBy('nik')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        // Data karyawan terkini dari HR (status kontrak bisa berubah).
        $niks = $links->pluck('nik')->unique()->all();
        $karyawan = $this->employees->byNiks($niks);
        $emails = $this->employees->emailsByNiks($niks);

        // Kelompokkan per NIK supaya terlihat siapa saja pemakai satu NIK.
        $grouped = $links->getCollection()
            ->groupBy('nik')
            ->map(function ($rows, $nik) use ($karyawan, $emails) {
                $hr = $karyawan[$nik] ?? null;

                return [
                    'nik' => $nik,
                    'nama' => $hr->nama ?? $rows->first()->employee_name ?? '—',
                    'kontrak' => $hr ? (int) $hr->kontrak : null,
                    'email' => $emails[$nik] ?? $rows->first()->employee_email,
                    'accounts' => $rows,
                ];
            })
            ->values();

        // Pesanan KPK yang belum diverifikasi.
        //
        // Hanya pesanan yang relasinya MASIH BISA disetujui (pending atau
        // sudah approved). Pesanan yang relasinya ditolak tidak ditampilkan
        // di sini karena tidak bisa diverifikasi — muncul di bagian
        // "Pesanan KPK bermasalah" untuk ditolak/dibatalkan.
        $pending = AqwaOrder::with('user', 'plan')
            ->whereNotNull('employee_nik')
            ->where('status', 'unpaid')
            ->whereExists(function ($q) {
                $q->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('aq_employee_links')
                    ->whereColumn('aq_employee_links.user_id', 'aq_orders.user_id')
                    ->whereColumn('aq_employee_links.nik', 'aq_orders.employee_nik')
                    ->whereIn('aq_employee_links.status', [
                        AqwaEmployeeLink::STATUS_PENDING,
                        AqwaEmployeeLink::STATUS_APPROVED,
                    ]);
            })
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        // Pesanan KPK yang tidak bisa diverifikasi karena relasinya ditolak
        // atau tidak ditemukan. Perlu tindakan admin: tolak pesanannya.
        $blocked = AqwaOrder::with('user', 'plan')
            ->whereNotNull('employee_nik')
            ->where('status', 'unpaid')
            ->whereNotExists(function ($q) {
                $q->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('aq_employee_links')
                    ->whereColumn('aq_employee_links.user_id', 'aq_orders.user_id')
                    ->whereColumn('aq_employee_links.nik', 'aq_orders.employee_nik')
                    ->whereIn('aq_employee_links.status', [
                        AqwaEmployeeLink::STATUS_PENDING,
                        AqwaEmployeeLink::STATUS_APPROVED,
                    ]);
            })
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        // Relasi yang menunggu persetujuan admin.
        $pendingLinks = AqwaEmployeeLink::with('user')
            ->where('status', AqwaEmployeeLink::STATUS_PENDING)
            ->orderBy('created_at')
            ->get();

        // Ringkasan perpanjangan: untuk setiap akun yang terhubung ke NIK,
        // tampilkan membership terakhir supaya admin tahu siapa yang perlu
        // diperpanjang bulan depan (dan siapa yang tidak).
        $linkedUserIds = AqwaEmployeeLink::pluck('user_id')->all();

        $membershipByUser = \App\Models\Aqwa\AqwaMembership::query()
            ->whereIn('user_id', $linkedUserIds)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('ends_at')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->first());

        // Pesanan perpanjangan yang belum dibayar (dibuat admin).
        $renewalPending = AqwaOrder::with('user', 'plan')
            ->where('status', 'unpaid')
            ->whereNotNull('employee_nik')
            ->where('meta->created_by_admin', true)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('admin.aqwa.employee.index', [
            'grouped' => $grouped,
            'links' => $links,
            'keyword' => $keyword,
            'pending' => $pending,
            'blocked' => $blocked,
            'pendingLinks' => $pendingLinks,
            'membershipByUser' => $membershipByUser,
            'renewalPending' => $renewalPending,
            'period' => $this->currentPeriod(),
        ]);
    }

    /**
     * Rekap bulanan KPK untuk disetor ke HCD.
     */
    public function recap(Request $request)
    {
        $period = (string) $request->query('periode', $this->currentPeriod());

        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = $this->currentPeriod();
        }

        $orders = AqwaOrder::with('user', 'plan')
            ->whereNotNull('employee_nik')
            ->where('kpk_period', $period)
            ->orderBy('employee_nik')
            ->orderBy('id')
            ->get();

        $niks = $orders->pluck('employee_nik')->unique()->all();
        $karyawan = $this->employees->byNiks($niks);

        // Satu baris per NIK: total nilai yang akan dipotong dari gaji.
        $rows = $orders->groupBy('employee_nik')->map(function ($group, $nik) use ($karyawan) {
            $hr = $karyawan[$nik] ?? null;

            return [
                'nik' => $nik,
                'nama' => $hr->nama ?? $group->first()->employee_name ?? '—',
                'kontrak' => $hr ? (int) $hr->kontrak : null,
                'orders' => $group,
                'total' => (int) $group->sum('total'),
                'lunas' => (int) $group->where('status', 'paid')->sum('total'),
                'belum' => (int) $group->where('status', '!=', 'paid')->sum('total'),
            ];
        })->values();

        return view('admin.aqwa.employee.recap', [
            'period' => $period,
            'rows' => $rows,
            'orders' => $orders,
            'totalSemua' => (int) $orders->sum('total'),
            'totalLunas' => (int) $orders->where('status', 'paid')->sum('total'),
            'periods' => $this->availablePeriods(),
        ]);
    }

    /**
     * Unduh rekap bulanan sebagai CSV (bisa dibuka di Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $period = (string) $request->query('periode', $this->currentPeriod());

        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = $this->currentPeriod();
        }

        $orders = AqwaOrder::with('user', 'plan')
            ->whereNotNull('employee_nik')
            ->where('kpk_period', $period)
            ->orderBy('employee_nik')
            ->orderBy('id')
            ->get();

        $niks = $orders->pluck('employee_nik')->unique()->all();
        $karyawan = $this->employees->byNiks($niks);

        $filename = 'rekap-kpk-'.$period.'.csv';

        return Response::streamDownload(function () use ($orders, $karyawan) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Periode', 'NIK', 'Nama Karyawan', 'Status Kontrak',
                'Referensi', 'Pendaftar', 'Email Pendaftar', 'Paket',
                'Nilai KPK', 'Status Pesanan', 'Tanggal Pesanan', 'Tanggal Lunas',
            ]);

            foreach ($orders as $order) {
                $hr = $karyawan[$order->employee_nik] ?? null;

                fputcsv($out, [
                    $order->kpk_period,
                    $order->employee_nik,
                    $hr->nama ?? $order->employee_name,
                    $hr ? ((int) $hr->kontrak === 1 ? 'Aktif' : 'Tidak aktif') : 'Tidak ditemukan',
                    $order->reference,
                    $order->user?->name,
                    $order->user?->email,
                    $order->plan?->name,
                    (int) $order->total,
                    $order->status_label,
                    $order->created_at?->translatedFormat('d-m-Y H:i'),
                    $order->paid_at?->translatedFormat('d-m-Y H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Ubah relasi NIK ↔ akun: hubungan, NIK, atau status.
     *
     * Dipakai kalau admin salah menilai atau member salah memilih hubungan.
     * Admin memperbaiki langsung di sini — member TIDAK perlu checkout ulang.
     */
    public function updateLink(Request $request, int $id)
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:30'],
            'relation' => ['required', 'string', 'in:'.implode(',', array_keys(AqwaEmployeeLink::relationLabels()))],
            'status' => ['required', 'string', 'in:pending,approved,rejected'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'relation.required' => 'Hubungan wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        $link = AqwaEmployeeLink::findOrFail($id);

        $nik = strtoupper(preg_replace('/\s+/', '', trim($data['nik'])) ?? '');

        // NIK harus ada di data HR.
        $employee = $this->employees->byNiks([$nik])[$nik] ?? null;

        if (! $employee) {
            return back()->with('error', 'NIK '.$nik.' tidak ditemukan di data karyawan HR.');
        }

        // Kalau NIK dipindah, pastikan kuota NIK tujuan masih cukup.
        if ($nik !== $link->nik) {
            $others = AqwaEmployeeLink::where('nik', $nik)
                ->where('id', '!=', $link->id)
                ->where('status', '!=', AqwaEmployeeLink::STATUS_REJECTED)
                ->count();

            if ($others >= 2) {
                return back()->with('error', 'NIK '.$nik.' sudah dipakai '.$others
                    .' akun aktif (batas 2). Tidak bisa dipindah ke NIK itu.');
            }
        }

        // Status approved juga harus menghormati kuota.
        if ($data['status'] === AqwaEmployeeLink::STATUS_APPROVED) {
            $others = AqwaEmployeeLink::where('nik', $nik)
                ->where('id', '!=', $link->id)
                ->where('status', '!=', AqwaEmployeeLink::STATUS_REJECTED)
                ->count();

            if ($others >= 2) {
                return back()->with('error', 'Tidak bisa disetujui: NIK '.$nik
                    .' sudah dipakai '.$others.' akun aktif (batas 2).');
            }
        }

        $link->update([
            'nik' => $nik,
            'relation' => $data['relation'],
            'status' => $data['status'],
            'employee_name' => $employee->nama ?? $link->employee_name,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->user()?->email ?? 'admin',
            'review_note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Relasi akun '.($link->user?->name ?? '-')
            .' diperbarui: NIK '.$nik.', hubungan '.$link->relationLabel()
            .', status '.$link->statusLabel().'.');
    }

    /**
     * Setujui relasi NIK ↔ akun. Setelah ini pembayaran KPK boleh diverifikasi.
     */
    public function approveLink(Request $request, int $id)
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $link = AqwaEmployeeLink::findOrFail($id);

        $result = app(\App\Services\Aqwa\AqwaEmployeeService::class)
            ->approve($link, auth()->user()?->email ?? 'admin', $data['note'] ?? null);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', 'Relasi NIK '.$link->nik.' disetujui. KPK untuk akun ini sudah bisa diverifikasi.');
    }

    /**
     * Tolak relasi NIK ↔ akun. KPK tidak boleh dipakai sampai diubah lagi.
     */
    public function rejectLink(Request $request, int $id)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Alasan penolakan wajib diisi supaya member tahu.',
        ]);

        $link = AqwaEmployeeLink::findOrFail($id);

        $link->update([
            'status' => AqwaEmployeeLink::STATUS_REJECTED,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->user()?->email ?? 'admin',
            'review_note' => $data['note'],
        ]);

        return back()->with('success', 'Relasi NIK '.$link->nik.' ditolak.');
    }

    protected function currentPeriod(): string
    {
        return Carbon::now('Asia/Jakarta')->format('Y-m');
    }

    /**
     * @return array<int, string>
     */
    protected function availablePeriods(): array
    {
        return AqwaOrder::whereNotNull('kpk_period')
            ->distinct()
            ->orderByDesc('kpk_period')
            ->pluck('kpk_period')
            ->all();
    }
}
