/* RZQ EXAM — Editor Persamaan mini per kolom (opsi jawaban). Palet dari window.RZQ_PALETTE (dibuat _math_helper.php). */
(function () {
  'use strict';
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function renderTex(tex, node, display) {
    if (!window.RZQMath) { node.textContent = tex; return; }
    window.RZQMath.load().then(function () {
      if (window.katex) { try { window.katex.render(tex.replace(/▢/g, '\\square '), node, {throwOnError: false, displayMode: !!display, strict: 'ignore'}); } catch (e) { node.textContent = tex; } }
      else node.textContent = tex;
    });
  }
  function build(ta, panel) {
    var pal = window.RZQ_PALETTE || {}, groups = Object.keys(pal);
    var tabs = el('div', 'd-flex flex-wrap gap-1 mb-2 small'), pals = el('div'), input = el('textarea', 'form-control form-control-sm font-monospace');
    input.rows = 2; input.placeholder = 'contoh: \\frac{-b\\pm\\sqrt{b^{2}-4ac}}{2a}';
    var live = el('div', 'border rounded bg-white p-2 mt-2 text-center overflow-auto'); live.style.minHeight = '3rem';
    function renderLive() {
      var v = input.value.trim();
      if (!v) { live.innerHTML = '<span class="text-secondary small">Pratinjau persamaan tampil di sini.</span>'; return; }
      renderTex(v, live, true);
    }
    function fillPal(g, box) {
      if (box.dataset.ready) return; box.dataset.ready = '1';
      (pal[g] || []).forEach(function (it) {
        var b = el('button', 'btn btn-outline-dark btn-sm'); b.type = 'button'; b.title = it[1].replace(/▢/g, '…');
        b.textContent = it[0].replace(/▢/g, '');
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function () {
          var a = input.selectionStart, z = input.selectionEnd, sel = input.value.slice(a, z), ins = it[1];
          if (sel) ins = ins.replace('▢', sel);
          input.value = input.value.slice(0, a) + ins + input.value.slice(z);
          var f = input.value.indexOf('▢', a);
          if (f >= 0 && f < a + ins.length + 1) input.setSelectionRange(f, f + 1); else input.setSelectionRange(a + ins.length, a + ins.length);
          input.focus(); renderLive();
        });
        box.appendChild(b);
        renderTex(it[0].replace(/▢/g, ''), b, false);
      });
    }
    groups.forEach(function (g, i) {
      var tb = el('button', 'btn btn-sm ' + (i ? 'btn-outline-secondary' : 'btn-secondary')); tb.type = 'button'; tb.textContent = g;
      var box = el('div', 'd-flex flex-wrap gap-1 mb-2' + (i ? ' d-none' : '')); box.dataset.g = g;
      tb.addEventListener('click', function () {
        Array.prototype.forEach.call(tabs.children, function (x) { x.className = 'btn btn-sm btn-outline-secondary'; });
        tb.className = 'btn btn-sm btn-secondary';
        Array.prototype.forEach.call(pals.children, function (p) { p.classList.add('d-none'); });
        box.classList.remove('d-none'); fillPal(g, box);
      });
      tabs.appendChild(tb); pals.appendChild(box); if (!i) fillPal(g, box);
    });
    input.addEventListener('input', renderLive);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Tab' && !e.shiftKey) {
        var i = input.value.indexOf('▢', input.selectionEnd > input.selectionStart ? input.selectionStart + 1 : input.selectionEnd);
        if (i >= 0) { e.preventDefault(); input.setSelectionRange(i, i + 1); }
      }
    });
    function insert(display) {
      var tex = input.value.trim().replace(/▢/g, ''); if (!tex) return;
      var a = ta.selectionStart || 0, z = ta.selectionEnd || 0, s = display ? '$$' + tex + '$$' : '$' + tex + '$';
      ta.value = ta.value.slice(0, a) + s + ta.value.slice(z);
      ta.dispatchEvent(new Event('input', {bubbles: true}));
      ta.setSelectionRange(a + s.length, a + s.length);
    }
    var bar = el('div', 'd-flex flex-wrap gap-2 mt-2');
    [['Sisipkan (sebaris)', 'btn-primary', function () { insert(false); }], ['Sisipkan (blok)', 'btn-outline-primary', function () { insert(true); }],
     ['Bersihkan', 'btn-outline-secondary', function () { input.value = ''; renderLive(); }], ['Tutup', 'btn-outline-secondary ms-auto', function () { panel.classList.add('d-none'); }]
    ].forEach(function (d) { var b = el('button', 'btn btn-sm ' + d[1], d[0]); b.type = 'button'; b.addEventListener('click', d[2]); bar.appendChild(b); });
    var lab = el('div', 'form-text mb-1', 'Ketik LaTeX atau klik tombol. <b>▢</b> = isian, tekan <kbd>Tab</kbd> untuk isian berikutnya.');
    [tabs, pals, lab, input, live, bar].forEach(function (n) { panel.appendChild(n); });
    renderLive();
  }
  window.RZQInlineEq = {
    toggle: function (ta, panel) {
      if (!panel.dataset.built) { panel.dataset.built = '1'; build(ta, panel); panel.classList.remove('d-none'); }
      else panel.classList.toggle('d-none');
    }
  };
})();
