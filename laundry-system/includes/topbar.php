<!-- TOP NAVBAR -->
        <div class="top-navbar">
            <div>
                <!-- Tempat untuk tombol toggle sidebar di masa depan jika ingin full responsive mobile -->
                <h5 class="mb-0 text-secondary"><?= isset($page_title) ? $page_title : 'Panel Admin' ?></h5>
            </div>
            
            <div class="dropdown">
                <a class="text-decoration-none text-dark dropdown-toggle" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-5 me-1"></i> 
                    <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Administrator') ?></strong> 
                    <span class="badge bg-primary ms-1"><?= htmlspecialchars(ucfirst($_SESSION['role'] ?? 'Admin')) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userDropdown">
                    <!-- Fitur profil bisa ditambahkan nanti -->
                    <!-- <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i> Profil</a></li> -->
                    <!-- <li><hr class="dropdown-divider"></li> -->
                    <li>
                        <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                            <i class="bi bi-box-arrow-left me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <!-- END TOP NAVBAR -->

        <!-- WRAPPER KONTEN (Ditutup nanti di footer) -->
        <div class="main-content">