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
