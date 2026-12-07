<h1 class="page-title mb-3"><?= e($title) ?></h1>
<form method="post" class="card shadow-soft"><div class="card-body row g-3">
  <?= Csrf::field() ?>
  <div class="col-md-8"><label class="form-label">Judul Kelas Belajar</label>
    <input class="form-control" name="title" required maxlength="200" value="<?= e($course['title'] ?? '') ?>" placeholder="mis. Matematika Kelas X - Semester Ganjil"></div>
  <div class="col-md-4"><label class="form-label">Mata Pelajaran</label>
    <select class="form-select" name="subject_id" required><option value="">Pilih…</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) ($course['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
    </select>
    <?php if (empty($subjects)): ?><div class="form-text text-danger">Belum ada mata pelajaran. Buat dulu di menu Mata Pelajaran.</div><?php endif; ?></div>
  <div class="col-12"><label class="form-label">Deskripsi</label>
    <textarea class="form-control" name="description" rows="3"><?= e($course['description'] ?? '') ?></textarea></div>
  <div class="col-12"><label class="form-label">Kelas Peserta</label>
    <div class="row g-2">
      <?php foreach ($classes as $k): ?>
      <div class="col-6 col-md-3"><label class="form-check border rounded p-2 ps-5 d-block">
        <input class="form-check-input" type="checkbox" name="class_ids[]" value="<?= (int) $k['id'] ?>" <?= in_array((int) $k['id'], $selected, true) ? 'checked' : '' ?>> <?= e($k['name']) ?></label></div>
      <?php endforeach; ?>
    </div></div>
  <div class="col-md-4"><label class="form-label">Status</label>
    <select class="form-select" name="status">
      <option value="draft" <?= ($course['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draf (belum terlihat siswa)</option>
      <option value="published" <?= ($course['status'] ?? '') === 'published' ? 'selected' : '' ?>>Terbit (terlihat siswa)</option>
    </select></div>
  <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="<?= url($course ? 'elearning/' . $course['id'] : 'elearning') ?>">Batal</a></div>
</div></form>
