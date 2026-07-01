<?php
include 'config.php';

// Pastikan session sudah ada jika diperlukan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proses Tambah Kelas
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_kelas'])) {
        $jenjang = trim($_POST['jenjang']);
        $jurusan = trim($_POST['jurusan']);
        $nama_kelas = trim($_POST['nama_kelas']);
        
        // Validasi input
        if (empty($jenjang) || empty($jurusan) || empty($nama_kelas)) {
            echo "<script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Semua field harus diisi!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#1e40af'
                    });
                  </script>";
        } else {
            // Cek apakah kelas sudah ada
            $stmt = $pdo->prepare("SELECT id_kelas FROM tb_kelas WHERE jenjang = ? AND jurusan = ? AND nama_kelas = ?");
            $stmt->execute([$jenjang, $jurusan, $nama_kelas]);
            
            if ($stmt->rowCount() > 0) {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Kelas dengan kombinasi tersebut sudah ada!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        });
                      </script>";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO tb_kelas (jenjang, jurusan, nama_kelas) VALUES (?, ?, ?)");
                    $input = $stmt->execute([$jenjang, $jurusan, $nama_kelas]);
                    
                    if ($input) {
                        echo "<script>
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: 'Kelas berhasil ditambahkan!',
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#1e40af'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        window.location.href = 'index.php?page=kelas';
                                    }
                                });
                              </script>";
                    }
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
    
    // Proses Edit Kelas
    if (isset($_POST['edit_kelas'])) {
        $id_kelas = $_POST['id_kelas'];
        $jenjang = trim($_POST['jenjang']);
        $jurusan = trim($_POST['jurusan']);
        $nama_kelas = trim($_POST['nama_kelas']);
        
        // Validasi input
        if (empty($jenjang) || empty($jurusan) || empty($nama_kelas)) {
            echo "<script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Semua field harus diisi!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#1e40af'
                    });
                  </script>";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE tb_kelas SET jenjang = ?, jurusan = ?, nama_kelas = ? WHERE id_kelas = ?");
                $input = $stmt->execute([$jenjang, $jurusan, $nama_kelas, $id_kelas]);
                
                if ($input) {
                    echo "<script>
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Data kelas berhasil diupdate!',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#1e40af'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = 'index.php?page=kelas';
                                }
                            });
                          </script>";
                }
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
    
    // Proses Hapus Kelas
    if (isset($_POST['delete_kelas'])) {
        $id_kelas = $_POST['id_kelas'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM tb_kelas WHERE id_kelas = ?");
            $input = $stmt->execute([$id_kelas]);
            
            if ($input) {
                echo "<script>
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Kelas berhasil dihapus!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php?page=kelas';
                            }
                        });
                      </script>";
            }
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
$search         = isset($_GET['search']) ? $_GET['search'] : '';
$filter_jenjang = isset($_GET['filter_jenjang']) ? $_GET['filter_jenjang'] : '';
$filter_jurusan = isset($_GET['filter_jurusan']) ? $_GET['filter_jurusan'] : '';

// Query dasar
$sql = "SELECT id_kelas, jenjang, jurusan, nama_kelas FROM tb_kelas WHERE 1=1";
$params = [];

// Tambahkan kondisi filter
if (!empty($search)) {
    $sql .= " AND (jenjang LIKE :search OR jurusan LIKE :search OR nama_kelas LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($filter_jenjang)) {
    $sql .= " AND jenjang = :filter_jenjang";
    $params[':filter_jenjang'] = $filter_jenjang;
}
if (!empty($filter_jurusan)) {
    $sql .= " AND jurusan = :filter_jurusan";
    $params[':filter_jurusan'] = $filter_jurusan;
}

$sql .= " ORDER BY jenjang ASC, jurusan ASC, nama_kelas ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kelas = $stmt->fetchAll();

