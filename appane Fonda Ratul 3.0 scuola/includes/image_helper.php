<?php
// This file is included by db.php automatically - no need to require it separately

function get_image_url(string $raw, string $base = ''): string {
    $url = trim($raw, " @/\t\n\r\0\x0B");
    if (empty($url)) return '';

    // External URL - use as-is
    if (strpos($url, 'http') === 0) return $url;

    // Local file - prepend base path
    // Strip any accidental "photo/" prefix duplication
    $url = ltrim($url, '/');
    if (strpos($url, 'photo/') === 0) {
        return $base . $url;
    }
    return $base . 'photo/' . $url;
}