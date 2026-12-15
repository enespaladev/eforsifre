<?php

return [
    'cookie_name' => env('EFOR_SIFRE_COOKIE_NAME', 'efor_sifre_oturum_v2'),
    'cookie_days' => (int) env('EFOR_SIFRE_COOKIE_DAYS', 90),
    'fallback_password' => env('EFOR_SIFRE_FALLBACK_PASSWORD', 'E11604566'),
];
