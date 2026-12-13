<?php
/* Allahabad High Court RO/ARO 2026 — Answer Key and Rank Checker (English only, per owner).
 * Visual language follows the Live Mock hub (eh-mock.css): ivory hero, kicker with live dot, solid orange accent, white cards with a 4px top bar. Logic: inc/hc-rank.php */
if (!defined('ABSPATH')) exit;
$cfg = eh_hcr_cfg(); $st = eh_hcr_stats();
$hcr = ['api' => esc_url_raw(rest_url('eh/v1/hcr')), 'nonce' => wp_create_nonce('wp_rest'), 'plus' => (float) $cfg['plus'], 'minus' => (float) $cfg['minus']];
$ar = '<svg class="hk-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$mark = $cfg['minus'] > 0 ? '+' . ($cfg['plus'] + 0) . ' / −' . ($cfg['minus'] + 0) : '+' . ($cfg['plus'] + 0) . ' / 0';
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
.hk em{font-style:normal;color:var(--saf)}
.hk-ar{width:18px;height:18px;flex:none;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;transition:transform .2s}
@keyframes hkDot{0%{box-shadow:0 0 0 0 rgba(225,29,72,.5)}70%{box-shadow:0 0 0 7px rgba(225,29,72,0)}100%{box-shadow:0 0 0 0 rgba(225,29,72,0)}}

