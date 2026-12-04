<?php
// ==========================================
// KONEKSI DATABASE (PDO)
// ==========================================

// 1. Mengatur zona waktu (WIB)
date_default_timezone_set('Asia/Jakarta');

// 2. Memulai session jika belum dimulai (dibutuhkan untuk autentikasi)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Konfigurasi Database XAMPP
$host     = 'localhost';
$dbname   = 'laundry_db';
$username = 'root'; // Default username XAMPP
$password = '';     // Default password XAMPP (kosong)

try {
    // 4. Membuat koneksi PDO
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);

    // 5. Mengatur atribut PDO
    // Melempar exception jika terjadi error SQL
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Mengatur fetch mode default menjadi ASSOC (Array Asosiatif)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan eksekusi dan tampilkan error
    die("Koneksi database gagal: " . $e->getMessage());
}

// 6. Mendefinisikan Base URL
// Sesuaikan 'laundry-system' dengan nama folder project Anda di dalam htdocs
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/laundry-system');
}
?>