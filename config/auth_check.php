<?php
/**
 * Authentication & Role Authorization Check
 * Niken Store
 */

require_once __DIR__ . '/functions.php';

/**
 * Cek apakah pengguna sudah login
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Dapatkan data pengguna yang sedang login dari session
 */
function get_logged_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => $_SESSION['user_id'],
        'nama'     => $_SESSION['user_nama'] ?? '',
        'email'    => $_SESSION['user_email'] ?? '',
        'role'     => $_SESSION['user_role'] ?? 'pelanggan',
        'telepon'  => $_SESSION['user_telepon'] ?? '',
        'alamat'   => $_SESSION['user_alamat'] ?? ''
    ];
}

/**
 * Cek apakah role user adalah admin
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Cek apakah role user adalah pelanggan
 */
function is_customer() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'pelanggan';
}

/**
 * Wajibkan login sebelum mengakses halaman
 */
function require_login($redirectUrl = 'login.php') {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        redirect($redirectUrl);
    }
}

/**
 * Batasi akses hanya untuk Admin. Jika bukan admin, redirect ke beranda atau login.
 */
function require_admin() {
    if (!is_logged_in()) {
        set_flash('danger', 'Halaman ini memerlukan akses administrator. Silakan login.');
        redirect('login.php');
    }
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman Administrator.');
        redirect('index.php');
    }
}

/**
 * Batasi akses hanya untuk Pelanggan. Admin diarahkan ke dashboard admin.
 */
function require_customer() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk atau buat akun untuk melanjutkan checkout.');
        redirect('login.php');
    }
}
