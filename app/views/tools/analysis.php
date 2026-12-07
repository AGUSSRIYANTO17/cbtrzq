<?php
$sm = $an['summary']; $fmt = fn ($v, $d = 2) => $v === null ? '-' : number_format((float) $v, $d, ',', '.');
$actions = '<a class="btn btn-sm btn-success" href="' . e(url('laporan/exam/' . $exam['id'] . '/analisis?format=xlsx')) . '"><i class="bi bi-file-earmark-excel"></i> Excel</a> <a class="btn btn-sm btn-outline-secondary" href="' . e(url('laporan/exam/' . $exam['id'] . '/analisis-hasil')) . '"><i class="bi bi-bar-chart-steps"></i> Analisis Hasil</a>';
include __DIR__ . '/_doc_toolbar.php';
$cls = fn ($lab) => in_array($lab, ['Sangat baik', 'Baik', 'Sedang', 'Layak dipakai'], true) ? 'bg-good' : (in_array($lab, ['Cukup', 'Mudah', 'Sukar', 'Periksa tingkat kesukaran'], true) ? 'bg-warn' : ($lab === '-' ? '' : 'bg-bad')); ?>
<div class="doc-scroll"><div class="sheet landscape">
<?= kop_html() ?>
<div class="doc-title">Analisis Butir Soal & Jawaban</div>
<div class="doc-subtitle"><?= e($exam['title']) ?> — <?= e($subject['name']) ?></div>

<table class="doc-table compact" style="width:auto"><tbody>
<tr><td>Peserta dianalisis</td><td class="c"><?= (int) $sm['n'] ?></td><td>Rata-rata nilai</td><td class="c"><?= $fmt($sm['mean']) ?></td><td>Tertinggi / Terendah</td><td class="c"><?= $fmt($sm['max'], 1) ?> / <?= $fmt($sm['min'], 1) ?></td></tr>
<tr><td>Median</td><td class="c"><?= $fmt($sm['median']) ?></td><td>Simpangan baku</td><td class="c"><?= $fmt($sm['sd']) ?></td><td>Lulus (KKM <?= $fmt($exam['kkm'], 0) ?>)</td><td class="c"><?= (int) $sm['pass_count'] ?> (<?= $fmt($sm['pass_pct'], 0) ?>%)</td></tr>
<tr><td>Reliabilitas (Cronbach α)</td><td class="c"><?= $fmt($sm['alpha'], 3) ?></td><td>Rata-rata kesukaran</td><td class="c"><?= $fmt($sm['avg_p']) ?></td><td>Kelompok atas/bawah</td><td class="c"><?= (int) $an['group_size'] ?> siswa (27%)</td></tr>
</tbody></table>
<?php if ($sm['n'] < 4): ?><div class="alert alert-warning no-print mt-2" style="font-family:system-ui">Daya pembeda baru dihitung bila minimal 4 peserta sudah mengumpulkan jawaban. Saat ini: <?= (int) $sm['n'] ?> peserta.</div><?php endif; ?>

<table class="doc-table compact">
<thead><tr><th>No</th><th>Soal</th><th>Bentuk</th><th>Kunci</th><th>Benar</th><th>Salah</th><th>Kosong</th><th>p</th><th>Kesukaran</th><th>D</th><th>Daya Pembeda</th><th>Sebaran Jawaban / Pengecoh</th><th>Rekomendasi</th></tr></thead>
<tbody>
<?php if (!$an['questions']): ?><tr><td colspan="13" class="c">Belum ada soal terpasang.</td></tr><?php endif; ?>
<?php foreach ($an['questions'] as $q): $st = $q['stats']; ?>
<tr>
  <td class="c"><?= (int) $q['number'] ?></td>
  <td style="min-width:170px"><?php if (!empty($q['section'])): ?><span class="badge-doc bg-good"><?= e(Toefl::sectionLabel($q['section'])) ?></span> <?php endif; ?><?= e(mb_strimwidth(trim(preg_replace('/\s+/', ' ', RichText::plain((string) $q['text']))), 0, 110, '...')) ?></td>
  <td class="c"><?= e(question_type_label((string) $q['question_type'])) ?></td>
  <td class="c"><?= e(mb_strimwidth(ExamToolsController::answerKeyText($q), 0, 40, '...')) ?></td>
  <td class="c"><?= (int) $st['correct'] ?></td><td class="c"><?= (int) $st['wrong'] + (int) $st['partial'] ?></td><td class="c"><?= (int) $st['blank'] ?></td>
  <td class="c"><?= $fmt($st['p']) ?></td><td class="c"><span class="badge-doc <?= $cls($st['p_label']) ?>"><?= e($st['p_label']) ?></span></td>
  <td class="c"><?= $fmt($st['d']) ?></td><td class="c"><span class="badge-doc <?= $cls($st['d_label']) ?>"><?= e($st['d_label']) ?></span></td>
  <td style="min-width:200px">
    <?php $type = $q['question_type']; $den = max(1, (int) $st['presented']);
    if (in_array($type, ['single_choice', 'multiple_choice', 'true_false'], true)):
      foreach ($q['options'] as $o): $lab = strtoupper($o['label']); $c = (int) ($st['option_counts'][$lab] ?? 0); $pc = round($c / $den * 100); ?>
      <div class="d-flex align-items-center gap-1"><span style="width:16px" class="<?= $o['is_correct'] ? 'fw-bold' : '' ?>"><?= e($lab) ?><?= $o['is_correct'] ? '*' : '' ?></span>
        <div class="mini-bar flex-grow-1"><span style="width:<?= $pc ?>%;<?= $o['is_correct'] ? 'background:#198754' : '' ?>"></span></div><span style="width:52px;text-align:right"><?= $c ?> (<?= $pc ?>%)</span></div>
    <?php endforeach; else: echo e(ExamToolsController::distributionText($q)); endif; ?>
  </td>
  <td><?= e($st['recommendation']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<div class="small mt-2" style="font-family:system-ui">
  <strong>Keterangan.</strong> p = rata-rata skor ÷ bobot (≤0,30 sukar; 0,31–0,70 sedang; >0,70 mudah). D = p kelompok atas − p kelompok bawah (≥0,40 sangat baik; 0,30–0,39 baik; 0,20–0,29 cukup; &lt;0,20 jelek). Tanda * = kunci jawaban. Untuk soal menjodohkan, sebaran menunjukkan persentase benar tiap pernyataan; isian singkat menunjukkan jawaban salah terbanyak.
</div>
</div></div>
