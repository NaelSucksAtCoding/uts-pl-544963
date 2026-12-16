<?php

/*
|--------------------------------------------------------------------------
| CORS (Cross-Origin Resource Sharing)
|--------------------------------------------------------------------------
|
| Bawaan Laravel mengizinkan semua origin ("*"), jadi situs mana pun bisa
| memanggil API ini dari browser pengunjungnya (temuan ZAP: Cross-Domain
| Misconfiguration). Origin yang diizinkan kini dibaca dari
| CORS_ALLOWED_ORIGINS (dipisah koma). Bawaannya hanya Vite dev server.
| Lewat docker compose frontend dan API ada di origin yang sama (/api),
| jadi CORS tidak dibutuhkan dan nilainya dikosongkan.
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Login memakai token Bearer, bukan cookie, jadi kredensial browser tidak perlu dikirim.
    'supports_credentials' => false,

];
