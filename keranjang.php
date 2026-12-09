<?php
/**
 * Keranjang Belanja (Shopping Cart) - Niken Store
 */
$page_title = 'Keranjang Belanja';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$cart = get_cart();
$subtotal = get_cart_total();
$totalItems = get_cart_count();
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= base_url('index.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('shop.php') ?>" class="text-decoration-none" style="color: var(--niken-pink);">Katalog</a></li>
            <li class="breadcrumb-item active" aria-current="page">Keranjang Belanja</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="font-heading fw-bold mb-1">Keranjang Belanja Anda</h2>
            <p class="text-muted small mb-0">Terdapat <strong><?= $totalItems ?></strong> item dalam keranjang</p>
        </div>
        <?php if (!empty($cart)): ?>
            <a href="<?= base_url('proses/cart.php?action=clear') ?>" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('Apakah Anda yakin ingin mengosongkan seluruh keranjang belanja?');">
                <i class="bi bi-trash3 me-1"></i> Kosongkan Keranjang
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($cart)): ?>
        <div class="text-center py-5 bg-white rounded-4 border p-5 shadow-sm">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 80px; height: 80px; background: var(--niken-pink-light); color: var(--niken-pink);">
                <i class="bi bi-cart-x fs-1"></i>
            </div>
            <h4 class="font-heading fw-bold mb-2">Keranjang Belanja Anda Kosong</h4>
            <p class="text-muted small mb-4" style="max-width: 420px; margin: 0 auto;">
                Sepertinya Anda belum memilih produk apa pun. Jelajahi koleksi busana, skincare, dan aksesoris aesthetic kami sekarang!
            </p>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-niken px-4 py-2">
                <i class="bi bi-bag me-1"></i> Mulai Berbelanja
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Daftar Produk dalam Keranjang -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border: 1px solid var(--niken-border) !important;">
                    <div class="table-responsive">
                        <table class="table niken-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="min-width: 260px;">Produk</th>
                                    <th class="text-center">Harga</th>
                                    <th class="text-center" style="min-width: 140px;">Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-center" style="width: 50px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart as $id => $item): 
                                    $itemSubtotal = (float)$item['harga'] * (int)$item['qty'];
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= base_url('assets/images/products/' . e($item['foto'])) ?>" alt="<?= e($item['nama_produk']) ?>" class="rounded-3 border" style="width: 64px; height: 64px; object-fit: cover;" onerror="this.src='<?= base_url('assets/images/products/default-product.jpg') ?>'">
                                                <div>
                                                    <a href="<?= base_url('produk_detail.php?id=' . $item['id_produk']) ?>" class="fw-semibold text-decoration-none text-dark d-block">
                                                        <?= e($item['nama_produk']) ?>
                                                    </a>
                                                    <small class="text-muted">Stok: <?= (int)$item['stok'] ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-medium">
                                            <?= format_rupiah($item['harga']) ?>
                                        </td>
                                        <td class="text-center">
                                            <form action="<?= base_url('proses/cart.php?action=update') ?>" method="POST" class="d-inline-block">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id_produk" value="<?= $item['id_produk'] ?>">
                                                <div class="input-group input-group-sm qty-control-wrapper" style="width: 120px; margin: 0 auto;">
                                                    <button class="btn btn-outline-secondary qty-btn-minus" type="button"><i class="bi bi-dash"></i></button>
                                                    <input type="number" name="qty" class="form-control text-center qty-input cart-qty-input fw-semibold" value="<?= (int)$item['qty'] ?>" min="1" max="<?= (int)$item['stok'] ?>">
                                                    <button class="btn btn-outline-secondary qty-btn-plus" type="button"><i class="bi bi-plus"></i></button>
                                                </div>
                                            </form>
                                        </td>
                                        <td class="text-end fw-bold" style="color: var(--niken-pink-hover);">
                                            <?= format_rupiah($itemSubtotal) ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= base_url('proses/cart.php?action=remove&id=' . $item['id_produk']) ?>" class="btn btn-light btn-sm text-danger rounded-circle p-1" title="Hapus Item" onclick="return confirm('Hapus <?= e($item['nama_produk']) ?> dari keranjang?');">
                                                <i class="bi bi-x-lg"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-outline-secondary rounded-pill px-3 py-2 btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
                    </a>
                </div>
            </div>

            <!-- Ringkasan Belanja (Summary Box) -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px; border: 1px solid var(--niken-border) !important;">
                    <h5 class="font-heading fw-bold mb-3 pb-2 border-bottom">Ringkasan Pesanan</h5>
                    
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Total Kuantitas</span>
                        <span class="fw-semibold text-dark"><?= $totalItems ?> item</span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Subtotal Produk</span>
                        <span class="fw-semibold text-dark"><?= format_rupiah($subtotal) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-3 small text-muted">
                        <span>Estimasi Ongkos Kirim</span>
                        <span class="fw-semibold text-success">Dihitung saat checkout</span>
                    </div>

                    <hr style="border-color: var(--niken-border);">

                    <div class="d-flex justify-content-between align-items-baseline mb-4">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fs-4 fw-bold" style="color: var(--niken-pink-hover);"><?= format_rupiah($subtotal) ?></span>
                    </div>

                    <a href="<?= base_url('checkout.php') ?>" class="btn btn-niken w-100 py-3 mb-3 fs-6">
                        Lanjut ke Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>

                    <div class="p-3 rounded-3" style="background: var(--niken-pink-light); border: 1px dashed var(--niken-pink-border); font-size: 0.8rem;">
                        <i class="bi bi-shield-check me-1" style="color: var(--niken-pink);"></i>
                        <strong>100% Aman &amp; Terjamin</strong>: Data transaksi dan pesanan Anda dilindungi sistem enkripsi mutakhir.
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
