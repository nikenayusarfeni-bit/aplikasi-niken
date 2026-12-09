<?php
/**
 * Detail Produk - Niken Store
 */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth_check.php';

$id_produk = (int)($_GET['id'] ?? 0);
if ($id_produk <= 0) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('shop.php');
}

$db = getDB();

// Ambil data produk dengan kategorinya
$stmt = $db->prepare("
    SELECT p.*, k.nama_kategori, k.slug as kategori_slug 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE p.id_produk = :id
    LIMIT 1
");
$stmt->execute([':id' => $id_produk]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk yang Anda cari tidak tersedia.');
    redirect('shop.php');
}

$page_title = $produk['nama_produk'];
$page_description = substr(strip_tags($produk['deskripsi']), 0, 150);

// Ambil produk terkait dalam kategori yang sama
$stmtRelated = $db->prepare("
    SELECT p.*, k.nama_kategori 
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE p.id_kategori = :id_kat AND p.id_produk != :id_prod
    LIMIT 4
");
$stmtRelated->execute([
    ':id_kat'  => $produk['id_kategori'],
    ':id_prod' => $produk['id_produk']
]);
$relatedProducts = $stmtRelated->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('shop.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Katalog</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('shop.php?kategori=' . e($produk['kategori_slug'])) ?>" class="text-decoration-none text-muted"><?= e($produk['nama_kategori']) ?></a></li>
            <li class="breadcrumb-item active text-truncate" style="max-width: 250px;" aria-current="page"><?= e($produk['nama_produk']) ?></li>
        </ol>
    </nav>

    <!-- Main Product Detail Section -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5" style="border: 1px solid var(--niken-border) !important;">
        <div class="card-body p-4 p-md-5">
            <div class="row g-5">
                <!-- Foto Produk -->
                <div class="col-lg-5 text-center">
                    <div class="position-relative rounded-4 overflow-hidden bg-light border p-2" style="max-height: 480px;">
                        <?php if ($produk['is_best_seller']): ?>
                            <div class="position-absolute top-0 start-0 m-3 z-1">
                                <span class="badge badge-pastel-pink shadow-sm px-3 py-2">
                                    <i class="bi bi-fire me-1"></i> Best Seller
                                </span>
                            </div>
                        <?php endif; ?>
                        <img src="<?= base_url('assets/images/products/' . e($produk['foto'])) ?>" alt="<?= e($produk['nama_produk']) ?>" class="img-fluid rounded-3 w-100" style="object-fit: cover; max-height: 440px;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                    </div>
                </div>

                <!-- Informasi Produk -->
                <div class="col-lg-7 d-flex flex-direction-column justify-content-between">
                    <div>
                        <a href="<?= base_url('shop.php?kategori=' . e($produk['kategori_slug'])) ?>" class="badge badge-pastel-pink text-decoration-none mb-2 px-3 py-2">
                            <i class="bi bi-tag me-1"></i> <?= e($produk['nama_kategori']) ?>
                        </a>
                        <h1 class="font-heading fw-bold mb-3" style="font-size: 2.2rem;"><?= e($produk['nama_produk']) ?></h1>
                        
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="fs-2 fw-bold" style="color: var(--niken-pink-hover);">
                                <?= format_rupiah($produk['harga']) ?>
                            </div>
                            <div>
                                <?php if ($produk['stok'] > 5): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                                        <i class="bi bi-check-circle me-1"></i> Tersedia (<?= (int)$produk['stok'] ?> item)
                                    </span>
                                <?php elseif ($produk['stok'] > 0): ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 rounded-pill">
                                        <i class="bi bi-exclamation-triangle me-1"></i> Sisa <?= (int)$produk['stok'] ?> item lagi!
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">
                                        <i class="bi bi-x-circle me-1"></i> Stok Habis
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Deskripsi Produk -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-2">Deskripsi Produk</h6>
                            <div class="text-muted" style="line-height: 1.8; font-size: 0.95rem;">
                                <?= nl2br(e($produk['deskripsi'] ?: 'Belum ada deskripsi untuk produk ini.')) ?>
                            </div>
                        </div>

                        <hr style="border-color: var(--niken-border);">

                        <!-- Form Tambah ke Keranjang -->
                        <form action="<?= base_url('proses/cart.php?action=add') ?>" method="POST" class="mt-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_produk" value="<?= $produk['id_produk'] ?>">
                            
                            <div class="row g-3 align-items-center mb-4">
                                <div class="col-auto">
                                    <label class="fw-semibold small text-muted">Jumlah Pesanan:</label>
                                </div>
                                <div class="col-auto">
                                    <div class="input-group qty-control-wrapper" style="width: 140px;">
                                        <button class="btn btn-outline-secondary qty-btn-minus px-3" type="button" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                                            <i class="bi bi-dash"></i>
                                        </button>
                                        <input type="number" name="qty" class="form-control text-center qty-input fw-bold" value="1" min="1" max="<?= (int)$produk['stok'] ?>" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                                        <button class="btn btn-outline-secondary qty-btn-plus px-3" type="button" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                                            <i class="bi bi-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-3">
                                <button type="submit" class="btn btn-niken py-3 px-4 flex-grow-1" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-bag-plus fs-5 me-1"></i> Tambah ke Keranjang Belanja
                                </button>
                                <a href="<?= base_url('shop.php') ?>" class="btn btn-niken-outline py-3 px-4">
                                    <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Jaminan & Keamanan -->
                    <div class="mt-4 pt-3 d-flex flex-wrap gap-4 text-muted small border-top" style="border-color: var(--niken-border) !important;">
                        <div><i class="bi bi-shield-check text-success me-1"></i> Garansi Produk Asli</div>
                        <div><i class="bi bi-box-seam text-primary me-1"></i> Kemasan Aman & Rapi</div>
                        <div><i class="bi bi-arrow-counterclockwise text-warning me-1"></i> Retur Mudah 7 Hari</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Produk Terkait -->
    <?php if (!empty($relatedProducts)): ?>
        <section class="mt-5">
            <h4 class="font-heading fw-bold mb-4">Produk Terkait yang Mungkin Anda Sukai</h4>
            <div class="row g-4">
                <?php foreach ($relatedProducts as $rel): ?>
                    <div class="col-6 col-md-3">
                        <div class="product-card">
                            <div class="product-img-wrapper">
                                <a href="<?= base_url('produk_detail.php?id=' . $rel['id_produk']) ?>">
                                    <img src="<?= base_url('assets/images/products/' . e($rel['foto'])) ?>" alt="<?= e($rel['nama_produk']) ?>" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                </a>
                            </div>
                            <div class="product-body">
                                <span class="product-category"><?= e($rel['nama_kategori']) ?></span>
                                <h6 class="product-title">
                                    <a href="<?= base_url('produk_detail.php?id=' . $rel['id_produk']) ?>">
                                        <?= e($rel['nama_produk']) ?>
                                    </a>
                                </h6>
                                <div class="product-price mb-2"><?= format_rupiah($rel['harga']) ?></div>
                                <a href="<?= base_url('produk_detail.php?id=' . $rel['id_produk']) ?>" class="btn btn-niken-light btn-sm w-100">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
