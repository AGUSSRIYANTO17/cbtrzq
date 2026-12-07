<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card shadow-soft">
      <div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center gap-2">
          <span class="badge text-bg-primary">Ujian</span>
          <span class="badge text-bg-<?= $schedule_state === 'open' ? 'success' : ($schedule_state === 'upcoming' ? 'warning' : 'secondary') ?>"><?= e(schedule_state_label($schedule_state)) ?></span>
        </div>
        <h1 class="page-title mt-2"><?= e($exam['title']) ?></h1>
        <div class="row g-3 my-3">
          <div class="col-md-3"><div class="p-3 bg-light rounded"><strong>Mulai</strong><br><?= e(local_dt($exam['start_at'])) ?></div></div>
          <div class="col-md-3"><div class="p-3 bg-light rounded"><strong>Selesai</strong><br><?= e(local_dt($exam['end_at'])) ?></div></div>
          <div class="col-md-3"><div class="p-3 bg-light rounded"><strong>Durasi</strong><br><?= (int) $exam['duration_minutes'] ?> menit</div></div>
          <div class="col-md-3"><div class="p-3 bg-light rounded"><strong>Soal</strong><br><?= $total_questions ?></div></div>
        </div>
        <div class="alert alert-primary py-2">
          Kesempatan digunakan: <strong><?= $attempts_used ?>/<?= (int) $exam['max_attempts'] ?></strong> •
          Sisa kesempatan: <strong><?= $attempts_remaining ?></strong> •
          Nilai resmi: <strong><?= $exam['attempt_score_mode'] === 'highest' ? 'tertinggi' : 'percobaan terakhir' ?></strong>
        </div>
        <h2 class="h5">Tata Tertib</h2>
        <div class="alert alert-warning"><?= e($exam['instructions'] ?: 'Kerjakan dengan jujur dan jangan berpindah tab.') ?></div>

        <?php if ($attempts): ?>
        <div class="table-responsive mb-4">
          <table class="table table-sm">
            <thead><tr><th>Percobaan</th><th>Status</th><th>Nilai</th><th>Mulai</th></tr></thead>
            <tbody>
              <?php foreach ($attempts as $item): ?>
              <tr>
                <td><?= (int) $item['attempt_number'] ?></td>
                <td><?= e($item['status']) ?></td>
                <td><?= ($exam['show_score'] && $item['submitted_at']) ? e((string) $item['percentage']) : '-' ?></td>
                <td><?= e(local_dt($item['started_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>

        <?php if ($schedule_state === 'upcoming'): ?>
          <div class="alert alert-info">Ujian belum dimulai. Silakan masuk kembali sesuai waktu mulai di atas.</div>
        <?php elseif ($schedule_state === 'expired'): ?>
          <div class="alert alert-danger">Jadwal ujian telah habis. Hubungi guru bila jadwal perlu dibuka kembali.</div>
        <?php elseif (in_array($schedule_state, ['draft', 'disabled'], true)): ?>
          <div class="alert alert-secondary">Ujian belum diaktifkan.</div>
        <?php endif; ?>

        <?php if ($session && $session['status'] === 'in_progress'): ?>
          <div class="alert alert-info">Percobaan <?= (int) $session['attempt_number'] ?> masih aktif. Anda dapat melanjutkan dari browser yang sama, atau ambil alih sesi bila browser lama sudah tidak dapat diakses.</div>
          <form method="post" id="startForm" action="<?= url('siswa/exam/' . $exam['id'] . '/start') ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="device_token" id="deviceToken">
          <input type="hidden" name="gps_lat" class="gps-lat"><input type="hidden" name="gps_lng" class="gps-lng">
          <input type="hidden" name="gps_accuracy" class="gps-acc"><input type="hidden" name="gps_denied" class="gps-denied" value="0">
            <div class="d-grid gap-2">
              <button class="btn btn-success btn-lg" name="resume" value="1">Lanjutkan Percobaan <?= (int) $session['attempt_number'] ?></button>
              <button class="btn btn-outline-danger" name="takeover" value="1" onclick="return confirm('Ambil alih sesi di browser ini? Browser lama akan otomatis terputus.')">Ambil Alih Sesi di Browser Ini</button>
            </div>
          </form>
        <?php elseif ($attempts_used >= $exam['max_attempts']): ?>
          <?php if ($official): ?><a class="btn btn-primary w-100" href="<?= url('siswa/session/' . $official['id'] . '/result') ?>">Lihat Hasil Resmi</a><?php endif; ?>
          <div class="alert alert-secondary mt-3 mb-0">Seluruh kesempatan ujian sudah digunakan.</div>
        <?php else: ?>
        <form method="post" id="startForm" action="<?= url('siswa/exam/' . $exam['id'] . '/start') ?>">
          <?= Csrf::field() ?>
          <input type="hidden" name="device_token" id="deviceToken">
          <input type="hidden" name="gps_lat" class="gps-lat"><input type="hidden" name="gps_lng" class="gps-lng">
          <input type="hidden" name="gps_accuracy" class="gps-acc"><input type="hidden" name="gps_denied" class="gps-denied" value="0">
          <div class="mb-3"><label class="form-label">Token ujian</label>
            <input class="form-control text-uppercase" name="token" autocomplete="off" required <?= $schedule_state !== 'open' ? 'disabled' : '' ?>>
          </div>
          <button class="btn btn-primary w-100" <?= $schedule_state !== 'open' ? 'disabled' : '' ?>>
            <?= $attempts_used ? 'Mulai Percobaan ' . ($attempts_used + 1) : 'Mulai Ujian' ?>
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
(() => {
  const key = 'cbt-device-<?= (int) $exam['id'] ?>';
  let token = localStorage.getItem(key);
  if (!token) { token = crypto.randomUUID ? crypto.randomUUID() : String(Math.random()).slice(2); localStorage.setItem(key, token); }
  document.querySelectorAll('#deviceToken').forEach(el => el.value = token);

  // Lokasi peserta saat mulai ujian (tidak memblokir bila ditolak; server hanya mencatat status ditolak)
  const fillGps = (pos, denied) => {
    document.querySelectorAll('form#startForm').forEach(f => {
      const set = (sel, v) => { const el = f.querySelector(sel); if (el) el.value = v; };
      if (pos) {
        set('.gps-lat', pos.coords.latitude); set('.gps-lng', pos.coords.longitude);
        set('.gps-acc', pos.coords.accuracy); set('.gps-denied', '0');
      } else if (denied) {
        set('.gps-denied', '1');
      }
    });
  };
  const gpsOn = <?= gps_mode() !== 'off' ? 'true' : 'false' ?>;
  if (gpsOn && 'geolocation' in navigator) {
    const ask = () => navigator.geolocation.getCurrentPosition(
      pos => fillGps(pos, false),
      err => { if (err && err.code === err.PERMISSION_DENIED) fillGps(null, true); },
      {enableHighAccuracy: true, timeout: 10000, maximumAge: 20000}
    );
    ask();
    setInterval(ask, 25000);
  }
})();
</script>
