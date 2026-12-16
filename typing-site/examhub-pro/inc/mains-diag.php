<?php
/* AHC Mains: keep /wp-json/eh/v1/mns/* answers clean JSON, and note what went wrong (16 Dec 2026).
 * Owner saw "सर्वर से जवाब नहीं आया" = the browser got something that was not JSON.
 * 1) Stray output (PHP warnings, DB error HTML) printed during our routes is dropped, so the JSON still reaches the page.
 * 2) A PHP fatal error in our routes is answered as JSON instead of an HTML page.
 * 3) Whatever happened is noted (route, time, short text) and shown to the owner in the bot's Mains view.
 * 4) If the page still got a non-JSON answer (e.g. a hosting firewall page), the page reports status + a short snippet through admin-ajax.
 * Never stored: request bodies, keys, file contents. */
if (!defined('ABSPATH')) exit;

function eh_mns_diag_add($route, $what) {
    $what = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $what)));
    if ($what === '') return;
    $l = get_option('eh_mns_diag', []); if (!is_array($l)) $l = [];
    array_unshift($l, ['t' => time(), 'r' => mb_substr(sanitize_text_field((string) $route), 0, 40), 'w' => mb_substr($what, 0, 220), 'u' => get_current_user_id()]);
    update_option('eh_mns_diag', array_slice($l, 0, 12), false);
}
function eh_mns_diag_is_ours($route) { return strpos((string) $route, '/eh/v1/mns/') === 0; }

add_filter('rest_pre_dispatch', function ($res, $server, $req) {
    if (!eh_mns_diag_is_ours($req->get_route())) return $res;
    $GLOBALS['eh_mns_diag_route'] = $req->get_route();
    $GLOBALS['eh_mns_diag_lvl'] = ob_get_level();
    ob_start();
    register_shutdown_function(function () {
        $e = error_get_last(); if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true) || empty($GLOBALS['eh_mns_diag_route'])) return;
        eh_mns_diag_add($GLOBALS['eh_mns_diag_route'], 'PHP fatal: ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')');
        while (ob_get_level() > 0) @ob_end_clean();
        if (!headers_sent()) { status_header(500); header('Content-Type: application/json; charset=utf-8'); }
        echo wp_json_encode(['ok' => false, 'msg' => 'सर्वर पर गड़बड़ हुई, थोड़ी देर बाद दोबारा कोशिश करें।', 'code' => 'eh_fatal']);
    });
    return $res;
}, 0, 3);
add_filter('rest_pre_serve_request', function ($served, $result, $req) {
    if (!isset($GLOBALS['eh_mns_diag_lvl']) || !eh_mns_diag_is_ours($req->get_route())) return $served;
    $junk = '';
    while (ob_get_level() > $GLOBALS['eh_mns_diag_lvl']) $junk .= (string) ob_get_clean();
    if (trim($junk) !== '') eh_mns_diag_add($req->get_route(), 'छिपा आउटपुट: ' . $junk);
    $st = $result instanceof WP_HTTP_Response ? $result->get_status() : 200;
    if ($st >= 500) { $d = $result->get_data(); eh_mns_diag_add($req->get_route(), 'HTTP ' . $st . ': ' . (is_array($d) ? ($d['msg'] ?? $d['message'] ?? '') : '')); }
    unset($GLOBALS['eh_mns_diag_route']);
    return $served;
}, 0, 3);

/* the page reports a non-JSON answer it got (logged-in users only; short, no body of theirs) */
add_action('wp_ajax_eh_mns_clientlog', function () {
    check_ajax_referer('eh_mns_log', 'n');
    eh_mns_diag_add('page:' . sanitize_key($_POST['p'] ?? ''), 'ब्राउज़र को JSON नहीं मिला · HTTP ' . (int) ($_POST['s'] ?? 0) . ' · ' . sanitize_text_field(wp_unslash($_POST['x'] ?? '')));
    wp_send_json(['ok' => true]);
});

function eh_mns_diag_txt() {
    $l = get_option('eh_mns_diag', []); if (!is_array($l) || !$l) return '';
    $o = "\n\n⚠️ <b>सर्वर की आख़िरी गड़बड़ियाँ</b>";
    foreach (array_slice($l, 0, 4) as $x) $o .= "\n• " . esc_html(wp_date('d M h:i A', (int) $x['t']) . ' · ' . str_replace('/eh/v1/mns/', '', $x['r']) . ' · ' . $x['w']);
    return $o;
}
