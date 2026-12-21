<?php
/**
 * Exam Hub Pro — typing test theme for xlstudy.in
 */
if (!defined('ABSPATH')) exit;

/* changes with every deploy, so browsers never keep an old script or stylesheet */
define('EH_VER', '1.0.' . (int) @filemtime(__DIR__ . '/style.css') . '.' . substr(preg_replace('/[^a-f0-9]/', '', (string) get_option('eh_deployed_sha', '')), 0, 7));
define('EH_DIR', get_template_directory());
define('EH_URI', get_template_directory_uri());

require EH_DIR . '/inc/data.php';
require EH_DIR . '/inc/windows.php';
require EH_DIR . '/inc/info.php';
require EH_DIR . '/inc/live.php';
require EH_DIR . '/inc/blog.php';
require EH_DIR . '/inc/db.php';
require EH_DIR . '/inc/rest.php';
require EH_DIR . '/inc/admin.php';
require EH_DIR . '/inc/auth.php';
require EH_DIR . '/inc/stats.php';
require EH_DIR . '/inc/tgbot.php';
require EH_DIR . '/inc/mock-tp.php';
require EH_DIR . '/inc/mock.php';
require EH_DIR . '/inc/mock-admin.php';
require EH_DIR . '/inc/mock-mail.php';
require EH_DIR . '/inc/dash-mock.php';
require EH_DIR . '/inc/tg-miniapp.php';
require EH_DIR . '/inc/extra-admins.php';
require EH_DIR . '/inc/survey.php';
require EH_DIR . '/inc/hc-rank.php';
require EH_DIR . '/inc/mains.php';
require EH_DIR . '/inc/mains-learn.php';
require EH_DIR . '/inc/mains-study.php';
require EH_DIR . '/inc/dash-start.php';
require EH_DIR . '/inc/dash-home.php';
require EH_DIR . '/inc/mains-pay.php';
require EH_DIR . '/inc/mains-diag.php';
require EH_DIR . '/inc/mains-daypdf.php';
require EH_DIR . '/inc/xl-admin.php';
require EH_DIR . '/inc/xl-admin-views.php';
require EH_DIR . '/inc/tutor.php';

/* ---------- setup ---------- */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo');
    register_nav_menus(['primary' => 'Header Menu', 'footer' => 'Footer Menu']);
});

