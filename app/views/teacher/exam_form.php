<?php
$isEdit = $exam !== null;
// Semua siswa dari kelas aktif dimuat sekali; daftar disaring di browser sesuai kelas yang dicentang.
// Dengan begitu kelas yang baru dicentang tidak lagi membuat siswanya otomatis terkecualikan.
$classNameById = [];
foreach ($classes as $c) { $classNameById[(int) $c['id']] = (string) $c['name']; }
$allStudents = [];
if ($classNameById) {
    $classIdList = implode(',', array_keys($classNameById));
    $allStudents = Database::all(
        "SELECT u.id, u.full_name, s.nis, s.class_id FROM users u JOIN students s ON s.user_id = u.id
         WHERE s.class_id IN ({$classIdList}) ORDER BY u.full_name"
    );
}
?>
<h1 class="page-title mb-3"><?= $isEdit ? 'Ubah Ujian' : 'Ujian Baru' ?></h1>
<div class="card shadow-soft"><div class="card-body">
<form method="post" action="<?= $isEdit ? url('guru/exams/' . $exam['id'] . '/edit') : url('guru/exams/new') ?>">
<?= Csrf::field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Judul Ujian</label><input class="form-control" name="title" value="<?= $isEdit ? e($exam['title']) : '' ?>" required></div>
  <div class="col-md-3"><label class="form-label">Mata Pelajaran (bank utama)</label>
    <select class="form-select" name="subject_id" required>
      <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= ($isEdit && $exam['subject_id'] == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
    </select>
    <div class="form-text">Ujian gabungan: soal dari mapel/bank lain ditambahkan lewat tombol <em>Soal</em>.</div>
  </div>
  <div class="col-md-3"><label class="form-label">Kategori</label>
    <select class="form-select" name="category"><?php foreach ($exam_categories as $c): ?><option <?= ($isEdit ? $exam['category'] : '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
  </div>

  <div class="col-md-3"><label class="form-label">Tahun Pelajaran</label>
    <select class="form-select" name="academic_year_id"><option value="">-</option>
      <?php foreach ($years as $y): ?><option value="<?= $y['id'] ?>" <?= ($isEdit && $exam['academic_year_id'] == $y['id']) ? 'selected' : '' ?>><?= e($y['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Semester</label>
    <select class="form-select" name="semester"><?php foreach (['Ganjil','Genap'] as $s): ?><option <?= ($isEdit ? $exam['semester'] : 'Ganjil') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  </div>
  <div class="col-md-3"><label class="form-label">Waktu Mulai</label><input class="form-control" type="datetime-local" name="start_at" value="<?= $isEdit && $exam['start_at'] ? e(str_replace(' ', 'T', local_dt($exam['start_at'], 'Y-m-d H:i'))) : '' ?>"></div>
  <div class="col-md-3"><label class="form-label">Waktu Selesai</label><input class="form-control" type="datetime-local" name="end_at" value="<?= $isEdit && $exam['end_at'] ? e(str_replace(' ', 'T', local_dt($exam['end_at'], 'Y-m-d H:i'))) : '' ?>"></div>

  <div class="col-md-3"><label class="form-label">Durasi (menit)</label><input class="form-control" type="number" min="1" name="duration_minutes" value="<?= $isEdit ? (int) $exam['duration_minutes'] : 60 ?>" required></div>
  <div class="col-md-3"><label class="form-label">Jumlah Soal Tampil (0 = semua)</label><input class="form-control" type="number" min="0" name="question_limit" value="<?= $isEdit ? (int) $exam['question_limit'] : 0 ?>"></div>
  <div class="col-md-3"><label class="form-label">KKM</label><input class="form-control" type="number" step="0.01" name="kkm" value="<?= $isEdit ? e((string) $exam['kkm']) : 75 ?>"></div>
  <div class="col-md-3"><label class="form-label">Kesempatan Ujian</label><input class="form-control" type="number" min="1" max="20" name="max_attempts" value="<?= $isEdit ? (int) $exam['max_attempts'] : 1 ?>"></div>

  <div class="col-md-3"><label class="form-label">Mode Nilai Percobaan</label>
    <select class="form-select" name="attempt_score_mode">
      <option value="highest" <?= (!$isEdit || $exam['attempt_score_mode'] === 'highest') ? 'selected' : '' ?>>Nilai tertinggi</option>
      <option value="latest" <?= ($isEdit && $exam['attempt_score_mode'] === 'latest') ? 'selected' : '' ?>>Percobaan terakhir</option>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Token</label><input class="form-control text-uppercase" name="token" value="<?= $isEdit ? e($exam['token']) : '' ?>" placeholder="Kosongkan untuk otomatis"></div>
  <div class="col-md-3"><label class="form-label">Mode Token</label>
    <select class="form-select" name="token_mode">
      <option value="fixed" <?= (!$isEdit || $exam['token_mode'] === 'fixed') ? 'selected' : '' ?>>Tetap</option>
      <option value="auto" <?= ($isEdit && $exam['token_mode'] === 'auto') ? 'selected' : '' ?>>Berputar otomatis</option>
    </select>
  </div>
  <div class="col-md-3"><label class="form-label">Refresh Token Otomatis (menit)</label><input class="form-control" type="number" min="1" name="token_refresh_minutes" value="<?= $isEdit ? (int) $exam['token_refresh_minutes'] : 10 ?>"></div>

  <div class="col-md-3"><label class="form-label">Batas Pelanggaran</label><input class="form-control" type="number" min="1" name="max_violations" value="<?= $isEdit ? (int) $exam['max_violations'] : 3 ?>"></div>
  <div class="col-md-3"><label class="form-label">Status</label>
    <select class="form-select" name="status">
      <?php foreach (['draft'=>'Draft','scheduled'=>'Terjadwal','ongoing'=>'Berlangsung','finished'=>'Selesai','disabled'=>'Nonaktif'] as $k=>$v): ?>
      <option value="<?= $k ?>" <?= (($isEdit ? $exam['status'] : 'draft') === $k) ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-4"><label class="form-label">Model Skor</label>
    <select class="form-select" name="score_model" id="scoreModel"><?php foreach (score_model_labels() as $k => $v): ?><option value="<?= $k ?>" <?= ($isEdit ? ($exam['score_model'] ?? 'standard') : 'standard') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <div class="form-text">TOEFL ITP: soal diberi <em>Bagian</em> Listening/Structure/Reading di bank soal; hasil menampilkan skor per bagian dan total 310-677 (estimasi).</div></div>
  <div class="col-md-4"><label class="form-label">Nilai Sebagian (Kategori TKA &amp; Menjodohkan)</label>
    <?php $pc = $isEdit ? ($exam['partial_credit'] ?? null) : null; ?>
    <select class="form-select" name="partial_credit"><option value="" <?= $pc === null ? 'selected' : '' ?>>Ikuti pengaturan server (config.php)</option>
      <option value="0" <?= $pc !== null && (int) $pc === 0 ? 'selected' : '' ?>>Semua pernyataan harus benar</option>
      <option value="1" <?= (int) $pc === 1 && $pc !== null ? 'selected' : '' ?>>Nilai sebagian sesuai jumlah pernyataan benar</option></select></div>
  <div class="col-md-4 d-flex align-items-end"><label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="group_sections" id="groupSections" value="1" <?= ($isEdit && !empty($exam['group_sections'])) ? 'checked' : '' ?>> Kelompokkan soal per Bagian (Listening &rarr; Structure &rarr; Reading)</label></div>
  <script>document.getElementById('scoreModel').addEventListener('change', e => { if (e.target.value === 'toefl_itp') document.getElementById('groupSections').checked = true; });</script>

  <div class="col-12"><label class="form-label d-block">Opsi</label>
    <?php $flags = ['show_score'=>'Tampilkan nilai ke siswa','random_questions'=>'Acak urutan soal','random_options'=>'Acak isi jawaban (huruf A, B, C, D, E tetap berurutan)','allow_previous'=>'Boleh kembali ke soal sebelumnya','fullscreen_required'=>'Wajib mode layar penuh','camera_enabled'=>'Aktifkan kamera pengawasan (rekam video + foto berkala)']; ?>
    <?php foreach ($flags as $k => $label): $checked = $isEdit ? (bool) $exam[$k] : ($k !== 'camera_enabled'); ?>
    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" <?= $checked ? 'checked' : '' ?> <?= ($k === 'camera_enabled' && !License::has('camera')) ? 'disabled title="Tidak termasuk dalam lisensi"' : '' ?>> <?= $label ?><?= ($k === 'camera_enabled' && !License::has('camera')) ? ' <span class="badge text-bg-secondary">Pro</span>' : '' ?></label>
    <?php endforeach; ?>
    <div class="form-text">Kamera pengawasan hanya berfungsi di HTTPS (atau http://localhost) dan wajib diizinkan siswa saat mulai ujian. Video &amp; foto bisa dipantau langsung lewat menu <strong>Monitor &rarr; Wall Kamera</strong>.</div>
  </div>

  <div class="col-12"><label class="form-label d-block">Jenis Pelanggaran yang Dipantau</label>
    <?php $enabled = $isEdit ? exam_enabled_violation_groups($exam) : default_violation_groups(); ?>
    <?php foreach ($violation_options as $vo): ?>
    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="violation_groups[]" value="<?= $vo['code'] ?>" <?= in_array($vo['code'], $enabled, true) ? 'checked' : '' ?>> <?= e($vo['label']) ?></label>
    <?php endforeach; ?>
  </div>

  <div class="col-12"><label class="form-label">Kelas Peserta</label>
    <div class="d-flex flex-wrap gap-3">
    <?php foreach ($classes as $c): ?>
      <label class="form-check"><input class="form-check-input class-checkbox" type="checkbox" name="class_ids[]" value="<?= $c['id'] ?>" data-class-name="<?= e($c['name']) ?>" <?= in_array((int) $c['id'], $selected_class_ids, true) ? 'checked' : '' ?>> <?= e($c['name']) ?></label>
    <?php endforeach; ?>
    </div>
  </div>

  <div class="col-12" id="participantsBlock">
    <label class="form-label">Peserta (hilangkan centang untuk mengecualikan siswa)</label>
    <div class="border rounded p-2">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-2 mb-2">
        <label class="form-check mb-0 fw-semibold"><input class="form-check-input" type="checkbox" id="checkAllParticipants" disabled> ALL &mdash; Semua peserta</label>
        <span class="small text-secondary" id="participantsCounter"></span>
      </div>
      <div style="max-height:260px;overflow:auto" id="participantsList">
      <?php foreach ($allStudents as $p): $cid = (int) $p['class_id']; $isSel = in_array($cid, $selected_class_ids, true); ?>
        <label class="form-check participant-item<?= $isSel ? '' : ' d-none' ?>" data-class-id="<?= $cid ?>"><input class="form-check-input participant-checkbox" type="checkbox" name="participant_student_ids[]" value="<?= (int) $p['id'] ?>" <?= !in_array((int) $p['id'], $excluded_ids, true) ? 'checked' : '' ?> <?= $isSel ? '' : 'disabled' ?>> <?= e($p['full_name']) ?> (<?= e($p['nis']) ?>) <span class="text-secondary small">&middot; <?= e($classNameById[$cid] ?? '') ?></span></label>
      <?php endforeach; ?>
      <span class="text-secondary small<?= $selected_class_ids ? ' d-none' : '' ?>" id="participantsEmpty">Pilih kelas terlebih dahulu untuk menampilkan daftar siswa.</span>
      </div>
    </div>
  </div>

  <div class="col-12"><label class="form-label">Instruksi / Tata Tertib</label><textarea class="form-control" name="instructions" rows="3"><?= $isEdit ? e($exam['instructions']) : '' ?></textarea></div>
</div>
<button class="btn btn-primary mt-3" type="submit">Simpan Ujian</button>
</form>
</div></div>
<script>
(function () {
  var form = document.querySelector('#participantsBlock').closest('form');
  var classBoxes = document.querySelectorAll('.class-checkbox');
  var items = document.querySelectorAll('.participant-item');
  var allBox = document.getElementById('checkAllParticipants');
  var counter = document.getElementById('participantsCounter');
  var empty = document.getElementById('participantsEmpty');

  function refresh() {
    var selected = {};
    classBoxes.forEach(function (c) { if (c.checked) selected[c.value] = true; });
    var visible = 0, checked = 0;
    items.forEach(function (item) {
      var on = !!selected[item.dataset.classId];
      var cb = item.querySelector('.participant-checkbox');
      item.classList.toggle('d-none', !on);
      cb.disabled = !on; // yang disembunyikan tidak ikut terkirim
      if (on) { visible++; if (cb.checked) checked++; }
    });
    var hasClass = Object.keys(selected).length > 0;
    if (visible > 0) {
      empty.classList.add('d-none');
    } else {
      empty.textContent = hasClass ? 'Kelas yang dipilih belum memiliki siswa.' : 'Pilih kelas terlebih dahulu untuk menampilkan daftar siswa.';
      empty.classList.remove('d-none');
    }
    allBox.disabled = visible === 0;
    allBox.checked = visible > 0 && checked === visible;
    allBox.indeterminate = checked > 0 && checked < visible;
    counter.textContent = visible > 0 ? checked + ' dari ' + visible + ' siswa ikut ujian' : '';
  }

  classBoxes.forEach(function (c) { c.addEventListener('change', refresh); });
  document.getElementById('participantsList').addEventListener('change', function (e) {
    if (e.target.classList.contains('participant-checkbox')) refresh();
  });
  allBox.addEventListener('change', function () {
    items.forEach(function (item) {
      if (!item.classList.contains('d-none')) item.querySelector('.participant-checkbox').checked = allBox.checked;
    });
    refresh();
  });
  form.addEventListener('submit', function (e) {
    var visible = 0, checked = 0;
    items.forEach(function (item) {
      if (item.classList.contains('d-none')) return;
      visible++;
      if (item.querySelector('.participant-checkbox').checked) checked++;
    });
    if (visible > 0 && checked === 0 && !confirm('Semua siswa dikecualikan, ujian ini tidak akan punya peserta. Lanjutkan menyimpan?')) e.preventDefault();
  });
  refresh();
})();
</script>
