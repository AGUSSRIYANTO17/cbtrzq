<h1 class="page-title mb-3">Mata Pelajaran</h1>
<div class="card shadow-soft mb-4"><div class="card-body">
  <div class="table-responsive d-none d-md-block"><table class="table align-middle">
    <thead><tr><th>Kode</th><th>Nama</th><th>Kelompok</th><th>KKM</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($subjects as $s): ?>
    <tr>
      <td><?= e($s['code']) ?></td><td><?= e($s['name']) ?></td><td><?= e($subject_groups[$s['kelompok']] ?? $s['kelompok']) ?></td>
      <td><?= e((string) $s['default_kkm']) ?></td>
      <td><span class="badge text-bg-<?= $s['active'] ? 'success' : 'secondary' ?>"><?= $s['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
      <td><div class="d-flex flex-wrap gap-1 justify-content-end"><?php include __DIR__ . '/_subject_actions.php'; ?></div></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="d-md-none">
    <?php foreach ($subjects as $s): ?>
    <div class="border rounded-3 p-3 mb-2">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div><div class="fw-semibold"><?= e($s['name']) ?></div><div class="small text-secondary"><?= e($s['code']) ?> • <?= e($subject_groups[$s['kelompok']] ?? $s['kelompok']) ?> • KKM <?= e((string) $s['default_kkm']) ?></div></div>
        <span class="badge text-bg-<?= $s['active'] ? 'success' : 'secondary' ?>"><?= $s['active'] ? 'Aktif' : 'Nonaktif' ?></span>
      </div>
      <div class="d-flex flex-wrap gap-1 justify-content-end mt-2"><?php include __DIR__ . '/_subject_actions.php'; ?></div>
    </div>
    <?php endforeach; ?>
    <?php if (!$subjects): ?><div class="text-secondary text-center py-3">Belum ada mata pelajaran.</div><?php endif; ?>
  </div>
</div></div>

<div class="card shadow-soft" id="tambahMapel"><div class="card-body">
  <h2 class="h5">Tambah Mapel</h2>
  <form method="post" action="<?= url('guru/subjects') ?>" class="row g-2">
    <?= Csrf::field() ?>
    <div class="col-md-3"><label class="form-label">Kode</label><input class="form-control" name="code" required></div>
    <div class="col-md-5"><label class="form-label">Nama</label><input class="form-control" name="name" required></div>
    <div class="col-md-4"><label class="form-label">Kelompok</label>
      <select class="form-select" name="kelompok"><?php foreach ($subject_groups as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">KKM Default</label><input class="form-control" type="number" step="0.01" name="default_kkm" value="75"></div>
    <div class="col-md-9"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="1"></textarea></div>
    <div class="col-12 text-end"><button class="btn btn-primary px-4">Simpan</button></div>
  </form>
</div></div>
<?php foreach ($subjects as $s): ?>
<div class="modal fade" id="delQ<?= (int) $s['id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post" action="<?= url('guru/subjects/' . $s['id'] . '/delete-questions') ?>">
  <?= Csrf::field() ?>
  <div class="modal-header"><h5 class="modal-title">Hapus semua soal — <?= e($s['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="form-check mb-2"><input class="form-check-input" type="radio" name="mode" value="unused" id="mu<?= (int) $s['id'] ?>" checked><label class="form-check-label" for="mu<?= (int) $s['id'] ?>"><strong>Hanya soal yang belum dipakai ujian</strong> (aman, disarankan)</label></div>
    <div class="form-check mb-3"><input class="form-check-input" type="radio" name="mode" value="all" id="ma<?= (int) $s['id'] ?>"><label class="form-check-label" for="ma<?= (int) $s['id'] ?>"><strong>Semua soal</strong> termasuk yang sudah dipakai — soal dicabut dari ujian dan jawaban peserta pada soal itu ikut terhapus permanen</label></div>
    <label class="form-label small">Ketik <strong>HAPUS</strong> untuk melanjutkan</label>
    <input class="form-control" name="confirm" autocomplete="off" required placeholder="HAPUS">
    <div class="form-text">Tindakan ini tidak bisa dibatalkan. Hanya soal milik Anda pada mapel ini yang dihapus.</div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus Soal</button></div>
</form></div></div>
<?php endforeach; ?>
