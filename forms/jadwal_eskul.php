<?php
require_once 'config.php';

// Cek session siswa
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'siswa') {
    echo '<script>window.location.href = "login.php";</script>';
    exit;
}

$nis = $_SESSION['user']['nis'] ?? '';
$nama_siswa = $_SESSION['user']['nama'] ?? '';

// Query yang sesuai dengan struktur database Anda
$stmt = $pdo->prepare("SELECT 
                        e.id_ekstra, 
                        e.nama_ekstra, 
                        e.hari, 
                        e.jam_mulai, 
                        e.jam_selesai,
                        p.id_pembina,
                        p.nama as nama_pembina,
                        pe.tgl_daftar
                      FROM tb_peserta_ekstra pe
                      JOIN tb_ekstrakurikuler e ON pe.id_ekstra = e.id_ekstra
                      JOIN tb_pembina p ON e.id_pembina = p.id_pembina
                      WHERE pe.nis = ?");
$stmt->execute([$nis]);
$ekstra_siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

  .alert-success {
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(40, 167, 69, 0.05));
    border: 1px solid var(--success);
    color: var(--success);
  }

  .alert-info {
    background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(23, 162, 184, 0.05));
    border: 1px solid var(--info);
    color: var(--info);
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
    border-radius: 12px 12px 0 0;
    padding: 20px;
    position: relative;
  }

  .card-header h2 {
    color: #ffffff; /* Nama ekstrakurikuler berwarna putih murni */
    font-weight: 700;
    font-size: 1.3rem;
    margin: 0;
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

  .card-body i {
    width: 20px;
    margin-right: 8px;
    color: var(--accent);
  }

  .card-footer {
    padding: 20px;
    background: transparent;
    border-top: none;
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

  .btn-outline-primary i {
    margin-right: 8px;
  }

  /* Modal */
  .modal-content {
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
    border: none;
  }

  .modal-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    color: var(--text-light);
    border-radius: 12px 12px 0 0;
    padding: 20px;
  }

  .modal-header h2 {
    color: #ffffff; /* Nama ekstrakurikuler di modal juga putih murni */
    font-weight: 700;
    font-size: 1.3rem;
    margin: 0;
  }

  .modal-header .btn-close {
    filter: invert(1) grayscale(100%) brightness(200%); /* Tombol close berwarna putih */
  }

  .modal-body {
    padding: 25px;
  }

  .modal-body h3 {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--primary-dark);
    margin-bottom: 15px;
  }

  .list-group-item {
    border: none;
    padding: 12px 0;
    display: flex;
    align-items: center;
    color: var(--primary-dark);
    font-size: 1rem;
    transition: background 0.3s;
  }

  .list-group-item:hover {
    background: rgba(74, 123, 237, 0.05);
  }

  .list-group-item i {
    width: 20px;
    margin-right: 8px;
    color: var(--accent);
  }

  .modal-footer {
    border-top: none;
    padding: 20px;
  }

  .btn-secondary {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    color: var(--text-light);
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-weight: 600;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  }

  .btn-secondary:hover {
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
      padding: 15px;
    }
    .card-header h2 {
      font-size: 1.1rem;
    }
    .card-body {
      padding: 15px;
    }
    .modal-body {
      padding: 15px;
    }
    .list-group-item {
      font-size: 0.9rem;
    }
  }

  @media (max-width: 576px) {
    .modal-dialog {
      margin: 10px;
    }
    .modal-header h2 {
      font-size: 1.1rem;
    }
  }
</style>

<section class="container py-5">
    <header class="mb-4">
        <h1>Ekstrakurikuler yang Saya Ikuti</h1>
        <p class="lead">Halo, <?= htmlspecialchars($nama_siswa) ?> (NIS: <?= htmlspecialchars($nis) ?>)</p>
    </header>

    <!-- Notifikasi -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (empty($ekstra_siswa)): ?>
        <article class="alert alert-info">
            Anda belum terdaftar di ekstrakurikuler apapun.
        </article>
    <?php else: ?>
        <section class="row g-4">
            <?php foreach ($ekstra_siswa as $es): ?>
                <article class="col-md-6 col-lg-4">
                    <figure class="card h-100">
                        <header class="card-header">
                            <h2 class="h5 mb-0"><?= htmlspecialchars($es['nama_ekstra']) ?></h2>
                        </header>
                        <section class="card-body">
                            <!-- Hanya Hari -->
                            <p class="card-text">
                                <i class="bi bi-calendar-event"></i> 
                                <strong>Hari:</strong> <?= htmlspecialchars($es['hari']) ?>
                            </p>
                            <!-- Hanya Pembina -->
                            <p class="card-text">
                                <i class="bi bi-person"></i> 
                                <strong>Pembina:</strong> <?= htmlspecialchars($es['nama_pembina']) ?>
                            </p>
                        </section>
                        <footer class="card-footer bg-transparent d-grid gap-2">
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" 
                                data-bs-target="#detailModal<?= $es['id_ekstra'] ?>" aria-label="Lihat detail <?= htmlspecialchars($es['nama_ekstra']) ?>">
                                <i class="bi bi-eye-fill"></i> Lihat Detail
                            </button>
                        </footer>
                    </figure>
                </article>

                <!-- Modal Detail -->
                <div class="modal fade" id="detailModal<?= $es['id_ekstra'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title h5">Detail <?= htmlspecialchars($es['nama_ekstra']) ?></h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <!-- Informasi Jadwal -->
                                    <div class="col-md-6">
                                        <h3 class="h6">Informasi Jadwal</h3>
                                        <ul class="list-group list-group-flush mb-3">
                                            <li class="list-group-item">
                                                <i class="bi bi-calendar-event"></i> 
                                                <strong>Hari:</strong> <?= htmlspecialchars($es['hari']) ?>
                                            </li>
                                            <li class="list-group-item">
                                                <i class="bi bi-clock"></i> 
                                                <strong>Jam:</strong> 
                                                <?= date('H:i', strtotime($es['jam_mulai'])) ?> - <?= date('H:i', strtotime($es['jam_selesai'])) ?>
                                            </li>
                                            <li class="list-group-item">
                                                <i class="bi bi-calendar-check"></i> 
                                                <strong>Tanggal Daftar:</strong> 
                                                <?= date('d F Y', strtotime($es['tgl_daftar'])) ?>
                                            </li>
                                        </ul>
                                    </div>
                                    <!-- Informasi Pembina -->
                                    <div class="col-md-6">
                                        <h3 class="h6">Informasi Pembina</h3>
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">
                                                <i class="bi bi-person"></i> 
                                                <strong>Nama:</strong> <?= htmlspecialchars($es['nama_pembina']) ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>