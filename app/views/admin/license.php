<?php
$stateLabel = ['licensed' => ['Aktif', 'success'], 'grace' => ['Masa tenggang', 'warning'], 'expired' => ['Kedaluwarsa', 'danger'],
  'invalid' => ['Tidak valid', 'danger'], 'trial' => ['Percobaan', 'info'], 'trial_expired' => ['Percobaan berakhir', 'danger']];
[$lbl, $clr] = $stateLabel[$st['state']] ?? [$st['state'], 'secondary'];
$max = (int) $st['max_students'];
?>
<h1 class="page-title mb-3">Lisensi</h1>
<div class="row g-3" style="max-width:980px">
  <div class="col-lg-6"><div class="card shadow-soft h-100"><div class="card-body">
    <div class="d-flex justify-content-between mb-2"><h2 class="h5 mb-0">Status</h2><span class="badge text-bg-<?= $clr ?>"><?= e($lbl) ?></span></div>
    <?php if ($st['message']): ?><div class="alert alert-<?= $st['allowed'] ? 'warning' : 'danger' ?> py-2 small"><?= e($st['message']) ?></div><?php endif; ?>
    <table class="table table-sm mb-0">
      <tr><th style="width:42%">ID Instalasi</th><td><code id="instId"><?= e($st['install_id']) ?></code>
        <button type="button" class="btn btn-sm btn-link p-0 ms-1" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('instId').textContent)">salin</button></td></tr>
      <tr><th>Pemegang lisensi</th><td><?= e((string) ($st['licensee'] ?? '-')) ?: '-' ?></td></tr>
      <tr><th>Edisi</th><td><?= e((string) ($st['edition_label'] ?? '-')) ?></td></tr>
      <tr><th>Berlaku sampai</th><td><?= $st['expires'] ? e($st['expires']) : ($st['state'] === 'licensed' ? 'Permanen' : '-') ?></td></tr>
      <tr><th>Siswa aktif</th><td><?= (int) $students ?> / <?= $max > 0 ? $max : 'tanpa batas' ?></td></tr>
      <tr><th>Fitur</th><td><?php foreach (License::FEATURE_LABELS as $f => $fl): ?>
        <div><i class="bi bi-<?= in_array($f, $st['features'], true) ? 'check-circle-fill text-success' : 'x-circle text-secondary' ?>"></i> <?= e($fl) ?></div><?php endforeach; ?></td></tr>
      <?php if (!empty($st['license_id'])): ?><tr><th>No. lisensi</th><td><?= e($st['license_id']) ?></td></tr><?php endif; ?>
    </table>
  </div></div></div>
  <div class="col-lg-6"><div class="card shadow-soft h-100"><div class="card-body">
    <h2 class="h5">Aktivasi</h2>
    <p class="small text-secondary">Kirim <strong>ID Instalasi</strong> di samping kepada penyedia aplikasi untuk mendapatkan kunci lisensi, lalu tempel di sini.</p>
    <form method="post" action="<?= url('admin/license/activate') ?>"><?= Csrf::field() ?>
      <textarea class="form-control font-monospace small" name="license_key" rows="6" placeholder="RZQ1...." required></textarea>
      <button class="btn btn-primary mt-2" type="submit">Aktifkan Lisensi</button>
    </form>
    <?php if (in_array($st['state'], ['licensed', 'grace', 'expired', 'invalid'], true)): ?>
    <form method="post" action="<?= url('admin/license/remove') ?>" class="mt-3" onsubmit="return confirm('Hapus kunci lisensi dari instalasi ini?')"><?= Csrf::field() ?>
      <button class="btn btn-sm btn-outline-danger" type="submit">Hapus kunci lisensi</button>
    </form><?php endif; ?>
  </div></div></div>
</div>
