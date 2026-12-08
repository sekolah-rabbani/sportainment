<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @author   Taylor Otwell <taylor@laravel.com>
 */
$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

/**
 * Di server produksi, document root adalah root project sehingga folder
 * `assets/` dan `admin/` dilayani langsung oleh web server.
 *
 * `php artisan serve` memakai document root `public/`, jadi kedua folder itu
 * dipetakan manual di sini supaya hasilnya identik dengan produksi.
 * Hanya dua folder tersebut yang dibuka — file sensitif seperti `.env`,
 * `storage/`, dan `vendor/` tetap tidak dapat diakses.
 */
$rootDirs = ['/assets/', '/admin/'];

foreach ($rootDirs as $dir) {
    if (! str_starts_with($uri, $dir)) {
        continue;
    }

    $base = realpath(__DIR__.$dir);
    $file = realpath(__DIR__.$uri);

    // Tolak path traversal (`..`) dan file yang tidak ada.
    if ($base === false || $file === false || ! is_file($file)) {
        continue;
    }

    if (! str_starts_with($file, $base.DIRECTORY_SEPARATOR)) {
        continue;
    }

    $mimes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'mjs' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'map' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject',
        'txt' => 'text/plain; charset=UTF-8',
        'pdf' => 'application/pdf',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    header('Content-Type: '.($mimes[$ext] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($file));
    header('Cache-Control: no-cache');

    readfile($file);

    return true;
}

// This file allows us to emulate Apache's "mod_rewrite" functionality from the
// built-in PHP web server. This provides a convenient way to test a Laravel
// application without having installed a "real" web server software here.
if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri)) {
    return false;
}

require_once __DIR__.'/public/index.php';
