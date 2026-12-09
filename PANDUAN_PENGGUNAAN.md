# Panduan Lengkap Menjalankan Website Niken Store
**Toko Online Modern, Minimalis, & Aesthetic (PHP Native + MySQL)**

---

## 1. Tentang Niken Store

**Niken Store** adalah website toko online berbasis **PHP Native** dan **MySQL** yang dirancang dengan estetika modern, minimalis, dan elegan. Desain mengusung warna dominan putih bersih dengan aksen pink pastel lembut (*soft blush & rose petal*) untuk memberikan kesan eksklusif dan nyaman dilihat baik di laptop maupun perangkat mobile.

### Fitur Utama:
- **Katalog & Detail Produk**: Kategori, pencarian produk, sorting harga/terbaru, pagination, dan indikator stok.
- **Sistem Keranjang & Checkout Transaksional**: Hitung subtotal dan ongkos kirim otomatis, validasi stok terkini menggunakan **Database Transactions (PDO)**, serta pencatatan status pembayaran (COD dan Simulasi Transfer Bank BCA / Mandiri).
- **Autentikasi & Hak Akses Berjenjang (RBAC)**: Login pelanggan dan administrator dengan enkripsi `password_hash()` (Bcrypt) dan proteksi CSRF token.
- **Dashboard Admin Lengkap**: Statistik total penjualan, pesanan, produk, pelanggan, grafik penjualan interaktif (*Chart.js*), peringatan stok kritis, dan CRUD produk & kategori.
- **Import Data**: Import massal data produk dari file **Excel (.xlsx)** dan **CSV (.csv)** menggunakan library *PhpSpreadsheet*, lengkap dengan template Excel yang dapat diunduh.
- **Export Data Lengkap**:
  - Export produk ke **Excel (.xlsx)** & **CSV (.csv)** (*PhpSpreadsheet*)
  - Export laporan penjualan ke **Excel (.xlsx)** (*PhpSpreadsheet*)
  - Export laporan penjualan ke **PDF** (*Dompdf*)
  - Export laporan penjualan ke **Word (.docx)** (*PHPWord*)
  - Tombol cetak faktur & laporan penjualan (*Print-ready*)

---

## 2. Struktur Direktori Proyek

```
aplikasi niken/
├── config/
│   ├── database.php            # Koneksi PDO ke MySQL
│   ├── functions.php           # Helper URL dinamis, CSRF, flash message, format Rupiah
│   └── auth_check.php          # Pemeriksaan sesi & pembatasan role admin/pelanggan
├── database/
│   └── niken_store.sql         # Struktur tabel & data seed awal untuk pengujian
├── assets/
│   ├── css/
│   │   ├── style.css           # Styling aesthetic white & pink pastel untuk etalase
│   │   └── admin.css           # Styling modern dashboard panel admin
│   ├── js/
│   │   ├── main.js             # Skrip interaksi keranjang, jumlah kuantitas, auto-dismiss alert
│   │   └── admin.js            # Skrip admin toggle sidebar & pratinjau gambar upload
│   └── images/
│       └── products/           # Gambar katalog produk (format JPG/PNG)
├── includes/
│   ├── header.php              # Tag <head>, Bootstrap 5 CSS, Google Fonts, Icons
│   ├── navbar.php              # Navigasi atas etalase, dropdown kategori, badge keranjang
│   └── footer.php              # Footer etalase, tautan navigasi, garansi toko
├── admin/
│   ├── includes/
│   │   ├── header.php          # Header admin panel & inisialisasi Chart.js
│   │   ├── sidebar.php         # Menu samping administrator toko
│   │   ├── topbar.php          # Bar atas admin & status sesi
│   │   └── footer.php          # Footer admin & penutup dokumen
│   ├── index.php               # Dashboard ringkasan metrik & grafik penjualan
│   ├── produk.php              # Daftar produk, pencarian, tombol export/import
│   ├── produk_tambah.php       # Form input produk baru & upload foto
│   ├── produk_edit.php         # Form ubah data produk & ganti foto
│   ├── produk_hapus.php        # Handler hapus produk beserta file fotonya
│   ├── kategori.php            # CRUD kategori produk
│   ├── stok.php                # Pemantauan stok menipis & input cepat stok
│   ├── pesanan.php             # Daftar seluruh pesanan masuk & tab filter status
│   ├── pesanan_detail.php      # Rincian pesanan & perbarui status pesanan/pembayaran
│   ├── pelanggan.php           # Daftar pelanggan terdaftar & akumulasi belanja
│   ├── laporan.php             # Laporan penjualan berdasarkan rentang tanggal
│   └── import_produk.php       # Form upload file Excel/CSV untuk import produk
├── user/
│   ├── profil.php              # Tampilan & form edit profil pelanggan / ganti password
│   ├── pesanan.php             # Riwayat pesanan khusus pelanggan yang login
│   └── pesanan_detail.php      # Faktur & rincian pesanan milik pelanggan
├── proses/
│   ├── auth.php                # Handler proses login, registrasi, & update profil
│   ├── cart.php                # Handler tambah, kurangi, hapus, & kosongkan keranjang
│   ├── checkout.php            # Handler transaksi pesanan (PDO Transaction & potong stok)
│   ├── download_template.php   # Generator download file template import produk (.xlsx)
│   ├── import_produk_proses.php # Parser import produk dari Excel/CSV ke database
│   ├── export_produk_excel.php # Export produk ke Excel (.xlsx)
│   ├── export_produk_csv.php   # Export produk ke CSV (.csv)
│   ├── export_laporan_excel.php# Export laporan penjualan ke Excel (.xlsx)
│   ├── export_laporan_pdf.php  # Export laporan penjualan ke PDF (.pdf)
│   └── export_laporan_word.php # Export laporan penjualan ke Word (.docx)
├── index.php                   # Halaman beranda etalase toko
├── shop.php                    # Halaman katalog produk lengkap
├── produk_detail.php           # Halaman informasi detail satu produk
├── keranjang.php               # Halaman keranjang belanja
├── checkout.php                # Halaman checkout & pengisian alamat pengiriman
├── checkout_sukses.php         # Halaman konfirmasi pesanan & invoice bukti bayar
├── login.php                   # Halaman masuk akun
├── register.php                # Halaman pembuatan akun baru pelanggan
├── logout.php                  # Halaman keluar dari sesi akun
└── composer.json               # Konfigurasi dependensi PhpSpreadsheet, Dompdf, PHPWord
```

