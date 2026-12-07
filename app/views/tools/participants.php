<?php $cur = 'participants'; include __DIR__ . '/_examnav.php';
$badge = ['belum' => 'secondary', 'mengerjakan' => 'primary', 'selesai' => 'success', 'terkunci' => 'danger'];
$qs = fn (array $o) => http_build_query(array_filter(array_merge(['class_id' => $class_filter, 'status' => $status_filter], $o), fn ($v) => $v !== '' && $v !== 0 && $v !== null)); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
  <div><h1 class="page-title mb-0">Peserta & Aktivitas</h1><div class="text-secondary"><?= e($exam['title']) ?> • diperbarui otomatis tiap 15 detik</div></div>
  <?php if ($can_reset): ?>
  <a class="btn btn-success" href="<?= url('guru/exams/' . $exam['id'] . '/participants?' . $qs(['format' => 'xlsx'])) ?>"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a>
  <?php endif; ?>
</div>

<div class="row g-2 mb-3">
<?php foreach ([['Terdaftar', $summary['total'], 'dark'], ['Belum mulai', $summary['belum'], 'secondary'], ['Mengerjakan', $summary['mengerjakan'], 'primary'], ['Selesai', $summary['selesai'], 'success'], ['Terkunci', $summary['terkunci'], 'danger'], ['Online', $summary['online'], 'info']] as [$l, $v, $c]): ?>
  <div class="col-6 col-md-2"><div class="card shadow-soft"><div class="card-body py-2 text-center"><div class="fs-4 fw-bold text-<?= $c ?>"><?= (int) $v ?></div><div class="small text-secondary"><?= e($l) ?></div></div></div></div>
<?php endforeach; ?>
</div>

<form class="row g-2 mb-3" method="get">
  <div class="col-md-3"><select class="form-select" name="class_id"><option value="">Semua kelas</option>
    <?php foreach ($classes as $cid => $cn): ?><option value="<?= (int) $cid ?>" <?= $class_filter === (int) $cid ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">Semua status</option>
    <?php foreach (['belum' => 'Belum mulai', 'mengerjakan' => 'Mengerjakan', 'selesai' => 'Selesai', 'terkunci' => 'Terkunci'] as $k => $v): ?><option value="<?= $k ?>" <?= $status_filter === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
  <?php if ($can_reset): ?><div class="col-md-4 text-md-end"><button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#resetAllModal"><i class="bi bi-arrow-counterclockwise"></i> Reset Massal</button></div><?php endif; ?>
</form>

<div class="card shadow-soft mb-4"><div class="card-body">
<div class="table-responsive"><table class="table table-sm align-middle" id="ptable">
<thead><tr><th>#</th><th>Wajah</th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Status</th><th>Progres</th><th>Percobaan</th><th>Pelanggaran</th><th>Nilai</th><th>Terakhir aktif</th><th>IP</th><th>Lokasi</th><th></th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="14" class="text-center text-secondary py-4">Tidak ada peserta yang cocok.</td></tr><?php endif; ?>
<?php
$classStat = [];
foreach ($rows as $r0) { $k0 = $r0['class_name'] !== '' ? $r0['class_name'] : 'Tanpa kelas'; $classStat[$k0][$r0['status']] = ($classStat[$k0][$r0['status']] ?? 0) + 1; $classStat[$k0]['_n'] = ($classStat[$k0]['_n'] ?? 0) + 1; }
$prevClass = null; $no = 0;
foreach ($rows as $i => $st): $l = $st['latest']; $pct = $st['total_q'] ? round($st['answered'] / $st['total_q'] * 100) : 0;
  $curClass = $st['class_name'] !== '' ? $st['class_name'] : 'Tanpa kelas';
  if ($curClass !== $prevClass): $prevClass = $curClass; $no = 0; $cs = $classStat[$curClass]; ?>
<tr class="table-primary"><td colspan="14" class="fw-semibold"><i class="bi bi-people"></i> Kelas <?= e($curClass) ?>
  <span class="fw-normal small ms-2">— <?= (int) $cs['_n'] ?> peserta • belum mulai <?= (int) ($cs['belum'] ?? 0) ?> • mengerjakan <?= (int) ($cs['mengerjakan'] ?? 0) ?> • selesai <?= (int) ($cs['selesai'] ?? 0) ?><?= !empty($cs['terkunci']) ? ' • terkunci ' . (int) $cs['terkunci'] : '' ?></span></td></tr>
