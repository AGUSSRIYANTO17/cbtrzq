<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="page-title mb-0"><i class="bi bi-table text-primary"></i> Rekap Nilai</h1>
  <?php if ($manage): ?><a class="btn btn-outline-success" href="<?= url('elearning/' . $course['id'] . '/grades?format=csv') ?>"><i class="bi bi-file-earmark-spreadsheet"></i> Unduh CSV (Excel)</a><?php endif; ?>
</div>
<?php if (!$items): ?><div class="alert alert-info">Belum ada tugas atau kuis pada kelas belajar ini.</div><?php endif; ?>
<div class="card shadow-soft"><div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0 text-center">
  <thead class="table-light"><tr><?php if ($manage): ?><th class="text-start">Siswa</th><th>Kelas</th><?php endif; ?>
    <?php foreach ($items as $it): ?><th title="<?= e($it['title']) ?>" style="min-width:90px"><i class="bi bi-<?= $it['item_type'] === 'exam' ? 'ui-checks' : 'pencil-square' ?>"></i> <div class="small fw-normal"><?= e(mb_strimwidth($it['title'], 0, 22, '…')) ?></div></th><?php endforeach; ?>
    <th>Rata-rata</th><th>Hadir</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><?php if ($manage): ?><td class="text-start"><?= e($r['s']['full_name']) ?></td><td><?= e($r['s']['class_name']) ?></td><?php endif; ?>
    <?php foreach ($items as $it): $v = $r['cells'][(int) $it['id']] ?? null; ?><td><?= $v === null ? '<span class="text-secondary">-</span>' : number_format($v, 1, ',', '') ?></td><?php endforeach; ?>
    <td class="fw-semibold"><?= $r['avg'] === null ? '-' : number_format($r['avg'], 1, ',', '') ?></td>
    <td><?= $sess_total ? (int) $r['hadir'] . '/' . $sess_total : '-' ?></td></tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<div class="small text-secondary mt-2">Nilai dalam persen: tugas = nilai ÷ nilai maksimal; kuis CBT = persentase terbaik dari percobaan yang dikumpulkan. Tugas belum dinilai tampil “-”.</div>
