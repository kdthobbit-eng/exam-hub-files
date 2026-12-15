<?php
/* इलाहाबाद हाई कोर्ट RO/ARO — response sheet से अंक और रैंक (/ahc-ro-aro-rank/).
 * Candidate अपनी TCS iON (digialm) response sheet का लिंक देता है (सिर्फ़ लिंक, फ़ाइल नहीं — user का फ़ैसला).
 * Answer key admin पेज (UPSSSC Alert → HC RO Rank) से डलती है; Question ID हर शिफ़्ट में अलग होते हैं,
 * इसलिए एक ही key सारी शिफ़्टों के लिए काम करती है. Roll no सेव नहीं होता, सिर्फ़ hash (दोबारा डालने पर पुरानी एंट्री बदलती है).
 * 14 Dec 2026 से (owner का फ़ैसला) शीट पर लिखा उम्मीदवार का नाम सेव होता है; सिर्फ़ admin (WP admin, Telegram bot, Mini App) को दिखता है,
 * उम्मीदवारों को कभी नहीं. इससे पहले की शीटों का नाम नहीं भरा गया. Privacy Policy (inc/info.php) में लिखा है. */
if (!defined('ABSPATH')) exit;

define('EH_HCR_VER', '2');
define('EH_HCR_SLUG', 'ahc-ro-aro-rank');

function eh_hcr_table() { global $wpdb; return $wpdb->prefix . 'eh_hcrank'; }

function eh_hcr_cfg() {
    $c = get_option('eh_hcr_cfg', []);
    if (!is_array($c)) $c = [];
    return array_merge(['plus' => 1, 'minus' => 0, 'note' => ''], $c);
}
function eh_hcr_cats() { return ['UR' => 'General (UR)', 'OBC' => 'OBC', 'SC' => 'SC', 'ST' => 'ST', 'EWS' => 'EWS']; }
function eh_hcr_posts() { return ['RO' => 'Review Officer (RO)', 'ARO' => 'Asst. Review Officer (ARO)', 'CA' => 'Computer Assistant', 'X' => 'More than one / prefer not to say']; }

add_action('init', function () {
    add_rewrite_rule('^' . EH_HCR_SLUG . '/?$', 'index.php?eh_hcr=1', 'top');
    add_rewrite_rule('^hc-ro-rank/?$', 'index.php?eh_hcr=1', 'top');
    if (get_option('eh_hcr_rw') !== EH_HCR_VER) { flush_rewrite_rules(false); update_option('eh_hcr_rw', EH_HCR_VER); }

    if (get_option('eh_hcr_db') === EH_HCR_VER) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = eh_hcr_table();
    $c = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        rh char(40) NOT NULL DEFAULT '',
        shift varchar(80) NOT NULL DEFAULT '',
        cat varchar(8) NOT NULL DEFAULT '',
        post varchar(8) NOT NULL DEFAULT '',
        name varchar(120) NOT NULL DEFAULT '',
        src varchar(8) NOT NULL DEFAULT '',
        resp longtext NOT NULL,
        score decimal(8,2) NOT NULL DEFAULT 0,
        cor smallint(5) NOT NULL DEFAULT 0,
        wrg smallint(5) NOT NULL DEFAULT 0,
        att smallint(5) NOT NULL DEFAULT 0,
        keyed smallint(5) NOT NULL DEFAULT 0,
        created datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
        updated datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
        PRIMARY KEY  (id),
        UNIQUE KEY rh (rh),
        KEY shift (shift),
        KEY score (score)
    ) $c;");
    update_option('eh_hcr_db', EH_HCR_VER);
});
add_filter('query_vars', function ($v) { $v[] = 'eh_hcr'; return $v; });
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_hcr') ? true : $pre; });
add_filter('pre_get_document_title', function ($t) {
    return get_query_var('eh_hcr') ? 'Allahabad High Court RO/ARO Answer Key 2026 and Rank Checker — ' . eh_opt('brand') : $t;
}, 10000);

add_action('template_redirect', function () {
    if (!get_query_var('eh_hcr')) return;
    global $wp_query;
    $wp_query->is_404 = false; $wp_query->is_home = false; $wp_query->is_page = false; $wp_query->is_singular = false;
    status_header(200);
    include EH_DIR . '/templates/hc-rank.php';
    exit;
}, 0);

/* ---------- answer key ---------- */

/* HC RO/ARO 2026 ran on 8, 9 and 10 Dec 2026, two shifts a day (owner, 14 Dec). Map the sheet's date + time to "8 Dec · Shift 1"; anything else keeps its raw text. */
function eh_hcr_shift_label($date, $time) {
    $d = trim($date . ' ' . $time); $day = 0;
    if (preg_match('/\b(0?[89]|10)\s*[\/\-.]\s*12\s*[\/\-.]\s*(2026|26)\b/', $d, $m)) $day = (int) $m[1];
    elseif (preg_match('/\b(0?[89]|10)\s*[\-\s]?\s*dec(?:ember)?[a-z]*[\s,\-]*(2026|26)\b/i', $d, $m)) $day = (int) $m[1];
    if (!$day) return '';
    $hr = -1;
    if (preg_match('/\b(\d{1,2})[:.](\d{2})\s*([ap])\.?m/i', $time ?: $d, $t)) { $hr = (int) $t[1] % 12; if (strtolower($t[3]) === 'p') $hr += 12; }
    elseif (preg_match('/\b(\d{1,2})[:.](\d{2})\b/', $time ?: $d, $t)) $hr = (int) $t[1];
    if ($hr < 0) return $day . ' Dec';
    return $day . ' Dec · Shift ' . ($hr < 12 ? 1 : 2);
}

/* official key pasted by admin: qid => ['o' => [option ids]] | ['n' => option number] | ['b' => 1] bonus | ['d' => 1] dropped */
function eh_hcr_key() { $k = get_option('eh_hcr_key', []); return is_array($k) ? $k : []; }
/* key read from response sheets that mark the right option: qid => [optid => count] */
function eh_hcr_autokey() { $k = get_option('eh_hcr_autokey', []); return is_array($k) ? $k : []; }

/* qid => key entry; the official key wins, otherwise the option most sheets mark as right */
function eh_hcr_effective_key() {
    $key = eh_hcr_key();
    foreach (eh_hcr_autokey() as $q => $votes) {
        if (isset($key[$q]) || !is_array($votes) || !$votes) continue;
        arsort($votes);
        $key[$q] = ['o' => [(string) array_key_first($votes)], 'auto' => 1];
    }
    return $key;
}

/* text pasted from the answer key PDF: one question per line — "QuestionID OptionID [OptionID…]",
 * "QuestionID #2" (option number), "QuestionID B" (bonus to all), "QuestionID D" (dropped) */
function eh_hcr_parse_key_text($txt) {
    $out = []; $bad = 0;
    foreach (preg_split('/\R/u', (string) $txt) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        preg_match_all('/\d{5,}/', $line, $m);
        $nums = $m[0];
        if (!$nums) { $bad++; continue; }
        $q = ltrim($nums[0], '0') ?: '0';
        $rest = trim(substr($line, strpos($line, $nums[0]) + strlen($nums[0])));
        if (preg_match('/\b(bonus|b)\b/i', $rest)) { $out[$q] = ['b' => 1]; continue; }
        if (preg_match('/\b(drop|dropped|d|delete|deleted)\b/i', $rest)) { $out[$q] = ['d' => 1]; continue; }
        if (count($nums) > 1) { $out[$q] = ['o' => array_values(array_unique(array_map(function ($x) { return ltrim($x, '0'); }, array_slice($nums, 1))))]; continue; }
        if (preg_match('/(?:^|[\s,#:|-])([1-4])(?:\s*$|[\s,])/', $rest, $mm)) { $out[$q] = ['n' => (int) $mm[1]]; continue; }
        $bad++;
    }
    return [$out, $bad];
}

/* ---------- response sheet reader (TCS iON / digialm) ---------- */

