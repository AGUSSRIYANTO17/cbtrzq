<?php $badge = ['in_progress' => ['Mengerjakan', 'primary'], 'submitted' => ['Selesai', 'success'], 'auto_submitted' => ['Selesai (otomatis)', 'success'], 'graded' => ['Selesai (dinilai)', 'success'], 'locked' => ['Terkunci', 'danger']]; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div><h1 class="page-title mb-0">Reset Peserta Ujian</h1>
  <div class="text-secondary">Hapus percobaan &amp; jawaban peserta agar dapat mengerjakan ujian dari awal. Data tidak bisa dikembalikan.</div></div>
</div>

<form class="row g-2 mb-3" method="get" action="<?= url('guru/reset-peserta') ?>">
  <div class="col-md-5"><select class="form-select" name="exam_id" onchange="this.form.submit()">
    <option value="">— Pilih ujian —</option>
    <?php foreach ($exams as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= $exam && (int) $exam['id'] === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?><?= $ex['subject_name'] ? ' — ' . e($ex['subject_name']) : '' ?></option><?php endforeach; ?>
  </select></div>
  <?php if ($exam): ?>
  <div class="col-md-2"><select class="form-select" name="class_id"><option value="">Semua kelas</option>
    <?php foreach ($classes as $cid => $cn): ?><option value="<?= (int) $cid ?>" <?= $class_filter === (int) $cid ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">Semua status</option>
    <?php foreach (['in_progress' => 'Mengerjakan', 'locked' => 'Terkunci', 'selesai' => 'Selesai'] as $k => $v): ?><option value="<?= $k ?>" <?= $status_filter === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input class="form-control" name="q" placeholder="Nama / NIS" value="<?= e($search) ?>"></div>
  <div class="col-md-1"><button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i></button></div>
  <?php endif; ?>
</form>

<?php if (!$exam): ?>
  <div class="alert alert-info">Pilih ujian terlebih dahulu. Daftar peserta yang sudah memiliki percobaan akan muncul di sini.</div>
<?php else: ?>
<form method="post" action="<?= url('guru/reset-peserta') ?>" id="resetForm" onsubmit="return confirmReset()">
  <?= Csrf::field() ?><input type="hidden" name="exam_id" value="<?= (int) $exam['id'] ?>">
  <div class="card shadow-soft"><div class="card-body">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
      <strong><?= e($exam['title']) ?></strong>
      <span class="badge text-bg-secondary"><?= count($rows) ?> peserta</span>
      <span class="ms-auto small text-secondary" id="selCount">0 dipilih</span>
      <button class="btn btn-danger btn-sm" id="resetBtn" disabled><i class="bi bi-arrow-counterclockwise"></i> Reset yang dicentang</button>
    </div>
    <div class="input-group input-group-sm mb-2" style="max-width:420px"><span class="input-group-text"><i class="bi bi-search"></i></span>
      <input type="search" class="form-control" id="liveSearch" placeholder="Cari cepat di daftar: nama, NIS, kelas, status…" autocomplete="off">
      <span class="input-group-text small" id="liveCount"></span></div>
    <div class="table-responsive"><table class="table table-sm align-middle" id="resetTable">
      <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="checkAll"></th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Status terakhir</th><th>Percobaan</th><th>Nilai</th><th>Terakhir aktif</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-4">Belum ada peserta yang memiliki percobaan pada ujian ini (atau tidak cocok dengan filter).</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): [$bl, $bc] = $badge[$r['status']] ?? [$r['status'] ?: '-', 'secondary']; ?>
      <tr>
        <td><input type="checkbox" class="form-check-input row-check" name="student_ids[]" value="<?= (int) $r['user_id'] ?>"></td>
        <td><?= e($r['full_name']) ?></td><td><?= e((string) $r['nis']) ?></td><td><?= e((string) $r['class_name']) ?></td>
        <td><span class="badge text-bg-<?= $bc ?>"><?= e($bl) ?></span></td>
        <td><?= (int) $r['attempts'] ?></td>
        <td><?= in_array($r['status'], ['in_progress', 'locked'], true) ? '-' : e(number_format((float) $r['percentage'], 1)) ?></td>
        <td class="small text-secondary"><?= e((string) $r['last_seen']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div></div>
</form>
<script>
(() => {
  const checks = () => [...document.querySelectorAll('.row-check')];
  const upd = () => { const n = checks().filter(c => c.checked).length; document.getElementById('selCount').textContent = n + ' dipilih'; document.getElementById('resetBtn').disabled = n === 0; };
  document.getElementById('checkAll').addEventListener('change', e => { checks().filter(c => !c.closest('tr').hidden).forEach(c => c.checked = e.target.checked); upd(); });
  const rowsEls = [...document.querySelectorAll('#resetTable tbody tr')].filter(r => r.querySelector('.row-check'));
  const ls = document.getElementById('liveSearch'), lc = document.getElementById('liveCount');
  const norm = x => x.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '');
  const filt = () => {
    const terms = norm(ls.value).split(/\s+/).filter(Boolean); let n = 0;
    rowsEls.forEach(r => { const t = norm(r.textContent); const ok = terms.every(w => t.includes(w)); r.hidden = !ok; if (ok) n++; });
    lc.textContent = ls.value ? n + '/' + rowsEls.length : '';
  };
  ls.addEventListener('input', filt);
  checks().forEach(c => c.addEventListener('change', upd));
  window.confirmReset = () => confirm('Reset ' + checks().filter(c => c.checked).length + ' peserta? Semua percobaan, jawaban, foto, dan rekaman kamera mereka pada ujian ini DIHAPUS PERMANEN.');
})();
</script>
<?php endif; ?>
