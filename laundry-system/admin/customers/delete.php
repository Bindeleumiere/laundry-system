<?php
require_once '../../config/database.php';

// Proteksi Halaman: Pastikan admin sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit();
}

// Ambil ID dari URL
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // Cek apakah pelanggan dengan ID tersebut benar-benar ada
        $stmtCheck = $pdo->prepare("SELECT id FROM customers WHERE id = :id");
        $stmtCheck->execute([':id' => $id]);
        
        if ($stmtCheck->fetch()) {
            // Lakukan penghapusan
            // Catatan: Data transaksi pelanggan ini juga akan terhapus otomatis karena ON DELETE CASCADE di database
            $stmt = $pdo->prepare("DELETE FROM customers WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $_SESSION['flash_msg']  = 'Data pelanggan beserta riwayat transaksinya berhasil dihapus!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg']  = 'Data pelanggan tidak ditemukan!';
            $_SESSION['flash_type'] = 'danger';
        }
    } catch (PDOException $e) {
        // Jika terjadi error pada database (misalnya ada konstrain lain)
        $_SESSION['flash_msg']  = 'Gagal menghapus data: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'danger';
    }
} else {
    // Jika akses file tanpa menyertakan parameter ID
    $_SESSION['flash_msg']  = 'Akses ditolak. ID pelanggan tidak valid!';
    $_SESSION['flash_type'] = 'danger';
}

// Redirect kembali ke halaman daftar pelanggan
header("Location: index.php");
exit();
?>