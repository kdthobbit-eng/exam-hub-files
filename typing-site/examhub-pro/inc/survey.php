<?php
/* UP Super TET 2026 — candidate-response survey (xlstudy.in/survey). Google sign-in only, one response per account.
   Score = correct × 3 − wrong × 1 (out of 360). Admin view: /survey/?admin=1 (shift-wise stats, merit, CSV). */
if (!defined('ABSPATH')) exit;
define('EH_SV_DB', '2');
function eh_sv_table() { global $wpdb; return $wpdb->prefix . 'eh_survey'; }
function eh_sv_cfg() { return ['date' => '03.12.2026', 'nq' => 120, 'mp' => 3, 'mn' => 1,
    'shifts' => [1 => 'पहली पाली', 2 => 'दूसरी पाली'],
    'districts' => ['आगरा', 'अलीगढ़', 'अम्बेडकर नगर', 'अमेठी', 'अमरोहा', 'औरैया', 'अयोध्या', 'आजमगढ़', 'बागपत', 'बहराइच', 'बलिया', 'बलरामपुर', 'बाँदा', 'बाराबंकी', 'बरेली', 'बस्ती', 'भदोही', 'बिजनौर', 'बदायूँ', 'बुलंदशहर', 'चंदौली', 'चित्रकूट', 'देवरिया', 'एटा', 'इटावा', 'फर्रुखाबाद', 'फतेहपुर', 'फिरोजाबाद', 'गौतम बुद्ध नगर', 'गाजियाबाद', 'गाजीपुर', 'गोंडा', 'गोरखपुर', 'हमीरपुर', 'हापुड़', 'हरदोई', 'हाथरस', 'जालौन', 'जौनपुर', 'झाँसी', 'कन्नौज', 'कानपुर देहात', 'कानपुर नगर', 'कासगंज', 'कौशाम्बी', 'कुशीनगर', 'लखीमपुर खीरी', 'ललितपुर', 'लखनऊ', 'महराजगंज', 'महोबा', 'मैनपुरी', 'मथुरा', 'मऊ', 'मेरठ', 'मिर्जापुर', 'मुरादाबाद', 'मुजफ्फरनगर', 'पीलीभीत', 'प्रतापगढ़', 'प्रयागराज', 'रायबरेली', 'रामपुर', 'सहारनपुर', 'संभल', 'संत कबीर नगर', 'शाहजहाँपुर', 'शामली', 'श्रावस्ती', 'सिद्धार्थनगर', 'सीतापुर', 'सोनभद्र', 'सुल्तानपुर', 'उन्नाव', 'वाराणसी'],
    'keys' => [1 => 'assets/stet-key-shift1.pdf', 2 => 'assets/stet-key-shift2.pdf']]; }
function eh_sv_key_url($s) { $c = eh_sv_cfg(); $f = $c['keys'][$s] ?? ''; return $f && file_exists(EH_DIR . '/' . $f) ? get_template_directory_uri() . '/' . $f . '?v=' . filemtime(EH_DIR . '/' . $f) : ''; }
function eh_sv_score($c, $w) { $g = eh_sv_cfg(); return $c * $g['mp'] - $w * $g['mn']; }

add_action('init', function () {
    if (get_option('eh_sv_db') === EH_SV_DB) return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = eh_sv_table(); $c = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        uid bigint(20) unsigned NOT NULL DEFAULT 0,
        name varchar(80) NOT NULL DEFAULT '',
        email varchar(120) NOT NULL DEFAULT '',
        shift tinyint(1) NOT NULL DEFAULT 1,
        district varchar(40) NOT NULL DEFAULT '',
        att smallint(5) NOT NULL DEFAULT 0,
        cor smallint(5) NOT NULL DEFAULT 0,
        wro smallint(5) NOT NULL DEFAULT 0,
        score smallint(6) NOT NULL DEFAULT 0,
        matched tinyint(1) NOT NULL DEFAULT 0,
        created int(10) unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        UNIQUE KEY uid (uid),
        KEY shift (shift)
    ) $c;");
    update_option('eh_sv_db', EH_SV_DB, false);
});

