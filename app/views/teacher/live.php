<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <div class="flex-grow-1"><h1 class="page-title mb-0">Peserta Live Ujian <span class="badge text-bg-danger align-middle" id="liveBadge">0</span></h1>
  <div class="text-secondary small">Peserta yang sedang mengerjakan sekarang • diperbarui tiap 6 detik. Klik foto/nama untuk melihat foto &amp; video kamera.</div></div>
  <select class="form-select form-select-sm" id="examFilter" style="width:auto;max-width:280px">
    <option value="0">Semua ujian berjalan</option>
    <?php foreach ($exams as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= (int) $examId === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?></option><?php endforeach; ?>
  </select>
  <input class="form-control form-control-sm" id="liveSearch" placeholder="Cari nama / kelas" style="width:180px">
  <div class="btn-group btn-group-sm" role="group">
    <button class="btn btn-outline-primary active" id="modeList" type="button"><i class="bi bi-list-ul"></i> Daftar</button>
    <button class="btn btn-outline-primary" id="modeGrid" type="button"><i class="bi bi-grid-3x3-gap"></i> Kartu foto</button>
  </div>
</div>

<div id="liveList"></div>

<div class="modal fade" id="liveModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="liveTitle">Detail Peserta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <h2 class="h6">Video terbaru</h2><div id="liveVideo" class="mb-3"></div>
    <h2 class="h6">Foto terbaru</h2><div class="d-flex flex-wrap gap-2 mb-3" id="livePhotos"></div>
    <a class="btn btn-sm btn-outline-dark" id="liveRecAll" href="#" target="_blank"><i class="bi bi-camera-reel"></i> Semua rekaman</a>
    <a class="btn btn-sm btn-outline-primary" id="liveMon" href="#"><i class="bi bi-activity"></i> Monitor ujian ini</a>
  </div>
</div></div></div>

<script>
const liveUrl = <?= json_dumps(url('guru/live-data')) ?>;
const sessBase = <?= json_dumps(url('guru/sessions/')) ?>;
const examBase = <?= json_dumps(url('guru/exams/')) ?>;
let mode = 'list', cache = [];
const esc = t => String(t ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const $ = id => document.getElementById(id);
const getModal = () => bootstrap.Modal.getOrCreateInstance($('liveModal')); // bootstrap dimuat di akhir halaman, jangan dipakai saat skrip ini pertama berjalan

function statusBadge(s) {
  if (s.status === 'locked') return '<span class="badge text-bg-danger">Terkunci</span>';
  return s.online ? '<span class="badge text-bg-success">Online</span>' : '<span class="badge text-bg-secondary">Offline</span>';
}
function thumb(s, size) {
  const u = s.photo_url || s.face_url;
  return u ? `<img src="${u}?t=${Math.floor(Date.now()/6000)}" class="rounded" style="width:${size}px;height:${size}px;object-fit:cover" alt="">`
           : `<div class="rounded bg-light border d-flex align-items-center justify-content-center text-secondary" style="width:${size}px;height:${size}px"><i class="bi bi-camera-video-off"></i></div>`;
}
function remaining(s) {
  const ms = new Date(s.deadline_at.replace(' ', 'T') + 'Z') - Date.now();
  if (isNaN(ms)) return '';
  if (ms <= 0) return 'waktu habis';
  const m = Math.floor(ms / 60000);
  return m + ' mnt lagi';
}
function render() {
  const q = $('liveSearch').value.trim().toLowerCase();
  const rows = cache.filter(s => !q || (s.name + ' ' + (s.class || '') + ' ' + (s.nis || '')).toLowerCase().includes(q));
  $('liveBadge').textContent = rows.length;
  const box = $('liveList');
  if (!rows.length) { box.innerHTML = '<div class="alert alert-info">Belum ada peserta yang sedang mengerjakan ujian.</div>'; return; }
  if (mode === 'grid') {
    box.innerHTML = '<div class="row g-3">' + rows.map(s => `
      <div class="col-6 col-md-4 col-xl-3"><div class="card shadow-soft h-100 live-card" data-id="${s.session_id}" style="cursor:pointer">
        <div class="ratio ratio-4x3 bg-dark rounded-top overflow-hidden">${s.photo_url ? `<img src="${s.photo_url}?t=${Math.floor(Date.now()/6000)}" style="object-fit:cover">` : '<div class="d-flex align-items-center justify-content-center text-secondary">Belum ada foto</div>'}</div>
        <div class="card-body p-2 small">
          <div class="fw-semibold text-truncate">${esc(s.name)}</div>
          <div class="text-secondary text-truncate">${esc(s.class || '')} • ${esc(s.exam)}</div>
          <div class="d-flex justify-content-between align-items-center mt-1">${statusBadge(s)}<span>${s.answered}/${s.total}</span>${s.violations ? `<span class="text-danger">⚠ ${s.violations}</span>` : ''}${s.video_url ? '<span title="Ada rekaman video"><i class="bi bi-camera-reel-fill"></i></span>' : ''}</div>
        </div></div></div>`).join('') + '</div>';
  } else {
    box.innerHTML = `<div class="card shadow-soft"><div class="card-body"><div class="table-responsive"><table class="table align-middle table-sm">
      <thead><tr><th>Foto</th><th>Peserta</th><th>Kelas</th><th>Ujian</th><th>Progres</th><th>Status</th><th>Pelanggaran</th><th>Sisa</th><th></th></tr></thead><tbody>` +
      rows.map(s => `<tr class="live-card" data-id="${s.session_id}" style="cursor:pointer">
        <td>${thumb(s, 48)}</td>
        <td><div class="fw-semibold">${esc(s.name)}</div><div class="small text-secondary">${esc(s.nis || '')}${s.attempt > 1 ? ' • percobaan ' + s.attempt : ''}</div></td>
        <td>${esc(s.class || '')}</td><td>${esc(s.exam)}</td>
        <td style="min-width:110px"><div class="progress" style="height:8px"><div class="progress-bar" style="width:${s.total ? Math.round(s.answered / s.total * 100) : 0}%"></div></div><span class="small">${s.answered}/${s.total}</span></td>
        <td>${statusBadge(s)}</td><td>${s.violations ? `<span class="badge text-bg-danger">${s.violations}</span>` : '0'}</td>
        <td class="small">${remaining(s)}</td>
        <td class="text-nowrap">${s.video_url ? '<span class="badge text-bg-dark"><i class="bi bi-camera-reel-fill"></i> video</span> ' : ''}${s.gps_url ? `<a href="${s.gps_url}" target="_blank" rel="noopener" onclick="event.stopPropagation()"><i class="bi bi-geo-alt"></i></a>` : ''}</td>
      </tr>`).join('') + '</tbody></table></div></div></div>';
  }
  box.querySelectorAll('.live-card').forEach(el => el.addEventListener('click', () => openDetail(+el.dataset.id)));
}
async function openDetail(id) {
  const s = cache.find(x => x.session_id === id); if (!s) return;
  $('liveTitle').textContent = s.name + ' — ' + s.exam;
  $('liveRecAll').href = sessBase + id + '/recordings';
  $('liveMon').href = examBase + s.exam_id + '/monitor';
  $('liveVideo').innerHTML = '<span class="text-secondary small">Memuat...</span>'; $('livePhotos').innerHTML = '';
  getModal().show();
  try {
    const data = await (await fetch(sessBase + id + '/camera-log')).json();
    const v = (data.videos || [])[0];
    $('liveVideo').innerHTML = v
      ? `<div class="small text-secondary mb-1">Segmen #${v.segment} • ${v.size_kb} KB • ${v.has_audio ? 'dengan audio' : 'tanpa audio'}</div><video controls autoplay muted playsinline class="w-100 rounded bg-dark" style="max-height:320px" src="${v.url}"></video>`
      : (s.camera ? '<span class="text-secondary small">Belum ada segmen video terunggah (video dikirim per segmen beberapa menit sekali).</span>' : '<span class="text-secondary small">Ujian ini tidak memakai kamera.</span>');
    $('livePhotos').innerHTML = (data.photos || []).length ? data.photos.map(p => `<img src="${p.url}" class="rounded" style="height:110px;object-fit:cover" title="${esc(p.captured_at)}">`).join('') : '<span class="text-secondary small">Belum ada foto.</span>';
  } catch (e) { $('liveVideo').innerHTML = '<span class="text-danger small">Gagal memuat data kamera.</span>'; }
}
async function refresh() {
  try {
    const res = await fetch(liveUrl + '?exam_id=' + $('examFilter').value);
    cache = (await res.json()).sessions || [];
    if (!document.querySelector('#liveModal.show')) render(); else $('liveBadge').textContent = cache.length;
  } catch (e) { $('liveList').innerHTML = '<div class="alert alert-danger">Gagal memuat data peserta live. Muat ulang halaman; bila berulang, periksa log error server.</div>'; }
}
$('examFilter').addEventListener('change', refresh);
$('liveSearch').addEventListener('input', render);
$('modeList').addEventListener('click', () => { mode = 'list'; $('modeList').classList.add('active'); $('modeGrid').classList.remove('active'); render(); });
$('modeGrid').addEventListener('click', () => { mode = 'grid'; $('modeGrid').classList.add('active'); $('modeList').classList.remove('active'); render(); });
refresh(); setInterval(refresh, 6000);
</script>
