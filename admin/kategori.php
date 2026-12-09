<?php
/**
 * Manajemen Kategori (CRUD) - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$db = getDB();
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// -----------------------------------------------------------------------------
// 1. TAMBAH KATEGORI
// -----------------------------------------------------------------------------
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/kategori.php');
    }

    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bi-tag');

    if (empty($nama)) {
        set_flash('danger', 'Nama kategori wajib diisi.');
        redirect('admin/kategori.php');
    }

    $slug = create_slug($nama);

    // Cek apakah slug sudah ada
    $check = $db->prepare("SELECT id_kategori FROM kategori WHERE slug = :slug LIMIT 1");
    $check->execute([':slug' => $slug]);
    if ($check->fetch()) {
        $slug = $slug . '-' . time();
    }

    try {
        $stmt = $db->prepare("
            INSERT INTO kategori (nama_kategori, slug, deskripsi, icon, created_at)
            VALUES (:nama, :slug, :desk, :icon, NOW())
        ");
        $stmt->execute([
            ':nama' => $nama,
            ':slug' => $slug,
            ':desk' => $deskripsi,
            ':icon' => $icon
        ]);
        set_flash('success', 'Kategori baru "' . e($nama) . '" berhasil ditambahkan!');
    } catch (Exception $e) {
        set_flash('danger', 'Gagal menambahkan kategori: ' . $e->getMessage());
    }
    redirect('admin/kategori.php');
}

// -----------------------------------------------------------------------------
// 2. EDIT KATEGORI
// -----------------------------------------------------------------------------
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/kategori.php');
    }

    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bi-tag');

    if ($id_kategori <= 0 || empty($nama)) {
        set_flash('danger', 'Nama kategori tidak boleh kosong.');
        redirect('admin/kategori.php');
    }

    $slug = create_slug($nama);
    $check = $db->prepare("SELECT id_kategori FROM kategori WHERE slug = :slug AND id_kategori != :id LIMIT 1");
    $check->execute([':slug' => $slug, ':id' => $id_kategori]);
    if ($check->fetch()) {
        $slug = $slug . '-' . $id_kategori;
    }

    try {
        $stmt = $db->prepare("
            UPDATE kategori 
            SET nama_kategori = :nama, slug = :slug, deskripsi = :desk, icon = :icon
            WHERE id_kategori = :id
        ");
        $stmt->execute([
            ':nama' => $nama,
            ':slug' => $slug,
            ':desk' => $deskripsi,
            ':icon' => $icon,
            ':id'   => $id_kategori
        ]);
        set_flash('success', 'Kategori "' . e($nama) . '" berhasil diperbarui!');
    } catch (Exception $e) {
        set_flash('danger', 'Gagal memperbarui kategori: ' . $e->getMessage());
    }
    redirect('admin/kategori.php');
}

// -----------------------------------------------------------------------------
// 3. HAPUS KATEGORI
// -----------------------------------------------------------------------------
if ($action === 'delete') {
    $csrf = $_GET['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal.');
        redirect('admin/kategori.php');
    }

    $id_kategori = (int)($_GET['id'] ?? 0);
    if ($id_kategori > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM kategori WHERE id_kategori = :id");
            $stmt->execute([':id' => $id_kategori]);
            set_flash('success', 'Kategori berhasil dihapus.');
        } catch (Exception $e) {
            set_flash('danger', 'Gagal menghapus kategori: ' . $e->getMessage());
        }
    }
    redirect('admin/kategori.php');
}

// Ambil semua kategori beserta jumlah produknya
$categories = $db->query("
    SELECT k.*, COUNT(p.id_produk) as total_produk
    FROM kategori k
    LEFT JOIN produk p ON k.id_kategori = p.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
")->fetchAll();

$admin_title = 'Manajemen Kategori';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Kategori</h3>
        <p class="text-muted small mb-0">Kelola kelompok kategori barang pada katalog Niken Store</p>
    </div>
    <button type="button" class="btn btn-niken" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </button>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table niken-table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 50px;">Icon</th>
                    <th>Nama Kategori</th>
                    <th>Slug URL</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Total Produk</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada kategori yang ditambahkan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: var(--admin-pink-light); color: var(--admin-pink);">
                                    <i class="bi <?= e($cat['icon'] ?: 'bi-tag') ?> fs-5"></i>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?= e($cat['nama_kategori']) ?></span>
                            </td>
                            <td class="small text-muted font-monospace">
                                <?= e($cat['slug']) ?>
                            </td>
                            <td class="small text-muted" style="max-width: 280px;">
                                <?= e($cat['deskripsi'] ?: '-') ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-3 py-1"><?= (int)$cat['total_produk'] ?> produk</span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditKategori<?= $cat['id_kategori'] ?>" title="Edit Kategori">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <a href="<?= base_url('admin/kategori.php?action=delete&id=' . $cat['id_kategori'] . '&csrf_token=' . generate_csrf_token()) ?>" class="btn btn-outline-danger btn-confirm-delete" data-confirm="Hapus kategori '<?= e($cat['nama_kategori']) ?>'? Seluruh produk dalam kategori ini juga akan terhapus!" title="Hapus Kategori">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>

                                <!-- Modal Edit Kategori -->
                                <div class="modal fade" id="modalEditKategori<?= $cat['id_kategori'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog text-start">
                                        <div class="modal-content rounded-4 border-0 shadow">
                                            <form action="<?= base_url('admin/kategori.php') ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="id_kategori" value="<?= $cat['id_kategori'] ?>">

                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title fw-bold">Edit Kategori</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Nama Kategori *</label>
                                                        <input type="text" name="nama_kategori" class="form-control" value="<?= e($cat['nama_kategori']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Bootstrap Icon Class</label>
                                                        <input type="text" name="icon" class="form-control" value="<?= e($cat['icon']) ?>" placeholder="bi-tag, bi-stars, bi-bag-heart">
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold small">Deskripsi</label>
                                                        <textarea name="deskripsi" class="form-control" rows="3"><?= e($cat['deskripsi']) ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-niken">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="<?= base_url('admin/kategori.php') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Parfum &amp; Aromaterapi" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Bootstrap Icon Class</label>
                        <input type="text" name="icon" class="form-control" value="bi-stars" placeholder="bi-stars, bi-bag-heart, bi-flower1">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Deskripsi Singkat</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan jenis produk dalam kategori ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-niken">Tambahkan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
