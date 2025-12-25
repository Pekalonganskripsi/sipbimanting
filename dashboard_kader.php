<?php
require_once 'includes/config.php';
require_once 'auth/middleware.php';
require_role('kader');

// Ambil jumlah form yang diisi oleh kader ini bulan ini
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM pendampingan_forms
    WHERE user_id = ? AND YEAR(date) = YEAR(CURDATE()) AND MONTH(date) = MONTH(CURDATE())
");
$stmt->execute([$_SESSION['user_id']]);
$monthly_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah form yang diisi oleh kader ini secara keseluruhan
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pendampingan_forms WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil 5 form terbaru
$stmt = $pdo->prepare("
    SELECT f.*, p.name as posyandu_name
    FROM pendampingan_forms f
    JOIN posyandu p ON f.posyandu_id = p.id
    WHERE f.user_id = ?
    ORDER BY f.date DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatChildResponse($response) {
    $labels = [
        'enthusiastic' => 'Antusias',
        'normal' => 'Biasa saja',
        'rejecting' => 'Menolak'
    ];
    return isset($labels[$response]) ? $labels[$response] : $response;
}

$title = 'Dashboard Kader - SIP-BIMANTING';
include 'header.php';
?>
        <div class="row">
            <div class="col-12">
                <h2>Selamat Datang, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                <p>Anda login sebagai kader di SIP-BIMANTING</p>
            </div>
        </div>
        
        <!-- Statistik -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Bulan Ini</h5>
                        <h2><?php echo $monthly_forms; ?></h2>
                        <p class="card-text">Form yang telah diisi bulan ini</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Keseluruhan</h5>
                        <h2><?php echo $total_forms; ?></h2>
                        <p class="card-text">Form yang telah diisi sepanjang periode</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Aktif di Posyandu</h5>
                        <h2><?php 
                            $posyandu_stmt = $pdo->prepare("SELECT name FROM posyandu WHERE id = ?");
                            $posyandu_stmt->execute([$_SESSION['posyandu_id']]);
                            $posyandu = $posyandu_stmt->fetch(PDO::FETCH_ASSOC);
                            echo htmlspecialchars($posyandu['name'] ?? 'Tidak ditemukan');
                        ?></h2>
                        <p class="card-text">Anda terdaftar di posyandu ini</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Form Terbaru -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Form Terbaru Anda</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_forms) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Posyandu</th>
                                            <th>Inisial Ibu</th>
                                            <th>Usia Balita</th>
                                            <th>Respon Anak</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_forms as $form): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($form['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($form['posyandu_name']); ?></td>
                                                <td><?php echo htmlspecialchars($form['mother_initials']); ?></td>
                                                <td><?php echo $form['child_age_months']; ?> bulan</td>
                                                <td><?php echo formatChildResponse($form['child_response']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Belum ada form yang diisi</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Aksi Cepat -->
        <div class="row mt-4">
            <div class="col-12">
                <h5>Aksi Cepat</h5>
                <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                    <a href="forms/form_pendampingan.php" class="btn btn-primary me-md-2 mb-2">Isi Form Pendampingan</a>
                    <a href="reports/laporan_kader.php" class="btn btn-outline-primary me-md-2 mb-2">Lihat Laporan Saya</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>