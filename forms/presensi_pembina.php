<?php
require_once 'config.php';

// SET TIMEZONE UNTUK WIB (Waktu Indonesia Barat)
date_default_timezone_set('Asia/Jakarta');

// Cek session pembina
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'pembina' || !isset($_SESSION['user'])) {
    echo "<script>window.location.href = 'login.php';</script>";
    exit();
}

$id_pembina = $_SESSION['user']['id_pembina'];
$nama_pembina = $_SESSION['user']['nama'];

// Ambil parameter id_ekstra
$id_ekstra = $_GET['id_ekstra'] ?? '';
if (empty($id_ekstra)) {
    echo "<script>window.location.href = 'index.php?page=dash_pembina';</script>";
    exit();
}

// Validasi ekstra diampu oleh pembina
$stmt = $pdo->prepare("SELECT * FROM tb_ekstrakurikuler WHERE id_pembina = ? AND id_ekstra = ?");
$stmt->execute([$id_pembina, $id_ekstra]);
$ekstra = $stmt->fetch();

if (!$ekstra) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke ekstrakurikuler ini";
    echo "<script>window.location.href = 'index.php?page=dash_pembina';</script>";
    exit();
}

// Data jadwal ekstra
$hari_ekstra = $ekstra['hari'];
$jam_mulai = $ekstra['jam_mulai'];
$jam_selesai = $ekstra['jam_selesai'];

// Mapping hari Indonesia ke Inggris
$hari_map = [
    'Senin' => 'Monday',
    'Selasa' => 'Tuesday',
    'Rabu' => 'Wednesday',
    'Kamis' => 'Thursday',
    'Jumat' => 'Friday',
    'Sabtu' => 'Saturday'
];

$hari_ekstra_inggris = $hari_map[$hari_ekstra] ?? '';

// WAKTU SEKARANG DI WIB
$current_datetime = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$current_date = $current_datetime->format('Y-m-d');
$current_time = $current_datetime->format('H:i:s');
$current_day = $current_datetime->format('l');

// Tanggal presensi - default hari ini
$selectedDate = $_GET['tanggal'] ?? $current_date;

// Validasi tanggal yang dipilih
$selectedDateTime = new DateTime($selectedDate, new DateTimeZone('Asia/Jakarta'));
$selectedDay = $selectedDateTime->format('l');

// PERBAIKAN: Hanya redirect jika hari yang dipilih BUKAN hari ekstra DAN tanggalnya BUKAN hari ini
if ($selectedDay !== $hari_ekstra_inggris && $selectedDate !== $current_date) {
    // Cari tanggal berikutnya yang sesuai dengan hari ekstra
    $next_ekstra_date = clone $current_datetime;
    while ($next_ekstra_date->format('l') !== $hari_ekstra_inggris) {
        $next_ekstra_date->modify('+1 day');
    }
    $redirect_date = $next_ekstra_date->format('Y-m-d');
    
    // PERBAIKAN: Hanya redirect jika tanggal yang diinginkan berbeda
    if ($redirect_date !== $selectedDate) {
        echo "<script>window.location.href = 'index.php?page=presensi&id_ekstra=$id_ekstra&tanggal=$redirect_date';</script>";
        exit();
    }
}

// Validasi waktu
$is_today = ($selectedDate === $current_date);
$is_within_time = $is_today && ($current_time >= $jam_mulai && $current_time <= $jam_selesai);
$is_before_time = $is_today && ($current_time < $jam_mulai);
$is_after_time = $is_today && ($current_time > $jam_selesai);

