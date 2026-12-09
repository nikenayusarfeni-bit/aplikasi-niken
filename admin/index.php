<?php
/**
 * Dashboard Admin - Niken Store
 */
$admin_title = 'Dashboard Ringkasan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';

$db = getDB();

// 1. Total Produk
$totalProduk = (int)$db->query("SELECT COUNT(*) FROM produk")->fetchColumn();

// 2. Total Pelanggan
$totalPelanggan = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();

// 3. Total Pesanan
$totalPesanan = (int)$db->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();

// 4. Total Penjualan (kecuali yang dibatalkan)
$totalPenjualan = (float)$db->query("SELECT COALESCE(SUM(total_bayar), 0) FROM pesanan WHERE status_pesanan != 'Dibatalkan'")->fetchColumn();

// 5. Pesanan Terbaru
$stmtRecent = $db->query("
    SELECT p.*, u.nama_lengkap 
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    ORDER BY p.id_pesanan DESC 
    LIMIT 6
");
$pesananTerbaru = $stmtRecent->fetchAll();

// 6. Produk Stok Menipis (<= 5)
$stmtLowStock = $db->query("
    SELECT p.*, k.nama_kategori 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE p.stok <= 5
    ORDER BY p.stok ASC 
    LIMIT 5
");
$produkStokMenipis = $stmtLowStock->fetchAll();

// 7. Data Grafik Penjualan 7 Hari Terakhir
$salesData = [];
$labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $displayDate = date('d M', strtotime($date));
    $labels[] = $displayDate;

    $stmtDay = $db->prepare("
        SELECT COALESCE(SUM(total_bayar), 0) 
        FROM pesanan 
        WHERE DATE(created_at) = :d AND status_pesanan != 'Dibatalkan'
    ");
    $stmtDay->execute([':d' => $date]);
    $salesData[] = (float)$stmtDay->fetchColumn();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Ringkasan Toko</h3>
        <p class="text-muted small mb-0">Selamat datang kembali di panel administrasi Niken Store.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/produk_tambah.php') ?>" class="btn btn-sm btn-niken">
            <i class="bi bi-plus-circle me-1"></i> Tambah Produk Baru
        </a>
        <a href="<?= base_url('admin/laporan.php') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </a>
    </div>
</div>

<!-- 4 Stat Metric Cards -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Penjualan</span>
                <div class="stat-number fs-4" style="color: var(--admin-pink);"><?= format_rupiah($totalPenjualan) ?></div>
            </div>
            <div class="stat-icon pink">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Pesanan</span>
                <div class="stat-number"><?= number_format($totalPesanan) ?></div>
            </div>
            <div class="stat-icon blue">
                <i class="bi bi-cart-check"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Produk Aktif</span>
                <div class="stat-number"><?= number_format($totalProduk) ?></div>
            </div>
            <div class="stat-icon green">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Pelanggan</span>
                <div class="stat-number"><?= number_format($totalPelanggan) ?></div>
            </div>
            <div class="stat-icon amber">
                <i class="bi bi-people"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Grafik Penjualan (Chart.js) -->
    <div class="col-lg-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5 class="admin-card-title">
                    <i class="bi bi-graph-up text-pink me-2" style="color: var(--admin-pink);"></i>
                    Grafik Penjualan 7 Hari Terakhir
                </h5>
                <span class="badge bg-light text-muted border">Minggu Ini</span>
            </div>
            <div style="height: 300px; position: relative;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5 class="admin-card-title text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Stok Perlu Restok
                </h5>
                <a href="<?= base_url('admin/stok.php') ?>" class="small text-decoration-none">Kelola Stok</a>
            </div>
            <?php if (empty($produkStokMenipis)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-check-circle fs-2 text-success d-block mb-1"></i>
                    Semua stok produk dalam kondisi aman.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($produkStokMenipis as $ls): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= base_url('assets/images/products/' . e($ls['foto'])) ?>" alt="" class="rounded border" style="width: 38px; height: 38px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                <div>
                                    <div class="fw-semibold small text-truncate" style="max-width: 140px;"><?= e($ls['nama_produk']) ?></div>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?= e($ls['nama_kategori']) ?></span>
                                </div>
                            </div>
                            <span class="badge bg-danger rounded-pill px-2 py-1">Sisa <?= (int)$ls['stok'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Daftar Pesanan Terbaru -->
<div class="admin-card">
    <div class="admin-card-header">
        <h5 class="admin-card-title">
            <i class="bi bi-clock-history text-muted me-2"></i>
            Daftar Pesanan Terbaru
        </h5>
        <a href="<?= base_url('admin/pesanan.php') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            Lihat Semua Pesanan <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Tanggal Transaksi</th>
                    <th>Metode Pembayaran</th>
                    <th>Total Bayar</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pesananTerbaru)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pesanan terbaru.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pesananTerbaru as $p): ?>
                        <tr>
                            <td>
                                <span class="fw-bold"><?= e($p['kode_pesanan']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($p['nama_lengkap']) ?></div>
                                <small class="text-muted"><?= e($p['telepon_penerima']) ?></small>
                            </td>
                            <td class="small text-muted"><?= format_tanggal_indo($p['created_at']) ?></td>
                            <td class="small"><?= e($p['metode_pembayaran']) ?></td>
                            <td class="fw-bold" style="color: var(--admin-pink);"><?= format_rupiah($p['total_bayar']) ?></td>
                            <td class="text-center"><?= render_status_badge($p['status_pesanan']) ?></td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/pesanan_detail.php?id=' . $p['id_pesanan']) ?>" class="btn btn-sm btn-niken-light px-3 py-1">
                                    <i class="bi bi-eye me-1"></i> Kelola
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Total Penjualan (Rp)',
                data: <?= json_encode($salesData) ?>,
                borderColor: '#e8879b',
                backgroundColor: 'rgba(232, 135, 155, 0.15)',
                borderWidth: 3,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#e8879b',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                        }
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
