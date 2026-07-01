<?php
require_once 'config.php';

if (!isset($_SESSION['level']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ─── Statistik utama ────────────────────────────────────────────────────
$total_eskul   = $pdo->query("SELECT COUNT(*) FROM tb_ekstrakurikuler")->fetchColumn();
$total_pembina = $pdo->query("SELECT COUNT(*) FROM tb_pembina")->fetchColumn();
$total_siswa   = $pdo->query("SELECT COUNT(*) FROM tb_siswa WHERE status = 'aktif'")->fetchColumn();
$total_kelas   = $pdo->query("SELECT COUNT(*) FROM tb_kelas")->fetchColumn();

// ─── Top 5 ekstra terpopuler ──────────────────────────────────────────────
$eskul_peserta = $pdo->query("
    SELECT e.nama_ekstra, COUNT(pe.nis) as jumlah_peserta
    FROM tb_ekstrakurikuler e
    LEFT JOIN tb_peserta_ekstra pe ON e.id_ekstra = pe.id_ekstra
    GROUP BY e.id_ekstra
    ORDER BY jumlah_peserta DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// ─── Status presensi bulan ini ────────────────────────────────────────────
$status_presensi = $pdo->query("
    SELECT status, COUNT(*) as jumlah
    FROM tb_presensi
    WHERE MONTH(tanggal) = MONTH(CURRENT_DATE())
      AND YEAR(tanggal)  = YEAR(CURRENT_DATE())
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

// ─── Siswa dengan banyak absen / alpa ─────────────────────────────────────
$siswa_rendah = $pdo->query("
    SELECT s.nis, s.nama, COUNT(*) as jumlah_absen
    FROM tb_presensi p
    JOIN tb_siswa s ON p.nis = s.nis
    WHERE p.status IN ('A','S')
      AND MONTH(p.tanggal) = MONTH(CURRENT_DATE())
      AND YEAR(p.tanggal)  = YEAR(CURRENT_DATE())
    GROUP BY s.nis, s.nama
    HAVING jumlah_absen >= 3
    ORDER BY jumlah_absen DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// ─── Semua ekstra ────────────────────────────────────────────────────────
$all_ekstra = $pdo->query("SELECT e.*, p.nama as nama_pembina
    FROM tb_ekstrakurikuler e
    JOIN tb_pembina p ON e.id_pembina = p.id_pembina
    ORDER BY e.nama_ekstra")->fetchAll(PDO::FETCH_ASSOC);

// ─── Jumlah peserta per ekstra ────────────────────────────────────────────
$peserta_counts = [];
foreach ($all_ekstra as $ek) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM tb_peserta_ekstra WHERE id_ekstra = ?");
    $st->execute([$ek['id_ekstra']]);
    $peserta_counts[$ek['id_ekstra']] = (int)$st->fetchColumn();
}

// ─── Siapkan data chart ───────────────────────────────────────────────────
$status_map    = ['H' => 'Hadir', 'I' => 'Izin', 'S' => 'Sakit', 'A' => 'Alpa'];
$status_colors = ['H' => '#10b981', 'I' => '#3b82f6', 'S' => '#f59e0b', 'A' => '#ef4444'];

$chart_labels = [];
$chart_data   = [];
$chart_colors = [];
$total_presensi_bln = 0;

foreach ($status_presensi as $row) {
    $chart_labels[] = $status_map[$row['status']] ?? $row['status'];
    $chart_data[]   = (int)$row['jumlah'];
    $chart_colors[] = $status_colors[$row['status']] ?? '#94a3b8';
    $total_presensi_bln += (int)$row['jumlah'];
}

// Ekstra chart (bar)
$bar_labels = array_column($eskul_peserta, 'nama_ekstra');
$bar_data   = array_column($eskul_peserta, 'jumlah_peserta');

$bulan_indo = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$bulan_ini  = $bulan_indo[(int)date('n')];
?>

<style>
:root {
    --pr:        #1e40af;
    --pr-dark:   #1e3a8a;
    --pr-light:  #3b82f6;
    --accent:    #60a5fa;
    --success:   #10b981;
    --warning:   #f59e0b;
    --danger:    #ef4444;
    --info:      #06b6d4;
    --purple:    #8b5cf6;
    --bg:        #f0f4f8;
    --card-bg:   #ffffff;
    --text-main: #1e293b;
    --text-muted:#64748b;
    --border:    #e2e8f0;
    --radius:    14px;
    --shadow:    0 4px 20px rgba(0,0,0,0.07);
    --shadow-md: 0 8px 30px rgba(0,0,0,0.10);
    --transition:all 0.3s cubic-bezier(0.4,0,0.2,1);
}

/* ─── Page Header ─────────────────────────────── */
.dash-header {
    background: var(--pr);
    border-radius: var(--radius);
    padding: 28px 32px;
    color: white;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(30,64,175,0.35);
}
.dash-header::before {
    content:'';
    position:absolute; inset:0;
    background: radial-gradient(circle at 80% 50%, rgba(255,255,255,0.08) 0%, transparent 60%);
}
.dash-header h1 { font-size:1.6rem; font-weight:800; margin:0; letter-spacing:-0.02em; }
.dash-header p  { margin:4px 0 0; opacity:.75; font-size:.9rem; }
.dash-header .header-badge {
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius:20px;
    padding:6px 14px;
    font-size:.78rem;
    font-weight:600;
    backdrop-filter:blur(4px);
}

/* ─── Stat Cards ──────────────────────────────── */
.stat-card {
    background: var(--card-bg);
    border-radius: var(--radius);
    padding: 24px;
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    gap: 18px;
    text-decoration: none;
    color: inherit;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}
.stat-card::after {
    content:'';
    position:absolute;
    top:0; left:0; right:0;
    height:3px;
    background: var(--card-accent, var(--pr-light));
    border-radius:var(--radius) var(--radius) 0 0;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-md);
    color: inherit;
    text-decoration: none;
}
.stat-icon {
    width:56px; height:56px;
    border-radius:14px;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0;
    font-size:1.4rem;
}
.stat-value { font-size:2rem; font-weight:800; color:var(--text-main); line-height:1; }
.stat-label { font-size:.8rem; color:var(--text-muted); font-weight:500; margin-top:4px; }
.stat-sub   { font-size:.72rem; color:var(--text-muted); margin-top:2px; }

/* ─── Section Titles ──────────────────────────── */
.section-title {
    font-size:1.05rem;
    font-weight:700;
    color: var(--text-main);
    margin-bottom:16px;
    display:flex;
    align-items:center;
    gap:8px;
}
.section-title .title-icon {
    width:28px; height:28px;
    border-radius:7px;
    background: var(--pr);
    display:flex; align-items:center; justify-content:center;
    color:white;
    font-size:.75rem;
}

/* ─── Card Shell ──────────────────────────────── */
.dash-card {
    background: var(--card-bg);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    overflow: hidden;
}
.dash-card-head {
    padding:16px 20px;
    border-bottom:1px solid var(--border);
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.dash-card-head h3 { font-size:.9rem; font-weight:700; margin:0; color:var(--text-main); }
.dash-card-body    { padding:20px; }

/* ─── Donut chart container ───────────────────── */
.chart-wrap {
    position:relative;
    height:220px;
    display:flex;
    align-items:center;
    justify-content:center;
}
.chart-center-label {
    position:absolute;
    text-align:center;
    pointer-events:none;
}
.chart-center-label span { display:block; }
.chart-center-label .center-val  { font-size:1.6rem; font-weight:800; color:var(--text-main); }
.chart-center-label .center-sub  { font-size:.72rem; color:var(--text-muted); }

/* ─── Legend ──────────────────────────────────── */
.legend-list { list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:8px; }
.legend-item { display:flex; align-items:center; gap:10px; font-size:.82rem; }
.legend-dot  { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
.legend-val  { margin-left:auto; font-weight:700; color:var(--text-main); }

/* ─── Bar chart container ─────────────────────── */
.bar-chart-wrap { height:220px; }

/* ─── Ekstra Cards ────────────────────────────── */
.ekstra-card {
    background: var(--card-bg);
    border-radius:12px;
    border:1px solid var(--border);
    padding:16px;
    transition:var(--transition);
    text-decoration:none;
    color:inherit;
    display:block;
    height:100%;
    position:relative;
    overflow:hidden;
}
.ekstra-card::before {
    content:'';
    position:absolute;
    left:0; top:0; bottom:0;
    width:4px;
    background: var(--pr);
    border-radius:4px 0 0 4px;
}
.ekstra-card:hover {
    transform:translateY(-4px);
    box-shadow:var(--shadow-md);
    color:inherit;
    text-decoration:none;
    border-color:var(--pr-light);
}
.ekstra-card h5 { font-size:.9rem; font-weight:700; margin-bottom:8px; color:var(--text-main); padding-left:8px; }
.ekstra-badge {
    display:inline-flex; align-items:center; gap:4px;
    background:#f1f5f9;
    border-radius:6px;
    padding:3px 8px;
    font-size:.72rem;
    color:var(--text-muted);
    margin-bottom:3px;
}

/* ─── Alert table ─────────────────────────────── */
.alert-table { width:100%; border-collapse:separate; border-spacing:0 4px; }
.alert-table thead th {
    font-size:.75rem; font-weight:600; color:var(--text-muted);
    padding:6px 12px; text-transform:uppercase; letter-spacing:.05em;
}
.alert-table tbody tr {
    background:var(--card-bg);
    transition:background .2s;
}
.alert-table tbody tr:hover { background:#f8fafc; }
.alert-table tbody td {
    padding:10px 12px;
    font-size:.83rem;
    color:var(--text-main);
    vertical-align:middle;
}
.alert-table tbody tr td:first-child { border-radius:8px 0 0 8px; }
.alert-table tbody tr td:last-child  { border-radius:0 8px 8px 0; }
.absen-badge {
    background:rgba(239,68,68,.1);
    color:#dc2626;
    border-radius:20px;
    padding:3px 10px;
    font-size:.75rem;
    font-weight:700;
}

/* ─── Empty state ─────────────────────────────── */
.empty-state {
    text-align:center;
    padding:30px;
    color:var(--text-muted);
}
.empty-state i { font-size:2.5rem; margin-bottom:10px; opacity:.4; display:block; }
.empty-state p { font-size:.85rem; margin:0; }
</style>

<!-- ─── Page Header ─────────────────────────────────────────── -->
<div class="container-fluid px-4 py-3">

<div class="dash-header d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1><i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin</h1>
        <p>Selamat datang! Berikut ringkasan data presensi ekstrakurikuler.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="header-badge"><i class="far fa-calendar me-1"></i><?= date('d F Y') ?></span>
        <span class="header-badge"><i class="fas fa-chart-bar me-1"></i><?= $bulan_ini ?></span>
    </div>
</div>

<!-- ─── Stat Cards ──────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['href'=>'?page=ekstra',  'icon'=>'fa-trophy',            'color'=>'#1e40af', 'bg'=>'rgba(30,64,175,.1)',  'val'=>$total_eskul,   'label'=>'Ekstrakurikuler', 'sub'=>'Total kegiatan',    'accent'=>'#3b82f6'],
        ['href'=>'?page=pembina', 'icon'=>'fa-chalkboard-teacher','color'=>'#10b981', 'bg'=>'rgba(16,185,129,.1)', 'val'=>$total_pembina, 'label'=>'Pembina',          'sub'=>'Terdaftar aktif',   'accent'=>'#10b981'],
        ['href'=>'?page=siswa',   'icon'=>'fa-user-graduate',     'color'=>'#8b5cf6', 'bg'=>'rgba(139,92,246,.1)', 'val'=>$total_siswa,   'label'=>'Siswa Aktif',      'sub'=>'Peserta terdaftar', 'accent'=>'#8b5cf6'],
        ['href'=>'?page=kelas',   'icon'=>'fa-school',            'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.1)', 'val'=>$total_kelas,   'label'=>'Kelas',            'sub'=>'Total kelas',       'accent'=>'#f59e0b'],
    ];
    foreach ($stats as $i => $s): ?>
    <div class="col-xl-3 col-md-6">
        <a href="<?= $s['href'] ?>" class="stat-card" style="--card-accent:<?= $s['accent'] ?>; animation: fadeUp .4s <?= $i*0.07 ?>s both;">
            <div class="stat-icon" style="background:<?= $s['bg'] ?>; color:<?= $s['color'] ?>">
                <i class="fas <?= $s['icon'] ?>"></i>
            </div>
            <div>
                <div class="stat-value"><?= $s['val'] ?></div>
                <div class="stat-label"><?= $s['label'] ?></div>
                <div class="stat-sub"><?= $s['sub'] ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- ─── Charts Row ──────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <!-- Donut: Status Presensi -->
    <div class="col-xl-4 col-lg-5">
        <div class="dash-card h-100">
            <div class="dash-card-head">
                <h3><i class="fas fa-chart-pie me-2 text-primary"></i>Presensi Bulan Ini</h3>
                <span class="badge bg-primary rounded-pill"><?= $bulan_ini ?></span>
            </div>
            <div class="dash-card-body">
                <?php if (empty($chart_data)): ?>
                <div class="empty-state">
                    <i class="far fa-chart-bar"></i>
                    <p>Belum ada data presensi bulan ini</p>
                </div>
                <?php else: ?>
                <div class="chart-wrap">
                    <canvas id="presensiChart"></canvas>
                    <div class="chart-center-label">
                        <span class="center-val"><?= $total_presensi_bln ?></span>
                        <span class="center-sub">Total</span>
                    </div>
                </div>
                <ul class="legend-list mt-3">
                    <?php foreach ($chart_labels as $i => $lbl): ?>
                    <li class="legend-item">
                        <span class="legend-dot" style="background:<?= $chart_colors[$i] ?>"></span>
                        <span><?= $lbl ?></span>
                        <span class="legend-val"><?= $chart_data[$i] ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bar: Ekstra Terpopuler -->
    <div class="col-xl-8 col-lg-7">
        <div class="dash-card h-100">
            <div class="dash-card-head">
                <h3><i class="fas fa-chart-bar me-2 text-success"></i>Top 5 Ekstra Terpopuler</h3>
            </div>
            <div class="dash-card-body">
                <div class="bar-chart-wrap">
                    <canvas id="eskulChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ─── Alert & Ekstra List Row ────────────────────────────── -->
<div class="row g-3 mb-4">
    <!-- Siswa Banyak Absen -->
    <div class="col-xl-5">
        <div class="dash-card h-100">
            <div class="dash-card-head">
                <h3><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Siswa Perlu Perhatian</h3>
                <span class="badge bg-warning text-dark rounded-pill"><?= $bulan_ini ?></span>
            </div>
            <div class="dash-card-body p-0">
                <?php if (empty($siswa_rendah)): ?>
                <div class="empty-state py-4">
                    <i class="fas fa-check-circle text-success" style="opacity:.7"></i>
                    <p>Semua siswa memiliki kehadiran baik!</p>
                </div>
                <?php else: ?>
                <table class="alert-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Siswa</th>
                            <th>NIS</th>
                            <th class="text-center">Absen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswa_rendah as $i => $s): ?>
                        <tr>
                            <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                            <td><strong><?= htmlspecialchars($s['nama']) ?></strong></td>
                            <td style="color:var(--text-muted)"><?= $s['nis'] ?></td>
                            <td class="text-center"><span class="absen-badge"><?= $s['jumlah_absen'] ?>x</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Ringkasan Ekstra -->
    <div class="col-xl-7">
        <div class="dash-card h-100">
            <div class="dash-card-head">
                <h3><i class="fas fa-list-ul me-2 text-primary"></i>Semua Ekstrakurikuler</h3>
                <a href="?page=ekstra" class="btn btn-sm btn-outline-primary rounded-pill">Kelola</a>
            </div>
            <div class="dash-card-body">
                <div class="row g-2">
                    <?php foreach ($all_ekstra as $ek): ?>
                    <div class="col-sm-6">
                        <a href="?page=laporan_presensi&id_ekstra=<?= $ek['id_ekstra'] ?>" class="ekstra-card">
                            <h5><?= htmlspecialchars(ucfirst($ek['nama_ekstra'])) ?></h5>
                            <div class="d-flex flex-wrap gap-1 ps-2">
                                <span class="ekstra-badge">
                                    <i class="far fa-calendar"></i> <?= $ek['hari'] ?>
                                </span>
                                <span class="ekstra-badge">
                                    <i class="far fa-clock"></i>
                                    <?= date('H:i', strtotime($ek['jam_mulai'])) ?>–<?= date('H:i', strtotime($ek['jam_selesai'])) ?>
                                </span>
                                <span class="ekstra-badge">
                                    <i class="fas fa-users"></i>
                                    <?= $peserta_counts[$ek['id_ekstra']] ?> siswa
                                </span>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /container-fluid -->

<!-- ─── Chart.js ────────────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ── Donut Chart ──
    const ctxPie = document.getElementById('presensiChart');
    if (ctxPie && <?= count($chart_data) ?> > 0) {
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    data: <?= json_encode($chart_data) ?>,
                    backgroundColor: <?= json_encode($chart_colors) ?>,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverBorderColor: '#ffffff',
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' ' + ctx.label + ': ' + ctx.raw + ' data'
                        }
                    }
                },
                animation: { duration: 1200, easing: 'easeOutQuart' }
            }
        });
    }

    // ── Bar Chart ──
    const ctxBar = document.getElementById('eskulChart');
    if (ctxBar) {
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: <?= json_encode($bar_labels) ?>,
                datasets: [{
                    label: 'Jumlah Peserta',
                    data: <?= json_encode($bar_data) ?>,
                    backgroundColor: [
                        'rgba(30,64,175,0.8)',
                        'rgba(59,130,246,0.8)',
                        'rgba(16,185,129,0.8)',
                        'rgba(139,92,246,0.8)',
                        'rgba(245,158,11,0.8)',
                    ],
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' ' + ctx.raw + ' peserta'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 12 }, color: '#64748b' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: { stepSize: 1, color: '#64748b', font: { size: 12 } }
                    }
                },
                animation: { duration: 1000, easing: 'easeOutQuart' }
            }
        });
    }
});
</script>

<style>
@keyframes fadeUp {
    from { opacity:0; transform:translateY(20px); }
    to   { opacity:1; transform:translateY(0); }
}
</style>