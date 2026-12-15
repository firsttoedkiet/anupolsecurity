<?php

declare(strict_types=1);

/**
 * รากโฟลเดอร์ WP-Website (แม่ของ php/)
 */
function wp_website_root(): string
{
    return dirname(__DIR__);
}

/**
 * โหลดค่า KEY=VALUE จากไฟล์ .env (บรรทัดว่างและ # comment ถูกข้าม)
 *
 * @return array<string, string>
 */
function load_env_file(string $path): array
{
    if (!is_readable($path)) {
        return [];
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return [];
    }
    $out = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if ($key === '') {
            continue;
        }
        if ($val !== '' && ($val[0] === '"' || $val[0] === "'")) {
            $val = trim($val, '"\'');
        }
        $out[$key] = $val;
    }
    return $out;
}
