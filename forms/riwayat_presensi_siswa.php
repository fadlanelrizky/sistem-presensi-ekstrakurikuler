<?php
require_once 'config.php';

// Cek session siswa
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'siswa') {
    echo '<script>window.location.href = "login.php";</script>';
    exit;
}

$nis = $_SESSION['user']['nis'] ?? '';
$nama_siswa = $_SESSION['user']['nama'] ?? '';

// Query ekstrakurikuler yang diikuti
$stmt_ekstra = $pdo->prepare("SELECT 
                                e.id_ekstra,
                                e.nama_ekstra,
                                e.hari,
                                e.jam_mulai,
                                e.jam_selesai,
                                p.nama as nama_pembina
                              FROM tb_peserta_ekstra pe
                              JOIN tb_ekstrakurikuler e ON pe.id_ekstra = e.id_ekstra
                              JOIN tb_pembina p ON e.id_pembina = p.id_pembina
                              WHERE pe.nis = ?
                              ORDER BY e.nama_ekstra");
$stmt_ekstra->execute([$nis]);
$ekstra_list = $stmt_ekstra->fetchAll(PDO::FETCH_ASSOC);

// Query presensi
$stmt = $pdo->prepare("SELECT 
                        pr.id_presensi,
                        pr.tanggal,
                        pr.status,
                        pr.catatan,
                        e.id_ekstra,
                        e.nama_ekstra,
                        e.hari,
                        p.nama as nama_pembina
                      FROM tb_presensi pr
                      JOIN tb_ekstrakurikuler e ON pr.id_ekstra = e.id_ekstra
                      JOIN tb_pembina p ON e.id_pembina = p.id_pembina
                      WHERE pr.nis = ?
                      ORDER BY e.nama_ekstra, pr.tanggal DESC");
$stmt->execute([$nis]);
$riwayat_presensi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan presensi per ekstra
$presensi_per_ekstra = [];
foreach ($riwayat_presensi as $rp) {
    $id_ekstra = $rp['id_ekstra'];
    if (!isset($presensi_per_ekstra[$id_ekstra])) {
        $presensi_per_ekstra[$id_ekstra] = [
            'nama_ekstra' => $rp['nama_ekstra'],
            'hari' => $rp['hari'],
            'nama_pembina' => $rp['nama_pembina'],
            'presensi' => []
        ];
    }
    $presensi_per_ekstra[$id_ekstra]['presensi'][] = $rp;
}
?>

<!-- CSS untuk Desain yang Lebih Keren -->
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
}

/* Animasi keyframes */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Container utama */
.container {
  background: linear-gradient(145deg, #f4f6f9, #e9ecef);
  border-radius: 12px;
  padding: 40px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  animation: fadeIn 0.5s ease-out;
}

/* Header */
header {
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
  color: var(--text-light);
  padding: 20px 25px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
  margin-bottom: 30px;
  position: relative;
  overflow: hidden;
}

header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: radial-gradient(circle at 10% 20%, rgba(255, 255, 255, 0.2), transparent 50%);
  opacity: 0.3;
}

header h1 {
  font-weight: 800;
  font-size: 2rem;
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 1px;
  position: relative;
}

header p {
  font-size: 1.1rem;
  opacity: 0.9;
  margin: 8px 0 0;
  position: relative;
}

/* Alert */
.alert {
  border-radius: 10px;
  padding: 20px;
  margin-bottom: 25px;
  transition: all 0.3s;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  animation: fadeIn 0.5s ease-out;
}

.alert-info {
  background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(23, 162, 184, 0.05));
  border: 1px solid var(--info);
  color: var(--info);
}

.alert-warning {
  background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(255, 193, 7, 0.05));
  border: 1px solid var(--warning);
  color: var(--warning);
}

/* Card */
.card {
  border: none;
  border-radius: 12px;
  background: linear-gradient(145deg, #ffffff, #f8f9fa);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
  transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.4s;
  position: relative;
  overflow: hidden;
}

.card:hover {
  transform: translateY(-8px) rotateX(2deg) rotateY(2deg);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
}

.card-header {
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
  color: var(--text-light);
  border-radius: 12px 12px 0 0;
  padding: 20px;
  font-weight: 700;
  font-size: 1.3rem;
  position: relative;
}

.card-header .card-title {
  color: #ffffff; /* Warna putih murni untuk nama ekstrakurikuler */
}

.card-header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: radial-gradient(circle at 20% 30%, rgba(255, 255, 255, 0.2), transparent 60%);
  opacity: 0.3;
}

