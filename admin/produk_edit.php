<?php
/**
 * Edit Produk - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$id_produk = (int)($_GET['id'] ?? 0);
if ($id_produk <= 0) {
    redirect('admin/produk.php');
}

$db = getDB();

// Ambil data produk saat ini
$stmt = $db->prepare("SELECT * FROM produk WHERE id_produk = :id LIMIT 1");
$stmt->execute([':id' => $id_produk]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('admin/produk.php');
}

$categories = $db->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/produk_edit.php?id=' . $id_produk);
    }

    $nama = trim($_POST['nama_produk'] ?? '');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $harga = (float)str_replace(['Rp', '.', ' '], '', $_POST['harga'] ?? '0');
    $stok = (int)($_POST['stok'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;

    if (empty($nama) || $id_kategori <= 0 || $harga <= 0) {
        set_flash('danger', 'Nama produk, kategori, dan harga wajib diisi.');
        redirect('admin/produk_edit.php?id=' . $id_produk);
    }

    // Slug update
    $slug = create_slug($nama);
    $stmtSlug = $db->prepare("SELECT id_produk FROM produk WHERE slug = :slug AND id_produk != :id LIMIT 1");
    $stmtSlug->execute([':slug' => $slug, ':id' => $id_produk]);
    if ($stmtSlug->fetch()) {
        $slug = $slug . '-' . $id_produk;
    }

    // Update foto jika ada upload baru
    $fotoName = $produk['foto'];
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowedExts)) {
            set_flash('danger', 'Format gambar harus JPG, JPEG, PNG, atau WEBP.');
            redirect('admin/produk_edit.php?id=' . $id_produk);
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            set_flash('danger', 'Ukuran foto maksimal adalah 2 MB.');
            redirect('admin/produk_edit.php?id=' . $id_produk);
        }

        $newFotoName = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
        $uploadTarget = __DIR__ . '/../assets/images/products/' . $newFotoName;

        if (move_uploaded_file($file['tmp_name'], $uploadTarget)) {
            // Hapus foto lama jika bukan default
            if ($fotoName !== 'default-product.jpg' && file_exists(__DIR__ . '/../assets/images/products/' . $fotoName)) {
                @unlink(__DIR__ . '/../assets/images/products/' . $fotoName);
            }
            $fotoName = $newFotoName;
        }
    }

    try {
        $update = $db->prepare("
            UPDATE produk 
            SET id_kategori = :kat, nama_produk = :nama, slug = :slug, 
                harga = :harga, stok = :stok, deskripsi = :desk, 
                foto = :foto, is_best_seller = :best, updated_at = NOW()
            WHERE id_produk = :id
        ");
        $update->execute([
            ':kat'   => $id_kategori,
            ':nama'  => $nama,
            ':slug'  => $slug,
            ':harga' => $harga,
            ':stok'  => $stok,
            ':desk'  => $deskripsi,
            ':foto'  => $fotoName,
            ':best'  => $is_best_seller,
            ':id'    => $id_produk
        ]);

        set_flash('success', 'Perubahan produk "' . e($nama) . '" berhasil disimpan!');
        redirect('admin/produk.php');
    } catch (Exception $e) {
        set_flash('danger', 'Gagal memperbarui produk: ' . $e->getMessage());
        redirect('admin/produk_edit.php?id=' . $id_produk);
    }
}

$admin_title = 'Edit Produk: ' . $produk['nama_produk'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Edit Data Produk</h3>
        <p class="text-muted small mb-0">Ubah informasi barang, harga, persediaan stok, atau foto produk</p>
    </div>
    <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
</div>

<div class="row">
    <div class="col-lg-9">
        <div class="admin-card">
            <form action="<?= base_url('admin/produk_edit.php?id=' . $id_produk) ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="nama_produk" class="form-label fw-semibold small">Nama Produk *</label>
                    <input type="text" class="form-control" id="nama_produk" name="nama_produk" value="<?= e($produk['nama_produk']) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="id_kategori" class="form-label fw-semibold small">Kategori *</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id_kategori'] ?>" <?= (int)$produk['id_kategori'] === (int)$c['id_kategori'] ? 'selected' : '' ?>>
                                    <?= e($c['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="harga" class="form-label fw-semibold small">Harga Satuan (Rp) *</label>
                        <input type="number" class="form-control" id="harga" name="harga" value="<?= (int)$produk['harga'] ?>" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <label for="stok" class="form-label fw-semibold small">Stok Tersedia *</label>
                        <input type="number" class="form-control" id="stok" name="stok" value="<?= (int)$produk['stok'] ?>" min="0" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold small">Deskripsi Produk</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5"><?= e($produk['deskripsi']) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small d-block">Foto Saat Ini &amp; Ganti Foto</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="<?= base_url('assets/images/products/' . e($produk['foto'])) ?>" alt="Foto Sekarang" class="rounded border p-1" style="width: 80px; height: 80px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                        <div class="flex-grow-1">
                            <input type="file" class="form-control" id="inputFotoProduk" name="foto" accept="image/png, image/jpeg, image/jpg, image/webp">
                            <small class="text-muted">Biarkan kosong jika tidak ingin mengganti foto saat ini.</small>
                        </div>
                    </div>
                    <img id="previewFotoProduk" src="#" alt="Pratinjau Baru" class="rounded border p-1 d-none mt-2" style="max-height: 140px; object-fit: cover;">
                </div>

                <div class="mb-4 form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_best_seller" name="is_best_seller" value="1" <?= $produk['is_best_seller'] ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold small" for="is_best_seller">Tandai sebagai Produk Terlaris (Best Seller)</label>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-light border px-4">Batal</a>
                    <button type="submit" class="btn btn-niken px-4">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
