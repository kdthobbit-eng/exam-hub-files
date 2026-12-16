<?php
/* Admin Panel views (16 Dec): overview, typing stats, mock tests, rank checker, AHC Mains student-wise.
   Read-only queries; nothing here changes data. Rendered by templates/xl-admin-views.php. */
if (!defined('ABSPATH')) exit;

function eh_xlv_has($t) { global $wpdb; return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) === $t; }
function eh_xlv_day($ago = 0) { return wp_date('Y-m-d', time() - 86400 * $ago); }
/* speed (16 Dec): the panel's numbers are kept for a minute, so moving between tabs and saving a setting no longer re-counts
   every typing result each time. ?fresh=1 counts again at once. */
function eh_xlv_cache($k, $fn, $ttl = 60) {
    $key = 'eh_xlv_' . $k; $fresh = !empty($_GET['fresh']);
    if (!$fresh) { $v = get_transient($key); if (is_array($v)) return $v; }
    $v = $fn(); if (is_array($v)) set_transient($key, $v, $ttl);
    return $v;
}

function eh_xlv_visits() { return eh_xlv_cache('vis', 'eh_xlv_visits_q'); }
function eh_xlv_visits_q() {
    global $wpdb; if (!function_exists('eh_vis_table') || !eh_xlv_has(eh_vis_table())) return ['today' => 0, 'week' => 0];
    $t = eh_vis_table();
    return ['today' => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE day = %s", eh_xlv_day())),
        'week' => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT vid) FROM $t WHERE day >= %s", eh_xlv_day(6)))];
}