/* removed rows are kept in an option so nothing is lost */
function eh_sv_delete($id, $by = '') {
    global $wpdb; $t = eh_sv_table(); $r = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $id), ARRAY_A); if (!$r) return false;
    $k = get_option('eh_sv_removed', []); $r['by'] = $by; $r['rm_at'] = time(); $k[] = $r; update_option('eh_sv_removed', $k, false);
    return (bool) $wpdb->delete($t, ['id' => (int) $id]);
}
/* one-time: remove the -23 entry (shift 2) on owner's request, 05-12-2026 */
add_action('init', function () {
    if (get_option('eh_sv_fix1') || get_option('eh_sv_db') !== EH_SV_DB) return;
    global $wpdb; foreach ($wpdb->get_col('SELECT id FROM ' . eh_sv_table() . ' WHERE shift = 2 AND score = -23') as $id) eh_sv_delete((int) $id, 'owner (-23)');
    update_option('eh_sv_fix1', 1, false);
}, 20);

/* pretty links */
add_action('template_redirect', function () {
    $p = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (in_array(strtolower($p), ['stetsurvey', 'stet-survey', 'supertet-survey'], true)) { wp_redirect(home_url('/survey/'), 302); exit; }
    if (strtolower($p) === 'survey') { status_header(200); include EH_DIR . '/templates/survey.php'; exit; }
}, 1);

function eh_sv_mine($uid) { global $wpdb; return $uid ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . eh_sv_table() . ' WHERE uid = %d', $uid), ARRAY_A) : null; }
function eh_sv_out($r) {
    global $wpdb; $t = eh_sv_table();
    $tot = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE shift = %d", $r['shift']));
    $rank = 1 + (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE shift = %d AND score > %d", $r['shift'], $r['score']));
    $all = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t"); $rall = 1 + (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE score > %d", $r['score']));
    return ['name' => $r['name'], 'district' => $r['district'] ?? '', 'shift' => (int) $r['shift'], 'att' => (int) $r['att'], 'c' => (int) $r['cor'], 'w' => (int) $r['wro'], 'score' => (int) $r['score'],
        'rank' => $rank, 'tot' => $tot, 'rall' => $rall, 'all' => $all, 'at' => (int) $r['created']];
}

add_action('rest_api_init', function () {
    $in = function () { return is_user_logged_in(); };
    register_rest_route('eh/v1', '/sv/submit', ['methods' => 'POST', 'permission_callback' => $in, 'callback' => function (WP_REST_Request $q) {
        global $wpdb; $u = wp_get_current_user(); $g = eh_sv_cfg();
        if ($m = eh_sv_mine($u->ID)) return ['ok' => true, 'dup' => true, 'r' => eh_sv_out($m)];
        $name = trim(sanitize_text_field((string) $q['name'])); $s = (int) $q['shift']; $dist = sanitize_text_field((string) $q['district']); $a = (int) $q['att']; $c = (int) $q['c']; $w = (int) $q['w'];
        $err = '';
        if (mb_strlen($name) < 2) $err = 'कृपया अपना नाम भरें।';
        elseif (!in_array($dist, $g['districts'], true)) $err = 'कृपया अपना जनपद चुनें।';
        elseif (!isset($g['shifts'][$s])) $err = 'कृपया अपनी पाली चुनें।';
        elseif ($a < 1 || $a > $g['nq']) $err = 'कुल प्रयास 1 से ' . $g['nq'] . ' के बीच होने चाहिए।';
        elseif ($c < 0 || $w < 0 || $c + $w !== $a) $err = 'सही + गलत, कुल प्रयास के बराबर होने चाहिए।';
        if ($err) return new WP_REST_Response(['ok' => false, 'msg' => $err], 400);
        $ok = $wpdb->insert(eh_sv_table(), ['uid' => $u->ID, 'name' => mb_substr($name, 0, 80), 'email' => $u->user_email, 'shift' => $s, 'district' => $dist, 'att' => $a, 'cor' => $c, 'wro' => $w,
            'score' => eh_sv_score($c, $w), 'matched' => empty($q['matched']) ? 0 : 1, 'created' => time()]);
        if (!$ok) { if ($m = eh_sv_mine($u->ID)) return ['ok' => true, 'dup' => true, 'r' => eh_sv_out($m)]; return new WP_REST_Response(['ok' => false, 'msg' => 'सेव नहीं हो पाया, दोबारा कोशिश करें।'], 500); }
        return ['ok' => true, 'r' => eh_sv_out(eh_sv_mine($u->ID))];
    }]);
    register_rest_route('eh/v1', '/sv/del', ['methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); }, 'callback' => function (WP_REST_Request $q) {
        return ['ok' => eh_sv_delete((int) $q['id'], wp_get_current_user()->user_email)];
    }]);
    register_rest_route('eh/v1', '/sv/admin', ['methods' => 'GET', 'permission_callback' => function () { return current_user_can('manage_options'); }, 'callback' => function () { return eh_sv_admin_data(); }]);
});

