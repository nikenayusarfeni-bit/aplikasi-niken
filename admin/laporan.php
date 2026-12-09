<?php
/**
 * Laporan Penjualan - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();

// Periode tanggal default (awal bulan ini sampai hari ini)
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

// Query laporan penjualan dalam rentang tanggal
$query = "
    SELECT p.*, u.nama_lengkap, u.email,
           COUNT(d.id_detail) as jumlah_item
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN detail_pesanan d ON p.id_pesanan = d.id_pesanan
    WHERE DATE(p.created_at) BETWEEN :tgl_mulai AND :tgl_selesai
      AND p.status_pesanan != 'Dibatalkan'
    GROUP BY p.id_pesanan
    ORDER BY p.id_pesanan DESC
";
$stmt = $db->prepare($query);
$stmt->execute([
    ':tgl_mulai'   => $tgl_mulai,
    ':tgl_selesai' => $tgl_selesai
]);
$transaksi = $stmt->fetchAll();

// Hitung ringkasan total
$totalOmzet = 0;
$totalOngkir = 0;
$totalItemTerjual = 0;
$totalPesanan = count($transaksi);

foreach ($transaksi as $t) {
    $totalOmzet += (float)$t['total_bayar'];
    $totalOngkir += (float)$t['ongkos_kirim'];
    $totalItemTerjual += (int)$t['jumlah_item'];
}

$admin_title = 'Laporan Penjualan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Laporan Penjualan</h3>
        <p class="text-muted small mb-0">Rekapitulasi transaksi pendapatan toko Niken Store berdasarkan periode tanggal</p>
    </div>
    <div class="d-flex flex-wrap gap-2 d-print-none">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
        <div class="btn-group">
            <button type="button" class="btn btn-niken dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-1"></i> Export Laporan
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-item py-2" href="<?= base_url('proses/export_laporan_excel.php?tgl_mulai=' . urlencode($tgl_mulai) . '&tgl_selesai=' . urlencode($tgl_selesai)) ?>">
                        <i class="bi bi-file-earmark-excel text-success me-2"></i> Export ke Excel (.xlsx)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="<?= base_url('proses/export_laporan_pdf.php?tgl_mulai=' . urlencode($tgl_mulai) . '&tgl_selesai=' . urlencode($tgl_selesai)) ?>">
                        <i class="bi bi-file-earmark-pdf text-danger me-2"></i> Export ke PDF (.pdf)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="<?= base_url('proses/export_laporan_word.php?tgl_mulai=' . urlencode($tgl_mulai) . '&tgl_selesai=' . urlencode($tgl_selesai)) ?>">
                        <i class="bi bi-file-earmark-word text-primary me-2"></i> Export ke Word (.docx)
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Filter Periode Tanggal -->
<div class="admin-card p-3 mb-4 d-print-none">
    <form action="<?= base_url('admin/laporan.php') ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label fw-semibold small text-muted">Mulai Tanggal</label>
            <input type="date" name="tgl_mulai" class="form-control" value="<?= e($tgl_mulai) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold small text-muted">Sampai Tanggal</label>
            <input type="date" name="tgl_selesai" class="form-control" value="<?= e($tgl_selesai) ?>" required>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">
                <i class="bi bi-funnel me-1"></i> Tampilkan Laporan
            </button>
            <a href="<?= base_url('admin/laporan.php') ?>" class="btn btn-outline-secondary" title="Reset Periode">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Header Cetak Khusus Print -->
<div class="d-none d-print-block mb-4 text-center">
    <h3 class="fw-bold mb-0">NIKEN STORE - TOKO ONLINE</h3>
    <h5 class="fw-semibold mb-1">LAPORAN REKAPITULASI PENJUALAN</h5>
    <p class="small text-muted mb-3">Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
    <hr>
</div>

<!-- Stat Ringkasan Laporan -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Omzet Penjualan</span>
                <div class="stat-number fs-5 text-pink" style="color: var(--admin-pink);"><?= format_rupiah($totalOmzet) ?></div>
            </div>
            <div class="stat-icon pink"><i class="bi bi-cash-coin"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Transaksi Selesai</span>
                <div class="stat-number"><?= $totalPesanan ?> Pesanan</div>
            </div>
            <div class="stat-icon blue"><i class="bi bi-cart-check"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Item Terjual</span>
                <div class="stat-number"><?= $totalItemTerjual ?> Item</div>
            </div>
            <div class="stat-icon green"><i class="bi bi-box-seam"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Ongkos Kirim</span>
                <div class="stat-number fs-6 text-muted"><?= format_rupiah($totalOngkir) ?></div>
            </div>
            <div class="stat-icon amber"><i class="bi bi-truck"></i></div>
        </div>
    </div>
</div>

<!-- Tabel Laporan Penjualan -->
<div class="admin-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="admin-card-title mb-0">Rincian Transaksi Penjualan</h5>
        <span class="badge bg-light text-muted border">Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> - <?= date('d/m/Y', strtotime($tgl_selesai)) ?></span>
    </div>

    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nomor Pesanan</th>
                    <th>Tanggal Transaksi</th>
                    <th>Nama Pembeli</th>
                    <th>Metode Pembayaran</th>
                    <th>Status Pesanan</th>
                    <th class="text-end">Total Belanja</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksi)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                            Tidak ada data transaksi penjualan pada periode ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($transaksi as $tr): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <a href="<?= base_url('admin/pesanan_detail.php?id=' . $tr['id_pesanan']) ?>" class="fw-bold text-dark text-decoration-none">
                                    <?= e($tr['kode_pesanan']) ?>
                                </a>
                            </td>
                            <td class="small text-muted">
                                <?= format_tanggal_indo($tr['created_at']) ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($tr['nama_lengkap']) ?></div>
                                <small class="text-muted"><?= e($tr['telepon_penerima']) ?></small>
                            </td>
                            <td class="small">
                                <?= e($tr['metode_pembayaran']) ?>
                            </td>
                            <td>
                                <?= render_status_badge($tr['status_pesanan']) ?>
                            </td>
                            <td class="text-end fw-bold" style="color: var(--admin-pink);">
                                <?= format_rupiah($tr['total_bayar']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <th colspan="6" class="text-end fw-bold">TOTAL OMZET PERIODE INI:</th>
                    <td class="text-end fw-bold fs-5 text-pink" style="color: var(--admin-pink);"><?= format_rupiah($totalOmzet) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
