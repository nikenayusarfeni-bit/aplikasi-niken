<?php
/**
 * Helper Functions - Niken Store
 * Kumpulan fungsi pembantu untuk keamanan, format data, URL, dan session
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

// Muat Composer autoloader jika ada
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

/**
 * Menghasilkan base URL aplikasi secara dinamis
 * Bekerja baik di localhost XAMPP (subfolder) maupun PHP built-in server
 */
function base_url($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Hitung relative path dari document root ke root folder proyek
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    
    $subDir = '';
    if ($docRoot && strpos($projectRoot, $docRoot) === 0) {
        $subDir = substr($projectRoot, strlen($docRoot));
    }
    
    $baseUrl = rtrim($protocol . $host . $subDir, '/');
    
    if (!empty($path)) {
        return $baseUrl . '/' . ltrim($path, '/');
    }
    return $baseUrl;
}

/**
 * Escape string untuk mencegah XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke format mata uang Rupiah
 */
function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Format tanggal ke format Indonesia
 */
function format_tanggal_indo($datetime) {
    if (empty($datetime)) return '-';
    $timestamp = strtotime($datetime);
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl = date('d', $timestamp);
    $bln = (int)date('m', $timestamp);
    $thn = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);
    
    return "{$tgl} {$bulan[$bln]} {$thn}, {$jam} WIB";
}

/**
 * Buat slug dari teks
 */
function create_slug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render input CSRF token tersembunyi
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Validasi CSRF Token
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set flash message (notifikasi pesan)
 */
function set_flash($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'text' => $message
    ];
}

/**
 * Tampilkan flash message dan hapus dari session
 */
function display_flash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        $type = e($flash['type']);
        $text = e($flash['text']);
        $icon = 'bi-info-circle';
        if ($type === 'success') $icon = 'bi-check-circle-fill';
        if ($type === 'danger') $icon = 'bi-exclamation-triangle-fill';
        if ($type === 'warning') $icon = 'bi-exclamation-circle-fill';

        echo "
        <div class='alert alert-{$type} alert-dismissible fade show d-flex align-items-center rounded-3 shadow-sm my-3' role='alert'>
            <i class='bi {$icon} me-2 fs-5'></i>
            <div>{$text}</div>
            <button type='button' class='btn-close ms-auto' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
        unset($_SESSION['flash_message']);
    }
}

/**
 * Redirect ke URL tertentu
 */
function redirect($path) {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header("Location: " . $path);
    } else {
        header("Location: " . base_url($path));
    }
    exit;
}

/**
 * Dapatkan item keranjang dari session
 */
function get_cart() {
    return $_SESSION['cart'] ?? [];
}

/**
 * Hitung jumlah total kuantitas barang di keranjang
 */
function get_cart_count() {
    $cart = get_cart();
    $count = 0;
    foreach ($cart as $item) {
        $count += (int)($item['qty'] ?? 0);
    }
    return $count;
}

/**
 * Hitung subtotal seluruh isi keranjang
 */
function get_cart_total() {
    $cart = get_cart();
    $total = 0;
    foreach ($cart as $item) {
        $total += ((float)$item['harga'] * (int)$item['qty']);
    }
    return $total;
}

/**
 * Badge status pesanan dengan styling aesthetic
 */
function render_status_badge($status) {
    $badges = [
        'Menunggu Pembayaran' => 'bg-warning text-dark',
        'Diproses'            => 'bg-info text-white',
        'Dikirim'             => 'bg-primary text-white',
        'Selesai'             => 'bg-success text-white',
        'Dibatalkan'          => 'bg-danger text-white'
    ];
    $cls = $badges[$status] ?? 'bg-secondary text-white';
    return '<span class="badge rounded-pill ' . $cls . ' px-3 py-2 fw-medium"><i class="bi bi-circle-fill me-1" style="font-size:0.5rem;"></i> ' . e($status) . '</span>';
}

/**
 * Sanitasi input teks
 */
function sanitize_input($data) {
    $data = trim($data ?? '');
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
