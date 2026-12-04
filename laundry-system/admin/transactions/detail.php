<?php
require_once '../../config/database.php';

$page_title   = 'Detail Transaksi';
$current_page = 'transactions';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// 1. Proses Update Status Laundry (Jika ada form submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $notes      = trim($_POST['notes'] ?? '');

    try {
        $pdo->beginTransaction();

        // Update status di tabel transaksi
        $stmtUpdate = $pdo->prepare("UPDATE transactions SET status = :status WHERE id = :id");
        $stmtUpdate->execute([':status' => $new_status, ':id' => $id]);

        // Catat ke tabel history
        $stmtHist = $pdo->prepare("INSERT INTO transaction_status_history (transaction_id, status, user_id, notes) VALUES (:trx_id, :status, :user_id, :notes)");
        $stmtHist->execute([
            ':trx_id'  => $id,
            ':status'  => $new_status,
            ':user_id' => $_SESSION['user_id'],
            ':notes'   => $notes
        ]);

        $pdo->commit();
        $_SESSION['flash_msg']  = 'Status laundry berhasil diperbarui!';
        $_SESSION['flash_type'] = 'success';
        
        // Refresh halaman agar data terbaru termuat
        header("Location: detail.php?id=" . $id);
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash_msg']  = 'Gagal memperbarui status: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'danger';
    }
}

