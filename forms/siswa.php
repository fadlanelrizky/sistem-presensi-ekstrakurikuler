<?php
include 'config.php';

// Pastikan session sudah ada jika diperlukan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$stmt = $pdo->query("SELECT id_kelas, nama_kelas FROM tb_kelas ORDER BY jenjang, jurusan, nama_kelas");
$kelas = $stmt->fetchAll();

// Proses Tambah Siswa
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_siswa'])) {
        $nis = trim($_POST['nis']);
        $nama = trim($_POST['nama']);
        $jk = trim($_POST['jk']);
        $id_kelas = trim($_POST['id_kelas']);
        $password = trim($_POST['password']);
        
        // Validasi input
        if (empty($nis) || empty($nama) || empty($jk) || empty($id_kelas) || empty($password)) {
            echo "<script>
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan!',
                        text: 'Semua field harus diisi!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#1e40af'
                    });
                  </script>";
        } else {
            // Cek apakah NIS sudah ada
            $stmt = $pdo->prepare("SELECT nis FROM tb_siswa WHERE nis = ?");
            $stmt->execute([$nis]);
            
            if ($stmt->rowCount() > 0) {
                echo "<script>
                        Swal.fire({
                            icon: 'warning',
                            title: 'Peringatan!',
                            text: 'NIS tersebut sudah terdaftar!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        });
                      </script>";
            } else {
                try {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO tb_siswa (nis, nama, jk, id_kelas, password) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$nis, $nama, $jk, $id_kelas, $hashed_password]);
                    
                    echo "<script>
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Siswa berhasil ditambahkan!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php?page=siswa';
                            }
                        });
                    </script>";
                    exit();
                } catch (PDOException $e) {
                    echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan: " . addslashes($e->getMessage()) . "',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        });
                      </script>";
                }
            }
        }
    }
    
    // Proses Edit Siswa
    if (isset($_POST['edit_siswa'])) {
        $nis = $_POST['nis'];
        $nama = trim($_POST['nama']);
        $jk = trim($_POST['jk']);
        $id_kelas = trim($_POST['id_kelas']);
        $password = trim($_POST['password']);
        
        try {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tb_siswa SET nama = ?, jk = ?, id_kelas = ?, password = ? WHERE nis = ?");
                $stmt->execute([$nama, $jk, $id_kelas, $hashed_password, $nis]);
            } else {
                $stmt = $pdo->prepare("UPDATE tb_siswa SET nama = ?, jk = ?, id_kelas = ? WHERE nis = ?");
                $stmt->execute([$nama, $jk, $id_kelas, $nis]);
            }
            
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Data siswa berhasil diupdate!',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#1e40af'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'index.php?page=siswa';
                    }
                });
            </script>";
            exit();
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: 'Terjadi kesalahan: " . addslashes($e->getMessage()) . "',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#1e40af'
                });
              </script>";
        }
    }
    
    // Proses Nonaktifkan Siswa (Soft Delete)
    if (isset($_POST['delete_siswa'])) {
        $nis = $_POST['nis'];

        try {
            $stmt = $pdo->prepare("UPDATE tb_siswa SET status = 'nonaktif' WHERE nis = ?");
            $stmt->execute([$nis]);

            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Siswa berhasil dihapus!',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#1e40af'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'index.php?page=siswa';
                    }
                });
            </script>";
            exit();
        } catch (PDOException $e) {
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: 'Terjadi kesalahan: " . addslashes($e->getMessage()) . "',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#1e40af'
                });
              </script>";
        }
    }
}

// Handle search & filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_kelas = isset($_GET['filter_kelas']) ? $_GET['filter_kelas'] : '';
$page_num = isset($_GET['page_num']) ? max(1, intval($_GET['page_num'])) : 1;
$per_page = isset($_GET['per_page']) ? max(5, intval($_GET['per_page'])) : 15;

// Query dasar dengan join ke tabel kelas
$sql = "SELECT s.nis, s.nama, s.jk, k.nama_kelas 
        FROM tb_siswa s 
        JOIN tb_kelas k ON s.id_kelas = k.id_kelas
        WHERE s.status = 'aktif'";

$count_sql = "SELECT COUNT(*) as total FROM tb_siswa s JOIN tb_kelas k ON s.id_kelas = k.id_kelas WHERE s.status = 'aktif'";

$params = [];

