<?php
/* AHC Mains study PDFs (owner 17 Dec 2026: "Upload kar do inko bhi" — Master Guide + Section A, B, C, D notes).
 * The theme repo is public on GitHub, so the PDFs are NOT in the theme: an admin uploads them once in the Admin Panel (/xl-admin/?t=study),
 * they are kept in the private Mains folder (eh_mns_dir) and open only through admin-post.php?action=eh_mns_study for users with Mains access. */
if (!defined('ABSPATH')) exit;

function eh_mns_study_slots() {
    return [
        '00' => ['t' => 'Master Guide: Exam Pattern, Rules & Strategy', 'k' => 'Start here', 'hi' => 'पैटर्न, नियम और रणनीति', 'learn' => 'pattern', 'sec' => ''],
        '01' => ['t' => 'Section A: Essay Writing in English', 'k' => 'Section A · 30 marks', 'hi' => 'निबंध', 'learn' => 'essay', 'sec' => 'A'],
        '02' => ['t' => 'Section B: Précis Writing in English', 'k' => 'Section B · 30 marks', 'hi' => 'सार लेखन', 'learn' => 'precis', 'sec' => 'B'],
        '03' => ['t' => 'Section C: Translation English ⇄ Hindi', 'k' => 'Section C · 25 + 25 marks', 'hi' => 'अनुवाद', 'learn' => 'english-to-hindi', 'sec' => 'C1'],
        '04' => ['t' => 'Section D: Comprehension in English', 'k' => 'Section D · 40 marks', 'hi' => 'बोध', 'learn' => 'comprehension', 'sec' => 'D'],
    ];
}
/* [slot => ['f' => file name in eh_mns_dir, 's' => bytes, 'p' => pages, 'at' => time, 'n' => original name]] */
function eh_mns_study() { $v = get_option('eh_mns_study', []); return is_array($v) ? $v : []; }
/* uploaded PDFs in slot order, each with its slot meta */
function eh_mns_study_list() {
    $have = eh_mns_study(); $o = [];
    /* owner 17 Dec 2026 ("मेरी तरफ से हाँ"): the five PDFs also ship with the theme in data/study-pdf/NN.pdf; an Admin Panel upload replaces them */
    $pg = json_decode((string) @file_get_contents(EH_DIR . '/data/study-pdf/pages.json'), true) ?: [];
    foreach (eh_mns_study_slots() as $k => $m) {
        if (!empty($have[$k]['f'])) $o[$k] = $m + $have[$k];
        elseif (is_file($tp = EH_DIR . '/data/study-pdf/' . $k . '.pdf')) $o[$k] = $m + ['f' => $k . '.pdf', 'theme' => 1, 's' => (int) filesize($tp), 'p' => (int) ($pg[$k] ?? 0), 'at' => (int) filemtime($tp), 'n' => $k . '.pdf'];
    }
    return $o;
}
function eh_mns_study_path($x) { return !empty($x['theme']) ? EH_DIR . '/data/study-pdf/' . basename($x['f']) : eh_mns_dir() . '/' . basename($x['f']); }
/* the PDF for a guide page (essay, precis, english-to-hindi, hindi-to-english, comprehension, pattern) */
function eh_mns_study_for_learn($slug) {
    if ($slug === 'hindi-to-english') $slug = 'english-to-hindi';
    foreach (eh_mns_study_list() as $k => $x) if ($x['learn'] === $slug) return [$k, $x];
    return null;
}
function eh_mns_study_url($slot, $dl = false) { return add_query_arg(['action' => 'eh_mns_study', 'p' => $slot] + ($dl ? ['dl' => 1] : []), admin_url('admin-post.php')); }
function eh_mns_pdf_pages($path) {
    $s = (string) @file_get_contents($path); if ($s === '') return 0;
    $n = preg_match_all('#/Type\s*/Page[^s]#', $s);
    if (!$n && preg_match_all('#stream\r?\n(.*?)endstream#s', $s, $m)) /* pages kept in compressed object streams */
        foreach ($m[1] as $z) { $u = @gzuncompress(rtrim($z, "\r\n")); if ($u !== false && strpos($u, '/Page') !== false) $n += preg_match_all('#/Type\s*/Page[^s]#', $u); }
    return $n > 0 && $n < 2000 ? $n : 0;
}

