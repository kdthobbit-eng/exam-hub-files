/* AHC Mains: start modal, exam timer, copy upload (chunked, photos compressed), submit, 20-minute break. Data: window.EHM (templates/mains.php). */
(function () {
  'use strict';
  /* settings: the inline script, else the copy kept in the page (speed-up tools can delay the inline script), else safe defaults */
  var M = window.EHM || (function () { try { var e = document.getElementById('mn-cfg'); return e ? JSON.parse(e.getAttribute('data-c') || '{}') : {}; } catch (x) { return {}; } })();
  if (!M.api) M.api = (location.origin || '') + '/wp-json/eh/v1/mns/';
  if (!M.ajax) M.ajax = (location.origin || '') + '/wp-admin/admin-ajax.php';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var skew = (M.now || Date.now() / 1000) - Date.now() / 1000;
  function now() { return Date.now() / 1000 + skew; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function hms(sec, h) { sec = Math.max(0, Math.floor(sec)); var H = Math.floor(sec / 3600), m = Math.floor(sec / 60) % 60, s = sec % 60, p = function (n) { return (n < 10 ? '0' : '') + n; }; return (h || H ? p(H) + ':' : '') + p(m) + ':' + p(s); }
  function size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  /* a non-JSON answer (hosting firewall page, PHP error page) is reported to the site so the owner can see why */
  function report(path, st, txt) {
    if (!M.ajax || !M.lognonce) return;
    try { var f = new FormData(); f.append('action', 'eh_mns_clientlog'); f.append('n', M.lognonce); f.append('p', path); f.append('s', st); f.append('x', String(txt || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').slice(0, 160)); fetch(M.ajax, { method: 'POST', credentials: 'same-origin', body: f }).catch(function () {}); } catch (e) {}
  }
  function parse(path, r) {
    return r.text().then(function (t) {
      try { return JSON.parse(t.replace(/^\uFEFF/, '').replace(/^[^{\[]*(?=[{\[])/, '')); }
      catch (e) { report(path, r.status, t); return { ok: false, bad: true, msg: 'No answer from the server (code ' + r.status + '). Please try again.', code: r.status }; }
    });
  }
  function post(path, data, again) {
    return fetch(M.api + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': M.nonce }, body: JSON.stringify(data || {}) })
      .then(function (r) { return parse(path, r); })
      .then(function (j) {
        if (j && j.bad && !again && ['paid', 'remove', 'move'].indexOf(path) < 0) return new Promise(function (ok) { setTimeout(ok, 1200); }).then(function () { return post(path, data, true); });
        if (j && (j.code === 'rest_forbidden' || j.code === 'rest_not_logged_in')) j.msg = 'Please log in again.';
        if (j && j.code === 'rest_cookie_invalid_nonce') j.msg = 'This page is out of date. Please reload it.';
        if (j && j.ok === false && !j.msg) j.msg = j.message || 'Something went wrong. Please try again.';
        return j || {};
      }, function () { return { ok: false, msg: 'Check your internet connection and try again.' }; });
  }
  /* the site header is sticky, so sticky parts of this page sit just under it */
  function hh() { var h = document.body.classList.contains('mn-focus') ? $('.mn-bar') : ($('.xh') || $('.eh-header')); document.documentElement.style.setProperty('--mn-hh', (h ? h.offsetHeight : 0) + 'px'); }
  hh(); window.addEventListener('resize', hh);

  /* ================= start modal (home) ================= */
  var modal = $('#mn-modal');
  if (modal) {
    var rules = M.rules || {}, kick = M.kick || {};
    var cur = null, go = $('#mn-mgo'), ag = $('#mn-mag'), er = $('#mn-merr');
    var close = function () { modal.hidden = true; document.body.style.overflow = ''; };
    $$('[data-start]').forEach(function (b) {
      b.addEventListener('click', function () {
        cur = { test: b.getAttribute('data-start'), mode: b.getAttribute('data-mode') };
        var sec = b.getAttribute('data-kind') === 'sec', rk = sec ? 'sec' : cur.mode;
        $('#mn-mk').textContent = kick[rk] || '';
        $('#mn-mh').textContent = b.getAttribute('data-title') || '';
        /* rules come from the page settings (trusted, may hold <b>); {min} and {grace} filled for sectional tests */
        $('#mn-ml').innerHTML = (rules[rk] || []).map(function (t) { return '<li>' + String(t).replace('{min}', +b.getAttribute('data-min') || 25).replace('{grace}', +b.getAttribute('data-grace') || 10) + '</li>'; }).join('');
        ag.checked = false; go.disabled = true; er.hidden = true;
        modal.hidden = false; document.body.style.overflow = 'hidden';
      });
    });
    ag.addEventListener('change', function () { go.disabled = !ag.checked; });
    $$('[data-close]', modal).forEach(function (b) { b.addEventListener('click', close); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
    go.addEventListener('click', function () {
      if (!cur) return; go.disabled = true; var t = go.innerHTML; go.textContent = 'Opening…';
      post('start', cur).then(function (j) {
        if (j && j.ok && j.url) { location.href = j.url; return; }
        if (j && (j.code === 'rest_forbidden' || j.data && j.data.status === 401)) { location.href = M.login; return; }
        er.textContent = (j && j.msg) || 'Could not start. Please try again.'; er.hidden = false; go.innerHTML = t; go.disabled = false;
      });
    });
  }

  /* ================= home: test library tabs, "continue" countdown, live copy status ================= */
  var tabs = $('#mn-tabs');
  if (tabs) {
    var setTab = function (k) {
      if (!$('[data-panel="' + k + '"]')) k = 'full';
      $$('#mn-tabs [data-tab]').forEach(function (b) { var on = b.getAttribute('data-tab') === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
      $$('.mn-tp[data-panel]').forEach(function (p) { var on = p.getAttribute('data-panel') === k; p.classList.toggle('on', on); p.hidden = !on; });
    };
    $$('#mn-tabs [data-tab]').forEach(function (b) { b.addEventListener('click', function () { setTab(b.getAttribute('data-tab')); try { history.replaceState(null, '', '?tab=' + b.getAttribute('data-tab') + '#tests'); } catch (e) {} }); });
    $$('[data-tabgo]').forEach(function (a) { a.addEventListener('click', function () { setTab(a.getAttribute('data-tabgo')); }); });
    var qt = (location.search.match(/[?&]tab=([A-Za-z0-9]+)/) || [])[1]; if (qt) setTab(/^(full|typ)$/i.test(qt) ? qt.toLowerCase() : qt.toUpperCase());
  }
  var rs = $('.mn-resume[data-end]');
  if (rs && +rs.getAttribute('data-end')) {
    var rl = $('[data-left]', rs), rend = +rs.getAttribute('data-end');
    var rt = function () { var l = rend - now(); if (rl) rl.textContent = l > 0 ? hms(l) : 'time over'; };
    rt(); setInterval(rt, 1000);
  }
  /* live status: the server says where each copy stands (Writing, Submitted, Checking, Result) */
  function mine() {
    return fetch(M.api + 'mine', { credentials: 'same-origin', headers: { 'X-WP-Nonce': M.nonce }, cache: 'no-store' }).then(function (r) { return parse('mine', r); }, function () { return {}; });
  }
  var mineBox = $('#mn-mine');
  if (mineBox && M.in) {
    var live = function () {
      if (document.hidden) return;
      mine().then(function (j) {
        if (!j || !j.ok) return;
        (j.rows || []).forEach(function (x) {
          /* the test card's own status box (Submitted, evaluation progress, View Results): server-made HTML */
          $$('[data-st="' + x.id + '"]').forEach(function (b) { if (x.state && b.innerHTML !== x.state) b.innerHTML = x.state; });
          var a = $('[data-row="' + x.id + '"]', mineBox); if (!a) return;
          a.className = 'mn-row st-' + x.status; if (x.url) a.href = x.url;
          var tr = $('.mn-trk', a); if (tr && x.track) tr.outerHTML = x.track;
          var sc = $('[data-score]', a); if (sc) sc.innerHTML = x.score ? '<b>' + esc(x.score.v) + '</b><small>/ ' + esc(x.score.of) + '</small>' : (x.status === 'done' ? sc.innerHTML : '<em>' + esc(x.label) + '</em>');
        });
      });
    };
    setInterval(live, 30000); document.addEventListener('visibilitychange', function () { if (!document.hidden) live(); });
  }

  /* ================= paid batch: Razorpay checkout (inc/mains-pay.php) ================= */
  var payBtns = $$('[data-pay]');
  if (payBtns.length) {
    var pmsg = function (t, ok) { var m = $('#mn-paymsg'); if (!m) return; m.hidden = !t; m.textContent = t || ''; m.classList.toggle('ok', !!ok); };
    var joined = function () { var u = new URL(location.href); u.searchParams.set('joined', '1'); u.hash = 'tests'; location.replace(u.toString()); };
    var rzpLib = function () {
      return new Promise(function (ok, no) {
        if (window.Razorpay) return ok();
        var s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = ok; s.onerror = no; document.head.appendChild(s);
      });
    };
    payBtns.forEach(function (b) {
      b.addEventListener('click', function () {
        if (b.disabled) return; b.disabled = true; pmsg('Opening payment…', true);
        Promise.all([post('order'), rzpLib().catch(function () { return 'nolib'; })]).then(function (a) {
          var j = a[0];
          if (j && j.paid) { joined(); return; }
          if (!j || !j.ok) { b.disabled = false; pmsg(j && j.msg || 'Could not start the payment.'); return; }
          if (a[1] === 'nolib' || !window.Razorpay) { b.disabled = false; pmsg('The payment page did not load. Check your internet and press again.'); return; }
          var r = new window.Razorpay({
            key: j.key, amount: j.amount, currency: j.currency, order_id: j.order, name: j.name, description: j.desc, prefill: j.prefill,
            theme: { color: '#e8590c' },
            handler: function (res) {
              pmsg('Confirming payment…', true);
              post('paid', res).then(function (v) { if (v && v.ok) joined(); else { b.disabled = false; pmsg(v && v.msg || 'Could not confirm. Please reload the page.'); } });
            },
            modal: { ondismiss: function () { b.disabled = false; pmsg(''); } }
          });
          r.on('payment.failed', function (e) { b.disabled = false; pmsg('Payment failed' + (e && e.error && e.error.description ? ': ' + e.error.description : '') + '. Please try again.'); });
          pmsg(''); r.open();
        });
      });
    });
  }

  /* ================= guide reading view: progress line, text size, current part in the contents ================= */
  var art = $('#mn-art');
  if (art) {
    var bar = $('#mn-rdp'), fz = function (k) { art.classList.remove('fs-s', 'fs-l', 'fs-xl'); if (k) art.classList.add('fs-' + k); try { localStorage.setItem('mn_fz', k); } catch (e) {} };
    try { fz(localStorage.getItem('mn_fz') || ''); } catch (e) {}
    $$('[data-fz]').forEach(function (b) { b.addEventListener('click', function () { fz(b.getAttribute('data-fz')); }); });
    var hs = $$('h2[id]', art), links = $$('.mn-toc a[href^="#"]');
    var onScroll = function () {
      var r = art.getBoundingClientRect(), h = art.offsetHeight - innerHeight;
      if (bar) bar.style.width = Math.max(0, Math.min(100, 100 * -r.top / Math.max(1, h))) + '%';
      var cur = ''; hs.forEach(function (x) { if (x.getBoundingClientRect().top < 140) cur = x.id; });
      links.forEach(function (l) { l.parentNode.classList.toggle('on', l.getAttribute('href') === '#' + cur); });
    };
    addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }

  var A = M.a;
  if (!A) return;

  var fsBox, fsBar;
  /* ================= full screen while writing (owner: the test opens full screen) ================= */
  var fsOK = !!(document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen);
  var fsOn = function () { return !!(document.fullscreenElement || document.webkitFullscreenElement); };
  var fsGo = function () { var d = document.documentElement; try { var p = d.requestFullscreen ? d.requestFullscreen({ navigationUI: 'hide' }) : d.webkitRequestFullscreen(); if (p && p.catch) p.catch(function () {}); } catch (e) {} };
  function runFs(already) {
  fsBox = $('#mn-fs'); fsBar = $('#mn-fsbar');
  if (A.status === 'writing' && A.started && fsBox && fsOK && now() < A.uploadEnd) {
    var fsSync = function () { var on = fsOn(); fsBox.hidden = true; if (fsBar) fsBar.hidden = on; document.documentElement.classList.toggle('mn-isfs', on); };
    var ask = function () { if (fsOn()) fsSync(); else { fsBox.hidden = false; document.body.style.overflow = 'hidden'; } };
    if (already) setTimeout(ask, 350); else ask();
    $$('[data-fs]').forEach(function (b) { b.addEventListener('click', function () { fsGo(); fsBox.hidden = true; document.body.style.overflow = ''; setTimeout(fsSync, 400); }); });
    $$('[data-fsno]').forEach(function (b) { b.addEventListener('click', function () { fsBox.hidden = true; document.body.style.overflow = ''; if (fsBar) fsBar.hidden = false; }); });
    document.addEventListener('fullscreenchange', fsSync); document.addEventListener('webkitfullscreenchange', fsSync);
  }
  }

  /* ================= writing: timer + upload ================= */
  function runWriting() {
  if (A.status === 'writing' && A.started && $('#mn-clock')) {
    var clock = $('#mn-clock'), ph = $('#mn-ph'), fill = $('#mn-tfill'), tbox = clock.parentNode, hint = $('#mn-hint');
    var total = A.writeEnd - A.started, phase = '';
    if (A.paused) A.frozen = now();
    /* owner 16 Dec: the timer runs only after Begin test or Resume Test; leaving the page pauses it on the server */
    window.addEventListener('pagehide', function () {
      if (A.status !== 'writing' || !A.started || A.paused) return;
      try { fetch(M.api + 'pause', { method: 'POST', keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': M.nonce }, body: JSON.stringify({ a: A.id }) }); } catch (e) {}
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted && A.status === 'writing' && A.started) location.reload(); });
    var tick = function () {
      var t = A.paused ? A.frozen : now(), p;
      if (t < A.writeEnd) { p = 'w'; clock.textContent = hms(A.writeEnd - t, true); fill.style.width = Math.min(100, 100 * (1 - (A.writeEnd - t) / (A.dur || total))) + '%'; tbox.classList.toggle('warn', A.writeEnd - t < 600); }
      else if (t < A.uploadEnd) { p = 'u'; clock.textContent = hms(A.uploadEnd - t); fill.style.width = '100%'; }
      else { p = 'x'; clock.textContent = '00:00'; }
      if (p !== phase) {
        phase = p;
        if (p === 'u') { ph.textContent = 'Writing over · upload time left'; tbox.classList.remove('warn'); tbox.classList.add('late'); hint.classList.add('late'); hint.innerHTML = '<b>Pens down.</b> Upload each section in its box, then <b>Submit Copy</b>. <span class="mx-thi">पेन रख दें, अब अपलोड करें</span>'; }
        if (p === 'x') { ph.textContent = 'Time over'; tbox.classList.add('late'); hint.classList.add('late'); hint.innerHTML = '<b>Upload time is ending.</b> Submit the pages already uploaded now.'; }
      }
    };
    tick(); setInterval(tick, 1000);

    var list = $('#mn-files'), sub = $('#mn-submit'), uerr = $('#mn-uerr'), files = A.files || [], queue = [], busy = false;
    /* section-wise: the paper shows one section at a time and every page is uploaded under a section */
    var secs = A.secs || [], curSec = secs.length ? secs[0].k : '', paper = $('.mn-paper');
    var lab = function (k) { for (var i = 0; i < secs.length; i++) if (secs[i].k === k) return secs[i].l; return k ? k : 'No section'; };
    var secName = function (k) { for (var i = 0; i < secs.length; i++) if (secs[i].k === k) return secs[i].n; return ''; };
    var showSec = function (k, scroll) {
      if (!secs.length) return;
      var all = k === 'all'; if (!all) curSec = k;
      if (paper) paper.classList.toggle('tabbed', !all);
      $$('.mn-q[data-sec]').forEach(function (q) { q.classList.toggle('on', all || q.getAttribute('data-sec') === k); });
      $$('#mn-jump [data-tab]').forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-tab') === k); });
      $$('#mn-secpick [data-sec]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-sec') === curSec); });
      $$('#mn-board [data-bt]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-bt') === curSec); });
      if (scroll && paper) { var y = paper.getBoundingClientRect().top + window.pageYOffset - (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--mn-hh'), 10) || 68) - 10; window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' }); }
    };
    $$('#mn-jump [data-tab]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); showSec(a.getAttribute('data-tab'), true); }); });
    $$('.mn-qnav [data-go]').forEach(function (b) { b.addEventListener('click', function () { showSec(b.getAttribute('data-go'), true); }); });
    $$('#mn-secpick [data-sec]').forEach(function (b) { b.addEventListener('click', function () { showSec(b.getAttribute('data-sec'), false); }); });
    showSec(curSec, false);
    var err = function (m) { uerr.textContent = m || ''; uerr.hidden = !m; };
    var row = function (f, n) {
      return '<li><span class="fi">' + (f.img ? '<img src="' + esc(f.url) + '" alt="">' : 'PDF') + '</span><span class="fn"><b>Page ' + (n + 1) + '</b><small>' + size(f.size) + ' · uploaded ✓</small></span>' + (n > 0 ? '<button type="button" class="rm up" data-up="' + f.i + '" aria-label="Move up" title="Move up">↑</button>' : '') + '<button type="button" class="rm" data-rm="' + f.i + '" aria-label="Remove" title="Remove">✕</button></li>';
    };
    var qrow = function (q) {
      return '<li class="' + (q.bad ? 'bad' : '') + '"><span class="fi">' + (q.kind === 'pdf' ? 'PDF' : 'IMG') + '</span><span class="fn"><b>' + esc(q.name) + '</b><small>' + (q.bad ? esc(q.bad) : q.state) + '</small><span class="pg"><i style="width:' + q.pct + '%"></i></span></span></li>';
    };
    /* section-wise board (16 Dec): every section has its own box with its own buttons and its own pages */
    var board = $('#mn-board');
    var render = function () {
      var keys = secs.map(function (x) { return x.k; }), done = 0, h = '';
      keys.forEach(function (k) {
        var fl = files.filter(function (f) { return f.sec === k; }), ql = queue.filter(function (q) { return q.sec === k; });
        var ul = board && $('[data-list="' + k + '"]', board); if (ul) ul.innerHTML = fl.map(function (f, n) { return row(f, n); }).join('') + ql.map(qrow).join('');
        var c = board && $('[data-cnt="' + k + '"]', board); if (c) { c.textContent = fl.length ? fl.length + (fl.length === 1 ? ' page' : ' pages') : 'Empty'; c.parentNode.parentNode.classList.toggle('has', fl.length > 0); }
        if (fl.length) done++;
      });
      /* pages with no section (older uploads) */
      var lone = files.filter(function (f) { return keys.indexOf(f.sec || '') < 0; }), lq = queue.filter(function (q) { return keys.indexOf(q.sec || '') < 0; });
      if (lone.length || lq.length) h = '<li class="gh"><b>No section</b><span>' + lone.length + ' pages</span></li>' + lone.map(function (f, n) { return row(f, n); }).join('') + lq.map(qrow).join('');
      list.innerHTML = h;
      var upn = $('#mn-upn'), upf = $('#mn-upfill');
      if (upn) upn.textContent = keys.length > 1 ? done + '/' + keys.length : String(files.length);
      if (upf) upf.style.width = (keys.length > 1 ? 100 * done / keys.length : (files.length ? 100 : 0)) + '%';
      var used = $('#mn-used'), tot = files.reduce(function (s, f) { return s + (f.size || 0); }, 0);
      if (used) { used.hidden = !files.length; used.textContent = files.length + ' / ' + (M.filesMax || 40) + ' files · ' + size(tot) + ' / ' + Math.round((M.totalMax || 83886080) / 1048576) + ' MB'; }
      var waiting = queue.some(function (q) { return !q.bad; });
      sub.disabled = !files.length || waiting;
      sub.firstChild.nodeValue = waiting ? 'Uploading…' : (files.length ? 'Submit Copy (' + files.length + (files.length === 1 ? ' file)' : ' files)') : 'Submit Copy');
    };
    if (board) $$('[data-pick]', board).forEach(function (b) {
      b.addEventListener('click', function () { showSec(b.getAttribute('data-sec'), false); var i = $(b.getAttribute('data-pick') === 'cam' ? '#mn-cam' : '#mn-file'); if (i) i.click(); });
    });
    if (sub.firstChild.nodeType !== 3) sub.insertBefore(document.createTextNode(''), sub.firstChild);
    render();
    var onList = function (e) {
      var u = e.target.closest('[data-up]');
      if (u && !busy) { u.disabled = true; post('move', { a: A.id, i: +u.getAttribute('data-up') }).then(function (j) { if (j.ok) { files = j.files; err(''); } else err(j.msg); render(); }); return; }
      var b = e.target.closest('[data-rm]'); if (!b || busy) return;
      if (!confirm('Remove this page?')) return;
      b.disabled = true;
      post('remove', { a: A.id, i: +b.getAttribute('data-rm') }).then(function (j) { if (j.ok) { files = j.files; err(''); } else err(j.msg); render(); });
    };
    list.addEventListener('click', onList); if (board) board.addEventListener('click', onList);
    /* tapping a section's box opens that box (and shows that question) */
    if (board) board.addEventListener('click', function (e) { if (e.target.closest('button,a,input')) return; var t = e.target.closest('[data-bt]'); if (t) showSec(t.getAttribute('data-bt'), false); });

    /* photos are shrunk to about 1800px on the long side, JPEG 72%: a phone photo of a page goes from ~4 MB to ~400 KB and stays readable */
    var shrink = function (file) {
      return new Promise(function (res) {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.URL || !document.createElement('canvas').getContext) return res(file);
        var u = URL.createObjectURL(file), im = new Image();
        im.onload = function () {
          var w = im.naturalWidth, h = im.naturalHeight, k = Math.min(1, 1800 / Math.max(w, h));
          if (k === 1 && file.size < 700 * 1024) { URL.revokeObjectURL(u); return res(file); }
          var c = document.createElement('canvas'); c.width = Math.round(w * k); c.height = Math.round(h * k);
          var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(im, 0, 0, c.width, c.height);
          URL.revokeObjectURL(u);
          c.toBlob(function (b) { res(b && b.size < file.size ? b : file); }, 'image/jpeg', 0.72);
        };
        im.onerror = function () { URL.revokeObjectURL(u); res(file); };
        im.src = u;
      });
    };
    var key = function () { var s = ''; for (var i = 0; i < 20; i++) s += 'abcdefghijklmnopqrstuvwxyz0123456789'.charAt(Math.floor(Math.random() * 36)); return s; };
    var sendOne = function (q) {
      return shrink(q.file).then(function (blob) {
        var CH = M.chunk || 1048576, n = Math.max(1, Math.ceil(blob.size / CH)), k = key(), name = q.name.replace(/\.(heic|heif|png|webp)$/i, '.jpg');
        if (blob !== q.file && !/\.jpe?g$/i.test(name)) name += '.jpg';
        var FM = M.fileMax || 26214400, TM = M.totalMax || 83886080, NM = M.filesMax || 40;
        if (files.length >= NM) return Promise.reject('A copy can have at most ' + NM + ' files.');
        if (files.reduce(function (s, f) { return s + (f.size || 0); }, 0) + blob.size > TM) return Promise.reject('The whole copy would go over ' + Math.round(TM / 1048576) + ' MB.');
        if (blob.size > FM) return Promise.reject('This file is larger than 25 MB.');
        q.state = 'Uploading…';
        var part = function (c, tries) {
          var url = M.api + 'upload?' + ['a=' + A.id, 'k=' + k, 'c=' + c, 'n=' + n, 'name=' + encodeURIComponent(name), 'sec=' + encodeURIComponent(q.sec || '')].join('&');
          return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/octet-stream', 'X-WP-Nonce': M.nonce }, body: blob.slice(c * CH, Math.min(blob.size, (c + 1) * CH)) })
            .then(function (r) { return parse('upload', r).then(function (j) { if (j.bad) { j.retry = true; j.msg = 'No answer from the server (code ' + j.code + ').'; } return j; }); }, function () { return { ok: false, msg: 'The internet connection dropped.', retry: true }; })
            .then(function (j) {
              if (!j.ok) { if (j.retry && tries < 3) return new Promise(function (r) { setTimeout(r, 1500 * (tries + 1)); }).then(function () { return part(c, tries + 1); }); return Promise.reject(j.msg || 'Upload failed.'); }
              q.pct = Math.round(100 * (c + 1) / n); render();
              return c + 1 < n ? part(c + 1, 0) : j;
            });
        };
        return part(0, 0);
      });
    };
    var pump = function () {
      if (busy) return; var q = queue.filter(function (x) { return !x.bad; })[0]; if (!q) return;
      busy = true; render();
      sendOne(q).then(function (j) { files = j.files || files; queue.splice(queue.indexOf(q), 1); err(''); },
        function (m) { q.bad = typeof m === 'string' ? m : 'Upload failed.'; setTimeout(function () { var i = queue.indexOf(q); if (i > -1) { queue.splice(i, 1); render(); } }, 8000); })
        .then(function () { busy = false; render(); pump(); });
    };
    var add = function (fl) {
      err('');
      Array.prototype.slice.call(fl || []).forEach(function (f) {
        var pdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name), img = /^image\//.test(f.type);
        var q = { file: f, name: f.name || 'page.jpg', kind: pdf ? 'pdf' : 'img', pct: 0, state: 'Waiting', sec: curSec };
        if (!pdf && !img) q.bad = 'Only PDF or photos can be uploaded.';
        else if (pdf && f.size > (M.fileMax || 26214400)) q.bad = 'This PDF is larger than 25 MB.';
        else if (/hei[cf]$/i.test(f.type + f.name)) q.state = 'Preparing photo…';
        queue.push(q);
      });
      render(); pump();
    };
    ['#mn-cam', '#mn-file'].forEach(function (s) { var i = $(s); if (i) i.addEventListener('change', function () { add(i.files); i.value = ''; }); });
    window.addEventListener('beforeunload', function (e) { if (queue.some(function (q) { return !q.bad; })) { e.preventDefault(); e.returnValue = ''; } });

    sub.addEventListener('click', function () {
      if (!files.length) return;
      var empty = secs.filter(function (x) { return !files.some(function (f) { return f.sec === x.k; }); }).map(function (x) { return x.l; });
      if (!confirm(files.length + (files.length === 1 ? ' file' : ' files') + ' will be submitted.' + (secs.length > 1 && empty.length ? '\nNo pages yet for: Section ' + empty.join(', ') + '.' : '') + '\nYou cannot change the copy after this. Submit now?')) return;
      sub.disabled = true; sub.firstChild.nodeValue = 'Submitting…';
      post('submit', { a: A.id }).then(function (j) { if (j.ok) location.href = j.url; else { err(j.msg); render(); } });
    });
  }
  }


  /* ================= instructions page: the timer starts only on Begin test; the paper is then loaded into this page so full screen holds ================= */
  function begin() {
    var bg = $('#mn-bgo'), ag = $('#mn-bagree'), be = $('#mn-berr');
    if (!bg) return false;
    ag.addEventListener('change', function () { bg.disabled = !ag.checked; });
    bg.addEventListener('click', function () {
      if (!ag.checked) return;
      if (fsOK) fsGo();
      bg.disabled = true; bg.firstChild.nodeValue = 'Starting…'; be.hidden = true;
      post('begin', { a: A.id }).then(function (j) {
        if (!j.ok) { be.textContent = j.msg || 'Could not start. Please try again.'; be.hidden = false; bg.disabled = false; bg.firstChild.nodeValue = 'Begin test'; return; }
        return fetch(location.href.split('#')[0], { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.text(); }).then(function (h) {
          var d = new DOMParser().parseFromString(h, 'text/html'), nm = d.querySelector('.mn'), cf = d.getElementById('mn-cfg'), c = null;
          try { c = cf ? JSON.parse(cf.getAttribute('data-c') || '{}') : null; } catch (x) {}
          if (!nm || !c || !c.a || !c.a.started) { location.reload(); return; }
          var old = M; M = c; if (!M.api) M.api = old.api; if (!M.ajax) M.ajax = old.ajax;
          skew = (M.now || Date.now() / 1000) - Date.now() / 1000; A = M.a;
          $('.mn').innerHTML = nm.innerHTML; window.scrollTo(0, 0);
          runWriting(); runFs(true);
        });
      }).catch(function () { location.reload(); });
    });
    return true;
  }

  /* the student came back to a started test: everything waits for Resume Test */
  function runGate() {
    fsBox = $('#mn-fs'); fsBar = $('#mn-fsbar');
    var rb = fsBox && $('[data-resume]', fsBox), re = $('#mn-rerr');
    if (!rb) { runFs(false); return; }
    fsBox.hidden = false; document.body.style.overflow = 'hidden';
    var fsSync = function () { var on = fsOn(); if (fsBar) fsBar.hidden = on || !fsOK; document.documentElement.classList.toggle('mn-isfs', on); };
    rb.addEventListener('click', function () {
      if (fsOK && !fsOn()) fsGo();
      rb.disabled = true; rb.firstChild.nodeValue = 'Resuming…'; if (re) re.hidden = true;
      post('resume', { a: A.id }).then(function (j) {
        if (!j || !j.ok) { if (re) { re.textContent = (j && j.msg) || 'Could not resume. Please try again.'; re.hidden = false; } rb.disabled = false; rb.firstChild.nodeValue = 'Resume Test'; return; }
        if (j.reload) { location.reload(); return; }
        skew = (j.now || Date.now() / 1000) - Date.now() / 1000;
        A.writeEnd = j.writeEnd; A.uploadEnd = j.uploadEnd; A.paused = false;
        fsBox.hidden = true; document.body.style.overflow = '';
        $$('[data-fs]').forEach(function (b) { b.addEventListener('click', function () { fsGo(); setTimeout(fsSync, 400); }); });
        document.addEventListener('fullscreenchange', fsSync); document.addEventListener('webkitfullscreenchange', fsSync);
        setTimeout(fsSync, 450);
      }).catch(function () { if (re) { re.textContent = 'No internet. Please try again.'; re.hidden = false; } rb.disabled = false; rb.firstChild.nodeValue = 'Resume Test'; });
    });
  }

  if (!(A.status === 'writing' && !A.started && begin())) { runWriting(); if (A.status === 'writing' && A.started && A.paused) runGate(); else runFs(false); }

  /* ================= result page: refresh by itself when the copy's status changes ================= */
  if (A.status === 'submitted' && A.mode !== 'typing') {
    setInterval(function () {
      if (document.hidden) return;
      mine().then(function (j) { if (!j || !j.ok) return; (j.rows || []).forEach(function (x) { if (x.id === A.id && x.track && x.status !== A.status) location.reload(); else if (x.id === A.id) { var t = $('#mn-trk-live .mn-trk'); if (t && x.track && t.outerHTML !== x.track) t.outerHTML = x.track; } }); });
    }, 30000);
  }

  /* ================= exam mode: 20-minute gap before typing ================= */
  var bc = $('#mn-bclock');
  if (bc && A.submitted) {
    var end = A.submitted + (A.gap || 1200), tgo = $('#mn-tgo');
    var bt = function () {
      var l = end - now();
      if (l <= 0) { bc.textContent = '00:00'; bc.parentNode.querySelector('small').textContent = 'Break over'; if (tgo) tgo.firstChild.nodeValue = 'Start the typing test now'; clearInterval(iv); var sk = $('#mn-skip'); if (sk) sk.style.display = 'none'; return; }
      bc.textContent = hms(l);
    };
    if (tgo && tgo.firstChild.nodeType !== 3) tgo.insertBefore(document.createTextNode(''), tgo.firstChild);
    var iv = setInterval(bt, 1000); bt();
  }
})();
