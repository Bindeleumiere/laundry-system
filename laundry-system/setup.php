<?php
// Aktifkan laporan error PHP untuk debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Konfigurasi Kredensial MySQL Default (XAMPP/Laragon)
$host   = 'localhost';
$user   = 'root';
$pass   = '';
$dbname = 'laundry_db';

try {
    // 1. Koneksi ke MySQL tanpa memilih database (untuk membuat DB jika belum ada)
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Buat Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    // 3. Buat Tabel Users
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'cashier') DEFAULT 'cashier',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 4. Buat Tabel Customers
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_code VARCHAR(20) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 5. Buat Tabel Services (Layanan)
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_name VARCHAR(100) NOT NULL,
        unit ENUM('kg', 'pcs', 'meter') DEFAULT 'kg',
        price DECIMAL(10,2) NOT NULL,
        estimated_days INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 6. Buat Tabel Transactions
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_number VARCHAR(30) NOT NULL UNIQUE,
        queue_number INT NOT NULL,
        customer_id INT NOT NULL,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        change_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
        status ENUM('Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Siap Diambil', 'Sudah Diambil', 'Dibatalkan') DEFAULT 'Diterima',
        estimated_completion DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 7. Buat Tabel Transaction Details
    $pdo->exec("CREATE TABLE IF NOT EXISTS transaction_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT NOT NULL,
        service_id INT,
        service_name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        qty DECIMAL(8,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
    )");

    // 8. Buat Tabel Transaction Status History
    $pdo->exec("CREATE TABLE IF NOT EXISTS transaction_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        user_id INT NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 9. Buat Akun Admin Default (Jika belum ada)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $default_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES ('Administrator', 'admin', :password, 'admin')");
        $stmtInsert->execute([':password' => $default_password]);
    }

    echo "<div style='font-family: Arial, sans-serif; padding: 20px; background: #e8f5e9; border: 1px solid #4caf50; border-radius: 8px; margin: 30px;'>";
    echo "<h2 style='color:#2e7d32; margin-top:0;'>Instalasi Database Berhasil!</h2>";
    echo "<p>Database <b>laundry_db</b> dan seluruh tabel telah berhasil dibuat.</p>";
    echo "<p>Silakan HAPUS file <b>setup.php</b> ini demi keamanan sistem.</p>";
    echo "<hr style='border:0; border-top:1px solid #ccc;'>";
    echo "<p>Login menggunakan akun bawaan:</p>";
    echo "<ul>
            <li>Username: <b>admin</b></li>
            <li>Password: <b>admin123</b></li>
          </ul>";
    echo "<a href='auth/login.php' style='display:inline-block; padding:10px 20px; background:#2e7d32; color:white; text-decoration:none; border-radius:4px;'>Klik di sini untuk Login</a>";
    echo "</div>";

} catch (PDOException $e) {
    die("<h2 style='color:red;'>Gagal mengatur database: " . $e->getMessage() . "</h2>");
}
?>