function eh_xlv_typing() { return eh_xlv_cache('typ', 'eh_xlv_typing_q'); }
function eh_xlv_typing_q() {
    global $wpdb; $t = eh_table(); if (!eh_xlv_has($t)) return [];
    $d0 = eh_xlv_day(); $d7 = eh_xlv_day(6); $d14 = eh_xlv_day(13);
    /* only the last 7 days are read (index on created); the all-time total is a plain count, not a scan of every saved test */
    $k = $wpdb->get_row($wpdb->prepare("SELECT SUM(CASE WHEN created >= %s THEN 1 ELSE 0 END) today, COUNT(*) week,
        COUNT(DISTINCT CASE WHEN user_id > 0 THEN user_id END) users, AVG(net) net, AVG(pass) pass FROM $t WHERE created >= %s", $d0, $d7), ARRAY_A) ?: [];
    $k['n'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t");
    $days = $wpdb->get_results($wpdb->prepare("SELECT DATE(created) d, COUNT(*) n FROM $t WHERE created >= %s GROUP BY DATE(created) ORDER BY d", $d14), ARRAY_A) ?: [];
    $exams = $wpdb->get_results($wpdb->prepare("SELECT exam, COUNT(*) n, AVG(net) net, AVG(pass) pass FROM $t WHERE created >= %s GROUP BY exam ORDER BY n DESC LIMIT 12", $d7), ARRAY_A) ?: [];
    $top = $wpdb->get_results($wpdb->prepare("SELECT user_id, name, exam, MAX(net) net FROM $t WHERE created >= %s AND user_id > 0 GROUP BY user_id, name, exam ORDER BY net DESC LIMIT 10", $d0), ARRAY_A) ?: [];
    $recent = $wpdb->get_results("SELECT id, user_id, name, exam, net, gross, acc, pass, created FROM $t ORDER BY id DESC LIMIT 40", ARRAY_A) ?: [];
    return compact('k', 'days', 'exams', 'top', 'recent');
}

function eh_xlv_mocks() { return eh_xlv_cache('mk', 'eh_xlv_mocks_q'); }
function eh_xlv_mocks_q() {
    global $wpdb; if (!function_exists('eh_stm_table') || !eh_xlv_has(eh_stm_table())) return [];
    $t = eh_stm_table(); $now = time();
    $agg = []; foreach ($wpdb->get_results("SELECT round, COUNT(DISTINCT uid) seen, SUM(CASE WHEN started > 0 THEN 1 ELSE 0 END) started,
        SUM(CASE WHEN submitted > 0 AND counted = 1 THEN 1 ELSE 0 END) done, SUM(CASE WHEN started > 0 AND submitted = 0 AND last > $now - 120 THEN 1 ELSE 0 END) live,
        MAX(CASE WHEN submitted > 0 THEN score END) top, AVG(CASE WHEN submitted > 0 AND counted = 1 THEN score END) avg FROM $t GROUP BY round", ARRAY_A) ?: [] as $r) $agg[$r['round']] = $r;
    $out = [];
    foreach (function_exists('eh_stm_rounds') ? eh_stm_rounds() : [] as $r) {
        $a = $agg[$r['id']] ?? [];
        $st = $now < ($r['start_ts'] ?? 0) ? 'आने वाला' : ($now < ($r['end_ts'] ?? 0) ? 'चालू' : 'खत्म');
        $out[] = ['id' => $r['id'], 'name' => $r['name'], 'kind' => $r['kind'] ?? 'live', 'state' => $st, 'start' => (int) ($r['start_ts'] ?? 0), 'end' => (int) ($r['end_ts'] ?? 0),
            'hidden' => ($r['series'] ?? 'stet') === 'stet' && function_exists('eh_stet_on') && !eh_stet_on(), 'series' => $r['series'] ?? 'stet', 'seen' => (int) ($a['seen'] ?? 0), 'started' => (int) ($a['started'] ?? 0), 'done' => (int) ($a['done'] ?? 0),
            'live' => (int) ($a['live'] ?? 0), 'top' => (int) ($a['top'] ?? 0), 'avg' => round((float) ($a['avg'] ?? 0), 1)];
    }
    usort($out, function ($a, $b) { return ($b['live'] <=> $a['live']) ?: ($b['seen'] <=> $a['seen']) ?: ($b['start'] <=> $a['start']); });
    return $out;
}
function eh_xlv_mock_top($rid, $n = 15) {
    global $wpdb; $t = eh_stm_table();
    return $wpdb->get_results($wpdb->prepare("SELECT uid, name, score, correct, wrong, used, submitted FROM $t WHERE round = %s AND submitted > 0 AND counted = 1 ORDER BY score DESC, used ASC LIMIT %d", $rid, $n), ARRAY_A) ?: [];
}

function eh_xlv_rank() { return eh_xlv_cache('rk', 'eh_xlv_rank_q', 120); }
function eh_xlv_rank_q() {
    global $wpdb; if (!function_exists('eh_hcr_table') || !eh_xlv_has(eh_hcr_table())) return [];
    $t = eh_hcr_table(); $s = eh_hcr_stats();
    $since = wp_date('Y-m-d H:i:s', time() - 86400);
    $s['day'] = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE created >= %s", $since));
    $s['cats'] = $wpdb->get_results("SELECT cat k, COUNT(*) n, ROUND(AVG(score), 2) avg FROM $t WHERE keyed > 0 GROUP BY cat ORDER BY n DESC", ARRAY_A) ?: [];
    $s['posts'] = $wpdb->get_results("SELECT post k, COUNT(*) n FROM $t GROUP BY post ORDER BY n DESC", ARRAY_A) ?: [];
    $s['top'] = $wpdb->get_results("SELECT name, shift, cat, score FROM $t WHERE keyed > 0 ORDER BY score DESC LIMIT 10", ARRAY_A) ?: [];
    $s['recent'] = $wpdb->get_results("SELECT name, shift, cat, post, score, created FROM $t ORDER BY id DESC LIMIT 25", ARRAY_A) ?: [];
    return $s;
}

/* AHC Mains: one line per student, with their copies */
function eh_xlv_mns_students() {
    global $wpdb; if (!function_exists('eh_mns_table') || !eh_xlv_has(eh_mns_table())) return [];
    $t = eh_mns_table();
    $rows = $wpdb->get_results("SELECT uid, COUNT(*) n, SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) pend, SUM(CASE WHEN status = 'released' THEN 1 ELSE 0 END) rel,
        SUM(CASE WHEN status = 'writing' THEN 1 ELSE 0 END) wr, MAX(CASE WHEN status = 'released' THEN total END) best, MAX(started) ls, MAX(submitted) lsub FROM $t WHERE mode <> 'typing' GROUP BY uid", ARRAY_A) ?: [];
    foreach ($rows as &$r) { $r['last'] = max((int) $r['ls'], (int) $r['lsub']); $u = get_userdata((int) $r['uid']); $r['name'] = $u ? $u->display_name : '#' . $r['uid']; $r['email'] = $u ? $u->user_email : ''; $r['paid'] = (string) get_user_meta((int) $r['uid'], 'eh_mns_paid', true) === '1'; }
    unset($r);
    usort($rows, function ($a, $b) { return ((int) $b['pend'] <=> (int) $a['pend']) ?: ($b['last'] <=> $a['last']); });
    return $rows;
}
function eh_xlv_mns_copies($uid) {
    global $wpdb; $t = eh_mns_table();
    return array_map('eh_mns_tick', $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE uid = %d ORDER BY id DESC LIMIT 200", (int) $uid), ARRAY_A) ?: []);
}
