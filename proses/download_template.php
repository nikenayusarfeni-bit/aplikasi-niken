<?php
/**
 * Unduh Template File Excel untuk Import Produk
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

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Template Import Produk');

// Headers
$headers = [
    'A1' => 'nama_produk',
    'B1' => 'nama_kategori',
    'C1' => 'harga',
    'D1' => 'stok',
    'E1' => 'deskripsi',
    'F1' => 'is_best_seller'
];

foreach ($headers as $cell => $val) {
    $sheet->setCellValue($cell, $val);
}

// Styling Header (Pink Pastel Niken Store: #FCE8EC)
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
$sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(28);

// Sample Rows
$sampleData = [
    [
        'Blouse Satin Silk Pastel Pink',
        'Fashion Wanita',
        175000,
        20,
        'Blouse bahan satin silk premium yang halus, berkilau elegan, dan adem dipakai seharian.',
        1
    ],
    [
        'Glow Daily UV Protection Serum SPF 50',
        'Skincare & Beauty',
        135000,
        35,
        'Tabir surya ringan bertekstur gel yang melindungi kulit dari sinar UV sekaligus mencerahkan.',
        0
    ],
    [
        'Pastel Quilted Sling Bag Cream',
        'Tas & Dompet',
        195000,
        15,
        'Tas selempang dengan aksen jahitan quilted manis dan tali rantai emas mewah.',
        1
    ]
];

$row = 2;
foreach ($sampleData as $item) {
    $sheet->setCellValue('A' . $row, $item[0]);
    $sheet->setCellValue('B' . $row, $item[1]);
    $sheet->setCellValue('C' . $row, $item[2]);
    $sheet->setCellValue('D' . $row, $item[3]);
    $sheet->setCellValue('E' . $row, $item[4]);
    $sheet->setCellValue('F' . $row, $item[5]);

    $sheet->getStyle('A' . $row . ':F' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFEFE8EB');
    $sheet->getStyle('C' . $row)->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $row++;
}

foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'template_import_produk_niken_store.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