/* admin upload (called from the Admin Panel POST handler, nonce already checked) */
function eh_mns_study_save() {
    if (!current_user_can('manage_options')) return 'No access';
    $dir = eh_mns_dir(); if ($dir === '') return 'Private folder not writable';
    $slots = eh_mns_study_slots(); $done = 0; $err = [];
    foreach (array_keys($slots) as $k) {
        $f = $_FILES['pdf'] ?? null; if (!$f || empty($f['tmp_name'][$k])) continue;
        if ((int) $f['error'][$k] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$k])) { $err[] = $k . ': upload failed'; continue; }
        if ((int) $f['size'][$k] > 40 * 1048576) { $err[] = $k . ': over 40 MB'; continue; }
        $e = eh_mns_study_store($k, $f['tmp_name'][$k], (string) $f['name'][$k], true); if ($e !== '') { $err[] = $k . ': ' . $e; continue; }
        $done++;
    }
    return $err ? implode(' · ', $err) : ($done ? '' : 'No file chosen');
}

/* students open a PDF: login, Mains access (section visible + batch gate), then the file streams from the private folder */
add_action('admin_post_eh_mns_study', 'eh_mns_study_out');
add_action('admin_post_nopriv_eh_mns_study', 'eh_mns_study_out');
function eh_mns_study_out() {
    $k = preg_replace('/[^0-9]/', '', (string) ($_GET['p'] ?? ''));
    if (!is_user_logged_in()) { wp_safe_redirect(eh_login_page_url(eh_mns_url())); exit; }
    if (!eh_mns_access(get_current_user_id())) wp_die('ये नोट्स AHC Mains बैच के विद्यार्थियों के लिए हैं।', 'No access', ['response' => 403]);
    $x = eh_mns_study_list()[$k] ?? null; $p = $x ? eh_mns_study_path($x) : '';
    if (!$x || !is_file($p)) wp_die('File not found', 404);
    $slug = sanitize_title(eh_mns_study_slots()[$k]['t'] ?? 'notes');
    nocache_headers();
    header('Content-Type: application/pdf'); header('Content-Length: ' . filesize($p)); header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="XL-Study-AHC-Mains-' . $k . '-' . $slug . '.pdf"');
    readfile($p); exit;
}

/* the PDF cards (Mains home, learn index) */
function eh_mns_study_cards($compact = false) {
    $list = eh_mns_study_list(); if (!$list) return '';
    $uid = get_current_user_id(); $acc = $uid && eh_mns_access($uid);
    $ic = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5"/><path d="M9 14h6M9 17.5h4"/></svg>';
    $o = '<div class="mn-pdfs' . ($compact ? ' is-s' : '') . '">';
    foreach ($list as $k => $x) {
        $meta = ($x['p'] ? (int) $x['p'] . ' pages · ' : '') . size_format((int) $x['s'], 0);
        $o .= '<div class="mn-pdf"><span class="mn-pdfi">' . $ic . '<em>PDF</em></span><div class="mn-pdfx"><small>' . esc_html($k . ' · ' . $x['k']) . '</small><h3>' . esc_html($x['t']) . '</h3><p>' . esc_html($x['hi'] . ' · ' . $meta) . '</p></div><div class="mn-pdfa">';
        if ($acc) $o .= '<a class="mn-gb" href="' . esc_url(eh_mns_study_url($k)) . '" target="_blank" rel="noopener">Read</a><a class="mn-gb mn-gb-dl" href="' . esc_url(eh_mns_study_url($k, true)) . '">Download</a>';
        elseif (!$uid) $o .= '<a class="mn-gb" href="' . esc_url(eh_login_page_url(eh_mns_url())) . '">Login to read</a>';
        else $o .= '<span class="mn-chip">Batch only</span>';
        $o .= '</div></div>';
    }
    return $o . '</div>';
}