function eh_hcr_clean_text($s) {
    $s = html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = str_replace("\xC2\xA0", ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/* returns ['info' => [...], 'sections' => [names], 'qs' => [[qid, opts[], chosen_no, chosen_id, right_no, sec, status]]] or WP_Error */
function eh_hcr_parse_sheet($html) {
    $html = (string) $html;
    if (strlen($html) < 500) return new WP_Error('hcr_empty', 'The page is empty or incomplete.');
    $html = preg_replace('#<(script|style|noscript)\b.*?</\1>#is', '', $html);
    /* images become text markers, e.g. " [img:tick] ", because some sheets show the chosen option only by an icon */
    $html = preg_replace_callback('#<img\b[^>]*>#i', function ($m) {
        $n = preg_match('#\bsrc\s*=\s*["\']?([^"\'\s>]+)#i', $m[0], $sm) ? strtolower(preg_replace('/\.[a-z0-9]+$/i', '', basename(parse_url($sm[1], PHP_URL_PATH) ?: ''))) : '';
        $n = preg_replace('/[^a-z0-9_-]/', '', mb_substr($n, 0, 24));
        return $n !== '' && !preg_match('/^[0-9a-f_-]{12,}$/', $n) ? " [img:$n] " : ' ';
    }, $html);

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT);
    libxml_clear_errors();
    $xp = new DOMXPath($dom);

    /* candidate details: two-cell rows "Label | Value" */
    $info = [];
    foreach ($xp->query('//tr') as $tr) {
        $tds = $xp->query('./td|./th', $tr);
        if ($tds->length !== 2) continue;
        $label = rtrim(eh_hcr_clean_text($tds->item(0)->textContent), " :");
        $val = eh_hcr_clean_text($tds->item(1)->textContent);
        if ($label === '' || mb_strlen($label) > 40 || isset($info[$label])) continue;
        $info[$label] = $val;
    }

    $qs = []; $sections = [];
    $diag = ['labels' => [], 'chosen' => [], 'classes' => [], 'sample' => [], 'imgs' => []];
    if (preg_match_all('/\[img:([a-z0-9_-]+)\]/', $html, $im)) foreach (array_count_values($im[1]) as $k => $v) if (count($diag['imgs']) < 15) $diag['imgs'][$k] = $v;
    foreach ($xp->query('//*[contains(@class, "Ans") or contains(@class, "ans") or contains(@class, "chosen") or contains(@class, "Chosen")]') as $n) {
        $c = mb_substr(preg_replace('/\s+/', ' ', trim($n->getAttribute('class'))), 0, 40);
        $diag['classes'][$c] = ($diag['classes'][$c] ?? 0) + 1;
        if (count($diag['classes']) > 20) break;
    }
    $menus = $xp->query('//table[contains(concat(" ", normalize-space(@class), " "), " menu-tbl ")]');
    foreach ($menus as $menu) {
        $f = [];
        foreach ($xp->query('.//tr', $menu) as $tr) {
            $tds = $xp->query('./td', $tr);
            if ($tds->length < 2) continue;
            $f[rtrim(eh_hcr_clean_text($tds->item(0)->textContent), " :")] = eh_hcr_clean_text($tds->item(1)->textContent);
        }
        $q = eh_hcr_field($f, ['Question ID', 'QuestionID', 'Question Id']);
        if (!preg_match('/^\d{3,}$/', (string) $q)) continue;
        $opts = [];
        for ($i = 1; $i <= 6; $i++) { $o = eh_hcr_field($f, ["Option $i ID", "Option $i Id"]); if ($o !== null && preg_match('/^\d+$/', $o)) $opts[$i] = $o; }

        /* question block that holds this menu table: right option is marked with class rightAns */
        $right = 0; $sec = '';
        $blk = $xp->query('ancestor::*[contains(@class, "question-pnl") or contains(@class, "questionPnlTbl")][1]', $menu)->item(0);
        if ($blk) {
            $ra = $xp->query('.//*[contains(@class, "rightAns")]', $blk)->item(0);
            if ($ra && preg_match('/^(?:\s*\[img:[^\]]*\])*\s*([1-6])\s*[.)]/u', eh_hcr_clean_text($ra->textContent), $mm)) $right = (int) $mm[1];
        }
        $chosen = eh_hcr_field($f, ['Chosen Option', 'Chosen option', 'Chosen Option ID', 'Your Answer', 'Answer Given', 'Candidate Response', 'Response', 'Marked Option', 'Selected Option']);
        /* fallback 1: "Chosen Option : 3" anywhere in this question's text (one-cell rows, other places) */
        $btxt = $blk ? eh_hcr_clean_text($blk->textContent) : eh_hcr_clean_text($menu->textContent);
        if (($chosen === null || $chosen === '') && preg_match('/(?:Chosen|Selected|Marked)\s*Option(?:\s*ID)?\s*[:\-]?\s*(\d+|--|-)/i', $btxt, $cm2)) $chosen = $cm2[1];
        /* fallback 2: an option row carrying an icon other than the plain right/wrong marks */
        if (($chosen === null || $chosen === '') && $blk) {
            foreach ($xp->query('.//*[contains(@class, "rightAns") or contains(@class, "wrngAns")]', $blk) as $oc) {
                $t = eh_hcr_clean_text($oc->textContent);
                if (preg_match('/\[img:[^\]]*(chos|select|mark|attempt|your|cand|ans_c|tick_b|blue)[^\]]*\]/i', $t) && preg_match('/(?:^|\])\s*([1-6])\s*[.)]/u', $t, $om2)) { $chosen = $om2[1]; break; }
            }
        }
        if (count($diag['sample']) < 2 && $blk) $diag['sample'][] = preg_replace('/\d{6,}/', '#', mb_substr($btxt, 0, 700));
        $sc = $xp->query('ancestor::*[contains(@class, "section-cntnr")][1]', $menu)->item(0);
        if ($sc) {
            $lbl = $xp->query('.//*[contains(@class, "section-lbl")]', $sc)->item(0);
            if ($lbl) $sec = preg_replace('/^Section\s*:?\s*/i', '', eh_hcr_clean_text($lbl->textContent));
        }
        $qs[] = eh_hcr_q($q, $opts, $chosen, $right, $sec, (string) eh_hcr_field($f, ['Status', 'Question Status']));
        if (count($diag['labels']) < 40) foreach (array_keys($f) as $lb) { $lb = preg_replace('/\d{3,}/', '#', mb_substr($lb, 0, 30)); if (!in_array($lb, $diag['labels'], true)) $diag['labels'][] = $lb; }
        if (count($diag['chosen']) < 6) $diag['chosen'][] = mb_substr((string) $chosen, 0, 20) . ' | ' . mb_substr((string) eh_hcr_field($f, ['Status']), 0, 20);
    }

    /* other layouts: read the plain text in order */
    if (!$qs) {
        $txt = eh_hcr_clean_text($dom->textContent);
        $parts = preg_split('/(?=Question\s*ID\s*:)/i', $txt);
        foreach ($parts as $p) {
            if (!preg_match('/^Question\s*ID\s*:\s*(\d{3,})/i', $p, $m)) continue;
            $opts = [];
            if (preg_match_all('/Option\s*([1-6])\s*ID\s*:\s*(\d+)/i', $p, $om, PREG_SET_ORDER)) foreach ($om as $o) $opts[(int) $o[1]] = $o[2];
            $ch = preg_match('/Chosen\s*Option\s*:\s*([0-9]+|--|-)/i', $p, $cm) ? $cm[1] : '';
            $st = preg_match('/Status\s*:\s*([A-Za-z ]+?)(?:\s+Chosen|$)/i', $p, $sm) ? $sm[1] : '';
            $qs[] = eh_hcr_q($m[1], $opts, $ch, 0, '', $st);
        }
    }

    if (count($qs) < 20) return new WP_Error('hcr_format', 'No response sheet was found at this link. Open your response sheet and copy its full link.');

    foreach ($qs as $x) if ($x['sec'] !== '' && !in_array($x['sec'], $sections, true)) $sections[] = $x['sec'];
    $diag['menus'] = $menus->length; $diag['qs'] = count($qs);
    $diag['answered'] = count(array_filter($qs, function ($x) { return $x['no'] || $x['id'] !== ''; }));
    $diag['right'] = count(array_filter($qs, function ($x) { return $x['right'] > 0; }));
    return ['info' => $info, 'sections' => $sections, 'qs' => $qs, 'diag' => $diag];
}

function eh_hcr_field($f, $names) {
    foreach ($names as $n) if (isset($f[$n])) return $f[$n];
    /* bilingual or reworded labels, e.g. "चुना गया विकल्प / Chosen Option" */
    foreach ($names as $n) {
        $re = '/(^|[^a-z])' . preg_quote(strtolower($n), '/') . '($|[^a-z])/u';
        foreach ($f as $k => $v) if (preg_match($re, strtolower((string) $k))) return $v;
    }
    return null;
}

function eh_hcr_q($qid, $opts, $chosen, $right, $sec, $status) {
    $qid = ltrim((string) $qid, '0') ?: '0';
    $chosen = trim((string) $chosen); $no = 0; $id = '';
    if (!preg_match('/^\d+$/', $chosen) && preg_match('/^(?:option\s*)?(\d+)\b/i', $chosen, $cm)) $chosen = $cm[1];
    if (preg_match('/^\d+$/', $chosen)) {
        if ((int) $chosen >= 1 && (int) $chosen <= 6 && strlen($chosen) === 1) { $no = (int) $chosen; $id = $opts[$no] ?? ''; }
        elseif (($k = array_search($chosen, $opts, true)) !== false) { $no = (int) $k; $id = $chosen; }
    }
    return ['qid' => $qid, 'opts' => $opts, 'no' => $no, 'id' => ltrim($id, '0'), 'right' => (int) $right, 'sec' => (string) $sec, 'status' => (string) $status];
}

function eh_hcr_info_pick($info, $patterns) {
    foreach ($info as $k => $v) foreach ($patterns as $p) if (preg_match($p, $k) && $v !== '') return $v;
    return '';
}

/* ---------- scoring ---------- */

/* $q: ['id' => chosen option id, 'no' => chosen number]; returns 1 right, -1 wrong, 0 not attempted, null no key / dropped */
function eh_hcr_judge($q, $k) {
    if (!$k || !empty($k['d'])) return null;
    if (!empty($k['b'])) return 1;
    if (empty($q['no']) && ($q['id'] ?? '') === '') return 0;
    if (!empty($k['o'])) return in_array((string) ($q['id'] ?? ''), array_map('strval', $k['o']), true) ? 1 : -1;
    if (!empty($k['n'])) return (int) $q['no'] === (int) $k['n'] ? 1 : -1;
    return null;
}

/* stored responses: ['s' => [section names], 'q' => [qid => [chosen id, chosen no, section index]]] */
function eh_hcr_score($resp, $key = null, $cfg = null) {
    $key = $key ?? eh_hcr_effective_key(); $cfg = $cfg ?? eh_hcr_cfg();
    $out = ['score' => 0.0, 'cor' => 0, 'wrg' => 0, 'att' => 0, 'keyed' => 0, 'sec' => []];
    foreach ((array) ($resp['q'] ?? []) as $qid => $r) {
        $q = ['id' => (string) $r[0], 'no' => (int) $r[1]];
        if ($q['no'] || $q['id'] !== '') $out['att']++;
        $j = eh_hcr_judge($q, $key[(string) $qid] ?? null);
        $si = (int) ($r[2] ?? 0);
        if (!isset($out['sec'][$si])) $out['sec'][$si] = ['cor' => 0, 'wrg' => 0, 'na' => 0, 'score' => 0.0, 'n' => 0];
        if ($j === null) continue;
        $out['keyed']++; $out['sec'][$si]['n']++;
        if ($j === 1) { $out['cor']++; $out['sec'][$si]['cor']++; $out['score'] += $cfg['plus']; $out['sec'][$si]['score'] += $cfg['plus']; }
        elseif ($j === -1) { $out['wrg']++; $out['sec'][$si]['wrg']++; $out['score'] -= $cfg['minus']; $out['sec'][$si]['score'] -= $cfg['minus']; }
        else $out['sec'][$si]['na']++;
    }
    $out['score'] = round($out['score'], 2);
    return $out;
}

/* re-score every saved sheet, e.g. after the answer key changes */
function eh_hcr_rescore_all() {
    global $wpdb; $t = eh_hcr_table();
    $key = eh_hcr_effective_key(); $cfg = eh_hcr_cfg(); $n = 0; $last = 0;
    while (true) {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT id, resp FROM $t WHERE id > %d ORDER BY id LIMIT 500", $last), ARRAY_A);
        if (!$rows) break;
        foreach ($rows as $r) {
            $last = (int) $r['id'];
            $s = eh_hcr_score(json_decode($r['resp'], true) ?: [], $key, $cfg);
            $wpdb->update($t, ['score' => $s['score'], 'cor' => $s['cor'], 'wrg' => $s['wrg'], 'att' => $s['att'], 'keyed' => $s['keyed']], ['id' => $last]);
            $n++;
        }
    }
    delete_transient('eh_hcr_stats'); delete_transient('eh_hcr_rep2'); delete_transient('eh_hcr_det');
    return $n;
}

function eh_hcr_rank($score, $where = '', $args = []) {
    global $wpdb; $t = eh_hcr_table();
    $w = 'keyed > 0' . ($where ? " AND $where" : '');
    $above = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $w AND score > %f", array_merge($args, [$score])));
    $below = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $w AND score < %f", array_merge($args, [$score])));
    $all = (int) ($args ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $w", $args)) : $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $w"));
    return ['rank' => $above + 1, 'of' => $all, 'pct' => $all > 1 ? round($below * 100 / ($all - 1), 2) : 100];
}

