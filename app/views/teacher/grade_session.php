<?php $labels = ['essay' => 'Uraian', 'short_answer' => 'Isian', 'single_choice' => 'PG', 'multiple_choice' => 'PG Kompleks', 'true_false' => 'B/S', 'matching' => 'Menjodohkan', 'category' => 'Kategori']; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
  <div><h1 class="page-title mb-0">Koreksi Jawaban</h1>
  <p class="text-secondary mb-0"><?= e($student['full_name'] ?? '') ?> — <?= e($exam['title']) ?> • percobaan <?= (int) $session['attempt_number'] ?> • nilai <?= e((string) $session['percentage']) ?></p></div>
  <div class="btn-group btn-group-sm">
    <a class="btn btn-outline-primary <?= $only_essay ? 'active' : '' ?>" href="<?= url('guru/sessions/' . $session['id'] . '/grade') ?>">Uraian saja</a>
    <a class="btn btn-outline-primary <?= !$only_essay ? 'active' : '' ?>" href="<?= url('guru/sessions/' . $session['id'] . '/grade?semua=1') ?>">Semua soal</a>
  </div>
</div>
<form method="post" action="<?= url('guru/sessions/' . $session['id'] . '/grade') ?>">
<?= Csrf::field() ?>
<?php $shown = 0; foreach ($rows as $r): $q = $r['q']; $a = $r['a'];
  if ($only_essay && $q['question_type'] !== 'essay') continue; $shown++; $max = $q['eff_weight']; ?>
<div class="card shadow-soft mb-3"><div class="card-body">
  <div class="d-flex justify-content-between mb-1"><span class="badge text-bg-primary"><?= e($labels[$q['question_type']] ?? $q['question_type']) ?></span>
    <span class="small text-secondary">Nilai otomatis: <?= $q['question_type'] === 'essay' ? '-' : e((string) $a['auto_score']) ?> / <?= e((string) $max) ?></span></div>
  <div class="fw-semibold mb-2"><?= RichText::sanitize($q['text']) ?></div>
  <?php include __DIR__ . '/_answer_view.php'; ?>
  <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
    <label class="mb-0 small">Nilai (maks <?= e((string) $max) ?>)</label>
    <input class="form-control form-control-sm" style="max-width:110px" type="number" step="0.01" min="0" max="<?= e((string) $max) ?>" name="score_<?= (int) $a['id'] ?>" id="sc<?= (int) $a['id'] ?>" value="<?= $a['manual_score'] !== null ? e((string) $a['manual_score']) : '' ?>">
    <?php foreach ([0, 0.5, 1] as $f): ?><button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('sc<?= (int) $a['id'] ?>').value='<?= round($max * $f, 2) ?>'"><?= $f == 0 ? '0' : ($f == 1 ? 'Penuh' : '50%') ?></button><?php endforeach; ?>
    <?php if ($q['question_type'] !== 'essay'): ?><label class="form-check small mb-0 ms-2"><input class="form-check-input" type="checkbox" name="clear_<?= (int) $a['id'] ?>" value="1"> kembali ke nilai otomatis</label><?php endif; ?>
  </div>
</div></div>
<?php endforeach; ?>
<?php if (!$shown): ?><div class="alert alert-info">Tidak ada <?= $only_essay ? 'soal uraian' : 'jawaban' ?> pada sesi ini.</div><?php else: ?><button class="btn btn-primary" type="submit">Simpan Nilai</button><?php endif; ?>
</form>
