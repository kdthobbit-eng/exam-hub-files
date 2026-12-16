<?php
/* "Live now" counter for admins: who is on the site right now, and what they are doing.
   Every page pings once a minute (only while the tab is visible); exam takers are also counted from the mock table's heartbeat. */
if (!defined('ABSPATH')) exit;

function eh_live_table() { global $wpdb; return $wpdb->prefix . 'eh_live'; }

add_action('init', function () {
    if (get_option('eh_live_db') === '2') return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . eh_live_table() . " (k varchar(40) NOT NULL, t int unsigned NOT NULL DEFAULT 0, kind varchar(12) NOT NULL DEFAULT '', uid bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY  (k), KEY t (t)) " . $wpdb->get_charset_collate() . ';');
    dbDelta('CREATE TABLE ' . $wpdb->prefix . "eh_visit (d int unsigned NOT NULL, k varchar(40) NOT NULL, uid bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY  (d,k)) " . $wpdb->get_charset_collate() . ';');
    dbDelta('CREATE TABLE ' . $wpdb->prefix . "eh_vday (d int unsigned NOT NULL, pv int unsigned NOT NULL DEFAULT 0, PRIMARY KEY  (d)) " . $wpdb->get_charset_collate() . ';');
    update_option('eh_live_db', '2', false);
});

add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/ping', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($q) {
        global $wpdb;
        $k = substr(preg_replace('/[^a-z0-9]/', '', strtolower((string) $q['k'])), 0, 40);
        $kind = in_array($q['p'], ['mock', 'typing', 'site'], true) ? $q['p'] : 'site';
        if (strlen($k) < 8) return ['ok' => 0];
        $now = time();
        $wpdb->query($wpdb->prepare('REPLACE INTO ' . eh_live_table() . ' (k, t, kind, uid) VALUES (%s, %d, %s, %d)', $k, $now, $kind, get_current_user_id()));
        $d = (int) wp_date('Ymd', $now); $u = get_current_user_id();
        $wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->prefix}eh_visit (d, k, uid) VALUES (%d, %s, %d) ON DUPLICATE KEY UPDATE uid = GREATEST(uid, VALUES(uid))", $d, $k, $u));
        if ($u) eh_time_add($u, $now);
        if (!empty($q['f'])) $wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->prefix}eh_vday (d, pv) VALUES (%d, 1) ON DUPLICATE KEY UPDATE pv = pv + 1", $d));
        if (mt_rand(1, 50) === 1) $wpdb->query($wpdb->prepare('DELETE FROM ' . eh_live_table() . ' WHERE t < %d', $now - 3600));
        return ['ok' => 1];
    }]);
    register_rest_route('eh/v1', '/live', ['methods' => 'GET', 'permission_callback' => function () { return current_user_can('manage_options'); }, 'callback' => 'eh_live_now']);
});

/* time a signed-in student spends on the site: each visible-tab ping (once a minute) adds the time since the last one, at most 90 s */
function eh_time_add($uid, $now) {
    $last = (int) get_user_meta($uid, 'eh_time_last', true); if ($last && $now - $last < 30) return;
    $add = $last && $now - $last <= 120 ? min(90, $now - $last) : 30;
    $day = wp_date('Ymd', $now); $d = (string) get_user_meta($uid, 'eh_time_day', true);
    $today = strpos($d, $day . ':') === 0 ? (int) substr($d, 9) : 0;
    update_user_meta($uid, 'eh_time_last', $now);
    update_user_meta($uid, 'eh_time_total', (int) get_user_meta($uid, 'eh_time_total', true) + $add);
    update_user_meta($uid, 'eh_time_day', $day . ':' . ($today + $add));
}
function eh_time_get($uid) {
    $d = (string) get_user_meta($uid, 'eh_time_day', true); $day = wp_date('Ymd');
    return ['total' => (int) get_user_meta($uid, 'eh_time_total', true), 'today' => strpos($d, $day . ':') === 0 ? (int) substr($d, 9) : 0];
}
function eh_time_fmt($s) { $s = (int) $s; if ($s < 60) return $s ? '1 min' : '0 min'; $h = intdiv($s, 3600); $m = intdiv($s % 3600, 60); return $h ? $h . ' h ' . $m . ' min' : $m . ' min'; }