function eh_hcr_stats() {
    $s = get_transient('eh_hcr_stats');
    if (is_array($s)) return $s;
    global $wpdb; $t = eh_hcr_table();
    $rows = $wpdb->get_results("SELECT shift, COUNT(*) n, ROUND(AVG(score), 2) avg, MAX(score) top FROM $t WHERE keyed > 0 GROUP BY shift ORDER BY shift", ARRAY_A) ?: [];
    $s = ['total' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t"), 'scored' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE keyed > 0"), 'shifts' => $rows,
        'keyed_q' => count(eh_hcr_effective_key())];
    set_transient('eh_hcr_stats', $s, 120);
    return $s;
}

/* one-time cleanup (owner asked, 13 Dec 2026): a Supreme Court JCA sheet was checked here by mistake.
 * Remove only sheets whose sections are the JCA paper's, and their question IDs from the auto key. */
add_action('init', function () {
    if (get_option('eh_hcr_clean_jca1')) return;
    global $wpdb; $t = eh_hcr_table();
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return;
    $ak = eh_hcr_autokey(); $gone = 0;
    foreach ($wpdb->get_results("SELECT id, resp FROM $t", ARRAY_A) ?: [] as $r) {
        $resp = json_decode($r['resp'], true) ?: [];
        if (!in_array('Supreme Court Rules 2013', (array) ($resp['s'] ?? []), true)) continue;
        foreach (array_keys((array) ($resp['q'] ?? [])) as $q) unset($ak[(string) $q]);
        $wpdb->delete($t, ['id' => (int) $r['id']]); $gone++;
    }
    update_option('eh_hcr_autokey', $ak, false);
    delete_option('eh_hcr_lastdiag');
    delete_transient('eh_hcr_stats'); delete_transient('eh_hcr_rep2'); delete_transient('eh_hcr_det');
    update_option('eh_hcr_clean_jca1', $gone ?: -1, false);
});

/* one-time cleanup (owner asked, 14 Dec 2026): a sheet dated 1/9/2025 (another exam) was checked here.
 * Remove every sheet whose date is not 8, 9 or 10 Dec 2026; a copy of each removed row is kept in an option.
 * Its question IDs leave the auto key only when no 2026 sheet has them. */
function eh_hcr_valid_shift($shift) { return (bool) preg_match('/^(8|9|10) Dec\b/', (string) $shift); }
add_action('init', function () {
    if (get_option('eh_hcr_clean_date1')) return;
    global $wpdb; $t = eh_hcr_table();
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return;
    $keep = []; $bad = [];
    foreach ($wpdb->get_results("SELECT * FROM $t", ARRAY_A) ?: [] as $r) {
        $q = array_keys((array) ((json_decode($r['resp'], true) ?: [])['q'] ?? []));
        if (eh_hcr_valid_shift($r['shift'])) { foreach ($q as $k) $keep[(string) $k] = 1; } else $bad[] = [$r, $q];
    }
    if ($bad) {
        $ak = eh_hcr_autokey(); $bk = get_option('eh_hcr_removed', []); if (!is_array($bk)) $bk = [];
        foreach ($bad as [$r, $q]) {
            foreach ($q as $k) if (!isset($keep[(string) $k])) unset($ak[(string) $k]);
            $r['rm_at'] = time(); $r['rm_why'] = 'date not 8-10 Dec 2026'; $bk[] = $r;
            $wpdb->delete($t, ['id' => (int) $r['id']]);
        }
        update_option('eh_hcr_removed', $bk, false);
        update_option('eh_hcr_autokey', $ak, false);
        delete_transient('eh_hcr_stats'); delete_transient('eh_hcr_rep2'); delete_transient('eh_hcr_det'); delete_transient('eh_tgapp_hcr');
    }
    update_option('eh_hcr_clean_date1', count($bad) ?: -1, false);
}, 30);

/* ---------- REST ---------- */

