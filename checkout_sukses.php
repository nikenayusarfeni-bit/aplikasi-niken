<?php
/**
 * Halaman Sukses Checkout / Invoice Singkat - Niken Store
 */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth_check.php';

require_login('login.php');

$id_pesanan = (int)($_GET['id'] ?? 0);
if ($id_pesanan <= 0) {
    redirect('index.php');
}

$db = getDB();
$currentUser = get_logged_user();

// Ambil data pesanan dan pastikan milik user yang sedang login (kecuali admin)
$stmt = $db->prepare("
    SELECT p.*, u.email 
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    WHERE p.id_pesanan = :id AND (p.id_user = :user_id OR :is_admin = 'admin')
    LIMIT 1
");
$stmt->execute([
    ':id'       => $id_pesanan,
    ':user_id'  => $currentUser['id'],
    ':is_admin' => $currentUser['role']
]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    redirect('index.php');
}

// Ambil item detail pesanan
$stmtItems = $db->prepare("SELECT * FROM detail_pesanan WHERE id_pesanan = :id");
$stmtItems->execute([':id' => $id_pesanan]);
$items = $stmtItems->fetchAll();

$page_title = 'Pesanan Berhasil - ' . $pesanan['kode_pesanan'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5 my-2">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Header Konfirmasi -->
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 80px; height: 80px; background: var(--niken-pink-light); color: var(--niken-pink);">
                    <i class="bi bi-check2-circle fs-1"></i>
                </div>
                <h2 class="font-heading fw-bold mb-1">Terima Kasih Atas Pesanan Anda!</h2>
                <p class="text-muted small">Nomor Pesanan: <strong><?= e($pesanan['kode_pesanan']) ?></strong></p>
                <div><?= render_status_badge($pesanan['status_pesanan']) ?></div>
            </div>

            <!-- Kartu Invoice / Rincian Pesanan -->
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4" id="printableInvoice" style="border: 1px solid var(--niken-border) !important;">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                    <div>
                        <h5 class="fw-bold font-heading mb-0 text-pink" style="color: var(--niken-pink);">Niken Store</h5>
                        <small class="text-muted">Toko Online Modern &amp; Aesthetic</small>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block">Tanggal Transaksi:</small>
                        <strong class="small"><?= format_tanggal_indo($pesanan['created_at']) ?></strong>
                    </div>
                </div>

                <!-- Informasi Penerima -->
                <div class="row g-3 mb-4 p-3 rounded-3 bg-light">
                    <div class="col-md-6">
                        <small class="text-muted d-block">Penerima &amp; Kontak:</small>
                        <div class="fw-semibold"><?= e($pesanan['nama_penerima']) ?></div>
                        <div class="small text-muted"><?= e($pesanan['telepon_penerima']) ?></div>
                        <div class="small text-muted"><?= e($pesanan['email']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Alamat Pengiriman:</small>
                        <div class="small text-dark"><?= nl2br(e($pesanan['alamat_pengiriman'])) ?></div>
                        <div class="small text-muted mt-1">Layanan: <strong><?= e($pesanan['metode_pengiriman']) ?></strong></div>
                    </div>
                </div>

                <!-- Rincian Produk -->
                <h6 class="fw-bold mb-3 font-heading">Daftar Produk yang Dipesan</h6>
                <div class="table-responsive mb-4">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th class="text-center">Harga</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <span class="fw-medium"><?= e($item['nama_produk']) ?></span>
                                    </td>
                                    <td class="text-center small"><?= format_rupiah($item['harga_satuan']) ?></td>
                                    <td class="text-center small"><?= (int)$item['jumlah'] ?></td>
                                    <td class="text-end fw-semibold small"><?= format_rupiah($item['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end text-muted small">Subtotal Produk:</th>
                                <td class="text-end fw-semibold small"><?= format_rupiah($pesanan['total_produk']) ?></td>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end text-muted small">Ongkos Kirim (<?= e($pesanan['metode_pengiriman']) ?>):</th>
                                <td class="text-end fw-semibold small"><?= format_rupiah($pesanan['ongkos_kirim']) ?></td>
                            </tr>
                            <tr class="table-light">
                                <th colspan="3" class="text-end fw-bold">Total Pembayaran:</th>
                                <td class="text-end fw-bold fs-5" style="color: var(--niken-pink-hover);"><?= format_rupiah($pesanan['total_bayar']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Petunjuk Pembayaran -->
                <div class="p-4 rounded-3 mb-2" style="background: var(--niken-pink-light); border: 1px solid var(--niken-pink-border);">
                    <h6 class="fw-bold mb-2" style="color: var(--niken-pink-hover);">
                        <i class="bi bi-wallet2 me-1"></i> Metode Pembayaran: <?= e($pesanan['metode_pembayaran']) ?>
                    </h6>
                    <?php if (strpos($pesanan['metode_pembayaran'], 'BCA') !== false): ?>
                        <p class="small text-muted mb-2">Silakan lakukan transfer sejumlah <strong><?= format_rupiah($pesanan['total_bayar']) ?></strong> ke rekening resmi berikut:</p>
                        <div class="p-2 bg-white rounded border d-inline-block fw-bold fs-6">
                            BCA: 123-456-7890 <span class="text-muted fw-normal small">(a.n. Niken Store)</span>
                        </div>
                    <?php elseif (strpos($pesanan['metode_pembayaran'], 'Mandiri') !== false): ?>
                        <p class="small text-muted mb-2">Silakan lakukan transfer sejumlah <strong><?= format_rupiah($pesanan['total_bayar']) ?></strong> ke rekening resmi berikut:</p>
                        <div class="p-2 bg-white rounded border d-inline-block fw-bold fs-6">
                            Mandiri: 098-765-4321 <span class="text-muted fw-normal small">(a.n. Niken Store)</span>
                        </div>
                    <?php else: ?>
                        <p class="small text-muted mb-0">Pesanan menggunakan metode <strong>Cash on Delivery (COD)</strong>. Siapkan uang pas sebesar <strong><?= format_rupiah($pesanan['total_bayar']) ?></strong> saat kurir tiba di alamat Anda.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <button type="button" class="btn btn-outline-secondary px-4 py-2 rounded-pill" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak Invoice
                </button>
                <a href="<?= base_url('user/pesanan.php') ?>" class="btn btn-niken-outline px-4 py-2">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Pesanan Saya
                </a>
                <a href="<?= base_url('index.php') ?>" class="btn btn-niken px-4 py-2">
                    <i class="bi bi-house me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
