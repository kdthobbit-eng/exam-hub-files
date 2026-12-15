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

/* dashboard (saved result opens here directly) */
.hk.hk-boot .hk-main,.hk.hk-dash .hk-main{display:none}
.hk-load{display:none;max-width:760px;margin:26px auto;padding:0 18px}
.hk.hk-boot .hk-load{display:block}
.hk-load div{height:150px;border-radius:22px;background:linear-gradient(100deg,#efe7da 30%,#f8f3ea 50%,#efe7da 70%);background-size:300% 100%;animation:hkSh 1.2s linear infinite}
.hk-load div+div{height:240px;margin-top:14px;border-radius:16px}
@keyframes hkSh{to{background-position:-150% 0}}
.hk.hk-dash .hk-out{padding:22px 0 8px;background:linear-gradient(#f3ede2,#fff 360px)}
.hk-res.hk-dbx{padding:0;border:0;border-radius:22px;box-shadow:0 1px 0 rgba(255,255,255,.6) inset,0 24px 60px -28px rgba(43,27,18,.45),0 2px 6px rgba(43,27,18,.06)}
.hk-dband{padding:20px 20px 18px}
.hk-dband h2{position:relative;color:#fff;font:800 24px/1.2 var(--fd);margin:2px 0 0;word-break:break-word}
.hk-dband p{position:relative;margin:4px 0 0;color:rgba(255,255,255,.72);font-size:13.5px}
.hk-dbody{padding:18px 18px 20px}
.hk-dbody .hk-saved{margin-bottom:14px}
.hk-nz{position:relative;margin-top:16px;border-radius:18px;padding:16px 18px;color:#fff;overflow:hidden;background:linear-gradient(125deg,#f76707 0%,#e03170 52%,#7048e8 100%);box-shadow:0 16px 30px -18px rgba(176,40,110,.8);display:flex;align-items:center;justify-content:space-between;gap:12px}
.hk-nz::after{content:"";position:absolute;right:-30px;top:-46px;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.12)}
.hk-nz small{position:relative;display:block;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.85)}
.hk-nz b{position:relative;display:block;font:800 36px/1.05 var(--fd);letter-spacing:-.02em;margin-top:3px}
.hk-nz span{position:relative;flex:none;text-align:right;font-size:13px;font-weight:600;color:rgba(255,255,255,.9)}
.hk-nz span em{display:inline-block;margin-top:5px;font-style:normal;font-weight:800;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);border-radius:999px;padding:2px 10px}
.hk-sw{display:grid;gap:8px}
.hk-swr{display:grid;gap:7px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 12px}
.hk-swr.me{border:1.5px solid var(--saf);background:#fff8f2;box-shadow:0 0 0 3px rgba(232,89,12,.08)}
.hk-swr b{font-size:14px;font-weight:700}
.hk-swr b i{font-style:normal;margin-left:6px;font-size:11px;font-weight:800;color:#fff;background:var(--saf);border-radius:999px;padding:1px 8px;vertical-align:2px}
.hk-swr .hd{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0}
.hk-swr .lv{display:inline-block;width:auto;height:auto;flex:none;white-space:nowrap;font-size:11.5px;font-weight:800;border-radius:999px;padding:2px 9px;margin:0;position:static}
.lv.Harder{background:#fde4e1;color:#b42318}.lv.Moderate{background:#fef3d7;color:#8a5a00}.lv.Easier{background:#e3f5ea;color:#13693a}
.hk-swr .bar{height:7px;border-radius:99px;background:#f2ebe0;overflow:hidden}
.hk-swr .bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#f59f00,#e8590c)}
.hk-swr small{font-size:12.5px;color:var(--mute);font-weight:600}
.hk-dv{margin-top:22px;width:100%;display:flex;align-items:center;justify-content:space-between;gap:10px;border:1.5px solid var(--line);background:var(--ivory);border-radius:14px;padding:14px 16px;font:700 15px var(--fb);color:var(--br);cursor:pointer;text-align:left}
.hk-dv small{display:block;font-weight:600;font-size:12.5px;color:var(--mute)}
.hk-dv .hk-ar{transform:rotate(90deg)}.hk-dv.open .hk-ar{transform:rotate(-90deg)}
.hk-ql{display:grid;gap:8px;margin-top:4px}
.hk-q{display:grid;grid-template-columns:auto 1fr auto;gap:4px 12px;align-items:center;background:#fff;border:1px solid var(--line);border-left:4px solid #c9c1b4;border-radius:12px;padding:10px 12px}
.hk-q.right{border-left-color:var(--ok)}.hk-q.wrong{border-left-color:var(--no)}.hk-q.bonus{border-left-color:var(--saf)}
.hk-q .qn{font:800 15px var(--fd);min-width:38px}
.hk-q .qs{font-size:12.5px;color:var(--mute);font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hk-q .ops{grid-column:1 / -1;display:flex;flex-wrap:wrap;gap:6px 14px;font-size:13px;color:#4a3a2c;font-weight:600}
.hk-q .ops span{display:inline-flex;align-items:center;gap:6px}
.hk-q .ops i{font-style:normal;display:inline-grid;place-items:center;min-width:24px;height:24px;padding:0 6px;border-radius:8px;font:800 13px var(--fd);background:#f1ede6;color:#555}
.hk-q.right .ops .y i{background:#e3f5ea;color:var(--ok)}.hk-q.wrong .ops .y i{background:#fde4e1;color:var(--no)}
.hk-q .ops .k i{background:#e7f0ff;color:#1c4fd8}
.hk-end{display:grid;gap:10px;margin-top:24px}
.hk-end .hk-go{margin-top:0}
.hk-back{display:none;margin:0 0 14px;border:0;background:none;color:#ffb27a;font:700 13.5px var(--fb);cursor:pointer;padding:0}
.hk.hk-again .hk-back{display:inline-block}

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
  .hk-dband{padding:26px 28px 22px}.hk-dbody{padding:22px 26px 24px}.hk-dband h2{font-size:30px}
  .hk-ql{grid-template-columns:1fr 1fr}
  .hk-sr{grid-template-columns:minmax(140px,1.2fr) 2fr auto}.hk-bar{grid-column:auto;grid-row:auto}
}
@media (min-width:960px){
}
@media (prefers-reduced-motion:reduce){.hk *{animation:none!important;transition:none!important}}
</style>

<main class="hk" id="hcrMain">
<script>try{if(localStorage.getItem('ehHcrTok'))document.getElementById('hcrMain').className+=' hk-boot'}catch(e){}</script>
  <div class="hk-load" aria-hidden="true"><div></div><div></div></div>
  <section class="hk-main">
    <div class="hk-w hk-grid">
      <div class="hk-card hk-form" id="hcrForm">
        <div class="hk-band">
          <button type="button" class="hk-back" id="hcrBack">← Back to my result</button>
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
  var M = $('hcrMain'), last = null;
  function cls(c, on) { M.classList[on ? 'add' : 'remove'](c); }
  function unboot() { cls('hk-boot', false); }
  function another() { cls('hk-dash', false); cls('hk-again', !!last); $('hcrOutWrap').hidden = true; window.scrollTo({ top: 0, behavior: 'smooth' }); setTimeout(function () { $('hcrUrl').focus(); }, 300); }
  $('hcrBack').onclick = function () { if (last) show(last, true); };
  var TK = 'ehHcrTok';
  function save(t) { try { if (t) localStorage.setItem(TK, t); } catch (e) {} }
  function saved() { try { return localStorage.getItem(TK) || ''; } catch (e) { return ''; } }
  function forget() { try { localStorage.removeItem(TK); } catch (e) {} }
  /* layout check with made-up numbers only (no real data): /hc-ro-rank/#sample-view */
  if (location.hash === '#sample-view') {
    var L = []; for (var i = 1; i <= 200; i++) { var rs = i % 9 === 0 ? 'wrong' : (i % 23 === 0 ? 'skip' : 'right'), k = (i % 4) + 1; L.push({ n: i, sec: i <= 100 ? 'General Knowledge' : 'English', qid: 'x' + i, you: rs === 'skip' ? 0 : (rs === 'wrong' ? (k % 4) + 1 : k), key: [k], res: rs }); }
    var R = function (a, b) { return { rank: a, of: b, top: Math.round(a * 1000 / b) / 10 }; };
    setTimeout(function () { show({ ok: true, name: 'Sample Candidate', shift: 'Sample shift 1', cat: 'EWS', questions: 200, attempted: 192, keyed: 200, cor: 171, wrg: 21, skip: 8, score: 171, max: 200, sections: [{ name: 'General Knowledge', cor: 88, wrg: 9, na: 3, score: 88 }, { name: 'English', cor: 83, wrg: 12, na: 5, score: 83 }], list: L,
      rank: { all: { rank: 10, of: 100 }, shift: { rank: 3, of: 20, pct: 89.5 }, cat: { rank: 2, of: 15 } }, shift_avg: 140.2, shift_top: 180,
      detail: { norm_score: 175.4, norm: { all: R(9, 100), shift: R(3, 20), cat: R(2, 15), shiftcat: R(1, 4) }, raw: { all: R(10, 100), shift: R(3, 20), cat: R(2, 15), shiftcat: R(1, 4) } },
      shifts: [{ shift: 'Sample shift 1', n: 20, avg: 140.2, top: 180, level: 'Moderate' }, { shift: 'Sample shift 2', n: 22, avg: 132.5, top: 172, level: 'Harder' }, { shift: 'Sample shift 3', n: 18, avg: 147.9, top: 186, level: 'Easier' }] }, true); }, 0);
    return;
  }
  (function () {
    var t = saved(); if (!t) return;
    fetch(C.me + (C.me.indexOf('?') < 0 ? '?' : '&') + 't=' + encodeURIComponent(t), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, s: r.status, j: j }; }); })
      .then(function (x) { if (x.ok && x.j.ok) show(x.j, true); else { if (x.s === 404 || x.s === 409) forget(); unboot(); } })
      .catch(unboot);
  })();
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function kv(cls, label, val, sub) { var t = el('div', cls); t.appendChild(el('small', '', label)); t.appendChild(el('b', '', String(val))); if (sub) t.appendChild(el('span', '', sub)); return t; }
  function show(d, back) {
    last = d; unboot(); cls('hk-again', false); cls('hk-dash', true);
    var o = $('hcrOut'); o.innerHTML = ''; o.className = 'hk-card hk-res hk-dbx'; $('hcrOutWrap').hidden = false;
    var fmt = function (n) { return Number(n).toLocaleString('en-IN'); };
    /* header band: own name, shift, category */
    var band = el('div', 'hk-band hk-dband'), bt = el('div', 'hk-bt'), seal = el('span', 'hk-seal');
    seal.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M7 21h10M4 7h16M6 7l-3 7a3 3 0 0 0 6 0L6 7zM18 7l-3 7a3 3 0 0 0 6 0l-3-7z"/></svg>';
    bt.appendChild(seal); bt.appendChild(el('span', 'hk-org', 'AHC RO/ARO 2026 · Your result')); band.appendChild(bt);
    band.appendChild(el('h2', '', d.name ? d.name : 'Your performance'));
    if (!d.name) band.appendChild(el('p', '', 'Check your sheet once more to show your name here.'));
    var ch = el('ul', 'hk-chips');
    if (d.shift) ch.appendChild(el('li', '', d.shift)); if (d.cat) ch.appendChild(el('li', '', d.cat));
    ch.appendChild(el('li', '', 'Attempted ' + d.attempted + ' / ' + d.questions));
    band.appendChild(ch); o.appendChild(band);
    var B = el('div', 'hk-dbody'); o.appendChild(B);
    if (d.token) {
      var sv = el('div', 'hk-saved'), st = el('span');
      st.appendChild(el('b', '', back ? 'Saved result' : 'Saved on this device'));
      st.appendChild(document.createTextNode(back ? ' · updated with the latest key and ranks' : ' · opens here directly next time'));
      sv.appendChild(st); B.appendChild(sv);
    }
    if (!d.keyed) {
      var w = el('div', 'hk-wait'), ic = el('i');
      ic.innerHTML = '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
      var tx = el('div'); tx.appendChild(el('b', '', 'Your sheet has been saved')); tx.appendChild(el('p', '', 'The answer key for this shift is not available yet. Submit the same link again once the key is out to see your score and rank.'));
      w.appendChild(ic); w.appendChild(tx); B.appendChild(w);
    } else {
      var top = el('div', 'hk-top'), ring = el('div', 'hk-ring'), rin = el('div');
      ring.style.setProperty('--p', d.max ? Math.max(0, Math.min(100, d.score / d.max * 100)).toFixed(1) : 0);
      rin.appendChild(el('b', '', String(d.score))); rin.appendChild(el('small', '', 'out of ' + d.max)); ring.appendChild(rin);
      var k = el('div', 'hk-kpi');
      k.appendChild(kv('hk-k ok', 'Correct', d.cor)); k.appendChild(kv('hk-k no', 'Wrong', d.wrg)); k.appendChild(kv('hk-k sk', 'Unattempted', d.skip));
      top.appendChild(ring); top.appendChild(k); B.appendChild(top);
      if (d.detail) {
        var nz = el('div', 'hk-nz'), nl = el('div'), nr = el('span'), dl = Math.round((d.detail.norm_score - d.score) * 100) / 100;
        nl.appendChild(el('small', '', 'Normalized score')); nl.appendChild(el('b', '', String(d.detail.norm_score)));
        nr.appendChild(document.createTextNode('Raw ' + d.score)); nr.appendChild(el('br'));
        nr.appendChild(el('em', '', (dl >= 0 ? '+' : '') + dl + ' after normalization'));
        nz.appendChild(nl); nz.appendChild(nr); B.appendChild(nz);
      }
      if (d.rank) {
        var rk = el('div', 'hk-ranks');
        rk.appendChild(kv('hk-rk', 'Shift percentile', d.rank.shift.pct, 'within your shift'));
        rk.appendChild(kv('hk-rk', 'Shift average', d.shift_avg, 'Highest: ' + d.shift_top));
        B.appendChild(rk);
        if (d.detail) {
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
          B.appendChild(block('Normalized rank details', ['Normalized score', d.detail.norm_score], d.detail.norm));
          B.appendChild(block('Raw rank details', ['Raw score', d.score], d.detail.raw));
          B.appendChild(el('p', 'hk-rnote', 'Normalized with the High Court Z-score method, taking the shift with the highest average as the base. Ranks are among candidates who checked here.'));
        }
      }
      if (d.shifts && d.shifts.length > 1) {
        B.appendChild(el('h3', 'hk-h3', 'Shift-wise difficulty'));
        var sw2 = el('div', 'hk-sw'), mx = Math.max.apply(null, d.shifts.map(function (x) { return x.top || x.avg; })) || 1;
        d.shifts.forEach(function (x) {
          var r = el('div', 'hk-swr' + (x.shift === d.shift ? ' me' : '')), nm = el('b', '', x.shift), bar = el('div', 'bar'), bi = el('i');
          if (x.shift === d.shift) nm.appendChild(el('i', '', 'Your shift'));
          bi.style.width = Math.max(4, x.avg / mx * 100) + '%'; bar.appendChild(bi);
          var hd = el('div', 'hd'); hd.appendChild(nm); hd.appendChild(el('span', 'lv ' + x.level, x.level)); r.appendChild(hd); r.appendChild(bar);
          r.appendChild(el('small', '', 'Average ' + x.avg + ' · Highest ' + x.top + ' · ' + fmt(x.n) + ' candidates'));
          sw2.appendChild(r);
        });
        B.appendChild(sw2);
        B.appendChild(el('p', 'hk-rnote', 'A lower average means a harder paper. Based on candidates who checked here.'));
      }
      if (d.keyed < d.questions) B.appendChild(el('p', 'hk-sub2', 'Answer key available for ' + d.keyed + ' of ' + d.questions + ' questions. Your score is based on these.'));
      if (d.auto) B.appendChild(el('p', 'hk-sub2', 'Some answers are taken from the correct options shown in response sheets. Your score may change once the official key is added.'));
      if (d.sections.length > 1) {
        B.appendChild(el('h3', 'hk-h3', 'Section-wise performance'));
        var sw = el('div', 'hk-secs');
        d.sections.forEach(function (s) {
          var tot = (+s.cor) + (+s.wrg) + (+s.na) || 1, r = el('div', 'hk-sr'), bar = el('div', 'hk-bar'), c = el('i', 'c'), w2 = el('i', 'w'), sp = el('span');
          c.style.width = (s.cor / tot * 100) + '%'; w2.style.width = (s.wrg / tot * 100) + '%'; bar.appendChild(c); bar.appendChild(w2);
          sp.appendChild(document.createTextNode(s.cor + ' correct · ' + s.wrg + ' wrong · ')); sp.appendChild(el('em', '', String(s.score))); sp.appendChild(document.createTextNode(' marks'));
          r.appendChild(el('b', '', s.name)); r.appendChild(bar); r.appendChild(sp); sw.appendChild(r);
        });
        B.appendChild(sw);
      }
    }
    /* detailed view: built only when tapped */
    var lab = { right: 'Correct', wrong: 'Wrong', skip: 'Unattempted', nokey: 'No key', drop: 'Dropped', bonus: 'Bonus' };
    var dv = el('button', 'hk-dv'), dvt = el('span'); dv.type = 'button';
    dvt.appendChild(document.createTextNode('Detailed answer view')); dvt.appendChild(el('small', '', 'Every question: your option, correct option, right or wrong'));
    dv.appendChild(dvt); dv.insertAdjacentHTML('beforeend', '<svg class="hk-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>');
    var pane = el('div'); pane.hidden = true; B.appendChild(dv); B.appendChild(pane);
    dv.onclick = function () {
      if (!pane.firstChild) {
        var cnt = { all: d.list.length, right: 0, wrong: 0, skip: 0 };
        d.list.forEach(function (q) { if (cnt[q.res] !== undefined) cnt[q.res]++; });
        var f = el('div', 'hk-flt'), ql = el('div', 'hk-ql'), cards = [];
        f.style.marginTop = '12px';
        d.list.forEach(function (q) {
          var c = el('div', 'hk-q ' + q.res); c.setAttribute('data-res', q.res);
          c.appendChild(el('span', 'qn', 'Q' + q.n)); c.appendChild(el('span', 'qs', q.sec || ''));
          var pl = el('span', 'pill p-' + q.res, lab[q.res] || q.res); c.appendChild(pl);
          var ops = el('div', 'ops'), y = el('span', 'y'), kk = el('span', 'k');
          y.appendChild(document.createTextNode('Your option')); y.appendChild(el('i', '', q.you ? String(q.you) : '—'));
          kk.appendChild(document.createTextNode('Correct')); kk.appendChild(el('i', '', q.key.length ? q.key.join(', ') : '—'));
          ops.appendChild(y); ops.appendChild(kk); c.appendChild(ops); ql.appendChild(c); cards.push(c);
        });
        [['all', 'All'], ['right', 'Correct'], ['wrong', 'Wrong'], ['skip', 'Unattempted']].forEach(function (x, i) {
          var b = el('button', i ? '' : 'on', x[1] + ' ' + cnt[x[0]]); b.type = 'button';
          b.onclick = function () {
            [].forEach.call(f.children, function (z) { z.className = ''; }); b.className = 'on';
            cards.forEach(function (c) { c.hidden = x[0] !== 'all' && c.getAttribute('data-res') !== x[0]; });
          };
          f.appendChild(b);
        });
        pane.appendChild(f); pane.appendChild(ql);
      }
      pane.hidden = !pane.hidden; dv.classList.toggle('open', !pane.hidden);
    };
    var end = el('div', 'hk-end'), ag = el('button', 'hk-go');
    ag.type = 'button'; ag.appendChild(el('span', '', 'Check another sheet')); ag.insertAdjacentHTML('beforeend', '<svg class="hk-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>');
    ag.onclick = another; end.appendChild(ag); B.appendChild(end);
    window.scrollTo({ top: 0, behavior: back ? 'auto' : 'smooth' });
  }
})();
</script>
<?php get_footer();
