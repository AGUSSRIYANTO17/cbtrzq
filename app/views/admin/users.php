<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="page-title mb-0">Pengguna</h1>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-success" href="<?= url('admin/users/import') ?>"><i class="bi bi-file-earmark-excel"></i> Impor Pengguna</a>
    <a class="btn btn-outline-secondary" href="<?= url('kartu') ?>"><i class="bi bi-person-vcard"></i> Kartu Peserta</a>
    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#bulkDel"><i class="bi bi-trash3"></i> Hapus Siswa Massal</button>
    <a class="btn btn-primary" href="<?= url('admin/users/new') ?>"><i class="bi bi-person-plus"></i> Tambah Pengguna</a>
  </div>
</div>
<div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
  <?php foreach (['' => 'Semua', 'administrator' => 'Admin', 'teacher' => 'Guru', 'proctor' => 'Proktor', 'student' => 'Siswa'] as $k => $v): ?>
    <a class="btn btn-sm btn-<?= $active_role === $k ? 'primary' : 'outline-primary' ?>" href="<?= url('admin/users' . ($k ? '?role=' . $k : '')) ?>"><?= $v ?></a>
  <?php endforeach; ?>
  <form method="get" class="ms-md-auto d-flex gap-2"><?php if ($active_role): ?><input type="hidden" name="role" value="<?= e($active_role) ?>"><?php endif; ?>
    <select class="form-select form-select-sm" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_id === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></form>
</div>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Detail</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php
$roleLabel = ['administrator' => 'Administrator', 'teacher' => 'Guru', 'proctor' => 'Proktor', 'student' => 'Siswa'];
$cnt = [];
foreach ($users as $u0) { $k0 = $u0['role_name'] === 'student' ? 'Siswa — Kelas ' . ($u0['class_name'] ?: 'tanpa kelas') : ($roleLabel[$u0['role_name']] ?? ucfirst($u0['role_name'])); $cnt[$k0] = ($cnt[$k0] ?? 0) + 1; }
$prevGroup = null;
foreach ($users as $u):
  $group = $u['role_name'] === 'student' ? 'Siswa — Kelas ' . ($u['class_name'] ?: 'tanpa kelas') : ($roleLabel[$u['role_name']] ?? ucfirst($u['role_name']));
  if ($group !== $prevGroup): $prevGroup = $group; ?>
<tr class="table-primary"><td colspan="6" class="fw-semibold"><i class="bi bi-people"></i> <?= e($group) ?> <span class="fw-normal small">(<?= (int) $cnt[$group] ?> pengguna)</span></td></tr>
<?php endif; ?>
<tr>
  <td><?= e($u['full_name']) ?></td><td><?= e($u['username']) ?></td><td><?= e(ucfirst($u['role_name'])) ?></td>
  <td><?= $u['role_name'] === 'student' ? e($u['nis'] . ' • ' . ($u['class_name'] ?? '-')) : '' ?></td>
  <td><span class="badge text-bg-<?= $u['active'] ? 'success' : 'secondary' ?>"><?= $u['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
  <td class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/users/' . $u['id'] . '/edit') ?>">Ubah</a>
    <form method="post" action="<?= url('admin/users/' . $u['id'] . '/toggle') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-secondary"><?= $u['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
    <form method="post" action="<?= url('admin/users/' . $u['id'] . '/delete') ?>" onsubmit="return confirm('Hapus pengguna ini?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>

<div class="modal fade" id="bulkDel" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post" action="<?= url('admin/users/delete-students') ?>">
  <?= Csrf::field() ?>
  <div class="modal-header"><h5 class="modal-title">Hapus siswa massal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <label class="form-label">Yang dihapus</label>
    <select class="form-select mb-3" name="class_id">
      <option value="0">SEMUA siswa di semua kelas</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_id === (int) $c['id'] ? 'selected' : '' ?>>Semua siswa kelas <?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <div class="alert alert-warning small">Ikut terhapus permanen: akun siswa, hasil &amp; jawaban ujian, foto &amp; rekaman kamera, serta log login. Tidak bisa dibatalkan. Akun guru/admin tidak terpengaruh.</div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="force" value="1" id="bdForce"><label class="form-check-label small" for="bdForce">Tetap hapus walau ada siswa yang sedang mengerjakan ujian</label></div>
    <label class="form-label small">Ketik <strong>HAPUS</strong> untuk melanjutkan</label>
    <input class="form-control" name="confirm" autocomplete="off" required placeholder="HAPUS">
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus Siswa</button></div>
</form></div></div>
