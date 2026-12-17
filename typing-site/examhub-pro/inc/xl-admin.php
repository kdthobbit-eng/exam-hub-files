<?php
/* Front-end admin panel (/xl-admin/) for site admins (WordPress Administrator role, manage_options), 15 Dec 2026.
 * Owner finds WP admin awkward: same Mains batch data here, phone friendly, in the site's own look.
 * Logged out -> login page; logged in but not admin -> 404. Razorpay keys stay in WP admin only (never shown here). */
if (!defined('ABSPATH')) exit;
define('EH_XLA_SLUG', 'xl-admin');
define('EH_XLA_VER', '1');

function eh_xla_url($tab = '') { return home_url('/' . EH_XLA_SLUG . '/' . ($tab ? '?t=' . rawurlencode($tab) : '')); }
function eh_xla_can() { return is_user_logged_in() && current_user_can('manage_options'); }

add_action('init', function () {
    add_rewrite_rule('^' . EH_XLA_SLUG . '/?$', 'index.php?eh_xla=1', 'top');
    if (get_option('eh_xla_rw') !== EH_XLA_VER) { flush_rewrite_rules(false); update_option('eh_xla_rw', EH_XLA_VER); }
});
add_filter('query_vars', function ($v) { $v[] = 'eh_xla'; return $v; });
add_filter('pre_handle_404', function ($pre) { return get_query_var('eh_xla') ? true : $pre; });
add_filter('pre_get_document_title', function ($t) { return get_query_var('eh_xla') && eh_xla_can() ? 'Admin Panel — ' . eh_opt('brand') : $t; }, 10001);
add_filter('rank_math/frontend/robots', function ($r) { if (get_query_var('eh_xla')) $r['index'] = 'noindex'; return $r; }, 10000);

add_action('template_redirect', function () {
    if (!get_query_var('eh_xla')) return;
    if (!is_user_logged_in()) { $back = eh_xla_url(sanitize_key($_GET['t'] ?? '')); if (!empty($_GET['c'])) $back = add_query_arg('c', (int) $_GET['c'], $back); wp_safe_redirect(eh_login_page_url($back)); exit; }
    global $wp_query;
    if (!current_user_can('manage_options')) { $wp_query->set_404(); status_header(404); nocache_headers(); include get_404_template(); exit; }
    nocache_headers();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xla'])) {
        check_admin_referer('eh_xla_set');
        $k = sanitize_key($_POST['xla']);
        if ($k === 'switches') {
            update_option('eh_mns_public', !empty($_POST['public']) ? '1' : '0', false);
            update_option('eh_mns_gate', !empty($_POST['gate']) ? '1' : '0', false);
        } elseif ($k === 'fee') {
            $f = (int) ($_POST['fee'] ?? 0); if ($f >= 1 && $f <= 100000) update_option('eh_mns_fee', $f, false);
        } elseif ($k === 'study' && function_exists('eh_mns_study_save')) {
            $e = eh_mns_study_save();
            wp_safe_redirect(add_query_arg($e === '' ? ['ok' => 1] : ['err' => rawurlencode($e)], eh_xla_url('study'))); exit;
        } elseif ($k === 'mark' && function_exists('eh_mns_release')) {
            /* checking a copy: save keeps marks hidden; release (the admin's own press, with a confirm) shows them to the student */
            $id = (int) ($_POST['a'] ?? 0); $go = sanitize_key($_POST['go'] ?? 'save'); if (!in_array($go, ['save', 'release', 'unrelease'], true)) $go = 'save';
            $ok = eh_mns_release($id, wp_unslash((array) ($_POST['mk'] ?? [])), get_current_user_id(), $go);
            wp_safe_redirect(add_query_arg(['c' => $id] + ($ok ? ['saved' => $go] : []), eh_xla_url('check'))); exit;
        }
        wp_safe_redirect(add_query_arg('ok', 1, eh_xla_url(sanitize_key($_POST['t'] ?? '')))); exit;
    }
    $wp_query->is_404 = false; $wp_query->is_home = false; $wp_query->is_page = false; $wp_query->is_singular = false;
    status_header(200);
    include EH_DIR . '/templates/xl-admin.php';
    exit;
}, 0);
add_action('wp_enqueue_scripts', function () {
    if (!get_query_var('eh_xla')) return;
    wp_enqueue_style('eh-mns-fonts', 'https://fonts.googleapis.com/css2?family=Mukta:wght@400;500;600;700;800&family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&display=swap', [], null);
    wp_enqueue_style('eh-mns', EH_URI . '/assets/eh-mains.css', ['eh-style'], EH_VER);
    wp_enqueue_style('eh-xla', EH_URI . '/assets/eh-xla.css', ['eh-mns'], EH_VER);
    wp_enqueue_script('eh-xla', EH_URI . '/assets/eh-xla.js', [], EH_VER, true);
    if (!empty($_GET['c']) && in_array(sanitize_key($_GET['t'] ?? ''), ['check', 'copies'], true)) wp_enqueue_script('eh-xlk', EH_URI . '/assets/eh-xlk.js', ['eh-xla'], EH_VER, true);
    wp_add_inline_script('eh-xla', 'window.EHX=' . wp_json_encode(['api' => esc_url_raw(rest_url('eh/v1/mns/')), 'nonce' => wp_create_nonce('wp_rest')]) . ';', 'before');
}, 20);

/* WordPress accounts that count as admin here */
function eh_xla_admins() {
    return array_map(function ($u) { return ['name' => $u->display_name, 'email' => $u->user_email]; }, get_users(['role' => 'administrator', 'orderby' => 'ID', 'number' => 50]));
}

/* a custom WP primary menu also gets the admin-only links (the default menu adds them in eh_default_menu) */
add_filter('wp_nav_menu_items', function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary' || !function_exists('eh_admin_links')) return $items;
    foreach (eh_admin_links() as $l) if (strpos($items, $l[0]) === false) $items .= '<li class="menu-item eh-adm-li"><a href="' . esc_url(home_url($l[0])) . '">' . eh_menu_icon($l[0]) . '<span class="eh-ml">' . esc_html($l[1]) . '</span></a></li>';
    return $items;
}, 20, 2);