---

## 3. Akun Pengujian (Demo Accounts)

Untuk mempermudah pengujian di halaman `login.php`, Anda dapat menggunakan tombol cepat **"Isi"** atau mengetikkan kredensial berikut:

| Peran (Role) | Alamat Email | Kata Sandi (Password) | Hak Akses |
|---|---|---|---|
| **Administrator** | `admin@nikenstore.com` | `admin123` | Akses penuh dashboard, produk, kategori, stok, pesanan, pelanggan, laporan, import & export |
| **Pelanggan 1** | `niken@example.com` | `user123` | Belanja, keranjang, checkout, riwayat pesanan pribadi, profil akun |
| **Pelanggan 2** | `sari@example.com` | `user123` | Belanja, checkout, dan riwayat pesanan pribadi |

---

## 4. Cara Menjalankan Menggunakan XAMPP

1. **Letakkan Folder Proyek di htdocs**:
   - Salin/pindahkan folder `aplikasi niken` ke dalam direktori `C:\xampp\htdocs\`
   - Sehingga jalurnya menjadi: `C:\xampp\htdocs\aplikasi niken\`

2. **Jalankan Apache & MySQL**:
   - Buka **XAMPP Control Panel**.
   - Klik tombol **Start** pada modul **Apache** dan **MySQL**.

3. **Impor Database MySQL**:
   - Buka browser dan buka alamat: `http://localhost/phpmyadmin/`
   - Klik menu **Import** pada bagian atas.
   - Klik tombol **Choose File** / **Pilih File**, lalu pilih file:
     `C:\xampp\htdocs\aplikasi niken\database\niken_store.sql`
   - Klik tombol **Go** / **Kirim** di bagian bawah.
   - Database `niken_store` beserta 6 tabel dan data seed otomatis dibuat dan terisi.

4. **Buka Website di Browser**:
   - Etalase Pelanggan: `http://localhost/aplikasi%20niken/`
   - Halaman Login: `http://localhost/aplikasi%20niken/login.php`
   - Dashboard Admin: `http://localhost/aplikasi%20niken/admin/index.php`

---

## 5. Cara Menjalankan Menggunakan Visual Studio Code & PHP Built-in Server

Jika Anda menggunakan Visual Studio Code dan ingin menjalankan server lokal secara instan:

1. Buka folder `aplikasi niken` di Visual Studio Code (`File` -> `Open Folder...`).
2. Buka Terminal terintegrasi di VS Code (`Ctrl + \`` atau menu `Terminal` -> `New Terminal`).
3. Pastikan MySQL di XAMPP / Laragon sudah aktif (berjalan di port 3306).
4. Jalankan perintah server lokal berikut di terminal VS Code:
   ```bash
   php -S 127.0.0.1:8000
   ```
5. Buka browser web (Chrome, Edge, Firefox) dan akses:
   ```
   http://127.0.0.1:8000
   ```
6. Aplikasi langsung berjalan dengan navigasi etalase dan panel admin yang sepenuhnya fungsional!

---

## 6. Dependensi Library Composer (PhpSpreadsheet, Dompdf, PHPWord)

Library pengolah dokumen sudah terpasang di folder `vendor/`. Jika suatu saat Anda memindahkan proyek ke komputer lain yang belum memiliki folder `vendor/`, cukup jalankan perintah berikut di terminal:

```bash
composer install
```

Perintah di atas akan mengunduh dan menyusun autoloader untuk:
- `phpoffice/phpspreadsheet` (Excel .xlsx & CSV)
- `dompdf/dompdf` (PDF)
- `phpoffice/phpword` (Microsoft Word .docx)

---

## 7. Penjelasan Keamanan & Integritas Data

1. **Prepared Statements (PDO)**: Semua query select, insert, update, dan delete menggunakan parameter binding (`:param`), mencegah serangan SQL Injection secara tuntas.
2. **Database Transactions**: Proses checkout pada `proses/checkout.php` menggunakan `$db->beginTransaction()`, `$db->commit()`, dan `$db->rollBack()`. Hal ini menjamin bahwa pembuatan pesanan, pencatatan item pesanan, dan pemotongan stok barang berlangsung secara atomik dan konsisten tanpa selisih data.
3. **CSRF Protection**: Form penting dilengkapi input token tersembunyi (`<?= csrf_field() ?>`) dan diverifikasi di sisi server sebelum mengeksekusi aksi.
4. **Validasi Upload Berkas**: Pengecekan ekstensi (JPG, PNG, WEBP untuk gambar; XLSX, CSV untuk data), validasi MIME type, dan pembatasan ukuran berkas.
5. **Enkripsi Kata Sandi**: Kata sandi disimpan menggunakan standar industri `password_hash($pass, PASSWORD_BCRYPT)`.
