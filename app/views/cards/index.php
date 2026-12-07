<?php
$isExam = $variant === 'ujian';
$perPage = (int) $per_page;
// Kelompokkan per kelas (siswa) atau per peran; tiap kelompok mulai di halaman baru.
$roleNames = ['teacher' => 'Guru', 'proctor' => 'Proktor/Pengawas', 'administrator' => 'Administrator'];
$byGroup = [];
foreach ($cards as $c0) {
    $g0 = $c0['role'] === 'student' ? 'Kelas ' . ($c0['class_name'] !== '' ? $c0['class_name'] : '-') : ($roleNames[$c0['role']] ?? $c0['role']);
    $byGroup[$g0][] = $c0;
}
ksort($byGroup, SORT_NATURAL | SORT_FLAG_CASE);
$chunks = [];
$__pp = $perPage;
if (($_GET['ttd'] ?? '1') !== '0' && $isExam && trim((string) ($settings['principal_name'] ?? '')) !== '') $__pp = min($perPage, 6);
foreach ($byGroup as $g0 => $list0) {
    $parts0 = array_chunk($list0, $__pp);
    foreach ($parts0 as $pi0 => $part0) $chunks[] = ['group' => $g0, 'total' => count($list0), 'part' => $pi0 + 1, 'parts' => count($parts0), 'cards' => $part0];
}
if ($showTtdWanted = (($_GET['ttd'] ?? '1') !== '0' && $isExam && trim((string) ($settings['principal_name'] ?? '')) !== '')) $perPage = min($perPage, 6); // ruang untuk blok tanda tangan
$rowsPerPage = intdiv($perPage, 2);
$cardH = [2 => 118, 3 => 84, 4 => 64, 5 => 50][$rowsPerPage] ?? 64;
if ($showTtdWanted) $cardH = $rowsPerPage >= 3 ? 88 : 122;
$qs = fn (array $o) => http_build_query(array_filter(array_merge([
    'variant' => $variant, 'class_id' => $class_id ?: '', 'exam_id' => $exam['id'] ?? '', 'per_page' => $perPage,
    'ruang' => $ruang, 'sesi' => $sesi, 'note' => $note, 'ttd' => ($_GET['ttd'] ?? '') === '0' ? '0' : ''], $o), fn ($v) => $v !== '' && $v !== null));
