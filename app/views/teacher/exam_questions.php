<?php
$bankName = [];
foreach ($banks as $b) { $bankName[(int) $b['id']] = $b['name']; }
$byBank = [];
foreach ($questions as $q) { $byBank[(int) $q['subject_id']][] = $q; }
$mainId = (int) $exam['subject_id'];
?>
<h1 class="page-title mb-3">Pilih Soal — <?= e($exam['title']) ?></h1>
<div class="alert alert-info">
  Soal terpasang saat ini: <strong id="selTotal"><?= $actual_count ?></strong>.
  Ujian dapat <strong>digabung dari beberapa bank soal (mapel)</strong>: centang soal dari bank mana pun, atau pakai <em>Ambil acak</em> per bank.
  Hanya soal aktif milik Anda yang tampil. Bank utama ujian ini: <strong><?= e($bankName[$mainId] ?? '-') ?></strong>.
</div>
<form method="post" action="<?= url('guru/exams/' . $exam['id'] . '/questions') ?>" id="pickForm">
<?= Csrf::field() ?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <label class="small mb-0">Tampilkan bank:
    <select class="form-select form-select-sm d-inline-block w-auto" id="bankFilter">
      <option value="">Semua bank (<?= count($byBank) ?>)</option>
      <?php foreach ($banks as $b): if (empty($byBank[(int) $b['id']])) continue; ?><option value="<?= (int) $b['id'] ?>"><?= e($b['name']) ?> (<?= count($byBank[(int) $b['id']]) ?>)</option><?php endforeach; ?>
    </select></label>
  <input type="search" class="form-control form-control-sm w-auto" id="qSearch" placeholder="Cari teks soal..." style="min-width:200px">
  <button class="btn btn-outline-primary btn-sm" type="button" id="selAllVisible">Pilih Semua (yang tampil)</button>
  <button class="btn btn-outline-secondary btn-sm" type="button" id="clearAll">Kosongkan Semua</button>
  <button class="btn btn-primary btn-sm ms-auto" type="submit">Simpan Soal Terpilih</button>
</div>

<div class="card shadow-soft mb-3"><div class="card-body py-2">
  <div class="small fw-semibold mb-1">Ringkasan per bank</div>
  <div class="d-flex flex-wrap gap-2" id="bankSummary"></div>
</div></div>

<?php if (empty($questions)): ?><div class="alert alert-warning">Belum ada soal aktif pada bank soal Anda. Tambahkan soal di Bank Soal terlebih dahulu.</div><?php endif; ?>

<?php foreach ($banks as $b): $bid = (int) $b['id']; $list = $byBank[$bid] ?? []; if (!$list) continue; ?>
<div class="card shadow-soft mb-3 bank-card" data-bank="<?= $bid ?>"><div class="card-body">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <h2 class="h6 mb-0"><i class="bi bi-collection"></i> <?= e($b['name']) ?><?= $bid === $mainId ? ' <span class="badge text-bg-primary">Bank utama</span>' : '' ?> <span class="text-secondary fw-normal">• <?= count($list) ?> soal</span></h2>
    <div class="ms-auto d-flex flex-wrap gap-1 align-items-center">
      <button class="btn btn-outline-primary btn-sm bank-all" type="button">Pilih semua</button>
      <button class="btn btn-outline-secondary btn-sm bank-none" type="button">Kosongkan</button>
      <span class="input-group input-group-sm" style="width:auto">
        <input type="number" class="form-control bank-n" min="1" max="<?= count($list) ?>" value="<?= min(10, count($list)) ?>" style="width:74px">
        <button class="btn btn-outline-success bank-rand" type="button" title="Kosongkan bank ini lalu pilih N soal secara acak">Ambil acak</button>
      </span>
    </div>
  </div>
<?php foreach ($list as $q): ?>
<label class="d-flex align-items-start gap-3 border-top py-2 q-row" data-bank="<?= $bid ?>">
  <input class="form-check-input qcheck mt-1" type="checkbox" name="question_ids[]" value="<?= $q['id'] ?>" data-bank="<?= $bid ?>" data-passage="<?= (int) ($q['passage_id'] ?? 0) ?>" <?= in_array((int) $q['id'], $selected, true) ? 'checked' : '' ?>>
  <span class="q-text"><?php if (!empty($q['section'])): ?><span class="badge text-bg-info"><?= e(Toefl::sectionLabel($q['section'])) ?></span> <?php endif; ?><?php if (!empty($q['passage_id'])): ?><span class="badge text-bg-primary" title="Soal sewacana ikut terpilih bersama">Wacana #<?= (int) $q['passage_id'] ?></span> <?php endif; ?><span class="badge text-bg-light"><?= e($q['question_type']) ?></span> <span dir="auto"><?= e(mb_strimwidth(RichText::plain($q['text']), 0, 140, '...')) ?></span></span>
