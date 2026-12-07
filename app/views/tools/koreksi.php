<?php $cur_id = $cur ? (int) $cur['id'] : 0; $base = 'guru/exams/' . $exam['id'] . '/koreksi';
$totalUngraded = array_sum(array_map(fn ($q) => $q['question_type'] === 'essay' ? (int) $q['stat']['ungraded'] : 0, $list));
$pct = $essay_total > 0 ? (int) round($essay_done / $essay_total * 100) : 0;
$qs = fn (array $extra = []) => http_build_query(array_filter(array_merge(['q' => $cur_id, 'tipe' => $type_filter, 'class_id' => $class_filter ?: null, 'filter' => $only_pending ? 'belum' : null], $extra), fn ($v) => $v !== null && $v !== '')); ?>
<h1 class="page-title mb-1">Koreksi — <?= e($exam['title']) ?></h1>
<?php $cur_backup = $cur; $cur = 'koreksi'; include __DIR__ . '/_examnav.php'; $cur = $cur_backup; ?>

<div class="card shadow-soft mb-3"><div class="card-body py-2 d-flex flex-wrap align-items-center gap-3">
  <div class="flex-grow-1" style="min-width:220px"><div class="small mb-1">Kemajuan koreksi uraian: <strong><?= (int) $essay_done ?>/<?= (int) $essay_total ?></strong> jawaban (<?= $pct ?>%)</div>
    <div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div></div>
  <a class="btn btn-sm btn-outline-success" href="<?= url($base . '/csv') ?>"><i class="bi bi-download"></i> Unduh rekap uraian (CSV)</a>
  <?php if ($cur): ?><a class="btn btn-sm btn-outline-secondary" href="<?= url($base . '/csv?q=' . $cur_id) ?>">CSV soal ini</a><?php endif; ?>
</div></div>

<div class="row g-3">
  <div class="col-lg-3">
    <div class="card shadow-soft"><div class="card-body p-2">
      <form method="get" class="mb-2"><select class="form-select form-select-sm" name="tipe" onchange="this.form.submit()">
        <option value="">Semua kategori soal</option>
        <?php foreach ($type_labels as $k => $v): ?><option value="<?= e($k) ?>" <?= $type_filter === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></form>
      <div class="small text-secondary px-1 mb-1">Uraian belum dikoreksi: <strong><?= (int) $totalUngraded ?></strong></div>
      <div class="list-group list-group-flush" style="max-height:70vh;overflow:auto">
      <?php foreach ($list as $q): $isEssay = $q['question_type'] === 'essay'; $u = (int) $q['stat']['ungraded']; ?>
        <a class="list-group-item list-group-item-action py-1 px-2 small <?= (int) $q['id'] === $cur_id ? 'active' : '' ?>" href="<?= url($base . '?q=' . (int) $q['id'] . ($type_filter !== '' ? '&tipe=' . rawurlencode($type_filter) : '')) ?>">
          <div class="d-flex justify-content-between"><span>No. <?= (int) $q['no'] ?> <span class="badge text-bg-light text-dark"><?= e($type_labels[$q['question_type']] ?? $q['question_type']) ?></span></span>
            <span><?= (int) $q['stat']['total'] ?> jwb<?= $isEssay && $u > 0 ? ' • <span class="badge text-bg-danger">' . $u . ' belum</span>' : '' ?><?= $isEssay && $u === 0 && (int) $q['stat']['total'] > 0 ? ' • ✔' : '' ?><?= (int) $q['stat']['overridden'] > 0 && !$isEssay ? ' • ✎' . (int) $q['stat']['overridden'] : '' ?></span></div>
          <div class="text-truncate"><?= e(mb_strimwidth(RichText::plain((string) $q['text']), 0, 60, '…')) ?></div>
        </a>
      <?php endforeach; ?>
      <?php if (!$list): ?><div class="text-secondary small p-2">Tidak ada soal untuk filter ini.</div><?php endif; ?>
      </div>
    </div></div>
  </div>

  <div class="col-lg-9">
  <?php if (!$cur): ?><div class="alert alert-info">Pilih soal di sebelah kiri.</div><?php else: $max = $cur['eff_weight']; $isEssay = $cur['question_type'] === 'essay'; $hasRubric = $isEssay && $rubric; ?>
    <div class="card shadow-soft mb-3"><div class="card-body">
      <div class="d-flex justify-content-between align-items-center">
        <span class="badge text-bg-primary"><?= e($type_labels[$cur['question_type']] ?? $cur['question_type']) ?></span>
        <span class="small text-secondary">Bobot <?= e((string) $max) ?>
          <?php if ($prev_id): ?> • <a href="<?= url($base . '?q=' . (int) $prev_id) ?>">← sebelumnya</a><?php endif; ?>
          <?php if ($next_id): ?> • <a href="<?= url($base . '?q=' . (int) $next_id) ?>">berikutnya →</a><?php endif; ?></span>
      </div>
      <div class="fw-semibold my-2 question-rich-content"><?= RichText::sanitize($cur['text']) ?></div>
      <?php if (!empty($cur['answer_guide'])): ?><div class="small mb-1 question-rich-content"><strong>Kunci/pedoman jawaban:</strong> <?= RichText::sanitize($cur['answer_guide']) ?></div><?php endif; ?>
      <?php if (!empty($cur['explanation'])): ?><div class="small text-secondary question-rich-content"><strong>Pedoman/pembahasan:</strong> <?= RichText::sanitize($cur['explanation']) ?></div><?php endif; ?>
      <?php if (!$isEssay): ?><div class="alert alert-secondary py-1 small mt-2 mb-0">Nilai otomatis sudah dihitung. Isi kolom <em>Nilai</em> hanya bila ingin menimpa (mis. kunci keliru / jawaban alternatif benar).</div><?php endif; ?>
      <?php if ($isEssay): ?>
      <details class="mt-2" <?= $hasRubric || !empty($cur['essay_keywords']) ? '' : 'open' ?>><summary class="small fw-semibold" style="cursor:pointer">Rubrik penilaian &amp; kata kunci <?= $hasRubric ? '(aktif: ' . count($rubric) . ' kriteria)' : '(opsional)' ?></summary>
        <form method="post" action="<?= url($base . '/rubrik') ?>" class="mt-2">
          <?= Csrf::field() ?><input type="hidden" name="question_id" value="<?= $cur_id ?>">
          <label class="form-label small mb-1">Kriteria rubrik — satu baris satu kriteria: <code>Nama kriteria | skor maksimum</code></label>
          <textarea class="form-control form-control-sm font-monospace" name="rubric" rows="4" placeholder="Ketepatan konsep | 4&#10;Kelengkapan uraian | 3&#10;Bahasa &amp; sistematika | 3"><?php foreach ($rubric as $r): ?><?= e($r['name']) ?> | <?= e((string) $r['max']) ?>
