<?php
$examId = (int) $exam['id'];
$base = 'guru/exams/' . $examId . '/bermasalah';
$returnQs = http_build_query(array_filter(['class_id' => $class_filter ?: '', 'flag' => $flag_filter, 'q' => $q], fn ($v) => $v !== '' && $v !== null));
$statusLabel = ['in_progress' => 'Mengerjakan', 'submitted' => 'Selesai', 'auto_submitted' => 'Dikumpulkan otomatis', 'locked' => 'Terkunci'];
?>
<?php $cur = 'bermasalah'; include __DIR__ . '/_examnav.php'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
  <div><h1 class="page-title mb-0">Siswa Bermasalah &amp; Reset</h1>
    <div class="text-secondary small"><?= e($exam['title']) ?> • <?= (int) $troubled ?> perlu ditangani dari <?= (int) $total ?> peserta</div></div>
</div>

<?php if ($batch && $batch['rows']): ?>
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div><i class="bi bi-key-fill"></i> <strong>Password baru siswa (hanya tampil di sini):</strong>
    <?php foreach (array_slice($batch['rows'], 0, 12) as $r): ?><div class="small"><?= e($r['name']) ?> — <code><?= e($r['username']) ?></code> / <code><?= e($r['password']) ?></code></div><?php endforeach; ?>
    <?php if (count($batch['rows']) > 12): ?><div class="small text-secondary">… dan <?= count($batch['rows']) - 12 ?> lainnya (lihat kartu / unduhan)</div><?php endif; ?></div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-sm btn-primary" href="<?= url('kartu?src=batch&variant=login&exam_id=' . $examId) ?>"><i class="bi bi-person-vcard"></i> Cetak kartu</a>
    <a class="btn btn-sm btn-success" href="<?= url('admin/users/import/akun') ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    <form method="post" action="<?= url('kartu/bersihkan') ?>" class="m-0"><?= Csrf::field() ?><input type="hidden" name="back" value="/<?= e($base) ?>"><button class="btn btn-sm btn-outline-danger">Sembunyikan</button></form>
  </div>
</div>
<?php endif; ?>

<div class="card shadow-soft mb-3"><div class="card-body py-3">
  <div class="fw-semibold mb-2">Apa yang harus dipilih?</div>
  <div class="row g-2 small">
    <div class="col-md-4"><div class="border rounded p-2 h-100"><span class="badge text-bg-success mb-1">Pulihkan &amp; Lanjutkan</span><br>Untuk siswa yang terkunci, HP/laptop mati, browser tertutup, atau tidak sengaja mengumpulkan. <strong>Jawaban tetap</strong>, waktu ditambah, login di perangkat mana pun bisa lanjut.</div></div>
    <div class="col-md-4"><div class="border rounded p-2 h-100"><span class="badge text-bg-danger mb-1">Mulai dari Awal</span><br>Menghapus percobaan terakhir <strong>beserta jawaban &amp; fotonya</strong> agar siswa mengulang dari soal pertama. Hanya guru/admin.</div></div>
    <div class="col-md-4"><div class="border rounded p-2 h-100"><span class="badge text-bg-primary mb-1">Reset Password</span><br>Untuk siswa yang lupa password / tidak bisa login. Password baru tampil sekali di atas halaman ini.</div></div>
  </div>
</div></div>