/* store one PDF in a slot (admin upload or the owner's bot); replaces the old file of that slot. '' = ok, else the reason */
function eh_mns_study_store($k, $tmp, $orig, $uploaded = false) {
    if (!isset(eh_mns_study_slots()[$k])) return 'unknown slot';
    $dir = eh_mns_dir(); if ($dir === '') return 'private folder not writable';
    if (!is_file($tmp)) return 'upload failed';
    if (filesize($tmp) > 40 * 1048576) return 'over 40 MB';
    $t = eh_mns_sniff($tmp); if (!$t || $t[0] !== 'pdf') return 'not a PDF';
    $name = 'study-' . $k . '-' . wp_generate_password(16, false) . '.pdf';
    $ok = $uploaded ? @move_uploaded_file($tmp, $dir . '/' . $name) : @rename($tmp, $dir . '/' . $name);
    if (!$ok && !$uploaded) $ok = @copy($tmp, $dir . '/' . $name);
    if (!$ok) return 'could not save';
    @chmod($dir . '/' . $name, 0640);
    $have = eh_mns_study();
    if (!empty($have[$k]['f'])) @unlink($dir . '/' . basename($have[$k]['f']));
    $have[$k] = ['f' => $name, 's' => (int) filesize($dir . '/' . $name), 'p' => eh_mns_pdf_pages($dir . '/' . $name), 'at' => time(), 'n' => sanitize_file_name($orig)];
    update_option('eh_mns_study', $have, false);
    return '';
}

/* owner's bot: a PDF sent to the bot with caption "#study 00" (or a file name starting 00_ … 04_) goes into that slot */
function eh_mns_bot_study($m) {
    $d = $m['document'] ?? []; $cap = (string) ($m['caption'] ?? ''); $fn = (string) ($d['file_name'] ?? '');
    $k = '';
    if (preg_match('/#study\s*(\d{2})/i', $cap, $mm)) $k = $mm[1];
    elseif (stripos($cap, '#study') !== false && preg_match('/^(\d{2})[\s_\-.]/', $fn, $mm)) $k = $mm[1];
    if ($k === '') return '';
    if (!isset(eh_mns_study_slots()[$k])) return '⚠️ Slot ' . esc_html($k) . ' नहीं है। 00 से 04 तक लिखिए।';
    if ((int) ($d['file_size'] ?? 0) > 20 * 1048576) return '⚠️ Telegram से 20 MB तक की फ़ाइल ही आ सकती है। बड़ी फ़ाइल Admin Panel से डालिए।';
    $g = eh_tgb_api('getFile', ['file_id' => (string) ($d['file_id'] ?? '')]); $fp = $g['result']['file_path'] ?? '';
    if (!$fp) return '⚠️ फ़ाइल Telegram से नहीं मिली, फिर भेजिए।';
    $r = wp_remote_get('https://api.telegram.org/file/bot' . eh_tgb_token() . '/' . $fp, ['timeout' => 60]);
    if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return '⚠️ फ़ाइल डाउनलोड नहीं हुई, फिर भेजिए।';
    $tmp = (string) tempnam(get_temp_dir(), 'ehs'); file_put_contents($tmp, wp_remote_retrieve_body($r));
    $e = eh_mns_study_store($k, $tmp, $fn ?: ('study-' . $k . '.pdf')); @unlink($tmp);
    if ($e !== '') return '⚠️ ' . esc_html($k) . ': ' . esc_html($e);
    $x = eh_mns_study()[$k]; $m2 = eh_mns_study_slots()[$k];
    return '✅ स्टडी PDF सेव: <b>' . esc_html($k . ' · ' . $m2['t']) . '</b>' . "\n" . ($x['p'] ? (int) $x['p'] . ' पेज · ' : '') . esc_html(size_format((int) $x['s'], 0)) . "\nMains पेज, Learn पेज और गाइड पर दिखेगी (सिर्फ़ लॉगिन वाले Mains विद्यार्थी)।";
}
