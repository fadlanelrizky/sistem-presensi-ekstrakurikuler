<?php
$page  = $_GET['page'] ?? '';
$level = $_SESSION['level'] ?? '';

$menus = [
    'admin' => [
        ['page' => 'dash_admin', 'icon' => 'fa-tachometer-alt',   'label' => 'Dashboard'],
        ['page' => 'ekstra',     'icon' => 'fa-trophy',            'label' => 'Ekstrakurikuler'],
        ['page' => 'pembina',    'icon' => 'fa-chalkboard-teacher','label' => 'Kelola Pembina'],
        ['page' => 'siswa',      'icon' => 'fa-user-graduate',     'label' => 'Kelola Siswa'],
        ['page' => 'kelas',      'icon' => 'fa-school',            'label' => 'Kelola Kelas'],
        ['page' => 'anggota',    'icon' => 'fa-users',             'label' => 'Kelola Anggota'],
    ],
    'pembina' => [
        ['page' => 'dash_pembina','icon' => 'fa-tachometer-alt',   'label' => 'Dashboard'],
        ['page' => 'presensi',   'icon' => 'fa-clipboard-check',   'label' => 'Kelola Presensi'],
        ['page' => 'laporan',    'icon' => 'fa-chart-bar',         'label' => 'Laporan Presensi'],
    ],
    'siswa' => [
        ['page' => 'dash_siswa',         'icon' => 'fa-tachometer-alt','label' => 'Dashboard'],
        ['page' => 'riwayat_presensi',   'icon' => 'fa-history',       'label' => 'Riwayat Presensi'],
        ['page' => 'jadwal',             'icon' => 'fa-calendar-alt',  'label' => 'Jadwal Ekstra'],
    ],
];

$nama_user = '';
if ($level === 'siswa') {
    $nama_user = $_SESSION['user']['nama'] ?? '';
} else {
    $nama_user = $_SESSION['user']['username'] ?? $_SESSION['user']['nama'] ?? '';
}
?>

<!-- ===== Sidebar ===== -->
<aside id="sidebar" class="sidebar">

  <!-- Brand Header -->
  <div class="sidebar-brand">
    <img src="img/logosmk.png" alt="Logo SMK" class="brand-logo">
    <div class="brand-text">
      <span class="brand-name">SMK N 2</span>
      <span class="brand-sub">Magelang</span>
    </div>
  </div>

  <!-- User Info Card -->
  <div class="sidebar-user">
    <div class="user-avatar-sb">
      <?= strtoupper(substr($nama_user, 0, 1)) ?>
    </div>
    <div class="user-info-sb">
      <span class="user-name-sb"><?= htmlspecialchars($nama_user) ?></span>
      <span class="user-level-sb"><?= ucfirst($level) ?></span>
    </div>
  </div>

  <hr class="sidebar-divider">

  <!-- Navigation -->
  <nav class="sidebar-nav" id="sidebar-nav">
    <p class="nav-section-label">Menu Utama</p>

    <?php if (isset($menus[$level])): ?>
      <?php foreach ($menus[$level] as $menu): ?>
        <?php $isActive = ($page === $menu['page']); ?>
        <a href="index.php?page=<?= $menu['page'] ?>"
           class="nav-item-link <?= $isActive ? 'active' : '' ?>"
           title="<?= $menu['label'] ?>">
          <span class="nav-icon-wrap <?= $isActive ? 'active' : '' ?>">
            <i class="fas <?= $menu['icon'] ?>"></i>
          </span>
          <span class="nav-label"><?= $menu['label'] ?></span>
          <?php if ($isActive): ?>
            <span class="active-dot"></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </nav>

  <!-- Spacer -->
  <div style="flex: 1;"></div>

  <!-- Logout -->
  <div class="sidebar-footer">
    <button id="logoutBtn" class="btn-logout-sb">
      <i class="fas fa-sign-out-alt"></i>
      <span>Keluar</span>
    </button>
    <p class="sidebar-copy">© <?= date('Y') ?> PresensiEkstra</p>
  </div>

</aside>
<!-- End Sidebar -->

