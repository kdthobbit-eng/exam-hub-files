<?php
/* XL Study Typing Tutor — /typing-tutor/ (20 Dec 2026, owner's ask).
   Three courses: English, Hindi Remington Gail / Krutidev (same keys as the site's tests), Hindi Mangal Inscript.
   Lessons: assets/eh-tutor-data.js (built and key-checked by typing-site/tools-tutor/build.js). Engine: assets/eh-tutor.js.
   Login only: guests see a login panel. Progress: user meta eh_tut_prog = {course:{lessonId:{s,w,a,n,t}}}. */
if (!defined('ABSPATH')) exit;
define('EH_TUT_SLUG', 'typing-tutor');

add_action('init', function () {
    add_rewrite_rule('^' . EH_TUT_SLUG . '/?$', 'index.php?eh_tut=1', 'top');
    add_rewrite_rule('^xl-typing-tutor/?$', 'index.php?eh_tut=1', 'top');
    if (get_option('eh_tut_rw') !== '1') { flush_rewrite_rules(false); update_option('eh_tut_rw', '1'); }
});
add_filter('query_vars', function ($v) { $v[] = 'eh_tut'; return $v; });
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_tut') ? true : $pre; });
add_filter('pre_get_document_title', function ($t) {
    return get_query_var('eh_tut') ? 'XL Study Typing Tutor — English & Hindi (Remington Gail, Krutidev, Mangal Inscript) — ' . eh_opt('brand') : $t;
}, 10001);
add_action('template_redirect', function () {
    if (!get_query_var('eh_tut')) return;
    global $wp_query;
    $wp_query->is_404 = false; $wp_query->is_home = false; $wp_query->is_page = false; $wp_query->is_singular = false;
    status_header(200);
    include EH_DIR . '/templates/tutor.php';
    exit;
}, 0);
add_action('wp_enqueue_scripts', function () {
    if (!get_query_var('eh_tut')) return;
    wp_enqueue_style('eh-tutor', EH_URI . '/assets/eh-tutor.css', ['eh-style'], EH_VER);
    if (!is_user_logged_in()) return;
    wp_enqueue_script('eh-hindi', EH_URI . '/assets/eh-hindi.js', [], EH_VER, true);
    wp_enqueue_script('eh-tutor-data', EH_URI . '/assets/eh-tutor-data.js', [], EH_VER, true);
    wp_enqueue_script('eh-tutor', EH_URI . '/assets/eh-tutor.js', ['eh-hindi', 'eh-tutor-data'], EH_VER, true);
    $u = wp_get_current_user();
    wp_localize_script('eh-tutor', 'EHTUTCFG', [
        'rest' => esc_url_raw(rest_url('eh/v1/tutor')),
        'nonce' => wp_create_nonce('wp_rest'),
        'prog' => eh_tut_prog(get_current_user_id()),
        'name' => $u ? $u->display_name : '',
    ]);
}, 20);

function eh_tut_prog($uid) {
    $p = get_user_meta((int) $uid, 'eh_tut_prog', true);
    return is_array($p) ? $p : (object) [];
}

add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/tutor', [
        'methods' => 'POST',
        'permission_callback' => function () { return is_user_logged_in(); },
        'callback' => function (WP_REST_Request $r) {
            $c = (string) $r->get_param('c'); $l = (string) $r->get_param('l');
            if (!in_array($c, ['en', 'rem', 'insc'], true) || !preg_match('/^(en|rem|insc)-\d{1,3}$/', $l) || strpos($l, $c . '-') !== 0) return new WP_Error('bad', 'Bad lesson', ['status' => 400]);
            $s = max(0, min(3, (int) $r->get_param('s')));
            $w = max(0, min(250, (int) round((float) $r->get_param('w'))));
            $a = max(0, min(100, (int) round((float) $r->get_param('a'))));
            $uid = get_current_user_id();
            $p = get_user_meta($uid, 'eh_tut_prog', true); if (!is_array($p)) $p = [];
            $o = $p[$c][$l] ?? ['s' => 0, 'w' => 0, 'a' => 0, 'n' => 0];
            $p[$c][$l] = ['s' => max((int) $o['s'], $s), 'w' => max((int) $o['w'], $w), 'a' => $a, 'n' => (int) $o['n'] + 1, 't' => time()];
            update_user_meta($uid, 'eh_tut_prog', $p);
            /* daily count for the owner's stats (bot) */
            $k = 'eh_tut_day_' . wp_date('Ymd'); update_option($k, (int) get_option($k, 0) + 1, false);
            return ['ok' => true, 'p' => $p[$c][$l]];
        },
    ]);
});

/* owner bot / admin: lessons finished today and yesterday */
function eh_tut_stats_line() {
    $t = (int) get_option('eh_tut_day_' . wp_date('Ymd'), 0);
    $y = (int) get_option('eh_tut_day_' . wp_date('Ymd', time() - DAY_IN_SECONDS), 0);
    return '⌨️ Typing Tutor: आज ' . $t . ' पाठ पूरे · कल ' . $y;
}