add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/hcr', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'eh_hcr_submit',
    ]);
    register_rest_route('eh/v1', '/hcr/me', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => 'eh_hcr_me',
    ]);
    register_rest_route('eh/v1', '/hcr/stats', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () { return eh_hcr_stats(); },
    ]);
    /* layout check for fixing the sheet reader: counts and labels only, no roll number or name */
    register_rest_route('eh/v1', '/hcr/diag', [
        'methods' => 'GET',
        'permission_callback' => function () { return current_user_can('manage_options'); },
        'callback' => function () {
            global $wpdb; $t = eh_hcr_table(); $rows = [];
            foreach ($wpdb->get_results("SELECT id, shift, resp, score, cor, wrg, att, keyed FROM $t ORDER BY id DESC LIMIT 5", ARRAY_A) ?: [] as $r) {
                $q = (array) ((json_decode($r['resp'], true) ?: [])['q'] ?? []);
                $nos = []; foreach ($q as $x) { $k = (string) ($x[1] ?? 0); $nos[$k] = ($nos[$k] ?? 0) + 1; }
                $ids = count(array_filter($q, function ($x) { return ($x[0] ?? '') !== ''; }));
                $rows[] = ['shift' => $r['shift'], 'nq' => count($q), 'chosen_no' => $nos, 'with_id' => $ids, 'score' => $r['score'], 'cor' => $r['cor'], 'wrg' => $r['wrg'], 'att' => $r['att'], 'keyed' => $r['keyed']];
            }
            $ak = eh_hcr_autokey(); $votes = 0; foreach ($ak as $v) $votes = max($votes, is_array($v) ? max($v ?: [0]) : 0);
            return ['rows' => $rows, 'autokey_q' => count($ak), 'autokey_maxvotes' => $votes, 'official_q' => count(eh_hcr_key()), 'last' => get_option('eh_hcr_lastdiag', null)];
        },
    ]);
});

function eh_hcr_fetch_url($url) {
    $url = trim((string) $url);
    $p = wp_parse_url($url);
    if (!$p || ($p['scheme'] ?? '') !== 'https' || !preg_match('/(^|\.)digialm\.com$/i', $p['host'] ?? '')) {
        return new WP_Error('hcr_url', 'Please use the response sheet link from digialm.com.');
    }
    $r = wp_safe_remote_get($url, ['timeout' => 20, 'redirection' => 3, 'limit_response_size' => 8 * 1024 * 1024, 'user-agent' => 'Mozilla/5.0 (XL Study rank checker)']);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
        return new WP_Error('hcr_url', 'The link could not be opened. Open your response sheet again and copy the full link from the address bar. These links expire after some time.');
    }
    return wp_remote_retrieve_body($r);
}

function eh_hcr_submit(WP_REST_Request $req) {
    nocache_headers();
    $ip = substr(sha1(($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt('nonce')), 0, 16);
    $hits = (int) get_transient('eh_hcr_ip_' . $ip);
    if ($hits >= 15) return new WP_Error('hcr_slow', 'Too many attempts. Please try again in 10 minutes.', ['status' => 429]);
    set_transient('eh_hcr_ip_' . $ip, $hits + 1, 10 * MINUTE_IN_SECONDS);

    $cats = eh_hcr_cats(); $posts = eh_hcr_posts();
    $cat = strtoupper((string) $req->get_param('cat')); if (!isset($cats[$cat])) $cat = 'UR';
    $post = strtoupper((string) $req->get_param('post')); if (!isset($posts[$post])) $post = 'X';

    $src = 'file';
    $html = (string) $req->get_param('html');
    if ($html === '' && $req->get_param('url')) { $src = 'url'; $html = eh_hcr_fetch_url($req->get_param('url')); if (is_wp_error($html)) return $html; }
    if (strlen($html) > 12 * 1024 * 1024) return new WP_Error('hcr_big', 'This page is too large. Please use your response sheet link.', ['status' => 400]);

    $sheet = eh_hcr_parse_sheet($html);
    if (is_wp_error($sheet)) { $sheet->add_data(['status' => 400]); return $sheet; }

    /* layout check without personal data: labels, class names, counts only */
    update_option('eh_hcr_lastdiag', ['at' => current_time('mysql'), 'd' => $sheet['diag']], false);
    if (!$sheet['diag']['answered']) {
        return new WP_Error('hcr_noans', 'We read ' . count($sheet['qs']) . ' questions from your sheet but could not read the answers you marked, so no score is shown. We are fixing this for this sheet format. Please try again a little later.', ['status' => 422]);
    }

    $roll = eh_hcr_info_pick($sheet['info'], ['/roll\s*n/i', '/participant\s*id/i', '/application\s*n/i', '/registration/i', '/user\s*id/i']);
    if ($roll === '') return new WP_Error('hcr_roll', 'Roll number not found in the sheet. Please use the link of the full response sheet page.', ['status' => 400]);
    $name = eh_hcr_info_pick($sheet['info'], ['/(candidate|participant|applicant)\s*\'?s?\s*name/i', '/^name$/i', '/^name\b(?!.*(cent|venue|exam|test|father|mother|post|school|guardian))/i']);
    $name = mb_substr(trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $name))), 0, 120);
    $date = eh_hcr_info_pick($sheet['info'], ['/test\s*date|exam\s*date|date\s*of\s*exam/i']);
    $time = eh_hcr_info_pick($sheet['info'], ['/test\s*time|exam\s*time|shift|time\s*slot/i']);
    $shift = eh_hcr_shift_label($date, $time);
    if ($shift === '') return new WP_Error('hcr_exam', 'This checker is only for the Allahabad High Court RO/ARO/CA 2026 exam held on 8, 9 and 10 December 2026. The exam date in this sheet' . ($date !== '' ? ' (' . mb_substr(wp_strip_all_tags($date), 0, 30) . ')' : '') . ' does not match. Please paste the link of your AHC RO/ARO 2026 response sheet.', ['status' => 400]);
    $shift = mb_substr($shift, 0, 80);

    /* right options marked in the sheet itself feed the shared key (majority of sheets) */
    $auto = eh_hcr_autokey(); $changed = false;
    foreach ($sheet['qs'] as $q) {
        if ($q['right'] && isset($q['opts'][$q['right']])) {
            $oid = ltrim($q['opts'][$q['right']], '0');
            $auto[$q['qid']][$oid] = ($auto[$q['qid']][$oid] ?? 0) + 1; $changed = true;
        }
    }
    if ($changed) update_option('eh_hcr_autokey', $auto, false);

    $resp = ['s' => $sheet['sections'], 'q' => [], 'o' => []];
    foreach ($sheet['qs'] as $q) {
        $resp['q'][$q['qid']] = [$q['id'], $q['no'], (int) array_search($q['sec'], $sheet['sections'], true)];
        $resp['o'][$q['qid']] = array_map('strval', $q['opts']);
    }

    $key = eh_hcr_effective_key(); $cfg = eh_hcr_cfg();
    $s = eh_hcr_score($resp, $key, $cfg);

    global $wpdb; $t = eh_hcr_table();
    $rh = sha1(wp_salt('auth') . '|hcr|' . strtolower(preg_replace('/\s+/', '', $roll)));
    $now = current_time('mysql');
    $row = ['shift' => $shift, 'cat' => $cat, 'post' => $post, 'name' => $name, 'src' => $src, 'resp' => wp_json_encode($resp),
        'score' => $s['score'], 'cor' => $s['cor'], 'wrg' => $s['wrg'], 'att' => $s['att'], 'keyed' => $s['keyed'], 'updated' => $now];
    $id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE rh = %s", $rh));
    if ($id) $wpdb->update($t, $row, ['id' => $id]);
    else $wpdb->insert($t, $row + ['rh' => $rh, 'created' => $now]);
    if (!$id) $id = (int) $wpdb->insert_id;
    delete_transient('eh_hcr_stats'); delete_transient('eh_hcr_rep2'); delete_transient('eh_hcr_det');

    $out = eh_hcr_build($resp, $shift, $cat, $post, $key, $cfg);
    $out['token'] = $id ? eh_hcr_token($id) : '';
    $out['name'] = $name;
    return $out;
}

