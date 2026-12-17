<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$stmt = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?)');
$stmt->execute(['testfinder@example.com', 'testuser@example.com']);
$pdo->exec("DELETE FROM users WHERE email LIKE 'finder@example.com'");
$pdo->exec("DELETE FROM users WHERE email LIKE 'user@example.com'");
echo "Test accounts and cascaded reports removed.\n";
