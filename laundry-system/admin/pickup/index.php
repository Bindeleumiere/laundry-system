<?php
require_once '../../config/database.php';

$page_title   = 'Pengambilan Laundry';
$current_page = 'pickup';

// Proses Update Status Menjadi "Sudah Diambil"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pickup_id'])) {
    $trx_id = $_POST['pickup_id'];

    try {
        // Cek dulu apakah sudah lunas
        $stmtCheck = $pdo->prepare("SELECT payment_status, invoice_number FROM transactions WHERE id = :id");
        $stmtCheck->execute([':id' => $trx_id]);
        $trx = $stmtCheck->fetch();

        if ($trx['payment_status'] !== 'paid') {
            throw new Exception("Transaksi {$trx['invoice_number']} belum lunas! Silakan lunasi terlebih dahulu di menu Detail Transaksi.");
        }

        $pdo->beginTransaction();

        // Update status di tabel transaksi
        $stmtUpdate = $pdo->prepare("UPDATE transactions SET status = 'Sudah Diambil' WHERE id = :id");
        $stmtUpdate->execute([':id' => $trx_id]);

        // Catat ke tabel history
        $stmtHist = $pdo->prepare("INSERT INTO transaction_status_history (transaction_id, status, user_id, notes) VALUES (:trx_id, 'Sudah Diambil', :user_id, 'Pakaian telah diambil oleh pelanggan')");
        $stmtHist->execute([
            ':trx_id'  => $trx_id,
            ':user_id' => $_SESSION['user_id']
        ]);

        $pdo->commit();
        $_SESSION['flash_msg']  = "Laundry dengan invoice {$trx['invoice_number']} berhasil diserahkan ke pelanggan!";
        $_SESSION['flash_type'] = 'success';
        
        header("Location: index.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash_msg']  = 'Gagal memproses: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'danger';
    }
}

// Ambil data transaksi yang berstatus "Siap Diambil"
$search = $_GET['search'] ?? '';
$query = "SELECT t.*, c.name AS customer_name, c.phone 
          FROM transactions t 
          JOIN customers c ON t.customer_id = c.id 
          WHERE t.status = 'Siap Diambil'";
$params = [];

if ($search !== '') {
    $query .= " AND (t.invoice_number LIKE :search OR c.name LIKE :search OR t.queue_number LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY t.created_at ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$ready_transactions = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-box-seam me-2"></i>Pengambilan Laundry</h4>
</div>

<?php if (isset($_SESSION['flash_msg'])): ?>
    <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show" role="alert">
        <?= $_SESSION['flash_msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="" method="GET">
            <div class="row align-items-center">
                <div class="col-md-8 mb-2 mb-md-0">
                    <p class="text-muted mb-0">Fitur ini hanya menampilkan pesanan dengan status <strong>"Siap Diambil"</strong>.</p>
                </div>
                <div class="col-md-4">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari No Invoice / Nama...">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <?php if (empty($ready_transactions)): ?>
        <div class="col-12">
            <div class="alert alert-light text-center py-5 border">
                <i class="bi bi-emoji-smile fs-1 text-muted d-block mb-3"></i>
                <h5 class="text-muted">Tidak ada cucian yang siap diambil saat ini.</h5>
                <?php if ($search !== ''): ?>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary mt-2">Tampilkan Semua</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($ready_transactions as $row): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 <?= $row['payment_status'] !== 'paid' ? 'border-start border-danger border-4' : 'border-start border-success border-4' ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($row['invoice_number']) ?></h6>
                                <small class="text-muted">Antrian: <?= htmlspecialchars($row['queue_number']) ?></small>
                            </div>
                            <?php if ($row['payment_status'] == 'paid'): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Lunas</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Belum Lunas</span>
                            <?php endif; ?>
                        </div>
                        
                        <hr class="my-2">
                        
                        <div class="mb-3">
                            <h5 class="mb-1 text-primary"><?= htmlspecialchars($row['customer_name']) ?></h5>
                            <small class="text-muted"><i class="bi bi-telephone"></i> <?= htmlspecialchars($row['phone']) ?></small>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3 text-sm">
                            <span>Sisa Tagihan:</span>
                            <strong class="<?= $row['payment_status'] !== 'paid' ? 'text-danger' : 'text-success' ?>">
                                Rp <?= number_format(max(0, $row['total_amount'] - $row['paid_amount']), 0, ',', '.') ?>
                            </strong>
                        </div>
                        
                        <?php if ($row['payment_status'] == 'paid'): ?>
                            <!-- Jika sudah lunas, tampilkan tombol proses pengambilan -->
                            <form action="" method="POST" onsubmit="return confirm('Pastikan pakaian sudah diserahkan ke pelanggan. Lanjutkan?');">
                                <input type="hidden" name="pickup_id" value="<?= $row['id'] ?>">
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-box-arrow-right"></i> Proses Pengambilan
                                </button>
                            </form>
                        <?php else: ?>
                            <!-- Jika belum lunas, arahkan ke halaman detail untuk pelunasan -->
                            <a href="../transactions/detail.php?id=<?= $row['id'] ?>" class="btn btn-danger w-100">
                                <i class="bi bi-cash-coin"></i> Lunasi Dulu
                            </a>
                        <?php endif; ?>
                        
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
require_once '../../includes/footer.php';
?>