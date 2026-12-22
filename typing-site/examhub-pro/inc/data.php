<?php
if (!defined('ABSPATH')) exit;

/* Exams: theme JSON + admin overrides (option eh_exams_extra = JSON array) */
function eh_exams() {
    static $cache = null;
    if ($cache !== null) return $cache;
    $list = json_decode(file_get_contents(EH_DIR . '/data/exams.json'), true) ?: [];
    $extra = json_decode((string) get_option('eh_exams_extra', '[]'), true);
    if (is_array($extra)) {
        $bySlug = [];
        foreach ($list as $i => $e) $bySlug[$e['slug']] = $i;
        foreach ($extra as $e) {
            if (empty($e['slug'])) continue;
            if (isset($bySlug[$e['slug']])) $list[$bySlug[$e['slug']]] = array_merge($list[$bySlug[$e['slug']]], $e);
            else array_unshift($list, $e);
        }
    }
    $hidden = array_filter(array_map('trim', explode(',', (string) get_option('eh_exams_hidden', ''))));
    $list = array_values(array_filter($list, function ($e) use ($hidden) { return !in_array($e['slug'], $hidden, true); }));
    $allowed = (float) eh_opt('allowed_error');
    foreach ($list as &$e) {
        $e += ['lang' => 'en', 'unit' => 'words', 'target' => 300, 'minutes' => 10, 'cat' => 'other', 'retype' => false, 'rule' => 'words'];
        if (!isset($e['allowed'])) $e['allowed'] = $allowed;
    }
    return $cache = $list;
}

function eh_exam($slug) {
    foreach (eh_exams() as $e) if ($e['slug'] === $slug) return $e;
    return null;
}

/* Passages: theme JSON + "Typing Passage" posts from WP admin */
add_action('init', function () {
    register_post_type('eh_passage', [
        'label' => 'Typing Passages',
        'labels' => ['name' => 'Typing Passages', 'singular_name' => 'Typing Passage', 'add_new_item' => 'नया पैसेज जोड़ें'],
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-editor-paste-text',
        'supports' => ['title', 'editor'],
    ]);
    register_taxonomy('eh_ptype', 'eh_passage', ['label' => 'Passage type (special)', 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'hierarchical' => true, 'show_in_rest' => true]);
    register_taxonomy('eh_plang', 'eh_passage', ['label' => 'Language (en / hi)', 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'hierarchical' => true, 'show_in_rest' => true]);
});

/* Built once per request: the 1.9 MB JSON, the bot passages and the admin posts were read again on every call
   (a Live Typing or typing page called this 5-20 times). Same list, same levels, same order as before. */
function eh_passages($lang = null) {
    static $memo = [];
    $bot = get_option('eh_bot_passages', []);
    $sig = is_array($bot) ? count($bot) . '|' . (string) (end($bot)['id'] ?? '') : '0';
    if (!isset($memo['*']) || $memo['sig'] !== $sig) $memo = ['sig' => $sig, '*' => eh_passages_build()];
    $k = $lang ? (string) $lang : '*';
    if (!isset($memo[$k])) $memo[$k] = array_values(array_filter($memo['*'], function ($p) use ($lang) { return $p['lang'] === $lang; }));
    return $memo[$k];
}
function eh_passages_build() {
    $list = json_decode(file_get_contents(EH_DIR . '/data/passages.json'), true) ?: [];
    /* passages added from the Telegram bot (owner): kept in the database, so a theme update does not remove them */
    $bot = get_option('eh_bot_passages', []); if (is_array($bot)) foreach ($bot as $b) if (!empty($b['id']) && !empty($b['text'])) $list[] = $b;
    $posts = get_posts(['post_type' => 'eh_passage', 'post_status' => 'publish', 'numberposts' => 300]);
    foreach ($posts as $p) {
        $terms = wp_get_post_terms($p->ID, 'eh_plang', ['fields' => 'slugs']);
        $txt = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($p->post_content)));
        $pl = $terms ? $terms[0] : (preg_match('/[\x{0900}-\x{097F}]/u', $txt) ? 'hi' : 'en');
        if ($txt === '') continue;
        $types = wp_get_post_terms($p->ID, 'eh_ptype', ['fields' => 'slugs']);
        array_unshift($list, ['id' => 'p' . $p->ID, 'lang' => $pl, 'title' => $p->post_title, 'text' => $txt,
            'words' => count(preg_split('/\s+/u', $txt)), 'chars' => mb_strlen($txt),
            'special' => in_array('special', (array) $types, true), 'date' => get_the_date('Y-m-d', $p)]);
    }
    return eh_passage_levels($list);
}