/* candidate's own result, rebuilt from the saved sheet with the current key and ranks */
function eh_hcr_build($resp, $shift, $cat, $post, $key = null, $cfg = null) {
    global $wpdb; $t = eh_hcr_table();
    $key = $key ?? eh_hcr_effective_key(); $cfg = $cfg ?? eh_hcr_cfg();
    $s = eh_hcr_score($resp, $key, $cfg);
    $names = (array) ($resp['s'] ?? []);
    $list = []; $n = 0;
    foreach ((array) ($resp['q'] ?? []) as $qid => $r) {
        $n++; $qid = (string) $qid;
        $opts = (array) ($resp['o'][$qid] ?? []);
        $k = $key[$qid] ?? null; $right = [];
        if ($k && !empty($k['o'])) foreach ($opts as $no => $oid) { if (in_array(ltrim((string) $oid, '0'), array_map('strval', $k['o']), true)) $right[] = (int) $no; }
        elseif ($k && !empty($k['n'])) $right[] = (int) $k['n'];
        $j = eh_hcr_judge(['id' => (string) $r[0], 'no' => (int) $r[1]], $k);
        $list[] = ['n' => $n, 'sec' => (string) ($names[(int) ($r[2] ?? 0)] ?? ''), 'qid' => $qid, 'you' => (int) $r[1], 'key' => $right,
            'res' => $j === null ? (!empty($k['d']) ? 'drop' : 'nokey') : ($j === 1 ? (!empty($k['b']) ? 'bonus' : 'right') : ($j === -1 ? 'wrong' : 'skip'))];
    }
    $secs = [];
    foreach ($names ?: [''] as $i => $name) {
        $x = $s['sec'][$i] ?? ['cor' => 0, 'wrg' => 0, 'na' => 0, 'score' => 0, 'n' => 0];
        $secs[] = ['name' => $name ?: 'Overall', 'cor' => $x['cor'], 'wrg' => $x['wrg'], 'na' => $x['na'], 'score' => round($x['score'], 2), 'n' => $x['n']];
    }
    $out = ['ok' => true, 'shift' => $shift, 'cat' => $cat, 'post' => $post, 'questions' => count((array) ($resp['q'] ?? [])), 'attempted' => $s['att'],
        'keyed' => $s['keyed'], 'cor' => $s['cor'], 'wrg' => $s['wrg'], 'skip' => max(0, $s['keyed'] - $s['cor'] - $s['wrg']),
        'score' => $s['score'], 'max' => $s['keyed'] * $cfg['plus'], 'plus' => $cfg['plus'], 'minus' => $cfg['minus'],
        'sections' => $secs, 'list' => $list, 'auto' => (bool) array_filter(array_intersect_key($key, (array) ($resp['q'] ?? [])), function ($k) { return !empty($k['auto']); })];
    if ($s['keyed'] > 0) {
        $out['rank'] = [
            'all' => eh_hcr_rank($s['score']),
            'shift' => eh_hcr_rank($s['score'], 'shift = %s', [$shift]),
            'cat' => eh_hcr_rank($s['score'], 'cat = %s', [$cat]),
        ];
        if ($post !== 'X') $out['rank']['post'] = eh_hcr_rank($s['score'], 'post = %s', [$post]);
        $sh = $wpdb->get_row($wpdb->prepare("SELECT ROUND(AVG(score), 2) avg, MAX(score) top FROM $t WHERE keyed > 0 AND shift = %s", $shift), ARRAY_A);
        $out['detail'] = eh_hcr_detail($s['score'], $shift, $cat);
        /* shift-wise difficulty from averages: lowest third of shift averages = harder, top third = easier */
        $sl = []; foreach ((array) (eh_hcr_stats()['shifts'] ?? []) as $x) if ((int) $x['n'] > 0) $sl[] = ['shift' => (string) $x['shift'], 'n' => (int) $x['n'], 'avg' => (float) $x['avg'], 'top' => (float) $x['top']];
        $ord = $sl; usort($ord, function ($a, $b) { return $a['avg'] <=> $b['avg']; });
        $cnt = count($ord); $lv = [];
        foreach ($ord as $i => $x) $lv[$x['shift']] = $cnt < 3 ? 'Moderate' : ($i < $cnt / 3 ? 'Harder' : ($i >= 2 * $cnt / 3 ? 'Easier' : 'Moderate'));
        foreach ($sl as &$x) $x['level'] = $lv[$x['shift']]; unset($x);
        usort($sl, function ($a, $b) { return strnatcmp($a['shift'], $b['shift']); });
        $out['shifts'] = $sl;
        $out['shift_avg'] = (float) ($sh['avg'] ?? 0); $out['shift_top'] = (float) ($sh['top'] ?? 0);
    }
    return $out;
}

/* rank breakdown for the result page: raw and normalized (HC Z-score, same base rule as the owner's view), overall / shift / category / shift+category. Counts only, no names. */
function eh_hcr_detail($score, $shift, $cat) {
    $d = get_transient('eh_hcr_det');
    if (!is_array($d)) {
        global $wpdb; $t = eh_hcr_table();
        $rows = $wpdb->get_results("SELECT shift, cat, score FROM $t WHERE keyed > 0", ARRAY_A) ?: [];
        $sh = []; foreach ($rows as $r) $sh[$r['shift']][] = (float) $r['score'];
        $st = []; $mx = 0;
        foreach ($sh as $k => $a) { $n = count($a); $m = array_sum($a) / $n; $v = 0; foreach ($a as $x) $v += ($x - $m) * ($x - $m); $st[$k] = [$n, $m, $n > 1 ? sqrt($v / $n) : 0]; $mx = max($mx, $n); }
        $base = null; foreach ($st as $k => $x) if ($x[0] >= 0.7 * $mx && $x[2] > 0 && ($base === null || $x[1] > $st[$base][1])) $base = $k;
        $list = [];
        foreach ($rows as $r) $list[] = [$r['shift'], $r['cat'], (float) $r['score']];
        $d = ['st' => $st, 'base' => $base, 'rows' => $list];
        set_transient('eh_hcr_det', $d, 90);
    }
    $st = $d['st']; $base = $d['base'];
    $nz = function ($sh, $v) use ($st, $base) {
        if ($base === null || empty($st[$sh]) || $st[$sh][2] <= 0) return round($v, 2);
        return round($st[$base][2] / $st[$sh][2] * ($v - $st[$sh][1]) + $st[$base][1], 2);
    };
    $me = ['raw' => round((float) $score, 2), 'norm' => $nz($shift, (float) $score)];
    $grp = ['all' => function ($r) { return true; }, 'shift' => function ($r) use ($shift) { return $r[0] === $shift; },
        'cat' => function ($r) use ($cat) { return $r[1] === $cat; }, 'shiftcat' => function ($r) use ($shift, $cat) { return $r[0] === $shift && $r[1] === $cat; }];
    $out = ['norm_score' => $me['norm'], 'base' => (string) $base, 'raw' => [], 'norm' => []];
    foreach (['raw', 'norm'] as $mode) {
        foreach ($grp as $g => $f) {
            $above = 0; $of = 0;
            foreach ($d['rows'] as $r) {
                if (!$f($r)) continue; $of++;
                $v = $mode === 'raw' ? round($r[2], 2) : $nz($r[0], $r[2]);
                if ($v > $me[$mode] + 0.001) $above++;
            }
            if ($of < 1) continue;
            $rank = $above + 1;
            $out[$mode][$g] = ['rank' => $rank, 'of' => $of, 'top' => round(min(100, $rank * 100 / $of), 1)];
        }
    }
    return $out;
}

/* a signed id kept in the candidate's own browser so the page can show their result again without the link */
function eh_hcr_token($id) { return $id . '.' . substr(hash_hmac('sha256', 'hcr|' . (int) $id, wp_salt('auth')), 0, 24); }
function eh_hcr_token_id($tok) {
    if (!preg_match('/^(\d+)\.([a-f0-9]{24})$/', (string) $tok, $m)) return 0;
    return hash_equals(eh_hcr_token((int) $m[1]), $m[0]) ? (int) $m[1] : 0;
}
function eh_hcr_me(WP_REST_Request $req) {
    nocache_headers();
    $id = eh_hcr_token_id($req->get_param('t'));
    if (!$id) return new WP_Error('hcr_tok', 'Saved result not found. Please check your sheet again.', ['status' => 404]);
    global $wpdb; $t = eh_hcr_table();
    $r = $wpdb->get_row($wpdb->prepare("SELECT name, shift, cat, post, resp FROM $t WHERE id = %d", $id), ARRAY_A);
    if (!$r) return new WP_Error('hcr_tok', 'Saved result not found. Please check your sheet again.', ['status' => 404]);
    $resp = json_decode($r['resp'], true) ?: [];
    if (empty($resp['o'])) return new WP_Error('hcr_old', 'Please check your sheet once more to save it on this device.', ['status' => 409]);
    $out = eh_hcr_build($resp, $r['shift'], $r['cat'], $r['post']);
    $out['token'] = eh_hcr_token($id);
    $out['name'] = (string) $r['name'];
    return $out;
}