function eh_live_now() {
    global $wpdb; $now = time(); $L = eh_live_table(); $T = eh_stm_table();
    $by = []; foreach ($wpdb->get_results($wpdb->prepare("SELECT kind, COUNT(*) c FROM $L WHERE t > %d GROUP BY kind", $now - 90), ARRAY_A) as $x) $by[$x['kind']] = (int) $x['c'];
    $ex = ['supertet' => 0, 'tgt' => 0, 'pgt' => 0];
    foreach ($wpdb->get_results($wpdb->prepare("SELECT round, COUNT(DISTINCT uid) c FROM $T WHERE started > 0 AND submitted = 0 AND last > %d GROUP BY round", $now - 120), ARRAY_A) as $x) {
        $k = strpos($x['round'], 'tg') === 0 ? 'tgt' : (strpos($x['round'], 'pg') === 0 ? 'pgt' : 'supertet'); $ex[$k] += (int) $x['c'];
    }
    $exam = array_sum($ex);
    $site = array_sum($by);
    /* visitors of a day = browsers that pinged that day + exam takers active that day (from the mock table) who did not ping */
    $vis = function ($d) use ($wpdb, $T) { $d = (string) $d;
        $V = $wpdb->prefix . 'eh_visit';
        $t0 = (new DateTime(substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2) . ' 00:00', wp_timezone()))->getTimestamp(); $t1 = $t0 + 86400;
        $r = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) v, COUNT(DISTINCT IF(uid > 0, uid, NULL)) u FROM $V WHERE d = %d", $d), ARRAY_A);
        $ex = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT m.uid) FROM $T m WHERE m.uid > 0 AND ((m.last >= %d AND m.last < %d) OR (m.started >= %d AND m.started < %d)) AND m.uid NOT IN (SELECT uid FROM $V WHERE d = %d AND uid > 0)", $t0, $t1, $t0, $t1, $d));
        $exu = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT uid) FROM $T WHERE uid > 0 AND ((last >= %d AND last < %d) OR (started >= %d AND started < %d))", $t0, $t1, $t0, $t1));
        return ['v' => (int) ($r['v'] ?? 0) + $ex, 'u' => (int) ($r['u'] ?? 0) + $ex, 'exam' => $exu, 'pv' => (int) $wpdb->get_var($wpdb->prepare("SELECT pv FROM {$wpdb->prefix}eh_vday WHERE d = %d", $d))]; };
    $today = $vis((int) wp_date('Ymd', $now)); $yday = $vis((int) wp_date('Ymd', $now - 86400));
    $ty = $by['typing'] ?? 0; $br = $by['site'] ?? 0;
    return ['total' => $br + $ty + max($exam, $by['mock'] ?? 0), 'exam' => $exam, 'ex' => $ex, 'typing' => $ty, 'browse' => $br, 'today' => $today, 'yday' => $yday, 'at' => wp_date('h:i:s A', $now)];
}

/* the page ping + the admin badge */
add_action('wp_footer', function () {
    $v = get_query_var('eh_view');
    eh_live_ping($v === 'supertet' ? 'mock' : (in_array($v, ['typing', 'live', 'exam'], true) ? 'typing' : 'site'));
    if (current_user_can('manage_options')) eh_live_badge();
}, 99);
function eh_live_ping($kind) { ?>
<script>(function(){try{var k=localStorage.getItem('eh_lk');if(!k){k=(Date.now().toString(36)+Math.random().toString(36).slice(2)).slice(0,24);localStorage.setItem('eh_lk',k)}}catch(e){var k='t'+Math.random().toString(36).slice(2)}
var u=<?php echo wp_json_encode(rest_url('eh/v1/ping')); ?>,p=<?php echo wp_json_encode($kind); ?>;var nn=<?php echo wp_json_encode(is_user_logged_in() ? wp_create_nonce('wp_rest') : ''); ?>,f=1;function go(){if(document.visibilityState!=='visible')return;try{fetch(u,{method:'POST',credentials:'same-origin',headers:Object.assign({'Content-Type':'application/json'},nn?{'X-WP-Nonce':nn}:{}),body:JSON.stringify({k:k,p:p,f:f}),keepalive:true});f=0}catch(e){}}
go();setInterval(go,60000);document.addEventListener('visibilitychange',go)})();</script>
<?php
}

