<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<title><?= e($title ?? config_val('app_name', 'RZQ EXAM')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic&family=Noto+Sans+JP&family=Noto+Sans+SC&family=Noto+Sans+KR&display=swap" rel="stylesheet">
<link href="<?= url('static/css/app.css') ?>" rel="stylesheet">
<script src="<?= url('static/js/theme.js') ?>"></script>
</head>
<body class="bg-light<?= Auth::check() ? ' app-with-sidebar' : '' ?>">
<?php
$user = Auth::user();
$currentPath = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/');
$isActive = function (array $prefixes) use ($currentPath): bool {
    foreach ($prefixes as $p) {
        if ($currentPath === rtrim(url($p), '/') || str_starts_with($currentPath, rtrim(url($p), '/') . '/')) return true;
    }
    return false;
};
?>
<?php if ($user): ?>
<div class="app-sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
<aside class="app-sidebar" id="appSidebar" aria-label="Menu utama">
  <div class="app-sidebar-header">
    <a class="app-sidebar-brand" href="<?= url('/') ?>">
      <span class="app-sidebar-logo-wrap"><img class="app-sidebar-logo" src="<?= app_logo_url() ?>" alt="Logo"></span>
      <span class="app-sidebar-product">RZQ EXAM <small>PHP EDITION</small></span>
    </a>
    <button class="btn app-sidebar-close d-lg-none" type="button" id="sidebarClose" aria-label="Tutup menu"><i class="bi bi-x-lg"></i></button>
  </div>

  <div class="app-sidebar-user">
    <a class="app-sidebar-avatar" href="<?= url('profil-saya') ?>" title="Ganti foto profil">
      <?php if ($user['photo_filename']): ?><img src="<?= url('admin/participant-photo/' . $user['id']) ?>" alt="">
      <?php else: ?><i class="bi bi-person-fill"></i><?php endif; ?>
    </a>
    <div class="min-w-0">
      <div class="app-sidebar-user-name text-truncate"><?= e($user['full_name']) ?></div>
      <div class="app-sidebar-user-role"><?= e(ucfirst(str_replace('_', ' ', $user['role_name']))) ?></div>
    </div>
  </div>

  <nav class="app-sidebar-nav">
    <?php if ($user['role_name'] === 'administrator'): ?>
      <div class="app-sidebar-section">Utama</div>
      <a class="app-sidebar-link<?= $isActive(['admin/dashboard']) ? ' active' : '' ?>" href="<?= url('admin/dashboard') ?>"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>

      <div class="app-sidebar-section">Pembelajaran</div>
      <a class="app-sidebar-link<?= $isActive(['elearning']) ? ' active' : '' ?>" href="<?= url('elearning') ?>"><i class="bi bi-mortarboard-fill"></i><span>E-Learning</span></a>

      <div class="app-sidebar-section">Master Data</div>
      <a class="app-sidebar-link<?= $isActive(['admin/users']) ? ' active' : '' ?>" href="<?= url('admin/users') ?>"><i class="bi bi-people-fill"></i><span>Pengguna</span></a>
      <a class="app-sidebar-link<?= $isActive(['admin/classes']) ? ' active' : '' ?>" href="<?= url('admin/classes') ?>"><i class="bi bi-building-fill"></i><span>Kelas</span></a>
      <a class="app-sidebar-link<?= $isActive(['admin/academic-years']) ? ' active' : '' ?>" href="<?= url('admin/academic-years') ?>"><i class="bi bi-calendar3"></i><span>Tahun Pelajaran</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/subjects']) ? ' active' : '' ?>" href="<?= url('guru/subjects') ?>"><i class="bi bi-journal-bookmark-fill"></i><span>Mata Pelajaran</span></a>

      <div class="app-sidebar-section">Ujian</div>
      <a class="app-sidebar-link<?= $isActive(['guru/questions']) ? ' active' : '' ?>" href="<?= url('guru/questions') ?>"><i class="bi bi-collection-fill"></i><span>Bank Soal</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/passages']) ? ' active' : '' ?>" href="<?= url('guru/passages') ?>"><i class="bi bi-book-half"></i><span>Wacana &amp; Bagian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/exams']) ? ' active' : '' ?>" href="<?= url('guru/exams') ?>"><i class="bi bi-ui-checks-grid"></i><span>Semua Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['administrasi']) ? ' active' : '' ?>" href="<?= url('administrasi') ?>"><i class="bi bi-folder-check"></i><span>Administrasi Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/live']) ? ' active' : '' ?>" href="<?= url('guru/live') ?>"><i class="bi bi-broadcast"></i><span>Peserta Live</span></a>
      <a class="app-sidebar-link<?= $isActive(['belum-ujian']) ? ' active' : '' ?>" href="<?= url('belum-ujian') ?>"><i class="bi bi-person-x-fill"></i><span>Belum Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/reset-peserta']) ? ' active' : '' ?>" href="<?= url('guru/reset-peserta') ?>"><i class="bi bi-arrow-counterclockwise"></i><span>Reset Peserta</span></a>

      <div class="app-sidebar-section">Hasil</div>
      <a class="app-sidebar-link<?= $isActive(['laporan']) ? ' active' : '' ?>" href="<?= url('laporan') ?>"><i class="bi bi-bar-chart-fill"></i><span>Laporan</span></a>

      <div class="app-sidebar-section">Sistem</div>
      <a class="app-sidebar-link<?= $isActive(['admin/settings']) ? ' active' : '' ?>" href="<?= url('admin/settings') ?>"><i class="bi bi-gear-fill"></i><span>Pengaturan</span></a>
      <a class="app-sidebar-link<?= $isActive(['admin/license']) ? ' active' : '' ?>" href="<?= url('admin/license') ?>"><i class="bi bi-patch-check-fill"></i><span>Lisensi</span></a>

    <?php elseif ($user['role_name'] === 'teacher'): ?>
      <div class="app-sidebar-section">Utama</div>
      <a class="app-sidebar-link<?= $isActive(['guru/dashboard']) ? ' active' : '' ?>" href="<?= url('guru/dashboard') ?>"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/subjects']) ? ' active' : '' ?>" href="<?= url('guru/subjects') ?>"><i class="bi bi-journal-bookmark-fill"></i><span>Mata Pelajaran</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/questions']) ? ' active' : '' ?>" href="<?= url('guru/questions') ?>"><i class="bi bi-collection-fill"></i><span>Bank Soal</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/passages']) ? ' active' : '' ?>" href="<?= url('guru/passages') ?>"><i class="bi bi-book-half"></i><span>Wacana &amp; Bagian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/exams']) ? ' active' : '' ?>" href="<?= url('guru/exams') ?>"><i class="bi bi-ui-checks-grid"></i><span>Ujian Saya</span></a>
      <a class="app-sidebar-link<?= $isActive(['administrasi']) ? ' active' : '' ?>" href="<?= url('administrasi') ?>"><i class="bi bi-folder-check"></i><span>Administrasi Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/live']) ? ' active' : '' ?>" href="<?= url('guru/live') ?>"><i class="bi bi-broadcast"></i><span>Peserta Live</span></a>
      <a class="app-sidebar-link<?= $isActive(['belum-ujian']) ? ' active' : '' ?>" href="<?= url('belum-ujian') ?>"><i class="bi bi-person-x-fill"></i><span>Belum Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/reset-peserta']) ? ' active' : '' ?>" href="<?= url('guru/reset-peserta') ?>"><i class="bi bi-arrow-counterclockwise"></i><span>Reset Peserta</span></a>
            <a class="app-sidebar-link<?= $isActive(['elearning']) ? ' active' : '' ?>" href="<?= url('elearning') ?>"><i class="bi bi-mortarboard-fill"></i><span>E-Learning</span></a>
      <div class="app-sidebar-section">Hasil</div>
      <a class="app-sidebar-link<?= $isActive(['laporan']) ? ' active' : '' ?>" href="<?= url('laporan') ?>"><i class="bi bi-bar-chart-fill"></i><span>Laporan</span></a>

    <?php elseif ($user['role_name'] === 'proctor'): ?>
      <div class="app-sidebar-section">Pengawasan</div>
      <a class="app-sidebar-link<?= $isActive(['guru/exams']) ? ' active' : '' ?>" href="<?= url('guru/exams') ?>"><i class="bi bi-ui-checks-grid"></i><span>Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['administrasi']) ? ' active' : '' ?>" href="<?= url('administrasi') ?>"><i class="bi bi-folder-check"></i><span>Administrasi Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['guru/live']) ? ' active' : '' ?>" href="<?= url('guru/live') ?>"><i class="bi bi-broadcast"></i><span>Peserta Live</span></a>
      <a class="app-sidebar-link<?= $isActive(['belum-ujian']) ? ' active' : '' ?>" href="<?= url('belum-ujian') ?>"><i class="bi bi-person-x-fill"></i><span>Belum Ujian</span></a>

    <?php else: ?>
      <div class="app-sidebar-section">Menu Siswa</div>
      <a class="app-sidebar-link<?= $isActive(['siswa/dashboard']) ? ' active' : '' ?>" href="<?= url('siswa/dashboard') ?>"><i class="bi bi-ui-checks-grid"></i><span>Daftar Ujian</span></a>
      <a class="app-sidebar-link<?= $isActive(['elearning']) ? ' active' : '' ?>" href="<?= url('elearning') ?>"><i class="bi bi-mortarboard-fill"></i><span>E-Learning</span></a>
    <?php endif; ?>
  </nav>

  <div class="app-sidebar-footer">
    <a class="app-sidebar-link<?= $isActive(['profil-saya']) ? ' active' : '' ?>" href="<?= url('profil-saya') ?>"><i class="bi bi-person-badge-fill"></i><span>Profil Saya</span></a>
    <a class="app-sidebar-link<?= $isActive(['ganti-password']) ? ' active' : '' ?>" href="<?= url('ganti-password') ?>"><i class="bi bi-key-fill"></i><span>Ganti Password</span></a>
    <form method="post" action="<?= url('logout') ?>" class="m-0"><?= Csrf::field() ?>
      <button class="app-sidebar-link app-sidebar-logout w-100 text-start border-0 bg-transparent" type="submit"><i class="bi bi-box-arrow-left"></i><span>Logout</span></button>
    </form>
  </div>
