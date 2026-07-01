<?php
require_once 'config.php';

// Cek session pembina
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'pembina') {
    echo '<script>window.location.href = "login.php";</script>';
    exit;
}

$id_pembina = $_SESSION['user']['id_pembina'] ?? '';
$nama_pembina = $_SESSION['user']['nama'] ?? '';

// Query untuk mendapatkan ekstra yang diampu (hanya hitung siswa aktif)
$stmt = $pdo->prepare("
  SELECT 
    e.id_ekstra,
    e.nama_ekstra,
    e.hari,
    e.jam_mulai,
    e.jam_selesai,
    COUNT(s.nis) AS jumlah_siswa
  FROM tb_ekstrakurikuler e
  LEFT JOIN tb_peserta_ekstra pe 
    ON e.id_ekstra = pe.id_ekstra
  LEFT JOIN tb_siswa s 
    ON pe.nis = s.nis AND s.status = 'Aktif'
  WHERE e.id_pembina = ?
  GROUP BY e.id_ekstra, e.nama_ekstra, e.hari, e.jam_mulai, e.jam_selesai
  ORDER BY e.nama_ekstra
");
$stmt->execute([$id_pembina]);
$ekstra_pembina = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query untuk statistik presensi
$stmt = $pdo->prepare("SELECT 
                        COUNT(*) as total_presensi,
                        SUM(CASE WHEN status = 'H' THEN 1 ELSE 0 END) as hadir,
                        SUM(CASE WHEN status = 'I' THEN 1 ELSE 0 END) as izin,
                        SUM(CASE WHEN status = 'S' THEN 1 ELSE 0 END) as sakit,
                        SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) as alpa
                      FROM tb_presensi pr
                      JOIN tb_ekstrakurikuler e ON pr.id_ekstra = e.id_ekstra
                      WHERE e.id_pembina = ?");
$stmt->execute([$id_pembina]);
$statistik_presensi = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- CSS untuk Desain dengan Jarak Lebih Lega -->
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

  /* Header Welcome */
  .card.bg-primary {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary)) !important;
    border-radius: 8px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
    position: relative;
    overflow: hidden;
  }

  .card.bg-primary .card-body {
    padding: 20px 25px;
    color: var(--text-light);
  }

  .card.bg-primary h1 {
    font-weight: 700;
    font-size: 1.5rem;
    margin: 0;
    letter-spacing: 0.5px;
  }

  .card.bg-primary p {
    font-size: 0.9rem;
    opacity: 0.9;
    margin: 8px 0 0;
  }

  /* Statistik Presensi */
  .card.border-start {
    border: none;
    border-radius: 8px;
    background: #ffffff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }

  .card.border-start:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
  }

  .card.border-start .card-body {
    padding: 20px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
  }

  .card.border-start h3 {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--primary-dark);
    margin-bottom: 8px;
  }

  .card.border-start h2 {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--primary-dark);
    margin: 0;
  }

  .card.border-start .bg-success {
    background: var(--success) !important;
    border-radius: 6px;
    padding: 12px;
  }

  .card.border-start .bg-primary {
    background: var(--primary) !important;
    border-radius: 6px;
    padding: 12px;
  }

  .card.border-start .bg-warning {
    background: var(--warning) !important;
    border-radius: 6px;
    padding: 12px;
  }

  .card.border-start .bg-danger {
    background: var(--danger) !important;
    border-radius: 6px;
    padding: 12px;
  }

  .card.border-start i {
    font-size: 2rem;
    color: #ffffff;
  }

  /* Ekstra yang Diampu */
  h2.h4 {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 20px;
  }

  .alert-info {
    background: rgba(23, 162, 184, 0.1);
    border: 1px solid var(--info);
    color: var(--info);
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    animation: fadeIn 0.5s ease-out;
  }

  .card {
    border: none;
    border-radius: 8px;
    background: #ffffff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }

  .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
  }

  .card-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    border-radius: 8px 8px 0 0;
    padding: 15px 20px;
    position: relative;
  }

  .card-header h3 {
    color: #ffffff; /* Nama ekstrakurikuler berwarna putih murni */
    font-weight: 600;
    font-size: 1.2rem;
    margin: 0;
  }

  .card-body {
    padding: 20px 25px;
    color: var(--primary-dark);
  }

  .list-group-item {
    border: none;
    padding: 12px 0;
    display: flex;
    align-items: center;
    font-size: 0.9rem;
    transition: background 0.3s ease;
    margin-bottom: 5px;
  }

  .list-group-item:hover {
    background: rgba(74, 123, 237, 0.05);
  }

  .list-group-item i {
    width: 18px;
    margin-right: 10px;
    color: var(--accent);
  }

  .card-footer {
    padding: 15px 20px;
    background: transparent;
    border-top: none;
  }

  /* Tombol */
  .btn-primary {
    background: var(--primary);
    border: none;
    border-radius: 6px;
    padding: 10px 15px;
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--text-light);
    transition: all 0.3s ease;
  }

  .btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
  }

  .btn-primary i {
    margin-right: 6px;
  }

  /* Responsivitas */
  @media (max-width: 768px) {
    .container {
      padding: 20px;
    }
    .card.bg-primary .card-body {
      padding: 15px 20px;
    }
    .card.bg-primary h1 {
      font-size: 1.3rem;
    }
    .card.bg-primary p {
      font-size: 0.85rem;
    }
    h2.h4 {
      font-size: 1.2rem;
    }
    .card.border-start .card-body {
      padding: 15px 20px;
    }
    .card.border-start h2 {
      font-size: 1.5rem;
    }
    .card.border-start i {
      font-size: 1.8rem;
    }
    .card-header {
      padding: 12px 15px;
    }
    .card-header h3 {
      font-size: 1rem;
    }
    .card-body {
      padding: 15px 20px;
    }
    .list-group-item {
      font-size: 0.85rem;
    }
    .btn-primary {
      font-size: 0.85rem;
      padding: 8px 12px;
    }
  }

  @media (max-width: 576px) {
    .card.border-start .card-body {
      flex-direction: column;
      align-items: flex-start;
      gap: 12px;
    }
    .card.border-start h2 {
      font-size: 1.3rem;
    }
    .card.border-start i {
      font-size: 1.5rem;
    }
    .col-md-3 {
      flex: 0 0 100%;
      max-width: 100%;
      margin-bottom: 15px;
    }
  }
