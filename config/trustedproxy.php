<?php

return [
    /** Isi hanya bila aplikasi berada di belakang proksi, misalnya Nginx di depan Docker. */
    'proxies' => env('TRUSTED_PROXIES'),
];
