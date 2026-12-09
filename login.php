<?php
/**
 * Halaman Login - Niken Store
 */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth_check.php';

// Jika sudah login, redirect
if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/index.php');
    }
    redirect('index.php');
}

$page_title = 'Masuk ke Akun';
$redirect_url = $_GET['redirect'] ?? '';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5 my-3">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border: 1px solid var(--niken-border) !important;">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 64px; height: 64px; background: var(--niken-pink-light); color: var(--niken-pink);">
                            <i class="bi bi-person-lock fs-2"></i>
                        </div>
                        <h3 class="fw-bold font-heading mb-1">Selamat Datang</h3>
                        <p class="text-muted small">Silakan masuk untuk melanjutkan berbelanja di Niken Store</p>
                    </div>

                    <form action="<?= base_url('proses/auth.php?action=login') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="<?= e($redirect_url) ?>">

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small text-muted">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="nama@email.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label fw-semibold small text-muted mb-0">Kata Sandi</label>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-niken w-100 py-2 mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                        </button>

                        <div class="text-center mb-4">
                            <span class="text-muted small">Belum punya akun?</span>
                            <a href="<?= base_url('register.php') ?>" class="fw-semibold text-decoration-none ms-1" style="color: var(--niken-pink);">Daftar di sini</a>
                        </div>
                    </form>

                    <!-- Info Akun Demo untuk Pengujian Cepat -->
                    <div class="p-3 rounded-3" style="background: var(--niken-pink-light); border: 1px dashed var(--niken-pink-border); font-size: 0.82rem;">
                        <div class="fw-bold mb-2" style="color: var(--niken-pink-hover);">
                            <i class="bi bi-info-circle me-1"></i> Akun Demo untuk Pengujian:
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span><strong>Admin:</strong> admin@nikenstore.com / admin123</span>
                            <button type="button" class="btn btn-xs btn-sm btn-niken-light py-0 px-2" onclick="fillDemo('admin@nikenstore.com', 'admin123')">Isi</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span><strong>Pelanggan:</strong> niken@example.com / user123</span>
                            <button type="button" class="btn btn-xs btn-sm btn-niken-light py-0 px-2" onclick="fillDemo('niken@example.com', 'user123')">Isi</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