// Tambahkan kondisi search jika ada
if (!empty($search)) {
    $searchCondition = " AND (s.nis LIKE :search OR s.nama LIKE :search OR k.nama_kelas LIKE :search)";
    $sql .= $searchCondition;
    $count_sql .= $searchCondition;
    $params[':search'] = '%' . $search . '%';
}

if (!empty($filter_kelas)) {
    $kelasCondition = " AND s.id_kelas = :filter_kelas";
    $sql .= $kelasCondition;
    $count_sql .= $kelasCondition;
    $params[':filter_kelas'] = $filter_kelas;
}

$sql .= " ORDER BY s.nis ASC";

// Hitung total data
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Hitung total halaman
$total_pages = ceil($total / $per_page);

// Tambahkan limit untuk pagination
$offset = ($page_num - 1) * $per_page;
$sql .= " LIMIT " . (int)$offset . ", " . (int)$per_page;

// Eksekusi query utama
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswa = $stmt->fetchAll();

// Fungsi untuk menampilkan jenis kelamin
function displayJK($jk) {
    return $jk == 'L' ? 'Laki-laki' : 'Perempuan';
}

// Fungsi untuk menghasilkan link pagination dengan parameter yang ada
function generatePaginationLink($p_num) {
    $currentParams = $_GET;
    $currentParams['page_num'] = $p_num;
    return 'index.php?' . http_build_query($currentParams);
}
?>

