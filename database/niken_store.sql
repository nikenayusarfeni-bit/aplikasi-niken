h-- ============================================================
-- Database: niken_store
-- Website Online Store "Niken Store"
-- Modern, Minimalis, Elegant, Aesthetic White & Pastel Pink
-- ============================================================

CREATE DATABASE IF NOT EXISTS `niken_store` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `niken_store`;

-- ------------------------------------------------------------
-- 1. Tabel users (Admin dan Pelanggan)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `detail_pesanan`;
DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id_user` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `telepon` VARCHAR(25) DEFAULT NULL,
    `alamat` TEXT DEFAULT NULL,
    `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel kategori
-- ------------------------------------------------------------
CREATE TABLE `kategori` (
    `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `deskripsi` TEXT DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT 'bi-tag',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel produk
-- ------------------------------------------------------------
CREATE TABLE `produk` (
    `id_produk` INT AUTO_INCREMENT PRIMARY KEY,
    `id_kategori` INT NOT NULL,
    `nama_produk` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(180) NOT NULL UNIQUE,
    `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `stok` INT NOT NULL DEFAULT 0,
    `deskripsi` TEXT DEFAULT NULL,
    `foto` VARCHAR(255) DEFAULT 'default-product.jpg',
    `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`id_kategori`) 
        REFERENCES `kategori` (`id_kategori`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel pesanan
-- ------------------------------------------------------------
CREATE TABLE `pesanan` (
    `id_pesanan` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_pesanan` VARCHAR(40) NOT NULL UNIQUE,
    `id_user` INT NOT NULL,
    `nama_penerima` VARCHAR(100) NOT NULL,
    `telepon_penerima` VARCHAR(25) NOT NULL,
    `alamat_pengiriman` TEXT NOT NULL,
    `metode_pengiriman` VARCHAR(60) NOT NULL,
    `ongkos_kirim` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_produk` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_bayar` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `metode_pembayaran` VARCHAR(60) NOT NULL,
    `status_pesanan` ENUM('Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
    `catatan` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) 
        REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel detail_pesanan
-- ------------------------------------------------------------
CREATE TABLE `detail_pesanan` (
    `id_detail` INT AUTO_INCREMENT PRIMARY KEY,
    `id_pesanan` INT NOT NULL,
    `id_produk` INT DEFAULT NULL,
    `nama_produk` VARCHAR(150) NOT NULL,
    `harga_satuan` DECIMAL(12,2) NOT NULL,
    `jumlah` INT NOT NULL,
    `subtotal` DECIMAL(12,2) NOT NULL,
    CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) 
        REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`) 
        REFERENCES `produk` (`id_produk`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Tabel pembayaran
-- ------------------------------------------------------------
CREATE TABLE `pembayaran` (
    `id_pembayaran` INT AUTO_INCREMENT PRIMARY KEY,
    `id_pesanan` INT NOT NULL,
    `metode` VARCHAR(60) NOT NULL,
    `nominal` DECIMAL(12,2) NOT NULL,
    `status` ENUM('Pending', 'Lunas', 'Gagal') NOT NULL DEFAULT 'Pending',
    `bukti_bayar` VARCHAR(255) DEFAULT NULL,
    `tanggal_bayar` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) 
        REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA (DATA AWAL UNTUK PENGUJIAN)
-- ============================================================

-- Data Pengguna:
-- 1. Admin: admin@nikenstore.com / password: admin123
-- 2. Pelanggan: niken@example.com / password: user123
-- 3. Pelanggan 2: sari@example.com / password: user123
INSERT INTO `users` (`id_user`, `nama_lengkap`, `email`, `password`, `telepon`, `alamat`, `role`, `created_at`) VALUES
(1, 'Administrator Niken Store', 'admin@nikenstore.com', '$2y$10$kGGs.emdAodYQmoSjzkUhOUk3AsgYdznDA8TNEHlHOPEPQQ2MWtGa', '081234567890', 'Kantor Pusat Niken Store, Jl. Mawar No. 12, Jakarta', 'admin', NOW()),
(2, 'Niken Ayu Lestari', 'niken@example.com', '$2y$10$YuVfEKN7BuhomvyeGKrhh.9iEYW/zCid/O3xoPjyF3SUyYpSGouAO', '085712345678', 'Jl. Cempaka Putih No. 45, Jakarta Pusat', 'pelanggan', NOW()),
(3, 'Sari Maharani', 'sari@example.com', '$2y$10$YuVfEKN7BuhomvyeGKrhh.9iEYW/zCid/O3xoPjyF3SUyYpSGouAO', '081987654321', 'Jl. Melati Indah Blok B3, Bandung', 'pelanggan', NOW());

-- Data Kategori
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `slug`, `deskripsi`, `icon`, `created_at`) VALUES
(1, 'Fashion Wanita', 'fashion-wanita', 'Koleksi busana wanita modern, anggun, dan casual dengan bahan premium', 'bi-bag-heart', NOW()),
(2, 'Skincare & Beauty', 'skincare-beauty', 'Perawatan kulit wajah dan tubuh yang aman, lembut, dan mencerahkan', 'bi-stars', NOW()),
(3, 'Tas & Dompet', 'tas-dompet', 'Tas tangan, sling bag, tote bag, dan dompet elegan dengan sentuhan pastel', 'bi-handbag', NOW()),
(4, 'Aksesoris & Hijab', 'aksesoris-hijab', 'Hijab voal lembut, kalung, anting, dan aksesoris manis untuk mempercantik harimu', 'bi-gem', NOW()),
(5, 'Sepatu & Sandal', 'sepatu-sandal', 'Alas kaki wanita yang nyaman, stylish, dan cocok untuk segala kegiatan', 'bi-flower1', NOW());

-- Data Produk
INSERT INTO `produk` (`id_produk`, `id_kategori`, `nama_produk`, `slug`, `harga`, `stok`, `deskripsi`, `foto`, `is_best_seller`, `created_at`) VALUES
(1, 1, 'Blouse Pastel Floral Peplum', 'blouse-pastel-floral-peplum', 149000.00, 25, 'Blouse peplum wanita dengan motif floral bernuansa pink pastel lembut. Berbahan katun rayon premium yang adem, jatuh, dan tidak menerawang.', 'blouse-pastel.jpg', 1, NOW()),
(2, 1, 'Oversized Knit Cardigan Soft Pink', 'oversized-knit-cardigan-soft-pink', 185000.00, 18, 'Cardigan rajut oversized dengan rajutan rapi dan tebal namun tetap sejuk. Warna dusty pink pastel yang cocok dipadukan dengan berbagai outfit.', 'knit-cardigan.jpg', 1, NOW()),
(3, 2, 'Glow Radiance Rose Petal Serum', 'glow-radiance-rose-petal-serum', 125000.00, 40, 'Serum wajah dengan ekstrak mawar alami dan niacinamide 5% untuk mencerahkan noda hitam, menghidrasi, dan membuat kulit tampak glowing alami.', 'rose-serum.jpg', 1, NOW()),
(4, 2, 'Hydrating Pastel Water Gel Moisturizer', 'hydrating-pastel-water-gel-moisturizer', 110000.00, 32, 'Pelembab bertekstur gel ringan yang cepat meresap tanpa rasa lengket. Menjaga kelembapan kulit hingga 24 jam dengan ceramide kompleks.', 'water-gel.jpg', 0, NOW()),
(5, 3, 'Aesthetic Mini Shoulder Bag Blush', 'aesthetic-mini-shoulder-bag-blush', 165000.00, 15, 'Tas bahu mini elegan berbahan kulit sintetis vegan halus berwarna blush pink. Dilengkapi tali rantai gold dan kompartemen fungsional.', 'shoulder-bag.jpg', 1, NOW()),
(6, 3, 'Casual Canvas Pastel Tote Bag', 'casual-canvas-pastel-tote-bag', 89000.00, 50, 'Tote bag kanvas tebal dengan resleting dan saku dalam. Kapasitas besar muat laptop 14 inch, ideal untuk kuliah, kerja, atau hangout santai.', 'tote-bag.jpg', 0, NOW()),
(7, 4, 'Hijab Voal Ultrafine Soft Pink', 'hijab-voal-ultrafine-soft-pink', 65000.00, 60, 'Hijab segi empat berbahan voal ultrafine grade A yang sangat mudah dibentuk, tegak di dahi, dan tidak mudah kusut.', 'hijab-voal.jpg', 1, NOW()),
(8, 4, 'Rose Gold Pearl Dangle Earrings', 'rose-gold-pearl-dangle-earrings', 45000.00, 30, 'Anting gantung dengan kombinasi mutiara sintetis kilau lembut dan rangka rose gold anti karat. Memberikan kesan manis dan feminin.', 'pearl-earrings.jpg', 0, NOW()),
(9, 5, 'Pastel Ribbon Slip-On Mules', 'pastel-ribbon-slip-on-mules', 175000.00, 12, 'Sepatu mules wanita model slip on dengan aksen pita manis di depan. Sol empuk dengan tinggi hak 3 cm yang nyaman untuk pemakaian seharian.', 'pastel-mules.jpg', 1, NOW()),
(10, 5, 'Chunky White Sneaker with Pink Line', 'chunky-white-sneaker-with-pink-line', 235000.00, 10, 'Sepatu sneakers putih bersih dengan aksen garis pink pastel lembut di bagian samping. Sol anti-slip dan insole super empuk.', 'chunky-sneaker.jpg', 0, NOW()),
(11, 1, 'Midi Dress Pleated Dusty Rose', 'midi-dress-pleated-dusty-rose', 215000.00, 8, 'Dress midi dengan aksen plisket rapi pada bagian rok dan kerah v-neck elegan. Sempurna untuk acara semi-formal maupun kencan santai.', 'midi-dress.jpg', 0, NOW()),
(12, 2, 'Velvet Matte Lip Tint Sakura Petal', 'velvet-matte-lip-tint-sakura-petal', 78000.00, 4, 'Lip tint dengan tekstur velvet lembut dan warna sakura petal yang tahan lama. Tidak membuat bibir kering berkat kandungan vitamin E.', 'lip-tint.jpg', 0, NOW());

-- Data Pesanan Contoh (untuk statistik dashboard & laporan penjualan)
INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_user`, `nama_penerima`, `telepon_penerima`, `alamat_pengiriman`, `metode_pengiriman`, `ongkos_kirim`, `total_produk`, `total_bayar`, `metode_pembayaran`, `status_pesanan`, `catatan`, `created_at`) VALUES
(1, 'ORD-20261025-001', 2, 'Niken Ayu Lestari', '085712345678', 'Jl. Cempaka Putih No. 45, Jakarta Pusat', 'JNE Reguler', 18000.00, 334000.00, 352000.00, 'Transfer Bank BCA', 'Selesai', 'Mohon dikemas rapi dengan bubble wrap ya kak', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'ORD-20261026-002', 3, 'Sari Maharani', '081987654321', 'Jl. Melati Indah Blok B3, Bandung', 'SiCepat Ekspres', 15000.00, 165000.00, 180000.00, 'Transfer Bank Mandiri', 'Dikirim', 'Tolong kirim sebelum jam 17:00', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'ORD-20261027-003', 2, 'Niken Ayu Lestari', '085712345678', 'Jl. Cempaka Putih No. 45, Jakarta Pusat', 'J&T Express', 12000.00, 125000.00, 137000.00, 'COD (Bayar di Tempat)', 'Diproses', '', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'ORD-20261028-004', 3, 'Sari Maharani', '081987654321', 'Jl. Melati Indah Blok B3, Bandung', 'JNE Reguler', 18000.00, 235000.00, 253000.00, 'Transfer Bank BCA', 'Menunggu Pembayaran', 'Pesanan baru', NOW());