add_action('wp_enqueue_scripts', function () {
    /* one combined Google Fonts request per page (was 2–3 separate render-blocking requests) */
    $mock = is_front_page() || in_array(get_query_var('eh_view'), ['mockhub', 'dashboard'], true);
    $hcrp = (bool) get_query_var('eh_hcr');
    $fam = ['Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700', 'Inter:wght@400;500;600;700;800', 'Noto+Sans+Devanagari:wght@400;500;600;700;800'];
    $fam[] = ($mock || $hcrp) ? 'Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800' : 'Bricolage+Grotesque:opsz,wght@12..96,800';
    $fam[] = is_front_page() ? 'Instrument+Serif:ital@0;1' : 'Instrument+Serif:ital@1';
    if ($mock || $hcrp) $fam[] = 'Mukta:wght@400;600;800'; /* speed 20 Dec 2026: 3 weights instead of 5 (~250 KB less on the home page) */
    if (is_front_page()) $fam[] = 'Tiro+Devanagari+Hindi:ital@0;1';
    wp_enqueue_style('eh-fonts', 'https://fonts.googleapis.com/css2?family=' . implode('&family=', $fam) . '&display=swap', [], null);
    /* speed: the Google Fonts stylesheet no longer holds up the first paint (it loaded first and blocked ~0.75 s on mobile);
       text shows at once in the fallback font and switches when the web font arrives (display=swap) */
    wp_enqueue_style('eh-style', get_stylesheet_uri(), [], EH_VER);
    wp_enqueue_script('eh-site', EH_URI . '/assets/eh-site.js', [], EH_VER, true);
    /* the home page no longer shows the mock cards (17 Dec), so it skips the mock stylesheet */
    if ($mock && !is_front_page()) wp_enqueue_style('eh-mock', EH_URI . '/assets/eh-mock.css', ['eh-style'], EH_VER);
    if (get_query_var('eh_view') === 'dashboard') { wp_enqueue_style('eh-dash', EH_URI . '/assets/eh-dash.css', ['eh-style'], EH_VER); }
    if (is_front_page()) {
        wp_enqueue_style('eh-home', EH_URI . '/assets/eh-home.css', ['eh-style'], EH_VER);
        wp_enqueue_script('eh-home', EH_URI . '/assets/eh-home.js', [], EH_VER, true);
    }
});
add_filter('style_loader_tag', function ($tag, $handle, $href) {
    if ($handle !== 'eh-fonts' || is_admin()) return $tag;
    $h = esc_url($href);
    return '<link rel="preload" as="style" id="eh-fonts-css" href="' . $h . '" onload="this.onload=null;this.rel=\'stylesheet\'">'
        . '<noscript><link rel="stylesheet" href="' . $h . '"></noscript>' . "\n";
}, 10, 3);
/* connect to Google Fonts early */
add_filter('wp_resource_hints', function ($urls, $rel) {
    if ($rel === 'preconnect') { $urls[] = 'https://fonts.googleapis.com'; $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin']; }
    return $urls;
}, 10, 2);
/* drop emoji script/styles WordPress adds on every page */
remove_action('wp_head', 'print_emoji_detection_script', 7); remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script'); remove_action('admin_print_styles', 'print_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

/* hide admin bar for normal users */
add_filter('show_admin_bar', function ($show) { return current_user_can('edit_posts') ? $show : false; });

/* ---------- options (chat/wp-cli se badal sakte hain) ---------- */
function eh_opt($key) {
    $defaults = [
        'tg_group'   => 'https://t.me/upssscalert',
        'tg_channel' => 'https://t.me/upssscalertt',
        'tg_join'    => 'https://t.me/joinvijeta2025',
        'youtube'    => 'https://youtube.com/@xlstudy',
        'yt_uploads' => 'UULVgYVqxSwVv2ddAzflWBJT1A,UULFgYVqxSwVv2ddAzflWBJT1A,UUgYVqxSwVv2ddAzflWBJT1A', /* live classes, then videos, then all uploads */
        'whatsapp'   => '919455015600',
        'brand'      => 'UPSSSC ALERT',
        'brand_sub'  => 'by XL Study',
        'brand_typing' => 'Alert Typing', /* name shown in the header of the typing pages */
        'tagline'    => 'Typing practice for government exams — real exam format, fully free',
        'notice'     => 'Daily Live Typing is on: a new passage every day, check your rank',
        'allowed_error' => 5,
    ];
    $v = get_option('eh_' . $key, null);
    $v = ($v === null || $v === '' || $v === false) ? ($defaults[$key] ?? '') : $v;
    return $key === 'brand' ? eh_caps_brand($v) : $v; /* Dec 17 user: name always "UPSSSC ALERT", all capitals */
}
function eh_caps_brand($s) { return is_string($s) ? preg_replace('/upsssc\s+alert/i', 'UPSSSC ALERT', $s) : $s; }
/* Site name everywhere Google reads it (title, og:site_name, WebSite/Organization schema): UPSSSC ALERT */
if (!is_admin()) add_filter('option_blogname', 'eh_caps_brand');
add_filter('rank_math/json_ld', function ($data) {
    array_walk_recursive($data, function (&$v, $k) { if ($k === 'name' || $k === 'alternateName') $v = eh_caps_brand($v); });
    return $data;
}, 99);

/* ---------- routes ---------- */
add_action('init', function () {
    add_rewrite_rule('^exams/?$', 'index.php?eh_view=exams', 'top');
    add_rewrite_rule('^exam/([^/]+)/?$', 'index.php?eh_view=exam&eh_slug=$matches[1]', 'top');
    add_rewrite_rule('^typing/([^/]+)/?$', 'index.php?eh_view=typing&eh_slug=$matches[1]', 'top');
    add_rewrite_rule('^demo-typing/?$', 'index.php?eh_view=typing&eh_slug=demo', 'top');
    add_rewrite_rule('^live-typing/?$', 'index.php?eh_view=live', 'top');
    add_rewrite_rule('^results/?$', 'index.php?eh_view=results', 'top');
    add_rewrite_rule('^my-dashboard/?$', 'index.php?eh_view=dashboard', 'top');
    add_rewrite_rule('^typing-history/?$', 'index.php?eh_view=dashboard', 'top');
    add_rewrite_rule('^result/([0-9]+-[a-z0-9]+)/?$', 'index.php?eh_view=result&eh_slug=$matches[1]', 'top');
    add_rewrite_rule('^exam-hall-typing/?$', 'index.php?eh_view=examhall', 'top');
    add_rewrite_rule('^download-passages/?$', 'index.php?eh_view=download', 'top');
    add_rewrite_rule('^typing-insight/?$', 'index.php?eh_view=insight', 'top');
    add_rewrite_rule('^blog/?$', 'index.php?eh_view=blog', 'top');
    add_rewrite_rule('^exam-based-result/?$', 'index.php?eh_view=results', 'top');
    add_rewrite_rule('^stet-mock-x9k4/?$', 'index.php?eh_view=stetmock', 'top');
    add_rewrite_rule('^super-tet-mock/?$', 'index.php?eh_view=supertet', 'top');
    add_rewrite_rule('^mock-test/?$', 'index.php?eh_view=mockhub', 'top');
    add_rewrite_rule('^(faqs|about-us|declaration|terms-of-service|privacy-policy|contact-us)/?$', 'index.php?eh_view=info&eh_slug=$matches[1]', 'top');
    if (get_option('eh_rewrite_ver') !== '6') { flush_rewrite_rules(false); update_option('eh_rewrite_ver', '6'); }
});
add_filter('query_vars', function ($v) { $v[] = 'eh_view'; $v[] = 'eh_slug'; return $v; });

add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_view') ? true : $pre; });

add_action('template_redirect', function () {
    $view = get_query_var('eh_view');
    if (!$view) return;
    global $wp_query;
    $slug = get_query_var('eh_slug');
    $file = EH_DIR . '/templates/' . sanitize_file_name($view) . '.php';
    $bad = !file_exists($file) || (in_array($view, ['exam', 'typing'], true) && $slug !== 'demo' && !eh_exam($slug));
    if ($bad) { $wp_query->set_404(); status_header(404); nocache_headers(); include get_404_template(); exit; }
    $wp_query->is_404 = false; $wp_query->is_home = false; $wp_query->is_page = false; $wp_query->is_singular = false;
    $wp_query->queried_object = null; $wp_query->queried_object_id = 0;
    status_header(200);
    include $file;
    exit;
}, 1);

add_filter('pre_get_document_title', 'eh_doc_title', 9999);
add_filter('rank_math/frontend/title', 'eh_doc_title', 9999);
function eh_doc_title($t) {
    $view = get_query_var('eh_view');
    if (!$view) return $t;
    $b = eh_opt('brand');
    $slug = get_query_var('eh_slug');
    switch ($view) {
        case 'exams': return 'All Typing Exams — ' . $b;
        case 'exam': $e = eh_exam($slug); return ($e ? $e['name'] : 'Exam') . ' — ' . $b;
        case 'typing': $e = $slug === 'demo' ? null : eh_exam($slug); return ($e ? $e['name'] . (stripos($e['name'], 'test') === false ? ' Test' : '') : 'Demo Typing Test') . ' — ' . $b;
        case 'live': return 'Daily Live Typing — ' . $b;
        case 'results': return 'Exam Based Result & Leaderboard — ' . $b;
        case 'dashboard': return 'My Dashboard — ' . $b;
        case 'result': return 'Performance Dashboard — ' . $b;
        case 'examhall': return 'Exam Hall Typing — ' . $b;
        case 'download': return 'Free Typing Passage PDF Download — ' . $b;
        case 'insight': return 'Typing Insight — ' . $b;
        case 'mockhub': return 'Mock Test — ' . (eh_stet_on() ? 'Super TET, ' : '') . 'TGT, PGT — ' . $b;
        case 'blog': return 'Exam Typing Tips and Rules — ' . $b;
        case 'info': $I = eh_info_pages(); return ($I[$slug]['title'] ?? 'Info') . ' — ' . $b;
    }
    return $t;
}

function eh_view_desc() {
    $view = get_query_var('eh_view');
    $desc = eh_opt('tagline');
    if ($view === 'exam' || $view === 'typing') {
        $e = eh_exam(get_query_var('eh_slug'));
        if ($e) $desc = $e['name'] . ' — ' . eh_target_label($e) . ' in ' . $e['minutes'] . ' minutes. Free online typing test in real exam format, with an instant result and full error details.';
    } elseif ($view === 'exams') $desc = 'SSC, High Court, UPSSSC, DSSSB, KVS, RRB and ' . count(eh_exams()) . '+ government exams. Free typing practice in English, Krutidev and Mangal.';
    return $desc;
}
function eh_view_url() { return home_url(strtok($_SERVER['REQUEST_URI'] ?? '/', '?')); }
add_filter('rank_math/frontend/description', function ($d) { return get_query_var('eh_view') ? eh_view_desc() : $d; }, 9999);
add_filter('rank_math/frontend/canonical', function ($c) { return get_query_var('eh_view') ? eh_view_url() : $c; }, 9999);
add_filter('rank_math/opengraph/url', function ($c) { return get_query_var('eh_view') ? eh_view_url() : $c; }, 9999);
add_filter('rank_math/frontend/robots', function ($r) { if (in_array(get_query_var('eh_view'), ['dashboard', 'result', 'insight', 'stetmock'], true)) { $r['index'] = 'noindex'; } return $r; }, 9999);
/* favicon (used until a Site Icon is set in WordPress) */
add_action('wp_head', function () {
    if (function_exists('has_site_icon') && has_site_icon()) return;
    $u = esc_url(EH_URI . '/assets/favicon-');
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . $u . '32.png"><link rel="icon" type="image/png" sizes="192x192" href="' . $u . '192.png"><link rel="apple-touch-icon" href="' . $u . '180.png">' . "\n";
}, 2);
add_action('login_head', function () { if (!has_site_icon()) echo '<link rel="icon" type="image/png" href="' . esc_url(EH_URI . '/assets/favicon-192.png') . '">'; });
add_action('admin_head', function () { if (!has_site_icon()) echo '<link rel="icon" type="image/png" href="' . esc_url(EH_URI . '/assets/favicon-192.png') . '">'; });

/* home page title and description for search engines and link previews (Rank Math reads these) */
function eh_home_title() { return eh_opt('brand') . ' — Courses, Mock Tests and Free Typing Tests'; }
function eh_home_desc() { return eh_opt('brand') . ': notes, daily quiz, mock tests and free exam-style typing practice for UPSSSC and other UP exams.'; }
add_filter('rank_math/frontend/title', function ($t) { return is_front_page() ? eh_home_title() : $t; });
foreach (['rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description'] as $eh_f) add_filter($eh_f, function ($d) { return is_front_page() ? eh_home_desc() : $d; });
foreach (['rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title'] as $eh_f) add_filter($eh_f, function ($t) { return is_front_page() ? eh_home_title() : $t; });
add_filter('rank_math/opengraph/facebook/og_site_name', function () { return eh_opt('brand'); });

add_action('wp_head', function () {
    if (defined('RANK_MATH_VERSION')) return;
    if (get_query_var('eh_view') || is_front_page()) echo '<meta name="description" content="' . esc_attr(eh_view_desc()) . '">' . "\n";
}, 1);

/* ---------- helpers for templates ---------- */
function eh_cat_label($c) {
    return ['court' => 'High Court / Court', 'central' => 'SSC / Railway / Forces', 'central-org' => 'Central Govt. Org', 'state' => 'State Exams', 'other' => 'Other'][$c] ?? $c;
}
function eh_lang_label($l) { return ['en' => 'English', 'hi' => 'Hindi', 'mr' => 'Marathi', 'or' => 'Odia'][$l] ?? $l; }
/* target speed in WPM as shown on exam sites (key based: keys ÷ minutes ÷ 10) */
/* Pass or fail for a saved result row, by the exam's own rule (same as EHEval.verdict in eh-eval.js) */
function eh_result_verdict($row, $e) {
    if (!$e || empty($e['target'])) return ['pass' => (int) ($row['pass'] ?? 0)];
    if (isset($row['typed'])) $row['keys_count'] = max((int) $row['keys_count'], mb_strlen(trim((string) $row['typed']))); /* letters on screen */
    if (($e['eval'] ?? '') === 'upsssc' && !empty($e['wpm'])) {
        $errs = (int) $row['full_m'] + (int) $row['half_m'] / 2;
        $nw = max(0, ((int) $row['keys_count'] > 0 ? (int) $row['keys_count'] / 5 : (int) $row['words']) - max(0, $errs - 5) * 6); /* each mistake after 5: the wrong word + 5 words (as AR Typing) */
        $sp = $nw / max((float) $row['minutes'], (float) $e['minutes'], 0.01);
        return ['pass' => $sp >= (float) $e['wpm'] ? 1 : 0, 'wpm' => $sp];
    }
    if (($e['eval'] ?? '') === 'uppolice' && !empty($e['wpm'])) { /* UP Police: net WPM = (words - mistakes) / 15 min, 85% accuracy */
        $errs = (int) $row['full_m'] + (int) $row['half_m'] / 2; $w = (int) $row['words'];
        $sp = max(0, $w - $errs) / max((float) $row['minutes'], (float) $e['minutes'], 0.01);
        return ['pass' => ($sp >= (float) $e['wpm'] && ($w ? $errs / $w * 100 : 100) <= (float) ($e['allowed'] ?? 15)) ? 1 : 0, 'wpm' => $sp];
    }
    $amount = $e['unit'] === 'keys' ? (int) $row['keys_count'] : (int) $row['words'];
    return ['pass' => ($amount >= (int) $e['target'] && (float) $row['err'] <= (float) ($e['allowed'] ?? 5)) ? 1 : 0];
}
function eh_target_wpm($e) {
    if (!$e) return 0;
    if (!empty($e['wpm'])) return (int) $e['wpm'];
    $m = max(1, (int) $e['minutes']);
    /* official norm: 5 key depressions = 1 word */
    return $e['unit'] === 'keys' ? (int) round($e['target'] / $m / 5) : (int) round($e['target'] / $m);
}
function eh_row_speeds($r, $e = null) {
    /* same numbers as the result page: UPSSSC rule = keystrokes / 5 with the 6-word cut, UP Police = (words - mistakes) / 15 min */
    if ($e && in_array($e['eval'] ?? '', ['upsssc', 'uppolice'], true) && !empty($e['wpm'])) {
        $keys = max((int) $r['keys_count'], mb_strlen(trim((string) ($r['typed'] ?? ''))));
        $m = max((float) $r['minutes'], (float) $e['minutes'], 0.01);
        $g = ($e['eval'] === 'upsssc' && $keys > 0 ? $keys / 5 : (int) $r['words']) / $m;
        $v = eh_result_verdict($r, $e);
        return [number_format($g, 2, '.', ''), number_format((float) ($v['wpm'] ?? 0), 2, '.', ''), (int) $v['pass'], $keys];
    }
    $min = max(1 / 60, (float) $r['minutes']);
    $g = (int) $r['words'] / $min; $n = max(0, (int) $r['words'] - ((int) $r['full_m'] + (int) $r['half_m'] / 2)) / $min;
    return [number_format($g, 2, '.', ''), number_format($n, 2, '.', ''), (int) ($r['pass'] ?? 0), max((int) $r['keys_count'], mb_strlen(trim((string) ($r['typed'] ?? ''))))];
}
function eh_target_label($e) { return number_format_i18n($e['target']) . ($e['unit'] === 'keys' ? ' keys' : ' words'); }

function eh_exam_card($e, $attempts = 0) {
    $url = home_url('/exam/' . $e['slug'] . '/');
    ob_start(); ?>
    <a class="eh-card exam<?php echo eh_is_featured($e['slug']) ? ' feat' : ''; ?>" href="<?php echo esc_url($url); ?>" data-name="<?php echo esc_attr(strtolower($e['name'])); ?>" data-cat="<?php echo esc_attr($e['cat']); ?>" data-lang="<?php echo esc_attr($e['lang']); ?>">
      <div class="eh-card-top">
        <span class="badge lang-<?php echo esc_attr($e['lang']); ?>"><?php echo esc_html(eh_lang_label($e['lang'])); ?></span>
        <?php if (!empty($e['retype'])): ?><span class="badge retype">Retyping</span><?php endif; ?>
        <?php if (eh_is_featured($e['slug'])): ?><span class="badge feat">★ Exam 2026</span><?php endif; ?>
      </div>
      <h3 title="<?php echo esc_attr($e['name']); ?>"><?php echo esc_html($e['name']); ?></h3>
      <div class="eh-card-meta">
        <span><b><?php echo esc_html(number_format_i18n($e['target'])); ?></b> <?php echo $e['unit'] === 'keys' ? 'keys' : 'words'; ?></span>
        <span><b><?php echo (int) $e['minutes']; ?>:00</b> min.</span>
      </div>
      <div class="eh-card-foot"><span>👤 <?php echo esc_html(number_format_i18n($attempts)); ?></span><span class="go">Start →</span></div>
    </a>
    <?php return ob_get_clean();
}

/* two-language text: English + Hindi, switched by html[data-lang] */
function eh_t($en, $hi) { return '<span class="l-en">' . $en . '</span><span class="l-hi" lang="hi">' . $hi . '</span>'; }
function eh_wa_url($text = '') { return 'https://wa.me/' . preg_replace('/\D/', '', (string) eh_opt('whatsapp')) . ($text !== '' ? '?text=' . rawurlencode($text) : ''); }
function eh_last_em($s) { $s = esc_html(trim((string) $s)); $p = strrpos($s, ' '); return $p === false ? $s : substr($s, 0, $p) . ' <em>' . substr($s, $p + 1) . '</em>'; }
function eh_brand_name() {
    $v = function_exists('get_query_var') ? get_query_var('eh_view') : '';
    return is_front_page() || $v === 'dashboard' || get_query_var('eh_hcr') ? eh_opt('brand') : ($v === 'mockhub' ? 'MOCK ALERT' : 'TYPING ALERT');
}
function eh_logo() {
    $name = eh_brand_name();
    return '<span class="eh-logo-mark"><img src="' . esc_url(EH_URI . '/assets/logo-mark-128.webp') . '" alt="" width="64" height="64"></span><span class="eh-logo-txt"><span class="eh-logo-name">' . eh_last_em($name) . '</span>' . (eh_opt('brand_sub') ? '<small>' . esc_html(eh_opt('brand_sub')) . '</small>' : '') . '</span>';
}
/* UPSSSC Junior Assistant typing tests go first in every exam list */
/* exams pinned at the very top of every exam list, with their own colour */
function eh_featured_slugs() { return ['allahabad-high-court-ro-aro-english-typing-ahc']; }
function eh_is_featured($slug) { return in_array($slug, eh_featured_slugs(), true); }
function eh_ja_first($exams) {
    $f = []; $a = []; $b = [];
    foreach ($exams as $e) {
        if (eh_is_featured($e['slug'])) $f[] = $e;
        /* UPSSSC Junior Assistant no longer pinned to the top (exam over, 16 Dec); it stays in the list */
        else $b[] = $e;
    }
    return array_merge($f, $a, $b);
}
/* the parent brand, shown at the side of the home page header */
function eh_xl() {
    $s = trim(preg_replace('/^by\s+/i', '', (string) eh_opt('brand_sub')));
    return $s === '' ? '' : '<span class="eh-xl"><small>by</small><b>' . eh_last_em($s) . '</b></span>';
}

function eh_tg_buttons($class = '') {
    return '<div class="eh-tg ' . esc_attr($class) . '">'
        . '<a class="btn tg" href="' . esc_url(eh_opt('tg_channel')) . '" target="_blank" rel="noopener">📢 Telegram Channel</a>'
        . '<a class="btn tg alt" href="' . esc_url(eh_opt('tg_group')) . '" target="_blank" rel="noopener">💬 Telegram Group</a></div>';
}

/* thin line icons for the menu (same stroke style everywhere) */
function eh_menu_icon($path) {
    $d = [
        '/' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v12h13V9"/><path d="M10 21v-6h4v6"/>',
        '/?site=1' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v12h13V9"/><path d="M10 21v-6h4v6"/>',
        '/live-typing/' => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/>',
        '/exams/' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>',
        '/my-dashboard/' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        '/exam-hall-typing/' => '<path d="M3 21h18M5 21v-9M9.5 21v-9M14.5 21v-9M19 21v-9M2.5 9.5 12 4l9.5 5.5z"/>',
        '/download-passages/' => '<path d="M12 3.5v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 20.5h15"/>',
        '/typing-insight/' => '<path d="M3.5 3.5v17h17"/><path d="m7.5 15 4-4.5 3 3 5.5-6.5"/>',
        '/demo-typing/' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4"/>',
        '/exam-based-result/' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        '/blog/' => '<path d="M9 18h6M10 21.5h4M12 2.5a6.5 6.5 0 0 0-3.5 12V16h7v-1.5A6.5 6.5 0 0 0 12 2.5z"/>',
        '/ahc-ro-aro-rank/' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        '/typing-tutor/' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M7.5 14h5"/><path d="m15.5 9.5 2 2-2 2"/>',
        '/ahc-mains/' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        '/#batches' => '<path d="m2.5 9 9.5-4.5L21.5 9 12 13.5z"/><path d="M6.5 11v5c0 1.4 2.5 3 5.5 3s5.5-1.6 5.5-3v-5"/><path d="M21.5 9v5"/>',
        '/?site=1#batches' => '<path d="m2.5 9 9.5-4.5L21.5 9 12 13.5z"/><path d="M6.5 11v5c0 1.4 2.5 3 5.5 3s5.5-1.6 5.5-3v-5"/><path d="M21.5 9v5"/>',
        '/xl-admin/' => '<path d="M12 2.5 4.5 5.5v6c0 4.6 3.2 8.3 7.5 10 4.3-1.7 7.5-5.4 7.5-10v-6z"/><path d="m9 12 2 2 4-4"/>',
    ];
    if ($path === '/mock-test/') return '<span class="eh-mi eh-mi-live" aria-hidden="true"><i></i></span>';
    return '<span class="eh-mi" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($d[$path] ?? '<circle cx="12" cy="12" r="3"/>') . '</svg></span>';
}
/* default menu if none set */
function eh_member_links() {
    return [
        /* owner's team (16 Dec): typing has two parts only, Typing (all exams) and Live Typing. Exam Hall is hidden (page kept);
           Typing Insight now sits inside My Dashboard. */
        'mock' => ['/mock-test/', 'Live Mock'], 'hcrank' => ['/ahc-ro-aro-rank/', 'HC RO/ARO Rank'], 'exams' => ['/exams/', 'Typing'], 'live' => ['/live-typing/', 'Live Typing'], 'tutor' => ['/typing-tutor/', 'Typing Tutor'], 'history' => ['/my-dashboard/', 'My Dashboard'],
        'download' => ['/download-passages/', 'Download Passages'],
    ];
}
/* extra menu links for site admins only (WordPress Administrator) */
function eh_admin_links() {
    if (!is_user_logged_in() || !current_user_can('manage_options')) return [];
    $l = ['xladmin' => ['/xl-admin/', 'Admin Panel']];
    if (function_exists('eh_mns_visible') && eh_mns_visible()) $l['mains'] = ['/ahc-mains/', 'AHC Mains'];
    return $l;
}
function eh_member_nav($active = '') {
    if (is_user_logged_in()) return ''; /* logged-in users already have these links in the header, like the exam site */
    $h = '<nav class="eh-mnav"><div class="wrap">';
    $h .= '<a href="' . esc_url(home_url('/')) . '">🏠 Home</a>';
    foreach (eh_member_links() as $k => $l) $h .= '<a class="' . ($k === $active ? 'on' : '') . ($k === 'insight' ? ' ins' : '') . '" href="' . esc_url(home_url($l[0])) . '">' . esc_html($l[1]) . '</a>';
    return $h . '</div></nav>';
}
/* custom WP menus also get the Super TET mock link */
add_filter('wp_nav_menu_items', function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary') return $items;
    if (strpos($items, 'super-tet-mock') !== false || strpos($items, 'mock-test') !== false)
        return str_replace([esc_url(home_url('/super-tet-mock/')), '📝 Super TET Mock', 'Super TET Mock'], [esc_url(home_url('/mock-test/')), eh_live_label(), eh_live_label()], $items);
    $li = '<li class="menu-item eh-mock-li"><a href="' . esc_url(home_url('/mock-test/')) . '">' . eh_live_label() . '</a></li>';
    $p = strpos($items, '</li>');
    return $p === false ? $li . $items : substr($items, 0, $p + 5) . $li . substr($items, $p + 5);
}, 10, 2);
/* left slide-in side menu (owner, 17 Dec): [path, label, tone, badge]. tone: live / gold / green / violet / '' */
function eh_side_items() {
    $in = is_user_logged_in();
    $home = $in ? '/?site=1' : '/';
    $l = $in ? [['/my-dashboard/', 'My Dashboard', '', ''], [$home, 'Website Home', '', '']] : [['/', 'Home', '', '']];
    $l[] = ['/mock-test/', 'Live Mock', 'live', 'LIVE'];
    $l[] = ['/ahc-ro-aro-rank/', 'HC RO/ARO Rank', 'gold', '2026'];
    $l[] = [$home . '#batches', 'Batches', '', ''];
    $l[] = ['/exams/', 'Typing (All Exams)', '', ''];
    $l[] = ['/live-typing/', 'Live Typing', 'green', ''];
    $l[] = ['/typing-tutor/', 'Typing Tutor', 'gold', 'NEW'];
    if (!$in) $l[] = ['/demo-typing/', 'Demo Typing', '', ''];
    $l[] = ['/download-passages/', 'Download Passages', '', ''];
    $l[] = ['/exam-based-result/', 'Result', '', ''];
    $l[] = ['/blog/', 'Typing Tips', '', ''];
    if (function_exists('eh_mns_visible') && eh_mns_visible()) $l[] = ['/ahc-mains/', 'AHC Mains', 'violet', current_user_can('manage_options') && !(function_exists('eh_mns_public') && eh_mns_public()) ? 'ADMIN' : ''];
    if ($in && current_user_can('manage_options')) $l[] = ['/xl-admin/', 'Admin Panel', 'violet', ''];
    return $l;
}
function eh_default_menu() {
    $items = is_user_logged_in()
        ? array_merge([['/my-dashboard/', 'Dashboard'], ['/?site=1', 'Website Home']], array_values(array_diff_key(eh_member_links(), ['history' => 1])), array_values(eh_admin_links()))
        : [['/', 'Home'], ['/mock-test/', 'Live Mock'], ['/ahc-ro-aro-rank/', 'HC RO/ARO Rank'], ['/exams/', 'Exams'], ['/demo-typing/', 'Demo Typing'], ['/live-typing/', 'Live Typing'], ['/typing-tutor/', 'Typing Tutor'], ['/exam-based-result/', 'Result'], ['/blog/', 'Typing Tips']];
    echo '<ul class="eh-menu">';
    $cur = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') . '/';
    foreach ($items as $i) echo '<li' . ($cur === $i[0] ? ' class="current-menu-item"' : '') . '><a href="' . esc_url(home_url($i[0])) . '">' . eh_menu_icon($i[0]) . '<span class="eh-ml">' . esc_html($i[1]) . '</span></a></li>';
    echo '</ul>';
}

