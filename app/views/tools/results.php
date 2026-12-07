<?php
$sm = $an['summary']; $fmt = fn ($v, $d = 1) => $v === null ? '-' : number_format((float) $v, $d, ',', '.');
$actions = '<a class="btn btn-sm btn-success" href="' . e(url('laporan/exam/' . $exam['id'] . '/analisis-hasil?format=xlsx')) . '"><i class="bi bi-file-earmark-excel"></i> Excel</a> '
         . '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('laporan/exam/' . $exam['id'] . '/analisis')) . '"><i class="bi bi-graph-up"></i> Analisis Butir Soal</a>';
include __DIR__ . '/_doc_toolbar.php';
$maxBin = max(1, max(array_column($rs['bins'], 'count')));
$bar = fn ($pct, $good = true) => '<div class="mini-bar" style="min-width:120px"><span style="width:' . max(0, min(100, round((float) $pct))) . '%;' . ($good ? '' : 'background:#dc3545') . '"></span></div>';
?>
<div class="doc-scroll"><div class="sheet">
<?= kop_html() ?>
<div class="doc-title">Analisis Hasil Ujian</div>
<div class="doc-subtitle"><?= e($exam['title']) ?> — <?= e($subject['name']) ?></div>

<?php if ($sm['n'] === 0): ?><div class="alert alert-warning no-print" style="font-family:system-ui">Belum ada peserta yang menyelesaikan ujian ini.</div><?php endif; ?>

<table class="doc-table compact"><tbody>
<tr><td>Peserta</td><td class="c"><?= (int) $sm['n'] ?></td><td>Rata-rata</td><td class="c"><?= $fmt($sm['mean'], 2) ?></td><td>Median</td><td class="c"><?= $fmt($sm['median'], 2) ?></td><td>Simpangan baku</td><td class="c"><?= $fmt($sm['sd'], 2) ?></td></tr>
<tr><td>Tertinggi</td><td class="c"><?= $fmt($sm['max']) ?></td><td>Terendah</td><td class="c"><?= $fmt($sm['min']) ?></td><td>Tuntas (KKM <?= $fmt($exam['kkm'], 0) ?>)</td><td class="c"><?= (int) $sm['pass_count'] ?> (<?= $fmt($sm['pass_pct'], 0) ?>%)</td><td>Remedial</td><td class="c"><?= count($rs['remedial']) ?></td></tr>
<tr><td>Rata-rata waktu pengerjaan</td><td class="c"><?= $rs['avg_minutes'] === null ? '-' : $fmt($rs['avg_minutes'], 0) . ' mnt' ?></td><td>Durasi ujian</td><td class="c"><?= (int) $exam['duration_minutes'] ?> mnt</td><td>Soal tidak dijawab</td><td class="c"><?= $fmt($rs['blank_rate'], 1) ?>%</td><td>Rata-rata pelanggaran</td><td class="c"><?= $fmt($rs['avg_violations'], 1) ?></td></tr>
</tbody></table>

<h3 class="h6 mt-3">1. Sebaran Nilai</h3>
<table class="doc-table compact"><thead><tr><th style="width:90px">Rentang</th><th style="width:60px">Jumlah</th><th>Grafik</th></tr></thead><tbody>
<?php foreach ($rs['bins'] as $b): ?><tr><td class="c"><?= e($b['label']) ?></td><td class="c"><?= (int) $b['count'] ?></td><td><div class="mini-bar" style="height:10px"><span style="width:<?= round($b['count'] / $maxBin * 100) ?>%"></span></div></td></tr><?php endforeach; ?>
</tbody></table>
<table class="doc-table compact" style="width:auto"><thead><tr><?php foreach ($rs['grades'] as $g => $c): ?><th>Predikat <?= e($g) ?></th><?php endforeach; ?></tr></thead><tbody><tr><?php foreach ($rs['grades'] as $c): ?><td class="c"><?= (int) $c ?> siswa</td><?php endforeach; ?></tr></tbody></table>

