<?php
include 'config.php';

// Proses Tambah Pembina
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_pembina'])) {
        $nama = trim($_POST['nama']);
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        
        // Validasi input
        if (empty($nama) || empty($username) || empty($password)) {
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
            // Cek apakah username sudah ada
            $stmt = $pdo->prepare("SELECT id_pembina FROM tb_pembina WHERE username = ?");
            $stmt->execute([$username]);
            
            if ($stmt->rowCount() > 0) {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Username tersebut sudah digunakan!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        });
                      </script>";
            } else {
                try {
                    // Enkripsi password sebelum disimpan
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("INSERT INTO tb_pembina (nama, username, password) VALUES (?, ?, ?)");
                    $input = $stmt->execute([$nama, $username, $hashed_password]);
                    
                    if ($input) {
                        echo "<script>
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: 'Pembina berhasil ditambahkan!',
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#2a4b8d'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        window.location.href = 'index.php?page=pembina';
                                    }
                                });
                              </script>";
                    } else {
                        echo "<script>
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: 'Terjadi kesalahan saat menambahkan pembina!',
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
    
    // Proses Edit Pembina
    if (isset($_POST['edit_pembina'])) {
        $id_pembina = $_POST['id_pembina'];
        $nama = trim($_POST['nama']);
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        
        try {
            // Jika password diisi, update password
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tb_pembina SET nama = ?, username = ?, password = ? WHERE id_pembina = ?");
                $input = $stmt->execute([$nama, $username, $hashed_password, $id_pembina]);
            } else {
                // Jika password tidak diisi, jangan update password
                $stmt = $pdo->prepare("UPDATE tb_pembina SET nama = ?, username = ? WHERE id_pembina = ?");
                $input = $stmt->execute([$nama, $username, $id_pembina]);
            }
            
            if ($input) {
                echo "<script>
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Data pembina berhasil diupdate!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php?page=pembina';
                            }
                        });
                      </script>";
            } else {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan saat mengupdate data!',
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
    
    // Proses Hapus Pembina
    if (isset($_POST['delete_pembina'])) {
        $id_pembina = $_POST['id_pembina'];
        
        try {
            // Cek apakah pembina memiliki ekstrakurikuler
            $stmt = $pdo->prepare("SELECT id_ekstra FROM tb_ekstrakurikuler WHERE id_pembina = ?");
            $stmt->execute([$id_pembina]);
            
            if ($stmt->rowCount() > 0) {
                echo "<script>
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Pembina tidak dapat dihapus karena masih menangani ekstrakurikuler!',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#2a4b8d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php?page=pembina';
                            }
                        });
                      </script>";
            } else {
                $stmt = $pdo->prepare("DELETE FROM tb_pembina WHERE id_pembina = ?");
                $input = $stmt->execute([$id_pembina]);
                
                if ($input) {
                    echo "<script>
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Pembina berhasil dihapus!',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#2a4b8d'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = 'index.php?page=pembina';
                                }
                            });
                          </script>";
                } else {
                    echo "<script>
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: 'Terjadi kesalahan saat menghapus pembina!',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#2a4b8d'
                            });
                          </script>";
                }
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

// Query dasar
$sql = "SELECT id_pembina, nama, username FROM tb_pembina";

// Tambahkan kondisi search jika ada
if (!empty($search)) {
    $sql .= " WHERE nama LIKE :search OR username LIKE :search";
}

$sql .= " ORDER BY id_pembina ASC";

