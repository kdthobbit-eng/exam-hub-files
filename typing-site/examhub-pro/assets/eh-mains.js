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
      catch (e) { report(path, r.status, t); return { ok: false, bad: true, msg: 'सर्वर से जवाब नहीं आया (कोड ' + r.status + '), दोबारा कोशिश करें।', code: r.status }; }
    });
  }
  function post(path, data, again) {
    return fetch(M.api + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': M.nonce }, body: JSON.stringify(data || {}) })
      .then(function (r) { return parse(path, r); })
      .then(function (j) {
        if (j && j.bad && !again && ['paid', 'remove', 'move'].indexOf(path) < 0) return new Promise(function (ok) { setTimeout(ok, 1200); }).then(function () { return post(path, data, true); });
        if (j && (j.code === 'rest_forbidden' || j.code === 'rest_not_logged_in')) j.msg = 'दोबारा लॉगिन करें।';
        if (j && j.code === 'rest_cookie_invalid_nonce') j.msg = 'पेज पुराना हो गया, पेज दोबारा खोलें।';
        if (j && j.ok === false && !j.msg) j.msg = j.message || 'कुछ गड़बड़ हुई, दोबारा कोशिश करें।';
        return j || {};
      }, function () { return { ok: false, msg: 'इंटरनेट कनेक्शन देखें और दोबारा कोशिश करें।' }; });
  }
  /* the site header is sticky, so sticky parts of this page sit just under it */
  function hh() { var h = $('.eh-header'); document.documentElement.style.setProperty('--mn-hh', (h ? h.offsetHeight : 0) + 'px'); }
  hh(); window.addEventListener('resize', hh);

  /* ================= start modal (home) ================= */
  var modal = $('#mn-modal');
  if (modal) {
    var rules = {
      copy: ['प्रश्न-पत्र खुलते ही 2 घंटे का टाइमर चलेगा।', 'सादे कागज़ पर साफ़ हाथ से लिखिए। हर उत्तर से पहले खण्ड लिखें।', 'समय खत्म होने के बाद कॉपी अपलोड करने के लिए 15 मिनट और मिलेंगे।', 'फ़ोटो या PDF अपलोड करके “कॉपी जमा करें” दबाएँ। जमा के बाद बदलाव नहीं होगा।'],
      typing: ['English का लंबा पैसेज, 20 मिनट (तेज़ टाइपिस्ट भी पूरा न कर पाए, असली परीक्षा जैसा)।', 'स्पीड सिर्फ़ सही शब्दों पर गिनी जाएगी, Backspace चलता है।', 'Stage-III में पास होने के लिए 25 WPM ज़रूरी।'],
      exam: ['यह असली परीक्षा जैसा है: पहले लिखित, फिर टाइपिंग।', 'Stage-II लिखित: 2 घंटे। फिर कॉपी अपलोड करके जमा करें।', 'जमा के बाद 20 मिनट का ब्रेक, फिर 20 मिनट का English टाइपिंग टेस्ट।', 'बीच में पेज बंद हो जाए तो “मेरे टेस्ट” से वहीं से आगे बढ़ें।']
    }, kick = { copy: 'कॉपी मोड · Stage-II', typing: 'टाइपिंग मोड · Stage-III', exam: 'एग्जाम मोड · Stage-II + III' };
    var cur = null, go = $('#mn-mgo'), ag = $('#mn-mag'), er = $('#mn-merr');
    var close = function () { modal.hidden = true; document.body.style.overflow = ''; };
    $$('[data-start]').forEach(function (b) {
      b.addEventListener('click', function () {
        cur = { test: b.getAttribute('data-start'), mode: b.getAttribute('data-mode') };
        $('#mn-mk').textContent = kick[cur.mode] || '';
        $('#mn-mh').textContent = b.getAttribute('data-title') || '';
        $('#mn-ml').innerHTML = (rules[cur.mode] || []).map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('');
        ag.checked = false; go.disabled = true; er.hidden = true;
        modal.hidden = false; document.body.style.overflow = 'hidden';
      });
    });
    ag.addEventListener('change', function () { go.disabled = !ag.checked; });
    $$('[data-close]', modal).forEach(function (b) { b.addEventListener('click', close); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
    go.addEventListener('click', function () {
      if (!cur) return; go.disabled = true; var t = go.innerHTML; go.textContent = 'खुल रहा है…';
      post('start', cur).then(function (j) {
        if (j && j.ok && j.url) { location.href = j.url; return; }
        if (j && (j.code === 'rest_forbidden' || j.data && j.data.status === 401)) { location.href = M.login; return; }
        er.textContent = (j && j.msg) || 'शुरू नहीं हो पाया।'; er.hidden = false; go.innerHTML = t; go.disabled = false;
      });
    });
  }

  var A = M.a;
  if (!A) return;

  /* ================= writing: timer + upload ================= */
  if (A.status === 'writing' && $('#mn-clock')) {
    var clock = $('#mn-clock'), ph = $('#mn-ph'), fill = $('#mn-tfill'), tbox = clock.parentNode, hint = $('#mn-hint');
    var total = A.writeEnd - A.started, phase = '';
    var tick = function () {
      var t = now(), p;
      if (t < A.writeEnd) { p = 'w'; clock.textContent = hms(A.writeEnd - t, true); fill.style.width = Math.min(100, 100 * (t - A.started) / total) + '%'; tbox.classList.toggle('warn', A.writeEnd - t < 600); }
      else if (t < A.uploadEnd) { p = 'u'; clock.textContent = hms(A.uploadEnd - t); fill.style.width = '100%'; }
      else { p = 'x'; clock.textContent = '00:00'; }
      if (p !== phase) {
        phase = p;
        if (p === 'u') { ph.textContent = 'लिखने का समय खत्म · अपलोड के लिए बाकी'; tbox.classList.remove('warn'); tbox.classList.add('late'); hint.classList.add('late'); hint.textContent = 'कलम रख दीजिए। अब कॉपी की फ़ोटो या PDF अपलोड करके “कॉपी जमा करें” दबाएँ।'; }
        if (p === 'x') { ph.textContent = 'समय खत्म'; tbox.classList.add('late'); hint.classList.add('late'); hint.textContent = 'अपलोड का समय खत्म हो रहा है। जो फ़ाइल चढ़ चुकी हैं, उन्हें अभी जमा करें।'; }
      }
    };
    tick(); setInterval(tick, 1000);

    var list = $('#mn-files'), sub = $('#mn-submit'), uerr = $('#mn-uerr'), files = A.files || [], queue = [], busy = false;
    /* section-wise: the paper shows one section at a time and every page is uploaded under a section */
    var secs = A.secs || [], curSec = secs.length ? secs[0].k : '', paper = $('.mn-paper');
    var lab = function (k) { for (var i = 0; i < secs.length; i++) if (secs[i].k === k) return secs[i].l; return k ? k : 'बिना खण्ड'; };
    var secName = function (k) { for (var i = 0; i < secs.length; i++) if (secs[i].k === k) return secs[i].n; return ''; };
    var showSec = function (k, scroll) {
      if (!secs.length) return;
      var all = k === 'all'; if (!all) curSec = k;
      if (paper) paper.classList.toggle('tabbed', !all);
      $$('.mn-q[data-sec]').forEach(function (q) { q.classList.toggle('on', all || q.getAttribute('data-sec') === k); });
      $$('#mn-jump [data-tab]').forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-tab') === k); });
      $$('#mn-secpick [data-sec]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-sec') === curSec); });
      var sn = $('#mn-secnow'); if (sn) sn.innerHTML = 'अभी चुना: <b>' + esc(secName(curSec) || 'खण्ड ' + lab(curSec)) + '</b>';
      if (scroll && paper) { var y = paper.getBoundingClientRect().top + window.pageYOffset - (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--mn-hh'), 10) || 68) - 10; window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' }); }
    };
    $$('#mn-jump [data-tab]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); showSec(a.getAttribute('data-tab'), true); }); });
    $$('.mn-qnav [data-go]').forEach(function (b) { b.addEventListener('click', function () { showSec(b.getAttribute('data-go'), true); }); });
    $$('#mn-secpick [data-sec]').forEach(function (b) { b.addEventListener('click', function () { showSec(b.getAttribute('data-sec'), false); }); });
    showSec(curSec, false);
    var err = function (m) { uerr.textContent = m || ''; uerr.hidden = !m; };
    var row = function (f, n) {
      return '<li><span class="fi">' + (f.img ? '<img src="' + esc(f.url) + '" alt="">' : 'PDF') + '</span><span class="fn"><b>' + esc(f.name) + '</b><small>' + size(f.size) + ' · अपलोड हो गई</small></span>' + (n > 0 ? '<button type="button" class="rm up" data-up="' + f.i + '" aria-label="ऊपर करें" title="ऊपर करें">↑</button>' : '') + '<button type="button" class="rm" data-rm="' + f.i + '" aria-label="हटाएँ">✕</button></li>';
    };
    var qrow = function (q) {
      return '<li class="' + (q.bad ? 'bad' : '') + '"><span class="fi">' + (q.kind === 'pdf' ? 'PDF' : 'IMG') + '</span><span class="fn"><b>' + esc(q.name) + '</b><small>' + (q.bad ? esc(q.bad) : q.state) + '</small><span class="pg"><i style="width:' + q.pct + '%"></i></span></span></li>';
    };
    var render = function () {
      var order = secs.map(function (x) { return x.k; }).concat(['']), h = '';
      order.forEach(function (k) {
        var fl = files.filter(function (f) { return (f.sec || '') === k || (k === '' && order.indexOf(f.sec || '') < 0); }), ql = queue.filter(function (q) { return q.sec === k; });
        if (!fl.length && !ql.length) return;
        h += '<li class="gh"><b>' + (k ? 'खण्ड ' + esc(lab(k)) : 'बिना खण्ड') + '</b><span>' + fl.length + ' पन्ने</span></li>';
        h += fl.map(function (f, n) { return row(f, n); }).join('') + ql.map(qrow).join('');
      });
      $$('#mn-secpick [data-cnt]').forEach(function (c) { var k = c.getAttribute('data-cnt'); c.textContent = files.filter(function (f) { return f.sec === k; }).length; c.parentNode.classList.toggle('has', c.textContent !== '0'); });
      list.innerHTML = h;
      var used = $('#mn-used'), tot = files.reduce(function (s, f) { return s + (f.size || 0); }, 0);
      if (used) { used.hidden = !files.length; used.textContent = 'पन्ने: ' + files.length + ' / ' + (M.filesMax || 40) + ' · कुल ' + size(tot) + ' / ' + Math.round((M.totalMax || 83886080) / 1048576) + ' MB'; }
      var waiting = queue.some(function (q) { return !q.bad; });
      sub.disabled = !files.length || waiting;
      sub.firstChild.nodeValue = waiting ? 'अपलोड चल रहा है…' : (files.length ? 'कॉपी जमा करें (' + files.length + ' फ़ाइल)' : 'कॉपी जमा करें');
    };
    if (sub.firstChild.nodeType !== 3) sub.insertBefore(document.createTextNode(''), sub.firstChild);
    render();
    list.addEventListener('click', function (e) {
      var u = e.target.closest('[data-up]');
      if (u && !busy) { u.disabled = true; post('move', { a: A.id, i: +u.getAttribute('data-up') }).then(function (j) { if (j.ok) { files = j.files; err(''); } else err(j.msg); render(); }); return; }
      var b = e.target.closest('[data-rm]'); if (!b || busy) return;
      if (!confirm('यह फ़ाइल हटा दें?')) return;
      b.disabled = true;
      post('remove', { a: A.id, i: +b.getAttribute('data-rm') }).then(function (j) { if (j.ok) { files = j.files; err(''); } else err(j.msg); render(); });
    });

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
        if (files.length >= NM) return Promise.reject('एक कॉपी में ' + NM + ' से ज़्यादा फ़ाइल नहीं।');
        if (files.reduce(function (s, f) { return s + (f.size || 0); }, 0) + blob.size > TM) return Promise.reject('पूरी कॉपी ' + Math.round(TM / 1048576) + ' MB से ज़्यादा हो जाएगी।');
        if (blob.size > FM) return Promise.reject('फ़ाइल 25 MB से बड़ी है।');
        q.state = 'अपलोड हो रही है…';
        var part = function (c, tries) {
          var url = M.api + 'upload?' + ['a=' + A.id, 'k=' + k, 'c=' + c, 'n=' + n, 'name=' + encodeURIComponent(name), 'sec=' + encodeURIComponent(q.sec || '')].join('&');
          return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/octet-stream', 'X-WP-Nonce': M.nonce }, body: blob.slice(c * CH, Math.min(blob.size, (c + 1) * CH)) })
            .then(function (r) { return parse('upload', r).then(function (j) { if (j.bad) { j.retry = true; j.msg = 'सर्वर से जवाब नहीं आया (कोड ' + j.code + ')।'; } return j; }); }, function () { return { ok: false, msg: 'इंटरनेट कनेक्शन टूट गया।', retry: true }; })
            .then(function (j) {
              if (!j.ok) { if (j.retry && tries < 3) return new Promise(function (r) { setTimeout(r, 1500 * (tries + 1)); }).then(function () { return part(c, tries + 1); }); return Promise.reject(j.msg || 'अपलोड नहीं हुआ।'); }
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
        function (m) { q.bad = typeof m === 'string' ? m : 'अपलोड नहीं हुआ।'; setTimeout(function () { var i = queue.indexOf(q); if (i > -1) { queue.splice(i, 1); render(); } }, 8000); })
        .then(function () { busy = false; render(); pump(); });
    };
    var add = function (fl) {
      err('');
      Array.prototype.slice.call(fl || []).forEach(function (f) {
        var pdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name), img = /^image\//.test(f.type);
        var q = { file: f, name: f.name || 'page.jpg', kind: pdf ? 'pdf' : 'img', pct: 0, state: 'कतार में', sec: curSec };
        if (!pdf && !img) q.bad = 'सिर्फ़ PDF या फ़ोटो चलेंगी।';
        else if (pdf && f.size > (M.fileMax || 26214400)) q.bad = 'PDF 25 MB से बड़ी है।';
        else if (/hei[cf]$/i.test(f.type + f.name)) q.state = 'फ़ोटो तैयार हो रही है…';
        queue.push(q);
      });
      render(); pump();
    };
    ['#mn-cam', '#mn-file'].forEach(function (s) { var i = $(s); if (i) i.addEventListener('change', function () { add(i.files); i.value = ''; }); });
    window.addEventListener('beforeunload', function (e) { if (queue.some(function (q) { return !q.bad; })) { e.preventDefault(); e.returnValue = ''; } });

    sub.addEventListener('click', function () {
      if (!files.length) return;
      var empty = secs.filter(function (x) { return !files.some(function (f) { return f.sec === x.k; }); }).map(function (x) { return x.l; });
      if (!confirm('कुल ' + files.length + ' फ़ाइल जमा होंगी।' + (empty.length ? '\nइन खण्डों के पन्ने नहीं हैं: ' + empty.join(', ') + '।' : '') + '\nजमा के बाद कॉपी नहीं बदलेगी। जमा करें?')) return;
      sub.disabled = true; sub.firstChild.nodeValue = 'जमा हो रही है…';
      post('submit', { a: A.id }).then(function (j) { if (j.ok) location.href = j.url; else { err(j.msg); render(); } });
    });
  }

  /* ================= exam mode: 20-minute gap before typing ================= */
  var bc = $('#mn-bclock');
  if (bc && A.submitted) {
    var end = A.submitted + (A.gap || 1200), tgo = $('#mn-tgo');
    var bt = function () {
      var l = end - now();
      if (l <= 0) { bc.textContent = '00:00'; bc.parentNode.querySelector('small').textContent = 'ब्रेक पूरा'; if (tgo) tgo.firstChild.nodeValue = 'अब टाइपिंग टेस्ट शुरू करें'; clearInterval(iv); var sk = $('#mn-skip'); if (sk) sk.style.display = 'none'; return; }
      bc.textContent = hms(l);
    };
    if (tgo && tgo.firstChild.nodeType !== 3) tgo.insertBefore(document.createTextNode(''), tgo.firstChild);
    var iv = setInterval(bt, 1000); bt();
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
        if (b.disabled) return; b.disabled = true; pmsg('पेमेंट खुल रहा है…', true);
        Promise.all([post('order'), rzpLib().catch(function () { return 'nolib'; })]).then(function (a) {
          var j = a[0];
          if (j && j.paid) { joined(); return; }
          if (!j || !j.ok) { b.disabled = false; pmsg(j && j.msg || 'पेमेंट शुरू नहीं हो पाया।'); return; }
          if (a[1] === 'nolib' || !window.Razorpay) { b.disabled = false; pmsg('पेमेंट पेज लोड नहीं हुआ, इंटरनेट देखकर दोबारा दबाएँ।'); return; }
          var r = new window.Razorpay({
            key: j.key, amount: j.amount, currency: j.currency, order_id: j.order, name: j.name, description: j.desc, prefill: j.prefill,
            theme: { color: '#e8590c' },
            handler: function (res) {
              pmsg('पेमेंट की पुष्टि हो रही है…', true);
              post('paid', res).then(function (v) { if (v && v.ok) joined(); else { b.disabled = false; pmsg(v && v.msg || 'पुष्टि नहीं हो पाई, पेज दोबारा खोलें।'); } });
            },
            modal: { ondismiss: function () { b.disabled = false; pmsg(''); } }
          });
          r.on('payment.failed', function (e) { b.disabled = false; pmsg('पेमेंट नहीं हुआ' + (e && e.error && e.error.description ? ': ' + e.error.description : '') + '। दोबारा कोशिश करें।'); });
          pmsg(''); r.open();
        });
      });
    });
  }
})();
