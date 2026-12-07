<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<h1 class="page-title mb-3">Progres Belajar Siswa</h1>
<?php if (!$items): ?><div class="alert alert-info">Belum ada materi yang ditampilkan ke siswa.</div><?php endif; ?>
<div class="card shadow-soft"><div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0 text-center">
  <thead class="table-light"><tr><th class="text-start">Siswa</th><th>Kelas</th>
    <?php foreach ($items as $n => $it): ?><th title="<?= e($it['title']) ?>"><i class="bi <?= $types[$it['item_type']][1] ?>"></i><div class="small fw-normal"><?= $n + 1 ?></div></th><?php endforeach; ?>
    <th>Progres</th></tr></thead>
  <tbody>
  <?php if (!$students): ?><tr><td colspan="<?= count($items) + 3 ?>" class="text-secondary py-3">Tidak ada siswa aktif di kelas peserta.</td></tr><?php endif; ?>
  <?php foreach ($students as $s): $m = $matrix[$s['id']] ?? []; $d = count(array_filter($m)); $pct = $items ? (int) round($d * 100 / count($items)) : 0; ?>
  <tr><td class="text-start"><?= e($s['full_name']) ?></td><td><?= e($s['class_name']) ?></td>
    <?php foreach ($items as $it): ?><td><?= !empty($m[(int) $it['id']]) ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash text-secondary"></i>' ?></td><?php endforeach; ?>
    <td style="min-width:120px"><div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div><span class="small"><?= $d ?>/<?= count($items) ?> (<?= $pct ?>%)</span></td></tr>
  <?php endforeach; ?></tbody>
  <?php if ($students && $items): ?><tfoot class="table-light"><tr><th class="text-start" colspan="2">Selesai</th>
    <?php foreach ($items as $it): ?><th><?= (int) ($item_done[(int) $it['id']] ?? 0) ?></th><?php endforeach; ?><th><?= count($students) ?> siswa</th></tr></tfoot><?php endif; ?>
</table></div></div>
<div class="small text-secondary mt-2">Materi: <?php foreach ($items as $n => $it): ?><span class="me-2"><?= $n + 1 ?>. <?= e($it['title']) ?></span><?php endforeach; ?></div>