</style>

<section class="container py-5">
    <!-- Header Welcome -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card bg-primary text-white shadow">
                <div class="card-body">
                    <h1 class="h3 mb-0">Selamat Datang, <?= htmlspecialchars($nama_pembina) ?></h1>
                    <p class="mb-0">Anda login sebagai Pembina Ekstrakurikuler</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Presensi -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="h4 mb-4">Statistik Presensi</h2>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-start border-success border-4 shadow h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="h6">Total Presensi</h3>
                            <h2 class="h2"><?= $statistik_presensi['total_presensi'] ?? 0 ?></h2>
                        </div>
                        <div class="bg-success p-3 rounded">
                            <i class="bi bi-clipboard-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-start border-primary border-4 shadow h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="h6">Hadir</h3>
                            <h2 class="h2"><?= $statistik_presensi['hadir'] ?? 0 ?></h2>
                        </div>
                        <div class="bg-primary p-3 rounded">
                            <i class="bi bi-check-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-start border-warning border-4 shadow h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="h6">Izin/Sakit</h3>
                            <h2 class="h2"><?= ($statistik_presensi['izin'] ?? 0) + ($statistik_presensi['sakit'] ?? 0) ?></h2>
                        </div>
                        <div class="bg-warning p-3 rounded">
                            <i class="bi bi-exclamation-triangle fs-1 text-dark"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-start border-danger border-4 shadow h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="h6">Alpa</h3>
                            <h2 class="h2"><?= $statistik_presensi['alpa'] ?? 0 ?></h2>
                        </div>
                        <div class="bg-danger p-3 rounded">
                            <i class="bi bi-x-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ekstra yang Diampu -->
    <div class="row">
        <div class="col-12">
            <h2 class="h4 mb-4">Ekstrakurikuler yang Diampu</h2>
        </div>
        
        <?php if (empty($ekstra_pembina)): ?>
            <div class="col-12">
                <div class="alert alert-info">
                    Anda belum memiliki ekstrakurikuler yang diampu.
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($ekstra_pembina as $ep): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3 class="h5 mb-0"><?= htmlspecialchars($ep['nama_ekstra']) ?></h3>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="bi bi-calendar-event me-2"></i>
                                    <strong>Hari:</strong> <?= htmlspecialchars($ep['hari']) ?>
                                </li>
                                <li class="list-group-item">
                                    <i class="bi bi-clock me-2"></i>
                                    <strong>Jam:</strong> 
                                    <?= date('H:i', strtotime($ep['jam_mulai'])) ?> - <?= date('H:i', strtotime($ep['jam_selesai'])) ?>
                                </li>
                                <li class="list-group-item">
                                    <i class="bi bi-people me-2"></i>
                                    <strong>Jumlah Peserta:</strong> <?= $ep['jumlah_siswa'] ?>
                                </li>
                            </ul>
                        </div>
                        <div class="card-footer bg-transparent">
                            <a href="index.php?page=presensi&id_ekstra=<?= $ep['id_ekstra'] ?>" class="btn btn-primary w-100" aria-label="Kelola presensi untuk <?= htmlspecialchars($ep['nama_ekstra']) ?>">
                                <i class="bi bi-clipboard-check me-1"></i> Kelola Presensi
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>