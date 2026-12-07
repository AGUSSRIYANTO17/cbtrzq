<a class="small text-decoration-none" href="<?= url('elearning') ?>"><i class="bi bi-arrow-left"></i> E-Learning</a>
<h1 class="page-title mb-3"><i class="bi bi-box-seam text-primary"></i> Paket Materi Siap Pakai</h1>
<p class="text-secondary">Paket dipasang sebagai kelas belajar berstatus <strong>Draf</strong>. Semua topik, materi, tugas, dan soal dapat Anda ubah, hapus, atau tambah setelah dipasang.</p>
<?php if (empty($subjects)): ?><div class="alert alert-warning">Anda belum memiliki mata pelajaran. Buat dulu di menu Mata Pelajaran.</div><?php endif; ?>
<?php foreach ($packages as $key => $pkg):
  $types = array_count_values(array_column($pkg['items'], 'type')); $qn = count($pkg['questions'] ?? []);
  $hidden = count(array_filter($pkg['items'], fn ($i) => empty($i['published']))); ?>
<div class="card shadow-soft mb-4"><div class="card-body">
  <h2 class="h4"><?= e($pkg['title']) ?></h2>
  <p><?= e($pkg['summary']) ?></p>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <span class="badge text-bg-primary"><?= count($pkg['topics']) ?> topik</span>
    <span class="badge text-bg-secondary"><?= count($pkg['items']) ?> materi</span>
    <?php if (!empty($types['assignment'])): ?><span class="badge text-bg-warning"><?= (int) $types['assignment'] ?> tugas</span><?php endif; ?>
    <?php if ($qn): ?><span class="badge text-bg-success"><?= $qn ?> soal + kuis CBT</span><?php endif; ?>
    <?php if ($hidden): ?><span class="badge text-bg-light"><?= $hidden ?> pembahasan disembunyikan</span><?php endif; ?>
  </div>
  <ol class="small text-secondary"><?php foreach ($pkg['topics'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ol>
  <form method="post" class="row g-3 border-top pt-3"><?= Csrf::field() ?><input type="hidden" name="package" value="<?= e($key) ?>">
    <div class="col-md-4"><label class="form-label">Mata Pelajaran</label>
      <select class="form-select" name="subject_id" required><option value="">Pilih…</option>
        <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-8"><label class="form-label">Kelas Peserta</label><div class="row g-2">
      <?php foreach ($classes as $k): ?><div class="col-6 col-md-4"><label class="form-check border rounded p-2 ps-5 d-block"><input class="form-check-input" type="checkbox" name="class_ids[]" value="<?= (int) $k['id'] ?>"> <?= e($k['name']) ?></label></div><?php endforeach; ?></div></div>
    <?php if ($qn): ?><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="with_exam" value="1" id="we<?= e($key) ?>" checked>
      <label class="form-check-label" for="we<?= e($key) ?>">Sertakan <?= $qn ?> soal ke Bank Soal dan buat kuis CBT (berstatus draf; jadwal diatur di menu Ujian)</label></div></div><?php endif; ?>
    <div class="col-12"><button class="btn btn-primary" <?= empty($subjects) ? 'disabled' : '' ?>><i class="bi bi-download"></i> Pasang Paket</button></div>
  </form>
</div></div>
<?php endforeach; ?>
