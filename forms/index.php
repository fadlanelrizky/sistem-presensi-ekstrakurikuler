<?php
session_start();

// Redirect ke login jika belum login
if (!isset($_SESSION['user']) || !isset($_SESSION['level'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Presensi Ekstra — SMK Negeri 2 Magelang</title>
  <meta name="description" content="Sistem Informasi Presensi Ekstrakurikuler SMK Negeri 2 Magelang">

  <!-- Favicon -->
  <link href="../assets/img/favicon.png" rel="icon">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Vendor CSS -->
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="../assets/vendor/simple-datatables/style.css" rel="stylesheet">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Template Main CSS -->
  <link href="../assets/css/style.css" rel="stylesheet">

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    :root {
      --primary-dark:  #1e3a8a;
      --primary:       #1e40af;
      --primary-light: #3b82f6;
      --accent:        #60a5fa;
      --sidebar-width: 260px;
    }

    body {
      font-family: 'Inter', 'Nunito', sans-serif;
      background: #f0f4f8;
    }

    /* ---- Sidebar enhancements ---- */
    #sidebar {
      background: var(--primary) !important;
      box-shadow: 4px 0 20px rgba(0,0,0,0.15);
    }

    /* ---- Main area ---- */
    #main {
      background: #f0f4f8;
      min-height: 100vh;
      margin-left: 260px;
      padding-top: 80px;
      padding-bottom: 40px;
      padding-left: 20px;
      padding-right: 20px;
      transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
    }

    body.toggle-sidebar #main {
      margin-left: 0;
    }

    @media (max-width: 1199px) {
      #main {
        margin-left: 0;
      }
      #sidebar {
        left: -260px;
      }
      body.toggle-sidebar #sidebar {
        left: 0;
      }
    }

    /* ---- Scrollbar ---- */
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: #e2e8f0; }
    ::-webkit-scrollbar-thumb { background: var(--primary-light); border-radius: 3px; }

    /* ---- Back to top ---- */
    .back-to-top {
      background: var(--primary);
      border-radius: 50%;
      width: 40px; height: 40px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transition: all 0.3s;
    }
    .back-to-top:hover { background: var(--primary-dark); transform: translateY(-3px); }
    .back-to-top i { color: white; font-size: 1.25rem; }

    /* Page not found */
    .page-not-found {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 300px;
      gap: 16px;
    }
    .page-not-found i { font-size: 4rem; color: #94a3b8; }
    .page-not-found h3 { color: #475569; font-weight: 600; }
    .page-not-found p { color: #94a3b8; }
  </style>
</head>

<body>
<?php
  include "navbar.php";
  include "sidebar.php";
?>

  <main id="main" class="main">
<?php

if (isset($_GET['page'])) {
  $page = $_GET['page'];

  switch ($page) {
    case 'dash_admin':
      include "dashboard_admin.php";
      break;
    case 'dash_siswa':
      include "dashboard_siswa.php";
      break;
    case 'dash_pembina':
      include "dashboard_pembina.php";
      break;
    case 'ekstra':
      include "eskul.php";
      break;
    case 'siswa':
      include "siswa.php";
      break;
    case 'pembina':
      include "pembina.php";
      break;
    case 'kelas':
      include "kelas.php";
      break;
    case 'jadwal':
      include "jadwal_eskul.php";
      break;
    case 'riwayat_presensi':
      include "riwayat_presensi_siswa.php";
      break;
    case 'presensi':
      include "presensi_pembina.php";
      break;
    case 'laporan':
      include "laporan_presensi.php";
      break;
    case 'laporan_presensi':
      include "laporan.php";
      break;
    case 'anggota':
      include "kelola_anggota_ekstra.php";
      break;
    case 'kelolaanggota':
      if (file_exists("kelola_anggota_pembina.php")) {
        include "kelola_anggota_pembina.php";
      }
      break;
    default:
      echo '<div class="page-not-found">
              <i class="fas fa-map-signs"></i>
              <h3>Halaman Tidak Ditemukan</h3>
              <p>Halaman yang Anda cari tidak tersedia.</p>
            </div>';
      break;
  }
} else {
  include "home.php";
}
?>
  </main><!-- End Main -->

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center">
    <i class="bi bi-arrow-up-short"></i>
  </a>

  <!-- Vendor JS -->
  <script src="../assets/vendor/apexcharts/apexcharts.min.js"></script>
  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/vendor/chart.js/chart.umd.js"></script>
  <script src="../assets/vendor/echarts/echarts.min.js"></script>
  <script src="../assets/vendor/quill/quill.min.js"></script>
  <script src="../assets/vendor/simple-datatables/simple-datatables.js"></script>

  <!-- Template Main JS -->
  <script src="../assets/js/main.js"></script>

</body>
</html>