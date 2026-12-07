<?php
$extra = '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('guru/exams/' . $exam['id'] . '/kisi-kisi?' . ($show_key ? '' : 'kunci=1'))) . '">' . ($show_key ? 'Sembunyikan kunci' : 'Tampilkan kunci jawaban') . '</a>';
$actions = '<a class="btn btn-sm btn-success" href="' . e(url('guru/exams/' . $exam['id'] . '/kisi-kisi?format=xlsx')) . '"><i class="bi bi-file-earmark-excel"></i> Excel</a>';
include __DIR__ . '/_doc_toolbar.php'; ?>
<div class="doc-scroll"><div class="sheet landscape">
<?= kop_html($settings) ?>
<div class="doc-title">Kisi-kisi Penulisan Soal</div>
<div class="doc-subtitle"><?= e($exam['category']) ?> <?= e($exam['semester']) ?><?= $year ? ' — Tahun Pelajaran ' . e($year) : '' ?></div>
<?php $rows = [['Mata Pelajaran', $subject['name']], ['Kelas', implode(', ', $classes)], ['Nama Ujian', $exam['title']], ['Jumlah Soal', count($bp['questions']) . ' butir'], ['Alokasi Waktu', $exam['duration_minutes'] . ' menit'], ['Penyusun', $teacher['full_name']]]; include __DIR__ . '/_docinfo.php'; ?>

<table class="doc-table">
<thead><tr><th style="width:4%">No</th><th style="width:20%">Materi / Kompetensi</th><th>Indikator Soal</th><th style="width:8%">Level Kognitif</th><th style="width:12%">Bentuk Soal</th><th style="width:10%">No. Soal</th><th style="width:7%">Jumlah</th><?php if ($show_key): ?><th style="width:10%">Kunci</th><?php endif; ?></tr></thead>
<tbody>
<?php if (!$bp['rows']): ?><tr><td colspan="8" class="c">Belum ada soal terpasang pada ujian ini.</td></tr><?php endif; ?>
<?php
$keyByNo = [];
foreach ($bp['questions'] as $q) { $keyByNo[$q['number']] = ExamToolsController::answerKeyText($q); }
foreach ($bp['rows'] as $i => $r): ?>
<tr><td class="c"><?= $i + 1 ?></td><td><?= e($r['material']) ?></td><td><?= e($r['indicator']) ?></td><td class="c"><?= e($r['level'] ?: '-') ?></td>
<td class="c"><?= e(question_type_label($r['type'])) ?></td><td class="c"><?= e(ExamToolsController::numberRanges($r['numbers'])) ?></td><td class="c"><?= count($r['numbers']) ?></td>
<?php if ($show_key): ?><td class="c"><?php sort($r['numbers']); echo e(implode('; ', array_map(fn ($n) => $n . ':' . $keyByNo[$n], $r['numbers']))); ?></td><?php endif; ?></tr>
<?php endforeach; ?>
<tr><th colspan="6" style="text-align:right">Total</th><th><?= count($bp['questions']) ?></th><?php if ($show_key): ?><th></th><?php endif; ?></tr>
</tbody></table>

<div class="row mt-3" style="font-size:10.5pt">
  <div class="col-4"><strong>Bentuk soal</strong><ul class="mb-0"><?php foreach ($bp['by_type'] as $k => $v): ?><li><?= e($k) ?>: <?= $v ?> soal</li><?php endforeach; ?></ul></div>
  <div class="col-4"><strong>Level kognitif</strong><ul class="mb-0"><?php foreach ($bp['by_level'] as $k => $v): ?><li><?= e($k) ?>: <?= $v ?> soal</li><?php endforeach; ?></ul></div>
  <div class="col-4"><strong>Tingkat kesulitan</strong><ul class="mb-0"><?php foreach ($bp['by_diff'] as $k => $v): ?><li><?= e($k) ?>: <?= $v ?> soal</li><?php endforeach; ?></ul></div>
</div>
<div class="small text-secondary mt-2 no-print">Indikator & level kognitif diambil dari isian soal (bisa diisi di form Ubah Soal atau baris <code>Indikator:</code> / <code>Level:</code> pada file Word). Indikator yang kosong dibuat otomatis dari materi dan bentuk soal.</div>

<div class="sign-row"><div class="sign-box">Mengetahui,<br>Kepala Sekolah<div class="sign-space"></div><div class="sign-name"><?= e((string) ($settings['principal_name'] ?? '')) ?: '..............................' ?></div><?php if (!empty($settings['principal_nip'])): ?>NIP. <?= e($settings['principal_nip']) ?><?php endif; ?></div>
<div class="sign-box"><?= e((string) ($settings['school_city'] ?? '')) ?>, <?= e(indo_date(local_date_ymd(utcnow()), false)) ?><br>Guru Mata Pelajaran<div class="sign-space"></div><div class="sign-name"><?= e($teacher['full_name']) ?></div><?php if (!empty($teacher['nip'])): ?>NIP. <?= e($teacher['nip']) ?><?php endif; ?></div></div>
</div></div>
