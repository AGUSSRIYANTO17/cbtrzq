<?php
/**
 * Alat bantu editor: sisipkan rumus LaTeX / penanda bahasa ke kolom yang terakhir difokus + pratinjau hasil.
 * Variabel opsional: $helper_form_id (id <form>), $helper_preview_fields (peta label => name field) untuk pratinjau.
 */
$mhFormId = $helper_form_id ?? 'mathHelperForm';
$mhTpl = [
    'Matematika' => [
        ['Pecahan', '$\\frac{a}{b}$'], ['Akar', '$\\sqrt{x}$'], ['Akar n', '$\\sqrt[3]{x}$'], ['Pangkat', '$x^{2}$'], ['Indeks', '$x_{i}$'],
        ['Sigma', '$\\sum_{i=1}^{n} i$'], ['Integral', '$\\int_{a}^{b} f(x)\\,dx$'], ['Limit', '$\\lim_{x\\to 0} \\frac{\\sin x}{x}$'],
        ['Log', '$\\log_{a} b$'], ['Trigonometri', '$\\sin\\theta,\\ \\cos\\theta$'], ['Vektor', '$\\vec{v}$'], ['Matriks', '$\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}$'],
        ['Sistem persamaan', '$$\\begin{cases} x+y=5 \\\\ x-y=1 \\end{cases}$$'], ['Rumus ABC', '$$x=\\frac{-b\\pm\\sqrt{b^{2}-4ac}}{2a}$$'],
        ['≤ ≥ ≠', '$\\leq\\ \\geq\\ \\neq$'], ['π ∞', '$\\pi,\\ \\infty$'], ['Derajat', '$30^{\\circ}$'], ['Peluang', '$\\binom{n}{k}$'],
    ],
    'Kimia & Fisika' => [
        ['Rumus kimia', '$\\ce{H2SO4}$'], ['Reaksi', '$\\ce{2H2 + O2 -> 2H2O}$'], ['Ion', '$\\ce{SO4^2-}$'], ['Satuan', '$9{,}8\\ \\mathrm{m/s^{2}}$'], ['Notasi ilmiah', '$3\\times10^{8}\\ \\mathrm{m/s}$'],
    ],
    'Bahasa lain' => [
        ['Arab (RTL)', '<span lang="ar" dir="rtl">كتاب</span>'], ['Jepang', '<span lang="ja">日本語</span>'], ['Furigana', '<ruby>漢字<rt>かんじ</rt></ruby>'],
        ['Mandarin', '<span lang="zh">汉语</span>'], ['Korea', '<span lang="ko">한국어</span>'], ['Pinyin', '<ruby>汉<rt>hàn</rt></ruby>'],
    ],
];