<div class="alert alert-light border small py-2"><i class="bi bi-info-circle"></i> Setelah <strong>Pulihkan &amp; Lanjutkan</strong>, minta siswa <strong>login lagi &rarr; buka ujian &rarr; masukkan token</strong> (token saat ini: <code><?= e(current_exam_token($exam)) ?></code>). Mereka melanjutkan di soal yang sama; perangkat lama otomatis dilepas.</div>
<div class="card shadow-soft"><div class="card-body">
  <form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><select class="form-select form-select-sm" name="flag" onchange="this.form.submit()">
      <option value="" <?= $flag_filter === '' ? 'selected' : '' ?>>Yang bermasalah (<?= (int) $troubled ?>)</option>
      <option value="semua" <?= $flag_filter === 'semua' ? 'selected' : '' ?>>Semua peserta (<?= (int) $total ?>)</option>
      <?php foreach ($flag_defs as $k => [$lbl]): ?><option value="<?= e($k) ?>" <?= $flag_filter === $k ? 'selected' : '' ?>><?= e($lbl) ?> (<?= (int) $counts[$k] ?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-md-3"><select class="form-select form-select-sm" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas</option>
      <?php foreach ($classes as $cid => $cn): ?><option value="<?= (int) $cid ?>" <?= $class_filter === (int) $cid ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIS…"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Cari</button></div>
  </form>

  <form method="post" action="<?= url($base) ?>" id="troubleForm">
    <?= Csrf::field() ?><input type="hidden" name="return_qs" value="<?= e($returnQs) ?>">
    <div class="border rounded bg-light p-2 mb-3">
      <div class="row g-2 align-items-end">
        <div class="col-auto"><label class="form-label small mb-0">Tambah waktu (menit)</label><input class="form-control form-control-sm" type="number" name="minutes" min="1" max="240" value="15" style="width:90px"></div>
        <div class="col-auto"><label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="reset_violations" value="1" checked> Nolkan hitungan pelanggaran</label>
          <label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="include_submitted" value="1"> Sertakan yang sudah mengumpulkan normal</label></div>
        <div class="col-auto d-flex flex-wrap gap-2">
          <button class="btn btn-sm btn-success" name="action" value="resume" data-need="1"><i class="bi bi-play-circle"></i> Pulihkan &amp; Lanjutkan</button>
          <?php if ($can_restart): ?><button class="btn btn-sm btn-danger" name="action" value="restart" data-need="1" data-confirm="Hapus percobaan terakhir siswa terpilih beserta SEMUA jawabannya? Tindakan ini tidak bisa dibatalkan."><i class="bi bi-arrow-counterclockwise"></i> Mulai dari Awal</button><?php endif; ?>
        </div>
      </div>
      <details class="mt-2"><summary class="small text-primary" style="cursor:pointer">Reset password siswa terpilih…</summary>
        <div class="row g-2 align-items-end mt-1">
          <div class="col-auto"><select class="form-select form-select-sm" name="pw_mode" id="tpwMode"><option value="acak">Acak 8 karakter</option><option value="seragam">Seragam</option></select></div>
          <div class="col-auto d-none" id="tpwShared"><input class="form-control form-control-sm" name="shared_password" placeholder="min. 8 karakter" autocomplete="off"></div>
          <div class="col-auto"><label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="must_change" value="1"> Wajib ganti saat login</label></div>
          <div class="col-auto"><button class="btn btn-sm btn-primary" name="action" value="password" data-need="1" data-confirm="Password lama siswa terpilih tidak akan berlaku lagi. Lanjutkan?"><i class="bi bi-key"></i> Reset Password</button></div>
        </div></details>
    </div>

    <div class="table-responsive"><table class="table table-sm align-middle">
      <thead><tr><th style="width:34px"><input type="checkbox" class="form-check-input" id="checkAll"></th><th>Nama</th><th>Kelas</th><th>Status</th><th>Masalah</th><th>Progres</th><th>Pelanggaran</th><th>Aktif terakhir</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-secondary py-4"><?= $flag_filter === '' ? 'Tidak ada siswa bermasalah saat ini 🎉' : 'Tidak ada peserta yang cocok.' ?></td></tr><?php endif; ?>
      <?php foreach ($rows as $st): $L = $st['latest']; $f = $flags[$st['user_id']]; ?>
      <tr>
        <td><input type="checkbox" class="form-check-input row-check" name="ids[]" value="<?= (int) $st['user_id'] ?>"></td>
        <td><a href="<?= url('guru/exams/' . $examId . '/participants/' . $st['user_id']) ?>"><?= e($st['name']) ?></a><div class="small text-secondary"><?= e($st['nis']) ?></div></td>
        <td class="small"><?= e($st['class_name']) ?></td>
        <td class="small"><?= $L ? e($statusLabel[$L['status']] ?? $L['status']) . ' (ke-' . (int) $L['attempt_number'] . ')' : '<span class="text-secondary">Belum mulai</span>' ?></td>
        <td><?php foreach ($f as $k): [$lbl, $cls] = $flag_defs[$k]; ?><span class="badge text-bg-<?= e($cls) ?> me-1"><?= e($lbl) ?></span><?php endforeach; ?><?php if (!$f): ?><span class="text-secondary small">-</span><?php endif; ?></td>
        <td class="small"><?= $L ? (int) ($st['answered'] ?? 0) . '/' . (int) ($st['total_q'] ?? 0) : '-' ?></td>
        <td class="small"><?= $L ? (int) $L['violation_count'] . ($max_violations ? '/' . $max_violations : '') : '-' ?></td>
        <td class="small text-nowrap"><?= $L && $L['last_seen_at'] ? e(local_dt($L['last_seen_at'], 'd-m H:i:s')) : '-' ?></td>
        <td class="text-nowrap">
          <?php if ($L): ?><button class="btn btn-sm btn-outline-success" name="action" value="resume" onclick="setOnly(<?= (int) $st['user_id'] ?>)" title="Pulihkan &amp; lanjutkan"><i class="bi bi-play-circle"></i></button><?php endif; ?>
          <button class="btn btn-sm btn-outline-primary" name="action" value="password" onclick="setOnly(<?= (int) $st['user_id'] ?>); return confirm('Reset password siswa ini?')" title="Reset password"><i class="bi bi-key"></i></button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <input type="hidden" name="only" id="onlyField" value="">
  </form>
</div></div>
<script>
(() => {
  const form = document.getElementById('troubleForm'), only = document.getElementById('onlyField');
  window.setOnly = id => { only.value = id; };
  const all = document.getElementById('checkAll');
  if (all) all.addEventListener('change', () => document.querySelectorAll('.row-check').forEach(c => c.checked = all.checked));
  document.querySelectorAll('[data-need]').forEach(b => b.addEventListener('click', ev => {
    only.value = '';
    if (!document.querySelector('.row-check:checked')) { ev.preventDefault(); alert('Centang minimal satu siswa terlebih dulu.'); return; }
    const m = b.dataset.confirm; if (m && !confirm(m)) ev.preventDefault();
  }));
  const pm = document.getElementById('tpwMode'), sh = document.getElementById('tpwShared');
  if (pm) { const f = () => sh.classList.toggle('d-none', pm.value !== 'seragam'); pm.addEventListener('change', f); f(); }
})();
</script>
