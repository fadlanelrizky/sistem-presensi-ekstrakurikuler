<?php
// Proses Login dan Session (tetap sama)
require_once 'config.php';

// Cek session siswa
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'siswa') {
    echo '<script>window.location.href = "login.php";</script>';
    exit;
}

$nis = $_SESSION['user']['nis'] ?? '';
$nama_siswa = $_SESSION['user']['nama'] ?? '';

// Proses Pendaftaran Ekstrakurikuler (tetap sama)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['daftar_ekstra'])) {
    $id_ekstra = filter_input(INPUT_POST, 'id_ekstra', FILTER_SANITIZE_NUMBER_INT);
    $tgl_daftar = date('Y-m-d');
    
    $stmt = $pdo->prepare("SELECT * FROM tb_peserta_ekstra WHERE nis = ? AND id_ekstra = ?");
    $stmt->execute([$nis, $id_ekstra]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "Anda sudah terdaftar di ekstrakurikuler ini!";
    } else {
        $stmt = $pdo->prepare("SELECT hari, jam_mulai, jam_selesai FROM tb_ekstrakurikuler WHERE id_ekstra = ?");
        $stmt->execute([$id_ekstra]);
        $ekstra_baru = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT e.hari, e.jam_mulai, e.jam_selesai 
                            FROM tb_peserta_ekstra pe
                            JOIN tb_ekstrakurikuler e ON pe.id_ekstra = e.id_ekstra
                            WHERE pe.nis = ?");
        $stmt->execute([$nis]);
        $ekstra_siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $jadwal_tabrakan = false;
        foreach ($ekstra_siswa as $es) {
            if ($es['hari'] == $ekstra_baru['hari']) {
                $mulai_baru = strtotime($ekstra_baru['jam_mulai']);
                $selesai_baru = strtotime($ekstra_baru['jam_selesai']);
                $mulai_ada = strtotime($es['jam_mulai']);
                $selesai_ada = strtotime($es['jam_selesai']);
                
                if (($mulai_baru >= $mulai_ada && $mulai_baru < $selesai_ada) ||
                    ($selesai_baru > $mulai_ada && $selesai_baru <= $selesai_ada) ||
                    ($mulai_baru <= $mulai_ada && $selesai_baru >= $selesai_ada)) {
                    $jadwal_tabrakan = true;
                    break;
                }
            }
        }
        
        if ($jadwal_tabrakan) {
            $_SESSION['error'] = "Jadwal bertabrakan dengan ekstrakurikuler lain yang sudah Anda ikuti!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO tb_peserta_ekstra (nis, id_ekstra, tgl_daftar) VALUES (?, ?, ?)");
                $stmt->execute([$nis, $id_ekstra, $tgl_daftar]);
                
                $_SESSION['success'] = "Pendaftaran berhasil!";
                echo '<script>window.location.href = "index.php?page=dash_siswa";</script>';
                exit;
            } catch (PDOException $e) {
                $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
            }
        }
    }
}

// Ambil Data Ekstrakurikuler (tetap sama)
$stmt = $pdo->query("SELECT e.*, p.nama as nama_pembina 
                    FROM tb_ekstrakurikuler e 
                    JOIN tb_pembina p ON e.id_pembina = p.id_pembina
                    ORDER BY e.nama_ekstra ASC");
$ekstra = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id_ekstra FROM tb_peserta_ekstra WHERE nis = ?");
$stmt->execute([$nis]);
$ekstra_siswa_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- CSS untuk Menerapkan Tema Sidebar -->
<style>
  /* Variabel CSS sama dengan sidebar */
  :root {
    --primary-dark: #1a3a6c;
    --primary: #2a4b8d;
    --primary-light: #3a5bb0;
    --accent: #4a7bed;
    --text-light: #f8f9fa;
  }

  /* Container utama */
  .container {
    background: #f4f6f9;
    border-radius: 8px;
    padding: 30px;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
  }


  header h1 {
    font-weight: 700;
    font-size: 1.8rem;
    margin: 0;
  }

  header span {
    font-size: 1rem;
    opacity: 0.9;
  }

  /* Alert */
  .alert {
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    transition: all 0.3s;
  }

  .alert-success {
    background: rgba(40, 167, 69, 0.1);
    border: 1px solid #28a745;
    color: #009723ff;
  }

  .alert-danger {
    background: rgba(220, 53, 69, 0.1);
    border: 1px solid #dc3545;
    color: #dc3545;
  }

  .alert-info {
    background: rgba(23, 162, 184, 0.1);
    border: 1px solid #17a2b8;
    color: #17a2b8;
  }

  /* Card untuk setiap ekstrakurikuler */
  .card {
    border: none;
    border-radius: 8px;
    background: white;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  }

  .card-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    color: var(--text-light);
    border-radius: 8px 8px 0 0;
    padding: 15px;
    font-weight: 600;
    font-size: 1.2rem;
  }

  .card-body {
    padding: 20px;
    color: var(--primary-dark);
  }

  .card-body p {
    margin: 0 0 10px;
    display: flex;
    align-items: center;
  }

  .card-body i {
    width: 20px;
    margin-right: 10px;
    color: var(--accent);
  }

  .card-footer {
    padding: 15px;
    background: transparent;
    border-top: none;
  }

  /* Tombol */
  .btn {
    border-radius: 8px;
    padding: 10px;
    font-weight: 500;
    transition: all 0.3s;
  }

  .btn-primary {
    background: var(--primary);
    border: 1px solid var(--primary-dark);
  }

  .btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
  }

  .btn-success {
    background: rgba(40, 167, 69, 0.7);
    border: 1px solid #00b029ff;
  }

  .btn-success:disabled {
    opacity: 0.7;
  }

  .btn-secondary {
    background: rgba(108, 117, 125, 0.7);
    border: 1px solid #6c757d;
  }

  .btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
  }

  /* Modal */
  .modal-content {
    border-radius: 8px;
    border: none;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  }

  .modal-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    color: var(--text-light);
    border-radius: 8px 8px 0 0;
  }

  .modal-footer {
    border-top: none;
    padding: 15px;
  }

  /* Responsivitas */
  @media (max-width: 768px) {
    .container {
      padding: 15px;
    }
    header h1 {
      font-size: 1.5rem;
    }
    header span {
      font-size: 0.9rem;
    }
    .card-header {
      font-size: 1rem;
    }
    .card-body {
      padding: 15px;
    }
  }
