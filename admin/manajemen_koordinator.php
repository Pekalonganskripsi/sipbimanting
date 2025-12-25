<?php
require_once '../includes/config.php';
require_once '../auth/middleware.php';
require_role('pkm');

$message = '';
$error = '';

// Handle form submission untuk tambah/edit koordinator
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            // Tambah koordinator baru
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $posyandu_id = (int)$_POST['posyandu_id'];
            $password = $_POST['password'];

            // Validasi
            if (empty($name) || empty($email) || empty($password) || $posyandu_id <= 0) {
                $error = 'Semua field harus diisi';
            } else {
                // Cek apakah email sudah digunakan
                $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $check_stmt->execute([$email]);
                if ($check_stmt->rowCount() > 0) {
                    $error = 'Email sudah digunakan';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert ke database
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, posyandu_id) VALUES (?, ?, ?, 'koordinator', ?)");
                    if ($stmt->execute([$name, $email, $hashed_password, $posyandu_id])) {
                        $message = 'Koordinator berhasil ditambahkan';
                    } else {
                        $error = 'Gagal menambahkan koordinator';
                    }
                }
            }
        } elseif ($_POST['action'] == 'edit') {
            // Edit koordinator
            $user_id = (int)$_POST['user_id'];
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $posyandu_id = (int)$_POST['posyandu_id'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            // Jika password diisi, update juga password
            $password = trim($_POST['password']);

            // Validasi
            if (empty($name) || empty($email) || $posyandu_id <= 0) {
                $error = 'Semua field harus diisi';
            } else {
                // Cek apakah email digunakan oleh user lain
                $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $check_stmt->execute([$email, $user_id]);
                if ($check_stmt->rowCount() > 0) {
                    $error = 'Email sudah digunakan oleh user lain';
                } else {
                    // Siapkan query update
                    if (!empty($password)) {
                        // Update dengan password baru
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, posyandu_id = ?, is_active = ? WHERE id = ?");
                        $params = [$name, $email, $hashed_password, $posyandu_id, $is_active, $user_id];
                    } else {
                        // Update tanpa password
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, posyandu_id = ?, is_active = ? WHERE id = ?");
                        $params = [$name, $email, $posyandu_id, $is_active, $user_id];
                    }

                    if ($stmt->execute($params)) {
                        $message = 'Koordinator berhasil diperbarui';
                    } else {
                        $error = 'Gagal memperbarui koordinator';
                    }
                }
            }
        } elseif ($_POST['action'] == 'delete') {
            // Hapus koordinator
            $user_id = (int)$_POST['user_id'];

            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'koordinator'");
            if ($stmt->execute([$user_id])) {
                $message = 'Koordinator berhasil dihapus';
            } else {
                $error = 'Gagal menghapus koordinator';
            }
        }
    }
}

// Ambil semua koordinator
$stmt = $pdo->query("
    SELECT u.*, p.name as posyandu_name
    FROM users u
    LEFT JOIN posyandu p ON u.posyandu_id = p.id
    WHERE u.role = 'koordinator'
    ORDER BY u.name
");
$koordinators = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil semua posyandu
$posyandu_stmt = $pdo->query("SELECT id, name FROM posyandu ORDER BY name");
$posyandus = $posyandu_stmt->fetchAll(PDO::FETCH_ASSOC);

// Jika edit, ambil data koordinator yang dipilih
$koordinator_to_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $pdo->prepare("
        SELECT u.*, p.name as posyandu_name
        FROM users u
        LEFT JOIN posyandu p ON u.posyandu_id = p.id
        WHERE u.id = ? AND u.role = 'koordinator'
    ");
    $edit_stmt->execute([$edit_id]);
    $koordinator_to_edit = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

$title = 'Manajemen Koordinator - SIP-BIMANTING';
include '../header.php';
?>
        <h2 class="mb-4">Manajemen Koordinator</h2>
        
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
        
        <!-- Form Tambah/Edit Koordinator -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><?php echo $koordinator_to_edit ? 'Edit Koordinator' : 'Tambah Koordinator Baru'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $koordinator_to_edit ? 'edit' : 'add'; ?>">
                    <?php if ($koordinator_to_edit): ?>
                        <input type="hidden" name="user_id" value="<?php echo $koordinator_to_edit['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo $koordinator_to_edit ? htmlspecialchars($koordinator_to_edit['name']) : ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo $koordinator_to_edit ? htmlspecialchars($koordinator_to_edit['email']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="posyandu_id" class="form-label">Posyandu</label>
                            <select class="form-select" id="posyandu_id" name="posyandu_id" required>
                                <option value="">Pilih Posyandu</option>
                                <?php foreach ($posyandus as $posyandu): ?>
                                    <option value="<?php echo $posyandu['id']; ?>" 
                                        <?php echo ($koordinator_to_edit && $koordinator_to_edit['posyandu_id'] == $posyandu['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($posyandu['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">
                                <?php echo $koordinator_to_edit ? 'Password Baru (Kosongkan jika tidak ingin diubah)' : 'Password'; ?>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?php echo $koordinator_to_edit ? '' : 'required'; ?>>
                        </div>
                    </div>
                    
                    <?php if ($koordinator_to_edit): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       value="1" <?php echo $koordinator_to_edit['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <?php echo $koordinator_to_edit ? 'Perbarui Koordinator' : 'Tambah Koordinator'; ?>
                    </button>
                    
                    <?php if ($koordinator_to_edit): ?>
                        <a href="manajemen_koordinator.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Daftar Koordinator -->
        <div class="card">
            <div class="card-header">
                <h5>Daftar Koordinator</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-primary">
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Posyandu</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($koordinators) > 0): ?>
                                <?php foreach ($koordinators as $koordinator): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($koordinator['name']); ?></td>
                                        <td><?php echo htmlspecialchars($koordinator['email']); ?></td>
                                        <td><?php echo htmlspecialchars($koordinator['posyandu_name'] ?? 'Tidak ada posyandu'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $koordinator['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo $koordinator['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="manajemen_koordinator.php?edit=<?php echo $koordinator['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            
                                            <form method="POST" action="" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus koordinator ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $koordinator['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Tidak ada koordinator ditemukan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../footer.php'; ?>