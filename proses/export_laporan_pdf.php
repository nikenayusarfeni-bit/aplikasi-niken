<?php
/**
 * Export Laporan Penjualan ke PDF menggunakan Dompdf
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

require_admin();

use Dompdf\Dompdf;
use Dompdf\Options;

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

// Buat HTML Laporan untuk Dompdf
ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Niken Store</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #2D3142;
            font-size: 11px;
            margin: 0;
            padding: 20px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #E8879B;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 22px;
            font-weight: bold;
            color: #2D3142;
            margin: 0;
        }
        .brand-title span {
            color: #E8879B;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            color: #E8879B;
            text-transform: uppercase;
            margin-top: 5px;
        }
        .report-meta {
            color: #777777;
            font-size: 10px;
        }
        .summary-box {
            background-color: #FFF0F3;
            border: 1px solid #F7D6DE;
            border-radius: 6px;
            padding: 10px 15px;
            margin-bottom: 20px;
            width: 100%;
        }
        .summary-box td {
            font-size: 11px;
        }
        .summary-box .val {
            font-weight: bold;
            color: #E8879B;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        table.data-table th {
            background-color: #FCE8EC;
            color: #2D3142;
            font-weight: bold;
            border: 1px solid #E8879B;
            padding: 8px 6px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        table.data-table td {
            border: 1px solid #EFE8EB;
            padding: 7px 6px;
            font-size: 10px;
        }
        table.data-table tr:nth-child(even) {
            background-color: #FCFBFB;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer-note {
            text-align: right;
            font-size: 9px;
            color: #888888;
            margin-top: 30px;
            border-top: 1px dashed #DDDDDD;
            padding-top: 10px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background: #EFEFEF;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <h1 class="brand-title">Niken <span>Store</span></h1>
                <div class="report-title">Laporan Rekapitulasi Penjualan</div>
                <div class="report-meta">Periode: <?= date('d F Y', strtotime($tgl_mulai)) ?> s/d <?= date('d F Y', strtotime($tgl_selesai)) ?></div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: bottom;" class="report-meta">
                Tanggal Cetak: <?= date('d/m/Y, H:i') ?> WIB<br>
                Dicetak Oleh: <?= e(get_logged_user()['nama']) ?> (Admin)
            </td>
        </tr>
    </table>

    <table class="summary-box">
        <tr>
            <td style="width: 50%;">
                Total Transaksi: <strong><?= $totalPesanan ?> Pesanan</strong>
            </td>
            <td style="width: 50%; text-align: right;">
                Total Omzet: <span class="val" style="font-size: 14px;"><?= format_rupiah($totalOmzet) ?></span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;" class="text-center">No</th>
                <th style="width: 120px;">No. Pesanan</th>
                <th style="width: 95px;" class="text-center">Tanggal</th>
                <th>Nama Pelanggan</th>
                <th style="width: 95px;">Pembayaran</th>
                <th style="width: 75px;" class="text-center">Status</th>
                <th style="width: 85px;" class="text-right">Total (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transaksi)): ?>
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #888;">Tidak ada data transaksi pada rentang tanggal ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($transaksi as $tr): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><strong><?= e($tr['kode_pesanan']) ?></strong></td>
                        <td class="text-center"><?= date('d/m/Y H:i', strtotime($tr['created_at'])) ?></td>
                        <td><?= e($tr['nama_lengkap']) ?></td>
                        <td><?= e($tr['metode_pembayaran']) ?></td>
                        <td class="text-center"><span class="badge"><?= e($tr['status_pesanan']) ?></span></td>
                        <td class="text-right fw-bold"><?= number_format($tr['total_bayar'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr style="background-color: #FDF2F4; font-weight: bold;">
                <td colspan="6" class="text-right" style="border: 1px solid #E8879B;">TOTAL KESELURUHAN:</td>
                <td class="text-right" style="border: 1px solid #E8879B; color: #D76E84; font-size: 11px;">
                    Rp <?= number_format($totalOmzet, 0, ',', '.') ?>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-note">
        Dokumen ini diterbitkan secara otomatis oleh Sistem Toko Online Niken Store &bull; <?= date('Y') ?>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'laporan_penjualan_' . $tgl_mulai . '_sd_' . $tgl_selesai . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;