<?php if ($rs['classes']): ?>
<h3 class="h6 mt-3">2. Perbandingan Kelas</h3>
<table class="doc-table compact"><thead><tr><th>Kelas</th><th>Peserta</th><th>Rata-rata</th><th>Tertinggi</th><th>Terendah</th><th>Tuntas</th><th>% Tuntas</th><th>Grafik rata-rata</th></tr></thead><tbody>
<?php foreach ($rs['classes'] as $c): ?><tr><td><?= e($c['name']) ?></td><td class="c"><?= (int) $c['n'] ?></td><td class="c"><?= $fmt($c['mean'], 2) ?></td><td class="c"><?= $fmt($c['max']) ?></td><td class="c"><?= $fmt($c['min']) ?></td><td class="c"><?= (int) $c['pass'] ?></td><td class="c"><?= $fmt($c['pass_pct'], 0) ?>%</td><td><?= $bar($c['mean'], $c['mean'] >= (float) $exam['kkm']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>

<?php if ($rs['toefl']): $tf = $rs['toefl']; ?>
<h3 class="h6 mt-3">3. Ringkasan TOEFL ITP (estimasi)</h3>
<table class="doc-table compact" style="width:auto"><thead><tr><th>Bagian</th><th>Rata-rata skor skala</th><th>Rata-rata benar (%)</th></tr></thead><tbody>
<?php foreach ($tf['sections'] as $sec): ?><tr><td><?= e($sec['label']) ?></td><td class="c"><?= $fmt($sec['avg_scaled'], 1) ?></td><td class="c"><?= $fmt($sec['avg_pct'], 1) ?>%</td></tr><?php endforeach; ?>
<?php if ($tf['avg_total'] !== null): ?><tr><th>Skor total (310-677)</th><td class="c" colspan="2">rata-rata <?= $fmt($tf['avg_total'], 0) ?> • tertinggi <?= (int) $tf['max_total'] ?> • terendah <?= (int) $tf['min_total'] ?></td></tr><?php endif; ?>
</tbody></table>
<?php endif; ?>

<?php
$groups = [['4. Capaian per Materi / Kompetensi', 'Materi', $rs['by_material']], ['5. Capaian per Bagian (Listening, Structure, Reading, Literasi, ...)', 'Bagian', $rs['by_section']], ['6. Capaian per Level Kognitif', 'Level', $rs['by_level']], ['7. Capaian per Bentuk Soal', 'Bentuk', $rs['by_type']]];
foreach ($groups as [$ttl, $col, $rows]): if (!$rows) continue; ?>
<h3 class="h6 mt-3"><?= e($ttl) ?></h3>
<table class="doc-table compact"><thead><tr><th><?= e($col) ?></th><th style="width:70px">Jumlah Soal</th><th style="width:90px">Capaian</th><th>Grafik</th><th style="width:120px">Kategori</th></tr></thead><tbody>
<?php foreach ($rows as $r): $pc = $r['pct']; $lab = $pc === null ? '-' : ($pc >= 75 ? 'Kuat' : ($pc >= 50 ? 'Cukup' : 'Perlu penguatan')); ?>
<tr><td><?= e($r['label']) ?></td><td class="c"><?= (int) $r['items'] ?></td><td class="c"><?= $fmt($pc, 1) ?>%</td><td><?= $pc === null ? '' : $bar($pc, $pc >= 50) ?></td><td class="c <?= $pc === null ? '' : ($pc >= 75 ? 'bg-good' : ($pc >= 50 ? 'bg-warn' : 'bg-bad')) ?>"><?= e($lab) ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php endforeach; ?>

<h3 class="h6 mt-3">8. Soal Tersulit, Termudah, dan Perlu Direvisi</h3>
<table class="doc-table compact"><thead><tr><th>Kelompok</th><th style="width:45px">No</th><th>Soal</th><th style="width:60px">p</th><th style="width:60px">D</th></tr></thead><tbody>
<?php foreach ([['Tersulit', $rs['hardest']], ['Termudah', $rs['easiest']], ['Daya pembeda jelek (D < 0,20)', $rs['revise']]] as [$lab, $list]): foreach ($list as $i => $q): ?>
<tr><td><?= $i === 0 ? e($lab) : '' ?></td><td class="c"><?= (int) $q['number'] ?></td><td><?= e(mb_strimwidth(trim(preg_replace('/\s+/', ' ', RichText::plain((string) $q['text']))), 0, 120, '...')) ?></td><td class="c"><?= $fmt($q['stats']['p'], 2) ?></td><td class="c"><?= $fmt($q['stats']['d'], 2) ?></td></tr>
<?php endforeach; endforeach; ?></tbody></table>

<h3 class="h6 mt-3">9. Peringkat Peserta</h3>
<table class="doc-table compact"><thead><tr><th>Rank</th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Benar</th><th>Salah</th><th>Kosong</th><th>Waktu (mnt)</th><th>Nilai</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rs['ranked'] as $i => $st): $ok = $st['score'] >= (float) $exam['kkm']; ?>
<tr><td class="c"><?= $i + 1 ?></td><td><?= e($st['name']) ?></td><td class="c"><?= e((string) $st['nis']) ?></td><td class="c"><?= e((string) $st['class']) ?></td><td class="c"><?= $st['correct'] ?></td><td class="c"><?= $st['wrong'] ?></td><td class="c"><?= $st['blank'] ?></td><td class="c"><?= $st['minutes'] === null ? '-' : $fmt($st['minutes'], 0) ?></td><td class="c"><strong><?= $fmt($st['score'], 2) ?></strong></td><td class="c <?= $ok ? 'bg-good' : 'bg-bad' ?>"><?= $ok ? 'Tuntas' : 'Remedial' ?></td></tr>
<?php endforeach; ?></tbody></table>

<?php if ($rs['remedial']): ?>
<h3 class="h6 mt-3">10. Rekomendasi Remedial</h3>
<table class="doc-table compact"><thead><tr><th>No</th><th>Nama</th><th>Kelas</th><th>Nilai</th><th>Materi / bagian terlemah</th></tr></thead><tbody>
<?php foreach ($rs['remedial'] as $i => $st): ?>
<tr><td class="c"><?= $i + 1 ?></td><td><?= e($st['name']) ?></td><td class="c"><?= e((string) $st['class']) ?></td><td class="c"><?= $fmt($st['score'], 2) ?></td><td><?= $st['weak'] ? e(implode('; ', array_map(fn ($m, $v) => $m . ' (' . number_format($v, 0) . '%)', array_keys($st['weak']), $st['weak']))) : '-' ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>

<div class="small mt-2" style="font-family:system-ui"><strong>Keterangan.</strong> Capaian = rata-rata tingkat kesukaran (p) soal pada kelompok tersebut, dalam persen. Kuat ≥ 75%, Cukup 50-74%, Perlu penguatan &lt; 50%. Nilai peserta memakai percobaan resmi. Materi terlemah dihitung dari kolom Materi (atau Bagian bila Materi kosong) pada bank soal.</div>
</div></div>