-- Data Detail Pesanan
INSERT INTO `detail_pesanan` (`id_pesanan`, `id_produk`, `nama_produk`, `harga_satuan`, `jumlah`, `subtotal`) VALUES
(1, 1, 'Blouse Pastel Floral Peplum', 149000.00, 1, 149000.00),
(1, 2, 'Oversized Knit Cardigan Soft Pink', 185000.00, 1, 185000.00),
(2, 5, 'Aesthetic Mini Shoulder Bag Blush', 165000.00, 1, 165000.00),
(3, 3, 'Glow Radiance Rose Petal Serum', 125000.00, 1, 125000.00),
(4, 10, 'Chunky White Sneaker with Pink Line', 235000.00, 1, 235000.00);

-- Data Pembayaran
INSERT INTO `pembayaran` (`id_pesanan`, `metode`, `nominal`, `status`, `bukti_bayar`, `tanggal_bayar`) VALUES
(1, 'Transfer Bank BCA', 352000.00, 'Lunas', 'bukti_transfer_1.jpg', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'Transfer Bank Mandiri', 180000.00, 'Lunas', 'bukti_transfer_2.jpg', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'COD (Bayar di Tempat)', 137000.00, 'Pending', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'Transfer Bank BCA', 253000.00, 'Pending', NULL, NOW());