/* all saved marks for the owner: per shift, per category, cut-off style scores, recent sheets. No roll number or name is kept. */
function eh_hcr_pctl($sorted_desc, $p) { $n = count($sorted_desc); if (!$n) return '-'; return $sorted_desc[max(0, (int) ceil($n * $p / 100) - 1)]; }
function eh_hcr_report() {
    $c = get_transient('eh_hcr_rep2'); if (is_array($c)) return $c;
    global $wpdb; $t = eh_hcr_table();
    $rows = $wpdb->get_results("SELECT id, name, shift, cat, score, cor, wrg, att, keyed, created, updated FROM $t ORDER BY id DESC", ARRAY_A) ?: [];
    $all = []; $sh = []; $ct = []; $mx = [];
    foreach ($rows as $r) {
        if ((int) $r['keyed'] <= 0) continue;
        $sc = (float) $r['score']; $all[] = $sc; $sh[$r['shift']][] = $sc; $ct[$r['cat']][] = $sc; $mx[$r['shift']][$r['cat']][] = $sc;
    }
    $sum = function ($a) { rsort($a, SORT_NUMERIC); $n = count($a);
        return ['n' => $n, 'avg' => $n ? round(array_sum($a) / $n, 2) : 0, 'top' => $n ? $a[0] : 0, 'low' => $n ? $a[$n - 1] : 0, 'med' => eh_hcr_pctl($a, 50),
            'p10' => eh_hcr_pctl($a, 10), 'p25' => eh_hcr_pctl($a, 25), 'p50' => eh_hcr_pctl($a, 50)]; };
    uksort($sh, function ($a, $b) { return strnatcmp($a, $b); });
    $by_shift = []; foreach ($sh as $k => $a) $by_shift[$k] = $sum($a);
    $by_cat = []; foreach (array_keys(eh_hcr_cats()) as $k) if (!empty($ct[$k])) $by_cat[$k] = $sum($ct[$k]);
    $matrix = []; foreach (array_keys($by_shift) as $k) foreach (array_keys(eh_hcr_cats()) as $c) if (!empty($mx[$k][$c])) $matrix[$k][$c] = $sum($mx[$k][$c]);
    $dist = []; foreach ($all as $v) { $b = (int) floor(max(0, $v) / 20) * 20; $dist[$b] = ($dist[$b] ?? 0) + 1; } krsort($dist);
    $today = current_time('Y-m-d'); $tc = 0; foreach ($rows as $r) if (strpos((string) $r['created'], $today) === 0) $tc++;
    $recent = [];
    foreach ($rows as $r) {
        $rk = null;
        if ((int) $r['keyed'] > 0) { $sc = (float) $r['score']; $above = 0; foreach ($sh[$r['shift']] as $v) if ($v > $sc) $above++; $rk = ['rank' => $above + 1, 'of' => count($sh[$r['shift']])]; }
        $recent[] = ['at' => $r['updated'] ?: $r['created'], 'name' => (string) $r['name'], 'shift' => $r['shift'], 'cat' => $r['cat'], 'score' => (float) $r['score'], 'cor' => (int) $r['cor'], 'wrg' => (int) $r['wrg'],
            'att' => (int) $r['att'], 'keyed' => (int) $r['keyed'], 'rank' => $rk ? $rk['rank'] . '/' . $rk['of'] : '-'];
    }
    $named = 0; foreach ($rows as $r) if ($r['name'] !== '') $named++;
    $c = ['total' => count($rows), 'named' => $named, 'scored' => count($all), 'today' => $tc, 'all' => $sum($all), 'shift' => $by_shift, 'cat' => $by_cat, 'matrix' => $matrix, 'dist' => $dist, 'recent' => $recent, 'at' => current_time('mysql')];
    set_transient('eh_hcr_rep2', $c, 120);
    return $c;
}
/* Normalisation data for the owner's estimate (bot button "📐 HC — नॉर्मलाइज़ेशन डेटा"): aggregate numbers only, no names or single scores beyond the shift top. */
function eh_hcr_norm_text() {
    global $wpdb; $t = eh_hcr_table();
    $rows = $wpdb->get_results("SELECT shift, cat, score, cor, wrg, att FROM $t WHERE keyed > 0", ARRAY_A) ?: [];
    $sh = []; $mx = []; $all = [];
    foreach ($rows as $r) { $v = (float) $r['score']; $sh[$r['shift']][] = $v; $mx[$r['shift']][$r['cat']][] = $v; $all[] = $v; }
    uksort($sh, 'strnatcmp');
    $st = function ($a) { $n = count($a); $m = $n ? array_sum($a) / $n : 0; $s = 0; foreach ($a as $v) $s += ($v - $m) * ($v - $m); return [$n, round($m, 2), $n > 1 ? round(sqrt($s / $n), 2) : 0]; };
    $o = "📐 <b>HC RO/ARO — नॉर्मलाइज़ेशन डेटा</b>\nअंक वाली शीट: <b>" . count($all) . "</b>";
    if (($rm = (int) get_option('eh_hcr_clean_date1')) > 0) $o .= "\nहटाई गई शीट (गलत तारीख): <b>" . $rm . "</b>";
    $o .= "\n<pre>";
    $o .= "S|shift|n|mean|sd(pop)|max|min|top% 1,5,10,20,30,40,50,60,70,80,90\n";
    $i = 0; $keys = [];
    foreach ($sh as $k => $a) { $i++; $keys[$k] = $i; rsort($a, SORT_NUMERIC); [$n, $m, $s] = $st($a);
        $p = []; foreach ([1, 5, 10, 20, 30, 40, 50, 60, 70, 80, 90] as $q) $p[] = eh_hcr_pctl($a, $q);
        $o .= "S$i|$k|$n|$m|$s|" . $a[0] . '|' . end($a) . '|' . implode(',', $p) . "\n"; }
    $o .= "\nBANDS 10-mark (S: 190,180,...,60, below 60)\n";
    foreach ($sh as $k => $a) { $b = []; for ($x = 190; $x >= 60; $x -= 10) $b[] = count(array_filter($a, function ($v) use ($x) { return $v >= $x && $v < $x + 10; }));
        $b[] = count(array_filter($a, function ($v) { return $v < 60; })); $o .= 'S' . $keys[$k] . ' ' . implode(',', $b) . "\n"; }
    $o .= "\nCAT n/mean per shift\n";
    foreach ($sh as $k => $a) { $o .= 'S' . $keys[$k]; foreach (array_keys(eh_hcr_cats()) as $c) if (!empty($mx[$k][$c])) { [$n, $m] = $st($mx[$k][$c]); $o .= " $c $n/$m"; } $o .= "\n"; }
    $cu = []; foreach ($rows as $r) $cu[$r['cat']] = ($cu[$r['cat']] ?? 0) + 1;
    $o .= "\nCAT total: "; foreach ($cu as $c => $n) $o .= "$c $n  ";
    $o .= "\n\nSCORE COUNT 150+ (score x count)";
    foreach ($sh as $k => $a) { $h = []; foreach ($a as $v) if ($v >= 150) { $kk = (string) (0 + $v); $h[$kk] = ($h[$kk] ?? 0) + 1; } krsort($h, SORT_NUMERIC);
        $o .= "\nS" . $keys[$k] . ' ' . implode(' ', array_map(function ($x, $c) { return $x . 'x' . $c; }, array_keys($h), $h)); }
    return $o . '</pre>';
}
/* normalized score of every scored sheet (HC Z-score method, base = highest-mean shift with n >= 70% of the largest), category-wise view for the owner */
function eh_hcr_normcat_text() {
    global $wpdb; $t = eh_hcr_table();
    $rows = $wpdb->get_results("SELECT shift, cat, score FROM $t WHERE keyed > 0", ARRAY_A) ?: [];
    $sh = []; foreach ($rows as $r) $sh[$r['shift']][] = (float) $r['score'];
    if (!$sh) return 'अभी कोई शीट नहीं।';
    $st = []; $mx = 0; foreach ($sh as $k => $a) { $n = count($a); $m = array_sum($a) / $n; $v = 0; foreach ($a as $x) $v += ($x - $m) * ($x - $m); $st[$k] = [$n, $m, $n > 1 ? sqrt($v / $n) : 0]; $mx = max($mx, $n); }
    $base = null; foreach ($st as $k => $x) if ($x[0] >= 0.7 * $mx && $x[2] > 0 && ($base === null || $x[1] > $st[$base][1])) $base = $k;
    [, $ya, $s2] = $st[$base];
    $nc = []; $all = [];
    foreach ($rows as $r) { $x = $st[$r['shift']]; $v = $x[2] > 0 ? round($s2 / $x[2] * ((float) $r['score'] - $x[1]) + $ya, 2) : (float) $r['score']; $nc[$r['cat']][] = $v; $all[] = $v; }
    rsort($all, SORT_NUMERIC);
    $o = "🧮 <b>HC — नॉर्मलाइज़्ड अंक (श्रेणी-वार)</b>\nशीट: <b>" . count($all) . "</b> · बेस: " . esc_html($base) . ' (औसत ' . round($ya, 2) . ', SD ' . round($s2, 2) . ")\n<pre>";
    $th = [175, 170, 167, 165, 163, 160, 157, 155, 150];
    $o .= "CAT|n|norm>= " . implode(',', $th) . "\n";
    $f = function ($a) use ($th) { return implode(',', array_map(function ($c) use ($a) { return count(array_filter($a, function ($v) use ($c) { return $v >= $c; })); }, $th)); };
    $o .= 'ALL|' . count($all) . '|' . $f($all) . "\n";
    foreach (['UR', 'OBC', 'EWS', 'SC', 'ST'] as $c) { if (empty($nc[$c])) continue; rsort($nc[$c], SORT_NUMERIC); $o .= "$c|" . count($nc[$c]) . '|' . $f($nc[$c]) . "\n"; }
    foreach (['EWS', 'UR', 'OBC', 'SC'] as $c) { if (empty($nc[$c])) continue;
        $o .= "\n$c top 60 (norm): " . implode(' ', array_map(function ($v) { return number_format($v, 1, '.', ''); }, array_slice($nc[$c], 0, 60))); }
    return $o . '</pre>';
}
/* owner-only CSV of scored sheets for the merit-list PDF: name, shift, category, score. No roll number or sheet link. */
function eh_hcr_merit_csv() {
    global $wpdb; $t = eh_hcr_table();
    $rows = $wpdb->get_results("SELECT name, shift, cat, score FROM $t WHERE keyed > 0 ORDER BY score DESC", ARRAY_A) ?: [];
    $f = fopen('php://temp', 'w+'); fputcsv($f, ['name', 'shift', 'cat', 'score']);
    foreach ($rows as $r) fputcsv($f, [(string) $r['name'], $r['shift'], $r['cat'], 0 + $r['score']]);
    rewind($f); $csv = stream_get_contents($f); fclose($f);
    return [$csv, count($rows)];
}
function eh_hcr_pad($s, $n) { return $s . str_repeat(' ', max(0, $n - mb_strlen($s))); }
function eh_hcr_bot_text() {
    $d = eh_hcr_report(); $a = $d['all'];
    $o = '📊 <b>HC RO/ARO — सबके अंक</b>' . "\n\nकुल शीट: <b>" . $d['total'] . '</b> · आज: ' . $d['today'] . ' · नाम वाली: ' . $d['named'] . "\nअंक वाली: " . $d['scored']
        . "\nऔसत <b>" . $a['avg'] . '</b> · टॉप <b>' . $a['top'] . '</b> · मीडियन ' . $a['med']
        . "\nटॉप 10% कट-ऑफ़ <b>" . $a['p10'] . '</b> · टॉप 25% ' . $a['p25'] . ' · टॉप 50% ' . $a['p50'];
    if ($d['shift']) {
        $o .= "\n\n<b>शिफ़्ट-वार</b> (शीट · औसत · टॉप · टॉप10%)\n<pre>";
        foreach ($d['shift'] as $k => $x) $o .= eh_hcr_pad(mb_substr($k, 0, 17), 17) . ' ' . str_pad($x['n'], 4, ' ', STR_PAD_LEFT) . ' ' . str_pad($x['avg'], 7, ' ', STR_PAD_LEFT) . ' ' . str_pad($x['top'], 6, ' ', STR_PAD_LEFT) . ' ' . str_pad($x['p10'], 6, ' ', STR_PAD_LEFT) . "\n";
        $o .= '</pre>';
    }
    if ($d['cat']) {
        $o .= "\n<b>कैटेगरी-वार</b> (शीट · औसत · टॉप)\n<pre>";
        foreach ($d['cat'] as $k => $x) $o .= str_pad($k, 5) . str_pad($x['n'], 5, ' ', STR_PAD_LEFT) . ' ' . str_pad($x['avg'], 7, ' ', STR_PAD_LEFT) . ' ' . str_pad($x['top'], 6, ' ', STR_PAD_LEFT) . "\n";
        $o .= '</pre>';
    }
    if ($d['dist']) {
        $o .= "\n<b>अंक-वितरण</b>\n<pre>";
        foreach ($d['dist'] as $b => $v) $o .= str_pad($b >= 200 ? '200' : $b . '–' . ($b + 19), 8) . str_pad($v, 5, ' ', STR_PAD_LEFT) . "\n";
        $o .= '</pre>';
    }
    $o .= "\n<b>हाल की 15 शीट</b>\n";
    foreach (array_slice($d['recent'], 0, 15) as $r) $o .= '• ' . esc_html($r['name'] !== '' ? mb_substr($r['name'], 0, 26) : '(नाम नहीं)') . ' — <b>' . ($r['keyed'] ? $r['score'] : '-') . '</b> · ' . esc_html(str_replace(' · Shift ', ' S', $r['shift'])) . ' · ' . esc_html($r['cat']) . ' · #' . $r['rank'] . "\n";
    $o .= "\nपूरी नाम सहित लिस्ट: Mini App → ⚖️ HC RO, या वेबसाइट admin → UPSSSC Alert → HC RO Rank";
    return $o;
}