// 2. Mengambil Data Transaksi & Pelanggan
$stmtTrx = $pdo->prepare("
    SELECT t.*, c.name AS customer_name, c.phone, c.address, c.customer_code, u.full_name AS cashier_name 
    FROM transactions t 
    JOIN customers c ON t.customer_id = c.id 
    JOIN users u ON t.user_id = u.id
    WHERE t.id = :id LIMIT 1
");
$stmtTrx->execute([':id' => $id]);
$trx = $stmtTrx->fetch();

if (!$trx) {
    $_SESSION['flash_msg'] = 'Transaksi tidak ditemukan!';
    $_SESSION['flash_type'] = 'danger';
    header("Location: index.php");
    exit();
}

// 3. Mengambil Detail Item Cucian
$stmtDetails = $pdo->prepare("SELECT * FROM transaction_details WHERE transaction_id = :id");
$stmtDetails->execute([':id' => $id]);
$details = $stmtDetails->fetchAll();

// 4. Mengambil Riwayat Status (Timeline)
$stmtHistory = $pdo->prepare("
    SELECT h.*, u.full_name 
    FROM transaction_status_history h 
    JOIN users u ON h.user_id = u.id 
    WHERE h.transaction_id = :id 
    ORDER BY h.created_at DESC
");
$stmtHistory->execute([':id' => $id]);
$history = $stmtHistory->fetchAll();

// 5. Mengambil Riwayat Pembayaran
$stmtPayments = $pdo->prepare("SELECT * FROM payments WHERE transaction_id = :id ORDER BY payment_date ASC");
$stmtPayments->execute([':id' => $id]);
$payments = $stmtPayments->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';

// Format No HP untuk link WA
$wa_number = preg_replace('/^0/', '62', $trx['phone']);
$wa_text = urlencode("Halo Kak " . $trx['customer_name'] . ", kami dari LaundryApp. Menginformasikan bahwa pesanan laundry dengan No. Invoice *" . $trx['invoice_number'] . "* saat ini berstatus: *" . $trx['status'] . "*. Terima kasih!");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 text-secondary"><i class="bi bi-file-earmark-text me-2"></i>Detail Transaksi</h4>
        <small class="text-muted">Invoice: <strong><?= htmlspecialchars($trx['invoice_number']) ?></strong></small>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
        <a href="https://wa.me/<?= $wa_number ?>?text=<?= $wa_text ?>" target="_blank" class="btn btn-success"><i class="bi bi-whatsapp"></i> Chat Pelanggan</a>
        <!-- Fitur cetak nota disiapkan untuk langkah selanjutnya -->
        <a href="receipt.php?id=<?= $trx['id'] ?>" target="_blank" class="btn btn-primary"><i class="bi bi-printer"></i> Cetak Nota</a>
    </div>
</div>

<?php if (isset($_SESSION['flash_msg'])): ?>
    <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show" role="alert">
        <?= $_SESSION['flash_msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<div class="row g-4">
    <!-- KOLOM KIRI: Informasi Utama -->
    <div class="col-lg-8">
        
        <!-- Info Pelanggan & Pesanan -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="row mb-4">
                    <div class="col-sm-6">
                        <h6 class="text-muted mb-2">Informasi Pelanggan:</h6>
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($trx['customer_name']) ?> <span class="badge bg-light text-dark border"><?= htmlspecialchars($trx['customer_code']) ?></span></h5>
                        <div><i class="bi bi-telephone text-muted me-1"></i> <?= htmlspecialchars($trx['phone']) ?></div>
                        <div><i class="bi bi-geo-alt text-muted me-1"></i> <?= htmlspecialchars($trx['address'] ?: '-') ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                        <h6 class="text-muted mb-2">Data Pesanan:</h6>
                        <div><strong>Tgl Masuk:</strong> <?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></div>
                        <div><strong>Estimasi Selesai:</strong> <?= date('d/m/Y H:i', strtotime($trx['estimated_completion'])) ?></div>
                        <div><strong>Kasir:</strong> <?= htmlspecialchars($trx['cashier_name']) ?></div>
                        <div>
                            <strong>Status Pembayaran:</strong>
                            <?php if ($trx['payment_status'] == 'paid'): ?>
                                <span class="badge bg-success">Lunas</span>
                            <?php elseif ($trx['payment_status'] == 'partial'): ?>
                                <span class="badge bg-warning text-dark">DP</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Belum Bayar</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tabel Rincian -->
                <div class="table-responsive mb-4">
                    <table class="table table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Layanan</th>
                                <th class="text-center">Harga</th>
                                <th class="text-center">Qty/Berat</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['service_name']) ?></td>
                                    <td class="text-center">Rp <?= number_format($d['price'], 0, ',', '.') ?></td>
                                    <td class="text-center"><?= $d['qty'] ?></td>
                                    <td class="text-end fw-bold">Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total Tagihan:</th>
                                <th class="text-end fs-5 text-primary">Rp <?= number_format($trx['total_amount'], 0, ',', '.') ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end text-muted">Telah Dibayar:</th>
                                <th class="text-end text-muted">Rp <?= number_format($trx['paid_amount'], 0, ',', '.') ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end text-muted">Sisa Tagihan / Kurang:</th>
                                <th class="text-end text-danger">Rp <?= number_format(max(0, $trx['total_amount'] - $trx['paid_amount']), 0, ',', '.') ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if ($trx['notes']): ?>
                    <div class="alert alert-warning border-0 mb-0">
                        <i class="bi bi-info-circle me-1"></i> <strong>Catatan:</strong> <?= htmlspecialchars($trx['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jika belum lunas, berikan opsi pelunasan (Bisa dikembangkan ke file payment.php) -->
        <?php if ($trx['payment_status'] != 'paid'): ?>
            <div class="alert alert-info shadow-sm d-flex justify-content-between align-items-center">
                <div>
                    <strong>Transaksi belum lunas!</strong> Sisa tagihan: Rp <?= number_format($trx['total_amount'] - $trx['paid_amount'], 0, ',', '.') ?>
                </div>
                <!-- Mengarah ke modul pembayaran (opsional jika dikembangkan) -->
                <!-- <a href="payment.php?id=<?= $trx['id'] ?>" class="btn btn-sm btn-primary">Proses Pelunasan</a> -->
                <button class="btn btn-sm btn-primary" onclick="alert('Modul pelunasan akan diimplementasikan pada tahap selanjutnya!');">Proses Pelunasan</button>
            </div>
        <?php endif; ?>

    </div>

    <!-- KOLOM KANAN: Update Status & Timeline -->
    <div class="col-lg-4">
        
        <!-- Form Update Status -->
        <div class="card border-0 shadow-sm mb-4 border-top border-primary border-3">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-primary">Update Status Laundry</h6>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Status Saat Ini</label>
                        <select class="form-select fw-bold" name="status" required>
                            <?php
                            $statuses = ['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Siap Diambil', 'Sudah Diambil', 'Dibatalkan'];
                            foreach ($statuses as $st) {
                                $selected = ($trx['status'] === $st) ? 'selected' : '';
                                echo "<option value=\"$st\" $selected>$st</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Tambahan (Opsional)</label>
                        <textarea class="form-control form-control-sm" name="notes" rows="2" placeholder="Contoh: Ada noda membandel"></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="update_status" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Perbarui Status</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Timeline Riwayat -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-secondary"><i class="bi bi-clock-history me-1"></i> Riwayat Transaksi</h6>
            </div>
            <div class="card-body p-4">
                <div class="timeline position-relative ps-4 border-start border-2 border-secondary">
                    <?php foreach ($history as $h): ?>
                        <div class="position-relative mb-4">
                            <!-- Dot Timeline -->
                            <span class="position-absolute bg-primary rounded-circle" style="width: 12px; height: 12px; left: -1.8rem; top: 5px;"></span>
                            
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($h['status']) ?></h6>
                            <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y, H:i', strtotime($h['created_at'])) ?></div>
                            <div class="small">Oleh: <strong><?= htmlspecialchars($h['full_name']) ?></strong></div>
                            <?php if ($h['notes']): ?>
                                <div class="small bg-light p-2 mt-2 rounded border border-light">
                                    <em>"<?= htmlspecialchars($h['notes']) ?>"</em>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>