/* Typing Insight moved into My Dashboard (16 Dec): the old address opens the dashboard's Typing tab */
add_action('template_redirect', function () {
    if (get_query_var('eh_view') !== 'insight') return;
    wp_safe_redirect(add_query_arg('tab', 't', home_url('/my-dashboard/')), 301); exit;
}, 1);
/* owner (16 Dec): a logged-in student never sees the site's home page; the dashboard is their home. ?site=1 opens the real home page */
add_action('template_redirect', function () {
    if (!is_front_page() || !is_user_logged_in() || current_user_can('edit_posts')) return;
    if (isset($_GET['site']) || is_paged() || is_search() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    nocache_headers(); wp_safe_redirect(home_url('/my-dashboard/'), 302); exit;
}, 1);
function eh_site_home_url() { return add_query_arg('site', '1', home_url('/')); }

/* login redirect: normal users go to dashboard */
add_filter('login_redirect', function ($to, $req, $user) {
    if ($user instanceof WP_User && !user_can($user, 'edit_posts')) return ($req && !preg_match('#/wp-admin/?$#', $req)) ? $req : eh_safe_redirect_target();
    return $to;
}, 10, 3);
add_filter('registration_redirect', function () { return wp_login_url(eh_safe_redirect_target()); });

/* login page branding */
add_action('login_enqueue_scripts', function () {
    echo '<style>body.login{background:#f6f3ec;font-family:Inter,sans-serif}.login h1 a{background:none!important;text-indent:0!important;width:auto!important;height:auto!important;font-size:24px;font-weight:800;color:#14161a}.login #nav a,.login #backtoblog a{color:#14161a}.wp-core-ui .button-primary{background:#111;border-color:#111;border-radius:10px}</style>';
});
add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return eh_opt('brand'); });

