<h1 class="page-title">Ganti Password</h1>
<div class="card shadow-soft" style="max-width:480px">
  <div class="card-body">
    <form method="post" action="<?= url('ganti-password') ?>">
      <?= Csrf::field() ?>
      <div class="mb-3"><label class="form-label">Password Lama</label><input class="form-control" type="password" name="old_password" required></div>
      <div class="mb-3"><label class="form-label">Password Baru</label><input class="form-control" type="password" name="new_password" required minlength="8"></div>
      <div class="mb-3"><label class="form-label">Konfirmasi Password Baru</label><input class="form-control" type="password" name="confirm_password" required minlength="8"></div>
      <button class="btn btn-primary w-100" type="submit">Simpan</button>
    </form>
  </div>
</div>
