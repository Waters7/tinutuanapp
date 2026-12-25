<?php

return [
    /** Tampil di halaman login. Naikkan setiap ada pengembangan yang dirilis. */
    'versi' => '1.1',
    'realtime' => env('TINUTUAN_REALTIME', 'polling'),
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'sandi' => env('TINUTUAN_SANDI_LOKAL'),
    'pin' => env('TINUTUAN_PIN_LOKAL'),

    'panada' => env('PANADA_URL'),
    'token' => env('PANADA_TOKEN'),
    'agenda' => [
        'panada' => [
            'url' => env('PANADA_AGENDA_URL'),
            'token' => env('PANADA_TOKEN'),
        ],
        'info_spmb' => [
            'url' => env('INFO_SPMB_AGENDA_URL'),
            'token' => env('INFO_SPMB_TOKEN'),
        ],
    ],
];
