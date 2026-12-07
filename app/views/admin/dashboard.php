<h1 class="page-title mb-3">Dashboard Admin</h1>
<div class="row g-3">
<?php foreach (['users'=>'Pengguna','students'=>'Siswa','teachers'=>'Guru','classes'=>'Kelas','exams'=>'Ujian','questions'=>'Soal'] as $k=>$label): ?>
<div class="col-6 col-md-4 col-xl-2"><div class="card shadow-soft"><div class="card-body"><div class="text-secondary small"><?= $label ?></div><div class="fs-3 fw-bold"><?= $stats[$k] ?></div></div></div></div>
<?php endforeach; ?>
</div>
<div class="d-flex flex-wrap gap-2 mt-4">
  <a class="btn btn-primary" href="<?= url('admin/users/new') ?>"><i class="bi bi-person-plus"></i> Tambah Pengguna</a>
  <a class="btn btn-outline-primary" href="<?= url('admin/classes') ?>"><i class="bi bi-building"></i> Kelola Kelas</a>
  <a class="btn btn-outline-primary" href="<?= url('guru/exams/new') ?>"><i class="bi bi-plus-lg"></i> Buat Ujian</a>
  <a class="btn btn-outline-secondary" href="<?= url('admin/settings') ?>"><i class="bi bi-gear"></i> Pengaturan Sekolah</a>
</div>