</style>
<!-- Tampilan dengan Tag Alternatif -->
<section class="container py-5">
    <!-- Notifikasi -->
    <?php if (isset($_SESSION['error'])): ?>
        <article class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </article>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <article class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </article>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <header class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Daftar Ekstrakurikuler</h1>
        <span>Halo, <?= htmlspecialchars($nama_siswa) ?> (NIS: <?= htmlspecialchars($nis) ?>)</span>
    </header>

    <?php if (empty($ekstra)): ?>
        <article class="alert alert-info">
            Tidak ada ekstrakurikuler tersedia saat ini.
        </article>
    <?php else: ?>
        <!-- Modal Konfirmasi -->
        <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmModalLabel">Konfirmasi Pendaftaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin akan mendaftar di ekstrakurikuler ini?</p>
                        <p><strong id="ekstraName"></strong></p>
                        <p>Hari: <span id="ekstraDay"></span>, Jam: <span id="ekstraTime"></span></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <form id="confirmForm" method="POST" style="display: inline;">
                            <input type="hidden" name="id_ekstra" id="confirmIdEkstra">
                            <button type="submit" name="daftar_ekstra" class="btn btn-primary">Ya, Daftar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <section class="row g-4">
            <?php foreach ($ekstra as $e): ?>
                <article class="col-md-6 col-lg-4">
                    <figure class="card shadow-sm h-100">
                        <header class="card-header">
                            <h2><?= htmlspecialchars($e['nama_ekstra']) ?></h2>
                        </header>
                        <section class="card-body">
                            <p>
                                <i class="bi bi-person-fill"></i> 
                                <strong>Pembina:</strong> 
                                <?= htmlspecialchars($e['nama_pembina']) ?>
                            </p>
                            <p>
                                <i class="bi bi-calendar-event"></i> 
                                <strong>Hari:</strong> 
                                <?= htmlspecialchars($e['hari']) ?>
                            </p>
                            <p>
                                <i class="bi bi-clock"></i> 
                                <strong>Jam:</strong> 
                                <?= date('H:i', strtotime($e['jam_mulai'])) ?> - <?= date('H:i', strtotime($e['jam_selesai'])) ?>
                            </p>
                        </section>
                        <footer class="card-footer bg-transparent">
                            <?php if (in_array($e['id_ekstra'], $ekstra_siswa_ids)): ?>
                                <button class="btn btn-success w-100" disabled>
                                    <i class="bi bi-check-circle"></i> Sudah Terdaftar
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-primary w-100" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#confirmModal"
                                        data-ekstra-id="<?= $e['id_ekstra'] ?>"
                                        data-ekstra-name="<?= htmlspecialchars($e['nama_ekstra']) ?>"
                                        data-ekstra-day="<?= htmlspecialchars($e['hari']) ?>"
                                        data-ekstra-time="<?= date('H:i', strtotime($e['jam_mulai'])) ?> - <?= date('H:i', strtotime($e['jam_selesai'])) ?>">
                                    <i class="bi bi-plus-circle"></i> Daftar Sekarang
                                </button>
                            <?php endif; ?>
                        </footer>
                    </figure>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Script untuk menangani modal konfirmasi (tetap sama)
document.addEventListener('DOMContentLoaded', function() {
    const confirmModal = document.getElementById('confirmModal');
    
    confirmModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const ekstraId = button.getAttribute('data-ekstra-id');
        const ekstraName = button.getAttribute('data-ekstra-name');
        const ekstraDay = button.getAttribute('data-ekstra-day');
        const ekstraTime = button.getAttribute('data-ekstra-time');
        
        document.getElementById('ekstraName').textContent = ekstraName;
        document.getElementById('ekstraDay').textContent = ekstraDay;
        document.getElementById('ekstraTime').textContent = ekstraTime;
        document.getElementById('confirmIdEkstra').value = ekstraId;
    });
});
</script>