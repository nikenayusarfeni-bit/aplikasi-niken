<?php
/**
 * Export Data Produk ke Excel (.xlsx) menggunakan PhpSpreadsheet
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$db = getDB();

// Ambil data produk
$query = "
    SELECT p.id_produk, p.nama_produk, k.nama_kategori, p.harga, p.stok, 
           p.is_best_seller, p.slug, p.created_at
    FROM produk p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    ORDER BY p.id_produk ASC
";
$stmt = $db->query($query);
$products = $stmt->fetchAll();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Produk');

// Judul Laporan
$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'NIKEN STORE - KATALOG DATA PRODUK');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('A2:H2');
$sheet->setCellValue('A2', 'Diekspor pada: ' . date('d F Y, H:i') . ' WIB');
$sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF666666');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header Kolom
$headers = [
    'A4' => 'No',
    'B4' => 'ID Produk',
    'C4' => 'Nama Produk',
    'D4' => 'Kategori',
    'E4' => 'Harga (Rp)',
    'F4' => 'Stok',
    'G4' => 'Best Seller',
    'H4' => 'Tanggal Input'
];

foreach ($headers as $cell => $text) {
    $sheet->setCellValue($cell, $text);
}

// Styling Header (Warna Pink Pastel Niken Store: #FCE8EC)
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['argb' => 'FF2D3142'],
        'size' => 11
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['argb' => 'FFFCE8EC']
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FFE8879B']
        ]
    ]
];
$sheet->getStyle('A4:H4')->applyFromArray($headerStyle);
$sheet->getRowDimension(4)->setRowHeight(28);

// Isi Data
$row = 5;
$no = 1;
foreach ($products as $p) {
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, $p['id_produk']);
    $sheet->setCellValue('C' . $row, $p['nama_produk']);
    $sheet->setCellValue('D' . $row, $p['nama_kategori']);
    $sheet->setCellValue('E' . $row, (float)$p['harga']);
    $sheet->setCellValue('F' . $row, (int)$p['stok']);
    $sheet->setCellValue('G' . $row, $p['is_best_seller'] ? 'Ya' : 'Tidak');
    $sheet->setCellValue('H' . $row, date('d/m/Y', strtotime($p['created_at'])));

    // Format mata uang & alignment
    $sheet->getStyle('E' . $row)->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Border tiap baris
    $sheet->getStyle('A' . $row . ':H' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFEFE8EB');

    $row++;
}

// Auto-size kolom
foreach (range('A', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Stream download
$filename = 'produk_niken_store_' . date('Ymd_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
