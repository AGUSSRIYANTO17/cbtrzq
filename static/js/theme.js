/* RZQ EXAM — Tema warna yang bisa diubah (disimpan di browser pengguna). */
(function () {
  'use strict';
  var KEY = 'rzq_theme_v1';
  var PRESETS = [
    ['Biru', '#2f75e8'], ['Hijau', '#198754'], ['Teal', '#0f9d9a'], ['Ungu', '#7c4dff'],
    ['Merah', '#d63a3a'], ['Oranye', '#e8730c'], ['Pink', '#d6336c'], ['Cokelat', '#8a5a2b'], ['Abu', '#4b5d73']
  ];
  var DEFAULT = {primary: '#2f75e8', dark: false, preset: 'Biru'};

  function load() { try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); if (v && /^#[0-9a-f]{6}$/i.test(v.primary)) return v; } catch (e) {} return null; }
  function save(t) { try { if (t) localStorage.setItem(KEY, JSON.stringify(t)); else localStorage.removeItem(KEY); } catch (e) {} }

  function hexToHsl(h) {
    var r = parseInt(h.slice(1, 3), 16) / 255, g = parseInt(h.slice(3, 5), 16) / 255, b = parseInt(h.slice(5, 7), 16) / 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, s = 0, hh = 0, d = mx - mn;
    if (d) {
      s = l > .5 ? d / (2 - mx - mn) : d / (mx + mn);
      hh = mx === r ? ((g - b) / d + (g < b ? 6 : 0)) : mx === g ? (b - r) / d + 2 : (r - g) / d + 4; hh *= 60;
    }
    return [hh, s * 100, l * 100];
  }
  function hsl(h, s, l) { return 'hsl(' + Math.round(h) + ',' + Math.round(Math.max(0, Math.min(100, s))) + '%,' + Math.round(Math.max(0, Math.min(100, l))) + '%)'; }
  function rgbOf(h) { return parseInt(h.slice(1, 3), 16) + ',' + parseInt(h.slice(3, 5), 16) + ',' + parseInt(h.slice(5, 7), 16); }

  function apply(t) {
    var root = document.documentElement, st = document.getElementById('rzq-theme-style');
    if (!t) { root.removeAttribute('data-bs-theme'); root.removeAttribute('data-rzq-theme'); if (st) st.remove(); ['--sidebar-bg', '--sidebar-bg-2', '--sidebar-active-bg', '--brand-accent', '--blue'].forEach(function (k) { root.style.removeProperty(k); }); return; }
    var P = t.primary, c = hexToHsl(P), H = c[0], S = Math.max(25, Math.min(c[1], 90));
    var dark = hsl(H, S * .55, c[2] > 60 ? 12 : 14), dark2 = hsl(H, S * .5, 22), pd = hsl(H, S, Math.max(10, c[2] - 10)), pl = hsl(H + 20, S, Math.min(60, c[2] + 8));
    root.style.setProperty('--sidebar-bg', dark); root.style.setProperty('--sidebar-bg-2', dark2);
    root.style.setProperty('--sidebar-active-bg', 'linear-gradient(100deg,' + P + ',' + pl + ')');
    root.style.setProperty('--brand-accent', P); root.style.setProperty('--blue', P);
    if (t.dark) root.setAttribute('data-bs-theme', 'dark'); else root.removeAttribute('data-bs-theme');
    root.setAttribute('data-rzq-theme', t.dark ? 'dark' : 'light');
    if (!st) { st = document.createElement('style'); st.id = 'rzq-theme-style'; document.head.appendChild(st); }
    st.textContent =
      ':root{--bs-primary:' + P + ';--bs-primary-rgb:' + rgbOf(P) + ';--bs-link-color:' + P + ';--bs-link-hover-color:' + pd + ';--bs-link-color-rgb:' + rgbOf(P) + ';}' +
      '.btn-primary{--bs-btn-bg:' + P + ';--bs-btn-border-color:' + P + ';--bs-btn-hover-bg:' + pd + ';--bs-btn-hover-border-color:' + pd + ';--bs-btn-active-bg:' + pd + ';--bs-btn-active-border-color:' + pd + ';--bs-btn-disabled-bg:' + P + ';--bs-btn-disabled-border-color:' + P + ';--bs-btn-focus-shadow-rgb:' + rgbOf(P) + ';}' +
      '.btn-outline-primary{--bs-btn-color:' + P + ';--bs-btn-border-color:' + P + ';--bs-btn-hover-bg:' + P + ';--bs-btn-hover-border-color:' + P + ';--bs-btn-active-bg:' + P + ';--bs-btn-active-border-color:' + P + ';}' +
      '.text-primary{color:' + P + '!important}.bg-primary,.text-bg-primary{background-color:' + P + '!important}.border-primary{border-color:' + P + '!important}' +
      '.nav-pills .nav-link.active,.page-item.active .page-link,.progress-bar{background-color:' + P + '}.form-check-input:checked{background-color:' + P + ';border-color:' + P + '}' +
      '.form-control:focus,.form-select:focus{border-color:' + P + ';box-shadow:0 0 0 .2rem rgba(' + rgbOf(P) + ',.2)}' +
      (t.dark ? 'body.app-with-sidebar,body{background:#0e1520!important;color:#e3e9f1}.bg-light{background-color:#162131!important}.card,.modal-content{background:#162131;border-color:#233247}.table{--bs-table-bg:transparent;--bs-table-color:#e3e9f1}.text-secondary{color:#9aabc0!important}.form-control,.form-select{background-color:#0f1925;border-color:#2b3b52;color:#e3e9f1}.border{border-color:#2b3b52!important}.question-audio-box{background:#162131;border-color:#2b3b52}' : '');
  }

  var cur = load(); if (cur) apply(cur);
  window.RZQTheme = {apply: apply};

  function ui() {
    var wrap = document.createElement('div');
    wrap.id = 'rzqThemeBox';
    wrap.style.cssText = 'position:fixed;right:14px;bottom:14px;z-index:2000;font-size:14px';
    wrap.innerHTML =
      '<button type="button" id="rzqThemeBtn" title="Tema warna" aria-label="Tema warna" style="width:44px;height:44px;border-radius:50%;border:0;background:var(--brand-accent,#2f75e8);color:#fff;box-shadow:0 4px 14px rgba(0,0,0,.25);font-size:20px;line-height:1"><i class="bi bi-palette-fill"></i></button>' +
      '<div id="rzqThemePanel" class="card shadow" style="display:none;position:absolute;right:0;bottom:54px;width:250px"><div class="card-body p-3">' +
      '<div class="fw-semibold mb-2">Tema warna</div><div id="rzqSw" class="d-flex flex-wrap gap-2 mb-3"></div>' +
      '<label class="form-label small mb-1">Warna kustom</label><input type="color" id="rzqCustom" class="form-control form-control-color w-100 mb-3" value="#2f75e8">' +
      '<div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="rzqDark"><label class="form-check-label" for="rzqDark">Mode gelap</label></div>' +
      '<button type="button" class="btn btn-sm btn-outline-secondary w-100" id="rzqReset">Kembalikan default</button>' +
      '<div class="form-text mt-2">Tema disimpan di browser perangkat ini.</div></div></div>';
    document.body.appendChild(wrap);
    var sw = wrap.querySelector('#rzqSw'), custom = wrap.querySelector('#rzqCustom'), dark = wrap.querySelector('#rzqDark');
    function state() { return load() || {primary: DEFAULT.primary, dark: false, preset: 'Biru'}; }
    function set(p, name) { var t = state(); t.primary = p; t.preset = name || 'Kustom'; save(t); apply(t); custom.value = p; mark(); }
    function mark() { var t = state(); Array.prototype.forEach.call(sw.children, function (b) { b.style.outline = (load() && b.dataset.c.toLowerCase() === t.primary.toLowerCase()) ? '3px solid #000' : '0'; }); dark.checked = !!t.dark; }
    PRESETS.forEach(function (p) {
      var b = document.createElement('button'); b.type = 'button'; b.title = p[0]; b.dataset.c = p[1];
      b.style.cssText = 'width:28px;height:28px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #aaa;background:' + p[1];
      b.addEventListener('click', function () { set(p[1], p[0]); }); sw.appendChild(b);
    });
    custom.addEventListener('input', function () { set(custom.value, 'Kustom'); });
    dark.addEventListener('change', function () { var t = state(); t.dark = dark.checked; save(t); apply(t); });
    wrap.querySelector('#rzqReset').addEventListener('click', function () { save(null); apply(null); custom.value = '#2f75e8'; mark(); });
    wrap.querySelector('#rzqThemeBtn').addEventListener('click', function () { var p = wrap.querySelector('#rzqThemePanel'); p.style.display = p.style.display === 'none' ? 'block' : 'none'; });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) wrap.querySelector('#rzqThemePanel').style.display = 'none'; });
    var t0 = load(); if (t0) custom.value = t0.primary; mark();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ui); else ui();
})();
