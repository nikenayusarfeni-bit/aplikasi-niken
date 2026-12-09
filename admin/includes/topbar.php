<?php
/**
 * Admin Topbar - Niken Store
 */
?>
<div class="admin-main">
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle Sidebar">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="d-none d-sm-block">
                <span class="text-muted small">Panel Administrasi &bull; </span>
                <span class="fw-semibold small text-pink" style="color: var(--admin-pink);"><?= date('l, d F Y') ?></span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <a href="<?= base_url('index.php') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-none d-md-inline-flex align-items-center gap-1" target="_blank">
                <i class="bi bi-box-arrow-up-right"></i> Lihat Toko
            </a>

            <!-- Admin Profile -->
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3 py-1 border bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 32px; height: 32px; background: var(--admin-pink); font-size: 0.85rem; font-weight: 600;">
                        <?= strtoupper(substr($adminUser['nama'], 0, 1)) ?>
                    </div>
                    <span class="fw-semibold small text-dark d-none d-sm-inline"><?= e($adminUser['nama']) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3 py-2 mt-2">
                    <li class="px-3 py-1 text-muted small">Administrator Toko</li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item py-2" href="<?= base_url('user/profil.php') ?>">
                            <i class="bi bi-person me-2"></i> Profil Akun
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
        </div>
    </header>

    <div class="container-fluid px-4 py-4 flex-grow-1">
        <?php display_flash(); ?>
