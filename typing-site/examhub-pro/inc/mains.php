<?php
/* AHC RO/ARO/CA 2026 Mains (/ahc-mains/) — Stage-II written copy + Stage-III typing, owner's plan of 15 Dec 2026.
 * Pattern (advertisement of 1 June 2026, clauses 5.1, 5.10, 5.11, 5.14, as quoted by StudyIQ; the official detailed advt was not read):
 *   Stage-II pen & paper, 150 marks, 2 hours, pass 50 — Essay 30, Précis 30, Eng→Hindi 25, Hindi→Eng 25, Comprehension 40.
 *   Stage-III typing (CBT), English ~500 words, 20 minutes, 50 marks, pass 25; same day and venue, single shift, 20-minute gap.
 * Three modes: copy (written only), typing (typing only), exam (written, 20-minute break, typing).
 * Copies: student uploads PDF / photos; files live outside public view and open only for the student and site admins.
 * Checking: owner (or a draft sent through the Telegram bot as "#mains <id>") fills marks per section in WP admin and releases;
 * the student sees marks, rank and comments only after release. Model answers open once the copy is submitted.
 * Student pages never say who or what checks the copy (owner's wish).
 * Payment: inc/mains-pay.php (Razorpay, fee in WP admin). eh_mns_gate on = only batch students (user meta eh_mns_paid) can start a test. */
if (!defined('ABSPATH')) exit;

define('EH_MNS_VER', '3'); /* 2: ann (checked, marked pages); 3: paused, psum, beat (timer pauses while away) */
define('EH_MNS_SLUG', 'ahc-mains');
define('EH_MNS_RW', '2'); /* rewrite rules version: 2 = learning guides */
define('EH_MNS_CHUNK', 1048576);          /* upload chunk, under the 2 MB PHP default */
define('EH_MNS_FILE_MAX', 25 * 1048576);  /* one file */
define('EH_MNS_TOTAL_MAX', 80 * 1048576); /* one copy */
define('EH_MNS_FILES_MAX', 40);

function eh_mns_table() { global $wpdb; return $wpdb->prefix . 'eh_mains'; }

/* ---------- tests ---------- */
function eh_mns_data() {
    static $d = null; if ($d !== null) return $d;
    $j = json_decode((string) @file_get_contents(EH_DIR . '/data/ahc-mains.json'), true);
    $d = is_array($j) ? $j : ['tests' => []];
    /* full-length tests stay in ahc-mains.json; sectional tests (one section each, copy mode only) in ahc-mains-sec.json */
    $sj = json_decode((string) @file_get_contents(EH_DIR . '/data/ahc-mains-sec.json'), true);
    if (is_array($sj) && !empty($sj['tests'])) foreach ($sj['tests'] as $t) if (!empty($t['id'])) $d['tests'][] = $t + ['kind' => 'sec'];
    /* Stage-III typing practice (owner 17 Dec: "50 typing test ... mains wale section me hi"): typing only, 20 min, long passages */
    $tj = json_decode((string) @file_get_contents(EH_DIR . '/data/ahc-mains-typing.json'), true);
    if (is_array($tj) && !empty($tj['tests'])) foreach ($tj['tests'] as $t) if (!empty($t['id'])) $d['tests'][] = ['kind' => 'typ', 'sections' => []] + $t;
    $extra = get_option('eh_mns_extra', []); /* tests added later without a theme update (same shape as the JSON) */
    if (is_array($extra)) foreach ($extra as $t) if (!empty($t['id'])) $d['tests'][] = $t;
    return $d;
}
function eh_mns_hidden() { $h = get_option('eh_mns_hidden', []); return is_array($h) ? $h : []; }
/* $all = true also returns hidden tests (admin, old attempts); hiding only removes a test from the list (owner's rule: hide, never delete) */
function eh_mns_tests($all = false) {
    $h = eh_mns_hidden();
    return array_values(array_filter(eh_mns_data()['tests'], function ($t) use ($all, $h) { return $all || !in_array($t['id'], $h, true); }));
}
function eh_mns_test($id) { foreach (eh_mns_tests(true) as $t) if ($t['id'] === $id) return $t; return null; }
function eh_mns_typing_slug() { return eh_mns_data()['typing_slug'] ?? 'allahabad-high-court-ro-aro-english-typing-ahc'; }
function eh_mns_total_marks($t) { return array_sum(array_map(function ($s) { return (float) $s['marks']; }, $t['sections'] ?? [])); }
function eh_mns_modes() { return ['copy' => 'कॉपी मोड', 'typing' => 'टाइपिंग मोड', 'exam' => 'एग्जाम मोड']; }
/* full = whole Stage-II paper (+ typing); sec = one section of the paper, written copy only */
function eh_mns_kind($t) { $k = $t['kind'] ?? ''; return in_array($k, ['sec', 'typ'], true) ? $k : 'full'; }
function eh_mns_test_modes($t) { $k = eh_mns_kind($t); if ($k === 'typ') return ['typing']; return $k === 'sec' || empty($t['typing']) ? ['copy'] : array_keys(eh_mns_modes()); }
function eh_mns_tests_kind($kind, $sec = '') {
    return array_values(array_filter(eh_mns_tests(), function ($t) use ($kind, $sec) { return eh_mns_kind($t) === $kind && ($sec === '' || strtoupper($t['sec'] ?? '') === $sec); }));
}
function eh_mns_url($id = 0) { return home_url('/' . EH_MNS_SLUG . '/' . ($id ? 'a/' . (int) $id . '/' : '')); }

/* section switch: off = only admins see /ahc-mains/ (404 for everyone else), no home button or banner; data and code stay */
function eh_mns_public() { return get_option('eh_mns_public', '0') === '1'; }
function eh_mns_visible($uid = 0) { if (eh_mns_public()) return true; $uid = $uid ?: get_current_user_id(); return $uid && user_can($uid, 'manage_options'); }
/* paid batch later: gate off = every logged-in user */
function eh_mns_gate() { return get_option('eh_mns_gate', '0') === '1'; }
function eh_mns_access($uid = 0) {
    $uid = $uid ?: get_current_user_id(); if (!$uid || !eh_mns_visible($uid)) return false;
    if (!eh_mns_gate() || user_can($uid, 'manage_options')) return true;
    return function_exists('eh_mns_paid') ? eh_mns_paid($uid) : (bool) get_user_meta($uid, 'eh_mns_paid', true);
}

/* ---------- routes + table ---------- */
add_action('init', function () {
    add_rewrite_rule('^' . EH_MNS_SLUG . '/?$', 'index.php?eh_mns=home', 'top');
    add_rewrite_rule('^' . EH_MNS_SLUG . '/a/([0-9]+)/?$', 'index.php?eh_mns=a&eh_mns_id=$matches[1]', 'top');
    add_rewrite_rule('^hc-mains/?$', 'index.php?eh_mns=home', 'top');
    add_rewrite_rule('^' . EH_MNS_SLUG . '/learn/?$', 'index.php?eh_mns=learn', 'top');
    add_rewrite_rule('^' . EH_MNS_SLUG . '/learn/([a-z0-9-]+)/?$', 'index.php?eh_mns=learn&eh_mns_l=$matches[1]', 'top');
    if (get_option('eh_mns_rw') !== EH_MNS_RW) { flush_rewrite_rules(false); update_option('eh_mns_rw', EH_MNS_RW); }
    if (get_option('eh_mns_db') === EH_MNS_VER) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = eh_mns_table(); $c = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        uid bigint(20) unsigned NOT NULL DEFAULT 0,
        test varchar(30) NOT NULL DEFAULT '',
        mode varchar(10) NOT NULL DEFAULT '',
        status varchar(12) NOT NULL DEFAULT '',
        started int(10) unsigned NOT NULL DEFAULT 0,
        paused int(10) unsigned NOT NULL DEFAULT 0,
        psum int(10) unsigned NOT NULL DEFAULT 0,
        beat int(10) unsigned NOT NULL DEFAULT 0,
        submitted int(10) unsigned NOT NULL DEFAULT 0,
        files longtext NOT NULL,
        tg_sent tinyint(1) NOT NULL DEFAULT 0,
        typing_rid bigint(20) unsigned NOT NULL DEFAULT 0,
        typing_net int(10) NOT NULL DEFAULT 0,
        typing_acc decimal(6,2) NOT NULL DEFAULT 0,
        typing_pass tinyint(1) NOT NULL DEFAULT 0,
        typing_at int(10) unsigned NOT NULL DEFAULT 0,
        marks longtext NOT NULL,
        draft longtext NOT NULL,
        total decimal(7,2) NOT NULL DEFAULT 0,
        checked_by bigint(20) unsigned NOT NULL DEFAULT 0,
        released int(10) unsigned NOT NULL DEFAULT 0,
        ann longtext NULL,
        created datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
        PRIMARY KEY  (id),
        KEY uid (uid),
        KEY test (test),
        KEY status (status)
    ) $c;");
    update_option('eh_mns_db', EH_MNS_VER);
});
add_filter('query_vars', function ($v) { $v[] = 'eh_mns'; $v[] = 'eh_mns_id'; $v[] = 'eh_mns_l'; return $v; });
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_mns') ? true : $pre; });
add_filter('pre_get_document_title', function ($t) {
    if (!get_query_var('eh_mns') || !eh_mns_visible()) return $t;
    if (get_query_var('eh_mns') === 'learn') { $g = eh_mns_learn_pages()[(string) get_query_var('eh_mns_l')] ?? null; return ($g ? $g['t'] . ' — AHC Mains' : 'Learn the AHC Mains, Section by Section') . ' — ' . eh_opt('brand'); }
    return 'AHC RO/ARO Mains 2026 — Copy Writing, Typing and Exam Mode — ' . eh_opt('brand');
}, 10000);
add_action('template_redirect', function () {
    if (!get_query_var('eh_mns')) return;
    global $wp_query;
    if (!eh_mns_visible()) { $wp_query->set_404(); status_header(404); nocache_headers(); include get_404_template(); exit; }
    $wp_query->is_404 = false; $wp_query->is_home = false; $wp_query->is_page = false; $wp_query->is_singular = false;
    status_header(200); nocache_headers();
    include EH_DIR . '/templates/mains.php';
    exit;
}, 0);
add_action('wp_enqueue_scripts', function () {
    if (!get_query_var('eh_mns')) return;
    wp_enqueue_style('eh-mns-fonts', 'https://fonts.googleapis.com/css2?family=Mukta:wght@400;500;600;700;800&family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&display=swap', [], null);
    wp_enqueue_style('eh-mns', EH_URI . '/assets/eh-mains.css', ['eh-style'], EH_VER);
    wp_enqueue_script('eh-mns', EH_URI . '/assets/eh-mains.js', [], EH_VER, true);
}, 20);

