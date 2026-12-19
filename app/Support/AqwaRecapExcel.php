<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Penulis Excel untuk semua rekap AQWA.
 *
 * Menjaga layout tetap sama dengan format resmi HCD:
 *  - 3 baris judul (Cambria 14 bold, merged, center)
 *  - 1 baris periode (Cambria 11)
 *  - 1 baris kosong
 *  - header tabel (Cambria 11 bold, fill abu-abu, center, border tipis)
 *  - baris data dengan border tipis
 *  - baris TOTAL opsional
 */
class AqwaRecapExcel
{
    protected Spreadsheet $book;

    protected Worksheet $sheet;

    protected int $row = 1;

    protected int $lastColumn;

    /**
     * @param  array<int, string>  $titles  Baris judul (1-3 baris)
     * @param  array<int, string>  $headers  Header tabel
     * @param  array<int, float>  $widths  Lebar kolom, index 0 = kolom A
     * @param  Spreadsheet|null  $book  Workbook yang sudah ada (untuk multi-sheet)
     */
    public function __construct(
        array $titles,
        protected array $headers,
        protected array $widths = [],
        protected string $sheetTitle = 'Rekap',
        ?Spreadsheet $book = null,
    ) {
        $this->lastColumn = count($headers);

        if ($book !== null) {
            // Tambahkan sheet baru ke workbook yang sudah ada.
            $this->book = $book;
            $this->sheet = $book->createSheet();
            $this->sheet->setTitle(mb_substr($sheetTitle, 0, 31));
        } else {
            $this->book = new Spreadsheet();
            $this->sheet = $this->book->getActiveSheet();
            $this->sheet->setTitle(mb_substr($sheetTitle, 0, 31));
        }

        $this->writeTitles($titles);
    }

    /**
     * Tulis baris judul (merged selebar tabel).
     *
     * @param  array<int, string>  $titles
     */
    protected function writeTitles(array $titles): void
    {
        $last = $this->columnLetter($this->lastColumn);

        foreach (array_values($titles) as $i => $text) {
            $row = $i + 1;

            $this->sheet->mergeCells("A{$row}:{$last}{$row}");
            $this->sheet->setCellValue("A{$row}", $text);
            $this->sheet->getStyle("A{$row}")->applyFromArray([
                'font' => ['name' => 'Cambria', 'size' => 14, 'bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $this->sheet->getRowDimension($row)->setRowHeight(18);
        }

        $this->row = count($titles) + 1;
    }

    /**
     * Tulis baris periode di bawah judul.
     */
    public function period(string $label): static
    {
        $this->sheet->setCellValue("A{$this->row}", 'Periode : '.$label);
        $this->sheet->getStyle("A{$this->row}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11],
        ]);

        // Satu baris kosong sebelum header.
        $this->row += 2;

        return $this;
    }

    /**
     * Tulis header tabel.
     */
    public function header(): static
    {
        foreach ($this->headers as $i => $label) {
            $this->sheet->setCellValue($this->columnLetter($i + 1).$this->row, $label);
        }

        $last = $this->columnLetter($this->lastColumn);

        $this->sheet->getStyle("A{$this->row}:{$last}{$this->row}")->applyFromArray([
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

        $this->sheet->getRowDimension($this->row)->setRowHeight(29.45);

        $this->row++;

        return $this;
    }

    /**
     * Tulis satu baris data.
     *
     * @param  array<int, mixed>  $values
     * @param  array<int, string>  $align  'left' | 'center' | 'right' per kolom
     * @param  array<int, string>  $formats  format angka per kolom (mis. '#,##0')
     */
    public function row(array $values, array $align = [], array $formats = []): static
    {
        foreach (array_values($values) as $i => $value) {
            $col = $this->columnLetter($i + 1);
            $cell = $col.$this->row;

            $this->sheet->setCellValue($cell, $value);

            if (isset($formats[$i]) && $formats[$i] !== '') {
                $this->sheet->getStyle($cell)->getNumberFormat()->setFormatCode($formats[$i]);
            }

            if (isset($align[$i])) {
                $this->sheet->getStyle($cell)->getAlignment()->setHorizontal(match ($align[$i]) {
                    'center' => Alignment::HORIZONTAL_CENTER,
                    'right' => Alignment::HORIZONTAL_RIGHT,
                    default => Alignment::HORIZONTAL_LEFT,
                });
            }
        }

        $last = $this->columnLetter($this->lastColumn);

        $this->sheet->getStyle("A{$this->row}:{$last}{$this->row}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $this->row++;

        return $this;
    }

    /**
     * Tulis baris TOTAL.
     *
     * @param  array<int, mixed>  $values  nilai per kolom (null = kosong)
     */
    public function total(array $values, array $formats = []): static
    {
        foreach (array_values($values) as $i => $value) {
            $col = $this->columnLetter($i + 1);
            $cell = $col.$this->row;

            $this->sheet->setCellValue($cell, $value);

            if (isset($formats[$i]) && $formats[$i] !== '') {
                $this->sheet->getStyle($cell)->getNumberFormat()->setFormatCode($formats[$i]);
            }
        }

        $last = $this->columnLetter($this->lastColumn);

        $this->sheet->getStyle("A{$this->row}:{$last}{$this->row}")->applyFromArray([
            'font' => ['name' => 'Cambria', 'size' => 11, 'bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $this->row++;

        return $this;
    }

    /**
     * Terapkan lebar kolom lalu kembalikan spreadsheet.
     */
    public function build(): Spreadsheet
    {
        foreach ($this->widths as $i => $width) {
            $this->sheet->getColumnDimension($this->columnLetter($i + 1))->setWidth($width);
        }

        return $this->book;
    }

    /**
     * Nama kolom Excel dari nomor (1 = A).
     */
    protected function columnLetter(int $number): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($number);
    }
}
