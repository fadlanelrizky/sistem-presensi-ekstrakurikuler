<?php
require_once 'config.php';

// Cek session pembina
if (!isset($_SESSION['level'])) {
    header('Location: login.php');
    exit();
}

$id_pembina = $_SESSION['user']['id_pembina'];

// Ambil daftar ekstra yang diampu
$stmt = $pdo->prepare("SELECT * FROM tb_ekstrakurikuler WHERE id_pembina = ? ORDER BY nama_ekstra");
$stmt->execute([$id_pembina]);
$ekstra_list = $stmt->fetchAll();

if (empty($ekstra_list)) {
    $_SESSION['error'] = "Anda belum memiliki ekstrakurikuler yang diampu";
    header('Location: index.php?page=dash_pembina');
    exit();
}

// Ambil semua data ekstra untuk filter
$all_ekstra_data = [];
foreach ($ekstra_list as $ekstra) {
    $all_ekstra_data[$ekstra['id_ekstra']] = $ekstra;
}

// Ambil parameter
$id_ekstra = $_GET['id_ekstra'] ?? $ekstra_list[0]['id_ekstra'];
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$selected_kelas = $_GET['kelas'] ?? '';

// Validasi ekstra diampu
$current_ekstra = null;
foreach ($ekstra_list as $ekstra) {
    if ($ekstra['id_ekstra'] == $id_ekstra) {
        $current_ekstra = $ekstra;
        break;
    }
}

if (!$current_ekstra) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke ekstrakurikuler ini";
    header('Location: index.php?page=dash_pembina');
    exit();
}

// Ambil semua data siswa untuk ekstra yang dipilih
$stmt = $pdo->prepare("SELECT s.nis, s.nama, k.nama_kelas 
                      FROM tb_siswa s 
                      JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                      JOIN tb_peserta_ekstra pe ON s.nis = pe.nis 
                      WHERE pe.id_ekstra = ?" . 
                      ($selected_kelas ? " AND k.nama_kelas = ?" : "") . 
                      " ORDER BY s.nama");
if ($selected_kelas) {
    $stmt->execute([$id_ekstra, $selected_kelas]);
} else {
    $stmt->execute([$id_ekstra]);
}
$all_students = $stmt->fetchAll();

