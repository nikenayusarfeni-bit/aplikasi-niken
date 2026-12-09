<?php
/**
 * Manajemen Pelanggan - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();
$search = trim($_GET['q'] ?? '');

$where = ["u.role = 'pelanggan'"];
$params = [];

if (!empty($search)) {
    $where[] = "(u.nama_lengkap LIKE :q1 OR u.email LIKE :q2 OR u.telepon LIKE :q3)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

$whereClause = implode(" AND ", $where);

// Ambil data pelanggan beserta jumlah pesanan dan total belanja
$query = "
    SELECT u.*, 
           COUNT(p.id_pesanan) as total_pesanan,
           COALESCE(SUM(CASE WHEN p.status_pesanan != 'Dibatalkan' THEN p.total_bayar ELSE 0 END), 0) as total_belanja
    FROM users u
    LEFT JOIN pesanan p ON u.id_user = p.id_user
    WHERE {$whereClause}
    GROUP BY u.id_user
    ORDER BY u.id_user DESC
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$admin_title = 'Daftar Pelanggan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Daftar Pelanggan Terdaftar</h3>
        <p class="text-muted small mb-0">Lihat data akun, kontak, dan riwayat akumulasi belanja pelanggan Niken Store</p>
    </div>
</div>

<!-- Search Input -->
<div class="admin-card p-3 mb-4">
    <form action="<?= base_url('admin/pelanggan.php') ?>" method="GET" class="row g-3 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nama pelanggan, email, atau nomor HP..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Cari Pelanggan</button>
            <?php if (!empty($search)): ?>
                <a href="<?= base_url('admin/pelanggan.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Pelanggan -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak Telepon</th>
                    <th>Alamat Pengiriman</th>
                    <th>Bergabung</th>
                    <th class="text-center">Total Pesanan</th>
                    <th class="text-end">Akumulasi Belanja</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2"></i>
                            Tidak ada data pelanggan yang sesuai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 38px; height: 38px; background: var(--admin-pink); font-size: 0.9rem; font-weight: 600;">
                                        <?= strtoupper(substr($c['nama_lengkap'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?= e($c['nama_lengkap']) ?></div>
                                        <small class="text-muted"><?= e($c['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <?= e($c['telepon'] ?: '-') ?>
                            </td>
                            <td class="small text-muted" style="max-width: 250px;">
                                <?= e($c['alamat'] ?: '-') ?>
                            </td>
                            <td class="small text-muted">
                                <?= date('d/m/Y', strtotime($c['created_at'])) ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-3 py-1"><?= (int)$c['total_pesanan'] ?> pesanan</span>
                            </td>
                            <td class="text-end fw-bold" style="color: var(--admin-pink);">
                                <?= format_rupiah($c['total_belanja']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
