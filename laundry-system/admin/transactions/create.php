<?php
require_once '../../config/database.php';

$page_title   = 'Buat Transaksi Baru';
$current_page = 'transactions';

// Ambil data pelanggan (opsional pre-select jika dari halaman detail pelanggan)
$selected_customer_id = $_GET['customer_id'] ?? '';
$stmtCust = $pdo->query("SELECT id, customer_code, name FROM customers ORDER BY name ASC");
$customers = $stmtCust->fetchAll();

// Ambil data layanan aktif
$stmtServ = $pdo->query("SELECT id, service_name, price, unit FROM services WHERE is_active = 1 ORDER BY service_name ASC");
$services = $stmtServ->fetchAll();

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Tangkap dan bersihkan input
    $customer_id    = $_POST['customer_id'] ?? '';
    $service_id     = $_POST['service_id'] ?? '';
    $qty            = floatval($_POST['qty'] ?? 0);
    $notes          = trim($_POST['notes'] ?? '');
    $paid_amount    = floatval($_POST['paid_amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    
    // Estimasi selesai (default 3 hari jika tidak diisi)
    $estimated_completion = !empty($_POST['estimated_completion']) ? $_POST['estimated_completion'] : date('Y-m-d H:i:s', strtotime('+3 days'));

    if (empty($customer_id) || empty($service_id) || $qty <= 0) {
        $error_message = 'Pelanggan, Layanan, dan Jumlah/Berat wajib diisi dengan benar!';
    } else {
        try {
            // Ambil harga asli dari database (Jangan percaya harga dari frontend/JS)
            $stmtCheckServ = $pdo->prepare("SELECT service_name, price FROM services WHERE id = :id LIMIT 1");
            $stmtCheckServ->execute([':id' => $service_id]);
            $serviceData = $stmtCheckServ->fetch();

            if (!$serviceData) throw new Exception("Layanan tidak valid.");

            // 2. Kalkulasi Total & Status Pembayaran
            $total_amount = $serviceData['price'] * $qty;
            $change_amount = 0;
            
            if ($paid_amount >= $total_amount) {
                $payment_status = 'paid';
                $change_amount  = $paid_amount - $total_amount;
            } elseif ($paid_amount > 0) {
                $payment_status = 'partial';
            } else {
                $payment_status = 'unpaid';
            }

            // 3. Generate Invoice & Nomor Antrian
            // Format: TRX-YYYYMMDD-0001
            $datePrefix = date('Ymd');
            $stmtLastTrx = $pdo->query("SELECT id FROM transactions ORDER BY id DESC LIMIT 1");
            $lastTrx = $stmtLastTrx->fetch();
            $nextId = ($lastTrx ? $lastTrx['id'] : 0) + 1;
            
            $invoice_number = 'TRX-' . $datePrefix . '-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            $queue_number   = 'A-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            // ==========================================
            // MULAI DATABASE TRANSACTION
            // ==========================================
            $pdo->beginTransaction();

            // A. Insert Tabel Transactions
            $stmtTrx = $pdo->prepare("INSERT INTO transactions 
                (invoice_number, queue_number, customer_id, user_id, total_amount, paid_amount, change_amount, payment_status, status, estimated_completion, notes) 
                VALUES (:invoice, :queue, :cust_id, :user_id, :total, :paid, :change_amt, :pay_status, 'Diterima', :estim, :notes)");
            
            $stmtTrx->execute([
                ':invoice'    => $invoice_number,
                ':queue'      => $queue_number,
                ':cust_id'    => $customer_id,
                ':user_id'    => $_SESSION['user_id'],
                ':total'      => $total_amount,
                ':paid'       => $paid_amount,
                ':change_amt' => $change_amount,
                ':pay_status' => $payment_status,
                ':estim'      => $estimated_completion,
                ':notes'      => $notes
            ]);
            
            $transaction_id = $pdo->lastInsertId();

            // B. Insert Tabel Transaction Details
            // Untuk versi awal, kita buat 1 layanan per transaksi. Jika mau dikembangkan bisa multiple.
            $stmtDetail = $pdo->prepare("INSERT INTO transaction_details 
                (transaction_id, service_id, service_name, price, qty, subtotal) 
                VALUES (:trx_id, :srv_id, :srv_name, :price, :qty, :subtotal)");
            
            $stmtDetail->execute([
                ':trx_id'   => $transaction_id,
                ':srv_id'   => $service_id,
                ':srv_name' => $serviceData['service_name'],
                ':price'    => $serviceData['price'],
                ':qty'      => $qty,
                ':subtotal' => $total_amount
            ]);

            // C. Insert Status History log
            $stmtHist = $pdo->prepare("INSERT INTO transaction_status_history (transaction_id, status, user_id, notes) VALUES (:trx_id, 'Diterima', :user_id, 'Transaksi baru dibuat')");
            $stmtHist->execute([
                ':trx_id'  => $transaction_id,
                ':user_id' => $_SESSION['user_id']
            ]);

            // D. Insert Payment (Jika ada pembayaran masuk)
            if ($paid_amount > 0) {
                // Yang masuk ke tabel payment adalah nominal riil (max sebesar total jika kembalian)
                $real_payment = ($paid_amount > $total_amount) ? $total_amount : $paid_amount;
                
                $stmtPay = $pdo->prepare("INSERT INTO payments (transaction_id, user_id, amount, payment_method, notes) VALUES (:trx_id, :user_id, :amount, :method, 'Pembayaran awal')");
                $stmtPay->execute([
                    ':trx_id'  => $transaction_id,
                    ':user_id' => $_SESSION['user_id'],
                    ':amount'  => $real_payment,
                    ':method'  => $payment_method
                ]);
            }

            // COMMIT TRANSAKSI
            $pdo->commit();

            $_SESSION['flash_msg']  = 'Transaksi berhasil dibuat! Nomor Invoice: ' . $invoice_number;
            $_SESSION['flash_type'] = 'success';
            
            // Redirect ke halaman detail transaksi untuk melihat nota / cetak QR
            header("Location: detail.php?id=" . $transaction_id);
            exit();

        } catch (Exception $e) {
            // BATALKAN SEMUA JIKA ADA ERROR
            $pdo->rollBack();
            $error_message = 'Gagal membuat transaksi: ' . $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-cart-plus me-2"></i>Buat Transaksi Baru</h4>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form action="" method="POST" id="transactionForm">
    <div class="row g-4">
        <!-- KOLOM KIRI: Data Cucian -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 fw-bold text-primary">Data Laundry</h6>
                </div>
                <div class="card-body p-4">
                    
                    <div class="mb-4">
                        <label for="customer_id" class="form-label fw-semibold">Pilih Pelanggan <span class="text-danger">*</span></label>
                        <select class="form-select" id="customer_id" name="customer_id" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($selected_customer_id == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['customer_code'] . ' - ' . $c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Pelanggan tidak ada? <a href="../customers/create.php">Tambah Pelanggan Baru</a></div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-8">
                            <label for="service_id" class="form-label fw-semibold">Layanan Laundry <span class="text-danger">*</span></label>
                            <select class="form-select" id="service_id" name="service_id" required onchange="calculateTotal()">
                                <option value="" data-price="0">-- Pilih Layanan --</option>
                                <?php foreach ($services as $s): ?>
                                    <option value="<?= $s['id'] ?>" data-price="<?= $s['price'] ?>" data-unit="<?= $s['unit'] ?>">
                                        <?= htmlspecialchars($s['service_name']) ?> (Rp <?= number_format($s['price'], 0, ',', '.') ?> / <?= $s['unit'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mt-3 mt-md-0">
                            <label for="qty" class="form-label fw-semibold">Berat / Jumlah <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.1" min="0.1" class="form-control" id="qty" name="qty" required onkeyup="calculateTotal()" onchange="calculateTotal()">
                                <span class="input-group-text bg-light" id="unit_label">satuan</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estimated_completion" class="form-label fw-semibold">Estimasi Selesai (Opsional)</label>
                        <input type="datetime-local" class="form-control" id="estimated_completion" name="estimated_completion">
                        <div class="form-text">Biarkan kosong untuk default 3 hari.</div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label fw-semibold">Catatan Khusus</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Contoh: Baju warna luntur dipisah"></textarea>
                    </div>

                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Pembayaran -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 fw-bold text-primary">Rincian Pembayaran</h6>
                </div>
                <div class="card-body p-4 bg-light">
                    
                    <div class="mb-4 text-center">
                        <span class="d-block text-muted mb-1">Total Tagihan</span>
                        <h2 class="display-6 fw-bold text-primary mb-0" id="total_text">Rp 0</h2>
                        <!-- Hidden input untuk disubmit ke form (optional, karena kita hitung ulang di backend demi keamanan) -->
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label for="paid_amount" class="form-label fw-semibold">Jumlah Dibayar (Rp)</label>
                        <input type="number" class="form-control form-control-lg text-end fw-bold" id="paid_amount" name="paid_amount" placeholder="0" min="0" onkeyup="calculateChange()" onchange="calculateChange()">
                        <div class="form-text text-end">Kosongkan/0 jika belum bayar.</div>
                    </div>

                    <div class="mb-3">
                        <label for="payment_method" class="form-label fw-semibold">Metode Pembayaran</label>
                        <select class="form-select" id="payment_method" name="payment_method">
                            <option value="Cash">Tunai (Cash)</option>
                            <option value="Transfer">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Pembayaran</label>
                        <input type="text" class="form-control bg-white text-center fw-bold" id="status_text" readonly value="Belum Bayar">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Kembalian</label>
                        <input type="text" class="form-control bg-white text-end text-success fw-bold" id="change_text" readonly value="Rp 0">
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Apakah data transaksi sudah benar?');">
                            <i class="bi bi-check2-circle me-1"></i> Proses Transaksi
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </div>
</form>

<?php
// Custom JS untuk perhitungan otomatis di sisi frontend
$extra_js = "
<script>
    // Format angka ke format Rupiah
    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID').format(angka);
    }

    // Hitung Total Belanja
    function calculateTotal() {
        let serviceSelect = document.getElementById('service_id');
        let selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        
        let price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
        let unit = selectedOption.getAttribute('data-unit') || 'satuan';
        let qty = parseFloat(document.getElementById('qty').value) || 0;
        
        let total = price * qty;
        
        // Update tampilan UI
        document.getElementById('unit_label').innerText = unit;
        document.getElementById('total_text').innerText = 'Rp ' + formatRupiah(total);
        
        // Hitung ulang kembalian karena total berubah
        calculateChange();
    }

    // Hitung Kembalian & Status
    function calculateChange() {
        let serviceSelect = document.getElementById('service_id');
        let selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        let price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
        let qty = parseFloat(document.getElementById('qty').value) || 0;
        
        let total = price * qty;
        let paid = parseFloat(document.getElementById('paid_amount').value) || 0;
        
        let change = paid - total;
        let statusText = document.getElementById('status_text');
        
        if (paid >= total && total > 0) {
            statusText.value = 'Lunas';
            statusText.className = 'form-control bg-white text-center fw-bold text-success';
            document.getElementById('change_text').value = 'Rp ' + formatRupiah(change > 0 ? change : 0);
        } else if (paid > 0 && paid < total) {
            statusText.value = 'DP / Sebagian';
            statusText.className = 'form-control bg-white text-center fw-bold text-warning';
            document.getElementById('change_text').value = 'Rp 0';
        } else {
            statusText.value = 'Belum Bayar';
            statusText.className = 'form-control bg-white text-center fw-bold text-danger';
            document.getElementById('change_text').value = 'Rp 0';
        }
    }
</script>
";

require_once '../../includes/footer.php';
?>