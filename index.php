<?php
/**
 * Beranda (Home Page) - Niken Store
 */
$page_title = 'Beranda';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$db = getDB();

// 1. Ambil kategori
try {
    $categories = $db->query("
        SELECT k.*, COUNT(p.id_produk) as total_produk
        FROM kategori k
        LEFT JOIN produk p ON k.id_kategori = p.id_kategori
        GROUP BY k.id_kategori
        ORDER BY k.nama_kategori ASC
    ")->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// 2. Ambil produk terbaru
try {
    $stmtNew = $db->query("
        SELECT p.*, k.nama_kategori 
        FROM produk p
        JOIN kategori k ON p.id_kategori = k.id_kategori
        ORDER BY p.id_produk DESC 
        LIMIT 4
    ");
    $produkTerbaru = $stmtNew->fetchAll();
} catch (Exception $e) {
    $produkTerbaru = [];
}

// 3. Ambil produk terlaris
try {
    $stmtBest = $db->query("
        SELECT p.*, k.nama_kategori 
        FROM produk p
        JOIN kategori k ON p.id_kategori = k.id_kategori
        WHERE p.is_best_seller = 1
        ORDER BY p.id_produk ASC 
        LIMIT 4
    ");
    $produkTerlaris = $stmtBest->fetchAll();
} catch (Exception $e) {
    $produkTerlaris = [];
}
?>

<div class="container">
    <!-- Hero Banner Promosi -->
    <section class="hero-section">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="hero-tag">
                    <i class="bi bi-sparkles me-1"></i> Koleksi Musim Terbaru 2026
                </span>
                <h1 class="hero-title">
                    Sentuhan Elegan &amp;<br>
                    <span>Aesthetic</span> untuk Hari Anda
                </h1>
                <p class="hero-lead">
                    Temukan harmoni sempurna antara kenyamanan, kualitas premium, dan palet warna pastel yang lembut untuk melengkapi pesona diri Anda.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-niken">
                        <i class="bi bi-bag me-1"></i> Belanja Sekarang
                    </a>
                    <a href="#kategoriSection" class="btn btn-niken-outline">
                        Jelajahi Kategori <i class="bi bi-arrow-down-short"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center position-relative">
                <div class="p-3 bg-white rounded-4 shadow-sm d-inline-block border">
                    <img src="<?= base_url('assets/images/products/blouse-pastel.jpg') ?>" alt="Niken Store Promo" class="img-fluid rounded-3" style="max-height: 380px; object-fit: cover;">
                </div>
            </div>
        </div>
    </section>

    <!-- Fitur Unggulan Store -->
    <div class="features-section">
        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <i class="bi bi-truck"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Pengiriman Cepat</h6>
                        <small class="text-muted">Siap kirim ke seluruh nusantara</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Kualitas Premium</h6>
                        <small class="text-muted">100% material berkualitas</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">COD &amp; Transfer</h6>
                        <small class="text-muted">Pilihan pembayaran fleksibel</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <i class="bi bi-chat-heart"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Layanan Prima</h6>
                        <small class="text-muted">CS ramah siap membantu Anda</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori Produk -->
    <section id="kategoriSection" class="my-5">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="badge badge-pastel-pink mb-1">Pilihan Eksklusif</span>
                <h3 class="font-heading mb-0">Kategori Pilihan</h3>
            </div>
            <a href="<?= base_url('shop.php') ?>" class="text-decoration-none fw-semibold" style="color: var(--niken-pink);">
                Semua Kategori <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg">
                    <a href="<?= base_url('shop.php?kategori=' . e($cat['slug'])) ?>" class="category-card">
                        <div class="category-icon">
                            <i class="bi <?= e($cat['icon'] ?: 'bi-tag') ?>"></i>
                        </div>
                        <h6 class="fw-bold mb-1" style="font-size: 0.95rem;"><?= e($cat['nama_kategori']) ?></h6>
                        <span class="text-muted small"><?= (int)$cat['total_produk'] ?> Produk</span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Produk Terlaris (Best Seller) -->
    <section class="my-5 pt-3">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="badge badge-pastel-pink mb-1">Favorit Pelanggan</span>
                <h3 class="font-heading mb-0">Produk Terlaris</h3>
            </div>
            <a href="<?= base_url('shop.php?filter=best_seller') ?>" class="text-decoration-none fw-semibold" style="color: var(--niken-pink);">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($produkTerlaris as $prod): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="product-card">
                        <div class="product-badge-corner">
                            <span class="badge badge-pastel-pink shadow-sm">
                                <i class="bi bi-fire me-1"></i> Terlaris
                            </span>
                        </div>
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
                                <span class="product-stock">Stok: <?= (int)$prod['stok'] ?></span>
                            </div>
                            <form action="<?= base_url('proses/cart.php?action=add') ?>" method="POST" class="mt-auto">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_produk" value="<?= $prod['id_produk'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="btn btn-niken-light w-100 py-2 d-flex align-items-center justify-content-center gap-1" <?= $prod['stok'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-bag-plus"></i>
                                    <span><?= $prod['stok'] > 0 ? '+ Keranjang' : 'Habis' ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Banner Penawaran Spesial -->
    <section class="my-5 p-4 p-md-5 rounded-4 text-center position-relative overflow-hidden border shadow-sm" style="background: linear-gradient(135deg, #fff0f3 0%, #ffffff 50%, #fbe9ee 100%);">
        <div class="py-2" style="max-width: 650px; margin: 0 auto;">
            <span class="badge badge-pastel-pink px-3 py-2 rounded-pill mb-2">Penawaran Eksklusif</span>
            <h2 class="font-heading fw-bold mb-3">Dapatkan Tampilan Sempurna Hari Ini</h2>
            <p class="text-muted mb-4">
                Daftar sekarang dan nikmati kemudahan berbelanja online dengan promo potongan harga spesial serta gratis ongkir ke seluruh Indonesia.
            </p>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-niken px-4 py-2">
                Mulai Belanja Sekarang <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </section>

    <!-- Produk Terbaru (New Arrivals) -->
    <section class="my-5 pt-3">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="badge badge-pastel-pink mb-1">Baru Ditambahkan</span>
                <h3 class="font-heading mb-0">Produk Terbaru</h3>
            </div>
            <a href="<?= base_url('shop.php') ?>" class="text-decoration-none fw-semibold" style="color: var(--niken-pink);">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($produkTerbaru as $prod): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="product-card">
                        <div class="product-badge-corner">
                            <span class="badge bg-white text-dark border shadow-sm">
                                Baru
                            </span>
                        </div>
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
                                <span class="product-stock">Stok: <?= (int)$prod['stok'] ?></span>
                            </div>
                            <form action="<?= base_url('proses/cart.php?action=add') ?>" method="POST" class="mt-auto">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_produk" value="<?= $prod['id_produk'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="btn btn-niken-light w-100 py-2 d-flex align-items-center justify-content-center gap-1" <?= $prod['stok'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-bag-plus"></i>
                                    <span><?= $prod['stok'] > 0 ? '+ Keranjang' : 'Habis' ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
