<div class="camera-grid-toolbar mb-2">
  <h1 class="page-title mb-0 flex-grow-1">Wall Kamera — <?= e($exam['title']) ?></h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= url('guru/exams/' . $exam['id'] . '/monitor') ?>"><i class="bi bi-list-ul"></i> Tabel Monitoring</a>
  <label class="d-flex align-items-center gap-2 small mb-0">Kolom:
    <select class="form-select form-select-sm" id="colCount" style="width:auto">
      <?php foreach ([3,4,5,6,8] as $n): ?><option value="<?= $n ?>" <?= $n === 5 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
    </select>
  </label>
</div>
<?php if (!$exam['camera_enabled']): ?>
<div class="alert alert-warning">Kamera pengawasan belum diaktifkan untuk ujian ini. Aktifkan lewat menu Ubah Ujian &rarr; opsi "Aktifkan kamera pengawasan".</div>
<?php endif; ?>
<p class="text-secondary small">Foto diperbarui otomatis tiap peserta (interval sesuai pengaturan server). Klik salah satu kotak untuk melihat foto &amp; rekaman video terbaru peserta tersebut.</p>

<div class="camera-monitor-grid" id="cameraGrid" style="grid-template-columns:repeat(5,1fr)"></div>

<div class="modal fade" id="camLogModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="camLogTitle">Detail Peserta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <h2 class="h6">Wajah Peserta (hasil crop)</h2>
    <div class="d-flex flex-wrap gap-2 mb-3" id="camLogFaces"></div>
    <h2 class="h6">Lokasi GPS</h2>
    <div class="small mb-3" id="camLogGps"></div>
    <h2 class="h6">Foto Terbaru</h2>
    <div class="d-flex flex-wrap gap-2 mb-3" id="camLogPhotos"></div>
    <h2 class="h6 d-flex align-items-center">Segmen Video Terbaru <a class="btn btn-sm btn-outline-dark ms-auto" id="camLogAll" href="#" target="_blank"><i class="bi bi-camera-reel"></i> Putar semua rekaman</a></h2>
    <div id="camLogVideos"></div>
  </div>
</div></div></div>

<script>
const wallDataUrl = <?= json_dumps(url('guru/exams/' . $exam['id'] . '/camera-wall-data')) ?>;
const camLogUrlBase = <?= json_dumps(url('guru/sessions/')) ?>;
const grid = document.getElementById('cameraGrid');
const colSelect = document.getElementById('colCount');
colSelect.addEventListener('change', () => { grid.style.gridTemplateColumns = `repeat(${colSelect.value}, 1fr)`; });

const camLogModalEl = document.getElementById('camLogModal');
const camLogModal = { show: () => bootstrap.Modal.getOrCreateInstance(camLogModalEl).show() };

async function openCamLog(sessionId, name) {
  document.getElementById('camLogTitle').textContent = 'Detail Peserta — ' + name;
  document.getElementById('camLogPhotos').innerHTML = '<span class="text-secondary small">Memuat...</span>';
  document.getElementById('camLogFaces').innerHTML = '';
  document.getElementById('camLogGps').innerHTML = '';
  document.getElementById('camLogVideos').innerHTML = '';
  document.getElementById('camLogAll').href = camLogUrlBase + sessionId + '/recordings';
  camLogModal.show();
  const res = await fetch(camLogUrlBase + sessionId + '/camera-log');
  const data = await res.json();
  const photosEl = document.getElementById('camLogPhotos');
  photosEl.innerHTML = '';
  data.photos.forEach(p => {
    const img = document.createElement('img');
    img.src = p.url; img.className = 'rounded'; img.style.cssText = 'height:110px;object-fit:cover';
    img.title = p.captured_at;
    photosEl.appendChild(img);
  });
  if (!data.photos.length) photosEl.innerHTML = '<span class="text-secondary small">Belum ada foto.</span>';
  const facesEl = document.getElementById('camLogFaces');
  facesEl.innerHTML = '';
  (data.faces || []).forEach(p => {
    const a = document.createElement('a');
    a.href = p.url; a.target = '_blank';
    const img = document.createElement('img');
    img.src = p.url; img.className = 'rounded border'; img.style.cssText = 'height:84px;width:84px;object-fit:cover';
    img.title = p.captured_at + (p.score !== null ? ' • skor ' + p.score : '');
    a.appendChild(img); facesEl.appendChild(a);
  });
  if (!(data.faces || []).length) facesEl.innerHTML = '<span class="text-secondary small">Belum ada crop wajah (wajah belum terdeteksi atau detektor tidak tersedia di browser peserta).</span>';
  const gpsEl = document.getElementById('camLogGps');
  gpsEl.innerHTML = (data.gps || []).length
    ? data.gps.map(g => `<div><a href="${g.url}" target="_blank" rel="noopener"><i class="bi bi-geo-alt"></i> ${g.label}</a> <span class="text-secondary">• ${g.source}${g.accuracy !== null ? ' • ±' + g.accuracy + ' m' : ''} • ${g.at} UTC</span></div>`).join('')
    : '<span class="text-secondary">Belum ada lokasi tersimpan untuk sesi ini.</span>';
  const videosEl = document.getElementById('camLogVideos');
  if (!data.videos.length) {
    videosEl.innerHTML = '<span class="text-secondary small">Belum ada segmen video.</span>';
  } else {
    data.videos.forEach(v => {
      const wrap = document.createElement('div');
      wrap.className = 'mb-3';
      wrap.innerHTML = `<div class="small text-secondary mb-1">Segmen #${v.segment} • ${v.size_kb} KB • ${v.has_audio ? 'dengan audio' : 'tanpa audio'}</div>
        <video controls preload="none" class="w-100 rounded bg-dark" style="max-height:260px" src="${v.url}"></video>`;
      videosEl.appendChild(wrap);
    });
  }
}

