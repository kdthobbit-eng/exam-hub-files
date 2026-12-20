<?php
/* AHC Mains paid batch (owner, 15 Dec 2026: "699 ka batch"). Razorpay Standard Checkout.
 * Keys: the owner types Key ID and Key Secret in WP admin → UPSSSC Alert → AHC Mains. They live only in wp_options
 *   (eh_rzp_kid, eh_rzp_ksec, not autoloaded); never in code, repo, bot or mini app. The secret never leaves the server.
 * Flow: student presses "Pay & Join" → POST eh/v1/mns/order makes a Razorpay order on the server (fee × 100 paise)
 *   → checkout.js → POST eh/v1/mns/paid checks HMAC-SHA256(order_id|payment_id, secret) → user meta eh_mns_paid = 1.
 *   If the browser closed after paying, the page and the next order call ask Razorpay for that order's payments and join the student.
 * Access only bites when "सिर्फ़ बैच वाले (paid)" (eh_mns_gate) is on; the section itself stays admin-only until eh_mns_public is on.
 * Records: table wp_eh_mns_pay. Owner sees payments and batch students in WP admin and in the Telegram mini app (✍️ Mains tab). */
if (!defined('ABSPATH')) exit;

define('EH_MNS_PAY_VER', '2'); /* 2: kind column ('check' = admin's ₹1 check payment, joins nobody) */
function eh_mns_pay_table() { global $wpdb; return $wpdb->prefix . 'eh_mns_pay'; }
function eh_mns_fee() { $f = (int) get_option('eh_mns_fee', 699); return $f > 0 ? $f : 699; }
function eh_rzp_kid() { return trim((string) get_option('eh_rzp_kid', '')); }
function eh_rzp_sec() { return trim((string) get_option('eh_rzp_ksec', '')); }
function eh_mns_pay_ready() { return eh_rzp_kid() !== '' && eh_rzp_sec() !== ''; }
function eh_rzp_mode($kid = null) { $kid = $kid === null ? eh_rzp_kid() : $kid; return strpos($kid, 'rzp_live_') === 0 ? 'live' : 'test'; }
/* a seat bought with Test keys is a trial: it stops counting once Live keys are in, so test payers never get the live batch free */
function eh_mns_test_seat($uid) { return strpos((string) get_user_meta($uid, 'eh_mns_paid_via', true), 'razorpay test') === 0; }
function eh_mns_paid($uid) { return $uid && (bool) get_user_meta($uid, 'eh_mns_paid', true) && !(eh_rzp_mode() === 'live' && eh_mns_test_seat($uid)); }

add_action('init', function () {
    if (get_option('eh_mns_paydb') === EH_MNS_PAY_VER) return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = eh_mns_pay_table(); $c = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        uid bigint(20) unsigned NOT NULL DEFAULT 0,
        order_id varchar(40) NOT NULL DEFAULT '',
        pay_id varchar(40) NOT NULL DEFAULT '',
        amount int(10) unsigned NOT NULL DEFAULT 0,
        mode varchar(5) NOT NULL DEFAULT '',
        status varchar(10) NOT NULL DEFAULT '',
        created int(10) unsigned NOT NULL DEFAULT 0,
        paid int(10) unsigned NOT NULL DEFAULT 0,
        kind varchar(10) NOT NULL DEFAULT '',
        PRIMARY KEY  (id),
        UNIQUE KEY order_id (order_id),
        KEY uid (uid),
        KEY status (status)
    ) $c;");
    update_option('eh_mns_paydb', EH_MNS_PAY_VER);
}, 11);

