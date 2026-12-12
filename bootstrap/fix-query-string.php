<?php

/**
 * Perbaiki QUERY_STRING yang rusak pada sebagian server shared hosting.
 *
 * Pada konfigurasi LiteSpeed/Apache tertentu, server mengisi
 * $_SERVER['QUERY_STRING'] dengan PATH + QUERY, bukan query saja. Contoh:
 *
 *     REQUEST_URI  : /admin/aqwa/presensi?q=AQW2612OAI
 *     QUERY_STRING : //admin/aqwa/presensi?q=AQW2612OAI   <-- salah
 *
 * PHP lalu mem-parse parameter pertama sebagai "//admin/aqwa/presensi?q",
 * sehingga $_GET['q'] tidak pernah ada. Akibatnya seluruh filter, kotak
 * pencarian, dan pagination diam-diam tidak berfungsi (selalu tampil data
 * tanpa filter) meskipun URL-nya benar.
 *
 * Berkas ini membangun ulang $_GET dari bagian setelah path. Pada server
 * yang normal fungsi ini tidak melakukan apa pun.
 */
(static function (): void {
    $queryString = $_SERVER['QUERY_STRING'] ?? '';

    if ($queryString === '' || ! str_contains($queryString, '?')) {
        return;
    }

    $separator = strpos($queryString, '?');
    $prefix = substr($queryString, 0, $separator);

    // Nama parameter sungguhan tidak pernah diawali "/", jadi ini sebuah path.
    if (! str_starts_with($prefix, '/')) {
        return;
    }

    $normalize = static fn (string $value): string => trim(
        (string) preg_replace('#^/*(?:index\.php/)?#i', '', $value),
        '/'
    );

    $path = $normalize((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));

    // Pastikan prefix memang path request ini, supaya query yang sah
    // (mis. ?redirect=/foo?bar=1) tidak ikut terpotong.
    if ($path !== '' && $normalize($prefix) !== $path) {
        return;
    }

    $real = substr($queryString, $separator + 1);

    $_SERVER['QUERY_STRING'] = $real;

    parse_str($real, $get);

    $_GET = $get;
    $_REQUEST = array_merge($_GET, $_POST);
})();
