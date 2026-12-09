<?php
/**
 * Hapus Produk - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$id_produk = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf_token'] ?? '';

if (!verify_csrf_token($csrf)) {
    set_flash('danger', 'Validasi keamanan CSRF token gagal.');
    redirect('admin/produk.php');
}

if ($id_produk <= 0) {
    redirect('admin/produk.php');
}

$db = getDB();

try {
    // Ambil info foto
    $stmt = $db->prepare("SELECT nama_produk, foto FROM produk WHERE id_produk = :id LIMIT 1");
    $stmt->execute([':id' => $id_produk]);
    $prod = $stmt->fetch();

    if ($prod) {
        // Hapus foto jika bukan default
        if ($prod['foto'] !== 'default-product.jpg' && file_exists(__DIR__ . '/../assets/images/products/' . $prod['foto'])) {
            @unlink(__DIR__ . '/../assets/images/products/' . $prod['foto']);
        }

        $del = $db->prepare("DELETE FROM produk WHERE id_produk = :id");
        $del->execute([':id' => $id_produk]);

        set_flash('success', 'Produk "' . e($prod['nama_produk']) . '" berhasil dihapus.');
    }
} catch (Exception $e) {
    set_flash('danger', 'Gagal menghapus produk: ' . $e->getMessage());
}

redirect('admin/produk.php');
