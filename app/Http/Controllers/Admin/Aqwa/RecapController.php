<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Services\Aqwa\AqwaRecapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap Penerimaan Member AQWA GYM.
 *
 * Format mengikuti file resmi "Format Rekap Penerimaan Gym.xlsx" yang
 * dipakai untuk setoran ke HCD, baik di halaman maupun saat export.
 */
class RecapController extends Controller
{
    public function __construct(protected AqwaRecapService $recap) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);

        $rows = $this->recap->rows($from, $to);

        return view('admin.aqwa.recap.index', [
            'rows' => $rows,
            'gymRows' => $this->recap->gymRows($rows),
            'ptRows' => $this->recap->ptRows($rows),
            'summary' => $this->recap->summary($rows),
            'from' => $from,
            'to' => $to,
            'periodLabel' => $this->recap->periodLabel($from, $to),
        ]);
    }

    /**
     * Export Excel: sheet Gym dan sheet PT terpisah.
     */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->recap->rows($from, $to);
        $summary = $this->recap->summary($rows);
        $periodLabel = $this->recap->periodLabel($from, $to);

        $book = new Spreadsheet();
        $book->removeSheetByIndex(0);

        // ---------- SHEET 1: GYM ----------
        $gymSheet = $book->createSheet();
        $gymSheet->setTitle('Gym');

        $this->writeGymSheet(
            $gymSheet,
            $this->recap->gymRows($rows),
            $summary,
            $periodLabel,
        );

        // ---------- SHEET 2: PERSONAL TRAINER ----------
        $ptSheet = $book->createSheet();
        $ptSheet->setTitle('Personal Trainer');

        $this->writePtSheet(
            $ptSheet,
            $this->recap->ptRows($rows),
            $summary,
            $periodLabel,
        );

        $book->setActiveSheetIndex(0);

        $filename = 'Rekap-Penerimaan-AQWA-'
            .$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Tulis sheet rekap Gym (format asli HCD).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $summary
     */
    protected function writeGymSheet($sheet, $rows, array $summary, string $periodLabel): void
    {
        // ---------- JUDUL ----------
        $titles = [
            1 => 'REKAP PENERIMAAN',
            2 => 'MEMBER AQWA GYM',
            3 => 'SPORTAINMENT RABBANI',
        ];

        foreach ($titles as $row => $text) {
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", $text);
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font' => ['name' => 'Cambria', 'size' => 14, 'bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(18);
        }

        // ---------- PERIODE ----------
        $sheet->setCellValue('A4', 'Periode : '.$periodLabel);
        $sheet->getStyle('A4')->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11],
        ]);

        // ---------- HEADER TABEL ----------
        $headers = [
            'A' => 'No',
            'B' => 'Tanggal Daftar',
            'C' => 'Tanggal Gabung',
            'D' => 'Nama Lengkap',
            'E' => 'Ikhwan / Akhwat',
            'F' => 'Nomor HP',
            'G' => 'Paket Member',
            'H' => 'Nominal',
            'I' => 'Waktu Latihan',
        ];

        $headerRow = 6;

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }

        $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11, 'bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9D9D9'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $sheet->getRowDimension($headerRow)->setRowHeight(29.45);

        // ---------- ISI ----------
        $row = $headerRow + 1;
        $no = 1;

        foreach ($rows as $item) {
            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $item['registered_at']?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("C{$row}", $item['joined_at']?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("D{$row}", $item['name']);
            $sheet->setCellValue("E{$row}", $item['gender_label']);
            $sheet->setCellValue("F{$row}", $item['phone']);
            $sheet->setCellValue("G{$row}", $item['plan']);
            $sheet->setCellValue("H{$row}", $item['gym_amount']);
            $sheet->setCellValue("I{$row}", $item['training_time']);

            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
                'font' => ['name' => 'Cambria', 'size' => 11],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ]);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode('#,##0');

            $row++;
        }

        // ---------- TOTAL ----------
        $totalRow = $row;

        $sheet->mergeCells("A{$totalRow}:G{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL GYM ('.$rows->count().' transaksi)');
        $sheet->setCellValue("H{$totalRow}", $summary['gym']);
        $sheet->setCellValue("I{$totalRow}", '');

        $sheet->getStyle("A{$totalRow}:I{$totalRow}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11, 'bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

        // ---------- LEBAR KOLOM ----------
        $widths = [
            'A' => 4.0,
            'B' => 17.14,
            'C' => 17.14,
            'D' => 24.0,
            'E' => 15.0,
            'F' => 16.0,
            'G' => 17.86,
            'H' => 14.0,
            'I' => 17.14,
        ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }

    /**
     * Tulis sheet rekap Personal Trainer.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $summary
     */
    protected function writePtSheet($sheet, $rows, array $summary, string $periodLabel): void
    {
        $titles = [
            1 => 'REKAP PENERIMAAN',
            2 => 'PERSONAL TRAINER AQWA GYM',
            3 => 'SPORTAINMENT RABBANI',
        ];

        foreach ($titles as $row => $text) {
            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", $text);
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font' => ['name' => 'Cambria', 'size' => 14, 'bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(18);
        }

        $sheet->setCellValue('A4', 'Periode : '.$periodLabel);
        $sheet->getStyle('A4')->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11],
        ]);

        $headers = [
            'A' => 'No',
            'B' => 'Tanggal Daftar',
            'C' => 'Tanggal Lunas',
            'D' => 'Nama Lengkap',
            'E' => 'Ikhwan / Akhwat',
            'F' => 'Nomor HP',
            'G' => 'Paket PT',
            'H' => 'Nominal',
        ];

        $headerRow = 6;

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }

        $sheet->getStyle("A{$headerRow}:H{$headerRow}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11, 'bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E4DCF5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $sheet->getRowDimension($headerRow)->setRowHeight(29.45);

        $row = $headerRow + 1;
        $no = 1;

        foreach ($rows as $item) {
            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $item['registered_at']?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("C{$row}", $item['paid_at']?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("D{$row}", $item['name']);
            $sheet->setCellValue("E{$row}", $item['gender_label']);
            $sheet->setCellValue("F{$row}", $item['phone']);
            $sheet->setCellValue("G{$row}", $item['pt_plan']);
            $sheet->setCellValue("H{$row}", $item['pt_amount']);

            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray([
                'font' => ['name' => 'Cambria', 'size' => 11],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ]);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode('#,##0');

            $row++;
        }

        $totalRow = $row;

        $sheet->mergeCells("A{$totalRow}:G{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL PT ('.$rows->count().' transaksi)');
        $sheet->setCellValue("H{$totalRow}", $summary['pt']);

        $sheet->getStyle("A{$totalRow}:H{$totalRow}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11, 'bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

        $widths = [
            'A' => 4.0,
            'B' => 17.14,
            'C' => 17.14,
            'D' => 24.0,
            'E' => 15.0,
            'F' => 16.0,
            'G' => 20.0,
            'H' => 14.0,
        ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }

    /**
     * Rentang tanggal dari query, default bulan berjalan.
     *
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
}
