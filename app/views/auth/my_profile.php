<?php $user = Auth::user(); ?>
<h1 class="page-title">Profil Saya</h1>
<div class="card shadow-soft" style="max-width:480px">
  <div class="card-body">
    <p><strong><?= e($user['full_name']) ?></strong><br><span class="text-secondary"><?= e($user['username']) ?></span></p>
    <?php if ($user['photo_filename']): ?>
      <img src="<?= url('admin/participant-photo/' . $user['id']) ?>" class="rounded mb-3" style="max-width:160px">
    <?php endif; ?>
    <form method="post" action="<?= url('profil-saya') ?>" enctype="multipart/form-data">
      <?= Csrf::field() ?>
      <div class="mb-3"><label class="form-label">Foto Baru</label><input class="form-control" type="file" name="photo" accept="image/*"></div>
      <button class="btn btn-primary" type="submit">Unggah Foto</button>
    </form>
    <?php if ($user['photo_filename']): ?>
    <form method="post" action="<?= url('profil-saya') ?>" class="mt-2">
      <?= Csrf::field() ?><input type="hidden" name="remove_photo" value="1">
      <button class="btn btn-outline-danger btn-sm" type="submit">Hapus Foto</button>
    </form>
    <?php endif; ?>
  </div>
</div>
