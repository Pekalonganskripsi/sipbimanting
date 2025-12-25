<?php
require_once '../includes/config.php';
require_once '../auth/middleware.php';
require_login();

// Cek role yang bisa mengisi form
if (!in_array($_SESSION['role'], ['kader', 'koordinator', 'pkm'])) {
    $basePath = getBasePath();
    header('Location: ' . $basePath . 'index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Validasi input
        $tanggal_pendampingan = $_POST['tanggal_pendampingan'];
        $mother_initials = trim($_POST['mother_initials']);
        $child_age_months = (int)$_POST['child_age_months'];
        $posyandu_id = (int)$_POST['posyandu_id'];

        // Validasi umur balita
        if ($child_age_months < 0 || $child_age_months > 60) {
            $error = 'Usia balita harus antara 0-60 bulan';
        } else {
            // Cek akses posyandu
            if (!can_access_posyandu($posyandu_id)) {
                $error = 'Anda tidak memiliki akses ke posyandu ini';
            } else {
                // Ambil nilai checkbox
                $feeding_schedule = isset($_POST['feeding_schedule']) ? 1 : 0;
                $accompanied_feeding = isset($_POST['accompanied_feeding']) ? 1 : 0;
                $no_force_feeding = isset($_POST['no_force_feeding']) ? 1 : 0;
                $varied_menu = isset($_POST['varied_menu']) ? 1 : 0;

                $child_response = $_POST['child_response'];
                $feedback_type = $_POST['feedback_type'];
                $feedback_notes = trim($_POST['feedback_notes']);
                $follow_up_action = $_POST['follow_up_action'];

                // Validasi bahwa semua checkbox diisi
                $checkboxes_filled = $feeding_schedule || $accompanied_feeding || $no_force_feeding || $varied_menu;
                if (!$checkboxes_filled) {
                    $error = 'Minimal satu praktik pemberian makan harus dipilih';
                } else {
                    // Validasi pilihan wajib
                    $valid_responses = ['enthusiastic', 'normal', 'rejecting'];
                    $valid_feedbacks = ['positive_reinforcement', 'light_correction'];
                    $valid_actions = ['repeat_accompaniment', 'sufficient'];

                    if (!in_array($child_response, $valid_responses) ||
                        !in_array($feedback_type, $valid_feedbacks) ||
                        !in_array($follow_up_action, $valid_actions)) {
                        $error = 'Data yang dimasukkan tidak valid';
                    } else {
                        // Insert ke database
                        $stmt = $pdo->prepare("
                            INSERT INTO pendampingan_forms
                            (user_id, posyandu_id, date, mother_initials, child_age_months,
                            feeding_schedule, accompanied_feeding, no_force_feeding, varied_menu,
                            child_response, feedback_type, feedback_notes, follow_up_action)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $_SESSION['user_id'],
                            $posyandu_id,
                            $tanggal_pendampingan,
                            $mother_initials,
                            $child_age_months,
                            $feeding_schedule,
                            $accompanied_feeding,
                            $no_force_feeding,
                            $varied_menu,
                            $child_response,
                            $feedback_type,
                            $feedback_notes,
                            $follow_up_action
                        ]);

                        $message = 'Form pendampingan berhasil disimpan';
                    }
                }
            }
        }
    } catch (Exception $e) {
        $error = 'Terjadi kesalahan: ' . $e->getMessage();
    }
}

// Ambil daftar posyandu
$posyandu_stmt = $pdo->query("SELECT id, name FROM posyandu ORDER BY name");
$posyandus = $posyandu_stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter posyandu berdasarkan akses user
if ($_SESSION['role'] !== 'pkm') {
    $posyandus = array_filter($posyandus, function($p) {
        return $p['id'] == $_SESSION['posyandu_id'];
    });
}

