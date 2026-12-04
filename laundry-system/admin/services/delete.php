<?php
require_once '../../config/database.php';

// Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit();
}

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // Cek keberadaan layanan
        $stmtCheck = $pdo->prepare("SELECT id, service_name FROM services WHERE id = :id");
        $stmtCheck->execute([':id' => $id]);
        $service = $stmtCheck->fetch();
        
        if ($service) {
            // Coba lakukan penghapusan
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $_SESSION['flash_msg']  = "Layanan '{$service['service_name']}' berhasil dihapus!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg']  = 'Data layanan tidak ditemukan!';
            $_SESSION['flash_type'] = 'danger';
        }
    } catch (PDOException $e) {
        // Cek jika error karena constraint foreign key (Layanan sudah digunakan dalam transaksi)
        if ($e->getCode() == 23000) {
            $_SESSION['flash_msg']  = 'Gagal menghapus! Layanan ini sudah pernah digunakan dalam transaksi. Silakan ubah statusnya menjadi "Nonaktif" melalui halaman Edit.';
        } else {
            $_SESSION['flash_msg']  = 'Gagal menghapus data: ' . $e->getMessage();
        }
        $_SESSION['flash_type'] = 'danger';
    }
} else {
    $_SESSION['flash_msg']  = 'ID layanan tidak valid!';
    $_SESSION['flash_type'] = 'danger';
}

header("Location: index.php");
exit();
?>