// Eksekusi query utama
$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->bindValue(':search', '%'.$search.'%');
}
$stmt->execute();
$pembina = $stmt->fetchAll();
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
  .form-control {
    border-radius: 8px;
    border: 1px solid var(--primary);
    transition: all 0.3s;
  }

  .form-control:focus {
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

  /* Accessibility enhancements */
  .btn:focus, .form-control:focus {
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
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Manajemen Pembina</h5>
                    
                    <!-- Button trigger modal -->
                    <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addPembinaModal">
                        <i class="bi bi-plus-circle"></i> Tambah Pembina Baru
                    </button>

                    <!-- Search Form -->
                    <form method="GET" class="mb-3">
                        <input type="hidden" name="page" value="pembina">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Cari nama/username pembina..." value="<?= htmlspecialchars($search) ?>" aria-label="Search pembina">
                            <button class="btn btn-outline-secondary" type="submit" aria-label="Search"><i class="bi bi-search"></i> Cari</button>
                            <?php if (!empty($search)): ?>
                                <a href="index.php?page=pembina" class="btn btn-outline-danger" aria-label="Reset search">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <!-- Table with stripped rows -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Pembina</th>
                                    <th>Username</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pembina)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Tidak ada data ditemukan</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pembina as $index => $item): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($item['nama']) ?></td>
                                        <td><?= htmlspecialchars($item['username']) ?></td>
                                        <td>
                                            <div class="action-buttons d-flex gap-1">
                                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $item['id_pembina'] ?>" aria-label="Edit pembina">
                                                    <i class="bi bi-pencil text-white"></i> Edit
                                                </button>
                                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?= $item['id_pembina'] ?>" aria-label="View details">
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
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Pembina Modal -->
<div class="modal fade" id="addPembinaModal" tabindex="-1" aria-labelledby="addPembinaModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPembinaModalLabel">Tambah Pembina Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nama" class="form-label required">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama" required aria-required="true">
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label required">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required aria-required="true">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label required">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required aria-required="true">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="add_pembina" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals -->
<?php foreach ($pembina as $item): 
    // Ambil data lengkap untuk edit
    $stmt = $pdo->prepare("SELECT * FROM tb_pembina WHERE id_pembina = ?");
    $stmt->execute([$item['id_pembina']]);
    $pembina_detail = $stmt->fetch();
?>
<div class="modal fade" id="editModal<?= $item['id_pembina'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $item['id_pembina'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pembina</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_pembina" value="<?= $item['id_pembina'] ?>">
                    <div class="mb-3">
                        <label for="nama_<?= $item['id_pembina'] ?>" class="form-label required">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama_<?= $item['id_pembina'] ?>" name="nama" value="<?= htmlspecialchars($pembina_detail['nama']) ?>" required aria-required="true">
                    </div>
                    <div class="mb-3">
                        <label for="username_<?= $item['id_pembina'] ?>" class="form-label required">Username</label>
                        <input type="text" class="form-control" id="username_<?= $item['id_pembina'] ?>" name="username" value="<?= htmlspecialchars($pembina_detail['username']) ?>" required aria-required="true">
                    </div>
                    <div class="mb-3">
                        <label for="password_<?= $item['id_pembina'] ?>" class="form-label">Password (Kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" class="form-control" id="password_<?= $item['id_pembina'] ?>" name="password" placeholder="Masukkan password baru">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="edit_pembina" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Detail Modals -->
<?php foreach ($pembina as $item): 
    // Ambil data lengkap untuk detail
    $stmt = $pdo->prepare("SELECT * FROM tb_pembina WHERE id_pembina = ?");
    $stmt->execute([$item['id_pembina']]);
    $pembina_detail = $stmt->fetch();
    
    // Hitung jumlah ekstra yang dibina
    $stmt = $pdo->prepare("SELECT COUNT(*) as jumlah_ekstra FROM tb_ekstrakurikuler WHERE id_pembina = ?");
    $stmt->execute([$item['id_pembina']]);
    $jumlah_ekstra = $stmt->fetchColumn();
?>
<div class="modal fade" id="detailModal<?= $item['id_pembina'] ?>" tabindex="-1" aria-labelledby="detailModalLabel<?= $item['id_pembina'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Pembina</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <p class="mb-1"><strong>ID Pembina:</strong></p>
                    <p><?= $pembina_detail['id_pembina'] ?></p>
                </div>
                <div class="mb-3">
                    <p class="mb-1"><strong>Nama Lengkap:</strong></p>
                    <p><?= htmlspecialchars($pembina_detail['nama']) ?></p>
                </div>
                <div class="mb-3">
                    <p class="mb-1"><strong>Username:</strong></p>
                    <p><?= htmlspecialchars($pembina_detail['username']) ?></p>
                </div>
                <div class="mb-3">
                    <p class="mb-1"><strong>Jumlah Ekstra Dibina:</strong></p>
                    <p><?= $jumlah_ekstra ?></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <form method="POST">
                    <input type="hidden" name="id_pembina" value="<?= $item['id_pembina'] ?>">
                    <button type="submit" name="delete_pembina" class="btn btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
    // Reset form modal when closed
    document.getElementById('addPembinaModal').addEventListener('hidden.bs.modal', function () {
        this.querySelector('form').reset();
    });

    // SweetAlert2 confirmation for delete
    document.querySelectorAll('form[method="POST"][onsubmit]').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin menghapus pembina ini?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#2a4b8d',
                cancelButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    });
</script>