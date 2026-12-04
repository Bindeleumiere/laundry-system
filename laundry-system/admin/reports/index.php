<?php
require_once '../../config/database.php';

$page_title   = 'Laporan Pendapatan';
$current_page = 'reports';

// Set default filter: Bulan Ini
$default_start = date('Y-m-01');
$default_end   = date('Y-m-t');

$start_date = $_GET['start_date'] ?? $default_start;
$end_date   = $_GET['end_date'] ?? $default_end;
$status     = $_GET['status'] ?? '';

// Build Query
$query = "SELECT t.*, c.name AS customer_name 
          FROM transactions t 
          JOIN customers c ON t.customer_id = c.id 
          WHERE DATE(t.created_at) >= :start_date AND DATE(t.created_at) <= :end_date";
$params = [
    ':start_date' => $start_date,
    ':end_date'   => $end_date
];

if ($status !== '') {
    $query .= " AND t.status = :status";
    $params[':status'] = $status;
}

$query .= " ORDER BY t.created_at ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Hitung Ringkasan
$total_trx = count($transactions);
$total_gross = 0; // Total nilai transaksi keseluruhan
$total_paid = 0;  // Uang yang sudah masuk (Lunas + DP)
$total_unpaid = 0; // Sisa yang belum dibayar (Piutang)

foreach ($transactions as $row) {
    // Hanya hitung jika tidak dibatalkan
    if ($row['status'] !== 'Dibatalkan') {
        $total_gross += $row['total_amount'];
        $total_paid  += $row['paid_amount'];
        
        $sisa = $row['total_amount'] - $row['paid_amount'];
        if ($sisa > 0) {
            $total_unpaid += $sisa;
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
    <h4 class="mb-0 text-secondary"><i class="bi bi-bar-chart me-2"></i>Laporan Keuangan</h4>
    <button onclick="window.print()" class="btn btn-primary shadow-sm">
        <i class="bi bi-printer"></i> Cetak Laporan
    </button>
</div>

<!-- FILTER FORM (Sembunyikan saat dicetak) -->
<div class="card border-0 shadow-sm mb-4 d-print-none">
    <div class="card-body">
        <form action="" method="GET">
            <div class="row align-items-end g-3">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Mulai Tanggal</label>
                    <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Status Laundry</label>
                    <select class="form-select" name="status">
                        <option value="">Semua Status</option>
                        <?php
                        $statuses = ['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Siap Diambil', 'Sudah Diambil', 'Dibatalkan'];
                        foreach ($statuses as $st) {
                            $selected = ($status === $st) ? 'selected' : '';
                            echo "<option value=\"$st\" $selected>$st</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-search me-1"></i> Tampilkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- HEADER LAPORAN (Khusus Cetak) -->
<div class="d-none d-print-block text-center mb-4">
    <h2>LAPORAN TRANSAKSI LAUNDRY</h2>
    <p>Periode: <?= date('d M Y', strtotime($start_date)) ?> s/d <?= date('d M Y', strtotime($end_date)) ?></p>
    <hr>
</div>

<!-- KARTU RINGKASAN -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <small class="text-white-50">Total Transaksi</small>
                <h3 class="mb-0 fw-bold"><?= $total_trx ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-info text-white">
            <div class="card-body">
                <small class="text-white-50">Omset / Nilai Transaksi</small>
                <h3 class="mb-0 fw-bold">Rp <?= number_format($total_gross, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body">
                <small class="text-white-50">Pemasukan Diterima</small>
                <h3 class="mb-0 fw-bold">Rp <?= number_format($total_paid, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-danger text-white">
            <div class="card-body">
                <small class="text-white-50">Piutang (Belum Dibayar)</small>
                <h3 class="mb-0 fw-bold">Rp <?= number_format($total_unpaid, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- TABEL RINCIAN -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%">No</th>
                        <th width="15%">Tanggal</th>
                        <th width="15%">No. Invoice</th>
                        <th width="20%">Pelanggan</th>
                        <th width="15%">Total</th>
                        <th width="15%">Dibayar</th>
                        <th width="15%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Tidak ada transaksi pada periode ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($transactions as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['invoice_number']) ?></td>
                                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                                <td class="text-end">Rp <?= number_format($row['total_amount'], 0, ',', '.') ?></td>
                                <td class="text-end text-success">Rp <?= number_format($row['paid_amount'], 0, ',', '.') ?></td>
                                <td>
                                    <?php if ($row['status'] === 'Dibatalkan'): ?>
                                        <span class="badge bg-danger">Dibatalkan</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($row['status']) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    /* CSS Khusus Print Laporan */
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        body { background-color: #fff; }
        .shadow-sm { box-shadow: none !important; }
        .card { border: 1px solid #ddd !important; }
        .badge { color: #000 !important; background: transparent !important; border: 1px solid #000; }
        .bg-primary, .bg-info, .bg-success, .bg-danger { background-color: #fff !important; color: #000 !important; }
        .text-white, .text-white-50 { color: #000 !important; }
    }
</style>

<?php
require_once '../../includes/footer.php';
?>