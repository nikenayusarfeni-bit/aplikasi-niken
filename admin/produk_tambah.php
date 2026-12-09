<?php
/**
 * Tambah Produk Baru - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();
$categories = $db->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/produk_tambah.php');
    }

    $nama = trim($_POST['nama_produk'] ?? '');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $harga = (float)str_replace(['Rp', '.', ' '], '', $_POST['harga'] ?? '0');
    $stok = (int)($_POST['stok'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;

    if (empty($nama) || $id_kategori <= 0 || $harga <= 0) {
        set_flash('danger', 'Nama produk, kategori, dan harga wajib diisi.');
        redirect('admin/produk_tambah.php');
    }

    // Generate slug unik
    $slugBase = create_slug($nama);
    $slug = $slugBase;
    $count = 1;
    while (true) {
        $stmtSlug = $db->prepare("SELECT id_produk FROM produk WHERE slug = :slug LIMIT 1");
        $stmtSlug->execute([':slug' => $slug]);
        if (!$stmtSlug->fetch()) break;
        $slug = $slugBase . '-' . $count++;
    }

    // Upload Foto
    $fotoName = 'default-product.jpg';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowedExts)) {
            set_flash('danger', 'Format gambar harus JPG, JPEG, PNG, atau WEBP.');
            redirect('admin/produk_tambah.php');
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            set_flash('danger', 'Ukuran foto maksimal adalah 2 MB.');
            redirect('admin/produk_tambah.php');
        }

        $fotoName = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
        $uploadTarget = __DIR__ . '/../assets/images/products/' . $fotoName;

        if (!move_uploaded_file($file['tmp_name'], $uploadTarget)) {
            $fotoName = 'default-product.jpg';
        }
    }

    try {
        $stmt = $db->prepare("
            INSERT INTO produk (id_kategori, nama_produk, slug, harga, stok, deskripsi, foto, is_best_seller, created_at)
            VALUES (:kat, :nama, :slug, :harga, :stok, :desk, :foto, :best, NOW())
        ");
        $stmt->execute([
            ':kat'   => $id_kategori,
            ':nama'  => $nama,
            ':slug'  => $slug,
            ':harga' => $harga,
            ':stok'  => $stok,
            ':desk'  => $deskripsi,
            ':foto'  => $fotoName,
            ':best'  => $is_best_seller
        ]);

        set_flash('success', 'Produk "' . e($nama) . '" berhasil ditambahkan ke katalog!');
        redirect('admin/produk.php');
    } catch (Exception $e) {
        set_flash('danger', 'Gagal menambahkan produk: ' . $e->getMessage());
        redirect('admin/produk_tambah.php');
    }
}

$admin_title = 'Tambah Produk Baru';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Tambah Produk Baru</h3>
        <p class="text-muted small mb-0">Isi formulir berikut untuk memasukkan produk ke katalog toko</p>
    </div>
    <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
</div>

<div class="row">
    <div class="col-lg-9">
        <div class="admin-card">
            <form action="<?= base_url('admin/produk_tambah.php') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="nama_produk" class="form-label fw-semibold small">Nama Produk *</label>
                    <input type="text" class="form-control" id="nama_produk" name="nama_produk" placeholder="Contoh: Cardigan Rajut Pastel Pink" required autofocus>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="id_kategori" class="form-label fw-semibold small">Kategori *</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id_kategori'] ?>"><?= e($c['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="harga" class="form-label fw-semibold small">Harga Satuan (Rp) *</label>
                        <input type="number" class="form-control" id="harga" name="harga" placeholder="150000" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <label for="stok" class="form-label fw-semibold small">Stok Awal *</label>
                        <input type="number" class="form-control" id="stok" name="stok" value="10" min="0" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold small">Deskripsi Produk</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" placeholder="Tuliskan spesifikasi, bahan, ukuran, dan keunggulan produk secara detail..."></textarea>
                </div>

                <div class="mb-4">
                    <label for="inputFotoProduk" class="form-label fw-semibold small">Upload Foto Produk</label>
                    <input type="file" class="form-control" id="inputFotoProduk" name="foto" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <small class="text-muted">Format: JPG, JPEG, PNG, WEBP (Maksimal 2 MB). Disarankan ukuran 600 x 600 px.</small>
                    <div class="mt-3">
                        <img id="previewFotoProduk" src="#" alt="Pratinjau Foto" class="rounded border p-1 d-none" style="max-height: 160px; object-fit: cover;">
                    </div>
                </div>

                <div class="mb-4 form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_best_seller" name="is_best_seller" value="1">
                    <label class="form-check-label fw-semibold small" for="is_best_seller">Tandai sebagai Produk Terlaris (Best Seller)</label>
                    <small class="text-muted d-block">Produk ini akan ditampilkan di section khusus "Produk Terlaris" di Beranda.</small>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-light border px-4">Batal</a>
                    <button type="submit" class="btn btn-niken px-4">
                        <i class="bi bi-check-lg me-1"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
