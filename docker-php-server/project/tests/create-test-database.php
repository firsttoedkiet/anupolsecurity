<?php

/**
 * สร้างฐานข้อมูลสำหรับ PHPUnit ใหม่จากโครงสร้างของฐานข้อมูลในเครื่อง โดยไม่คัดลอกข้อมูลบุคคลหรือเอกสาร
 * วิธีใช้: php tests/create-test-database.php
 * เทสต์ HR ใช้ฐานแยก: php tests/create-test-database.php hr_e2e_local
 */

require __DIR__ . '/../vendor/autoload.php';

$env = Dotenv\Dotenv::createArrayBacked(__DIR__ . '/..')->load();
$source = $env['DB_DATABASE'];
$target = $argv[1] ?? 'anupol_test';
if ($target !== 'anupol_test' && !preg_match('/^hr_e2e_[a-z0-9_]+$/', $target)) {
    exit("หยุดทำงาน: ชื่อฐานต้องเป็น anupol_test หรือขึ้นต้นด้วย hr_e2e_\n");
}

if (!in_array($env['DB_HOST'], ['127.0.0.1', 'localhost'], true) || $source === $target) {
    exit("หยุดทำงาน: ใช้ได้เฉพาะฐานข้อมูลในเครื่อง และต้นทางต้องไม่ใช่ {$target}\n");
}

$pdo = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};charset=utf8mb4", $env['DB_USERNAME'], $env['DB_PASSWORD'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("DROP DATABASE IF EXISTS `{$target}`");
$pdo->exec("CREATE DATABASE `{$target}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$target}`");
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

$tables = $pdo->query("SHOW FULL TABLES FROM `{$source}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `{$source}`.`{$table}`")->fetch(PDO::FETCH_NUM)[1];
    $pdo->exec(preg_replace('/ AUTO_INCREMENT=\d+/', '', $create));
}

// ข้อมูลตั้งต้นที่ไม่มีข้อมูลบุคคล
foreach (['migrations', 'permissions', 'roles', 'role_has_permissions', 'subscriptions'] as $table) {
    $pdo->exec("INSERT INTO `{$target}`.`{$table}` SELECT * FROM `{$source}`.`{$table}`");
}
$pdo->exec("INSERT INTO settings (name, value, type, parent_id) VALUES
    ('timezone', 'Asia/Bangkok', 'common', 1), ('timezone', 'Asia/Bangkok', 'common', 2),
    ('company_date_format', 'M j, Y', 'common', 2), ('company_time_format', 'H:i', 'common', 2)");

// บัญชีสมมติ เลข 1 เป็น super admin เลข 2 เป็นเจ้าขององค์กร ถัดไปมีประเภทละหนึ่งคน ที่เหลือใช้เป็นผู้ทำรายการในเทสต์
$roles = $pdo->query("SELECT id, name FROM roles WHERE name NOT IN ('super admin', 'owner') AND name NOT LIKE 'Test%' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
$roleIds = array_merge($pdo->query("SELECT id FROM roles WHERE name IN ('super admin', 'owner') ORDER BY id")->fetchAll(PDO::FETCH_COLUMN), array_keys($roles));
$types = array_merge(['super admin', 'owner'], array_values($roles));
$subscription = (int) $pdo->query('SELECT MAX(id) FROM subscriptions')->fetchColumn();
$insertUser = $pdo->prepare("INSERT INTO users (name, email, password, type, lang, parent_id, is_active, subscription, created_at, updated_at)
    VALUES (?, ?, '!', ?, 'thai', ?, 1, ?, NOW(), NOW())");
$insertRole = $pdo->prepare("INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES (?, 'App\\\\Models\\\\User', ?)");
for ($i = 1; $i <= 1000; $i++) {
    $insertUser->execute(["Test User {$i}", "user{$i}@example.test", $types[$i - 1] ?? 'employee', $i <= 2 ? $i - 1 : 2, $i === 2 ? $subscription : null]);
    if (isset($roleIds[$i - 1])) {
        $insertRole->execute([$roleIds[$i - 1], $i]);
    }
}

echo "สร้าง {$target} แล้ว: " . count($tables) . " ตาราง\n";
echo "ถ้ามี migration ใหม่ ให้รันกับ {$target} โดยตั้ง DB_DATABASE={$target} ก่อนคำสั่ง php artisan migrate\n";
