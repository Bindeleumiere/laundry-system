<?php
require_once '../../config/database.php';

$page_title   = 'Tambah Layanan';
$current_page = 'services';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_name = trim($_POST['service_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $unit         = trim($_POST['unit'] ?? 'kg');
    $is_active    = $_POST['is_active'] ?? 1;

    if (empty($service_name) || empty($price)) {
        $error_message = 'Nama Layanan dan Harga wajib diisi!';
    } elseif (!is_numeric($price) || $price < 0) {
        $error_message = 'Harga harus berupa angka yang valid!';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO services (service_name, description, price, unit, is_active) VALUES (:name, :desc, :price, :unit, :active)");
            $stmt->execute([
                ':name'   => $service_name,
                ':desc'   => $description,
                ':price'  => $price,
                ':unit'   => $unit,
                ':active' => $is_active
            ]);

            $_SESSION['flash_msg']  = 'Layanan baru berhasil ditambahkan!';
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
    <h4 class="mb-0 text-secondary"><i class="bi bi-plus-circle me-2"></i>Tambah Layanan Baru</h4>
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
                        <input type="text" class="form-control" id="service_name" name="service_name" placeholder="Contoh: Cuci Setrika Kiloan" value="<?= htmlspecialchars($_POST['service_name'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi Singkat</label>
                        <textarea class="form-control" id="description" name="description" rows="2" placeholder="Contoh: Pencucian lengkap beserta setrika dan pewangi"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="price" class="form-label">Harga <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="price" name="price" placeholder="10000" min="0" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <label for="unit" class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select class="form-select" id="unit" name="unit" required>
                                <option value="kg" <?= (isset($_POST['unit']) && $_POST['unit'] == 'kg') ? 'selected' : '' ?>>Kilogram (kg)</option>
                                <option value="pcs" <?= (isset($_POST['unit']) && $_POST['unit'] == 'pcs') ? 'selected' : '' ?>>Pieces (pcs)</option>
                                <option value="meter" <?= (isset($_POST['unit']) && $_POST['unit'] == 'meter') ? 'selected' : '' ?>>Meter</option>
                                <option value="item" <?= (isset($_POST['unit']) && $_POST['unit'] == 'item') ? 'selected' : '' ?>>Item</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block">Status Layanan</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="active" value="1" <?= (!isset($_POST['is_active']) || $_POST['is_active'] == '1') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="active">Aktif</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="inactive" value="0" <?= (isset($_POST['is_active']) && $_POST['is_active'] == '0') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="inactive">Nonaktif</label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="reset" class="btn btn-light border">Reset</button>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Layanan</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>