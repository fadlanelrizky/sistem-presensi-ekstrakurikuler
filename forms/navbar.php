<?php
if (!isset($_SESSION['user']) || !isset($_SESSION['level'])) {
    header("Location: login.php");
    exit;
}

$user     = $_SESSION['user'];
$level    = $_SESSION['level'];
$username = ($level === 'siswa') ? $user['nama'] : ($user['username'] ?? $user['nama'] ?? 'User');

$level_labels = [
    'admin'   => ['label' => 'Administrator', 'icon' => 'fa-shield-alt',    'color' => '#ef4444'],
    'pembina' => ['label' => 'Pembina',       'icon' => 'fa-chalkboard-teacher', 'color' => '#10b981'],
    'siswa'   => ['label' => 'Siswa',          'icon' => 'fa-user-graduate', 'color' => '#3b82f6'],
];
$linfo = $level_labels[$level] ?? ['label' => ucfirst($level), 'icon' => 'fa-user', 'color' => '#6b7280'];
?>

<!-- ===== Header / Navbar ===== -->
<header id="header" class="header fixed-top d-flex align-items-center">
  <div class="d-flex align-items-center justify-content-between">
    <a href="index.php" class="logo d-flex align-items-center">
      <div class="logo-icon">
        <i class="fas fa-users"></i>
      </div>
      <span class="logo-text d-none d-lg-block">PresensiEkstra</span>
    </a>
    <i class="bi bi-list toggle-sidebar-btn" id="toggleSidebar"></i>
  </div>

  <nav class="header-nav ms-auto">
    <ul class="d-flex align-items-center gap-2">

      <!-- Waktu realtime -->
      <li class="nav-item d-none d-md-block">
        <div class="realtime-clock" id="realtimeClock">
          <i class="far fa-clock me-1"></i>
          <span id="clockDisplay">--:--:--</span>
        </div>
      </li>

      <!-- Role Badge -->
      <li class="nav-item">
        <span class="role-badge" style="--badge-color:<?= $linfo['color'] ?>">
          <i class="fas <?= $linfo['icon'] ?> me-1"></i>
          <?= $linfo['label'] ?>
        </span>
      </li>

      <!-- User Info -->
      <li class="nav-item">
        <div class="nav-link nav-profile d-flex align-items-center pe-0">
          <div class="avatar-circle">
            <span class="avatar-initials"><?= strtoupper(substr($username, 0, 1)) ?></span>
          </div>
          <div class="d-none d-md-block ps-2">
            <span class="user-name"><?= htmlspecialchars($username) ?></span>
            <small class="user-role d-block"><?= $linfo['label'] ?></small>
          </div>
        </div>
      </li>
    </ul>
  </nav>
</header>

<style>
  /* ===== Variables ===== */
  :root {
    --primary-dark:   #1e3a8a;
    --primary:        #1e40af;
    --primary-light:  #3b82f6;
    --accent:         #60a5fa;
  }

  /* ===== Header ===== */
  #header {
    background: white;
    box-shadow: 0 1px 20px rgba(0,0,0,0.08);
    height: 60px;
    z-index: 997;
    padding: 0 20px;
    gap: 12px;
    border-bottom: 2px solid #e2e8f0;
  }

  /* ===== Logo ===== */
  .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
  .logo-icon {
    width: 38px; height: 38px;
    background: var(--primary);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 10px rgba(30,64,175,0.3);
  }
  .logo-icon i { color: white; font-size: 1rem; }
  .logo-text {
    font-weight: 700;
    font-size: 1.1rem;
    background: linear-gradient(135deg, var(--primary-dark), var(--primary-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }

  /* ===== Toggle ===== */
  .toggle-sidebar-btn {
    color: #64748b;
    font-size: 1.4rem;
    cursor: pointer;
    margin-left: 12px;
    transition: color 0.2s;
  }
  .toggle-sidebar-btn:hover { color: var(--primary); }

  /* ===== Clock ===== */
  .realtime-clock {
    background: #f1f5f9;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 0.82rem;
    font-weight: 500;
    color: #475569;
    font-variant-numeric: tabular-nums;
  }

  /* ===== Role badge ===== */
  .role-badge {
    background: color-mix(in srgb, var(--badge-color) 12%, white);
    color: var(--badge-color);
    border: 1px solid color-mix(in srgb, var(--badge-color) 25%, white);
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
  }

  /* ===== Avatar circle ===== */
  .avatar-circle {
    width: 36px; height: 36px;
    background: var(--primary);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(30,64,175,0.3);
  }
  .avatar-initials { color: white; font-weight: 700; font-size: 0.9rem; }

  /* ===== User info ===== */
  .user-name { font-size: 0.88rem; font-weight: 600; color: #1e293b; line-height: 1.2; }
  .user-role { font-size: 0.72rem; color: #94a3b8; }

  /* ===== header-nav UL reset ===== */
  .header-nav ul { list-style: none; margin: 0; padding: 0; }
</style>

<script>
// Realtime clock
(function() {
  function tick() {
    const now  = new Date();
    const h    = String(now.getHours()).padStart(2,'0');
    const m    = String(now.getMinutes()).padStart(2,'0');
    const s    = String(now.getSeconds()).padStart(2,'0');
    const el   = document.getElementById('clockDisplay');
    if (el) el.textContent = h + ':' + m + ':' + s;
  }
  tick();
  setInterval(tick, 1000);
})();

document.addEventListener('DOMContentLoaded', function() {
  // Toggle sidebar
  const toggleBtn = document.getElementById('toggleSidebar');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', function() {
      document.body.classList.toggle('toggle-sidebar');
    });
  }
});
</script>