<?php
/** Tampilan jawaban peserta + kunci per tipe soal. Butuh: $q (soal + options + answer_key), $a (baris student_answers). */
$t = $q['question_type'];
$raw = (string) ($a['answer_text'] ?? '');
if (in_array($t, ['single_choice', 'true_false'], true)): $picked = trim($raw); ?>
  <ul class="list-unstyled mb-1 small">
  <?php foreach ($q['options'] as $o): $isPick = strcasecmp($picked, (string) $o['label']) === 0; ?>
    <li class="<?= $o['is_correct'] ? 'text-success fw-semibold' : '' ?> <?= $isPick ? 'bg-warning-subtle rounded px-1' : '' ?>"><?= e($o['label']) ?>. <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi><?= $o['is_correct'] ? ' ✔' : '' ?><?= $isPick ? ' ← jawaban peserta' : '' ?></li>
  <?php endforeach; ?></ul>
<?php elseif ($t === 'multiple_choice'):
  $parsed = json_loads($raw, null); if (!is_array($parsed)) $parsed = array_values(array_filter(array_map('trim', explode(',', $raw))));
  $parsed = array_map('strtoupper', array_map('strval', $parsed)); ?>
  <ul class="list-unstyled mb-1 small">
  <?php foreach ($q['options'] as $o): $isPick = in_array(strtoupper((string) $o['label']), $parsed, true); ?>
    <li class="<?= $o['is_correct'] ? 'text-success fw-semibold' : '' ?> <?= $isPick ? 'bg-warning-subtle rounded px-1' : '' ?>"><?= e($o['label']) ?>. <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi><?= $o['is_correct'] ? ' ✔' : '' ?><?= $isPick ? ' ← dipilih' : '' ?></li>
  <?php endforeach; ?></ul>
<?php elseif ($t === 'matching' || $t === 'category'):
  $given = json_loads($raw, []); $given = is_array($given) ? $given : [];
  $key = json_loads($q['answer_key'] ?? null, []); $key = is_array($key) ? $key : [];
  $stmts = $t === 'category' ? category_statements($q['options']) : $q['options']; ?>
  <table class="table table-sm small mb-1"><thead><tr><th>Pernyataan</th><th>Jawaban</th><th>Kunci</th><th></th></tr></thead><tbody>
  <?php foreach ($stmts as $o): if (!isset($key[$o['label']]) || trim((string) $o['text']) === '') continue;
    $g = (string) ($given[$o['label']] ?? ''); $k = (string) $key[$o['label']]; [$hit] = Scoring::matchingHits([$o['label'] => $g], [$o['label'] => $k]); ?>
    <tr class="<?= $hit ? 'table-success' : ($g === '' ? '' : 'table-danger') ?>"><td><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></td><td><?= $g === '' ? '(kosong)' : e($g) ?></td><td><?= e($k) ?></td><td><?= $hit ? '✔' : '✘' ?></td></tr>
  <?php endforeach; ?></tbody></table>
<?php else: ?>
  <?php $words = trim($raw) === '' ? 0 : count(preg_split('/\s+/u', trim($raw))); $long = mb_strlen($raw) > 600; ?>
  <div class="essay-wrap mb-1">
    <div class="d-flex justify-content-between small text-secondary mb-1"><span><?= (int) $words ?> kata • <?= (int) mb_strlen($raw) ?> karakter</span>
      <?php if ($long): ?><button type="button" class="btn btn-link btn-sm p-0 essay-toggle">Tampilkan penuh</button><?php endif; ?></div>
    <div class="essay-text i18n p-2 bg-light rounded border" style="white-space:pre-wrap;overflow-wrap:anywhere;<?= $long ? 'max-height:13rem;overflow:auto;' : '' ?>"><bdi dir="auto"><?= e($raw !== '' ? $raw : '(kosong)') ?></bdi></div>
  </div>
  <?php if ($t === 'short_answer' && !empty($q['answer_key'])): ?><div class="small text-success">Kunci: <?= e((string) (json_loads($q['answer_key'], null) !== null && is_array(json_loads($q['answer_key'], null)) ? implode(' | ', array_map('strval', json_loads($q['answer_key'], []))) : $q['answer_key'])) ?></div><?php endif; ?>
<?php endif; ?>
<?php if (!defined('ESSAY_JS')): define('ESSAY_JS', 1); ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('.essay-toggle'); if (!b) return;
  var box = b.closest('.essay-wrap').querySelector('.essay-text'), open = box.dataset.open === '1';
  box.style.maxHeight = open ? '13rem' : 'none'; box.dataset.open = open ? '0' : '1'; b.textContent = open ? 'Tampilkan penuh' : 'Ringkas';
});
function essayHighlight(q) {
  document.querySelectorAll('.essay-text').forEach(function (el) {
    var bdi = el.firstElementChild; if (!bdi) return;
    if (bdi.dataset.raw === undefined) bdi.dataset.raw = bdi.textContent;
    var raw = bdi.dataset.raw, words = q.split(/[,;\n]+/).map(function (x) { return x.trim(); }).filter(Boolean);
    var esc = function (t) { return t.replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
    if (!words.length) { bdi.textContent = raw; return; }
    var re = new RegExp('(' + words.map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'gi');
    bdi.innerHTML = raw.split(re).map(function (part, i) { return i % 2 ? '<mark>' + esc(part) + '</mark>' : esc(part); }).join('');
  });
}
</script>
<?php endif; ?>