/* The passage list of one language as a static JSON file in uploads/eh-cache (name carries a content hash,
   so a new or changed passage gives a new file). Returns its URL, or '' when it cannot be written. */
function eh_passages_file($lang) {
    $lang = $lang === 'hi' ? 'hi' : 'en';
    $json = wp_json_encode(eh_passages($lang), JSON_UNESCAPED_UNICODE);
    if (!$json) return '';
    $u = wp_upload_dir(null, false);
    if (!empty($u['error']) || empty($u['basedir'])) return '';
    $dir = $u['basedir'] . '/eh-cache'; $name = 'passages-' . $lang . '-' . substr(md5($json), 0, 12) . '.json'; $f = $dir . '/' . $name;
    if (!file_exists($f)) {
        if (!wp_mkdir_p($dir)) return '';
        $tmp = $f . '.' . wp_generate_password(8, false) . '.tmp';
        if (@file_put_contents($tmp, $json) === false || !@rename($tmp, $f)) { @unlink($tmp); return ''; }
        /* older lists of this language: removed after a day (pages already open in a browser may still ask for them) */
        foreach ((array) glob($dir . '/passages-' . $lang . '-*.json') as $o) if ($o !== $f && @filemtime($o) < time() - DAY_IN_SECONDS) @unlink($o);
    }
    return set_url_scheme($u['baseurl'] . '/eh-cache/' . $name);
}

/* Daily live passage — same for everyone today */
function eh_live_info() {
    $date = wp_date('Y-m-d');
    $lang = ((int) wp_date('j')) % 2 ? 'en' : 'hi';
    $override = get_option('eh_live_lang', '');
    if ($override === 'en' || $override === 'hi') $lang = $override;
    $ps = eh_passages($lang);
    $idx = $ps ? (abs(crc32($date)) % count($ps)) : 0;
    return ['date' => $date, 'lang' => $lang, 'passage' => $ps[$idx]['id'] ?? '', 'minutes' => 10];
}

/* Difficulty B/E/M/H — word length + punctuation/digits, ranked inside each language */
function eh_passage_levels($list) {
    $by = [];
    foreach ($list as $i => $p) {
        $w = max(1, $p['words'] ?? 1);
        $sym = preg_match_all('/[0-9,.;:()"\'\-।]/u', $p['text']);
        $list[$i] += ['special' => false, 'date' => ''];
        if (!empty($p['level'])) continue; /* news passages come with their own level */
        $by[$p['lang']][$i] = ($p['chars'] / $w) + 4 * ($sym / $w);
    }
    foreach ($by as $scores) {
        asort($scores); $n = count($scores); $k = 0;
        foreach ($scores as $i => $sc) { $list[$i]['level'] = ['B', 'E', 'M', 'H'][min(3, (int) floor(4 * $k / max(1, $n)))]; $k++; }
    }
    return $list;
}

/* Passages released per day: 3 per day (morning / afternoon / evening) by rotation + admin passages on their own date */
function eh_passage_days($lang, $days = 7) {
    $all = eh_passages($lang);
    $tdate = wp_date('Y-m-d');
    $tdate0 = gmdate('Y-m-d', ((int) floor(current_time('timestamp') / 86400) - $days + 1) * 86400); /* stamped passages of the shown days are not in the rotating pool */
    /* practice pool: the regular passages plus Live news passages of past days (today's stay on Live Typing) */
    $pool = array_values(array_filter($all, function ($p) use ($tdate, $tdate0) { return empty($p['special']) && empty($p['bot']) && !(!empty($p['added']) && !empty($p['both']) && substr($p['added'], 0, 10) >= $tdate0) && strpos($p['id'], 'p') !== 0 && ($p['level'] ?? '') !== 'S' && (empty($p['day']) || $p['day'] < $tdate || !empty($p['both'])); }));
    /* Super Hard passages are not part of the daily sets: all of them are shown on top of today's list */
    $super = array_values(array_filter($all, function ($p) use ($tdate) { return ($p['level'] ?? '') === 'S' && empty($p['special']) && empty($p['bot']) && ($p['day'] ?? '') <= $tdate; }));
    /* 20 passages a day, like Live Typing: 6 Easy, 7 Moderate, 7 Hard (Basic counts as Easy).
       The pool is cut into separate sets of 20, so no passage appears on two days; only as many days are shown as there are sets. */
    $want = ['E' => 6, 'M' => 7, 'H' => 7];
    $q = ['E' => [], 'M' => [], 'H' => []];
    foreach (array_reverse($pool) as $p) { $lv = $p['level'] ?? 'M'; if ($lv === 'B') $lv = 'E'; if ($lv === 'S') $lv = 'H'; if (!isset($q[$lv])) $lv = 'M'; $q[$lv][] = $p; } /* newest first */
    $per = array_sum($want); $sets = max(1, intdiv(count($pool), $per)); $chunks = [];
    for ($c = 0; $c < $sets; $c++) {
        $items = [];
        foreach ($want as $lv => $n) for ($k = 0; $k < $n && $q[$lv]; $k++) $items[] = array_shift($q[$lv]);
        foreach (['M', 'H', 'E'] as $lv) while (count($items) < $per && $q[$lv]) $items[] = array_shift($q[$lv]);
        $chunks[] = $items;
    }
    $out = [];
    $today = (int) floor((current_time('timestamp')) / 86400);
    for ($d = 0; $d < $days && $d < $sets; $d++) {
        $day = $today - $d; $date = gmdate('Y-m-d', $day * 86400); $items = [];
        foreach ($all as $p) if (strpos($p['id'], 'p') === 0 && empty($p['special']) && ($p['date'] ?? '') === $date) $items[] = $p;
        /* passages stamped with an added time (bot or new sets) sit on top of the day they were added, newest first */
        $bt = array_values(array_filter($all, function ($p) use ($date) { return (!empty($p['bot']) || (!empty($p['both']) && empty($p['special']) && ($p['level'] ?? '') !== 'S')) && substr((string) ($p['added'] ?? ''), 0, 10) === $date; }));
        usort($bt, function ($x, $y) { return strcmp($y['added'], $x['added']) ?: (crc32($x['id']) <=> crc32($y['id'])); });
        $items = array_merge($d === 0 ? $super : [], $bt, $items, $chunks[(($day % $sets) + $sets) % $sets]);
        $out[] = ['date' => $date, 'items' => $items];
    }
    return $out;
}

