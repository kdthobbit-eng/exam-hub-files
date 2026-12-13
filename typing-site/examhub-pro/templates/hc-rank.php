<?php
/* Allahabad High Court RO/ARO 2026 — Answer Key and Rank Checker (English only, per owner). Logic: inc/hc-rank.php */
if (!defined('ABSPATH')) exit;
$cfg = eh_hcr_cfg(); $st = eh_hcr_stats();
$hcr = ['api' => esc_url_raw(rest_url('eh/v1/hcr')), 'nonce' => wp_create_nonce('wp_rest'), 'plus' => (float) $cfg['plus'], 'minus' => (float) $cfg['minus']];
$ar = '<svg class="hk-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$tick = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
$mark = $cfg['minus'] > 0 ? '+' . ($cfg['plus'] + 0) . ' / −' . ($cfg['minus'] + 0) : '+' . ($cfg['plus'] + 0) . ' / 0';
get_header(); ?>
<style>
.hk{--ink:#111;--br:#4b311d;--br1:#8a431f;--saf:#e8590c;--saf2:#fff1e6;--cream:#fbf3e6;--alt:#f8f4ec;--line:#e7dfd2;--mute:#5b5148;--ok:#15803d;--no:#c2281d;
  --fd:"Bricolage Grotesque","Mukta","Noto Sans Devanagari",sans-serif;--fs:"Instrument Serif","Tiro Devanagari Hindi",Georgia,serif;--fb:"Mukta","Noto Sans Devanagari",Inter,system-ui,sans-serif;
  color:var(--ink);font-family:var(--fb);font-size:17px;line-height:1.6}
.hk *{box-sizing:border-box}
.hk .hk-w{max-width:1200px;margin:0 auto;padding:0 20px}
.hk h1,.hk h2,.hk h3{font-family:var(--fd);margin:0;color:var(--ink)}
.hk em{font-family:var(--fs);font-style:italic;font-weight:400;color:var(--saf)}
.hk-ar{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;transition:transform .25s}

