<?php

namespace App\Support;

/**
 * Resolusi gambar yang dipakai bersama oleh dua project.
 *
 * Tanda tangan di-upload dari project aqwa, foto member dari project
 * sportainment. File fisik hanya ada di salah satu project, jadi:
 *  1. Coba path lokal (public/ lalu storage/app/public/)
 *  2. Coba URL yang tersimpan di database
 *  3. Coba URL publik project lain
 */
class SharedImage
{
    /**
     * Cari file gambar dan kembalikan path absolutnya (atau null).
     */
    public static function localPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $relative = ltrim($path, '/');

        foreach ([public_path($relative), storage_path('app/public/'.$relative)] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Cek apakah gambar benar-benar bisa diambil (lokal atau dari project lain).
     */
    public static function exists(?string $path, ?string $url = null): bool
    {
        if (self::localPath($path) !== null) {
            return true;
        }

        if ($path) {
            $relative = ltrim($path, '/');

            foreach (self::otherProjectRoots() as $root) {
                if (is_file($root.'/public/'.$relative) || is_file($root.'/storage/app/public/'.$relative)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Ambil isi gambar sebagai binary (atau null).
     *
     * Urutan: file lokal → path project lain → URL tersimpan → URL publik.
     */
    public static function contents(?string $path, ?string $url = null, ?string $fallbackBase = null): ?string
    {
        $local = self::localPath($path);

        if ($local !== null) {
            $data = @file_get_contents($local);

            if ($data !== false) {
                return $data;
            }
        }

        // Coba baca langsung dari folder project lain (satu server).
        if ($path) {
            $relative = ltrim($path, '/');

            foreach (self::otherProjectRoots() as $root) {
                foreach ([$root.'/public/'.$relative, $root.'/storage/app/public/'.$relative] as $candidate) {
                    if (is_file($candidate)) {
                        $data = @file_get_contents($candidate);

                        if ($data !== false) {
                            return $data;
                        }
                    }
                }
            }
        }

        if ($url) {
            $data = self::fetch($url);

            if ($data !== null) {
                return $data;
            }
        }

        if ($path && $fallbackBase) {
            $base = rtrim($fallbackBase, '/');
            $relative = ltrim($path, '/');

            // File di storage/app/public/ diakses lewat /storage/...,
            // file di public/ diakses langsung. Coba keduanya, mulai dari
            // yang paling mungkin supaya tidak ada request yang sia-sia.
            $isStorage = str_starts_with($relative, 'signatures/')
                || str_starts_with($relative, 'payment-proofs/')
                || str_starts_with($relative, 'private/');

            $candidates = $isStorage
                ? [$base.'/storage/'.$relative, $base.'/'.$relative]
                : [$base.'/'.$relative, $base.'/storage/'.$relative];

            foreach ($candidates as $candidate) {
                $data = self::fetch($candidate);

                if ($data !== null) {
                    return $data;
                }
            }
        }

        return null;
    }

    /**
     * Root folder project lain yang berbagi data.
     *
     * @return array<int, string>
     */
    protected static function otherProjectRoots(): array
    {
        $roots = [];

        // Path eksplisit dari .env (dipakai kalau nama folder di server beda).
        foreach ((array) config('aqwa.sibling_paths', []) as $configured) {
            if (is_string($configured) && $configured !== '' && is_dir($configured)) {
                $roots[] = str_replace('\\', '/', realpath($configured) ?: $configured);
            }
        }

        // Tebakan default: folder bersebelahan.
        foreach (['../aqwa-stagging', '../sportainment-stagging'] as $relative) {
            $path = base_path($relative);

            if (is_dir($path)) {
                $roots[] = str_replace('\\', '/', realpath($path) ?: $path);
            }
        }

        return array_values(array_unique($roots));
    }

    /**
     * Data URI untuk ditanam di PDF.
     */
    public static function dataUri(?string $path, ?string $url = null, ?string $fallbackBase = null): ?string
    {
        $data = self::contents($path, $url, $fallbackBase);

        if ($data === null) {
            return null;
        }

        $mime = self::mimeFrom($path ?? $url ?? '');

        return 'data:'.$mime.';base64,'.base64_encode($data);
    }

    /**
     * URL untuk ditampilkan di halaman web.
     *
     * Prioritas: file lokal → URL tersimpan → URL publik project lain.
     */
    public static function url(?string $path, ?string $url = null, ?string $fallbackBase = null): ?string
    {
        if ($path) {
            $relative = ltrim($path, '/');

            // File di public/ → langsung asset()
            if (is_file(public_path($relative))) {
                return asset($relative);
            }

            // File di storage/app/public/ → lewat symlink /storage
            if (is_file(storage_path('app/public/'.$relative))) {
                return asset('storage/'.$relative);
            }
        }

        // URL tersimpan hanya dipakai kalau host-nya cocok dengan request ini.
        if ($url && self::urlMatchesCurrentHost($url)) {
            return $url;
        }

        if ($path && $fallbackBase) {
            $base = rtrim($fallbackBase, '/');
            $relative = ltrim($path, '/');

            // Tentukan prefix yang benar dengan melihat folder project lain,
            // supaya file di storage tidak salah jadi /signatures/... (404).
            foreach (self::otherProjectRoots() as $root) {
                if (is_file($root.'/public/'.$relative)) {
                    return $base.'/'.$relative;
                }

                if (is_file($root.'/storage/app/public/'.$relative)) {
                    return $base.'/storage/'.$relative;
                }
            }

            // Tidak ada file fisik: tebak dari pola path.
            $isStorage = str_starts_with($relative, 'signatures/')
                || str_starts_with($relative, 'payment-proofs/')
                || str_starts_with($relative, 'private/');

            return $base.'/'.($isStorage ? 'storage/' : '').$relative;
        }

        return $url;
    }

    /**
     * Cek apakah host URL sama dengan host aplikasi saat ini.
     */
    protected static function urlMatchesCurrentHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! $host) {
            return false;
        }

        $current = request()?->getHost();

        return $current !== null && strcasecmp($host, $current) === 0;
    }

    /**
     * Tebak MIME dari ekstensi.
     */
    public static function mimeFrom(string $name): string
    {
        $lower = strtolower($name);

        return match (true) {
            str_ends_with($lower, '.jpg'), str_ends_with($lower, '.jpeg') => 'image/jpeg',
            str_ends_with($lower, '.webp') => 'image/webp',
            str_ends_with($lower, '.gif') => 'image/gif',
            default => 'image/png',
        };
    }

    /**
     * Ambil URL dengan timeout pendek supaya PDF tidak lambat.
     */
    protected static function fetch(string $url): ?string
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => "User-Agent: AQWA-Document/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        $data = @file_get_contents($url, false, $context);

        if ($data === false) {
            return null;
        }

        // ignore_errors = true membuat halaman 404/500 ikut terbaca sebagai
        // "data". Tanpa pemeriksaan ini, HTML error dipakai sebagai gambar
        // sehingga bukti transfer tampil rusak / tidak muncul.
        $status = 0;

        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
                $status = (int) $m[1];
            }
        }

        if ($status !== 0 && ($status < 200 || $status >= 300)) {
            return null;
        }

        // Pastikan isinya benar-benar gambar, bukan HTML.
        if (! self::looksLikeImage($data)) {
            return null;
        }

        return $data;
    }

    /**
     * Cek apakah data biner benar-benar gambar (bukan HTML error).
     */
    protected static function looksLikeImage(string $data): bool
    {
        if ($data === '') {
            return false;
        }

        $head = ltrim(substr($data, 0, 512));

        // HTML/XML error page.
        if (str_starts_with($head, '<')) {
            return false;
        }

        return (bool) preg_match(
            '/^(\xFF\xD8\xFF|\x89PNG|\x47\x49\x46\x38|\x52\x49\x46\x46|\x42\x4D)/',
            $data
        );
    }
}