function eh_initials($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $i = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1));
    if (count($parts) > 1) $i .= mb_strtoupper(mb_substr(end($parts), 0, 1));
    return $i;
}

/* Top ticker: notice + latest typing-tips posts */
function eh_ticker_items() {
    return []; /* top ticker removed */
    $items = [];
    $n = eh_opt('notice'); if ($n) $items[] = [$n, home_url('/live-typing/'), 'Live Typing →'];
    $ps = get_posts(['numberposts' => 10, 'category_name' => 'typing-tips', 'post_status' => 'publish']);
    foreach ($ps as $p) $items[] = [strtok(get_the_title($p), ':') . ' — Typing Rules', get_permalink($p), 'Read Blog'];
    return $items;
}

/* Upcoming exams popup data (option eh_upcoming JSON: {"confirmed":[...],"next":[...]}) */
function eh_upcoming() {
    $j = json_decode((string) get_option('eh_upcoming', ''), true);
    $j = is_array($j) ? $j : [];
    $j += ['confirmed' => [], 'next' => [
        ['tag' => 'LIVE', 'name' => 'Daily Live Typing', 'sub' => 'Live tests for many exams every day, with ranking', 'status' => 'Live Typing Active', 'url' => '/live-typing/'],
        ['tag' => 'PDF', 'name' => 'Passage PDF Download', 'sub' => 'English and Hindi passages by date', 'status' => 'Free', 'url' => '/download-passages/'],
        ['tag' => 'COURT', 'name' => 'Special Passages', 'sub' => 'Court orders, bail orders, office orders and more', 'status' => 'Ready for Practice', 'url' => '/exams/?q=Court'],
    ]];
    return $j;
}

