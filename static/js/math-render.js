/*
 * RZQ EXAM — render rumus LaTeX (KaTeX) di seluruh halaman: soal, opsi, pembahasan, wacana, cetak.
 * Delimiter: $...$ , $$...$$ , \( ... \) , \[ ... \] ; kimia: \ce{H2O} (mhchem).
 * KaTeX dimuat dari static/vendor/katex/ bila ada (untuk server tanpa internet), jika tidak dari CDN jsDelivr.
 * Bila keduanya gagal dimuat, teks rumus tetap tampil apa adanya dan ujian tetap berjalan.
 * API: window.RZQMath.render(elemen) untuk merender isi yang ditambahkan dinamis.
 */
(function () {
  'use strict';
  var ver = '0.16.11';
  var scriptEl = document.currentScript;
  var localRoot = scriptEl && scriptEl.src ? scriptEl.src.replace(/js\/math-render\.js.*$/, 'vendor/katex/') : '';
  var cdnRoot = 'https://cdn.jsdelivr.net/npm/katex@' + ver + '/dist/';
  var ready = null;

  function loadCss(href) {
    return new Promise(function (resolve, reject) {
      var l = document.createElement('link');
      l.rel = 'stylesheet'; l.href = href;
      l.onload = resolve; l.onerror = reject;
      document.head.appendChild(l);
    });
  }
  function loadJs(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src; s.async = false;
      s.onload = resolve; s.onerror = function () { s.remove(); reject(new Error('gagal: ' + src)); };
      document.head.appendChild(s);
    });
  }
  function loadFrom(root) {
    return loadCss(root + 'katex.min.css')
      .then(function () { return loadJs(root + 'katex.min.js'); })
      .then(function () { return loadJs(root + 'contrib/auto-render.min.js'); })
      .then(function () { return loadJs(root + 'contrib/mhchem.min.js').catch(function () {}); });
  }
  function load() {
    if (ready) return ready;
    ready = (localRoot ? loadFrom(localRoot).catch(function () { return loadFrom(cdnRoot); }) : loadFrom(cdnRoot))
      .then(function () { return !!window.renderMathInElement; })
      .catch(function () { return false; });
    return ready;
  }

  var options = {
    delimiters: [
      { left: '$$', right: '$$', display: true },
      { left: '\\[', right: '\\]', display: true },
      { left: '\\(', right: '\\)', display: false },
      { left: '$', right: '$', display: false }
    ],
    throwOnError: false,
    strict: 'ignore',
    ignoredClasses: ['no-math'],
    ignoredTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code', 'option', 'input']
  };

  function hasMath(el) {
    var t = el.textContent || '';
    return t.indexOf('$') !== -1 || t.indexOf('\\(') !== -1 || t.indexOf('\\[') !== -1;
  }

  function render(el) {
    el = el || document.body;
    if (!el || !hasMath(el)) return Promise.resolve(false);
    return load().then(function (ok) {
      if (!ok) return false;
      try { window.renderMathInElement(el, options); } catch (e) { /* abaikan */ }
      return true;
    });
  }

  window.RZQMath = { render: render, load: load };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { render(document.body); });
  else render(document.body);
})();
