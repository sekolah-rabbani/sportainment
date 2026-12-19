<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Services\Aqwa\AqwaRecapDataService;
use App\Support\AqwaRecapExcel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap Presensi, Member, dan KPK — halaman + export Excel.
 *
 * Semua memakai AqwaRecapExcel supaya layout konsisten dengan format
 * resmi HCD (judul Cambria 14 bold, header abu-abu, border tipis).
 */
class RecapDataController extends Controller
{
    public function __construct(protected AqwaRecapDataService $data) {}

    /* ==================================================================
     | PRESENSI
     | ================================================================== */

    public function attendance(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->attendanceRows($from, $to);
        $byMember = $this->data->attendanceByMember($from, $to);

        return view('admin.aqwa.recap.attendance', [
            'rows' => $rows,
            'byMember' => $byMember,
            'summary' => $this->data->attendanceSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function attendanceExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->attendanceRows($from, $to);
        $summary = $this->data->attendanceSummary($rows);
        $periodLabel = $this->data->periodLabel($from, $to);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP PRESENSI', 'MEMBER AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Tanggal', 'Nama Lengkap', 'Kode Member', 'Ikhwan / Akhwat', 'Nomor HP', 'Masuk', 'Keluar', 'Durasi', 'Sumber'],
            widths: [4, 12, 24, 15, 15, 16, 9, 9, 11, 10],
            sheetTitle: 'Presensi',
        );

        $excel->period($periodLabel)->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'],
                $row['date']?->format('d/m/Y'),
                $row['name'],
                $row['member_code'],
                $row['gender_label'],
                $row['phone'],
                $row['checked_in'],
                $row['checked_out'],
                $row['duration_label'],
                $row['source'],
            ], align: ['center', 'center', 'left', 'center', 'center', 'left', 'center', 'center', 'center', 'center']);
        }

        $excel->total([
            'TOTAL', $summary['visits'].' kunjungan', $summary['members'].' member', '', '', '', '', '',
            $this->data->durationLabel($summary['avg_minutes']).' rata-rata', '',
        ]);

        return $this->download($excel->build(), 'Rekap-Presensi-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | PRESENSI SESI PERSONAL TRAINER
     | ================================================================== */

    public function ptAttendance(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->ptAttendanceRows($from, $to);

        return view('admin.aqwa.recap.pt-attendance', [
            'rows' => $rows,
            'byMember' => $this->data->ptAttendanceByMember($from, $to),
            'byTrainer' => $this->data->ptAttendanceByTrainer($from, $to),
            'summary' => $this->data->ptAttendanceSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function ptAttendanceExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->ptAttendanceRows($from, $to);
        $byMember = $this->data->ptAttendanceByMember($from, $to);
        $byTrainer = $this->data->ptAttendanceByTrainer($from, $to);
        $summary = $this->data->ptAttendanceSummary($rows);
        $periodLabel = $this->data->periodLabel($from, $to);

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->removeSheetByIndex(0);

        // ---------- SHEET 1: DETAIL SESI ----------
        $detail = new AqwaRecapExcel(
            titles: ['REKAP PRESENSI SESI PERSONAL TRAINER', 'AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Tanggal', 'Jam', 'Nama Lengkap', 'Kode Member', 'Ikhwan / Akhwat', 'Nomor HP', 'Personal Trainer', 'Paket PT', 'Masuk', 'Keluar', 'Durasi', 'Sesi', 'Status'],
            widths: [4, 12, 14, 24, 15, 15, 16, 20, 18, 9, 9, 11, 8, 12],
            sheetTitle: 'Detail Sesi',
            book: $book,
        );

        $detail->period($periodLabel)->header();

        foreach ($rows as $row) {
            $detail->row([
                $row['no'],
                $row['date']?->format('d/m/Y'),
                str_replace('–', '-', $row['time_range']),
                $row['name'],
                $row['member_code'],
                $row['gender_label'],
                $row['phone'],
                $row['trainer'],
                $row['package'],
                $row['checked_in'],
                $row['checked_out'],
                $row['duration_label'],
                $row['sessions_used'],
                $row['status_label'],
            ], align: ['center', 'center', 'center', 'left', 'center', 'center', 'left', 'left', 'left', 'center', 'center', 'center', 'center', 'center']);
        }

        $detail->total([
            'TOTAL', $summary['total'].' presensi', '', $summary['members'].' member', '', '', '',
            $summary['trainers'].' PT', '', '', '', $this->data->durationLabel($summary['avg_minutes']).' rata-rata',
            $summary['sessions_used'].' sesi', '',
        ]);

        $detail->build();

        // ---------- SHEET 2: PER MEMBER ----------
        $perMember = new AqwaRecapExcel(
            titles: ['REKAP SESI PT PER MEMBER', 'AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Nama Lengkap', 'Kode Member', 'Ikhwan / Akhwat', 'Nomor HP', 'Personal Trainer', 'Paket PT', 'Presensi', 'Sesi Terpakai', 'Selesai', 'Tidak Hadir', 'Sesi Pertama', 'Sesi Terakhir', 'Total Durasi'],
            widths: [4, 24, 15, 15, 16, 20, 18, 9, 12, 9, 11, 13, 13, 13],
            sheetTitle: 'Per Member',
            book: $book,
        );

        $perMember->period($periodLabel)->header();

        foreach ($byMember as $i => $row) {
            $perMember->row([
                $i + 1,
                $row['name'],
                $row['member_code'],
                $row['gender_label'],
                $row['phone'],
                $row['trainer'],
                $row['package'],
                $row['sessions'],
                $row['sessions_used'],
                $row['done'],
                $row['missed'],
                $row['first_session']?->format('d/m/Y'),
                $row['last_session']?->format('d/m/Y'),
                $row['total_label'],
            ], align: ['center', 'left', 'center', 'center', 'left', 'left', 'left', 'center', 'center', 'center', 'center', 'center', 'center', 'center']);
        }

        $perMember->total([
            'TOTAL', $byMember->count().' member', '', '', '', '', '',
            $byMember->sum('sessions'), $byMember->sum('sessions_used'), $byMember->sum('done'), $byMember->sum('missed'), '', '', '',
        ]);

        $perMember->build();

        // ---------- SHEET 3: PER TRAINER ----------
        $perTrainer = new AqwaRecapExcel(
            titles: ['REKAP SESI PT PER TRAINER', 'AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Personal Trainer', 'Presensi', 'Sesi Terpakai', 'Selesai', 'Tidak Hadir', 'Member', 'Total Durasi'],
            widths: [4, 26, 10, 12, 10, 12, 10, 14],
            sheetTitle: 'Per Trainer',
            book: $book,
        );

        $perTrainer->period($periodLabel)->header();

        foreach ($byTrainer as $i => $row) {
            $perTrainer->row([
                $i + 1,
                $row['trainer'],
                $row['sessions'],
                $row['sessions_used'],
                $row['done'],
                $row['missed'],
                $row['members'],
                $row['total_label'],
            ], align: ['center', 'left', 'center', 'center', 'center', 'center', 'center', 'center']);
        }

        $perTrainer->total([
            'TOTAL', $byTrainer->count().' PT', $byTrainer->sum('sessions'), $byTrainer->sum('sessions_used'),
            $byTrainer->sum('done'), $byTrainer->sum('missed'), '', '',
        ]);

        $perTrainer->build();

        $book->setActiveSheetIndex(0);

        return $this->download($book, 'Rekap-Presensi-PT-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | MEMBER
     | ================================================================== */
    public function members(Request $request)
    {
        $rows = $this->data->memberRows();

        return view('admin.aqwa.recap.members', [
            'rows' => $rows,
            'summary' => $this->data->memberSummary($rows),
        ]);
    }

    public function membersExport(): StreamedResponse
    {
        $rows = $this->data->memberRows();
        $summary = $this->data->memberSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP MEMBER', 'AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Nama Lengkap', 'Kode Member', 'Ikhwan / Akhwat', 'Nomor HP', 'Email', 'Tanggal Daftar', 'Paket', 'Status', 'Berakhir', 'Kunjungan', 'Total Belanja'],
            widths: [4, 24, 15, 15, 16, 26, 14, 14, 14, 12, 11, 15],
            sheetTitle: 'Member',
        );

        $excel->period('Data per '.Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'))->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'],
                $row['name'],
                $row['member_code'],
                $row['gender_label'],
                $row['phone'],
                $row['email'],
                $row['joined_at']?->format('d/m/Y'),
                $row['plan'],
                $row['membership_status'],
                $row['membership_ends']?->format('d/m/Y') ?? '-',
                $row['visits'],
                $row['total_spend'],
            ], align: ['center', 'left', 'center', 'center', 'left', 'left', 'center', 'left', 'center', 'center', 'center', 'right'],
                formats: ['', '', '', '', '', '', '', '', '', '', '#,##0', '#,##0']);
        }

        $excel->total([
            'TOTAL', $summary['total'].' member', '', '', '', '', '', '', $summary['active'].' aktif', '', '', $summary['spend'],
        ], formats: ['', '', '', '', '', '', '', '', '', '', '', '#,##0']);

        return $this->download($excel->build(), 'Rekap-Member-'.Carbon::now('Asia/Jakarta')->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | KPK
     | ================================================================== */

    public function kpk(Request $request)
    {
        $period = $this->kpkPeriod($request);

        $rows = $this->data->kpkRows($period);

        return view('admin.aqwa.recap.kpk', [
            'rows' => $rows,
            'summary' => $this->data->kpkSummary($rows),
            'period' => $period,
            'periods' => $this->availableKpkPeriods(),
        ]);
    }

    public function kpkExport(Request $request): StreamedResponse
    {
        $period = $this->kpkPeriod($request);

        $rows = $this->data->kpkRows($period);
        $summary = $this->data->kpkSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP TAGIHAN KPK', 'KARYAWAN YAYASAN RABBANI', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'NIK', 'Nama Karyawan', 'Akun AQWA', 'Jumlah Pesanan', 'Total Tagihan', 'Sudah Lunas', 'Belum Lunas'],
            widths: [4, 18, 26, 30, 15, 16, 16, 16],
            sheetTitle: 'KPK',
        );

        $excel->period($period)->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'],
                $row['nik'],
                $row['employee_name'],
                $row['accounts'],
                $row['orders'],
                $row['total'],
                $row['paid'],
                $row['unpaid'],
            ], align: ['center', 'center', 'left', 'left', 'center', 'right', 'right', 'right'],
                formats: ['', '', '', '', '#,##0', '#,##0', '#,##0', '#,##0']);
        }

        $excel->total([
            'TOTAL', $summary['nik'].' NIK', '', '', $summary['orders'], $summary['total'], $summary['paid'], $summary['unpaid'],
        ], formats: ['', '', '', '', '#,##0', '#,##0', '#,##0', '#,##0']);

        return $this->download($excel->build(), 'Rekap-KPK-'.$period.'.xlsx');
    }

    /* ==================================================================
     | VOUCHER
     | ================================================================== */

    public function vouchers(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->voucherRows($from, $to);

        return view('admin.aqwa.recap.vouchers', [
            'rows' => $rows,
            'summary' => $this->data->voucherSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function vouchersExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->voucherRows($from, $to);
        $summary = $this->data->voucherSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP PEMAKAIAN VOUCHER', 'MEMBER AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Kode Voucher', 'Nama', 'Tipe', 'Sumber', 'Pemakaian', 'Total Diskon', 'Pendapatan', 'Member'],
            widths: [4, 18, 22, 22, 12, 12, 15, 15, 30],
            sheetTitle: 'Voucher',
        );

        $excel->period($this->data->periodLabel($from, $to))->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'], $row['code'], $row['name'], $row['type_label'], $row['source'],
                $row['used'], $row['discount'], $row['revenue'], $row['members'],
            ], align: ['center', 'center', 'left', 'left', 'center', 'center', 'right', 'right', 'left'],
                formats: ['', '', '', '', '', '#,##0', '#,##0', '#,##0', '']);
        }

        $excel->total([
            'TOTAL', $summary['codes'].' kode', '', '', '', $summary['used'], $summary['discount'], $summary['revenue'], '',
        ], formats: ['', '', '', '', '', '#,##0', '#,##0', '#,##0', '']);

        return $this->download($excel->build(), 'Rekap-Voucher-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | REFERRAL
     | ================================================================== */

    public function referrals(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->referralRows($from, $to);

        return view('admin.aqwa.recap.referrals', [
            'rows' => $rows,
            'summary' => $this->data->referralSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function referralsExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->referralRows($from, $to);
        $summary = $this->data->referralSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP REFERRAL', 'MEMBER AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Tanggal', 'Pengajak', 'Kode Pengajak', 'Diajak', 'Kode Diajak', 'Kode Dipakai', 'Status', 'Voucher Diberikan'],
            widths: [4, 12, 22, 15, 22, 15, 18, 16, 18],
            sheetTitle: 'Referral',
        );

        $excel->period($this->data->periodLabel($from, $to))->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'], $row['date']?->format('d/m/Y'), $row['referrer'], $row['referrer_code'],
                $row['referee'], $row['referee_code'], $row['code_used'], $row['status'], $row['voucher_code'],
            ], align: ['center', 'center', 'left', 'center', 'left', 'center', 'center', 'center', 'center']);
        }

        $excel->total([
            'TOTAL', $summary['total'].' referral', '', '', '', '', '', $summary['rewarded'].' diberi hadiah', '',
        ]);

        return $this->download($excel->build(), 'Rekap-Referral-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | PENDAPATAN PER METODE
     | ================================================================== */

    public function revenue(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->revenueRows($from, $to);

        return view('admin.aqwa.recap.revenue', [
            'rows' => $rows,
            'summary' => $this->data->revenueSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function revenueExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->revenueRows($from, $to);
        $summary = $this->data->revenueSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP PENDAPATAN', 'PER METODE PEMBAYARAN', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Metode Pembayaran', 'Jumlah Pesanan', 'Bruto', 'Diskon', 'Netto', 'Paket'],
            widths: [4, 30, 15, 16, 15, 16, 30],
            sheetTitle: 'Pendapatan',
        );

        $excel->period($this->data->periodLabel($from, $to))->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['method'], $row['orders'], $row['gross'], $row['discount'], $row['net'], $row['plans'],
            ], align: ['left', 'center', 'right', 'right', 'right', 'left'],
                formats: ['', '#,##0', '#,##0', '#,##0', '#,##0', '']);
        }

        $excel->total([
            'TOTAL', $summary['orders'], $summary['gross'], $summary['discount'], $summary['net'], '',
        ], formats: ['', '#,##0', '#,##0', '#,##0', '#,##0', '']);

        return $this->download($excel->build(), 'Rekap-Pendapatan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | MEMBER AKAN KADALUWARSA
     | ================================================================== */

    public function expiring(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->expiringRows($from, $to);

        return view('admin.aqwa.recap.expiring', [
            'rows' => $rows,
            'summary' => $this->data->expiringSummary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->data->periodLabel($from, $to),
        ]);
    }

    public function expiringExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->data->expiringRows($from, $to);
        $summary = $this->data->expiringSummary($rows);

        $excel = new AqwaRecapExcel(
            titles: ['REKAP MEMBER AKAN KADALUWARSA', 'MEMBER AQWA GYM', 'SPORTAINMENT RABBANI'],
            headers: ['No', 'Nama Lengkap', 'Kode Member', 'Ikhwan / Akhwat', 'Nomor HP', 'Paket', 'Mulai', 'Berakhir', 'Sisa Hari', 'Status'],
            widths: [4, 24, 15, 15, 16, 14, 12, 12, 11, 14],
            sheetTitle: 'Kadaluwarsa',
        );

        $excel->period($this->data->periodLabel($from, $to))->header();

        foreach ($rows as $row) {
            $excel->row([
                $row['no'], $row['name'], $row['member_code'], $row['gender_label'], $row['phone'],
                $row['plan'], $row['starts_at']?->format('d/m/Y'), $row['ends_at']?->format('d/m/Y'),
                $row['days_left'], $row['status'],
            ], align: ['center', 'left', 'center', 'center', 'left', 'left', 'center', 'center', 'center', 'center'],
                formats: ['', '', '', '', '', '', '', '', '#,##0', '']);
        }

        $excel->total([
            'TOTAL', $summary['total'].' member', '', '', '', '', '', '', '', $summary['this_week'].' habis minggu ini',
        ], formats: ['', '', '', '', '', '', '', '', '', '']);

        return $this->download($excel->build(), 'Rekap-Kadaluwarsa-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx');
    }

    /* ==================================================================
     | BANTUAN
     | ================================================================== */

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function period(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');

        $from = $request->filled('dari')
            ? Carbon::parse($request->query('dari'), 'Asia/Jakarta')->startOfDay()
            : $now->copy()->startOfMonth();

        $to = $request->filled('sampai')
            ? Carbon::parse($request->query('sampai'), 'Asia/Jakarta')->endOfDay()
            : $now->copy()->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    protected function kpkPeriod(Request $request): string
    {
        $period = (string) $request->query('periode', Carbon::now('Asia/Jakarta')->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $period) ? $period : Carbon::now('Asia/Jakarta')->format('Y-m');
    }

    /**
     * @return array<int, string>
     */
    protected function availableKpkPeriods(): array
    {
        return \App\Models\Aqwa\AqwaOrder::whereNotNull('kpk_period')
            ->distinct()
            ->orderByDesc('kpk_period')
            ->pluck('kpk_period')
            ->all();
    }

    protected function download(\PhpOffice\PhpSpreadsheet\Spreadsheet $book, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
