<h1 class="page-title mb-1">Monitoring — <?= e($exam['title']) ?></h1>
<p class="text-secondary">Token saat ini: <code><?= e(current_exam_token($exam)) ?></code> • Diperbarui otomatis setiap 5 detik.
<?php if ($exam['camera_enabled']): ?> • <a href="<?= url('guru/exams/' . $exam['id'] . '/camera-wall') ?>"><i class="bi bi-camera-video-fill"></i> Buka Wall Kamera</a><?php endif; ?>
 • <a href="<?= url('guru/exams/' . $exam['id'] . '/bermasalah') ?>"><i class="bi bi-tools"></i> Siswa Bermasalah / Reset</a>
</p>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle" id="monitorTable">
<thead><tr><th>Siswa</th><th>Kelas</th><th>Percobaan</th><th>Status</th><th>Online</th><th>Nilai</th><th>Pelanggaran</th><th>Aksi</th></tr></thead>
<tbody id="monitorBody"><tr><td colspan="8" class="text-center text-secondary">Memuat...</td></tr></tbody>
</table></div>
</div></div>

<template id="rowTemplate">
<tr>
  <td class="c-name"></td><td class="c-class"></td><td class="c-attempt"></td><td class="c-status"></td>
  <td class="c-online"></td><td class="c-score"></td><td class="c-violation"></td>
  <td class="d-flex flex-wrap gap-1">
    <form method="post" class="d-inline sess-action"><input type="hidden" name="action" value="warn"><button class="btn btn-sm btn-outline-warning">Peringatkan</button></form>
    <form method="post" class="d-inline sess-action" onsubmit="return prepMinutes(this,'add_time')"><input type="hidden" name="action" value="add_time"><button class="btn btn-sm btn-outline-secondary">+Waktu</button></form>
    <form method="post" class="d-inline sess-action" onsubmit="return prepMinutes(this,'reopen')"><input type="hidden" name="action" value="reopen"><button class="btn btn-sm btn-outline-info">Buka Lagi</button></form>
    <form method="post" class="d-inline sess-action" onsubmit="return prepMinutes(this,'reset_access')"><input type="hidden" name="action" value="reset_access"><button class="btn btn-sm btn-outline-primary">Reset Akses</button></form>
    <form method="post" class="d-inline sess-action" onsubmit="return confirm('Kunci sesi ini?')"><input type="hidden" name="action" value="lock"><button class="btn btn-sm btn-outline-dark">Kunci</button></form>
    <form method="post" class="d-inline sess-action" onsubmit="return confirm('Kumpulkan paksa jawaban siswa ini?')"><input type="hidden" name="action" value="force_submit"><button class="btn btn-sm btn-outline-danger">Kumpulkan Paksa</button></form>
    <a class="btn btn-sm btn-outline-success c-grade" href="#">Nilai Uraian</a>
    <?php if ($exam['camera_enabled']): ?><a class="btn btn-sm btn-outline-dark c-rec" href="#"><i class="bi bi-camera-reel"></i> Rekaman</a><?php endif; ?>
  </td>
</tr>
</template>

<script>
const monitorUrl = <?= json_dumps(url('guru/exams/' . $exam['id'] . '/monitor-data')) ?>;
const actionUrlBase = <?= json_dumps(url('guru/sessions/')) ?>;
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const returnTo = window.location.pathname;

function prepMinutes(form, action) {
  const label = action === 'add_time' ? 'Tambah berapa menit?' : 'Berapa menit tambahan waktu?';
  const minutes = prompt(label, '10');
  if (minutes === null) return false;
  const input = document.createElement('input');
  input.type = 'hidden'; input.name = 'minutes'; input.value = minutes;
  form.appendChild(input);
  return confirm('Terapkan tindakan ini?');
}

async function refresh() {
  const res = await fetch(monitorUrl, { headers: { 'X-Requested-With': 'fetch' } });
  const data = await res.json();
  const tpl = document.getElementById('rowTemplate');
  const body = document.getElementById('monitorBody');
  body.innerHTML = '';
  if (!data.sessions.length) { body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary">Belum ada peserta.</td></tr>'; return; }
  data.sessions.forEach(s => {
    const row = tpl.content.cloneNode(true);
    row.querySelector('.c-name').textContent = s.name;
    row.querySelector('.c-class').textContent = s.class || '-';
    row.querySelector('.c-attempt').textContent = s.attempt;
    row.querySelector('.c-status').textContent = s.status;
    row.querySelector('.c-online').innerHTML = s.online ? '<span class="badge text-bg-success">Online</span>' : '<span class="badge text-bg-secondary">Offline</span>';
    row.querySelector('.c-score').textContent = s.percentage;
    row.querySelector('.c-violation').textContent = s.violation_count;
    row.querySelector('.c-grade').href = actionUrlBase + s.id + '/grade';
    const rec = row.querySelector('.c-rec'); if (rec) rec.href = actionUrlBase + s.id + '/recordings';
    row.querySelectorAll('.sess-action').forEach(form => {
      form.action = actionUrlBase + s.id + '/action';
      const csrfInput = document.createElement('input'); csrfInput.type = 'hidden'; csrfInput.name = 'csrf_token'; csrfInput.value = csrf;
      const retInput = document.createElement('input'); retInput.type = 'hidden'; retInput.name = 'return_to'; retInput.value = returnTo;
      form.appendChild(csrfInput); form.appendChild(retInput);
    });
    body.appendChild(row);
  });
}
refresh();
setInterval(refresh, 5000);
</script>