/* admin-only "🟢 N लाइव" button + popup (also printed on the exam page's admin view) */
function eh_live_badge() { ?>
<button id="ehlv" type="button" title="अभी वेबसाइट पर लाइव"><i></i><b>–</b><span>लाइव</span></button>
<div id="ehlvp" hidden><div class="lv-h"><b>🟢 अभी वेबसाइट पर लाइव</b><button type="button" id="ehlvx">✕</button></div><div id="ehlvb">लोड हो रहा है…</div><small id="ehlvt"></small></div>
<style>#ehlv{position:fixed;left:14px;bottom:14px;z-index:99998;display:flex;align-items:center;gap:7px;border:0;border-radius:30px;padding:9px 14px 9px 12px;background:#0f172a;color:#fff;font:700 14px/1 inherit;box-shadow:0 10px 24px -10px rgba(0,0,0,.6);cursor:pointer}
#ehlv i{width:10px;height:10px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 0 rgba(34,197,94,.7);animation:ehlvp 1.6s infinite}#ehlv b{font-size:16px}#ehlv span{font-weight:600;opacity:.8;font-size:13px}
@keyframes ehlvp{70%{box-shadow:0 0 0 9px rgba(34,197,94,0)}100%{box-shadow:0 0 0 0 rgba(34,197,94,0)}}
#ehlvp{position:fixed;left:14px;bottom:66px;z-index:99999;width:min(320px,calc(100vw - 28px));background:#fff;border-radius:18px;box-shadow:0 20px 50px -15px rgba(0,0,0,.45);padding:14px 16px;font-size:14.5px;color:#1f2937}
#ehlvp .lv-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}#ehlvp .lv-h button{border:0;background:#f1f5f9;border-radius:50%;width:30px;height:30px;cursor:pointer}
#ehlvp .lv-r{display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid #eef2f7}#ehlvp .lv-r b{font-size:16px}#ehlvp .lv-s{padding-left:14px;color:#64748b;font-size:13.5px}#ehlvp .lv-big{display:flex;align-items:baseline;gap:8px;margin-bottom:6px}#ehlvp .lv-big b{font-size:34px;color:#16a34a;line-height:1}#ehlvp small{display:block;margin-top:8px;color:#94a3b8}#ehlvp .lv-v{margin-top:10px;background:#eff6ff;border-radius:14px;padding:10px 12px}#ehlvp .lv-vh{font-weight:800;color:#1e3a8a;margin-bottom:8px}#ehlvp .lv-vg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;text-align:center}#ehlvp .lv-vg b{display:block;font-size:20px;color:#1d4ed8}#ehlvp .lv-vg span{font-size:12px;color:#64748b}#ehlvp .lv-v small{margin-top:6px}</style>
<script>(function(){var B=document.getElementById('ehlv'),P=document.getElementById('ehlvp'),u=<?php echo wp_json_encode(rest_url('eh/v1/live')); ?>,n=<?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>;
function r(l,v,s){return '<div class="lv-r'+(s?' lv-s':'')+'"><span>'+l+'</span><b>'+v+'</b></div>'}
function load(){fetch(u,{credentials:'same-origin',headers:{'X-WP-Nonce':n}}).then(function(x){return x.json()}).then(function(d){if(d.total==null)return;B.querySelector('b').textContent=d.total;
document.getElementById('ehlvb').innerHTML='<div class="lv-big"><b>'+d.total+'</b><span>कुल लोग अभी साइट पर</span></div>'+r('📝 पेपर दे रहे (कुल)',d.exam)+r('Super TET',d.ex.supertet,1)+r('TGT',d.ex.tgt,1)+r('PGT',d.ex.pgt,1)+r('⌨️ टाइपिंग कर रहे',d.typing)+r('🌐 बाकी पेज देख रहे',d.browse)+'<div class="lv-v"><div class="lv-vh">📈 आज की कुल विज़िट</div><div class="lv-vg"><div><b>'+d.today.v+'</b><span>विज़िटर</span></div><div><b>'+d.today.pv+'</b><span>पेज व्यू</span></div><div><b>'+d.today.u+'</b><span>लॉगिन यूज़र</span></div></div><small>आज पेपर देने वाले: '+d.today.exam+' · कल: '+d.yday.v+' विज़िटर · '+d.yday.pv+' पेज व्यू</small></div>';
document.getElementById('ehlvt').textContent='अपडेट: '+d.at+' · हर 30 सेकंड में ताज़ा'}).catch(function(){})}
B.onclick=function(){P.hidden=!P.hidden};document.getElementById('ehlvx').onclick=function(){P.hidden=true};load();setInterval(load,30000)})();</script>
<?php
}
