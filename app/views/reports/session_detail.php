<h1 class="page-title mb-1">Detail Sesi — <?= e($student['full_name']) ?></h1>
<p class="text-secondary"><?= e($exam['title']) ?> • percobaan <?= (int) $session['attempt_number'] ?> • nilai <?= e((string) $session['percentage']) ?></p>

<div class="mb-3 no-print"><a class="btn btn-sm btn-primary" href="<?= url('guru/sessions/' . $session['id'] . '/grade?semua=1') ?>"><i class="bi bi-pencil-square"></i> Koreksi jawaban sesi ini</a>
  <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $exam['id'] . '/koreksi') ?>">Koreksi per soal</a></div>
<?php if (($exam['score_model'] ?? 'standard') === 'toefl_itp'): $toefl = Toefl::summarize((int) $session['id']); include __DIR__ . '/../_toefl_box.php'; endif; ?>

<?php if ($violations): ?>
<div class="card shadow-soft mb-3"><div class="card-body">
  <h2 class="h6">Riwayat Pelanggaran (<?= count($violations) ?>)</h2>
  <ul class="mb-0">
  <?php foreach ($violations as $v): ?><li><?= e(local_dt($v['created_at'])) ?> — <?= e($v['violation_type']) ?><?= $v['detail'] ? ': ' . e($v['detail']) : '' ?></li><?php endforeach; ?>
  </ul>
</div></div>
<?php endif; ?>

<?php foreach ($questions as $i => $q): $a = $q['answer']; ?>
<div class="card shadow-soft mb-3"><div class="card-body">
  <div class="d-flex justify-content-between">
    <span><span class="badge text-bg-primary">Soal <?= $i + 1 ?></span><?php if (!empty($q['section'])): ?> <span class="badge text-bg-info"><?= e(Toefl::sectionLabel($q['section'])) ?></span><?php endif; ?></span>
    <span class="badge text-bg-<?= ($a && $a['is_correct']) ? 'success' : (($a && $a['is_correct'] === null) ? 'secondary' : 'danger') ?>">
      <?= $a ? ($a['manual_score'] !== null ? 'Nilai manual: ' . e((string) $a['manual_score']) : ($a['is_correct'] === null ? 'Belum dinilai' : ($a['is_correct'] ? 'Benar' : 'Salah'))) : 'Kosong' ?>
    </span>
  </div>
  <div class="fw-semibold my-2"><?= RichText::sanitize($q['text']) ?></div>
  <?php if (in_array($q['question_type'], ['single_choice','true_false','multiple_choice'], true)): ?>
    <ul class="mb-2">
    <?php foreach ($q['options'] as $o): ?>
      <li class="<?= $o['is_correct'] ? 'text-success fw-semibold' : '' ?>"><?= e($o['label']) ?>. <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi> <?= $o['is_correct'] ? '<i class="bi bi-check-circle"></i>' : '' ?></li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if ($q['question_type'] === 'category'): ?>
    <?php
    $given = $a ? json_loads($a['answer_text'], []) : [];
    $given = is_array($given) ? $given : [];
    $expectedKey = json_loads($q['answer_key'] ?? null, []);
    $expectedKey = is_array($expectedKey) ? $expectedKey : [];
    ?>
    <div class="small text-secondary mb-1">Kategori: <?= e(implode(' / ', question_categories($q))) ?></div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>Pernyataan</th><th>Jawaban siswa</th><th>Kunci</th><th></th></tr></thead><tbody>
      <?php foreach (category_statements($q['options']) as $o): if (!isset($expectedKey[$o['label']])) continue;
        $g = (string) ($given[$o['label']] ?? ''); $k = (string) $expectedKey[$o['label']];
        [$hit] = Scoring::matchingHits([$o['label'] => $g], [$o['label'] => $k]); ?>
        <tr class="<?= $hit ? 'table-success' : ($g === '' ? '' : 'table-danger') ?>">
          <td><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></td><td><?= $g === '' ? '<span class="text-secondary">(kosong)</span>' : e($g) ?></td><td><?= e($k) ?></td>
          <td><?= $hit ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x-circle text-danger"></i>' ?></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
  <?php elseif ($q['question_type'] === 'matching'): ?>
    <?php
    $given = $a ? json_loads($a['answer_text'], []) : [];
    $given = is_array($given) ? $given : [];
    $expectedKey = json_loads($q['answer_key'] ?? null, []);
    $expectedKey = is_array($expectedKey) ? $expectedKey : [];
    ?>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>Pernyataan</th><th>Jawaban siswa</th><th>Kunci</th><th></th></tr></thead><tbody>
      <?php foreach ($q['options'] as $o): if (trim((string) $o['text']) === '' || !isset($expectedKey[$o['label']])) continue;
        $g = (string) ($given[$o['label']] ?? ''); $k = (string) $expectedKey[$o['label']];
        [$hit] = Scoring::matchingHits([$o['label'] => $g], [$o['label'] => $k]); ?>
        <tr class="<?= $hit ? 'table-success' : ($g === '' ? '' : 'table-danger') ?>">
          <td><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></td><td><?= $g === '' ? '<span class="text-secondary">(kosong)</span>' : e($g) ?></td><td><?= e($k) ?></td>
          <td><?= $hit ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x-circle text-danger"></i>' ?></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
  <?php else: ?>
  <div class="p-2 bg-light rounded"><strong>Jawaban siswa:</strong> <?= e($a ? (string) $a['answer_text'] : '(kosong)') ?></div>
  <?php endif; ?>
</div></div>
<?php endforeach; ?>
