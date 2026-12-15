<?php
/* Allahabad High Court RO/ARO 2026 — Answer Key and Rank Checker (English only, per owner).
 * Visual language follows the Live Mock hub (eh-mock.css): ivory hero, kicker with live dot, solid orange accent, white cards with a 4px top bar. Logic: inc/hc-rank.php */
if (!defined('ABSPATH')) exit;
$cfg = eh_hcr_cfg(); $st = eh_hcr_stats();
$hcr = ['api' => esc_url_raw(rest_url('eh/v1/hcr')), 'me' => esc_url_raw(rest_url('eh/v1/hcr/me')), 'nonce' => wp_create_nonce('wp_rest'), 'plus' => (float) $cfg['plus'], 'minus' => (float) $cfg['minus']];
$ar = '<svg class="hk-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
get_header(); ?>
<style>
.eh-totop{display:none!important}
.hk{--ink:#111;--br:#4b311d;--br1:#8a431f;--saf:#e8590c;--saf2:#fff1e6;--ivory:#fbf7ef;--alt:#f8f5ef;--line:#e4dfd4;--mute:#5b5b5b;--ok:#0f8a4f;--no:#c2281d;--red:#e11d48;
  --fd:"Bricolage Grotesque","Mukta",sans-serif;--fb:"Mukta",Inter,system-ui,sans-serif;
  color:var(--ink);font-family:var(--fb);font-size:16px;line-height:1.55;background:#fff}
.hk *{box-sizing:border-box}
.hk a{color:inherit;text-decoration:none}
.hk-w{max-width:1180px;margin:0 auto;padding:0 18px}
.hk h1,.hk h2,.hk h3{font-family:var(--fd);margin:0;color:var(--ink);letter-spacing:-.01em}
.hk-ar{width:18px;height:18px;flex:none;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;transition:transform .2s}
@keyframes hkDot{0%{box-shadow:0 0 0 0 rgba(225,29,72,.5)}70%{box-shadow:0 0 0 7px rgba(225,29,72,0)}100%{box-shadow:0 0 0 0 rgba(225,29,72,0)}}


/* main grid */
.hk-grid{display:grid;gap:22px;max-width:620px;margin:0 auto}
.hk-main{padding:22px 0 8px;background:linear-gradient(#f3ede2,#fff 360px)}
.hk-card.hk-form{padding:0;border:0;border-radius:22px;box-shadow:0 1px 0 rgba(255,255,255,.6) inset,0 24px 60px -28px rgba(43,27,18,.45),0 2px 6px rgba(43,27,18,.06)}
.hk-band{position:relative;padding:22px 20px 20px;color:#fff;background:radial-gradient(120% 140% at 100% 0%,#6b3a1c 0%,rgba(107,58,28,0) 55%),linear-gradient(160deg,#2b1b12,#3d2616 70%,#4b311d);overflow:hidden}
.hk-band::after{content:"";position:absolute;right:-40px;top:-40px;width:160px;height:160px;border-radius:50%;border:1px solid rgba(255,255,255,.08);box-shadow:0 0 0 22px rgba(255,255,255,.03)}
.hk-bt{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.hk-seal{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:rgba(232,89,12,.16);border:1px solid rgba(255,160,100,.35)}
.hk-seal svg{width:18px;height:18px;fill:none;stroke:#ffb27a;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.hk-org{font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#ffb27a}
.hk h1{font-size:25px;line-height:1.18;font-weight:800;margin:0;color:#fff;letter-spacing:-.015em}
.hk-chips{list-style:none;margin:14px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:6px}
.hk-chips li{font-size:12.5px;font-weight:600;color:rgba(255,255,255,.88);background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);border-radius:999px;padding:3px 11px}
.hk-body{padding:20px 20px 18px;background:#fff}
.hk-note{display:flex;gap:10px;align-items:center;background:#fbf7ef;border:1px solid #efe6d6;border-radius:12px;padding:10px 12px;font-size:13.5px;line-height:1.4;color:#4a3a2c;margin:0 0 18px}
.hk-note b{color:var(--ink);font-weight:700}
.hk-note svg{flex:none;width:18px;height:18px;fill:none;stroke:var(--saf);stroke-width:2.2;stroke-linecap:round}
.hk-pulse{flex:none;width:8px;height:8px;border-radius:50%;background:var(--saf);box-shadow:0 0 0 4px rgba(232,89,12,.15)}
.hk-lbl{display:block;font-weight:700;font-size:13.5px;margin:0 0 7px;color:#2b1b12}
.hk-lbl2{margin-top:16px}
.hk-help{margin:7px 2px 0;font-size:12.5px;color:#7a6b5c;line-height:1.4}
.hk-in svg{position:absolute;left:15px;top:50%;width:18px;height:18px;transform:translateY(-50%);fill:none;stroke:#9a7b62;stroke-width:2;stroke-linecap:round}
.hk input[type=url],.hk select{width:100%;height:52px;border:1.5px solid #e6dfd3;border-radius:14px;background-color:#fff;font:500 15.5px var(--fb);color:var(--ink);padding:0 16px;transition:border-color .2s,box-shadow .2s;appearance:none;-webkit-appearance:none}
.hk input[type=url]{padding-left:44px}
.hk input[type=url]::placeholder{color:#a39684}
.hk select{background-image:linear-gradient(45deg,transparent 50%,#6b4a32 50%),linear-gradient(135deg,#6b4a32 50%,transparent 50%);background-position:calc(100% - 20px) 50%,calc(100% - 14px) 50%;background-size:6px 6px;background-repeat:no-repeat;padding-right:36px;cursor:pointer}
.hk input[type=url]:focus,.hk select:focus{outline:0;border-color:var(--saf);box-shadow:0 0 0 4px rgba(232,89,12,.12)}
.hk-go{margin-top:20px;width:100%;height:54px;display:flex;align-items:center;justify-content:center;gap:10px;border:0;border-radius:999px;background:linear-gradient(180deg,#f06a1d,#e0560b);color:#fff;font:700 16.5px var(--fb);cursor:pointer;box-shadow:0 10px 22px -10px rgba(224,86,11,.7);transition:transform .15s,box-shadow .2s}
.hk-go:hover{box-shadow:0 14px 26px -10px rgba(224,86,11,.75)}.hk-go:hover .hk-ar{transform:translateX(4px)}
.hk-go:active{transform:translateY(1px)}
.hk-go[disabled]{opacity:.85;cursor:wait}
.hk-go .hk-spin{width:18px;height:18px;border-radius:50%;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;animation:hkSpin .8s linear infinite;display:none}
.hk-go[disabled] .hk-spin{display:inline-block}.hk-go[disabled] .hk-ar{display:none}
.hk-safe{display:flex;align-items:center;justify-content:center;gap:7px;margin:14px 0 0;font-size:12.5px;color:#7a6b5c;text-align:center}
.hk-safe svg{width:15px;height:15px;flex:none;fill:none;stroke:var(--ok);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.hk-card{position:relative;background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.04),0 12px 32px -18px rgba(60,40,20,.25)}
.hk-in{position:relative}
@keyframes hkSpin{to{transform:rotate(360deg)}}
.hk-err{margin:12px 0 0;background:#fdecea;border:1px solid #f5c2bd;color:var(--no);border-radius:10px;padding:9px 12px;font-weight:600;font-size:14px}

/* info */
.hk-sec{padding:6px 0 26px}
.hk-disc{margin:0;font-size:12.5px;color:var(--mute);text-align:center}

/* result */
.hk-out{scroll-margin-top:80px;padding:8px 0 6px}
.hk-res{padding:20px 18px;max-width:760px;margin:0 auto}
.hk-meta{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:18px}
.hk-meta span{background:var(--ivory);border:1px solid var(--line);border-radius:999px;padding:3px 11px;font-size:13px;font-weight:600;color:var(--br)}
.hk-top{display:grid;gap:16px;justify-items:center}
.hk-ring{--p:0;position:relative;width:150px;height:150px;border-radius:50%;background:conic-gradient(var(--saf) calc(var(--p)*1%),#f2ebe0 0);display:grid;place-items:center}
.hk-ring::before{content:"";position:absolute;inset:12px;border-radius:50%;background:#fff}
.hk-ring div{position:relative;text-align:center;line-height:1}
.hk-ring b{display:block;font:800 42px/1 var(--fd);letter-spacing:-.03em}
.hk-ring small{display:block;margin-top:5px;font-size:13px;color:var(--mute);font-weight:600}
.hk-kpi{width:100%;display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.hk-k{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:#fff}
.hk-k small{display:block;font-size:12.5px;font-weight:600;color:var(--mute)}
.hk-k b{display:block;font:800 22px/1.15 var(--fd)}
.hk-k.ok{background:#effaf3;border-color:#c6ebd3}.hk-k.ok b{color:var(--ok)}
.hk-k.no{background:#fdf0ee;border-color:#f6cdc7}.hk-k.no b{color:var(--no)}
.hk-k.sk b{color:var(--br1)}
.hk-ranks{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:16px}
.hk-rk{border-radius:14px;padding:12px 14px;background:var(--ivory);border:1px solid var(--line)}
.hk-rk small{display:block;font-size:12.5px;font-weight:700;color:var(--br1)}
.hk-rk b{display:block;font:800 22px/1.15 var(--fd)}
.hk-rk span{font-size:12.5px;color:var(--mute);font-weight:600}
.hk-h3{font-size:18px;font-weight:800;margin:24px 0 10px}
.hk-secs{display:grid;gap:8px}
.hk-sr{display:grid;grid-template-columns:1fr auto;gap:8px 12px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:10px 14px;background:#fff}
.hk-sr b{font-weight:700;font-size:14.5px}
.hk-bar{grid-column:1 / -1;grid-row:2;display:flex;height:8px;border-radius:99px;overflow:hidden;background:#f2ebe0}
.hk-bar i{display:block;height:100%}
.hk-bar .c{background:var(--ok)}.hk-bar .w{background:#ef6b5b}
.hk-sr span{font-size:13px;color:var(--mute);font-weight:600;white-space:nowrap}
.hk-sr span em{font-family:var(--fd);font-weight:800;color:var(--ink);font-size:16px}
.hk-flt{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.hk-flt button{border:1.5px solid var(--line);background:#fff;color:#333;border-radius:999px;padding:5px 13px;font:700 13.5px var(--fb);cursor:pointer}
.hk-flt button.on{background:var(--ink);border-color:var(--ink);color:#fff}
.hk-tbl{max-height:480px;overflow:auto;border:1px solid var(--line);border-radius:14px;background:#fff}
.hk table{width:100%;border-collapse:collapse;font-size:14px}
.hk th{position:sticky;top:0;background:var(--alt);color:var(--mute);font-weight:700;font-size:12.5px;text-align:left;padding:9px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
.hk td{padding:8px 10px;border-bottom:1px solid #f1ece3}
.hk tr:last-child td{border-bottom:0}
.hk .pill{display:inline-block;border-radius:999px;padding:2px 9px;font-size:12px;font-weight:700;white-space:nowrap}
.hk .p-right{background:#e3f5ea;color:var(--ok)}.hk .p-wrong{background:#fde4e1;color:var(--no)}.hk .p-bonus{background:var(--saf2);color:var(--br1)}
.hk .p-skip,.hk .p-nokey,.hk .p-drop{background:#f1ede6;color:var(--mute)}
.hk-wait{display:flex;gap:14px;align-items:flex-start;background:var(--saf2);border:1px solid #f6d3b8;border-radius:14px;padding:16px}
.hk-wait b{display:block;font:700 17px/1.3 var(--fd)}
.hk-wait p{margin:4px 0 0;color:#4a2a12;font-size:14.5px}
.hk-wait i{flex:none;width:38px;height:38px;border-radius:50%;background:var(--saf);display:grid;place-items:center}
.hk-wait i svg{width:20px;height:20px;fill:none;stroke:#fff;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round}
.hk-sub2{color:var(--mute);font-size:13.5px;margin:10px 0 0}
.hk-saved{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:14px;margin-bottom:16px;font-size:13.5px;color:var(--mute)}
.hk-saved b{color:var(--br);font-weight:700}
.hk-saved button{border:1.5px solid var(--line);background:#fff;color:var(--br);border-radius:999px;padding:6px 14px;font:700 13.5px var(--fb);cursor:pointer}
.hk-saved button:hover{border-color:var(--br)}

/* rank breakdown: normalized and raw */
.hk-rd{margin-top:22px}
.hk-rdh{display:flex;align-items:baseline;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:0 0 10px}
.hk-rdh h3{margin:0;font:800 17px/1.25 var(--fd);color:var(--ink)}
.hk-rdh span{font-size:13px;font-weight:600;color:var(--mute)}
.hk-rdh span em{font-style:normal;font:800 15px var(--fd);color:var(--br)}
.hk-rg{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.hk-rc{position:relative;background:#fff;border:1px solid var(--line);border-left:4px solid var(--c,#6366f1);border-radius:12px;padding:11px 12px 12px;box-shadow:0 1px 2px rgba(40,25,10,.04)}
.hk-rc small{display:block;font-size:12px;font-weight:700;letter-spacing:.02em;color:var(--mute);text-transform:uppercase}
.hk-rc b{display:block;margin-top:4px;font:800 24px/1.1 var(--fd);color:var(--ink);letter-spacing:-.01em}
.hk-rc b i{font-style:normal;font-size:13px;font-weight:700;color:var(--mute);letter-spacing:0;margin-left:4px}
.hk-rc em{display:inline-block;margin-top:8px;font-style:normal;font-size:12px;font-weight:800;color:#13693a;background:#e3f5ea;border-radius:999px;padding:2px 9px}
.hk-rc.c-all{--c:#e0483e}.hk-rc.c-shift{--c:#0ea5e9}.hk-rc.c-cat{--c:#f59e0b}.hk-rc.c-sc{--c:#6366f1}
.hk-rnote{margin:10px 0 0;font-size:12.5px;color:var(--mute)}

/* larger screens */
@media (min-width:600px){
  .hk-w{padding:0 24px}
  .hk-res{padding:26px 26px 22px}
  .hk-band{padding:28px 28px 24px}.hk-body{padding:24px 28px 22px}
  .hk h1{font-size:30px}
  .hk-main{padding:44px 0 10px}
  .hk-top{grid-template-columns:auto 1fr;justify-items:stretch;align-items:center;gap:26px}
  .hk-ring{width:176px;height:176px}.hk-ring b{font-size:48px}
  .hk-ranks{grid-template-columns:repeat(3,1fr)}
  .hk-rg{grid-template-columns:repeat(4,1fr)}
  .hk-sr{grid-template-columns:minmax(140px,1.2fr) 2fr auto}.hk-bar{grid-column:auto;grid-row:auto}
}
@media (min-width:960px){
}
@media (prefers-reduced-motion:reduce){.hk *{animation:none!important;transition:none!important}}
</style>

<main class="hk">
  <section class="hk-main">
    <div class="hk-w hk-grid">
      <div class="hk-card hk-form" id="hcrForm">
        <div class="hk-band">
          <div class="hk-bt">
            <span class="hk-seal"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M7 21h10M4 7h16M6 7l-3 7a3 3 0 0 0 6 0L6 7zM18 7l-3 7a3 3 0 0 0 6 0l-3-7z"/></svg></span>
            <span class="hk-org">Allahabad High Court · 2026</span>
          </div>
          <h1>RO/ARO Answer Key<br>&amp; Rank Checker</h1>
          <ul class="hk-chips">
            <li><?php echo esc_html($cfg['minus'] > 0 ? '+' . ($cfg['plus'] + 0) . ' / −' . ($cfg['minus'] + 0) . ' marking' : '+' . ($cfg['plus'] + 0) . ' / 0 marking'); ?></li>
            <li>8, 9, 10 Dec · 6 shifts</li>
            <li>Free</li>
          </ul>
        </div>
        <div class="hk-body">
        <?php if ($cfg['note'] !== ''): ?><p class="hk-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg><span><?php echo esc_html($cfg['note']); ?></span></p><?php endif; ?>
        <?php if (!$st['keyed_q']): ?><p class="hk-note"><i class="hk-pulse"></i><span><b>Answer key awaited.</b> Submit now to save your sheet.</span></p><?php endif; ?>
        <label class="hk-lbl" for="hcrUrl">Response sheet link</label>
        <div class="hk-in">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
          <input type="url" id="hcrUrl" placeholder="Paste your response sheet link" inputmode="url" autocomplete="off" spellcheck="false">
        </div>
        <p class="hk-help">Your exam date and shift are read from the sheet, and rank is shift-wise.</p>
        <label class="hk-lbl hk-lbl2" for="hcrCat">Category</label>
        <select id="hcrCat"><?php foreach (eh_hcr_cats() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select>
        <button type="button" class="hk-go" id="hcrGo"><span id="hcrGoT">Check score and rank</span><i class="hk-spin"></i><?php echo $ar; ?></button>
        <p class="hk-err" id="hcrErr" hidden></p>
        <p class="hk-safe"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>For RO, ARO and Computer Assistant</p>
        </div>
      </div>
    </div>
  </section>

  <section class="hk-out" id="hcrOutWrap" hidden>
    <div class="hk-w"><div class="hk-card hk-res" id="hcrOut"></div></div>
  </section>

  <section class="hk-sec">
    <div class="hk-w"><p class="hk-disc">Not affiliated with the Allahabad High Court. Ranks are estimates among candidates who checked here.</p></div>
  </section>
</main>

<script>
(function () {
  var C = <?php echo wp_json_encode($hcr, JSON_UNESCAPED_SLASHES); ?>;
  var $ = function (id) { return document.getElementById(id); };
  function err(t) { var e = $('hcrErr'); e.textContent = t; e.hidden = !t; }
  $('hcrUrl').addEventListener('keydown', function (e) { if (e.key === 'Enter') $('hcrGo').click(); });
  $('hcrGo').onclick = function () {
    err('');
    var body = { cat: $('hcrCat').value, post: 'X' };
    var u = $('hcrUrl').value.trim(); if (!u) return err('Please enter your response sheet link first.'); body.url = u;
    var btn = $('hcrGo'); btn.disabled = true; $('hcrGoT').textContent = 'Checking…';
    fetch(C.api, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce }, body: JSON.stringify(body), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) { if (!x.ok || !x.j.ok) throw new Error((x.j && x.j.message) || 'Something went wrong. Please try again.'); save(x.j.token); $('hcrUrl').value = ''; show(x.j); })
      .catch(function (e) { err(e.message); })
      .then(function () { btn.disabled = false; $('hcrGoT').textContent = 'Check score and rank'; });
  };
  var TK = 'ehHcrTok';
  function save(t) { try { if (t) localStorage.setItem(TK, t); } catch (e) {} }
  function saved() { try { return localStorage.getItem(TK) || ''; } catch (e) { return ''; } }
  function forget() { try { localStorage.removeItem(TK); } catch (e) {} }
  (function () {
    var t = saved(); if (!t) return;
    fetch(C.me + (C.me.indexOf('?') < 0 ? '?' : '&') + 't=' + encodeURIComponent(t), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, s: r.status, j: j }; }); })
      .then(function (x) { if (x.ok && x.j.ok) show(x.j, true); else if (x.s === 404 || x.s === 409) forget(); })
      .catch(function () {});
  })();
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function kv(cls, label, val, sub) { var t = el('div', cls); t.appendChild(el('small', '', label)); t.appendChild(el('b', '', String(val))); if (sub) t.appendChild(el('span', '', sub)); return t; }
  function show(d, back) {
    var o = $('hcrOut'); o.innerHTML = ''; $('hcrOutWrap').hidden = false;
    if (d.token) {
      var sv = el('div', 'hk-saved'), st = el('span'), ab = el('button', '', 'Check another sheet');
      st.appendChild(el('b', '', back ? 'Your saved result' : 'Saved on this device'));
      st.appendChild(document.createTextNode(back ? ' · updated with the latest key and ranks' : ' · it will open here next time, no link needed'));
      ab.type = 'button';
      ab.onclick = function () { forget(); o.innerHTML = ''; $('hcrOutWrap').hidden = true; $('hcrForm').scrollIntoView({ behavior: 'smooth', block: 'start' }); $('hcrUrl').focus(); };
      sv.appendChild(st); sv.appendChild(ab); o.appendChild(sv);
    }
    var m = el('div', 'hk-meta');
    if (d.shift) m.appendChild(el('span', '', 'Shift: ' + d.shift));
    m.appendChild(el('span', '', 'Questions: ' + d.questions)); m.appendChild(el('span', '', 'Attempted: ' + d.attempted));
    if (d.cat) m.appendChild(el('span', '', d.cat));
    o.appendChild(m);
    if (!d.keyed) {
      var w = el('div', 'hk-wait'), ic = el('i');
      ic.innerHTML = '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
      var tx = el('div'); tx.appendChild(el('b', '', 'Your sheet has been saved')); tx.appendChild(el('p', '', 'The answer key for this shift is not available yet. Submit the same link again once the key is out to see your score and rank.'));
      w.appendChild(ic); w.appendChild(tx); o.appendChild(w);
    } else {
      var top = el('div', 'hk-top'), ring = el('div', 'hk-ring'), rin = el('div');
      ring.style.setProperty('--p', d.max ? Math.max(0, Math.min(100, d.score / d.max * 100)).toFixed(1) : 0);
      rin.appendChild(el('b', '', String(d.score))); rin.appendChild(el('small', '', 'out of ' + d.max)); ring.appendChild(rin);
      var k = el('div', 'hk-kpi');
      k.appendChild(kv('hk-k ok', 'Correct', d.cor)); k.appendChild(kv('hk-k no', 'Wrong', d.wrg)); k.appendChild(kv('hk-k sk', 'Unattempted', d.skip));
      top.appendChild(ring); top.appendChild(k); o.appendChild(top);
      if (d.rank) {
        var rk = el('div', 'hk-ranks');
        rk.appendChild(kv('hk-rk', 'Shift percentile', d.rank.shift.pct, 'within your shift'));
        rk.appendChild(kv('hk-rk', 'Shift average', d.shift_avg, 'Highest: ' + d.shift_top));
        if (d.detail) rk.appendChild(kv('hk-rk', 'Normalized score', d.detail.norm_score, 'raw ' + d.score));
        o.appendChild(rk);
        if (d.detail) {
          var fmt = function (n) { return Number(n).toLocaleString('en-IN'); };
          var block = function (title, sub, set) {
            var w = el('div', 'hk-rd'), h = el('div', 'hk-rdh'), g = el('div', 'hk-rg');
            h.appendChild(el('h3', '', title));
            if (sub) { var sp = el('span'); sp.appendChild(document.createTextNode(sub[0] + ' ')); sp.appendChild(el('em', '', String(sub[1]))); h.appendChild(sp); }
            [['all', 'Overall', 'c-all'], ['shift', 'Shift', 'c-shift'], ['cat', d.cat + ' category', 'c-cat'], ['shiftcat', 'Shift + ' + d.cat, 'c-sc']].forEach(function (x) {
              var r = set[x[0]]; if (!r) return;
              var c = el('div', 'hk-rc ' + x[2]), b = el('b', '', fmt(r.rank));
              b.appendChild(el('i', '', '/ ' + fmt(r.of)));
              c.appendChild(el('small', '', x[1])); c.appendChild(b); c.appendChild(el('em', '', 'Top ' + r.top + '%'));
              g.appendChild(c);
            });
            w.appendChild(h); w.appendChild(g); return w;
          };
          o.appendChild(block('Normalized rank details', ['Normalized score', d.detail.norm_score], d.detail.norm));
          o.appendChild(block('Raw rank details', ['Raw score', d.score], d.detail.raw));
          o.appendChild(el('p', 'hk-rnote', 'Normalized with the High Court Z-score method, taking the shift with the highest average as the base. Ranks are among candidates who checked here.'));
        }
      }
      if (d.keyed < d.questions) o.appendChild(el('p', 'hk-sub2', 'Answer key available for ' + d.keyed + ' of ' + d.questions + ' questions. Your score is based on these.'));
      if (d.auto) o.appendChild(el('p', 'hk-sub2', 'Some answers are taken from the correct options shown in response sheets. Your score may change once the official key is added.'));
      if (d.sections.length > 1) {
        o.appendChild(el('h3', 'hk-h3', 'Section-wise performance'));
        var sw = el('div', 'hk-secs');
        d.sections.forEach(function (s) {
          var tot = (+s.cor) + (+s.wrg) + (+s.na) || 1, r = el('div', 'hk-sr'), bar = el('div', 'hk-bar'), c = el('i', 'c'), w2 = el('i', 'w'), sp = el('span');
          c.style.width = (s.cor / tot * 100) + '%'; w2.style.width = (s.wrg / tot * 100) + '%'; bar.appendChild(c); bar.appendChild(w2);
          sp.appendChild(document.createTextNode(s.cor + ' correct · ' + s.wrg + ' wrong · ')); sp.appendChild(el('em', '', String(s.score))); sp.appendChild(document.createTextNode(' marks'));
          r.appendChild(el('b', '', s.name)); r.appendChild(bar); r.appendChild(sp); sw.appendChild(r);
        });
        o.appendChild(sw);
      }
    }
    var lab = { right: 'Correct', wrong: 'Wrong', skip: 'Unattempted', nokey: 'No key', drop: 'Dropped', bonus: 'Bonus' };
    o.appendChild(el('h3', 'hk-h3', 'Question-wise result'));
    var f = el('div', 'hk-flt'), rows = [];
    var tw = el('div', 'hk-tbl'), t2 = el('table'), h2 = el('tr');
    ['Q.', 'Section', 'Your answer', 'Correct answer', 'Result'].forEach(function (x) { h2.appendChild(el('th', '', x)); }); t2.appendChild(h2);
    d.list.forEach(function (q) {
      var r = el('tr'); r.setAttribute('data-res', q.res);
      [q.n, q.sec || '—', q.you || '—', q.key.length ? q.key.join(', ') : '—'].forEach(function (x) { r.appendChild(el('td', '', String(x))); });
      var td = el('td'); td.appendChild(el('span', 'pill p-' + q.res, lab[q.res] || q.res)); r.appendChild(td); t2.appendChild(r); rows.push(r);
    });
    [['all', 'All'], ['right', 'Correct'], ['wrong', 'Wrong'], ['skip', 'Unattempted']].forEach(function (x, i) {
      var b = el('button', i ? '' : 'on', x[1]); b.type = 'button';
      b.onclick = function () {
        [].forEach.call(f.children, function (y) { y.className = ''; }); b.className = 'on';
        rows.forEach(function (r) { r.hidden = x[0] !== 'all' && r.getAttribute('data-res') !== x[0]; });
      };
      f.appendChild(b);
    });
    o.appendChild(f); tw.appendChild(t2); o.appendChild(tw);
    $('hcrOutWrap').scrollIntoView({ behavior: back ? 'auto' : 'smooth', block: 'start' });
  }
})();
</script>
<?php get_footer();