$mhPalette = [
    'Struktur' => [
        ['\\frac{a}{b}', '\\frac{▢}{▢}'], ['\\sqrt{x}', '\\sqrt{▢}'], ['\\sqrt[n]{x}', '\\sqrt[▢]{▢}'], ['x^{n}', '▢^{▢}'], ['x_{i}', '▢_{▢}'], ['x_{i}^{n}', '▢_{▢}^{▢}'],
        ['\\sum_{i=1}^{n}', '\\sum_{▢=▢}^{▢} ▢'], ['\\int_{a}^{b}', '\\int_{▢}^{▢} ▢\\,dx'], ['\\lim_{x\\to a}', '\\lim_{▢\\to ▢} ▢'], ['\\prod', '\\prod_{▢}^{▢} ▢'],
        ['\\left(\\right)', '\\left( ▢ \\right)'], ['\\left[\\right]', '\\left[ ▢ \\right]'], ['\\left|\\right|', '\\left| ▢ \\right|'], ['\\binom{n}{k}', '\\binom{▢}{▢}'],
        ['\\overline{x}', '\\overline{▢}'], ['\\vec{v}', '\\vec{▢}'], ['\\hat{x}', '\\hat{▢}'], ['\\dot{x}', '\\dot{▢}'], ['\\underbrace{}', '\\underbrace{▢}_{▢}'],
        ['\\begin{pmatrix}a&b\\\\c&d\\end{pmatrix}', '\\begin{pmatrix} ▢ & ▢ \\\\ ▢ & ▢ \\end{pmatrix}'], ['\\begin{vmatrix}a&b\\\\c&d\\end{vmatrix}', '\\begin{vmatrix} ▢ & ▢ \\\\ ▢ & ▢ \\end{vmatrix}'], ['\\begin{cases}x\\\\y\\end{cases}', '\\begin{cases} ▢ \\\\ ▢ \\end{cases}'],
        ['\\sin', '\\sin ▢'], ['\\cos', '\\cos ▢'], ['\\tan', '\\tan ▢'], ['\\log', '\\log_{▢} ▢'], ['\\ln', '\\ln ▢'],
    ],
    'Operator' => [
        ['\\pm','\\pm'],['\\mp','\\mp'],['\\times','\\times'],['\\div','\\div'],['\\cdot','\\cdot'],['\\ast','\\ast'],['\\leq','\\leq'],['\\geq','\\geq'],['\\neq','\\neq'],['\\approx','\\approx'],['\\equiv','\\equiv'],['\\sim','\\sim'],['\\propto','\\propto'],['\\ll','\\ll'],['\\gg','\\gg'],
        ['\\in','\\in'],['\\notin','\\notin'],['\\subset','\\subset'],['\\subseteq','\\subseteq'],['\\cup','\\cup'],['\\cap','\\cap'],['\\emptyset','\\emptyset'],['\\forall','\\forall'],['\\exists','\\exists'],['\\neg','\\neg'],['\\land','\\land'],['\\lor','\\lor'],
    ],
    'Panah' => [
        ['\\to','\\to'],['\\leftarrow','\\leftarrow'],['\\leftrightarrow','\\leftrightarrow'],['\\Rightarrow','\\Rightarrow'],['\\Leftarrow','\\Leftarrow'],['\\Leftrightarrow','\\Leftrightarrow'],['\\uparrow','\\uparrow'],['\\downarrow','\\downarrow'],['\\rightleftharpoons','\\rightleftharpoons'],['\\mapsto','\\mapsto'],
    ],
    'Yunani' => [
        ['\\alpha','\\alpha'],['\\beta','\\beta'],['\\gamma','\\gamma'],['\\delta','\\delta'],['\\epsilon','\\epsilon'],['\\theta','\\theta'],['\\lambda','\\lambda'],['\\mu','\\mu'],['\\pi','\\pi'],['\\rho','\\rho'],['\\sigma','\\sigma'],['\\tau','\\tau'],['\\phi','\\phi'],['\\omega','\\omega'],
        ['\\Delta','\\Delta'],['\\Sigma','\\Sigma'],['\\Omega','\\Omega'],['\\Phi','\\Phi'],['\\Pi','\\Pi'],['\\Theta','\\Theta'],
    ],
    'Lainnya' => [
        ['\\infty','\\infty'],['\\partial','\\partial'],['\\nabla','\\nabla'],['\\angle','\\angle'],['\\triangle','\\triangle'],['\\perp','\\perp'],['\\parallel','\\parallel'],['^{\\circ}','^{\\circ}'],['\\therefore','\\therefore'],['\\ldots','\\ldots'],['\\mathbb{R}','\\mathbb{R}'],['\\mathbb{N}','\\mathbb{N}'],['\\mathbb{Z}','\\mathbb{Z}'],['\\ce{H2O}','\\ce{▢}'],
    ],
];
?>
<div class="card border-info mb-3" id="mathHelper" data-form="<?= e($mhFormId) ?>">
  <div class="card-header py-2 d-flex align-items-center gap-2">
    <strong class="small"><i class="bi bi-calculator"></i> Alat Rumus (LaTeX) &amp; Bahasa Lain</strong>
    <span class="small text-secondary d-none d-md-inline">Klik tombol untuk menyisipkan ke kolom yang sedang aktif.</span>
    <button type="button" class="btn btn-sm btn-info ms-auto" id="mhPreviewBtn"><i class="bi bi-eye"></i> Pratinjau</button>
  </div>
  <div class="card-body py-2">
    <?php foreach ($mhTpl as $group => $items): ?>
    <div class="mb-1"><span class="small fw-semibold text-secondary me-1"><?= e($group) ?>:</span>
      <?php foreach ($items as [$label, $snippet]): ?><button type="button" class="btn btn-outline-secondary btn-sm py-0 mh-ins" data-snippet="<?= e($snippet) ?>"><?= e($label) ?></button> <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="border rounded mt-2 mb-2" id="eqEditor">
      <div class="d-flex align-items-center gap-2 px-2 py-1 bg-light border-bottom">
        <strong class="small"><i class="bi bi-pi"></i> Editor Persamaan (seperti Microsoft Equation)</strong>
        <button type="button" class="btn btn-sm btn-link ms-auto p-0" id="eqToggle">Buka / tutup</button>
      </div>
      <div class="p-2 d-none" id="eqBody">
        <ul class="nav nav-pills nav-sm mb-2 small" id="eqTabs">
          <?php $i = 0; foreach ($mhPalette as $g => $_): ?><li class="nav-item"><button type="button" class="nav-link py-1 px-2<?= $i++ === 0 ? ' active' : '' ?>" data-tab="<?= e($g) ?>"><?= e($g) ?></button></li><?php endforeach; ?>
        </ul>
        <?php $i = 0; foreach ($mhPalette as $g => $items): ?>
        <div class="eq-pal d-flex flex-wrap gap-1 mb-2<?= $i++ === 0 ? '' : ' d-none' ?>" data-tab="<?= e($g) ?>">
          <?php foreach ($items as [$face, $ins]): ?><button type="button" class="btn btn-outline-dark btn-sm eq-key" data-face="<?= e($face) ?>" data-ins="<?= e($ins) ?>" title="<?= e(str_replace('▢', '…', $ins)) ?>"></button><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <label class="form-label small mb-1">Persamaan (LaTeX) — ketik atau klik tombol di atas. Tanda <span class="fw-bold">▢</span> = isian, tekan <kbd>Tab</kbd> untuk loncat ke isian berikutnya.</label>
        <textarea class="form-control font-monospace" id="eqInput" rows="2" placeholder="contoh: \frac{-b\pm\sqrt{b^{2}-4ac}}{2a}"></textarea>
        <div class="border rounded bg-white p-3 mt-2 text-center overflow-auto" id="eqLive" style="min-height:3.5rem"></div>
        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
          <button type="button" class="btn btn-primary btn-sm" id="eqInsInline"><i class="bi bi-box-arrow-in-down"></i> Sisipkan (sebaris)</button>
          <button type="button" class="btn btn-outline-primary btn-sm" id="eqInsBlock">Sisipkan (blok tengah)</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="eqClear">Bersihkan</button>
          <span class="small text-secondary ms-auto">Tips Word: salin persamaan dari Microsoft Word lalu <kbd>Ctrl+V</kbd> di kolom soal — otomatis menjadi rumus.</span>
        </div>
      </div>
    </div>
    <div class="form-text mt-2">Tulis rumus di antara <code>$ ... $</code> (satu baris) atau <code>$$ ... $$</code> (blok). Bahasa Arab/Jepang/Mandarin/Korea dapat diketik langsung (Unicode); teks Arab otomatis rata kanan. Contoh bahasa memakai tag <code>&lt;span lang="ar" dir="rtl"&gt;</code>.</div>
    <div id="mhPreview" class="border rounded p-3 mt-2 bg-white d-none"></div>
  </div>
