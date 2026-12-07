<?php $isToefl = ($exam['score_model'] ?? 'standard') === 'toefl_itp'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h1 class="page-title mb-0">Laporan — <?= e($exam['title']) ?></h1>
  <div class="d-flex flex-wrap gap-2">
    <div class="btn-group">
      <a class="btn btn-success" href="<?= url('laporan/exam/' . $exam['id'] . '/export?what=nilai') ?>"><i class="bi bi-file-earmark-excel"></i> Ekspor Nilai (Excel)</a>
      <button type="button" class="btn btn-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false"><span class="visually-hidden">Pilihan ekspor</span></button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $exam['id'] . '/export?what=nilai') ?>">Rekap nilai + semua percobaan</a></li>
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $exam['id'] . '/export?what=lokasi') ?>">Riwayat lokasi GPS peserta</a></li>
        <li><a class="dropdown-item" href="<?= url('laporan/exam/' . $exam['id'] . '/export?what=semua') ?>">Laporan lengkap (nilai, peserta, GPS, analisis, kisi-kisi)</a></li>
        <?php if (!empty($classes)): ?><li><hr class="dropdown-divider"></li>
        <li><h6 class="dropdown-header">Nilai per kelas</h6></li>
        <?php foreach ($classes as $cid => $cname): ?><li><a class="dropdown-item" href="<?= url('laporan/exam/' . $exam['id'] . '/export?what=nilai&class_id=' . (int) $cid) ?>"><?= e($cname) ?></a></li><?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>
    <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
  </div>
</div>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>#</th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Percobaan Dipakai</th><th>Nilai Resmi</th><?php if ($isToefl): ?><th>Skor TOEFL (L / S / R / Total)</th><?php endif; ?><th>Status</th><th class="no-print"></th></tr></thead>
<tbody>
<?php $i = 1; foreach ($by_student as $sid => $entry): $off = $entry['official']; ?>
<tr>
  <td><?= $i++ ?></td><td><?= e($entry['name']) ?></td><td><?= e((string) $entry['nis']) ?></td><td><?= e((string) $entry['class']) ?></td>
  <td><?= $off ? (int) $off['attempt_number'] : '-' ?></td>
  <td><?= $off ? e((string) $off['percentage']) : '-' ?></td>
  <?php if ($isToefl): $tf = $off ? Toefl::summarize((int) $off['id']) : null; ?><td><?php if ($tf): echo e(implode(' / ', array_map(fn ($x) => (string) $x['scaled'], array_values($tf['sections'])))); echo $tf['total'] !== null ? ' / <strong>' . (int) $tf['total'] . '</strong>' : ''; else: echo '-'; endif; ?></td><?php endif; ?>
  <td><?= $off ? ($off['percentage'] >= $exam['kkm'] ? '<span class="badge text-bg-success">Lulus</span>' : '<span class="badge text-bg-danger">Belum Lulus</span>') : '<span class="badge text-bg-secondary">Belum ujian</span>' ?></td>
  <td class="no-print"><?php if ($off): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('laporan/session/' . $off['id']) ?>">Detail</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
<style>@media print { .no-print, .app-sidebar, .app-mobile-header { display:none !important; } .app-content-shell { margin-left:0 !important; } }</style>
