<?php
/* Telegram Mini App: the Super TET mock Admin Panel inside Telegram, for the bot's owner and admins.
   Who is asking is proved by Telegram's signed initData (checked with the bot token already saved on the site). */
if (!defined('ABSPATH')) exit;

function eh_tgapp_url() { return add_query_arg('eh_tgadmin', '1', home_url('/')); }

/* Validate Telegram WebApp initData; returns the Telegram user (array) if the user is a bot owner/admin. */
function eh_tgapp_user() {
    static $u = false; if ($u !== false) return $u; $u = null;
    $tok = function_exists('eh_tgb_token') ? eh_tgb_token() : ''; if ($tok === '') return null;
    $raw = (string) ($_SERVER['HTTP_X_TG_INIT'] ?? ''); if ($raw === '') return null;
    parse_str($raw, $f); $hash = (string) ($f['hash'] ?? ''); unset($f['hash']); if ($hash === '') return null;
    ksort($f); $lines = []; foreach ($f as $k => $v) $lines[] = $k . '=' . $v;
    $secret = hash_hmac('sha256', $tok, 'WebAppData', true);
    if (!hash_equals(hash_hmac('sha256', implode("\n", $lines), $secret), $hash)) return null;
    if (time() - (int) ($f['auth_date'] ?? 0) > DAY_IN_SECONDS) return null;
    $usr = json_decode((string) ($f['user'] ?? ''), true); if (empty($usr['id'])) return null;
    if (!function_exists('eh_tgb_role') || !eh_tgb_role($usr['id'])) return null;
    return $u = $usr;
}

/* Send a file to a Telegram chat (multipart sendDocument). */
function eh_tgapp_send_doc($chat, $name, $bytes, $caption = '') {
    $tok = eh_tgb_token(); if ($tok === '') return false;
    $b = '----eh' . wp_generate_password(16, false); $body = '';
    foreach (['chat_id' => (string) $chat, 'caption' => $caption, 'parse_mode' => 'HTML'] as $k => $v)
        $body .= "--$b\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
    $body .= "--$b\r\nContent-Disposition: form-data; name=\"document\"; filename=\"$name\"\r\nContent-Type: text/csv\r\n\r\n$bytes\r\n--$b--\r\n";
    $r = wp_remote_post('https://api.telegram.org/bot' . $tok . '/sendDocument', ['timeout' => 30, 'headers' => ['Content-Type' => 'multipart/form-data; boundary=' . $b], 'body' => $body]);
    if (is_wp_error($r)) return false;
    $j = json_decode(wp_remote_retrieve_body($r), true); return !empty($j['ok']);
}

add_action('rest_api_init', function () {
    $ok = function () { return (bool) eh_tgapp_user(); };
    register_rest_route('eh/v1', '/tgapp/live', ['methods' => 'GET', 'permission_callback' => $ok, 'callback' => function () { return function_exists('eh_live_now') ? eh_live_now() : []; }]);
    register_rest_route('eh/v1', '/tgapp/report', ['methods' => 'GET', 'permission_callback' => $ok, 'callback' => function (WP_REST_Request $q) {
        $rid = sanitize_key($q['round'] ?? '');
        if (!eh_stet_on() && eh_stet_is(eh_stm_round($rid))) {   /* Super TET is off: never build its report, open the first ready TGT subject instead */
            $rid = ''; foreach (eh_tp_rounds() as $x) if ($x['series'] === 'tgt' && eh_tp_shown($x) && eh_tp_ready($x)) { $rid = $x['id']; break; }
            if ($rid === '') return new WP_Error('off', 'Super TET मॉक बंद है', ['status' => 404]);
        }
        $d = eh_stm_report_data($rid);
        $d['rounds'] = array_values(array_filter($d['rounds'], function ($x) { return $x['id'][0] === 'm' || ($x['kind'] ?? '') === 'practice' || in_array($x['series'] ?? '', ['tgt', 'pgt'], true); }));
        if (function_exists('eh_tp_ready')) { $rd = []; foreach (eh_tp_rounds_all() as $x) $rd[$x['id']] = eh_tp_ready($x); foreach ($d['rounds'] as &$x) if (isset($rd[$x['id']])) $x['ready'] = $rd[$x['id']]; unset($x); }
        $d['cur'] = eh_stm_round()['id'];
        if (function_exists('eh_stm_mail_counts')) { $d['mail'] = eh_stm_mail_counts(); $d['mail']['on'] = (int) eh_stm_mail_opt()['on']; }
        $d['me'] = eh_tgapp_user()['first_name'] ?? '';
        $rm = get_option('eh_stm_removed', []); $d['removed'] = [];
        foreach ((array) ($rm[$d['round']['id']] ?? []) as $uid => $x) $d['removed'][] = ['uid' => (int) $uid, 'name' => $x['name'], 'email' => $x['email'], 'score' => $x['score'], 'by' => $x['by'], 'at' => $x['at']];
        global $wpdb; $r = eh_stm_round($d['round']['id']); $now = time();
        $td = wp_date('Y-m-d'); $off = (int) round((float) get_option('gmt_offset') * HOUR_IN_SECONDS);
        $since = function ($ts) use ($wpdb, $off) { return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", gmdate('Y-m-d H:i:s', $ts - $off))); };
        $d0 = strtotime($td . ' 00:00:00 UTC') ;
        $d['signups'] = ['total' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"), 'today' => $since($d0), 'week' => $since($d0 - 6 * DAY_IN_SECONDS),
            'mock' => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", gmdate('Y-m-d H:i:s', $r['login_ts'] ?? $r['start_ts'])))];
        $w = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . eh_stm_table() . ' WHERE round = %s AND started > 0 AND submitted = 0 AND last > %d ORDER BY started ASC', $r['id'], $now - 120), ARRAY_A);
        $d['writing'] = array_map(function ($x) use ($r, $now) { return ['name' => $x['name'], 'email' => $x['email'], 'roll' => eh_stm_roll((int) $x['uid']), 'att' => (int) $x['att'], 'answered' => (int) $x['answered'],
            'left' => max(0, eh_stm_eff($r, $x, $now) - $now), 'tabs' => (int) $x['tabs'], 'dev' => $x['dev']]; }, $w);
        return $d;
    }]);
    /* Remove a candidate from the merit list (reversible): their counted attempt is set to not counted and remembered. */
    register_rest_route('eh/v1', '/tgapp/remove', ['methods' => 'POST', 'permission_callback' => $ok, 'callback' => function (WP_REST_Request $q) {
        global $wpdb; $t = eh_stm_table(); $p = $q->get_json_params() ?: [];
        $r = eh_stm_round(sanitize_key($p['round'] ?? '')); $uid = (int) ($p['uid'] ?? 0); if (!$uid) return ['ok' => false];
        $rm = get_option('eh_stm_removed', []); if (!is_array($rm)) $rm = [];
        if (!empty($p['undo'])) {
            $id = (int) ($rm[$r['id']][$uid]['id'] ?? 0);
            if ($id) $wpdb->update($t, ['counted' => 1], ['id' => $id]);
            unset($rm[$r['id']][$uid]);
        } else {
            $row = $wpdb->get_row($wpdb->prepare("SELECT id, name, email, score FROM $t WHERE round = %s AND uid = %d AND counted = 1 AND submitted > 0 ORDER BY att DESC LIMIT 1", $r['id'], $uid), ARRAY_A);
            if (!$row) return ['ok' => false];
            $wpdb->update($t, ['counted' => 0], ['id' => $row['id']]);
            $rm[$r['id']][$uid] = ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'score' => (int) $row['score'], 'by' => eh_tgapp_user()['first_name'] ?? '', 'at' => time()];
        }
        update_option('eh_stm_removed', $rm, false);
        return ['ok' => true];
    }]);
    register_rest_route('eh/v1', '/tgapp/top', ['methods' => 'POST', 'permission_callback' => $ok, 'callback' => function (WP_REST_Request $q) {
        $u = eh_tgapp_user(); $p = $q->get_json_params() ?: [];
        $d = eh_stm_report_data(sanitize_key($p['round'] ?? '')); $s = $d['stats'];
        $md = ['🥇', '🥈', '🥉']; $t = '🏆 <b>' . esc_html($d['round']['name']) . " — टॉप 10</b>\n\n";
        foreach (array_slice($d['rows'], 0, 10) as $i => $x) $t .= ($md[$i] ?? ($x['rank'] . '.')) . ' ' . esc_html($x['name']) . ' — <b>' . $x['score'] . '</b>/360' . "\n";
        $t .= "\n👥 मेरिट में: <b>{$s['merit']}</b> उम्मीदवार · औसत: <b>{$s['avg']}</b>\n📝 मॉक दें / रिज़ल्ट देखें: " . home_url('/super-tet-mock/') . "\n\nUPSSSC ALERT — भरोसे का नाम, चाहे Content हो या Update!";
        $r = eh_tgb_api('sendMessage', ['chat_id' => $u['id'], 'text' => $t, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true]);
        return ['ok' => !empty($r['ok'])];
    }]);
    register_rest_route('eh/v1', '/tgapp/send', ['methods' => 'POST', 'permission_callback' => $ok, 'callback' => function (WP_REST_Request $q) {
        $u = eh_tgapp_user(); $p = $q->get_json_params() ?: [];
        $d = eh_stm_report_data(sanitize_key($p['round'] ?? '')); $mask = !empty($p['masked']); $top = max(0, (int) ($p['top'] ?? 0));
        $rows = $top ? array_slice($d['rows'], 0, $top) : $d['rows'];
        $out = fopen('php://temp', 'r+'); fwrite($out, "\xEF\xBB\xBF");
        $h = ['रैंक', 'परसेंटाइल', 'नाम', 'रोल नं.']; if (!$mask) $h[] = 'ईमेल';
        fputcsv($out, array_merge($h, ['अंक (360)', 'सही', 'गलत', 'समय (मिनट)', 'प्रयास']));
        foreach ($rows as $x) { $l = [$x['rank'], $x['pct'], $x['name'], $x['roll']]; if (!$mask) $l[] = $x['email']; fputcsv($out, array_merge($l, [$x['score'], $x['c'], $x['w'], $x['min'], $x['att']])); }
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        $s = $d['stats']; $nm = 'Merit-' . $d['round']['id'] . ($mask ? '-masked' : '') . '-' . wp_date('d-M-H.i') . '.csv';
        $cap = '🏆 <b>' . esc_html($d['round']['name']) . "</b> — मेरिट लिस्ट\n" . ($mask ? 'Masked (ईमेल छिपे)' : 'Unmasked (ईमेल सहित)') . ($top ? " · टॉप $top" : '') .
            "\nमेरिट में: <b>{$s['merit']}</b> · औसत: {$s['avg']} · टॉप: {$s['max']}/360\n" . wp_date('d M Y, h:i A') . "\n\nUPSSSC ALERT · xlstudy.in";
        return ['ok' => eh_tgapp_send_doc($u['id'], $nm, $csv, $cap)];
    }]);
    /* HC RO/ARO rank checker: scores only, no roll number or name is kept */
    register_rest_route('eh/v1', '/tgapp/hcr', ['methods' => 'GET', 'permission_callback' => $ok, 'callback' => function () {
        if (!function_exists('eh_hcr_table')) return ['none' => 1];
        $c = get_transient('eh_tgapp_hcr'); if (is_array($c)) return $c;
        global $wpdb; $t = eh_hcr_table();
        $rows = $wpdb->get_results("SELECT shift, cat, score, cor, wrg, att, keyed, created, name FROM $t ORDER BY id DESC", ARRAY_A) ?: [];
        $out = []; foreach ($rows as $r) $out[] = [$r['shift'], $r['cat'], (float) $r['score'], (int) $r['cor'], (int) $r['wrg'], (int) $r['att'], (int) $r['keyed'], substr((string) $r['created'], 0, 16), (string) $r['name']];
        $cfg = eh_hcr_cfg();
        $res = ['rows' => $out, 'today' => current_time('Y-m-d'), 'hour' => wp_date('Y-m-d H:i', time() - 3600), 'plus' => $cfg['plus'], 'minus' => $cfg['minus'],
            'official' => count(eh_hcr_key()), 'auto' => count(eh_hcr_autokey()), 'page' => home_url('/' . EH_HCR_SLUG . '/'), 'at' => wp_date('h:i A')];
        set_transient('eh_tgapp_hcr', $out2 = $res, 30); return $out2;
    }]);
    register_rest_route('eh/v1', '/tgapp/survey', ['methods' => 'GET', 'permission_callback' => $ok, 'callback' => function () {
        if (!function_exists('eh_sv_admin_data')) return ['none' => 1];
        $d = eh_sv_admin_data(); $d['shifts'] = eh_sv_cfg()['shifts']; $d['now'] = time();
        global $wpdb; $t = eh_sv_table(); $off = (int) (get_option('gmt_offset') * 3600); $mid = strtotime(wp_date('Y-m-d') . ' 00:00:00') ?: 0;
        $d['today'] = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE created >= %d", $mid));
        $d['hour'] = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE created >= %d", time() - 3600));
        return $d;
    }]);
    register_rest_route('eh/v1', '/tgapp/svsend', ['methods' => 'POST', 'permission_callback' => $ok, 'callback' => function (WP_REST_Request $q) {
        $u = eh_tgapp_user(); $p = $q->get_json_params() ?: []; $mask = !empty($p['masked']);
        $d = eh_sv_admin_data(); $g = eh_sv_cfg();
        $out = fopen('php://temp', 'r+'); fwrite($out, "\xEF\xBB\xBF");
        $h = ['रैंक', 'पाली रैंक', 'नाम']; if (!$mask) $h[] = 'ईमेल';
        fputcsv($out, array_merge($h, ['जनपद', 'पाली', 'प्रयास', 'सही', 'गलत', 'अंक (360)', 'समय']));
        foreach ($d['rows'] as $x) { $l = [$x['rank'], $x['srank'], $x['name']]; if (!$mask) $l[] = $x['email'];
            fputcsv($out, array_merge($l, [$x['district'], $g['shifts'][$x['shift']] ?? '', $x['att'], $x['c'], $x['w'], $x['score'], wp_date('d-m-Y H:i', $x['at'])])); }
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        $cap = '📋 <b>UP Super TET 2026 — सर्वे</b>' . "
" . ($mask ? 'Masked (ईमेल छिपे)' : 'Unmasked (ईमेल सहित)') . "
कुल फ़ॉर्म: <b>" . (int) $d['all']['n'] . '</b>' . (!empty($d['all']['n']) ? ' · औसत ' . $d['all']['avg'] . ' · टॉप ' . $d['all']['max'] . '/360' : '') . "
" . wp_date('d M Y, h:i A') . "

UPSSSC ALERT · xlstudy.in";
        return ['ok' => eh_tgapp_send_doc($u['id'], 'SuperTET-Survey' . ($mask ? '-masked' : '') . '-' . wp_date('d-M-H.i') . '.csv', $csv, $cap)];
    }]);
});

