<?php
/* इलाहाबाद हाई कोर्ट RO/ARO 2026 — Answer Key और Rank Checker. Logic: inc/hc-rank.php */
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
.hk-kick{display:flex;align-items:center;gap:12px;font-size:13.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--saf);margin:0 0 18px}
.hk-kick::before{content:"";width:30px;height:2px;background:currentColor}
.hk-live{display:inline-flex;align-items:center;gap:7px;background:#fff;border:1px solid #f3cdb0;color:var(--br1);border-radius:999px;padding:5px 12px;font-size:13px;font-weight:700;letter-spacing:0;text-transform:none;margin-left:4px}
.hk-live i{width:8px;height:8px;border-radius:50%;background:var(--saf);animation:hkPulse 1.5s infinite}
@keyframes hkPulse{0%{box-shadow:0 0 0 0 rgba(232,89,12,.55)}70%{box-shadow:0 0 0 9px rgba(232,89,12,0)}100%{box-shadow:0 0 0 0 rgba(232,89,12,0)}}
.hk h1{font-weight:800;font-size:clamp(36px,5.2vw,66px);line-height:1.12;letter-spacing:-.02em;margin-bottom:18px}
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
        <p class="hk-kick">इलाहाबाद हाई कोर्ट · 2026 <span class="hk-live"><i></i>लाइव</span></p>
        <h1>RO/ARO <em>आंसर की</em> और रैंक चेकर</h1>
        <p class="hk-lead">अपनी response sheet का लिंक डालिए। सही, गलत, छोड़े गए प्रश्न, कुल अंक, शिफ़्ट रैंक और परसेंटाइल, सब एक जगह तुरंत देखिए।</p>
        <ul class="hk-trust">
          <li><?php echo $tick; ?>बिल्कुल फ्री</li>
          <li><?php echo $tick; ?>लॉगिन की ज़रूरत नहीं</li>
          <li><?php echo $tick; ?>नाम और फ़ोटो सेव नहीं</li>
        </ul>
        <div class="hk-stats">
          <?php if ($st['total'] >= 50): ?><div><b><?php echo esc_html(number_format_i18n($st['total'])); ?></b><span>शीट जमा हुईं</span></div><?php else: ?><div><b>200</b><span>प्रश्नों का पेपर</span></div><?php endif; ?>
          <div><b><?php echo $st['keyed_q'] ? esc_html($st['keyed_q']) : 'जल्द'; ?></b><span><?php echo $st['keyed_q'] ? 'प्रश्नों की key' : 'आंसर की'; ?></span></div>
          <div><b><?php echo esc_html($mark); ?></b><span>अंकन (सही / गलत)</span></div>
        </div>
      </div>

      <div class="hk-card hk-form" id="hcrForm">
        <h2>अपना स्कोर देखें</h2>
        <p>सिर्फ़ लिंक चिपकाइए, बाकी हम निकाल देंगे।</p>
        <?php if ($cfg['note'] !== ''): ?><p class="hk-note"><?php echo esc_html($cfg['note']); ?></p><?php endif; ?>
        <?php if (!$st['keyed_q']): ?><p class="hk-note"><b>आंसर की अभी नहीं आई है।</b> आप लिंक अभी डाल सकते हैं, शीट सेव रहेगी। key आते ही वही लिंक फिर से डालें, अंक और रैंक दिख जाएँगे।</p><?php endif; ?>
        <label class="hk-lbl" for="hcrUrl">Response sheet का लिंक</label>
        <div class="hk-in">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
          <input type="url" id="hcrUrl" placeholder="https://cdn.digialm.com/...html" inputmode="url" autocomplete="off" spellcheck="false">
        </div>
        <p class="hk-help">हाई कोर्ट की साइट पर response sheet खोलें, ऊपर address bar वाला पूरा लिंक कॉपी करके यहाँ चिपकाएँ।</p>
        <div class="hk-row">
          <div><label class="hk-lbl" for="hcrCat">कैटेगरी</label><select id="hcrCat"><?php foreach (eh_hcr_cats() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
          <div><label class="hk-lbl" for="hcrPost">पद</label><select id="hcrPost"><?php foreach (eh_hcr_posts() as $k => $v) echo '<option value="' . esc_attr($k) . '">' . esc_html($v) . '</option>'; ?></select></div>
        </div>
        <button type="button" class="hk-go" id="hcrGo"><span id="hcrGoT">अंक और रैंक देखें</span><i class="hk-spin"></i><?php echo $ar; ?></button>
        <p class="hk-err" id="hcrErr" hidden></p>
        <p class="hk-safe"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>आपका नाम, फ़ोटो और Roll No सेव नहीं होते।</p>
      </div>
    </div>
  </section>

  <section class="hk-sec hk-out" id="hcrOutWrap" hidden>
    <div class="hk-w"><div class="hk-card hk-res" id="hcrOut"></div></div>
  </section>

  <section class="hk-sec alt">
    <div class="hk-w">
      <div class="hk-head">
        <p class="hk-kick">कैसे काम करता है</p>
        <h2>तीन कदम, और <em>आपका स्कोर</em> सामने।</h2>
      </div>
      <ol class="hk-steps">
        <li><b>01</b><h3>Response sheet खोलें</h3><p>हाई कोर्ट की वेबसाइट पर RO/ARO भर्ती वाले लिंक से लॉगिन करके अपनी response sheet खोलें।</p></li>
        <li><b>02</b><h3>लिंक कॉपी करें</h3><p>ब्राउज़र के ऊपर address bar में जो पूरा लिंक है, उसे कॉपी करें।</p></li>
        <li><b>03</b><h3>चिपकाएँ और देखें</h3><p>ऊपर लिंक चिपकाएँ, कैटेगरी और पद चुनें। अंक, सेक्शन-वार नतीजा और रैंक तुरंत दिखेंगे।</p></li>
      </ol>
    </div>
  </section>

  <section class="hk-sec">
    <div class="hk-w">
      <div class="hk-info">
        <div><h3>अंकन</h3><p>हर सही उत्तर पर +<?php echo esc_html($cfg['plus'] + 0); ?><?php echo $cfg['minus'] > 0 ? ', हर गलत पर −' . esc_html($cfg['minus'] + 0) : '। गलत उत्तर पर कोई कटौती नहीं'; ?>। बोनस और हटाए गए प्रश्न आधिकारिक key के अनुसार गिने जाते हैं।</p></div>
        <div><h3>रैंक कैसे बनती है</h3><p>हर शिफ़्ट का पेपर अलग है, इसलिए शिफ़्ट रैंक और परसेंटाइल सबसे सही तुलना देते हैं। रैंक यहाँ शीट डालने वालों के बीच की और अनुमानित है।</p></div>
        <div><h3>आपकी जानकारी</h3><p>सिर्फ़ आपके चुने विकल्प, शिफ़्ट, कैटेगरी और अंक रखे जाते हैं। Roll No का एक छिपा कोड रहता है ताकि एक शीट दो बार न गिने।</p></div>
      </div>
      <p class="hk-disc">यह पेज इलाहाबाद हाई कोर्ट से जुड़ा नहीं है। आधिकारिक अंक और परिणाम के लिए हाई कोर्ट की वेबसाइट ही मानें।</p>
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
    var u = $('hcrUrl').value.trim(); if (!u) return err('पहले response sheet का लिंक डालें।'); body.url = u;
    var btn = $('hcrGo'); btn.disabled = true; $('hcrGoT').textContent = 'जाँच हो रही है…';
    fetch(C.api, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce }, body: JSON.stringify(body), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) { if (!x.ok || !x.j.ok) throw new Error((x.j && x.j.message) || 'कुछ गड़बड़ हुई, फिर से कोशिश करें।'); show(x.j); })
      .catch(function (e) { err(e.message); })
      .then(function () { btn.disabled = false; $('hcrGoT').textContent = 'अंक और रैंक देखें'; });
  };
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function kv(cls, label, val, sub) { var t = el('div', cls); t.appendChild(el('small', '', label)); t.appendChild(el('b', '', String(val))); if (sub) t.appendChild(el('span', '', sub)); return t; }
  function show(d) {
    var o = $('hcrOut'); o.innerHTML = ''; $('hcrOutWrap').hidden = false;
    var m = el('div', 'hk-meta');
    if (d.shift) m.appendChild(el('span', '', 'शिफ़्ट: ' + d.shift));
    m.appendChild(el('span', '', 'प्रश्न: ' + d.questions)); m.appendChild(el('span', '', 'हल किए: ' + d.attempted));
    if (d.cat) m.appendChild(el('span', '', d.cat)); if (d.post) m.appendChild(el('span', '', d.post));
    o.appendChild(m);
    if (!d.keyed) {
      var w = el('div', 'hk-wait'), ic = el('i');
      ic.innerHTML = '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
      var tx = el('div'); tx.appendChild(el('b', '', 'आपकी शीट सेव हो गई')); tx.appendChild(el('p', '', 'इस शिफ़्ट की आंसर की अभी नहीं डली है। key आते ही यही लिंक फिर से डालें, अंक और रैंक दिख जाएँगे।'));
      w.appendChild(ic); w.appendChild(tx); o.appendChild(w);
    } else {
      var top = el('div', 'hk-top'), ring = el('div', 'hk-ring'), rin = el('div');
      ring.style.setProperty('--p', d.max ? Math.max(0, Math.min(100, d.score / d.max * 100)).toFixed(1) : 0);
      rin.appendChild(el('b', '', String(d.score))); rin.appendChild(el('small', '', 'कुल ' + d.max + ' में से')); ring.appendChild(rin);
      var k = el('div', 'hk-kpi');
      k.appendChild(kv('hk-k ok', 'सही', d.cor)); k.appendChild(kv('hk-k no', 'गलत', d.wrg)); k.appendChild(kv('hk-k sk', 'छोड़े', d.skip));
      top.appendChild(ring); top.appendChild(k); o.appendChild(top);
      if (d.rank) {
        var rk = el('div', 'hk-ranks');
        rk.appendChild(kv('hk-rk', 'कुल रैंक', d.rank.all.rank, d.rank.all.of + ' में से'));
        rk.appendChild(kv('hk-rk', 'शिफ़्ट रैंक', d.rank.shift.rank, d.rank.shift.of + ' में से'));
        rk.appendChild(kv('hk-rk', 'शिफ़्ट परसेंटाइल', d.rank.shift.pct, 'आपकी शिफ़्ट में'));
        rk.appendChild(kv('hk-rk', d.cat + ' रैंक', d.rank.cat.rank, d.rank.cat.of + ' में से'));
        if (d.rank.post) rk.appendChild(kv('hk-rk', d.post + ' रैंक', d.rank.post.rank, d.rank.post.of + ' में से'));
        rk.appendChild(kv('hk-rk', 'शिफ़्ट औसत', d.shift_avg, 'सबसे ज़्यादा ' + d.shift_top));
        o.appendChild(rk);
      }
      if (d.keyed < d.questions) o.appendChild(el('p', 'hk-sub2', d.questions + ' में से ' + d.keyed + ' प्रश्नों की key मिली है, अंक उन्हीं पर हैं।'));
      if (d.auto) o.appendChild(el('p', 'hk-sub2', 'कुछ प्रश्नों की key response sheets में दिखे सही उत्तर से ली गई है। आधिकारिक key डलने पर अंक बदल सकते हैं।'));
      if (d.sections.length > 1) {
        o.appendChild(el('h3', 'hk-h3', 'सेक्शन के हिसाब से'));
        var sw = el('div', 'hk-secs');
        d.sections.forEach(function (s) {
          var tot = (+s.cor) + (+s.wrg) + (+s.na) || 1, r = el('div', 'hk-sr'), bar = el('div', 'hk-bar'), c = el('i', 'c'), w2 = el('i', 'w'), sp = el('span');
          c.style.width = (s.cor / tot * 100) + '%'; w2.style.width = (s.wrg / tot * 100) + '%'; bar.appendChild(c); bar.appendChild(w2);
          sp.appendChild(document.createTextNode(s.cor + ' सही · ' + s.wrg + ' गलत · ')); sp.appendChild(el('em', '', String(s.score))); sp.appendChild(document.createTextNode(' अंक'));
          r.appendChild(el('b', '', s.name)); r.appendChild(bar); r.appendChild(sp); sw.appendChild(r);
        });
        o.appendChild(sw);
      }
    }
    var lab = { right: 'सही', wrong: 'गलत', skip: 'छोड़ा', nokey: 'key नहीं', drop: 'हटाया गया', bonus: 'बोनस' };
    o.appendChild(el('h3', 'hk-h3', 'हर प्रश्न का नतीजा'));
    var f = el('div', 'hk-flt'), rows = [];
    var tw = el('div', 'hk-tbl'), t2 = el('table'), h2 = el('tr');
    ['प्र.', 'सेक्शन', 'आपका विकल्प', 'सही विकल्प', 'नतीजा'].forEach(function (x) { h2.appendChild(el('th', '', x)); }); t2.appendChild(h2);
    d.list.forEach(function (q) {
      var r = el('tr'); r.setAttribute('data-res', q.res);
      [q.n, q.sec || '—', q.you || '—', q.key.length ? q.key.join(', ') : '—'].forEach(function (x) { r.appendChild(el('td', '', String(x))); });
      var td = el('td'); td.appendChild(el('span', 'pill p-' + q.res, lab[q.res] || q.res)); r.appendChild(td); t2.appendChild(r); rows.push(r);
    });
    [['all', 'सभी'], ['right', 'सही'], ['wrong', 'गलत'], ['skip', 'छोड़े']].forEach(function (x, i) {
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