/* ---------- Razorpay API ---------- */
function eh_rzp_api($method, $path, $body = null) {
    $a = ['method' => $method, 'timeout' => 20, 'headers' => ['Authorization' => 'Basic ' . base64_encode(eh_rzp_kid() . ':' . eh_rzp_sec())]];
    if ($body !== null) { $a['headers']['Content-Type'] = 'application/json'; $a['body'] = wp_json_encode($body); }
    $r = wp_remote_request('https://api.razorpay.com/v1/' . ltrim($path, '/'), $a);
    if (is_wp_error($r)) { eh_rzp_note($method, $path, 0, $r->get_error_message()); return [0, []]; }
    $j = json_decode(wp_remote_retrieve_body($r), true); $code = (int) wp_remote_retrieve_response_code($r);
    eh_rzp_note($method, $path, $code, (string) ($j['error']['description'] ?? ''));
    return [$code, is_array($j) ? $j : []];
}
/* what Razorpay last said about these keys (code + its own error text, never any part of a key); the health check trusts a real order call over a probe */
function eh_rzp_khash() { return substr(md5(eh_rzp_kid() . '|' . eh_rzp_sec()), 0, 12); }
function eh_rzp_note($method, $path, $code, $err) {
    $o = ['h' => eh_rzp_khash(), 'code' => (int) $code, 'at' => time(), 'what' => strtoupper($method) . ' ' . strtok($path, '?'), 'err' => mb_substr(sanitize_text_field($err), 0, 160)];
    if ($method === 'POST' && strpos($path, 'orders') === 0) update_option('eh_rzp_last_order', $o, false);
    update_option('eh_rzp_last', $o, false);
}

