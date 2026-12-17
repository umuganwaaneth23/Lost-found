<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers.php';

$fullName = 'System Administrator';
$email = getenv('ADMIN_EMAIL') ?: 'admin@claimback.local';
$phone = getenv('ADMIN_PHONE') ?: '0780000000';
$password = getenv('ADMIN_PASSWORD') ?: 'AdminPass123';

$pdo = db();
$stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo "Administrator already exists: $email\n";
    exit;
}
$stmt = $pdo->prepare('INSERT INTO users(full_name,email,phone,password,role,account_status) VALUES(?,?,?,?,?,\'ACTIVE\')');
$stmt->execute([$fullName, strtolower($email), $phone, password_hash($password, PASSWORD_DEFAULT), 'ADMIN']);
echo "Administrator created: $email\n";