</aside>

<div class="app-content-shell">
  <header class="app-mobile-header d-lg-none">
    <button class="btn app-mobile-menu-btn" type="button" id="sidebarOpen" aria-label="Buka menu"><i class="bi bi-list"></i></button>
    <a class="app-mobile-brand" href="<?= url('/') ?>">
      <img src="<?= app_logo_url() ?>" alt="Logo">
      <strong>RZQ EXAM</strong>
    </a>
    <a class="app-mobile-user" href="<?= url('profil-saya') ?>" title="Profil Saya">
      <?php if ($user['photo_filename']): ?><img src="<?= url('admin/participant-photo/' . $user['id']) ?>" alt="">
      <?php else: ?><i class="bi bi-person-circle"></i><?php endif; ?>
    </a>
  </header>
<?php endif; ?>

<main class="container-fluid<?= $user ? ' app-page-container' : ' container-xl py-4' ?>">
  <?php if ($user): ?>
  <div class="d-flex justify-content-end mb-2"><span class="badge text-bg-light border fw-normal px-3 py-2" id="serverClock" <?= server_clock_attrs() ?> title="Waktu server (dipakai untuk jadwal dan batas waktu ujian)"><i class="bi bi-clock"></i> Waktu server: <strong class="server-clock-text">--</strong> <span class="text-secondary server-clock-tz"></span></span></div>
  <?php endif; ?>
  <?php if ($user && $user['role_name'] === 'administrator'): $lic = License::status();
    $licWarn = in_array($lic['state'], ['trial', 'grace', 'expired', 'invalid', 'trial_expired'], true)
      || ($lic['state'] === 'licensed' && $lic['days_left'] !== null && $lic['days_left'] <= 30);
    if ($licWarn && !str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/license')): ?>
    <div class="alert alert-<?= $lic['allowed'] ? 'warning' : 'danger' ?> py-2 d-flex justify-content-between align-items-center">
      <span><i class="bi bi-patch-exclamation-fill"></i> <?= e($lic['message'] ?: ('Lisensi berakhir dalam ' . $lic['days_left'] . ' hari.')) ?></span>
      <a class="btn btn-sm btn-outline-dark" href="<?= url('admin/license') ?>">Kelola Lisensi</a>
    </div>
  <?php endif; endif; ?>
  <?php foreach (pull_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
      <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="agustech-footer text-center text-secondary small pb-4">
  <?php $lf = License::status(); ?>
  <strong>RZQ EXAM</strong> <span class="mx-1">&bull;</span>
  <?= $lf['state'] === 'licensed' || $lf['state'] === 'grace' ? 'Berlisensi kepada ' . e((string) $lf['licensee']) : 'Mode percobaan / belum berlisensi' ?>
</footer>
<?php if ($user): ?></div><?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('static/js/math-render.js') ?>"></script>
<?php if ($user): ?>
<script>
(function () {
  const sidebar = document.getElementById('appSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const openBtn = document.getElementById('sidebarOpen');
  const closeBtn = document.getElementById('sidebarClose');
  if (!sidebar) return;
  function openSidebar() { document.body.classList.add('sidebar-open'); if (overlay) overlay.setAttribute('aria-hidden', 'false'); }
  function closeSidebar() { document.body.classList.remove('sidebar-open'); if (overlay) overlay.setAttribute('aria-hidden', 'true'); }
  if (openBtn) openBtn.addEventListener('click', openSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
  sidebar.querySelectorAll('a.app-sidebar-link').forEach(link => {
    link.addEventListener('click', () => { if (window.innerWidth < 992) closeSidebar(); });
  });
})();
</script>
<?php endif; ?>
<script>
// Jam server hidup: berangkat dari waktu server saat halaman dibuat, lalu berjalan di browser (tidak bergantung jam perangkat).
(() => {
  const els = document.querySelectorAll('[data-server-ms]');
  if (!els.length) return;
  const base = Number(els[0].dataset.serverMs), t0 = Date.now();
  const tz = els[0].dataset.tz || 'Asia/Jakarta';
  let fmt;
  try { fmt = new Intl.DateTimeFormat('id-ID', {timeZone: tz, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false}); } catch (e) { fmt = null; }
  const tick = () => {
    const now = new Date(base + (Date.now() - t0));
    const txt = fmt ? fmt.format(now).replace(/\./g, ':') : now.toISOString();
    document.querySelectorAll('.server-clock-text').forEach(n => n.textContent = txt);
    document.querySelectorAll('.server-clock-tz').forEach(n => n.textContent = '(' + (els[0].dataset.gmt || tz) + ')');
  };
  tick(); setInterval(tick, 1000);
})();
</script>
</body>
</html>