/* ---------- rows ---------- */
function eh_mns_row($id) {
    global $wpdb; $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . eh_mns_table() . ' WHERE id = %d', (int) $id), ARRAY_A);
    return $r ? eh_mns_tick($r) : null;
}
function eh_mns_files($r) { $f = json_decode((string) ($r['files'] ?? ''), true); return is_array($f) ? $f : []; }
function eh_mns_json($s) { $j = json_decode((string) $s, true); return is_array($j) ? $j : []; }
/* end of the writing time and of the upload window, unix seconds */
function eh_mns_times($r) {
    $t = eh_mns_test($r['test']) ?: ['minutes' => 120, 'upload_grace' => 15, 'gap' => 20];
    /* owner 16 Dec: "jb tk resume test n kre tb tk kuchh bhi timer start mt kro". Time spent away (paused) is added back, so the clock only runs between Begin/Resume and leaving the page */
    $s = (int) $r['started'];
    if ($s) { $p = (int) ($r['paused'] ?? 0); $s += (int) ($r['psum'] ?? 0) + ($p ? max(0, time() - $p) : 0); } else $s = time(); /* not begun yet: shown as if it began now */
    $w = $s + 60 * (int) ($t['minutes'] ?? 120);
    return ['write_end' => $w, 'upload_end' => $w + 60 * (int) ($t['upload_grace'] ?? 15), 'gap' => 60 * (int) ($t['gap'] ?? 20), 'paused' => (int) ($r['paused'] ?? 0) > 0];
}
/* a copy left open past the upload window is closed here: submitted if it has files, else expired */
function eh_mns_tick($r) {
    if ($r['status'] !== 'writing' || !(int) $r['started']) return $r; /* the clock starts only when the student presses Begin test */
    $tm = eh_mns_times($r);
    if (time() <= $tm['upload_end'] + 300) return $r;
    global $wpdb; $has = (bool) eh_mns_files($r);
    $r['status'] = $has ? 'submitted' : 'expired'; if ($has) $r['submitted'] = $tm['upload_end'];
    $wpdb->update(eh_mns_table(), ['status' => $r['status'], 'submitted' => (int) $r['submitted']], ['id' => (int) $r['id']]);
    if ($has) eh_mns_notify($r);
    return $r;
}
function eh_mns_user_rows($uid) {
    global $wpdb; $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . eh_mns_table() . ' WHERE uid = %d ORDER BY id DESC LIMIT 100', (int) $uid), ARRAY_A) ?: [];
    return array_map('eh_mns_tick', $rows);
}
function eh_mns_status_label($r) {
    switch ($r['status']) {
        case 'writing': return (int) $r['started'] ? 'चल रहा है' : 'शुरू नहीं किया';
        case 'submitted': return 'जाँच में';
        case 'released': return 'रिज़ल्ट जारी';
        case 'expired': return 'समय खत्म (कॉपी नहीं आई)';
        case 'typing': return 'टाइपिंग बाकी';
        case 'done': return 'पूरा';
    }
    return $r['status'];
}
/* student-facing English labels (pages are English since 16 Dec 2026; bot and admin keep Hindi) */
function eh_mns_mode_en($m) { return ['copy' => 'copy mode', 'typing' => 'typing mode', 'exam' => 'exam mode'][$m] ?? $m; }
function eh_mns_checking($r) { return $r['status'] === 'submitted' && (trim((string) $r['marks']) !== '' || trim((string) $r['draft']) !== ''); }
function eh_mns_status_en($r) {
    switch ($r['status']) {
        case 'writing': return (int) $r['started'] ? 'In progress' : 'Not started';
        case 'submitted': return eh_mns_checking($r) ? 'Being checked' : 'Submitted · in queue';
        case 'released': return 'Result out';
        case 'expired': return 'Time over · no copy';
        case 'typing': return 'Typing pending';
        case 'done': return 'Completed';
    }
    return (string) $r['status'];
}
/* Hindi labels for students (owner 16 Dec: some Hindi, fewer words) */
function eh_mns_mode_hi($m) { return ['copy' => 'कॉपी मोड', 'typing' => 'टाइपिंग मोड', 'exam' => 'एग्ज़ाम मोड'][$m] ?? $m; }
function eh_mns_status_hi($r) {
    switch ($r['status']) {
        case 'writing': return (int) $r['started'] ? 'चल रहा है' : 'शुरू नहीं हुआ';
        case 'submitted': return eh_mns_checking($r) ? 'जाँच हो रही है' : 'जमा · जाँच की कतार में';
        case 'released': return 'रिज़ल्ट आ गया';
        case 'expired': return 'समय खत्म · कॉपी नहीं';
        case 'typing': return 'टाइपिंग बाकी';
        case 'done': return 'पूरा हुआ';
    }
    return (string) $r['status'];
}
/* live status track for a copy: Written → Submitted → Checking → Result */
function eh_mns_track($r) {
    if ($r['mode'] === 'typing' || $r['status'] === 'expired') return [];
    $st = $r['status']; $chk = eh_mns_checking($r);
    $lv = $st === 'writing' ? 0 : ($st === 'released' ? 3 : 2);
    $o = []; foreach (['Writing', 'Submitted', $chk || $lv > 2 ? 'Checking' : 'In queue', 'Result'] as $i => $l) $o[] = ['l' => $l, 's' => $i < $lv ? 'done' : ($i === $lv ? 'now' : 'next')];
    if ($lv === 3) $o[3]['s'] = 'done';
    return $o;
}
function eh_mns_track_html($r) {
    $t = eh_mns_track($r); if (!$t) return '<span class="mn-trk"></span>';
    $h = '<span class="mn-trk" data-trk>'; foreach ($t as $x) $h .= '<i class="' . esc_attr($x['s']) . '">' . esc_html($x['l']) . '</i>'; return $h . '</span>';
}
/* the test card's own status box (team, 17 Dec 2026): Start/Resume inside the test, "Test Submitted" + evaluation progress, then "View Results" once the admin releases it.
 * Same HTML is sent by /mns/mine so the box updates by itself. */
