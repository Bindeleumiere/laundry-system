<?php
require_once '../../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID Transaksi tidak valid.");
}

// Ambil Data Transaksi, Pelanggan, dan Kasir
$stmtTrx = $pdo->prepare("
    SELECT t.*, c.name AS customer_name, c.phone, c.customer_code, u.full_name AS cashier_name 
    FROM transactions t 
    JOIN customers c ON t.customer_id = c.id 
    JOIN users u ON t.user_id = u.id
    WHERE t.id = :id LIMIT 1
");
$stmtTrx->execute([':id' => $id]);
$trx = $stmtTrx->fetch();

if (!$trx) {
    die("Data Transaksi tidak ditemukan.");
}

// Ambil Detail Layanan
$stmtDetails = $pdo->prepare("SELECT * FROM transaction_details WHERE transaction_id = :id");
$stmtDetails->execute([':id' => $id]);
$details = $stmtDetails->fetchAll();

// Konfigurasi Toko (Bisa disesuaikan atau diambil dari database jika ada tabel settings)
$store_name = "LAUNDRY APP PRO";
$store_address = "Jl. Bersih Wangi No. 123, Jakarta";
$store_phone = "0812-3456-7890";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota - <?= htmlspecialchars($trx['invoice_number']) ?></title>
    <style>
        /* CSS Khusus Cetak Struk Thermal */
        @page { margin: 0; }
        body {
            font-family: 'Courier New', Courier, monospace; /* Font monospaced bagus untuk struk */
            font-size: 12px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #f0f0f0;
        }
        .receipt-container {
            width: 80mm; /* Standar thermal printer 80mm */
            max-width: 100%;
            margin: 10px auto;
            padding: 15px;
            background-color: #fff;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        h2, h3, p { margin: 0; padding: 0; }
        
        .header { margin-bottom: 15px; border-bottom: 1px dashed #000; padding-bottom: 10px; }
        .header h2 { font-size: 18px; margin-bottom: 5px; }
        
        .info-table { width: 100%; margin-bottom: 10px; font-size: 12px; }
        .info-table td { padding: 2px 0; vertical-align: top; }
        
        .divider { border-bottom: 1px dashed #000; margin: 10px 0; }
        
        .item-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 12px; }
        .item-table th { border-bottom: 1px solid #000; padding-bottom: 5px; text-align: left; }
        .item-table td { padding: 5px 0; vertical-align: top; }
        
        .totals-table { width: 100%; font-size: 12px; margin-bottom: 15px; }
        .totals-table td { padding: 3px 0; }
        
        .footer { text-align: center; font-size: 10px; margin-top: 15px; border-top: 1px dashed #000; padding-top: 10px; }
        
        /* Hilangkan margin/shadow saat benar-benar dicetak */
        @media print {
            body { background-color: #fff; }
            .receipt-container { margin: 0; padding: 10px 5px; box-shadow: none; width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    
    <!-- Tombol kembali & cetak ulang (disembunyikan saat dicetak) -->
    <div class="no-print" style="margin-bottom: 15px; text-align: center;">
        <button onclick="window.print()" style="padding: 5px 10px; cursor: pointer;">Cetak</button>
        <button onclick="window.close()" style="padding: 5px 10px; cursor: pointer;">Tutup</button>
    </div>

    <!-- Header Toko -->
    <div class="header text-center">
        <h2><?= $store_name ?></h2>
        <p><?= $store_address ?></p>
        <p>WA: <?= $store_phone ?></p>
    </div>

    <!-- Info Transaksi -->
    <table class="info-table">
        <tr>
            <td width="30%">Invoice</td>
            <td width="5%">:</td>
            <td class="fw-bold"><?= htmlspecialchars($trx['invoice_number']) ?></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>:</td>
            <td><?= date('d/m/y H:i', strtotime($trx['created_at'])) ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td>:</td>
            <td><?= htmlspecialchars($trx['cashier_name']) ?></td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td>:</td>
            <td><?= htmlspecialchars($trx['customer_name']) ?></td>
        </tr>
        <tr>
            <td>Antrian</td>
            <td>:</td>
            <td class="fw-bold"><?= htmlspecialchars($trx['queue_number']) ?></td>
        </tr>
        <tr>
            <td>Estimasi</td>
            <td>:</td>
            <td><?= date('d/m/y H:i', strtotime($trx['estimated_completion'])) ?></td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Rincian Cucian -->
    <table class="item-table">
        <thead>
            <tr>
                <th width="40%">Item</th>
                <th width="20%" class="text-center">Qty</th>
                <th width="40%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['service_name']) ?></td>
                    <td class="text-center"><?= $d['qty'] ?></td>
                    <td class="text-right"><?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <!-- Total & Pembayaran -->
    <table class="totals-table">
        <tr>
            <td width="50%" class="text-right fw-bold">Total Tagihan :</td>
            <td width="50%" class="text-right fw-bold">Rp <?= number_format($trx['total_amount'], 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="text-right">Tunai/DP :</td>
            <td class="text-right">Rp <?= number_format($trx['paid_amount'], 0, ',', '.') ?></td>
        </tr>
        <?php if ($trx['payment_status'] == 'paid'): ?>
            <tr>
                <td class="text-right">Kembalian :</td>
                <td class="text-right">Rp <?= number_format($trx['change_amount'], 0, ',', '.') ?></td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="text-right">Sisa Kurang :</td>
                <td class="text-right">Rp <?= number_format(max(0, $trx['total_amount'] - $trx['paid_amount']), 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="text-center fw-bold" style="margin-top: 5px;">
        STATUS: 
        <?php 
            if($trx['payment_status'] == 'paid') echo 'LUNAS';
            elseif($trx['payment_status'] == 'partial') echo 'DP / BELUM LUNAS';
            else echo 'BELUM BAYAR';
        ?>
    </div>

    <!-- Footer / S & K -->
    <div class="footer">
        <p><strong>Terima Kasih atas kepercayaan Anda!</strong></p>
        <p style="margin-top: 5px;">* Pakaian luntur di luar sepengetahuan kami bukan tanggung jawab laundry.</p>
        <p>* Barang yang tidak diambil lebih dari 30 hari di luar tanggung jawab kami.</p>
    </div>

</div>

<script>
    // Otomatis membuka jendela cetak saat halaman dimuat
    window.onload = function() {
        window.print();
    }
</script>
</body>
</html>