<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<h1 class="page-title mb-3"><i class="bi bi-calendar-check text-primary"></i> Presensi Pertemuan</h1>
<?php if ($manage): ?>
<form method="post" action="<?= url('elearning/' . $course['id'] . '/attendance') ?>" class="card shadow-soft mb-3"><div class="card-body row g-2 align-items-end">
  <?= Csrf::field() ?>
  <div class="col-md-6"><label class="form-label">Pertemuan</label><input class="form-control" name="title" required maxlength="200" placeholder="Pertemuan 1: Bilangan Bulat"></div>
  <div class="col-md-3"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="meeting_date" value="<?= e((new DateTime('now', new DateTimeZone((string) config_val('timezone', 'Asia/Jakarta'))))->format('Y-m-d')) ?>" required></div>
  <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Buat &amp; Isi Presensi</button></div>
</div></form>
<?php endif; ?>
<div class="card shadow-soft"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
  <thead class="table-light"><tr><th>Tanggal</th><th>Pertemuan</th><?php if ($manage): ?><th>H</th><th>S</th><th>I</th><th>A</th><th></th><?php else: ?><th>Status</th><th>Catatan</th><?php endif; ?></tr></thead>
  <tbody>
  <?php if (!$sessions): ?><tr><td colspan="7" class="text-secondary py-3">Belum ada pertemuan.</td></tr><?php endif; ?>
  <?php $label = ['H' => ['Hadir', 'success'], 'S' => ['Sakit', 'warning'], 'I' => ['Izin', 'info'], 'A' => ['Alpa', 'danger']]; ?>
  <?php foreach ($sessions as $s): ?>
  <tr><td><?= e(date('d-m-Y', strtotime($s['meeting_date']))) ?></td><td><?= e($s['title']) ?></td>
    <?php if ($manage): $r = $recap[(int) $s['id']] ?? []; ?>
      <?php foreach (['H', 'S', 'I', 'A'] as $k): ?><td><?= (int) ($r[$k] ?? 0) ?></td><?php endforeach; ?>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= url('elearning/attendance/' . $s['id']) ?>"><i class="bi bi-pencil-square"></i> Isi</a>
        <form class="d-inline" method="post" action="<?= url('elearning/attendance/' . $s['id'] . '/delete') ?>" onsubmit="return confirm('Hapus pertemuan ini?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
    <?php else: $m = $mine[(int) $s['id']] ?? null; ?>
      <td><?= $m ? '<span class="badge text-bg-' . $label[$m['status']][1] . '">' . $label[$m['status']][0] . '</span>' : '<span class="text-secondary">belum diisi</span>' ?></td><td class="small"><?= e((string) ($m['note'] ?? '')) ?></td>
    <?php endif; ?></tr>
  <?php endforeach; ?></tbody>
</table></div></div>
