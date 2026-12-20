/* XL Study Typing Tutor — engine (inc/tutor.php, lessons in eh-tutor-data.js).
   Keys are read from the physical key (e.code), so the student does not need a Hindi keyboard installed:
   en = QWERTY, rem = Remington Gail / Krutidev (keystrokes shown in Krutidev font), insc = Mangal Inscript. */
(function () {
  'use strict';
  var D = window.EHTUT, CFG = window.EHTUTCFG || {}, H = window.EHHindi;
  var app = document.getElementById('xt-app');
  if (!D || !H || !app) return;
  var PROG = (CFG.prog && typeof CFG.prog === 'object' && !Array.isArray(CFG.prog)) ? CFG.prog : {};
  var store = { get: function (k, d) { try { var v = localStorage.getItem('xt_' + k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } }, set: function (k, v) { try { localStorage.setItem('xt_' + k, JSON.stringify(v)); } catch (e) {} } };
  var COURSES = {}; D.courses.forEach(function (c) { COURSES[c.id] = c; c.flat = []; c.ch.forEach(function (ch, ci) { ch.ls.forEach(function (l) { l.ci = ci; l.no = c.flat.length + 1; c.flat.push(l); }); }); });

  /* ---------- keyboard model ---------- */
  var ROWS = [
    ['Backquote', 'Digit1', 'Digit2', 'Digit3', 'Digit4', 'Digit5', 'Digit6', 'Digit7', 'Digit8', 'Digit9', 'Digit0', 'Minus', 'Equal', 'Backspace'],
    ['Tab', 'KeyQ', 'KeyW', 'KeyE', 'KeyR', 'KeyT', 'KeyY', 'KeyU', 'KeyI', 'KeyO', 'KeyP', 'BracketLeft', 'BracketRight', 'Backslash'],
    ['CapsLock', 'KeyA', 'KeyS', 'KeyD', 'KeyF', 'KeyG', 'KeyH', 'KeyJ', 'KeyK', 'KeyL', 'Semicolon', 'Quote', 'Enter'],
    ['ShiftLeft', 'KeyZ', 'KeyX', 'KeyC', 'KeyV', 'KeyB', 'KeyN', 'KeyM', 'Comma', 'Period', 'Slash', 'ShiftRight'],
    ['Space']
  ];
  var WIDE = { Backspace: 'Backspace', Tab: 'Tab', CapsLock: 'Caps', Enter: 'Enter', ShiftLeft: 'Shift', ShiftRight: 'Shift', Space: 'Space' };
  /* finger: 0 L-little 1 L-ring 2 L-middle 3 L-index 4 thumb 5 R-index 6 R-middle 7 R-ring 8 R-little */
  var FING = {};
  [['Backquote Digit1 KeyQ KeyA KeyZ Tab CapsLock ShiftLeft', 0], ['Digit2 KeyW KeyS KeyX', 1], ['Digit3 KeyE KeyD KeyC', 2], ['Digit4 Digit5 KeyR KeyT KeyF KeyG KeyV KeyB', 3], ['Space', 4],
   ['Digit6 Digit7 KeyY KeyU KeyH KeyJ KeyN KeyM', 5], ['Digit8 KeyI KeyK Comma', 6], ['Digit9 KeyO KeyL Period', 7], ['Digit0 Minus Equal Backspace KeyP BracketLeft BracketRight Backslash Semicolon Quote Enter Slash ShiftRight', 8]
  ].forEach(function (g) { g[0].split(' ').forEach(function (k) { FING[k] = g[1]; }); });
  var FNAME = ['बाईं छोटी उंगली', 'बाईं अनामिका', 'बाईं मध्यमा', 'बाईं तर्जनी', 'अंगूठा', 'दाईं तर्जनी', 'दाईं मध्यमा', 'दाईं अनामिका', 'दाईं छोटी उंगली'];
  var FEN = ['Left little', 'Left ring', 'Left middle', 'Left index', 'Thumb', 'Right index', 'Right middle', 'Right ring', 'Right little'];

  function keyVals(kb, code) { /* [normal, shift] produced by this key on this layout */
    if (code === 'Space') return [' ', ' '];
    if (kb === 'insc') return H.INSCRIPT[code] || null;
    return H.US[code] || null;
  }
  var REV = {}; /* kb -> unit -> {code, shift} */
  ['en', 'rem', 'insc'].forEach(function (kb) {
    var m = {}; ROWS.forEach(function (r) { r.forEach(function (code) { var v = keyVals(kb, code); if (!v) return; if (!(v[0] in m)) m[v[0]] = { code: code, shift: false }; }); });
    ROWS.forEach(function (r) { r.forEach(function (code) { var v = keyVals(kb, code); if (!v) return; if (!(v[1] in m)) m[v[1]] = { code: code, shift: true }; }); });
    REV[kb] = m;
  });
  function where(kb, u) { return REV[kb][u] || null; }
  function keyName(code) { if (WIDE[code]) return WIDE[code]; var u = H.US[code]; return u ? u[0].toUpperCase() : code; }
  function kd(s) { return H.kdToUnicode(s); }

  /* ---------- helpers ---------- */
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function el(h) { var d = document.createElement('div'); d.innerHTML = h; return d.firstElementChild; }
  function rnd(a) { return a[Math.floor(Math.random() * a.length)]; }
  function shuffle(a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  function units(s) { return Array.from ? Array.from(s) : s.split(''); }
  function isMark(u) { return /[\u0900-\u0903\u093A-\u094F\u0955-\u0957\u0962\u0963]/.test(u); }
  function prog(cid) { return PROG[cid] || (PROG[cid] = {}); }
  function stars(n) { var h = ''; for (var i = 0; i < 3; i++) h += '<i class="' + (i < n ? 'on' : '') + '">★</i>'; return '<span class="xt-st">' + h + '</span>'; }

  /* ---------- lesson text ---------- */
  function drill(n, a, target) {
    if (!n.length) n = a.slice();
    var g = [], cnt = 0, small = n.length <= 6;
    function push(s) { g.push(s); cnt += s.length + 1; }
    if (small) {
      n.forEach(function (u) { push(u + u + u); push(u + u + u); });
      for (var i = 0; i < 4 && n.length > 1; i++) n.forEach(function (u, k) { var v = n[(k + 1) % n.length]; push(u + v); push(v + u); });
    }
    var other = a.filter(function (u) { return n.indexOf(u) < 0 && u !== ' '; });
    while (cnt < target) {
      var len = 2 + Math.floor(Math.random() * 4), s = '';
      for (var j = 0; j < len; j++) s += (other.length && Math.random() < (small ? .35 : .15)) ? rnd(other) : rnd(n);
      push(s);
    }
    return g.join(' ');
  }
  function lessonText(c, l) {
    var L = c.L;
    if (l.ty === 'k') return drill(l.n, l.a, l.n.length > 8 || !l.n.length ? 210 : 170);
    if (l.ty === 'tk') return shuffle(l.tk).slice(0, l.tk.length > 60 ? 55 : l.tk.length).concat(l.tk.length <= 12 ? shuffle(l.tk).concat(shuffle(l.tk)) : []).join(' ');
    if (l.ty === 'w') {
      var pool = L[l.from];
      if (l.allow) { var A = {}; l.allow.forEach(function (u) { A[u] = 1; }); pool = pool.filter(function (w) { return units(w).every(function (u) { return A[u]; }); }); }
      var out = []; while (out.length < 32 && pool.length) out = out.concat(shuffle(pool));
      return out.slice(0, 32).join(' ');
    }
    if (l.ty === 'x') return (Array.isArray(l.idx) ? l.idx : [l.idx]).map(function (i) { return L[l.from][i]; }).join(' ');
    if (l.ty === 's') { return shuffle(L.paras).concat(shuffle(L.paras)).join(' '); } /* long on purpose: never runs out before the time */
    return '';
  }

  /* ---------- views ---------- */
  var cur = { c: store.get('course', 'en') }; if (!COURSES[cur.c]) cur.c = 'en';
  function nextLesson(c) { var p = prog(c.id); for (var i = 0; i < c.flat.length; i++) if (!(p[c.flat[i].id] && p[c.flat[i].id].s > 0)) return c.flat[i]; return c.flat[0]; }
  function doneCount(c) { var p = prog(c.id), n = 0; c.flat.forEach(function (l) { if (p[l.id] && p[l.id].s > 0) n++; }); return n; }

  function renderHome() {
    stopLesson();
    var c = COURSES[cur.c], p = prog(c.id), nx = nextLesson(c);
    var h = '<div class="xt-home">';
    h += '<div class="xt-courses">';
    D.courses.forEach(function (k) {
      var dn = doneCount(k), pc = Math.round(dn * 100 / k.flat.length);
      h += '<button type="button" class="xt-course' + (k.id === c.id ? ' on' : '') + '" data-course="' + k.id + '"><b class="xt-cg">' + esc(k.glyph) + '</b><span class="xt-ct"><strong>' + esc(k.name) + '</strong><small>' + esc(k.sub) + '</small><span class="xt-bar"><i style="width:' + pc + '%"></i></span><em>' + dn + ' / ' + k.flat.length + ' पाठ पूरे</em></span></button>';
    });
    h += '</div>';
    h += '<div class="xt-cont"><div><p class="xt-cl">' + (doneCount(c) ? 'आगे बढ़ें · Continue' : 'यहाँ से शुरू करें · Start here') + '</p><b>पाठ ' + nx.no + ': ' + esc(nx.t) + '</b><span>' + esc(c.ch[nx.ci].t) + '</span></div><button type="button" class="xt-go" data-open="' + nx.id + '">' + (doneCount(c) ? 'Continue' : 'Start Lesson 1') + ' →</button></div>';
    if (c.id === 'rem') h += '<p class="xt-note"><b>Remington Gail और Krutidev:</b> दोनों की कुंजियाँ एक ही हैं, इसलिए एक ही कोर्स है। अभ्यास का टेक्स्ट Krutidev फ़ॉन्ट में दिखता है, जिससे हर अक्षर ठीक वही कुंजी है जो दबानी है। ि (F) अक्षर से पहले और र् (Shift+Z) अक्षर के बाद दबाएं। Alt कोड: ऊ = Alt+0197, ँ = Alt+0161, ञ = Alt+0165।</p>';
    if (c.id === 'insc') h += '<p class="xt-note"><b>Mangal Inscript:</b> अक्षर जिस क्रम में बोले जाते हैं उसी क्रम में टाइप होते हैं। ि अक्षर के बाद दबाएं (क + ि = कि)। आधा अक्षर = अक्षर + ् (D)। आपके कंप्यूटर में हिंदी कीबोर्ड चालू न हो तब भी यहाँ अभ्यास हो जाएगा।</p>';
    c.ch.forEach(function (ch, ci) {
      var tot = ch.ls.length, dn = ch.ls.filter(function (l) { return p[l.id] && p[l.id].s > 0; }).length;
      h += '<section class="xt-chap' + (ci === nx.ci ? ' open' : '') + '"><button type="button" class="xt-chh" data-chap><span class="xt-chn">' + (ci + 1) + '</span><span class="xt-cht"><b>' + esc(ch.t) + '</b><small>' + esc(ch.hi) + '</small></span><span class="xt-chp">' + dn + '/' + tot + '</span><i class="xt-chv" aria-hidden="true"></i></button><div class="xt-lg">';
      ch.ls.forEach(function (l) {
        var r = p[l.id] || {};
        h += '<button type="button" class="xt-lt' + (r.s ? ' done' : '') + (l.id === nx.id ? ' nx' : '') + '" data-open="' + l.id + '"><span class="xt-ln">' + l.no + '</span><span class="xt-ltt">' + esc(l.t) + '</span>' + stars(r.s || 0) + (r.w ? '<em>' + r.w + ' WPM</em>' : '<em>' + typeLabel(l) + '</em>') + '</button>';
      });
      h += '</div></section>';
    });
    h += '<div class="xt-tips"><b>सही तरीका:</b><span>सीधे बैठें, कलाई हल्की रखें।</span><span>उंगलियाँ होम रो (A S D F — J K L ;) पर।</span><span>कीबोर्ड नहीं, स्क्रीन देखें।</span><span>पहले सही, फिर तेज़ — 95% से ऊपर Accuracy रखें।</span></div>';
    h += '</div>';
    app.innerHTML = h;
    window.scrollTo && document.activeElement && document.activeElement.blur && document.activeElement.blur();
  }
  function typeLabel(l) { return { k: 'Keys', w: 'Words', tk: 'Drill', x: l.t.indexOf('ैराग्राफ') > -1 || /^Paragraph/.test(l.t) ? 'Paragraph' : 'Text', s: l.m + ' min' }[l.ty] || ''; }

  /* ---------- lesson ---------- */
  var S = null;
  function findLesson(id) { var cid = id.split('-')[0], c = COURSES[cid]; if (!c) return null; for (var i = 0; i < c.flat.length; i++) if (c.flat[i].id === id) return { c: c, l: c.flat[i] }; return null; }
  function openLesson(id, noHash) {
    var f = findLesson(id); if (!f) return renderHome();
    var c = f.c, l = f.l; cur.c = c.id; store.set('course', c.id);
    if (!noHash) history.pushState({ l: id }, '', '#' + id);
    stopLesson();
    var text = lessonText(c, l);
    S = { c: c, l: l, kb: c.kb, text: text, u: units(text), pos: 0, err: 0, ok: 0, t0: 0, tEnd: 0, errAt: {}, miss: {}, timed: l.ty === 's' ? l.m * 60 : 0, done: false, wordMode: c.kb === 'insc' };
    var kdFont = c.kb === 'rem';
    var h = '<div class="xt-lesson' + (kdFont ? ' kd' : '') + '">';
    h += '<div class="xt-lh"><button type="button" class="xt-back" data-home>← Chapters</button><div class="xt-lht"><small>' + esc(c.short) + ' · पाठ ' + l.no + ' / ' + c.flat.length + ' · ' + esc(c.ch[l.ci].t) + '</small><b>' + esc(l.t) + '</b></div>';
    h += '<div class="xt-stats"><span><b id="xt-wpm">0</b>WPM</span><span><b id="xt-acc">100</b>% Accuracy</span><span><b id="xt-time">' + (S.timed ? fmt(S.timed) : '0:00') + '</b>' + (S.timed ? 'बाकी' : 'Time') + '</span></div></div>';
    h += '<div class="xt-pbar"><i id="xt-pb"></i></div>';
    if (l.h || (l.ty === 'k' && l.n.length)) {
      h += '<div class="xt-intro">';
      if (l.ty === 'k' && l.n.length && l.n.length <= 16) h += '<div class="xt-newk">' + l.n.map(function (u) { var w = where(c.kb, u); return '<span class="f' + (w ? FING[w.code] : 4) + '"><b class="' + (kdFont ? 'kdf' : '') + '">' + esc(dispUnit(c.kb, u)) + '</b><small>' + (w ? (w.shift ? '⇧' : '') + keyName(w.code) : '') + '</small></span>'; }).join('') + '</div>';
      if (l.h) h += '<p>' + esc(l.h) + '</p>';
      h += '</div>';
    }
    h += '<div class="xt-board" id="xt-board" tabindex="-1"><div class="xt-txt" id="xt-txt"></div><div class="xt-focus" id="xt-focus"><b>टाइप करने के लिए यहाँ क्लिक करें</b><span>Click here and start typing</span></div></div>';
    if (S.wordMode) h += '<div class="xt-strip" id="xt-strip" aria-live="polite"></div>';
    h += '<div class="xt-guide"><div class="xt-fing" id="xt-fing"></div><div class="xt-ctl"><button type="button" data-restart>↻ Restart</button><button type="button" data-kbt>⌨ Keyboard</button><button type="button" data-snd>' + (store.get('snd', 0) ? '🔊' : '🔇') + ' Sound</button></div></div>';
    h += '<div class="xt-kbwrap" id="xt-kbwrap"' + (store.get('kb', 1) ? '' : ' hidden') + '><div class="xt-kb" id="xt-kb">' + kbHtml(c.kb) + '</div>' + handsSvg() + '</div>';
    h += '<textarea id="xt-in" class="xt-in" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" aria-label="Typing input"></textarea>';
    h += '<p class="xt-mob">फ़ोन पर: ब्लूटूथ/USB कीबोर्ड लगाकर अभ्यास करें। सबसे अच्छा अभ्यास कंप्यूटर या लैपटॉप पर होता है।</p>';
    h += '</div>';
    app.innerHTML = h;
    renderText(); paint(); focusIn();
    window.scrollTo(0, Math.max(0, app.getBoundingClientRect().top + window.pageYOffset - 70));
  }
  function dispUnit(kb, u) { if (u === ' ') return '␣'; if (kb === 'insc' && isMark(u)) return '◌' + u; return u; }
  function fmt(s) { s = Math.max(0, Math.round(s)); return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }

  function kbHtml(kb) {
    var h = '';
    ROWS.forEach(function (r, ri) {
      h += '<div class="xt-kr r' + ri + '">';
      r.forEach(function (code) {
        var v = keyVals(kb, code), wide = WIDE[code];
        var cls = 'xt-k f' + (FING[code] == null ? 4 : FING[code]) + (wide ? ' w-' + code : '') + (code === 'KeyF' || code === 'KeyJ' ? ' hm' : '');
        var inner;
        if (wide || !v) inner = '<span class="xt-kw">' + (wide || '') + '</span>';
        else {
          var n = v[0], s = v[1], kdc = kb === 'rem' ? ' kdf' : '';
          var showS = s && s !== n && !(kb === 'en' && /^[a-z]$/.test(n));
          inner = (showS ? '<span class="xt-ks' + kdc + '">' + esc(kb === 'insc' && isMark(s) ? '◌' + s : s) + '</span>' : '') + '<span class="xt-kn' + kdc + '">' + esc(kb === 'en' && /^[a-z]$/.test(n) ? n.toUpperCase() : (kb === 'insc' && isMark(n) ? '◌' + n : n)) + '</span>' + (kb !== 'en' ? '<span class="xt-kq">' + keyName(code) + '</span>' : '');
        }
        h += '<span class="' + cls + '" data-code="' + code + '">' + inner + '</span>';
      });
      h += '</div>';
    });
    return h;
  }
  function handsSvg() {
    /* simple two-hand outline; fingers 0-8 */
    var f = [[14, 46, 11, 34], [30, 30, 12, 50], [47, 22, 12, 58], [64, 30, 12, 50], [84, 64, 12, 28], [146, 30, 12, 50], [163, 22, 12, 58], [180, 30, 12, 50], [197, 46, 11, 34]];
    var thumbR = [124, 64, 12, 28];
    var h = '<svg class="xt-hands" viewBox="0 0 222 118" aria-hidden="true"><rect class="xt-palm" x="12" y="72" width="80" height="42" rx="16"/><rect class="xt-palm" x="130" y="72" width="80" height="42" rx="16"/>';
    f.forEach(function (r, i) { h += '<rect class="xt-fg" data-f="' + i + '" x="' + r[0] + '" y="' + r[1] + '" width="' + r[2] + '" height="' + r[3] + '" rx="6"/>'; });
    h += '<rect class="xt-fg" data-f="4" x="' + thumbR[0] + '" y="' + thumbR[1] + '" width="' + thumbR[2] + '" height="' + thumbR[3] + '" rx="6"/></svg>';
    return h;
  }

  /* text area: per key (en, rem) or per word + key strip (insc) */
  function renderText() {
    var box = document.getElementById('xt-txt'), u = S.u, h = '';
    if (!S.wordMode) {
      var w = '';
      u.forEach(function (ch, i) {
        var s = '<span data-i="' + i + '">' + (ch === ' ' ? ' ' : esc(ch)) + '</span>';
        if (ch === ' ') { h += '<span class="xt-w">' + w + s + '</span>'; w = ''; } else w += s;
      });
      if (w) h += '<span class="xt-w">' + w + '</span>';
    } else {
      S.words = []; var start = 0;
      for (var i = 0; i <= u.length; i++) if (i === u.length || u[i] === ' ') { S.words.push([start, i]); start = i + 1; }
      S.words.forEach(function (r, wi) { h += '<span class="xt-ww" data-w="' + wi + '">' + esc(u.slice(r[0], r[1]).join('')) + '</span> '; });
    }
    box.innerHTML = h;
    box.scrollTop = 0;
    S.sp = S.wordMode ? null : box.querySelectorAll('[data-i]');
    S.ws = S.wordMode ? box.querySelectorAll('.xt-ww') : null;
    S.cw = -1;
  }
  function wordAt(pos) { var i = S.cwi || 0; if (i >= S.words.length || pos < S.words[i][0]) i = 0; while (i < S.words.length - 1 && pos > S.words[i][1]) i++; S.cwi = i; return i; }
  function paint() {
    var box = document.getElementById('xt-txt'); if (!box) return;
    var curEl;
    if (!S.wordMode) {
      if (S.curEl) S.curEl.classList.remove('cur');
      curEl = S.sp[S.pos] || null; S.curEl = curEl;
      if (curEl) curEl.classList.add('cur');
    } else {
      var wi = wordAt(S.pos);
      if (S.curEl) S.curEl.classList.remove('cur');
      curEl = S.ws[wi] || null; S.curEl = curEl; if (curEl) curEl.classList.add('cur');
      strip(wi);
    }
    if (curEl && curEl !== S.lastScrollEl) { S.lastScrollEl = curEl; var top = curEl.offsetTop - box.offsetTop; if (top - box.scrollTop > box.clientHeight * .55 || top < box.scrollTop) box.scrollTop = Math.max(0, top - box.clientHeight * .3); }
    hint();
    var pb = document.getElementById('xt-pb'); if (pb) pb.style.width = (S.timed ? Math.min(100, elapsed() * 100 / S.timed) : S.pos * 100 / S.u.length) + '%';
  }
  function strip(wi) {
    var st = document.getElementById('xt-strip'); if (!st) return;
    var r = S.words[wi], h = '<span class="xt-sl">इस शब्द की कुंजियाँ:</span>';
    for (var i = r[0]; i <= Math.min(r[1], S.u.length - 1); i++) {
      var u = S.u[i], w = where(S.kb, u);
      h += '<span class="xt-sc' + (i < S.pos ? ' ok' : i === S.pos ? ' cur' : '') + (S.errAt[i] ? ' bad' : '') + '"><b>' + esc(dispUnit(S.kb, u)) + '</b><small>' + (w ? (w.shift ? '⇧' : '') + keyName(w.code) : '') + '</small></span>';
    }
    st.innerHTML = h;
  }
  function hint() {
    var kbx = document.getElementById('xt-kb'); if (!kbx) return;
    (S.nxEls || []).forEach(function (k) { k.classList.remove('nx'); }); S.nxEls = [];
    var hands = document.querySelector('.xt-hands');
    if (hands) Array.prototype.forEach.call(hands.querySelectorAll('.on'), function (k) { k.classList.remove('on'); });
    var fg = document.getElementById('xt-fing');
    if (S.done || S.pos >= S.u.length) { if (fg) fg.innerHTML = ''; return; }
    var u = S.u[S.pos], w = where(S.kb, u);
    if (!w) { if (fg) fg.innerHTML = ''; return; }
    var k = kbx.querySelector('[data-code="' + w.code + '"]'); if (k) { k.classList.add('nx'); S.nxEls.push(k); }
    var f = FING[w.code], fl = [f];
    if (w.shift) { var sh = f <= 3 ? 'ShiftRight' : 'ShiftLeft'; var ks = kbx.querySelector('[data-code="' + sh + '"]'); if (ks) { ks.classList.add('nx'); S.nxEls.push(ks); } fl.push(f <= 3 ? 8 : 0); }
    if (hands) fl.forEach(function (x) { Array.prototype.forEach.call(hands.querySelectorAll('[data-f="' + x + '"]'), function (n) { n.classList.add('on'); }); });
    if (fg) fg.innerHTML = '<span class="xt-fk' + (S.kb === 'rem' ? ' kdf' : '') + '">' + esc(dispUnit(S.kb, u)) + '</span><span><b>' + (w.shift ? (f <= 3 ? 'दायां Shift + ' : 'बायां Shift + ') : '') + keyName(w.code) + '</b> · ' + FNAME[f] + ' <small>(' + FEN[f] + ')</small>' + (S.kb === 'rem' ? ' <small>= ' + esc(kd(u)) + '</small>' : '') + '</span>';
  }

  function elapsed() { return S.t0 ? ((S.tEnd || Date.now()) - S.t0) / 1000 : 0; }
  function stats() {
    var sec = elapsed(), min = Math.max(sec, 1) / 60;
    var wpm = S.t0 ? Math.round(S.ok / 5 / min) : 0, acc = S.ok + S.err ? Math.round(S.ok * 1000 / (S.ok + S.err)) / 10 : 100;
    return { wpm: wpm, acc: acc, sec: sec };
  }
  function tick() {
    if (!S || S.done) return;
    var st = stats();
    var a = document.getElementById('xt-wpm'); if (a) a.textContent = st.wpm;
    var b = document.getElementById('xt-acc'); if (b) b.textContent = st.acc;
    var t = document.getElementById('xt-time'); if (t) t.textContent = S.timed ? fmt(S.timed - st.sec) : fmt(st.sec);
    if (S.timed && S.t0 && st.sec >= S.timed) { finish(); return; }
    if (S.timed) { var pb = document.getElementById('xt-pb'); if (pb) pb.style.width = Math.min(100, st.sec * 100 / S.timed) + '%'; }
  }
  var timer = setInterval(tick, 250);

  /* typed value for this key on this layout */
  function typed(e) {
    var code = e.code;
    if (!code || code === 'Unidentified') return null;
    if (code === 'Space') return ' ';
    var v = keyVals(S.kb, code); if (!v) return null;
    var up = e.shiftKey;
    if (S.kb !== 'insc' && /^Key[A-Z]$/.test(code) && e.getModifierState && e.getModifierState('CapsLock')) up = !up;
    return v[up ? 1 : 0];
  }
  function onKey(e) {
    if (!S || S.done) return;
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    if (/^(Shift|Control|Alt|Meta|CapsLock|Tab|Escape|Enter|Backspace|Arrow|F\d)/.test(e.code || e.key || '')) { if (e.code === 'Backspace' || e.code === 'Tab') e.preventDefault(); return; }
    var v = typed(e);
    if (v === null) return; /* soft keyboard: handled in onInput */
    e.preventDefault(); S.keyHandled = Date.now();
    press(v);
  }
  function onInput(e) {
    var ta = e.target; var d = ta.value; ta.value = '';
    if (!S || S.done || (S.keyHandled && Date.now() - S.keyHandled < 60)) return;
    units(d).forEach(function (ch) { press(ch); });
  }
  function press(v) {
    if (!S.t0) { S.t0 = Date.now(); hideFocus(); }
    var need = S.u[S.pos], ok = false, adv = 1;
    if (v === need) ok = true;
    else if (v.length > 1 && S.u.slice(S.pos, S.pos + units(v).length).join('') === v) { ok = true; adv = units(v).length; } /* Inscript shortcut keys: क्ष त्र ज्ञ श्र ्र र् */
    if (ok) {
      for (var k = 0; k < adv; k++) { var sp = !S.wordMode && S.sp[S.pos]; if (sp) sp.classList.add(S.errAt[S.pos] ? 'fix' : 'ok'); S.pos++; S.ok++; }
      if (S.wordMode) { var box = document.getElementById('xt-txt'); var r = S.words[wordAt(S.pos - 1)]; if (S.pos > r[1] || S.pos === S.u.length) { var we = S.ws[wordAt(S.pos - 1)]; if (we) { var bad = false; for (var j = r[0]; j < r[1]; j++) if (S.errAt[j]) bad = true; we.classList.add(bad ? 'fix' : 'ok'); } } }
      if (S.pos >= S.u.length) { if (S.timed) { S.u = S.u.concat([' '], units(lessonText(S.c, S.l))); renderText(); } else return finish(); }
    } else {
      S.err++; S.errAt[S.pos] = 1; S.miss[need] = (S.miss[need] || 0) + 1;
      var sp2 = !S.wordMode && S.sp[S.pos]; if (sp2) { sp2.classList.remove('shake'); void sp2.offsetWidth; sp2.classList.add('bad', 'shake'); }
      var b = document.getElementById('xt-board'); if (b) { b.classList.remove('err'); void b.offsetWidth; b.classList.add('err'); }
      beep();
    }
    paint(); tick();
  }
  var actx = null;
  function beep() {
    if (!store.get('snd', 0)) return;
    try { actx = actx || new (window.AudioContext || window.webkitAudioContext)(); var o = actx.createOscillator(), g = actx.createGain(); o.frequency.value = 220; g.gain.value = .06; o.connect(g); g.connect(actx.destination); o.start(); o.stop(actx.currentTime + .08); } catch (e) {}
  }
  function focusIn() { var i = document.getElementById('xt-in'); if (i) { try { i.focus({ preventScroll: true }); } catch (e) { i.focus(); } } }
  function hideFocus() { var f = document.getElementById('xt-focus'); if (f) f.hidden = true; }
  function stopLesson() { if (S) S.done = true; S = null; }

  function finish() {
    if (!S || S.done) return;
    S.done = true; S.tEnd = Date.now();
    var st = stats(), l = S.l, c = S.c;
    var s = st.acc >= 96 ? 3 : st.acc >= 90 ? 2 : st.acc >= 80 ? 1 : 0;
    if (l.ty === 's' && st.wpm < 5) s = Math.min(s, 1);
    var p = prog(c.id), old = p[l.id] || { s: 0, w: 0, n: 0 };
    p[l.id] = { s: Math.max(old.s || 0, s), w: Math.max(old.w || 0, st.wpm), a: Math.round(st.acc), n: (old.n || 0) + 1 };
    save(c.id, l.id, s, st.wpm, st.acc);
    var miss = Object.keys(S.miss).sort(function (a, b) { return S.miss[b] - S.miss[a]; }).slice(0, 6);
    var nxt = c.flat[l.no] || null;
    var msg = s === 3 ? 'शानदार! बहुत सही टाइपिंग।' : s === 2 ? 'अच्छा! थोड़ा और ध्यान से तो 3 स्टार।' : s === 1 ? 'ठीक है। एक बार और करें, गलतियाँ कम होंगी।' : 'Accuracy 80% से कम रही। धीरे और सही टाइप करके दोबारा करें।';
    var h = '<div class="xt-res" role="dialog" aria-modal="true"><div class="xt-resc"><div class="xt-resst">' + stars(s) + '</div><h3>' + esc(msg) + '</h3>';
    h += '<div class="xt-resg"><span><b>' + st.wpm + '</b>WPM</span><span><b>' + st.acc + '%</b>Accuracy</span><span><b>' + fmt(st.sec) + '</b>Time</span><span><b>' + S.err + '</b>Mistakes</span></div>';
    if (miss.length) h += '<p class="xt-miss">इन कुंजियों पर गलती हुई: ' + miss.map(function (m) { var w = where(S.kb, m); return '<span><b class="' + (S.kb === 'rem' ? 'kdf' : '') + '">' + esc(dispUnit(S.kb, m)) + '</b>' + (w ? (w.shift ? '⇧' : '') + keyName(w.code) : '') + ' ×' + S.miss[m] + '</span>'; }).join('') + '</p>';
    h += '<div class="xt-resb"><button type="button" class="xt-b2" data-restart>↻ Retry</button>' + (nxt ? '<button type="button" class="xt-go" data-open="' + nxt.id + '">Next: ' + esc(nxt.t) + ' →</button>' : '') + '<button type="button" class="xt-b2" data-home>All Chapters</button></div></div></div>';
    app.querySelector('.xt-lesson').appendChild(el(h));
    hint();
    var g = app.querySelector('.xt-res .xt-go') || app.querySelector('.xt-res [data-restart]'); if (g) g.focus();
  }
  function save(cid, lid, s, w, a) {
    if (!CFG.rest) return;
    try { fetch(CFG.rest, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': CFG.nonce }, body: JSON.stringify({ c: cid, l: lid, s: s, w: w, a: a }) }); } catch (e) {}
  }

  /* ---------- events ---------- */
  app.addEventListener('click', function (e) {
    var t = e.target.closest('button, .xt-board'); if (!t) return;
    if (t.dataset.course) { cur.c = t.dataset.course; store.set('course', cur.c); renderHome(); return; }
    if (t.dataset.open) { openLesson(t.dataset.open); return; }
    if (t.hasAttribute('data-home')) { history.pushState({}, '', location.pathname + location.search); renderHome(); return; }
    if (t.hasAttribute('data-chap')) { t.parentNode.classList.toggle('open'); return; }
    if (t.hasAttribute('data-restart')) { if (S) openLesson(S.l.id, true); return; }
    if (t.hasAttribute('data-kbt')) { var w = document.getElementById('xt-kbwrap'); w.hidden = !w.hidden; store.set('kb', w.hidden ? 0 : 1); focusIn(); return; }
    if (t.hasAttribute('data-snd')) { var on = !store.get('snd', 0); store.set('snd', on ? 1 : 0); t.innerHTML = (on ? '🔊' : '🔇') + ' Sound'; focusIn(); return; }
    if (t.classList.contains('xt-board')) focusIn();
  });
  app.addEventListener('keydown', function (e) { if (e.target && e.target.id === 'xt-in') onKey(e); });
  app.addEventListener('input', function (e) { if (e.target && e.target.id === 'xt-in') onInput(e); });
  app.addEventListener('focusout', function (e) { if (e.target && e.target.id === 'xt-in' && S && !S.done) { var f = document.getElementById('xt-focus'); if (f) f.hidden = false; } });
  app.addEventListener('focusin', function (e) { if (e.target && e.target.id === 'xt-in') { var f = document.getElementById('xt-focus'); if (f && S && !S.done) f.hidden = true; } });
  document.addEventListener('keydown', function (e) {
    if (!S) return;
    if (e.key === 'Escape') { if (!S.done) openLesson(S.l.id, true); return; }
    if (S.done && e.key === 'Enter') { var g = app.querySelector('.xt-res .xt-go'); if (g && document.activeElement !== g) { e.preventDefault(); g.click(); } return; }
    var ae = document.activeElement;
    if (!S.done && (!ae || ae === document.body) && e.key && e.key.length === 1) { focusIn(); onKey(e); }
  });
  window.addEventListener('popstate', function () { route(); });
  function route() { var id = (location.hash || '').slice(1); if (id && findLesson(id)) openLesson(id, true); else renderHome(); }
  route();
})();