<style>
    :root {
        --pr:        #1e40af;
        --pr-dark:   #1e3a8a;
        --pr-light:  #3b82f6;
        --accent:    #60a5fa;
        --text-main: #1e293b;
        --text-muted:#64748b;
        --bg:        #f0f4f8;
        --border:    #e2e8f0;
        --radius:    12px;
        --shadow:    0 4px 20px rgba(0,0,0,0.05);
        --transition:all 0.3s cubic-bezier(0.4,0,0.2,1);
    }

    .card {
        background: white;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    
    .card-body { padding: 24px; }

    .card-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-title i { color: var(--pr); }

    .btn-primary {
        background: var(--pr);
        border: none;
        border-radius: 8px;
        padding: 9px 18px;
        font-weight: 500;
        transition: var(--transition);
        color: white;
    }
    .btn-primary:hover {
        background: var(--pr-dark);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30,64,175,0.3);
        color: white;
    }

    .form-control, .form-select {
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 10px 14px;
        transition: var(--transition);
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--pr-light);
        box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
    }

    .table {
        margin-top: 10px;
        border-collapse: separate;
        border-spacing: 0 6px;
    }
    .table thead th {
        background: #f8fafc;
        border: none;
        color: var(--text-muted);
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 12px 16px;
    }
    .table tbody tr {
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
        transition: var(--transition);
        border-radius: 8px;
    }
    .table tbody tr:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        background: white;
    }
    .table td {
        vertical-align: middle;
        padding: 14px 16px;
        border: none;
        border-top: 1px solid #f1f5f9;
        border-bottom: 1px solid #f1f5f9;
        color: var(--text-main);
        font-size: 0.9rem;
    }
    .table td:first-child { border-left: 1px solid #f1f5f9; border-radius: 8px 0 0 8px; }
    .table td:last-child  { border-right: 1px solid #f1f5f9; border-radius: 0 8px 8px 0; }

    .btn-warning, .btn-info, .btn-danger { border-radius: 6px; padding: 6px 12px; }
    .btn-warning { background: #f59e0b; border: none; color: white; }
    .btn-info    { background: #0ea5e9; border: none; color: white; }
    
    .pagination .page-link {
        border-radius: 6px;
        margin: 0 4px;
        color: var(--pr);
        border: 1px solid var(--border);
    }
    .pagination .page-item.active .page-link {
        background: var(--pr); border-color: var(--pr); color: white;
    }
    
    .modal-content { border-radius: 12px; border: none; }
    .modal-header {
        background: var(--pr);
        color: white;
        border-radius: 12px 12px 0 0;
    }
    .modal-header .btn-close { filter: invert(1); }
</style>

<div class="container-fluid px-4 py-3">
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title"><i class="fas fa-users"></i> Manajemen Siswa</h5>
            
            <button type="button" class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addSiswaModal">
                <i class="fas fa-plus"></i> Tambah Siswa Baru
            </button>

            <!-- Search & Filter Form -->
            <form method="GET" class="row g-2 mb-4 align-items-center">
                <input type="hidden" name="page" value="siswa">
                <div class="col-md-5 col-sm-12">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Cari NIS / Nama..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-4 col-sm-8">
                    <select class="form-select" name="filter_kelas">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelas as $k): ?>
                            <option value="<?= $k['id_kelas'] ?>" <?= ($filter_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-4 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">Cari</button>
                    <?php if (!empty($search) || !empty($filter_kelas)): ?>
                        <a href="index.php?page=siswa" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($siswa)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada data ditemukan</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($siswa as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 + $offset ?></td>
                                <td><strong><?= htmlspecialchars($item['nis']) ?></strong></td>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= htmlspecialchars($item['jk']) ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= htmlspecialchars($item['nama_kelas']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $item['nis'] ?>" title="Edit">
                                            <i class="fas fa-edit text-white"></i>
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?= $item['nis'] ?>" title="Detail">
                                            <i class="fas fa-eye text-white"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap">
                <div class="text-muted small mb-2 mb-md-0">
                    Menampilkan <?= $offset + 1 ?> - <?= min($offset + $per_page, $total) ?> dari <?= $total ?> data
                </div>
                <nav>
                    <ul class="pagination mb-0">
                        <li class="page-item <?= $page_num <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= generatePaginationLink($page_num - 1) ?>"><i class="fas fa-chevron-left"></i></a>
                        </li>
                        
                        <?php
                        $start_page = max(1, $page_num - 2);
                        $end_page = min($total_pages, $start_page + 4);
                        if ($end_page - $start_page < 4) { $start_page = max(1, $end_page - 4); }
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <li class="page-item <?= $i == $page_num ? 'active' : '' ?>">
                                <a class="page-link" href="<?= generatePaginationLink($i) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $page_num >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= generatePaginationLink($page_num + 1) ?>"><i class="fas fa-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Tambah Siswa -->
<div class="modal fade" id="addSiswaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Siswa Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">NIS</label>
                        <input type="text" class="form-control" name="nis" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Jenis Kelamin</label>
                        <select class="form-select" name="jk" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Kelas</label>
                        <select class="form-select" name="id_kelas" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($kelas as $k): ?>
                                <option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="add_siswa" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit & Detail -->
<?php foreach ($siswa as $item): 
    $stmt = $pdo->prepare("SELECT * FROM tb_siswa WHERE nis = ?");
    $stmt->execute([$item['nis']]);
    $siswa_detail = $stmt->fetch();
    
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tb_peserta_ekstra WHERE nis = ?");
    $stmt2->execute([$item['nis']]);
    $jumlah_ekstra = $stmt2->fetchColumn();
?>
<!-- Edit Modal -->
<div class="modal fade" id="editModal<?= $item['nis'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="nis" value="<?= $item['nis'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">NIS</label>
                        <input type="text" class="form-control bg-light" value="<?= $siswa_detail['nis'] ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($siswa_detail['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Jenis Kelamin</label>
                        <select class="form-select" name="jk" required>
                            <option value="L" <?= ($siswa_detail['jk'] == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= ($siswa_detail['jk'] == 'P') ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Kelas</label>
                        <select class="form-select" name="id_kelas" required>
                            <?php foreach ($kelas as $k): ?>
                                <option value="<?= $k['id_kelas'] ?>" <?= ($k['id_kelas'] == $siswa_detail['id_kelas']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" class="form-control" name="password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="edit_siswa" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal<?= $item['nis'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-borderless table-sm">
                    <tr><td width="150" class="text-muted">NIS</td><td>: <strong><?= $siswa_detail['nis'] ?></strong></td></tr>
                    <tr><td class="text-muted">Nama Lengkap</td><td>: <?= htmlspecialchars($siswa_detail['nama']) ?></td></tr>
                    <tr><td class="text-muted">Jenis Kelamin</td><td>: <?= displayJK($siswa_detail['jk']) ?></td></tr>
                    <tr><td class="text-muted">Kelas</td><td>: <?= htmlspecialchars($item['nama_kelas']) ?></td></tr>
                    <tr><td class="text-muted">Jml. Ekstrakurikuler</td><td>: <span class="badge bg-primary rounded-pill"><?= $jumlah_ekstra ?></span></td></tr>
                </table>
            </div>
            <div class="modal-footer justify-content-between">
                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus siswa ini?');">
                    <input type="hidden" name="nis" value="<?= $item['nis'] ?>">
                    <button type="submit" name="delete_siswa" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Hapus Siswa</button>
                </form>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
    document.getElementById('addSiswaModal').addEventListener('hidden.bs.modal', function () {
        this.querySelector('form').reset();
    });
</script>