/* hero (mobile first) */
.hk-hero{background:var(--ivory);border-bottom:1px solid var(--line);padding:26px 0 24px}
.hk-kick{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--saf)}
.hk-kick i{width:8px;height:8px;border-radius:50%;background:var(--red);animation:hkDot 1.6s infinite}
.hk h1{font-size:30px;line-height:1.1;font-weight:800;margin:10px 0 10px}
.hk-lead{margin:0;font-size:16.5px;color:#333;max-width:640px}
.hk-facts{display:grid;grid-template-columns:repeat(4,1fr);margin-top:20px;border:1px solid var(--line);border-radius:14px;background:#fff;overflow:hidden;max-width:560px}
.hk-facts div{padding:10px 6px;text-align:center;border-right:1px solid var(--line)}
.hk-facts div:last-child{border-right:0}
.hk-facts b{display:block;font:800 19px/1.15 var(--fd);white-space:nowrap}
.hk-facts span{display:block;font-size:12.5px;color:var(--mute);white-space:nowrap}

/* main grid */
.hk-main{padding:22px 0 8px}
.hk-grid{display:grid;gap:22px}
.hk-card{position:relative;background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:0 18px 40px -30px rgba(0,0,0,.35)}
.hk-card::before{content:"";position:absolute;left:0;right:0;top:0;height:4px;background:var(--saf)}
.hk-form{padding:20px 18px 18px}
.hk-ctop{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}
.hk-tag{font-size:12.5px;font-weight:600;color:var(--mute);background:var(--ivory);border:1px solid var(--line);border-radius:999px;padding:3px 11px;white-space:nowrap}
.hk-live{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:800;letter-spacing:.08em;color:var(--red);background:#fff1f2;border-radius:999px;padding:3px 10px}
.hk-live i{width:7px;height:7px;border-radius:50%;background:var(--red);animation:hkDot 1.6s infinite}
.hk-form h2{font-size:24px;font-weight:800;margin:0 0 2px}
.hk-form>p.hk-s{margin:0 0 14px;color:var(--mute);font-size:15px}
.hk-note{display:flex;gap:10px;align-items:flex-start;background:var(--saf2);border:1px solid #f6d3b8;border-radius:12px;padding:10px 12px;font-size:14px;line-height:1.45;color:#4a2a12;margin:0 0 16px}
.hk-note svg{flex:none;width:18px;height:18px;margin-top:1px;fill:none;stroke:var(--saf);stroke-width:2.2;stroke-linecap:round}
.hk-note b{color:var(--br1)}
.hk-lbl{display:block;font-weight:700;font-size:14px;margin:0 0 6px;color:#222}
.hk-in{position:relative}
.hk-in svg{position:absolute;left:14px;top:50%;width:18px;height:18px;transform:translateY(-50%);fill:none;stroke:var(--br1);stroke-width:2;stroke-linecap:round}
.hk input[type=url],.hk select{width:100%;height:50px;border:1.5px solid var(--line);border-radius:12px;background-color:var(--alt);font:500 15.5px var(--fb);color:var(--ink);padding:0 14px;transition:border-color .2s,box-shadow .2s,background-color .2s;appearance:none;-webkit-appearance:none}
.hk input[type=url]{padding-left:42px}
.hk select{background-image:linear-gradient(45deg,transparent 50%,var(--br1) 50%),linear-gradient(135deg,var(--br1) 50%,transparent 50%);background-position:calc(100% - 18px) 50%,calc(100% - 12px) 50%;background-size:6px 6px;background-repeat:no-repeat;padding-right:32px;cursor:pointer;text-overflow:ellipsis}
.hk input[type=url]:focus,.hk select:focus{outline:0;border-color:var(--saf);background-color:#fff;box-shadow:0 0 0 4px rgba(232,89,12,.13)}
.hk-help{font-size:13px;color:var(--mute);margin:6px 0 14px;line-height:1.45}
.hk-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.hk-go{margin-top:16px;width:100%;height:52px;display:flex;align-items:center;justify-content:center;gap:10px;border:0;border-radius:12px;background:var(--saf);color:#fff;font:700 16.5px var(--fb);cursor:pointer;transition:background .2s}
.hk-go:hover{background:#c94a06}.hk-go:hover .hk-ar{transform:translateX(4px)}
.hk-go[disabled]{opacity:.8;cursor:wait}
.hk-go .hk-spin{width:18px;height:18px;border-radius:50%;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;animation:hkSpin .8s linear infinite;display:none}
.hk-go[disabled] .hk-spin{display:inline-block}.hk-go[disabled] .hk-ar{display:none}
@keyframes hkSpin{to{transform:rotate(360deg)}}
.hk-err{margin:12px 0 0;background:#fdecea;border:1px solid #f5c2bd;color:var(--no);border-radius:10px;padding:9px 12px;font-weight:600;font-size:14px}
.hk-safe{display:flex;align-items:center;justify-content:center;gap:7px;margin:12px 0 0;font-size:12.5px;color:var(--mute);text-align:center}
.hk-safe svg{width:15px;height:15px;flex:none;fill:none;stroke:var(--ok);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

/* side: how it works */
.hk-side{display:grid;gap:14px;align-content:start}
.hk-blk{background:#fff;border:1px solid var(--line);border-radius:18px;padding:18px}
.hk-blk h3{font-size:18px;font-weight:800;margin:0 0 12px}
.hk-steps{list-style:none;margin:0;padding:0;display:grid;gap:12px;counter-reset:s}
.hk-steps li{display:grid;grid-template-columns:30px 1fr;gap:12px;align-items:start;font-size:14.5px;color:#333;line-height:1.45}
.hk-steps li::before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--saf2);color:var(--saf);font:800 14px var(--fd)}
.hk-steps b{display:block;color:var(--ink);font-size:15px}
.hk-pts{list-style:none;margin:0;padding:0;display:grid;gap:8px;font-size:14.5px;color:#333}
.hk-pts li{display:flex;gap:9px;align-items:flex-start}
.hk-pts li::before{content:"";flex:none;width:6px;height:6px;border-radius:50%;background:var(--saf);margin-top:9px}

/* info */
.hk-sec{padding:26px 0}
.hk-info{display:grid;gap:12px}
.hk-info div{background:var(--ivory);border:1px solid var(--line);border-radius:16px;padding:16px}
.hk-info h3{font-size:16px;font-weight:800;margin:0 0 4px}
.hk-info p{margin:0;color:var(--mute);font-size:14.5px;line-height:1.5}
.hk-disc{margin:16px 0 8px;font-size:13px;color:var(--mute)}

/* result */
.hk-out{scroll-margin-top:80px;padding:8px 0 6px}
.hk-res{padding:20px 18px}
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

/* larger screens */
@media (min-width:600px){
  .hk-w{padding:0 24px}
  .hk-hero{padding:40px 0 36px}
  .hk h1{font-size:44px}
  .hk-lead{font-size:18px}
  .hk-facts{display:inline-grid;grid-template-columns:repeat(4,auto)}
  .hk-facts div{padding:12px 22px;text-align:left}
  .hk-facts b{font-size:23px}.hk-facts span{font-size:13.5px}
  .hk-form,.hk-res{padding:26px 26px 22px}
  .hk-top{grid-template-columns:auto 1fr;justify-items:stretch;align-items:center;gap:26px}
  .hk-ring{width:176px;height:176px}.hk-ring b{font-size:48px}
  .hk-ranks{grid-template-columns:repeat(3,1fr)}
  .hk-sr{grid-template-columns:minmax(140px,1.2fr) 2fr auto}.hk-bar{grid-column:auto;grid-row:auto}
  .hk-info{grid-template-columns:repeat(3,1fr)}
}
@media (min-width:960px){
  .hk h1{font-size:54px}
  .hk-main{padding:34px 0 10px}
  .hk-grid{grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:26px;align-items:start}
  .hk-form h2{font-size:28px}
  .hk-sec{padding:36px 0}
}
@media (prefers-reduced-motion:reduce){.hk *{animation:none!important;transition:none!important}}
</style>

<main class="hk">
  <section class="hk-hero">
    <div class="hk-w">
      <span class="hk-kick"><i></i>Allahabad High Court · RO/ARO 2026</span>
      <h1>Answer Key &amp; <em>Rank Checker</em></h1>
      <p class="hk-lead">Paste your response sheet link to see your score, section-wise result, shift rank and percentile.</p>
      <div class="hk-facts">
        <?php if ($st['total'] >= 50): ?><div><b><?php echo esc_html(number_format_i18n($st['total'])); ?></b><span>Sheets</span></div><?php else: ?><div><b>200</b><span>Questions</span></div><?php endif; ?>
        <div><b><?php echo $st['keyed_q'] ? esc_html($st['keyed_q']) : 'Soon'; ?></b><span><?php echo $st['keyed_q'] ? 'Keyed' : 'Answer key'; ?></span></div>
        <div><b><?php echo esc_html($mark); ?></b><span>Marking</span></div>
        <div><b>₹0</b><span>Free</span></div>
      </div>
    </div>
  </section>

  <section class="hk-main">
    <div class="hk-w hk-grid">
      <div class="hk-card hk-form" id="hcrForm">
        <div class="hk-ctop"><span class="hk-tag">RO · ARO · Computer Assistant</span><span class="hk-live"><i></i>LIVE</span></div>
        <h2>Check your score</h2>
        <p class="hk-s">Free, no login, results in seconds.</p>
        <?php if ($cfg['note'] !== ''): ?><p class="hk-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg><span><?php echo esc_html($cfg['note']); ?></span></p><?php endif; ?>
        <?php if (!$st['keyed_q']): ?><p class="hk-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/></svg><span><b>Answer key awaited.</b> Submit your link now to save your sheet. Your score and rank appear once the key is out.</span></p><?php endif; ?>
        <label class="hk-lbl" for="hcrUrl">Response sheet link</label>
        <div class="hk-in">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
          <input type="url" id="hcrUrl" placeholder="https://cdn.digialm.com/…" inputmode="url" autocomplete="off" spellcheck="false">
        </div>
        <p class="hk-help">Copy the full link from the address bar of your response sheet page.</p>
        <div class="hk-row">
          <div><label class="hk-lbl" for="hcrCat">Category</label><select id="hcrCat"><?php foreach (eh_hcr_cats() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
          <div><label class="hk-lbl" for="hcrPost">Post</label><select id="hcrPost"><?php foreach (eh_hcr_posts() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
        </div>
        <button type="button" class="hk-go" id="hcrGo"><span id="hcrGoT">Check score and rank</span><i class="hk-spin"></i><?php echo $ar; ?></button>
        <p class="hk-err" id="hcrErr" hidden></p>
        <p class="hk-safe"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>Your name, photo and roll number are never stored.</p>
      </div>

      <aside class="hk-side">
        <div class="hk-blk">
          <h3>How it works</h3>
          <ol class="hk-steps">
            <li><span><b>Open your response sheet</b>Log in on the High Court recruitment portal.</span></li>
            <li><span><b>Copy the link</b>Copy the full address from your browser.</span></li>
            <li><span><b>Paste and check</b>Pick category and post, then tap Check.</span></li>
          </ol>
        </div>
        <div class="hk-blk">
          <h3>What you get</h3>
          <ul class="hk-pts">
            <li>Total score with correct, wrong and unattempted count</li>
            <li>Section-wise performance</li>
            <li>Overall, shift, category and post rank</li>
            <li>Question-wise answer comparison</li>
          </ul>
        </div>
      </aside>
    </div>
  </section>

  <section class="hk-out" id="hcrOutWrap" hidden>
    <div class="hk-w"><div class="hk-card hk-res" id="hcrOut"></div></div>
  </section>

  <section class="hk-sec">
    <div class="hk-w">
      <div class="hk-info">
        <div><h3>Marking scheme</h3><p>+<?php echo esc_html($cfg['plus'] + 0); ?> for each correct answer<?php echo $cfg['minus'] > 0 ? ', −' . esc_html($cfg['minus'] + 0) . ' for each wrong answer' : ', no negative marking'; ?>. Bonus and dropped questions follow the official key.</p></div>
        <div><h3>How rank is calculated</h3><p>Each shift has a different paper, so shift rank and percentile are the fairest comparison. Ranks are estimates among candidates who checked here.</p></div>
        <div><h3>Your privacy</h3><p>Only your answers, shift, category and score are kept. Your roll number is stored as a one-way code so no sheet is counted twice.</p></div>
      </div>
      <p class="hk-disc">This tool is not affiliated with the Allahabad High Court. For official marks and results, refer to the High Court website.</p>
    </div>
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
    var body = { cat: $('hcrCat').value, post: $('hcrPost').value };
    var u = $('hcrUrl').value.trim(); if (!u) return err('Please enter your response sheet link first.'); body.url = u;
    var btn = $('hcrGo'); btn.disabled = true; $('hcrGoT').textContent = 'Checking…';
    fetch(C.api, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce }, body: JSON.stringify(body), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) { if (!x.ok || !x.j.ok) throw new Error((x.j && x.j.message) || 'Something went wrong. Please try again.'); show(x.j); })
      .catch(function (e) { err(e.message); })
      .then(function () { btn.disabled = false; $('hcrGoT').textContent = 'Check score and rank'; });
  };
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function kv(cls, label, val, sub) { var t = el('div', cls); t.appendChild(el('small', '', label)); t.appendChild(el('b', '', String(val))); if (sub) t.appendChild(el('span', '', sub)); return t; }
  function show(d) {
    var o = $('hcrOut'); o.innerHTML = ''; $('hcrOutWrap').hidden = false;
    var m = el('div', 'hk-meta');
    if (d.shift) m.appendChild(el('span', '', 'Shift: ' + d.shift));
    m.appendChild(el('span', '', 'Questions: ' + d.questions)); m.appendChild(el('span', '', 'Attempted: ' + d.attempted));
    if (d.cat) m.appendChild(el('span', '', d.cat)); if (d.post) m.appendChild(el('span', '', d.post));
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
        rk.appendChild(kv('hk-rk', 'Overall rank', d.rank.all.rank, 'out of ' + d.rank.all.of));
        rk.appendChild(kv('hk-rk', 'Shift rank', d.rank.shift.rank, 'out of ' + d.rank.shift.of));
        rk.appendChild(kv('hk-rk', 'Shift percentile', d.rank.shift.pct, 'within your shift'));
        rk.appendChild(kv('hk-rk', d.cat + ' rank', d.rank.cat.rank, 'out of ' + d.rank.cat.of));
        if (d.rank.post) rk.appendChild(kv('hk-rk', d.post + ' rank', d.rank.post.rank, 'out of ' + d.rank.post.of));
        rk.appendChild(kv('hk-rk', 'Shift average', d.shift_avg, 'Highest: ' + d.shift_top));
        o.appendChild(rk);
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
    $('hcrOutWrap').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
})();
</script>
<?php get_footer();