$title = 'Form Pendampingan Pemberian Makan - SIP-BIMANTING';
include '../header.php';
?>
        <h2 class="mb-4">Form Pendampingan Pemberian Makan</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form-pendampingan">
            <!-- BAGIAN 1 - Identitas Singkat -->
            <div class="form-section">
                <h4 class="section-title bagian1">🔵 BAGIAN 1 — Identitas Singkat</h4>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nama_kader" class="form-label">Nama Kader</label>
                        <input type="text" class="form-control" id="nama_kader" value="<?php echo htmlspecialchars($_SESSION['name']); ?>" readonly>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="posyandu_id" class="form-label">Nama Posyandu</label>
                        <select class="form-select" id="posyandu_id" name="posyandu_id" required>
                            <option value="">Pilih Posyandu</option>
                            <?php foreach ($posyandus as $posyandu): ?>
                                <option value="<?php echo $posyandu['id']; ?>" 
                                    <?php echo (isset($_SESSION['posyandu_id']) && $posyandu['id'] == $_SESSION['posyandu_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($posyandu['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_pendampingan" class="form-label">Tanggal Pendampingan</label>
                        <input type="date" class="form-control" id="tanggal_pendampingan" name="tanggal_pendampingan" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="mother_initials" class="form-label">Inisial Ibu Balita</label>
                        <input type="text" class="form-control" id="mother_initials" name="mother_initials" maxlength="5" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="child_age_months" class="form-label">Usia Balita (bulan)</label>
                        <input type="number" class="form-control" id="child_age_months" name="child_age_months" min="0" max="60" required>
                    </div>
                </div>
            </div>
            
            <!-- BAGIAN 2 - Praktik Pemberian Makan -->
            <div class="form-section">
                <h4 class="section-title bagian2">🟢 BAGIAN 2 — Praktik Pemberian Makan</h4>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="feeding_schedule" id="feeding_schedule" value="1">
                    <label class="form-check-label" for="feeding_schedule">Ibu memberi makan sesuai jadwal</label>
                </div>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="accompanied_feeding" id="accompanied_feeding" value="1">
                    <label class="form-check-label" for="accompanied_feeding">Ibu mendampingi anak saat makan</label>
                </div>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="no_force_feeding" id="no_force_feeding" value="1">
                    <label class="form-check-label" for="no_force_feeding">Ibu tidak memaksa anak</label>
                </div>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="varied_menu" id="varied_menu" value="1">
                    <label class="form-check-label" for="varied_menu">Menu makan hari ini bervariasi</label>
                </div>
            </div>
            
            <!-- BAGIAN 3 - Respon Anak -->
            <div class="form-section">
                <h4 class="section-title bagian3">🟡 BAGIAN 3 — Respon Anak</h4>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="child_response" id="respon_antusias" value="enthusiastic" required>
                    <label class="form-check-label" for="respon_antusias">Antusias</label>
                </div>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="child_response" id="respon_biasa" value="normal" required>
                    <label class="form-check-label" for="respon_biasa">Biasa saja</label>
                </div>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="child_response" id="respon_menolak" value="rejecting" required>
                    <label class="form-check-label" for="respon_menolak">Menolak</label>
                </div>
            </div>
            
            <!-- BAGIAN 4 - Umpan Balik Kader -->
            <div class="form-section">
                <h4 class="section-title bagian4">🟠 BAGIAN 4 — Umpan Balik Kader</h4>
                
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="feedback_type" id="penguatan_positif" value="positive_reinforcement" required>
                    <label class="form-check-label" for="penguatan_positif">Penguatan positif</label>
                </div>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="feedback_type" id="koreksi_ringan" value="light_correction" required>
                    <label class="form-check-label" for="koreksi_ringan">Koreksi ringan</label>
                </div>
                
                <div class="mb-3">
                    <label for="feedback_notes" class="form-label">Catatan Singkat (Opsional)</label>
                    <textarea class="form-control" id="feedback_notes" name="feedback_notes" rows="2" 
                              placeholder="Contoh: Anak mau makan kalau disuapi pelan."></textarea>
                </div>
            </div>
            
            <!-- BAGIAN 5 - Tindak Lanjut -->
            <div class="form-section">
                <h4 class="section-title bagian5">🔴 BAGIAN 5 — Tindak Lanjut</h4>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="follow_up_action" id="perlu_ulang" value="repeat_accompaniment" required>
                    <label class="form-check-label" for="perlu_ulang">Perlu pendampingan ulang</label>
                </div>
                
                <div class="form-check mb-4">
                    <input class="form-check-input" type="radio" name="follow_up_action" id="sudah_cukup" value="sufficient" required>
                    <label class="form-check-label" for="sudah_cukup">Sudah cukup</label>
                </div>
                
                <button type="submit" class="btn btn-success btn-lg">KIRIM</button>
            </div>
        </form>
    </div>

    <?php include '../footer.php'; ?>