<?php
/**
 * Admin Sidebar Navigation - Niken Store
 */
$currentScript = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar shadow-sm">
    <a href="<?= base_url('admin/index.php') ?>" class="sidebar-brand">
        <i class="bi bi-flower1" style="color: var(--admin-pink); font-size: 1.6rem;"></i>
        <span>Niken</span> Store
    </a>

    <ul class="sidebar-menu">
        <li class="menu-header">Menu Utama</li>
        <li class="nav-item">
            <a href="<?= base_url('admin/index.php') ?>" class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="menu-header">Katalog &amp; Inventori</li>
        <li class="nav-item">
            <a href="<?= base_url('admin/produk.php') ?>" class="nav-link <?= in_array($currentScript, ['produk.php', 'produk_tambah.php', 'produk_edit.php']) ? 'active' : '' ?>">
                <i class="bi bi-box-seam-fill"></i>
                <span>Manajemen Produk</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= base_url('admin/kategori.php') ?>" class="nav-link <?= $currentScript === 'kategori.php' ? 'active' : '' ?>">
                <i class="bi bi-tags-fill"></i>
                <span>Manajemen Kategori</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= base_url('admin/stok.php') ?>" class="nav-link <?= $currentScript === 'stok.php' ? 'active' : '' ?>">
                <i class="bi bi-stack"></i>
                <span>Manajemen Stok</span>
            </a>
        </li>

        <li class="menu-header">Transaksi &amp; Pengguna</li>
        <li class="nav-item">
            <a href="<?= base_url('admin/pesanan.php') ?>" class="nav-link <?= in_array($currentScript, ['pesanan.php', 'pesanan_detail.php']) ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i>
                <span>Pesanan Masuk</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= base_url('admin/pelanggan.php') ?>" class="nav-link <?= $currentScript === 'pelanggan.php' ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Daftar Pelanggan</span>
            </a>
        </li>

        <li class="menu-header">Laporan &amp; Alat Data</li>
        <li class="nav-item">
            <a href="<?= base_url('admin/laporan.php') ?>" class="nav-link <?= $currentScript === 'laporan.php' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Laporan Penjualan</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= base_url('admin/import_produk.php') ?>" class="nav-link <?= $currentScript === 'import_produk.php' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-excel-fill"></i>
                <span>Import Produk</span>
            </a>
        </li>

        <li class="menu-header">Navigasi Toko</li>
        <li class="nav-item">
            <a href="<?= base_url('index.php') ?>" class="nav-link" target="_blank">
                <i class="bi bi-shop"></i>
                <span>Buka Website Toko</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= base_url('logout.php') ?>" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right text-danger"></i>
                <span>Keluar Akun</span>
            </a>
        </li>
    </ul>
</aside>