<?php endforeach; ?></textarea>
          <label class="form-label small mt-2 mb-1">Kata kunci jawaban benar (pisahkan koma) — dipakai tombol <em>Saran</em> &amp; penyorotan</label>
          <input class="form-control form-control-sm" name="keywords" value="<?= e((string) ($cur['essay_keywords'] ?? '')) ?>" placeholder="mis. hukum syariat, amaliah, dalil terperinci">
          <div class="form-text">Dengan rubrik aktif, nilai akhir = jumlah skor kriteria (maks. bobot soal <?= e((string) $max) ?>).</div>
          <button class="btn btn-sm btn-outline-primary mt-2">Simpan rubrik</button>
        </form>
      </details>
      <?php endif; ?>
    </div></div>

    <form method="post" action="<?= url($base) ?>">
      <?= Csrf::field() ?><input type="hidden" name="question_id" value="<?= $cur_id ?>"><input type="hidden" name="tipe" value="<?= e($type_filter) ?>"><input type="hidden" name="filter" value="<?= $only_pending ? 'belum' : '' ?>">
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <strong><?= count($answers) ?> jawaban</strong>
        <?php if ($classes): ?><select class="form-select form-select-sm" style="width:auto" onchange="location='<?= url($base) ?>?'+<?= e(json_dumps('q=' . $cur_id . ($type_filter !== '' ? '&tipe=' . rawurlencode($type_filter) : '') . ($only_pending ? '&filter=belum' : '') . '&class_id=')) ?>+this.value">
          <option value="">Semua kelas</option><?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $class_filter === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= url($base . '?' . $qs(['filter' => $only_pending ? null : 'belum'])) ?>"><?= $only_pending ? 'Tampilkan semua' : 'Hanya yang belum dikoreksi' ?></a>
        <?php if ($isEssay && $answers): ?><input type="search" id="kwBox" class="form-control form-control-sm" style="max-width:240px" placeholder="Sorot kata kunci (koma)" value="<?= e((string) ($cur['essay_keywords'] ?? '')) ?>" oninput="essayHighlight(this.value)"><button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.essay-toggle').forEach(function(b){if(b.textContent.indexOf('penuh')>-1)b.click()})">Buka semua</button><?php endif; ?>
        <?php if ($answers && !$hasRubric): ?><div class="ms-auto d-flex gap-1 align-items-center"><span class="small text-secondary">Isi semua:</span>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillAll(0)">0</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillAll(<?= e((string) round($max / 2, 2)) ?>)">50%</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillAll(<?= e((string) $max) ?>)">Penuh</button></div><?php endif; ?>
      </div>
      <?php foreach ($answers as $a): $q = $cur; $aid = (int) $a['id'];
        $saved = $a['rubric_scores'] !== null ? (json_loads((string) $a['rubric_scores'], []) ?: []) : []; ?>
      <div class="card shadow-soft mb-2 ans-card" data-aid="<?= $aid ?>"><div class="card-body py-2">
        <div class="d-flex justify-content-between small mb-1"><span><strong><?= e($a['full_name']) ?></strong> <span class="text-secondary"><?= e((string) $a['class_name']) ?> <?= (int) $a['attempt_number'] > 1 ? '• percobaan ' . (int) $a['attempt_number'] : '' ?></span></span>
          <span class="text-secondary"><?= $isEssay ? ($a['manual_score'] !== null ? '<span class="badge text-bg-success">dinilai ' . e((string) $a['manual_score']) . '</span>' : '<span class="badge text-bg-warning">belum</span>') : 'otomatis: ' . e((string) $a['auto_score']) ?></span></div>
        <?php include __DIR__ . '/../teacher/_answer_view.php'; ?>
        <?php if ($hasRubric): ?>
        <div class="row g-2 mt-1">
          <?php foreach ($rubric as $i => $c): ?>
          <div class="col-sm-6 col-lg-4"><label class="small mb-0"><?= e($c['name']) ?> <span class="text-secondary">(0–<?= e((string) $c['max']) ?>)</span></label>
            <input class="form-control form-control-sm rub" type="number" step="0.25" min="0" max="<?= e((string) $c['max']) ?>" name="rub_<?= $aid ?>_<?= (int) $i ?>" value="<?= isset($saved[$i]) ? e((string) $saved[$i]) : '' ?>" oninput="rubSum(<?= $aid ?>, <?= e((string) $max) ?>)"></div>
          <?php endforeach; ?>
          <div class="col-sm-6 col-lg-4 d-flex align-items-end"><div>Total: <strong id="tot<?= $aid ?>"><?= $a['manual_score'] !== null ? e((string) $a['manual_score']) : '-' ?></strong> / <?= e((string) $max) ?></div></div>
        </div>
        <?php endif; ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
          <?php if (!$hasRubric): ?>
          <input class="form-control form-control-sm sc" style="max-width:100px" type="number" step="0.01" min="0" max="<?= e((string) $max) ?>" name="score_<?= $aid ?>" id="sc<?= $aid ?>" placeholder="nilai" value="<?= $a['manual_score'] !== null ? e((string) $a['manual_score']) : '' ?>">
          <?php foreach ([0, 0.5, 1] as $f): ?><button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('sc<?= $aid ?>').value='<?= round($max * $f, 2) ?>'"><?= $f == 0 ? '0' : ($f == 1 ? 'Penuh' : '50%') ?></button><?php endforeach; ?>
          <?php if ($isEssay): ?><button type="button" class="btn btn-sm btn-outline-info" onclick="suggest(<?= $aid ?>, <?= e((string) $max) ?>)" title="Hitung dari kata kunci yang muncul pada jawaban">Saran (kata kunci)</button><?php endif; ?>
          <?php endif; ?>
          <?php if ($a['manual_score'] !== null): ?><label class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="clear_<?= $aid ?>" value="1"> <?= $isEssay ? 'batalkan nilai' : 'kembali otomatis' ?></label><?php endif; ?>
        </div>
        <textarea class="form-control form-control-sm mt-2" rows="1" name="fb_<?= $aid ?>" placeholder="Catatan/umpan balik untuk siswa (opsional, tampil di halaman hasil siswa)"><?= e((string) ($a['feedback'] ?? '')) ?></textarea>
      </div></div>
      <?php endforeach; ?>
      <?php if (!$answers): ?><div class="alert alert-info">Belum ada jawaban untuk soal ini<?= $only_pending ? ' yang menunggu koreksi' : '' ?>.</div>
      <?php else: ?><div class="d-flex gap-2 sticky-bottom bg-body py-2"><button class="btn btn-primary">Simpan</button><button class="btn btn-outline-primary" name="next" value="1">Simpan &amp; soal berikutnya</button></div><?php endif; ?>
    </form>
    <script>
    function fillAll(v){document.querySelectorAll('input.sc').forEach(function(i){i.value=v;});}
    function rubSum(aid, max){var card=document.querySelector('.ans-card[data-aid="'+aid+'"]'),s=0,any=false;
      card.querySelectorAll('input.rub').forEach(function(i){if(i.value!==''){any=true;s+=Math.min(parseFloat(i.value)||0,parseFloat(i.max));}});
      document.getElementById('tot'+aid).textContent=any?Math.min(s,max):'-';}
    function suggest(aid, max){
      var kws=(document.getElementById('kwBox')||{value:''}).value.split(/[,;\n]+/).map(function(x){return x.trim().toLowerCase();}).filter(Boolean);
      if(!kws.length){alert('Isi kata kunci dulu (kolom "Sorot kata kunci" atau di Rubrik & kata kunci).');return;}
      var card=document.querySelector('.ans-card[data-aid="'+aid+'"]'),el=card.querySelector('.essay-text bdi'),txt=((el&&(el.dataset.raw||el.textContent))||'').toLowerCase(),hit=0;
      kws.forEach(function(k){if(txt.indexOf(k)>-1)hit++;});
      document.getElementById('sc'+aid).value=Math.round(max*hit/kws.length*100)/100;}
    </script>
  <?php endif; ?>
  </div>
</div>
