<h1 class="page-title mb-3">Ubah Kelas</h1>
<div class="card shadow-soft" style="max-width:480px"><div class="card-body">
<form method="post" action="<?= url('admin/classes/' . $class['id'] . '/edit') ?>">
  <?= Csrf::field() ?>
  <div class="mb-2"><label class="form-label">Nama Kelas</label><input class="form-control" name="name" value="<?= e($class['name']) ?>" required></div>
  <div class="mb-2"><label class="form-label">Jurusan</label><input class="form-control" name="major" value="<?= e((string) $class['major']) ?>"></div>
  <div class="mb-3"><label class="form-label">Tingkat</label><input class="form-control" name="grade_level" value="<?= e((string) $class['grade_level']) ?>"></div>
  <button class="btn btn-primary w-100">Simpan Perubahan</button>
</form>
</div></div>
