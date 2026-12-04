<!-- SIDEBAR -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0"><i class="bi bi-droplet-fill text-primary"></i> LaundryApp</h4>
        </div>

        <ul class="list-unstyled components">
            <!-- Gunakan variabel $current_page yang diset di setiap halaman untuk menandai menu aktif -->
            <li class="<?= (isset($current_page) && $current_page == 'dashboard') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            </li>
            
            <li class="<?= (isset($current_page) && $current_page == 'customers') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/customers/index.php"><i class="bi bi-people"></i> Pelanggan</a>
            </li>
            
            <li class="<?= (isset($current_page) && $current_page == 'services') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/services/index.php"><i class="bi bi-tags"></i> Layanan & Harga</a>
            </li>
            
            <li class="<?= (isset($current_page) && $current_page == 'transactions') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/transactions/index.php"><i class="bi bi-cart-check"></i> Transaksi</a>
            </li>

            <li class="<?= (isset($current_page) && $current_page == 'pickup') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/pickup/index.php"><i class="bi bi-box-arrow-right"></i> Pengambilan</a>
            </li>

            <li class="<?= (isset($current_page) && $current_page == 'reports') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/admin/reports/index.php"><i class="bi bi-bar-chart"></i> Laporan</a>
            </li>
        </ul>
    </nav>
    <!-- END SIDEBAR -->

    <!-- BAGIAN KONTEN UTAMA (Dimulai setelah sidebar) -->
    <div id="content">