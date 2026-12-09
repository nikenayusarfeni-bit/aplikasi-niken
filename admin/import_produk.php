<?php
/**
 * Import Produk dari Excel / CSV - Admin Niken Store
 */
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

$admin_title = 'Import Produk Excel / CSV';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Import Data Produk</h3>
        <p class="text-muted small mb-0">Tambahkan banyak produk sekaligus menggunakan file Excel (.xlsx) atau CSV (.csv)</p>
    </div>
    <a href="<?= base_url('admin/produk.php') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Produk
    </a>
</div>

<div class="row g-4">
    <!-- Formulir Upload File -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <h5 class="admin-card-title mb-3">Upload File Spreadsheet</h5>

            <form action="<?= base_url('proses/import_produk_proses.php') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-4">
                    <label for="file_import" class="form-label fw-semibold small">Pilih File Excel (.xlsx) atau CSV (.csv) *</label>
                    <input type="file" class="form-control" id="file_import" name="file_import" accept=".xlsx, .xls, .csv" required>
                    <small class="text-muted">Ukuran file maksimal: 5 MB.</small>
                </div>

                <div class="p-3 rounded-3 mb-4" style="background: var(--admin-pink-light); border: 1px dashed var(--admin-pink-border, #f7d6de);">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <strong class="d-block small" style="color: var(--admin-pink-hover, #d76e84);">Belum memiliki template format?</strong>
                            <small class="text-muted">Unduh file contoh yang sudah disesuaikan dengan struktur sistem kami.</small>
                        </div>
                        <a href="<?= base_url('proses/download_template.php') ?>" class="btn btn-sm btn-niken text-nowrap">
                            <i class="bi bi-download me-1"></i> Unduh Template Excel
                        </a>
                    </div>
                </div>

                <button type="submit" class="btn btn-niken w-100 py-2">
                    <i class="bi bi-cloud-arrow-up-fill me-1"></i> Mulai Proses Import
                </button>
            </form>
        </div>
    </div>

    <!-- Panduan & Ketentuan Format Data -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <h5 class="admin-card-title mb-3">
                <i class="bi bi-info-circle text-primary me-2"></i> Petunjuk &amp; Format Kolom
            </h5>

            <p class="small text-muted mb-3">Pastikan baris pertama (header) file Excel atau CSV Anda mengikuti susunan kolom berikut:</p>

            <div class="table-responsive">
                <table class="table table-sm table-bordered small">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Kolom</th>
                            <th>Wajib?</th>
                            <th>Keterangan &amp; Contoh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-monospace fw-bold">nama_produk</td>
                            <td><span class="badge bg-danger">Wajib</span></td>
                            <td>Nama produk. Contoh: <em>Blouse Silk Pastel</em></td>
                        </tr>
                        <tr>
                            <td class="font-monospace fw-bold">nama_kategori</td>
                            <td><span class="badge bg-danger">Wajib</span></td>
                            <td>Kategori produk. Jika belum ada, sistem akan otomatis membuatnya.</td>
                        </tr>
                        <tr>
                            <td class="font-monospace fw-bold">harga</td>
                            <td><span class="badge bg-danger">Wajib</span></td>
                            <td>Angka harga tanpa titik/koma/Rp. Contoh: <em>150000</em></td>
                        </tr>
                        <tr>
                            <td class="font-monospace fw-bold">stok</td>
                            <td><span class="badge bg-danger">Wajib</span></td>
                            <td>Kuantitas stok awal (angka bulat &ge; 0). Contoh: <em>25</em></td>
                        </tr>
                        <tr>
                            <td class="font-monospace fw-bold">deskripsi</td>
                            <td><span class="badge bg-secondary">Opsional</span></td>
                            <td>Deskripsi lengkap mengenai bahan dan ukuran produk.</td>
                        </tr>
                        <tr>
                            <td class="font-monospace fw-bold">is_best_seller</td>
                            <td><span class="badge bg-secondary">Opsional</span></td>
                            <td>Ketik <strong>1</strong> jika Best Seller, atau <strong>0</strong> jika biasa.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="alert alert-warning py-2 px-3 small mb-0 rounded-3">
                <i class="bi bi-exclamation-triangle me-1"></i> Foto produk yang diimport secara massal akan menggunakan gambar default toko, dan dapat Anda ganti kapan saja melalui menu edit produk.
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
