<h1 class="page-title mb-3">Dashboard Guru</h1>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="card shadow-soft"><div class="card-body"><div class="text-secondary small">Ujian</div><div class="fs-3 fw-bold"><?= $stats['exams'] ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="card shadow-soft"><div class="card-body"><div class="text-secondary small">Soal</div><div class="fs-3 fw-bold"><?= $stats['questions'] ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="card shadow-soft"><div class="card-body"><div class="text-secondary small">Peserta Ikut Ujian</div><div class="fs-3 fw-bold"><?= $stats['participants'] ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="card shadow-soft"><div class="card-body"><div class="text-secondary small">Rata-rata Nilai</div><div class="fs-3 fw-bold"><?= $stats['average'] ?></div></div></div></div>
</div>
<div class="d-flex gap-2 mb-3">
  <a class="btn btn-primary" href="<?= url('guru/exams/new') ?>"><i class="bi bi-plus-lg"></i> Buat Ujian</a>
  <a class="btn btn-outline-primary" href="<?= url('guru/questions/new') ?>"><i class="bi bi-plus-lg"></i> Tambah Soal</a>
</div>
<div class="card shadow-soft"><div class="card-body">
  <h2 class="h5">Ujian Terbaru</h2>
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Judul</th><th>Status</th><th>Mulai</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($recent_exams as $e): ?>
      <tr><td><?= e($e['title']) ?></td><td><?= e(schedule_state_label(exam_schedule_state($e))) ?></td><td><?= e(local_dt($e['start_at'])) ?></td>
      <td><a class="btn btn-sm btn-outline-primary" href="<?= url('guru/exams/' . $e['id'] . '/monitor') ?>">Monitor</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
