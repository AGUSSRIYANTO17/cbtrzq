<?php $isEdit = $question !== null; $qtype = $isEdit ? $question['question_type'] : 'single_choice'; ?>
<h1 class="page-title mb-3"><?= $isEdit ? 'Ubah Soal' : 'Soal Baru' ?></h1>
<div class="card shadow-soft"><div class="card-body">
<form method="post" enctype="multipart/form-data" action="<?= $isEdit ? url('guru/questions/' . $question['id'] . '/edit') : url('guru/questions/new') ?>">
<?= Csrf::field() ?>
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Mata Pelajaran</label>
    <select class="form-select" name="subject_id" required>
      <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= ($isEdit && $question['subject_id'] == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Kelas (opsional)</label>
    <select class="form-select" name="class_id"><option value="">Semua kelas</option>
      <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= ($isEdit && $question['class_id'] == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Materi</label><input class="form-control" name="material" value="<?= $isEdit ? e($question['material']) : '' ?>"></div>
  <?php $subjIds = array_map(fn ($s) => (int) $s['id'], $subjects); $passageList = $subjIds ? Database::all('SELECT p.id, p.title, p.kind, s.name AS subject_name FROM question_passages p JOIN subjects s ON s.id = p.subject_id WHERE p.subject_id IN (' . implode(',', $subjIds) . ') ORDER BY s.name, p.title') : []; ?>
  <div class="col-md-4"><label class="form-label">Bagian (opsional)</label>
    <input class="form-control" name="section" list="sectionPresets" maxlength="40" value="<?= $isEdit ? e((string) ($question['section'] ?? '')) : '' ?>" placeholder="Listening / Structure / Reading / Literasi">
    <datalist id="sectionPresets"><?php foreach (section_presets() as $sp): ?><option value="<?= e($sp) ?>"><?php endforeach; ?></datalist>
    <div class="form-text">Untuk TOEFL: Listening, Structure, Reading (dipakai skor TOEFL ITP).</div></div>
  <div class="col-md-8"><label class="form-label">Wacana / Stimulus (opsional)</label>
    <select class="form-select" name="passage_id"><option value="">- Tanpa wacana -</option>
      <?php foreach ($passageList as $pl): ?><option value="<?= (int) $pl['id'] ?>" <?= ($isEdit && (int) ($question['passage_id'] ?? 0) === (int) $pl['id']) ? 'selected' : '' ?>><?= e($pl['subject_name'] . ' — ' . $pl['title']) ?></option><?php endforeach; ?></select>
    <div class="form-text">Soal yang memilih wacana sama akan tampil berurutan dengan wacana di atasnya. <a href="<?= url('guru/passages/new') ?>" target="_blank">Buat wacana baru</a></div></div>
  <div class="col-md-8"><label class="form-label">Indikator Soal (untuk kisi-kisi, opsional)</label><input class="form-control" name="indicator" maxlength="500" placeholder="Peserta didik mampu ..." value="<?= $isEdit ? e((string) ($question['indicator'] ?? '')) : '' ?>"></div>
  <div class="col-md-4"><label class="form-label">Level Kognitif (opsional)</label>
    <select class="form-select" name="cognitive_level"><option value="">- Tidak diisi -</option>
      <?php $curLevel = $isEdit ? strtoupper((string) ($question['cognitive_level'] ?? '')) : ''; foreach (['C1','C2','C3','C4','C5','C6'] as $lv): ?>
      <option value="<?= $lv ?>" <?= $curLevel === $lv ? 'selected' : '' ?>><?= $lv ?></option><?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-4"><label class="form-label">Tipe Soal</label>
    <select class="form-select" name="question_type" id="qtype" <?= $isEdit ? 'disabled' : '' ?>>
      <?php foreach (['single_choice'=>'Pilihan Ganda','multiple_choice'=>'PG Kompleks (jawaban lebih dari satu)','true_false'=>'Benar/Salah','short_answer'=>'Isian Singkat','matching'=>'Menjodohkan','category'=>'PG Kompleks Kategori (model TKA)','essay'=>'Uraian'] as $k=>$v): ?>
      <option value="<?= $k ?>" <?= $qtype === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
    <?php if ($isEdit): ?><input type="hidden" name="question_type" value="<?= e($qtype) ?>"><div class="form-text">Tipe soal tidak dapat diubah setelah dibuat.</div><?php endif; ?>
  </div>
  <div class="col-md-4"><label class="form-label">Bobot</label><input class="form-control" type="number" step="0.01" min="0.01" name="weight" value="<?= $isEdit ? e((string) $question['weight']) : '1' ?>" required></div>
  <div class="col-md-4"><label class="form-label">Tingkat Kesulitan</label>
    <select class="form-select" name="difficulty">
      <?php foreach (['mudah'=>'Mudah','sedang'=>'Sedang','sulit'=>'Sulit'] as $k=>$v): ?><option value="<?= $k ?>" <?= ($isEdit ? $question['difficulty'] : 'sedang') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
  </div>

  <div class="col-12"><label class="form-label">Pertanyaan</label>
    <textarea class="form-control" name="text" rows="4" required><?= $isEdit ? e($question['text']) : '' ?></textarea>
    <div class="form-text">Tag HTML dasar didukung (b, i, ul/li, img, table, dll). Rumus LaTeX: <code>$\frac{a}{b}$</code>. Bahasa Arab/Jepang dll. dapat diketik langsung.</div>
  </div>
  <div class="col-12"><?php include __DIR__ . '/../_math_helper.php'; ?></div>
  <div class="col-md-6"><label class="form-label">Gambar Soal (opsional)</label><input class="form-control" type="file" name="image" accept="image/*">
    <?php if ($isEdit && $question['image_filename']): ?><img class="img-fluid rounded mt-2" style="max-height:160px" src="<?= media_url('questions', $question['image_filename']) ?>"><?php endif; ?>
  </div>
  <div class="col-md-6"><label class="form-label">Audio Soal (opsional)</label><input class="form-control" type="file" name="audio" accept="audio/*">
    <?php if ($isEdit && $question['audio_filename']): ?>
      <audio class="w-100 mt-2" controls src="<?= media_url('question-audio', $question['audio_filename']) ?>"></audio>
      <label class="form-check mt-1"><input type="checkbox" class="form-check-input" name="remove_audio" value="1"> Hapus audio ini</label>
    <?php endif; ?>
  </div>

  <div class="col-12 d-none" id="categoryBlock">
    <label class="form-label">Kategori Jawaban (2-4 kategori, pisahkan dengan tanda |)</label>
    <?php $catValue = ($isEdit && $qtype === 'category') ? implode('|', question_categories($question)) : 'Benar|Salah'; ?>
    <input class="form-control" name="category_labels" id="categoryLabels" list="categoryPresets" value="<?= e($catValue) ?>" placeholder="Benar|Salah">
    <datalist id="categoryPresets">
      <option value="Benar|Salah"><option value="Ya|Tidak"><option value="Sesuai|Tidak Sesuai"><option value="Fakta|Opini"><option value="Setuju|Tidak Setuju"><option value="Dapat|Tidak Dapat">
    </datalist>
    <div class="form-text">Pada ujian, siswa memilih satu kategori untuk setiap pernyataan di bawah (seperti tabel Benar/Salah pada soal TKA). Pilih kategori yang benar untuk tiap pernyataan pada kolom paling kanan.</div>
  </div>

  <div class="col-12" id="optionsBlock">
    <label class="form-label">Pilihan Jawaban</label>
    <p class="form-text mb-2" id="optionsHint"></p>
    <?php
    $optByLabel = [];
    foreach ($options as $o) $optByLabel[$o['label']] = $o;
    $answerKeyDecoded = $isEdit ? json_loads($question['answer_key'], null) : null;
    ?>
    <?php foreach (['A','B','C','D','E','F','G','H'] as $label): $o = $optByLabel[$label] ?? null; $extra = in_array($label, ['F','G','H'], true); ?>
    <div class="row g-2 align-items-start mb-2 option-row<?= $extra ? ' extra-row' . (($o || in_array($qtype, ['matching', 'category'], true)) ? '' : ' d-none') : '' ?>" data-label="<?= $label ?>">
      <div class="col-md-1 pt-2 text-center">
        <span class="opt-radio"><input type="radio" name="correct_single" value="<?= $label ?>" <?= ($o && $o['is_correct']) ? 'checked' : '' ?>></span>
        <span class="opt-check d-none"><input type="checkbox" name="correct_options[]" value="<?= $label ?>" <?= ($o && $o['is_correct']) ? 'checked' : '' ?>></span>
        <div class="fw-bold"><?= $label ?></div>
      </div>
      <div class="col-md-6"><textarea class="form-control option-text i18n" dir="auto" rows="1" style="resize:vertical;min-height:2.6rem" name="option_<?= $label ?>" data-ph="Teks opsi <?= $label ?>" placeholder="Teks opsi <?= $label ?>"><?= $o ? e($o['text']) : '' ?></textarea>
        <div class="btn-group btn-group-sm mt-1 opt-tools" role="group">
          <button type="button" class="btn btn-outline-secondary" data-act="math" title="Sisipkan rumus $ $">ƒx Rumus</button>
          <button type="button" class="btn btn-outline-secondary" data-act="eq" title="Editor Persamaan untuk opsi ini (seperti Microsoft Equation)">∑ Equation</button>
          <button type="button" class="btn btn-outline-secondary" data-act="ar" title="Teks Arab (kanan-ke-kiri)">ع Arab</button>
          <button type="button" class="btn btn-outline-secondary" data-act="ja" title="Teks Jepang">日本語</button>
          <button type="button" class="btn btn-outline-secondary" data-act="ruby" title="Furigana">ふ</button>
        </div>
        <div class="eq-inline border rounded p-2 mt-1 bg-white d-none"></div>
        <div class="option-live i18n small border rounded px-2 py-1 mt-1 bg-light d-none"></div></div>
      <div class="col-md-3"><input class="form-control" type="file" name="option_image_<?= $label ?>" accept="image/*">
        <?php if ($o && $o['image_filename']): ?><input type="hidden" name="existing_option_image_<?= $label ?>" value="<?= e($o['image_filename']) ?>"><img class="img-fluid rounded mt-1" style="max-height:80px" src="<?= media_url('options', $o['image_filename']) ?>"><?php endif; ?>
      </div>
      <div class="col-md-2 match-col d-none"><input class="form-control" name="match_<?= $label ?>" placeholder="Pasangan" value="<?= ($o && $qtype === 'matching') ? e($o['match_key']) : '' ?>"></div>
      <div class="col-md-2 cat-col d-none"><select class="form-select cat-select" name="cat_<?= $label ?>" data-selected="<?= ($o && $qtype === 'category') ? e((string) $o['match_key']) : '' ?>"></select></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="col-12 d-none" id="shortAnswerBlock">
    <label class="form-label">Kunci Jawaban (pisahkan alternatif dengan tanda |)</label>
    <input class="form-control" name="answer_key" value="<?= ($isEdit && $qtype === 'short_answer' && is_array($answerKeyDecoded)) ? e(implode('|', $answerKeyDecoded)) : '' ?>" placeholder="Jakarta|DKI Jakarta">
  </div>

  <div class="col-12 d-none" id="essayBlock">
    <div class="border rounded p-3 bg-light">
      <h6 class="mb-3"><i class="bi bi-pencil-square"></i> Pengaturan Jawaban Uraian</h6>
      <?php $rubTxt = ''; if ($isEdit) { foreach ((json_loads($question['rubric'] ?? '', []) ?: []) as $c) { if (isset($c['name'], $c['max'])) $rubTxt .= $c['name'] . ' | ' . $c['max'] . "\n"; } } ?>
      <div class="mb-3"><label class="form-label">Pedoman / kunci jawaban (hanya terlihat guru saat koreksi)</label>
        <textarea class="form-control" name="answer_guide" rows="4" placeholder="Contoh: Jawaban benar menyebut 3 hal: (1) ..., (2) ..., (3) ..."><?= $isEdit ? e((string) ($question['answer_guide'] ?? '')) : '' ?></textarea></div>
      <div class="mb-3"><label class="form-label">Kata kunci (pisahkan dengan koma; disorot otomatis di jawaban siswa)</label>
        <input class="form-control" name="essay_keywords" value="<?= $isEdit ? e((string) ($question['essay_keywords'] ?? '')) : '' ?>" placeholder="fotosintesis, klorofil, cahaya matahari"></div>
      <div class="mb-3"><label class="form-label">Rubrik penilaian (satu kriteria per baris: <code>Nama kriteria | skor maks</code>)</label>
        <textarea class="form-control" name="essay_rubric" rows="4" placeholder="Ketepatan konsep | 5&#10;Kelengkapan | 3&#10;Bahasa | 2"><?= e($rubTxt) ?></textarea>
        <div class="form-text">Kosongkan bila guru ingin memberi nilai langsung. Nilai akhir dibatasi oleh bobot soal.</div></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label">Minimal kata (opsional)</label><input type="number" min="0" class="form-control" name="essay_min_words" value="<?= $isEdit ? e((string) ($question['essay_min_words'] ?? '')) : '' ?>"></div>
        <div class="col-6"><label class="form-label">Maksimal kata (opsional)</label><input type="number" min="0" class="form-control" name="essay_max_words" value="<?= $isEdit ? e((string) ($question['essay_max_words'] ?? '')) : '' ?>"></div>
      </div>
    </div>
  </div>

  <div class="col-12"><label class="form-label">Pembahasan (opsional)</label><textarea class="form-control" name="explanation" rows="2"><?= $isEdit ? e($question['explanation']) : '' ?></textarea></div>
  <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" <?= (!$isEdit || $question['active']) ? 'checked' : '' ?>> Aktif (dapat dipakai pada ujian)</label></div>
</div>
<button class="btn btn-primary mt-3" type="submit">Simpan Soal</button>
<?php if ($isEdit): ?><a class="btn btn-outline-secondary mt-3" href="<?= url('guru/questions/' . $question['id'] . '/preview') ?>" target="_blank"><i class="bi bi-eye"></i> Preview Soal</a><?php endif; ?>
</form>
</div></div>
<script>
(() => {
  const typeSel = document.getElementById('qtype');
  const optionsBlock = document.getElementById('optionsBlock');
  const shortBlock = document.getElementById('shortAnswerBlock');
  const hint = document.getElementById('optionsHint');
  const categoryBlock = document.getElementById('categoryBlock');
  const categoryInput = document.getElementById('categoryLabels');
  function currentCategories() {
    const list = categoryInput.value.split('|').map(x => x.trim()).filter(Boolean);
    return [...new Set(list)].slice(0, 4);
  }
  function refreshCategorySelects() {
    const cats = currentCategories();
    document.querySelectorAll('.cat-select').forEach(sel => {
      const keep = sel.value || sel.dataset.selected || '';
      sel.innerHTML = '<option value="">Kategori benar</option>' + cats.map(c => '<option value="' + c.replace(/"/g, '&quot;') + '">' + c.replace(/</g, '&lt;') + '</option>').join('');
      sel.value = cats.includes(keep) ? keep : '';
    });
  }
  categoryInput.addEventListener('input', refreshCategorySelects);

  // Pratinjau langsung opsi: rumus $..$, Arab, Jepang, ruby (disanitasi di server).
  (function () {
    const csrf = document.querySelector('input[name=csrf_token]');
    const timers = new WeakMap();
    function refresh(ta) {
      const box = ta.parentElement.querySelector('.option-live');
      const v = ta.value;
      if (!/[$\\<^_]|[^\x00-\x7F]/.test(v)) { box.classList.add('d-none'); box.innerHTML = ''; return; }
      const fd = new FormData();
      fd.append('csrf_token', csrf ? csrf.value : '');
      fd.append('plain[x.]', v);
      fetch(<?= json_dumps(url('guru/rich-preview')) ?>, {method: 'POST', body: fd, credentials: 'same-origin'})
        .then(r => r.json()).then(d => {
          box.innerHTML = (d.items && d.items[0]) ? d.items[0].html : '';
          box.classList.toggle('d-none', !box.innerHTML.trim());
          if (window.RZQMath) window.RZQMath.render(box);
        }).catch(() => {});
    }
    function grow(ta) { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight + 2, 220) + 'px'; }

    document.querySelectorAll('.opt-tools').forEach(g => g.addEventListener('click', ev => {
      const b = ev.target.closest('button[data-act]'); if (!b) return;
      const ta = g.parentElement.querySelector('textarea.option-text');
      const a = ta.selectionStart || 0, z = ta.selectionEnd || 0, sel = ta.value.slice(a, z);
      const wrap = {math: ['$', '$', 'x^{2}'], ar: ['<span lang="ar" dir="rtl">', '</span>', 'كتاب'], ja: ['<span lang="ja">', '</span>', '日本語'], ruby: ['<ruby>', '</ruby>', '漢字<rt>かんじ</rt>']}[b.dataset.act];
      ta.focus();
      if (b.dataset.act === 'eq') { window.RZQInlineEq.toggle(ta, g.parentElement.querySelector('.eq-inline')); return; }
      const inner = sel || wrap[2];
      ta.value = ta.value.slice(0, a) + wrap[0] + inner + wrap[1] + ta.value.slice(z);
      ta.dispatchEvent(new Event('input', {bubbles: true}));
    }));
    document.querySelectorAll('textarea.option-text').forEach(ta => {
      const run = () => { grow(ta); clearTimeout(timers.get(ta)); timers.set(ta, setTimeout(() => refresh(ta), 500)); };
      ta.addEventListener('input', run);
      if (ta.value) { grow(ta); window.addEventListener('load', () => refresh(ta)); }
    });
  })();
  function apply() {
    const t = typeSel.value;
    optionsBlock.classList.toggle('d-none', t === 'essay' || t === 'short_answer');
    categoryBlock.classList.toggle('d-none', t !== 'category');
    document.querySelectorAll('.cat-col').forEach(el => el.classList.toggle('d-none', t !== 'category'));
    document.querySelectorAll('.opt-radio, .opt-check').forEach(el => { if (t === 'category') el.classList.add('d-none'); });
    document.querySelectorAll('.option-row input[type=file]').forEach(el => el.closest('div').classList.toggle('d-none', t === 'category'));
    // Kolom teks lebih lebar untuk soal kategori karena kolom file disembunyikan
    document.querySelectorAll('.option-row .option-text').forEach(el => el.closest('div').className = (t === 'category' ? 'col-md-9' : 'col-md-6'));
    refreshCategorySelects();
    shortBlock.classList.toggle('d-none', t !== 'short_answer');
    document.getElementById('essayBlock').classList.toggle('d-none', t !== 'essay');
    document.querySelectorAll('.opt-radio').forEach(el => el.classList.toggle('d-none', t !== 'single_choice' && t !== 'true_false'));
    document.querySelectorAll('.opt-check').forEach(el => el.classList.toggle('d-none', t !== 'multiple_choice'));
    document.querySelectorAll('.match-col').forEach(el => el.classList.toggle('d-none', t !== 'matching'));
    document.querySelectorAll('.extra-row').forEach(el => el.classList.toggle('d-none', t !== 'matching' && t !== 'category'));
    document.querySelectorAll('.option-text').forEach(el => {
      el.placeholder = t === 'matching' ? 'Pernyataan kiri (kosongkan bila hanya pengecoh)' : (t === 'category' ? 'Pernyataan (kosongkan bila tidak dipakai)' : el.dataset.ph);
    });
    if (t === 'single_choice') hint.textContent = 'Isi minimal 2 opsi, pilih satu jawaban benar.';
    else if (t === 'true_false') hint.textContent = 'Isi opsi A (Benar) dan B (Salah), pilih jawaban benar.';
    else if (t === 'multiple_choice') hint.textContent = 'Isi minimal 2 opsi, centang semua jawaban yang benar.';
    else if (t === 'matching') hint.textContent = 'Isi minimal 2 pernyataan (kolom kiri) beserta pasangan benarnya pada kolom Pasangan. Baris yang hanya berisi Pasangan (kiri kosong) menjadi pengecoh. Maksimal 8 baris.';
    else if (t === 'category') hint.textContent = 'Tulis minimal 2 pernyataan (maksimal 8), lalu pilih kategori yang benar untuk masing-masing. Siswa akan melihatnya sebagai tabel pilihan kategori seperti pada soal TKA.';
    else hint.textContent = '';
  }
  typeSel.addEventListener('change', apply);
  apply();
})();
</script>
<script src="<?= url('static/js/eq-inline.js') ?>"></script>