function eh_mns_state_html($r) {
    $ar = '<svg class="mn-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
    $st = $r['status']; $u = esc_url(eh_mns_next_url($r)); $det = esc_url(eh_mns_url($r['id']));
    $md = esc_html(ucfirst(eh_mns_mode_en($r['mode'])));
    $box = function ($cls, $kick, $body, $top = '') { return '<div class="mx-st ' . $cls . '">' . $top . '<p class="mx-stk">' . $kick . '</p>' . $body . '</div>'; };
    if ($st === 'writing' && !(int) $r['started'])
        return $box('is-new', '<i></i>' . $md . ' · शुरू नहीं हुआ', '<a class="mn-btn mx-stb" href="' . $u . '">Start Test' . $ar . '</a><small>Timer <b>Begin test</b> दबाने पर ही चलेगा।</small>');
    if ($st === 'writing') {
        $tm = eh_mns_times($r); $l = max(0, $tm['write_end'] - time()) ?: max(0, $tm['upload_end'] - time());
        $left = sprintf('%d:%02d:%02d', intdiv($l, 3600), intdiv($l % 3600, 60), $l % 60);
        return $box('is-run', '<i></i>' . $md . ' · ' . ($tm['paused'] ? 'Paused' : 'In progress') . ' · <b>' . esc_html($left) . '</b> left', '<a class="mn-btn mx-stb" href="' . $u . '">Resume Test' . $ar . '</a><small>Timer रुका है, <b>Resume Test</b> दबाने पर ही चलेगा।</small>');
    }
    if ($st === 'typing')
        return $box('is-run', '<i></i>' . $md . ' · Typing pending · टाइपिंग बाकी', '<a class="mn-btn mx-stb" href="' . $u . '">Resume Test' . $ar . '</a><small>20 मिनट का timer typing page पर <b>Start</b> दबाने पर ही चलेगा।</small>');
    if ($st === 'submitted') {
        $chk = eh_mns_checking($r); $p = $chk ? 75 : 50;
        $at = (int) $r['submitted'] ? ' · ' . esc_html(wp_date('d M, h:i A', (int) $r['submitted'])) : '';
        if ($r['mode'] === 'exam' && !(int) $r['typing_rid'])
            return '<div class="mx-st is-pend"><p class="mx-stline"><span class="ok">✓ Test submitted' . $at . '</span><span class="pend"><i></i>Typing pending · टाइपिंग बाकी</span></p>'
                . '<a class="mn-btn mx-stb" href="' . $det . '">Start Typing' . $ar . '</a><small>20 मिनट की Stage-III typing पूरी करें, फिर copy की जाँच का status यहीं दिखेगा।</small></div>';
        $ty = ($r['mode'] === 'exam' && (int) $r['typing_rid']) ? '<p class="mx-stline"><span class="ok">✓ Written submitted</span><span class="ok">✓ Typing done · ' . (int) $r['typing_net'] . ' WPM</span></p>' : '';
        return $box('is-sub', '<i></i>Test Submitted ✓' . $at,
            '<div class="mx-ev"><span>Evaluation progress · जाँच</span><b>' . ($chk ? 'Being checked' : 'In queue') . '</b></div>'
            . '<span class="mx-evbar"><i style="width:' . $p . '%"></i></span>' . eh_mns_track_html($r)
            . '<small>Result आते ही यहीं <b>View Results</b> दिखेगा।</small>', $ty);
    }
    if ($st === 'released') {
        $t = eh_mns_test($r['test']); $mx = $t ? eh_mns_total_marks($t) : 150;
        $ty = (int) $r['typing_rid'] ? ' · Typing <b>' . (int) $r['typing_net'] . '</b> WPM' : '';
        return $box('is-res', '<i></i>Result Out · रिज़ल्ट आ गया', '<p class="mx-sc2">Score <b>' . esc_html((float) $r['total']) . '</b> / ' . (float) $mx . $ty . '</p><a class="mn-btn mx-stb" href="' . $det . '">View Results' . $ar . '</a>');
    }
    if ($st === 'done')
        return $box('is-res', '<i></i>Typing complete ✓', '<p class="mx-sc2">Net speed <b>' . (int) $r['typing_net'] . '</b> WPM' . ((int) $r['typing_pass'] ? ' · Qualified' : '') . '</p><a class="mn-btn mx-stb" href="' . $det . '">View Results' . $ar . '</a>');
    return '';
}
/* easy rules shown in the test (team, 17 Dec: "passage likhne ke sare rule easy me dikhe") */
function eh_mns_typing_rules() {
    return [
        'Timer <b>20 मिनट</b>, typing screen पर <b>Start</b> दबाने पर ही चलेगा।',
        'Passage <b>जैसा दिखे वैसा ही</b> टाइप करें: Capital/small letter, comma, full stop, brackets सब वैसे ही।',
        'हर दो शब्दों के बीच <b>सिर्फ़ एक Space</b>। <b>Enter</b> नहीं चलता, नया paragraph हो तो भी एक Space देकर आगे लिखें।',
        '<b>पूरी गलती:</b> गलत शब्द, छूटा हुआ शब्द या अपनी ओर से जोड़ा शब्द।',
        '<b>आधी गलती:</b> Capital/small गलत, comma/full stop छूटा या ज़्यादा, फ़ालतू Space।',
        '<b>Backspace</b> चलता है, गलती तुरंत ठीक करें। Copy-paste और right-click बंद हैं।',
        'Speed में <b>सिर्फ़ सही शब्द</b> गिने जाते हैं (Net WPM)। Pass के लिए <b>25 WPM net</b>।',
        'Passage लंबा है, बीच में खत्म नहीं होगा, <b>20 मिनट पूरे टाइप करते रहें</b>। Time पूरा होते ही अपने-आप submit; पहले खत्म करना हो तो <b>Submit</b> दो बार दबाएँ।',
        'बीच में page <b>refresh या बंद न करें</b>, वरना typing दोबारा शुरू करनी होगी।',
    ];
}
function eh_mns_write_rules() {
    return [
        'Timer <b>Begin test</b> दबाने पर ही चलेगा। Page छोड़ा तो timer <b>रुक जाएगा</b>, <b>Resume Test</b> दबाने पर ही फिर चलेगा।',
        '<b>सादे काग़ज़</b> पर साफ़ लिखें, <b>हर खण्ड नए पन्ने से</b>, ऊपर प्रश्न संख्या लिखें।',
        'हर पन्ने पर <b>page number</b> डालें, फ़ोटो सीधी और पूरी आए।',
        'Word limit का ध्यान रखें: Essay, Precis, Translation, Comprehension, हर खण्ड की गाइड में लिखा है।',
        'लिखने के बाद <b>upload का अलग समय</b> मिलता है। हर खण्ड <b>अपने बॉक्स</b> में अपलोड करें, फिर <b>Submit Copy</b> दबाएँ।',
        'Submit के बाद कॉपी <b>जाँच</b> में जाती है; result आने पर इसी test में <b>View Results</b> दिखेगा।',
    ];
}
/* rank among released copies of the same test: each student's best total counts once */
function eh_mns_rank($r) {
    global $wpdb; $t = eh_mns_table();
    $best = $wpdb->get_col($wpdb->prepare("SELECT MAX(total) FROM $t WHERE test = %s AND status = 'released' GROUP BY uid", $r['test']));
    $mine = (float) $r['total']; $above = 0; foreach ($best as $b) if ((float) $b > $mine) $above++;
    $top = $best ? max(array_map('floatval', $best)) : 0;
    $avg = $best ? round(array_sum(array_map('floatval', $best)) / count($best), 1) : 0;
    return ['rank' => $above + 1, 'of' => count($best), 'top' => $top, 'avg' => $avg];
}

/* ---------- private files ---------- */
function eh_mns_dir() {
    $d = (string) get_option('eh_mns_dir', '');
    if ($d !== '' && is_dir($d) && is_writable($d)) return $d;
    $cands = [dirname(rtrim(ABSPATH, '/')) . '/eh-private/mains']; /* outside the web root when the server lets PHP write there */
    $u = wp_upload_dir(); $cands[] = $u['basedir'] . '/eh-mns-' . substr(hash_hmac('sha256', 'eh-mains-dir', wp_salt('auth')), 0, 28);
    foreach ($cands as $c) {
        if (wp_mkdir_p($c) && is_writable($c)) {
            if (!file_exists($c . '/index.php')) @file_put_contents($c . '/index.php', "<?php // silence\n");
            update_option('eh_mns_dir', $c, false); return $c;
        }
    }
    return '';
}
function eh_mns_sniff($path) {
    $h = (string) @file_get_contents($path, false, null, 0, 8);
    if (strncmp($h, '%PDF', 4) === 0) return ['pdf', 'application/pdf'];
    if (strncmp($h, "\xFF\xD8\xFF", 3) === 0) return ['jpg', 'image/jpeg'];
    if (strncmp($h, "\x89PNG", 4) === 0) return ['png', 'image/png'];
    if (strncmp($h, 'RIFF', 4) === 0 && (string) @file_get_contents($path, false, null, 8, 4) === 'WEBP') return ['webp', 'image/webp'];
    return null;
}
/* files open only through this handler: the student who wrote the copy, or a site admin */
add_action('admin_post_eh_mns_file', 'eh_mns_file_out');
function eh_mns_file_out() {
    $r = eh_mns_row((int) ($_GET['a'] ?? 0)); $i = (int) ($_GET['i'] ?? -1); $k = eh_mns_ann_key($_GET['k'] ?? '');
    $adm = current_user_can('manage_options');
    if (!$r || (!$adm && (int) $r['uid'] !== get_current_user_id())) wp_die('No access', 403);
    if ($k !== '') { /* a checked page: admins always, the student only once the result is out */
        if (!$adm && $r['status'] !== 'released') wp_die('No access', 403);
        $a = eh_mns_ann($r)[$k] ?? null; $f = $a ? ['f' => $a['f'], 't' => 'image/jpeg'] : null; $i = $k;
    } else $f = eh_mns_files($r)[$i] ?? null;
    $p = $f ? eh_mns_dir() . '/' . basename($f['f']) : '';
    if (!$f || !is_file($p)) wp_die('File not found', 404);
    nocache_headers();
    header('Content-Type: ' . $f['t']); header('Content-Length: ' . filesize($p)); header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="mains-' . (int) $r['id'] . '-' . (is_int($i) ? $i + 1 : 'checked-' . $i) . '.' . pathinfo($f['f'], PATHINFO_EXTENSION) . '"');
    readfile($p); exit;
}
/* checked pages (16 Dec 2026): the checker draws on a page in the Admin Panel; the drawn copy is saved as a JPEG next to the originals.
 * key "3" = file 3 (a photo), "3-2" = file 3 (a PDF), its page 2. Map: [key => ['f' => file, 's' => size, 'at' => time]] */
function eh_mns_ann_key($k) { $k = (string) $k; return preg_match('/^\d{1,2}(-\d{1,3})?$/', $k) ? $k : ''; }
function eh_mns_ann($r) { return eh_mns_json($r['ann'] ?? ''); }
function eh_mns_ann_url($r, $k) { $a = eh_mns_ann($r)[$k] ?? null; return add_query_arg(['action' => 'eh_mns_file', 'a' => (int) $r['id'], 'k' => $k, 'v' => (int) ($a['at'] ?? 0)], admin_url('admin-post.php')); }
function eh_mns_ann_sorted($r) {
    $a = eh_mns_ann($r); uksort($a, function ($x, $y) { $p = array_map('intval', explode('-', $x . '-0')); $q = array_map('intval', explode('-', $y . '-0')); return $p[0] <=> $q[0] ?: $p[1] <=> $q[1]; });
    return $a;
}
function eh_mns_ann_save(WP_REST_Request $q) {
    $r = eh_mns_row((int) $q->get_param('a')); $k = eh_mns_ann_key($q->get_param('k'));
    if (!$r || $k === '') return eh_mns_err('Copy or page not found', 404);
    if (!in_array($r['status'], ['submitted', 'released'], true)) return eh_mns_err('यह कॉपी अभी जमा नहीं हुई');
    $i = (int) explode('-', $k)[0]; if (!isset(eh_mns_files($r)[$i])) return eh_mns_err('Page not found', 404);
    $dir = eh_mns_dir(); if ($dir === '') return eh_mns_err('Storage not ready', 500);
    $map = eh_mns_ann($r); $old = $map[$k]['f'] ?? '';
    if ($q->get_param('clear')) { unset($map[$k]); }
    else {
        $body = $q->get_body(); if (strlen($body) < 100 || strlen($body) > 9 * MB_IN_BYTES) return eh_mns_err('Image too small or too big');
        if (strncmp($body, "\xFF\xD8\xFF", 3) !== 0) return eh_mns_err('Only JPEG');
        $name = 'ann-' . (int) $r['id'] . '-' . $k . '-' . wp_generate_password(10, false) . '.jpg';
        if (@file_put_contents($dir . '/' . $name, $body) === false) return eh_mns_err('Could not save', 500);
        $map[$k] = ['f' => $name, 's' => strlen($body), 'at' => time()];
    }
    if ($old !== '' && basename($old) !== ($map[$k]['f'] ?? '')) @unlink($dir . '/' . basename($old));
    global $wpdb; $wpdb->update(eh_mns_table(), ['ann' => $map ? wp_json_encode($map) : ''], ['id' => (int) $r['id']]);
    $r['ann'] = wp_json_encode($map);
    return new WP_REST_Response(['ok' => true, 'url' => isset($map[$k]) ? eh_mns_ann_url($r, $k) : '', 'n' => count($map)]);
}
function eh_mns_file_url($r, $i, $dl = false) { return add_query_arg(['action' => 'eh_mns_file', 'a' => (int) $r['id'], 'i' => (int) $i] + ($dl ? ['dl' => 1] : []), admin_url('admin-post.php')); }

