<?php
$student = Database::one('SELECT u.full_name, s.nis, c.name AS class_name FROM users u
  LEFT JOIN students s ON s.user_id = u.id LEFT JOIN classes c ON c.id = s.class_id WHERE u.id = :id', ['id' => $session['student_id']]);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<title><?= e($exam['title']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic&family=Noto+Sans+JP&family=Noto+Sans+SC&family=Noto+Sans+KR&display=swap" rel="stylesheet">
<link href="<?= url('static/css/app.css') ?>" rel="stylesheet">
<style>.category-table th,.category-table td{vertical-align:middle}.category-cell:hover{background:#eef4ff}.category-pick{cursor:pointer}.category-pick input{width:1.25rem;height:1.25rem;cursor:pointer}.question-rich-content img{max-width:100%;height:auto;border-radius:.5rem}.question-rich-content a{overflow-wrap:anywhere}
.passage-box{border:1px solid #cfe2ff;background:#f6f9ff;border-radius:.6rem;padding:1rem 1.1rem;margin:.9rem 0}.passage-box .passage-body{max-height:46vh;overflow:auto;line-height:1.7}.passage-box .passage-body p{margin-bottom:.7rem;text-align:justify}.passage-box img{max-width:100%;height:auto;border-radius:.5rem}.section-pill{font-size:.75rem}</style>
</head>
<body class="bg-light">
<div class="watermark-layer"><div class="watermark-text"><?= e($student['full_name']) ?> • <?= e($student['nis']) ?> • <?= e($student['class_name']) ?> • <span id="wmTime"></span></div></div>
<div class="container-fluid exam-shell py-2">
<div class="exam-layout">
<main class="exam-main">
<form id="examForm" method="post" action="<?= url('exam-api/session/' . $session['id'] . '/submit') ?>">
<?= Csrf::field() ?>
<?php foreach ($questions as $i => $q): $a = $answers[$q['id']] ?? null; $saved = $answer_values[$q['id']] ?? ''; ?>
 <?php $ps = !empty($q['passage_id']) ? ($passages[(int) $q['passage_id']] ?? null) : null; $secLabel = Toefl::sectionLabel($q['section'] ?? null); ?>
<section class="card shadow-soft question-card" data-index="<?= $i ?>" data-section="<?= e((string) ($q['section'] ?? '')) ?>" data-question-id="<?= (int) $q['id'] ?>" data-doubtful="<?= ($a && $a['doubtful']) ? '1' : '0' ?>">
<div class="card-body p-4">
  <div class="d-flex justify-content-between">
    <span><span class="badge text-bg-primary">Soal <?= $i + 1 ?> dari <?= count($questions) ?></span><?php if ($secLabel !== ''): ?> <span class="badge text-bg-info section-pill"><?= e($secLabel) ?></span><?php endif; ?></span>
    <span class="badge text-bg-light"><?= e(question_type_label((string) $q['question_type'])) ?> • Bobot <?= e((string) $q['weight']) ?></span>
  </div>
  <?php if ($ps): ?>
  <div class="passage-box" data-passage-id="<?= (int) $ps['id'] ?>">
    <div class="small fw-semibold text-primary mb-2"><i class="bi bi-<?= $ps['kind'] === 'listening' ? 'headphones' : 'book' ?>"></i> <?= e($ps['title']) ?></div>
    <?php if ($ps['audio_filename']): ?>
    <div class="mb-2 passage-audio-wrap" data-passage-id="<?= (int) $ps['id'] ?>" data-max-plays="<?= (int) $ps['audio_max_plays'] ?>">
      <audio class="w-100 question-audio-player passage-audio" controls preload="none" controlslist="nodownload noplaybackrate" data-question-id="<?= (int) $q['id'] ?>" data-passage-id="<?= (int) $ps['id'] ?>"><source src="<?= media_url('question-audio', $ps['audio_filename']) ?>"></audio>
      <div class="small text-secondary passage-audio-note"><?= (int) $ps['audio_max_plays'] > 0 ? 'Audio hanya dapat diputar ' . (int) $ps['audio_max_plays'] . ' kali.' : '' ?></div>
    </div>
    <?php endif; ?>
    <?php if ($ps['image_filename']): ?><img class="mb-2" style="max-height:340px" src="<?= media_url('passages', $ps['image_filename']) ?>" alt="Gambar wacana"><?php endif; ?>
    <?php if (trim((string) $ps['content']) !== ''): ?><div class="passage-body question-rich-content"><?= passage_html($ps['content']) ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="fs-5 fw-semibold my-3 question-rich-content"><?= RichText::sanitize($q['text']) ?></div>
  <?php if ($q['image_filename']): ?><img class="img-fluid rounded mb-3" style="max-height:360px" src="<?= media_url('questions', $q['image_filename']) ?>" alt="Gambar soal"><?php endif; ?>
  <?php if ($q['audio_filename']): ?>
  <div class="question-audio-box mb-3"><div class="small fw-semibold text-secondary mb-1"><i class="bi bi-headphones"></i> Audio Soal</div>
  <audio class="w-100 question-audio-player" controls preload="none" controlslist="nodownload" data-question-id="<?= (int) $q['id'] ?>"><source src="<?= media_url('question-audio', $q['audio_filename']) ?>"></audio></div>
  <?php endif; ?>

  <?php if (in_array($q['question_type'], ['single_choice', 'true_false'], true)): ?>
    <?php foreach ($option_maps[$q['id']] as $oi => $o): ?>
    <label class="option-box d-flex gap-3 align-items-start">
      <input class="form-check-input answer-input mt-1" type="radio" name="q_<?= (int) $q['id'] ?>" value="<?= e($o['label']) ?>" <?= $saved === $o['label'] ? 'checked' : '' ?>>
      <span><strong><?= chr(65 + $oi) ?>.</strong> <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi><?php if ($o['image_filename']): ?><br><img class="img-fluid rounded mt-2" style="max-height:180px" src="<?= media_url('options', $o['image_filename']) ?>"><?php endif; ?></span>
    </label>
    <?php endforeach; ?>
  <?php elseif ($q['question_type'] === 'multiple_choice'): ?>
    <?php $selected = is_array($saved) ? $saved : []; ?>
    <?php foreach ($option_maps[$q['id']] as $oi => $o): ?>
    <label class="option-box d-flex gap-3">
      <input class="form-check-input answer-input multi-answer" type="checkbox" name="q_<?= (int) $q['id'] ?>" value="<?= e($o['label']) ?>" <?= in_array($o['label'], $selected, true) ? 'checked' : '' ?>>
      <span><strong><?= chr(65 + $oi) ?>.</strong> <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></span>
    </label>
    <?php endforeach; ?>
  <?php elseif ($q['question_type'] === 'matching'): ?>
    <p class="text-secondary">Pilih pasangan yang sesuai untuk setiap pernyataan.</p>
    <?php
    // Hanya baris yang punya teks kiri yang menjadi pernyataan; baris tanpa teks kiri adalah pengecoh
    // (hanya muncul sebagai pilihan di daftar pasangan). Urutan pernyataan mengikuti nomor, sedangkan
    // daftar pasangan diacak stabil per peserta agar urutan pilihan tidak membocorkan kunci.
    $matchRows = array_values(array_filter($option_maps[$q['id']], fn ($o) => trim((string) $o['text']) !== ''));
    usort($matchRows, fn ($a, $b) => (int) $a['position'] <=> (int) $b['position']);
    $matchValues = matching_pool($option_maps[$q['id']]);
    if ($exam['random_options']) $matchValues = stable_shuffle($matchValues, $session['id'] . '|' . $q['id']);
    ?>
    <?php foreach ($matchRows as $n => $o): $picked = is_array($saved) ? ($saved[$o['label']] ?? null) : null; ?>
    <div class="row align-items-center g-2 mb-2">
      <div class="col-md-7"><div class="option-box mb-0"><strong><?= $n + 1 ?>.</strong> <bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></div></div>
      <div class="col-md-5"><select class="form-select answer-input matching-select" data-match-label="<?= e($o['label']) ?>">
        <option value="">Pilih pasangan</option>
        <?php foreach ($matchValues as $v): ?><option value="<?= e($v) ?>" <?= ($picked !== null && trim((string) $picked) === $v) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    </div>
    <?php endforeach; ?>
  <?php elseif ($q['question_type'] === 'category'): ?>
    <?php
    // Soal kategori (model TKA): setiap pernyataan dijawab dengan memilih satu kategori pada tabel.
    $cats = question_categories($q);
    $catRows = category_statements($option_maps[$q['id']]);
    ?>
    <p class="text-secondary mb-2">Pilih satu kategori untuk setiap pernyataan.</p>
    <div class="table-responsive">
    <table class="table table-bordered align-middle category-table mb-0">
      <thead class="table-light"><tr><th style="width:56px" class="text-center">No</th><th>Pernyataan</th>
        <?php foreach ($cats as $c): ?><th class="text-center category-col-head"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($catRows as $n => $o): $picked = is_array($saved) ? ($saved[$o['label']] ?? null) : null; ?>
      <tr data-row-label="<?= e($o['label']) ?>">
        <td class="text-center"><?= $n + 1 ?></td>
        <td><bdi dir="auto" class="i18n"><?= option_html($o['text']) ?></bdi></td>
        <?php foreach ($cats as $c): ?>
        <td class="text-center category-cell">
          <label class="category-pick d-block py-1 m-0"><input class="form-check-input answer-input category-radio" type="radio"
            name="q_<?= (int) $q['id'] ?>_<?= e($o['label']) ?>" data-match-label="<?= e($o['label']) ?>" value="<?= e($c) ?>"
            aria-label="<?= e($c) ?> untuk pernyataan <?= $n + 1 ?>" <?= ($picked !== null && trim((string) $picked) === $c) ? 'checked' : '' ?>></label>
        </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <?php $minW = (int) ($q['essay_min_words'] ?? 0); $maxW = (int) ($q['essay_max_words'] ?? 0); ?>
    <?php if ($minW || $maxW): ?><div class="small text-secondary mb-1">Panjang jawaban: <?= $minW ? 'minimal ' . $minW . ' kata' : '' ?><?= ($minW && $maxW) ? ', ' : '' ?><?= $maxW ? 'maksimal ' . $maxW . ' kata' : '' ?>.</div><?php endif; ?>
    <textarea class="form-control answer-input i18n" dir="auto" rows="10" style="min-height:14rem;resize:vertical" name="q_<?= (int) $q['id'] ?>" data-min="<?= $minW ?>" data-max="<?= $maxW ?>" placeholder="Tuliskan jawaban Anda" oninput="var w=this.value.trim()?this.value.trim().split(/\s+/).length:0,mx=+this.dataset.max,mn=+this.dataset.min,n=this.nextElementSibling;n.textContent=w+' kata • '+this.value.length+' karakter'+(mx&&w>mx?' — melebihi batas maksimal':(mn&&w<mn?' — belum mencapai minimal':''));n.classList.toggle('text-danger',!!(mx&&w>mx))"><?= e((string) $saved) ?></textarea>
    <div class="small text-secondary text-end mt-1"></div>
    <details class="mt-2 essay-tools"><summary class="small text-primary" style="cursor:pointer">Simbol &amp; rumus (matematika, Arab, Jepang)</summary>
      <div class="d-flex flex-wrap gap-1 my-2">
        <?php foreach ([['pecahan','$\\frac{a}{b}$'],['akar','$\\sqrt{x}$'],['pangkat','$x^{2}$'],['indeks','$x_{1}$'],['π','$\\pi$'],['×','$\\times$'],['÷','$\\div$'],['±','$\\pm$'],['≤','$\\le$'],['≥','$\\ge$'],['≠','$\\ne$'],['∑','$\\sum_{i=1}^{n}$'],['∫','$\\int_{a}^{b}$'],['α','$\\alpha$'],['θ','$\\theta$'],['→','$\\rightarrow$'],['H₂O','$\\ce{H2O}$']] as [$lb, $ins]): ?>
        <button type="button" class="btn btn-outline-secondary btn-sm essay-ins" data-ins="<?= e($ins) ?>"><?= e($lb) ?></button>
        <?php endforeach; ?>
        <button type="button" class="btn btn-outline-primary btn-sm essay-prev">Pratinjau</button>
      </div>
      <div class="form-text">Tulis rumus di antara tanda <code>$ ... $</code>. Huruf Arab/Jepang diketik langsung memakai keyboard bahasa tersebut (arah tulisan otomatis).</div>
      <div class="essay-preview i18n border rounded p-2 mt-2 d-none" style="white-space:pre-wrap"></div>
    </details>
  <?php endif; ?>

  <div class="d-flex flex-wrap gap-2 justify-content-between mt-4">
    <button type="button" class="btn btn-outline-secondary prev-btn" <?= $exam['allow_previous'] ? '' : 'disabled' ?>><i class="bi bi-arrow-left"></i> Sebelumnya</button>
    <button type="button" class="btn btn-warning doubt-btn"><i class="bi bi-flag"></i> Tandai Ragu-ragu</button>
    <button type="button" class="btn btn-primary next-btn">Berikutnya <i class="bi bi-arrow-right"></i></button>
  </div>
</div>
</section>
<?php endforeach; ?>

<div class="modal fade" id="submitModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Konfirmasi Selesai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><p>Total soal: <strong id="sumTotal"></strong></p><p>Sudah dijawab: <strong id="sumAnswered"></strong></p><p>Belum dijawab: <strong id="sumBlank"></strong></p><p>Ragu-ragu: <strong id="sumDoubt"></strong></p>
<div class="alert alert-warning">Setelah dikirim, jawaban tidak dapat diubah.</div></div>
<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button><button class="btn btn-danger" id="confirmSubmit">Kirim Jawaban</button></div>
</div></div></div>
</form>
</main>

<aside class="exam-status-panel" aria-label="Informasi ujian aktif">
  <div class="card shadow-soft corner-exam-status"><div class="card-body p-2">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
      <span class="exam-status-kicker"><i class="bi bi-journal-check me-1"></i>Ujian Aktif</span>
      <span id="connectionBadge" class="badge text-bg-success exam-status-badge">Online</span>
    </div>
    <div class="exam-status-title text-truncate"><?= e($exam['title']) ?> • Percobaan <?= (int) $session['attempt_number'] ?></div>
    <div class="exam-status-meta text-truncate"><?= e($student['full_name']) ?> • <?= e($student['nis']) ?> • <?= e($student['class_name']) ?></div>
    <div class="exam-timer-box mt-2"><i class="bi bi-clock-history"></i>
      <div class="flex-grow-1"><div class="exam-status-label">Sisa Waktu</div><div class="fw-bold text-danger exam-status-timer" id="timer">--:--:--</div></div>
    </div>
  </div></div>
</aside>

<aside class="exam-navigation-panel"><div class="card shadow-soft"><div class="card-body">
  <h2 class="h6">Navigasi Soal</h2>
  <div class="d-flex flex-wrap gap-2" id="numberNav"><?php foreach ($questions as $i => $q): ?><button class="nav-number" type="button" data-index="<?= $i ?>"><?= $i + 1 ?></button><?php endforeach; ?></div>
  <hr>
  <div class="small"><span class="badge bg-secondary">Abu</span> Belum &nbsp;<span class="badge bg-success">Hijau</span> Terjawab<br><span class="badge bg-warning text-dark">Kuning</span> Ragu &nbsp;<span class="badge bg-primary">Biru</span> Aktif</div>
  <button type="button" class="btn btn-danger w-100 mt-3" id="finishBtn"><i class="bi bi-send-check"></i> Selesai Ujian</button>
  <?php if ($exam['camera_enabled'] && License::has('camera')): ?>
  <hr>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <strong class="small">Rekaman Kamera</strong>
    <span class="badge text-bg-secondary" id="cameraStatus">Belum aktif</span>
  </div>
  <video id="cameraPreview" autoplay muted playsinline class="w-100 rounded bg-dark"></video>
  <div class="small text-secondary mt-2" id="cameraDetail">Video dan audio akan direkam serta dikirim ke server per segmen. Izinkan kamera dan mikrofon.</div>
  <?php endif; ?>
</div></div></aside>
</div>
</div>
<script>
window.CBT_CONFIG = {
  sessionId: <?= (int) $session['id'] ?>,
  saveUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/save')) ?>,
  audioActivityUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/audio-play')) ?>,
  violationUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/violation')) ?>,
  heartbeatUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/heartbeat')) ?>,
  recordingUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/recording')) ?>, photoUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/photo')) ?>,
  recordingSegmentSeconds: <?= (int) config_val('camera_segment_seconds', 60) ?>, photoSnapshotSeconds: <?= (int) config_val('photo_snapshot_seconds', 45) ?>,
  faceDetect: <?= config_val('face_detect', true) ? 'true' : 'false' ?>,
  faceApiUrl: <?= json_dumps(url('static/vendor/face-api/face-api.js')) ?>,
  faceModelUrl: <?= json_dumps(url('static/vendor/face-api/model')) ?>,
  submitUrl: <?= json_dumps(url('exam-api/session/' . $session['id'] . '/submit')) ?>,
  conflictUrl: <?= json_dumps(url('siswa/exam/' . $exam['id'] . '/start')) ?>,
  deadline: <?= json_dumps(str_replace(' ', 'T', $session['deadline_at']) . 'Z') ?>,
  fullscreen: <?= $exam['fullscreen_required'] ? 'true' : 'false' ?>,
  camera: <?= ($exam['camera_enabled'] && License::has('camera')) ? 'true' : 'false' ?>,
  cameraRequired: <?= config_val('camera_required', true) ? 'true' : 'false' ?>,
  segmentStart: <?= (int) ((Database::one('SELECT COALESCE(MAX(segment_index),0) AS m FROM camera_recordings WHERE session_id = :s', ['s' => $session['id']])['m'] ?? 0)) ?>,
  gps: <?= gps_mode() !== 'off' ? 'true' : 'false' ?>,
  allowPrevious: <?= $exam['allow_previous'] ? 'true' : 'false' ?>,
  maxViolations: <?= (int) $exam['max_violations'] ?>,
  enabledViolationGroups: <?= json_dumps(exam_enabled_violation_groups($exam)) ?>
};
</script>
<script>
// Batas putar audio wacana (Listening): hitung per sesi di browser; setelah selesai diputar sebanyak batas, audio dinonaktifkan di semua soal sewacana.
(() => {
  const sid = <?= (int) $session['id'] ?>;
  const read = k => { try { return JSON.parse(localStorage.getItem(k) || '{}'); } catch (e) { return {}; } };
  const write = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };
  const lock = pid => document.querySelectorAll('.passage-audio-wrap[data-passage-id="' + pid + '"]').forEach(w => {
    const a = w.querySelector('audio'); if (a) { a.pause(); a.removeAttribute('controls'); a.style.display = 'none'; }
    const n = w.querySelector('.passage-audio-note'); if (n) n.textContent = 'Audio sudah diputar sampai batas yang ditentukan.';
  });
  document.querySelectorAll('.passage-audio-wrap').forEach(w => {
    const pid = w.dataset.passageId, max = parseInt(w.dataset.maxPlays || '0', 10), a = w.querySelector('audio');
    if (!max || !a) return;
    const key = 'cbt_pa_' + sid + '_' + pid;
    if ((read(key).done || 0) >= max) { lock(pid); return; }
    let last = 0;
    a.addEventListener('timeupdate', () => { if (!a.seeking) last = a.currentTime; });
    a.addEventListener('seeking', () => { if (Math.abs(a.currentTime - last) > 1.5) a.currentTime = last; });
    a.addEventListener('ended', () => { const st = read(key); st.done = (st.done || 0) + 1; write(key, st); if (st.done >= max) lock(pid); else last = 0; });
  });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('.essay-ins, .essay-prev'); if (!b) return;
  var box = b.closest('.essay-tools'), ta = box.parentElement.querySelector('textarea');
  if (b.classList.contains('essay-ins')) {
    var v = b.dataset.ins, st = ta.selectionStart || 0, en = ta.selectionEnd || 0;
    ta.value = ta.value.slice(0, st) + v + ta.value.slice(en);
    ta.focus(); ta.selectionStart = ta.selectionEnd = st + v.length;
    ta.dispatchEvent(new Event('input', {bubbles: true}));
  } else {
    var pv = box.querySelector('.essay-preview'); pv.classList.remove('d-none'); pv.textContent = ta.value || '(kosong)';
    if (window.RZQMath) window.RZQMath.render(pv);
  }
});
</script>
<script src="<?= url('static/js/math-render.js') ?>"></script>
<script src="<?= url('static/js/exam.js') ?>"></script>
</body></html>
