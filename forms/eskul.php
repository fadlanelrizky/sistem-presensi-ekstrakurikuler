<?php
include 'config.php';

// Ambil data pembina untuk dropdown
$stmt = $pdo->query("SELECT id_pembina, nama FROM tb_pembina");
$pembina = $stmt->fetchAll();

// Proses Tambah Ekstra
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_ekstra'])) {
        $nama_ekstra = trim($_POST['nama_ekstra']);
        $id_pembina = trim($_POST['id_pembina']);
        $hari = trim($_POST['hari']);
        $jam_mulai = trim($_POST['jam_mulai']);
        $jam_selesai = trim($_POST['jam_selesai']);
        
        // Validasi input
        if (empty($nama_ekstra) || empty($id_pembina) || empty($hari) || empty($jam_mulai) || empty($jam_selesai)) {
            echo "<script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Semua field harus diisi!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#2a4b8d'
                    });
                  </script>";
        } else {
            // Validasi waktu: jam mulai harus sebelum jam selesai
            if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Jam mulai harus sebelum jam selesai!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        });
                      </script>";
            } else {
                // Cek apakah pembina sudah mengampu ekstra di hari dan jam yang sama
                $stmt = $pdo->prepare("
                    SELECT * FROM tb_ekstrakurikuler 
                    WHERE id_pembina = ? 
                    AND hari = ? 
                    AND (
                        (jam_mulai <= ? AND jam_selesai > ?) OR 
                        (jam_mulai < ? AND jam_selesai >= ?) OR
                        (jam_mulai >= ? AND jam_selesai <= ?)
                    )
                ");
                $stmt->execute([
                    $id_pembina, 
                    $hari, 
                    $jam_mulai, $jam_mulai,
                    $jam_selesai, $jam_selesai,
                    $jam_mulai, $jam_selesai
                ]);
                
                if ($stmt->rowCount() > 0) {
                    $konflik = $stmt->fetch();
                    echo "<script>
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: 'Pembina ini sudah mengampu ekstra \"{$konflik['nama_ekstra']}\" pada hari {$hari} pukul {$konflik['jam_mulai']} - {$konflik['jam_selesai']}. Silakan pilih hari/jam yang berbeda!',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#2a4b8d'
                            });
                          </script>";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO tb_ekstrakurikuler (nama_ekstra, id_pembina, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)");
                        $input = $stmt->execute([$nama_ekstra, $id_pembina, $hari, $jam_mulai, $jam_selesai]);
                        
                        if ($input) {
                            echo "<script>
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil!',
                                        text: 'Ekstrakurikuler berhasil ditambahkan!',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#2a4b8d'
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            window.location.href = 'index.php?page=ekstra';
                                        }
                                    });
                                  </script>";
                        } else {
                            echo "<script>
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal!',
                                        text: 'Terjadi kesalahan saat menambahkan ekstrakurikuler!',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#2a4b8d'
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
                                    confirmButtonColor: '#2a4b8d'
                                });
                              </script>";
                    }
                }
            }
        }
    }

    // Proses Edit Ekstra
    if (isset($_POST['edit_ekstra'])) {
        $id_ekstra = $_POST['id_ekstra'];
        $nama_ekstra = trim($_POST['nama_ekstra']);
        $id_pembina = trim($_POST['id_pembina']);
        $hari = trim($_POST['hari']);
        $jam_mulai = trim($_POST['jam_mulai']);
        $jam_selesai = trim($_POST['jam_selesai']);
        
        // Validasi input
        if (empty($nama_ekstra) || empty($id_pembina) || empty($hari) || empty($jam_mulai) || empty($jam_selesai)) {
            echo "<script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Semua field harus diisi!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#2a4b8d'
                    });
                  </script>";
        } else {
            // Validasi waktu
            if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Jam mulai harus sebelum jam selesai!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        });
                      </script>";
            } else {
                // Cek konflik jadwal
                $stmt = $pdo->prepare("
                    SELECT * FROM tb_ekstrakurikuler 
                    WHERE id_pembina = ? 
                    AND hari = ? 
                    AND id_ekstra != ?
                    AND (
                        (jam_mulai <= ? AND jam_selesai > ?) OR 
                        (jam_mulai < ? AND jam_selesai >= ?) OR
                        (jam_mulai >= ? AND jam_selesai <= ?)
                    )
                ");
                $stmt->execute([
                    $id_pembina, 
                    $hari, 
                    $id_ekstra,
                    $jam_mulai, $jam_mulai,
                    $jam_selesai, $jam_selesai,
                    $jam_mulai, $jam_selesai
                ]);
                
                if ($stmt->rowCount() > 0) {
                    $konflik = $stmt->fetch();
                    echo "<script>
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: 'Pembina ini sudah mengampu ekstra \"{$konflik['nama_ekstra']}\" pada hari {$hari} pukul {$konflik['jam_mulai']} - {$konflik['jam_selesai']}. Silakan pilih hari/jam yang berbeda!',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#2a4b8d'
                            });
                          </script>";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE tb_ekstrakurikuler SET nama_ekstra = ?, id_pembina = ?, hari = ?, jam_mulai = ?, jam_selesai = ? WHERE id_ekstra = ?");
                        $input = $stmt->execute([$nama_ekstra, $id_pembina, $hari, $jam_mulai, $jam_selesai, $id_ekstra]);
                        
                        if ($input) {
                            echo "<script>
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil!',
                                        text: 'Ekstrakurikuler berhasil diupdate!',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#2a4b8d'
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            window.location.href = 'index.php?page=ekstra';
                                        }
                                    });
                                  </script>";
                        } else {
                            echo "<script>
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal!',
                                        text: 'Terjadi kesalahan saat mengupdate ekstrakurikuler!',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#2a4b8d'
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
                                    confirmButtonColor: '#2a4b8d'
                                });
                              </script>";
                    }
                }
            }
        }
    }

    // Proses Delete Ekstra
    if (isset($_POST['delete_ekstra'])) {
        $id_ekstra = $_POST['id_ekstra'];
        try {
            $stmt = $pdo->prepare("DELETE FROM tb_ekstrakurikuler WHERE id_ekstra = ?");
            $deleted = $stmt->execute([$id_ekstra]);
            
            if ($deleted) {
                echo "<script>
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Ekstrakurikuler berhasil dihapus!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php?page=ekstra';
                            }
                        });
                      </script>";
            } else {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan saat menghapus ekstrakurikuler!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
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
                        confirmButtonColor: '#2a4b8d'
                    });
                  </script>";
        }
    }
}

