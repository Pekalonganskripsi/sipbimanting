<?php
require_once 'auth/middleware.php';
require_login();
$basePath = getBasePath();
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="
            <?php
            switch($_SESSION['role']) {
                case 'kader': echo $basePath . 'dashboard_kader.php'; break;
                case 'koordinator': echo $basePath . 'dashboard_koordinator.php'; break;
                case 'pkm': echo $basePath . 'dashboard_pkm.php'; break;
                default: echo $basePath . 'index.php'; break;
            }
            ?>
        ">SIP-BIMANTING</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if ($_SESSION['role'] === 'kader' || $_SESSION['role'] === 'koordinator'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $basePath; ?>forms/form_pendampingan.php">Isi Form</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $basePath; ?>reports/laporan_kader.php">Laporan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="
                            <?php
                            switch($_SESSION['role']) {
                                case 'kader': echo $basePath . 'dashboard_kader.php'; break;
                                case 'koordinator': echo $basePath . 'dashboard_koordinator.php'; break;
                            }
                            ?>
                        ">Dashboard</a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['role'] === 'koordinator'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $basePath; ?>reports/laporan_posyandu.php">Laporan Posyandu</a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['role'] === 'pkm'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $basePath; ?>forms/form_pendampingan.php">Isi Form</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="reportsDropdown" role="button" data-bs-toggle="dropdown">
                            Laporan
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>reports/laporan_kader.php">Laporan Kader</a></li>
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>reports/laporan_posyandu.php">Laporan Posyandu</a></li>
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>reports/laporan_semua.php">Laporan Semua</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            Manajemen
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>admin/manajemen_kader.php">Manajemen Kader</a></li>
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>admin/manajemen_koordinator.php">Manajemen Koordinator</a></li>
                            <li><a class="dropdown-item" href="<?php echo $basePath; ?>admin/manajemen_posyandu.php">Manajemen Posyandu</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $basePath; ?>dashboard_pkm.php">Dashboard</a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <?php echo htmlspecialchars($_SESSION['name']); ?> (<?php echo $_SESSION['role']; ?>)
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="
                            <?php
                            switch($_SESSION['role']) {
                                case 'kader': echo $basePath . 'dashboard_kader.php'; break;
                                case 'koordinator': echo $basePath . 'dashboard_koordinator.php'; break;
                                case 'pkm': echo $basePath . 'dashboard_pkm.php'; break;
                            }
                            ?>
                        ">Dashboard</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo $basePath; ?>auth/logout.php">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>