function eh_sv_admin_data() {
    global $wpdb; $g = eh_sv_cfg();
    $rows = $wpdb->get_results('SELECT * FROM ' . eh_sv_table() . ' ORDER BY score DESC, cor DESC, created ASC', ARRAY_A);
    $st = function ($rs) use ($g) {
        $n = count($rs); if (!$n) return ['n' => 0];
        $sc = array_map('intval', array_column($rs, 'score')); $so = $sc; sort($so);
        $b = []; foreach ($sc as $v) { $k = max(0, (int) floor($v / 30)) * 30; $b[$k] = ($b[$k] ?? 0) + 1; } krsort($b);
        $ab = function ($cut) use ($sc) { return count(array_filter($sc, function ($v) use ($cut) { return $v >= $cut; })); };
        return ['n' => $n, 'avg' => round(array_sum($sc) / $n, 2), 'max' => max($sc), 'min' => min($sc),
            'med' => $n % 2 ? $so[intdiv($n, 2)] : ($so[$n / 2 - 1] + $so[$n / 2]) / 2,
            'att' => round(array_sum(array_column($rs, 'att')) / $n, 1), 'c' => round(array_sum(array_column($rs, 'cor')) / $n, 1), 'w' => round(array_sum(array_column($rs, 'wro')) / $n, 1),
            'sd' => round(sqrt(array_sum(array_map(function ($v) use ($sc, $n) { return pow($v - array_sum($sc) / $n, 2); }, $sc)) / $n), 2),
            'pt' => (function () use ($so, $n) { $d = array_reverse($so); $o = []; foreach ([1, 5, 10, 20, 30, 50, 70, 90] as $p) $o[$p] = $d[max(0, (int) ceil($n * $p / 100) - 1)]; return $o; })(),
            'dist' => $b, 'cut' => [300 => $ab(300), 270 => $ab(270), 240 => $ab(240), 210 => $ab(210), 180 => $ab(180), 150 => $ab(150)]];
    };
    $out = ['all' => $st($rows), 'shift' => [], 'rows' => []];
    foreach ($g['shifts'] as $k => $v) $out['shift'][$k] = $st(array_values(array_filter($rows, function ($r) use ($k) { return (int) $r['shift'] === $k; })));
    $ds = []; foreach ($rows as $r) { $k = $r['district'] ?: '—'; $ds[$k][] = (int) $r['score']; }
    $out['dist'] = []; foreach ($ds as $k => $v) $out['dist'][] = ['d' => $k, 'n' => count($v), 'avg' => round(array_sum($v) / count($v), 1), 'max' => max($v)];
    usort($out['dist'], function ($a, $b) { return $b['n'] <=> $a['n']; });
    $rk = []; $prev = null; $i = 0; $sr = []; $sp = [];
    foreach ($rows as $r) { $i++; $sc = (int) $r['score']; if ($sc !== $prev) { $rank = $i; $prev = $sc; }
        $s = (int) $r['shift']; $sr[$s] = ($sr[$s] ?? 0) + 1; if (($sp[$s][0] ?? null) !== $sc) $sp[$s] = [$sc, $sr[$s]];
        $out['rows'][] = ['id' => (int) $r['id'], 'rank' => $rank, 'srank' => $sp[$s][1], 'name' => $r['name'], 'email' => $r['email'], 'district' => $r['district'], 'shift' => $s, 'att' => (int) $r['att'], 'c' => (int) $r['cor'], 'w' => (int) $r['wro'], 'score' => $sc, 'at' => (int) $r['created']]; }
    return $out;
}

