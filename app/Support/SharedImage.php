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
            $data = self::fetch(rtrim($fallbackBase, '/').'/'.ltrim($path, '/'));

            if ($data !== null) {
                return $data;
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

        // Project aqwa (tempat tanda tangan disimpan).
        $aqwa = base_path('../aqwa-stagging');

        if (is_dir($aqwa)) {
            $roots[] = str_replace('\\', '/', realpath($aqwa) ?: $aqwa);
        }

        // Project sportainment (tempat foto member disimpan).
        $sport = base_path('../sportainment-stagging');

        if (is_dir($sport)) {
            $roots[] = str_replace('\\', '/', realpath($sport) ?: $sport);
        }

        return $roots;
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
            return rtrim($fallbackBase, '/').'/'.ltrim($path, '/');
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

        return $data === false ? null : $data;
    }
}
