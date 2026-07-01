<?php
require_once 'config.php';

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek session admin
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'admin') {
    echo '<script>window.location.href = "login.php";</script>';
    exit;
}

// Fungsi untuk memeriksa tabrakan jadwal
function cekTabrakanJadwal($pdo, $nis, $id_ekstra_baru) {
    // Ambil data ekstra baru
    $stmt = $pdo->prepare("SELECT hari, jam_mulai, jam_selesai FROM tb_ekstrakurikuler WHERE id_ekstra = ?");
    $stmt->execute([$id_ekstra_baru]);
    $ekstra_baru = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ekstra_baru) return false;
    
    // Ambil semua ekstra yang sudah diikuti siswa
    $stmt = $pdo->prepare("
        SELECT e.id_ekstra, e.nama_ekstra, e.hari, e.jam_mulai, e.jam_selesai 
        FROM tb_peserta_ekstra pe 
        JOIN tb_ekstrakurikuler e ON pe.id_ekstra = e.id_ekstra 
        WHERE pe.nis = ?
    ");
    $stmt->execute([$nis]);
    $ekstra_siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cek tabrakan untuk setiap ekstra yang sudah diikuti
    foreach ($ekstra_siswa as $ekstra) {
        if ($ekstra['hari'] === $ekstra_baru['hari']) {
            $mulai_lama = strtotime($ekstra['jam_mulai']);
            $selesai_lama = strtotime($ekstra['jam_selesai']);
            $mulai_baru = strtotime($ekstra_baru['jam_mulai']);
            $selesai_baru = strtotime($ekstra_baru['jam_selesai']);
            
            if (($mulai_baru >= $mulai_lama && $mulai_baru < $selesai_lama) ||
                ($selesai_baru > $mulai_lama && $selesai_baru <= $selesai_lama) ||
                ($mulai_baru <= $mulai_lama && $selesai_baru >= $selesai_lama)) {
                return [
                    'tabrakan' => true,
                    'ekstra_lama' => $ekstra['nama_ekstra'],
                    'hari' => $ekstra['hari'],
                    'jam_lama' => date('H:i', $mulai_lama) . ' - ' . date('H:i', $selesai_lama),
                    'jam_baru' => date('H:i', $mulai_baru) . ' - ' . date('H:i', $selesai_baru)
                ];
            }
        }
    }
    
    return ['tabrakan' => false];
}

// Fungsi CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Hapus anggota individual
    if (isset($_POST['hapus_anggota'])) {
        $nis = $_POST['nis'];
        $id_ekstra = $_POST['id_ekstra'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM tb_peserta_ekstra WHERE nis = ? AND id_ekstra = ?");
            $success = $stmt->execute([$nis, $id_ekstra]);
            
            if ($success) {
                echo "<script>
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Anggota berhasil dihapus!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#1e40af'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location = 'index.php?page=anggota&id_ekstra=$id_ekstra&view=total';
                            }
                        });
                      </script>";
            }
            exit;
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
    
    // Batch update anggota
    if (isset($_POST['batch_update'])) {
        $id_ekstra = $_POST['id_ekstra'];
        $selected_siswa = isset($_POST['siswa_terpilih']) ? $_POST['siswa_terpilih'] : [];
        $tgl_daftar = date('Y-m-d');
        
        try {
            $pdo->beginTransaction();
            
            // Hapus semua anggota ekstra ini terlebih dahulu
            $stmt = $pdo->prepare("DELETE FROM tb_peserta_ekstra WHERE id_ekstra = ?");
            $stmt->execute([$id_ekstra]);
            
            // Tambahkan anggota yang terpilih dengan validasi tabrakan
            if (!empty($selected_siswa)) {
                $siswa_bermasalah = [];
                
                $stmt = $pdo->prepare("INSERT INTO tb_peserta_ekstra (nis, id_ekstra, tgl_daftar) VALUES (?, ?, ?)");
                foreach ($selected_siswa as $nis) {
                    $tabrakan = cekTabrakanJadwal($pdo, $nis, $id_ekstra);
                    
                    if ($tabrakan['tabrakan']) {
                        $siswa_bermasalah[] = [
                            'nis' => $nis,
                            'alasan' => "Tabrakan jadwal dengan " . $tabrakan['ekstra_lama'] . 
                                        " pada hari " . $tabrakan['hari'] . 
                                        " (" . $tabrakan['jam_lama'] . " vs " . $tabrakan['jam_baru'] . ")"
                        ];
                        continue; 
                    }
                    
                    if (!$stmt->execute([$nis, $id_ekstra, $tgl_daftar])) {
                        throw new Exception("Gagal menambahkan anggota dengan NIS: $nis");
                    }
                }
                
                if (!empty($siswa_bermasalah)) {
                    $_SESSION['warning'] = "Beberapa siswa tidak dapat ditambahkan karena jadwal bertabrakan:";
                    $_SESSION['siswa_bermasalah'] = $siswa_bermasalah;
                }
            }
            
            $pdo->commit();
            echo "<script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Anggota ekstrakurikuler berhasil diperbarui!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#1e40af'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location = 'index.php?page=anggota&id_ekstra=$id_ekstra&view=tambah';
                        }
                    });
                  </script>";
        } catch (Exception $e) {
            $pdo->rollBack();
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
        exit;
    }
}

