<?php
// Pastikan file ini tidak dipanggil langsung tanpa config
if (!defined('BASE_URL')) {
    // Jika BASE_URL belum ada, kita coba muat config
    require_once __DIR__ . '/../config/database.php';
}

// PROTEKSI HALAMAN: Jika belum login, paksa kembali ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Laundry System</title>
    
    <!-- Bootstrap 5 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons via CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- CSS Khusus untuk Layout Dashboard -->
    <style>
        body {
            background-color: #f4f6f9; /* Warna background abu-abu terang */
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* Kerangka Utama flexbox */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        /* Desain Sidebar */
        #sidebar {
            min-width: 260px;
            max-width: 260px;
            background-color: #212529; /* Warna gelap */
            color: #fff;
            min-height: 100vh;
            transition: all 0.3s;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        #sidebar .sidebar-header {
            padding: 20px;
            background: #1a1e21;
            text-align: center;
        }

        #sidebar ul.components {
            padding: 20px 0;
        }

        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 1.05em;
            display: block;
            color: #c2c7d0;
            text-decoration: none;
            transition: 0.2s;
        }

        #sidebar ul li a:hover, #sidebar ul li.active > a {
            color: #fff;
            background: #0d6efd; /* Warna biru Bootstrap */
        }
        
        #sidebar ul li a i {
            margin-right: 10px;
        }

        /* Desain Area Konten */
        #content {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .main-content {
            padding: 25px;
            flex-grow: 1;
        }

        /* Desain Navbar Atas */
        .top-navbar {
            background: #fff;
            padding: 15px 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Card Custom Styling */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }
    </style>
</head>
<body>

<!-- Bungkus seluruh halaman -->
<div class="wrapper">