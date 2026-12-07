<?php
$r = $report;
$extra = '<form method="get" class="d-flex gap-2"><select class="form-select form-select-sm" name="class_id" onchange="this.form.submit()"><option value="0">Semua kelas (gabungan)</option>';
foreach ($class_options as $cid => $cn) $extra .= '<option value="' . (int) $cid . '"' . ($class_filter === (int) $cid ? ' selected' : '') . '>' . e($cn) . '</option>';
$extra .= '</select></form>';
$actions = '<a class="btn btn-sm btn-success" href="' . e(url('guru/exams/' . $exam['id'] . '/berita-acara?format=xlsx&class_id=' . (int) $class_filter)) . '"><i class="bi bi-file-earmark-excel"></i> Excel</a>';
include __DIR__ . '/_doc_toolbar.php'; ?>
<div class="container-fluid no-print py-3" style="max-width:1000px;font-family:system-ui,sans-serif">
<form method="post" action="<?= url('guru/exams/' . $exam['id'] . '/berita-acara') ?>" class="card"><div class="card-body">
  <?= Csrf::field() ?><input type="hidden" name="class_id" value="<?= (int) $class_filter ?>">
  <h2 class="h6">Isian Berita Acara <?= $class_filter ? '— ' . e($class_name) : '(semua kelas)' ?> <?= $r['saved'] ? '' : '<span class="badge text-bg-warning">belum disimpan</span>' ?></h2>
  <div class="row g-2">
    <div class="col-md-3"><label class="form-label small mb-0">Tanggal</label><input class="form-control form-control-sm" type="date" name="exam_date" value="<?= e((string) ($r['exam_date'] ?? '')) ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-0">Mulai</label><input class="form-control form-control-sm" name="time_start" placeholder="07:30" value="<?= e((string) $r['time_start']) ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-0">Selesai</label><input class="form-control form-control-sm" name="time_end" placeholder="09:30" value="<?= e((string) $r['time_end']) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Ruang</label><input class="form-control form-control-sm" name="room" value="<?= e((string) $r['room']) ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-0">Sesi</label><input class="form-control form-control-sm" name="session_label" placeholder="1" value="<?= e((string) $r['session_label']) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Pengawas 1</label><input class="form-control form-control-sm" name="proctor1_name" value="<?= e((string) $r['proctor1_name']) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">NIP Pengawas 1</label><input class="form-control form-control-sm" name="proctor1_nip" value="<?= e((string) $r['proctor1_nip']) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Pengawas 2</label><input class="form-control form-control-sm" name="proctor2_name" value="<?= e((string) $r['proctor2_name']) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">NIP Pengawas 2</label><input class="form-control form-control-sm" name="proctor2_nip" value="<?= e((string) $r['proctor2_nip']) ?>"></div>
    <div class="col-12"><label class="form-label small mb-0">Catatan selama ujian</label><textarea class="form-control form-control-sm" rows="2" name="notes"><?= e((string) $r['notes']) ?></textarea></div>
  </div>
  <button class="btn btn-sm btn-primary mt-2">Simpan Isian</button>
  <span class="small text-secondary ms-2">Jumlah peserta, hadir, dan tidak hadir dihitung otomatis dari sistem.</span>
</div></form></div>

<div class="doc-scroll"><div class="sheet">
<?= kop_html($settings) ?>
<div class="doc-title">Berita Acara Pelaksanaan Ujian</div>
<div class="doc-subtitle"><?= e($exam['category']) ?> <?= e($exam['semester']) ?></div>
<div class="doc-text">
<p>Pada hari ini, <strong><?= e(indo_date($r['exam_date'] ?? null)) ?></strong>, pukul <strong><?= e((string) $r['time_start'] ?: '....') ?></strong> sampai dengan <strong><?= e((string) $r['time_end'] ?: '....') ?></strong> WIB,
telah diselenggarakan <strong><?= e($exam['title']) ?></strong> mata pelajaran <strong><?= e($subject['name']) ?></strong> berbasis komputer (CBT)
di <?= e(trim((string) ($settings['school_name'] ?? ''))) ?><?= $r['room'] ? ', ruang <strong>' . e($r['room']) . '</strong>' : '' ?><?= $r['session_label'] ? ', sesi <strong>' . e($r['session_label']) . '</strong>' : '' ?>
<?= $class_name ? ' untuk kelas <strong>' . e($class_name) . '</strong>' : '' ?>.</p>
<table class="doc-info" style="width:auto">
<tr><td class="k" style="width:60mm">Jumlah peserta terdaftar</td><td class="c">:</td><td><strong><?= (int) $registered ?></strong> orang</td></tr>
<tr><td class="k">Peserta hadir (mengerjakan)</td><td class="c">:</td><td><strong><?= (int) $present ?></strong> orang</td></tr>
<tr><td class="k">Peserta tidak hadir</td><td class="c">:</td><td><strong><?= count($absent) ?></strong> orang</td></tr>
<tr><td class="k">Sudah mengumpulkan jawaban</td><td class="c">:</td><td><strong><?= (int) $submitted ?></strong> orang</td></tr>
</table>
<?php if ($absent): ?>
<p style="margin-top:8px">Peserta yang tidak hadir:</p>
<table class="doc-table compact" style="width:auto;min-width:60%"><thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($absent as $i => $st): ?><tr><td class="c"><?= $i + 1 ?></td><td class="c"><?= e($st['nis']) ?></td><td><?= e($st['name']) ?></td><td class="c"><?= e($st['class_name']) ?></td><td style="min-width:30mm"></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<p style="margin-top:10px"><strong>Catatan selama pelaksanaan ujian:</strong><br><?= nl2br(e((string) ($r['notes'] ?: '-'))) ?></p>
<p>Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
</div>
<div class="sign-row">
  <div class="sign-box">Pengawas 1<div class="sign-space"></div><div class="sign-name"><?= e((string) $r['proctor1_name']) ?: '......................' ?></div><?= !empty($r['proctor1_nip']) ? 'NIP. ' . e($r['proctor1_nip']) : '' ?></div>
  <div class="sign-box">Pengawas 2<div class="sign-space"></div><div class="sign-name"><?= e((string) $r['proctor2_name']) ?: '......................' ?></div><?= !empty($r['proctor2_nip']) ? 'NIP. ' . e($r['proctor2_nip']) : '' ?></div>
  <div class="sign-box"><?= e((string) ($settings['school_city'] ?? '')) ?>, <?= e(indo_date($r['exam_date'] ?? null, false)) ?><br>Mengetahui, Kepala Sekolah<div class="sign-space"></div><div class="sign-name"><?= e((string) ($settings['principal_name'] ?? '')) ?: '......................' ?></div><?= !empty($settings['principal_nip']) ? 'NIP. ' . e($settings['principal_nip']) : '' ?></div>
</div>
</div></div>
