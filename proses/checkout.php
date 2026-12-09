<?php
/**
 * Checkout Processing Handler - Niken Store
 * Memproses pembuatan pesanan dengan PDO Transaction, Validasi Stok, dan Pencatatan Pembayaran
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_login('login.php?redirect=' . urlencode('checkout.php'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($csrf_token)) {
    set_flash('danger', 'Validasi keamanan CSRF token gagal. Silakan ulangi checkout.');
    redirect('checkout.php');
}

$cart = get_cart();
if (empty($cart)) {
    set_flash('warning', 'Keranjang belanja Anda kosong.');
    redirect('shop.php');
}

$db = getDB();
$currentUser = get_logged_user();

$nama_penerima = trim($_POST['nama_penerima'] ?? '');
$telepon_penerima = trim($_POST['telepon_penerima'] ?? '');
$alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
$metode_pengiriman = trim($_POST['metode_pengiriman'] ?? '');
$metode_pembayaran = trim($_POST['metode_pembayaran'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');

if (empty($nama_penerima) || empty($telepon_penerima) || empty($alamat_pengiriman) || empty($metode_pengiriman) || empty($metode_pembayaran)) {
    set_flash('danger', 'Mohon lengkapi semua data formulir pengiriman dan pembayaran.');
    redirect('checkout.php');
}

// Tentukan tarif ongkir
$shippingRates = [
    'J&T Express'     => 12000,
    'SiCepat Ekspres' => 15000,
    'JNE Reguler'     => 18000,
];
$ongkos_kirim = isset($shippingRates[$metode_pengiriman]) ? (float)$shippingRates[$metode_pengiriman] : 12000;

try {
    // Mulai Database Transaction untuk menjamin konsistensi data
    $db->beginTransaction();

    $subtotalProduk = 0;

    // 1. Validasi ulang ketersediaan stok semua produk di database
    foreach ($cart as $id_produk => $item) {
        $stmtCheck = $db->prepare("SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = :id FOR UPDATE");
        $stmtCheck->execute([':id' => $id_produk]);
        $prodRow = $stmtCheck->fetch();

        if (!$prodRow) {
            throw new Exception("Produk '" . $item['nama_produk'] . "' sudah tidak tersedia lagi di toko kami.");
        }

        if ($prodRow['stok'] < $item['qty']) {
            throw new Exception("Maaf, stok untuk '" . $prodRow['nama_produk'] . "' tidak mencukupi (sisa stok: " . $prodRow['stok'] . "). Silakan sesuaikan jumlah di keranjang.");
        }

        $subtotalProduk += ((float)$prodRow['harga'] * (int)$item['qty']);
    }

    $totalBayar = $subtotalProduk + $ongkos_kirim;

    // 2. Generate kode pesanan unik
    $kode_pesanan = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

    // 3. Simpan ke tabel pesanan
    $stmtOrder = $db->prepare("
        INSERT INTO pesanan (
            kode_pesanan, id_user, nama_penerima, telepon_penerima, 
            alamat_pengiriman, metode_pengiriman, ongkos_kirim, 
            total_produk, total_bayar, metode_pembayaran, status_pesanan, 
            catatan, created_at
        ) VALUES (
            :kode, :id_user, :nama, :telp, 
            :alamat, :kurir, :ongkir, 
            :tot_prod, :tot_bayar, :metode_bayar, 'Menunggu Pembayaran', 
            :catatan, NOW()
        )
    ");

    $stmtOrder->execute([
        ':kode'         => $kode_pesanan,
        ':id_user'      => $currentUser['id'],
        ':nama'         => $nama_penerima,
        ':telp'         => $telepon_penerima,
        ':alamat'       => $alamat_pengiriman,
        ':kurir'        => $metode_pengiriman,
        ':ongkir'       => $ongkos_kirim,
        ':tot_prod'     => $subtotalProduk,
        ':tot_bayar'    => $totalBayar,
        ':metode_bayar' => $metode_pembayaran,
        ':catatan'      => $catatan
    ]);

    $id_pesanan = (int)$db->lastInsertId();

    // 4. Simpan ke detail_pesanan & potong stok produk secara konsisten
    $stmtDetail = $db->prepare("
        INSERT INTO detail_pesanan (id_pesanan, id_produk, nama_produk, harga_satuan, jumlah, subtotal)
        VALUES (:id_pesanan, :id_produk, :nama_produk, :harga_satuan, :jumlah, :subtotal)
    ");

    $stmtUpdateStok = $db->prepare("
        UPDATE produk SET stok = stok - :jumlah WHERE id_produk = :id_produk
    ");

    foreach ($cart as $id_produk => $item) {
        $itemSubtotal = (float)$item['harga'] * (int)$item['qty'];

        // Simpan detail item
        $stmtDetail->execute([
            ':id_pesanan'    => $id_pesanan,
            ':id_produk'     => $id_produk,
            ':nama_produk'   => $item['nama_produk'],
            ':harga_satuan'  => $item['harga'],
            ':jumlah'        => $item['qty'],
            ':subtotal'      => $itemSubtotal
        ]);

        // Kurangi stok
        $stmtUpdateStok->execute([
            ':jumlah'    => $item['qty'],
            ':id_produk' => $id_produk
        ]);
    }

    // 5. Catat ke tabel pembayaran
    $stmtBayar = $db->prepare("
        INSERT INTO pembayaran (id_pesanan, metode, nominal, status, tanggal_bayar)
        VALUES (:id_pesanan, :metode, :nominal, 'Pending', NOW())
    ");
    $stmtBayar->execute([
        ':id_pesanan' => $id_pesanan,
        ':metode'     => $metode_pembayaran,
        ':nominal'    => $totalBayar
    ]);

    // Commit seluruh transaksi database
    $db->commit();

    // Kosongkan keranjang setelah berhasil
    $_SESSION['cart'] = [];

    set_flash('success', 'Pesanan Anda (' . $kode_pesanan . ') berhasil dibuat!');
    redirect('checkout_sukses.php?id=' . $id_pesanan);

} catch (Exception $e) {
    // Rollback jika ada kegagalan
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    set_flash('danger', 'Gagal memproses pesanan: ' . $e->getMessage());
    redirect('keranjang.php');
}
