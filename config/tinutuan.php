<?php

return [
    /** Tampil di halaman login. Naikkan setiap ada pengembangan yang dirilis. */
    'versi' => '1.4',
    'realtime' => env('TINUTUAN_REALTIME', 'polling'),
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'sandi' => env('TINUTUAN_SANDI_LOKAL'),
    'pin' => env('TINUTUAN_PIN_LOKAL'),

    /** Aplikasi kampus yang datanya dibaca. Token biasanya ditempel di Pengaturan bagian Integrasi, bukan di .env. */
    'panada' => env('PANADA_URL') ?: 'https://panada.poltekkes-manado.ac.id',
    'token' => env('PANADA_TOKEN'),
    'brudel' => [
        'url' => env('BRUDEL_URL') ?: 'https://brudel.poltekkes-manado.ac.id',
        'token' => env('BRUDEL_TOKEN'),
    ],
    'agenda' => [
        'panada' => [
            'url' => env('PANADA_AGENDA_URL') ?: rtrim(env('PANADA_URL') ?: 'https://panada.poltekkes-manado.ac.id', '/').'/api/v1/agenda',
            'token' => env('PANADA_TOKEN'),
        ],
        'info_spmb' => [
            'url' => env('INFO_SPMB_AGENDA_URL') ?: rtrim(env('INFO_SPMB_URL') ?: 'https://infospmb.poltekkes-manado.ac.id', '/').'/api/v1/agenda',
            'token' => env('INFO_SPMB_TOKEN'),
        ],
    ],
    /** Jaringan kontainer TINUTUAN, ditulis pada kolom alamat IP saat membuat token di aplikasi lain. */
    'jaringan' => env('TINUTUAN_JARINGAN') ?: '172.27.0.0/16',
];
