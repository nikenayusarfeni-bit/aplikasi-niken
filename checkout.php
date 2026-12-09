<?php
/**
 * Halaman Checkout - Niken Store
 */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth_check.php';

// Pastikan sudah login sebagai pelanggan
require_login('login.php?redirect=' . urlencode('checkout.php'));

$cart = get_cart();
if (empty($cart)) {
    set_flash('warning', 'Keranjang belanja Anda masih kosong. Silakan pilih produk terlebih dahulu.');
    redirect('shop.php');
}

$page_title = 'Checkout Pembayaran';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$currentUser = get_logged_user();
$subtotal = get_cart_total();
$totalItems = get_cart_count();

// Opsi pengiriman
$shippingOptions = [
    'J&T Express'     => 12000,
    'SiCepat Ekspres' => 15000,
    'JNE Reguler'     => 18000,
];
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('keranjang.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Keranjang</a></li>
            <li class="breadcrumb-item active" aria-current="page">Checkout</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h2 class="font-heading fw-bold mb-1">Formulir Checkout Pesanan</h2>
        <p class="text-muted small mb-0">Lengkapi data pengiriman dan pilih metode pembayaran untuk menyelesaikan pesanan Anda.</p>
    </div>

    <form action="<?= base_url('proses/checkout.php') ?>" method="POST" id="checkoutForm">
        <?= csrf_field() ?>

        <div class="row g-4">
            <!-- Kolom Kiri: Form Data Pengiriman & Pembayaran -->
            <div class="col-lg-7">
                <!-- 1. Data Penerima -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="border: 1px solid var(--niken-border) !important;">
                    <h5 class="font-heading fw-bold mb-3 d-flex align-items-center">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2 text-white" style="width: 28px; height: 28px; background: var(--niken-pink); font-size: 0.85rem;">1</span>
                        Data Penerima &amp; Alamat
                    </h5>

                    <div class="mb-3">
                        <label for="nama_penerima" class="form-label fw-semibold small text-muted">Nama Lengkap Penerima *</label>
                        <input type="text" class="form-control" id="nama_penerima" name="nama_penerima" value="<?= e($currentUser['nama']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="telepon_penerima" class="form-label fw-semibold small text-muted">Nomor WhatsApp / HP Aktif *</label>
                        <input type="tel" class="form-control" id="telepon_penerima" name="telepon_penerima" value="<?= e($currentUser['telepon']) ?>" placeholder="08xxxxxxxxxx" required>
                    </div>

                    <div class="mb-3">
                        <label for="alamat_pengiriman" class="form-label fw-semibold small text-muted">Alamat Lengkap Pengiriman *</label>
                        <textarea class="form-control" id="alamat_pengiriman" name="alamat_pengiriman" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos" required><?= e($currentUser['alamat']) ?></textarea>
                    </div>

                    <div class="mb-0">
                        <label for="catatan" class="form-label fw-semibold small text-muted">Catatan untuk Penjual (Opsional)</label>
                        <input type="text" class="form-control" id="catatan" name="catatan" placeholder="Contoh: Warna pink pastel, tolong dipacking ekstra bubble wrap">
                    </div>
                </div>

                <!-- 2. Metode Pengiriman -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="border: 1px solid var(--niken-border) !important;">
                    <h5 class="font-heading fw-bold mb-3 d-flex align-items-center">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2 text-white" style="width: 28px; height: 28px; background: var(--niken-pink); font-size: 0.85rem;">2</span>
                        Pilih Layanan Pengiriman
                    </h5>

                    <div class="row g-3">
                        <?php $first = true; foreach ($shippingOptions as $courier => $cost): ?>
                            <div class="col-md-4">
                                <label class="card h-100 p-3 rounded-3 border cursor-pointer shipping-card <?= $first ? 'border-primary bg-light' : '' ?>" style="cursor: pointer;">
                                    <div class="form-check">
                                        <input class="form-check-input shipping-radio" type="radio" name="metode_pengiriman" value="<?= e($courier) ?>" data-cost="<?= $cost ?>" <?= $first ? 'checked' : '' ?> required>
                                        <div class="fw-bold small"><?= e($courier) ?></div>
                                        <div class="text-muted small mt-1"><?= format_rupiah($cost) ?></div>
                                    </div>
                                </label>
                            </div>
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>

                <!-- 3. Metode Pembayaran -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="border: 1px solid var(--niken-border) !important;">
                    <h5 class="font-heading fw-bold mb-3 d-flex align-items-center">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2 text-white" style="width: 28px; height: 28px; background: var(--niken-pink); font-size: 0.85rem;">3</span>
                        Pilih Metode Pembayaran
                    </h5>

                    <div class="list-group">
                        <label class="list-group-item d-flex gap-3 py-3 rounded-3 border mb-2 cursor-pointer">
                            <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="metode_pembayaran" value="Transfer Bank BCA" checked required>
                            <span>
                                <strong class="d-block">Transfer Bank BCA</strong>
                                <small class="text-muted">No. Rekening: <strong>123-456-7890</strong> a.n. Niken Store</small>
                            </span>
                        </label>
                        <label class="list-group-item d-flex gap-3 py-3 rounded-3 border mb-2 cursor-pointer">
                            <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="metode_pembayaran" value="Transfer Bank Mandiri" required>
                            <span>
                                <strong class="d-block">Transfer Bank Mandiri</strong>
                                <small class="text-muted">No. Rekening: <strong>098-765-4321</strong> a.n. Niken Store</small>
                            </span>
                        </label>
                        <label class="list-group-item d-flex gap-3 py-3 rounded-3 border cursor-pointer">
                            <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="metode_pembayaran" value="COD (Bayar di Tempat)" required>
                            <span>
                                <strong class="d-block">COD (Bayar di Tempat)</strong>
                                <small class="text-muted">Bayar uang tunai langsung ke kurir saat paket tiba di alamat Anda.</small>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Ringkasan Pesanan & Tombol Buat Pesanan -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px; border: 1px solid var(--niken-border) !important;">
                    <h5 class="font-heading fw-bold mb-3 pb-2 border-bottom">Ringkasan Pembelian</h5>

                    <!-- Daftar Item Singkat -->
                    <div class="mb-3" style="max-height: 250px; overflow-y: auto;">
                        <?php foreach ($cart as $item): ?>
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= base_url('assets/images/products/' . e($item['foto'])) ?>" alt="" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                    <div>
                                        <div class="fw-semibold small text-truncate" style="max-width: 170px;"><?= e($item['nama_produk']) ?></div>
                                        <small class="text-muted"><?= (int)$item['qty'] ?> &times; <?= format_rupiah($item['harga']) ?></small>
                                    </div>
                                </div>
                                <span class="fw-bold small"><?= format_rupiah((float)$item['harga'] * (int)$item['qty']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Subtotal Produk (<?= $totalItems ?> item)</span>
                        <span class="fw-semibold text-dark" id="displaySubtotal" data-subtotal="<?= $subtotal ?>"><?= format_rupiah($subtotal) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Ongkos Kirim (<span id="courierName">J&T Express</span>)</span>
                        <span class="fw-semibold text-dark" id="displayOngkir">Rp 12.000</span>
                    </div>

                    <hr style="border-color: var(--niken-border);">

                    <div class="d-flex justify-content-between align-items-baseline mb-4">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fs-4 fw-bold" style="color: var(--niken-pink-hover);" id="displayTotal">
                            <?= format_rupiah($subtotal + 12000) ?>
                        </span>
                    </div>

                    <button type="submit" class="btn btn-niken w-100 py-3 fs-6">
                        <i class="bi bi-lock-fill me-1"></i> Konfirmasi &amp; Buat Pesanan
                    </button>

                    <div class="text-center mt-3">
                        <small class="text-muted">
                            Dengan mengklik tombol di atas, Anda menyetujui syarat &amp; ketentuan transaksi di Niken Store.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const radios = document.querySelectorAll('.shipping-radio');
    const displayOngkir = document.getElementById('displayOngkir');
    const displayTotal = document.getElementById('displayTotal');
    const courierName = document.getElementById('courierName');
    const subtotal = parseFloat(document.getElementById('displaySubtotal').getAttribute('data-subtotal')) || 0;

    function formatRupiahJs(number) {
        return 'Rp ' + number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    radios.forEach(radio => {
        radio.addEventListener('change', function() {
            // Style active card
            document.querySelectorAll('.shipping-card').forEach(c => c.classList.remove('border-primary', 'bg-light'));
            this.closest('.shipping-card').classList.add('border-primary', 'bg-light');

            const cost = parseFloat(this.getAttribute('data-cost')) || 0;
            const total = subtotal + cost;

            courierName.textContent = this.value;
            displayOngkir.textContent = formatRupiahJs(cost);
            displayTotal.textContent = formatRupiahJs(total);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
