<?php
/**
 * Katalog Produk (Shop) - Niken Store
 */
$page_title = 'Katalog Produk';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$db = getDB();

// Parameter Filter & Search
$search = trim($_GET['q'] ?? '');
$kategori_slug = trim($_GET['kategori'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$filter = trim($_GET['filter'] ?? '');

// Ambil list semua kategori
try {
    $allCategories = $db->query("
        SELECT k.*, COUNT(p.id_produk) as count_prod
        FROM kategori k
        LEFT JOIN produk p ON k.id_kategori = p.id_kategori
        GROUP BY k.id_kategori
        ORDER BY k.nama_kategori ASC
    ")->fetchAll();
} catch (Exception $e) {
    $allCategories = [];
}

// Bangun query SQL dinamis
$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.nama_produk LIKE :q1 OR p.deskripsi LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

if (!empty($kategori_slug)) {
    $where[] = "k.slug = :kat_slug";
    $params[':kat_slug'] = $kategori_slug;
}

if ($filter === 'best_seller') {
    $where[] = "p.is_best_seller = 1";
}

// Sorting logic
$orderSql = "p.id_produk DESC"; // default newest
if ($sort === 'price_asc') {
    $orderSql = "p.harga ASC";
} elseif ($sort === 'price_desc') {
    $orderSql = "p.harga DESC";
} elseif ($sort === 'name_asc') {
    $orderSql = "p.nama_produk ASC";
}

$whereClause = implode(" AND ", $where);

// Hitung total data untuk pagination
$countSql = "SELECT COUNT(*) FROM produk p JOIN kategori k ON p.id_kategori = k.id_kategori WHERE {$whereClause}";
$stmtCount = $db->prepare($countSql);
$stmtCount->execute($params);
$totalProducts = (int)$stmtCount->fetchColumn();

// Pagination
$perPage = 8;
$totalPages = ceil($totalProducts / $perPage);
$currentPage = max(1, min((int)($_GET['page'] ?? 1), max(1, $totalPages)));
$offset = ($currentPage - 1) * $perPage;

// Ambil data produk
$querySql = "
    SELECT p.*, k.nama_kategori, k.slug as kategori_slug 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE {$whereClause}
    ORDER BY {$orderSql}
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $db->prepare($querySql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$products = $stmt->fetchAll();

// Dapatkan nama kategori terpilih jika ada
$currentCategoryName = 'Semua Kategori';
if (!empty($kategori_slug)) {
    foreach ($allCategories as $c) {
        if ($c['slug'] === $kategori_slug) {
            $currentCategoryName = $c['nama_kategori'];
            break;
        }
    }
}
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('shop.php') ?>" class="text-decoration-none text-muted">Katalog</a></li>
            <?php if (!empty($kategori_slug)): ?>
                <li class="breadcrumb-item active" aria-current="page"><?= e($currentCategoryName) ?></li>
            <?php endif; ?>
        </ol>
    </nav>

    <!-- Header Katalog -->
    <div class="row align-items-center mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <h2 class="font-heading fw-bold mb-1">
                <?= !empty($search) ? 'Pencarian: "' . e($search) . '"' : e($currentCategoryName) ?>
            </h2>
            <p class="text-muted small mb-0">Menampilkan <?= count($products) ?> dari total <?= $totalProducts ?> produk pilihan</p>
        </div>

        <!-- Filter & Sorting Dropdown -->
        <div class="col-md-6">
            <form action="<?= base_url('shop.php') ?>" method="GET" class="d-flex flex-wrap justify-content-md-end gap-2">
                <?php if (!empty($search)): ?>
                    <input type="hidden" name="q" value="<?= e($search) ?>">
                <?php endif; ?>
                <?php if (!empty($kategori_slug)): ?>
                    <input type="hidden" name="kategori" value="<?= e($kategori_slug) ?>">
                <?php endif; ?>

                <div class="d-flex align-items-center gap-2">
                    <label for="sortSelect" class="small text-muted text-nowrap fw-medium">Urutkan:</label>
                    <select id="sortSelect" name="sort" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()" style="min-width: 170px;">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga: Rendah ke Tinggi</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga: Tinggi ke Rendah</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nama: A - Z</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sidebar Filter Kategori -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-4" style="border: 1px solid var(--niken-border) !important;">
                <h6 class="font-heading fw-bold mb-3 pb-2 border-bottom">Kategori Produk</h6>
                <div class="list-group list-group-flush">
                    <a href="<?= base_url('shop.php' . (!empty($search) ? '?q=' . urlencode($search) : '')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center border-0 px-2 py-2 rounded-3 mb-1 <?= empty($kategori_slug) ? 'fw-bold' : '' ?>" style="<?= empty($kategori_slug) ? 'background: var(--niken-pink-light); color: var(--niken-pink-hover);' : 'color: var(--niken-text-dark);' ?>">
                        <span>Semua Kategori</span>
                        <span class="badge rounded-pill bg-light text-muted border"><?= array_sum(array_column($allCategories, 'count_prod')) ?></span>
                    </a>
                    <?php foreach ($allCategories as $c): ?>
                        <a href="<?= base_url('shop.php?kategori=' . e($c['slug']) . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center border-0 px-2 py-2 rounded-3 mb-1 <?= $kategori_slug === $c['slug'] ? 'fw-bold' : '' ?>" style="<?= $kategori_slug === $c['slug'] ? 'background: var(--niken-pink-light); color: var(--niken-pink-hover);' : 'color: var(--niken-text-dark);' ?>">
                            <span><?= e($c['nama_kategori']) ?></span>
                            <span class="badge rounded-pill bg-light text-muted border"><?= (int)$c['count_prod'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <hr class="my-3" style="border-color: var(--niken-border);">

                <!-- Reset Filter -->
                <?php if (!empty($search) || !empty($kategori_slug) || !empty($filter)): ?>
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-outline-secondary btn-sm w-100 rounded-pill">
                        <i class="bi bi-x-circle me-1"></i> Reset Semua Filter
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Daftar Produk Grid -->
        <div class="col-lg-9">
            <?php if (empty($products)): ?>
                <div class="text-center py-5 bg-white rounded-4 border p-5">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 72px; height: 72px; background: var(--niken-pink-light); color: var(--niken-pink);">
                        <i class="bi bi-search fs-1"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Produk Tidak Ditemukan</h5>
                    <p class="text-muted small mb-4">Maaf, kami tidak menemukan produk yang cocok dengan kriteria pencarian Anda.</p>
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-niken">Lihat Semua Produk</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($products as $prod): ?>
                        <div class="col-6 col-md-4">
                            <div class="product-card">
                                <?php if ($prod['is_best_seller']): ?>
                                    <div class="product-badge-corner">
                                        <span class="badge badge-pastel-pink shadow-sm">
                                            <i class="bi bi-fire me-1"></i> Terlaris
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div class="product-img-wrapper">
                                    <a href="<?= base_url('produk_detail.php?id=' . $prod['id_produk']) ?>">
                                        <img src="<?= base_url('assets/images/products/' . e($prod['foto'])) ?>" alt="<?= e($prod['nama_produk']) ?>" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                    </a>
                                </div>
                                <div class="product-body">
                                    <span class="product-category"><?= e($prod['nama_kategori']) ?></span>
                                    <h6 class="product-title">
                                        <a href="<?= base_url('produk_detail.php?id=' . $prod['id_produk']) ?>">
                                            <?= e($prod['nama_produk']) ?>
                                        </a>
                                    </h6>
                                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                                        <div class="product-price"><?= format_rupiah($prod['harga']) ?></div>
                                        <span class="product-stock <?= $prod['stok'] <= 5 ? 'text-danger fw-semibold' : '' ?>">
                                            Stok: <?= (int)$prod['stok'] ?>
                                        </span>
                                    </div>
                                    <form action="<?= base_url('proses/cart.php?action=add') ?>" method="POST" class="mt-auto">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_produk" value="<?= $prod['id_produk'] ?>">
                                        <input type="hidden" name="qty" value="1">
                                        <button type="submit" class="btn btn-niken-light w-100 py-2 d-flex align-items-center justify-content-center gap-1" <?= $prod['stok'] <= 0 ? 'disabled' : '' ?>>
                                            <i class="bi bi-bag-plus"></i>
                                            <span><?= $prod['stok'] > 0 ? '+ Keranjang' : 'Stok Habis' ?></span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php if ($currentPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill px-3 me-2 border" href="<?= base_url('shop.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1]))) ?>">
                                        &laquo; Sebelumnya
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link rounded-circle mx-1 border d-flex align-items-center justify-content-center <?= $i === $currentPage ? 'text-white' : '' ?>" style="width: 38px; height: 38px; <?= $i === $currentPage ? 'background-color: var(--niken-pink); border-color: var(--niken-pink);' : 'color: var(--niken-text-dark);' ?>" href="<?= base_url('shop.php?' . http_build_query(array_merge($_GET, ['page' => $i]))) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($currentPage < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill px-3 ms-2 border" href="<?= base_url('shop.php?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1]))) ?>">
                                        Berikutnya &raquo;
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