// Handle search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page_num']) ? max(1, intval($_GET['page_num'])) : 1;
$per_page = isset($_GET['per_page']) ? max(5, intval($_GET['per_page'])) : 15;

// Query dasar dengan join ke tabel pembina
$sql = "SELECT e.*, p.nama as nama_pembina 
        FROM tb_ekstrakurikuler e 
        JOIN tb_pembina p ON e.id_pembina = p.id_pembina 
        WHERE 1=1";

// Tambahkan kondisi search jika ada
if (!empty($search)) {
    $sql .= " AND (e.nama_ekstra LIKE :search OR p.nama LIKE :search OR e.hari LIKE :search)";
}

$sql .= " ORDER BY e.hari, e.jam_mulai";

// Query untuk mendapatkan total data
$count_sql = str_replace('e.*, p.nama as nama_pembina', 'COUNT(*) as total', $sql);
$stmt = $pdo->prepare($count_sql);
if (!empty($search)) {
    $stmt->bindValue(':search', '%'.$search.'%');
}
$stmt->execute();
$total = $stmt->fetchColumn();

// Hitung total halaman
$total_pages = ceil($total / $per_page);

// Tambahkan limit untuk pagination
$offset = ($page - 1) * $per_page;
$sql .= " LIMIT :offset, :per_page";

// Eksekusi query utama
$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->bindValue(':search', '%'.$search.'%');
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$stmt->execute();
$ekstra = $stmt->fetchAll();

