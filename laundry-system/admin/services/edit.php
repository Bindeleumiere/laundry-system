<?php
require_once '../../config/database.php';

$page_title   = 'Edit Layanan';
$current_page = 'services';

// Ambil ID dari URL
$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// Ambil data layanan berdasarkan ID
$stmt = $pdo->prepare("SELECT * FROM services WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$service = $stmt->fetch();

if (!$service) {
    $_SESSION['flash_msg']  = 'Data layanan tidak ditemukan!';
    $_SESSION['flash_type'] = 'danger';
    header("Location: index.php");
    exit();
}

$error_message = '';

// Proses Update Data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_name = trim($_POST['service_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $unit         = trim($_POST['unit'] ?? 'kg');
    $is_active    = $_POST['is_active'] ?? 1;

    if (empty($service_name) || $price === '') {
        $error_message = 'Nama Layanan dan Harga wajib diisi!';
    } elseif (!is_numeric($price) || $price < 0) {
        $error_message = 'Harga harus berupa angka yang valid!';
    } else {
        try {
            $stmtUpdate = $pdo->prepare("UPDATE services SET service_name = :name, description = :desc, price = :price, unit = :unit, is_active = :active WHERE id = :id");
            $stmtUpdate->execute([
                ':name'   => $service_name,
                ':desc'   => $description,
                ':price'  => $price,
                ':unit'   => $unit,
                ':active' => $is_active,
                ':id'     => $id
            ]);

            $_SESSION['flash_msg']  = 'Data layanan berhasil diperbarui!';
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
    <h4 class="mb-0 text-secondary"><i class="bi bi-pencil-square me-2"></i>Edit Layanan</h4>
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
                        <label for="service_name" class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="service_name" name="service_name" value="<?= htmlspecialchars($_POST['service_name'] ?? $service['service_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi Singkat</label>
                        <textarea class="form-control" id="description" name="description" rows="2"><?= htmlspecialchars($_POST['description'] ?? $service['description']) ?></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="price" class="form-label">Harga <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="price" name="price" min="0" value="<?= htmlspecialchars($_POST['price'] ?? intval($service['price'])) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <label for="unit" class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select class="form-select" id="unit" name="unit" required>
                                <?php $selected_unit = $_POST['unit'] ?? $service['unit']; ?>
                                <option value="kg" <?= ($selected_unit == 'kg') ? 'selected' : '' ?>>Kilogram (kg)</option>
                                <option value="pcs" <?= ($selected_unit == 'pcs') ? 'selected' : '' ?>>Pieces (pcs)</option>
                                <option value="meter" <?= ($selected_unit == 'meter') ? 'selected' : '' ?>>Meter</option>
                                <option value="item" <?= ($selected_unit == 'item') ? 'selected' : '' ?>>Item</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block">Status Layanan</label>
                        <?php $active_status = $_POST['is_active'] ?? $service['is_active']; ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="active" value="1" <?= ($active_status == '1') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="active">Aktif</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="inactive" value="0" <?= ($active_status == '0') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="inactive">Nonaktif</label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Perbarui Layanan</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>