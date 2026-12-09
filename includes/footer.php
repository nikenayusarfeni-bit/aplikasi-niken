<?php
/**
 * Footer Template - Niken Store
 */
?>
<footer class="niken-footer">
    <div class="container">
        <div class="row g-4">
            <!-- Brand & Bio -->
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand mb-3">
                    <i class="bi bi-flower1 me-1 text-pink" style="color: var(--niken-pink);"></i>
                    <span>Niken</span> Store
                </div>
                <p class="text-muted small mb-4" style="line-height: 1.8;">
                    Niken Store adalah destinasi belanja online terpercaya untuk fashion wanita, skincare, tas, dan aksesoris aesthetic pilihan. Hadir dengan kualitas premium dan sentuhan elegan untuk menyempurnakan penampilan Anda.
                </p>
                <div class="d-flex align-items-center">
                    <a href="#" class="social-circle" title="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-circle" title="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="#" class="social-circle" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="#" class="social-circle" title="Facebook"><i class="bi bi-facebook"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="fw-bold mb-3 font-heading">Menu Cepat</h6>
                <div class="footer-links">
                    <a href="<?= base_url('index.php') ?>">Beranda</a>
                    <a href="<?= base_url('shop.php') ?>">Katalog Produk</a>
                    <a href="<?= base_url('keranjang.php') ?>">Keranjang Belanja</a>
                    <a href="<?= base_url('user/pesanan.php') ?>">Lacak Pesanan</a>
                    <a href="<?= base_url('user/profil.php') ?>">Akun Saya</a>
                </div>
            </div>

            <!-- Categories -->
            <div class="col-lg-3 col-md-6 col-6">
                <h6 class="fw-bold mb-3 font-heading">Kategori Populer</h6>
                <div class="footer-links">
                    <a href="<?= base_url('shop.php?kategori=fashion-wanita') ?>">Fashion Wanita</a>
                    <a href="<?= base_url('shop.php?kategori=skincare-beauty') ?>">Skincare & Beauty</a>
                    <a href="<?= base_url('shop.php?kategori=tas-dompet') ?>">Tas & Dompet</a>
                    <a href="<?= base_url('shop.php?kategori=aksesoris-hijab') ?>">Aksesoris & Hijab</a>
                    <a href="<?= base_url('shop.php?kategori=sepatu-sandal') ?>">Sepatu & Sandal</a>
                </div>
            </div>

            <!-- Customer Service -->
            <div class="col-lg-3 col-md-6">
                <h6 class="fw-bold mb-3 font-heading">Bantuan & Kontak</h6>
                <ul class="list-unstyled text-muted small" style="line-height: 2;">
                    <li><i class="bi bi-geo-alt me-2" style="color: var(--niken-pink);"></i> Jakarta Pusat, Indonesia</li>
                    <li><i class="bi bi-whatsapp me-2" style="color: var(--niken-pink);"></i> +62 812-3456-7890</li>
                    <li><i class="bi bi-envelope me-2" style="color: var(--niken-pink);"></i> support@nikenstore.com</li>
                    <li><i class="bi bi-clock me-2" style="color: var(--niken-pink);"></i> Senin - Sabtu: 08.00 - 20.00 WIB</li>
                </ul>
                <div class="p-3 rounded-3" style="background: var(--niken-pink-light); border: 1px dashed var(--niken-pink-border);">
                    <small class="fw-semibold text-pink d-block mb-1" style="color: var(--niken-pink-hover);"><i class="bi bi-shield-check me-1"></i> Transaksi Aman 100%</small>
                    <small class="text-muted" style="font-size: 0.78rem;">Garansi pengembalian dana jika barang tidak sesuai pesanan.</small>
                </div>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--niken-border);">

        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <p class="text-muted small mb-0">&copy; <?= date('Y') ?> <strong>Niken Store</strong>. Dibuat dengan cinta & estetika pastel.</p>
            </div>
            <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                <span class="badge badge-pastel-pink me-2"><i class="bi bi-truck me-1"></i> Gratis Ongkir</span>
                <span class="badge badge-pastel-pink me-2"><i class="bi bi-arrow-repeat me-1"></i> 7 Hari Retur</span>
                <span class="badge badge-pastel-pink"><i class="bi bi-award me-1"></i> Produk Original</span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Main Custom JS -->
<script src="<?= base_url('assets/js/main.js') ?>"></script>
</body>
</html>