<style>
.mx-ring{position:relative;width:112px;height:112px;margin:0 auto}.mx-ring svg{transform:rotate(-90deg)}.mx-ring .v{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.1}
.mx-ring .v b{font-size:1.45rem}.mx-ring .v small{font-size:.68rem;color:#6c757d}.mx-trk{stroke:#e9ecef}.mx-hbar{display:flex;align-items:flex-end;gap:4px;height:92px}.mx-hbar>div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%}
.mx-hbar .b{width:100%;border-radius:3px 3px 0 0;min-height:2px}.mx-hbar small{font-size:.62rem;color:#6c757d;margin-top:2px}.mx-kv{display:flex;justify-content:space-between;font-size:.82rem;padding:.18rem 0;border-bottom:1px dashed #e9ecef}.mx-kv:last-child{border:0}
.mx-big{font-size:2.3rem;font-weight:700;line-height:1}.mx-cap-bar{height:14px;border-radius:7px;background:#e9ecef;overflow:hidden;position:relative}.mx-cap-bar>span{display:block;height:100%;border-radius:7px;transition:width .6s}
</style>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-2 gap-2">
  <h2 class="h5 mb-0"><i class="bi bi-speedometer2"></i> Kesehatan &amp; Kapasitas Server</h2>
  <span class="small text-secondary"><span class="badge text-bg-success" id="mxLive">Live</span> diperbarui tiap 10 detik • <span id="mxUpdated">-</span></span>
</div>

<div class="row g-3">
  <div class="col-6 col-lg-3"><div class="card shadow-soft h-100"><div class="card-body text-center">
    <div class="small text-secondary mb-1"><i class="bi bi-cpu"></i> Prosesor (CPU)</div><div class="mx-ring" id="ringCpu"></div>
    <div class="small mt-2 text-truncate" id="cpuModel" title=""></div><div class="small text-secondary" id="cpuMeta"></div>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card shadow-soft h-100"><div class="card-body text-center">
    <div class="small text-secondary mb-1"><i class="bi bi-memory"></i> Memori (RAM)</div><div class="mx-ring" id="ringRam"></div>
    <div class="small mt-2" id="ramText"></div><div class="small text-secondary" id="ramMeta"></div>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card shadow-soft h-100"><div class="card-body text-center">
    <div class="small text-secondary mb-1"><i class="bi bi-hdd"></i> Penyimpanan</div><div class="mx-ring" id="ringDisk"></div>
    <div class="small mt-2" id="diskText"></div><div class="small text-secondary" id="diskMeta"></div>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="small text-secondary mb-2"><i class="bi bi-lightning-charge"></i> Kecepatan Server <span class="badge ms-1" id="spRating"></span></div>
    <div class="mx-kv"><span>Respons database</span><b id="spPing">-</b></div>
    <div class="mx-kv"><span>Kueri umum</span><b id="spQuery">-</b></div>
    <div class="mx-kv"><span>Uji CPU PHP (200rb hash)</span><b id="spBench">-</b></div>
    <div class="mx-kv"><span>Tulis/baca disk</span><b id="spDisk">-</b></div>
    <div class="mx-kv"><span>Waktu halaman ini</span><b id="spPage">-</b></div>
    <div class="mx-kv"><span>Server menyala</span><b id="spUp">-</b></div>
  </div></div></div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-5"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="small text-secondary mb-1"><i class="bi bi-people"></i> Kapasitas Peserta Ujian Bersamaan <span class="text-secondary">(perkiraan)</span></div>
    <div class="d-flex align-items-baseline gap-2"><span class="mx-big" id="capSafe">-</span><span class="text-secondary">peserta aman</span><span class="ms-auto small text-secondary">maks. <b id="capMax">-</b></span></div>
    <div class="mx-cap-bar mt-2"><span id="capBar" style="width:0;background:#198754"></span></div>
    <div class="d-flex justify-content-between small mt-1"><span>Online sekarang: <b id="capOnline">0</b></span><span>Mengerjakan: <b id="capProg">0</b> dari <b id="capStudents">0</b> siswa</span></div>
    <hr class="my-2">
    <div class="small mb-1">Pembatas utama: <span class="badge text-bg-warning" id="capLimit">-</span></div>
    <div id="capParts"></div>
    <div class="small text-secondary mt-2" id="capNote"></div>
  </div></div></div>
  <div class="col-lg-7"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="d-flex justify-content-between"><div class="small text-secondary"><i class="bi bi-graph-up"></i> Tren 1,5 jam terakhir</div>
      <div class="small"><span style="color:#0d6efd">&#9632;</span> CPU % &nbsp;<span style="color:#fd7e14">&#9632;</span> RAM % &nbsp;<span style="color:#198754">&#9632;</span> Peserta online</div></div>
    <div id="trend" style="height:190px"></div>
  </div></div></div>
</div>

<div class="row g-3 mt-1">
  <div class="col-md-6 col-lg-4"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="small text-secondary mb-2"><i class="bi bi-bar-chart"></i> Login &amp; mulai ujian per jam (12 jam)</div>
    <div class="mx-hbar" id="hourly"></div>
    <div class="small mt-2"><span style="color:#0d6efd">&#9632;</span> Login &nbsp;<span style="color:#198754">&#9632;</span> Mulai ujian</div>
  </div></div></div>
  <div class="col-md-6 col-lg-4"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="small text-secondary mb-2"><i class="bi bi-pie-chart"></i> Status Ujian</div>
    <div class="d-flex align-items-center gap-3"><div id="donut" style="width:120px;height:120px"></div><div class="small" id="donutLegend"></div></div>
  </div></div></div>
  <div class="col-lg-4"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="small text-secondary mb-2"><i class="bi bi-activity"></i> Aktivitas Hari Ini</div>
    <div class="row g-2 text-center">
      <div class="col-6"><div class="p-2 bg-light rounded"><div class="fs-4 fw-bold text-primary" id="lvRunning">0</div><div class="small text-secondary">Ujian berlangsung</div></div></div>
      <div class="col-6"><div class="p-2 bg-light rounded"><div class="fs-4 fw-bold text-success" id="lvSubmitted">0</div><div class="small text-secondary">Jawaban dikumpulkan</div></div></div>
      <div class="col-6"><div class="p-2 bg-light rounded"><div class="fs-4 fw-bold text-info" id="lvLogins">0</div><div class="small text-secondary">Login 1 jam terakhir</div></div></div>
      <div class="col-6"><div class="p-2 bg-light rounded"><div class="fs-4 fw-bold text-warning" id="lvViol">0</div><div class="small text-secondary">Pelanggaran</div></div></div>
      <div class="col-12"><div class="p-2 bg-light rounded"><span class="fs-5 fw-bold" id="lvAvg">-</span> <span class="small text-secondary">rata-rata nilai hari ini</span></div></div>
    </div>
  </div></div></div>
</div>

<script>
(() => {
  const initial = <?= json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_HEX_TAG) ?>;
  const $ = id => document.getElementById(id);
  const col = p => p === null ? '#adb5bd' : (p < 60 ? '#198754' : (p < 85 ? '#fd7e14' : '#dc3545'));
  const bytes = b => { if (b === null || b === undefined) return '-'; const u = ['B','KB','MB','GB','TB']; let i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return b.toFixed(i ? 1 : 0) + ' ' + u[i]; };
  const ring = (el, pct, sub) => {
    const r = 46, c = 2 * Math.PI * r, v = pct === null ? 0 : Math.max(0, Math.min(100, pct));
    el.innerHTML = '<svg width="112" height="112" viewBox="0 0 112 112"><circle class="mx-trk" cx="56" cy="56" r="' + r + '" fill="none" stroke-width="11"/><circle cx="56" cy="56" r="' + r + '" fill="none" stroke-width="11" stroke-linecap="round" stroke="' + col(pct) + '" stroke-dasharray="' + (c * v / 100) + ' ' + c + '"/></svg><div class="v"><b>' + (pct === null ? '-' : Math.round(pct) + '%') + '</b><small>' + sub + '</small></div>';
  };
  const dur = s => { if (s === null) return '-'; const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60); return (d ? d + ' hr ' : '') + h + ' jam ' + m + ' mnt'; };
  const ms = v => v === null || v === undefined ? '-' : v + ' ms';
  function trend(h) {
    const el = $('trend'); if (!h || h.length < 2) { el.innerHTML = '<div class="text-secondary small pt-5 text-center">Grafik terisi otomatis seiring dashboard dibuka (1 titik per menit).</div>'; return; }
    const W = 640, H = 190, pl = 28, pb = 18, n = h.length, maxO = Math.max(5, ...h.map(x => x.online));
    const x = i => pl + (W - pl - 6) * i / (n - 1), yp = v => 8 + (H - pb - 12) * (1 - v / 100), yo = v => 8 + (H - pb - 12) * (1 - v / maxO);
    const line = (key, y, color) => { const pts = h.map((p, i) => p[key] === null ? null : x(i).toFixed(1) + ',' + y(p[key]).toFixed(1)).filter(Boolean); return pts.length > 1 ? '<polyline fill="none" stroke="' + color + '" stroke-width="2" points="' + pts.join(' ') + '"/>' : ''; };
    let g = ''; [0, 50, 100].forEach(v => g += '<line x1="' + pl + '" x2="' + W + '" y1="' + yp(v) + '" y2="' + yp(v) + '" stroke="#e9ecef"/><text x="2" y="' + (yp(v) + 4) + '" font-size="10" fill="#6c757d">' + v + '</text>');
    el.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="100%" height="190" preserveAspectRatio="none">' + g + line('cpu', yp, '#0d6efd') + line('ram', yp, '#fd7e14') + line('online', yo, '#198754') +
      '<text x="' + pl + '" y="' + (H - 3) + '" font-size="10" fill="#6c757d">' + h[0].t + '</text><text x="' + (W - 6) + '" y="' + (H - 3) + '" font-size="10" text-anchor="end" fill="#6c757d">' + h[n - 1].t + '</text><text x="' + W + '" y="10" font-size="10" text-anchor="end" fill="#198754">maks online ' + maxO + '</text></svg>';
  }
  function donut(by) {
    const lab = {draft: ['Draft', '#adb5bd'], scheduled: ['Terjadwal', '#0dcaf0'], ongoing: ['Berlangsung', '#0d6efd'], finished: ['Selesai', '#198754'], disabled: ['Nonaktif', '#6c757d']};
    const keys = Object.keys(by).filter(k => by[k] > 0), tot = keys.reduce((a, k) => a + by[k], 0), r = 44, c = 2 * Math.PI * r;
    let off = 0, svg = '<svg width="120" height="120" viewBox="0 0 120 120"><g transform="rotate(-90 60 60)"><circle cx="60" cy="60" r="' + r + '" fill="none" stroke="#e9ecef" stroke-width="16"/>', leg = '';
    keys.forEach(k => { const f = by[k] / tot * c; svg += '<circle cx="60" cy="60" r="' + r + '" fill="none" stroke="' + (lab[k] || ['', '#999'])[1] + '" stroke-width="16" stroke-dasharray="' + f + ' ' + (c - f) + '" stroke-dashoffset="' + (-off) + '"/>'; off += f; leg += '<div><span style="color:' + (lab[k] || ['', '#999'])[1] + '">&#9632;</span> ' + (lab[k] || [k])[0] + ': <b>' + by[k] + '</b></div>'; });
    $('donut').innerHTML = svg + '</g><text x="60" y="58" text-anchor="middle" font-size="20" font-weight="700">' + tot + '</text><text x="60" y="73" text-anchor="middle" font-size="9" fill="#6c757d">ujian</text></svg>';
    $('donutLegend').innerHTML = leg || '<span class="text-secondary">Belum ada ujian</span>';
  }
  function draw(d) {
    const c = d.cpu, r = d.ram, k = d.disk, s = d.speed, cp = d.capacity, lv = d.live;
    ring($('ringCpu'), c.pct, c.source === 'load' ? 'beban' : 'terpakai');
    $('cpuModel').textContent = c.model || 'Model CPU tidak terbaca'; $('cpuModel').title = c.model || '';
    $('cpuMeta').textContent = (c.cores ? c.cores + ' core' : '') + (c.effective_cores && c.cores && c.effective_cores < c.cores ? ' (jatah ' + c.effective_cores + ')' : '') + (c.load ? ' • load ' + c.load.join(' / ') : '');
    ring($('ringRam'), r.pct, 'terpakai');
    $('ramText').textContent = r.total ? bytes(r.used) + ' / ' + bytes(r.total) : 'RAM tidak terbaca di hosting ini';
    $('ramMeta').textContent = (r.source === 'container' ? 'batas container' : (r.source ? 'RAM server' : '')) + ' • PHP memory_limit ' + r.php_limit;
    ring($('ringDisk'), k.pct, 'terpakai');
    $('diskText').textContent = k.total ? bytes(k.total - k.free) + ' / ' + bytes(k.total) : 'Disk tidak terbaca'; $('diskMeta').textContent = k.free ? 'bebas ' + bytes(k.free) : '';
    const rt = $('spRating'); rt.textContent = s.rating; rt.className = 'badge ms-1 text-bg-' + (s.rating === 'Cepat' ? 'success' : (s.rating === 'Normal' ? 'warning' : 'danger'));
    $('spPing').textContent = ms(s.db_ping_ms); $('spQuery').textContent = ms(s.query_ms); $('spBench').textContent = ms(s.php_bench_ms);
    $('spDisk').textContent = s.disk_mbps === null ? '-' : s.disk_mbps + ' MB/dtk'; $('spPage').textContent = ms(s.page_ms); $('spUp').textContent = dur(d.uptime);
    $('capSafe').textContent = cp.safe; $('capMax').textContent = cp.max; $('capOnline').textContent = lv.online; $('capProg').textContent = lv.in_progress; $('capStudents').textContent = lv.students;
    const use = cp.safe > 0 ? lv.online / cp.safe * 100 : 0, bar = $('capBar'); bar.style.width = Math.min(100, use) + '%'; bar.style.background = use < 60 ? '#198754' : (use < 90 ? '#fd7e14' : '#dc3545');
    $('capLimit').textContent = cp.limit_label;
    const names = {cpu: 'Kecepatan CPU', ram: 'RAM untuk proses PHP', db: 'Koneksi database'}; let parts = '';
    Object.keys(cp.parts).forEach(p => { const v = cp.parts[p]; parts += '<div class="mx-kv"><span>' + names[p] + '</span><b>' + (v === null ? 'tidak terbaca' : '±' + v + ' peserta') + '</b></div>'; });
    $('capParts').innerHTML = parts;
    $('capNote').textContent = 'Perkiraan teoretis: ±' + cp.per_user_rps + ' permintaan/dtk per peserta, ±' + cp.est_req_ms + ' ms per permintaan' + (cp.max_conn ? ', batas koneksi DB ' + cp.max_conn : '') + '. "Aman" = 70% dari maksimum. Uji beban nyata sebelum ujian besar.';
    trend(d.history);
    const mh = Math.max(1, ...d.hourly.map(h => Math.max(h.logins, h.starts)));
    $('hourly').innerHTML = d.hourly.map(h => '<div title="' + h.label + ' — login ' + h.logins + ', mulai ' + h.starts + '"><div style="display:flex;align-items:flex-end;gap:1px;height:100%;width:100%"><div class="b" style="background:#0d6efd;height:' + (h.logins / mh * 100) + '%"></div><div class="b" style="background:#198754;height:' + (h.starts / mh * 100) + '%"></div></div><small>' + h.label.slice(0, 2) + '</small></div>').join('');
    donut(lv.exams_by_status);
    $('lvRunning').textContent = lv.running_exams; $('lvSubmitted').textContent = lv.submitted_today; $('lvLogins').textContent = lv.logins_hour; $('lvViol').textContent = lv.violations_today; $('lvAvg').textContent = lv.avg_score_today === null ? '-' : lv.avg_score_today;
    $('mxUpdated').textContent = new Date().toLocaleTimeString('id-ID');
  }
  draw(initial);
  const live = $('mxLive');
  setInterval(() => {
    if (document.hidden) return;
    fetch(<?= json_encode(url('admin/server-metrics')) ?>, {credentials: 'same-origin'}).then(r => r.ok ? r.json() : Promise.reject()).then(d => { draw(d); live.className = 'badge text-bg-success'; live.textContent = 'Live'; })
      .catch(() => { live.className = 'badge text-bg-secondary'; live.textContent = 'Terputus'; });
  }, 10000);
})();
</script>

<div class="row g-3 mt-2">
  <div class="col-lg-4">
    <div class="card shadow-soft h-100"><div class="card-body" id="dashClock" <?= server_clock_attrs() ?>>
      <div class="text-secondary small"><i class="bi bi-clock-history"></i> Waktu Server</div>
      <div class="fs-3 fw-bold server-clock-text">--</div>
      <div class="small text-secondary server-clock-tz"></div>
      <hr class="my-2">
      <div class="small">Peserta sedang mengerjakan ujian: <strong class="text-primary"><?= (int) $running ?></strong></div>
      <div class="small text-secondary mt-1">Jadwal, token otomatis, dan batas waktu ujian memakai waktu server ini, bukan jam perangkat peserta.</div>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card shadow-soft h-100"><div class="card-body">
      <h2 class="h6 mb-2"><i class="bi bi-puzzle"></i> Ekstensi &amp; Folder</h2>
      <div class="d-flex flex-wrap gap-2 mb-2">
        <?php foreach (($server['extensions'] ?? []) as $x): ?>
        <span class="badge text-bg-<?= $x['ok'] ? 'success' : 'danger' ?>" title="<?= e($x['why']) ?>"><i class="bi bi-<?= $x['ok'] ? 'check-circle' : 'x-circle' ?>"></i> <?= e($x['name']) ?></span>
        <?php endforeach; ?>
      </div>
      <div class="small text-secondary mb-1">Folder penyimpanan dapat ditulis:</div>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach (($server['writable'] ?? []) as $dir => $ok): ?>
        <span class="badge text-bg-<?= $ok === null ? 'secondary' : ($ok ? 'success' : 'danger') ?>" title="<?= $ok === null ? 'Folder dibuat otomatis saat unggah pertama' : '' ?>">storage/<?= e($dir) ?></span>
        <?php endforeach; ?>
      </div>
    </div></div>
  </div>
</div>

<div class="card shadow-soft mt-3"><div class="card-body">
  <h2 class="h6 mb-3"><i class="bi bi-hdd-network"></i> Informasi Server</h2>
  <div class="row g-4">
  <?php foreach (($server['rows'] ?? []) as $group => $rows): ?>
    <div class="col-md-6">
      <div class="fw-semibold text-primary small mb-1"><?= e($group) ?></div>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($rows as [$label, $value]): ?>
        <tr><td class="text-secondary" style="width:46%"><?= e($label) ?></td><td class="fw-medium" style="word-break:break-word"><?= e((string) $value) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  <?php endforeach; ?>
  </div>
</div></div>

<?php if (!empty($cache)): $okR = $cache['connected']; ?>
<div class="card shadow-soft mt-3"><div class="card-body d-flex flex-wrap align-items-center gap-3">
  <strong><i class="bi bi-lightning-charge-fill"></i> Redis &amp; Cache</strong>
  <span class="badge text-bg-<?= $okR ? 'success' : ($cache['enabled'] ? 'danger' : 'secondary') ?>"><?= $okR ? 'Terhubung' : ($cache['enabled'] ? 'Gagal terhubung' : 'Nonaktif') ?></span>
  <span class="small text-secondary">Cache: <?= e($cache['driver']) ?> • Penyimpanan sesi: <?= e($cache['session_handler']) ?><?php if ($okR): ?> • Redis <?= e((string) ($cache['version'] ?? '')) ?> • memori <?= e((string) ($cache['memory'] ?? '')) ?> • klien <?= e((string) ($cache['clients'] ?? '')) ?><?php endif; ?></span>
  <?php if ($cache['enabled'] && !$okR && $cache['error']): ?><span class="small text-danger"><?= e($cache['error']) ?></span><?php endif; ?>
  <?php if (!$cache['enabled']): ?><span class="small text-secondary ms-auto">Aktifkan di config.php → 'redis' =&gt; ['enabled' =&gt; true]. Lihat deploy/README_DEPLOY.md.</span><?php endif; ?>
</div></div>
<?php endif; ?>

<?php if (!empty($cluster)): $cn = $cluster['nodes']; ?>
<div class="card shadow-soft mt-3" id="clusterCard"><div class="card-body">
  <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
    <strong><i class="bi bi-diagram-3-fill"></i> Server Aplikasi (Load Balancer)</strong>
    <span class="badge text-bg-<?= $cluster['online'] > 1 ? 'success' : 'secondary' ?>" id="clOnline"><?= (int) $cluster['online'] ?> server online</span>
    <span class="small text-secondary">Total <strong id="clRpm"><?= (int) $cluster['total_rpm'] ?></strong> permintaan/menit • Anda sedang dilayani server <code id="clSelf"><?= e($cluster['node']) ?></code> (indikator CPU/RAM di atas = server ini)</span>
    <?php if (!$cluster['redis']): ?><span class="small text-secondary ms-auto">Daftar server tampil bila Redis aktif (lihat deploy/cluster/README_CLUSTER.md).</span><?php endif; ?>
  </div>
  <div id="clWarn"><?php foreach ($cluster['warnings'] as $w): ?><div class="alert alert-warning py-2 small mb-2"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($w) ?></div><?php endforeach; ?></div>
  <?php if ($cluster['redis']): ?>
  <div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Server</th><th>Alamat</th><th>Status</th><th class="text-end">Beban (1 mnt)</th><th class="text-end">RAM</th><th class="text-end">Permintaan/mnt</th><th>PHP</th><th>Kode</th></tr></thead>
    <tbody id="clBody">
    <?php foreach ($cn as $n): ?>
      <tr class="<?= empty($n['online']) ? 'text-secondary' : '' ?>">
        <td><code><?= e((string) $n['node']) ?></code><?= ($n['node'] ?? '') === $cluster['node'] ? ' <span class="badge text-bg-info">ini</span>' : '' ?></td>
        <td><?= e((string) ($n['addr'] ?? '')) ?></td>
        <td><?php if (!empty($n['draining'])): ?><span class="badge text-bg-warning">Drain</span><?php elseif (!empty($n['online'])): ?><span class="badge text-bg-success">Online</span><?php else: ?><span class="badge text-bg-danger">Mati (<?= (int) ($n['age'] ?? 0) ?> dtk)</span><?php endif; ?></td>
        <td class="text-end"><?= isset($n['load1']) ? e((string) $n['load1']) . ' / ' . (int) ($n['cores'] ?? 1) . ' core' : '-' ?></td>
        <td class="text-end"><?= isset($n['ram_pct']) ? e((string) $n['ram_pct']) . '%' : '-' ?></td>
        <td class="text-end"><?= (int) ($n['reqs_min'] ?? 0) ?></td>
        <td class="small"><?= e((string) ($n['php'] ?? '')) ?></td>
        <td class="small"><code><?= e((string) ($n['code'] ?? '')) ?></code></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$cn): ?><tr><td colspan="8" class="text-secondary small">Belum ada detak jantung server (tunggu ±10 detik setelah ada permintaan).</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <div class="small text-secondary mt-2">Permintaan/menit = permintaan menit lalu yang dilayani tiap server — angkanya sebaiknya mirip bila beban terbagi rata. Server dikosongkan dengan <code>touch .drain</code> di folder aplikasinya.</div>
  <?php endif; ?>
