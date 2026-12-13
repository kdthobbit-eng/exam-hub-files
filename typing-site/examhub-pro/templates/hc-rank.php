<?php
/* इलाहाबाद हाई कोर्ट RO/ARO 2026 — Answer Key और Rank Checker. Logic: inc/hc-rank.php */
if (!defined('ABSPATH')) exit;
$cfg = eh_hcr_cfg(); $st = eh_hcr_stats();
$hcr = ['api' => esc_url_raw(rest_url('eh/v1/hcr')), 'nonce' => wp_create_nonce('wp_rest'), 'plus' => (float) $cfg['plus'], 'minus' => (float) $cfg['minus']];
get_header(); ?>
<style>
.hcr{--c-bg:#fbf7f1;--c-line:#e8ddcf;--c-ink:#1f160e;--c-txt:#3f3125;--c-mute:#7a6a5b;--c-acc:#e8590c;--c-acc2:#fbe3d3;max-width:980px;margin:0 auto;padding:28px 18px 60px;color:var(--c-txt);font-family:Inter,"Noto Sans Devanagari",system-ui,sans-serif}
.hcr h1{font-size:clamp(26px,4.4vw,40px);line-height:1.15;color:var(--c-ink);margin:6px 0 10px}
.hcr h1 em{font-style:normal;color:var(--c-acc)}
.hcr .k{display:inline-block;background:var(--c-acc2);color:#8a431f;border-radius:999px;padding:4px 12px;font-size:13px;font-weight:600}
.hcr .lead{font-size:16px;color:var(--c-mute);margin:0 0 18px}
.hcr .card{background:#fff;border:1px solid var(--c-line);border-radius:20px;padding:22px;box-shadow:0 14px 36px rgba(60,40,20,.06);margin:16px 0}
.hcr .note{background:#fff8ec;border:1px solid #f3dcb3;border-radius:14px;padding:12px 14px;font-size:14px}
.hcr .tabs{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.hcr .tabs button{border:1.5px solid var(--c-line);background:var(--c-bg);border-radius:999px;padding:8px 16px;font:inherit;font-weight:600;cursor:pointer;color:var(--c-txt)}
.hcr .tabs button.on{border-color:var(--c-acc);background:var(--c-acc2);color:#8a431f}
.hcr label{display:block;font-weight:600;font-size:14px;margin:12px 0 6px;color:var(--c-ink)}
.hcr input[type=url],.hcr select{width:100%;box-sizing:border-box;border:1.5px solid var(--c-line);border-radius:12px;padding:11px 12px;font:inherit;background:#fff}
.hcr .drop{border:2px dashed #e2c9ad;border-radius:16px;background:var(--c-bg);padding:22px;text-align:center;cursor:pointer}
.hcr .drop.on{border-color:var(--c-acc)}
.hcr .drop b{color:var(--c-ink)}
.hcr .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.hcr .go{margin-top:16px;width:100%;border:0;border-radius:14px;background:var(--c-acc);color:#fff;font:inherit;font-weight:700;font-size:17px;padding:14px;cursor:pointer}
.hcr .go[disabled]{opacity:.6;cursor:wait}
.hcr .err{color:#c2281d;font-weight:600;margin-top:10px}
.hcr .big{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap}
.hcr .big b{font-size:52px;line-height:1;color:var(--c-ink)}
.hcr .big span{color:var(--c-mute);font-size:18px;padding-bottom:6px}
.hcr .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin-top:14px}
.hcr .tile{background:var(--c-bg);border:1px solid var(--c-line);border-radius:14px;padding:12px}
.hcr .tile small{display:block;color:var(--c-mute);font-size:12.5px}
.hcr .tile b{font-size:22px;color:var(--c-ink)}
.hcr .tile.ok b{color:#15803d}.hcr .tile.no b{color:#c2281d}
.hcr table{width:100%;border-collapse:collapse;font-size:14px}
.hcr th,.hcr td{border-bottom:1px solid var(--c-line);padding:8px 6px;text-align:left}
.hcr th{color:var(--c-mute);font-weight:600}
.hcr .qwrap{max-height:460px;overflow:auto;border:1px solid var(--c-line);border-radius:14px}
.hcr .r-right{color:#15803d;font-weight:600}.hcr .r-wrong{color:#c2281d;font-weight:600}.hcr .r-skip,.hcr .r-nokey,.hcr .r-drop{color:var(--c-mute)}.hcr .r-bonus{color:#8a431f;font-weight:600}
.hcr .steps{margin:0;padding-left:20px}.hcr .steps li{margin:6px 0}
.hcr .muted{color:var(--c-mute);font-size:13.5px}
@media (max-width:640px){.hcr .row2{grid-template-columns:1fr}.hcr .big b{font-size:42px}}
</style>

<main class="hcr">
  <span class="k">इलाहाबाद हाई कोर्ट · RO / ARO / कंप्यूटर असिस्टेंट 2026</span>
  <h1>HC RO/ARO <em>Answer Key</em> और <em>Rank Checker</em></h1>
  <p class="lead">अपनी response sheet डालिए। सही, गलत, छोड़े गए प्रश्न, कुल अंक और बाकी कैंडिडेट्स के बीच आपकी अनुमानित रैंक तुरंत देखिए।</p>
  <?php if ($cfg['note'] !== ''): ?><p class="note"><?php echo esc_html($cfg['note']); ?></p><?php endif; ?>
  <?php if (!$st['keyed_q']): ?><p class="note">आधिकारिक answer key अभी यहाँ नहीं डली है। आप अपनी शीट अभी डाल सकते हैं, वह सेव रहेगी। key आते ही इसी पेज पर शीट दोबारा डालें, अंक और रैंक दिख जाएँगे।</p><?php endif; ?>

  <section class="card" id="hcrForm">
    <div class="tabs" role="tablist">
      <button type="button" class="on" data-tab="file">फ़ाइल डालें</button>
      <button type="button" data-tab="url">लिंक डालें</button>
    </div>
    <div data-pane="file">
      <div class="drop" id="hcrDrop" tabindex="0"><b>Response sheet की HTML फ़ाइल चुनें</b><br><span class="muted">या यहाँ खींचकर छोड़ें (.html / .htm)</span></div>
      <input type="file" id="hcrFile" accept=".html,.htm,text/html" hidden>
      <p class="muted" id="hcrFname"></p>
    </div>
    <div data-pane="url" hidden>
      <label for="hcrUrl">Response sheet का लिंक (digialm.com वाला)</label>
      <input type="url" id="hcrUrl" placeholder="https://cdn.digialm.com/...html" inputmode="url">
      <p class="muted">कई बार लिंक सिर्फ़ लॉगिन के बाद खुलता है। न चले तो फ़ाइल वाला तरीका अपनाएँ।</p>
    </div>
    <div class="row2">
      <div><label for="hcrCat">कैटेगरी</label><select id="hcrCat"><?php foreach (eh_hcr_cats() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
      <div><label for="hcrPost">पद</label><select id="hcrPost"><?php foreach (eh_hcr_posts() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
    </div>
    <button type="button" class="go" id="hcrGo">अंक और रैंक देखें</button>
    <p class="err" id="hcrErr" hidden></p>
  </section>

  <section class="card" id="hcrOut" hidden></section>

  <section class="card">
    <h2 style="margin-top:0">Response sheet कैसे डालें</h2>
    <ol class="steps">
      <li>हाई कोर्ट की वेबसाइट पर RO/ARO भर्ती वाले लिंक से लॉगिन करके अपनी response sheet खोलें।</li>
      <li>मोबाइल में Chrome के ⋮ मेनू से <b>Download</b> (या <b>Share → Save</b>) और कंप्यूटर पर <b>Ctrl + S</b> दबाकर पेज सेव करें।</li>
      <li>ऊपर "फ़ाइल डालें" में वही .html फ़ाइल चुनें, कैटेगरी चुनें और बटन दबाएँ।</li>
    </ol>
    <p class="muted">अंकन: हर सही उत्तर पर +<?php echo esc_html($cfg['plus'] + 0); ?><?php echo $cfg['minus'] > 0 ? ', हर गलत पर −' . esc_html($cfg['minus'] + 0) : ', गलत पर कोई कटौती नहीं'; ?>।
      अलग-अलग शिफ़्ट के पेपर अलग हैं, इसलिए शिफ़्ट वाली रैंक और परसेंटाइल ज़्यादा सही तुलना देते हैं। रैंक सिर्फ़ यहाँ शीट डालने वालों के बीच की है और अनुमानित है।</p>
    <p class="muted">आपका नाम, फ़ोटो या Roll No सेव नहीं होता। सिर्फ़ आपके चुने विकल्प, शिफ़्ट, कैटेगरी और अंक रैंक के लिए रखे जाते हैं। Roll No का सिर्फ़ एक छिपा कोड रखा जाता है ताकि एक शीट दो बार न गिनी जाए।
      यह पेज इलाहाबाद हाई कोर्ट से जुड़ा नहीं है। आधिकारिक अंक और परिणाम के लिए हाई कोर्ट की वेबसाइट ही मानें।</p>
  </section>
</main>

<script>
(function () {
  var C = <?php echo wp_json_encode($hcr, JSON_UNESCAPED_SLASHES); ?>;
  var $ = function (id) { return document.getElementById(id); };
  var tab = 'file', html = '';
  document.querySelectorAll('.hcr .tabs button').forEach(function (b) {
    b.onclick = function () {
      tab = b.dataset.tab;
      document.querySelectorAll('.hcr .tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
      document.querySelectorAll('.hcr [data-pane]').forEach(function (p) { p.hidden = p.dataset.pane !== tab; });
    };
  });
  var drop = $('hcrDrop'), file = $('hcrFile');
  drop.onclick = function () { file.click(); };
  drop.onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } };
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('on'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('on'); }); });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) read(e.dataTransfer.files[0]); });
  file.onchange = function () { if (file.files[0]) read(file.files[0]); };
  function read(f) {
    var r = new FileReader();
    r.onload = function () {
      /* images, scripts and styles are not needed, so the upload stays small */
      html = String(r.result).replace(/<(script|style|noscript)\b[\s\S]*?<\/\1>/gi, '').replace(/<img\b[^>]*>/gi, '');
      $('hcrFname').textContent = 'चुनी गई फ़ाइल: ' + f.name;
    };
    r.readAsText(f);
  }
  function err(t) { var e = $('hcrErr'); e.textContent = t; e.hidden = !t; }
  $('hcrGo').onclick = function () {
    err('');
    var body = { cat: $('hcrCat').value, post: $('hcrPost').value };
    if (tab === 'file') { if (!html) return err('पहले response sheet की फ़ाइल चुनें।'); body.html = html; }
    else { var u = $('hcrUrl').value.trim(); if (!u) return err('पहले response sheet का लिंक डालें।'); body.url = u; }
    var btn = $('hcrGo'); btn.disabled = true; btn.textContent = 'जाँच हो रही है…';
    fetch(C.api, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce }, body: JSON.stringify(body), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) { if (!x.ok || !x.j.ok) throw new Error((x.j && x.j.message) || 'कुछ गड़बड़ हुई, फिर से कोशिश करें।'); show(x.j); })
      .catch(function (e) { err(e.message); })
      .then(function () { btn.disabled = false; btn.textContent = 'अंक और रैंक देखें'; });
  };
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function tile(label, val, cls) { var t = el('div', 'tile' + (cls ? ' ' + cls : '')); t.appendChild(el('small', '', label)); t.appendChild(el('b', '', String(val))); return t; }
  function show(d) {
    var o = $('hcrOut'); o.innerHTML = ''; o.hidden = false;
    o.appendChild(el('p', 'muted', 'शिफ़्ट: ' + d.shift + ' · कुल प्रश्न: ' + d.questions + ' · आपने हल किए: ' + d.attempted));
    if (!d.keyed) {
      o.appendChild(el('p', 'note', 'आपकी शीट सेव हो गई। इस शिफ़्ट की answer key अभी नहीं डली है। key आते ही यही फ़ाइल फिर से डालें, अंक और रैंक दिख जाएँगे।'));
    } else {
      var big = el('div', 'big'); big.appendChild(el('b', '', String(d.score))); big.appendChild(el('span', '', '/ ' + d.max + ' अंक')); o.appendChild(big);
      if (d.keyed < d.questions) o.appendChild(el('p', 'muted', d.questions + ' में से ' + d.keyed + ' प्रश्नों की key मिली है, अंक उन्हीं पर हैं।'));
      if (d.auto) o.appendChild(el('p', 'muted', 'कुछ प्रश्नों की key response sheets में दिखे सही उत्तर से ली गई है। आधिकारिक key डलने पर अंक बदल सकते हैं।'));
      var g = el('div', 'grid');
      g.appendChild(tile('सही', d.cor, 'ok')); g.appendChild(tile('गलत', d.wrg, 'no')); g.appendChild(tile('छोड़े', d.skip));
      if (d.rank) {
        g.appendChild(tile('कुल रैंक', d.rank.all.rank + ' / ' + d.rank.all.of));
        g.appendChild(tile('शिफ़्ट रैंक', d.rank.shift.rank + ' / ' + d.rank.shift.of));
        g.appendChild(tile('शिफ़्ट परसेंटाइल', d.rank.shift.pct));
        g.appendChild(tile(d.cat + ' रैंक', d.rank.cat.rank + ' / ' + d.rank.cat.of));
        if (d.rank.post) g.appendChild(tile('पद रैंक (' + d.post + ')', d.rank.post.rank + ' / ' + d.rank.post.of));
        g.appendChild(tile('शिफ़्ट औसत', d.shift_avg)); g.appendChild(tile('शिफ़्ट में सबसे ज़्यादा', d.shift_top));
      }
      o.appendChild(g);
      if (d.sections.length > 1) {
        o.appendChild(el('h3', '', 'सेक्शन के हिसाब से'));
        var t = el('table'), h = el('tr');
        ['सेक्शन', 'सही', 'गलत', 'छोड़े', 'अंक'].forEach(function (x) { h.appendChild(el('th', '', x)); }); t.appendChild(h);
        d.sections.forEach(function (s) { var r = el('tr'); [s.name, s.cor, s.wrg, s.na, s.score].forEach(function (x) { r.appendChild(el('td', '', String(x))); }); t.appendChild(r); });
        o.appendChild(t);
      }
    }
    var lab = { right: 'सही', wrong: 'गलत', skip: 'छोड़ा', nokey: 'key नहीं', drop: 'हटाया गया', bonus: 'बोनस' };
    o.appendChild(el('h3', '', 'हर प्रश्न'));
    var w = el('div', 'qwrap'), t2 = el('table'), h2 = el('tr');
    ['प्र.', 'सेक्शन', 'आपका विकल्प', 'सही विकल्प', 'नतीजा'].forEach(function (x) { h2.appendChild(el('th', '', x)); }); t2.appendChild(h2);
    d.list.forEach(function (q) {
      var r = el('tr');
      [q.n, q.sec || '—', q.you || '—', q.key.length ? q.key.join(', ') : '—'].forEach(function (x) { r.appendChild(el('td', '', String(x))); });
      r.appendChild(el('td', 'r-' + q.res, lab[q.res] || q.res)); t2.appendChild(r);
    });
    w.appendChild(t2); o.appendChild(w);
    o.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
})();
</script>
<?php get_footer();