function renderCell(s) {
  const cell = document.createElement('div');
  cell.className = 'camera-monitor-cell' + (!s.online ? ' cam-offline' : '') + (s.violation_count > 0 ? ' cam-flag' : '');
  cell.style.cursor = 'pointer';
  cell.title = 'Klik untuk detail';
  if (s.photo_url) {
    cell.innerHTML = `<img src="${s.photo_url}?t=${Date.now()}" alt="${s.name}">`;
  } else {
    cell.innerHTML = '<span>Belum ada foto</span>';
  }
  const label = document.createElement('div');
  label.className = 'cam-cell-label';
  label.innerHTML = `<span class="cam-name">${s.name}${s.class ? ' • ' + s.class : ''}</span><span>${s.violation_count > 0 ? '⚠ ' + s.violation_count : (s.online ? 'Online' : 'Offline')}</span>`;
  cell.appendChild(label);
  // Crop wajah terbaru sebagai avatar kecil, plus penanda bila wajah tidak terdeteksi / lokasi tersedia
  if (s.face_url) {
    const face = document.createElement('img');
    face.src = `${s.face_url}?t=${Date.now()}`; face.alt = 'Wajah ' + s.name;
    face.style.cssText = 'position:absolute;top:6px;left:6px;width:44px;height:44px;object-fit:cover;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.5)';
    cell.style.position = 'relative';
    cell.appendChild(face);
  }
  const badges = document.createElement('div');
  badges.style.cssText = 'position:absolute;top:6px;right:6px;display:flex;gap:4px';
  if (s.no_face) badges.insertAdjacentHTML('beforeend', '<span class="badge text-bg-warning" title="Wajah tidak terdeteksi pada foto terbaru">Wajah?</span>');
  if (s.gps_url) badges.insertAdjacentHTML('beforeend', `<a class="badge text-bg-info text-decoration-none" href="${s.gps_url}" target="_blank" rel="noopener" title="Lihat lokasi di peta" onclick="event.stopPropagation()"><i class="bi bi-geo-alt"></i></a>`);
  else if (s.gps_denied) badges.insertAdjacentHTML('beforeend', '<span class="badge text-bg-secondary" title="Izin lokasi ditolak">GPS ✕</span>');
  if (badges.children.length) { cell.style.position = 'relative'; cell.appendChild(badges); }
  cell.addEventListener('click', () => openCamLog(s.session_id, s.name));
  return cell;
}

async function refresh() {
  const res = await fetch(wallDataUrl);
  const data = await res.json();
  grid.innerHTML = '';
  if (!data.sessions.length) {
    grid.innerHTML = '<p class="text-secondary">Belum ada peserta yang sedang mengerjakan ujian ini.</p>';
    return;
  }
  data.sessions.forEach(s => grid.appendChild(renderCell(s)));
}
refresh();
setInterval(refresh, 6000);
</script>
