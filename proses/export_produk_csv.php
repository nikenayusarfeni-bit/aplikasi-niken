<?php
/**
 * Export Data Produk ke CSV (.csv)
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();

$query = "
    SELECT p.id_produk, p.nama_produk, k.nama_kategori, p.harga, p.stok, 
           p.is_best_seller, p.slug, p.created_at
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    ORDER BY p.id_produk ASC
";
$stmt = $db->query($query);
$products = $stmt->fetchAll();

$filename = 'produk_niken_store_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Tambahkan UTF-8 BOM agar Excel membuka CSV dengan encoding yang benar
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Baris
fputcsv($output, ['No', 'ID Produk', 'Nama Produk', 'Kategori', 'Harga', 'Stok', 'Best Seller', 'Slug', 'Tanggal Dibuat']);

$no = 1;
foreach ($products as $p) {
    fputcsv($output, [
        $no++,
        $p['id_produk'],
        $p['nama_produk'],
        $p['nama_kategori'],
        $p['harga'],
        $p['stok'],
        $p['is_best_seller'] ? 'Ya' : 'Tidak',
        $p['slug'],
        $p['created_at']
    ]);
}

fclose($output);
exit;
