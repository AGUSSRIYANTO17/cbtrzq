<?php
$base = 'guru/exams/' . $exam['id'] . '/daftar-hadir';
$extra = '<form class="d-flex gap-2 align-items-center" method="get"><select class="form-select form-select-sm" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas (halaman terpisah)</option>';
foreach ($class_options as $cid => $cn) $extra .= '<option value="' . (int) $cid . '"' . ($class_filter === (int) $cid ? ' selected' : '') . '>' . e($cn) . '</option>';
$extra .= '</select>' . ($auto ? '' : '<input type="hidden" name="auto" value="0">') . '<label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="auto" value="1" ' . ($auto ? 'checked' : '') . ' onchange="if(!this.checked){this.form.insertAdjacentHTML(\'beforeend\',\'<input type=hidden name=auto value=0>\')}this.form.submit()"> Isi kehadiran otomatis dari sistem</label></form>';
$actions = '<a class="btn btn-sm btn-success" href="' . e(url($base . '?format=xlsx&auto=' . ($auto ? 1 : 0) . '&class_id=' . $class_filter)) . '"><i class="bi bi-file-earmark-excel"></i> Excel</a>';
include __DIR__ . '/_doc_toolbar.php'; ?>
<div class="doc-scroll">
<?php if (!$groups): ?><div class="sheet"><p class="text-center text-secondary">Belum ada peserta terdaftar pada ujian ini (pastikan kelas sudah dipilih pada pengaturan ujian).</p></div><?php endif; ?>
<?php foreach ($groups as $gi => $g): $r = $g['report']; $perPage = 30; $chunks = array_chunk($g['students'], $perPage); $no = 0; ?>
<?php foreach ($chunks as $ci => $chunk): ?>
<div class="sheet <?= ($gi < count($groups) - 1 || $ci < count($chunks) - 1) ? 'page-break' : '' ?>">
<?= kop_html($settings) ?>
<div class="doc-title">Daftar Hadir Peserta Ujian</div>
<div class="doc-subtitle"><?= e($exam['category']) ?> <?= e($exam['semester']) ?></div>
<?php $rows = [['Mata Pelajaran', $subject['name']], ['Nama Ujian', $exam['title']], ['Kelas', $g['class_name']], ['Hari / Tanggal', indo_date($r['exam_date'] ?? null)],
  ['Waktu', trim(($r['time_start'] ?? '') . (($r['time_end'] ?? '') ? ' - ' . $r['time_end'] : '')) ?: ''], ['Ruang', $r['room'] ?? '']]; include __DIR__ . '/_docinfo.php'; ?>
<table class="doc-table">
<thead><tr><th style="width:5%">No</th><th style="width:15%">NIS</th><th>Nama Peserta</th><th style="width:5%">L/P</th><th style="width:14%">Kehadiran</th><th style="width:26%" colspan="2">Tanda Tangan</th></tr></thead><tbody>
<?php foreach ($chunk as $st): $no++; $abs = $ci * $perPage + $no; ?>
<tr style="height:26px"><td class="c"><?= $abs ?></td><td class="c"><?= e($st['nis']) ?></td><td><?= e($st['name']) ?></td><td class="c"><?= e($st['gender'] ? strtoupper(substr($st['gender'], 0, 1)) : '') ?></td>
<td class="c"><?= $auto ? ($st['attended'] ? 'Hadir' : 'Tidak hadir') : '' ?></td>
<?php if ($abs % 2 === 1): ?><td style="width:13%"><?= $abs ?>.</td><td style="width:13%"></td><?php else: ?><td style="width:13%"></td><td style="width:13%"><?= $abs ?>.</td><?php endif; ?></tr>
<?php endforeach; ?></tbody></table>
<?php if ($ci === count($chunks) - 1):
  $hadir = count(array_filter($g['students'], fn ($s) => $s['attended'])); ?>
<div style="font-size:11pt">Jumlah peserta: <?= count($g['students']) ?><?= $auto ? ' &nbsp;|&nbsp; Hadir: ' . $hadir . ' &nbsp;|&nbsp; Tidak hadir: ' . (count($g['students']) - $hadir) : '' ?></div>
<div class="sign-row"><div class="sign-box"></div><div class="sign-box"><?= e((string) ($settings['school_city'] ?? '')) ?>, <?= e(indo_date($r['exam_date'] ?? null, false)) ?><br>Pengawas Ruang<div class="sign-space"></div><div class="sign-name"><?= e($r['proctor1_name'] ?? '') ?: '..............................' ?></div><?php if (!empty($r['proctor1_nip'])): ?>NIP. <?= e($r['proctor1_nip']) ?><?php endif; ?></div></div>
<?php endif; ?>
</div>
<?php endforeach; endforeach; ?>
</div>
<div class="no-print text-center small text-secondary pb-4" style="font-family:system-ui">Tanggal, waktu, ruang, dan pengawas diambil dari isian <a href="<?= url('guru/exams/' . $exam['id'] . '/berita-acara') ?>">Berita Acara</a>.</div>