/* The Mini App page itself. */
add_action('template_redirect', function () {
    if (empty($_GET['eh_tgadmin'])) return;
    nocache_headers(); header('Content-Type: text/html; charset=utf-8');
    $rest = esc_url_raw(rest_url('eh/v1/tgapp/')); $site = esc_url(home_url('/super-tet-mock/?admin=1'));
    ?><!doctype html>
<html lang="hi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>Admin Panel — Super TET Mock</title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Mukta:wght@500;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Mukta,system-ui,sans-serif;background:#eef2f8;color:#0f2a4d;-webkit-tap-highlight-color:transparent}
.hd{background:linear-gradient(125deg,#071534,#123a86 60%,#1d74dc);color:#fff;padding:16px 16px 18px;border-bottom:4px solid #f5b53f}
.hd .t{display:flex;align-items:center;gap:10px}.hd .lg{width:42px;height:42px;border-radius:50%;background:#fff;box-shadow:0 0 0 3px #f5b53f;display:flex;align-items:center;justify-content:center;overflow:hidden}
.hd .lg img{width:100%}.hd b{font-size:19px;letter-spacing:.3px}.hd b em{font-style:normal;color:#ffd277}.hd small{display:block;opacity:.85;font-size:13px}
.rs{display:flex;gap:8px;margin-top:12px;overflow-x:auto}.rs button{flex:none;border:1.5px solid rgba(255,255,255,.4);background:rgba(255,255,255,.08);color:#fff;border-radius:12px;padding:6px 12px;font:inherit;font-size:14px;line-height:1.2;text-align:left}
.rs{flex-wrap:wrap}.rs .sr{display:flex;width:100%;gap:6px;background:rgba(255,255,255,.1);border-radius:12px;padding:4px}.rs .sr button{flex:1;text-align:center;border:0;font-weight:800}.rs select{width:100%;border:0;border-radius:12px;padding:10px 12px;font:inherit;font-size:15px;font-weight:700;color:#0f2a4d}
.rs button.on{background:#f5b53f;border-color:#f5b53f;color:#2a1e00}.rs button small{display:block;font-size:11px;opacity:.85}
.st{display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-size:13px;background:rgba(255,255,255,.12);border-radius:20px;padding:3px 10px}.st i{width:8px;height:8px;border-radius:50%;background:#22c55e}
.wrap{padding:12px}.k{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.k div{background:#fff;border-radius:14px;padding:10px 8px;text-align:center;box-shadow:0 2px 8px rgba(15,42,77,.06)}.k b{display:block;font-size:22px;line-height:1.1}.k span{font-size:12px;color:#5a6b8c}
.k .g b{color:#16a34a}.k .o b{color:#c2410c}
.tb{display:flex;gap:6px;margin:14px 0 10px;background:#dfe6f2;border-radius:14px;padding:4px}.tb button{flex:1;border:0;background:none;border-radius:10px;padding:9px 4px;font:inherit;font-size:14px;font-weight:700;color:#3d5577}
.tb button.on{background:#fff;color:#0f2a4d;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.card{background:#fff;border-radius:16px;padding:12px;box-shadow:0 2px 8px rgba(15,42,77,.06);margin-bottom:10px}
input[type=search]{width:100%;border:1.5px solid #d6deea;border-radius:12px;padding:10px 12px;font:inherit;font-size:15px;margin-bottom:8px}
.row{display:flex;align-items:center;gap:10px;padding:9px 2px;border-bottom:1px solid #eef2f8}.row:last-child{border:0}
.rk{flex:none;width:38px;height:38px;border-radius:50%;background:#eaf1fb;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px}
.r1 .rk{background:#f5b53f;color:#2a1e00}.r2 .rk{background:#d9dee7}.r3 .rk{background:#f1c9a5}
.nm{flex:1;min-width:0}.nm b{display:block;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.nm small{display:block;font-size:12px;color:#5a6b8c;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sc{text-align:right}.sc b{display:block;font-size:17px}.sc small{font-size:11.5px;color:#5a6b8c}
.sec{padding:8px 0;border-bottom:1px solid #eef2f8}.sec:last-child{border:0}.sec .l{display:flex;justify-content:space-between;font-size:14px}.bar{height:9px;border-radius:6px;background:#edf1f7;margin-top:5px;overflow:hidden}.bar i{display:block;height:100%;background:linear-gradient(90deg,#16a34a,#4ade80)}
.btn{display:block;width:100%;border:0;border-radius:14px;padding:13px;font:inherit;font-size:16px;font-weight:800;margin-top:8px;background:#0f2a4d;color:#fff}.btn.gd{background:linear-gradient(135deg,#ffe29a,#f5b53f);color:#2a1e00}.btn.ln{background:#fff;color:#0f2a4d;border:1.5px solid #c9d3e3}
.f{display:flex;gap:8px;align-items:center;font-size:14px;margin:6px 0}.f select{flex:1;border:1.5px solid #d6deea;border-radius:10px;padding:8px;font:inherit}
.msg{text-align:center;padding:40px 16px;color:#5a6b8c}.note{font-size:12.5px;color:#5a6b8c;margin-top:8px}
.btn.rm{background:#fdecec;color:#b42318;border:1.5px solid #f5c2c0;margin:10px 0 4px}.mini{flex:none;border:1.5px solid #c9d3e3;background:#fff;border-radius:10px;padding:7px 10px;font:inherit;font-size:13px;font-weight:700;color:#0f2a4d}
.su{background:#fff;border-radius:14px;padding:10px 12px;margin-bottom:10px;box-shadow:0 2px 8px rgba(15,42,77,.06)}.su>b{font-size:14px}.su div{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin-top:6px}.su span{text-align:center;font-size:11.5px;color:#5a6b8c;background:#f3f6fb;border-radius:10px;padding:6px 2px}.su span b{display:block;font-size:18px;color:#0f2a4d}
.mh{background:linear-gradient(135deg,#1a1206,#3b2410 55%,#7a3a0c);color:#fff;border-radius:18px;padding:16px 14px 12px;margin-bottom:10px;box-shadow:0 14px 30px -18px rgba(0,0,0,.8)}
.mh-e{margin:0;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#ffd277}
.mh-n{display:flex;align-items:center;gap:12px;margin:6px 0 12px}.mh-n b{font-size:52px;line-height:1;font-weight:900;color:#fff}.mh-n span{font-size:17px;font-weight:800;line-height:1.25}.mh-n small{display:block;font-size:12.5px;font-weight:600;opacity:.75}
.mh-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.mh-g div{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.14);border-radius:12px;padding:8px 4px;text-align:center}.mh-g b{display:block;font-size:19px}.mh-g span{font-size:11.5px;opacity:.8}
.mh-r{margin-top:10px}.mh-r p{margin:0 0 6px;font-size:12px;opacity:.75}.mh-r span{display:flex;justify-content:space-between;gap:8px;font-size:14px;font-weight:700;padding:6px 0;border-top:1px solid rgba(255,255,255,.12)}.mh-r em{font-style:normal;font-weight:500;font-size:12px;opacity:.7;white-space:nowrap}
.mh-x{margin:10px 0 0;font-size:13.5px;opacity:.85}.mh-f{margin:10px 0 0;font-size:11px;opacity:.6;line-height:1.45}
.sum{background:#fff8e6;border:1px solid #f5d590;border-radius:14px;padding:10px 12px;font-size:15px;line-height:1.5;margin-bottom:10px}
.k em{display:block;font-style:normal;font-size:10.5px;color:#8a97ad;line-height:1.25;margin-top:2px}.k2{grid-template-columns:repeat(3,minmax(0,1fr));margin:10px 0}
.row[data-i]{cursor:pointer}.ar{color:#9aa7bd;font-size:22px;margin-left:2px}.tip{margin:0 0 4px}.rk.live{color:#16a34a;background:#e8f7ed;font-size:18px}.u{font-size:12px;color:#5a6b8c}
.md{position:fixed;inset:0;background:rgba(7,21,52,.55);display:flex;align-items:flex-end;z-index:9}.mb{background:#eef2f8;width:100%;max-height:88vh;overflow:auto;border-radius:20px 20px 0 0;padding:16px 12px 24px;position:relative}
.mx{position:absolute;right:12px;top:12px;width:36px;height:36px;border-radius:50%;border:0;background:#dfe6f2;font-size:16px}.dh{display:flex;gap:12px;align-items:center;padding-right:44px}.dh b{font-size:18px}.dh small{display:block;font-size:12.5px;color:#5a6b8c}
.rk.big{width:52px;height:52px;font-size:18px;background:#f5b53f;color:#2a1e00}.card.flat{box-shadow:none}.sm{font-size:11.5px;color:#5a6b8c}
.tb button{font-size:13px;padding:9px 2px}
.lvw{margin:10px 0 4px}.lvb{width:100%;display:flex;align-items:center;gap:10px;border:0;border-radius:14px;padding:12px 14px;background:linear-gradient(135deg,#052e16,#14532d);color:#fff;font:inherit;font-size:15px;text-align:left;cursor:pointer;box-shadow:0 10px 22px -14px rgba(0,0,0,.7)}
.lvb i{flex:none;width:11px;height:11px;border-radius:50%;background:#4ade80;animation:lvp 1.6s infinite}.lvb span{flex:1}.lvb b{font-size:22px;margin-right:4px}.lvb em{font-style:normal;opacity:.8}
@keyframes lvp{0%{box-shadow:0 0 0 0 rgba(74,222,128,.7)}70%{box-shadow:0 0 0 10px rgba(74,222,128,0)}100%{box-shadow:0 0 0 0 rgba(74,222,128,0)}}
.lvd{background:#fff;border-radius:14px;margin-top:8px;padding:10px;box-shadow:0 8px 20px -14px rgba(0,0,0,.5)}.lvg{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:8px}
.lvc{background:#f8fafc;border-radius:12px;padding:10px 6px;text-align:center;color:#0f172a}.lvc span{display:block;font-size:18px}.lvc b{display:block;font-size:22px;line-height:1.2}.lvc small{display:block;font-size:12px;color:#64748b}
.lvv{background:#eff6ff;border-radius:12px;padding:10px 8px 4px;margin-bottom:6px}.lvvh{font-weight:800;color:#1e3a8a;margin:0 2px 8px;font-size:14.5px}.lvc.bl{background:#fff}.lvc.bl b{color:#1d4ed8}.lvc.hl{background:#dcfce7}.lvc.hl b{color:#15803d}.lvt{margin:2px 0 0;font-size:12px;color:#94a3b8;text-align:center}
</style></head><body>
<div class="hd"><div class="t"><div class="lg"><img src="<?php echo esc_url(EH_URI . '/assets/upsssc-alert-logo.svg'); ?>" alt=""></div><div><b>UPSSSC <em>ALERT</em> · Admin</b><small id="who">Super TET Mock — Admin Panel</small></div></div>
<div class="lvw" id="lvw"><button class="lvb" id="lvb" type="button"><i></i><span><b id="lvn">–</b> लोग अभी वेबसाइट पर लाइव</span><em id="lva">▾</em></button><div class="lvd" id="lvd" hidden></div></div><div class="rs" id="rs"></div><div class="st" id="st" hidden><i></i><span id="stt"></span></div></div>
<div class="wrap" id="app"><div class="msg">लोड हो रहा है…</div></div>
<script>
(function(){var T=window.Telegram&&Telegram.WebApp;if(T){T.ready();T.expand();try{T.setHeaderColor('#071534')}catch(e){}}
var REST=<?php echo wp_json_encode($rest); ?>,SITE=<?php echo wp_json_encode($site); ?>,INIT=T?T.initData:'',D=null,RID='',TAB='merit',Q='',OPEN=-1,MODE='mock',STON=<?php echo eh_stet_on() ? 'true' : 'false'; ?>,SURL=<?php echo wp_json_encode(home_url('/survey/?admin=1')); ?>;
function $(i){return document.getElementById(i)}function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function api(p,body){return fetch(REST+p,{method:body?'POST':'GET',headers:Object.assign({'X-TG-Init':INIT},body?{'Content-Type':'application/json'}:{}),body:body?JSON.stringify(body):undefined}).then(function(r){return r.json().then(function(j){if(!r.ok)throw j;return j})})}
var MO=['जन','फ़र','मार्च','अप्रै','मई','जून','जुला','अग','सित','अक्टू','नवं','दिसं'];function dt(t){var d=new Date(t*1000);return d.getDate()+' '+MO[d.getMonth()]}
function mm(s){s=Math.max(0,s|0);return Math.floor(s/60)+' मि '+(s%60<10?'0':'')+(s%60)+' से'}
function dv(x){return /mob|android|iphone/i.test(x||'')?'📱 मोबाइल':(x?'💻 कंप्यूटर':'—')}
function load(){if(!INIT){$('app').innerHTML='<div class="msg">यह पेज Telegram बॉट के "Admin Panel" बटन से खोलें।</div>';return}
api('report'+(RID?'?round='+RID:'')).then(function(d){D=d;RID=d.round.id;draw()}).catch(function(e){$('app').innerHTML='<div class="msg">'+(e&&e.code==='rest_forbidden'?'आपको इस पैनल की अनुमति नहीं है। बॉट के owner से admin बनवाएँ।':'लोड नहीं हुआ — दोबारा खोलें।')+'</div>'})}
function rowH(x,i){return '<div class="row r'+x.rank+'" data-i="'+i+'"><div class="rk">'+x.rank+'</div><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.email)+' · '+esc(x.roll)+'</small></div><div class="sc"><b>'+x.score+'</b><small>'+x.pct+'%ile · '+x.c+'✓ '+x.w+'✗</small></div><span class="ar">›</span></div>'}
function detail(i){var x=D.rows[i],S=D.sections;if(!x)return;OPEN=i;
var h='<div class="md" id="md"><div class="mb"><button class="mx" id="mx" aria-label="बंद करें">✕</button><div class="dh"><div class="rk big">'+x.rank+'</div><div><b>'+esc(x.name)+'</b><small>'+esc(x.email)+'<br>रोल नं. '+esc(x.roll)+'</small></div></div>'+
'<div class="k k2"><div><b>'+x.score+'</b><span>अंक / 360</span></div><div><b>'+x.pct+'</b><span>परसेंटाइल</span></div><div class="g"><b>'+x.c+'</b><span>सही</span></div><div class="o"><b>'+x.w+'</b><span>गलत</span></div><div><b>'+(120-x.c-x.w)+'</b><span>छोड़े</span></div><div><b>'+x.min+'</b><span>मिनट (परीक्षा समय)</span></div></div>'+(x.wall>x.min+1?'<div class="nt" style="margin:8px 0;padding:9px 12px;border-radius:12px;background:#fff7ed;color:#9a3412;font-size:13.5px">⏸ कुल '+x.wall+' मिनट में जमा किया — बीच में '+(x.wall-x.min)+' मिनट पेपर बंद/रुका रहा (उस दौरान घड़ी रुकी रहती है)</div>':'')+
'<button class="btn rm" id="rmv">🚫 इसे मेरिट / रैंक से हटाओ</button><p class="note">कुल प्रयास: <b>'+x.att+'</b> (मेरिट में पहला) · '+dv(x.dev)+' · टैब/ऐप बदला: <b>'+x.tabs+'</b> बार'+(x.tabs>=5?' ⚠️':'')+'</p><div class="card flat"><b>सेक्शन-वार</b>'+
(x.secs||[]).map(function(p,k){var q=S[k]?S[k].q:0,mx=q*3,sc=p[0]*3-p[1],pc=mx?Math.max(0,sc)*100/mx:0;return '<div class="sec"><div class="l"><span>'+esc(S[k]?S[k].n:'')+'</span><b>'+sc+' / '+mx+'</b></div><div class="bar"><i style="width:'+pc+'%"></i></div><small class="sm">सही '+p[0]+' · गलत '+p[1]+' · छोड़े '+(q-p[0]-p[1])+'</small></div>'}).join('')+'</div></div></div>';
document.body.insertAdjacentHTML('beforeend',h);$('mx').onclick=close;
$('rmv').onclick=function(){var go=function(){$('rmv').disabled=true;api('remove',{round:RID,uid:x.uid}).then(function(j){close();if(j.ok){if(T&&T.showAlert)T.showAlert(x.name+' को मेरिट से हटा दिया। वापस जोड़ना हो तो ⬇ रिपोर्ट टैब में "हटाए गए" देखें।');load()}})};
var msg=x.name+' (रैंक '+x.rank+', '+x.score+' अंक) को मेरिट लिस्ट और रैंक से हटाना है?';if(T&&T.showConfirm)T.showConfirm(msg,function(ok){if(ok)go()});else if(confirm(msg))go()};$('md').onclick=function(e){if(e.target.id==='md')close()};if(T&&T.BackButton){T.BackButton.show();T.BackButton.onClick(close)}}
function close(){OPEN=-1;var m=$('md');if(m)m.remove();if(T&&T.BackButton){T.BackButton.hide();T.BackButton.offClick(close)}}
function draw(){var d=D,s=d.stats,now=d.now,live=now>=d.round.start&&now<d.round.end;var ser=d.round.series||'stet',SN={stet:'Super TET',tgt:'UP TGT',pgt:'UP PGT'};$('who').textContent='नमस्ते '+(d.me||'')+' · '+SN[ser]+' Mock'+(d.round.sub?' · '+d.round.sub:'');
var first=function(sr){var l=d.rounds.filter(function(r){return (r.series||'stet')===sr});if(sr==='stet')return d.cur;var x=l.filter(function(r){return r.ready})[0]||l[0];return x?x.id:''};
var h=srH(ser);
if(ser==='stet')h+=d.rounds.filter(function(r){return (r.series||'stet')==='stet'&&r.kind!=='practice'}).map(function(r,i){var lv=now>=r.start&&now<r.end,past=now>=r.end;return '<button class="'+(r.id===d.round.id?'on':'')+'" data-r="'+r.id+'"><b>मॉक '+(i+1)+'</b> · '+dt(r.start)+'<small>'+(lv?'🟢 लाइव':past?'समाप्त':'आगामी')+'</small></button>'}).join('');
if(ser==='stet'){var fl=d.rounds.filter(function(r){return (r.series||'stet')==='stet'&&r.kind==='practice'});if(fl.length)h+='<select id="rsel"><option value="">📘 Full Length Mock चुनें ('+fl.length+')</option>'+fl.map(function(r){return '<option value="'+r.id+'"'+(r.id===d.round.id?' selected':'')+'>'+esc(String(r.name).replace(/^SUPER TET - /,''))+'</option>'}).join('')+'</select>'}
else h+='<select id="rsel">'+d.rounds.filter(function(r){return r.series===ser}).map(function(r){return '<option value="'+r.id+'"'+(r.id===d.round.id?' selected':'')+'>'+esc(r.sub)+(r.kind==='sec'?' (सेक्शनल)':'')+(r.ready?' — लाइव':' — Coming Soon')+'</option>'}).join('')+'</select>';
$('rs').innerHTML=h;
[].forEach.call($('rs').querySelectorAll('[data-r]'),function(b){b.onclick=function(){RID=b.dataset.r;TAB='merit';load()}});
[].forEach.call($('rs').querySelectorAll('[data-s]'),function(b){b.onclick=function(){if(b.dataset.s==='hcr'){MODE='hcr';loadH();return}if(b.dataset.s==='svy'){MODE='svy';loadS();return}MODE='mock';var x=first(b.dataset.s);if(x){RID=x;TAB='merit';load()}}});
if($('rsel'))$('rsel').onchange=function(){if(!this.value)return;RID=this.value;TAB='merit';load()};
$('st').hidden=false;$('st').style.display='';$('stt').textContent=live?'लाइव — रात '+new Date(d.round.end*1000).toLocaleTimeString('hi-IN',{hour:'numeric',minute:'2-digit'})+' तक खुला':(now<d.round.start?'अभी शुरू नहीं हुआ':'मॉक समाप्त — अंतिम परिणाम');$('st').querySelector('i').style.background=live?'#22c55e':'#94a3b8';
var sum=live?'अभी <b>'+s.live+'</b> लोग पेपर दे रहे हैं, <b>'+s.merit+'</b> ने सबमिट कर दिया है। अब तक का टॉप स्कोर <b>'+s.max+'</b> और औसत <b>'+s.avg+'</b> अंक है।':(s.merit?'कुल <b>'+s.merit+'</b> उम्मीदवार मेरिट में रहे। टॉप स्कोर <b>'+s.max+'</b>, औसत <b>'+s.avg+'</b> अंक।':'अभी कोई सबमिशन नहीं है।');
var g=d.signups,h='<div class="sum">📌 '+sum+'</div>'+(g?'<div class="su"><b>👤 वेबसाइट साइन-अप</b><div><span><b>'+g.total+'</b>कुल</span><span><b>'+g.today+'</b>आज</span><span><b>'+g.week+'</b>7 दिन</span><span><b>'+g.mock+'</b>इस मॉक से</span></div></div>':'')+'<div class="k"><div><b>'+s.users+'</b><span>पेज खोला</span><em>लॉग-इन करके मॉक पेज देखा</em></div><div class="g"><b>'+s.live+'</b><span>अभी दे रहे</span><em>पिछले 2 मिनट में सक्रिय</em></div><div><b>'+s.merit+'</b><span>मेरिट में</span><em>पहला प्रयास सबमिट</em></div>'+
'<div><b>'+s.max+'</b><span>टॉप स्कोर</span><em>360 में से</em></div><div><b>'+s.avg+'</b><span>औसत अंक</span><em>मेरिट वालों का</em></div><div class="o"><b>'+s.attempts+'</b><span>कुल प्रयास</span><em>दोबारा वाले मिलाकर</em></div></div>';
h+='<div class="tb"><button data-t="merit" class="'+(TAB==='merit'?'on':'')+'">🏆 मेरिट</button><button data-t="now" class="'+(TAB==='now'?'on':'')+'">🟢 अभी ('+(d.writing||[]).length+')</button><button data-t="sec" class="'+(TAB==='sec'?'on':'')+'">📊 सेक्शन</button><button data-t="rep" class="'+(TAB==='rep'?'on':'')+'">⬇ रिपोर्ट</button></div>';
if(TAB==='merit'){var rows=[];d.rows.forEach(function(x,i){if(!Q||(x.name+' '+x.email+' '+x.roll).toLowerCase().indexOf(Q)>=0)rows.push([x,i])});
h+='<div class="card"><input type="search" id="q" placeholder="नाम, ईमेल या रोल नं. खोजें" value="'+esc(Q)+'"><p class="note tip">👆 किसी नाम पर टैप करें — पूरी जानकारी और सेक्शन-वार अंक दिखेंगे।</p>'+(rows.length?rows.slice(0,200).map(function(p){return rowH(p[0],p[1])}).join(''):'<div class="msg">अभी कोई नहीं</div>')+'</div>'+(rows.length>200?'<p class="note">पहले 200 दिखाए गए हैं — पूरी सूची रिपोर्ट से मँगाएँ।</p>':'')}
else if(TAB==='now'){var w=d.writing||[];h+='<div class="card">'+(w.length?'<p class="note tip">इस समय पेपर दे रहे उम्मीदवार (पिछले 2 मिनट में सक्रिय)</p>'+w.map(function(x){return '<div class="row"><div class="rk live">●</div><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.email)+' · '+dv(x.dev)+(x.att>1?' · प्रयास '+x.att:'')+'</small></div><div class="sc"><b>'+x.answered+'<span class="u">/120</span></b><small>⏱ '+mm(x.left)+' बचे'+(x.tabs?' · टैब '+x.tabs:'')+'</small></div></div>'}).join(''):'<div class="msg">'+(live?'इस समय कोई पेपर नहीं दे रहा।':'मॉक लाइव नहीं है।')+'</div>')+'</div>'}
else if(TAB==='sec'){h+='<div class="card">'+d.sections.map(function(x){var mx=x.q*3,p=Math.max(0,Math.min(100,x.avg*100/mx));return '<div class="sec"><div class="l"><span>'+esc(x.n)+'</span><b>'+x.avg+' / '+mx+'</b></div><div class="bar"><i style="width:'+p+'%"></i></div></div>'}).join('')+'</div><p class="note">मेरिट में शामिल ('+s.merit+') उम्मीदवारों का औसत · औसत सही '+s.avgc+' · औसत गलत '+s.avgw+' · मीडियन '+s.median+'</p>'}
else{var m=d.mail,rmv=d.removed||[];h+=(rmv.length?'<div class="card"><b>🚫 मेरिट से हटाए गए ('+rmv.length+')</b>'+rmv.map(function(x){return '<div class="row"><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.email)+' · '+x.score+' अंक'+(x.by?' · हटाया: '+esc(x.by):'')+'</small></div><button class="mini" data-undo="'+x.uid+'">↩ वापस जोड़ो</button></div>'}).join('')+'</div>':'')+'<div class="card"><b>🏆 टॉप-10 पोस्ट</b><p class="note">टॉप 10 का तैयार संदेश इसी बॉट चैट में आएगा — वहीं से UPSSSC ALERT चैनल पर फ़ॉरवर्ड कर दें (ईमेल नहीं होंगे)।</p><button class="btn gd" id="top10">🏆 टॉप-10 पोस्ट बनाओ</button><p class="note" id="tn"></p></div>'+
'<div class="card"><b>मेरिट लिस्ट Telegram पर मँगाएँ (CSV — Excel में खुलेगी)</b><div class="f">टॉप<select id="top"><option value="0">सभी</option><option value="10">10</option><option value="50">50</option><option value="100">100</option></select></div>'+
'<button class="btn ln" data-m="1">🔒 Masked भेजो (ईमेल छिपे)</button><button class="btn" data-m="0">📋 Unmasked भेजो (ईमेल सहित)</button><p class="note" id="sn">फ़ाइल इसी बॉट चैट में आएगी।</p></div>'+
'<div class="card"><b>PDF रिपोर्ट (ब्रांडिंग सहित)</b><p class="note">पूरी PDF मेरिट रिपोर्ट वेबसाइट के Admin Panel से बनती है।</p><button class="btn ln" id="web">🌐 वेबसाइट Admin Panel खोलें</button></div>'+
(m?'<div class="card"><b>📧 स्कोरकार्ड मेल</b> — '+(m.on?'चालू':'बंद')+'<p class="note">भेजे '+m.sent+' · बाकी '+m.pending+' · फेल '+m.fail+'</p></div>':'')}
$('app').innerHTML=h;
[].forEach.call(document.querySelectorAll('.tb button'),function(b){b.onclick=function(){TAB=b.dataset.t;draw()}});
[].forEach.call(document.querySelectorAll('.row[data-i]'),function(r){r.onclick=function(){detail(+r.dataset.i)}});
var q=$('q');if(q){q.oninput=function(){Q=q.value.trim().toLowerCase();var p=q.selectionStart;draw();var n=$('q');n.focus();try{n.setSelectionRange(p,p)}catch(e){}}}
var t1=$('top10');if(t1)t1.onclick=function(){t1.disabled=true;$('tn').textContent='बना रहे हैं…';api('top',{round:RID}).then(function(j){$('tn').textContent=j.ok?'✅ पोस्ट बॉट चैट में आ गई — फ़ॉरवर्ड कर दें।':'❌ नहीं बनी, दोबारा कोशिश करें।'}).catch(function(){$('tn').textContent='❌ नहीं बनी।'}).then(function(){t1.disabled=false})};
[].forEach.call(document.querySelectorAll('[data-m]'),function(b){b.onclick=function(){b.disabled=true;$('sn').textContent='भेज रहे हैं…';api('send',{round:RID,masked:b.dataset.m==='1',top:+$('top').value}).then(function(j){$('sn').textContent=j.ok?'✅ भेज दी — बॉट चैट देखें।':'❌ नहीं भेज पाए, दोबारा कोशिश करें।';if(j.ok&&T&&T.HapticFeedback)T.HapticFeedback.notificationOccurred('success')}).catch(function(){$('sn').textContent='❌ नहीं भेज पाए।'}).then(function(){b.disabled=false})}});
[].forEach.call(document.querySelectorAll('[data-undo]'),function(b){b.onclick=function(){b.disabled=true;api('remove',{round:RID,uid:+b.dataset.undo,undo:1}).then(function(){load()})}});
var w2=$('web');if(w2)w2.onclick=function(){if(T)T.openLink(SITE);else location.href=SITE}}
function srH(on){var SN={stet:'Super TET',tgt:'UP TGT',pgt:'UP PGT',svy:'📋 सर्वे',hcr:'⚖️ HC RO',mns:'✍️ Mains'};return '<div class="sr">'+(STON?['mns','stet','tgt','pgt','svy','hcr']:['mns','hcr','tgt','pgt','svy']).map(function(sr){return '<button class="'+(sr===on?'on':'')+'" data-s="'+sr+'">'+SN[sr]+'</button>'}).join('')+'</div>'}
var SV=null,SVS='0',SVT='sum';
function loadS(){api('survey').then(function(d){SV=d;drawS()}).catch(function(){$('app').innerHTML='<div class="msg">सर्वे लोड नहीं हुआ — दोबारा खोलें।</div>'})}
function drawS(){var d=SV;$('who').textContent='Super TET सर्वे — कैंडिडेट रिस्पॉन्स';$('rs').innerHTML=srH('svy');$('st').style.display='none';
[].forEach.call($('rs').querySelectorAll('[data-s]'),function(b){b.onclick=function(){if(b.dataset.s==='hcr'){MODE='hcr';loadH();return}if(b.dataset.s==='svy'){MODE='svy';loadS();return}MODE='mock';TAB='merit';RID=b.dataset.s==='stet'?'':'';if(b.dataset.s==='stet'){load()}else{MODE='mock';api('report').then(function(x){D=x;var l=x.rounds.filter(function(r){return r.series===b.dataset.s}),y=l.filter(function(r){return r.ready})[0]||l[0];if(y){RID=y.id;load()}else{RID=x.round.id;draw()}})}}});
if(d.none){$('app').innerHTML='<div class="msg">सर्वे अभी चालू नहीं है।</div>';return}
var S=SVS==='0'?d.all:(d.shift[SVS]||{n:0}),n=d.all.n||0;
var h='<div class="sum">📋 अब तक <b>'+n+'</b> लोगों ने सर्वे फ़ॉर्म भरा — '+Object.keys(d.shifts).map(function(k){return d.shifts[k]+' <b>'+((d.shift[k]||{}).n||0)+'</b>'}).join(' · ')+'<br><span class="u">आज '+d.today+' · पिछले 1 घंटे में '+d.hour+'</span></div>';
h+='<div class="tb">'+[['0','दोनों पाली']].concat(Object.keys(d.shifts).map(function(k){return [k,d.shifts[k]]})).map(function(p){return '<button data-sv="'+p[0]+'" class="'+(SVS===p[0]?'on':'')+'">'+p[1]+'</button>'}).join('')+'</div>';
if(!S.n){h+='<div class="card"><div class="msg">इस पाली का अभी कोई फ़ॉर्म नहीं आया।</div></div>'}
else{h+='<div class="k"><div><b>'+S.n+'</b><span>फ़ॉर्म</span></div><div><b>'+S.avg+'</b><span>औसत अंक</span><em>360 में से</em></div><div><b>'+S.med+'</b><span>मीडियन</span></div><div class="g"><b>'+S.max+'</b><span>टॉप</span></div><div class="o"><b>'+S.min+'</b><span>न्यूनतम</span></div><div><b>'+S.att+'</b><span>औसत प्रयास</span><em>सही '+S.c+' · गलत '+S.w+'</em></div></div>';
h+='<div class="tb"><button data-st="sum" class="'+(SVT==='sum'?'on':'')+'">📊 अंक</button><button data-st="mer" class="'+(SVT==='mer'?'on':'')+'">🏆 मेरिट</button><button data-st="dis" class="'+(SVT==='dis'?'on':'')+'">📍 जनपद</button><button data-st="rep" class="'+(SVT==='rep'?'on':'')+'">⬇ फ़ाइल</button></div>';
if(SVT==='sum'){var mx=0,ks=Object.keys(S.dist).sort(function(a,b){return b-a});ks.forEach(function(k){mx=Math.max(mx,S.dist[k])});
h+='<div class="card"><b>कितने लोग इतने अंक से ऊपर</b>'+Object.keys(S.cut).sort(function(a,b){return b-a}).map(function(k){var v=S.cut[k];return '<div class="sec"><div class="l"><span>'+k+'+ अंक</span><b>'+v+' ('+Math.round(v*1000/S.n)/10+'%)</b></div><div class="bar"><i style="width:'+(v*100/S.n)+'%"></i></div></div>'}).join('')+'</div>';
h+='<div class="card"><b>अंक-वितरण</b>'+ks.map(function(k){var v=S.dist[k];return '<div class="sec"><div class="l"><span>'+k+'–'+(+k+29)+'</span><b>'+v+'</b></div><div class="bar"><i style="width:'+(v*100/mx)+'%;background:linear-gradient(90deg,#1d4ed8,#60a5fa)"></i></div></div>'}).join('')+'</div>'}
else if(SVT==='mer'){var rows=d.rows.filter(function(x){return (SVS==='0'||String(x.shift)===SVS)&&(!Q||(x.name+' '+x.email+' '+x.district).toLowerCase().indexOf(Q)>=0)});
h+='<div class="card"><input type="search" id="q" placeholder="नाम, ईमेल या जनपद खोजें" value="'+esc(Q)+'">'+(rows.length?rows.slice(0,200).map(function(x){var r=SVS==='0'?x.rank:x.srank;return '<div class="row r'+r+'"><div class="rk">'+r+'</div><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.district||'—')+' · '+esc(d.shifts[x.shift]||'')+' · '+esc(x.email)+'</small></div><div class="sc"><b>'+x.score+'</b><small>'+x.c+'✓ '+x.w+'✗ · '+x.att+' प्रयास</small></div></div>'}).join(''):'<div class="msg">कोई नहीं</div>')+'</div>'+(rows.length>200?'<p class="note">पहले 200 दिखाए गए — पूरी सूची ⬇ फ़ाइल टैब से मँगाएँ।</p>':'')}
else if(SVT==='dis'){var m={};d.rows.forEach(function(x){if(SVS!=='0'&&String(x.shift)!==SVS)return;var k=x.district||'—';m[k]=m[k]||[];m[k].push(x.score)});var L=Object.keys(m).map(function(k){var a=m[k];return [k,a.length,Math.round(a.reduce(function(p,c){return p+c},0)*10/a.length)/10,Math.max.apply(null,a)]}).sort(function(a,b){return b[1]-a[1]});
h+='<div class="card"><b>जनपद-वार ('+L.length+' जनपद)</b>'+L.map(function(x){return '<div class="row"><div class="nm"><b>'+esc(x[0])+'</b><small>औसत '+x[2]+' · टॉप '+x[3]+'</small></div><div class="sc"><b>'+x[1]+'</b><small>फ़ॉर्म</small></div></div>'}).join('')+'</div>'}
else{h+='<div class="card"><b>पूरी सर्वे मेरिट Telegram पर मँगाएँ (CSV — Excel में खुलेगी)</b><button class="btn ln" data-svm="1">🔒 Masked भेजो (ईमेल छिपे)</button><button class="btn" data-svm="0">📋 Unmasked भेजो (ईमेल सहित)</button><p class="note" id="svn">फ़ाइल इसी बॉट चैट में आएगी।</p></div><div class="card"><b>वेबसाइट डैशबोर्ड</b><button class="btn ln" id="svw">🌐 सर्वे Admin Dashboard खोलें</button></div>'}}
$('app').innerHTML=h;
[].forEach.call(document.querySelectorAll('[data-sv]'),function(b){b.onclick=function(){SVS=b.dataset.sv;drawS()}});
[].forEach.call(document.querySelectorAll('[data-st]'),function(b){b.onclick=function(){SVT=b.dataset.st;drawS()}});
var q=$('q');if(q){q.oninput=function(){Q=q.value.trim().toLowerCase();var p=q.selectionStart;drawS();var n=$('q');n.focus();try{n.setSelectionRange(p,p)}catch(e){}}}
[].forEach.call(document.querySelectorAll('[data-svm]'),function(b){b.onclick=function(){b.disabled=true;$('svn').textContent='भेज रहे हैं…';api('svsend',{masked:b.dataset.svm==='1'}).then(function(j){$('svn').textContent=j.ok?'✅ भेज दी — बॉट चैट देखें।':'❌ नहीं भेज पाए।'}).catch(function(){$('svn').textContent='❌ नहीं भेज पाए।'}).then(function(){b.disabled=false})}});
var w=$('svw');if(w)w.onclick=function(){var u=SURL;if(T)T.openLink(u);else location.href=u}}
/* ✍️ AHC Mains: batch payments, batch students, copies, two switches (owner only; keys and fee stay in WP admin) */
var MN=null,MT='sum',MQ='';
$('rs').addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-s="mns"]');if(!b)return;e.stopPropagation();e.preventDefault();MODE='mns';loadM()},true);
function rs(p){return '₹'+Math.round(p/100).toLocaleString('en-IN')}
function tm(t){if(!t)return '—';var d=new Date(t*1000);return d.getDate()+' '+MO[d.getMonth()]+', '+d.toLocaleTimeString('hi-IN',{hour:'numeric',minute:'2-digit'})}
function loadM(q){api('mns').then(function(d){MN=d;var y=window.scrollY;drawM();if(q)window.scrollTo(0,y)}).catch(function(e){if(q)return;$('who').textContent='AHC Mains — बैच';$('rs').innerHTML=srH('mns');$('st').style.display='none';$('app').innerHTML='<div class="msg">'+(e&&e.code==='rest_forbidden'?'Mains का हिस्सा सिर्फ़ बॉट के owner को दिखता है।':'Mains के आँकड़े लोड नहीं हुए — दोबारा खोलें।')+'</div>'})}
function drawM(){var d=MN,p=d.pay,c=d.copies||{},n=function(k){return +(c[k]||0)};
$('who').textContent='AHC Mains — बैच और कॉपियाँ';$('rs').innerHTML=srH('mns');$('st').style.display='none';
var J=d.join||{ppl:0,today:0,week:0,sum:0,recent:[]},ad=d.students.filter(function(x){return !x.amount}).length;
var h='<div class="mh"><p class="mh-e">AHC Mains Batch · ₹'+d.fee+'</p><div class="mh-n"><b>'+J.ppl+'</b><span>लोगों ने बैच लिया<small>₹'+d.fee+' Live पेमेंट करके</small></span></div>'+
'<div class="mh-g"><div><b>'+J.today+'</b><span>आज</span></div><div><b>'+J.week+'</b><span>7 दिन</span></div><div><b>'+rs(J.sum)+'</b><span>कुल कमाई</span></div></div>'+
(J.recent.length?'<div class="mh-r"><p>हाल में जुड़े</p>'+J.recent.map(function(x){return '<span>'+esc(x.name)+'<em>'+tm(x.at)+'</em></span>'}).join('')+'</div>':'<p class="mh-x">अभी किसी ने Live पेमेंट से बैच नहीं लिया।</p>')+
'<p class="mh-f">गिनती: सफल Live पेमेंट वाले लोग · ₹1 जाँच और Test पेमेंट नहीं गिने'+(ad?' · एडमिन ने जोड़े '+ad+' अलग':'')+' · '+(d.ready?(d.mode==='live'?'पेमेंट चालू (Live)':'Test keys'):'पेमेंट बंद')+' · '+d.at+'</p></div>';
h+='<div class="k"><div class="o"><b>'+n('pend')+'</b><span>कॉपी जाँच बाकी</span></div><div><b>'+n('rel')+'</b><span>रिज़ल्ट जारी</span></div><div><b>'+p.open+'</b><span>अधूरे पेमेंट</span><em>पेज खोला, पैसा नहीं</em></div></div>';
h+='<div class="tb"><button data-mt="sum" class="'+(MT==='sum'?'on':'')+'">📥 कॉपियाँ</button><button data-mt="stu" class="'+(MT==='stu'?'on':'')+'">👥 विद्यार्थी ('+d.students.length+')</button><button data-mt="pay" class="'+(MT==='pay'?'on':'')+'">💳 पेमेंट</button><button data-mt="set" class="'+(MT==='set'?'on':'')+'">⚙️ सेटिंग</button></div>';
if(MT==='sum'){h+='<div class="card">'+[['📥','जाँच बाकी',n('pend')],['📝','ड्राफ़्ट तैयार',n('drafted')],['✅','रिज़ल्ट जारी',n('rel')],['🟢','अभी लिख रहे',n('running')],['⌨️','टाइपिंग दी',n('typed')],['👤','टेस्ट देने वाले',n('ppl')],['🗓','आज जमा',n('today')]].map(function(x){return '<div class="row"><div class="rk">'+x[0]+'</div><div class="nm"><b>'+x[1]+'</b></div><div class="sc"><b>'+x[2]+'</b></div></div>'}).join('')+'<p class="note">कॉपियाँ बॉट के "✍️ AHC Mains — कॉपियाँ" बटन से आती हैं। अंक जारी करना WP admin से या बॉट के ✅ बटन से।</p></div>'}
else if(MT==='stu'){var L=d.students.filter(function(x){return !MQ||(x.name+' '+x.email).toLowerCase().indexOf(MQ)>=0});
h+='<div class="card"><input type="search" id="mq" placeholder="नाम या ईमेल खोजें" value="'+esc(MQ)+'">'+(L.length?L.map(function(x,i){return '<div class="row"><div class="rk">'+(i+1)+'</div><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.email)+' · '+esc(x.how)+'</small></div><div class="sc"><b>'+(x.amount?rs(x.amount):'—')+'</b><small>'+tm(x.at)+'</small></div></div>'}).join(''):'<div class="msg">अभी बैच में कोई नहीं।</div>')+'</div>'}
else if(MT==='pay'){h+='<div class="card">'+(d.orders.length?d.orders.map(function(x){return '<div class="row"><div class="rk'+(x.st==='paid'?' live':'')+'">'+(x.st==='paid'?'✓':'…')+'</div><div class="nm"><b>'+esc(x.name)+'</b><small>'+esc(x.email)+' · '+(x.mode==='live'?'Live':'Test')+'</small></div><div class="sc"><b>'+rs(x.amt)+'</b><small>'+(x.st==='paid'?'सफल':'अधूरा')+' · '+tm(x.at)+'</small></div></div>'}).join(''):'<div class="msg">अभी कोई पेमेंट नहीं।</div>')+'<p class="note">"अधूरा" = पेमेंट खोला पर पैसा नहीं कटा। पैसा कटने पर विद्यार्थी अपने आप बैच में जुड़ता है।</p></div>'}
else if(d.owner===false){h+='<div class="card"><b>सेटिंग</b><p class="note">Mains सेक्शन: <b>'+(d.public?'सबको दिखता है':'सिर्फ़ एडमिन को')+'</b> · सिर्फ़ बैच वाले टेस्ट दें: <b>'+(d.gate?'चालू':'बंद')+'</b><br>ये switch सिर्फ़ बॉट का owner बदल सकता है।</p></div>'}
else{h+='<div class="card"><b>Mains सेक्शन सबको दिखे</b><p class="note">बंद: सिर्फ़ एडमिन को दिखता है, होम पेज पर बटन नहीं।</p><button class="btn '+(d.public?'gd':'ln')+'" data-mk="public">'+(d.public?'✅ चालू — बंद करें':'⛔ बंद — चालू करें')+'</button></div>'+
'<div class="card"><b>टेस्ट सिर्फ़ बैच वालों के लिए (₹'+d.fee+')</b><p class="note">चालू होने पर बाकी लोगों को "Pay &amp; Join" बटन दिखेगा।</p><button class="btn '+(d.gate?'gd':'ln')+'" data-mk="gate">'+(d.gate?'✅ चालू — बंद करें':'⛔ बंद — चालू करें')+'</button></div>'+
'<div class="card"><b>फ़ीस और Razorpay keys</b><p class="note">ये सिर्फ़ वेबसाइट के WP admin → UPSSSC Alert → AHC Mains में बदलते हैं।</p><button class="btn ln" id="mweb">🌐 WP admin खोलें</button><button class="btn ln" id="mpg">✍️ Mains पेज खोलें</button></div>'}
$('app').innerHTML=h;
/* the other tabs in the header must still switch away from Mains (20 Dec: Mains now opens first) */
[].forEach.call($('rs').querySelectorAll('[data-s]'),function(b){if(b.dataset.s==='mns')return;b.onclick=function(){var sr=b.dataset.s;if(sr==='hcr'){MODE='hcr';loadH();return}if(sr==='svy'){MODE='svy';loadS();return}MODE='mock';TAB='merit';OPEN=-1;if(sr==='stet'){RID='';load()}else{api('report').then(function(x){D=x;var l=x.rounds.filter(function(r){return r.series===sr}),y=l.filter(function(r){return r.ready})[0]||l[0];RID=y?y.id:x.round.id;load()})}}});
[].forEach.call(document.querySelectorAll('[data-mt]'),function(b){b.onclick=function(){MT=b.dataset.mt;drawM()}});
var mq=$('mq');if(mq){mq.oninput=function(){MQ=mq.value.trim().toLowerCase();var k=mq.selectionStart;drawM();var x=$('mq');x.focus();try{x.setSelectionRange(k,k)}catch(e){}}}
[].forEach.call(document.querySelectorAll('[data-mk]'),function(b){b.onclick=function(){var k=b.dataset.mk,v=!d[k],msg=k==='public'?(v?'Mains सेक्शन सबको दिखाना है? होम पेज पर बटन भी आ जाएगा।':'Mains सेक्शन सबसे छिपाना है? सिर्फ़ एडमिन को दिखेगा।'):(v?'टेस्ट सिर्फ़ बैच (₹'+d.fee+') वालों के लिए करना है?':'हर लॉगिन यूज़र को टेस्ट देने देना है?');
var go=function(){b.disabled=true;api('mnsset',{k:k,v:v?1:0}).then(function(j){if(j.ok){d.public=j.public;d.gate=j.gate}drawM()}).catch(function(){b.disabled=false})};if(T&&T.showConfirm)T.showConfirm(msg,function(ok){if(ok)go()});else if(confirm(msg))go()}});
var mw=$('mweb');if(mw)mw.onclick=function(){if(T)T.openLink(d.admin);else location.href=d.admin};var mp=$('mpg');if(mp)mp.onclick=function(){if(T)T.openLink(d.page);else location.href=d.page}}
var HC=null,HS='0',HT='sum',HQ='',HN=50,HLT=0,HQT=0;
function hrank(d){var all=[],sh={};d.rows.forEach(function(r){if(r[6]>0){all.push(r[2]);(sh[r[0]]=sh[r[0]]||[]).push(r[2])}});var gt=function(a){a.sort(function(x,y){return y-x});var m={};a.forEach(function(v,i){if(!(v in m))m[v]=i});return m};var ga=gt(all),gs={};Object.keys(sh).forEach(function(k){gs[k]=gt(sh[k])});d.rows.forEach(function(r){r[9]=r[6]>0?ga[r[2]]+1:'–';r[10]=r[6]>0?gs[r[0]][r[2]]+1:'–'})}
function loadH(){HLT=Date.now();api('hcr').then(function(d){hrank(d);HC=d;drawH()}).catch(function(){$('app').innerHTML='<div class="msg">HC RO के आँकड़े लोड नहीं हुए — दोबारा खोलें।</div>'})}
function hst(a){a=a.slice().sort(function(x,y){return y-x});var n=a.length,p=function(q){return n?a[Math.max(0,Math.ceil(n*q/100)-1)]:'-'};return {n:n,avg:n?Math.round(a.reduce(function(s,v){return s+v},0)*100/n)/100:'-',top:n?a[0]:'-',low:n?a[n-1]:'-',med:p(50),p10:p(10),p25:p(25),p50:p(50)}}
function drawH(){var d=HC;$('who').textContent='Allahabad HC RO/ARO — रैंक चेकर';$('rs').innerHTML=srH('hcr');$('st').style.display='none';
[].forEach.call($('rs').querySelectorAll('[data-s]'),function(b){b.onclick=function(){if(b.dataset.s==='hcr'){loadH();return}if(b.dataset.s==='svy'){MODE='svy';loadS();return}MODE='mock';TAB='merit';if(b.dataset.s==='stet'){RID='';load()}else{api('report').then(function(x){D=x;var l=x.rounds.filter(function(r){return r.series===b.dataset.s}),y=l.filter(function(r){return r.ready})[0]||l[0];RID=y?y.id:x.round.id;load()})}}});
if(d.none){$('app').innerHTML='<div class="msg">HC RO रैंक चेकर अभी चालू नहीं है।</div>';return}
var R=d.rows,K=R.filter(function(r){return r[6]>0}),SH={},CT={};K.forEach(function(r){(SH[r[0]]=SH[r[0]]||[]).push(r);(CT[r[1]]=CT[r[1]]||[]).push(r)});
var sk=Object.keys(SH).sort(function(a,b){var p=function(x){var m=x.match(/^(\d+)\D+(\d+)?/)||[];return (+m[1]||0)*10+(+((x.match(/Shift (\d)/)||[])[1])||0)};return p(a)-p(b)});
if(HS!=='0'&&!SH[HS])HS='0';var cur=HS==='0'?K:SH[HS],S=hst(cur.map(function(r){return r[2]}));
var td=R.filter(function(r){return r[7].indexOf(d.today)===0}).length,hr=R.filter(function(r){return r[7]>=d.hour}).length;
var h='<div class="sum">⚖️ अब तक <b>'+R.length+'</b> लोगों ने अपनी शीट चेक की'+(K.length<R.length?' (अंक वाली '+K.length+')':'')+'<br><span class="u">आज '+td+' · पिछले 1 घंटे में '+hr+' · अंकन +'+d.plus+' / −'+d.minus+'</span></div>';
h+='<div class="tb" style="flex-wrap:wrap">'+[['0','सभी']].concat(sk.map(function(k){return [k,k.replace(' · Shift ',' S')]})).map(function(p){return '<button style="flex:1 0 30%" data-hs="'+esc(p[0])+'" class="'+(HS===p[0]?'on':'')+'">'+esc(p[1])+'</button>'}).join('')+'</div>';
if(!S.n){h+='<div class="card"><div class="msg">अभी कोई शीट नहीं।</div></div>';$('app').innerHTML=h;bindH();return}
var avc=hst(cur.map(function(r){return r[3]})).avg,avw=hst(cur.map(function(r){return r[4]})).avg;
h+='<div class="k"><div><b>'+S.n+'</b><span>शीट</span></div><div><b>'+S.avg+'</b><span>औसत अंक</span><em>200 में से</em></div><div><b>'+S.med+'</b><span>मीडियन</span></div><div class="g"><b>'+S.top+'</b><span>सबसे ज़्यादा</span></div><div class="o"><b>'+S.low+'</b><span>सबसे कम</span></div><div><b>'+S.p10+'</b><span>टॉप 10% कट-ऑफ़</span><em>टॉप 25%: '+S.p25+'</em></div></div>';
h+='<p class="note" style="margin:6px 2px 0">औसत सही '+avc+' · औसत गलत '+avw+'</p>';
h+='<div class="tb"><button data-ht="sum" class="'+(HT==='sum'?'on':'')+'">📊 अंक</button><button data-ht="sh" class="'+(HT==='sh'?'on':'')+'">🕘 शिफ़्ट</button><button data-ht="cat" class="'+(HT==='cat'?'on':'')+'">👥 कैटेगरी</button><button data-ht="new" class="'+(HT==='new'?'on':'')+'">👤 नाम</button></div>';
if(HT==='sum'){var cut=[170,160,150,140,130,120,100],dist={},mx=0;cur.forEach(function(r){var b=Math.min(200,Math.floor(Math.max(0,r[2])/10)*10);dist[b]=(dist[b]||0)+1});Object.keys(dist).forEach(function(k){mx=Math.max(mx,dist[k])});
h+='<div class="card"><b>कितने लोग इतने अंक से ऊपर</b>'+cut.map(function(c){var v=cur.filter(function(r){return r[2]>=c}).length;return '<div class="sec"><div class="l"><span>'+c+'+ अंक</span><b>'+v+' ('+Math.round(v*1000/S.n)/10+'%)</b></div><div class="bar"><i style="width:'+(v*100/S.n)+'%"></i></div></div>'}).join('')+'</div>';
h+='<div class="card"><b>अंक-वितरण</b>'+Object.keys(dist).sort(function(a,b){return b-a}).map(function(k){var v=dist[k];return '<div class="sec"><div class="l"><span>'+(+k>=200?'200':k+'–'+(+k+9))+'</span><b>'+v+'</b></div><div class="bar"><i style="width:'+(v*100/mx)+'%;background:linear-gradient(90deg,#1d4ed8,#60a5fa)"></i></div></div>'}).join('')+'</div>'}
else if(HT==='sh'){h+='<div class="card"><b>शिफ़्ट-वार</b>'+sk.map(function(k){var x=hst(SH[k].map(function(r){return r[2]}));return '<div class="su"><b>'+esc(k)+'</b><div><span><b>'+x.n+'</b>शीट</span><span><b>'+x.avg+'</b>औसत</span><span><b>'+x.top+'</b>टॉप</span><span><b>'+x.p10+'</b>टॉप 10%</span></div><div><span><b>'+x.med+'</b>मीडियन</span><span><b>'+x.low+'</b>न्यूनतम</span><span><b>'+x.p25+'</b>टॉप 25%</span><span><b>'+x.p50+'</b>टॉप 50%</span></div></div>'}).join('')+'<p class="note">कट-ऑफ़: इतने या ज़्यादा अंक वाले ऊपर के 10% / 25% / 50% में हैं — सिर्फ़ इस साइट पर चेक हुई शीट से।</p></div>'}
else if(HT==='cat'){var CO=['UR','OBC','EWS','SC','ST'],cb=function(rs,t){var cc={};rs.forEach(function(r){(cc[r[1]]=cc[r[1]]||[]).push(r[2])});return '<div class="card"><b>'+t+'</b>'+CO.filter(function(c){return cc[c]}).map(function(c){var x=hst(cc[c]);return '<div class="su"><b>'+c+'</b><div><span><b>'+x.n+'</b>शीट</span><span><b>'+x.avg+'</b>औसत</span><span><b>'+x.top+'</b>सबसे ज़्यादा</span><span><b>'+x.low+'</b>सबसे कम</span></div></div>'}).join('')+'</div>'};
h+=cb(cur,'कैटेगरी-वार'+(HS==='0'?' · सभी शिफ़्ट':' · '+esc(HS)));if(HS==='0')sk.forEach(function(k){h+=cb(SH[k],'🕘 '+esc(k))})}
else{var nm=R.filter(function(r){return r[8]}).length,rs=(HS==='0'?R:R.filter(function(r){return r[0]===HS})).filter(function(r){return !HQ||(r[8]+' '+r[0]+' '+r[1]).toLowerCase().indexOf(HQ)>=0});
h+='<div class="card"><p class="note tip">नई सबसे ऊपर · नाम वाली शीट '+nm+' / '+R.length+' (14 Dec से पहले की शीट में नाम नहीं)</p><input type="search" id="hq" placeholder="नाम, शिफ़्ट या कैटेगरी खोजें" value="'+esc(HQ)+'">'+(rs.length?rs.slice(0,HN).map(function(r){var rk=HS==='0'?r[9]:r[10];return '<div class="row"><div class="rk">'+rk+'</div><div class="nm"><b>'+esc(r[8]||'(नाम नहीं)')+'</b><small>'+esc(r[0])+' · '+esc(r[1])+' · '+r[3]+'✓ '+r[4]+'✗ · '+esc(r[7].slice(5))+'</small></div><div class="sc"><b>'+(r[6]>0?r[2]:'–')+'</b><small>अंक</small></div></div>'}).join(''):'<div class="msg">कोई नहीं</div>')+'</div>'+(rs.length>HN?'<button class="btn ln" id="hmore">और दिखाएँ ('+(rs.length-HN)+' बाकी)</button>':'')}
h+='<div class="card"><b>Answer key</b><p class="note">Official key: '+d.official+' प्रश्न · शीट से बनी key: '+d.auto+' प्रश्न</p><button class="btn ln" id="hcw">🌐 रैंक चेकर पेज खोलें</button></div>';
$('app').innerHTML=h;bindH()}
function bindH(){var hm=$('hmore');if(hm)hm.onclick=function(){var y=window.scrollY;HN+=100;drawH();window.scrollTo(0,y)};var hq=$('hq');if(hq){hq.oninput=function(){clearTimeout(HQT);HQT=setTimeout(function(){HQ=hq.value.trim().toLowerCase();HN=50;var p=hq.selectionStart;drawH();var n=$('hq');n.focus();try{n.setSelectionRange(p,p)}catch(e){}},300)}}[].forEach.call(document.querySelectorAll('[data-hs]'),function(b){b.onclick=function(){HS=b.dataset.hs;HN=50;drawH()}});
[].forEach.call(document.querySelectorAll('[data-ht]'),function(b){b.onclick=function(){HT=b.dataset.ht;drawH()}});
var w=$('hcw');if(w)w.onclick=function(){if(T)T.openLink(HC.page);else location.href=HC.page}}
function liv(){api('live').then(function(d){if(d.total==null)return;$('lvn').textContent=d.total;
var c=function(ic,l,v,cl){return '<div class="lvc'+(cl?' '+cl:'')+'"><span>'+ic+'</span><b>'+v+'</b><small>'+l+'</small></div>'};
$('lvd').innerHTML='<div class="lvg">'+c('📝','पेपर दे रहे',d.exam,'hl')+c('⌨️','टाइपिंग',d.typing)+c('🌐','बाकी पेज',d.browse)+'</div><div class="lvg">'+c('📘','Super TET',d.ex.supertet)+c('🎓','TGT',d.ex.tgt)+c('🏫','PGT',d.ex.pgt)+'</div><div class="lvv"><div class="lvvh">📈 आज की कुल विज़िट</div><div class="lvg">'+c('👥','विज़िटर',d.today.v,'bl')+c('📄','पेज व्यू',d.today.pv,'bl')+c('🔐','लॉगिन यूज़र',d.today.u,'bl')+'</div><p class="lvt">आज पेपर देने वाले: '+d.today.exam+' · कल: '+d.yday.v+' विज़िटर · '+d.yday.pv+' पेज व्यू</p></div><p class="lvt">अपडेट '+d.at+' · हर 20 सेकंड में ताज़ा</p>'}).catch(function(){})}
$('lvb').onclick=function(){var h=$('lvd').hidden;$('lvd').hidden=!h;$('lva').textContent=h?'▴':'▾'};liv();setInterval(function(){if(!document.hidden)liv()},20000);
api('mns').then(function(d){MN=d;MODE='mns';drawM()}).catch(function(){if(STON)load();else{MODE='hcr';loadH()}});setInterval(function(){if(document.hidden||(document.activeElement&&document.activeElement.id==='q'))return;if(MODE==='mns'){if(MT!=='set')loadM(1);return}if(MODE==='hcr'){if(HT!=='new'&&Date.now()-HLT>55000){var y=window.scrollY;HLT=Date.now();api('hcr').then(function(d){hrank(d);HC=d;drawH();window.scrollTo(0,y)}).catch(function(){})}return}if(MODE==='svy'){if(SVT!=='rep')loadS();return}if(TAB!=='rep'&&OPEN<0)load()},20000);
})();
</script></body></html><?php
    exit;
});
