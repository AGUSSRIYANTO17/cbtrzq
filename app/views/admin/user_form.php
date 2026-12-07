<?php $isEdit = $edit_user !== null; ?>
<h1 class="page-title mb-3"><?= $isEdit ? 'Ubah Pengguna' : 'Pengguna Baru' ?></h1>
<div class="card shadow-soft" style="max-width:640px"><div class="card-body">
<form method="post" action="<?= $isEdit ? url('admin/users/' . $edit_user['id'] . '/edit') : url('admin/users/new') ?>">
<?= Csrf::field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" value="<?= $isEdit ? e($edit_user['username']) : '' ?>" required></div>
  <div class="col-md-6"><label class="form-label">Nama Lengkap</label><input class="form-control" name="full_name" value="<?= $isEdit ? e($edit_user['full_name']) : '' ?>" required></div>
  <div class="col-md-6"><label class="form-label">Email (opsional)</label><input class="form-control" type="email" name="email" value="<?= $isEdit ? e((string) $edit_user['email']) : '' ?>"></div>
  <div class="col-md-6"><label class="form-label">Peran</label>
    <select class="form-select" name="role_name" id="roleSelect" <?= $isEdit ? 'disabled' : '' ?>>
      <?php foreach (['student'=>'Siswa','teacher'=>'Guru','proctor'=>'Pengawas/Proktor','administrator'=>'Administrator'] as $k=>$v): ?>
      <option value="<?= $k ?>" <?= ($isEdit ? $edit_user['role_name'] : 'student') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
    <?php if ($isEdit): ?><input type="hidden" name="role_name" value="<?= e($edit_user['role_name']) ?>"><div class="form-text">Peran tidak dapat diubah setelah akun dibuat.</div><?php endif; ?>
  </div>
  <div class="col-md-6"><label class="form-label"><?= $isEdit ? 'Password Baru (kosongkan bila tidak diganti)' : 'Password Awal' ?></label>
    <input class="form-control" type="password" name="password" <?= $isEdit ? '' : 'required minlength="8"' ?>>
  </div>

  <div class="col-12 student-fields <?= (!$isEdit || $edit_user['role_name'] === 'student') ? '' : 'd-none' ?>">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">NIS</label><input class="form-control" name="nis" value="<?= $isEdit ? e((string) $edit_user['nis']) : '' ?>"></div>
      <div class="col-md-6"><label class="form-label">Kelas</label>
        <select class="form-select" name="class_id"><option value="">-</option>
          <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= ($isEdit && $edit_user['class_id'] == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6"><label class="form-label">Jenis Kelamin</label>
        <select class="form-select" name="gender"><option value="">-</option>
          <?php foreach (['Laki-laki','Perempuan'] as $g): ?><option <?= ($isEdit && $edit_user['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="col-12 teacher-fields <?= ($isEdit && $edit_user['role_name'] === 'teacher') ? '' : 'd-none' ?>">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">NIP</label><input class="form-control" name="nip" value="<?= $isEdit ? e((string) ($edit_user['nip'] ?? '')) : '' ?>"></div>
      <div class="col-md-6"><label class="form-label">No. HP</label><input class="form-control" name="phone" value="<?= $isEdit ? e((string) ($edit_user['phone'] ?? '')) : '' ?>"></div>
    </div>
  </div>
</div>
<button class="btn btn-primary mt-3" type="submit">Simpan</button>
</form>
</div></div>
<?php if (!$isEdit): ?>
<script>
document.getElementById('roleSelect').addEventListener('change', function () {
  document.querySelector('.student-fields').classList.toggle('d-none', this.value !== 'student');
  document.querySelector('.teacher-fields').classList.toggle('d-none', this.value !== 'teacher');
});
</script>
<?php endif; ?>
