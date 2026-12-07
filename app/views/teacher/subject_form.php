<h1 class="page-title mb-3">Ubah Mata Pelajaran</h1>
<div class="card shadow-soft" style="max-width:520px"><div class="card-body">
<form method="post" action="<?= url('guru/subjects/' . $subject['id'] . '/edit') ?>">
  <?= Csrf::field() ?>
  <div class="mb-2"><label class="form-label">Kode</label><input class="form-control" name="code" value="<?= e($subject['code']) ?>" required></div>
  <div class="mb-2"><label class="form-label">Nama</label><input class="form-control" name="name" value="<?= e($subject['name']) ?>" required></div>
  <div class="mb-2"><label class="form-label">Kelompok</label>
    <select class="form-select" name="kelompok"><?php foreach ($subject_groups as $k => $v): ?><option value="<?= e($k) ?>" <?= $subject['kelompok'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  </div>
  <div class="mb-2"><label class="form-label">KKM Default</label><input class="form-control" type="number" step="0.01" name="default_kkm" value="<?= e((string) $subject['default_kkm']) ?>"></div>
  <div class="mb-3"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="2"><?= e($subject['description']) ?></textarea></div>
  <button class="btn btn-primary w-100">Simpan Perubahan</button>
</form>
</div></div>
