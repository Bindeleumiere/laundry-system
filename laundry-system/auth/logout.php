<?php
// Memuat koneksi database untuk akses session_start dan BASE_URL
require_once '../config/database.php';

// Hapus semua variabel session
$_SESSION = array();

// Jika menggunakan cookie session, hapus juga cookie-nya
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login
header("Location: " . BASE_URL . "/auth/login.php");
exit();
?>