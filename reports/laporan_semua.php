<?php
require_once '../includes/config.php';
require_once '../auth/middleware.php';
require_login();

// Hanya pkm yang bisa mengakses laporan semua
if ($_SESSION['role'] !== 'pkm') {
    $basePath = getBasePath();
    header('Location: ' . $basePath . 'index.php');
    exit;
}

// Filter berdasarkan tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Filter berdasarkan posyandu dan kader
$posyandu_filter = isset($_GET['posyandu_id']) ? (int)$_GET['posyandu_id'] : 0;
$kader_filter = isset($_GET['kader_id']) ? (int)$_GET['kader_id'] : 0;

// Ambil semua posyandu untuk filter
$posyandu_stmt = $pdo->query("SELECT id, name FROM posyandu ORDER BY name");
$posyandu_options = $posyandu_stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil semua kader untuk filter
$kader_stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'kader' ORDER BY name");
$kader_options = $kader_stmt->fetchAll(PDO::FETCH_ASSOC);

// Bangun query berdasarkan filter
$where_clause = "WHERE f.date BETWEEN ? AND ?";
$params = [$start_date, $end_date];

if ($posyandu_filter > 0) {
    $where_clause .= " AND f.posyandu_id = ?";
    $params[] = $posyandu_filter;
}

if ($kader_filter > 0) {
    $where_clause .= " AND f.user_id = ?";
    $params[] = $kader_filter;
}

$stmt = $pdo->prepare("
    SELECT f.*, u.name as user_name, p.name as posyandu_name
    FROM pendampingan_forms f
    JOIN users u ON f.user_id = u.id
    JOIN posyandu p ON f.posyandu_id = p.id
    $where_clause
    ORDER BY f.date DESC
");
$stmt->execute($params);

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fungsi untuk mengubah enum ke label
function formatChildResponse($response) {
    $labels = [
        'enthusiastic' => 'Antusias',
        'normal' => 'Biasa saja',
        'rejecting' => 'Menolak'
    ];
    return isset($labels[$response]) ? $labels[$response] : $response;
}

function formatFeedbackType($type) {
    $labels = [
        'positive_reinforcement' => 'Penguatan positif',
        'light_correction' => 'Koreksi ringan'
    ];
    return isset($labels[$type]) ? $labels[$type] : $type;
}

function formatFollowUpAction($action) {
    $labels = [
        'repeat_accompaniment' => 'Perlu pendampingan ulang',
        'sufficient' => 'Sudah cukup'
    ];
    return isset($labels[$action]) ? $labels[$action] : $action;
}

$title = 'Laporan Semua - SIP-BIMANTING';
include '../header.php';
?>
        <h2 class="mb-4">Laporan Semua Posyandu dan Kader</h2>
        
        <!-- Filter Tanggal -->
        <div class="report-filters">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Tanggal Awal</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">Tanggal Akhir</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <label for="posyandu_id" class="form-label">Posyandu</label>
                    <select class="form-select" id="posyandu_id" name="posyandu_id">
                        <option value="">Semua Posyandu</option>
                        <?php foreach ($posyandu_options as $posyandu): ?>
                            <option value="<?php echo $posyandu['id']; ?>" <?php echo ($posyandu_filter == $posyandu['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($posyandu['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="kader_id" class="form-label">Kader</label>
                    <select class="form-select" id="kader_id" name="kader_id">
                        <option value="">Semua Kader</option>
                        <?php foreach ($kader_options as $kader): ?>
                            <option value="<?php echo $kader['id']; ?>" <?php echo ($kader_filter == $kader['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kader['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12 mt-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="export_excel_semua.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?><?php if($posyandu_filter > 0) echo '&posyandu_id='.$posyandu_filter; ?><?php if($kader_filter > 0) echo '&kader_id='.$kader_filter; ?>" 
                       class="btn btn-success ms-2">Export Excel</a>
                </div>
            </form>
        </div>
        
        <!-- Tabel Laporan -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Kader</th>
                                <th>Nama Posyandu</th>
                                <th>Inisial Ibu</th>
                                <th>Usia Balita</th>
                                <th>Respon Anak</th>
                                <th>Umpan Balik</th>
                                <th>Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($results) > 0): ?>
                                <?php foreach ($results as $row): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['date'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['posyandu_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['mother_initials']); ?></td>
                                        <td><?php echo $row['child_age_months']; ?> bulan</td>
                                        <td><?php echo formatChildResponse($row['child_response']); ?></td>
                                        <td><?php echo formatFeedbackType($row['feedback_type']); ?></td>
                                        <td><?php echo formatFollowUpAction($row['follow_up_action']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada data ditemukan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../footer.php'; ?>