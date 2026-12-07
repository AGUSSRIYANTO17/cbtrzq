<h1 class="page-title mb-3">Pengaturan Sekolah</h1>
<div class="card shadow-soft" style="max-width:920px"><div class="card-body">
<form method="post" action="<?= url('admin/settings') ?>" enctype="multipart/form-data">
<?= Csrf::field() ?>
<div class="row g-3">
  <div class="col-md-8"><label class="form-label">Nama Sekolah</label><input class="form-control" name="school_name" value="<?= e($settings['school_name'] ?? '') ?>" required></div>
  <div class="col-md-4"><label class="form-label">NPSN</label><input class="form-control" name="npsn" value="<?= e((string) ($settings['npsn'] ?? '')) ?>"></div>
  <div class="col-12"><label class="form-label">Alamat</label><textarea class="form-control" name="school_address" rows="2"><?= e((string) ($settings['school_address'] ?? '')) ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Kota/Kabupaten</label><input class="form-control" name="school_city" value="<?= e((string) ($settings['school_city'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Telepon</label><input class="form-control" name="school_phone" value="<?= e((string) ($settings['school_phone'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="school_email" value="<?= e((string) ($settings['school_email'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Website</label><input class="form-control" name="school_website" value="<?= e((string) ($settings['school_website'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Nama Kepala Sekolah</label><input class="form-control" name="principal_name" value="<?= e((string) ($settings['principal_name'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">NIP Kepala Sekolah</label><input class="form-control" name="principal_nip" value="<?= e((string) ($settings['principal_nip'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Nama Ketua Komite</label><input class="form-control" name="committee_chair_name" value="<?= e((string) ($settings['committee_chair_name'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">NIP Ketua Komite</label><input class="form-control" name="committee_chair_nip" value="<?= e((string) ($settings['committee_chair_nip'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Semester Aktif</label><select class="form-select" name="active_semester"><option <?= ($settings['active_semester'] ?? '') === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option><option <?= ($settings['active_semester'] ?? '') === 'Genap' ? 'selected' : '' ?>>Genap</option></select></div>
  <div class="col-md-6"><label class="form-label">Logo Sekolah (kiri kop)</label><input class="form-control" type="file" name="logo" accept="image/*">
    <?php if (!empty($settings['logo_filename'])): ?><img class="mt-2" style="max-height:80px" src="<?= url('admin/school-logo') ?>">
      <label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_logo" value="1"> Hapus logo</label><?php endif; ?>
  </div>

  <div class="col-12"><hr class="my-2"><h2 class="h5 mb-1">Logo Aplikasi (RZQ EXAM)</h2>
    <p class="text-secondary small mb-2">Tampil di menu samping, header ponsel, dan halaman login. Berbeda dengan logo sekolah untuk kop surat di atas.</p>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <img src="<?= app_logo_url() ?>" alt="Logo aplikasi saat ini" style="max-height:72px;max-width:160px;background:#f1f3f5;border-radius:.5rem;padding:.4rem">
      <div><input class="form-control" type="file" name="app_logo" accept="image/png,image/jpeg,image/webp,image/gif" style="max-width:340px">
        <div class="form-text">PNG/JPG/WEBP, maksimal 2 MB, disarankan persegi dengan latar transparan.</div>
        <?php if (!empty($settings['app_logo_filename'])): ?><label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="reset_app_logo" value="1"> Kembalikan ke logo bawaan RZQ EXAM</label><?php endif; ?></div>
    </div></div>

  <?php $gm = gps_mode(); ?>
  <div class="col-12"><hr class="my-2"><h2 class="h5 mb-1">Lokasi Peserta (GPS)</h2>
    <select class="form-select" name="gps_mode" style="max-width:420px">
      <option value="off" <?= $gm === 'off' ? 'selected' : '' ?>>Nonaktif — lokasi tidak diminta sama sekali</option>
      <option value="optional" <?= $gm === 'optional' ? 'selected' : '' ?>>Opsional — lokasi diminta, boleh ditolak peserta</option>
      <option value="required" <?= $gm === 'required' ? 'selected' : '' ?>>Wajib — login ditolak bila lokasi tidak diizinkan</option>
    </select>
    <div class="form-text">GPS hanya berfungsi di HTTPS atau http://localhost. Gunakan "Nonaktif" bila aplikasi diakses lewat http://IP-LAN.</div></div>

  <div class="col-12"><hr class="my-2"><h2 class="h5 mb-1">Kop Surat (untuk daftar hadir, berita acara, kisi-kisi, analisis)</h2>
    <p class="text-secondary small mb-0">Nama sekolah, alamat, kota, telepon, email, website, dan NPSN di atas otomatis menjadi baris alamat kop. Isi kolom di bawah bila kop Anda memakai baris tambahan atau alamat khusus.</p></div>
  <div class="col-md-6"><label class="form-label">Baris 1 (atas nama sekolah)</label><input class="form-control kop-in" data-k="l1" name="kop_line1" maxlength="200" placeholder="PEMERINTAH PROVINSI JAWA TIMUR" value="<?= e((string) ($settings['kop_line1'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Baris 2 (atas nama sekolah)</label><input class="form-control kop-in" data-k="l2" name="kop_line2" maxlength="200" placeholder="DINAS PENDIDIKAN" value="<?= e((string) ($settings['kop_line2'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Baris di bawah nama sekolah (opsional)</label><input class="form-control kop-in" data-k="l3" name="kop_line3" maxlength="200" placeholder="TERAKREDITASI A" value="<?= e((string) ($settings['kop_line3'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Logo kanan kop (opsional)</label><input class="form-control" type="file" name="logo_right" accept="image/*">
    <?php if (!empty($settings['kop_logo_right_filename'])): ?><img class="mt-2" style="max-height:80px" src="<?= url('admin/school-logo?side=right') ?>">
      <label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_logo_right" value="1"> Hapus logo kanan</label><?php endif; ?>
  </div>
  <div class="col-12"><label class="form-label">Alamat kop khusus (opsional — kosongkan agar otomatis dari data di atas)</label>
    <textarea class="form-control kop-in" data-k="addr" name="kop_address_override" rows="2" maxlength="1000" placeholder="Jl. Contoh No. 1, Kota&#10;Telp. (0354) 123456 | Email: info@sekolah.sch.id"><?= e((string) ($settings['kop_address_override'] ?? '')) ?></textarea>
    <div class="form-text">Setiap baris baru menjadi satu baris pada kop.</div></div>
  <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="kop_show_logo" value="1" <?= (int) ($settings['kop_show_logo'] ?? 1) === 1 ? 'checked' : '' ?>> Tampilkan logo pada kop</label></div>

  <div class="col-12">
    <div class="small text-secondary mb-1">Pratinjau kop</div>
    <div class="border rounded p-3 bg-white" style="overflow-x:auto"><link href="<?= url('static/css/print.css') ?>" rel="stylesheet">
      <div id="kopPreview"><?= kop_html($settings) ?></div>
    </div>
  </div>
</div>
<button class="btn btn-primary mt-3" type="submit">Simpan Pengaturan</button>
</form>
</div></div>
<script>
(() => {
  const val = n => (document.querySelector('[name="' + n + '"]') || {value: ''}).value.trim();
  const esc = t => t.replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  function render() {
    const rows = [];
    if (val('kop_line1')) rows.push(['kop-l1', val('kop_line1')]);
    if (val('kop_line2')) rows.push(['kop-l2', val('kop_line2')]);
    if (val('school_name')) rows.push(['kop-school', val('school_name')]);
    if (val('kop_line3')) rows.push(['kop-l3', val('kop_line3')]);
    const override = val('kop_address_override');
    if (override) {
      override.split(/\r?\n/).filter(l => l.trim()).forEach(l => rows.push(['kop-addr', l.trim()]));
    } else {
      let addr = val('school_address'); const city = val('school_city');
      if (addr && city && addr.toLowerCase().indexOf(city.toLowerCase()) === -1) addr += ', ' + city; else if (!addr && city) addr = city;
      if (addr) rows.push(['kop-addr', addr]);
      const c = [];
      if (val('school_phone')) c.push('Telp. ' + val('school_phone'));
      if (val('school_email')) c.push('Email: ' + val('school_email'));
      if (val('school_website')) c.push('Website: ' + val('school_website'));
      if (val('npsn')) c.push('NPSN: ' + val('npsn'));
      if (c.length) rows.push(['kop-addr', c.join(' | ')]);
    }
    const old = document.querySelector('#kopPreview .kop-text');
    if (old) old.innerHTML = rows.map(r => '<div class="' + r[0] + '">' + esc(r[1]) + '</div>').join('');
  }
  document.querySelectorAll('input[name], textarea[name]').forEach(el => el.addEventListener('input', render));
})();
</script>
