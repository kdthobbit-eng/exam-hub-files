<?php
/* CA 2026 One-liner — अलग, छिपा हुआ पेज (/ca-oneliner-2026/). लॉगिन वाले हर यूज़र के लिए (हर किसी का अलग सेव); बोल्ड/हटाया हुआ user meta में सेव. */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    add_rewrite_rule('^ca-oneliner-2026/?$', 'index.php?eh_ca1l=1', 'top');
    if (get_option('eh_ca1l_rw') !== '1') { flush_rewrite_rules(false); update_option('eh_ca1l_rw', '1'); }
});
add_filter('query_vars', function ($v) { $v[] = 'eh_ca1l'; return $v; });
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_ca1l') ? true : $pre; });

function eh_ca1l_allowed() { return is_user_logged_in(); }

add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/ca1l', [
        'methods' => 'POST',
        'permission_callback' => 'eh_ca1l_allowed',
        'callback' => function (WP_REST_Request $r) {
            $in = $r->get_json_params();
            $clean = ['b' => [], 'd' => []];
            foreach (['b', 'd'] as $k) {
                if (!empty($in[$k]) && is_array($in[$k])) {
                    foreach ($in[$k] as $id => $v) {
                        if (preg_match('/^\d\d-\d{1,4}$/', (string) $id)) $clean[$k][$id] = 1;
                    }
                }
            }
            if (!empty($in['p']) && is_array($in['p'])) {
                $t = (string) ($in['p']['t'] ?? 'all');
                $pid = (string) ($in['p']['id'] ?? '');
                $clean['p'] = [
                    't' => preg_match('/^(all|\d\d)$/', $t) ? $t : 'all',
                    'id' => preg_match('/^\d\d-\d{1,4}$/', $pid) ? $pid : null,
                ];
            }
            update_user_meta(get_current_user_id(), 'eh_ca1l_state', wp_json_encode($clean));
            return ['ok' => true];
        },
    ]);
});

add_action('template_redirect', function () {
    if (!get_query_var('eh_ca1l')) return;
    global $wp_query;
    $wp_query->is_404 = false;
    status_header(200);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    if (!is_user_logged_in()) {
        wp_safe_redirect(eh_login_page_url(home_url('/ca-oneliner-2026/')));
        exit;
    }
    if (!eh_ca1l_allowed()) {
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><p style="font:18px sans-serif;padding:30px">यह पेज उपलब्ध नहीं है।</p>';
        exit;
    }
    $data = file_get_contents(EH_DIR . '/data/ca2026.json');
    $state = json_decode((string) get_user_meta(get_current_user_id(), 'eh_ca1l_state', true), true);
    if (!is_array($state)) $state = ['b' => new stdClass(), 'd' => new stdClass()];
    $cfg = ['api' => esc_url_raw(rest_url('eh/v1/ca1l')), 'nonce' => wp_create_nonce('wp_rest'), 'state' => $state];
    $html = file_get_contents(EH_DIR . '/templates/ca1l-page.html');
    $html = str_replace('<head>', '<head><meta name="robots" content="noindex,nofollow">', $html);
    $html = str_replace('/*DATA*/[]', $data, $html);
    $html = str_replace('/*CFG*/{}', wp_json_encode($cfg, JSON_UNESCAPED_UNICODE), $html);
    echo $html;
    exit;
}, 0);