.card-body {
  padding: 25px;
  color: var(--primary-dark);
}

.card-body p {
  margin: 0 0 12px;
  display: flex;
  align-items: center;
  font-size: 1rem;
}

.card-body p strong {
  margin-right: 8px;
}

.card-footer {
  padding: 20px;
  background: transparent;
  border-top: none;
}

/* Status Count */
.status-count {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 15px;
}

.status-item {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.9rem;
}

/* Badge */
.badge {
  font-size: 0.8em;
  padding: 6px 10px;
  border-radius: 6px;
  transition: transform 0.3s, box-shadow 0.3s;
  border: 1px solid transparent;
}

.badge:hover {
  transform: scale(1.1);
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
}

.badge.bg-success {
  background: linear-gradient(135deg, var(--success), #218838);
  border-color: #1e7e34;
  color: white;
}

.badge.bg-warning {
  background: linear-gradient(135deg, var(--warning), #e0a800);
  border-color: #d39e00;
  color: #212529;
}

.badge.bg-info {
  background: linear-gradient(135deg, var(--info), #138496);
  border-color: #117a8b;
  color: white;
}

.badge.bg-danger {
  background: linear-gradient(135deg, var(--danger), #c82333);
  border-color: #bd2130;
  color: white;
}

.badge.bg-light {
  background: linear-gradient(135deg, #f8f9fa, #e9ecef);
  border-color: #dee2e6;
  color: var(--primary-dark);
}

/* Accordion */
.accordion-button {
  border-radius: 10px;
  padding: 12px 20px;
  font-weight: 600;
  color: var(--primary-dark);
  background: white;
  border: 2px solid var(--primary);
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  position: relative;
  overflow: hidden;
}

.accordion-button:not(.collapsed) {
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
  color: var(--text-light);
  border: 2px solid var(--primary-dark);
}

.accordion-button:hover {
  background: var(--primary);
  color: var(--text-light);
  transform: translateY(-3px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.accordion-button::after {
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%231a3a6c'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
}

.accordion-button:not(.collapsed)::after {
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23f8f9fa'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
}

/* Table */
.table {
  color: var(--primary-dark);
  border-radius: 8px;
  overflow: hidden;
}

.table-light {
  background: linear-gradient(145deg, #f4f6f9, #e9ecef);
}

.table th, .table td {
  padding: 12px;
  vertical-align: middle;
  border: none;
}

.table tbody tr {
  transition: background 0.3s;
}

.table tbody tr:hover {
  background: rgba(74, 123, 237, 0.05);
}

/* Tombol */
.btn-outline-primary {
  border-color: var(--primary);
  color: var(--primary-dark);
  border-radius: 10px;
  padding: 12px;
  font-weight: 600;
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.btn-outline-primary:hover {
  background: linear-gradient(135deg, var(--primary-dark), var(--primary));
  color: var(--text-light);
  transform: translateY(-3px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

/* Responsivitas */
@media (max-width: 768px) {
  .container {
    padding: 20px;
  }
  header {
    padding: 15px;
  }
  header h1 {
    font-size: 1.6rem;
  }
  header p {
    font-size: 0.95rem;
  }
  .card-header {
    font-size: 1.1rem;
    padding: 15px;
  }
  .card-body {
    padding: 15px;
  }
  .table {
    font-size: 0.85rem;
  }
  .table th, .table td {
    padding: 8px;
  }
  .accordion-button {
    padding: 10px 15px;
    font-size: 0.9rem;
  }
}

@media (max-width: 576px) {
  .status-count {
    flex-direction: column;
    gap: 6px;
  }
  .card {
    margin-bottom: 20px;
  }
}
</style>

<section class="container py-5">
    <header class="mb-4">
        <h1>Riwayat Presensi Ekstrakurikuler</h1>
        <p>Halo, <strong><?= htmlspecialchars($nama_siswa) ?></strong> (NIS: <?= htmlspecialchars($nis) ?>)</p>
    </header>

    <?php if (empty($ekstra_list)): ?>
        <article class="alert alert-info">
            Anda belum terdaftar di ekstrakurikuler manapun.
        </article>
    <?php else: ?>
        <div class="row">
            <?php foreach ($ekstra_list as $ekstra): 
                $id_ekstra = $ekstra['id_ekstra'];
                $presensi_ekstra = $presensi_per_ekstra[$id_ekstra] ?? null;
                $jumlah_presensi = $presensi_ekstra ? count($presensi_ekstra['presensi']) : 0;

                $statistik = ['H'=>0, 'I'=>0, 'S'=>0, 'A'=>0];
                if ($presensi_ekstra) {
                    foreach ($presensi_ekstra['presensi'] as $presensi) {
                        if (isset($statistik[$presensi['status']])) {
                            $statistik[$presensi['status']]++;
                        }
                    }
                }
            ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?= htmlspecialchars($ekstra['nama_ekstra']) ?></h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-1">
                                <i class="bi bi-person-fill" style="width: 20px; margin-right: 8px; color: var(--accent);"></i>
                                <strong>Pembina:</strong> <?= htmlspecialchars($ekstra['nama_pembina']) ?>
                            </p>
                            <p class="mb-1">
                                <i class="bi bi-calendar-event" style="width: 20px; margin-right: 8px; color: var(--accent);"></i>
                                <strong>Jadwal:</strong> <?= htmlspecialchars($ekstra['hari']) ?>,
                                <?= date('H:i', strtotime($ekstra['jam_mulai'])) ?>-<?= date('H:i', strtotime($ekstra['jam_selesai'])) ?>
                            </p>
                            <p class="mb-0">
                                <i class="bi bi-check-circle-fill" style="width: 20px; margin-right: 8px; color: var(--accent);"></i>
                                <strong>Total Presensi:</strong> <?= $jumlah_presensi ?> kali
                            </p>

                            <?php if ($jumlah_presensi > 0): ?>
                                <div class="status-count">
                                    <div class="status-item"><span class="badge bg-success">H</span><small><?= $statistik['H'] ?></small></div>
                                    <div class="status-item"><span class="badge bg-warning text-dark">I</span><small><?= $statistik['I'] ?></small></div>
                                    <div class="status-item"><span class="badge bg-info">S</span><small><?= $statistik['S'] ?></small></div>
                                    <div class="status-item"><span class="badge bg-danger">A</span><small><?= $statistik['A'] ?></small></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($presensi_ekstra && $jumlah_presensi > 0): ?>
                            <div class="card-footer bg-transparent">
                                <button class="btn btn-outline-primary w-100" type="button" data-bs-toggle="collapse" 
                                    data-bs-target="#collapse<?= $id_ekstra ?>" aria-expanded="false" 
                                    aria-controls="collapse<?= $id_ekstra ?>" aria-label="Lihat detail presensi untuk <?= htmlspecialchars($ekstra['nama_ekstra']) ?>">
                                    Lihat Detail Presensi
                                </button>
                            </div>
                            <div class="collapse" id="collapse<?= $id_ekstra ?>">
                                <div class="card-body border-top">
                                    <div class="table-responsive">
                                        <table class="table table-sm mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Tanggal</th>
                                                    <th>Status</th>
                                                    <th>Catatan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($presensi_ekstra['presensi'] as $rp): ?>
                                                    <tr>
                                                        <td><?= date('d/m/Y', strtotime($rp['tanggal'])) ?></td>
                                                        <td>
                                                            <?php 
                                                            $status = [
                                                                'H'=>'<span class="badge bg-success">Hadir</span>',
                                                                'I'=>'<span class="badge bg-warning text-dark">Izin</span>',
                                                                'S'=>'<span class="badge bg-info">Sakit</span>',
                                                                'A'=>'<span class="badge bg-danger">Alpa</span>'
                                                            ];
                                                            echo $status[$rp['status']] ?? '<span class="badge bg-light text-dark">Unknown</span>';
                                                            ?>
                                                        </td>
                                                        <td><?= !empty($rp['catatan']) ? htmlspecialchars($rp['catatan']) : '-' ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="card-footer">
                                <div class="alert alert-warning mb-0 py-2 text-center">
                                    <small>Belum ada riwayat presensi</small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>