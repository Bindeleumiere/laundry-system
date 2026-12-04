<?php
require_once '../../config/database.php';

$page_title   = 'Edit Pelanggan';
$current_page = 'customers';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// Mengambil data pelanggan berdasarkan ID
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$customer = $stmt->fetch();

if (!$customer) {
    $_SESSION['flash_msg'] = 'Data pelanggan tidak ditemukan!';
    $_SESSION['flash_type'] = 'danger';
    header("Location: index.php");
    exit();
}

$error_message = '';

// Proses Update Data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($name) || empty($phone)) {
        $error_message = 'Nama pelanggan dan Nomor HP wajib diisi!';
    } else {
        try {
            $stmtUpdate = $pdo->prepare("UPDATE customers SET name = :name, phone = :phone, address = :address WHERE id = :id");
            $stmtUpdate->execute([
                ':name'    => $name,
                ':phone'   => $phone,
                ':address' => $address,
                ':id'      => $id
            ]);

            $_SESSION['flash_msg']  = 'Data pelanggan berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            header("Location: index.php");
            exit();
        } catch (PDOException $e) {
            $error_message = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-pencil-square me-2"></i>Edit Pelanggan</h4>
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
                        <label class="form-label font-weight-bold">Kode Pelanggan</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($customer['customer_code']) ?>" readonly>
                        <small class="text-muted">Kode pelanggan tidak dapat diubah.</small>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? $customer['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? $customer['phone']) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?= htmlspecialchars($_POST['address'] ?? $customer['address']) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Perbarui Data</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>