/* ---------- join ---------- */
function eh_mns_grant($order_id, $pay_id) {
    global $wpdb; $t = eh_mns_pay_table();
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE order_id = %s", $order_id), ARRAY_A);
    if (!$row) return false;
    if ($row['status'] !== 'paid') {
        $n = $wpdb->query($wpdb->prepare("UPDATE $t SET status = 'paid', pay_id = %s, paid = %d WHERE id = %d AND status <> 'paid'", substr((string) $pay_id, 0, 40), time(), (int) $row['id']));
        if (!$n) return true; /* another request got there first */
        $uid = (int) $row['uid'];
        if (($row['kind'] ?? '') === 'check') { eh_mns_pay_notify($uid, (int) $row['amount'], $row['mode'], true); return true; }
        update_user_meta($uid, 'eh_mns_paid', 1);
        update_user_meta($uid, 'eh_mns_paid_at', time());
        update_user_meta($uid, 'eh_mns_paid_via', 'razorpay ' . $row['mode']);
        eh_mns_pay_notify($uid, (int) $row['amount'], $row['mode']);
    }
    return true;
}
function eh_mns_pay_notify($uid, $paise, $mode, $check = false) {
    if (!function_exists('eh_tgb_api') || !function_exists('eh_mns_owner_ids')) return;
    $u = get_userdata($uid);
    if ($check) { foreach (eh_mns_owner_ids() as $oid) eh_tgb_api('sendMessage', ['chat_id' => $oid, 'text' => '✅ <b>₹' . number_format($paise / 100) . ' जाँच पेमेंट सफल</b> (' . ($mode === 'live' ? 'Live, असली पैसा' : 'Test') . ")
" . esc_html($u ? $u->display_name : '-') . ' · Razorpay से पैसा आया और सर्वर ने पुष्टि कर दी। यह बैच में किसी को नहीं जोड़ता।', 'parse_mode' => 'HTML']); return; }
    $s = eh_mns_pay_stats();
    $txt = '💰 <b>AHC Mains बैच — नया पेमेंट</b>' . ($mode === 'test' ? ' (टेस्ट)' : '') . "\n" . esc_html($u ? $u->display_name : '-') . ' · ₹' . number_format($paise / 100, $paise % 100 ? 2 : 0)
        . "\n\nबैच में कुल: <b>" . $s['students'] . '</b> · आज: ' . $s['today'] . ' · कुल कमाई: ₹' . number_format($s['live_sum'] / 100);
    foreach (eh_mns_owner_ids() as $oid) eh_tgb_api('sendMessage', ['chat_id' => $oid, 'text' => $txt, 'parse_mode' => 'HTML']);
}
/* the student paid but the browser never reported back: ask Razorpay about their open orders */
function eh_mns_pay_reconcile($uid) {
    if (!$uid || eh_mns_paid($uid) || !eh_mns_pay_ready()) return false;
    $key = 'eh_mns_rec_' . $uid; if (get_transient($key)) return false; set_transient($key, 1, 90);
    global $wpdb; $t = eh_mns_pay_table();
    $open = $wpdb->get_results($wpdb->prepare("SELECT order_id, mode FROM $t WHERE uid = %d AND status = 'created' AND kind = '' AND created > %d ORDER BY id DESC LIMIT 3", $uid, time() - 3 * DAY_IN_SECONDS), ARRAY_A) ?: [];
    foreach ($open as $o) {
        if ($o['mode'] !== eh_rzp_mode()) continue; /* keys changed between test and live */
        [$code, $j] = eh_rzp_api('GET', 'orders/' . rawurlencode($o['order_id']) . '/payments');
        if ($code !== 200) continue;
        foreach ((array) ($j['items'] ?? []) as $p) if (($p['status'] ?? '') === 'captured' && ($p['order_id'] ?? '') === $o['order_id']) { eh_mns_grant($o['order_id'], $p['id'] ?? ''); return true; }
    }
    return false;
}

/* health check for the bot: are keys saved, is the Key ID well formed, does Razorpay accept them. Never returns any part of the secret. */
function eh_mns_pay_check() {
    $kid = eh_rzp_kid(); $out = ['kid' => $kid !== '', 'sec' => eh_rzp_sec() !== '', 'form' => (bool) preg_match('/^rzp_(test|live)_[A-Za-z0-9]{8,}$/', $kid), 'mode' => eh_rzp_mode(), 'auth' => 'none'];
    if (!eh_mns_pay_ready()) return $out;
    /* 1) a real order made with these same keys in the last 3 days settles it */
    $lo = get_option('eh_rzp_last_order', []);
    if (is_array($lo) && ($lo['h'] ?? '') === eh_rzp_khash() && (int) ($lo['code'] ?? 0) === 200 && time() - (int) ($lo['at'] ?? 0) < 3 * DAY_IN_SECONDS) { $out['auth'] = 'ok'; $out['how'] = 'order'; return $out; }
    /* 2) otherwise ask Razorpay, read-only: our latest order in this mode, else the payments list */
    $ck = 'eh_mns_pchk2_' . eh_rzp_khash(); $c = get_transient($ck);
    if (!is_array($c)) {
        global $wpdb; $t = eh_mns_pay_table();
        $oid = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) === $t ? (string) $wpdb->get_var($wpdb->prepare("SELECT order_id FROM $t WHERE mode = %s ORDER BY id DESC LIMIT 1", eh_rzp_mode())) : '';
        [$code] = eh_rzp_api('GET', $oid !== '' ? 'orders/' . rawurlencode($oid) : 'payments?count=1');
        if ($code === 404 || ($code !== 200 && $oid !== '')) [$code] = eh_rzp_api('GET', 'payments?count=1');
        $l = get_option('eh_rzp_last', []);
        $c = ['a' => $code === 200 ? 'ok' : ($code === 401 ? 'bad' : 'err' . $code), 'err' => (string) ($l['err'] ?? '')];
        set_transient($ck, $c, $c['a'] === 'ok' ? 600 : 120);
    }
    $out['auth'] = $c['a']; $out['err'] = $c['err']; return $out;
}
function eh_mns_pay_check_txt() {
    $c = eh_mns_pay_check();
    if (!$c['kid'] || !$c['sec']) return '💳 पेमेंट: <b>बंद</b> (' . (!$c['kid'] && !$c['sec'] ? 'keys नहीं डाली' : (!$c['kid'] ? 'Key ID नहीं डाली' : 'Key Secret नहीं डाला')) . ')';
    $m = $c['mode'] === 'live' ? 'Live keys' : 'Test keys';
    if ($c['auth'] === 'ok') return '💳 पेमेंट: <b>चालू ✅</b> · ' . $m . ' · Razorpay ने keys मान लीं · फ़ीस ₹' . eh_mns_fee();
    if ($c['auth'] === 'bad') return '💳 पेमेंट: <b>keys गलत ❌</b> · ' . $m . ' · Razorpay ने Key ID/Secret नहीं माने' . ($c['form'] ? '' : ' (Key ID rzp_test_ या rzp_live_ से शुरू होनी चाहिए)') . (!empty($c['err']) ? ' · Razorpay: ' . esc_html($c['err']) : '') . ' · WP admin में Key ID और Secret एक ही मोड (Test या Live) की होनी चाहिए';
    return '💳 पेमेंट: ⚠️ Razorpay से जवाब नहीं आया (' . esc_html($c['auth']) . '), थोड़ी देर बाद Refresh करें';
}

/* ---------- REST ---------- */
add_action('rest_api_init', function () {
    $in = function () { return is_user_logged_in(); };
    register_rest_route('eh/v1', '/mns/order', ['methods' => 'POST', 'permission_callback' => $in, 'callback' => 'eh_mns_pay_order']);
    register_rest_route('eh/v1', '/mns/paid', ['methods' => 'POST', 'permission_callback' => $in, 'callback' => 'eh_mns_pay_verify']);
    register_rest_route('eh/v1', '/mns/check1', ['methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); }, 'callback' => 'eh_mns_pay_check1']);
});
function eh_mns_pay_order(WP_REST_Request $q) {
    $uid = get_current_user_id();
    if (!eh_mns_visible($uid)) return eh_mns_err('Page not found.', 404);
    if (!eh_mns_pay_ready()) return eh_mns_err('Online payment is not available right now.', 503);
    if (eh_mns_paid($uid) || eh_mns_pay_reconcile($uid)) return ['ok' => true, 'paid' => true];
    global $wpdb; $t = eh_mns_pay_table(); $amt = eh_mns_fee() * 100; $mode = eh_rzp_mode();
    /* reuse this student's recent unpaid order for the same fee, so repeated taps don't make new orders */
    $oid = (string) $wpdb->get_var($wpdb->prepare("SELECT order_id FROM $t WHERE uid = %d AND status = 'created' AND kind = '' AND amount = %d AND mode = %s AND created > %d ORDER BY id DESC LIMIT 1", $uid, $amt, $mode, time() - 6 * HOUR_IN_SECONDS));
    if ($oid === '') {
        $u = wp_get_current_user();
        [$code, $j] = eh_rzp_api('POST', 'orders', ['amount' => $amt, 'currency' => 'INR', 'receipt' => 'mns-' . $uid . '-' . time(), 'payment_capture' => 1,
            'notes' => ['batch' => 'AHC Mains 2026', 'uid' => (string) $uid, 'email' => $u->user_email]]);
        if ($code !== 200 || empty($j['id'])) return eh_mns_err('Could not start the payment. Please try again in a little while.', 502);
        $oid = (string) $j['id'];
        $wpdb->insert($t, ['uid' => $uid, 'order_id' => substr($oid, 0, 40), 'amount' => $amt, 'mode' => $mode, 'status' => 'created', 'created' => time()]);
    }
    $u = wp_get_current_user();
    return ['ok' => true, 'key' => eh_rzp_kid(), 'order' => $oid, 'amount' => $amt, 'currency' => 'INR', 'name' => (string) eh_opt('brand'),
        'desc' => 'AHC Mains 2026 — टेस्ट सीरीज़ बैच', 'prefill' => ['name' => $u->display_name, 'email' => $u->user_email]];
}
/* admin's ₹1 check: same server order + signature check as a student's, a fresh 100-paise order each time, marked kind='check' so it joins nobody and stays out of earnings */
function eh_mns_pay_check1(WP_REST_Request $q) {
    if (!eh_mns_pay_ready()) return eh_mns_err('Razorpay keys नहीं डाली हैं।', 503);
    global $wpdb; $t = eh_mns_pay_table(); $uid = get_current_user_id(); $u = wp_get_current_user();
    [$code, $j] = eh_rzp_api('POST', 'orders', ['amount' => 100, 'currency' => 'INR', 'receipt' => 'chk-' . $uid . '-' . time(), 'payment_capture' => 1, 'notes' => ['kind' => 'admin ₹1 check', 'uid' => (string) $uid]]);
    if ($code !== 200 || empty($j['id'])) return eh_mns_err('Razorpay ने ऑर्डर नहीं बनाया (कोड ' . (int) $code . ')।', 502);
    $wpdb->insert($t, ['uid' => $uid, 'order_id' => substr((string) $j['id'], 0, 40), 'amount' => 100, 'mode' => eh_rzp_mode(), 'status' => 'created', 'created' => time(), 'kind' => 'check']);
    return ['ok' => true, 'key' => eh_rzp_kid(), 'order' => (string) $j['id'], 'amount' => 100, 'currency' => 'INR', 'name' => (string) eh_opt('brand'),
        'desc' => '₹1 जाँच पेमेंट (एडमिन)', 'prefill' => ['name' => $u->display_name, 'email' => $u->user_email], 'mode' => eh_rzp_mode()];
}
function eh_mns_pay_verify(WP_REST_Request $q) {
    $uid = get_current_user_id(); if (!eh_mns_pay_ready()) return eh_mns_err('Online payment is not available right now.', 503);
    $oid = sanitize_text_field((string) ($q['razorpay_order_id'] ?? '')); $pid = sanitize_text_field((string) ($q['razorpay_payment_id'] ?? '')); $sig = (string) ($q['razorpay_signature'] ?? '');
    global $wpdb; $t = eh_mns_pay_table();
    $row = $oid !== '' ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE order_id = %s AND uid = %d", $oid, $uid), ARRAY_A) : null;
    if (!$row || $pid === '' || $sig === '' || !hash_equals(hash_hmac('sha256', $oid . '|' . $pid, eh_rzp_sec()), $sig))
        return eh_mns_err('Could not confirm the payment. If money was deducted, reload the page or message us on WhatsApp.', 400);
    eh_mns_grant($oid, $pid);
    return ['ok' => true, 'paid' => true];
}

/* ---------- numbers (WP admin + mini app) ---------- */
function eh_mns_pay_stats() {
    global $wpdb; $t = eh_mns_pay_table(); $mid = (new DateTime('today', wp_timezone()))->getTimestamp();
    $n = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'eh_mns_paid' AND meta_value = '1'");
    if (eh_rzp_mode() === 'live') $n -= (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} a JOIN {$wpdb->usermeta} b ON b.user_id = a.user_id AND b.meta_key = 'eh_mns_paid_via' AND b.meta_value LIKE 'razorpay test%' WHERE a.meta_key = 'eh_mns_paid' AND a.meta_value = '1'");
    $s = ['students' => max(0, $n), 'today' => 0, 'live_n' => 0, 'live_sum' => 0, 'test_n' => 0, 'open' => 0, 'check_n' => 0];
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return $s;
    $r = $wpdb->get_row($wpdb->prepare("SELECT SUM(status='paid' AND mode='live' AND kind='') ln, SUM(CASE WHEN status='paid' AND mode='live' AND kind='' THEN amount ELSE 0 END) ls, SUM(status='paid' AND mode='test' AND kind='') tn,
        SUM(status='paid' AND kind='' AND paid >= %d) td, SUM(status='created' AND kind='') op, SUM(status='paid' AND kind='check') ck FROM $t", $mid), ARRAY_A) ?: [];
    return ['students' => $s['students'], 'today' => (int) ($r['td'] ?? 0), 'live_n' => (int) ($r['ln'] ?? 0), 'live_sum' => (int) ($r['ls'] ?? 0), 'test_n' => (int) ($r['tn'] ?? 0), 'open' => (int) ($r['op'] ?? 0), 'check_n' => (int) ($r['ck'] ?? 0)];
}
/* who bought the batch (mini app headline, 20 Dec): distinct people with a successful Live ₹ payment; ₹1 checks (kind=check) and Test-key payments never count */
function eh_mns_join_stats() {
    global $wpdb; $t = eh_mns_pay_table(); $mid = (new DateTime('today', wp_timezone()))->getTimestamp();
    $o = ['ppl' => 0, 'today' => 0, 'week' => 0, 'sum' => 0, 'recent' => []];
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return $o;
    $w = "status = 'paid' AND mode = 'live' AND kind = ''";
    $r = $wpdb->get_row($wpdb->prepare("SELECT COUNT(DISTINCT uid) p, COUNT(DISTINCT CASE WHEN paid >= %d THEN uid END) d, COUNT(DISTINCT CASE WHEN paid >= %d THEN uid END) w, SUM(amount) s FROM $t WHERE $w", $mid, time() - 7 * DAY_IN_SECONDS), ARRAY_A) ?: [];
    $o = ['ppl' => (int) ($r['p'] ?? 0), 'today' => (int) ($r['d'] ?? 0), 'week' => (int) ($r['w'] ?? 0), 'sum' => (int) ($r['s'] ?? 0), 'recent' => []];
    foreach ($wpdb->get_results("SELECT uid, MAX(paid) at FROM $t WHERE $w GROUP BY uid ORDER BY at DESC LIMIT 5", ARRAY_A) ?: [] as $x) { $u = get_userdata((int) $x['uid']); $o['recent'][] = ['name' => $u ? $u->display_name : '-', 'at' => (int) $x['at']]; }
    return $o;
}
/* batch students: everyone with eh_mns_paid, whether they paid online or the owner added them by email */
function eh_mns_batch_students($limit = 500) {
    global $wpdb; $t = eh_mns_pay_table();
    $ids = $wpdb->get_col($wpdb->prepare("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'eh_mns_paid' AND meta_value = '1' ORDER BY umeta_id DESC LIMIT %d", $limit)) ?: [];
    $out = [];
    foreach ($ids as $id) {
        $u = get_userdata((int) $id); if (!$u) continue;
        $p = $wpdb->get_row($wpdb->prepare("SELECT amount, mode, paid FROM $t WHERE uid = %d AND status = 'paid' AND kind = '' ORDER BY id DESC LIMIT 1", (int) $id), ARRAY_A);
        $out[] = ['uid' => (int) $id, 'name' => $u->display_name, 'email' => $u->user_email, 'at' => (int) ($p['paid'] ?? get_user_meta((int) $id, 'eh_mns_paid_at', true)),
            'amount' => $p ? (int) $p['amount'] : 0, 'how' => $p ? ($p['mode'] === 'test' ? (eh_rzp_mode() === 'live' ? 'टेस्ट पेमेंट (Live में मान्य नहीं)' : 'टेस्ट पेमेंट') : 'ऑनलाइन') : 'एडमिन ने जोड़ा'];
    }
    return $out;
}
function eh_mns_pay_rows($limit = 100) {
    global $wpdb; $t = eh_mns_pay_table();
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) return [];
    $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t ORDER BY id DESC LIMIT %d", $limit), ARRAY_A) ?: [];
    foreach ($rows as &$r) { $u = get_userdata((int) $r['uid']); $r['name'] = $u ? $u->display_name : '-'; $r['email'] = $u ? $u->user_email : ''; }
    return $rows;
}
function eh_mns_pay_status_label($s) { return ['paid' => 'सफल', 'created' => 'अधूरा'][$s] ?? $s; }
function eh_mns_pay_kind_label($r) { return ($r['kind'] ?? '') === 'check' ? '₹1 जाँच' : ''; }

/* ---------- WP admin ---------- */
add_action('admin_post_eh_mns_pay_settings', function () {
    if (!current_user_can('manage_options')) wp_die('No');
    check_admin_referer('eh_mns_pay_settings');
    $fee = (int) ($_POST['fee'] ?? 0); if ($fee > 0 && $fee <= 100000) update_option('eh_mns_fee', $fee, false);
    if (!empty($_POST['clear'])) { delete_option('eh_rzp_kid'); delete_option('eh_rzp_ksec'); }
    else {
        $kid = preg_replace('/[^A-Za-z0-9_]/', '', (string) wp_unslash($_POST['kid'] ?? ''));
        $sec = preg_replace('/[^A-Za-z0-9_]/', '', (string) wp_unslash($_POST['ksec'] ?? ''));
        if ($kid !== '') update_option('eh_rzp_kid', $kid, false);
        if ($sec !== '') update_option('eh_rzp_ksec', $sec, false); /* blank = keep the saved secret */
    }
    $msg = 'pay';
    if (eh_mns_pay_ready()) { $c = eh_mns_pay_check(); $msg = $c['auth'] === 'ok' ? 'payok' : 'paybad'; }
    wp_safe_redirect(admin_url('admin.php?page=eh-mns&saved=' . $msg . '#pay')); exit;
});
function eh_mns_pay_admin() {
    $s = eh_mns_pay_stats(); $ready = eh_mns_pay_ready(); $kid = eh_rzp_kid(); $sec = eh_rzp_sec();
    $sv = sanitize_key($_GET['saved'] ?? '');
    if ($sv === 'payok') echo '<div class="notice notice-success"><p>Razorpay keys सही हैं, जुड़ गया।</p></div>';
    if ($sv === 'paybad') { $l = get_option('eh_rzp_last', []); echo '<div class="notice notice-error"><p>Razorpay ने ये keys नहीं मानीं। Key ID और Key Secret दोनों एक ही मोड (Test या Live) के होने चाहिए, दोबारा देखकर डालें।' . (!empty($l['err']) ? ' Razorpay का जवाब: ' . esc_html($l['err']) : '') . '</p></div>'; } ?>
<h2 id="pay" style="margin-top:28px">बैच और पेमेंट (Razorpay)</h2>
<p>बैच में विद्यार्थी: <b><?php echo (int) $s['students']; ?></b> · आज जुड़े: <?php echo (int) $s['today']; ?> · असली पेमेंट: <?php echo (int) $s['live_n']; ?> (₹<?php echo esc_html(number_format($s['live_sum'] / 100)); ?>) · टेस्ट पेमेंट: <?php echo (int) $s['test_n']; ?> · अधूरे: <?php echo (int) $s['open']; ?></p>
<p>स्थिति: <?php echo $ready ? '<b style="color:#0f8a4f">चालू</b> · ' . (eh_rzp_mode() === 'live' ? '<b>Live keys</b> (असली पैसा)' : '<b>Test keys</b> (असली पैसा नहीं कटेगा)') : '<b style="color:#c2281d">बंद</b> (keys नहीं डाली)'; ?>
<?php if ($ready && !eh_mns_gate()) echo ' · <span style="background:#fff3cd;padding:2px 8px;border-radius:4px">ऊपर "सिर्फ़ बैच वाले (paid) विद्यार्थी" चालू करने पर ही टेस्ट के लिए पेमेंट ज़रूरी होगा</span>'; ?></p>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off"><?php wp_nonce_field('eh_mns_pay_settings'); ?><input type="hidden" name="action" value="eh_mns_pay_settings">
<table class="form-table">
<tr><th>बैच फ़ीस (₹)</th><td><input type="number" name="fee" min="1" max="100000" value="<?php echo (int) eh_mns_fee(); ?>" style="width:120px"> <small>विद्यार्थी को यही रकम दिखेगी और कटेगी।</small></td></tr>
<tr><th>Razorpay Key ID</th><td><input type="text" name="kid" value="<?php echo esc_attr($kid); ?>" placeholder="rzp_test_… या rzp_live_…" style="width:320px" spellcheck="false"></td></tr>
<tr><th>Razorpay Key Secret</th><td><input type="password" name="ksec" value="" placeholder="<?php echo $sec !== '' ? 'सेव है, बदलना हो तभी नया डालें' : 'Key Secret'; ?>" style="width:320px" autocomplete="new-password"> <small>Secret सिर्फ़ सर्वर पर रहता है, पेज पर कभी नहीं दिखता।</small></td></tr>
<tr><th></th><td><label><input type="checkbox" name="clear" value="1"> keys हटा दें (पेमेंट बंद)</label></td></tr>
</table>
<p><small>Keys: Razorpay Dashboard → Account &amp; Settings → API Keys। पहले Test Mode की keys डालकर एक पेमेंट आज़माएँ, फिर Live keys डालें।</small></p>
<p><button class="button button-primary">पेमेंट सेटिंग सेव करें</button></p></form>
<h3>बैच के विद्यार्थी</h3>
<table class="widefat striped" style="max-width:900px"><thead><tr><th>नाम</th><th>ईमेल</th><th>कैसे</th><th>रकम</th><th>कब</th></tr></thead><tbody>
<?php $st = eh_mns_batch_students(300); if (!$st) echo '<tr><td colspan="5">अभी कोई नहीं।</td></tr>';
foreach ($st as $x) echo '<tr><td>' . esc_html($x['name']) . '</td><td>' . esc_html($x['email']) . '</td><td>' . esc_html($x['how']) . '</td><td>' . ($x['amount'] ? '₹' . esc_html(number_format($x['amount'] / 100)) : '-') . '</td><td>' . ($x['at'] ? esc_html(wp_date('d M Y, h:i A', $x['at'])) : '-') . '</td></tr>'; ?>
</tbody></table>
<h3>सभी पेमेंट (नए पहले)</h3>
<table class="widefat striped"><thead><tr><th>#</th><th>विद्यार्थी</th><th>रकम</th><th>स्थिति</th><th>मोड</th><th>Order ID</th><th>Payment ID</th><th>समय</th></tr></thead><tbody>
<?php $rows = eh_mns_pay_rows(150); if (!$rows) echo '<tr><td colspan="8">अभी कोई पेमेंट नहीं।</td></tr>';
foreach ($rows as $r) echo '<tr><td>' . (int) $r['id'] . '</td><td>' . esc_html($r['name']) . '<br><small>' . esc_html($r['email']) . '</small></td><td>₹' . esc_html(number_format($r['amount'] / 100)) . '</td><td>' . esc_html(eh_mns_pay_status_label($r['status'])) . '</td><td>' . esc_html($r['mode'] === 'live' ? 'Live' : 'Test') . '</td><td><code>' . esc_html($r['order_id']) . '</code></td><td><code>' . esc_html($r['pay_id'] ?: '-') . '</code></td><td>' . esc_html(wp_date('d M, h:i A', (int) ($r['paid'] ?: $r['created']))) . '</td></tr>'; ?>
</tbody></table>
<?php }

/* ---------- Telegram mini app (owner only) ---------- */
add_action('rest_api_init', function () {
    $own = function () { $u = function_exists('eh_tgapp_user') ? eh_tgapp_user() : null; return $u && function_exists('eh_tgb_role') && eh_tgb_role($u['id']) === 'owner'; };
    /* 20 Dec (owner: "सबको अलाउ करो"): every bot admin can see the Mains numbers; the two switches stay owner-only */
    $team = function () { return function_exists('eh_tgapp_user') && (bool) eh_tgapp_user(); };
    register_rest_route('eh/v1', '/tgapp/mns', ['methods' => 'GET', 'permission_callback' => $team, 'callback' => function () {
        $rows = array_map(function ($r) { return ['name' => $r['name'], 'email' => $r['email'], 'amt' => (int) $r['amount'], 'st' => $r['status'], 'mode' => $r['mode'], 'at' => (int) ($r['paid'] ?: $r['created'])]; }, eh_mns_pay_rows(60));
        return ['pay' => eh_mns_pay_stats(), 'copies' => eh_mns_counts(), 'fee' => eh_mns_fee(), 'ready' => eh_mns_pay_ready(), 'mode' => eh_rzp_mode(),
            'join' => eh_mns_join_stats(), 'owner' => ($tu = eh_tgapp_user()) && eh_tgb_role($tu['id']) === 'owner', 'public' => eh_mns_public(), 'gate' => eh_mns_gate(), 'students' => eh_mns_batch_students(300), 'orders' => $rows, 'page' => eh_mns_url(), 'admin' => admin_url('admin.php?page=eh-mns'), 'at' => wp_date('h:i A')];
    }]);
    /* the two switches; keys and fee stay in WP admin */
    register_rest_route('eh/v1', '/tgapp/mnsset', ['methods' => 'POST', 'permission_callback' => $own, 'callback' => function (WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $k = (string) ($p['k'] ?? '');
        if (!in_array($k, ['public', 'gate'], true)) return ['ok' => false];
        update_option('eh_mns_' . $k, !empty($p['v']) ? '1' : '0', false);
        return ['ok' => true, 'public' => eh_mns_public(), 'gate' => eh_mns_gate()];
    }]);
});