<?php endif; $no++; ?>
<tr>
  <td><?= $no ?></td>
  <td><?php if (!empty($st['face_photo_id'])): ?><img src="<?= url('guru/camera/photo/' . (int) $st['face_photo_id']) ?>" alt="Wajah" loading="lazy" class="rounded-circle border" style="width:38px;height:38px;object-fit:cover"><?php else: ?><span class="text-secondary">-</span><?php endif; ?></td>
  <td><a href="<?= url('guru/exams/' . $exam['id'] . '/participants/' . $st['user_id']) ?>"><?= e($st['name']) ?></a></td>
  <td><?= e($st['nis']) ?></td><td><?= e($st['class_name']) ?></td>
  <td><span class="badge text-bg-<?= $badge[$st['status']] ?>"><?= e(ExamToolsController::statusLabel($st['status'])) ?></span>
      <?php if ($st['online']): ?><span class="badge text-bg-success">online</span><?php endif; ?></td>
  <td style="min-width:120px"><?php if ($l): ?><div class="small"><?= (int) $st['answered'] ?>/<?= (int) $st['total_q'] ?></div><div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div><?php else: ?>-<?php endif; ?></td>
  <td><?= (int) $st['attempts'] ?></td>
  <td><?= $st['violations'] > 0 ? '<span class="badge text-bg-warning">' . (int) $st['violations'] . '</span>' : '0' ?></td>
  <td><?= $st['official'] ? e((string) $st['official']['percentage']) : '-' ?></td>
  <td class="small"><?= $l ? e(local_dt($l['last_seen_at'], 'd-m H:i:s')) : '-' ?></td>
  <td class="small"><?= $l ? e((string) $l['ip_address']) : '-' ?></td>
  <td class="small text-nowrap"><?php if (!empty($st['gps'])): ?><a href="<?= e(gps_maps_url($st['gps']['lat'], $st['gps']['lng'])) ?>" target="_blank" rel="noopener" title="<?= e(gps_label($st['gps']['lat'], $st['gps']['lng'])) ?>"><i class="bi bi-geo-alt"></i> Peta</a><?php elseif (!empty($st['gps_denied'])): ?><span class="text-danger" title="Izin lokasi ditolak">Ditolak</span><?php else: ?>-<?php endif; ?></td>
  <td class="text-nowrap">
    <a class="btn btn-sm btn-outline-primary" href="<?= url('guru/exams/' . $exam['id'] . '/participants/' . $st['user_id']) ?>">Detail</a>
    <?php if ($can_reset && $st['attempts'] > 0): ?>
    <form class="d-inline" method="post" action="<?= url('guru/exams/' . $exam['id'] . '/reset-participant') ?>" onsubmit="return confirm('Reset <?= e(addslashes($st['name'])) ?>? Semua jawaban & percobaannya pada ujian ini DIHAPUS dan tidak bisa dikembalikan.')">
      <?= Csrf::field() ?><input type="hidden" name="student_id" value="<?= $st['user_id'] ?>"><button class="btn btn-sm btn-outline-danger">Reset</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div></div>

<div class="card shadow-soft"><div class="card-body">
  <h2 class="h6">Aktivitas terbaru (60 terakhir)</h2>
  <div class="table-responsive" style="max-height:420px"><table class="table table-sm align-middle mb-0">
  <thead><tr><th>Waktu</th><th>Peserta</th><th>Kelas</th><th>Jenis</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
  <?php if (!$activity): ?><tr><td colspan="6" class="text-center text-secondary">Belum ada aktivitas.</td></tr><?php endif; ?>
  <?php foreach ($activity as $a): ?>
    <tr><td class="small text-nowrap"><?= e(local_dt($a['at'], 'd-m H:i:s')) ?></td><td><?= e($a['name']) ?></td><td><?= e($a['class_name']) ?></td>
    <td><span class="badge text-bg-<?= $a['kind'] === 'pelanggaran' ? 'warning' : 'light border' ?>"><?= e($a['label']) ?></span></td>
    <td class="small"><?= e($a['detail']) ?></td><td class="small"><?= e($a['ip']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div></div>

<?php if ($can_reset): ?>
<div class="modal fade" id="resetAllModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="post" action="<?= url('guru/exams/' . $exam['id'] . '/reset-all') ?>"><?= Csrf::field() ?>
<div class="modal-header"><h5 class="modal-title">Reset Massal Peserta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
  <div class="alert alert-danger">Percobaan yang direset <strong>dihapus permanen</strong> bersama jawaban, pelanggaran, dan foto/rekaman kameranya.</div>
  <label class="form-check d-block"><input class="form-check-input" type="radio" name="scope" value="unfinished" checked> Hanya yang <strong>belum selesai</strong> (sedang mengerjakan / terkunci)</label>
  <label class="form-check d-block mb-3"><input class="form-check-input" type="radio" name="scope" value="all"> <strong>Semua</strong> percobaan pada ujian ini (termasuk yang sudah dikumpulkan)</label>
  <label class="form-label">Ketik <code>RESET</code> untuk melanjutkan</label><input class="form-control" name="confirm_text" autocomplete="off" required>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Reset Sekarang</button></div>
</form></div></div></div>
<?php endif; ?>
<script>setInterval(() => { if (!document.querySelector('.modal.show') && !document.activeElement.matches('input,select')) location.reload(); }, 15000);</script>
