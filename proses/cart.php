<?php
/**
 * Cart Processing Actions - Niken Store
 * Tambah, Update Qty, Hapus, dan Kosongkan Keranjang Belanja
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$db = getDB();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// -----------------------------------------------------------------------------
// 1. TAMBAH KE KERANJANG
// -----------------------------------------------------------------------------
if ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('shop.php');
    }

    $id_produk = (int)($_POST['id_produk'] ?? 0);
    $qty = max(1, (int)($_POST['qty'] ?? 1));

    if ($id_produk <= 0) {
        set_flash('danger', 'Produk tidak valid.');
        redirect('shop.php');
    }

    // Ambil produk dan cek stok
    $stmt = $db->prepare("SELECT id_produk, nama_produk, harga, stok, foto, slug FROM produk WHERE id_produk = :id LIMIT 1");
    $stmt->execute([':id' => $id_produk]);
    $produk = $stmt->fetch();

    if (!$produk) {
        set_flash('danger', 'Produk tidak ditemukan di database.');
        redirect('shop.php');
    }

    if ($produk['stok'] <= 0) {
        set_flash('danger', 'Maaf, stok produk "' . e($produk['nama_produk']) . '" sedang habis.');
        redirect('produk_detail.php?id=' . $id_produk);
    }

    $currentQtyInCart = isset($_SESSION['cart'][$id_produk]) ? (int)$_SESSION['cart'][$id_produk]['qty'] : 0;
    $newQty = $currentQtyInCart + $qty;

    if ($newQty > $produk['stok']) {
        $_SESSION['cart'][$id_produk] = [
            'id_produk'   => $produk['id_produk'],
            'nama_produk' => $produk['nama_produk'],
            'harga'       => (float)$produk['harga'],
            'stok'        => (int)$produk['stok'],
            'foto'        => $produk['foto'],
            'slug'        => $produk['slug'],
            'qty'         => (int)$produk['stok']
        ];
        set_flash('warning', 'Jumlah disesuaikan dengan sisa stok maksimal yang tersedia (' . $produk['stok'] . ' item).');
    } else {
        $_SESSION['cart'][$id_produk] = [
            'id_produk'   => $produk['id_produk'],
            'nama_produk' => $produk['nama_produk'],
            'harga'       => (float)$produk['harga'],
            'stok'        => (int)$produk['stok'],
            'foto'        => $produk['foto'],
            'slug'        => $produk['slug'],
            'qty'         => $newQty
        ];
        set_flash('success', 'Berhasil menambahkan "' . e($produk['nama_produk']) . '" ke keranjang!');
    }

    redirect('keranjang.php');
}

// -----------------------------------------------------------------------------
// 2. UPDATE KUANTITAS ITEM
// -----------------------------------------------------------------------------
if ($action === 'update') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('keranjang.php');
    }

    $id_produk = (int)($_POST['id_produk'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 0);

    if ($id_produk > 0 && isset($_SESSION['cart'][$id_produk])) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id_produk]);
            set_flash('info', 'Produk telah dihapus dari keranjang.');
        } else {
            // Cek stok terbaru dari database
            $stmt = $db->prepare("SELECT stok, nama_produk FROM produk WHERE id_produk = :id");
            $stmt->execute([':id' => $id_produk]);
            $stokTersedia = (int)$stmt->fetchColumn();

            if ($qty > $stokTersedia) {
                $_SESSION['cart'][$id_produk]['qty'] = $stokTersedia;
                set_flash('warning', 'Jumlah dibatasi sesuai stok maksimal (' . $stokTersedia . ' item).');
            } else {
                $_SESSION['cart'][$id_produk]['qty'] = $qty;
                set_flash('success', 'Jumlah produk berhasil diperbarui.');
            }
        }
    }

    redirect('keranjang.php');
}

// -----------------------------------------------------------------------------
// 3. HAPUS SATU ITEM
// -----------------------------------------------------------------------------
if ($action === 'remove') {
    $id_produk = (int)($_GET['id'] ?? 0);
    if ($id_produk > 0 && isset($_SESSION['cart'][$id_produk])) {
        $nama = $_SESSION['cart'][$id_produk]['nama_produk'];
        unset($_SESSION['cart'][$id_produk]);
        set_flash('info', 'Produk "' . e($nama) . '" telah dikeluarkan dari keranjang.');
    }
    redirect('keranjang.php');
}

// -----------------------------------------------------------------------------
// 4. KOSONGKAN KERANJANG
// -----------------------------------------------------------------------------
if ($action === 'clear') {
    $_SESSION['cart'] = [];
    set_flash('info', 'Keranjang belanja telah dikosongkan.');
    redirect('keranjang.php');
}

redirect('keranjang.php');
