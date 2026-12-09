<?php
/**
 * Halaman Registrasi Pelanggan - Niken Store
 */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth_check.php';

if (is_logged_in()) {
    redirect('index.php');
}

$page_title = 'Daftar Akun Baru';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5 my-3">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border: 1px solid var(--niken-border) !important;">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 64px; height: 64px; background: var(--niken-pink-light); color: var(--niken-pink);">
                            <i class="bi bi-person-plus fs-2"></i>
                        </div>
                        <h3 class="fw-bold font-heading mb-1">Buat Akun Baru</h3>
                        <p class="text-muted small">Bergabunglah bersama kami dan nikmati pengalaman berbelanja istimewa</p>
                    </div>

                    <form action="<?= base_url('proses/auth.php?action=register') ?>" method="POST" id="registerForm">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label fw-semibold small text-muted">Nama Lengkap *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Niken Ayu" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold small text-muted">Email *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="nama@email.com" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="telepon" class="form-label fw-semibold small text-muted">Nomor WhatsApp / HP *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" class="form-control border-start-0 ps-0" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="alamat" class="form-label fw-semibold small text-muted">Alamat Pengiriman</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-geo-alt"></i></span>
                                <textarea class="form-control border-start-0 ps-0" id="alamat" name="alamat" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, kota"></textarea>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-semibold small text-muted">Kata Sandi (Min. 6) *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" minlength="6" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="konfirmasi_password" class="form-label fw-semibold small text-muted">Ulangi Kata Sandi *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-shield-lock"></i></span>
                                    <input type="password" class="form-control border-start-0 ps-0" id="konfirmasi_password" name="konfirmasi_password" minlength="6" placeholder="••••••••" required>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-niken w-100 py-2 mb-3">
                            <i class="bi bi-check2-circle me-1"></i> Daftarkan Akun Saya
                        </button>

                        <div class="text-center">
                            <span class="text-muted small">Sudah memiliki akun?</span>
                            <a href="<?= base_url('login.php') ?>" class="fw-semibold text-decoration-none ms-1" style="color: var(--niken-pink);">Masuk di sini</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