/* hero */
.hk-hero{position:relative;overflow:hidden;background:linear-gradient(180deg,var(--cream),#fff 92%);border-bottom:1px solid var(--line);padding:clamp(36px,5vw,72px) 0 clamp(40px,5vw,72px)}
.hk-hero::before{content:"";position:absolute;width:620px;height:620px;right:-180px;top:-260px;border-radius:50%;background:radial-gradient(circle,rgba(232,89,12,.16),rgba(232,89,12,0) 65%);pointer-events:none}
.hk-hero-in{position:relative;display:grid;grid-template-columns:1.05fr .95fr;gap:clamp(28px,4vw,60px);align-items:start}
.hk-kick{display:flex;align-items:center;gap:12px;font-size:13.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--saf);margin:0 0 18px}
.hk-kick::before{content:"";width:30px;height:2px;background:currentColor}
.hk-live{display:inline-flex;align-items:center;gap:7px;background:#fff;border:1px solid #f3cdb0;color:var(--br1);border-radius:999px;padding:5px 12px;font-size:13px;font-weight:700;letter-spacing:0;text-transform:none;margin-left:4px}
.hk-live i{width:8px;height:8px;border-radius:50%;background:var(--saf);animation:hkPulse 1.5s infinite}
@keyframes hkPulse{0%{box-shadow:0 0 0 0 rgba(232,89,12,.55)}70%{box-shadow:0 0 0 9px rgba(232,89,12,0)}100%{box-shadow:0 0 0 0 rgba(232,89,12,0)}}
.hk h1{font-weight:800;font-size:clamp(36px,5.2vw,66px);line-height:1.04;letter-spacing:-.02em;margin-bottom:18px}
.hk h1 em{font-size:1.08em}
.hk-lead{font-size:clamp(17px,1.6vw,20px);color:#2f2f2f;max-width:52ch;margin:0 0 24px}
.hk-trust{display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin:0 0 30px;padding:0}
.hk-trust li{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:7px 14px 7px 8px;font-size:15px;font-weight:600}
.hk-trust svg{width:20px;height:20px;padding:3px;border-radius:50%;background:var(--saf);fill:none;stroke:#fff;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
.hk-stats{display:grid;grid-template-columns:repeat(3,1fr);border-top:2px solid var(--br);max-width:560px}
.hk-stats div{padding:16px 16px 4px 0}
.hk-stats div+div{padding-left:16px;border-left:1px solid var(--line)}
.hk-stats b{display:block;font:800 clamp(24px,2.6vw,34px)/1.1 var(--fd);letter-spacing:-.02em}
.hk-stats span{font-size:14px;font-weight:600;color:var(--mute)}

/* form card */
.hk-card{background:#fff;border:1px solid var(--line);border-radius:26px;box-shadow:0 40px 70px -44px rgba(75,49,29,.5)}
.hk-form{position:relative;padding:clamp(22px,3vw,34px);overflow:hidden}
.hk-form::before{content:"";position:absolute;left:0;right:0;top:0;height:5px;background:linear-gradient(90deg,var(--saf),#f59e0b)}
.hk-form h2{font-size:clamp(24px,2.4vw,30px);font-weight:800;letter-spacing:-.02em;margin-bottom:4px}
.hk-form>p{color:var(--mute);margin:0 0 18px;font-size:15.5px}
.hk-lbl{display:block;font-weight:700;font-size:15px;margin:0 0 8px}
.hk-in{position:relative}
.hk-in svg{position:absolute;left:16px;top:50%;width:20px;height:20px;transform:translateY(-50%);fill:none;stroke:var(--br1);stroke-width:2;stroke-linecap:round}
.hk input[type=url],.hk select{width:100%;border:1.5px solid var(--line);border-radius:14px;background-color:var(--alt);font:500 16px var(--fb);color:var(--ink);padding:14px;transition:border-color .2s,box-shadow .2s,background-color .2s;appearance:none;-webkit-appearance:none}
.hk input[type=url]{padding-left:48px}
.hk select{background-image:linear-gradient(45deg,transparent 50%,var(--br1) 50%),linear-gradient(135deg,var(--br1) 50%,transparent 50%);background-position:calc(100% - 20px) 50%,calc(100% - 14px) 50%;background-size:6px 6px;background-repeat:no-repeat;padding-right:36px;cursor:pointer}
.hk input[type=url]:focus,.hk select:focus{outline:0;border-color:var(--saf);background-color:#fff;box-shadow:0 0 0 4px rgba(232,89,12,.14)}
.hk-help{font-size:13.5px;color:var(--mute);margin:8px 0 16px}
.hk-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.hk-go{margin-top:20px;width:100%;display:inline-flex;align-items:center;justify-content:center;gap:12px;border:0;border-radius:999px;background:var(--saf);color:#fff;font:700 17.5px var(--fb);padding:16px 26px;cursor:pointer;box-shadow:0 16px 30px -16px rgba(232,89,12,.9);transition:background .25s,transform .25s}
.hk-go:hover{background:#c94a06;transform:translateY(-2px)}
.hk-go:hover .hk-ar{transform:translateX(5px)}
.hk-go[disabled]{opacity:.75;cursor:wait;transform:none}
.hk-go .hk-spin{width:18px;height:18px;border-radius:50%;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;animation:hkSpin .8s linear infinite;display:none}
.hk-go[disabled] .hk-spin{display:inline-block}.hk-go[disabled] .hk-ar{display:none}
@keyframes hkSpin{to{transform:rotate(360deg)}}
.hk-err{margin:14px 0 0;background:#fdecea;border:1px solid #f5c2bd;color:var(--no);border-radius:12px;padding:10px 14px;font-weight:600;font-size:15px}
.hk-safe{display:flex;align-items:center;gap:8px;margin:14px 0 0;font-size:13.5px;color:var(--mute)}
.hk-safe svg{width:16px;height:16px;flex:none;fill:none;stroke:var(--ok);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.hk-note{background:var(--saf2);border:1px solid #f6cfb2;border-radius:16px;padding:14px 16px;font-size:15px;color:#4a2a12;margin:0 0 16px}
.hk-note b{color:var(--br1)}

/* result */
.hk-sec{padding:clamp(44px,6vw,84px) 0}
.hk-sec.alt{background:var(--alt);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.hk-out{scroll-margin-top:90px}
.hk-res{padding:clamp(22px,3vw,34px)}
.hk-meta{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px}
.hk-meta span{background:var(--alt);border:1px solid var(--line);border-radius:999px;padding:5px 12px;font-size:14px;font-weight:600;color:var(--br)}
.hk-top{display:grid;grid-template-columns:auto 1fr;gap:clamp(20px,3vw,40px);align-items:center}
.hk-ring{--p:0;position:relative;width:200px;height:200px;border-radius:50%;background:conic-gradient(var(--saf) calc(var(--p)*1%),#f2e9dc 0);display:grid;place-items:center}
.hk-ring::before{content:"";position:absolute;inset:14px;border-radius:50%;background:#fff;box-shadow:inset 0 0 0 1px var(--line)}
.hk-ring div{position:relative;text-align:center;line-height:1}
.hk-ring b{display:block;font:800 52px/1 var(--fd);letter-spacing:-.03em}
.hk-ring small{display:block;margin-top:6px;font-size:15px;color:var(--mute);font-weight:600}
.hk-kpi{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.hk-k{border:1px solid var(--line);border-radius:18px;padding:14px 16px;background:#fff}
.hk-k small{display:block;font-size:13.5px;font-weight:600;color:var(--mute)}
.hk-k b{display:block;font:800 30px/1.15 var(--fd);letter-spacing:-.02em}
.hk-k.ok{background:#effaf3;border-color:#c6ebd3}.hk-k.ok b{color:var(--ok)}
.hk-k.no{background:#fdf0ee;border-color:#f6cdc7}.hk-k.no b{color:var(--no)}
.hk-k.sk b{color:var(--br1)}
.hk-ranks{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-top:22px}
.hk-rk{position:relative;border-radius:18px;padding:16px 18px;background:linear-gradient(160deg,#fff7ef,#fff);border:1px solid #f3d6bf;overflow:hidden}
.hk-rk::after{content:"";position:absolute;right:-18px;top:-18px;width:64px;height:64px;border-radius:50%;background:rgba(232,89,12,.08)}
.hk-rk small{display:block;font-size:13.5px;font-weight:700;color:var(--br1)}
.hk-rk b{display:block;font:800 30px/1.15 var(--fd);letter-spacing:-.02em}
.hk-rk span{font-size:13.5px;color:var(--mute);font-weight:600}
.hk-h3{font-size:22px;font-weight:700;letter-spacing:-.01em;margin:30px 0 14px}
.hk-secs{display:grid;gap:10px}
.hk-sr{display:grid;grid-template-columns:minmax(130px,1.3fr) 2fr auto;gap:14px;align-items:center;border:1px solid var(--line);border-radius:14px;padding:12px 16px;background:#fff}
.hk-sr b{font-weight:700;font-size:15.5px}
.hk-bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#f2e9dc}
.hk-bar i{display:block;height:100%}
.hk-bar .c{background:var(--ok)}.hk-bar .w{background:#ef6b5b}
.hk-sr span{font-size:14px;color:var(--mute);font-weight:600;white-space:nowrap}
.hk-sr span em{font-family:var(--fd);font-style:normal;font-weight:800;color:var(--ink);font-size:17px}
.hk-flt{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.hk-flt button{border:1.5px solid var(--br);background:#fff;color:var(--br);border-radius:999px;padding:6px 14px;font:700 14px var(--fb);cursor:pointer}
.hk-flt button.on{background:var(--br);color:#fff}
.hk-tbl{max-height:520px;overflow:auto;border:1px solid var(--line);border-radius:16px;background:#fff}
.hk table{width:100%;border-collapse:collapse;font-size:15px}
.hk th{position:sticky;top:0;background:var(--alt);color:var(--mute);font-weight:700;font-size:13.5px;text-align:left;padding:10px 12px;border-bottom:1px solid var(--line)}
.hk td{padding:9px 12px;border-bottom:1px solid #f1ebe1}
.hk tr:last-child td{border-bottom:0}
.hk .pill{display:inline-block;border-radius:999px;padding:2px 10px;font-size:13px;font-weight:700}
.hk .p-right{background:#e3f5ea;color:var(--ok)}.hk .p-wrong{background:#fde4e1;color:var(--no)}.hk .p-bonus{background:var(--saf2);color:var(--br1)}
.hk .p-skip,.hk .p-nokey,.hk .p-drop{background:#f1ede6;color:var(--mute)}
.hk-wait{display:flex;gap:16px;align-items:flex-start;background:var(--saf2);border:1px solid #f6cfb2;border-radius:18px;padding:18px}
.hk-wait b{display:block;font:700 19px/1.3 var(--fd)}
.hk-wait p{margin:4px 0 0;color:#4a2a12}
.hk-wait i{flex:none;width:44px;height:44px;border-radius:50%;background:var(--saf);display:grid;place-items:center}
.hk-wait i svg{width:22px;height:22px;fill:none;stroke:#fff;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round}
.hk-sub2{color:var(--mute);font-size:14.5px;margin:10px 0 0}

/* how it works */
.hk-head{max-width:760px;margin-bottom:clamp(26px,4vw,44px)}
.hk-head h2{font-weight:800;font-size:clamp(28px,3.8vw,46px);line-height:1.15;letter-spacing:-.02em}
.hk-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;list-style:none;margin:0;padding:0}
.hk-steps li{background:#fff;border:1px solid var(--line);border-radius:22px;padding:24px;transition:transform .35s,box-shadow .35s}
.hk-steps li:hover{transform:translateY(-5px);box-shadow:0 30px 50px -34px rgba(75,49,29,.55)}
.hk-steps b{display:block;font:400 italic 44px/1 var(--fs);color:var(--saf);margin-bottom:12px}
.hk-steps h3{font-size:20px;font-weight:700;margin-bottom:6px}
.hk-steps p{margin:0;color:var(--mute);font-size:15.5px}
.hk-info{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.hk-info div{border-top:2px solid var(--br);padding-top:16px}
.hk-info h3{font-size:19px;font-weight:700;margin-bottom:6px}
.hk-info p{margin:0;color:var(--mute);font-size:15.5px}
.hk-disc{margin:30px 0 0;font-size:14px;color:var(--mute)}

@media (max-width:900px){
  .hk-hero-in{grid-template-columns:1fr}
  .hk-top{grid-template-columns:1fr;justify-items:center}
  .hk-kpi{width:100%}
  .hk-steps,.hk-info{grid-template-columns:1fr}
}
@media (max-width:560px){
  .hk{font-size:16px}
  .hk-row{grid-template-columns:1fr}
  .hk-stats div{padding-right:10px}.hk-stats div+div{padding-left:10px}
  .hk-ring{width:170px;height:170px}.hk-ring b{font-size:44px}
  .hk-kpi{gap:8px}.hk-k{padding:12px}.hk-k b{font-size:24px}
  .hk-sr{grid-template-columns:1fr auto}.hk-sr .hk-bar{grid-column:1 / -1;grid-row:2}
}
@media (prefers-reduced-motion:reduce){.hk *{animation:none!important;transition:none!important}}
</style>

<main class="hk">
  <section class="hk-hero">
    <div class="hk-w hk-hero-in">
      <div>
        <p class="hk-kick">Allahabad High Court · 2026 <span class="hk-live"><i></i>Live</span></p>
        <h1>RO/ARO <em>answer key</em> and rank checker</h1>
        <p class="hk-lead">Paste your response sheet link and get your correct, wrong and unattempted questions, total score, shift rank and percentile in one place, in seconds.</p>
        <ul class="hk-trust">
          <li><?php echo $tick; ?>Completely free</li>
          <li><?php echo $tick; ?>No login needed</li>
          <li><?php echo $tick; ?>Name and photo never stored</li>
        </ul>
        <div class="hk-stats">
          <?php if ($st['total'] >= 50): ?><div><b><?php echo esc_html(number_format_i18n($st['total'])); ?></b><span>sheets checked</span></div><?php else: ?><div><b>200</b><span>questions in the paper</span></div><?php endif; ?>
          <div><b><?php echo $st['keyed_q'] ? esc_html($st['keyed_q']) : 'Soon'; ?></b><span><?php echo $st['keyed_q'] ? 'questions keyed' : 'answer key'; ?></span></div>
          <div><b><?php echo esc_html($mark); ?></b><span>marking (right / wrong)</span></div>
        </div>
      </div>

      <div class="hk-card hk-form" id="hcrForm">
        <h2>Check your score</h2>
        <p>Just add your response sheet link. We do the rest.</p>
        <?php if ($cfg['note'] !== ''): ?><p class="hk-note"><?php echo esc_html($cfg['note']); ?></p><?php endif; ?>
        <?php if (!$st['keyed_q']): ?><p class="hk-note"><b>The official answer key is not out yet.</b> You can submit your link now and your sheet will be saved. Once the key is released, submit the same link again to see your score and rank.</p><?php endif; ?>
        <label class="hk-lbl" for="hcrUrl">Response sheet link</label>
        <div class="hk-in">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
          <input type="url" id="hcrUrl" placeholder="https://cdn.digialm.com/...html" inputmode="url" autocomplete="off" spellcheck="false">
        </div>
        <p class="hk-help">Open your response sheet on the High Court portal and copy the full link from the address bar.</p>
        <div class="hk-row">
          <div><label class="hk-lbl" for="hcrCat">Category</label><select id="hcrCat"><?php foreach (eh_hcr_cats() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
          <div><label class="hk-lbl" for="hcrPost">Post</label><select id="hcrPost"><?php foreach (eh_hcr_posts() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
        </div>
        <button type="button" class="hk-go" id="hcrGo"><span id="hcrGoT">Check score and rank</span><i class="hk-spin"></i><?php echo $ar; ?></button>
        <p class="hk-err" id="hcrErr" hidden></p>
        <p class="hk-safe"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>Your name, photo and roll number are never stored.</p>
      </div>
    </div>
  </section>

  <section class="hk-sec hk-out" id="hcrOutWrap" hidden>
    <div class="hk-w"><div class="hk-card hk-res" id="hcrOut"></div></div>
  </section>

  <section class="hk-sec alt">
    <div class="hk-w">
      <div class="hk-head">
        <p class="hk-kick">How it works</p>
        <h2>Three steps to <em>your score.</em></h2>
      </div>
      <ol class="hk-steps">
        <li><b>01</b><h3>Open your response sheet</h3><p>Log in through the RO/ARO recruitment link on the High Court website and open your response sheet.</p></li>
        <li><b>02</b><h3>Copy the link</h3><p>Copy the full link shown in your browser's address bar.</p></li>
        <li><b>03</b><h3>Submit and see results</h3><p>Add the link above and pick your category and post. Your score, section-wise result and rank appear instantly.</p></li>
      </ol>
    </div>
  </section>

  <section class="hk-sec">
    <div class="hk-w">
      <div class="hk-info">
        <div><h3>Marking scheme</h3><p>+<?php echo esc_html($cfg['plus'] + 0); ?> for each correct answer<?php echo $cfg['minus'] > 0 ? ', −' . esc_html($cfg['minus'] + 0) . ' for each wrong answer' : ', no negative marking'; ?>. Bonus and dropped questions follow the official answer key.</p></div>
        <div><h3>How rank is calculated</h3><p>Each shift has a different paper, so shift rank and percentile give the fairest comparison. Ranks are estimates among candidates who submitted their sheets here.</p></div>
        <div><h3>Your data</h3><p>Only your chosen options, shift, category and score are kept. Your roll number is stored as a one-way code so a sheet is never counted twice.</p></div>
      </div>
      <p class="hk-disc">This tool is not affiliated with the Allahabad High Court. For official marks and results, refer to the High Court website only.</p>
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