/* ---------- REST ---------- */
add_action('rest_api_init', function () {
    $in = function () { return is_user_logged_in(); };
    /* live status of the student's own copies (home "My tests" and the result page poll this) */
    register_rest_route('eh/v1', '/mns/mine', ['methods' => 'GET', 'permission_callback' => $in, 'callback' => 'eh_mns_mine']);
    foreach (['start' => 'eh_mns_start', 'upload' => 'eh_mns_upload', 'remove' => 'eh_mns_remove', 'move' => 'eh_mns_move', 'submit' => 'eh_mns_submit', 'typing' => 'eh_mns_typing', 'begin' => 'eh_mns_begin', 'pause' => 'eh_mns_pause', 'resume' => 'eh_mns_resume'] as $k => $cb)
        register_rest_route('eh/v1', '/mns/' . $k, ['methods' => 'POST', 'permission_callback' => $in, 'callback' => $cb]);
    register_rest_route('eh/v1', '/mns/ann', ['methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); }, 'callback' => 'eh_mns_ann_save']);
});
function eh_mns_mine() {
    $o = []; foreach (eh_mns_user_rows(get_current_user_id()) as $r) {
        $t = eh_mns_test($r['test']); $mx = $t ? eh_mns_total_marks($t) : 150;
        $o[] = ['id' => (int) $r['id'], 'status' => $r['status'], 'label' => eh_mns_status_en($r), 'track' => eh_mns_track_html($r),
            'score' => $r['status'] === 'released' ? ['v' => (float) $r['total'], 'of' => (float) $mx] : null, 'url' => eh_mns_next_url($r), 'state' => eh_mns_state_html($r)];
    }
    $res = new WP_REST_Response(['ok' => true, 'rows' => $o]); $res->header('Cache-Control', 'no-store'); return $res;
}
function eh_mns_err($msg, $code = 400) { return new WP_REST_Response(['ok' => false, 'msg' => $msg], $code); }
function eh_mns_own($id) {
    $r = eh_mns_row($id);
    return ($r && (int) $r['uid'] === get_current_user_id()) ? $r : null;
}
function eh_mns_start(WP_REST_Request $q) {
    $uid = get_current_user_id();
    if (!eh_mns_access($uid)) return eh_mns_err('This test is for batch students.', 403);
    $t = eh_mns_test(sanitize_key($q['test'] ?? '')); $mode = sanitize_key($q['mode'] ?? '');
    if (!$t || in_array($t['id'], eh_mns_hidden(), true)) return eh_mns_err('Test not found.');
    if (!isset(eh_mns_modes()[$mode]) || !in_array($mode, eh_mns_test_modes($t), true)) return eh_mns_err('Please choose a mode.');
    global $wpdb; $tb = eh_mns_table();
    /* an unfinished attempt of the same test and mode is resumed, never doubled */
    foreach (eh_mns_user_rows($uid) as $r) if ($r['test'] === $t['id'] && $r['mode'] === $mode && in_array($r['status'], ['writing', 'typing'], true)) return ['ok' => true, 'id' => (int) $r['id'], 'url' => eh_mns_next_url($r)];
    $wpdb->insert($tb, ['uid' => $uid, 'test' => $t['id'], 'mode' => $mode, 'status' => $mode === 'typing' ? 'typing' : 'writing', 'started' => $mode === 'typing' ? time() : 0,
        'files' => '[]', 'marks' => '', 'draft' => '', 'created' => current_time('mysql')]);
    $r = eh_mns_row((int) $wpdb->insert_id);
    return $r ? ['ok' => true, 'id' => (int) $r['id'], 'url' => eh_mns_next_url($r)] : eh_mns_err('Could not start. Please try again.', 500);
}
/* the student read the instructions and pressed Begin test: the writing timer starts now (owner's team, 16 Dec: "jb tk test chalu n ho tb tk timer mt chalu kro") */
function eh_mns_begin(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r) return eh_mns_err('Test not found.', 404);
    if ($r['status'] !== 'writing') return ['ok' => true, 'url' => eh_mns_url($r['id'])];
    if (!(int) $r['started']) {
        global $wpdb; $now = time();
        $wpdb->query($wpdb->prepare('UPDATE ' . eh_mns_table() . " SET started = %d, beat = %d WHERE id = %d AND started = 0", $now, $now, (int) $r['id']));
    }
    return ['ok' => true, 'url' => eh_mns_url($r['id'])];
}
/* pause: the student left the test page (closed, reloaded, went away). Resume: they pressed Resume Test; the clock runs again from here */
function eh_mns_pause_row($r) {
    if (!$r || $r['status'] !== 'writing' || !(int) $r['started'] || (int) ($r['paused'] ?? 0)) return $r;
    global $wpdb; $now = time();
    $wpdb->query($wpdb->prepare('UPDATE ' . eh_mns_table() . " SET paused = %d WHERE id = %d AND paused = 0 AND status = 'writing'", $now, (int) $r['id']));
    $r['paused'] = $now; return $r;
}
function eh_mns_pause(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r) return eh_mns_err('Test not found.', 404);
    eh_mns_pause_row($r); return ['ok' => true];
}
function eh_mns_resume(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r) return eh_mns_err('Test not found.', 404);
    if ($r['status'] !== 'writing' || !(int) $r['started']) return ['ok' => true, 'reload' => true];
    $p = (int) ($r['paused'] ?? 0);
    if ($p) {
        global $wpdb; $now = time(); $away = max(0, $now - $p);
        $wpdb->query($wpdb->prepare('UPDATE ' . eh_mns_table() . " SET psum = psum + %d, paused = 0, beat = %d WHERE id = %d AND paused = %d", $away, $now, (int) $r['id'], $p));
        $r = eh_mns_row((int) $r['id']);
    }
    $tm = eh_mns_times($r);
    return ['ok' => true, 'now' => time(), 'writeEnd' => $tm['write_end'], 'uploadEnd' => $tm['upload_end'], 'paused' => $tm['paused']];
}
function eh_mns_typing_url($r) { return add_query_arg('mains', (int) $r['id'], home_url('/typing/' . eh_mns_typing_slug() . '/')); }
function eh_mns_next_url($r) { return $r['mode'] === 'typing' && !(int) $r['typing_rid'] ? eh_mns_typing_url($r) : eh_mns_url($r['id']); }

