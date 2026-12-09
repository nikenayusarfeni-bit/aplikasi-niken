<?php
/**
 * Halaman Profil Pelanggan - Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_login('login.php');

$db = getDB();
$userId = $_SESSION['user_id'];

// Ambil data user terbaru dari DB
$stmt = $db->prepare("SELECT * FROM users WHERE id_user = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('logout.php');
}

$page_title = 'Profil Akun Saya';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 my-2">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Profil Pengguna</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Sidebar Menu Akun -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center mb-4" style="border: 1px solid var(--niken-border) !important;">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-3 text-white shadow-sm" style="width: 72px; height: 72px; background: var(--niken-pink); font-size: 1.8rem; font-weight: 700;">
                    <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                </div>
                <h5 class="fw-bold mb-1"><?= e($user['nama_lengkap']) ?></h5>
                <p class="text-muted small mb-2"><?= e($user['email']) ?></p>
                <span class="badge badge-pastel-pink mx-auto px-3 py-1"><?= ucfirst(e($user['role'])) ?></span>

                <hr class="my-3" style="border-color: var(--niken-border);">

                <div class="list-group list-group-flush text-start">
                    <a href="<?= base_url('user/profil.php') ?>" class="list-group-item list-group-item-action border-0 rounded-3 active fw-semibold" style="background: var(--niken-pink-light); color: var(--niken-pink-hover);">
                        <i class="bi bi-person me-2"></i> Data Profil
                    </a>
                    <a href="<?= base_url('user/pesanan.php') ?>" class="list-group-item list-group-item-action border-0 rounded-3 text-dark">
                        <i class="bi bi-receipt-cutoff me-2"></i> Riwayat Pesanan
                    </a>
                    <a href="<?= base_url('logout.php') ?>" class="list-group-item list-group-item-action border-0 rounded-3 text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i> Keluar
                    </a>
                </div>
            </div>
        </div>

        <!-- Form Edit Profil & Ganti Password -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5" style="border: 1px solid var(--niken-border) !important;">
                <h4 class="font-heading fw-bold mb-1">Informasi Akun Anda</h4>
                <p class="text-muted small mb-4">Perbarui data kontak, alamat pengiriman default, dan kata sandi Anda</p>

                <form action="<?= base_url('proses/auth.php?action=update_profile') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="nama_lengkap" class="form-label fw-semibold small text-muted">Nama Lengkap *</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($user['nama_lengkap']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small text-muted">Email (Tidak dapat diubah)</label>
                            <input type="email" class="form-control bg-light" id="email" value="<?= e($user['email']) ?>" readonly>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="telepon" class="form-label fw-semibold small text-muted">Nomor WhatsApp / HP</label>
                            <input type="tel" class="form-control" id="telepon" name="telepon" value="<?= e($user['telepon']) ?>" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted">Tanggal Bergabung</label>
                            <input type="text" class="form-control bg-light" value="<?= format_tanggal_indo($user['created_at']) ?>" readonly>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="alamat" class="form-label fw-semibold small text-muted">Alamat Pengiriman Utama</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap"><?= e($user['alamat']) ?></textarea>
                    </div>

                    <hr class="my-4" style="border-color: var(--niken-border);">

                    <h5 class="font-heading fw-bold mb-2">Ubah Kata Sandi</h5>
                    <p class="text-muted small mb-3">Kosongkan jika tidak ingin mengubah kata sandi Anda.</p>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password_lama" class="form-label fw-semibold small text-muted">Kata Sandi Saat Ini</label>
                            <input type="password" class="form-control" id="password_lama" name="password_lama" placeholder="Masukkan kata sandi lama">
                        </div>
                        <div class="col-md-6">
                            <label for="password_baru" class="form-label fw-semibold small text-muted">Kata Sandi Baru (Min. 6 Karakter)</label>
                            <input type="password" class="form-control" id="password_baru" name="password_baru" placeholder="Masukkan kata sandi baru">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-niken px-4 py-2">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
