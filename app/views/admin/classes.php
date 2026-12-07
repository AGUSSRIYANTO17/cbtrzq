<h1 class="page-title mb-3">Kelas</h1>
<div class="row g-4">
<div class="col-lg-4"><div class="card shadow-soft"><div class="card-body">
  <h2 class="h5">Tambah Kelas</h2>
  <form method="post" action="<?= url('admin/classes') ?>">
    <?= Csrf::field() ?>
    <div class="mb-2"><label class="form-label">Nama Kelas</label><input class="form-control" name="name" required></div>
    <div class="mb-2"><label class="form-label">Jurusan</label><input class="form-control" name="major"></div>
    <div class="mb-3"><label class="form-label">Tingkat</label><input class="form-control" name="grade_level" placeholder="X / XI / XII"></div>
    <button class="btn btn-primary w-100">Simpan</button>
  </form>
</div></div></div>
<div class="col-lg-8"><div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Nama</th><th>Jurusan</th><th>Tingkat</th><th>Siswa</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($classes as $c): ?>
<tr>
  <td><?= e($c['name']) ?></td><td><?= e((string) $c['major']) ?></td><td><?= e((string) $c['grade_level']) ?></td><td><?= (int) $c['student_count'] ?></td>
  <td><span class="badge text-bg-<?= $c['active'] ? 'success' : 'secondary' ?>"><?= $c['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
  <td class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/classes/' . $c['id'] . '/edit') ?>">Ubah</a>
    <form method="post" action="<?= url('admin/classes/' . $c['id'] . '/toggle') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-secondary"><?= $c['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
    <form method="post" action="<?= url('admin/classes/' . $c['id'] . '/delete') ?>" onsubmit="return confirm('Hapus kelas ini?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div></div>
</div>