/* ---------- admin: answer key ---------- */

add_action('admin_menu', function () {
    add_submenu_page('eh-settings', 'HC RO Rank', 'HC RO Rank', 'manage_options', 'eh-hcr', 'eh_hcr_admin_page');
});

function eh_hcr_admin_page() {
    if (!current_user_can('manage_options')) return;
    $msg = '';
    if (!empty($_POST['eh_hcr_do']) && check_admin_referer('eh_hcr_admin')) {
        $do = sanitize_key($_POST['eh_hcr_do']);
        if ($do === 'cfg') {
            update_option('eh_hcr_cfg', ['plus' => max(0, (float) $_POST['plus']), 'minus' => max(0, (float) $_POST['minus']),
                'note' => sanitize_text_field(wp_unslash($_POST['note'] ?? ''))]);
            $msg = 'अंकन सेव हुआ। ' . eh_hcr_rescore_all() . ' शीट फिर से जाँची गईं।';
        } elseif ($do === 'key_add' || $do === 'key_replace') {
            [$k, $bad] = eh_hcr_parse_key_text(wp_unslash($_POST['keytext'] ?? ''));
            $cur = $do === 'key_add' ? eh_hcr_key() : [];
            foreach ($k as $q => $v) $cur[$q] = $v;
            update_option('eh_hcr_key', $cur, false);
            $msg = count($k) . ' प्रश्नों की key सेव हुई' . ($bad ? ", $bad लाइनें समझ नहीं आईं" : '') . '। ' . eh_hcr_rescore_all() . ' शीट फिर से जाँची गईं।';
        } elseif ($do === 'key_clear') {
            update_option('eh_hcr_key', [], false);
            $msg = 'Official key हटाई। ' . eh_hcr_rescore_all() . ' शीट फिर से जाँची गईं।';
        } elseif ($do === 'auto_clear') {
            update_option('eh_hcr_autokey', [], false);
            $msg = 'शीट से बनी key हटाई। ' . eh_hcr_rescore_all() . ' शीट फिर से जाँची गईं।';
        } elseif ($do === 'rescore') {
            $msg = eh_hcr_rescore_all() . ' शीट फिर से जाँची गईं।';
        }
    }
    $cfg = eh_hcr_cfg(); $key = eh_hcr_key(); $auto = eh_hcr_autokey(); $st = eh_hcr_stats();
    $bonus = count(array_filter($key, function ($v) { return !empty($v['b']); }));
    $drop = count(array_filter($key, function ($v) { return !empty($v['d']); }));
    ?>
    <div class="wrap">
      <h1>HC RO/ARO Rank Checker</h1>
      <p>पेज: <a href="<?php echo esc_url(home_url('/' . EH_HCR_SLUG . '/')); ?>" target="_blank"><?php echo esc_html(home_url('/' . EH_HCR_SLUG . '/')); ?></a></p>
      <?php if ($msg) echo '<div class="notice notice-success"><p>' . esc_html($msg) . '</p></div>'; ?>
      <p><b>कुल शीट:</b> <?php echo (int) $st['total']; ?> · <b>अंक वाली:</b> <?php echo (int) $st['scored']; ?> ·
        <b>Official key:</b> <?php echo count($key); ?> प्रश्न (bonus <?php echo $bonus; ?>, drop <?php echo $drop; ?>) ·
        <b>शीट से बनी key:</b> <?php echo count($auto); ?> प्रश्न</p>
      <?php $rp = eh_hcr_report(); $a = $rp['all'];
      $cell = function ($v) { return '<td>' . esc_html($v) . '</td>'; }; ?>
      <h2>सबके अंक</h2>
      <p>आज आई शीट: <b><?php echo (int) $rp['today']; ?></b> · सबका औसत <b><?php echo esc_html($a['avg']); ?></b> · टॉप <b><?php echo esc_html($a['top']); ?></b> · मीडियन <?php echo esc_html($a['med']); ?> ·
        टॉप 10% कट-ऑफ़ <b><?php echo esc_html($a['p10']); ?></b> · टॉप 25% <?php echo esc_html($a['p25']); ?> · टॉप 50% <?php echo esc_html($a['p50']); ?>
        <br><small>कट-ऑफ़ का मतलब: इतने या ज़्यादा अंक वाले उम्मीदवार ऊपर के 10% / 25% / 50% में हैं (सिर्फ़ इस साइट पर डाली गई शीट से)। आँकड़े 2 मिनट तक पुराने हो सकते हैं।</small></p>
      <?php if ($rp['shift']): ?>
      <h3>शिफ़्ट-वार</h3>
      <table class="widefat striped" style="max-width:900px"><thead><tr><th>शिफ़्ट</th><th>शीट</th><th>औसत</th><th>मीडियन</th><th>सबसे ज़्यादा</th><th>सबसे कम</th><th>टॉप 10%</th><th>टॉप 25%</th></tr></thead><tbody>
        <?php foreach ($rp['shift'] as $k => $x) echo '<tr>' . $cell($k) . $cell($x['n']) . $cell($x['avg']) . $cell($x['med']) . $cell($x['top']) . $cell($x['low']) . $cell($x['p10']) . $cell($x['p25']) . '</tr>'; ?>
      </tbody></table>
      <?php endif; if ($rp['cat']): ?>
      <h3>कैटेगरी-वार</h3>
      <table class="widefat striped" style="max-width:900px"><thead><tr><th>कैटेगरी</th><th>शीट</th><th>औसत</th><th>मीडियन</th><th>सबसे ज़्यादा</th><th>टॉप 10%</th><th>टॉप 25%</th></tr></thead><tbody>
        <?php foreach ($rp['cat'] as $k => $x) echo '<tr>' . $cell($k) . $cell($x['n']) . $cell($x['avg']) . $cell($x['med']) . $cell($x['top']) . $cell($x['p10']) . $cell($x['p25']) . '</tr>'; ?>
      </tbody></table>
      <?php endif; if (!empty($rp['matrix'])): ?>
      <h3>शिफ़्ट × कैटेगरी</h3>
      <table class="widefat striped" style="max-width:900px"><thead><tr><th>शिफ़्ट</th><th>कैटेगरी</th><th>शीट</th><th>औसत</th><th>मीडियन</th><th>सबसे ज़्यादा</th><th>सबसे कम</th><th>टॉप 10%</th></tr></thead><tbody>
        <?php foreach ($rp['matrix'] as $k => $cs) { $first = true; foreach ($cs as $c => $x) { echo '<tr>' . ($first ? '<td rowspan="' . count($cs) . '"><b>' . esc_html($k) . '</b></td>' : '') . $cell($c) . $cell($x['n']) . $cell($x['avg']) . $cell($x['med']) . $cell($x['top']) . $cell($x['low']) . $cell($x['p10']) . '</tr>'; $first = false; } } ?>
      </tbody></table>
      <?php endif; if ($rp['dist']): ?>
      <h3>अंक-वितरण</h3>
      <table class="widefat striped" style="max-width:420px"><thead><tr><th>अंक</th><th>उम्मीदवार</th></tr></thead><tbody>
        <?php foreach ($rp['dist'] as $b => $v) echo '<tr>' . $cell($b >= 200 ? '200' : $b . '–' . ($b + 19)) . $cell($v) . '</tr>'; ?>
      </tbody></table>
      <?php endif; if ($rp['recent']): ?>
      <h3>सभी शीट, नाम सहित (नई सबसे ऊपर)</h3>
      <p>कुल <b><?php echo (int) $rp['total']; ?></b> · नाम वाली <b><?php echo (int) $rp['named']; ?></b> <small>(14 Dec 2026 से पहले की शीटों का नाम सेव नहीं हुआ था)</small> ·
        <input type="search" id="hcrQ" placeholder="नाम, शिफ़्ट या कैटेगरी खोजें" style="min-width:260px"></p>
      <table class="widefat striped" id="hcrT" style="max-width:1000px"><thead><tr><th>#</th><th>नाम</th><th>शिफ़्ट</th><th>कैटेगरी</th><th>अंक</th><th>सही</th><th>गलत</th><th>छोड़े</th><th>शिफ़्ट रैंक</th><th>समय</th></tr></thead><tbody>
        <?php $i = 0; foreach ($rp['recent'] as $r) { $i++; echo '<tr><td>' . $i . '</td><td><b>' . esc_html($r['name'] !== '' ? $r['name'] : '—') . '</b></td>' . $cell($r['shift']) . $cell($r['cat']) . '<td><b>' . esc_html($r['keyed'] ? $r['score'] : '-') . '</b></td>' . $cell($r['cor']) . $cell($r['wrg']) . $cell(max(0, $r['keyed'] - $r['cor'] - $r['wrg'])) . $cell($r['rank']) . $cell(substr($r['at'], 0, 16)) . '</tr>'; } ?>
      </tbody></table>
      <script>(function(){var q=document.getElementById('hcrQ');if(!q)return;q.oninput=function(){var v=q.value.toLowerCase();[].forEach.call(document.querySelectorAll('#hcrT tbody tr'),function(r){r.style.display=r.textContent.toLowerCase().indexOf(v)>=0?'':'none'})}})();</script>
      <?php endif; ?>

      <h2>Answer key डालें</h2>
      <p>Answer key PDF से टेक्स्ट कॉपी करके नीचे चिपकाएँ। हर लाइन में: <code>QuestionID OptionID</code>. एक से ज़्यादा सही विकल्प हों तो सारे OptionID उसी लाइन में।
        Bonus: <code>QuestionID B</code> (सबको अंक) · हटाया गया प्रश्न: <code>QuestionID D</code> · अगर key में Option ID की जगह विकल्प नंबर हो: <code>QuestionID #2</code>.
        Question ID हर शिफ़्ट में अलग होते हैं, इसलिए सारी शिफ़्टों की key एक साथ या बारी-बारी डाल सकते हैं।</p>
      <form method="post"><?php wp_nonce_field('eh_hcr_admin'); ?>
        <textarea name="keytext" rows="12" style="width:100%;max-width:720px;font-family:monospace"></textarea><br>
        <button class="button button-primary" name="eh_hcr_do" value="key_add">जोड़ें / बदलें</button>
        <button class="button" name="eh_hcr_do" value="key_replace" onclick="return confirm('पुरानी official key पूरी हटकर यही रहेगी। ठीक?')">पूरी key इसी से बदलें</button>
      </form>

      <h2>अंकन</h2>
      <form method="post"><?php wp_nonce_field('eh_hcr_admin'); ?>
        <p>सही पर <input name="plus" type="number" step="0.01" value="<?php echo esc_attr($cfg['plus']); ?>" style="width:80px">
          · गलत पर कटेगा <input name="minus" type="number" step="0.01" value="<?php echo esc_attr($cfg['minus']); ?>" style="width:80px"></p>
        <p>पेज पर सूचना (खाली छोड़ सकते हैं): <input name="note" type="text" value="<?php echo esc_attr($cfg['note']); ?>" style="width:100%;max-width:720px"></p>
        <button class="button button-primary" name="eh_hcr_do" value="cfg">सेव करें</button>
      </form>

      <h2>बाकी</h2>
      <form method="post" style="display:flex;gap:8px;flex-wrap:wrap"><?php wp_nonce_field('eh_hcr_admin'); ?>
        <button class="button" name="eh_hcr_do" value="rescore">सारी शीट फिर से जाँचें</button>
        <button class="button" name="eh_hcr_do" value="key_clear" onclick="return confirm('Official key हटाएँ?')">Official key हटाएँ</button>
        <button class="button" name="eh_hcr_do" value="auto_clear" onclick="return confirm('शीट से बनी key हटाएँ?')">शीट से बनी key हटाएँ</button>
      </form>
    </div>
    <?php
}
