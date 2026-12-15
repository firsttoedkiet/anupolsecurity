<?php

declare(strict_types=1);

/**
 * ส่งออก JavaScript ที่ตั้ง window.RECAPTCHA_SITE_KEY จาก .env หรือ environment
 * เรียกจาก <script src="php/recaptcha-config.php"></script>
 */

require_once __DIR__ . '/env.php';

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$siteKey = getenv('RECAPTCHA_SITE_KEY');
if (!is_string($siteKey) || $siteKey === '') {
    $fileEnv = load_env_file(wp_website_root() . '/.env');
    $siteKey = trim((string) ($fileEnv['RECAPTCHA_SITE_KEY'] ?? ''));
} else {
    $siteKey = trim($siteKey);
}

echo 'window.RECAPTCHA_SITE_KEY = ' . json_encode($siteKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";\n";
