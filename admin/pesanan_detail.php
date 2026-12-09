<?php
/**
 * Kelola Detail Pesanan - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$id_pesanan = (int)($_GET['id'] ?? 0);
if ($id_pesanan <= 0) {
    redirect('admin/pesanan.php');
}

$db = getDB();

// Handle Update Status Pesanan & Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/pesanan_detail.php?id=' . $id_pesanan);
    }

    $statusBaru = $_POST['status_pesanan'] ?? '';
    $statusBayarBaru = $_POST['status_pembayaran'] ?? '';

    $allowedStatus = ['Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
    $allowedBayar = ['Pending', 'Lunas', 'Gagal'];

    if (in_array($statusBaru, $allowedStatus) && in_array($statusBayarBaru, $allowedBayar)) {
        // Cek status saat ini
        $stmtCurr = $db->prepare("SELECT status_pesanan FROM pesanan WHERE id_pesanan = :id");
        $stmtCurr->execute([':id' => $id_pesanan]);
        $statusLama = $stmtCurr->fetchColumn();

        // Jika dibatalkan dan sebelumnya bukan dibatalkan, kembalikan stok produk
        if ($statusBaru === 'Dibatalkan' && $statusLama !== 'Dibatalkan') {
            $stmtItems = $db->prepare("SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = :id");
            $stmtItems->execute([':id' => $id_pesanan]);
            $itemsReturn = $stmtItems->fetchAll();

            $stmtRestore = $db->prepare("UPDATE produk SET stok = stok + :qty WHERE id_produk = :id");
            foreach ($itemsReturn as $it) {
                if (!empty($it['id_produk'])) {
                    $stmtRestore->execute([':qty' => $it['jumlah'], ':id' => $it['id_produk']]);
                }
            }
        }

        // Update status pesanan
        $upOrder = $db->prepare("UPDATE pesanan SET status_pesanan = :st, updated_at = NOW() WHERE id_pesanan = :id");
        $upOrder->execute([':st' => $statusBaru, ':id' => $id_pesanan]);

        // Update status pembayaran
        $upBayar = $db->prepare("UPDATE pembayaran SET status = :sb WHERE id_pesanan = :id");
        $upBayar->execute([':sb' => $statusBayarBaru, ':id' => $id_pesanan]);

        set_flash('success', 'Status pesanan dan status pembayaran berhasil diperbarui!');
    }

    redirect('admin/pesanan_detail.php?id=' . $id_pesanan);
}

// Ambil info pesanan lengkap
$stmt = $db->prepare("
    SELECT p.*, u.nama_lengkap, u.email, pb.status as status_bayar, pb.tanggal_bayar, pb.bukti_bayar
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pesanan = :id
    LIMIT 1
");
$stmt->execute([':id' => $id_pesanan]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    redirect('admin/pesanan.php');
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

$admin_title = 'Kelola Pesanan: ' . $pesanan['kode_pesanan'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Rincian Pesanan: <?= e($pesanan['kode_pesanan']) ?></h3>
        <p class="text-muted small mb-0">Waktu Pemesanan: <?= format_tanggal_indo($pesanan['created_at']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Faktur
        </button>
        <a href="<?= base_url('admin/pesanan.php') ?>" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Form Perbarui Status -->
    <div class="col-lg-4">
        <div class="admin-card">
            <h5 class="admin-card-title mb-3">Update Status Pesanan</h5>
            <form action="<?= base_url('admin/pesanan_detail.php?id=' . $id_pesanan) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_order_status">

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Status Pesanan</label>
                    <select name="status_pesanan" class="form-select">
                        <?php 
                        $statusOptions = ['Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
                        foreach ($statusOptions as $opt): 
                        ?>
                            <option value="<?= $opt ?>" <?= $pesanan['status_pesanan'] === $opt ? 'selected' : '' ?>>
                                <?= $opt ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Status Pembayaran</label>
                    <select name="status_pembayaran" class="form-select">
                        <option value="Pending" <?= $pesanan['status_bayar'] === 'Pending' ? 'selected' : '' ?>>Pending / Menunggu</option>
                        <option value="Lunas" <?= $pesanan['status_bayar'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="Gagal" <?= $pesanan['status_bayar'] === 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-niken w-100">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Status
                </button>
            </form>
        </div>

        <!-- Info Pembeli -->
        <div class="admin-card">
            <h5 class="admin-card-title mb-3">Informasi Pelanggan</h5>
            <div class="mb-2">
                <span class="text-muted small d-block">Nama Akun:</span>
                <span class="fw-semibold"><?= e($pesanan['nama_lengkap']) ?></span>
            </div>
            <div class="mb-2">
                <span class="text-muted small d-block">Email:</span>
                <span><?= e($pesanan['email']) ?></span>
            </div>
            <div class="mb-2">
                <span class="text-muted small d-block">Nama Penerima Paket:</span>
                <span class="fw-semibold"><?= e($pesanan['nama_penerima']) ?></span>
            </div>
            <div class="mb-2">
                <span class="text-muted small d-block">Nomor Telepon:</span>
                <span><?= e($pesanan['telepon_penerima']) ?></span>
            </div>
            <div class="mb-0">
                <span class="text-muted small d-block">Alamat Pengiriman:</span>
                <span class="small"><?= nl2br(e($pesanan['alamat_pengiriman'])) ?></span>
            </div>
        </div>
    </div>

    <!-- Rincian Produk & Tagihan -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="admin-card-title mb-0">Rincian Barang yang Dipesan</h5>
                <div><?= render_status_badge($pesanan['status_pesanan']) ?></div>
            </div>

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
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($it['foto'])): ?>
                                            <img src="<?= base_url('assets/images/products/' . e($it['foto'])) ?>" alt="" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                        <?php endif; ?>
                                        <span class="fw-semibold text-dark"><?= e($it['nama_produk']) ?></span>
                                    </div>
                                </td>
                                <td class="text-center small"><?= format_rupiah($it['harga_satuan']) ?></td>
                                <td class="text-center fw-bold small"><?= (int)$it['jumlah'] ?></td>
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
                            <th colspan="3" class="text-end text-muted small">Ongkos Kirim (<?= e($pesanan['metode_pengiriman']) ?>):</th>
                            <td class="text-end fw-semibold small"><?= format_rupiah($pesanan['ongkos_kirim']) ?></td>
                        </tr>
                        <tr class="table-light">
                            <th colspan="3" class="text-end fw-bold">Total Pembayaran:</th>
                            <td class="text-end fw-bold fs-5" style="color: var(--admin-pink);"><?= format_rupiah($pesanan['total_bayar']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="p-3 bg-light rounded-3 border">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Metode Pengiriman:</small>
                        <strong><?= e($pesanan['metode_pengiriman']) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Metode Pembayaran:</small>
                        <strong><?= e($pesanan['metode_pembayaran']) ?></strong>
                    </div>
                    <?php if (!empty($pesanan['catatan'])): ?>
                        <div class="col-12 mt-2 pt-2 border-top">
                            <small class="text-muted d-block">Catatan Pembeli:</small>
                            <span class="small fst-italic">"<?= e($pesanan['catatan']) ?>"</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
