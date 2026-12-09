<?php
/**
 * Export Laporan Penjualan ke Microsoft Word (.docx) menggunakan PHPWord
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Table;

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

$totalOmzet = 0;
$totalPesanan = count($transaksi);
foreach ($transaksi as $t) {
    $totalOmzet += (float)$t['total_bayar'];
}

$phpWord = new PhpWord();

// Define styling
$phpWord->setDefaultFontName('Calibri');
$phpWord->setDefaultFontSize(10);

$section = $phpWord->addSection([
    'marginTop'    => 1000,
    'marginBottom' => 1000,
    'marginLeft'   => 1200,
    'marginRight'  => 1200,
]);

// Judul Utama
$section->addText('NIKEN STORE', [
    'name' => 'Playfair Display',
    'size' => 20,
    'bold' => true,
    'color' => 'E8879B'
], ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);

$section->addText('LAPORAN REKAPITULASI PENJUALAN', [
    'size' => 13,
    'bold' => true,
    'color' => '2D3142'
], ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);

$section->addText('Periode: ' . date('d/m/Y', strtotime($tgl_mulai)) . ' s/d ' . date('d/m/Y', strtotime($tgl_selesai)), [
    'size' => 10,
    'italic' => true,
    'color' => '666666'
], ['alignment' => Jc::CENTER, 'spaceAfter' => 200]);

// Ringkasan
$summaryTable = $section->addTable([
    'borderSize'  => 6,
    'borderColor' => 'F7D6DE',
    'cellMargin'  => 80,
    'alignment'   => Jc::CENTER,
    'width'       => 100 * 50
]);
$summaryTable->addRow();
$summaryTable->addCell(4500, ['bgColor' => 'FFF0F3'])->addText('Total Transaksi Selesai: ' . $totalPesanan . ' Pesanan', ['bold' => true]);
$summaryTable->addCell(4500, ['bgColor' => 'FFF0F3'])->addText('Total Omzet: ' . format_rupiah($totalOmzet), ['bold' => true, 'color' => 'E8879B']);

$section->addTextBreak(1);

// Tabel Data Transaksi
$tableStyle = [
    'borderSize'  => 6,
    'borderColor' => 'E8879B',
    'cellMargin'  => 80,
    'alignment'   => Jc::CENTER
];
$phpWord->addTableStyle('SalesTable', $tableStyle);
$table = $section->addTable('SalesTable');

// Header Table
$table->addRow(500);
$table->addCell(600, ['bgColor' => 'FCE8EC'])->addText('No', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(2200, ['bgColor' => 'FCE8EC'])->addText('No. Pesanan', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(1600, ['bgColor' => 'FCE8EC'])->addText('Tanggal', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(2200, ['bgColor' => 'FCE8EC'])->addText('Pelanggan', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(1600, ['bgColor' => 'FCE8EC'])->addText('Metode Bayar', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(1500, ['bgColor' => 'FCE8EC'])->addText('Status', ['bold' => true], ['alignment' => Jc::CENTER]);
$table->addCell(1600, ['bgColor' => 'FCE8EC'])->addText('Total (Rp)', ['bold' => true], ['alignment' => Jc::RIGHT]);

$no = 1;
foreach ($transaksi as $tr) {
    $table->addRow();
    $table->addCell(600)->addText($no++, [], ['alignment' => Jc::CENTER]);
    $table->addCell(2200)->addText($tr['kode_pesanan'], ['bold' => true]);
    $table->addCell(1600)->addText(date('d/m/Y H:i', strtotime($tr['created_at'])), [], ['alignment' => Jc::CENTER]);
    $table->addCell(2200)->addText($tr['nama_lengkap']);
    $table->addCell(1600)->addText($tr['metode_pembayaran']);
    $table->addCell(1500)->addText($tr['status_pesanan'], [], ['alignment' => Jc::CENTER]);
    $table->addCell(1600)->addText(number_format($tr['total_bayar'], 0, ',', '.'), ['bold' => true], ['alignment' => Jc::RIGHT]);
}

// Total Row
$table->addRow();
$cellTotal = $table->addCell(8100, ['gridSpan' => 6, 'bgColor' => 'FDF2F4']);
$cellTotal->addText('TOTAL OMZET PERIODE INI:', ['bold' => true], ['alignment' => Jc::RIGHT]);
$cellVal = $table->addCell(1600, ['bgColor' => 'FDF2F4']);
$cellVal->addText('Rp ' . number_format($totalOmzet, 0, ',', '.'), ['bold' => true, 'color' => 'E8879B'], ['alignment' => Jc::RIGHT]);

$section->addTextBreak(2);
$section->addText('Dicetak secara otomatis pada: ' . date('d F Y, H:i') . ' WIB oleh Administrator Niken Store.', [
    'size' => 8,
    'italic' => true,
    'color' => '888888'
], ['alignment' => Jc::RIGHT]);

// Download .docx
$filename = 'laporan_penjualan_' . $tgl_mulai . '_sd_' . $tgl_selesai . '.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$objWriter = IOFactory::createWriter($phpWord, 'Word2007');
$objWriter->save('php://output');
exit;