$examDate = ($exam && $exam['start_at']) ? indo_date(local_dt($exam['start_at'], 'Y-m-d')) : '';
$examTime = ($exam && $exam['start_at']) ? local_dt($exam['start_at'], 'H:i') . ($exam['end_at'] ? ' - ' . local_dt($exam['end_at'], 'H:i') : '') . ' WIB' : '';
$showLogo = (int) ($settings['kop_show_logo'] ?? 1) === 1 && !empty($settings['logo_filename']);
$showTtd = ($_GET['ttd'] ?? '1') !== '0' && $isExam && trim((string) ($settings['principal_name'] ?? '')) !== '';
$ttdCity = trim((string) ($settings['school_city'] ?? ''));
$ttdDate = indo_date($exam && $exam['start_at'] ? local_dt($exam['start_at'], 'Y-m-d') : local_dt(utcnow(), 'Y-m-d'), false);
$defaultNote = $isExam ? 'Bawa kartu ini saat ujian. Token ujian diberikan pengawas di ruang ujian. Jaga kerahasiaan password Anda.' : 'Gunakan username dan password ini untuk login. Jaga kerahasiaan password Anda.';
?>
<style>
  .kartu-toolbar label { font-size: .8rem; margin-bottom: 2px; color: #555; }
  .cards-sheet { background:#fff; width:210mm; min-height:297mm; margin:14px auto; padding:8mm; box-sizing:border-box; box-shadow:0 2px 10px rgba(0,0,0,.15); }
  .cards-class-head { font-family:system-ui,sans-serif; font-weight:700; font-size:9pt; border-bottom:1px solid #000; margin-bottom:2.5mm; padding-bottom:.8mm; }
  .cards-grid { display:grid; grid-template-columns:1fr 1fr; gap:4mm; }
  .kartu { border:1.4px solid #000; border-radius:3mm; padding:3mm 4mm; height:<?= (int) $cardH ?>mm; box-sizing:border-box; overflow:hidden; font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; font-size:9.5pt; display:flex; flex-direction:column; break-inside:avoid; page-break-inside:avoid; }
  .k-head { display:flex; align-items:center; gap:3mm; border-bottom:1.5px solid #000; padding-bottom:2mm; margin-bottom:2mm; }
  .k-head img { max-height:11mm; max-width:11mm; }
  .k-school { font-weight:700; font-size:9pt; text-transform:uppercase; line-height:1.15; }
  .k-title { font-weight:700; font-size:10.5pt; letter-spacing:.3px; }
  .k-tbl { width:100%; border-collapse:collapse; }
  .k-tbl td { padding:.6mm 0; vertical-align:top; border:0; font-size:9.5pt; }
  .k-tbl td.k { width:24mm; color:#333; }
  .k-tbl td.c { width:3mm; }
  .k-name { font-weight:700; font-size:10.5pt; }
  .k-cred { font-family:"Courier New",monospace; font-weight:700; font-size:11pt; }
  .k-pwbox { border:1px dashed #666; padding:0 2mm; display:inline-block; min-width:32mm; }
  .k-foot { margin-top:auto; font-size:7.5pt; color:#333; border-top:1px dashed #888; padding-top:1.2mm; line-height:1.3; }
  .k-foot.d-flex { display:flex; gap:3mm; align-items:flex-end; }
  .k-note { flex:1; min-width:0; font-size:7pt; line-height:1.25; }
  .k-ttd { width:44mm; white-space:nowrap; flex:none; text-align:center; font-size:7.5pt; line-height:1.25; color:#000; }
  .k-ttd .sp { height:8mm; }
  .k-ttd .nm { font-weight:700; text-decoration:underline; font-size:8pt; }
  .k-ttd img { max-height:12mm; max-width:34mm; }
  @page { size: A4; margin: 0; }
  @media print { .cards-sheet { box-shadow:none; margin:0; width:210mm; height:297mm; min-height:0; padding:8mm; page-break-after:always; } .cards-sheet:last-child { page-break-after:auto; } }
</style>

<div class="doc-toolbar no-print"><div class="container-fluid py-2">
  <form class="row g-2 align-items-end kartu-toolbar" method="get">
    <div class="col-auto"><a class="btn btn-sm btn-outline-secondary" href="<?= url($exam ? 'guru/exams/' . $exam['id'] . '/participants' : 'admin/users') ?>"><i class="bi bi-arrow-left"></i> Kembali</a></div>
    <div class="col-auto"><label>Jenis kartu</label>
      <select class="form-select form-select-sm" name="variant"><option value="ujian" <?= $isExam ? 'selected' : '' ?>>Kartu Peserta Ujian</option><option value="login" <?= !$isExam ? 'selected' : '' ?>>Kartu Login saja</option></select></div>
    <div class="col-auto"><label>Kelas</label>
      <select class="form-select form-select-sm" name="class_id"><option value="">— <?= $exam ? 'Semua kelas ujian' : 'pilih kelas' ?> —</option>
        <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_id === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label>Ujian (opsional)</label>
      <select class="form-select form-select-sm" name="exam_id"><option value="">— tanpa ujian —</option>
        <?php foreach ($exams as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= $exam && (int) $exam['id'] === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label>Ruang</label><input class="form-control form-control-sm" name="ruang" value="<?= e($ruang) ?>" style="width:90px" placeholder="Lab 1"></div>
    <div class="col-auto"><label>Sesi</label><input class="form-control form-control-sm" name="sesi" value="<?= e($sesi) ?>" style="width:70px" placeholder="1"></div>
    <div class="col-auto"><label>Kartu / halaman</label>
      <select class="form-select form-select-sm" name="per_page"><?php foreach ([4, 6, 8, 10] as $n): ?><option value="<?= $n ?>" <?= $perPage === $n ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><label>TTD Kepala Sekolah</label>
      <select class="form-select form-select-sm" name="ttd"><option value="1" <?= ($_GET['ttd'] ?? '1') !== '0' ? 'selected' : '' ?>>Tampilkan</option><option value="0" <?= ($_GET['ttd'] ?? '1') === '0' ? 'selected' : '' ?>>Sembunyikan</option></select></div>
    <div class="col-auto"><label>Catatan di kartu</label><input class="form-control form-control-sm" name="note" value="<?= e($note) ?>" style="width:220px" placeholder="(default)"></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Tampilkan</button></div>
    <div class="col-auto ms-auto d-flex gap-2">
      <?php if ($with_password): ?><a class="btn btn-sm btn-success" href="<?= url('admin/users/import/akun') ?>"><i class="bi bi-file-earmark-excel"></i> Daftar akun</a><?php endif; ?>
      <button type="button" class="btn btn-sm btn-primary" onclick="window.print()" <?= $cards ? '' : 'disabled' ?>><i class="bi bi-printer"></i> Cetak / PDF (<?= count($cards) ?>)</button>
    </div>
  </form>
</div></div>

<div class="container-fluid no-print mt-2" style="font-family:system-ui,sans-serif">
  <?php if ($with_password): ?>
    <div class="alert alert-warning py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
      <span><i class="bi bi-shield-lock-fill"></i> Kartu ini menampilkan <strong>password asli</strong> (tersimpan sementara di sesi Anda, hangus ±<?= (int) $batch_minutes_left ?> menit lagi atau saat logout). Cetak lalu hapus.</span>
      <form method="post" action="<?= url('kartu/bersihkan') ?>" class="m-0"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus password dari sesi</button></form>
    </div>
  <?php else: ?>
    <?php $pwShown = count(array_filter($cards, fn ($c) => $c['password'] !== null)); ?>
    <div class="alert alert-<?= $pwShown ? 'info' : 'secondary' ?> py-2 mb-2"><i class="bi bi-info-circle"></i> <?= $pwShown ? "Password awal tampil pada <strong>{$pwShown} dari " . count($cards) . "</strong> kartu." : 'Password belum tersedia.' ?> Kolom password dikosongkan bila akun dibuat sebelum update ini atau siswa sudah mengganti passwordnya sendiri — gunakan <em>Reset password lalu cetak</em> untuk mengisinya
      <?php if ($has_batch): ?>— atau <a href="<?= url('kartu?src=batch&' . $qs([])) ?>">pakai password dari impor/reset terakhir (<?= (int) $batch_minutes_left ?> menit tersisa)</a><?php endif; ?>.</div>
  <?php endif; ?>

  <?php if ($can_reset && !$with_password && ($class_id || $exam)): ?>
  <details class="mb-2"><summary class="btn btn-sm btn-outline-danger">Reset password lalu cetak dengan password baru</summary>
    <form class="border rounded p-3 mt-2 bg-white" method="post" action="<?= url('kartu/cetak') ?>">
      <?= Csrf::field() ?>
      <input type="hidden" name="class_id" value="<?= (int) $class_id ?>"><input type="hidden" name="exam_id" value="<?= (int) ($exam['id'] ?? 0) ?>">
      <input type="hidden" name="variant" value="<?= e($variant) ?>"><input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
      <input type="hidden" name="ruang" value="<?= e($ruang) ?>"><input type="hidden" name="sesi" value="<?= e($sesi) ?>"><input type="hidden" name="note" value="<?= e($note) ?>">
      <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-1">Jenis password baru</label>
          <select class="form-select form-select-sm" name="pw_mode" id="pwMode"><option value="acak">Acak 8 karakter (unik per siswa)</option><option value="seragam">Seragam untuk semua</option></select></div>
        <div class="col-md-3 d-none" id="pwSharedWrap"><label class="form-label small mb-1">Password seragam (min. 8)</label><input class="form-control form-control-sm" name="shared_password" autocomplete="off"></div>
        <div class="col-md-3"><label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="must_change" value="1"> Wajib ganti password saat login</label></div>
      </div>
      <div class="alert alert-danger py-2 small mt-2 mb-2"><strong><?= count($cards) ?> siswa</strong> akan mendapat password baru dan <strong>password lama mereka tidak berlaku lagi</strong>. Lakukan sebelum kartu dibagikan.</div>
      <label class="form-check small"><input class="form-check-input" type="checkbox" name="confirm" value="1" required> Saya mengerti dan ingin mereset password siswa terpilih</label>
      <button class="btn btn-sm btn-danger mt-2" <?= $cards ? '' : 'disabled' ?>>Reset &amp; Tampilkan Kartu</button>
    </form>
  </details>
  <script>(() => { const m = document.getElementById('pwMode'), w = document.getElementById('pwSharedWrap'); if (m) { const f = () => w.classList.toggle('d-none', m.value !== 'seragam'); m.addEventListener('change', f); f(); } })();</script>
  <?php endif; ?>
</div>

<?php if (!$cards): ?>
  <div class="cards-sheet no-print text-center text-secondary" style="min-height:0;font-family:system-ui,sans-serif">Pilih kelas atau ujian pada toolbar di atas, lalu klik <strong>Tampilkan</strong>.</div>
<?php endif; ?>

<?php foreach ($chunks as $chunk): ?>
<div class="cards-sheet"><div class="cards-class-head"><?= e($chunk['group']) ?> &bull; <?= (int) $chunk['total'] ?> kartu<?= $chunk['parts'] > 1 ? ' &bull; hal. ' . (int) $chunk['part'] . '/' . (int) $chunk['parts'] : '' ?></div><div class="cards-grid<?= $showTtd ? ' cards-ttd' : '' ?>">
<?php foreach ($chunk['cards'] as $c): $isStudent = $c['role'] === 'student'; ?>
  <div class="kartu">
    <div class="k-head">
      <?php if ($showLogo): ?><img src="<?= e(url('admin/school-logo')) ?>" alt=""><?php endif; ?>
      <div><div class="k-school"><?= e((string) ($settings['school_name'] ?? '')) ?></div><div class="k-title"><?= $isExam ? 'KARTU PESERTA UJIAN' : 'KARTU LOGIN CBT' ?></div></div>
    </div>
    <table class="k-tbl">
      <tr><td class="k">Nama</td><td class="c">:</td><td class="k-name"><?= e($c['name']) ?></td></tr>
      <?php if ($isStudent): ?><tr><td class="k">NIS / Kelas</td><td class="c">:</td><td><?= e($c['nis']) ?> / <?= e($c['class_name']) ?></td></tr>
      <?php else: ?><tr><td class="k">Peran</td><td class="c">:</td><td><?= e(['teacher' => 'Guru', 'proctor' => 'Proktor/Pengawas', 'administrator' => 'Administrator'][$c['role']] ?? $c['role']) ?></td></tr><?php endif; ?>
      <tr><td class="k">Username</td><td class="c">:</td><td class="k-cred"><?= e($c['username']) ?></td></tr>
      <tr><td class="k">Password</td><td class="c">:</td><td><?php if ($c['password'] !== null): ?><span class="k-cred"><?= e($c['password']) ?></span><?php else: ?><span class="k-pwbox">&nbsp;</span><?php endif; ?></td></tr>
      <?php if ($isExam && $exam): ?>
        <tr><td class="k">Ujian</td><td class="c">:</td><td><?= e($exam['title']) ?></td></tr>
        <?php if ($examDate): ?><tr><td class="k">Hari / Tanggal</td><td class="c">:</td><td><?= e($examDate) ?>, <?= e($examTime) ?></td></tr><?php endif; ?>
      <?php endif; ?>
      <?php if ($isExam && ($ruang !== '' || $sesi !== '')): ?><tr><td class="k">Ruang / Sesi</td><td class="c">:</td><td><?= e($ruang !== '' ? $ruang : '-') ?> / <?= e($sesi !== '' ? $sesi : '-') ?></td></tr><?php endif; ?>
    </table>
    <div class="k-foot d-flex">
    <div class="k-note">Alamat ujian: <strong><?= e($base_url) ?></strong><br><?= e($note !== '' ? $note : $defaultNote) ?></div>
    <?php if ($showTtd): ?>
    <div class="k-ttd">
      <div><?= e($ttdCity !== '' ? $ttdCity . ', ' : '') ?><?= e($ttdDate) ?></div>
      <div>Kepala Sekolah,</div>
      <div class="sp"></div>
      <div class="nm"><?= e((string) $settings['principal_name']) ?></div>
      <?php if (trim((string) ($settings['principal_nip'] ?? '')) !== ''): ?><div>NIP. <?= e((string) $settings['principal_nip']) ?></div><?php endif; ?>
    </div>
    <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div></div>
<?php endforeach; ?>