<style>
  /* ===== Sidebar Shell ===== */
  #sidebar.sidebar {
    position: fixed;
    top: 60px; left: 0;
    width: 260px;
    height: calc(100vh - 60px);
    background: var(--primary, #1e40af);
    display: flex;
    flex-direction: column;
    z-index: 996;
    transition: all 0.35s cubic-bezier(0.4,0,0.2,1);
    overflow: hidden;
    box-shadow: 4px 0 24px rgba(0,0,0,0.25);
  }

  /* ===== Brand Header ===== */
  .sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 20px 16px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    margin-top: 4px;
  }
  .brand-logo {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: white;
    padding: 4px;
    object-fit: contain;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  }
  .brand-text { display: flex; flex-direction: column; }
  .brand-name {
    color: white;
    font-weight: 800;
    font-size: 0.95rem;
    line-height: 1.2;
    letter-spacing: 0.02em;
  }
  .brand-sub {
    color: rgba(255,255,255,0.55);
    font-size: 0.72rem;
    font-weight: 400;
  }

  /* ===== User Info ===== */
  .sidebar-user {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    background: rgba(255,255,255,0.05);
    margin: 12px 12px 4px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.08);
  }
  .user-avatar-sb {
    width: 38px; height: 38px;
    border-radius: 50%;
    background: #3b82f6;
    display: flex; align-items: center; justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1rem;
    flex-shrink: 0;
  }
  .user-info-sb { display: flex; flex-direction: column; overflow: hidden; }
  .user-name-sb {
    color: white;
    font-weight: 600;
    font-size: 0.85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .user-level-sb {
    color: rgba(255,255,255,0.55);
    font-size: 0.72rem;
  }

  /* ===== Divider ===== */
  .sidebar-divider {
    border-color: rgba(255,255,255,0.08);
    margin: 8px 20px;
  }

  /* ===== Nav ===== */
  .sidebar-nav {
    padding: 4px 12px;
    overflow-y: auto;
    flex: 0 0 auto;
  }
  .sidebar-nav::-webkit-scrollbar { width: 4px; }
  .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 2px; }

  .nav-section-label {
    color: rgba(255,255,255,0.35);
    font-size: 0.68rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    padding: 8px 8px 6px;
    margin: 0;
  }

  .nav-item-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: rgba(255,255,255,0.7);
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: 3px;
    transition: all 0.25s ease;
    position: relative;
  }
  .nav-item-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
    transform: translateX(3px);
  }
  .nav-item-link.active {
    background: rgba(96,165,250,0.2);
    color: white;
    font-weight: 600;
    border: 1px solid rgba(96,165,250,0.3);
  }

  .nav-icon-wrap {
    width: 32px; height: 32px;
    border-radius: 8px;
    background: rgba(255,255,255,0.08);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    transition: all 0.25s;
  }
  .nav-icon-wrap.active {
    background: #3b82f6;
    box-shadow: 0 4px 10px rgba(59,130,246,0.4);
  }
  .nav-icon-wrap i { font-size: 0.8rem; }

  .nav-label { flex: 1; }

  .active-dot {
    width: 6px; height: 6px;
    background: #60a5fa;
    border-radius: 50%;
    flex-shrink: 0;
    box-shadow: 0 0 8px #60a5fa;
  }

  /* ===== Footer ===== */
  .sidebar-footer {
    padding: 12px 12px 16px;
    border-top: 1px solid rgba(255,255,255,0.08);
  }
  .btn-logout-sb {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px;
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.3);
    border-radius: 10px;
    color: #fca5a5;
    font-family: inherit;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s;
    margin-bottom: 8px;
  }
  .btn-logout-sb:hover {
    background: rgba(239,68,68,0.25);
    border-color: rgba(239,68,68,0.5);
    color: #f87171;
    transform: translateY(-1px);
  }
  .sidebar-copy {
    text-align: center;
    color: rgba(255,255,255,0.2);
    font-size: 0.68rem;
    margin: 0;
  }

  /* ===== Collapsed state (NiceAdmin toggles this) ===== */
  body.toggle-sidebar #sidebar.sidebar { left: -260px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Logout confirmation
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function() {
      Swal.fire({
        title: 'Keluar dari Sistem?',
        text: 'Sesi Anda akan berakhir.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor:  '#3b82f6',
        confirmButtonText:  'Ya, Keluar',
        cancelButtonText:   'Batal',
      }).then(result => {
        if (result.isConfirmed) window.location.href = 'logout.php';
      });
    });
  }
});
</script>
