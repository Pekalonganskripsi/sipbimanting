<?php
require_once '../includes/config.php';
require_once '../auth/middleware.php';
require_role('pkm');

$message = '';
$error = '';

// Handle form submission untuk tambah/edit posyandu
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            // Tambah posyandu baru
            $name = trim($_POST['name']);
            $address = trim($_POST['address']);
            $village = trim($_POST['village']);
            $district = trim($_POST['district']);
            $regency = trim($_POST['regency']);
            $province = trim($_POST['province']);

            // Validasi
            if (empty($name)) {
                $error = 'Nama posyandu harus diisi';
            } else {
                // Cek apakah nama posyandu sudah ada
                $check_stmt = $pdo->prepare("SELECT id FROM posyandu WHERE name = ?");
                $check_stmt->execute([$name]);
                if ($check_stmt->rowCount() > 0) {
                    $error = 'Nama posyandu sudah digunakan';
                } else {
                    // Insert ke database
                    $stmt = $pdo->prepare("INSERT INTO posyandu (name, address, village, district, regency, province) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$name, $address, $village, $district, $regency, $province])) {
                        $message = 'Posyandu berhasil ditambahkan';
                    } else {
                        $error = 'Gagal menambahkan posyandu';
                    }
                }
            }
        } elseif ($_POST['action'] == 'edit') {
            // Edit posyandu
            $posyandu_id = (int)$_POST['posyandu_id'];
            $name = trim($_POST['name']);
            $address = trim($_POST['address']);
            $village = trim($_POST['village']);
            $district = trim($_POST['district']);
            $regency = trim($_POST['regency']);
            $province = trim($_POST['province']);

            // Validasi
            if (empty($name)) {
                $error = 'Nama posyandu harus diisi';
            } else {
                // Cek apakah nama posyandu digunakan oleh posyandu lain
                $check_stmt = $pdo->prepare("SELECT id FROM posyandu WHERE name = ? AND id != ?");
                $check_stmt->execute([$name, $posyandu_id]);
                if ($check_stmt->rowCount() > 0) {
                    $error = 'Nama posyandu sudah digunakan oleh posyandu lain';
                } else {
                    // Update ke database
                    $stmt = $pdo->prepare("UPDATE posyandu SET name = ?, address = ?, village = ?, district = ?, regency = ?, province = ? WHERE id = ?");
                    if ($stmt->execute([$name, $address, $village, $district, $regency, $province, $posyandu_id])) {
                        $message = 'Posyandu berhasil diperbarui';
                    } else {
                        $error = 'Gagal memperbarui posyandu';
                    }
                }
            }
        } elseif ($_POST['action'] == 'delete') {
            // Hapus posyandu
            $posyandu_id = (int)$_POST['posyandu_id'];

            // Cek apakah posyandu masih memiliki user terkait
            $check_users_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE posyandu_id = ?");
            $check_users_stmt->execute([$posyandu_id]);
            $user_count = $check_users_stmt->fetchColumn();

            if ($user_count > 0) {
                $error = 'Tidak bisa menghapus posyandu karena masih memiliki kader atau koordinator terkait';
            } else {
                $stmt = $pdo->prepare("DELETE FROM posyandu WHERE id = ?");
                if ($stmt->execute([$posyandu_id])) {
                    $message = 'Posyandu berhasil dihapus';
                } else {
                    $error = 'Gagal menghapus posyandu';
                }
            }
        }
    }
}

// Ambil semua posyandu
$stmt = $pdo->query("SELECT * FROM posyandu ORDER BY name");
$posyandus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jika edit, ambil data posyandu yang dipilih
$posyandu_to_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $pdo->prepare("SELECT * FROM posyandu WHERE id = ?");
    $edit_stmt->execute([$edit_id]);
    $posyandu_to_edit = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

$title = 'Manajemen Posyandu - SIP-BIMANTING';
include '../header.php';
?>
        <h2 class="mb-4">Manajemen Posyandu</h2>
        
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
        
        <!-- Form Tambah/Edit Posyandu -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><?php echo $posyandu_to_edit ? 'Edit Posyandu' : 'Tambah Posyandu Baru'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $posyandu_to_edit ? 'edit' : 'add'; ?>">
                    <?php if ($posyandu_to_edit): ?>
                        <input type="hidden" name="posyandu_id" value="<?php echo $posyandu_to_edit['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Posyandu</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['name']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="village" class="form-label">Desa/Kelurahan</label>
                            <input type="text" class="form-control" id="village" name="village" 
                                   value="<?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['village']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="district" class="form-label">Kecamatan</label>
                            <input type="text" class="form-control" id="district" name="district" 
                                   value="<?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['district']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="regency" class="form-label">Kabupaten/Kota</label>
                            <input type="text" class="form-control" id="regency" name="regency" 
                                   value="<?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['regency']) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="province" class="form-label">Provinsi</label>
                            <input type="text" class="form-control" id="province" name="province" 
                                   value="<?php echo $posyandu_to_edit ? htmlspecialchars($posyandu_to_edit['province']) : ''; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <?php echo $posyandu_to_edit ? 'Perbarui Posyandu' : 'Tambah Posyandu'; ?>
                    </button>
                    
                    <?php if ($posyandu_to_edit): ?>
                        <a href="manajemen_posyandu.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Daftar Posyandu -->
        <div class="card">
            <div class="card-header">
                <h5>Daftar Posyandu</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-primary">
                            <tr>
                                <th>Nama</th>
                                <th>Alamat</th>
                                <th>Desa/Kelurahan</th>
                                <th>Kecamatan</th>
                                <th>Kabupaten/Kota</th>
                                <th>Provinsi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($posyandus) > 0): ?>
                                <?php foreach ($posyandus as $posyandu): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($posyandu['name']); ?></td>
                                        <td><?php echo htmlspecialchars($posyandu['address']); ?></td>
                                        <td><?php echo htmlspecialchars($posyandu['village']); ?></td>
                                        <td><?php echo htmlspecialchars($posyandu['district']); ?></td>
                                        <td><?php echo htmlspecialchars($posyandu['regency']); ?></td>
                                        <td><?php echo htmlspecialchars($posyandu['province']); ?></td>
                                        <td>
                                            <a href="manajemen_posyandu.php?edit=<?php echo $posyandu['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            
                                            <form method="POST" action="" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus posyandu ini? Data kader dan form terkait juga akan dihapus.')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="posyandu_id" value="<?php echo $posyandu['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada posyandu ditemukan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../footer.php'; ?>