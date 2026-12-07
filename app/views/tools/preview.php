<?php
$isExam = $exam !== null;
$typeLabels = question_type_labels();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('static/css/app.css') ?>" rel="stylesheet">
<style>
  body{background:#f4f6f9}
  .preview-shell{max-width:900px;margin:0 auto}
  .question-rich-content img{max-width:100%;height:auto;border-radius:.5rem}
  .opt-row{border:1px solid #dee2e6;border-radius:.5rem;padding:.6rem .9rem;margin-bottom:.5rem;display:flex;gap:.6rem}
  .opt-row.is-correct{border-color:#198754;background:#f0fbf4}
  .opt-badge{width:22px;height:22px;border-radius:50%;background:#e9ecef;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex:none}
  .opt-row.is-correct .opt-badge{background:#198754;color:#fff}
  .match-pair{display:flex;align-items:center;gap:.5rem;border:1px solid #dee2e6;border-radius:.5rem;padding:.5rem .8rem;margin-bottom:.4rem}
  .toggle-key.active{background:#198754;color:#fff}
</style>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic&family=Noto+Sans+JP&family=Noto+Sans+SC&family=Noto+Sans+KR&display=swap" rel="stylesheet">
<style>.preview-shell,.opt-row,.q-body{unicode-bidi:plaintext;text-align:start}[lang=ar],[dir=rtl]{font-family:"Noto Naskh Arabic","Traditional Arabic",serif;font-size:1.12em;line-height:2}[lang=ja]{font-family:"Noto Sans JP","Yu Gothic","Meiryo",sans-serif}ruby rt{font-size:.55em}.katex-display{margin:.5em 0;overflow-x:auto;overflow-y:hidden}</style>
</head><body>
<nav class="navbar navbar-light bg-white border-bottom no-print"><div class="container-fluid preview-shell">
  <a class="btn btn-sm btn-outline-secondary" href="<?= e($back_url) ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
  <div class="d-flex gap-2">
    <?php if ($edit_url): ?><a class="btn btn-sm btn-outline-primary" href="<?= e($edit_url) ?>"><i class="bi bi-pencil"></i> Ubah Soal</a><?php endif; ?>
    <button class="btn btn-sm btn-success toggle-key" id="toggleKey" type="button"><i class="bi bi-key"></i> Tampilkan Kunci</button>
  </div>
</div></nav>

<div class="preview-shell py-3">
  <h1 class="h5 mb-1"><?= e($heading) ?></h1>
  <p class="text-secondary small mb-3">Tampilan ini meniru apa yang dilihat peserta, ditambah kunci jawaban (disembunyikan secara default) dan info bobot/materi.</p>

<?php foreach ($questions as $i => $q):
    $opts = $q['options'] ?? [];
    $key = ExamToolsController::answerKeyText($q);
    $type = (string) $q['question_type']; ?>
  <div class="card shadow-soft mb-3">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <span class="badge text-bg-primary">Soal <?= (int) ($q['number'] ?? ($i + 1)) ?></span>
        <span class="badge text-bg-light border"><?= e($typeLabels[$type] ?? $type) ?> • Bobot <?= e((string) ($q['eff_weight'] ?? $q['weight'] ?? 1)) ?><?= !empty($q['material']) ? ' • ' . e((string) $q['material']) : '' ?></span>
      </div>
      <?php if (!empty($q['section'])): ?><div class="mb-2"><span class="badge text-bg-info"><?= e(Toefl::sectionLabel($q['section'])) ?></span></div><?php endif; ?>
      <?php if (!empty($q['passage_id'])): $ps = Database::one('SELECT * FROM question_passages WHERE id = :id', ['id' => $q['passage_id']]); if ($ps): ?>
      <div class="border rounded p-3 mb-3" style="background:#f6f9ff"><div class="small fw-semibold text-primary mb-2"><i class="bi bi-book"></i> Wacana: <?= e($ps['title']) ?></div>
        <?php if ($ps['audio_filename']): ?><audio class="w-100 mb-2" controls src="<?= media_url('question-audio', $ps['audio_filename']) ?>"></audio><?php endif; ?>
        <?php if ($ps['image_filename']): ?><img class="img-fluid rounded mb-2" style="max-height:300px" src="<?= media_url('passages', $ps['image_filename']) ?>"><?php endif; ?>
        <div class="question-rich-content"><?= passage_html($ps['content']) ?></div></div>
      <?php endif; endif; ?>
      <div class="fs-5 fw-semibold my-2 question-rich-content"><?= RichText::sanitize((string) $q['text']) ?></div>
      <?php if (!empty($q['image_filename'])): ?><img class="img-fluid rounded mb-3" style="max-height:340px" src="<?= media_url('questions', $q['image_filename']) ?>"><?php endif; ?>
      <?php if (!empty($q['audio_filename'])): ?><audio class="w-100 mb-3" controls src="<?= media_url('question-audio', $q['audio_filename']) ?>"></audio><?php endif; ?>

      <?php if (in_array($type, ['single_choice', 'true_false', 'multiple_choice'], true)): ?>
        <?php foreach ($opts as $o): ?>
        <div class="opt-row js-opt" data-correct="<?= !empty($o['is_correct']) ? '1' : '0' ?>">
          <span class="opt-badge"><?= e($o['label']) ?></span>
          <span><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi><?php if (!empty($o['image_filename'])): ?><br><img class="img-fluid rounded mt-2" style="max-height:160px" src="<?= media_url('options', $o['image_filename']) ?>"><?php endif; ?></span>
        </div>
        <?php endforeach; ?>
      <?php elseif ($type === 'category'): ?>
        <?php $keyMap = json_loads($q['answer_key'] ?? null, []); $cats = question_categories($q); ?>
        <div class="table-responsive"><table class="table table-bordered table-sm align-middle mb-1">
          <thead class="table-light"><tr><th style="width:48px" class="text-center">No</th><th>Pernyataan</th><?php foreach ($cats as $c): ?><th class="text-center"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
          <?php foreach (category_statements($opts) as $n => $o): $lab = strtoupper($o['label']); $right = (string) ($keyMap[$lab] ?? $o['match_key']); ?>
          <tr><td class="text-center"><?= $n + 1 ?></td><td><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></td>
            <?php foreach ($cats as $c): ?><td class="text-center"><span class="js-key" style="display:none"><?= $c === $right ? '<i class="bi bi-check-circle-fill text-success"></i>' : '' ?></span><i class="bi bi-circle text-secondary"></i></td><?php endforeach; ?></tr>
          <?php endforeach; ?></tbody></table></div>
      <?php elseif ($type === 'matching'): ?>
        <?php $keyMap = json_loads($q['answer_key'] ?? null, []); ?>
        <?php foreach ($opts as $o): $lab = strtoupper($o['label']); if (trim((string) $o['text']) === '') continue; ?>
        <div class="match-pair"><strong><?= e($lab) ?>.</strong> <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi>
          <span class="ms-auto text-secondary js-key" style="display:none">→ <?= e($keyMap[$lab] ?? $o['match_key']) ?></span></div>
        <?php endforeach; ?>
        <div class="small text-secondary mt-1">Pilihan pasangan yang ditampilkan ke siswa (termasuk pengecoh):
          <?= e(implode('; ', matching_pool($opts))) ?></div>
      <?php elseif ($type === 'short_answer'): ?>
        <input class="form-control" disabled placeholder="Jawaban singkat peserta">
      <?php else: ?>
        <textarea class="form-control" rows="4" disabled placeholder="Jawaban uraian peserta"></textarea>
      <?php endif; ?>

      <?php if (in_array($type, ['short_answer', 'essay'], true) && $key): ?>
        <div class="js-key mt-2 small text-secondary" style="display:none"><strong>Kunci / pedoman:</strong> <?= e($key) ?></div>
      <?php endif; ?>
      <?php if (!empty($q['explanation'])): ?>
        <div class="js-key mt-2 alert alert-light border small" style="display:none"><strong>Pembahasan:</strong> <?= RichText::sanitize((string) $q['explanation']) ?></div>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$questions): ?><div class="alert alert-secondary">Belum ada soal.</div><?php endif; ?>
</div>
<script>
document.getElementById('toggleKey').addEventListener('click', function () {
  const on = this.classList.toggle('active');
  this.innerHTML = on ? '<i class="bi bi-eye-slash"></i> Sembunyikan Kunci' : '<i class="bi bi-key"></i> Tampilkan Kunci';
  document.querySelectorAll('.js-key').forEach(el => el.style.display = on ? '' : 'none');
  document.querySelectorAll('.js-opt').forEach(el => el.classList.toggle('is-correct', on && el.dataset.correct === '1'));
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('static/js/math-render.js') ?>"></script>
</body></html>
