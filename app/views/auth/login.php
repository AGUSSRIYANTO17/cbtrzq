<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login | <?= e(config_val('app_name', 'RZQ EXAM')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('static/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="login-shell">
  <div class="card login-card shadow-lg">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <img class="agustech-logo agustech-logo-login mb-3" style="max-width:96px" src="<?= app_logo_url() ?>" alt="Logo">
        <p class="text-secondary mt-2 mb-0">Platform ujian digital terintegrasi untuk sekolah.</p>
      </div>
      <?php foreach (pull_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
      <?php if (!empty($license_notice)): ?>
      <div class="alert alert-danger py-2 px-3 small mb-3"><?= e($license_notice) ?></div>
      <?php endif; ?>
      <?php $require_gps = $gps_mode === 'required'; $gps_on = $gps_mode !== 'off'; ?>
      <?php if ($gps_on): ?>
      <div id="gpsStatus" class="alert alert-<?= $require_gps ? 'warning' : 'secondary' ?> py-2 px-3 small mb-3 d-flex align-items-center gap-2">
        <span class="spinner-border spinner-border-sm" id="gpsSpinner" role="status"></span>
        <span id="gpsStatusText"><?= $require_gps ? 'Meminta izin lokasi (GPS)... wajib diizinkan untuk bisa login.' : 'Meminta izin lokasi (GPS)... bersifat opsional, Anda tetap bisa login tanpa lokasi.' ?></span>
      </div>
      <?php endif; ?>
      <form method="post" id="loginForm" action="<?= url('login') ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="gps_lat" id="gpsLat">
        <input type="hidden" name="gps_lng" id="gpsLng">
        <input type="hidden" name="gps_accuracy" id="gpsAccuracy">
        <input type="hidden" name="gps_denied" id="gpsDenied" value="0">
        <div class="mb-3"><label class="form-label">Username / NIS</label><input class="form-control form-control-lg" name="username" required autofocus autocomplete="username"></div>
        <div class="mb-4"><label class="form-label">Password</label><input class="form-control form-control-lg" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary btn-lg w-100" id="loginSubmitBtn" type="submit" <?= $require_gps ? 'disabled' : '' ?>><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
      </form>
      <div class="login-product-meta text-center small text-secondary mt-4">
        <?= e(config_val('app_name', 'RZQ EXAM')) ?> (versi PHP)
      </div>
    </div>
  </div>
</div>
<?php if ($gps_on): ?>
<script>
(function () {
  const REQUIRED = <?= $require_gps ? 'true' : 'false' ?>;
  const statusBox = document.getElementById('gpsStatus');
  const statusText = document.getElementById('gpsStatusText');
  const spinner = document.getElementById('gpsSpinner');
  const submitBtn = document.getElementById('loginSubmitBtn');
  const latField = document.getElementById('gpsLat');
  const lngField = document.getElementById('gpsLng');
  const accField = document.getElementById('gpsAccuracy');
  const deniedField = document.getElementById('gpsDenied');

  function setStatus(kind, text, enableSubmit) {
    statusBox.className = 'alert alert-' + kind + ' py-2 px-3 small mb-3 d-flex align-items-center gap-2';
    spinner.style.display = 'none';
    statusText.textContent = text;
    submitBtn.disabled = !enableSubmit;
  }

  if (!('geolocation' in navigator)) {
    deniedField.value = '1';
    if (REQUIRED) setStatus('danger', 'Perangkat/browser ini tidak mendukung GPS. Gunakan browser lain yang mendukung lokasi untuk login.', false);
    else setStatus('secondary', 'Perangkat/browser ini tidak mendukung GPS. Anda tetap dapat login.', true);
  } else {
    navigator.geolocation.getCurrentPosition(
      function (pos) {
        latField.value = pos.coords.latitude;
        lngField.value = pos.coords.longitude;
        accField.value = pos.coords.accuracy || '';
        deniedField.value = '0';
        setStatus('success', 'Lokasi berhasil diambil. Silakan login.', true);
      },
      function () {
        deniedField.value = '1';
        if (REQUIRED) setStatus('warning', 'Izin lokasi ditolak. Login ditolak bila lokasi tidak diizinkan.', true);
        else setStatus('secondary', 'Izin lokasi tidak diberikan. Anda tetap dapat login.', true);
      },
      { enableHighAccuracy: true, timeout: 10000 }
    );
  }
})();
</script>
<?php endif; ?>
</body>
</html>
