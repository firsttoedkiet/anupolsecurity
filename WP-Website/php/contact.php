<?php

declare(strict_types=1);

/**
 * รับฟอร์มขอใบเสนอราคา — ตรวจสอบ Google reCAPTCHA v2 แล้วบันทึกลงฐานข้อมูล
 *
 * reCAPTCHA Secret: RECAPTCHA_SECRET_KEY หรือ recaptcha-secret.local.php ที่ราก WP-Website
 * ฐานข้อมูล: WP-Website/.env (DB_*)
 * อีเมล (ถ้ามี): CONTACT_MAIL_TO
 */

require_once __DIR__ . '/env.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../index.html', true, 302);
    exit;
}

function recaptcha_secret(): string
{
    $env = getenv('RECAPTCHA_SECRET_KEY');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    $path = wp_website_root() . '/recaptcha-secret.local.php';
    if (is_file($path)) {
        $v = require $path;
        return is_string($v) ? $v : '';
    }
    $fileEnv = load_env_file(wp_website_root() . '/.env');
    $k = $fileEnv['RECAPTCHA_SECRET_KEY'] ?? '';
    return is_string($k) ? $k : '';
}

function verify_recaptcha_v2(string $secret, string $token, string $remoteIp): bool
{
    if ($secret === '' || $token === '') {
        return false;
    }
    $payload = http_build_query([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => $remoteIp,
    ]);
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $payload,
            'timeout' => 10,
        ],
    ]);
    $raw = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $ctx);
    if ($raw === false) {
        return false;
    }
    $data = json_decode($raw, true);
    return is_array($data) && !empty($data['success']);
}

function post_str(string $key, int $maxLen): string
{
    $v = isset($_POST[$key]) ? (string) $_POST[$key] : '';
    $v = trim($v);
    if ($maxLen > 0 && strlen($v) > $maxLen) {
        $v = substr($v, 0, $maxLen);
    }
    return $v;
}

/**
 * @param array<string, string> $env
 */
function website_db_pdo(array $env): PDO
{
    $driver = $env['DB_CONNECTION'] ?? 'mysql';
    if ($driver !== 'mysql') {
        throw new RuntimeException('DB_CONNECTION ต้องเป็น mysql');
    }
    $host = $env['DB_HOST'] ?? '127.0.0.1';
    $port = $env['DB_PORT'] ?? '3306';
    $database = $env['DB_DATABASE'] ?? '';
    $username = $env['DB_USERNAME'] ?? '';
    $password = $env['DB_PASSWORD'] ?? '';
    if ($database === '') {
        throw new RuntimeException('ไม่พบ DB_DATABASE ใน .env');
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );
    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function respond_error(int $code, string $title, string $bodyHtml): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>'
        . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</title></head><body>';
    echo $bodyHtml;
    echo '<p><a href="../index.html#quote">กลับไปที่ฟอร์ม</a></p></body></html>';
    exit;
}

$token = isset($_POST['g-recaptcha-response']) ? trim((string) $_POST['g-recaptcha-response']) : '';
$secret = recaptcha_secret();

if ($secret === '') {
    respond_error(
        500,
        'ตั้งค่าระบบ',
        '<p>เซิร์ฟเวอร์ยังไม่ได้ตั้งค่า reCAPTCHA Secret Key (RECAPTCHA_SECRET_KEY, recaptcha-secret.local.php หรือใน .env)</p>'
    );
}

$ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
if (!verify_recaptcha_v2($secret, $token, $ip)) {
    respond_error(400, 'ยืนยันไม่สำเร็จ', '<p>การยืนยัน reCAPTCHA ไม่สำเร็จ กรุณาลองใหม่</p>');
}

$name = post_str('name', 200);
$company = post_str('company_name', 200);
$phone = post_str('phone', 50);
$placeType = post_str('place_type', 120);
$message = post_str('message', 4000);
$subjectLine = post_str('subject', 200);
if ($subjectLine === '') {
    $subjectLine = 'ขอใบเสนอราคา Anupol Security';
}

if ($name === '' || $company === '' || $phone === '' || $placeType === '') {
    respond_error(400, 'ข้อมูลไม่ครบ', '<p>กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน</p>');
}

$env = load_env_file(wp_website_root() . '/.env');
try {
    $pdo = website_db_pdo($env);
} catch (Throwable $e) {
    respond_error(
        500,
        'ฐานข้อมูล',
        '<p>ไม่สามารถเชื่อมต่อฐานข้อมูลได้ ตรวจสอบไฟล์ .env (DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD)</p>'
    );
}

$now = date('Y-m-d H:i:s');
$ipStored = strlen($ip) <= 45 ? $ip : substr($ip, 0, 45);
$messageVal = $message !== '' ? $message : null;

try {
    $stmt = $pdo->prepare(
        'INSERT INTO website_quote_requests '
        . '(subject, name, company_name, phone, place_type, message, ip_address, created_at, updated_at) '
        . 'VALUES (:subject, :name, :company_name, :phone, :place_type, :message, :ip_address, :created_at, :updated_at)'
    );
    $stmt->execute([
        ':subject' => $subjectLine,
        ':name' => $name,
        ':company_name' => $company,
        ':phone' => $phone,
        ':place_type' => $placeType,
        ':message' => $messageVal,
        ':ip_address' => $ipStored !== '' ? $ipStored : null,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
} catch (Throwable $e) {
    respond_error(
        500,
        'บันทึกไม่สำเร็จ',
        '<p>บันทึกข้อมูลไม่สำเร็จ ตรวจสอบว่ารัน migration สร้างตาราง website_quote_requests แล้ว</p>'
    );
}

$to = getenv('CONTACT_MAIL_TO');
if ($to === false || $to === '') {
    $to = $env['CONTACT_MAIL_TO'] ?? '';
}
if (is_string($to) && $to !== '') {
    $body = "ชื่อ-นามสกุล: {$name}\n"
        . "ชื่อหน่วยงาน: {$company}\n"
        . "เบอร์โทร: {$phone}\n"
        . "ประเภทสถานที่: {$placeType}\n\n"
        . "รายละเอียด:\n{$message}\n";
    $safeSubject = '=?UTF-8?B?' . base64_encode($subjectLine) . '?=';
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    @mail($to, $safeSubject, $body, $headers);
}

header('Location: ../index.html?sent=1#quote', true, 302);
exit;
