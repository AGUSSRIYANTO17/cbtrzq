<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="page-title mb-0">Impor Pengguna</h1>
  <a class="btn btn-outline-secondary" href="<?= url('admin/users') ?>"><i class="bi bi-arrow-left"></i> Daftar Pengguna</a>
</div>

<?php if ($result): $r = $result; ?>
<div class="card shadow-soft mb-4"><div class="card-body">
  <?php if ($r['dry']): ?><div class="alert alert-info"><strong>Simulasi:</strong> belum ada data yang disimpan. Bila hasil di bawah sudah benar, unggah file yang sama lagi tanpa mencentang &ldquo;Simulasi&rdquo;.</div><?php endif; ?>
  <?php if ($r['stopped_at']): ?><div class="alert alert-warning"><strong>Terhenti di baris <?= (int) $r['stopped_at'] ?></strong> karena batas waktu server. Unggah file yang sama sekali lagi dengan pilihan &ldquo;Lewati&rdquo;; baris yang sudah masuk otomatis dilewati dan sisanya diproses.</div><?php endif; ?>
  <div class="row g-2 text-center mb-3">
    <?php foreach ([['Baris diproses', $r['total'], 'dark'], [$r['dry'] ? 'Akan dibuat' : 'Dibuat', $r['created'], 'success'], [$r['dry'] ? 'Akan diperbarui' : 'Diperbarui', $r['updated'], 'primary'], ['Dilewati', $r['skipped'], 'secondary'], ['Gagal', count($r['failed']), 'danger']] as [$l, $v, $c]): ?>
    <div class="col-6 col-md"><div class="border rounded py-2"><div class="fs-4 fw-bold text-<?= $c ?>"><?= (int) $v ?></div><div class="small text-secondary"><?= e($l) ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <?php if ($r['classes_created']): ?><p class="small mb-2"><i class="bi bi-building"></i> Kelas <?= $r['dry'] ? 'yang akan dibuat' : 'baru dibuat' ?>: <strong><?= e(implode(', ', $r['classes_created'])) ?></strong></p><?php endif; ?>

  <?php if ($r['failed']): ?>
  <h2 class="h6 text-danger mt-3">Baris yang gagal (<?= count($r['failed']) ?>) — perbaiki di file lalu unggah ulang</h2>
  <div class="table-responsive" style="max-height:320px"><table class="table table-sm align-middle">
    <thead><tr><th style="width:80px">Baris</th><th>Nama</th><th>Alasan</th></tr></thead><tbody>
    <?php foreach ($r['failed'] as $f): ?><tr><td><?= (int) $f['line'] ?></td><td><?= e($f['name']) ?></td><td class="text-danger"><?= e($f['why']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>

  <?php if ($r['skipped_rows']): ?>
  <details class="mt-2"><summary class="small text-secondary">Dilewati karena sudah terdaftar (<?= (int) $r['skipped'] ?><?= $r['skipped'] > count($r['skipped_rows']) ? ', ditampilkan ' . count($r['skipped_rows']) . ' pertama' : '' ?>)</summary>
    <ul class="small mb-0"><?php foreach ($r['skipped_rows'] as $f): ?><li>Baris <?= (int) $f['line'] ?> — <?= e($f['name']) ?></li><?php endforeach; ?></ul></details>
  <?php endif; ?>

  <?php if (!$r['dry'] && $r['creds']): ?>
  <hr>
  <div class="alert alert-warning mb-2"><i class="bi bi-key-fill"></i> <strong>Password akun baru hanya tampil sekarang.</strong> Aplikasi menyimpan password dalam bentuk terenkripsi sehingga tidak bisa dilihat lagi. Unduh daftar atau cetak kartu sebelum meninggalkan halaman ini.</div>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-success" href="<?= url('admin/users/import/akun') ?>"><i class="bi bi-file-earmark-excel"></i> Unduh Daftar Akun (Excel)</a>
    <a class="btn btn-primary" href="<?= url('kartu?src=batch') ?>"><i class="bi bi-person-vcard"></i> Cetak Kartu Login</a>
  </div>
  <div class="table-responsive" style="max-height:340px"><table class="table table-sm">
    <thead><tr><th>#</th><th>Nama</th><th>Kelas</th><th>Username</th><th>Password</th></tr></thead><tbody>
    <?php foreach ($r['creds'] as $i => $c): ?><tr><td><?= $i + 1 ?></td><td><?= e($c['name']) ?></td><td><?= e($c['class']) ?></td><td><code><?= e($c['username']) ?></code></td><td><code><?= e($c['password']) ?></code></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-5"><div class="card shadow-soft h-100"><div class="card-body">
    <h2 class="h5">1. Unduh template</h2>
    <p class="text-secondary small">Isi sheet <strong>Pengguna</strong>. Sheet <em>Petunjuk</em> berisi aturan dan contoh, sheet <em>Daftar Kelas</em> berisi nama kelas yang sudah ada (<?= (int) $class_count ?> kelas aktif).</p>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <a class="btn btn-success" href="<?= url('admin/users/import/template?format=xlsx') ?>"><i class="bi bi-file-earmark-excel"></i> Template Excel (.xlsx)</a>
      <a class="btn btn-outline-secondary" href="<?= url('admin/users/import/template?format=csv') ?>"><i class="bi bi-filetype-csv"></i> Template CSV</a>
    </div>
    <table class="table table-sm small mb-0">
      <thead><tr><th>Kolom</th><th>Aturan</th></tr></thead><tbody>
      <tr><td><code>peran</code></td><td>siswa (default), guru, proktor, admin</td></tr>
      <tr><td><code>username</code></td><td>kosong = NIS (siswa); wajib untuk staf</td></tr>
      <tr><td><code>nama_lengkap</code></td><td>wajib</td></tr>
      <tr><td><code>nis</code> / <code>kelas</code></td><td>wajib untuk siswa</td></tr>
      <tr><td><code>nip</code>, <code>telepon</code>, <code>email</code></td><td>opsional</td></tr>
      <tr><td><code>jenis_kelamin</code></td><td>L atau P</td></tr>
      <tr><td><code>password</code></td><td>kosong = dibuat otomatis; diisi min. 8 karakter</td></tr>
      </tbody></table>
  </div></div></div>

  <div class="col-lg-7"><div class="card shadow-soft h-100"><div class="card-body">
    <h2 class="h5">2. Unggah file</h2>
    <form method="post" enctype="multipart/form-data" action="<?= url('admin/users/import') ?>">
      <?= Csrf::field() ?>
      <div class="mb-3"><label class="form-label">File template (.xlsx atau .csv, maks. 4 MB / 3000 baris)</label>
        <input class="form-control" type="file" name="file" accept=".xlsx,.csv" required></div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Jika username/NIS sudah terdaftar</label>
          <select class="form-select" name="mode">
            <option value="skip">Lewati (aman, tidak mengubah data lama)</option>
            <option value="update">Perbarui nama, kelas, gender, email</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Password bila kolom password kosong</label>
          <select class="form-select" name="pw_blank" id="pwBlank">
            <option value="random">Acak 8 karakter (unik per akun)</option>
            <option value="shared">Seragam untuk semua</option>
          </select></div>
        <div class="col-12 d-none" id="sharedBox"><label class="form-label">Password seragam (min. 8 karakter)</label>
          <input class="form-control" name="shared_password" autocomplete="off" placeholder="mis. Ujian2026"></div>
      </div>
      <div class="mt-3">
        <label class="form-check"><input class="form-check-input" type="checkbox" name="auto_class" value="1" checked> Buat kelas otomatis bila nama kelas di file belum ada</label>
        <label class="form-check"><input class="form-check-input" type="checkbox" name="must_change" value="1"> Wajib ganti password saat login pertama</label>
        <label class="form-check"><input class="form-check-input" type="checkbox" name="dry_run" value="1" checked> <strong>Simulasi</strong> (hanya cek isi file, belum menyimpan) — hilangkan centang untuk menyimpan sungguhan</label>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-upload"></i> Proses File</button>
    </form>
    <?php if ($has_credentials && !$result): ?>
    <hr><div class="small">Daftar akun dari impor/reset sebelumnya masih tersimpan di sesi Anda:
      <a href="<?= url('admin/users/import/akun') ?>">unduh Excel</a> • <a href="<?= url('kartu?src=batch') ?>">cetak kartu</a></div>
    <?php endif; ?>
  </div></div></div>
</div>
<script>
(() => {
  const sel = document.getElementById('pwBlank'), box = document.getElementById('sharedBox');
  const sync = () => box.classList.toggle('d-none', sel.value !== 'shared');
  sel.addEventListener('change', sync); sync();
})();
</script>