// Ambil semua data presensi untuk ekstra yang dipilih
$stmt = $pdo->prepare("SELECT p.nis, p.tanggal, p.status 
                      FROM tb_presensi p 
                      WHERE p.id_ekstra = ? 
                      ORDER BY p.tanggal, p.nis");
$stmt->execute([$id_ekstra]);
$all_presences = $stmt->fetchAll();

// Organisasi data presensi untuk akses mudah
$presence_data = [];
foreach ($all_presences as $presence) {
    $presence_data[$presence['nis']][$presence['tanggal']] = $presence['status'];
}

// Hitung statistik untuk semua bulan dan tahun yang mungkin
$all_statistics = [];
$all_dates = [];
$student_monthly_stats = []; // Tambahan: statistik per siswa per bulan

foreach ($ekstra_list as $ekstra) {
    $id_ekstra_val = $ekstra['id_ekstra'];
    $all_statistics[$id_ekstra_val] = [];
    $all_dates[$id_ekstra_val] = [];
    $student_monthly_stats[$id_ekstra_val] = []; // Inisialisasi array statistik per siswa
    
    // Untuk setiap bulan dalam 2 tahun terakhir
    for ($y = date('Y'); $y >= date('Y')-2; $y--) {
        for ($m = 1; $m <= 12; $m++) {
            $month = sprintf('%02d', $m);
            
            // Hitung tanggal ekstra di bulan tersebut (sesuai hari ekstra)
            $tanggal_ekstra = [];
            if (!empty($ekstra['hari'])) {
                $hari_map = ['Senin'=>'Monday', 'Selasa'=>'Tuesday', 'Rabu'=>'Wednesday', 
                            'Kamis'=>'Thursday', 'Jumat'=>'Friday', 'Sabtu'=>'Saturday'];
                $hari_inggris = $hari_map[$ekstra['hari']] ?? '';
                
                if ($hari_inggris) {
                    $date = new DateTime("$y-$month-01");
                    while ($date->format('m') == $month) {
                        if ($date->format('l') == $hari_inggris) {
                            $tanggal_ekstra[] = $date->format('Y-m-d');
                        }
                        $date->modify('+1 day');
                    }
                }
            }
            
            $all_dates[$id_ekstra_val][$y][$month] = $tanggal_ekstra;
            
            // Hitung statistik presensi
            $stats = [
                'total_hadir' => 0,
                'total_izin' => 0,
                'total_sakit' => 0,
                'total_alpa' => 0,
                'total_siswa' => count($all_students)
            ];
            
            // Hitung statistik per siswa
            $student_stats = [];
            foreach ($all_students as $student) {
                $student_stats[$student['nis']] = [
                    'hadir' => 0,
                    'izin' => 0,
                    'sakit' => 0,
                    'alpa' => 0
                ];
            }
            
            if (!empty($tanggal_ekstra)) {
                $tanggal_awal = "$y-$month-01";
                $tanggal_akhir = date("Y-m-t", strtotime($tanggal_awal));
                
                foreach ($all_presences as $presence) {
                    if ($presence['tanggal'] >= $tanggal_awal && $presence['tanggal'] <= $tanggal_akhir) {
                        switch ($presence['status']) {
                            case 'H': 
                                $stats['total_hadir']++; 
                                if (isset($student_stats[$presence['nis']])) {
                                    $student_stats[$presence['nis']]['hadir']++;
                                }
                                break;
                            case 'I': 
                                $stats['total_izin']++; 
                                if (isset($student_stats[$presence['nis']])) {
                                    $student_stats[$presence['nis']]['izin']++;
                                }
                                break;
                            case 'S': 
                                $stats['total_sakit']++; 
                                if (isset($student_stats[$presence['nis']])) {
                                    $student_stats[$presence['nis']]['sakit']++;
                                }
                                break;
                            case 'A': 
                                $stats['total_alpa']++; 
                                if (isset($student_stats[$presence['nis']])) {
                                    $student_stats[$presence['nis']]['alpa']++;
                                }
                                break;
                        }
                    }
                }
            }
            
            $all_statistics[$id_ekstra_val][$y][$month] = $stats;
            $student_monthly_stats[$id_ekstra_val][$y][$month] = $student_stats;
        }
    }
}

// Data untuk JavaScript
$js_ekstra_data = json_encode($all_ekstra_data);
$js_students_data = json_encode($all_students);
$js_presence_data = json_encode($presence_data);
$js_statistics_data = json_encode($all_statistics);
$js_dates_data = json_encode($all_dates);
$js_student_stats_data = json_encode($student_monthly_stats); // Data statistik per siswa
?>

<!-- CSS untuk Desain Sesuai Tema -->
<style>
  /* Variabel CSS */
  :root {
    --primary-dark: #1a3a6c;
    --primary: #2a4b8d;
    --primary-light: #3a5bb0;
    --accent: #4a7bed;
    --text-light: #f8f9fa;
    --success: #28a745;
    --warning: #ffc107;
    --info: #17a2b8;
    --danger: #dc3545;
    --background: #f4f6f9;
  }

  /* Animasi keyframes */
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Container utama */
  .container {
    background: var(--background);
    border-radius: 8px;
    padding: 40px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    animation: fadeIn 0.5s ease-out;
  }

  /* Card */
  .card {
    border: none;
    border-radius: 8px;
    background: #ffffff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
  }

  .card-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    border-radius: 8px 8px 0 0;
    padding: 20px 25px;
    color: #ffffff;
    position: relative;
  }

  .card-header h4 {
    color: #ffffff; /* Nama laporan berwarna putih murni */
    font-weight: 600;
    font-size: 1.3rem;
    margin: 0;
  }

  .card-header small {
    font-size: 0.9rem;
    opacity: 0.9;
    display: block;
    margin-top: 5px;
  }

  .card-body {
    padding: 20px 25px;
    color: var(--primary-dark);
  }

  /* Form */
  .form-label {
    font-weight: 600;
    color: var(--primary-dark);
    margin-bottom: 8px;
  }

  .form-select {
    border: 1px solid #ced4da;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 0.9rem;
  }

  .form-select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 5px rgba(74, 123, 237, 0.3);
  }

  .row.g-3 {
    gap: 15px;
  }

  /* Tombol */
  .btn {
    border-radius: 6px;
    padding: 10px 15px;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
  }

  .btn-primary {
    background: var(--primary);
    color: var(--text-light);
    border: none;
  }

  .btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
  }

  .btn-light {
    background: #f8f9fa;
    color: var(--primary-dark);
    border: 1px solid #dee2e6;
  }

  .btn-light:hover {
    background: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
  }

  /* Alert */
  .alert {
    border-radius: 6px;
    padding: 15px;
    margin-bottom: 15px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  }

  .alert-info {
    background: rgba(23, 162, 184, 0.1);
    border: 1px solid var(--info);
    color: var(--info);
  }

  .alert-warning {
    background: rgba(255, 193, 7, 0.1);
    border: 1px solid var(--warning);
    color: var(--warning);
  }

  /* Statistik Card */
  .card-statistic {
    border-left: 5px solid;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
  }

  .card-statistic:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
  }

  .card-hadir { border-left-color: var(--success); }
  .card-izin { border-left-color: #007bff; } /* Biru */
  .card-sakit { border-left-color: var(--warning); } /* Kuning */
  .card-alpa { border-left-color: var(--danger); }

  .card-body {
    padding: 15px 20px;
  }

  .card-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--primary-dark);
    margin-bottom: 8px;
  }

  .card-text {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--primary-dark);
    margin: 0;
  }

  .text-muted {
    font-size: 0.85rem;
    color: #6c757d;
  }

  /* Tabel Presensi */
  .table-presensi th {
    vertical-align: middle;
    text-align: center;
    background: #f8f9fa;
    font-weight: 600;
    color: var(--primary-dark);
  }

  .table-presensi td {
    vertical-align: middle;
    text-align: center;
  }

  .table {
    border: 1px solid #dee2e6;
    border-radius: 6px;
    overflow: hidden;
  }

  .table-bordered {
    border-color: #dee2e6;
  }

  .status-hadir { background-color: var(--success); color: white; }
  .status-izin { background-color: #007bff; color: white; }
  .status-sakit { background-color: var(--warning); color: white; }
  .status-alpa { background-color: var(--danger); color: white; }
  .status-default { background-color: #6c757d; color: white; }

  .jumlah-kehadiran {
    background-color: #e9ecef;
    font-weight: bold;
    text-align: center;
  }

  .table-hover tbody tr:hover {
    background: rgba(74, 123, 237, 0.05);
  }

  /* Loading Overlay */
  .loading-overlay {
    display: none;
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(255, 255, 255, 0.8);
    z-index: 9999;
    text-align: center;
    padding-top: 20%;
  }

  .loading-spinner {
    font-size: 3rem;
    color: var(--primary);
  }

  .spin {
    animation: spin 1s linear infinite;
  }

  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  /* Responsivitas */
  @media (max-width: 768px) {
    .container {
      padding: 20px;
    }
    .card-header {
      padding: 15px 20px;
    }
    .card-header h4 {
      font-size: 1.1rem;
    }
    .card-header small {
      font-size: 0.85rem;
    }
    .card-body {
      padding: 15px 20px;
    }
    .form-select {
      font-size: 0.85rem;
    }
    .card-text {
      font-size: 1.5rem;
    }
    .card-title {
      font-size: 0.85rem;
    }
    .table th, .table td {
      font-size: 0.85rem;
    }
    .btn {
      font-size: 0.85rem;
      padding: 8px 12px;
    }
    .col-md-3 {
      flex: 0 0 50%;
      max-width: 50%;
      margin-bottom: 15px;
    }
  }

  @media (max-width: 576px) {
    .row.g-3 {
      flex-direction: column;
    }
    .col-md-5, .col-md-3, .col-md-2 {
      flex: 0 0 100%;
      max-width: 100%;
    }
    .d-flex.justify-content-between {
      flex-direction: column;
      gap: 10px;
    }
    .btn {
      width: 100%;
    }
  }
</style>

<!-- Section: Laporan Presensi -->
<section class="container py-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">Laporan Presensi Ekstrakurikuler</h4>
                    <small>Pembina: <?= htmlspecialchars($_SESSION['user']['nama']) ?></small>
                </div>
            </div>
        </div>
        
        <div class="card-body position-relative">
            <div class="loading-overlay" id="loadingOverlay">
                <div class="loading-spinner">
                    <i class="bi bi-arrow-clockwise spin"></i>
                </div>
                <p>Memuat data...</p>
            </div>
            
            <!-- Filter Form - Diubah untuk menggunakan JavaScript -->
            <form id="filterForm" class="mb-4">
                <input type="hidden" name="page" value="laporan_presensi">
                
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Ekstrakurikuler</label>
                        <select name="id_ekstra" class="form-select" id="id_ekstra">
                            <?php foreach ($ekstra_list as $ekstra): ?>
                                <option value="<?= $ekstra['id_ekstra'] ?>" 
                                    <?= $ekstra['id_ekstra'] == $id_ekstra ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ekstra['nama_ekstra']) ?> (<?= $ekstra['hari'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Bulan</label>
                        <select name="bulan" class="form-select" id="bulan">
                            <?php foreach (range(1, 12) as $m): ?>
                                <option value="<?= sprintf('%02d', $m) ?>" 
                                    <?= $m == $bulan ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Tahun</label>
                        <select name="tahun" class="form-select" id="tahun">
                            <?php foreach (range(date('Y'), date('Y')-2) as $y): ?>
                                <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-primary w-100" onclick="updateReport()">
                            <i class="bi bi-filter"></i> Terapkan
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Filter Kelas -->
            <div class="mb-4">
                <label class="form-label">Filter Berdasarkan Kelas</label>
                <select id="filterKelas" class="form-select" onchange="updateReport()">
                    <option value="" <?= empty($selected_kelas) ? 'selected' : '' ?>>Semua Kelas</option>
                    <?php
                    $kelas_options = array_unique(array_column($all_students, 'nama_kelas'));
                    foreach ($kelas_options as $kelas):
                    ?>
                        <option value="<?= htmlspecialchars($kelas) ?>" <?= $selected_kelas === $kelas ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kelas) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Container untuk konten yang akan diupdate via JavaScript -->
            <div id="reportContent">
                <!-- Konten akan diisi oleh JavaScript -->
            </div>
        </div>
    </div>
</section>

<script>
  // Data dari PHP
  const ekstraData = <?= $js_ekstra_data ?>;
  const studentsData = <?= $js_students_data ?>;
  const presenceData = <?= $js_presence_data ?>;
  const statisticsData = <?= $js_statistics_data ?>;
  const datesData = <?= $js_dates_data ?>;
  const studentStatsData = <?= $js_student_stats_data ?>; // Data statistik per siswa

  // Fungsi untuk mengupdate laporan
  function updateReport() {
      // Tampilkan loading indicator
      document.getElementById('loadingOverlay').style.display = 'block';
      
      // Ambil nilai dari form
      const idEkstra = document.getElementById('id_ekstra').value;
      const bulan = document.getElementById('bulan').value;
      const tahun = document.getElementById('tahun').value;
      const kelas = document.getElementById('filterKelas').value;
      
      // Update URL tanpa reload halaman
      const newUrl = new URL(window.location);
      newUrl.searchParams.set('id_ekstra', idEkstra);
      newUrl.searchParams.set('bulan', bulan);
      newUrl.searchParams.set('tahun', tahun);
      if (kelas) newUrl.searchParams.set('kelas', kelas);
      else newUrl.searchParams.delete('kelas');
      window.history.replaceState({}, '', newUrl);
      
      // Beri waktu kecil untuk UI update
      setTimeout(() => {
          renderReport(idEkstra, bulan, tahun, kelas);
          document.getElementById('loadingOverlay').style.display = 'none';
      }, 100);
  }

  // Fungsi untuk merender laporan
  function renderReport(idEkstra, bulan, tahun, kelas) {
      const ekstra = ekstraData[idEkstra];
      const dates = datesData[idEkstra]?.[tahun]?.[bulan] || [];
      const stats = statisticsData[idEkstra]?.[tahun]?.[bulan] || {
          total_hadir: 0,
          total_izin: 0,
          total_sakit: 0,
          total_alpa: 0,
          total_siswa: studentsData.length
      };
      
      // Filter siswa berdasarkan kelas jika ada
      let filteredStudents = studentsData;
      if (kelas) {
          filteredStudents = studentsData.filter(student => student.nama_kelas === kelas);
      }
      
      // Ambil data statistik per siswa
      const studentStats = studentStatsData[idEkstra]?.[tahun]?.[bulan] || {};
      
      // Render info laporan
      let html = `
          <div class="alert alert-info mb-4">
              <div class="row">
                  <div class="col-md-6">
                      <strong>${ekstra.nama_ekstra}</strong><br>
                      Hari: ${ekstra.hari}<br>
                      Bulan: ${new Date(`${tahun}-${bulan}-01`).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' })}
                  </div>
                  <div class="col-md-6">
                      <strong>Jadwal Ekstra:</strong><br>
      `;
      
      if (dates.length === 0) {
          html += `Tidak ada jadwal di bulan ini`;
      } else {
          html += dates.map(date => {
              return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
          }).join(', ');
      }
      
      html += `
                  </div>
              </div>
          </div>
          
          <!-- Statistik Presensi -->
          <div class="row mb-4">
              <div class="col-md-3">
                  <div class="card card-statistic card-hadir shadow-sm">
                      <div class="card-body">
                          <h5 class="card-title">Hadir</h5>
                          <h3 class="card-text">${stats.total_hadir}</h3>
                          <p class="text-muted mb-0">
                              ${stats.total_siswa ? Math.round((stats.total_hadir / stats.total_siswa) * 1000) / 10 : 0}% dari total siswa
                          </p>
                      </div>
                  </div>
              </div>
              <div class="col-md-3">
                  <div class="card card-statistic card-izin shadow-sm">
                      <div class="card-body">
                          <h5 class="card-title">Izin</h5>
                          <h3 class="card-text">${stats.total_izin}</h3>
                          <p class="text-muted mb-0">
                              ${stats.total_siswa ? Math.round((stats.total_izin / stats.total_siswa) * 1000) / 10 : 0}% dari total siswa
                          </p>
                      </div>
                  </div>
              </div>
              <div class="col-md-3">
                  <div class="card card-statistic card-sakit shadow-sm">
                      <div class="card-body">
                          <h5 class="card-title">Sakit</h5>
                          <h3 class="card-text">${stats.total_sakit}</h3>
                          <p class="text-muted mb-0">
                              ${stats.total_siswa ? Math.round((stats.total_sakit / stats.total_siswa) * 1000) / 10 : 0}% dari total siswa
                          </p>
                      </div>
                  </div>
              </div>
              <div class="col-md-3">
                  <div class="card card-statistic card-alpa shadow-sm">
                      <div class="card-body">
                          <h5 class="card-title">Alpa</h5>
                          <h3 class="card-text">${stats.total_alpa}</h3>
                          <p class="text-muted mb-0">
                              ${stats.total_siswa ? Math.round((stats.total_alpa / stats.total_siswa) * 1000) / 10 : 0}% dari total siswa
                          </p>
                      </div>
                  </div>
              </div>
          </div>
      `;
      
      // Render tabel presensi
      if (filteredStudents.length === 0) {
          html += `
              <div class="alert alert-warning">
                  Tidak ada siswa yang terdaftar dalam ekstrakurikuler ini untuk kelas yang dipilih.
              </div>
          `;
      } else {
          html += `
              <div class="table-responsive">
                  <table class="table table-bordered table-presensi">
                      <thead class="table-light">
                          <tr>
                              <th rowspan="2" width="5%">No</th>
                              <th rowspan="2" width="20%">Nama Siswa</th>
                              <th rowspan="2" width="15%">Kelas</th>
          `;
          
          if (dates.length > 0) {
              html += `<th colspan="${dates.length}" class="text-center">Tanggal Presensi</th>`;
          }
          
          // Tambahkan kolom untuk jumlah kehadiran
          html += `<th rowspan="2" width="10%" class="text-center">Jumlah Kehadiran</th>`;
          
          html += `</tr>`;
          
          if (dates.length > 0) {
              html += `<tr>`;
              dates.forEach(date => {
                  const formattedDate = new Date(date).toLocaleDateString('id-ID', { 
                      day: '2-digit', 
                      month: 'short' 
                  });
                  html += `<th width="8%" class="text-center">${formattedDate}</th>`;
              });
              html += `</tr>`;
          }
          
          html += `</thead><tbody>`;
          
          filteredStudents.forEach((student, index) => {
              const studentStat = studentStats[student.nis] || { hadir: 0, izin: 0, sakit: 0, alpa: 0 };
              const totalKehadiran = studentStat.hadir;
              
              html += `
                  <tr>
                      <td>${index + 1}</td>
                      <td>${student.nama}</td>
                      <td>${student.nama_kelas}</td>
              `;
              
              if (dates.length > 0) {
                  dates.forEach(date => {
                      const status = presenceData[student.nis]?.[date] || '';
                      let colorClass = 'status-default';
                      
                      switch (status) {
                          case 'H': colorClass = 'status-hadir'; break;
                          case 'I': colorClass = 'status-izin'; break;
                          case 'S': colorClass = 'status-sakit'; break;
                          case 'A': colorClass = 'status-alpa'; break;
                      }
                      
                      html += `<td class="text-center ${colorClass}">${status || '-'}</td>`;
                  });
              } else {
                  html += `<td colspan="${dates.length}" class="text-center">-</td>`;
              }
              
              // Tambahkan kolom jumlah kehadiran
              html += `<td class="text-center jumlah-kehadiran">${totalKehadiran}</td>`;
              
              html += `</tr>`;
          });
          
          html += `</tbody></table></div>`;
      }
      document.getElementById('reportContent').innerHTML = html;
  }

  // Inisialisasi laporan saat halaman dimuat
  document.addEventListener('DOMContentLoaded', function() {
      const idEkstra = document.getElementById('id_ekstra').value;
      const bulan = document.getElementById('bulan').value;
      const tahun = document.getElementById('tahun').value;
      const kelas = document.getElementById('filterKelas').value;
      
      renderReport(idEkstra, bulan, tahun, kelas);
      
      // Tambahkan event listener untuk auto-update jika diinginkan
      document.getElementById('id_ekstra').addEventListener('change', updateReport);
      document.getElementById('bulan').addEventListener('change', updateReport);
      document.getElementById('tahun').addEventListener('change', updateReport);
      document.getElementById('filterKelas').addEventListener('change', updateReport);
  });
</script>