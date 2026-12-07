<?php /** @var array $exam */ $cur = $cur ?? ''; $isProctor = (Auth::user()['role_name'] ?? '') === 'proctor'; ?>
<div class="btn-group btn-group-sm flex-wrap mb-3 no-print" role="group">
  <?php
  $items = [
    ['participants', 'Peserta & Aktivitas', 'guru/exams/' . $exam['id'] . '/participants', 'bi-people'],
    ['monitor', 'Monitor', 'guru/exams/' . $exam['id'] . '/monitor', 'bi-activity'],
    ['daftar-hadir', 'Daftar Hadir', 'guru/exams/' . $exam['id'] . '/daftar-hadir', 'bi-card-checklist'],
    ['berita-acara', 'Berita Acara', 'guru/exams/' . $exam['id'] . '/berita-acara', 'bi-file-earmark-text'],
    ['bermasalah', 'Siswa Bermasalah', 'guru/exams/' . $exam['id'] . '/bermasalah', 'bi-tools'],
    ['belum-ujian', 'Belum Ujian', 'belum-ujian?exam_id=' . $exam['id'], 'bi-person-x'],
    ['kartu', 'Kartu Peserta', 'kartu?exam_id=' . $exam['id'], 'bi-person-vcard'],
  ];
  if (!$isProctor) {
    $items[] = ['kisi-kisi', 'Kisi-kisi', 'guru/exams/' . $exam['id'] . '/kisi-kisi', 'bi-grid-3x3'];
    $items[] = ['preview', 'Preview Soal', 'guru/exams/' . $exam['id'] . '/preview', 'bi-eye'];
    $items[] = ['koreksi', 'Koreksi', 'guru/exams/' . $exam['id'] . '/koreksi', 'bi-pencil-square'];
    $items[] = ['analisis', 'Analisis Soal', 'laporan/exam/' . $exam['id'] . '/analisis', 'bi-graph-up'];
    $items[] = ['analisis-hasil', 'Analisis Hasil', 'laporan/exam/' . $exam['id'] . '/analisis-hasil', 'bi-bar-chart-steps'];
    $items[] = ['laporan', 'Laporan Nilai', 'laporan/exam/' . $exam['id'], 'bi-bar-chart'];
  }
  foreach ($items as [$k, $label, $path, $icon]): ?>
    <a class="btn btn-outline-secondary<?= $cur === $k ? ' active' : '' ?>" href="<?= url($path) ?>"><i class="bi <?= $icon ?>"></i> <?= e($label) ?></a>
  <?php endforeach; ?>
</div>