</label>
<?php endforeach; ?>
</div></div>
<?php endforeach; ?>
</form>
<script>
(() => {
  const checks = [...document.querySelectorAll('.qcheck')];
  const names = <?= json_dumps($bankName) ?>;
  const visible = c => !c.closest('.q-row').classList.contains('d-none') && !c.closest('.bank-card').classList.contains('d-none');
  const syncPassage = c => {
    const pid = c.dataset.passage; if (!pid || pid === '0') return;
    document.querySelectorAll('.qcheck[data-passage="' + pid + '"]').forEach(o => o.checked = c.checked);
  };
  const summary = () => {
    const per = {};
    checks.forEach(c => { if (c.checked) per[c.dataset.bank] = (per[c.dataset.bank] || 0) + 1; });
    const total = Object.values(per).reduce((a, b) => a + b, 0);
    document.getElementById('selTotal').textContent = total;
    const box = document.getElementById('bankSummary');
    box.innerHTML = '';
    const keys = Object.keys(per);
    if (!keys.length) { box.innerHTML = '<span class="text-secondary small">Belum ada soal dipilih.</span>'; return; }
    keys.forEach(k => {
      const b = document.createElement('span'); b.className = 'badge text-bg-success';
      b.textContent = (names[k] || 'Bank ' + k) + ': ' + per[k]; box.appendChild(b);
    });
    if (keys.length > 1) { const g = document.createElement('span'); g.className = 'badge text-bg-info'; g.textContent = 'Ujian gabungan • ' + total + ' soal'; box.appendChild(g); }
  };
  checks.forEach(c => c.addEventListener('change', () => { syncPassage(c); summary(); }));
  document.getElementById('selAllVisible').addEventListener('click', () => { checks.filter(visible).forEach(c => { c.checked = true; syncPassage(c); }); summary(); });
  document.getElementById('clearAll').addEventListener('click', () => { checks.forEach(c => c.checked = false); summary(); });
  document.querySelectorAll('.bank-card').forEach(card => {
    const cs = [...card.querySelectorAll('.qcheck')];
    card.querySelector('.bank-all').addEventListener('click', () => { cs.forEach(c => { c.checked = true; syncPassage(c); }); summary(); });
    card.querySelector('.bank-none').addEventListener('click', () => { cs.forEach(c => { c.checked = false; syncPassage(c); }); summary(); });
    card.querySelector('.bank-rand').addEventListener('click', () => {
      const n = Math.max(1, Math.min(cs.length, parseInt(card.querySelector('.bank-n').value, 10) || 1));
      cs.forEach(c => c.checked = false);
      // Acak per "unit": soal sewacana dihitung satu kelompok agar wacana tidak terputus.
      const units = new Map();
      cs.forEach(c => { const k = c.dataset.passage && c.dataset.passage !== '0' ? 'p' + c.dataset.passage : 'q' + c.value; if (!units.has(k)) units.set(k, []); units.get(k).push(c); });
      const arr = [...units.values()];
      for (let i = arr.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [arr[i], arr[j]] = [arr[j], arr[i]]; }
      let taken = 0;
      for (const u of arr) { if (taken >= n) break; if (taken + u.length > n && taken > 0) continue; u.forEach(c => c.checked = true); taken += u.length; }
      summary();
    });
  });
  const filter = () => {
    const bank = document.getElementById('bankFilter').value;
    const term = document.getElementById('qSearch').value.trim().toLowerCase();
    document.querySelectorAll('.bank-card').forEach(card => card.classList.toggle('d-none', !!bank && card.dataset.bank !== bank));
    document.querySelectorAll('.q-row').forEach(r => r.classList.toggle('d-none', !!term && !r.textContent.toLowerCase().includes(term)));
  };
  document.getElementById('bankFilter').addEventListener('change', filter);
  document.getElementById('qSearch').addEventListener('input', filter);
  summary();
})();
</script>
