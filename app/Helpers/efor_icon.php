<?php

if (!function_exists('efor_icon')) {
    function efor_icon(string $ad, string$sinif = 'ico'): string
    {
        $sinif = htmlspecialchars($sinif, ENT_QUOTES, 'UTF-8');$svg = [
            'unlock' => '<path d="M7 11V8a5 5 0 0 1 9.9-1" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/><rect x="5" y="11" width="14" height="10" rx="2" stroke="currentColor" stroke-width="2" fill="none"/>',
            'badge' => '<circle cx="12" cy="8" r="5" stroke="currentColor" stroke-width="2" fill="none"/><path d="M8.2 12.5L7 22l5-2.5L17 22l-1.2-9.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'lock' => '<path d="M7 11V8a5 5 0 0 1 10 0v3" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/><rect x="5" y="11" width="14" height="10" rx="2" stroke="currentColor" stroke-width="2" fill="none"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2" fill="none"/>',
            'scan' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
            'code' => '<polyline points="16 18 22 12 16 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polyline points="8 6 2 12 8 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'wand' => '<path d="M15 4V2M15 16v-2M8 9H6M22 9h-2M18.4 13.4L17 12M18.4 4.6L17 6M11.6 4.6L13 6M11.6 13.4L13 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/><path d="M9 15l-7 7M14.5 9.5L9 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
            'check' => '<path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'barcode' => '<path d="M3 5v14M7 5v14M10 5v14M14 5v14M16 5v14M21 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
            'network' => '<rect x="9" y="2" width="6" height="6" rx="1" stroke="currentColor" stroke-width="2" fill="none"/><rect x="2" y="16" width="6" height="6" rx="1" stroke="currentColor" stroke-width="2" fill="none"/><rect x="16" y="16" width="6" height="6" rx="1" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 8v4M12 12H5v4M12 12h7v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
            'sparkles' => '<path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3zM19 14l.8 2.2L22 17l-2.2.8L19 20l-.8-2.2L16 17l2.2-.8L19 14zM5 15l.8 2.2L8 18l-2.2.8L5 21l-.8-2.2L2 18l2.2-.8L5 15z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" fill="none"/>',
            'fingerprint' => '<path d="M12 11a3 3 0 0 0-3 3v4M12 11a3 3 0 0 1 3 3v1M9 21v-3a6 6 0 0 1 12 0v1M15 21v-2a3 3 0 0 0-3-3M6.5 15.5A7.5 7.5 0 0 1 12 6a7.5 7.5 0 0 1 6.5 3.2" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
            'copy' => '<rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2" fill="none"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor" stroke-width="2" fill="none"/>',
            'terminal' => '<rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="2" fill="none"/><path d="M7 9l3 3-3 3M12 15h5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" stroke="currentColor" stroke-width="2" fill="none"/>',
            'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" stroke="currentColor" stroke-width="2" fill="none"/><path d="M22 6l-10 7L2 6" stroke="currentColor" stroke-width="2" fill="none"/>',
        ];

        if (!isset($svg[$ad])) {
            return '';
        }

        return '<svg class="' . $sinif . '" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $svg[$ad] . '</svg>';
    }
}
