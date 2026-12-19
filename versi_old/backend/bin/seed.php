<?php
require __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_NAME']);
$pdo = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Owner default (password: owner123 — ganti setelah login pertama)
$hash = password_hash('owner123', PASSWORD_BCRYPT);
$stmt = $pdo->prepare("INSERT IGNORE INTO users (name,email,password_hash,role,is_active)
    VALUES ('Owner LaciToko','owner@lacitoko.local',?, 'owner',1)");
$stmt->execute([$hash]);
echo "seeded owner\n";

// Kategori dasar
$cats = ['Sembako','Makanan','Minuman','Rokok','Perlengkapan Mandi','Peralatan Rumah','Bumbu Dapur','Lainnya'];
foreach ($cats as $c) {
    $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)")->execute([$c]);
}
echo "seeded categories\n";