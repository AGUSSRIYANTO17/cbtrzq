<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="page-title mb-0">Administrasi Ujian</h1>
  <div class="text-secondary small">Dokumen pelaksanaan ujian berkop sekolah: daftar hadir, berita acara, kartu peserta, dan daftar siswa belum ujian.</div></div>
  <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= url('belum-ujian') ?>"><i class="bi bi-person-x"></i> Semua yang Belum Ujian</a>
  <a class="btn btn-outline-secondary" href="<?= url('admin/settings') ?>"><i class="bi bi-image"></i> Atur Kop Surat</a></div>
</div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><select class="form-select" name="subject_id" onchange="this.form.submit()"><option value="">Semua mata pelajaran</option>
    <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $subject_id === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_id === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
</form>
<div class="card shadow-soft"><div class="card-body"><div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Ujian</th><th>Mapel</th><th>Kelas</th><th>Jadwal</th><th>Dokumen</th></tr></thead><tbody>
<?php foreach ($exams as $ex): $b = 'guru/exams/' . $ex['id']; ?>
<tr>
  <td class="fw-semibold"><?= e($ex['title']) ?><div class="small text-secondary"><?= e($ex['category']) ?> • <?= e($ex['semester']) ?></div></td>
  <td><?= e($ex['subject_name']) ?></td>
  <td class="small"><?= e((string) ($ex['class_names'] ?? '-')) ?></td>
  <td class="small text-nowrap"><?= $ex['start_at'] ? e(local_dt($ex['start_at'], 'd-m-Y H:i')) : '-' ?></td>
  <td class="text-nowrap">
    <a class="btn btn-sm btn-outline-primary" href="<?= url($b . '/daftar-hadir') ?>"><i class="bi bi-card-checklist"></i> Daftar Hadir</a>
    <a class="btn btn-sm btn-outline-primary" href="<?= url($b . '/berita-acara') ?>"><i class="bi bi-file-earmark-text"></i> Berita Acara</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('kartu?exam_id=' . $ex['id']) ?>"><i class="bi bi-person-vcard"></i> Kartu</a>
    <a class="btn btn-sm btn-outline-danger" href="<?= url('belum-ujian?exam_id=' . $ex['id']) ?>"><i class="bi bi-person-x"></i> Belum Ujian</a>
  </td>
</tr>
<?php endforeach; if (!$exams): ?><tr><td colspan="5" class="text-center text-secondary py-4">Belum ada ujian yang cocok.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