// Fungsi untuk menentukan warna badge berdasarkan jurusan
function getJurusanColor($jurusan) {
    switch ($jurusan) {
        case 'AKL':  return 'bg-primary';   // Biru
        case 'MPLB': return 'bg-success';   // Hijau
        case 'PM':   return 'bg-warning text-dark'; // Kuning
        case 'PPLG': return 'bg-danger';    // Merah
        default:     return 'bg-secondary'; // Abu-abu
    }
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
    .btn-danger  { background: #ef4444; border: none; color: white; }
    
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
            <h5 class="card-title"><i class="fas fa-school"></i> Manajemen Kelas</h5>
            
            <button type="button" class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addKelasModal">
                <i class="fas fa-plus"></i> Tambah Kelas Baru
            </button>

            <!-- Search & Filter Form -->
            <form method="GET" class="row g-2 mb-4 align-items-center">
                <input type="hidden" name="page" value="kelas">
                
                <div class="col-md-4 col-sm-12">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Cari Kelas..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <select class="form-select" name="filter_jenjang">
                        <option value="">Semua Jenjang</option>
                        <option value="10" <?= ($filter_jenjang == '10') ? 'selected' : '' ?>>10</option>
                        <option value="11" <?= ($filter_jenjang == '11') ? 'selected' : '' ?>>11</option>
                        <option value="12" <?= ($filter_jenjang == '12') ? 'selected' : '' ?>>12</option>
                    </select>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <select class="form-select" name="filter_jurusan">
                        <option value="">Semua Jurusan</option>
                        <option value="AKL" <?= ($filter_jurusan == 'AKL') ? 'selected' : '' ?>>AKL</option>
                        <option value="MPLB" <?= ($filter_jurusan == 'MPLB') ? 'selected' : '' ?>>MPLB</option>
                        <option value="PM" <?= ($filter_jurusan == 'PM') ? 'selected' : '' ?>>PM</option>
                        <option value="PPLG" <?= ($filter_jurusan == 'PPLG') ? 'selected' : '' ?>>PPLG</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-12 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">Cari</button>
                    <?php if (!empty($search) || !empty($filter_jenjang) || !empty($filter_jurusan)): ?>
                        <a href="index.php?page=kelas" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenjang</th>
                            <th>Jurusan</th>
                            <th>Nama Kelas</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kelas)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada data ditemukan</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($kelas as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><strong><?= htmlspecialchars($item['jenjang']) ?></strong></td>
                                <td>
                                    <span class="badge <?= getJurusanColor($item['jurusan']) ?> px-2 py-1">
                                        <?= htmlspecialchars($item['jurusan']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($item['nama_kelas']) ?></td>
                                <td class="text-center">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $item['id_kelas'] ?>" title="Edit">
                                            <i class="fas fa-edit text-white"></i>
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?= $item['id_kelas'] ?>" title="Detail">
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
        </div>
    </div>
</div>

<!-- Modal Tambah Kelas -->
<div class="modal fade" id="addKelasModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kelas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Jenjang</label>
                        <select class="form-select" name="jenjang" required>
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="10">10</option>
                            <option value="11">11</option>
                            <option value="12">12</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Jurusan</label>
                        <select class="form-select" name="jurusan" required>
                            <option value="">-- Pilih Jurusan --</option>
                            <option value="AKL">AKL</option>
                            <option value="MPLB">MPLB</option>
                            <option value="PM">PM</option>
                            <option value="PPLG">PPLG</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nama Kelas (Contoh: X PPLG 1)</label>
                        <input type="text" class="form-control" name="nama_kelas" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="add_kelas" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit & Detail -->
<?php foreach ($kelas as $item): 
    $stmt = $pdo->prepare("SELECT COUNT(*) as jumlah_siswa FROM tb_siswa WHERE id_kelas = ?");
    $stmt->execute([$item['id_kelas']]);
    $jumlah_siswa = $stmt->fetchColumn();
?>
<!-- Edit Modal -->
<div class="modal fade" id="editModal<?= $item['id_kelas'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_kelas" value="<?= $item['id_kelas'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label required">Jenjang</label>
                        <select class="form-select" name="jenjang" required>
                            <option value="10" <?= ($item['jenjang'] == '10') ? 'selected' : '' ?>>10</option>
                            <option value="11" <?= ($item['jenjang'] == '11') ? 'selected' : '' ?>>11</option>
                            <option value="12" <?= ($item['jenjang'] == '12') ? 'selected' : '' ?>>12</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Jurusan</label>
                        <select class="form-select" name="jurusan" required>
                            <option value="AKL" <?= ($item['jurusan'] == 'AKL') ? 'selected' : '' ?>>AKL</option>
                            <option value="MPLB" <?= ($item['jurusan'] == 'MPLB') ? 'selected' : '' ?>>MPLB</option>
                            <option value="PM" <?= ($item['jurusan'] == 'PM') ? 'selected' : '' ?>>PM</option>
                            <option value="PPLG" <?= ($item['jurusan'] == 'PPLG') ? 'selected' : '' ?>>PPLG</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nama Kelas</label>
                        <input type="text" class="form-control" name="nama_kelas" value="<?= htmlspecialchars($item['nama_kelas']) ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="edit_kelas" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal<?= $item['id_kelas'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-borderless table-sm">
                    <tr><td width="120" class="text-muted">Jenjang</td><td>: <strong><?= $item['jenjang'] ?></strong></td></tr>
                    <tr><td class="text-muted">Jurusan</td><td>: <span class="badge <?= getJurusanColor($item['jurusan']) ?>"><?= htmlspecialchars($item['jurusan']) ?></span></td></tr>
                    <tr><td class="text-muted">Nama Kelas</td><td>: <?= htmlspecialchars($item['nama_kelas']) ?></td></tr>
                    <tr><td class="text-muted">Jumlah Siswa</td><td>: <span class="badge bg-primary rounded-pill"><?= $jumlah_siswa ?></span></td></tr>
                </table>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-danger btn-sm delete-kelas-btn" data-id="<?= $item['id_kelas'] ?>" data-jumlah="<?= $jumlah_siswa ?>">
                    <i class="fas fa-trash"></i> Hapus Kelas
                </button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
    document.getElementById('addKelasModal').addEventListener('hidden.bs.modal', function () {
        this.querySelector('form').reset();
    });

    // SweetAlert2 confirmation for delete
    document.querySelectorAll('.delete-kelas-btn').forEach(button => {
        button.addEventListener('click', function() {
            const idKelas = this.getAttribute('data-id');
            const jumlahSiswa = parseInt(this.getAttribute('data-jumlah'));
            const message = jumlahSiswa > 0 
                ? 'Peringatan: Kelas ini mempunyai <b>' + jumlahSiswa + ' siswa</b> terdaftar.<br>Pastikan Anda menghapus siswa terlebih dahulu atau ini akan merusak relasi data.'
                : 'Apakah Anda yakin ingin menghapus kelas ini?';

            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Hapus',
                html: message,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1e40af',
                cancelButtonColor: '#ef4444'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';
                    form.innerHTML = `
                        <input type="hidden" name="delete_kelas" value="1">
                        <input type="hidden" name="id_kelas" value="${idKelas}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
</script>