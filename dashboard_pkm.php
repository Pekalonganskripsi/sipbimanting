<?php
require_once 'includes/config.php';
require_once 'auth/middleware.php';
require_role('pkm');

// Ambil jumlah form secara keseluruhan bulan ini
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM pendampingan_forms
    WHERE YEAR(date) = YEAR(CURDATE()) AND MONTH(date) = MONTH(CURDATE())
");
$stmt->execute();
$monthly_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah form secara keseluruhan
$stmt = $pdo->query("SELECT COUNT(*) as total FROM pendampingan_forms");
$total_forms = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah posyandu
$stmt = $pdo->query("SELECT COUNT(*) as total FROM posyandu");
$posyandu_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah kader
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'kader'");
$kader_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil jumlah koordinator
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'koordinator'");
$koordinator_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Jumlah form berdasarkan respon anak
$stmt = $pdo->query("
    SELECT child_response, COUNT(*) as count
    FROM pendampingan_forms
    GROUP BY child_response
");
$response_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jumlah form berdasarkan tindak lanjut
$stmt = $pdo->query("
    SELECT follow_up_action, COUNT(*) as count
    FROM pendampingan_forms
    GROUP BY follow_up_action
");
$action_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil 5 form terbaru secara keseluruhan
$stmt = $pdo->query("
    SELECT f.*, u.name as user_name, p.name as posyandu_name
    FROM pendampingan_forms f
    JOIN users u ON f.user_id = u.id
    JOIN posyandu p ON f.posyandu_id = p.id
    ORDER BY f.date DESC
    LIMIT 5
");
$recent_forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatChildResponse($response) {
    $labels = [
        'enthusiastic' => 'Antusias',
        'normal' => 'Biasa saja',
        'rejecting' => 'Menolak'
    ];
    return isset($labels[$response]) ? $labels[$response] : $response;
}

function formatFollowUpAction($action) {
    $labels = [
        'repeat_accompaniment' => 'Perlu pendampingan ulang',
        'sufficient' => 'Sudah cukup'
    ];
    return isset($labels[$action]) ? $labels[$action] : $action;
}

$title = 'Dashboard PKM - SIP-BIMANTING';
include 'header.php';
?>
        <div class="row">
            <div class="col-12">
                <h2>Selamat Datang, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                <p>Anda login sebagai tim PKM di SIP-BIMANTING</p>
            </div>
        </div>
        
        <!-- Statistik Utama -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Bulan Ini</h5>
                        <h2><?php echo $monthly_forms; ?></h2>
                        <p class="card-text">Form yang diisi bulan ini</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Form Keseluruhan</h5>
                        <h2><?php echo $total_forms; ?></h2>
                        <p class="card-text">Form yang telah diisi secara keseluruhan</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <h5 class="card-title">Jumlah Posyandu</h5>
                        <h2><?php echo $posyandu_count; ?></h2>
                        <p class="card-text">Posyandu yang terdaftar</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Jumlah Kader</h5>
                        <h2><?php echo $kader_count; ?></h2>
                        <p class="card-text">Kader yang terdaftar</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistik Tambahan -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-header">
                        <h5>Statistik Respon Anak</h5>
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
                                <div class="col-4 mb-2">
                                    <div class="card border-<?php echo $response_info[1]; ?> text-center">
                                        <div class="card-body p-2">
                                            <h6 class="card-title text-<?php echo $response_info[1]; ?>"><?php echo $response_info[0]; ?></h6>
                                            <h4 class="text-<?php echo $response_info[1]; ?>"><?php echo $count; ?></h4>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-header">
                        <h5>Statistik Tindak Lanjut</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php 
                            $actions = [
                                'repeat_accompaniment' => ['Perlu ulang', 'danger'],
                                'sufficient' => ['Sudah cukup', 'success']
                            ];
                            
                            foreach ($actions as $action_key => $action_info) {
                                $count = 0;
                                foreach ($action_stats as $stat) {
                                    if ($stat['follow_up_action'] === $action_key) {
                                        $count = $stat['count'];
                                        break;
                                    }
                                }
                                ?>
                                <div class="col-6 mb-2">
                                    <div class="card border-<?php echo $action_info[1]; ?> text-center">
                                        <div class="card-body p-2">
                                            <h6 class="card-title text-<?php echo $action_info[1]; ?>"><?php echo $action_info[0]; ?></h6>
                                            <h4 class="text-<?php echo $action_info[1]; ?>"><?php echo $count; ?></h4>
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
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Form Terbaru Secara Keseluruhan</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_forms) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Nama Kader</th>
                                            <th>Nama Posyandu</th>
                                            <th>Inisial Ibu</th>
                                            <th>Respon Anak</th>
                                            <th>Tindak Lanjut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_forms as $form): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($form['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($form['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($form['posyandu_name']); ?></td>
                                                <td><?php echo htmlspecialchars($form['mother_initials']); ?></td>
                                                <td><?php echo formatChildResponse($form['child_response']); ?></td>
                                                <td><?php echo formatFollowUpAction($form['follow_up_action']); ?></td>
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
        <div class="row">
            <div class="col-12">
                <h5>Aksi Cepat</h5>
                <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                    <a href="forms/form_pendampingan.php" class="btn btn-primary me-md-2 mb-2">Isi Form Pendampingan</a>
                    <a href="reports/laporan_semua.php" class="btn btn-outline-primary me-md-2 mb-2">Lihat Laporan Semua</a>
                    <a href="admin/manajemen_kader.php" class="btn btn-outline-success me-md-2 mb-2">Manajemen Kader</a>
                    <a href="admin/manajemen_koordinator.php" class="btn btn-outline-info me-md-2 mb-2">Manajemen Koordinator</a>
                    <a href="admin/manajemen_posyandu.php" class="btn btn-outline-warning me-md-2 mb-2">Manajemen Posyandu</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>