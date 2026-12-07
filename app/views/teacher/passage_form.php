<?php $isEdit = $passage !== null; ?>
<h1 class="page-title mb-3"><?= $isEdit ? 'Ubah Wacana' : 'Wacana Baru' ?></h1>
<div class="card shadow-soft"><div class="card-body">
<form method="post" enctype="multipart/form-data" action="<?= $isEdit ? url('guru/passages/' . $passage['id'] . '/edit') : url('guru/passages/new') ?>">
<?= Csrf::field() ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Mata Pelajaran</label>
    <select class="form-select" name="subject_id" required><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= ($isEdit && $passage['subject_id'] == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-5"><label class="form-label">Judul Wacana</label><input class="form-control" name="title" required maxlength="200" value="<?= $isEdit ? e($passage['title']) : '' ?>" placeholder="Passage 1: The Water Cycle"></div>
  <div class="col-md-3"><label class="form-label">Jenis</label>
    <select class="form-select" name="kind"><?php foreach (passage_kind_labels() as $k => $v): ?><option value="<?= $k ?>" <?= ($isEdit ? $passage['kind'] : 'reading') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label class="form-label">Isi Wacana</label>
    <textarea class="form-control" name="content" rows="10"><?= $isEdit ? e((string) $passage['content']) : '' ?></textarea>
    <div class="form-text">Teks biasa (satu baris = satu paragraf) atau HTML dasar (p, b, i, ul/li, table, img). Untuk Listening boleh dikosongkan bila hanya audio, atau isi transkrip singkat.</div></div>
  <div class="col-12"><?php include __DIR__ . '/../_math_helper.php'; ?></div>
  <div class="col-md-4"><label class="form-label">Gambar / Grafik (opsional)</label><input class="form-control" type="file" name="image" accept="image/*">
    <?php if ($isEdit && $passage['image_filename']): ?><img class="img-fluid rounded mt-2" style="max-height:140px" src="<?= media_url('passages', $passage['image_filename']) ?>">
      <label class="form-check mt-1"><input type="checkbox" class="form-check-input" name="remove_image" value="1"> Hapus gambar ini</label><?php endif; ?></div>
  <div class="col-md-5"><label class="form-label">Audio (Listening)</label><input class="form-control" type="file" name="audio" accept="audio/*">
    <?php if ($isEdit && $passage['audio_filename']): ?><audio class="w-100 mt-2" controls src="<?= media_url('question-audio', $passage['audio_filename']) ?>"></audio>
      <label class="form-check mt-1"><input type="checkbox" class="form-check-input" name="remove_audio" value="1"> Hapus audio ini</label><?php endif; ?></div>
  <div class="col-md-3"><label class="form-label">Batas Putar Audio</label><input class="form-control" type="number" min="0" max="20" name="audio_max_plays" value="<?= $isEdit ? (int) $passage['audio_max_plays'] : 0 ?>">
    <div class="form-text">0 = tanpa batas. TOEFL asli: 1 kali.</div></div>
</div>
<button class="btn btn-primary mt-3">Simpan Wacana</button> <a class="btn btn-outline-secondary mt-3" href="<?= url('guru/passages') ?>">Batal</a>
</form></div></div>
