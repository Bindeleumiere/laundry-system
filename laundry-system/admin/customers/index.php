<?php
require_once '../../config/database.php';

// Proteksi & Layout Setting
$page_title   = 'Data Pelanggan';
$current_page = 'customers';

// Inisialisasi variabel pencarian
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query untuk mengambil data pelanggan dengan fitur search
$query = "SELECT * FROM customers";
$params = [];

if ($search !== '') {
    $query .= " WHERE name LIKE :search OR phone LIKE :search OR customer_code LIKE :search";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Notifikasi flash message (jika ada aksi sebelumnya)
$alert = '';
if (isset($_SESSION['flash_msg'])) {
    $type = $_SESSION['flash_type'] ?? 'info';
    $msg = $_SESSION['flash_msg'];
    $alert = "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$msg}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
    // Hapus session setelah ditampilkan
    unset($_SESSION['flash_msg']);
    unset($_SESSION['flash_type']);
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/topbar.php';
?>

<!-- KONTEN PELANGGAN -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-secondary"><i class="bi bi-people me-2"></i>Kelola Pelanggan</h4>
    <a href="create.php" class="btn btn-primary shadow-sm">
        <i class="bi bi-person-plus"></i> Tambah Pelanggan
    </a>
</div>

<?= $alert ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        
        <!-- Form Pencarian -->
        <form action="" method="GET" class="mb-4">
            <div class="row">
                <div class="col-md-5 col-12">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari nama, no HP, atau kode pelanggan..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
                        <?php if ($search !== ''): ?>
                            <a href="index.php" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Reset</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>

        <!-- Tabel Pelanggan -->
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">No</th>
                        <th width="15%">Kode</th>
                        <th width="25%">Nama Pelanggan</th>
                        <th width="15%">Nomor HP</th>
                        <th width="25%">Alamat</th>
                        <th width="15%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Data pelanggan tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($customers as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($row['customer_code']) ?></span></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                                <td>
                                    <a href="https://wa.me/<?= preg_replace('/^0/', '62', $row['phone']) ?>" target="_blank" class="text-decoration-none text-success">
                                        <i class="bi bi-whatsapp"></i> <?= htmlspecialchars($row['phone']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="d-inline-block text-truncate" style="max-width: 200px;">
                                        <?= htmlspecialchars($row['address'] ?: '-') ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="detail.php?id=<?= $row['id'] ?>" class="btn btn-info text-white" title="Detail"><i class="bi bi-eye"></i></a>
                                        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning text-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus pelanggan ini? Semua transaksi pelanggan ini akan ikut terhapus!');"><i class="bi bi-trash"></i></a>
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