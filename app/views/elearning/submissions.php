<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<h1 class="page-title mb-1">Pengumpulan: <?= e($item['title']) ?></h1>
<p class="text-secondary small">Batas: <?= $item['due_at'] ? e(local_dt($item['due_at'])) : 'tanpa batas' ?> • Nilai maks. <?= e((string) $item['max_score']) ?> • Terkumpul <?= count($rows) ?>, belum <?= count($missing) ?></p>
<div class="card shadow-soft mb-3"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Siswa</th><th>Kelas</th><th>Dikumpulkan</th><th>Jawaban</th><th style="min-width:260px">Nilai & Catatan</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="text-secondary text-center py-3">Belum ada yang mengumpulkan.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r):
    $late = $item['due_at'] && new DateTime($r['submitted_at'], new DateTimeZone('UTC')) > new DateTime($item['due_at'], new DateTimeZone('UTC')); ?>
  <tr>
    <td><?= e($r['full_name']) ?><div class="small text-secondary"><?= e((string) $r['nis']) ?></div></td>
    <td><?= e((string) $r['class_name']) ?></td>
    <td class="small"><?= e(local_dt($r['submitted_at'])) ?><?= $late ? ' <span class="badge text-bg-warning">Terlambat</span>' : '' ?></td>
    <td class="small">
      <?php if ($r['file_filename']): ?><div><i class="bi bi-paperclip"></i> <a href="<?= url('elearning/submission-file/' . $r['id']) ?>"><?= e($r['file_original']) ?></a></div><?php endif; ?>
      <?php if ($r['text_answer']): ?><div class="text-break" style="max-width:320px;max-height:120px;overflow:auto"><?= nl2br(e($r['text_answer'])) ?></div><?php endif; ?></td>
    <td><form method="post" action="<?= url('elearning/submissions/' . $r['id'] . '/grade') ?>" class="d-flex flex-column gap-1"><?= Csrf::field() ?>
      <div class="input-group input-group-sm"><input class="form-control" type="number" step="any" min="0" max="<?= e((string) $item['max_score']) ?>" name="score" value="<?= e((string) ($r['score'] ?? '')) ?>" placeholder="Nilai"><button class="btn btn-primary">Simpan</button></div>
      <input class="form-control form-control-sm" name="feedback" value="<?= e((string) $r['feedback']) ?>" placeholder="Catatan untuk siswa"></form></td>
  </tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php if ($missing): ?>
<div class="card shadow-soft"><div class="card-header fw-semibold">Belum mengumpulkan (<?= count($missing) ?>)</div>
  <div class="card-body small"><?= e(implode(', ', array_map(fn ($m) => $m['full_name'] . ' (' . $m['class_name'] . ')', $missing))) ?></div></div>
<?php endif; ?>
