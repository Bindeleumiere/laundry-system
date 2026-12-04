<?php
require_once 'config/database.php';

$invoice = trim($_GET['invoice'] ?? '');
$trx = null;
$history = [];

if (!empty($invoice)) {
    // Cari transaksi berdasarkan Nomor Invoice
    $stmt = $pdo->prepare("
        SELECT t.*, c.name AS customer_name 
        FROM transactions t 
        JOIN customers c ON t.customer_id = c.id 
        WHERE t.invoice_number = :invoice LIMIT 1
    ");
    $stmt->execute([':invoice' => $invoice]);
    $trx = $stmt->fetch();

    if ($trx) {
        // Jika ketemu, ambil riwayat statusnya
        $stmtHist = $pdo->prepare("
            SELECT h.*, u.full_name 
            FROM transaction_status_history h 
            JOIN users u ON h.user_id = u.id 
            WHERE h.transaction_id = :id 
            ORDER BY h.created_at DESC
        ");
        $stmtHist->execute([':id' => $trx['id']]);
        $history = $stmtHist->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Laundry | LaundryApp</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .hero { background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); color: white; padding: 4rem 0; border-bottom-left-radius: 50px; border-bottom-right-radius: 50px; }
        .tracking-card { margin-top: -50px; border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .timeline { border-left: 2px solid #dee2e6; padding-left: 1.5rem; }
        .timeline-item { position: relative; margin-bottom: 1.5rem; }
        .timeline-item::before {
            content: ''; position: absolute; left: -1.9rem; top: 0.3rem;
            width: 14px; height: 14px; background: #0d6efd; border-radius: 50%;
            border: 3px solid #fff; box-shadow: 0 0 0 2px #0d6efd;
        }
    </style>
</head>
<body>

    <!-- Hero Section -->
    <div class="hero text-center mb-5">
        <div class="container">
            <h1 class="display-5 fw-bold mb-3"><i class="bi bi-droplet-half"></i> LaundryApp</h1>
            <p class="lead mb-0">Pantau cucian Anda dengan mudah dari rumah.</p>
        </div>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <!-- Card Pencarian -->
                <div class="card tracking-card mb-5">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="text-center fw-bold mb-4">Lacak Status Cucian</h4>
                        <form action="index.php" method="GET">
                            <div class="input-group input-group-lg mb-3">
                                <span class="input-group-text bg-white text-primary border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="invoice" class="form-control border-start-0 ps-0" placeholder="Masukkan No. Invoice (Contoh: INV-...)" value="<?= htmlspecialchars($invoice) ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold rounded-pill">Cek Sekarang</button>
                        </form>
                    </div>
                </div>

                <!-- Hasil Pencarian -->
                <?php if (!empty($invoice)): ?>
                    <?php if (!$trx): ?>
                        <div class="alert alert-danger text-center shadow-sm border-0 rounded-4">
                            <i class="bi bi-exclamation-triangle fs-1 d-block mb-2"></i>
                            Maaf, invoice <strong><?= htmlspecialchars($invoice) ?></strong> tidak ditemukan. Pastikan nomor yang dimasukkan benar.
                        </div>
                    <?php else: ?>
                        <div class="card border-0 shadow-sm rounded-4 mb-5">
                            <div class="card-header bg-white border-bottom p-4 rounded-top-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="fw-bold mb-0 text-primary"><?= htmlspecialchars($trx['invoice_number']) ?></h5>
                                        <small class="text-muted">A.n <?= htmlspecialchars($trx['customer_name']) ?></small>
                                    </div>
                                    <span class="badge bg-<?= $trx['status'] === 'Sudah Diambil' ? 'success' : 'primary' ?> fs-6 rounded-pill">
                                        <?= htmlspecialchars($trx['status']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="row text-center mb-4 g-2">
                                    <div class="col-6">
                                        <div class="p-3 bg-light rounded-3">
                                            <small class="text-muted d-block">Estimasi Selesai</small>
                                            <strong class="text-dark"><?= date('d M Y, H:i', strtotime($trx['estimated_completion'])) ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 bg-light rounded-3">
                                            <small class="text-muted d-block">Status Pembayaran</small>
                                            <strong class="<?= $trx['payment_status'] === 'paid' ? 'text-success' : 'text-danger' ?>">
                                                <?= $trx['payment_status'] === 'paid' ? 'LUNAS' : 'BELUM LUNAS' ?>
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i>Riwayat Perjalanan Cucian:</h6>
                                <div class="timeline mt-3">
                                    <?php foreach ($history as $h): ?>
                                        <div class="timeline-item">
                                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($h['status']) ?></h6>
                                            <small class="text-muted"><i class="bi bi-calendar-event me-1"></i> <?= date('d M Y - H:i', strtotime($h['created_at'])) ?></small>
                                            <?php if ($h['notes']): ?>
                                                <p class="text-muted small mt-1 mb-0 fst-italic">"<?= htmlspecialchars($h['notes']) ?>"</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- Tombol Login Admin -->
    <div class="position-fixed bottom-0 end-0 p-3">
        <a href="login.php" class="btn btn-outline-secondary btn-sm bg-white rounded-pill shadow-sm">
            <i class="bi bi-shield-lock"></i> Login Karyawan
        </a>
    </div>

</body>
</html>