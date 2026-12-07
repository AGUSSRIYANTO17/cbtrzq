<?php
$type = $item['item_type'] ?? (string) ($_GET['type'] ?? 'text');
if (!isset($types[$type])) $type = 'text';
$isEdit = (bool) $item;
?>
<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<h1 class="page-title mb-3"><?= e($title) ?></h1>
<form method="post" enctype="multipart/form-data" class="card shadow-soft" id="itemForm"><div class="card-body row g-3">
  <?= Csrf::field() ?>
  <div class="col-md-4"><label class="form-label">Jenis Materi</label>
    <select class="form-select" name="item_type" id="itemType" <?= $isEdit ? 'disabled' : '' ?>>
      <?php foreach ($types as $k => [$label]): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select><?php if ($isEdit): ?><input type="hidden" name="item_type" value="<?= e($type) ?>"><?php endif; ?></div>
  <div class="col-md-5"><label class="form-label">Judul</label><input class="form-control" name="title" required maxlength="200" value="<?= e($item['title'] ?? '') ?>"></div>
  <div class="col-md-3"><label class="form-label">Topik</label>
    <select class="form-select" name="topic_id"><option value="">Umum</option>
      <?php $sel = (int) ($item['topic_id'] ?? $preset_topic); foreach ($topics as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $sel === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['title']) ?></option><?php endforeach; ?>
    </select></div>

  <div class="col-12 t-file t-video">
    <label class="form-label t-file">Berkas materi <?= $isEdit && !empty($item['file_original']) ? '(saat ini: ' . e($item['file_original']) . '; unggah baru untuk mengganti)' : '' ?></label>
    <label class="form-label t-video">Unggah video mp4/webm <?= $isEdit && !empty($item['file_original']) ? '(saat ini: ' . e($item['file_original']) . ')' : '(opsional bila memakai tautan)' ?></label>
    <input class="form-control" type="file" name="file">
    <div class="form-text t-file">PDF, Word, PowerPoint, Excel, gambar, audio, zip. Maksimal <?= (int) config_val('elearning_max_mb', 50) ?> MB (juga dibatasi upload_max_filesize server).</div>
  </div>
  <div class="col-12 t-video t-link"><label class="form-label">Tautan</label>
    <input class="form-control" type="url" name="url" value="<?= e($item['url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
    <div class="form-text t-video">Tautan YouTube atau Vimeo akan ditampilkan sebagai pemutar di halaman materi.</div></div>
  <div class="col-md-6 t-exam"><label class="form-label">Ujian CBT</label>
    <select class="form-select" name="exam_id"><option value="">Pilih ujian…</option>
      <?php foreach ($exams as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= (int) ($item['exam_id'] ?? 0) === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?></option><?php endforeach; ?>
    </select>
    <div class="form-text">Siswa membuka ujian lewat tombol di materi ini. Jadwal, token, dan kelas peserta tetap diatur di menu Ujian. Selesai bila siswa sudah mengumpulkan ujian.</div></div>
  <div class="col-md-4 t-assignment"><label class="form-label">Batas Pengumpulan</label>
    <input class="form-control" type="datetime-local" name="due_at" value="<?= e($due_input) ?>"><div class="form-text">Kosongkan bila tanpa batas. Pengumpulan terlambat tetap diterima dan ditandai.</div></div>
  <div class="col-md-2 t-assignment"><label class="form-label">Nilai Maks.</label>
    <input class="form-control" type="number" step="any" min="1" name="max_score" value="<?= e((string) ($item['max_score'] ?? 100)) ?>"></div>

  <div class="col-12"><label class="form-label"><span class="t-text">Isi Materi</span><span class="t-assignment">Petunjuk Tugas</span><span class="t-file t-video t-link t-exam">Keterangan (opsional)</span></label>
    <div id="editor" style="height:260px;background:#fff"></div>
    <textarea name="content" id="contentField" class="d-none"><?= e($item['content'] ?? '') ?></textarea></div>
  <div class="col-md-4"><label class="form-label">Dibuka mulai (opsional)</label>
    <input class="form-control" type="datetime-local" name="available_from" value="<?= e($avail_input ?? '') ?>"><div class="form-text">Siswa baru bisa membuka materi/tugas ini mulai waktu tersebut.</div></div>
  <div class="col-md-4 t-assignment d-flex align-items-center"><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" name="allow_late" value="1" id="allowLate" <?= (!$isEdit || (int) ($item['allow_late'] ?? 1)) ? 'checked' : '' ?>>
    <label class="form-check-label" for="allowLate">Terima pengumpulan terlambat</label></div></div>
  <div class="col-12"><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" name="published" value="1" id="pub" <?= (!$isEdit || (int) $item['published']) ? 'checked' : '' ?>>
    <label class="form-check-label" for="pub">Tampilkan ke siswa</label></div></div>
  <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="<?= url('elearning/' . $course['id']) ?>">Batal</a></div>
</div></form>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
(function () {
  const sel = document.getElementById('itemType');
  const apply = () => {
    const t = sel.value;
    document.querySelectorAll('#itemForm *').forEach(el => {
      const types = [...el.classList].filter(c => /^t-(text|file|video|link|assignment|exam)$/.test(c)).map(c => c.slice(2));
      if (types.length) el.classList.toggle('d-none', !types.includes(t));
    });
  };
  sel.addEventListener('change', apply); apply();
  const q = new Quill('#editor', {theme: 'snow', modules: {toolbar: [[{header: [2, 3, false]}], ['bold', 'italic', 'underline'], [{list: 'ordered'}, {list: 'bullet'}], ['link', 'blockquote', 'code-block'], ['clean']]}});
  const field = document.getElementById('contentField');
  if (field.value.trim()) q.clipboard.dangerouslyPasteHTML(field.value.includes('<') ? field.value : field.value.replace(/\n/g, '<br>'));
  document.getElementById('itemForm').addEventListener('submit', () => { field.value = q.getText().trim() === '' ? '' : q.root.innerHTML; });
})();
</script>
