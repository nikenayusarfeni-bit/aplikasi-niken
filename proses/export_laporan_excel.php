<?php
/**
 * Export Laporan Penjualan ke Excel (.xlsx) menggunakan PhpSpreadsheet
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

$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

$query = "
    SELECT p.*, u.nama_lengkap, u.telepon,
           COUNT(d.id_detail) as jumlah_item
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN detail_pesanan d ON p.id_pesanan = d.id_pesanan
    WHERE DATE(p.created_at) BETWEEN :tgl_mulai AND :tgl_selesai
      AND p.status_pesanan != 'Dibatalkan'
    GROUP BY p.id_pesanan
    ORDER BY p.id_pesanan DESC
";
$stmt = $db->prepare($query);
$stmt->execute([
    ':tgl_mulai'   => $tgl_mulai,
    ':tgl_selesai' => $tgl_selesai
]);
$transaksi = $stmt->fetchAll();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Penjualan');

// Judul
$sheet->mergeCells('A1:G1');
$sheet->setCellValue('A1', 'NIKEN STORE - LAPORAN PENJUALAN');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Periode
$sheet->mergeCells('A2:G2');
$sheet->setCellValue('A2', 'Periode Transaksi: ' . date('d/m/Y', strtotime($tgl_mulai)) . ' s/d ' . date('d/m/Y', strtotime($tgl_selesai)));
$sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FFE8879B');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Waktu Cetak
$sheet->mergeCells('A3:G3');
$sheet->setCellValue('A3', 'Dicetak pada: ' . date('d F Y, H:i') . ' WIB oleh Administrator');
$sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB('FF777777');
$sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header Kolom
$headers = [
    'A5' => 'No',
    'B5' => 'Nomor Pesanan',
    'C5' => 'Tanggal Transaksi',
    'D5' => 'Nama Pelanggan',
    'E5' => 'Metode Pembayaran',
    'F5' => 'Status Pesanan',
    'G5' => 'Total Belanja (Rp)'
];

foreach ($headers as $cell => $text) {
    $sheet->setCellValue($cell, $text);
}

// Styling Header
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
$sheet->getStyle('A5:G5')->applyFromArray($headerStyle);
$sheet->getRowDimension(5)->setRowHeight(28);

$row = 6;
$no = 1;
$grandTotal = 0;

foreach ($transaksi as $t) {
    $grandTotal += (float)$t['total_bayar'];

    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, $t['kode_pesanan']);
    $sheet->setCellValue('C' . $row, date('d/m/Y H:i', strtotime($t['created_at'])));
    $sheet->setCellValue('D' . $row, $t['nama_lengkap']);
    $sheet->setCellValue('E' . $row, $t['metode_pembayaran']);
    $sheet->setCellValue('F' . $row, $t['status_pesanan']);
    $sheet->setCellValue('G' . $row, (float)$t['total_bayar']);

    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0');

    $sheet->getStyle('A' . $row . ':G' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFEFE8EB');

    $row++;
}

// Baris Total
$sheet->mergeCells('A' . $row . ':F' . $row);
$sheet->setCellValue('A' . $row, 'TOTAL PENJUALAN PERIODE INI:');
$sheet->setCellValue('G' . $row, $grandTotal);

$sheet->getStyle('A' . $row . ':G' . $row)->getFont()->setBold(true);
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0');
$sheet->getStyle('A' . $row . ':G' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFDF2F4');
$sheet->getStyle('A' . $row . ':G' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE8879B');

// Auto size
foreach (range('A', 'G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'laporan_penjualan_' . $tgl_mulai . '_sd_' . $tgl_selesai . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