// Ambil data ekstrakurikuler
$stmt = $pdo->query("SELECT * FROM tb_ekstrakurikuler");
$ekstra_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data kelas untuk filter
$stmt = $pdo->query("SELECT * FROM tb_kelas ORDER BY jenjang, jurusan, nama_kelas");
$kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data ekstra tertentu jika dipilih
$selected_ekstra = null;
$anggota_ekstra = [];
$all_siswa = [];
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'total';
$id_ekstra = isset($_GET['id_ekstra']) ? $_GET['id_ekstra'] : '';

if ($id_ekstra) {
    $stmt = $pdo->prepare("SELECT * FROM tb_ekstrakurikuler WHERE id_ekstra = ?");
    $stmt->execute([$id_ekstra]);
    $selected_ekstra = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_ekstra) {
        if ($view_mode === 'total') {
            $kelas_filter = isset($_GET['kelas_filter']) ? $_GET['kelas_filter'] : '';
            
            $query = "
                SELECT s.nis, s.nama, s.jk, k.nama_kelas, pe.tgl_daftar 
                FROM tb_peserta_ekstra pe 
                JOIN tb_siswa s ON pe.nis = s.nis
                JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                WHERE pe.id_ekstra = ?
            ";
            $params = [$id_ekstra];
            
            if (!empty($kelas_filter)) {
                $query .= " AND k.id_kelas = ?";
                $params[] = $kelas_filter;
            }
            $query .= " ORDER BY k.jenjang, k.jurusan, k.nama_kelas, s.nama";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $anggota_ekstra = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        if ($view_mode === 'tambah') {
            $kelas_filter = isset($_GET['kelas_filter']) ? $_GET['kelas_filter'] : '';
            
            $query = "
                SELECT s.nis, s.nama, s.jk, k.nama_kelas,
                       CASE WHEN pe.nis IS NOT NULL THEN 1 ELSE 0 END as is_member
                FROM tb_siswa s 
                JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                LEFT JOIN tb_peserta_ekstra pe ON s.nis = pe.nis AND pe.id_ekstra = ?
                WHERE s.status = 'aktif'
            ";
            $params = [$id_ekstra];
            
            if (!empty($kelas_filter)) {
                $query .= " AND k.id_kelas = ?";
                $params[] = $kelas_filter;
            }
            $query .= " ORDER BY k.jenjang, k.jurusan, k.nama_kelas, s.nama";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $all_siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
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

    .btn-outline-primary {
        border-color: var(--pr-light);
        color: var(--pr);
    }
    .btn-outline-primary:hover, .btn-outline-primary.active {
        background: var(--pr);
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

    .alert { border-radius: 8px; }
    
    .ekstra-info-box {
        background: #f8fafc;
        border-left: 4px solid var(--pr);
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 24px;
    }

    .ekstra-info-box h4 {
        margin: 0 0 8px 0;
        font-weight: 700;
        color: var(--pr-dark);
    }
    .ekstra-info-box p {
        margin: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
    }

    .view-tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--border);
        padding-bottom: 16px;
    }
    .view-tabs a {
        text-decoration: none;
        padding: 8px 24px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: var(--transition);
    }
    .view-tabs a.active {
        background: var(--pr);
        color: white;
        box-shadow: 0 4px 12px rgba(30,64,175,0.3);
    }
    .view-tabs a:not(.active) {
        background: #f1f5f9;
        color: var(--text-muted);
    }
    .view-tabs a:not(.active):hover {
        background: #e2e8f0;
        color: var(--text-main);
    }
</style>

<div class="container-fluid px-4 py-3">
    
    <?php if (isset($_SESSION['warning'])): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <h5 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i> <?= $_SESSION['warning'] ?></h5>
            <ul class="mb-0 mt-2">
                <?php foreach ($_SESSION['siswa_bermasalah'] as $siswa): ?>
                    <li><strong>NIS <?= $siswa['nis'] ?></strong>: <?= $siswa['alasan'] ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php 
        unset($_SESSION['warning']);
        unset($_SESSION['siswa_bermasalah']);
        ?>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title"><i class="fas fa-users-cog"></i> Kelola Anggota Ekstrakurikuler</h5>
            
            <!-- Selector Ekstra Dropdown -->
            <form method="GET" class="row g-2 mb-4">
                <input type="hidden" name="page" value="anggota">
                <input type="hidden" name="view" value="<?= $view_mode ?>">
                <div class="col-md-6 col-sm-12">
                    <label class="form-label text-muted small fw-bold">Pilih Ekstrakurikuler:</label>
                    <select class="form-select" name="id_ekstra" onchange="this.form.submit()">
                        <option value="">-- Silakan Pilih Ekstrakurikuler --</option>
                        <?php foreach ($ekstra_list as $ek): ?>
                            <option value="<?= $ek['id_ekstra'] ?>" <?= ($id_ekstra == $ek['id_ekstra']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ek['nama_ekstra']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if (!$selected_ekstra): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-hand-pointer fa-3x mb-3" style="opacity: 0.2;"></i>
                    <p>Silakan pilih ekstrakurikuler dari dropdown di atas untuk mengelola anggotanya.</p>
                </div>
            <?php else: ?>

                <!-- Info Box Ekstra -->
                <div class="ekstra-info-box d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h4><?= htmlspecialchars($selected_ekstra['nama_ekstra']) ?></h4>
                        <p><i class="fas fa-calendar-alt me-1"></i> <?= $selected_ekstra['hari'] ?> &nbsp;|&nbsp; 
                           <i class="fas fa-clock me-1"></i> <?= date('H:i', strtotime($selected_ekstra['jam_mulai'])) ?> - <?= date('H:i', strtotime($selected_ekstra['jam_selesai'])) ?>
                        </p>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="view-tabs">
                    <a href="index.php?page=anggota&id_ekstra=<?= $id_ekstra ?>&view=total" class="<?= $view_mode === 'total' ? 'active' : '' ?>">
                        <i class="fas fa-list me-2"></i> Daftar Anggota
                    </a>
                    <a href="index.php?page=anggota&id_ekstra=<?= $id_ekstra ?>&view=tambah" class="<?= $view_mode === 'tambah' ? 'active' : '' ?>">
                        <i class="fas fa-user-plus me-2"></i> Tambah / Edit Anggota
                    </a>
                </div>

                <!-- Filter Kelas (muncul di kedua view) -->
                <form method="GET" class="row g-2 mb-4">
                    <input type="hidden" name="page" value="anggota">
                    <input type="hidden" name="id_ekstra" value="<?= $id_ekstra ?>">
                    <input type="hidden" name="view" value="<?= $view_mode ?>">
                    <div class="col-md-4 col-sm-12">
                        <select class="form-select" name="kelas_filter" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($kelas_list as $k): ?>
                                <option value="<?= $k['id_kelas'] ?>" <?= (isset($_GET['kelas_filter']) && $_GET['kelas_filter'] == $k['id_kelas']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

                <?php if ($view_mode === 'total'): ?>
                    <!-- View Total Anggota -->
                    <?php if (count($anggota_ekstra) > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>NIS</th>
                                        <th>Nama</th>
                                        <th>L/P</th>
                                        <th>Kelas</th>
                                        <th>Tgl Daftar</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($anggota_ekstra as $idx => $anggota): ?>
                                        <tr>
                                            <td><?= $idx + 1 ?></td>
                                            <td><strong><?= $anggota['nis'] ?></strong></td>
                                            <td><?= htmlspecialchars($anggota['nama']) ?></td>
                                            <td><?= $anggota['jk'] ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($anggota['nama_kelas']) ?></span></td>
                                            <td><?= date('d/m/Y', strtotime($anggota['tgl_daftar'])) ?></td>
                                            <td class="text-center">
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin mengeluarkan <?= htmlspecialchars($anggota['nama']) ?> dari ekstrakurikuler ini?');">
                                                    <input type="hidden" name="nis" value="<?= $anggota['nis'] ?>">
                                                    <input type="hidden" name="id_ekstra" value="<?= $id_ekstra ?>">
                                                    <button type="submit" name="hapus_anggota" class="btn btn-sm btn-danger px-3">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-users-slash fa-2x mb-2" style="opacity: 0.3;"></i>
                            <p>Belum ada anggota di ekstrakurikuler ini untuk kelas yang dipilih.</p>
                        </div>
                    <?php endif; ?>

                <?php elseif ($view_mode === 'tambah'): ?>
                    <!-- View Tambah Anggota -->
                    <form method="POST" id="batchForm">
                        <input type="hidden" name="id_ekstra" value="<?= $id_ekstra ?>">
                        
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAll()">Pilih Semua</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAll()">Batal Pilih</button>
                            </div>
                            <button type="submit" name="batch_update" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Anggota Terpilih
                            </button>
                        </div>

                        <?php if (count($all_siswa) > 0): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th width="50" class="text-center">
                                                <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll(this)">
                                            </th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_siswa as $siswa): 
                                            $tabrakan = cekTabrakanJadwal($pdo, $siswa['nis'], $id_ekstra);
                                            $punya_tabrakan = $tabrakan['tabrakan'] && !$siswa['is_member'];
                                        ?>
                                            <tr <?= $punya_tabrakan ? 'style="background: #fffbeb;"' : '' ?>>
                                                <td class="text-center">
                                                    <?php if ($punya_tabrakan): ?>
                                                        <i class="fas fa-exclamation-triangle text-warning" title="Jadwal Bertabrakan"></i>
                                                    <?php else: ?>
                                                        <input type="checkbox" name="siswa_terpilih[]" value="<?= $siswa['nis'] ?>" <?= $siswa['is_member'] ? 'checked' : '' ?> class="siswa-checkbox" style="transform: scale(1.2);">
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong><?= $siswa['nis'] ?></strong></td>
                                                <td>
                                                    <?= htmlspecialchars($siswa['nama']) ?>
                                                    <?php if ($punya_tabrakan): ?>
                                                        <div class="text-warning small" style="font-size: 0.75rem;"><i class="fas fa-info-circle"></i> Jadwal bentrok dengan ekstra lain</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($siswa['nama_kelas']) ?></span></td>
                                                <td>
                                                    <?php if ($siswa['is_member']): ?>
                                                        <span class="badge bg-success"><i class="fas fa-check"></i> Anggota</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Bukan Anggota</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <p>Tidak ada siswa ditemukan.</p>
                            </div>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function toggleAll(source) {
        const checkboxes = document.querySelectorAll('.siswa-checkbox');
        checkboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = source.checked;
        });
    }

    function selectAll() {
        document.getElementById('selectAllCheckbox').checked = true;
        toggleAll(document.getElementById('selectAllCheckbox'));
    }

    function deselectAll() {
        document.getElementById('selectAllCheckbox').checked = false;
        toggleAll(document.getElementById('selectAllCheckbox'));
    }
</script>