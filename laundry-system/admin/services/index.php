<?php
require_once '../../config/database.php';

// Proteksi & Layout Setting
$page_title   = 'Layanan & Harga';
$current_page = 'services';

// Fetch seluruh data layanan
$stmt = $pdo->query("SELECT * FROM services ORDER BY is_active DESC, service_name ASC");
$services = $stmt->fetchAll();

// Notifikasi flash message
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

<!-- KONTEN LAYANAN -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-tags me-2"></i>Daftar Layanan & Tarif</h4>
    <a href="create.php" class="btn btn-primary shadow-sm">
        <i class="bi bi-plus-circle"></i> Tambah Layanan Baru
    </a>
</div>

<?= $alert ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">No</th>
                        <th width="25%">Nama Layanan</th>
                        <th width="30%">Deskripsi</th>
                        <th width="15%">Harga</th>
                        <th width="10%">Satuan</th>
                        <th width="10%">Status</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada layanan yang ditambahkan.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($services as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($row['service_name']) ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($row['description'] ?: '-') ?></small></td>
                                <td class="fw-bold text-primary">Rp <?= number_format($row['price'], 0, ',', '.') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['unit']) ?></span></td>
                                <td>
                                    <?php if ($row['is_active'] == 1): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning text-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus layanan ini?');"><i class="bi bi-trash"></i></a>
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