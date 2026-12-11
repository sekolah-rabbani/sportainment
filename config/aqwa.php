<?php

return [
    /*
    | URL situs publik AQWA (project aqwa-stagging).
    | Dipakai untuk tombol "Lihat Situs" di admin AQWA dan sebagai fallback
    | saat mengambil gambar yang file fisiknya ada di project aqwa.
    */
    'public_url' => env('AQWA_PUBLIC_URL', 'https://aqwa.sportainmentrabbani.id'),

    /*
    | Path folder project lain yang berbagi database (opsional).
    | Di lokal biasanya cukup ../aqwa-stagging, tapi di server nama foldernya
    | bisa berbeda. Isi lewat .env kalau beda.
    */
    'sibling_paths' => array_values(array_filter([
        env('AQWA_SIBLING_PATH'),
        env('SPORTAINMENT_SIBLING_PATH'),
    ])),

    'name' => 'AQWA Gym & Fitness Center',
];