// Fungsi untuk menampilkan hari dalam Bahasa Indonesia
function displayHari($hari) {
    $days = [
        'Senin' => 'Senin',
        'Selasa' => 'Selasa', 
        'Rabu' => 'Rabu',
        'Kamis' => 'Kamis',
        'Jumat' => 'Jumat',
        'Sabtu' => 'Sabtu'
    ];
    return $days[$hari] ?? $hari;
}

// Fungsi untuk menghasilkan link pagination dengan parameter yang ada
function generatePaginationLink($page, $params = []) {
    $currentParams = $_GET;
    unset($currentParams['page_num']);
    
    $mergedParams = array_merge($currentParams, $params);
    $queryString = http_build_query($mergedParams);
    
    return 'index.php?' . $queryString . (!empty($queryString) ? '&' : '') . 'page_num=' . $page;
}
?>

<style>
  /* Variabel CSS sesuai tema sidebar */
  :root {
    --primary-dark: #1a3a6c;
    --primary: #2a4b8d;
    --primary-light: #3a5bb0;
    --accent: #4a7bed;
    --text-light: #f8f9fa;
  }

  /* Card styling */
  .card {
    background: white;
    border: none;
    border-radius: 12px;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s;
  }

  .card:hover {
    transform: translateY(-5px);
  }

  .card-title {
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 20px;
    font-size: 1.5rem;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  /* Button styling */
  .btn-primary {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    border: none;
    border-radius: 8px;
    padding: 10px 20px;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
  }

  .btn-primary:hover {
    background: var(--primary-light);
    transform: translateY(-2px);
  }

  .btn-primary i {
    margin-right: 8px;
  }

  .btn-outline-secondary, .btn-outline-danger {
    border-radius: 8px;
    transition: all 0.3s;
  }

  .btn-outline-secondary:hover {
    background: var(--primary);
    color: var(--text-light);
    transform: translateY(-2px);
  }

  .btn-outline-danger:hover {
    background: rgba(231, 76, 60, 0.8);
    color: var(--text-light);
    border-color: rgba(231, 76, 60, 0.8);
    transform: translateY(-2px);
  }

  .btn-warning, .btn-info, .btn-danger {
    border-radius: 8px;
    transition: all 0.3s;
    padding: 6px 12px;
  }

  .btn-warning:hover, .btn-info:hover, .btn-danger:hover {
    transform: translateY(-2px);
  }

  /* Table styling */
  .table {
    border-radius: 8px;
    overflow: hidden;
  }

  .table th {
    background: var(--primary-dark);
    color: var(--text-light);
    text-transform: uppercase;
    font-size: 0.9rem;
    letter-spacing: 1px;
    padding: 12px;
  }

  .table td {
    vertical-align: middle;
    padding: 12px;
    transition: background 0.3s;
  }

  .table tr {
    transition: all 0.3s;
    animation: fadeIn 0.5s ease-in;
  }

  .table tr:hover {
    background: rgba(74, 123, 237, 0.1);
  }

  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Form and input styling */
  .form-control, .form-select {
    border-radius: 8px;
    border: 1px solid var(--primary);
    transition: all 0.3s;
  }

  .form-control:focus, .form-select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 8px rgba(74, 123, 237, 0.3);
  }

  .input-group {
    border-radius: 8px;
    overflow: hidden;
  }

  .form-label.required::after {
    content: '*';
    color: #dc3545;
    margin-left: 4px;
  }

  /* Modal styling */
  .modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
  }

  .modal-header {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    color: var(--text-light);
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
    padding: 15px 20px;
  }

  .modal-title {
    font-weight: 700;
    font-size: 1.25rem;
  }

  .modal-body {
    padding: 20px;
  }

  .modal-footer {
    border-top: 1px solid rgba(0, 0, 0, 0.1);
    padding: 15px 20px;
  }

  /* Pagination styling */
  .pagination .page-link {
    border-radius: 8px;
    margin: 0 3px;
    color: var(--primary-dark);
    transition: all 0.3s;
  }

  .pagination .page-item.active .page-link {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    color: var(--text-light);
    border-color: var(--primary);
  }

  .pagination .page-link:hover {
    background: var(--primary-light);
    color: var(--text-light);
  }

  .pagination .page-item.disabled .page-link {
    color: #6c757d;
    cursor: not-allowed;
  }

  /* Alert styling */
  .alert-info {
    border-radius: 8px;
    background: rgba(74, 123, 237, 0.1);
    border: 1px solid var(--accent);
    color: var(--primary-dark);
  }

  /* Accessibility enhancements */
  .btn:focus, .form-control:focus, .form-select:focus {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
  }

  /* Responsive adjustments */
  @media (max-width: 768px) {
    .card {
      margin: 10px;
    }
    .table th, .table td {
      font-size: 0.85rem;
      padding: 8px;
    }
    .action-buttons {
      flex-direction: column;
      gap: 5px;
    }
    .input-group {
      flex-direction: column;
      gap: 10px;
    }
    .input-group .form-control, .input-group .btn {
      width: 100%;
    }
  }

  /* SweetAlert2 custom styling */
  .swal2-popup {
    border-radius: 12px;
  }

  .swal2-title {
    color: var(--primary-dark);
    font-weight: 700;
  }

  .swal2-content {
    color: #333;
  }

  .swal2-confirm {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary)) !important;
    border-radius: 8px !important;
    transition: all 0.3s;
  }

  .swal2-confirm:hover {
    background: var(--primary-light) !important;
    transform: translateY(-2px);
  }

  .swal2-cancel {
    background: #dc3545 !important;
    border-radius: 8px !important;
    transition: all 0.3s;
  }

  .swal2-cancel:hover {
    background: rgba(231, 76, 60, 0.8) !important;
    transform: translateY(-2px);
  }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Manajemen Ekstrakurikuler</h5>
                    
                    <!-- Button trigger modal -->
                    <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addEkstraModal">
                        <i class="bi bi-plus-circle"></i> Tambah Ekstra Baru
                    </button>

                    <!-- Search Form and Pagination Options -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <form method="GET" class="d-flex gap-2">
                            <input type="hidden" name="page" value="ekstra">
                            <div class="input-group" style="width: 300px;">
                                <input type="text" class="form-control" name="search" placeholder="Cari nama ekstra/pembina..." value="<?= htmlspecialchars($search) ?>" aria-label="Search ekstrakurikuler">
                                <button class="btn btn-outline-secondary" type="submit" aria-label="Search"><i class="bi bi-search"></i> Cari</button>
                                <?php if (!empty($search)): ?>
                                    <a href="index.php?page=ekstra" class="btn btn-outline-danger" aria-label="Reset search">Reset</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Table with stripped rows -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Ekstra</th>
                                    <th>Pembina</th>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ekstra)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Tidak ada data ditemukan</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($ekstra as $index => $item): ?>
                                    <tr>
                                        <td><?= $index + 1 + $offset ?></td>
                                        <td><?= htmlspecialchars($item['nama_ekstra']) ?></td>
                                        <td><?= htmlspecialchars($item['nama_pembina']) ?></td>
                                        <td><?= displayHari($item['hari']) ?></td>
                                        <td><?= date('H:i', strtotime($item['jam_mulai'])) ?> - <?= date('H:i', strtotime($item['jam_selesai'])) ?></td>
                                        <td>
                                            <div class="action-buttons d-flex gap-1">
                                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $item['id_ekstra'] ?>" aria-label="Edit ekstrakurikuler">
                                                    <i class="bi bi-pencil text-white"></i> Edit
                                                </button>
                                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?= $item['id_ekstra'] ?>" aria-label="View details">
                                                    <i class="bi bi-eye text-white"></i> Detail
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
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <!-- Previous Page Link -->
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= generatePaginationLink($page - 1) ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <!-- Page Number Links -->
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $start_page + 4);
                            if ($end_page - $start_page < 4) {
                                $start_page = max(1, $end_page - 4);
                            }
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= generatePaginationLink($i) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <!-- Next Page Link -->
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= generatePaginationLink($page + 1) ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    
                    <div class="text-center text-muted">
                        Menampilkan <?= $offset + 1 ?> - <?= min($offset + $per_page, $total) ?> dari <?= $total ?> data
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Ekstra Modal -->
<div class="modal fade" id="addEkstraModal" tabindex="-1" aria-labelledby="addEkstraModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="addEkstraForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEkstraModalLabel">Tambah Ekstrakurikuler Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nama_ekstra" class="form-label required">Nama Ekstrakurikuler</label>
                        <input type="text" class="form-control" id="nama_ekstra" name="nama_ekstra" required aria-required="true">
                    </div>
                    
                    <div class="mb-3">
                        <label for="id_pembina" class="form-label required">Pembina</label>
                        <select class="form-select" id="id_pembina" name="id_pembina" required aria-required="true">
                            <option value="">-- Pilih Pembina --</option>
                            <?php foreach ($pembina as $p): ?>
                                <option value="<?= $p['id_pembina'] ?>">
                                    <?= htmlspecialchars($p['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hari" class="form-label required">Hari</label>
                        <select class="form-select" id="hari" name="hari" required aria-required="true">
                            <option value="">-- Pilih Hari --</option>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jam_mulai" class="form-label required">Jam Mulai</label>
                                <input type="time" class="form-control time-input" id="jam_mulai" name="jam_mulai" required aria-required="true">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jam_selesai" class="form-label required">Jam Selesai</label>
                                <input type="time" class="form-control time-input" id="jam_selesai" name="jam_selesai" required aria-required="true">
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong>Informasi:</strong> Sistem akan memvalidasi agar pembina tidak memiliki jadwal yang bentrok di hari dan jam yang sama.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="add_ekstra" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals -->
<?php foreach ($ekstra as $item): ?>
<div class="modal fade" id="editModal<?= $item['id_ekstra'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $item['id_ekstra'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Ekstrakurikuler</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_ekstra" value="<?= $item['id_ekstra'] ?>">
                    
                    <div class="mb-3">
                        <label for="nama_ekstra_<?= $item['id_ekstra'] ?>" class="form-label required">Nama Ekstrakurikuler</label>
                        <input type="text" class="form-control" id="nama_ekstra_<?= $item['id_ekstra'] ?>" name="nama_ekstra" value="<?= htmlspecialchars($item['nama_ekstra']) ?>" required aria-required="true">
                    </div>
                    
                    <div class="mb-3">
                        <label for="id_pembina_<?= $item['id_ekstra'] ?>" class="form-label required">Pembina</label>
                        <select class="form-select" id="id_pembina_<?= $item['id_ekstra'] ?>" name="id_pembina" required aria-required="true">
                            <option value="">-- Pilih Pembina --</option>
                            <?php foreach ($pembina as $p): ?>
                                <option value="<?= $p['id_pembina'] ?>" <?= ($p['id_pembina'] == $item['id_pembina']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hari_<?= $item['id_ekstra'] ?>" class="form-label required">Hari</label>
                        <select class="form-select" id="hari_<?= $item['id_ekstra'] ?>" name="hari" required aria-required="true">
                            <option value="">-- Pilih Hari --</option>
                            <option value="Senin" <?= ($item['hari'] == 'Senin') ? 'selected' : '' ?>>Senin</option>
                            <option value="Selasa" <?= ($item['hari'] == 'Selasa') ? 'selected' : '' ?>>Selasa</option>
                            <option value="Rabu" <?= ($item['hari'] == 'Rabu') ? 'selected' : '' ?>>Rabu</option>
                            <option value="Kamis" <?= ($item['hari'] == 'Kamis') ? 'selected' : '' ?>>Kamis</option>
                            <option value="Jumat" <?= ($item['hari'] == 'Jumat') ? 'selected' : '' ?>>Jumat</option>
                            <option value="Sabtu" <?= ($item['hari'] == 'Sabtu') ? 'selected' : '' ?>>Sabtu</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jam_mulai_<?= $item['id_ekstra'] ?>" class="form-label required">Jam Mulai</label>
                                <input type="time" class="form-control time-input" id="jam_mulai_<?= $item['id_ekstra'] ?>" name="jam_mulai" value="<?= $item['jam_mulai'] ?>" required aria-required="true">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jam_selesai_<?= $item['id_ekstra'] ?>" class="form-label required">Jam Selesai</label>
                                <input type="time" class="form-control time-input" id="jam_selesai_<?= $item['id_ekstra'] ?>" name="jam_selesai" value="<?= $item['jam_selesai'] ?>" required aria-required="true">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="edit_ekstra" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Detail Modals -->
<?php foreach ($ekstra as $item): 
    // Hitung jumlah peserta
    $stmt = $pdo->prepare("SELECT COUNT(*) as jumlah_peserta FROM tb_peserta_ekstra WHERE id_ekstra = ?");
    $stmt->execute([$item['id_ekstra']]);
    $jumlah_peserta = $stmt->fetchColumn();
?>
<div class="modal fade" id="detailModal<?= $item['id_ekstra'] ?>" tabindex="-1" aria-labelledby="detailModalLabel<?= $item['id_ekstra'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Ekstrakurikuler</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <p class="mb-1"><strong>Nama Ekstrakurikuler:</strong></p>
                    <p><?= htmlspecialchars($item['nama_ekstra']) ?></p>
                </div>
                
                <div class="mb-3">
                    <p class="mb-1"><strong>Pembina:</strong></p>
                    <p><?= htmlspecialchars($item['nama_pembina']) ?></p>
                </div>
                
                <div class="mb-3">
                    <p class="mb-1"><strong>Hari:</strong></p>
                    <p><?= displayHari($item['hari']) ?></p>
                </div>
                
                <div class="mb-3">
                    <p class="mb-1"><strong>Jam:</strong></p>
                    <p><?= date('H:i', strtotime($item['jam_mulai'])) ?> - <?= date('H:i', strtotime($item['jam_selesai'])) ?></p>
                </div>
                
                <div class="mb-3">
                    <p class="mb-1"><strong>Jumlah Peserta:</strong></p>
                    <p><?= $jumlah_peserta ?> siswa</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-danger btn-sm delete-ekstra-btn" data-id="<?= $item['id_ekstra'] ?>" data-jumlah="<?= $jumlah_peserta ?>" aria-label="Delete ekstrakurikuler">
                    <i class="bi bi-trash text-white"></i> Hapus
                </button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Reset form modal when closed
    document.getElementById('addEkstraModal').addEventListener('hidden.bs.modal', function () {
        this.querySelector('form').reset();
    });

    // Client-side time validation for add form
    document.getElementById('addEkstraForm').addEventListener('submit', function(e) {
        const jamMulai = document.getElementById('jam_mulai').value;
        const jamSelesai = document.getElementById('jam_selesai').value;
        
        if (jamMulai && jamSelesai && jamMulai >= jamSelesai) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: 'Jam mulai harus sebelum jam selesai!',
                confirmButtonText: 'OK',
                confirmButtonColor: '#2a4b8d'
            });
        }
    });

    // Client-side time validation for edit modals
    document.querySelectorAll('form[action=""]').forEach(form => {
        if (form.id !== 'addEkstraForm') {
            form.addEventListener('submit', function(e) {
                const jamMulai = form.querySelector('input[name="jam_mulai"]').value;
                const jamSelesai = form.querySelector('input[name="jam_selesai"]').value;
                
                if (jamMulai && jamSelesai && jamMulai >= jamSelesai) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Jam mulai harus sebelum jam selesai!',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#2a4b8d'
                    });
                }
            });
        }
    });

    // Delete button handler with confirmation
    document.querySelectorAll('.delete-ekstra-btn').forEach(button => {
        button.addEventListener('click', function() {
            const idEkstra = this.getAttribute('data-id');
            const jumlahPeserta = parseInt(this.getAttribute('data-jumlah'));
            const message = jumlahPeserta > 0 
                ? 'Ekstrakurikuler ini mempunyai anggota, apakah anda yakin ingin melakukan delete?'
                : 'Apakah anda yakin ingin menghapus ekstrakurikuler ini?';

            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Hapus',
                text: message,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#2a4b8d',
                cancelButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';
                    form.innerHTML = `
                        <input type="hidden" name="delete_ekstra" value="1">
                        <input type="hidden" name="id_ekstra" value="${idEkstra}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
</script>