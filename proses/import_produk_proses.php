<?php
/**
 * Proses Import Data Produk dari Excel / CSV menggunakan PhpSpreadsheet
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/import_produk.php');
}

$csrf = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($csrf)) {
    set_flash('danger', 'Validasi keamanan CSRF token gagal.');
    redirect('admin/import_produk.php');
}

if (!isset($_FILES['file_import']) || $_FILES['file_import']['error'] !== UPLOAD_ERR_OK) {
    set_flash('danger', 'Harap pilih file Excel atau CSV yang valid untuk diunggah.');
    redirect('admin/import_produk.php');
}

$file = $_FILES['file_import'];
$allowedExts = ['xlsx', 'xls', 'csv'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExts)) {
    set_flash('danger', 'Format file tidak didukung. Harap unggah file .xlsx, .xls, atau .csv.');
    redirect('admin/import_produk.php');
}

if ($file['size'] > 5 * 1024 * 1024) {
    set_flash('danger', 'Ukuran file melebihi batas maksimal 5 MB.');
    redirect('admin/import_produk.php');
}

$db = getDB();

try {
    // Membaca file menggunakan IOFactory PhpSpreadsheet
    $spreadsheet = IOFactory::load($file['tmp_name']);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true);

    if (empty($rows) || count($rows) < 2) {
        set_flash('warning', 'File kosong atau tidak memiliki baris data.');
        redirect('admin/import_produk.php');
    }

    // Identifikasi index kolom dari header (baris 1)
    $headerRow = $rows[1];
    $colMap = [];

    foreach ($headerRow as $colLetter => $headerName) {
        $clean = strtolower(trim((string)$headerName));
        $clean = str_replace([' ', '-', '_'], '', $clean);
        
        if (strpos($clean, 'namaproduk') !== false || $clean === 'produk' || $clean === 'nama') {
            $colMap['nama_produk'] = $colLetter;
        } elseif (strpos($clean, 'kategori') !== false) {
            $colMap['nama_kategori'] = $colLetter;
        } elseif (strpos($clean, 'harga') !== false || $clean === 'price') {
            $colMap['harga'] = $colLetter;
        } elseif (strpos($clean, 'stok') !== false || $clean === 'stock' || $clean === 'qty') {
            $colMap['stok'] = $colLetter;
        } elseif (strpos($clean, 'deskripsi') !== false || $clean === 'description' || $clean === 'desc') {
            $colMap['deskripsi'] = $colLetter;
        } elseif (strpos($clean, 'bestseller') !== false || $clean === 'terlaris') {
            $colMap['is_best_seller'] = $colLetter;
        }
    }

    // Validasi ketersediaan kolom penting
    if (!isset($colMap['nama_produk']) || !isset($colMap['harga'])) {
        set_flash('danger', 'Format kolom header tidak sesuai template. Pastikan kolom "nama_produk" dan "harga" tersedia.');
        redirect('admin/import_produk.php');
    }

    $colProd = $colMap['nama_produk'];
    $colKat  = $colMap['nama_kategori'] ?? null;
    $colHrg  = $colMap['harga'];
    $colStk  = $colMap['stok'] ?? null;
    $colDesk = $colMap['deskripsi'] ?? null;
    $colBest = $colMap['is_best_seller'] ?? null;

    $successCount = 0;
    $errors = [];

    // Siapkan prepared statement insert produk
    $stmtInsert = $db->prepare("
        INSERT INTO produk (id_kategori, nama_produk, slug, harga, stok, deskripsi, foto, is_best_seller, created_at)
        VALUES (:id_kat, :nama, :slug, :harga, :stok, :desk, 'default-product.jpg', :best, NOW())
    ");

    // Loop mulai dari baris 2
    for ($i = 2; $i <= count($rows); $i++) {
        $row = $rows[$i];
        $namaProduk = trim((string)($row[$colProd] ?? ''));

        // Lewati baris kosong
        if (empty($namaProduk)) {
            continue;
        }

        // Parsing Kategori
        $namaKategori = $colKat ? trim((string)($row[$colKat] ?? '')) : 'Umum';
        if (empty($namaKategori)) {
            $namaKategori = 'Umum';
        }

        // Cek ID Kategori atau buat otomatis jika belum ada
        $stmtKat = $db->prepare("SELECT id_kategori FROM kategori WHERE nama_kategori = :nama LIMIT 1");
        $stmtKat->execute([':nama' => $namaKategori]);
        $idKategori = $stmtKat->fetchColumn();

        if (!$idKategori) {
            $katSlug = create_slug($namaKategori);
            $newKat = $db->prepare("INSERT INTO kategori (nama_kategori, slug, icon, created_at) VALUES (:n, :s, 'bi-tag', NOW())");
            $newKat->execute([':n' => $namaKategori, ':s' => $katSlug]);
            $idKategori = (int)$db->lastInsertId();
        }

        // Parsing Harga
        $hargaRaw = (string)($row[$colHrg] ?? '0');
        $hargaClean = (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $hargaRaw));
        if ($hargaClean <= 0) {
            $errors[] = "Baris $i: Harga produk '{$namaProduk}' tidak valid.";
            continue;
        }

        // Parsing Stok
        $stokRaw = $colStk ? (string)($row[$colStk] ?? '0') : '10';
        $stokClean = max(0, (int)preg_replace('/[^0-9]/', '', $stokRaw));

        // Parsing Deskripsi & Best Seller
        $deskripsi = $colDesk ? trim((string)($row[$colDesk] ?? '')) : '';
        $bestSeller = $colBest ? ((int)($row[$colBest] ?? 0) === 1 ? 1 : 0) : 0;

        // Generate Slug Unik
        $slugBase = create_slug($namaProduk);
        $slug = $slugBase;
        $counter = 1;
        while (true) {
            $stmtSlug = $db->prepare("SELECT id_produk FROM produk WHERE slug = :s LIMIT 1");
            $stmtSlug->execute([':s' => $slug]);
            if (!$stmtSlug->fetch()) break;
            $slug = $slugBase . '-' . $counter++;
        }

        // Insert ke database
        $stmtInsert->execute([
            ':id_kat' => $idKategori,
            ':nama'   => $namaProduk,
            ':slug'   => $slug,
            ':harga'  => $hargaClean,
            ':stok'   => $stokClean,
            ':desk'   => $deskripsi,
            ':best'   => $bestSeller
        ]);

        $successCount++;
    }

    if ($successCount > 0) {
        $msg = "Berhasil mengimpor <strong>$successCount</strong> data produk ke database!";
        if (!empty($errors)) {
            $msg .= "<br><small>" . implode("<br>", array_slice($errors, 0, 5)) . "</small>";
        }
        set_flash('success', $msg);
    } else {
        set_flash('danger', 'Tidak ada data produk yang berhasil diimpor. Periksa format file Anda.');
    }

} catch (Exception $e) {
    set_flash('danger', 'Terjadi kesalahan saat memproses file import: ' . $e->getMessage());
}

redirect('admin/produk.php');
