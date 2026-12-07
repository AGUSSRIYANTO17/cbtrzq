<h1 class="page-title mb-3">Laporan</h1>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Ujian</th><th>Mapel</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($exams as $ex): ?>
<tr><td><?= e($ex['title']) ?></td><td><?= e($ex['subject_name']) ?></td><td><?= e(schedule_state_label(exam_schedule_state($ex))) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= url('laporan/exam/' . $ex['id']) ?>">Lihat Laporan</a>
  <a class="btn btn-sm btn-success" href="<?= url('laporan/exam/' . $ex['id'] . '/export?what=nilai') ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
