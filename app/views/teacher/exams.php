<?php $isProctor = $is_proctor ?? false; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="page-title mb-0"><?= $isProctor ? 'Ujian untuk Diawasi' : 'Semua Ujian' ?></h1>
  <?php if (!$isProctor): ?><a class="btn btn-primary" href="<?= url('guru/exams/new') ?>"><i class="bi bi-plus-lg"></i> Ujian Baru</a><?php endif; ?>
</div>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Judul</th><th>Status</th><th>Mulai</th><th>Selesai</th><th>Token</th><th></th></tr></thead>
<tbody>
<?php foreach ($exams as $ex): $state = exam_schedule_state($ex); ?>
<tr>
  <td><?= e($ex['title']) ?><?php if ((int) ($ex['bank_count'] ?? 0) > 1): ?> <span class="badge text-bg-info" title="Soal berasal dari beberapa bank soal">Gabungan <?= (int) $ex['bank_count'] ?> bank</span><?php endif; ?></td>
  <td><span class="badge text-bg-<?= $state === 'open' ? 'success' : ($state === 'upcoming' ? 'warning' : 'secondary') ?>"><?= e(schedule_state_label($state)) ?></span></td>
  <td><?= e(local_dt($ex['start_at'])) ?></td>
  <td><?= e(local_dt($ex['end_at'])) ?></td>
  <td><code><?= e(current_exam_token($ex)) ?></code></td>
  <td class="d-flex flex-wrap gap-1">
    <?php if (!$isProctor): ?>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('guru/exams/' . $ex['id'] . '/edit') ?>">Ubah</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $ex['id'] . '/questions') ?>">Soal</a>
    <?php endif; ?>
    <a class="btn btn-sm btn-outline-info" href="<?= url('guru/exams/' . $ex['id'] . '/monitor') ?>">Monitor</a>
    <a class="btn btn-sm btn-outline-success" href="<?= url('guru/exams/' . $ex['id'] . '/participants') ?>"><i class="bi bi-people"></i> Peserta</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $ex['id'] . '/daftar-hadir') ?>"><i class="bi bi-card-checklist"></i> Hadir</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $ex['id'] . '/berita-acara') ?>"><i class="bi bi-file-earmark-text"></i> BA</a>
    <?php if (!$isProctor): ?>
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $ex['id'] . '/preview') ?>"><i class="bi bi-eye"></i> Preview</a>
    <div class="btn-group"><button class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown">Dokumen</button>
      <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="<?= url('guru/exams/' . $ex['id'] . '/kisi-kisi') ?>">Kisi-kisi Soal</a></li>
        <li><a class="dropdown-item" href="<?= url('guru/exams/' . $ex['id'] . '/daftar-hadir') ?>">Daftar Hadir</a></li>
        <li><a class="dropdown-item" href="<?= url('guru/exams/' . $ex['id'] . '/berita-acara') ?>">Berita Acara</a></li>
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $ex['id'] . '/analisis') ?>">Analisis Butir Soal</a></li>
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $ex['id'] . '/analisis-hasil') ?>">Analisis Hasil</a></li>
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $ex['id']) ?>">Laporan Nilai</a></li>
      </ul></div>
    <?php if ($ex['camera_enabled']): ?><a class="btn btn-sm btn-outline-dark" href="<?= url('guru/exams/' . $ex['id'] . '/camera-wall') ?>"><i class="bi bi-camera-video-fill"></i> Kamera</a><?php endif; ?>
    <a class="btn btn-sm btn-outline-dark" href="<?= url('laporan/exam/' . $ex['id']) ?>">Laporan</a>
    <?php if ($state !== 'open'): ?>
    <form method="post" action="<?= url('guru/exams/' . $ex['id'] . '/open-now') ?>" onsubmit="return confirm('Buka ujian ini sekarang selama durasi yang diset?')"><?= Csrf::field() ?><button class="btn btn-sm btn-success">Buka Sekarang</button></form>
    <?php endif; ?>
    <form method="post" action="<?= url('guru/exams/' . $ex['id'] . '/delete') ?>" onsubmit="return confirm('Hapus/nonaktifkan ujian ini?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