/* Today's slot passage (exam hall): slot 0 morning, 1 afternoon, 2 evening */
function eh_slot_passage($lang, $slot) {
    $d = eh_passage_days($lang, 1);
    $items = $d[0]['items'];
    if (!$items) return null;
    $rot = array_slice($items, -3);
    return $rot[$slot] ?? $items[0];
}

/* Live Typing. Default: 30 UPSSSC Junior Assistant tests a day (15 English + 15 Hindi), all open the whole day;
   the set of passages moves on every day. Option eh_live_schedule (JSON [{"exam":"slug","start":"07:00","end":"10:40"}])
   replaces this list with timed slots when it is filled in. */
/* days that have their own news set, newest first (never a future day) */
function eh_live_days() {
    $today = wp_date('Y-m-d'); $d = [];
    foreach (eh_passages() as $p) if (!empty($p['day']) && $p['day'] <= $today) $d[$p['day']] = 1;
    krsort($d);
    return array_keys($d);
}
function eh_live_hc_slug() { return 'allahabad-high-court-ro-aro-english-typing-ahc'; }
function eh_live_schedule($want = '') {
    $date = wp_date('Y-m-d');
    $j = json_decode((string) get_option('eh_live_schedule', ''), true);
    $out = [];
    if (!is_array($j) || !$j) {
        /* 6 English + 6 Hindi a day: 2 Easy, 2 Moderate, 2 Hard in each language. Every test is a full-length text:
           the day's passage first, then more passages of the same level, so nobody runs out of words. */
        $day = (int) floor(current_time('timestamp') / 86400);
        $groups = ['Super Hard' => ['S'], 'Easy' => ['B', 'E'], 'Moderate' => ['M'], 'Hard' => ['H']];
        /* 20 Dec 2026 (owner): daily Live Typing is now the Allahabad High Court RO/ARO test: English only, 20 minutes, Submit any time.
           The UPSSSC 3284 set (?set=3284) still uses the Junior Assistant English + Hindi tests. */
        $hc = $want !== '3284' && eh_exam(eh_live_hc_slug());
        $langs = $hc ? [['en', eh_live_hc_slug(), 'English']] : [['en', 'upsssc-assistants-english-typing-test', 'English'], ['hi', 'upsssc-assistants-hindi-typing-test', 'Hindi']];
        foreach ($langs as $x) {
            $e = eh_exam($x[1]); if (!$e) continue;
            $e['name'] = $hc ? 'Allahabad High Court RO/ARO English Typing' : 'UPSSSC Junior Assistant ' . $x[2] . ' Typing';
            $every = eh_passages($x[0]);
            /* news set: passages written from the day's news (field "day"). The newest set up to today is shown in full: 10 Easy, 10 Moderate, 10 Hard. */
            $nd = '';
            foreach ($every as $p) if (!empty($p['day']) && $p['day'] <= $date && $p['day'] > $nd) $nd = $p['day'];
            if ($want && $want <= $date) foreach ($every as $p) if (($p['day'] ?? '') === $want) { $nd = $want; break; }
            if ($want === '3284') { $nd = '3284'; $e['name'] = 'UPSSSC 3284 Junior Assistant ' . $x[2] . ' Typing'; } /* exam-pattern set: easy matter like the real 3284 typing test */
            $all = array_values(array_filter($every, function ($p) use ($nd) { return empty($p['special']) && strpos($p['id'], 'p') !== 0 && (!empty($p['bot']) || ($nd === '3284' && !empty($p['in3284'])) || ($nd ? ($p['day'] ?? '') === $nd : empty($p['day']))); /* bot passages: in every list (Live + 3284) */ }));
            $need = max((int) ceil($e['target'] * 1.3), (int) $e['minutes'] * 720); /* enough text for well over 100 WPM */
            $no = 0;
            foreach ($groups as $label => $lv) {
                $pool = array_values(array_filter($all, function ($p) use ($lv) { return in_array($p['level'], $lv, true); }));
                $n = count($pool); if (!$n) continue;
                $per = $nd ? $n : 2;
                for ($k = 0; $k < $per && $k < $n; $k++) {
                    $start = $nd ? $k : ($day * 2 + $k) % $n; $seq = []; $len = 0;
                    for ($q = 0; $q < $n && $q < ($hc ? 24 : 8); $q++) { $seq[] = $pool[($start + $q) % $n]; $len += $seq[$q]['chars'] + 1; if ($len >= $need && ($q >= 1 || $hc)) break; } /* 22 Dec 2026 (owner): High Court live passage that is already full length on its own is shown alone, never joined with another passage */
                    $out[] = ['exam' => $e, 'lang' => $x[0], 'passage' => $seq[0], 'plist' => $seq, 'chars' => max(0, $len - 1), 'level' => $nd === '3284' ? (!empty($seq[0]['tag']) ? $seq[0]['tag'] : '3284 Pattern') : $label, 'no' => ++$no, 'allday' => true, 'news' => $nd,
                        'start' => '12:00 AM', 'end' => '11:59 PM', 's' => 0, 'e' => 1439, 'date' => $date];
                }
            }
        }
        /* mix the levels in the list: Easy, Moderate, Hard, Easy, Moderate, Hard ... in each language */
        $mixed = [];
        /* Super Hard passages stay on top of the list (English first, then Hindi) */
        foreach (['en', 'hi'] as $lg) foreach ($out as $r) if ($r['lang'] === $lg && $r['level'] === 'Super Hard') $mixed[] = $r;
        foreach ($out as $r) if ($r['level'] === 'Evening Shift' || $r['level'] === 'New' || strpos($r['level'], 'Review') !== false) $mixed[] = $r; /* 3284: latest shift passages on top */
        foreach (['en', 'hi'] as $lg) {
            $by = [];
            foreach ($out as $r) if ($r['lang'] === $lg) $by[$r['level']][] = $r;
            for ($i = 0, $more = true; $more; $i++) { $more = false; foreach (['Easy', 'Moderate', 'Hard', '3284 Pattern'] as $lv) if (isset($by[$lv][$i])) { $mixed[] = $by[$lv][$i]; $more = true; } }
        }
        /* newest added passages (date + time) on top, latest first */
        $new = []; $old = [];
        foreach ($mixed as $k => $r) { if (!empty($r['passage']['added'])) $new[] = [$r['passage']['added'], $k, $r]; else $old[] = $r; }
        if ($new) { usort($new, function ($x, $y) { return strcmp($y[0], $x[0]) ?: strcmp($x[2]['lang'], $y[2]['lang']) ?: (crc32($x[2]['passage']['id']) <=> crc32($y[2]['passage']['id'])); }); /* same time: English first, then a fixed random mix of levels */ $mixed = array_merge(array_column($new, 2), $old); }
        foreach ($mixed as $i => &$r) $r['no'] = $i + 1; unset($r);
        return $mixed;
    }
    foreach ($j as $r) {
        $e = eh_exam($r['exam'] ?? ''); if (!$e) continue;
        $lang = $e['lang'] === 'hi' ? 'hi' : 'en';
        $pool = array_values(array_filter(eh_passages($lang), function ($p) { return empty($p['special']); }));
        $p = $pool ? $pool[abs(crc32($date . $e['slug'])) % count($pool)] : null;
        $toMin = function ($t) { $x = explode(':', (string) $t); return ((int) $x[0]) * 60 + (int) ($x[1] ?? 0); };
        $out[] = ['exam' => $e, 'lang' => $lang, 'passage' => $p, 'start' => $r['start'], 'end' => $r['end'], 's' => $toMin($r['start']), 'e' => $toMin($r['end']), 'date' => $date];
    }
    return $out;
}
