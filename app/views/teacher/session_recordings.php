<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
  <h1 class="page-title mb-0 flex-grow-1">Rekaman Ujian — <?= e($student['full_name']) ?><?= $student['nis'] ? ' (' . e($student['nis']) . ')' : '' ?></h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= url('guru/exams/' . $exam['id'] . '/monitor') ?>"><i class="bi bi-arrow-left"></i> Monitoring</a>
</div>
<p class="text-secondary small"><?= e($exam['title']) ?> • Percobaan <?= (int) $session['attempt_number'] ?> • <?= count($videos) ?> segmen. Waktu ditampilkan dalam waktu lokal. Segmen diputar berurutan secara otomatis.</p>

<?php if (!$videos): ?>
  <div class="alert alert-warning">Belum ada rekaman tersimpan untuk sesi ini. Rekaman hanya tersimpan bila kamera pengawasan aktif di ujian dan peserta mengizinkan kamera.</div>
<?php else: ?>
<?php $totalMb = array_sum(array_map(fn ($v) => (int) $v['size_bytes'], $videos)) / 1048576; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card shadow-soft"><div class="card-body">
      <video id="player" controls autoplay playsinline class="w-100 rounded bg-dark" style="max-height:62vh"></video>
      <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
        <button class="btn btn-sm btn-outline-secondary" id="prevBtn"><i class="bi bi-skip-backward"></i></button>
        <button class="btn btn-sm btn-outline-secondary" id="nextBtn"><i class="bi bi-skip-forward"></i></button>
        <label class="small ms-2 mb-0">Kecepatan
          <select class="form-select form-select-sm d-inline-block w-auto" id="speed"><option>0.5</option><option selected>1</option><option>1.5</option><option>2</option><option>4</option></select></label>
        <span class="small text-secondary ms-auto" id="nowInfo"></span>
      </div>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-soft"><div class="card-body">
      <div class="small text-secondary mb-2">Total <?= count($videos) ?> segmen • <?= number_format($totalMb, 1, ',', '.') ?> MB</div>
      <div class="list-group" id="segList" style="max-height:62vh;overflow:auto">
        <?php foreach ($videos as $i => $v): ?>
        <div class="list-group-item list-group-item-action d-flex align-items-center gap-2 seg-item" data-i="<?= $i ?>" role="button">
          <span class="badge text-bg-dark">#<?= (int) $v['segment_index'] ?></span>
          <span class="flex-grow-1 small"><?= e($v['started_at'] ? local_dt($v['started_at']) : '-') ?><br><span class="text-secondary"><?= round($v['size_bytes'] / 1024) ?> KB • <?= $v['has_audio'] ? 'audio' : 'tanpa audio' ?></span></span>
          <a class="btn btn-sm btn-outline-primary" title="Unduh" href="<?= url('guru/camera/video/' . $v['id']) ?>?dl=1" onclick="event.stopPropagation()"><i class="bi bi-download"></i></a>
        </div>
        <?php endforeach; ?>
      </div>
    </div></div>
  </div>
</div>
<script>
(() => {
  const segs = <?= json_dumps(array_map(fn ($v) => [
      'url' => url('guru/camera/video/' . $v['id']), 'n' => (int) $v['segment_index'], 'at' => $v['started_at'] ? local_dt($v['started_at']) : '',
  ], $videos)) ?>;
  const player = document.getElementById('player');
  const items = [...document.querySelectorAll('.seg-item')];
  let cur = 0;
  const play = i => {
    if (i < 0 || i >= segs.length) return;
    cur = i;
    player.src = segs[i].url;
    player.playbackRate = Number(document.getElementById('speed').value);
    player.play().catch(() => {});
    items.forEach((el, k) => el.classList.toggle('active', k === i));
    items[i].scrollIntoView({block: 'nearest'});
    document.getElementById('nowInfo').textContent = 'Segmen #' + segs[i].n + ' • ' + segs[i].at + ' (' + (i + 1) + '/' + segs.length + ')';
  };
  player.addEventListener('ended', () => play(cur + 1));
  player.addEventListener('loadedmetadata', () => { player.playbackRate = Number(document.getElementById('speed').value); });
  items.forEach((el, k) => el.addEventListener('click', () => play(k)));
  document.getElementById('prevBtn').addEventListener('click', () => play(cur - 1));
  document.getElementById('nextBtn').addEventListener('click', () => play(cur + 1));
  document.getElementById('speed').addEventListener('change', e => { player.playbackRate = Number(e.target.value); });
  play(0);
})();
</script>
<?php endif; ?>