/* UPSSSC 3284: small video card from the exam centre, with a "Typing Skip" note */
function eh_video_3284($cls = '') {
    return ''; /* video card removed everywhere (14 Nov 2026) */
    $u = get_template_directory_uri() . '/assets/';
    return '<div class="eh-3284-vid ' . esc_attr($cls) . '"><p class="eh-3284-vh">🎥 3284 Typing · परीक्षा केंद्र से अभ्यर्थी की बात</p>'
        . '<video controls preload="none" playsinline poster="' . esc_url($u . 'video-3284.jpg') . '"><source src="' . esc_url($u . 'video-3284.mp4') . '" type="video/mp4"></video>'
        . '<p class="eh-3284-skip">🙏 Typing Skip ज़रूर करें</p></div>';
}
function eh_is_3284_exam($x) { $s = (string) ($x['slug'] ?? ''); return ($x['eval'] ?? '') === 'upsssc' && strpos($s, 'assistant') !== false; }

/* 15-12-2026: hidden study pages (PYQ + CA one-liner) removed — clear their old rewrite rules once */
add_action('init', function () { if (get_option('eh_rm_study_pages') !== '1') { flush_rewrite_rules(false); update_option('eh_rm_study_pages', '1', false); } }, 99);

/* ---------- inner page hero + practice tiles (Dec 17; layout idea from the owner's reference site, our colours and words) ---------- */
function eh_hub_head($o) {
    $o += ['title' => '', 'sub' => '', 'kick' => '', 'icon' => '/exams/', 'glyph' => '', 'tone' => 'br', 'right' => null, 'slim' => false];
    $back = is_user_logged_in() ? home_url('/my-dashboard/') : home_url('/');
    if (!empty($o['bare'])) return '<div class="hb-hero hb-bare hb-' . esc_attr($o['tone']) . '">' . ($o['glyph'] !== '' ? '<b class="hb-glyph" aria-hidden="true">' . esc_html($o['glyph']) . '</b>' : '') . '<span class="hb-ico">' . eh_menu_icon($o['icon']) . '</span>' . ($o['kick'] ? '<p class="hb-kick">' . esc_html($o['kick']) . '</p>' : '') . '<h1>' . $o['title'] . '</h1>' . ($o['sub'] ? '<p class="hb-sub">' . $o['sub'] . '</p>' : '') . '</div>';
    $h = '<section class="hb-top' . ($o['slim'] ? ' slim' : '') . '"><div class="wrap">';
    $h .= '<div class="hb-nav"><a class="hb-pill" href="' . esc_url($back) . '"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>' . (is_user_logged_in() ? 'Dashboard' : 'Home') . '</a>';
    if ($o['right']) $h .= '<a class="hb-pill hb-pill-r" href="' . esc_url(home_url($o['right'][1])) . '">' . esc_html($o['right'][0]) . '</a>';
    $h .= '</div><div class="hb-hero hb-' . esc_attr($o['tone']) . '">' . ($o['glyph'] !== '' ? '<b class="hb-glyph" aria-hidden="true">' . esc_html($o['glyph']) . '</b>' : '');
    $h .= '<span class="hb-ico">' . eh_menu_icon($o['icon']) . '</span>';
    if ($o['kick']) $h .= '<p class="hb-kick">' . esc_html($o['kick']) . '</p>';
    $h .= '<h1>' . $o['title'] . '</h1>' . ($o['sub'] ? '<p class="hb-sub">' . $o['sub'] . '</p>' : '') . '</div></div></section>';
    return $h;
}
/* $items: [path, title, line, action, tone] — tones: br, green, blue, gold, rose, violet */
function eh_hub_tiles($title, $items) {
    $h = '<section class="hb-tiles-wrap"><div class="hb-row"><h2>' . esc_html($title) . '</h2><span>' . count($items) . ' विकल्प</span></div><div class="hb-tiles">';
    foreach ($items as $i) {
        $p = strtok($i[0], '?');
        $h .= '<a class="hb-tile hb-' . esc_attr($i[4]) . '" href="' . esc_url(home_url($i[0])) . '"><span class="hb-ti">' . eh_menu_icon($p) . '</span><span class="hb-tx"><b>' . esc_html($i[1]) . '</b><small>' . esc_html($i[2]) . '</small></span><span class="hb-go">' . esc_html($i[3]) . ' <i>→</i></span></a>';
    }
    return $h . '</div></section>';
}

/* speed 20 Dec: the home hero banner is the page's main picture; tell the browser about it before the CSS so it starts downloading at once */
add_action('wp_head', function () {
    if (!is_front_page()) return;
    $a = EH_URI . '/assets/hero-banner-';
    echo '<link rel="preload" as="image" type="image/webp" fetchpriority="high" imagesrcset="' . esc_attr($a . '640.webp 640w, ' . $a . '760.webp 760w, ' . $a . '960.webp 960w, ' . $a . '1774.webp 1774w') . '" imagesizes="(max-width: 900px) 100vw, 46vw">' . "\n";
}, 1);
