<?php
/* भारतीय अर्थव्यवस्था (Economics) PYQ — अलग, छिपा हुआ पेज (/economics-pyq/). सिर्फ लॉगिन वाले; हर यूज़र का ★ / याद / हटाया हुआ user meta में सेव (हर डिवाइस पर वही). */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    add_rewrite_rule('^economics-pyq/?$', 'index.php?eh_ecpyq=1', 'top');
    if (get_option('eh_ecpyq_rw') !== '2') { flush_rewrite_rules(false); update_option('eh_ecpyq_rw', '2'); }
});
add_filter('query_vars', function ($v) { $v[] = 'eh_ecpyq'; return $v; });
/* रीराइट नियम पर निर्भर न रहें: पता /economics-pyq/ हो तो सीधे यही पेज */
add_action('parse_request', function ($wp) {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $base = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($base !== '' && strpos($path, $base . '/') === 0) $path = substr($path, strlen($base) + 1);
    if ($path === 'economics-pyq') $wp->query_vars = ['eh_ecpyq' => '1'];
}, 1);
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_ecpyq') ? true : $pre; });

function eh_ecpyq_state() {
    $state = json_decode((string) get_user_meta(get_current_user_id(), 'eh_ecpyq_state', true), true);
    if (!is_array($state)) $state = [];
    foreach (['k', 'h', 'd'] as $k) if (empty($state[$k]) || !is_array($state[$k])) $state[$k] = new stdClass();
    return $state;
}

add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/ecpyq', [
        'methods' => 'GET',
        'permission_callback' => function () { return is_user_logged_in(); },
        'callback' => function () { nocache_headers(); return eh_ecpyq_state(); },
    ]);
    register_rest_route('eh/v1', '/ecpyq', [
        'methods' => 'POST',
        'permission_callback' => function () { return is_user_logged_in(); },
        'callback' => function (WP_REST_Request $r) {
            $in = $r->get_json_params();
            $clean = ['k' => [], 'h' => [], 'd' => []];
            foreach (['k', 'h', 'd'] as $k) {
                if (!empty($in[$k]) && is_array($in[$k])) {
                    foreach ($in[$k] as $id => $v) {
                        if (preg_match('/^\d{1,4}$/', (string) $id) && (int) $id < 10000 && $v) $clean[$k][(string) (int) $id] = 1;
                    }
                }
                if (!$clean[$k]) $clean[$k] = new stdClass();
            }
            if (!empty($in['p']) && is_array($in['p'])) {
                $clean['p'] = ['c' => max(1, min(16, (int) ($in['p']['c'] ?? 1))), 'g' => max(0, min(500, (int) ($in['p']['g'] ?? 0)))];
            }
            update_user_meta(get_current_user_id(), 'eh_ecpyq_state', wp_json_encode($clean));
            return ['ok' => true];
        },
    ]);
});

add_action('template_redirect', function () {
    if (!get_query_var('eh_ecpyq')) return;
    global $wp_query;
    $wp_query->is_404 = false;
    status_header(200);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    if (!is_user_logged_in()) {
        wp_safe_redirect(eh_login_page_url(home_url('/economics-pyq/')));
        exit;
    }
    $data = file_get_contents(EH_DIR . '/data/economics-pyq.json');
    $u = wp_get_current_user();
    $cfg = ['api' => esc_url_raw(rest_url('eh/v1/ecpyq')), 'nonce' => wp_create_nonce('wp_rest'), 'state' => eh_ecpyq_state(), 'home' => home_url('/'),
        'user' => $u->display_name ?: $u->user_login, 'email' => $u->user_email,
        'logout' => wp_logout_url(home_url('/economics-pyq/'))];
    $html = file_get_contents(EH_DIR . '/templates/economics-pyq.html');
    $html = str_replace('<head>', '<head><meta name="robots" content="noindex,nofollow">', $html);
    $html = str_replace('/*DATA*/[]', $data, $html);
    $html = str_replace('/*CFG*/{}', wp_json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html);
    echo $html;
    exit;
}, 0);
