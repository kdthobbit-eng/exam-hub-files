<?php
/* UP Super TET 2026 — candidate response survey page (form, result, admin). */
if (!defined('ABSPATH')) exit;
nocache_headers();
$g = eh_sv_cfg(); $in = is_user_logged_in(); $u = wp_get_current_user();
$isadm = $in && current_user_can('manage_options'); $adm = $isadm && isset($_GET['admin']);
$mine = $in ? eh_sv_mine($u->ID) : null;
$k1 = eh_sv_key_url(1); $k2 = eh_sv_key_url(2);
$tg = eh_opt('tg_group') ?: (eh_opt('tg_channel') ?: 'https://t.me/UpssscAlert');
$logo = get_template_directory_uri() . '/assets/upsssc-alert-logo.svg';
$self = home_url('/survey/');
$cfg = ['rest' => esc_url_raw(rest_url('eh/v1/sv/')), 'nonce' => $in ? wp_create_nonce('wp_rest') : '', 'nq' => $g['nq'], 'mp' => $g['mp'], 'mn' => $g['mn'],
    'shifts' => $g['shifts'], 'keys' => [1 => $k1, 2 => $k2], 'mine' => $mine ? eh_sv_out($mine) : null];
$kbtn = function ($s, $url, $cls = '') use ($g) {
    if ($url) return '<a class="kb ' . $cls . '" href="' . esc_url($url) . '" target="_blank" rel="noopener" download><i><svg viewBox="0 0 24 24"><path d="M12 3v12m0 0-5-5m5 5 5-5M4 19h16"/></svg></i><span><small>UPSSSC ALERT उत्तर-कुंजी</small><b>' . esc_html($g['shifts'][$s]) . ' · PDF डाउनलोड</b></span></a>';
    return '<span class="kb off ' . $cls . '"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></i><span><small>UPSSSC ALERT उत्तर-कुंजी</small><b>' . esc_html($g['shifts'][$s]) . ' · जल्द उपलब्ध</b></span></span>';
};
?><!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f2a4d">
<title>UP SUPER TET 2026 — सर्वे (कैंडिडेट रिस्पॉन्स के आधार पर) | UPSSSC ALERT × XL Study</title>
<meta name="description" content="UP Super TET 2026 (03.12.2026) — अपने सही-गलत भरें, अनुमानित अंक और पाली-वार रैंक देखें। UPSSSC ALERT की उत्तर-कुंजी डाउनलोड करें।">
<link rel="icon" href="<?php echo esc_url($logo); ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&family=Poppins:wght@500;600;700&display=swap">
<style>
:root{--nv:#0f2a4d;--pr:#1d63c7;--pr2:#e8f0fb;--gd:#c9a24a;--bg:#f2f5f9;--ln:#dbe3ec;--tx:#17202b;--mu:#5f6b7a;--gr:#16a34a;--rd:#dc2626}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}html,body{margin:0}
body{font-family:'Noto Sans Devanagari',system-ui,sans-serif;color:var(--tx);background:var(--bg);font-size:15px;line-height:1.55}
.num{font-family:Poppins,'Noto Sans Devanagari',sans-serif;font-variant-numeric:tabular-nums}
a{color:var(--pr)}button,input{font-family:inherit}
.hd{background:#fff;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 18px;box-shadow:0 1px 0 var(--ln),0 4px 14px rgba(15,42,77,.06);position:relative;z-index:5}
.br{display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit;min-width:0}.br img{width:42px;height:42px;border-radius:50%;box-shadow:0 2px 6px rgba(0,0,0,.12)}
.br b{display:block;font-family:Poppins,sans-serif;font-size:15.5px;color:var(--nv);line-height:1.15}.br span{display:block;font-size:12px;color:var(--mu)}
.xl{display:flex;align-items:center;gap:8px;padding:4px 12px 4px 4px;border:1px solid var(--ln);border-radius:30px;background:#fbfcfe;text-decoration:none;color:inherit}
.xl i{width:32px;height:32px;border-radius:50%;display:grid;place-items:center;font:700 12px Poppins,sans-serif;font-style:normal;color:#fff;background:linear-gradient(135deg,#1d63c7,#0f2a4d)}.xl b{font:600 13px Poppins,sans-serif;color:var(--nv)}
@media(max-width:520px){.xl b{display:none}.xl{padding:0;border:0;background:none}}
.hero{position:relative;overflow:hidden;color:#fff;padding:34px 18px 96px;text-align:center;background:radial-gradient(520px 320px at 92% 8%,rgba(255,196,84,.36),transparent 62%),radial-gradient(560px 380px at 8% 110%,rgba(124,92,255,.40),transparent 62%),linear-gradient(125deg,#0a1b3f 0%,#123a86 48%,#1764c8 100%)}
.hero:after{content:"";position:absolute;width:520px;height:520px;right:-180px;top:-220px;border-radius:50%;border:2px solid rgba(255,214,120,.22);box-shadow:0 0 0 46px rgba(255,214,120,.05),0 0 0 110px rgba(255,214,120,.035)}
.tag{display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.22);padding:5px 13px;border-radius:30px;font-size:12.5px;letter-spacing:.3px}
.tag i{width:8px;height:8px;border-radius:50%;background:#3ddc78;box-shadow:0 0 0 0 rgba(61,220,120,.7);animation:pl 1.8s infinite}@keyframes pl{70%{box-shadow:0 0 0 9px rgba(61,220,120,0)}}
.hero h1{font-family:Poppins,'Noto Sans Devanagari',sans-serif;font-size:clamp(24px,5vw,38px);line-height:1.2;margin:14px 0 6px;letter-spacing:.3px}
.hero h1 em{font-style:normal;color:#ffd36e}.hero p{margin:0 auto;max-width:640px;opacity:.88;font-size:15px}
.wrap{max-width:780px;margin:-68px auto 0;padding:0 14px 70px;position:relative;z-index:2}
.card{background:#fff;border-radius:18px;box-shadow:0 10px 34px rgba(15,42,77,.12);border:1px solid #e7edf4;padding:22px;margin-bottom:16px}
.warn{display:flex;gap:12px;align-items:flex-start;background:#fff8e8;border:1px solid #f4dca0;border-radius:14px;padding:12px 14px;color:#7a5510;font-size:14px;margin-bottom:18px}
.warn svg{flex:none;width:22px;height:22px;stroke:#c98a0c;fill:none;stroke-width:2;margin-top:1px}.warn b{color:#5b3d05}
.keys{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:560px){.keys{grid-template-columns:1fr}}
.kb{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;text-decoration:none;color:#fff;background:linear-gradient(135deg,#0f7a4a,#16a34a);box-shadow:0 6px 18px rgba(22,163,74,.25);transition:transform .15s,box-shadow .15s}
.kb:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(22,163,74,.32)}.kb.b2{background:linear-gradient(135deg,#1d4ed8,#2563eb);box-shadow:0 6px 18px rgba(37,99,235,.25)}
.kb i{width:38px;height:38px;flex:none;border-radius:11px;background:rgba(255,255,255,.18);display:grid;place-items:center}.kb i svg{width:20px;height:20px;stroke:#fff;fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.kb small{display:block;font-size:11.5px;opacity:.85}.kb b{display:block;font-size:14.5px}.kb.off{background:#eef2f7;color:var(--mu);box-shadow:none}.kb.off i{background:#dde4ee}.kb.off i svg{stroke:var(--mu)}
.sh{display:flex;align-items:center;gap:10px;margin:0 0 14px}.sh b{font:600 17px Poppins,'Noto Sans Devanagari',sans-serif;color:var(--nv)}.sh i{width:28px;height:28px;border-radius:50%;background:var(--pr2);color:var(--pr);display:grid;place-items:center;font:700 13px Poppins;font-style:normal}
.f{margin-bottom:16px}.f>label{display:block;font-weight:600;font-size:14px;margin-bottom:6px;color:#243447}.f>label em{color:var(--rd);font-style:normal}
.in{width:100%;border:1.5px solid var(--ln);border-radius:12px;padding:12px 14px;font-size:16px;background:#fff;outline:0;transition:border-color .15s,box-shadow .15s}
.in:focus{border-color:var(--pr);box-shadow:0 0 0 4px rgba(29,99,199,.12)}.in select,select.in{appearance:none;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235f6b7a' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center/18px;padding-right:40px}.in[readonly]{background:#f4f7fb;color:#3b4a5c;cursor:not-allowed}
.lk{position:relative}.lk svg{position:absolute;right:14px;top:50%;transform:translateY(-50%);width:18px;height:18px;stroke:var(--mu);fill:none;stroke-width:2}
.hint{font-size:12.5px;color:var(--mu);margin-top:5px}
.shf{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.shf label{display:flex;align-items:center;gap:10px;border:1.5px solid var(--ln);border-radius:12px;padding:12px 14px;cursor:pointer;font-weight:600;transition:all .15s}
.shf input{accent-color:var(--pr);width:18px;height:18px}.shf label:has(input:checked){border-color:var(--pr);background:var(--pr2);color:var(--nv)}
.ck{display:flex;gap:10px;align-items:flex-start;border:1.5px dashed #9cc0ee;background:#f5f9ff;border-radius:12px;padding:12px 14px;cursor:pointer;font-size:14.5px}
.ck input{width:20px;height:20px;accent-color:var(--gr);flex:none;margin-top:2px}.ck:has(input:checked){border-style:solid;border-color:#86d7a3;background:#f0fbf4}
.nums{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}@media(max-width:560px){.nums{grid-template-columns:1fr}}
.nums .in{font:600 20px Poppins,sans-serif;text-align:center}.nums .f>label{text-align:center}
.lv{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#f6f9fd;border:1px solid #e4ecf6;border-radius:14px;padding:12px;text-align:center;margin-bottom:14px}
.lv small{display:block;font-size:12px;color:var(--mu)}.lv b{font:700 21px Poppins,sans-serif;color:var(--nv)}.lv .sc b{color:var(--pr)}
.err{display:none;background:#fdecec;border:1px solid #f5c2c2;color:#a01818;border-radius:12px;padding:10px 14px;font-size:14px;margin-bottom:12px}.err.on{display:block}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;border:0;border-radius:13px;padding:14px;font:600 16.5px 'Noto Sans Devanagari',sans-serif;color:#fff;background:linear-gradient(135deg,#0f2a4d,#1d63c7);box-shadow:0 8px 22px rgba(29,99,199,.28);cursor:pointer}
.btn:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
.lock{opacity:.45;pointer-events:none;filter:grayscale(.3)}
.gw{text-align:center;padding:10px 0 4px}.gw p{margin:0 0 14px;color:var(--mu)}.gw .eh-google{display:flex;flex-direction:column;align-items:center}
.mo{position:fixed;inset:0;background:rgba(10,22,42,.55);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}.mo.on{display:flex}
.mb{background:#fff;border-radius:18px;max-width:440px;width:100%;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.3);animation:up .22s ease-out}@keyframes up{from{transform:translateY(16px);opacity:0}}
.mb .ic{width:52px;height:52px;border-radius:50%;background:#fff4dc;display:grid;place-items:center;margin:0 auto 10px}.mb .ic svg{width:26px;height:26px;stroke:#d08a06;fill:none;stroke-width:2.2}
.mb h3{margin:0 0 8px;text-align:center;font:600 18px Poppins,'Noto Sans Devanagari',sans-serif;color:var(--nv)}.mb p{margin:0 0 14px;text-align:center;color:#3b4a5c;font-size:14.5px}
.mb .kb{margin-bottom:10px}.mb .ok{width:100%;border:1.5px solid var(--ln);background:#fff;border-radius:12px;padding:11px;font-weight:600;font-size:15px;color:var(--nv);cursor:pointer}
.ty{text-align:center}.ty .tk{width:66px;height:66px;border-radius:50%;background:linear-gradient(135deg,#16a34a,#22c55e);display:grid;place-items:center;margin:4px auto 12px;box-shadow:0 8px 22px rgba(22,163,74,.3)}
.ty .tk svg{width:34px;height:34px;stroke:#fff;fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
.ty h2{margin:0 0 4px;font:700 21px Poppins,sans-serif;color:var(--nv)}.ty .sub{color:var(--mu);margin:0 0 16px}
.big{background:linear-gradient(135deg,#0f2a4d,#1d63c7);color:#fff;border-radius:16px;padding:18px;margin-bottom:14px}.big small{opacity:.85}.big b{display:block;font:700 40px Poppins,sans-serif;line-height:1.1;margin:4px 0}.big b span{font-size:18px;opacity:.75}
.mini{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px}.mini div{background:#f6f9fd;border:1px solid #e4ecf6;border-radius:12px;padding:10px 6px}.mini small{display:block;font-size:12px;color:var(--mu)}.mini b{font:700 18px Poppins,sans-serif}
.rk{background:#fff8e8;border:1px solid #f4dca0;border-radius:12px;padding:10px;margin-bottom:16px;color:#6b4a0c;font-size:14.5px}
.tgb{display:inline-flex;align-items:center;gap:10px;background:linear-gradient(135deg,#229ed9,#1c7fc0);color:#fff;text-decoration:none;font-weight:600;padding:13px 22px;border-radius:13px;box-shadow:0 8px 20px rgba(34,158,217,.3)}
.tgb svg{width:22px;height:22px;fill:#fff}.note{font-size:12.5px;color:var(--mu);margin-top:12px}
.ft{text-align:center;font-size:12.5px;color:var(--mu);padding:8px 0 30px}
/* admin */
.aw{max-width:1180px;margin:-68px auto 0;padding:0 14px 60px;position:relative;z-index:2}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.tabs button{border:1.5px solid var(--ln);background:#fff;border-radius:30px;padding:8px 16px;font-weight:600;color:var(--nv);cursor:pointer}.tabs button.on{background:var(--nv);color:#fff;border-color:var(--nv)}
.sg{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:14px}.sg div{background:#fff;border:1px solid #e4ecf6;border-radius:14px;padding:12px;box-shadow:0 3px 10px rgba(15,42,77,.05)}.sg small{display:block;font-size:12px;color:var(--mu)}.sg b{font:700 22px Poppins,sans-serif;color:var(--nv)}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:14px}@media(max-width:760px){.cols{grid-template-columns:1fr}}
.bar{display:flex;align-items:center;gap:8px;font-size:13px;margin:5px 0}.bar span{width:74px;flex:none;color:var(--mu)}.bar i{height:14px;border-radius:7px;background:linear-gradient(90deg,#1d63c7,#5aa0ff);min-width:3px}.bar b{font:600 12.5px Poppins}
table{width:100%;border-collapse:collapse;font-size:13.5px}th,td{padding:8px 9px;border-bottom:1px solid #edf1f6;text-align:left;white-space:nowrap}th{background:#f4f7fb;color:#3b4a5c;font-weight:600;position:sticky;top:0}td.s{font:700 14px Poppins;color:var(--pr)}
.tw{max-height:560px;overflow:auto;border:1px solid #e4ecf6;border-radius:12px}
.csv{display:inline-flex;align-items:center;gap:6px;background:var(--gr);color:#fff;text-decoration:none;font-weight:600;padding:9px 16px;border-radius:30px}
.srch{border:1.5px solid var(--ln);border-radius:30px;padding:8px 14px;font-size:14px;min-width:200px}
</style>
</head>
<body>
<header class="hd"><a class="br" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url($logo); ?>" alt="UPSSSC ALERT" width="42" height="42"><div><b>UPSSSC ALERT</b><span>Super TET 2026 · सर्वे</span></div></a>
<a class="xl" href="<?php echo esc_url(home_url('/')); ?>"><i>XL</i><b>xlstudy.in</b></a></header>

<section class="hero">
  <span class="tag"><i></i><?php echo $adm ? 'एडमिन डैशबोर्ड' : 'परीक्षा तिथि : 03.12.2026'; ?></span>
  <h1>UP SUPER TET 2026 <em>सर्वे</em></h1>
  <p>Candidate Response के आधार पर — अपने सही-गलत भरें और अपनी पाली में अनुमानित अंक व रैंक देखें</p>
</section>

<?php if ($adm): $d = eh_sv_admin_data(); ?>
<main class="aw">
  <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
    <div><b style="font:600 18px Poppins,'Noto Sans Devanagari'">कुल फ़ॉर्म : <span class="num"><?php echo (int) $d['all']['n']; ?></span></b><div class="hint">अंक = सही × <?php echo $g['mp']; ?> − गलत × <?php echo $g['mn']; ?> (कुल <?php echo $g['nq'] * $g['mp']; ?>)</div></div>
    <a class="csv" href="<?php echo esc_url(add_query_arg('eh_sv_csv', 1, $self)); ?>">⬇ पूरी मेरिट (Excel/CSV)</a>
  </div>
  <div class="tabs" id="tb"><button class="on" data-s="0">दोनों पालियाँ</button><?php foreach ($g['shifts'] as $k => $v) echo '<button data-s="' . $k . '">' . esc_html($v) . ' (' . (int) $d['shift'][$k]['n'] . ')</button>'; ?></div>
  <?php foreach (array_merge([0 => $d['all']], $d['shift']) as $k => $s): ?>
  <section class="pn" data-s="<?php echo $k; ?>"<?php echo $k ? ' hidden' : ''; ?>>
    <?php if (empty($s['n'])): ?><div class="card">अभी इस पाली का कोई फ़ॉर्म नहीं आया।</div><?php else: ?>
    <div class="sg"><div><small>फ़ॉर्म</small><b><?php echo $s['n']; ?></b></div><div><small>औसत अंक</small><b><?php echo $s['avg']; ?></b></div><div><small>मीडियन</small><b><?php echo $s['med']; ?></b></div><div><small>सबसे ज़्यादा</small><b><?php echo $s['max']; ?></b></div><div><small>सबसे कम</small><b><?php echo $s['min']; ?></b></div><div><small>औसत प्रयास</small><b><?php echo $s['att']; ?></b></div><div><small>औसत सही</small><b style="color:var(--gr)"><?php echo $s['c']; ?></b></div><div><small>औसत गलत</small><b style="color:var(--rd)"><?php echo $s['w']; ?></b></div></div>
    <div class="cols"><div class="card"><div class="sh"><b>अंक-वितरण</b></div><?php $mx = max($s['dist']); foreach ($s['dist'] as $a => $c) echo '<div class="bar"><span class="num">' . $a . '–' . ($a + 29) . '</span><i style="width:' . round($c * 100 / $mx * .7) . '%"></i><b>' . $c . '</b></div>'; ?></div>
    <div class="card"><div class="sh"><b>कितने लोग इतने अंक से ऊपर</b></div><?php foreach ($s['cut'] as $a => $c) echo '<div class="bar"><span class="num">' . $a . '+</span><i style="width:' . ($s['n'] ? round($c * 70 / $s['n']) : 0) . '%;background:linear-gradient(90deg,#0f7a4a,#22c55e)"></i><b>' . $c . ' (' . round($c * 100 / $s['n'], 1) . '%)</b></div>'; ?></div></div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
  <?php if (!empty($d['dist'])): ?><div class="card"><div class="sh"><b>जनपद-वार</b></div><div class="tw" style="max-height:340px"><table><thead><tr><th>जनपद</th><th>फ़ॉर्म</th><th>औसत अंक</th><th>टॉप</th></tr></thead><tbody><?php foreach ($d['dist'] as $x) echo '<tr><td>' . esc_html($x['d']) . '</td><td class="num">' . $x['n'] . '</td><td class="num">' . $x['avg'] . '</td><td class="s">' . $x['max'] . '</td></tr>'; ?></tbody></table></div></div><?php endif; ?>
  <div class="card"><div class="sh" style="justify-content:space-between;flex-wrap:wrap"><b>मेरिट लिस्ट</b><input class="srch" id="q" placeholder="नाम / ईमेल खोजें"></div>
  <div class="tw"><table><thead><tr><th>रैंक</th><th>पाली रैंक</th><th>नाम</th><th>ईमेल</th><th>जनपद</th><th>पाली</th><th>प्रयास</th><th>सही</th><th>गलत</th><th>अंक</th><th>समय</th></tr></thead><tbody id="mt">
  <?php foreach ($d['rows'] as $r) echo '<tr data-s="' . $r['shift'] . '"><td class="num">' . $r['rank'] . '</td><td class="num">' . $r['srank'] . '</td><td>' . esc_html($r['name']) . '</td><td>' . esc_html($r['email']) . '</td><td>' . esc_html($r['district']) . '</td><td>' . esc_html($g['shifts'][$r['shift']]) . '</td><td class="num">' . $r['att'] . '</td><td class="num" style="color:var(--gr)">' . $r['c'] . '</td><td class="num" style="color:var(--rd)">' . $r['w'] . '</td><td class="s">' . $r['score'] . '</td><td>' . esc_html(wp_date('d M, h:i A', $r['at'])) . '</td></tr>'; ?>
  </tbody></table></div></div>
</main>
<script>
(function(){var cur='0',q=document.getElementById('q');function f(){var t=q.value.toLowerCase();document.querySelectorAll('#mt tr').forEach(function(r){r.hidden=!((cur==='0'||r.dataset.s===cur)&&(!t||r.textContent.toLowerCase().indexOf(t)>-1))})}
document.querySelectorAll('#tb button').forEach(function(b){b.onclick=function(){cur=b.dataset.s;document.querySelectorAll('#tb button').forEach(function(x){x.classList.toggle('on',x===b)});document.querySelectorAll('.pn').forEach(function(p){p.hidden=p.dataset.s!==cur});f()}});q.oninput=f})();
</script>
<?php else: ?>
<main class="wrap">
  <div class="card">
    <div class="sh"><b>📥 UPSSSC ALERT की उत्तर-कुंजी</b></div>
    <div class="keys"><?php echo $kbtn(1, $k1) . $kbtn(2, $k2, 'b2'); ?></div>
  </div>

  <div class="card" id="fc">
  <?php if ($mine): ?>
    <div id="res"></div>
  <?php else: ?>
    <div class="warn"><svg viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3zM12 10v4M12 17h.01"/></svg><div><b>यह फ़ॉर्म केवल एक ही बार भरा जा सकता है।</b> अपना समय लें और पूरी सावधानी से, सही-सही भरें — सबमिट करने के बाद बदलाव नहीं होगा।</div></div>
    <?php if (!$in): ?>
      <div class="gw"><div class="sh" style="justify-content:center"><i>1</i><b>Google से लॉग-इन करें</b></div><p>फ़ॉर्म भरने के लिए Google अकाउंट से जुड़ें — एक अकाउंट से एक ही फ़ॉर्म</p>
      <?php $_REQUEST['redirect_to'] = $self; echo function_exists('eh_google_button') ? eh_google_button() : ''; ?><script src="https://accounts.google.com/gsi/client" async defer></script></div>
    <?php endif; ?>
    <form id="sf" class="<?php echo $in ? '' : 'lock'; ?>" autocomplete="off" novalidate>
      <div class="f"><label>आपका नाम <em>*</em></label><input class="in" name="name" maxlength="80" required value="<?php echo $in ? esc_attr(trim($u->display_name ?: ($u->first_name . ' ' . $u->last_name))) : ''; ?>" placeholder="पूरा नाम"></div>
      <div class="f"><label>आपका जनपद <em>*</em></label><select class="in" name="district" required><option value="">— जनपद चुनें (उत्तर प्रदेश के 75 जनपद) —</option><?php foreach ($g['districts'] as $dn) echo '<option>' . esc_html($dn) . '</option>'; ?></select></div>
      <div class="f"><label>परीक्षा तिथि</label><div class="lk"><input class="in num" value="<?php echo esc_attr($g['date']); ?>" readonly tabindex="-1"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div></div>
      <div class="f"><label>अपनी पाली चुनें <em>*</em></label><div class="shf"><?php foreach ($g['shifts'] as $k => $v) echo '<label><input type="radio" name="shift" value="' . $k . '"> ' . esc_html($v) . '</label>'; ?></div></div>
      <div class="f"><label class="ck"><input type="checkbox" name="matched" value="1"><span><b>हाँ,</b> मैंने <b>UPSSSC ALERT की उत्तर-कुंजी</b> से अपने उत्तर मिला लिए हैं।</span></label></div>
      <div class="nums">
        <div class="f"><label>कुल प्रयास <em>*</em></label><input class="in" name="att" type="number" inputmode="numeric" min="1" max="<?php echo $g['nq']; ?>" placeholder="0"><div class="hint" style="text-align:center">अधिकतम <?php echo $g['nq']; ?></div></div>
        <div class="f"><label>सही उत्तर <em>*</em></label><input class="in" name="c" type="number" inputmode="numeric" min="0" max="<?php echo $g['nq']; ?>" placeholder="0"></div>
        <div class="f"><label>गलत उत्तर <em>*</em></label><input class="in" name="w" type="number" inputmode="numeric" min="0" max="<?php echo $g['nq']; ?>" placeholder="0"></div>
      </div>
      <div class="lv"><div><small>छोड़े गए</small><b id="lv-s">–</b></div><div><small>सही + गलत</small><b id="lv-t">–</b></div><div class="sc"><small>अनुमानित अंक</small><b id="lv-m">–</b></div></div>
      <div class="err" id="er"></div>
      <button class="btn" id="sb" type="submit" <?php echo $in ? '' : 'disabled'; ?>>फ़ॉर्म सबमिट करें</button>
      <div class="hint" style="text-align:center;margin-top:8px">अंक = सही × <?php echo $g['mp']; ?> − गलत × <?php echo $g['mn']; ?> · कुल <?php echo $g['nq']; ?> प्रश्न, <?php echo $g['nq'] * $g['mp']; ?> अंक</div>
    </form>
  <?php endif; ?>
  </div>
  <?php if ($isadm): ?><p style="text-align:center"><a href="<?php echo esc_url(add_query_arg('admin', 1, $self)); ?>">🛠️ एडमिन डैशबोर्ड — पाली-वार रिज़ल्ट व मेरिट</a></p><?php endif; ?>
</main>

<div class="mo" id="mo"><div class="mb"><div class="ic"><svg viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3zM12 10v4M12 17h.01"/></svg></div>
  <h3>पहले उत्तर-कुंजी से मिलान करें</h3><p>कृपया <b>UPSSSC ALERT की उत्तर-कुंजी</b> से अपने उत्तर मिलाने के बाद ही यह फ़ॉर्म भरें, ताकि सर्वे का परिणाम सटीक रहे।</p>
  <div id="mk"></div><button class="ok" type="button" id="mok">ठीक है, मैंने मिला लिया / मिलाता हूँ</button></div></div>

<div class="ft">© UPSSSC ALERT × XL Study · xlstudy.in</div>
<script>
(function(){var C=<?php echo wp_json_encode($cfg); ?>,TG=<?php echo wp_json_encode($tg); ?>;
var $=function(s,r){return (r||document).querySelector(s)};
function res(r){var sh=C.shifts[r.shift]||'';$('#fc').innerHTML='<div class="ty"><div class="tk"><svg viewBox="0 0 24 24"><path d="M5 12.5 10 17 19 7.5"/></svg></div><h2>Thank you for participating in our survey</h2><p class="sub">'+esc(r.name)+(r.district?' · '+esc(r.district):'')+' · '+sh+' · 03.12.2026</p>'
 +'<div class="big"><small>आपके अनुमानित अंक (approx.)</small><b class="num">'+r.score+' <span>/ '+(C.nq*C.mp)+'</span></b></div>'
 +'<div class="mini"><div><small>प्रयास</small><b class="num">'+r.att+'</b></div><div><small>सही</small><b class="num" style="color:var(--gr)">'+r.c+'</b></div><div><small>गलत</small><b class="num" style="color:var(--rd)">'+r.w+'</b></div></div>'
 +'<div class="rk">'+sh+' में अब तक भरे गए <b class="num">'+r.tot+'</b> फ़ॉर्म में आपकी अनुमानित रैंक : <b class="num">'+r.rank+'</b><br><small>दोनों पालियों में : '+r.rall+' / '+r.all+' · जैसे-जैसे फ़ॉर्म आएँगे, रैंक बदल सकती है</small></div>'
 +'<a class="tgb" href="'+TG+'" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21.9 4.6 18.7 19.7c-.2 1-.9 1.3-1.7.8l-4.8-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.9 8.9-8c.4-.3-.1-.5-.6-.2L6.5 13.5 1.8 12c-1-.3-1-1 .2-1.5l18.4-7.1c.9-.3 1.6.2 1.5 1.2z"/></svg>हमारे Telegram ग्रुप से जुड़ें</a>'
 +'<p class="note">अंक आपके भरे गए सही/गलत के आधार पर (सही × '+C.mp+' − गलत × '+C.mn+') निकाले गए हैं — यह केवल अनुमान है।</p></div>'}
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
if(C.mine){res(C.mine);return}
var f=$('#sf');if(!f)return;var A=f.att,Cc=f.c,W=f.w,er=$('#er');
function cap(i){i.addEventListener('input',function(){var v=i.value.replace(/\D/g,'').slice(0,3);if(v!==''&&+v>C.nq)v=String(C.nq);if(i.value!==v)i.value=v;live()})}
[A,Cc,W].forEach(cap);
function n(i){return i.value===''?null:+i.value}
function live(){var a=n(A),c=n(Cc),w=n(W);$('#lv-s').textContent=a===null?'–':Math.max(0,C.nq-a);$('#lv-t').textContent=(c===null&&w===null)?'–':(c||0)+(w||0);
 $('#lv-m').textContent=(c===null&&w===null)?'–':(c||0)*C.mp-(w||0)*C.mn;var bad=a!==null&&(c!==null||w!==null)&&(c||0)+(w||0)>a;$('#lv-t').style.color=bad?'var(--rd)':'';}
function keyBtn(s){var u=C.keys[s],nm=C.shifts[s];return u?'<a class="kb'+(s==2?' b2':'')+'" href="'+u+'" target="_blank" rel="noopener" download><i><svg viewBox="0 0 24 24"><path d="M12 3v12m0 0-5-5m5 5 5-5M4 19h16"/></svg></i><span><small>UPSSSC ALERT उत्तर-कुंजी</small><b>'+nm+' · PDF डाउनलोड</b></span></a>':'<span class="kb off"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></i><span><small>UPSSSC ALERT उत्तर-कुंजी</small><b>'+nm+' · जल्द उपलब्ध</b></span></span>'}
f.querySelectorAll('[name=shift]').forEach(function(r){r.addEventListener('change',function(){$('#mk').innerHTML=keyBtn(r.value);$('#mo').classList.add('on')})});
$('#mok').onclick=function(){$('#mo').classList.remove('on')};$('#mo').onclick=function(e){if(e.target.id==='mo')$('#mo').classList.remove('on')};
function fail(m){er.textContent=m;er.classList.add('on');er.scrollIntoView({behavior:'smooth',block:'center'})}
f.addEventListener('submit',function(e){e.preventDefault();er.classList.remove('on');
 var nm=f.elements['name'].value.trim(),sh=(f.querySelector('[name=shift]:checked')||{}).value,a=n(A),c=n(Cc),w=n(W);
 if(nm.length<2)return fail('कृपया अपना नाम भरें।');var ds=f.district.value;if(!ds)return fail('कृपया अपना जनपद चुनें।');if(!sh)return fail('कृपया अपनी पाली चुनें।');
 if(!f.matched.checked)return fail('कृपया पुष्टि करें कि आपने UPSSSC ALERT की उत्तर-कुंजी से अपने उत्तर मिला लिए हैं।');
 if(a===null||a<1||a>C.nq)return fail('कुल प्रयास 1 से '+C.nq+' के बीच भरें।');if(c===null||w===null)return fail('सही और गलत, दोनों संख्याएँ भरें (न हो तो 0 भरें)।');
 if(c+w!==a)return fail('सही ('+c+') + गलत ('+w+') = '+(c+w)+', जबकि कुल प्रयास '+a+' भरा है — दोनों बराबर होने चाहिए।');
 if(!confirm('फ़ॉर्म केवल एक बार भरा जा सकता है।\n\n'+C.shifts[sh]+' · प्रयास '+a+' · सही '+c+' · गलत '+w+'\n\nक्या ये जानकारी सही है?'))return;
 var b=$('#sb');b.disabled=true;b.textContent='सबमिट हो रहा है…';
 fetch(C.rest+'submit',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':C.nonce},body:JSON.stringify({name:nm,district:ds,shift:+sh,att:a,c:c,w:w,matched:1})})
 .then(function(x){return x.json().then(function(j){return[x.ok,j]})}).then(function(p){if(p[1]&&p[1].ok){res(p[1].r);scrollTo({top:0,behavior:'smooth'})}else{b.disabled=false;b.textContent='फ़ॉर्म सबमिट करें';fail((p[1]&&p[1].msg)||'कुछ गड़बड़ हुई, दोबारा कोशिश करें।')}})
 .catch(function(){b.disabled=false;b.textContent='फ़ॉर्म सबमिट करें';fail('इंटरनेट की दिक्कत — दोबारा कोशिश करें।')})});
})();
</script>
<?php endif; ?>
</body>
</html>
