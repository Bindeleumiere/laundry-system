<?php
require_once '../config/database.php';

// Proteksi Halaman & Setup Layout
$page_title   = 'Dashboard';
$current_page = 'dashboard';

// ----------------------------------------------------
// QUERY STATISTIK DASHBOARD
// ----------------------------------------------------

// 1. Total Pelanggan
$stmtTotalCustomers = $pdo->query("SELECT COUNT(*) FROM customers");
$totalCustomers = $stmtTotalCustomers->fetchColumn();

// 2. Transaksi Hari Ini
$stmtTrxToday = $pdo->query("SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()");
$totalTrxToday = $stmtTrxToday->fetchColumn();

// 3. Laundry Sedang Diproses
$stmtInProcess = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status IN ('Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika')");
$totalInProcess = $stmtInProcess->fetchColumn();

// 4. Laundry Siap Diambil
$stmtReady = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'Siap Diambil'");
$totalReady = $stmtReady->fetchColumn();

// 5. Laundry Sudah Diambil
$stmtCompleted = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'Sudah Diambil'");
$totalCompleted = $stmtCompleted->fetchColumn();

// 6. Pendapatan Hari Ini
$stmtIncomeToday = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(payment_date) = CURDATE()");
$incomeToday = $stmtIncomeToday->fetchColumn();

// 7. Pendapatan Bulan Ini
$stmtIncomeMonth = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
$incomeMonth = $stmtIncomeMonth->fetchColumn();

// 8. Ambil 5 Transaksi Terbaru
$stmtLatestTrx = $pdo->query("
    SELECT t.*, c.name AS customer_name 
    FROM transactions t 
    JOIN customers c ON t.customer_id = c.id 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$latestTransactions = $stmtLatestTrx->fetchAll();

// Memuat Header, Sidebar, dan Topbar
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<!-- KONTEN DASHBOARD -->
<div class="row g-3 mb-4">
    
    <!-- Stat 1: Pendapatan Hari Ini -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-primary text-white h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-1">Pendapatan Hari Ini</h6>
                    <h4 class="mb-0 fw-bold">Rp <?= number_format($incomeToday, 0, ',', '.') ?></h4>
                </div>
                <div class="fs-1 text-white-50"><i class="bi bi-wallet2"></i></div>
            </div>
        </div>
    </div>

    <!-- Stat 2: Pendapatan Bulan Ini -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-success text-white h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-1">Pendapatan Bulan Ini</h6>
                    <h4 class="mb-0 fw-bold">Rp <?= number_format($incomeMonth, 0, ',', '.') ?></h4>
                </div>
                <div class="fs-1 text-white-50"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>

    <!-- Stat 3: Transaksi Hari Ini -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-info text-white h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-1">Transaksi Hari Ini</h6>
                    <h4 class="mb-0 fw-bold"><?= $totalTrxToday ?></h4>
                </div>
                <div class="fs-1 text-white-50"><i class="bi bi-receipt"></i></div>
            </div>
        </div>
    </div>

    <!-- Stat 4: Total Pelanggan -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-dark text-white h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-1">Total Pelanggan</h6>
                    <h4 class="mb-0 fw-bold"><?= $totalCustomers ?></h4>
                </div>
                <div class="fs-1 text-white-50"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>

</div>

<!-- RINGKASAN STATUS LAUNDRY -->
<div class="row g-3 mb-4">
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-warning border-4">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small">Sedang Diproses</span>
                    <h3 class="mb-0 text-warning fw-bold"><?= $totalInProcess ?></h3>
                </div>
                <div class="fs-2 text-warning"><i class="bi bi-gear-wide-connected"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-primary border-4">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small">Siap Diambil</span>
                    <h3 class="mb-0 text-primary fw-bold"><?= $totalReady ?></h3>
                </div>
                <div class="fs-2 text-primary"><i class="bi bi-box-seam"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-secondary border-4">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small">Sudah Diambil</span>
                    <h3 class="mb-0 text-secondary fw-bold"><?= $totalCompleted ?></h3>
                </div>
                <div class="fs-2 text-secondary"><i class="bi bi-check2-circle"></i></div>
            </div>
        </div>
    </div>

</div>

<!-- TABEL TRANSAKSI TERBARU -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold text-primary"><i class="bi bi-clock-history me-1"></i> Transaksi Terbaru</h6>
        <a href="<?= BASE_URL ?>/admin/transactions/index.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Invoice</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status Laundry</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($latestTransactions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada data transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($latestTransactions as $trx): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold"><?= htmlspecialchars($trx['invoice_number']) ?></span>
                                    <br><small class="text-muted">Antrian: <?= htmlspecialchars($trx['queue_number']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($trx['customer_name']) ?></td>
                                <td>Rp <?= number_format($trx['total_amount'], 0, ',', '.') ?></td>
                                <td>
                                    <?php if ($trx['payment_status'] == 'paid'): ?>
                                        <span class="badge bg-success">Lunas</span>
                                    <?php elseif ($trx['payment_status'] == 'partial'): ?>
                                        <span class="badge bg-warning text-dark">DP</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Belum Bayar</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = match($trx['status']) {
                                        'Diterima'     => 'bg-secondary',
                                        'Dicuci'       => 'bg-primary',
                                        'Dikeringkan'  => 'bg-info text-dark',
                                        'Disetrika'    => 'bg-warning text-dark',
                                        'Siap Diambil' => 'bg-success',
                                        'Sudah Diambil' => 'bg-dark',
                                        'Dibatalkan'   => 'bg-danger',
                                        default        => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($trx['status']) ?></span>
                                </td>
                                <td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Memuat Footer
require_once '../includes/footer.php';
?>