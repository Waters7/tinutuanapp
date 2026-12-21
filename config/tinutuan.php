<?php

return [
    'realtime' => env('TINUTUAN_REALTIME', 'polling'),
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'sandi' => env('TINUTUAN_SANDI_LOKAL'),
    'pin' => env('TINUTUAN_PIN_LOKAL'),

    'loket' => env('TINUTUAN_LOKET'),
    'panada' => env('PANADA_URL'),
    'token' => env('PANADA_TOKEN'),
];
