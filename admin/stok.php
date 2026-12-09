<?php
/**
 * Manajemen Stok - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();

// Handle Quick Stock Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stock') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan gagal.');
        redirect('admin/stok.php');
    }

    $id_produk = (int)($_POST['id_produk'] ?? 0);
    $stok_baru = (int)($_POST['stok'] ?? 0);

    if ($id_produk > 0 && $stok_baru >= 0) {
        $stmt = $db->prepare("UPDATE produk SET stok = :stok, updated_at = NOW() WHERE id_produk = :id");
        $stmt->execute([':stok' => $stok_baru, ':id' => $id_produk]);
        set_flash('success', 'Stok produk berhasil diperbarui menjadi ' . $stok_baru . ' item.');
    }
    redirect('admin/stok.php');
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];

if ($filter === 'critical') {
    $where[] = "p.stok > 0 AND p.stok <= 5";
} elseif ($filter === 'out') {
    $where[] = "p.stok = 0";
} elseif ($filter === 'safe') {
    $where[] = "p.stok > 5";
}

if (!empty($search)) {
    $where[] = "p.nama_produk LIKE :q";
    $params[':q'] = '%' . $search . '%';
}

$whereClause = implode(" AND ", $where);

$query = "
    SELECT p.*, k.nama_kategori 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE {$whereClause}
    ORDER BY p.stok ASC, p.nama_produk ASC
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Statistik Stok
$totalHabis = (int)$db->query("SELECT COUNT(*) FROM produk WHERE stok = 0")->fetchColumn();
$totalKritis = (int)$db->query("SELECT COUNT(*) FROM produk WHERE stok > 0 AND stok <= 5")->fetchColumn();
$totalAman = (int)$db->query("SELECT COUNT(*) FROM produk WHERE stok > 5")->fetchColumn();

$admin_title = 'Manajemen Stok Produk';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Stok Inventori</h3>
        <p class="text-muted small mb-0">Pantau dan perbarui ketersediaan kuantitas stok barang secara cepat</p>
    </div>
</div>

<!-- Kartu Ringkasan Stok -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="<?= base_url('admin/stok.php?filter=out') ?>" class="text-decoration-none">
            <div class="stat-card border-danger-subtle <?= $filter === 'out' ? 'bg-danger-subtle' : '' ?>">
                <div>
                    <span class="stat-label text-danger">Stok Habis (0 Item)</span>
                    <div class="stat-number text-danger"><?= $totalHabis ?></div>
                </div>
                <div class="stat-icon" style="background: #ffe5ec; color: #d90429;">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="<?= base_url('admin/stok.php?filter=critical') ?>" class="text-decoration-none">
            <div class="stat-card border-warning-subtle <?= $filter === 'critical' ? 'bg-warning-subtle' : '' ?>">
                <div>
                    <span class="stat-label text-warning-emphasis">Stok Kritis (&le; 5 Item)</span>
                    <div class="stat-number text-warning-emphasis"><?= $totalKritis ?></div>
                </div>
                <div class="stat-icon amber">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="<?= base_url('admin/stok.php?filter=safe') ?>" class="text-decoration-none">
            <div class="stat-card border-success-subtle <?= $filter === 'safe' ? 'bg-success-subtle' : '' ?>">
                <div>
                    <span class="stat-label text-success">Stok Aman (&gt; 5 Item)</span>
                    <div class="stat-number text-success"><?= $totalAman ?></div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filter & Search Bar -->
<div class="admin-card p-3 mb-4">
    <form action="<?= base_url('admin/stok.php') ?>" method="GET" class="row g-3 align-items-center">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <div class="col-md-8">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nama produk untuk update stok..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Cari</button>
            <?php if (!empty($search) || $filter !== 'all'): ?>
                <a href="<?= base_url('admin/stok.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Penyesuaian Stok Cepat -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 60px;">Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th class="text-center">Status Stok</th>
                    <th class="text-center" style="min-width: 220px;">Penyesuaian Stok Cepat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">Tidak ada data produk dalam kategori stok ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= base_url('assets/images/products/' . e($p['foto'])) ?>" alt="" class="rounded border" style="width: 48px; height: 48px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?= e($p['nama_produk']) ?></span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($p['nama_kategori']) ?></span>
                            </td>
                            <td class="small fw-semibold"><?= format_rupiah($p['harga']) ?></td>
                            <td class="text-center">
                                <?php if ($p['stok'] == 0): ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-1">Stok Habis (0)</span>
                                <?php elseif ($p['stok'] <= 5): ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Kritis (<?= (int)$p['stok'] ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1"><?= (int)$p['stok'] ?> item</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <form action="<?= base_url('admin/stok.php') ?>" method="POST" class="d-flex align-items-center justify-content-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="id_produk" value="<?= $p['id_produk'] ?>">
                                    <div class="input-group input-group-sm" style="width: 140px;">
                                        <button class="btn btn-outline-secondary" type="button" onclick="this.nextElementSibling.stepDown()"><i class="bi bi-dash"></i></button>
                                        <input type="number" name="stok" class="form-control text-center fw-bold" value="<?= (int)$p['stok'] ?>" min="0" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.stepUp()"><i class="bi bi-plus"></i></button>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-niken py-1 px-3" title="Simpan Stok">
                                        <i class="bi bi-check2"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
