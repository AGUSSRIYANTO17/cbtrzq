<?php $kk = fn () => ''; ?>
<div class="doc-toolbar no-print"><div class="container-fluid py-2">
  <form class="row g-2 align-items-end" method="get" style="font-family:system-ui,sans-serif">
    <div class="col-auto"><a class="btn btn-sm btn-outline-secondary" href="<?= url('administrasi') ?>"><i class="bi bi-arrow-left"></i> Administrasi</a></div>
    <div class="col-auto"><label class="small text-secondary d-block mb-0">Mata pelajaran</label><select class="form-select form-select-sm" name="subject_id"><option value="">Semua</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $subject_id === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label class="small text-secondary d-block mb-0">Kelas</label><select class="form-select form-select-sm" name="class_id"><option value="">Semua</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_id === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label class="small text-secondary d-block mb-0">Ujian</label><select class="form-select form-select-sm" name="exam_id" style="max-width:260px"><option value="">Semua ujian (maks. 30)</option>
      <?php foreach ($exam_list as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= $exam_id === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label class="small text-secondary d-block mb-0">Cakupan</label><select class="form-select form-select-sm" name="scope">
      <option value="belum" <?= $scope === 'belum' ? 'selected' : '' ?>>Belum memulai saja</option>
      <option value="belum_selesai" <?= $scope === 'belum_selesai' ? 'selected' : '' ?>>Belum memulai + belum selesai</option></select></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Tampilkan</button></div>
    <div class="col-auto ms-auto d-flex gap-2">
      <a class="btn btn-sm btn-success" href="<?= url('belum-ujian?' . http_build_query(['subject_id' => $subject_id ?: '', 'class_id' => $class_id ?: '', 'exam_id' => $exam_id ?: '', 'scope' => $scope, 'format' => 'xlsx'])) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
      <button type="button" class="btn btn-sm btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / PDF</button>
    </div>
  </form>
</div></div>
<div class="doc-scroll">
<?php if (!$blocks): ?><div class="sheet"><p class="text-center text-secondary">Tidak ada ujian yang cocok dengan filter.</p></div><?php endif; ?>
<?php if (count($blocks) > 1): ?>
<div class="sheet page-break">
<?= kop_html($settings) ?>
<div class="doc-title">Rekap Siswa yang Belum Mengikuti Ujian</div>
<div class="doc-subtitle"><?= $scope === 'belum' ? 'Belum memulai ujian' : 'Belum memulai atau belum menyelesaikan ujian' ?></div>
<table class="doc-table"><thead><tr><th style="width:5%">No</th><th>Ujian</th><th>Mata Pelajaran</th><th>Kelas</th><th>Terdaftar</th><th>Sudah</th><th>Belum</th></tr></thead><tbody>
<?php foreach ($blocks as $i => $b): ?>
<tr><td class="c"><?= $i + 1 ?></td><td><?= e($b['exam']['title']) ?></td><td><?= e($b['exam']['subject_name']) ?></td><td><?= e((string) ($b['exam']['class_names'] ?? '')) ?></td>
<td class="c"><?= (int) $b['registered'] ?></td><td class="c"><?= (int) $b['done'] ?></td><td class="c"><strong><?= (int) $b['pending'] ?></strong></td></tr>
<?php endforeach; ?></tbody></table>
<div class="small mt-2" style="font-family:system-ui">Dicetak <?= e(local_dt(utcnow(), 'd-m-Y H:i')) ?> WIB.</div>
</div>
<?php endif; ?>

<?php foreach ($blocks as $bi => $b): $ex = $b['exam']; ?>
<div class="sheet <?= $bi < count($blocks) - 1 ? 'page-break' : '' ?>">
<?= kop_html($settings) ?>
<div class="doc-title">Daftar Siswa yang Belum Mengikuti Ujian</div>
<div class="doc-subtitle"><?= e($ex['category']) ?> <?= e($ex['semester']) ?></div>
<?php $rows = [['Mata Pelajaran', $ex['subject_name']], ['Nama Ujian', $ex['title']], ['Kelas', (string) ($ex['class_names'] ?? '')], ['Jadwal', $ex['start_at'] ? local_dt($ex['start_at'], 'd-m-Y H:i') . ($ex['end_at'] ? ' s.d. ' . local_dt($ex['end_at'], 'd-m-Y H:i') : '') . ' WIB' : '-'],
  ['Rekap', $b['registered'] . ' terdaftar • ' . $b['done'] . ' sudah • ' . $b['pending'] . ' belum']]; include __DIR__ . '/_docinfo.php'; ?>
<?php if (!$b['groups']): ?><p class="text-center" style="margin:24px 0">Semua peserta sudah mengikuti ujian ini.</p><?php endif; ?>
<?php foreach ($b['groups'] as $cn => $list): ?>
<div style="font-weight:700;margin-top:8px">Kelas <?= e($cn) ?> <span style="font-weight:400">(<?= count($list) ?> siswa)</span></div>
<table class="doc-table compact"><thead><tr><th style="width:5%">No</th><th style="width:14%">NIS</th><th>Nama Peserta</th><th style="width:5%">L/P</th><th style="width:14%">Status</th><th style="width:26%">Keterangan</th></tr></thead><tbody>
<?php foreach ($list as $n => $st): ?>
<tr style="height:22px"><td class="c"><?= $n + 1 ?></td><td class="c"><?= e($st['nis']) ?></td><td><?= e($st['name']) ?></td><td class="c"><?= e($st['gender'] ? strtoupper(substr($st['gender'], 0, 1)) : '') ?></td><td class="c"><?= e(ExamToolsController::statusLabel($st['status'])) ?></td><td></td></tr>
<?php endforeach; ?></tbody></table>
<?php endforeach; ?>
<div class="sign-row"><div class="sign-box"></div><div class="sign-box"><?= e((string) ($settings['school_city'] ?? '')) ?>, <?= e(indo_date(local_dt(utcnow(), 'Y-m-d'), false)) ?><br>Proktor / Pengawas<div class="sign-space"></div><div class="sign-name">..............................</div></div></div>
</div>
<?php endforeach; ?>
</div>
