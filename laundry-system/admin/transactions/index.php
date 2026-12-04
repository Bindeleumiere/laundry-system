<?php
require_once '../../config/database.php';

$page_title   = 'Data Transaksi';
$current_page = 'transactions';

// Inisialisasi variabel filter
$search         = isset($_GET['search']) ? trim($_GET['search']) : '';
$status         = isset($_GET['status']) ? $_GET['status'] : '';
$payment_status = isset($_GET['payment_status']) ? $_GET['payment_status'] : '';
$start_date     = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date       = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Susun Query Dasar
$query = "SELECT t.*, c.name AS customer_name 
          FROM transactions t 
          JOIN customers c ON t.customer_id = c.id 
          WHERE 1=1";
$params = [];

// Terapkan Filter jika ada
if ($search !== '') {
    $query .= " AND (t.invoice_number LIKE :search OR c.name LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status !== '') {
    $query .= " AND t.status = :status";
    $params[':status'] = $status;
}
if ($payment_status !== '') {
    $query .= " AND t.payment_status = :payment_status";
    $params[':payment_status'] = $payment_status;
}
if ($start_date !== '' && $end_date !== '') {
    $query .= " AND DATE(t.created_at) >= :start_date AND DATE(t.created_at) <= :end_date";
    $params[':start_date'] = $start_date;
    $params[':end_date']   = $end_date;
}

$query .= " ORDER BY t.created_at DESC";

// Eksekusi Query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Flash message
$alert = '';
if (isset($_SESSION['flash_msg'])) {
    $type = $_SESSION['flash_type'] ?? 'info';
    $msg  = $_SESSION['flash_msg'];
    $alert = "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$msg}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
    unset($_SESSION['flash_msg']);
    unset($_SESSION['flash_type']);
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-cart-check me-2"></i>Kelola Transaksi</h4>
    <a href="create.php" class="btn btn-primary shadow-sm">
        <i class="bi bi-plus-circle"></i> Buat Transaksi
    </a>
</div>

<?= $alert ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        
        <!-- FORM FILTER -->
        <form action="" method="GET">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Cari (Invoice / Nama)</label>
                    <input type="text" class="form-control form-control-sm" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Ketik kata kunci...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Status Laundry</label>
                    <select class="form-select form-select-sm" name="status">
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
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Pembayaran</label>
                    <select class="form-select form-select-sm" name="payment_status">
                        <option value="">Semua</option>
                        <option value="paid" <?= $payment_status == 'paid' ? 'selected' : '' ?>>Lunas</option>
                        <option value="partial" <?= $payment_status == 'partial' ? 'selected' : '' ?>>DP / Sebagian</option>
                        <option value="unpaid" <?= $payment_status == 'unpaid' ? 'selected' : '' ?>>Belum Bayar</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Tanggal Mulai</label>
                    <input type="date" class="form-control form-control-sm" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Tanggal Akhir</label>
                    <input type="date" class="form-control form-control-sm" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-filter"></i> Filter</button>
                </div>
            </div>
            
            <?php if (!empty($_GET)): ?>
                <div class="mt-2 text-end">
                    <a href="index.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Reset Filter</a>
                </div>
            <?php endif; ?>
        </form>

    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">No. Invoice & Antrian</th>
                        <th>Pelanggan</th>
                        <th>Tanggal Masuk</th>
                        <th>Total Biaya</th>
                        <th>Pembayaran</th>
                        <th>Status Laundry</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Tidak ada data transaksi ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $row): ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bold text-primary"><?= htmlspecialchars($row['invoice_number']) ?></span>
                                    <br><small class="text-muted"><i class="bi bi-person-lines-fill"></i> Antrian: <strong><?= htmlspecialchars($row['queue_number']) ?></strong></small>
                                </td>
                                <td>
                                    <a href="../customers/detail.php?id=<?= $row['customer_id'] ?>" class="text-decoration-none text-dark fw-bold">
                                        <?= htmlspecialchars($row['customer_name']) ?>
                                    </a>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                <td class="fw-bold">Rp <?= number_format($row['total_amount'], 0, ',', '.') ?></td>
                                <td>
                                    <?php if ($row['payment_status'] == 'paid'): ?>
                                        <span class="badge bg-success">Lunas</span>
                                    <?php elseif ($row['payment_status'] == 'partial'): ?>
                                        <span class="badge bg-warning text-dark">DP (Rp <?= number_format($row['paid_amount'], 0, ',', '.') ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Belum Bayar</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = match($row['status']) {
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
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span>
                                </td>
                                <td class="text-center pe-3">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="detail.php?id=<?= $row['id'] ?>" class="btn btn-info text-white" title="Lihat Detail & Update Status"><i class="bi bi-eye"></i></a>
                                        <!-- Nantinya kita akan buat receipt.php untuk cetak e-nota -->
                                        <!-- <a href="receipt.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-secondary" title="Cetak Nota"><i class="bi bi-printer"></i></a> -->
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>