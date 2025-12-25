<?php
require_once 'includes/config.php';
require_once 'auth/middleware.php';
require_role('koordinator');

// Ambil jumlah form dari posyandu ini bulan ini
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM pendampingan_forms
    WHERE posyandu_id = ? AND YEAR(date) = YEAR(CURDATE()) AND MONTH(date) = MONTH(CURDATE())
");
$stmt->execute([$_SESSION['posyandu_id']]);
$monthly_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah form dari posyandu ini secara keseluruhan
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pendampingan_forms WHERE posyandu_id = ?");
$stmt->execute([$_SESSION['posyandu_id']]);
$total_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah kader di posyandu ini
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE posyandu_id = ? AND role = 'kader'");
$stmt->execute([$_SESSION['posyandu_id']]);
$kader_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Jumlah form berdasarkan respon anak
$stmt = $pdo->prepare("
    SELECT child_response, COUNT(*) as count
    FROM pendampingan_forms
    WHERE posyandu_id = ?
    GROUP BY child_response
");
$stmt->execute([$_SESSION['posyandu_id']]);
$response_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil 5 form terbaru dari posyandu ini
$stmt = $pdo->prepare("
    SELECT f.*, u.name as user_name
    FROM pendampingan_forms f
    JOIN users u ON f.user_id = u.id
    WHERE f.posyandu_id = ?
    ORDER BY f.date DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['posyandu_id']]);
$recent_forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatChildResponse($response) {
    $labels = [
        'enthusiastic' => 'Antusias',
        'normal' => 'Biasa saja',
        'rejecting' => 'Menolak'
    ];
    return isset($labels[$response]) ? $labels[$response] : $response;
}

$title = 'Dashboard Koordinator - SIP-BIMANTING';
include 'header.php';
?>
        <div class="row">
            <div class="col-12">
                <h2>Selamat Datang, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                <p>Anda login sebagai koordinator di SIP-BIMANTING</p>
            </div>
        </div>
        
        <!-- Statistik -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Bulan Ini</h5>
                        <h2><?php echo $monthly_forms; ?></h2>
                        <p class="card-text">Form dari posyandu Anda bulan ini</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Keseluruhan</h5>
                        <h2><?php echo $total_forms; ?></h2>
                        <p class="card-text">Form dari posyandu Anda</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <h5 class="card-title">Jumlah Kader</h5>
                        <h2><?php echo $kader_count; ?></h2>
                        <p class="card-text">Kader aktif di posyandu Anda</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Posyandu Anda</h5>
                        <h2><?php 
                            $posyandu_stmt = $pdo->prepare("SELECT name FROM posyandu WHERE id = ?");
                            $posyandu_stmt->execute([$_SESSION['posyandu_id']]);
                            $posyandu = $posyandu_stmt->fetch(PDO::FETCH_ASSOC);
                            echo htmlspecialchars($posyandu['name'] ?? 'Tidak ditemukan');
                        ?></h2>
                        <p class="card-text">Anda mengelola posyandu ini</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistik Respon Anak -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Statistik Respon Anak di Posyandu Anda</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php 
                            $responses = [
                                'enthusiastic' => ['Antusias', 'success'],
                                'normal' => ['Biasa saja', 'primary'],
                                'rejecting' => ['Menolak', 'danger']
                            ];
                            
                            foreach ($responses as $response_key => $response_info) {
                                $count = 0;
                                foreach ($response_stats as $stat) {
                                    if ($stat['child_response'] === $response_key) {
                                        $count = $stat['count'];
                                        break;
                                    }
                                }
                                ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-<?php echo $response_info[1]; ?>">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-<?php echo $response_info[1]; ?>"><?php echo $response_info[0]; ?></h5>
                                            <h2 class="text-<?php echo $response_info[1]; ?>"><?php echo $count; ?></h2>
                                            <p class="card-text">Form</p>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Form Terbaru -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Form Terbaru di Posyandu Anda</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_forms) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Nama Kader</th>
                                            <th>Inisial Ibu</th>
                                            <th>Usia Balita</th>
                                            <th>Respon Anak</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_forms as $form): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($form['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($form['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($form['mother_initials']); ?></td>
                                                <td><?php echo $form['child_age_months']; ?> bulan</td>
                                                <td><?php echo formatChildResponse($form['child_response']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Belum ada form yang diisi di posyandu Anda</p>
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
                    <a href="reports/laporan_posyandu.php" class="btn btn-outline-primary me-md-2 mb-2">Lihat Laporan Posyandu</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>