<?php
/**
 * Konfigurasi Koneksi Database MySQL menggunakan PDO
 * Website Online Store: Niken Store
 */

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'niken_store';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage() . "<br><small>Pastikan MySQL di XAMPP / Laragon sudah aktif dan database 'niken_store' sudah diimpor.</small>");
}

/**
 * Helper untuk mendapatkan instance PDO
 * @return PDO
 */
function getDB() {
    global $pdo;
    return $pdo;
}
