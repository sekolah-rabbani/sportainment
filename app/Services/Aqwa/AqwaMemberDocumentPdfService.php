<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaMemberDocument;
use App\Models\Aqwa\AqwaUser;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

/**
 * Generate dokumen keanggotaan AQWA (PDF) dari sisi admin.
 *
 * Memakai view yang sama dengan project aqwa (documents.member-statement)
 * supaya hasilnya identik. File PDF tidak disimpan — digenerate saat diunduh.
 */
class AqwaMemberDocumentPdfService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    public function pdf(AqwaUser $user, AqwaMemberDocument $document): \Barryvdh\DomPDF\PDF
    {
        // dompdf menulis cache font ke storage/fonts; folder ini tidak ikut git.
        $fontDir = storage_path('fonts');

        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0755, true);
        }

        return Pdf::loadView('admin.aqwa.documents.member-statement', $this->viewData($user, $document))
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Cambria')
            ->setOption('chroot', public_path());
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(AqwaUser $user, AqwaMemberDocument $document): array
    {
        $issuedDate = $document->issued_date ?? $this->now();

        return [
            'user' => $user,
            'document' => $document,
            'memberCode' => $document->member_code_label,
            'signature' => $this->imageDataUri($user->signature_path, $user->signature_url),
            'photo' => $this->imageDataUri($user->member_photo_path, $user->member_photo_url),
            'letterhead' => $this->imageDataUri('assets/img/letterhead-aqwa.jpg')
                ?? $this->imageDataUri('assets/img/letterhead-aqwa.png'),
            'letterheadLampiran' => $this->imageDataUri('assets/img/letterhead-lampiran.jpg'),
            'issuedDate' => $issuedDate,
            'issuedDateLabel' => $issuedDate->locale('id')->translatedFormat('j F Y'),
            'documentNumber' => $document->document_number,
            'isVisit' => $document->is_visit,
            'periodLabel' => $document->period_label,
            'planName' => $document->plan_name,
            'amount' => $document->amount,
            'amountLabel' => $document->amount !== null
                ? 'Rp '.number_format((int) $document->amount, 0, ',', '.')
                : '—',
            'emergencyLabel' => trim(
                ($user->emergency_name ?? '—')
                .($user->emergency_relation ? ' ('.$user->emergency_relation.')' : '')
            ),
            'generatedAt' => $this->now(),
            'fontRegular' => $this->fontDataUri('cambria-regular.ttf'),
            'fontBold' => $this->fontDataUri('cambria-bold.ttf'),
            'fontItalic' => $this->fontDataUri('cambria-italic.ttf'),
        ];
    }

    /**
     * Data URI untuk file font di public/assets/fonts.
     */
    protected function fontDataUri(string $file): string
    {
        $path = public_path('assets/fonts/'.$file);

        if (! is_file($path)) {
            return '';
        }

        return 'data:font/truetype;base64,'.base64_encode((string) file_get_contents($path));
    }

    /**
     * Cari file gambar di beberapa lokasi lalu ubah jadi data URI.
     *
     * Memakai SharedImage: file lokal → URL tersimpan → URL publik AQWA.
     */
    public function imageDataUri(?string $path, ?string $url = null): ?string
    {
        if (! $path && ! $url) {
            return null;
        }

        return \App\Support\SharedImage::dataUri(
            $path,
            $url,
            (string) config('aqwa.public_url')
        );
    }
}
