<?php
/**
 * Manajemen Produk - Admin Niken Store
 */
$admin_title = 'Manajemen Produk';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');
$kategori_id = (int)($_GET['kategori'] ?? 0);

// Ambil list kategori untuk filter
$categories = $db->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.nama_produk LIKE :q1 OR p.deskripsi LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

if ($kategori_id > 0) {
    $where[] = "p.id_kategori = :kat_id";
    $params[':kat_id'] = $kategori_id;
}

$whereClause = implode(" AND ", $where);

// Hitung total produk untuk pagination
$countSql = "SELECT COUNT(*) FROM produk p WHERE {$whereClause}";
$stmtCount = $db->prepare($countSql);
$stmtCount->execute($params);
$totalProducts = (int)$stmtCount->fetchColumn();

// Pagination
$perPage = 10;
$totalPages = ceil($totalProducts / $perPage);
$currentPage = max(1, min((int)($_GET['page'] ?? 1), max(1, $totalPages)));
$offset = ($currentPage - 1) * $perPage;

// Ambil data produk
$querySql = "
    SELECT p.*, k.nama_kategori 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE {$whereClause}
    ORDER BY p.id_produk DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $db->prepare($querySql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->execute();
$products = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Produk</h3>
        <p class="text-muted small mb-0">Kelola katalog barang, harga, stok, dan gambar produk toko Anda</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/produk_tambah.php') ?>" class="btn btn-niken">
            <i class="bi bi-plus-lg me-1"></i> Tambah Produk
        </a>
        <a href="<?= base_url('admin/import_produk.php') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-file-earmark-arrow-up me-1"></i> Import Excel/CSV
        </a>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-1"></i> Export Data
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= base_url('proses/export_produk_excel.php') ?>"><i class="bi bi-file-earmark-excel text-success me-2"></i> Export ke Excel (.xlsx)</a></li>
                <li><a class="dropdown-item" href="<?= base_url('proses/export_produk_csv.php') ?>"><i class="bi bi-filetype-csv text-primary me-2"></i> Export ke CSV (.csv)</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- Filter dan Pencarian -->
<div class="admin-card p-3 mb-4">
    <form action="<?= base_url('admin/produk.php') ?>" method="GET" class="row g-3 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nama produk atau deskripsi..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <select name="kategori" class="form-select" onchange="this.form.submit()">
                <option value="0">Semua Kategori</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id_kategori'] ?>" <?= $kategori_id === (int)$c['id_kategori'] ? 'selected' : '' ?>>
                        <?= e($c['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
            <?php if (!empty($search) || $kategori_id > 0): ?>
                <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Data Produk -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 70px;">Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga Satuan</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                            Tidak ada data produk yang sesuai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= base_url('assets/images/products/' . e($p['foto'])) ?>" alt="" class="rounded-3 border" style="width: 52px; height: 52px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                            </td>
                            <td>
                                <a href="<?= base_url('produk_detail.php?id=' . $p['id_produk']) ?>" target="_blank" class="fw-bold text-dark text-decoration-none">
                                    <?= e($p['nama_produk']) ?>
                                </a>
                                <?php if ($p['is_best_seller']): ?>
                                    <span class="badge badge-pastel-pink ms-1"><i class="bi bi-fire"></i> Best Seller</span>
                                <?php endif; ?>
                                <small class="text-muted d-block" style="font-size: 0.78rem;">Slug: <?= e($p['slug']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($p['nama_kategori']) ?></span>
                            </td>
                            <td class="fw-semibold">
                                <?= format_rupiah($p['harga']) ?>
                            </td>
                            <td class="text-center">
                                <?php if ($p['stok'] <= 0): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1">Habis (0)</span>
                                <?php elseif ($p['stok'] <= 5): ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Kritis (<?= (int)$p['stok'] ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1"><?= (int)$p['stok'] ?> item</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small text-muted">
                                <?= date('d/m/Y', strtotime($p['created_at'])) ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('admin/produk_edit.php?id=' . $p['id_produk']) ?>" class="btn btn-outline-primary" title="Edit Produk">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="<?= base_url('admin/produk_hapus.php?id=' . $p['id_produk'] . '&csrf_token=' . generate_csrf_token()) ?>" class="btn btn-outline-danger btn-confirm-delete" data-confirm="Hapus produk '<?= e($p['nama_produk']) ?>'? Aksi ini tidak dapat dibatalkan!" title="Hapus Produk">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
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
                        <a class="page-link" href="<?= base_url('admin/produk.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1]))) ?>">&laquo;</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="<?= base_url('admin/produk.php?' . http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= base_url('admin/produk.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1]))) ?>">&raquo;</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