// Query untuk mendapatkan daftar kelas unik
$stmt = $pdo->prepare("SELECT DISTINCT k.nama_kelas 
                       FROM tb_siswa s 
                       JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                       JOIN tb_peserta_ekstra pe ON s.nis = pe.nis 
                       WHERE pe.id_ekstra = ? AND s.status = 'aktif'
                       ORDER BY k.nama_kelas");
$stmt->execute([$id_ekstra]);
$kelas_options = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Query siswa aktif
$selected_kelas = $_GET['kelas'] ?? '';
$sql_siswa = "SELECT s.nis, s.nama, s.jk, k.nama_kelas 
              FROM tb_siswa s 
              JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
              JOIN tb_peserta_ekstra pe ON s.nis = pe.nis 
              WHERE pe.id_ekstra = ? AND s.status = 'aktif'";

if ($selected_kelas) {
    $sql_siswa .= " AND k.nama_kelas = ?";
    $stmt = $pdo->prepare($sql_siswa);
    $stmt->execute([$id_ekstra, $selected_kelas]);
} else {
    $stmt = $pdo->prepare($sql_siswa);
    $stmt->execute([$id_ekstra]);
}
$all_peserta = $stmt->fetchAll();

// Ambil data presensi untuk tanggal yang dipilih
$stmt = $pdo->prepare("SELECT nis, status, catatan 
                       FROM tb_presensi 
                       WHERE id_ekstra = ? AND tanggal = ?");
$stmt->execute([$id_ekstra, $selectedDate]);
$presensi_data = [];
while ($row = $stmt->fetch()) {
    $presensi_data[$row['nis']] = [
        'status' => $row['status'],
        'catatan' => $row['catatan']
    ];
}

// Proses simpan presensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_presensi'])) {
    $tanggal = $_POST['tanggal'] ?? $selectedDate;
    $tanggal_datetime = new DateTime($tanggal, new DateTimeZone('Asia/Jakarta'));
    $hari_presensi = $tanggal_datetime->format('l');

    // Validasi hari presensi
    if ($hari_presensi !== $hari_ekstra_inggris) {
        $_SESSION['error'] = "Presensi hanya bisa dilakukan pada hari $hari_ekstra";
        echo "<script>window.location.href = 'index.php?page=presensi&id_ekstra=$id_ekstra&tanggal=$current_date';</script>";
        exit();
    }

    // Validasi waktu untuk presensi hari ini
    if ($tanggal === $current_date && !$is_within_time) {
        $_SESSION['error'] = "Presensi hari ini hanya bisa dilakukan pada jam ekstrakurikuler ($jam_mulai - $jam_selesai)";
        echo "<script>window.location.href = 'index.php?page=presensi&id_ekstra=$id_ekstra&tanggal=$current_date';</script>";
        exit();
    }

    try {
        $pdo->beginTransaction();
        $success_count = 0;
        $error_count = 0;

        foreach ($_POST['presensi'] as $nis => $data) {
            $status = $data['status'] ?? 'H';
            $catatan = $data['catatan'] ?? '';
            
            // Cek apakah data sudah ada
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM tb_presensi WHERE id_ekstra = ? AND nis = ? AND tanggal = ?");
            $stmt_check->execute([$id_ekstra, $nis, $tanggal]);
            $exists = $stmt_check->fetchColumn() > 0;

            if ($exists) {
                $stmt = $pdo->prepare("UPDATE tb_presensi SET status = ?, catatan = ? WHERE id_ekstra = ? AND nis = ? AND tanggal = ?");
            } else {
                $stmt = $pdo->prepare("INSERT INTO tb_presensi (id_ekstra, nis, tanggal, status, catatan) VALUES (?, ?, ?, ?, ?)");
            }
            
            if ($stmt->execute([$status, $catatan, $id_ekstra, $nis, $tanggal])) {
                $success_count++;
            } else {
                $error_count++;
            }
        }

        $pdo->commit();
        
        if ($error_count === 0) {
            $_SESSION['success'] = "Presensi berhasil disimpan untuk " . $tanggal_datetime->format('d/m/Y') . " ($success_count data)";
        } else {
            $_SESSION['warning'] = "Presensi disimpan dengan $error_count error";
        }
        
        // PERBAIKAN: Redirect tanpa parameter tanggal jika sama dengan hari ini
        $redirect_url = "index.php?page=presensi&id_ekstra=$id_ekstra";
        if ($tanggal !== $current_date) {
            $redirect_url .= "&tanggal=$tanggal";
        }
        if ($selected_kelas) {
            $redirect_url .= "&kelas=$selected_kelas";
        }
        
        echo "<script>window.location.href = '$redirect_url';</script>";
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal menyimpan presensi: " . $e->getMessage();
        echo "<script>window.location.href = 'index.php?page=presensi&id_ekstra=$id_ekstra';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Ekstrakurikuler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-dark: #1a3a6c;
            --primary: #2a4b8d;
            --accent: #4a7bed;
            --text-light: #f8f9fa;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary)) !important;
            border-bottom: none;
            padding: 1.5rem;
        }

        .card-header h4 {
            font-weight: 700;
            margin: 0;
        }

        .card-header small {
            opacity: 0.9;
        }

        .table th {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary)) !important;
            color: white;
            border: none;
            padding: 1rem;
            font-weight: 600;
        }

        .table td {
            padding: 0.875rem;
            vertical-align: middle;
            border-color: #e9ecef;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(74, 123, 237, 0.05);
            transform: translateY(-1px);
            transition: var(--transition);
        }

        .table-active {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
            font-weight: 600;
        }

        .form-select, .form-control {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            transition: var(--transition);
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.2rem rgba(74, 123, 237, 0.25);
        }

        .btn {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: var(--transition);
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            box-shadow: 0 4px 15px rgba(74, 123, 237, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 123, 237, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #495057);
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .alert {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .real-time-clock {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .real-time-clock .time {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
            letter-spacing: 1px;
        }

        .real-time-clock .date {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .real-time-clock .label {
            font-size: 0.75rem;
            opacity: 0.7;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.3rem;
        }

        .filter-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            align-items: end;
        }

        @media (max-width: 768px) {
            .filter-row {
                grid-template-columns: 1fr;
            }
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
        }

        .presensi-status:disabled,
        .presensi-status[readonly] {
            background-color: #e9ecef;
            opacity: 1;
            cursor: not-allowed;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.875rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.95) !important;
            color: var(--primary-dark) !important;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .nav-link:hover {
            background: var(--primary-dark) !important;
            color: white !important;
            transform: translateX(5px);
        }

        .active-indicator {
            margin-left: auto;
            width: 4px;
            height: 20px;
            background: var(--accent);
            border-radius: 2px;
        }
    </style>
</head>
<body style="background: linear-gradient(135deg, #f8f9fa, #e9ecef); min-height: 100vh;">
    <section class="container py-4">
        <div class="card shadow-lg">
            <div class="card-header text-white">
                <h4 class="mb-2"><i class="bi bi-clipboard-check me-2"></i>Presensi <?= htmlspecialchars($ekstra['nama_ekstra']) ?></h4>
                <small class="d-block"><i class="bi bi-person-badge me-1"></i>Pembina: <?= htmlspecialchars($nama_pembina) ?></small>
                <small class="d-block"><i class="bi bi-calendar-event me-1"></i>Jadwal: <?= $hari_ekstra ?>, <?= date('H:i', strtotime($jam_mulai)) ?> - <?= date('H:i', strtotime($jam_selesai)) ?></small>
            </div>
            
            <div class="card-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= htmlspecialchars($_SESSION['success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['warning'])): ?>
                    <div class="alert alert-warning alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($_SESSION['warning']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['warning']); ?>
                <?php endif; ?>

                <form method="post" id="formPresensi">
                    <input type="hidden" name="tanggal" id="hiddenTanggal" value="<?= htmlspecialchars($selectedDate) ?>">
                    <input type="hidden" name="submit_presensi" value="1">

                    <!-- Real Time Clock - Lebih Kecil -->
                    <div class="real-time-clock">
                        <div class="label">Waktu Sekarang (WIB)</div>
                        <div class="time" id="realTime"><?= $current_datetime->format('H:i:s') ?></div>
                        <div class="date" id="realDate"><?= $current_datetime->format('l, d F Y') ?></div>
                    </div>

                    <!-- Filter Section -->
                    <div class="filter-section">
                        <div class="filter-row">
                            <!-- Filter Tanggal -->
                            <div>
                                <label for="inputTanggal" class="form-label">Tanggal Presensi</label>
                                <input type="date" id="inputTanggal" class="form-control" 
                                       value="<?= htmlspecialchars($selectedDate) ?>" 
                                       <?= $is_today ? 'readonly' : '' ?>
                                       style="<?= $is_today ? 'background-color: #f8f9fa; cursor: not-allowed;' : '' ?>">
                            </div>

                            <!-- Filter Kelas -->
                            <div>
                                <label for="filterKelas" class="form-label">Filter Kelas</label>
                                <select id="filterKelas" name="filterKelas" class="form-select">
                                    <option value="">Semua Kelas</option>
                                    <?php foreach ($kelas_options as $kelas): ?>
                                        <option value="<?= htmlspecialchars($kelas) ?>" <?= $selected_kelas === $kelas ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($kelas) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tabel Presensi -->
                    <?php if (empty($all_peserta)): ?>
                        <div class="alert alert-warning text-center">
                            <i class="bi bi-people me-2"></i>
                            Tidak ada peserta terdaftar untuk ekstrakurikuler ini.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="10%">NIS</th>
                                        <th width="25%">Nama Siswa</th>
                                        <th width="15%">Kelas</th>
                                        <th width="15%">Status</th>
                                        <th width="30%">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $counter = 1;
                                    $current_kelas = '';
                                    foreach ($all_peserta as $siswa): 
                                        // Tampilkan header kelas jika berubah
                                        if ($current_kelas !== $siswa['nama_kelas']):
                                            $current_kelas = $siswa['nama_kelas'];
                                    ?>
                                    <tr class="table-active">
                                        <td colspan="6" class="fw-bold">
                                            <i class="bi bi-people-fill me-2"></i>Kelas: <?= htmlspecialchars($current_kelas) ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    
                                    <?php
                                        $presensi = $presensi_data[$siswa['nis']] ?? ['status' => 'H', 'catatan' => ''];
                                        $is_disabled = $is_today && !$is_within_time;
                                    ?>
                                    <tr>
                                        <td><?= $counter++ ?></td>
                                        <td><strong><?= htmlspecialchars($siswa['nis']) ?></strong></td>
                                        <td>
                                            <?= htmlspecialchars($siswa['nama']) ?>
                                            <small class="text-muted d-block">
                                                <i class="bi bi-gender-<?= $siswa['jk'] === 'L' ? 'male' : 'female' ?>"></i>
                                                <?= $siswa['jk'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                                            </small>
                                        </td>
                                        <td><?= htmlspecialchars($siswa['nama_kelas']) ?></td>
                                        <td>
                                            <select name="presensi[<?= $siswa['nis'] ?>][status]" 
                                                    class="form-select form-select-sm presensi-status"
                                                    <?= $is_disabled ? 'disabled' : '' ?>>
                                                <option value="H" <?= $presensi['status'] === 'H' ? 'selected' : '' ?>>Hadir</option>
                                                <option value="I" <?= $presensi['status'] === 'I' ? 'selected' : '' ?>>Izin</option>
                                                <option value="S" <?= $presensi['status'] === 'S' ? 'selected' : '' ?>>Sakit</option>
                                                <option value="A" <?= $presensi['status'] === 'A' ? 'selected' : '' ?>>Alpa</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="presensi[<?= $siswa['nis'] ?>][catatan]" 
                                                   class="form-control form-control-sm" 
                                                   value="<?= htmlspecialchars($presensi['catatan']) ?>"
                                                   placeholder="Keterangan..."
                                                   <?= $is_disabled ? 'disabled' : '' ?>>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="index.php?page=dash_pembina" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                            </a>
                            
                            <?php if ($is_today && !$is_within_time): ?>
                                <button type="button" class="btn btn-danger" disabled>
                                    <i class="bi bi-lock me-1"></i> 
                                    Presensi <?= $is_before_time ? 'Belum Dibuka' : 'Sudah Ditutup' ?>
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary" id="btnSubmit">
                                    <i class="bi bi-save me-1"></i> Simpan Presensi
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Konstanta dari PHP
        const hariEkstraInggris = '<?= $hari_ekstra_inggris ?>';
        const hariEkstra = '<?= $hari_ekstra ?>';
        const jamMulai = '<?= $jam_mulai ?>';
        const jamSelesai = '<?= $jam_selesai ?>';
        const isToday = <?= $is_today ? 'true' : 'false' ?>;
        const isWithinTime = <?= $is_within_time ? 'true' : 'false' ?>;
        const idEkstra = '<?= $id_ekstra ?>';
        const selectedKelas = '<?= $selected_kelas ?>';

        document.addEventListener('DOMContentLoaded', function() {
            const formPresensi = document.getElementById('formPresensi');
            const btnSubmit = document.getElementById('btnSubmit');
            const inputTanggal = document.getElementById('inputTanggal');
            const hiddenTanggal = document.getElementById('hiddenTanggal');
            const filterKelas = document.getElementById('filterKelas');
            const realTimeElement = document.getElementById('realTime');
            const realDateElement = document.getElementById('realDate');

            // Fungsi untuk update waktu real-time
            function updateRealTime() {
                const now = new Date();
                const timeString = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
                const dateString = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
                
                if (realTimeElement) {
                    realTimeElement.textContent = timeString;
                }
                if (realDateElement) {
                    realDateElement.textContent = dateString;
                }
            }

            // Handle perubahan filter kelas
            filterKelas.addEventListener('change', function() {
                let url = `index.php?page=presensi&id_ekstra=${idEkstra}`;
                
                if (inputTanggal.value && !isToday) {
                    url += `&tanggal=${inputTanggal.value}`;
                }
                
                if (this.value) {
                    url += `&kelas=${this.value}`;
                }
                
                window.location.href = url;
            });

            // Handle perubahan tanggal (hanya untuk non-hari ini)
            if (inputTanggal && !isToday) {
                inputTanggal.addEventListener('change', function() {
                    hiddenTanggal.value = this.value;
                    
                    let url = `index.php?page=presensi&id_ekstra=${idEkstra}&tanggal=${this.value}`;
                    
                    if (selectedKelas) {
                        url += `&kelas=${selectedKelas}`;
                    }
                    
                    window.location.href = url;
                });
            }

            // Validasi form sebelum submit
            formPresensi.addEventListener('submit', function(e) {
                const tanggal = hiddenTanggal.value;
                
                // Validasi hari
                function getDayFromDate(dateStr) {
                    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    const date = new Date(dateStr);
                    return days[date.getDay()];
                }
                
                const selectedDay = getDayFromDate(tanggal);
                
                if (selectedDay !== hariEkstraInggris) {
                    e.preventDefault();
                    alert(`Presensi hanya bisa dilakukan pada hari ${hariEkstra}.`);
                    return false;
                }
                
                // Tampilkan loading state
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Menyimpan...';
                }
                
                return true;
            });

            // Update waktu setiap detik
            setInterval(updateRealTime, 1000);
            updateRealTime(); // Panggil pertama kali
        });
    </script>
</body>
</html>