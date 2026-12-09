<?php
/**
 * Navbar Template - Niken Store
 */
$currentUser = get_logged_user();
$cartCount = get_cart_count();

// Ambil kategori untuk menu dropdown
try {
    $dbNav = getDB();
    $navKategori = $dbNav->query("SELECT id_kategori, nama_kategori, slug FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
} catch (Exception $e) {
    $navKategori = [];
}
?>

<nav class="navbar navbar-expand-lg niken-navbar sticky-top">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand d-flex align-items-center" href="<?= base_url('index.php') ?>">
            <i class="bi bi-flower1 me-2 text-pink" style="color: var(--niken-pink); font-size: 1.8rem;"></i>
            <span>Niken</span>&nbsp;Store
        </a>

        <!-- Mobile Toggler -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#nikenNav" aria-controls="nikenNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-2" style="color: var(--niken-pink);"></i>
        </button>

        <div class="collapse navbar-collapse" id="nikenNav">
            <!-- Center Navigation Links -->
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="<?= base_url('index.php') ?>">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'shop.php' && empty($_GET['kategori']) ? 'active' : '' ?>" href="<?= base_url('shop.php') ?>">
                        Katalog Produk
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Kategori
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm rounded-3 py-2">
                        <li><a class="dropdown-item py-2" href="<?= base_url('shop.php') ?>">Semua Kategori</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php foreach ($navKategori as $kat): ?>
                            <li>
                                <a class="dropdown-item py-2" href="<?= base_url('shop.php?kategori=' . e($kat['slug'])) ?>">
                                    <?= e($kat['nama_kategori']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>

            <!-- Search Bar -->
            <form action="<?= base_url('shop.php') ?>" method="GET" class="d-flex me-lg-3 my-2 my-lg-0" role="search">
                <div class="input-group">
                    <input type="text" name="q" class="form-control rounded-start-pill border-end-0 ps-3 bg-light" placeholder="Cari busana, skincare..." value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" style="max-width: 220px; font-size: 0.9rem;">
                    <button class="btn btn-light rounded-end-pill border border-start-0 text-muted px-3" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <!-- User & Cart Actions -->
            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                <!-- Cart Icon -->
                <a href="<?= base_url('keranjang.php') ?>" class="btn btn-light rounded-circle position-relative p-2" title="Keranjang Belanja" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; background: var(--niken-pink-light); border: 1px solid var(--niken-pink-border); color: var(--niken-pink);">
                    <i class="bi bi-bag-heart-fill fs-5"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="navbar-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- User Dropdown or Login -->
                <?php if ($currentUser): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-light text-dark dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3 py-1 bg-white border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 32px; height: 32px; background: var(--niken-pink); font-size: 0.85rem; font-weight: 600;">
                                <?= strtoupper(substr($currentUser['nama'], 0, 1)) ?>
                            </div>
                            <span class="d-none d-md-inline fw-medium text-truncate" style="max-width: 120px; font-size: 0.9rem;">
                                <?= e(explode(' ', $currentUser['nama'])[0]) ?>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3 py-2 mt-2">
                            <li class="px-3 py-1 text-muted small">
                                Role: <strong><?= ucfirst(e($currentUser['role'])) ?></strong>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-danger" href="<?= base_url('admin/index.php') ?>">
                                        <i class="bi bi-speedometer2 me-2"></i> Dashboard Admin
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item py-2" href="<?= base_url('user/profil.php') ?>">
                                    <i class="bi bi-person me-2"></i> Profil Akun
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= base_url('user/pesanan.php') ?>">
                                    <i class="bi bi-receipt-cutoff me-2"></i> Riwayat Pesanan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 text-danger" href="<?= base_url('logout.php') ?>">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= base_url('login.php') ?>" class="btn btn-niken-outline py-2 px-3" style="font-size: 0.88rem;">
                            Masuk
                        </a>
                        <a href="<?= base_url('register.php') ?>" class="btn btn-niken py-2 px-3" style="font-size: 0.88rem;">
                            Daftar
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Container flash messages -->
<div class="container mt-2">
    <?php display_flash(); ?>
</div>
