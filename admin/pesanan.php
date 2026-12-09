<?php
/**
 * Manajemen Pesanan - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($statusFilter)) {
    $where[] = "p.status_pesanan = :status";
    $params[':status'] = $statusFilter;
}

if (!empty($search)) {
    $where[] = "(p.kode_pesanan LIKE :q1 OR p.nama_penerima LIKE :q2 OR u.nama_lengkap LIKE :q3)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

$whereClause = implode(" AND ", $where);

// Hitung total pesanan untuk pagination
$countSql = "SELECT COUNT(*) FROM pesanan p JOIN users u ON p.id_user = u.id_user WHERE {$whereClause}";
$stmtCount = $db->prepare($countSql);
$stmtCount->execute($params);
$totalOrders = (int)$stmtCount->fetchColumn();

// Pagination
$perPage = 10;
$totalPages = ceil($totalOrders / $perPage);
$currentPage = max(1, min((int)($_GET['page'] ?? 1), max(1, $totalPages)));
$offset = ($currentPage - 1) * $perPage;

$query = "
    SELECT p.*, u.nama_lengkap, u.email, pb.status as status_bayar
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE {$whereClause}
    ORDER BY p.id_pesanan DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $db->prepare($query);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->execute();
$orders = $stmt->fetchAll();

// Hitung counter status
$counts = [
    'all'       => (int)$db->query("SELECT COUNT(*) FROM pesanan")->fetchColumn(),
    'menunggu'  => (int)$db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu Pembayaran'")->fetchColumn(),
    'diproses'  => (int)$db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Diproses'")->fetchColumn(),
    'dikirim'   => (int)$db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Dikirim'")->fetchColumn(),
    'selesai'   => (int)$db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn(),
    'dibatalkan'=> (int)$db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Dibatalkan'")->fetchColumn(),
];

$admin_title = 'Manajemen Pesanan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Pesanan</h3>
        <p class="text-muted small mb-0">Kelola dan pantau seluruh transaksi belanja pelanggan</p>
    </div>
</div>

<!-- Status Tabs Filter -->
<div class="mb-4">
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/pesanan.php') ?>" class="btn btn-sm rounded-pill px-3 <?= empty($statusFilter) ? 'btn-dark' : 'btn-light border' ?>">
            Semua Pesanan (<?= $counts['all'] ?>)
        </a>
        <a href="<?= base_url('admin/pesanan.php?status=Menunggu Pembayaran') ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === 'Menunggu Pembayaran' ? 'btn-warning text-dark' : 'btn-light border' ?>">
            Menunggu Pembayaran (<?= $counts['menunggu'] ?>)
        </a>
        <a href="<?= base_url('admin/pesanan.php?status=Diproses') ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === 'Diproses' ? 'btn-info text-white' : 'btn-light border' ?>">
            Diproses (<?= $counts['diproses'] ?>)
        </a>
        <a href="<?= base_url('admin/pesanan.php?status=Dikirim') ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === 'Dikirim' ? 'btn-primary' : 'btn-light border' ?>">
            Dikirim (<?= $counts['dikirim'] ?>)
        </a>
        <a href="<?= base_url('admin/pesanan.php?status=Selesai') ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === 'Selesai' ? 'btn-success' : 'btn-light border' ?>">
            Selesai (<?= $counts['selesai'] ?>)
        </a>
        <a href="<?= base_url('admin/pesanan.php?status=Dibatalkan') ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === 'Dibatalkan' ? 'btn-danger' : 'btn-light border' ?>">
            Dibatalkan (<?= $counts['dibatalkan'] ?>)
        </a>
    </div>
</div>

<!-- Search Input -->
<div class="admin-card p-3 mb-4">
    <form action="<?= base_url('admin/pesanan.php') ?>" method="GET" class="row g-3 align-items-center">
        <?php if (!empty($statusFilter)): ?>
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <?php endif; ?>
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari kode pesanan (ORD-...) atau nama pembeli..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Cari Pesanan</button>
            <?php if (!empty($search) || !empty($statusFilter)): ?>
                <a href="<?= base_url('admin/pesanan.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Pesanan -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Tanggal Transaksi</th>
                    <th>Pengiriman</th>
                    <th>Total Bayar</th>
                    <th class="text-center">Status Pesanan</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-center" style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                            Tidak ada data pesanan yang sesuai filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <a href="<?= base_url('admin/pesanan_detail.php?id=' . $ord['id_pesanan']) ?>" class="fw-bold text-dark text-decoration-none">
                                    <?= e($ord['kode_pesanan']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($ord['nama_lengkap']) ?></div>
                                <small class="text-muted"><?= e($ord['telepon_penerima']) ?></small>
                            </td>
                            <td class="small text-muted">
                                <?= format_tanggal_indo($ord['created_at']) ?>
                            </td>
                            <td class="small">
                                <div><?= e($ord['metode_pengiriman']) ?></div>
                                <small class="text-muted"><?= e($ord['metode_pembayaran']) ?></small>
                            </td>
                            <td class="fw-bold" style="color: var(--admin-pink);">
                                <?= format_rupiah($ord['total_bayar']) ?>
                            </td>
                            <td class="text-center">
                                <?= render_status_badge($ord['status_pesanan']) ?>
                            </td>
                            <td class="text-center">
                                <?php if ($ord['status_bayar'] === 'Lunas'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Lunas</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-2 py-1">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/pesanan_detail.php?id=' . $ord['id_pesanan']) ?>" class="btn btn-sm btn-niken-light px-3 py-1">
                                    <i class="bi bi-sliders me-1"></i> Kelola
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <small class="text-muted">Halaman <?= $currentPage ?> dari <?= $totalPages ?></small>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($currentPage > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= base_url('admin/pesanan.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1]))) ?>">&laquo;</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="<?= base_url('admin/pesanan.php?' . http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= base_url('admin/pesanan.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1]))) ?>">&raquo;</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
