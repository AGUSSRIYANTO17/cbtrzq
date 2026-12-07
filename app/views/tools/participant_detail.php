<?php $cur = 'participants'; include __DIR__ . '/_examnav.php'; $st = $student; ?>
<a class="btn btn-sm btn-outline-secondary mb-3" href="<?= url('guru/exams/' . $exam['id'] . '/participants') ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
<h1 class="page-title mb-1"><?= e($st['name']) ?></h1>
<p class="text-secondary">NIS <?= e($st['nis'] ?: '-') ?> • Kelas <?= e($st['class_name'] ?: '-') ?> • <?= e($exam['title']) ?> •
  <span class="badge text-bg-secondary"><?= e(ExamToolsController::statusLabel($st['status'])) ?></span></p>

<div class="card shadow-soft mb-3"><div class="card-body">
  <div class="d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Percobaan (<?= count($st['sessions']) ?>)</h2>
  <?php if ($can_reset && $st['sessions']): ?>
    <form method="post" action="<?= url('guru/exams/' . $exam['id'] . '/reset-participant') ?>" onsubmit="return confirm('Reset peserta ini? Semua percobaan & jawaban dihapus permanen.')">
      <?= Csrf::field() ?><input type="hidden" name="student_id" value="<?= $st['user_id'] ?>"><input type="hidden" name="return_to" value="detail">
      <button class="btn btn-sm btn-danger"><i class="bi bi-arrow-counterclockwise"></i> Reset Peserta</button></form>
  <?php endif; ?></div>
  <div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th>Ke-</th><th>Status</th><th>Mulai</th><th>Selesai</th><th>Progres</th><th>Nilai</th><th>Pelanggaran</th><th>IP</th><th></th></tr></thead><tbody>
  <?php if (!$st['sessions']): ?><tr><td colspan="9" class="text-center text-secondary">Belum pernah memulai ujian.</td></tr><?php endif; ?>
  <?php foreach ($st['sessions'] as $s): ?>
    <tr><td><?= (int) $s['attempt_number'] ?></td><td><?= e($s['status']) ?><?= $s['lock_reason'] ? ' <span class="small text-danger">(' . e($s['lock_reason']) . ')</span>' : '' ?></td>
    <td><?= e(local_dt($s['started_at'])) ?></td><td><?= e(local_dt($s['submitted_at'])) ?></td>
    <td><?= (int) $s['answered'] ?>/<?= (int) $s['total_q'] ?></td><td><?= e((string) $s['percentage']) ?></td><td><?= (int) $s['violation_count'] ?></td><td class="small"><?= e((string) $s['ip_address']) ?></td>
    <td><a class="btn btn-sm btn-outline-primary" href="<?= url('laporan/session/' . $s['id']) ?>">Jawaban</a></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div></div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="card shadow-soft h-100"><div class="card-body">
    <h2 class="h6">Wajah Peserta (hasil crop kamera)</h2>
    <?php if (!$faces): ?>
      <div class="text-secondary small">Belum ada crop wajah. Foto wajah tersimpan otomatis bila kamera pengawasan aktif dan wajah terdeteksi di browser peserta.</div>
    <?php else: ?>
      <div class="d-flex flex-wrap gap-2">
      <?php foreach ($faces as $f): ?>
        <a href="<?= url('guru/camera/photo/' . (int) $f['id']) ?>" target="_blank" title="<?= e(local_dt($f['captured_at'], 'd-m-Y H:i:s')) ?><?= $f['face_score'] !== null ? ' • skor ' . e((string) $f['face_score']) : '' ?>">
          <img src="<?= url('guru/camera/photo/' . (int) $f['id']) ?>" alt="Wajah" loading="lazy" class="rounded border" style="width:76px;height:76px;object-fit:cover">
        </a>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-1"><h2 class="h6 mb-0">Riwayat Lokasi GPS</h2>
      <?php if (!empty($st['gps'])): ?><a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= e(gps_maps_url($st['gps']['lat'], $st['gps']['lng'])) ?>"><i class="bi bi-geo-alt"></i> Lokasi terakhir</a><?php endif; ?></div>
    <?php if (!$gps_log): ?>
      <div class="text-secondary small"><?= !empty($st['gps']) ? 'Lokasi terakhir tersedia (dari login), belum ada riwayat saat ujian.' : (!empty($st['gps_denied']) ? 'Peserta menolak izin lokasi.' : 'Belum ada lokasi tersimpan.') ?></div>
    <?php else: ?>
      <div class="table-responsive" style="max-height:220px"><table class="table table-sm mb-0"><thead><tr><th>Waktu</th><th>Ke-</th><th>Sumber</th><th>Koordinat</th><th>±m</th></tr></thead><tbody>
      <?php foreach ($gps_log as $g): ?>
        <tr><td class="small text-nowrap"><?= e(local_dt($g['created_at'], 'd-m H:i:s')) ?></td><td><?= (int) $g['attempt_number'] ?></td>
        <td class="small"><?= e(['login' => 'Login', 'start' => 'Mulai', 'exam' => 'Ujian'][$g['source']] ?? $g['source']) ?></td>
        <td class="small"><a href="<?= e(gps_maps_url($g['lat'], $g['lng'])) ?>" target="_blank" rel="noopener"><?= e(gps_label($g['lat'], $g['lng'])) ?></a></td>
        <td class="small"><?= $g['accuracy'] !== null ? (int) round((float) $g['accuracy']) : '-' ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div></div></div>
</div>

<div class="card shadow-soft"><div class="card-body"><h2 class="h6">Riwayat Aktivitas & Pelanggaran</h2>
<div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
<?php if (!$log): ?><tr><td colspan="4" class="text-center text-secondary">Belum ada aktivitas.</td></tr><?php endif; ?>
<?php foreach ($log as $a): ?><tr><td class="small text-nowrap"><?= e(local_dt($a['at'], 'd-m-Y H:i:s')) ?></td>
<td><span class="badge text-bg-<?= $a['kind'] === 'pelanggaran' ? 'warning' : 'light border' ?>"><?= e($a['label']) ?></span></td><td class="small"><?= e($a['detail']) ?></td><td class="small"><?= e($a['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