/* CSV export */
add_action('template_redirect', function () {
    if (!isset($_GET['eh_sv_csv']) || !current_user_can('manage_options')) return;
    $d = eh_sv_admin_data(); $g = eh_sv_cfg();
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="supertet-survey-' . wp_date('Y-m-d-Hi') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Overall Rank', 'Shift Rank', 'Name', 'Email', 'District', 'Shift', 'Attempted', 'Correct', 'Wrong', 'Score (360)', 'Submitted']);
    foreach ($d['rows'] as $r) fputcsv($o, [$r['rank'], $r['srank'], $r['name'], $r['email'], $r['district'], $g['shifts'][$r['shift']], $r['att'], $r['c'], $r['w'], $r['score'], wp_date('d-m-Y H:i', $r['at'])]);
    exit;
}, 0);

/* Telegram bot summary */
function eh_sv_bot_text() {
    $d = eh_sv_admin_data(); $g = eh_sv_cfg();
    $t = '📋 <b>UP Super TET 2026 — Survey</b>' . "\n" . 'कुल फ़ॉर्म: <b>' . (int) $d['all']['n'] . '</b>';
    foreach ($g['shifts'] as $k => $v) { $s = $d['shift'][$k];
        $t .= "\n\n<b>" . $v . '</b> — ' . (int) $s['n'] . ' फ़ॉर्म';
        if (!empty($s['n'])) $t .= "\nऔसत <b>" . $s['avg'] . '</b> · मीडियन ' . $s['med'] . ' · टॉप ' . $s['max'] . ' · न्यूनतम ' . $s['min'] . "\nऔसत प्रयास " . $s['att'] . ' · सही ' . $s['c'] . ' · गलत ' . $s['w']
            . "\n240+ : " . $s['cut'][240] . ' · 210+ : ' . $s['cut'][210] . ' · 180+ : ' . $s['cut'][180] . ' · 150+ : ' . $s['cut'][150]; }
    $t .= "\n\n<b>विस्तृत (PDF हेतु)</b>";
    foreach ($g['shifts'] as $k => $v) { $s = $d['shift'][$k]; if (empty($s['n'])) continue;
        $t .= "\n" . $v . ': SD ' . $s['sd'] . ' · 300+ ' . $s['cut'][300] . ' · 270+ ' . $s['cut'][270]
            . "\nटॉप% 1,5,10,20,30,50,70,90: " . implode(',', $s['pt'])
            . "\n30-बैंड: " . implode(', ', array_map(function ($b, $c) { return $b . '=' . $c; }, array_keys($s['dist']), $s['dist'])); }
    $t .= "\nज़िले (फ़ॉर्म/औसत): " . implode(', ', array_map(function ($x) { return $x['d'] . ' ' . $x['n'] . '/' . $x['avg']; }, array_slice($d['dist'], 0, 15)));
    return $t . "\n\nपूरी मेरिट: " . home_url('/survey/?admin=1');
}