</div>
<script>window.RZQ_PALETTE = <?= json_encode($mhPalette, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script>
(() => {
  const box = document.getElementById('mathHelper');
  const form = box.closest('form') || document.getElementById(box.dataset.form) || document.querySelector('form');
  let target = form.querySelector('textarea[name=text], textarea[name=content]');
  form.addEventListener('focusin', e => {
    if ((e.target.matches('textarea') || e.target.matches('input[type=text], input:not([type])')) && !e.target.closest('#mathHelper')) target = e.target;
  });
  function insertText(ins) {
    const a = target.selectionStart ?? target.value.length, b = target.selectionEnd ?? a;
    target.value = target.value.slice(0, a) + ins + target.value.slice(b);
    target.focus();
    target.setSelectionRange(a + ins.length, a + ins.length);
    target.dispatchEvent(new Event('input', {bubbles: true}));
  }
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  box.querySelectorAll('.mh-ins').forEach(btn => btn.addEventListener('click', () => {
    if (!target) return;
    const s = btn.dataset.snippet;
    const a = target.selectionStart ?? target.value.length, b = target.selectionEnd ?? a;
    const sel = target.value.slice(a, b);
    // Bila ada teks terpilih pada tag bahasa, bungkus teks terpilih; selain itu sisipkan contoh.
    let ins = s;
    if (sel && /^<span /.test(s)) ins = s.replace(/>[^<]*</, '>' + sel.replace(/\$/g, '$$$$') + '<');
    target.value = target.value.slice(0, a) + ins + target.value.slice(b);
    target.focus();
    target.setSelectionRange(a + ins.length, a + ins.length);
    target.dispatchEvent(new Event('input', {bubbles: true}));
  }));

  // ===== Editor Persamaan =====
  const eqBody = document.getElementById('eqBody'), eqInput = document.getElementById('eqInput'), eqLive = document.getElementById('eqLive');
  document.getElementById('eqToggle').addEventListener('click', () => { eqBody.classList.toggle('d-none'); renderLive(); });
  document.querySelectorAll('#eqTabs button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#eqTabs button').forEach(x => x.classList.toggle('active', x === b));
    document.querySelectorAll('#eqEditor .eq-pal').forEach(p => p.classList.toggle('d-none', p.dataset.tab !== b.dataset.tab));
  }));
  const renderTex = (tex, el, display) => {
    if (!window.RZQMath) { el.textContent = tex; return; }
    window.RZQMath.load().then(() => {
      if (window.katex) { try { window.katex.render(tex.replace(/▢/g, '\\square '), el, {throwOnError: false, displayMode: !!display, strict: 'ignore'}); } catch (e) { el.textContent = tex; } }
      else el.textContent = tex;
    });
  };
  function renderLive() {
    const v = eqInput.value.trim();
    if (!v) { eqLive.innerHTML = '<span class="text-secondary small">Pratinjau persamaan tampil di sini.</span>'; return; }
    renderTex(v, eqLive, true);
  }
  document.querySelectorAll('#eqEditor .eq-key').forEach(k => {
    k.textContent = k.dataset.face.replace(/▢/g, '');
    window.addEventListener('load', () => renderTex(k.dataset.face.replace(/▢/g, ''), k, false));
    k.addEventListener('mousedown', e => e.preventDefault());
    k.addEventListener('click', () => {
      const a = eqInput.selectionStart, b = eqInput.selectionEnd, sel = eqInput.value.slice(a, b);
      let ins = k.dataset.ins;
      if (sel) ins = ins.replace('▢', sel); // bungkus teks terpilih pada isian pertama
      eqInput.value = eqInput.value.slice(0, a) + ins + eqInput.value.slice(b);
      const first = eqInput.value.indexOf('▢', a);
      if (first >= 0 && first < a + ins.length + 1) eqInput.setSelectionRange(first, first + 1);
      else eqInput.setSelectionRange(a + ins.length, a + ins.length);
      eqInput.focus(); renderLive();
    });
  });
  eqInput.addEventListener('input', renderLive);
  eqInput.addEventListener('keydown', e => {
    if (e.key === 'Tab' && !e.shiftKey) {
      const i = eqInput.value.indexOf('▢', eqInput.selectionEnd > eqInput.selectionStart ? eqInput.selectionStart + 1 : eqInput.selectionEnd);
      if (i >= 0) { e.preventDefault(); eqInput.setSelectionRange(i, i + 1); }
    }
  });
  const insertEq = display => {
    let tex = eqInput.value.trim().replace(/▢/g, '');
    if (!tex || !target) return;
    insertText(display ? '$$' + tex + '$$' : '$' + tex + '$');
  };
  document.getElementById('eqInsInline').addEventListener('click', () => insertEq(false));
  document.getElementById('eqInsBlock').addEventListener('click', () => insertEq(true));
  document.getElementById('eqClear').addEventListener('click', () => { eqInput.value = ''; renderLive(); });

  // Tempel dari Microsoft Word: persamaan Word (OMML) diubah ke LaTeX di server.
  const pasteUrl = <?= json_dumps(url('guru/omml-paste')) ?>;
  form.addEventListener('paste', async e => {
    const t = e.target;
    if (!(t.matches('textarea') || t.matches('input[type=text], input:not([type])')) || t.closest('#mathHelper')) return;
    const html = e.clipboardData && e.clipboardData.getData('text/html');
    if (!html || html.indexOf('msEquation') === -1) return;
    e.preventDefault();
    target = t;
    const fd = new FormData(); fd.append('html', html); fd.append('csrf_token', csrf);
    try {
      const r = await fetch(pasteUrl, {method: 'POST', body: fd, credentials: 'same-origin'});
      const d = await r.json();
      insertText(d.ok ? d.text : (e.clipboardData.getData('text/plain') || ''));
    } catch (err) { insertText(e.clipboardData.getData('text/plain') || ''); }
  });
  const prev = document.getElementById('mhPreview');
  document.getElementById('mhPreviewBtn').addEventListener('click', async () => {
    const fd = new FormData();
    const q = form.querySelector('textarea[name=text], textarea[name=content]');
    if (q) fd.append('rich[Pertanyaan / Isi]', q.value);
    const ag = form.querySelector('textarea[name=answer_guide]');
    if (ag && ag.value.trim()) fd.append('rich[Pedoman jawaban uraian]', ag.value);
    const ex = form.querySelector('textarea[name=explanation]');
    if (ex && ex.value.trim()) fd.append('rich[Pembahasan]', ex.value);
    form.querySelectorAll('.option-text').forEach(inp => { if (inp.value.trim() && !inp.closest('.d-none')) fd.append('plain[' + (inp.name.replace('option_', '') + '.]'), inp.value); });
    fd.append('csrf_token', csrf);
    prev.classList.remove('d-none');
    prev.textContent = 'Memuat pratinjau...';
    try {
      const res = await fetch(<?= json_dumps(url('guru/rich-preview')) ?>, {method: 'POST', body: fd, credentials: 'same-origin'});
      const data = await res.json();
      prev.innerHTML = '';
      (data.items || []).forEach(it => {
        const row = document.createElement('div');
        row.className = 'mb-2';
        row.innerHTML = '<div class="small text-secondary">' + it.label + '</div><div class="question-rich-content i18n"></div>';
        row.lastChild.innerHTML = it.html;
        prev.appendChild(row);
      });
      if (!data.items || !data.items.length) prev.textContent = 'Belum ada teks untuk dipratinjau.';
      if (window.RZQMath) window.RZQMath.render(prev);
    } catch (err) {
      prev.textContent = 'Pratinjau gagal dimuat. Periksa koneksi lalu coba lagi.';
    }
  });
})();
</script>
