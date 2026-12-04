<?php
require_once '../../config/database.php';

// Proteksi & Layout Setting
$page_title   = 'Tambah Pelanggan Baru';
$current_page = 'customers';

// Generate Kode Pelanggan Otomatis
$stmtCode = $pdo->query("SELECT MAX(id) AS max_id FROM customers");
$rowCode = $stmtCode->fetch();
$nextId = ($rowCode['max_id'] ?? 0) + 1;
$auto_code = 'CUST-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

$error_message = '';

// Proses Simpan Data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_code = trim($_POST['customer_code'] ?? '');
    $name          = trim($_POST['name'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $address       = trim($_POST['address'] ?? '');

    // Validasi Sederhana
    if (empty($name) || empty($phone)) {
        $error_message = 'Nama pelanggan dan Nomor HP wajib diisi!';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (customer_code, name, phone, address) VALUES (:code, :name, :phone, :address)");
            $stmt->execute([
                ':code'    => $customer_code,
                ':name'    => $name,
                ':phone'   => $phone,
                ':address' => $address
            ]);

            // Set notifikasi sukses
            $_SESSION['flash_msg']  = 'Data pelanggan berhasil ditambahkan!';
            $_SESSION['flash_type'] = 'success';

            header("Location: index.php");
            exit();
        } catch (PDOException $e) {
            // Tangani jika ada bentrok unique key pada customer_code
            if ($e->getCode() == 23000) {
                $error_message = 'Kode pelanggan sudah digunakan!';
            } else {
                $error_message = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-person-plus me-2"></i>Tambah Pelanggan</h4>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-8 col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    
                    <div class="mb-3">
                        <label for="customer_code" class="form-label font-weight-bold">Kode Pelanggan</label>
                        <input type="text" class="form-control bg-light" id="customer_code" name="customer_code" value="<?= htmlspecialchars($auto_code) ?>" readonly required>
                        <small class="text-muted">Kode ini dibuat otomatis oleh sistem.</small>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" placeholder="Masukkan nama pelanggan" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="phone" name="phone" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Masukkan alamat pelanggan"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="reset" class="btn btn-light border">Reset</button>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Data</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>