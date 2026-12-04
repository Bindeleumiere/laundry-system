<?php
require_once '../../config/database.php';

$page_title   = 'Detail Pelanggan';
$current_page = 'customers';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// Mengambil profil pelanggan
$stmtCustomer = $pdo->prepare("SELECT * FROM customers WHERE id = :id LIMIT 1");
$stmtCustomer->execute([':id' => $id]);
$customer = $stmtCustomer->fetch();

if (!$customer) {
    $_SESSION['flash_msg']  = 'Data pelanggan tidak ditemukan!';
    $_SESSION['flash_type'] = 'danger';
    header("Location: index.php");
    exit();
}

// Mengambil riwayat transaksi pelanggan
$stmtTrx = $pdo->prepare("SELECT * FROM transactions WHERE customer_id = :id ORDER BY created_at DESC");
$stmtTrx->execute([':id' => $id]);
$transactions = $stmtTrx->fetchAll();

// Menghitung statistik sederhana pelanggan ini
$totalTrx = count($transactions);
$totalSpent = 0;
foreach ($transactions as $trx) {
    if ($trx['payment_status'] == 'paid') {
        $totalSpent += $trx['total_amount'];
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-person-badge me-2"></i>Detail Pelanggan</h4>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="row g-4">
    <!-- Profil Pelanggan -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-primary">Informasi Profil</h6>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="display-1 text-secondary mb-2">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($customer['name']) ?></h5>
                    <span class="badge bg-secondary mt-2"><?= htmlspecialchars($customer['customer_code']) ?></span>
                </div>
                
                <hr>
                
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <small class="text-muted d-block"><i class="bi bi-telephone me-1"></i> Nomor HP / WhatsApp</small>
                        <strong>
                            <a href="https://wa.me/<?= preg_replace('/^0/', '62', $customer['phone']) ?>" target="_blank" class="text-decoration-none text-success">
                                <?= htmlspecialchars($customer['phone']) ?>
                            </a>
                        </strong>
                    </li>
                    <li class="mb-3">
                        <small class="text-muted d-block"><i class="bi bi-geo-alt me-1"></i> Alamat Lengkap</small>
                        <strong><?= htmlspecialchars($customer['address'] ?: 'Tidak ada data') ?></strong>
                    </li>
                    <li class="mb-3">
                        <small class="text-muted d-block"><i class="bi bi-calendar-check me-1"></i> Terdaftar Sejak</small>
                        <strong><?= date('d M Y H:i', strtotime($customer['created_at'])) ?></strong>
                    </li>
                    <li>
                        <small class="text-muted d-block"><i class="bi bi-cash-coin me-1"></i> Total Belanja (Lunas)</small>
                        <strong class="text-primary">Rp <?= number_format($totalSpent, 0, ',', '.') ?></strong>
                    </li>
                </ul>
            </div>
            <div class="card-footer bg-white text-center py-3">
                <a href="edit.php?id=<?= $customer['id'] ?>" class="btn btn-warning w-100"><i class="bi bi-pencil me-1"></i> Edit Profil</a>
            </div>
        </div>
    </div>

    <!-- Riwayat Transaksi -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-primary">Riwayat Transaksi (<?= $totalTrx ?>)</h6>
                <a href="<?= BASE_URL ?>/admin/transactions/create.php?customer_id=<?= $customer['id'] ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Buat Transaksi
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Invoice</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status Pembayaran</th>
                                <th>Status Laundry</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat transaksi.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $trx): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/admin/transactions/detail.php?id=<?= $trx['id'] ?>" class="fw-bold text-decoration-none">
                                                <?= htmlspecialchars($trx['invoice_number']) ?>
                                            </a>
                                            <br><small class="text-muted">Antrian: <?= htmlspecialchars($trx['queue_number']) ?></small>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($trx['created_at'])) ?></td>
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
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>