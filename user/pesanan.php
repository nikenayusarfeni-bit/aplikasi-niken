<?php
/**
 * Riwayat Pesanan Pelanggan - Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_login('login.php');

$db = getDB();
$userId = $_SESSION['user_id'];

// Ambil riwayat pesanan milik pelanggan
$stmt = $db->prepare("
    SELECT p.*, COUNT(d.id_detail) as total_item
    FROM pesanan p
    LEFT JOIN detail_pesanan d ON p.id_pesanan = d.id_pesanan
    WHERE p.id_user = :uid
    GROUP BY p.id_pesanan
    ORDER BY p.id_pesanan DESC
");
$stmt->execute([':uid' => $userId]);
$orders = $stmt->fetchAll();

$page_title = 'Riwayat Pesanan Saya';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 my-2">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Riwayat Pesanan</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="font-heading fw-bold mb-1">Riwayat Pesanan Saya</h2>
            <p class="text-muted small mb-0">Pantau proses pengiriman dan status transaksi belanja Anda</p>
        </div>
        <a href="<?= base_url('shop.php') ?>" class="btn btn-niken-outline btn-sm">
            <i class="bi bi-bag me-1"></i> Belanja Lagi
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 bg-white rounded-4 border p-5 shadow-sm">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 72px; height: 72px; background: var(--niken-pink-light); color: var(--niken-pink);">
                <i class="bi bi-receipt fs-1"></i>
            </div>
            <h5 class="fw-bold mb-2">Belum Ada Riwayat Pesanan</h5>
            <p class="text-muted small mb-4">Anda belum pernah melakukan pemesanan produk di Niken Store.</p>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-niken">Mulai Belanja Sekarang</a>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border: 1px solid var(--niken-border) !important;">
            <div class="table-responsive">
                <table class="table niken-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Tanggal</th>
                            <th>Pengiriman</th>
                            <th>Total Pembayaran</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark"><?= e($ord['kode_pesanan']) ?></span>
                                    <small class="text-muted d-block"><?= (int)$ord['total_item'] ?> item produk</small>
                                </td>
                                <td class="small text-muted">
                                    <?= format_tanggal_indo($ord['created_at']) ?>
                                </td>
                                <td class="small">
                                    <span class="fw-medium"><?= e($ord['metode_pengiriman']) ?></span>
                                    <small class="text-muted d-block"><?= e($ord['metode_pembayaran']) ?></small>
                                </td>
                                <td class="fw-bold" style="color: var(--niken-pink-hover);">
                                    <?= format_rupiah($ord['total_bayar']) ?>
                                </td>
                                <td class="text-center">
                                    <?= render_status_badge($ord['status_pesanan']) ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= base_url('user/pesanan_detail.php?id=' . $ord['id_pesanan']) ?>" class="btn btn-niken-light px-3 py-1">
                                            <i class="bi bi-eye me-1"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