function eh_mns_upload(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r) return eh_mns_err('Copy not found.', 404);
    if ($r['status'] !== 'writing') return eh_mns_err('This copy has already been submitted.');
    if (!(int) $r['started']) return eh_mns_err('Please begin the test first.');
    if ((int) ($r['paused'] ?? 0)) return eh_mns_err('Your test is paused. Please reload the page and press Resume Test.');
    $tm = eh_mns_times($r); if (time() > $tm['upload_end'] + 300) return eh_mns_err('Upload time is over.');
    $dir = eh_mns_dir(); if ($dir === '') return eh_mns_err('The server could not store the file. Please contact support.', 500);
    $k = preg_replace('/[^a-z0-9]/', '', strtolower((string) $q['k'])); $c = (int) $q['c']; $n = (int) $q['n'];
    if (strlen($k) < 8 || $n < 1 || $n > (int) ceil(EH_MNS_FILE_MAX / EH_MNS_CHUNK) || $c < 0 || $c >= $n) return eh_mns_err('Invalid upload.');
    $files = eh_mns_files($r);
    if (count($files) >= EH_MNS_FILES_MAX) return eh_mns_err('A copy can have at most ' . EH_MNS_FILES_MAX . ' files.');
    $body = $q->get_body(); $len = strlen($body);
    if ($len < 1 || $len > EH_MNS_CHUNK) return eh_mns_err('Invalid upload.');
    $tmp = $dir . '/tmp-' . (int) $r['id'] . '-' . $k . '.part';
    if ($c === 0) @unlink($tmp);
    elseif (!is_file($tmp) || filesize($tmp) !== $c * EH_MNS_CHUNK) return eh_mns_err('The upload broke off. Please choose the file again.', 409);
    clearstatcache();
    if (@file_put_contents($tmp, $body, FILE_APPEND) !== $len) return eh_mns_err('The server could not store the file.', 500);
    if ($c < $n - 1) return ['ok' => true, 'part' => $c];
    clearstatcache(); $size = filesize($tmp);
    $used = array_sum(array_map(function ($f) { return (int) $f['s']; }, $files));
    $kind = eh_mns_sniff($tmp);
    if (!$kind) { @unlink($tmp); return eh_mns_err('Upload only a PDF or photos (JPG, PNG, WEBP).'); }
    if ($size > EH_MNS_FILE_MAX || $used + $size > EH_MNS_TOTAL_MAX) { @unlink($tmp); return eh_mns_err('The file is too large.'); }
    $name = 'a' . (int) $r['id'] . '-' . strtolower(wp_generate_password(32, false, false)) . '.' . $kind[0];
    if (!@rename($tmp, $dir . '/' . $name)) { @unlink($tmp); return eh_mns_err('The server could not store the file.', 500); }
    $sec = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $q['sec'])); if (!in_array($sec, eh_mns_sec_keys($r), true)) $sec = '';
    $files[] = ['n' => mb_substr(sanitize_file_name((string) $q['name']), 0, 80), 'f' => $name, 's' => $size, 't' => $kind[1], 'at' => time(), 'sec' => $sec];
    global $wpdb; $wpdb->update(eh_mns_table(), ['files' => wp_json_encode($files)], ['id' => (int) $r['id']]);
    return ['ok' => true, 'done' => true, 'files' => eh_mns_files_public(array_merge($r, ['files' => wp_json_encode($files)]))];
}
function eh_mns_files_public($r) {
    $o = []; foreach (eh_mns_files($r) as $i => $f) $o[] = ['i' => $i, 'name' => $f['n'] ?: ('page-' . ($i + 1)), 'size' => (int) $f['s'], 'img' => strpos($f['t'], 'image/') === 0, 'url' => eh_mns_file_url($r, $i), 'sec' => (string) ($f['sec'] ?? '')];
    return $o;
}
function eh_mns_remove(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r || $r['status'] !== 'writing') return eh_mns_err('This copy can no longer be changed.');
    $files = eh_mns_files($r); $i = (int) $q['i']; if (!isset($files[$i])) return eh_mns_err('File not found.');
    @unlink(eh_mns_dir() . '/' . basename($files[$i]['f'])); array_splice($files, $i, 1);
    global $wpdb; $wpdb->update(eh_mns_table(), ['files' => wp_json_encode($files)], ['id' => (int) $r['id']]);
    $r['files'] = wp_json_encode($files);
    return ['ok' => true, 'files' => eh_mns_files_public($r)];
}
/* page order: file i goes one place up (live photos often come out of order) */
function eh_mns_move(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r || $r['status'] !== 'writing') return eh_mns_err('This copy can no longer be changed.');
    $files = eh_mns_files($r); $i = (int) $q['i']; if ($i < 1 || !isset($files[$i])) return eh_mns_err('File not found.');
    /* section-wise copy: a page moves up within its own section */
    $j = $i - 1; $sec = (string) ($files[$i]['sec'] ?? ''); while ($j >= 0 && (string) ($files[$j]['sec'] ?? '') !== $sec) $j--;
    if ($j < 0) return eh_mns_err('This is already the first page of this section.');
    [$files[$j], $files[$i]] = [$files[$i], $files[$j]];
    global $wpdb; $wpdb->update(eh_mns_table(), ['files' => wp_json_encode($files)], ['id' => (int) $r['id']]);
    $r['files'] = wp_json_encode($files);
    return ['ok' => true, 'files' => eh_mns_files_public($r)];
}
function eh_mns_submit(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r) return eh_mns_err('Copy not found.', 404);
    if ($r['status'] !== 'writing') return ['ok' => true, 'url' => eh_mns_url($r['id'])];
    if (!eh_mns_files($r)) return eh_mns_err('Please upload a PDF or photos of your copy first.');
    global $wpdb; $now = time();
    $wpdb->update(eh_mns_table(), ['status' => 'submitted', 'submitted' => $now], ['id' => (int) $r['id']]);
    $r['status'] = 'submitted'; $r['submitted'] = $now;
    eh_mns_notify($r);
    return ['ok' => true, 'url' => eh_mns_url($r['id'])];
}
/* typing result (wp_eh_results row) linked to an attempt; only the student's own result of the AHC typing test, taken after the attempt began */
function eh_mns_typing(WP_REST_Request $q) {
    $r = eh_mns_own((int) $q['a']); if (!$r || !in_array($r['mode'], ['typing', 'exam'], true)) return eh_mns_err('Test not found.', 404);
    if ((int) $r['typing_rid']) return ['ok' => true, 'url' => eh_mns_url($r['id'])];
    if ($r['mode'] === 'exam' && $r['status'] === 'writing') return eh_mns_err('Please submit your written copy first.');
    global $wpdb; $x = $wpdb->get_row($wpdb->prepare('SELECT id, user_id, exam, net, acc, pass, created FROM ' . eh_table() . ' WHERE id = %d', (int) $q['rid']), ARRAY_A);
    if (!$x || (int) $x['user_id'] !== get_current_user_id() || $x['exam'] !== eh_mns_typing_slug() || (new DateTime($x['created'], wp_timezone()))->getTimestamp() < (int) $r['started'] - 60) return eh_mns_err('Typing result not found.');
    $up = ['typing_rid' => (int) $x['id'], 'typing_net' => (int) $x['net'], 'typing_acc' => (float) $x['acc'], 'typing_pass' => (int) $x['net'] >= 25 ? 1 : 0, 'typing_at' => time()];
    if ($r['mode'] === 'typing') $up['status'] = 'done';
    $wpdb->update(eh_mns_table(), $up, ['id' => (int) $r['id']]);
    return ['ok' => true, 'url' => eh_mns_url($r['id'])];
}

/* typing page (?mains=<attempt>): the test's own ~500-word passage, time locked to 20 minutes */
function eh_mns_typing_cfg($id, $slug) {
    if ($slug !== eh_mns_typing_slug() || !is_user_logged_in()) return [];
    $r = eh_mns_own($id); if (!$r || !in_array($r['mode'], ['typing', 'exam'], true) || (int) $r['typing_rid']) return [];
    if ($r['mode'] === 'exam' && $r['status'] === 'writing') return [];
    $t = eh_mns_test($r['test']); $p = $t['typing'] ?? null; if (!$p) return [];
    return ['fixedPassage' => $p['id'], 'passages' => [$p], 'lockTime' => true, 'mains' => (int) $r['id'],
        'mainsApi' => esc_url_raw(rest_url('eh/v1/mns/typing')), 'mainsBack' => eh_mns_url($r['id']), 'mainsTitle' => $t['title']];
}
function eh_mns_typing_js() {
    return "(function(){var C=window.EH_TEST||{};if(!C.mains)return;var done=false;
document.addEventListener('eh:saved',function(e){var j=e.detail||{};if(done||!j.id)return;done=true;
fetch(C.mainsApi,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':C.nonce},body:JSON.stringify({a:C.mains,rid:j.id})}).then(function(r){return r.json()}).catch(function(){return{}}).then(function(k){
var b=document.createElement('div');b.className='eh-full-break';b.style.background='rgba(251,247,239,.94)';b.innerHTML='<div class=\"eh-fb-box\" style=\"border:1px solid #e7e0d3\"><span class=\"eh-fb-tag\" style=\"background:#fff1e6;color:#8a431f\">AHC Mains · '+(C.mainsTitle||'')+'</span><h2>टाइपिंग जमा हो गई ✓</h2><p>आपका पूरा परिणाम Mains पेज पर है।</p><a class=\"btn\" style=\"background:#e8590c;color:#fff;border-color:#e8590c\" href=\"'+((k&&k.url)||C.mainsBack)+'\">Mains परिणाम देखें →</a><p><a href=\"#\" style=\"color:#8a431f;font-weight:700\" data-x>यहीं गलतियाँ देखें</a></p></div>';document.body.appendChild(b);b.querySelector('[data-x]').addEventListener('click',function(ev){ev.preventDefault();b.parentNode.removeChild(b);});});});})();";
}

/* ---------- checking ---------- */
function eh_mns_sections($r) { $t = eh_mns_test($r['test']); return $t['sections'] ?? []; }
/* section-wise copy (16 Dec 2026): each uploaded page carries the section it answers (A, B, C1, C2, D); older pages have none */
function eh_mns_sec_keys($r) { return array_map(function ($s) { return strtoupper($s['k']); }, eh_mns_sections($r)); }
function eh_mns_sec_short($k) { return $k === 'C1' ? 'C(i)' : ($k === 'C2' ? 'C(ii)' : $k); }
function eh_mns_files_by_sec($r) {
    $g = ['' => []]; foreach (eh_mns_sec_keys($r) as $k) $g[$k] = [];
    foreach (eh_mns_files($r) as $i => $f) { $k = (string) ($f['sec'] ?? ''); if (!isset($g[$k])) $k = ''; $g[$k][$i] = $f; }
    return $g;
}
function eh_mns_sec_count_txt($r) {
    $o = []; foreach (eh_mns_files_by_sec($r) as $k => $l) if ($l) $o[] = ($k === '' ? 'बिना खण्ड' : eh_mns_sec_short($k)) . ' ' . count($l);
    return implode(' · ', $o);
}
/* marks array: [K => ['m' => float, 'c' => text], 'F' => overall text] */
function eh_mns_clean_marks($r, $in) {
    $o = []; $sum = 0;
    foreach (eh_mns_sections($r) as $s) {
        $k = $s['k']; $v = $in[$k] ?? [];
        $m = isset($v['m']) && $v['m'] !== '' ? max(0, min((float) $s['marks'], round((float) $v['m'] * 2) / 2)) : null;
        $o[$k] = ['m' => $m, 'c' => mb_substr(sanitize_textarea_field((string) ($v['c'] ?? '')), 0, 3000)];
        if ($m !== null) $sum += $m;
    }
    $o['F'] = mb_substr(sanitize_textarea_field((string) ($in['F'] ?? '')), 0, 4000);
    $o['G'] = mb_substr(sanitize_textarea_field((string) ($in['G'] ?? '')), 0, 4000); /* how to improve: the checker's guidance */
    return [$o, $sum];
}
/* $act: release = save and show to the student; save = keep as it is (a released copy stays released); unrelease = hide again */
function eh_mns_release($id, $marks, $by, $act = 'release') {
    $r = eh_mns_row($id); if (!$r || !in_array($r['status'], ['submitted', 'released'], true)) return false;
    [$m, $sum] = eh_mns_clean_marks($r, $marks);
    global $wpdb;
    $up = ['marks' => wp_json_encode($m, JSON_UNESCAPED_UNICODE), 'total' => $sum, 'checked_by' => (int) $by];
    if ($act === 'release') { $up['status'] = 'released'; if ($r['status'] !== 'released') $up['released'] = time(); }
    elseif ($act === 'unrelease') { $up['status'] = 'submitted'; $up['released'] = 0; }
    $wpdb->update(eh_mns_table(), $up, ['id' => (int) $id]);
    delete_transient('eh_mns_cnt');
    return true;
}

