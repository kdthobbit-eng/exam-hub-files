/* Admin Panel copy checking desk (/xl-admin/?t=check&c=ID): page marker, PDF pages, comment chips.
 * A marked page is drawn on a canvas and sent as a JPEG to /mns/ann (admin only); the server keeps it next to the original. */
(function () {
  var desk = document.getElementById('xlk'); if (!desk || !window.EHX) return;
  var A = desk.getAttribute('data-a');

  /* chips: add the phrase to the textarea just above */
  desk.addEventListener('click', function (e) {
    var c = e.target.closest('[data-chip]'); if (!c) return;
    var ta = c.closest('.xlk-sec').querySelector('textarea'); var t = c.textContent.trim();
    ta.value = ta.value.trim() ? ta.value.replace(/\s*$/, '') + (/[।.!?]$/.test(ta.value.trim()) ? ' ' : '। ') + t : t;
    ta.focus();
  });

  /* ---------- PDF pages (pdf.js from cdnjs, loaded only when the copy has a PDF) ---------- */
  var PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/';
  var pdfLib = null;
  function loadPdf() {
    if (pdfLib) return pdfLib;
    pdfLib = new Promise(function (ok, no) {
      if (window.pdfjsLib) return ok(window.pdfjsLib);
      var s = document.createElement('script'); s.src = PDFJS + 'pdf.min.js';
      s.onload = function () { window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS + 'pdf.worker.min.js'; ok(window.pdfjsLib); };
      s.onerror = function () { no(new Error('PDF खोलने वाला हिस्सा नहीं आया, इंटरनेट देखें')); };
      document.head.appendChild(s);
    });
    return pdfLib;
  }
  var docs = {}; /* file index -> pdf document */
  function pdfDoc(i, url) { if (!docs[i]) docs[i] = loadPdf().then(function (L) { return L.getDocument({ url: url, withCredentials: true }).promise; }); return docs[i]; }
  function renderPage(doc, p, width) {
    return doc.getPage(p).then(function (pg) {
      var v1 = pg.getViewport({ scale: 1 }), sc = width / v1.width, vp = pg.getViewport({ scale: sc });
      var c = document.createElement('canvas'); c.width = Math.round(vp.width); c.height = Math.round(vp.height);
      var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
      return pg.render({ canvasContext: x, viewport: vp }).promise.then(function () { return c; });
    });
  }
  Array.prototype.forEach.call(desk.querySelectorAll('.xlk-pdf'), function (box) {
    var url = box.getAttribute('data-pdf'), i = box.getAttribute('data-i'), ann = {};
    try { ann = JSON.parse(box.getAttribute('data-ann') || '{}') || {}; } catch (e) {}
    var wrap = box.querySelector('.xlk-pages');
    pdfDoc(i, url).then(function (doc) {
      wrap.innerHTML = '';
      var chain = Promise.resolve();
      for (var p = 1; p <= Math.min(doc.numPages, 60); p++) (function (p) {
        var k = i + '-' + p, fig = document.createElement('figure');
        fig.className = 'xlk-pg' + (ann[k] ? ' done' : ''); fig.setAttribute('data-k', k); fig.setAttribute('data-pdf-i', i); fig.setAttribute('data-p', p);
        if (ann[k]) fig.setAttribute('data-ann', ann[k]);
        fig.innerHTML = '<button type="button" class="xlk-open" data-xlk-open></button><figcaption><b>' + (parseInt(i, 10) + 1) + '.' + p + '</b><span class="xlk-ok">✓ जाँचा</span><button type="button" class="xlk-btn" data-xlk-open>✏ निशान लगाएँ</button></figcaption>';
        wrap.appendChild(fig);
        chain = chain.then(function () {
          if (ann[k]) { var im = new Image(); im.src = ann[k]; im.alt = ''; fig.firstChild.appendChild(im); return; }
          return renderPage(doc, p, 360).then(function (c) { var im = new Image(); im.src = c.toDataURL('image/jpeg', .8); im.alt = ''; fig.firstChild.appendChild(im); });
        });
      })(p);
      if (doc.numPages > 60) wrap.insertAdjacentHTML('beforeend', '<p class="xla-muted">पहले 60 पन्ने दिखाए गए हैं, बाकी "पूरा खोलें" से देखें।</p>');
    }).catch(function (e) { wrap.innerHTML = '<p class="xla-muted">PDF यहाँ नहीं खुली (' + (e.message || 'error') + '). ऊपर "पूरा खोलें" दबाएँ।</p>'; });
  });

  /* ---------- marker ---------- */
  var ed = document.getElementById('xlk-ed'), stage = document.getElementById('xlk-stage'), cv = document.getElementById('xlk-cv'), cx = cv.getContext('2d'), msg = document.getElementById('xlk-msg');
  var base = null, ops = [], cur = null, tool = 'pen', col = '#d62718', zoom = 1, fig = null, dirty = false, busy = false;
  function say(t, bad) { msg.textContent = t || ''; msg.className = 'xlk-msg' + (bad ? ' bad' : ''); }
  function W() { return base.width; }
  function lw() { return Math.max(2, W() / 320); }
  function draw() {
    cv.width = base.width; cv.height = base.height; cx.drawImage(base, 0, 0);
    ops.concat(cur ? [cur] : []).forEach(function (o) {
      cx.save(); cx.lineCap = 'round'; cx.lineJoin = 'round';
      if (o.t === 'pen' || o.t === 'hl') {
        cx.strokeStyle = o.t === 'hl' ? 'rgba(255,214,0,.38)' : o.c; cx.lineWidth = o.t === 'hl' ? lw() * 7 : lw();
        if (o.t === 'hl') cx.globalCompositeOperation = 'multiply';
        cx.beginPath(); o.p.forEach(function (q, j) { j ? cx.lineTo(q[0], q[1]) : cx.moveTo(q[0], q[1]); }); if (o.p.length === 1) cx.lineTo(o.p[0][0] + .1, o.p[0][1]); cx.stroke();
      } else if (o.t === 'tick' || o.t === 'cross') {
        var s = W() / 22, x = o.x, y = o.y; cx.strokeStyle = o.c; cx.lineWidth = lw() * 1.8; cx.beginPath();
        if (o.t === 'tick') { cx.moveTo(x - s * .5, y); cx.lineTo(x - s * .1, y + s * .45); cx.lineTo(x + s * .6, y - s * .55); }
        else { cx.moveTo(x - s * .45, y - s * .45); cx.lineTo(x + s * .45, y + s * .45); cx.moveTo(x + s * .45, y - s * .45); cx.lineTo(x - s * .45, y + s * .45); }
        cx.stroke();
      } else if (o.t === 'text') {
        var fs = Math.round(W() / 30); cx.font = '700 ' + fs + 'px Mukta, "Noto Sans Devanagari", sans-serif'; cx.fillStyle = o.c; cx.textBaseline = 'top';
        o.s.split('\n').forEach(function (ln, j) { cx.fillText(ln, o.x, o.y + j * fs * 1.25); });
      }
      cx.restore();
    });
  }
  function fit() { var r = stage.getBoundingClientRect(); zoom = Math.max(.1, Math.min(1, (r.width - 24) / base.width, (r.height - 24) / base.height)); size(); }
  function size() { cv.style.width = Math.round(base.width * zoom) + 'px'; cv.style.height = Math.round(base.height * zoom) + 'px'; }
  function pt(e) { var r = cv.getBoundingClientRect(); return [(e.clientX - r.left) * base.width / r.width, (e.clientY - r.top) * base.height / r.height]; }
  function toCanvas(img) { var m = 2200, s = Math.min(1, m / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s); var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height); return c; }
  function loadImg(src) { return new Promise(function (ok, no) { var im = new Image(); im.onload = function () { ok(im); }; im.onerror = function () { no(new Error('पन्ना नहीं खुला')); }; im.src = src; }); }
  function source(f, orig) {
    var a = f.getAttribute('data-ann');
    if (a && !orig) return loadImg(a).then(toCanvas);
    if (f.hasAttribute('data-pdf-i')) { var i = f.getAttribute('data-pdf-i'), box = desk.querySelector('.xlk-pdf[data-i="' + i + '"]'); return pdfDoc(i, box.getAttribute('data-pdf')).then(function (d) { return renderPage(d, parseInt(f.getAttribute('data-p'), 10), 1700); }); }
    return loadImg(f.getAttribute('data-src')).then(toCanvas);
  }
  function open(f, orig) {
    fig = f; ops = []; cur = null; dirty = false; ed.hidden = false; document.documentElement.classList.add('xlk-lock'); say('पन्ना खुल रहा है…');
    source(f, orig).then(function (c) { base = c; draw(); fit(); say(f.getAttribute('data-ann') && !orig ? 'पहले लगे निशान के ऊपर जोड़ें, या "मूल से" दबाएँ' : ''); })
      .catch(function (e) { say(e.message, true); });
  }
  function close() { if (dirty && !confirm('निशान सेव नहीं हुए। बिना सेव किए बंद करें?')) return; ed.hidden = true; document.documentElement.classList.remove('xlk-lock'); base = null; }
  desk.addEventListener('click', function (e) { var b = e.target.closest('[data-xlk-open]'); if (b) open(b.closest('.xlk-pg')); });

  cv.addEventListener('pointerdown', function (e) {
    if (!base || busy) return; e.preventDefault(); var p = pt(e);
    if (tool === 'pen' || tool === 'hl') { cur = { t: tool, c: col, p: [p] }; cv.setPointerCapture(e.pointerId); }
    else if (tool === 'text') { var s = prompt('क्या लिखना है? (जैसे: 4/5, सही, यह बिंदु जोड़ें)'); if (s && s.trim()) { ops.push({ t: 'text', c: col, s: s.trim().slice(0, 200), x: p[0], y: p[1] }); dirty = true; draw(); } }
    else { ops.push({ t: tool, c: tool === 'tick' && col === '#d62718' ? '#0f8a4f' : col, x: p[0], y: p[1] }); dirty = true; draw(); }
  });
  cv.addEventListener('pointermove', function (e) { if (!cur) return; e.preventDefault(); cur.p.push(pt(e)); draw(); });
  function up() { if (!cur) return; ops.push(cur); cur = null; dirty = true; draw(); }
  cv.addEventListener('pointerup', up); cv.addEventListener('pointercancel', up);

  ed.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.hasAttribute('data-t')) { tool = b.getAttribute('data-t'); Array.prototype.forEach.call(ed.querySelectorAll('[data-t]'), function (x) { x.classList.toggle('on', x === b); }); return; }
    if (b.hasAttribute('data-c')) { col = b.getAttribute('data-c'); Array.prototype.forEach.call(ed.querySelectorAll('[data-c]'), function (x) { x.classList.toggle('on', x === b); }); return; }
    var a = b.getAttribute('data-a'); if (!a || (!base && a !== 'close')) return;
    if (a === 'close') return close();
    if (a === 'undo') { ops.pop(); dirty = true; draw(); }
    else if (a === 'zi') { zoom = Math.min(4, zoom * 1.25); size(); }
    else if (a === 'zo') { zoom = Math.max(.15, zoom / 1.25); size(); }
    else if (a === 'fit') fit();
    else if (a === 'rot') { /* turn the page with what is drawn so far */
      draw(); var c = document.createElement('canvas'); c.width = cv.height; c.height = cv.width; var x = c.getContext('2d');
      x.translate(c.width, 0); x.rotate(Math.PI / 2); x.drawImage(cv, 0, 0); base = c; ops = []; dirty = true; draw(); fit();
    }
    else if (a === 'orig') { if (confirm('सब निशान हटाकर मूल पन्ने से शुरू करें?')) { var f = fig; open(f, true); dirty = true; } }
    else if (a === 'save') save();
  });
  document.addEventListener('keydown', function (e) {
    if (ed.hidden) return;
    if (e.key === 'Escape') close();
    else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); ops.pop(); dirty = true; draw(); }
  });

  function save() {
    if (busy) return; busy = true; draw(); say('सेव हो रहा है…');
    cv.toBlob(function (blob) {
      if (!blob) { busy = false; return say('तस्वीर नहीं बनी', true); }
      fetch(EHX.api + 'ann?a=' + encodeURIComponent(A) + '&k=' + encodeURIComponent(fig.getAttribute('data-k')), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'image/jpeg', 'X-WP-Nonce': EHX.nonce }, body: blob })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.msg || j.message || 'सेव नहीं हुआ'); return j; }); })
        .then(function (j) {
          busy = false; dirty = false; fig.setAttribute('data-ann', j.url); fig.classList.add('done');
          var im = fig.querySelector('.xlk-open img'); if (!im) { im = new Image(); fig.querySelector('.xlk-open').appendChild(im); } im.src = j.url;
          var n = document.getElementById('xlk-n'); if (n) n.textContent = j.n;
          say('सेव हो गया ✓'); setTimeout(function () { if (!dirty) { ed.hidden = true; document.documentElement.classList.remove('xlk-lock'); base = null; say(''); } }, 600);
        })
        .catch(function (e) { busy = false; say(e.message, true); });
    }, 'image/jpeg', 0.86);
  }
  window.addEventListener('resize', function () { if (base && !ed.hidden) fit(); });
})();
