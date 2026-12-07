<h1 class="page-title mb-3">Tahun Pelajaran</h1>
<div class="row g-4">
<div class="col-lg-4"><div class="card shadow-soft"><div class="card-body">
  <h2 class="h5">Tambah</h2>
  <form method="post" action="<?= url('admin/academic-years') ?>">
    <?= Csrf::field() ?>
    <div class="mb-2"><label class="form-label">Nama (mis. 2026/2027)</label><input class="form-control" name="name" required></div>
    <div class="mb-3"><label class="form-label">Semester</label><select class="form-select" name="semester"><option>Ganjil</option><option>Genap</option></select></div>
    <button class="btn btn-primary w-100">Simpan</button>
  </form>
</div></div></div>
<div class="col-lg-8"><div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Nama</th><th>Semester</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($years as $y): ?>
<tr>
  <td><?= e($y['name']) ?></td><td><?= e($y['semester']) ?></td>
  <td><?php if ($y['active']): ?><span class="badge text-bg-success">Aktif</span><?php endif; ?></td>
  <td><?php if (!$y['active']): ?><form method="post" action="<?= url('admin/academic-years/' . $y['id'] . '/activate') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-primary">Jadikan Aktif</button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div></div>
</div>