/* ---------- Telegram (owner only) ---------- */
function eh_mns_counts() {
    global $wpdb; $t = eh_mns_table();
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return [];
    return $wpdb->get_row("SELECT SUM(status='submitted') pend, SUM(status='submitted' AND draft<>'') drafted, SUM(status='submitted' AND tg_sent=0) unsent, SUM(status='released') rel,
        SUM(status='writing') running, COUNT(DISTINCT uid) ppl, SUM(typing_rid>0) typed, SUM(submitted >= " . (int) (new DateTime('today', wp_timezone()))->getTimestamp() . ") today FROM $t", ARRAY_A) ?: [];
}
function eh_mns_owner_ids() {
    if (!function_exists('eh_tgb_admins')) return [];
    return array_keys(array_filter(eh_tgb_admins(), function ($a) { return ($a['r'] ?? '') === 'owner'; }));
}
function eh_mns_notify($r) {
    if (!function_exists('eh_tgb_api')) return;
    $t = eh_mns_test($r['test']); $c = eh_mns_counts(); $u = get_userdata((int) $r['uid']);
    $txt = '✍️ <b>नई AHC Mains कॉपी</b>' . "\n" . esc_html(($t['title'] ?? $r['test']) . ' · ' . (eh_mns_modes()[$r['mode']] ?? $r['mode'])) . ' · ' . count(eh_mns_files($r)) . ' फ़ाइल' . (($sc = eh_mns_sec_count_txt($r)) ? ' (' . $sc . ')' : '') . "\nछात्र: " . esc_html($u ? $u->display_name : '-') . ' · #' . (int) $r['id'] . "\n\nजाँच बाकी: <b>" . (int) ($c['pend'] ?? 0) . '</b>';
    foreach (eh_mns_owner_ids() as $oid) eh_tgb_api('sendMessage', ['chat_id' => $oid, 'text' => $txt, 'parse_mode' => 'HTML', 'reply_markup' => ['inline_keyboard' => [[['text' => '✍️ Mains कॉपियाँ', 'callback_data' => 'mns']]]]]);
}
function eh_mns_bot_view() {
    $c = eh_mns_counts(); $n = function ($k) use ($c) { return (int) ($c[$k] ?? 0); };
    $txt = '✍️ <b>AHC Mains — कॉपियाँ</b>' . (function_exists('eh_mns_pay_check_txt') ? "\n" . eh_mns_pay_check_txt() . (function_exists('eh_mns_pay_stats') ? ' · बैच में: ' . eh_mns_pay_stats()['students'] : '') : '') . "\n\n📥 जाँच बाकी: <b>" . $n('pend') . '</b> (ड्राफ़्ट तैयार ' . $n('drafted') . ')'
        . "\n📨 अभी बॉट पर नहीं भेजी: " . $n('unsent') . "\n✅ रिज़ल्ट जारी: " . $n('rel') . "\n🟢 अभी लिख रहे: " . $n('running') . "\n⌨️ टाइपिंग दी: " . $n('typed') . "\n👤 कुल विद्यार्थी: " . $n('ppl') . "\n🗓 आज जमा: " . $n('today')
        . (function_exists('eh_xla_admins') ? "\n\n🔐 वेबसाइट एडमिन (WordPress): " . esc_html(implode(', ', array_column(eh_xla_admins(), 'email'))) . "\n🛠 Admin Panel: " . esc_html(eh_xla_url()) : '')
        . "\n\nड्राफ़्ट अंक भेजने का तरीका:\n<code>#mains 12\nA 24 | टिप्पणी\nB 22 | …\nC1 20 | …\nC2 19 | …\nD 31 | …\nF | पूरी कॉपी पर राय</code>\nजाँचना और जारी करना: Admin Panel (xlstudy.in/xl-admin) → कॉपियाँ → जाँचें, या ड्राफ़्ट के नीचे ✅ बटन।"
        . (function_exists('eh_mns_diag_txt') ? eh_mns_diag_txt() : '');
    $txt .= "\n\n🔒 सिर्फ़ बैच वाले (paid) टेस्ट दें: <b>" . (eh_mns_gate() ? 'चालू' : 'बंद') . '</b> · सेक्शन: <b>' . (eh_mns_public() ? 'सबको दिखता है' : 'सिर्फ़ एडमिन को') . '</b>';
    $kb = [];
    if ($n('unsent')) $kb[] = [['text' => '📥 नई कॉपियाँ यहाँ भेजो (' . $n('unsent') . ')', 'callback_data' => 'mns:send']];
    $kb[] = [['text' => eh_mns_gate() ? '🔓 ₹' . eh_mns_fee() . ' बैच gate बंद करो' : '💰 ₹' . eh_mns_fee() . ' बैच (paid) चालू करो', 'callback_data' => 'mns:gate:' . (eh_mns_gate() ? '0' : '1')]];
    $kb[] = [['text' => eh_mns_public() ? '🙈 सेक्शन सिर्फ़ एडमिन को' : '👁 सेक्शन सबको दिखाओ', 'callback_data' => 'mns:pub:' . (eh_mns_public() ? '0' : '1')]];
    $kb[] = [['text' => '🔄 Refresh', 'callback_data' => 'mns'], ['text' => '☰ Menu', 'callback_data' => 'menu']];
    return [$txt, ['inline_keyboard' => $kb]];
}
function eh_mns_send_file($chat, $path, $name, $mime, $caption) {
    $tok = function_exists('eh_tgb_token') ? eh_tgb_token() : ''; if ($tok === '' || !is_file($path)) return false;
    $b = '----ehm' . wp_generate_password(16, false); $body = '';
    foreach (['chat_id' => (string) $chat, 'caption' => $caption, 'parse_mode' => 'HTML'] as $k => $v) $body .= "--$b\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
    $body .= "--$b\r\nContent-Disposition: form-data; name=\"document\"; filename=\"$name\"\r\nContent-Type: $mime\r\n\r\n" . file_get_contents($path) . "\r\n--$b--\r\n";
    $res = wp_remote_post('https://api.telegram.org/bot' . $tok . '/sendDocument', ['timeout' => 60, 'headers' => ['Content-Type' => 'multipart/form-data; boundary=' . $b], 'body' => $body]);
    if (is_wp_error($res)) return false;
    $j = json_decode(wp_remote_retrieve_body($res), true); return !empty($j['ok']);
}
/* sends up to 2 unsent copies (all their files) to the owner's chat, oldest first */
function eh_mns_bot_send($chat) {
    global $wpdb; $t = eh_mns_table(); $dir = eh_mns_dir(); $sent = 0;
    foreach ($wpdb->get_results("SELECT * FROM $t WHERE status = 'submitted' AND tg_sent = 0 ORDER BY submitted ASC LIMIT 2", ARRAY_A) ?: [] as $r) {
        $ts = eh_mns_test($r['test']); $files = eh_mns_files($r); $u = get_userdata((int) $r['uid']);
        eh_tgb_api('sendMessage', ['chat_id' => $chat, 'parse_mode' => 'HTML', 'text' => '📄 <b>#mains ' . (int) $r['id'] . '</b> · ' . esc_html($ts['title'] ?? $r['test']) . ' · ' . esc_html(eh_mns_modes()[$r['mode']] ?? '') . "\nछात्र: " . esc_html($u ? $u->display_name : '-') . ' · ' . count($files) . ' फ़ाइल · जमा ' . esc_html(wp_date('d M, h:i A', (int) $r['submitted']))]);
        $ok = true;
        foreach ($files as $i => $f) $ok = eh_mns_send_file($chat, $dir . '/' . basename($f['f']), 'mains-' . (int) $r['id'] . '-' . ($i + 1) . '.' . pathinfo($f['f'], PATHINFO_EXTENSION), $f['t'], '#mains ' . (int) $r['id'] . ' · ' . ($i + 1) . '/' . count($files)) && $ok;
        if ($ok) { $wpdb->update($t, ['tg_sent' => 1], ['id' => (int) $r['id']]); $sent++; }
    }
    return $sent;
}
/* "#mains <id>" message from the owner: section lines become a draft (merged with any earlier draft); nothing reaches the student */
function eh_mns_bot_draft($txt) {
    if (!preg_match('/^#mains\s+(\d+)/u', $txt, $m)) return ['⚠️ पहली लाइन <code>#mains &lt;नंबर&gt;</code> होनी चाहिए।', null];
    $r = eh_mns_row((int) $m[1]); if (!$r) return ['⚠️ #mains ' . (int) $m[1] . ' नहीं मिली।', null];
    $d = eh_mns_json($r['draft']); $secs = []; foreach (eh_mns_sections($r) as $s) $secs[strtoupper($s['k'])] = $s;
    $lines = preg_split('/\R/u', $txt); array_shift($lines); $cur = null; $got = 0;
    foreach ($lines as $ln) {
        $ln = trim($ln); if ($ln === '') continue;
        if (preg_match('/^(C1|C2|A|B|D)\s*[:.)-]?\s*([0-9]+(?:\.[0-9]+)?)\s*(?:\/\s*[0-9]+)?\s*(?:[|:\-–]\s*)?(.*)$/u', $ln, $x) && isset($secs[$x[1]])) {
            $cur = $x[1]; $d[$cur] = ['m' => (float) $x[2], 'c' => trim($x[3])]; $got++;
        } elseif (preg_match('/^F\s*[|:\-–]?\s*(.*)$/u', $ln, $x)) { $cur = 'F'; $d['F'] = trim($x[1]); $got++; }
        elseif ($cur === 'F') $d['F'] .= "\n" . $ln;
        elseif ($cur) $d[$cur]['c'] = trim(($d[$cur]['c'] ?? '') . "\n" . $ln);
    }
    if (!$got) return ['⚠️ कोई अंक-लाइन नहीं मिली। जैसे: <code>A 24 | टिप्पणी</code>', null];
    [$clean, $sum] = eh_mns_clean_marks($r, $d);
    global $wpdb; $wpdb->update(eh_mns_table(), ['draft' => wp_json_encode($clean, JSON_UNESCAPED_UNICODE)], ['id' => (int) $r['id']]);
    $o = '📝 <b>#mains ' . (int) $r['id'] . ' — ड्राफ़्ट सेव</b> (विद्यार्थी को अभी नहीं दिखेगा)' . "\n<pre>";
    foreach ($secs as $k => $s) $o .= str_pad($k, 3) . str_pad($clean[$k]['m'] === null ? '-' : (string) $clean[$k]['m'], 5, ' ', STR_PAD_LEFT) . ' / ' . $s['marks'] . "\n";
    $o .= 'कुल ' . $sum . ' / ' . eh_mns_total_marks(eh_mns_test($r['test'])) . '</pre>';
    $kb = ['inline_keyboard' => [[['text' => '✅ यही अंक जारी करो', 'callback_data' => 'mns:rel:' . (int) $r['id']]], [['text' => '✍️ Mains कॉपियाँ', 'callback_data' => 'mns']]]];
    return [$o, $kb];
}
/* bot button handler; returns [text, keyboard, note] */
function eh_mns_bot_cb($data, $chat, $uid) {
    if ($data === 'mns') { [$t, $k] = eh_mns_bot_view(); return [$t, $k, '']; }
    if ($data === 'mns:send') {
        $n = eh_mns_bot_send($chat); [$t, $k] = eh_mns_bot_view();
        return [$t . "\n\n" . ($n ? '📨 ' . $n . ' कॉपी ऊपर भेजी।' : '⚠️ कोई कॉपी नहीं भेज पाए।'), $k, ''];
    }
    /* owner switches, same options as Admin Panel / WP admin */
    if (preg_match('/^mns:(gate|pub):([01])$/', $data, $m)) {
        update_option($m[1] === 'gate' ? 'eh_mns_gate' : 'eh_mns_public', $m[2], false);
        [$t, $k] = eh_mns_bot_view();
        return [$t . "\n\n✅ " . ($m[1] === 'gate' ? 'बैच gate ' : 'सेक्शन ') . ($m[2] === '1' ? 'चालू' : 'बंद') . ' कर दिया।', $k, 'सेव हो गया'];
    }
    if (preg_match('/^mns:rel:(\d+)$/', $data, $m)) {
        $r = eh_mns_row((int) $m[1]); $d = $r ? eh_mns_json($r['draft']) : [];
        if (!$r || !$d) return ['⚠️ ड्राफ़्ट नहीं मिला।', null, ''];
        if ($r['status'] === 'released') return ['ℹ️ #mains ' . (int) $r['id'] . ' का रिज़ल्ट पहले से जारी है।', null, ''];
        $flat = []; foreach ($d as $k => $v) $flat[$k] = $v;
        eh_mns_release((int) $r['id'], $flat, 0, 'release');
        $r = eh_mns_row((int) $r['id']);
        return ['✅ <b>#mains ' . (int) $r['id'] . ' का रिज़ल्ट जारी</b>' . "\nकुल " . (float) $r['total'] . ' / ' . eh_mns_total_marks(eh_mns_test($r['test'])), ['inline_keyboard' => [[['text' => '✍️ Mains कॉपियाँ', 'callback_data' => 'mns']]]], 'जारी कर दिया'];
    }
    return ['', null, ''];
}

/* ---------- WP admin ---------- */
add_action('admin_menu', function () {
    add_submenu_page('eh-settings', 'AHC Mains', 'AHC Mains', 'manage_options', 'eh-mns', 'eh_mns_admin_page');
}, 30);
add_action('admin_post_eh_mns_save', function () {
    if (!current_user_can('manage_options')) wp_die('No');
    $id = (int) ($_POST['a'] ?? 0); check_admin_referer('eh_mns_save_' . $id);
    $in = (array) wp_unslash($_POST['mk'] ?? []); $go = sanitize_key($_POST['go'] ?? 'save');
    eh_mns_release($id, $in, get_current_user_id(), in_array($go, ['release', 'unrelease'], true) ? $go : 'save');
    wp_safe_redirect(admin_url('admin.php?page=eh-mns&a=' . $id . '&saved=' . $go)); exit;
});
add_action('admin_post_eh_mns_settings', function () {
    if (!current_user_can('manage_options')) wp_die('No');
    check_admin_referer('eh_mns_settings');
    update_option('eh_mns_public', !empty($_POST['public']) ? '1' : '0', false);
    update_option('eh_mns_gate', !empty($_POST['gate']) ? '1' : '0', false);
    $hid = array_values(array_intersect(array_map('sanitize_key', (array) ($_POST['hidden'] ?? [])), array_column(eh_mns_tests(true), 'id')));
    update_option('eh_mns_hidden', $hid, false);
    $paid = trim((string) ($_POST['paid'] ?? ''));
    if ($paid !== '') foreach (preg_split('/[\s,]+/', $paid) as $e) { $u = get_user_by('email', sanitize_email($e)); if ($u) update_user_meta($u->ID, 'eh_mns_paid', 1); }
    wp_safe_redirect(admin_url('admin.php?page=eh-mns&saved=settings')); exit;
});
function eh_mns_admin_page() {
    if (!current_user_can('manage_options')) return;
    global $wpdb; $t = eh_mns_table();
    if (!empty($_GET['a'])) { eh_mns_admin_review((int) $_GET['a']); return; }
    $st = sanitize_key($_GET['st'] ?? 'submitted');
    $where = $st === 'all' ? '1=1' : $wpdb->prepare('status = %s', $st);
    $rows = array_map('eh_mns_tick', $wpdb->get_results("SELECT * FROM $t WHERE $where ORDER BY (status='submitted') DESC, submitted ASC, id DESC LIMIT 300", ARRAY_A) ?: []);
    $c = eh_mns_counts(); ?>
<div class="wrap"><h1>AHC Mains — कॉपियाँ और रिज़ल्ट</h1>
<?php if (!empty($_GET['saved']) && strpos((string) $_GET['saved'], 'pay') !== 0) echo '<div class="notice notice-success"><p>सेव हो गया।</p></div>'; ?>
<p>जाँच बाकी: <b><?php echo (int) ($c['pend'] ?? 0); ?></b> · ड्राफ़्ट तैयार: <?php echo (int) ($c['drafted'] ?? 0); ?> · जारी: <?php echo (int) ($c['rel'] ?? 0); ?> · अभी लिख रहे: <?php echo (int) ($c['running'] ?? 0); ?> · विद्यार्थी: <?php echo (int) ($c['ppl'] ?? 0); ?> · पेज: <a href="<?php echo esc_url(eh_mns_url()); ?>" target="_blank"><?php echo esc_html(eh_mns_url()); ?></a></p>
<p><?php foreach (['submitted' => 'जाँच बाकी', 'released' => 'जारी', 'writing' => 'चल रहे', 'done' => 'सिर्फ़ टाइपिंग', 'expired' => 'समय खत्म', 'all' => 'सब'] as $k => $l) echo '<a class="button' . ($k === $st ? ' button-primary' : '') . '" href="' . esc_url(admin_url('admin.php?page=eh-mns&st=' . $k)) . '">' . esc_html($l) . '</a> '; ?></p>
<table class="widefat striped"><thead><tr><th>#</th><th>विद्यार्थी</th><th>टेस्ट</th><th>मोड</th><th>जमा</th><th>फ़ाइल</th><th>टाइपिंग</th><th>स्थिति</th><th>अंक</th><th></th></tr></thead><tbody>
<?php if (!$rows) echo '<tr><td colspan="10">कुछ नहीं।</td></tr>';
foreach ($rows as $r) { $u = get_userdata((int) $r['uid']); $ts = eh_mns_test($r['test']); ?>
<tr><td><?php echo (int) $r['id']; ?></td><td><?php echo esc_html($u ? $u->display_name : '-'); ?><br><small><?php echo esc_html($u ? $u->user_email : ''); ?></small></td>
<td><?php echo esc_html($ts['title'] ?? $r['test']); ?></td><td><?php echo esc_html(eh_mns_modes()[$r['mode']] ?? $r['mode']); ?></td>
<td><?php echo $r['submitted'] ? esc_html(wp_date('d M, h:i A', (int) $r['submitted'])) : '-'; ?></td><td><?php echo count(eh_mns_files($r)); ?></td>
<td><?php echo (int) $r['typing_rid'] ? (int) $r['typing_net'] . ' WPM' : '-'; ?></td>
<td><?php echo esc_html(eh_mns_status_label($r)); echo $r['draft'] && $r['status'] === 'submitted' ? ' · <b>ड्राफ़्ट तैयार</b>' : ''; ?></td>
<td><?php echo $r['status'] === 'released' ? esc_html((float) $r['total']) : '-'; ?></td>
<td><?php if ($r['mode'] !== 'typing') echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=eh-mns&a=' . (int) $r['id'])) . '">' . ($r['status'] === 'released' ? 'देखें' : 'जाँचें') . '</a>'; ?></td></tr>
<?php } ?></tbody></table>
<h2 style="margin-top:28px">सेटिंग</h2>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php wp_nonce_field('eh_mns_settings'); ?><input type="hidden" name="action" value="eh_mns_settings">
<p><label><input type="checkbox" name="public" value="1" <?php checked(eh_mns_public()); ?>> सेक्शन सबको दिखाएँ (होम पेज बटन और पट्टी समेत)</label> <small>(बंद होने पर पेज सिर्फ़ एडमिन को दिखता है, बाकी सबको 404।)</small></p>
<p><label><input type="checkbox" name="gate" value="1" <?php checked(eh_mns_gate()); ?>> सिर्फ़ बैच वाले (paid) विद्यार्थी टेस्ट दे सकें</label> <small>(बंद होने पर हर लॉगिन यूज़र टेस्ट दे सकता है। चालू होने पर बाकी को फ़ीस भरकर बैच में जुड़ने का बटन दिखेगा।)</small></p>
<p>बैच में जोड़ें (ईमेल, कॉमा से अलग):<br><textarea name="paid" rows="2" cols="70"></textarea></p>
<p>छिपे टेस्ट (वेबसाइट पर नहीं दिखेंगे, डेटा बना रहेगा):<br><?php foreach (eh_mns_tests(true) as $x) echo '<label style="margin-right:14px"><input type="checkbox" name="hidden[]" value="' . esc_attr($x['id']) . '" ' . checked(in_array($x['id'], eh_mns_hidden(), true), true, false) . '> ' . esc_html($x['title']) . '</label>'; ?></p>
<p><button class="button button-primary">सेव करें</button></p></form>
<?php if (function_exists('eh_mns_pay_admin')) eh_mns_pay_admin(); ?>
<p><small>फ़ाइलें यहाँ रखी हैं: <code><?php echo esc_html(eh_mns_dir()); ?></code></small></p></div>
<?php }
function eh_mns_admin_review($id) {
    $r = eh_mns_row($id); if (!$r) { echo '<div class="wrap"><p>नहीं मिला।</p></div>'; return; }
    $ts = eh_mns_test($r['test']); $u = get_userdata((int) $r['uid']); $mk = eh_mns_json($r['marks']); $dr = eh_mns_json($r['draft']);
    $use = $mk ?: $dr; $fromDraft = !$mk && $dr; ?>
<div class="wrap"><p><a href="<?php echo esc_url(admin_url('admin.php?page=eh-mns')); ?>">← सब कॉपियाँ</a></p>
<h1>#<?php echo (int) $r['id']; ?> · <?php echo esc_html(($ts['title'] ?? $r['test']) . ' · ' . ($u ? $u->display_name : '-')); ?></h1>
<?php if (!empty($_GET['saved'])) echo '<div class="notice notice-success"><p>' . ($_GET['saved'] === 'release' ? 'रिज़ल्ट जारी हो गया, विद्यार्थी को अब दिखेगा।' : 'सेव हो गया।') . '</p></div>'; ?>
<p>मोड: <?php echo esc_html(eh_mns_modes()[$r['mode']] ?? ''); ?> · स्थिति: <b><?php echo esc_html(eh_mns_status_label($r)); ?></b> · जमा: <?php echo $r['submitted'] ? esc_html(wp_date('d M Y, h:i A', (int) $r['submitted'])) : '-'; ?>
<?php if ((int) $r['typing_rid']) echo ' · टाइपिंग: <b>' . (int) $r['typing_net'] . ' WPM</b>, ' . esc_html((float) $r['typing_acc']) . '% सटीक'; ?></p>
<h2>कॉपी (<?php echo count(eh_mns_files($r)); ?> फ़ाइल)</h2>
<p><?php foreach (eh_mns_files($r) as $i => $f) echo '<a class="button" target="_blank" href="' . esc_url(eh_mns_file_url($r, $i)) . '">' . ($i + 1) . '. ' . (!empty($f['sec']) ? esc_html('खण्ड ' . eh_mns_sec_short($f['sec'])) . ' · ' : '') . esc_html(strpos($f['t'], 'pdf') ? 'PDF' : 'फ़ोटो') . ' · ' . esc_html(size_format($f['s'])) . '</a> '; ?></p>
<div style="display:flex;flex-wrap:wrap;gap:8px"><?php foreach (eh_mns_files($r) as $i => $f) if (strpos($f['t'], 'image/') === 0) echo '<a target="_blank" href="' . esc_url(eh_mns_file_url($r, $i)) . '"><img src="' . esc_url(eh_mns_file_url($r, $i)) . '" style="height:180px;border:1px solid #ccc"></a>'; ?></div>
<h2>अंक और टिप्पणी <?php if ($fromDraft) echo '<span style="background:#fff3cd;padding:2px 8px;border-radius:4px;font-size:13px">ड्राफ़्ट से भरा है, जाँचकर जारी करें</span>'; ?></h2>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php wp_nonce_field('eh_mns_save_' . (int) $r['id']); ?><input type="hidden" name="action" value="eh_mns_save"><input type="hidden" name="a" value="<?php echo (int) $r['id']; ?>">
<table class="form-table"><?php foreach (eh_mns_sections($r) as $s) { $v = $use[$s['k']] ?? []; ?>
<tr><th><?php echo esc_html($s['name']); ?><br><small>अधिकतम <?php echo (float) $s['marks']; ?></small></th><td>
<input type="number" step="0.5" min="0" max="<?php echo (float) $s['marks']; ?>" name="mk[<?php echo esc_attr($s['k']); ?>][m]" value="<?php echo isset($v['m']) && $v['m'] !== null ? esc_attr($v['m']) : ''; ?>" style="width:90px"> / <?php echo (float) $s['marks']; ?><br>
<textarea name="mk[<?php echo esc_attr($s['k']); ?>][c]" rows="3" cols="90" placeholder="इस खण्ड पर टिप्पणी"><?php echo esc_textarea($v['c'] ?? ''); ?></textarea>
<details><summary>प्रश्न और मॉडल उत्तर</summary><div style="max-width:900px;background:#fff;border:1px solid #ddd;padding:10px"><?php echo wp_kses_post($s['q']); ?><hr><?php echo wp_kses_post($s['model']); ?></div></details></td></tr>
<?php } ?>
<tr><th>पूरी कॉपी पर राय</th><td><textarea name="mk[F]" rows="4" cols="90"><?php echo esc_textarea($use['F'] ?? ''); ?></textarea></td></tr></table>
<p><button class="button" name="go" value="save">सेव (विद्यार्थी को नहीं दिखेगा)</button> <button class="button button-primary" name="go" value="release" onclick="return confirm('अंक जारी करें? विद्यार्थी को दिखने लगेंगे।')">सेव करके रिज़ल्ट जारी करें</button>
<?php if ($r['status'] === 'released') echo ' <button class="button" name="go" value="unrelease">रिज़ल्ट वापस लें</button>'; ?></p></form></div>
<?php }

/* "copies received, checking started" mail (owner, 21 Dec). Sent only by hand (wp eval), never by cron.
   eh_mns_copies_mail('to@x', 'Name' or '', 1|2) → true or error text. Poster: assets/mail/mns-copies.jpg */
function eh_mns_copies_mail($to, $name = '', $acct = 1) {
    if (!function_exists('eh_stm_mail_opt') || !is_email($to)) return 'bad';
    $o = eh_stm_mail_opt(); if ($acct == 2) { $o['from'] = $o['from2']; $o['pass'] = $o['pass2']; }
    if (!$o['from'] || !$o['pass']) return 'Mail settings खाली हैं';
    require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php'; require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php'; require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
    $m = new PHPMailer\PHPMailer\PHPMailer(true); $img = EH_DIR . '/assets/mail/mns-copies.jpg';
    $hi = 'नमस्ते' . ($name !== '' ? ' ' . $name : '') . ',';
    $p1 = 'आपकी AHC RO/ARO Mains कॉपियाँ हमें मिलने लगी हैं, और हमारी मेंटरशिप टीम ने कॉपी जाँच का काम शुरू कर दिया है।';
    $p2 = 'जाँच पूरी होने पर आपका रिज़ल्ट साइट पर उसी टेस्ट में दिखेगा। अपनी कॉपी का स्टेटस xlstudy.in/ahc-mains पर My Tests में देख सकते हैं।';
    try {
        $m->isSMTP(); $m->Host = 'smtp.gmail.com'; $m->SMTPAuth = true; $m->Username = $o['from']; $m->Password = str_replace(' ', '', $o['pass']);
        $m->SMTPSecure = 'tls'; $m->Port = 587; $m->Timeout = 20; $m->CharSet = 'UTF-8';
        $m->setFrom($o['from'], 'Team XL Study'); $m->addReplyTo($o['from'], 'Team XL Study'); $m->addAddress($to, $name);
        $m->Subject = 'आपकी AHC Mains कॉपी हमें मिल गई है · जाँच शुरू';
        $m->addEmbeddedImage($img, 'poster', 'AHC_Mains_Copies_Received.jpg', 'base64', 'image/jpeg');
        $m->addAttachment($img, 'AHC_Mains_Copies_Received.jpg', 'base64', 'image/jpeg');
        $e = function ($s) { return esc_html($s); };
        $m->isHTML(true);
        $m->Body = '<div style="font-family:Arial,sans-serif;font-size:16px;line-height:1.6;color:#1c140d;max-width:600px">'
            . '<p>' . $e($hi) . '</p><p>' . $e($p1) . '</p><p>' . $e($p2) . '</p>'
            . '<p><img src="cid:poster" alt="Team XL Study" style="width:100%;max-width:600px;border-radius:12px"></p><p><b>Team XL Study</b></p></div>';
        $m->AltBody = "$hi\n\n$p1\n\n$p2\n\nTeam XL Study";
        $m->send(); return true;
    } catch (\Throwable $x) { return $m->ErrorInfo ?: $x->getMessage(); }
}