</div></div>
<script>
(function () {
  var body = document.getElementById('clBody'); if (!body) return;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function tick() {
    fetch(<?= json_encode(url('admin/cluster-status')) ?>, {credentials: 'same-origin'}).then(function (r) { return r.ok ? r.json() : Promise.reject(); }).then(function (d) {
      document.getElementById('clOnline').textContent = d.online + ' server online';
      document.getElementById('clRpm').textContent = d.total_rpm;
      document.getElementById('clWarn').innerHTML = (d.warnings || []).map(function (w) { return '<div class="alert alert-warning py-2 small mb-2">' + esc(w) + '</div>'; }).join('');
      body.innerHTML = (d.nodes || []).map(function (n) {
        var st = n.draining ? '<span class="badge text-bg-warning">Drain</span>' : (n.online ? '<span class="badge text-bg-success">Online</span>' : '<span class="badge text-bg-danger">Mati (' + (n.age || 0) + ' dtk)</span>');
        return '<tr class="' + (n.online ? '' : 'text-secondary') + '"><td><code>' + esc(n.node) + '</code>' + (n.node === d.node ? ' <span class="badge text-bg-info">ini</span>' : '') + '</td><td>' + esc(n.addr) + '</td><td>' + st + '</td>'
          + '<td class="text-end">' + (n.load1 != null ? esc(n.load1) + ' / ' + (n.cores || 1) + ' core' : '-') + '</td><td class="text-end">' + (n.ram_pct != null ? esc(n.ram_pct) + '%' : '-') + '</td>'
          + '<td class="text-end">' + (n.reqs_min || 0) + '</td><td class="small">' + esc(n.php) + '</td><td class="small"><code>' + esc(n.code) + '</code></td></tr>';
      }).join('');
    }).catch(function () {});
  }
  setInterval(tick, 10000);
})();
</script>
<?php endif; ?>
