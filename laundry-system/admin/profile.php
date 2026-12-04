<?php
require_once '../config/database.php';

$page_title   = 'Profil Saya';
$current_page = 'profile';

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: ../login.php");
    exit();
}

// 1. Ambil data user saat ini
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// 2. Proses Update Profil (Nama)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);

    if (empty($full_name)) {
        $_SESSION['flash_msg'] = 'Nama lengkap tidak boleh kosong!';
        $_SESSION['flash_type'] = 'danger';
    } else {
        try {
            $stmtUpdate = $pdo->prepare("UPDATE users SET full_name = :name WHERE id = :id");
            $stmtUpdate->execute([':name' => $full_name, ':id' => $user_id]);
            
            $_SESSION['name'] = $full_name; // Update nama di session (untuk Topbar)
            
            $_SESSION['flash_msg'] = 'Profil berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
            header("Location: profile.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['flash_msg'] = 'Gagal memperbarui profil.';
            $_SESSION['flash_type'] = 'danger';
        }
    }
}

// 3. Proses Update Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $old_password     = $_POST['old_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['flash_msg'] = 'Semua kolom password wajib diisi!';
        $_SESSION['flash_type'] = 'warning';
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['flash_msg'] = 'Password baru dan konfirmasi tidak cocok!';
        $_SESSION['flash_type'] = 'danger';
    } elseif (strlen($new_password) < 6) {
        $_SESSION['flash_msg'] = 'Password baru minimal 6 karakter!';
        $_SESSION['flash_type'] = 'warning';
    } else {
        // Verifikasi password lama
        if (password_verify($old_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmtPass = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmtPass->execute([':password' => $hashed_password, ':id' => $user_id]);
            
            $_SESSION['flash_msg'] = 'Password berhasil diubah! Silakan gunakan password baru pada login berikutnya.';
            $_SESSION['flash_type'] = 'success';
            
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['flash_msg'] = 'Password lama salah!';
            $_SESSION['flash_type'] = 'danger';
        }
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 text-secondary"><i class="bi bi-person-circle me-2"></i>Pengaturan Profil</h4>
</div>

<?php if (isset($_SESSION['flash_msg'])): ?>
    <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show" role="alert">
        <?= $_SESSION['flash_msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<div class="row g-4">
    <!-- Kolom Kiri: Update Profil -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-primary">Informasi Akun</h6>
            </div>
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <h5 class="mb-0 fw-bold"><?= htmlspecialchars($user['full_name']) ?></h5>
                    <span class="badge bg-secondary"><?= ucfirst(htmlspecialchars($user['role'])) ?></span>
                </div>
                
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label text-muted small">Username (Tidak dapat diubah)</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted small">Nama Lengkap</label>
                        <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Ubah Password -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-danger"><i class="bi bi-shield-lock me-1"></i> Ubah Password</h6>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Password Saat Ini</label>
                        <input type="password" class="form-control" name="old_password" required placeholder="Masukkan password lama">
                    </div>
                    
                    <hr class="my-4 text-muted">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label">Password Baru</label>
                            <input type="password" class="form-control" name="new_password" required placeholder="Minimal 6 karakter">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" name="confirm_password" required placeholder="Ketik ulang password baru">
                        </div>
                    </div>
                    
                    <div class="mt-4 text-end">
                        <button type="submit" name="update_password" class="btn btn-danger"><i class="bi bi-key me-1"></i> Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>