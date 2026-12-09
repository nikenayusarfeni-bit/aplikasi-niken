<?php
/**
 * Detail Riwayat Pesanan Pelanggan - Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_login('login.php');

$id_pesanan = (int)($_GET['id'] ?? 0);
if ($id_pesanan <= 0) {
    redirect('user/pesanan.php');
}

$db = getDB();
$userId = $_SESSION['user_id'];

// Ambil pesanan milik user
$stmt = $db->prepare("
    SELECT p.*, pb.status as status_bayar, pb.tanggal_bayar, pb.bukti_bayar
    FROM pesanan p
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pesanan = :id AND p.id_user = :uid
    LIMIT 1
");
$stmt->execute([':id' => $id_pesanan, ':uid' => $userId]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('user/pesanan.php');
}

// Ambil item produk
$stmtItems = $db->prepare("
    SELECT d.*, p.foto 
    FROM detail_pesanan d
    LEFT JOIN produk p ON d.id_produk = p.id_produk
    WHERE d.id_pesanan = :id
");
$stmtItems->execute([':id' => $id_pesanan]);
$items = $stmtItems->fetchAll();

$page_title = 'Detail Pesanan ' . $pesanan['kode_pesanan'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 my-2">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4 d-print-none">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('user/pesanan.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Riwayat Pesanan</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($pesanan['kode_pesanan']) ?></li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="font-heading fw-bold mb-1">Rincian Pesanan</h2>
            <p class="text-muted small mb-0">Nomor Faktur: <strong><?= e($pesanan['kode_pesanan']) ?></strong></p>
        </div>
        <div class="d-flex gap-2 mt-2 mt-md-0 d-print-none">
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak Invoice
            </button>
            <a href="<?= base_url('user/pesanan.php') ?>" class="btn btn-niken-outline btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Main Order Details Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4" style="border: 1px solid var(--niken-border) !important;">
        <!-- Header Brand & Meta -->
        <div class="d-flex justify-content-between align-items-center border-bottom pb-4 mb-4">
            <div>
                <h4 class="font-heading fw-bold mb-0 text-pink" style="color: var(--niken-pink);">Niken Store</h4>
                <small class="text-muted">Bukti Pembelian &amp; Invoice Resmi</small>
            </div>
            <div class="text-end">
                <div class="mb-1"><?= render_status_badge($pesanan['status_pesanan']) ?></div>
                <small class="text-muted d-block"><?= format_tanggal_indo($pesanan['created_at']) ?></small>
            </div>
        </div>

        <!-- Info Penerima & Pengiriman -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light h-100 border">
                    <h6 class="fw-bold mb-2 small text-uppercase text-muted">Tujuan Pengiriman:</h6>
                    <div class="fw-bold fs-6 mb-1"><?= e($pesanan['nama_penerima']) ?></div>
                    <div class="small text-muted mb-2"><i class="bi bi-telephone me-1"></i> <?= e($pesanan['telepon_penerima']) ?></div>
                    <div class="small text-dark"><?= nl2br(e($pesanan['alamat_pengiriman'])) ?></div>
                    <?php if (!empty($pesanan['catatan'])): ?>
                        <div class="mt-2 pt-2 border-top small text-muted">
                            <em>Catatan: <?= e($pesanan['catatan']) ?></em>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light h-100 border">
                    <h6 class="fw-bold mb-2 small text-uppercase text-muted">Metode &amp; Status Pembayaran:</h6>
                    <div class="mb-2">
                        <span class="text-muted small">Kurir Pengiriman:</span>
                        <div class="fw-semibold"><?= e($pesanan['metode_pengiriman']) ?></div>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted small">Metode Pembayaran:</span>
                        <div class="fw-semibold"><?= e($pesanan['metode_pembayaran']) ?></div>
                    </div>
                    <div>
                        <span class="text-muted small">Status Pembayaran:</span>
                        <div>
                            <?php if ($pesanan['status_bayar'] === 'Lunas'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Lunas</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-2 py-1">Pending / Menunggu</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Item Pesanan -->
        <h6 class="fw-bold font-heading mb-3">Item Pembelian</h6>
        <div class="table-responsive mb-4">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nama Produk</th>
                        <th class="text-center">Harga Satuan</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!empty($it['foto'])): ?>
                                        <img src="<?= base_url('assets/images/products/' . e($it['foto'])) ?>" alt="" class="rounded border" style="width: 40px; height: 40px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                    <?php endif; ?>
                                    <span class="fw-medium"><?= e($it['nama_produk']) ?></span>
                                </div>
                            </td>
                            <td class="text-center small"><?= format_rupiah($it['harga_satuan']) ?></td>
                            <td class="text-center small"><?= (int)$it['jumlah'] ?></td>
                            <td class="text-end fw-semibold small"><?= format_rupiah($it['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end text-muted small">Subtotal Produk:</th>
                        <td class="text-end fw-semibold small"><?= format_rupiah($pesanan['total_produk']) ?></td>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end text-muted small">Biaya Pengiriman (<?= e($pesanan['metode_pengiriman']) ?>):</th>
                        <td class="text-end fw-semibold small"><?= format_rupiah($pesanan['ongkos_kirim']) ?></td>
                    </tr>
                    <tr class="table-light">
                        <th colspan="3" class="text-end fw-bold">Total Tagihan:</th>
                        <td class="text-end fw-bold fs-5" style="color: var(--niken-pink-hover);"><?= format_rupiah($pesanan['total_bayar']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
