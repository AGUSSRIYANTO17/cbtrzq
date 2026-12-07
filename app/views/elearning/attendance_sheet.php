<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id'] . '/attendance') ?>"><i class="bi bi-arrow-left"></i> Presensi</a>
<h1 class="page-title mb-1"><?= e($session['title']) ?></h1>
<div class="text-secondary small mb-3"><?= e($course['title']) ?> • <?= e(date('d-m-Y', strtotime($session['meeting_date']))) ?></div>
<form method="post" action="<?= url('elearning/attendance/' . $session['id']) ?>"><?= Csrf::field() ?>
<div class="d-flex gap-2 mb-2"><button type="button" class="btn btn-sm btn-outline-success" onclick="document.querySelectorAll('input[value=H]').forEach(r=>r.checked=true)">Semua Hadir</button>
  <button class="btn btn-sm btn-primary ms-auto"><i class="bi bi-save"></i> Simpan Presensi</button></div>
<div class="card shadow-soft"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
  <thead class="table-light"><tr><th>Nama</th><th>Kelas</th><th class="text-center">H</th><th class="text-center">S</th><th class="text-center">I</th><th class="text-center">A</th><th>Catatan</th></tr></thead><tbody>
  <?php if (!$students): ?><tr><td colspan="7" class="text-secondary py-3">Tidak ada siswa aktif di kelas peserta.</td></tr><?php endif; ?>
  <?php foreach ($students as $s): $cur = $existing[(int) $s['id']]['status'] ?? 'H'; ?>
  <tr><td><?= e($s['full_name']) ?></td><td><?= e($s['class_name']) ?></td>
    <?php foreach (['H', 'S', 'I', 'A'] as $k): ?><td class="text-center"><input class="form-check-input" type="radio" name="status[<?= (int) $s['id'] ?>]" value="<?= $k ?>" <?= $cur === $k ? 'checked' : '' ?>></td><?php endforeach; ?>
    <td><input class="form-control form-control-sm" name="note[<?= (int) $s['id'] ?>]" maxlength="200" value="<?= e((string) ($existing[(int) $s['id']]['note'] ?? '')) ?>"></td></tr>
  <?php endforeach; ?></tbody>
</table></div></div></form>
