<?php
/* Admin Panel (/xl-admin/). Logic: inc/xl-admin.php, look: assets/eh-mains.css + assets/eh-xla.css. Admin-only (checked before this file loads). */
if (!defined('ABSPATH')) exit;
$tab = sanitize_key($_GET['t'] ?? 'home'); if (!in_array($tab, ['home', 'typing', 'mocks', 'rank', 'ahc', 'pay', 'students', 'copies', 'check', 'admins', 'study'], true)) $tab = 'home';
$isChk = $tab === 'check' || ($tab === 'copies' && !empty($_GET['c']));
$isMns = !$isChk && in_array($tab, ['ahc', 'pay', 'students', 'copies', 'study'], true);
$vis = function_exists('eh_xlv_visits') ? eh_xlv_visits() : ['today' => 0, 'week' => 0];
$s = function_exists('eh_mns_pay_stats') ? eh_mns_pay_stats() : ['students' => 0, 'today' => 0, 'live_n' => 0, 'live_sum' => 0, 'test_n' => 0, 'open' => 0];
$c = function_exists('eh_mns_counts') ? eh_mns_counts() : [];
$ready = function_exists('eh_mns_pay_ready') && eh_mns_pay_ready(); $live = $ready && eh_rzp_mode() === 'live';
$rs = function ($p) { return '₹' . number_format_i18n(((int) $p) / 100); };
$dt = function ($t) { return $t ? wp_date('d M, h:i A', (int) $t) : '-'; };
get_header(); ?>
<div class="mn xla">
<section class="xla-top"><div class="mn-w">
  <p class="mn-kick"><i></i> सिर्फ़ एडमिन को दिखता है</p>
  <h1><?php echo $isChk ? 'कॉपी <em>जाँच</em>' : 'Admin <em>Panel</em>'; ?></h1>
  <p class="xla-sub">पूरी वेबसाइट का हाल: टाइपिंग, मॉक टेस्ट, रैंक चेकर और AHC Mains। <?php echo esc_html(wp_date('d M, h:i A')); ?> तक।</p>
  <?php if (!empty($_GET['ok'])) echo '<p class="xla-ok">सेव हो गया।</p>'; if (!empty($_GET['err'])) echo '<p class="xla-ok xla-bad">' . esc_html(sanitize_text_field(rawurldecode(wp_unslash($_GET['err'])))) . '</p>'; ?>
  <?php if ($isChk): ?>
  <div class="xla-kpis">
    <div><b><?php echo (int) ($c['pend'] ?? 0); ?></b><span>कॉपियाँ जाँच बाकी</span></div>
    <div><b><?php echo (int) ($c['drafted'] ?? 0); ?></b><span>ड्राफ़्ट तैयार</span></div>
    <div><b><?php echo (int) ($c['rel'] ?? 0); ?></b><span>रिज़ल्ट जारी</span></div>
    <div><b><?php echo (int) ($c['today'] ?? 0); ?></b><span>आज जमा हुईं</span></div>
  </div>
  <?php elseif (!$isMns): $ty = function_exists('eh_xlv_typing') ? eh_xlv_typing() : []; ?>
  <div class="xla-kpis">
    <div><b><?php echo number_format_i18n($vis['today']); ?></b><span>आज विज़िटर</span></div>
    <div><b><?php echo number_format_i18n((int) ($ty['k']['today'] ?? 0)); ?></b><span>आज टाइपिंग टेस्ट</span></div>
    <div><b><?php echo number_format_i18n((int) ($ty['k']['users'] ?? 0)); ?></b><span>7 दिन में टाइप करने वाले</span></div>
    <div><b><?php echo (int) ($c['pend'] ?? 0); ?></b><span>Mains कॉपियाँ जाँच बाकी</span></div>
  </div>
  <?php else: ?>
  <div class="xla-kpis">
    <div><b><?php echo (int) $s['students']; ?></b><span>बैच में विद्यार्थी</span></div>
    <div><b><?php echo (int) $s['today']; ?></b><span>आज जुड़े</span></div>
    <div><b><?php echo esc_html($rs($s['live_sum'])); ?></b><span>असली कमाई (<?php echo (int) $s['live_n']; ?> पेमेंट)</span></div>
    <div><b><?php echo (int) ($c['pend'] ?? 0); ?></b><span>कॉपियाँ जाँच बाकी</span></div>
  </div>
  <div class="xla-state">
    <p><span class="xla-dot <?php echo $ready ? 'on' : 'off'; ?>"></span> पेमेंट: <b><?php echo $ready ? ($live ? 'चालू · Live keys (असली पैसा)' : 'चालू · Test keys (असली पैसा नहीं कटता)') : 'बंद · keys नहीं डाली'; ?></b> · फ़ीस ₹<?php echo esc_html(number_format_i18n(eh_mns_fee())); ?> · टेस्ट पेमेंट: <?php echo (int) $s['test_n']; ?> · अधूरे: <?php echo (int) $s['open']; ?></p>
  </div>
  <?php if (!$live): $pk = function_exists('eh_mns_pay_check') ? eh_mns_pay_check() : []; ?>
  <div class="xla-live">
    <h3>असली पेमेंट (Live) कैसे चालू करें</h3>
    <ol>
      <li>Razorpay Dashboard में ऊपर <b>Live mode</b> चुनें → Account &amp; Settings → <b>API Keys</b> → Generate Live Key.</li>
      <li>WP admin → UPSSSC Alert → AHC Mains → <b>बैच और पेमेंट</b> खोलें, Key ID (rzp_live_…) और Key Secret दोनों डालकर सेव करें। Keys कहीं और (चैट, बॉट, यहाँ) न डालें।</li>
      <li>यहीं नीचे <b>₹1 से पेमेंट जाँचें</b> से ₹1 भरें। Live में यह ₹1 सच में कटेगा और आपके Razorpay खाते में आएगा।</li>
      <li>जाँच सफल हो जाए तो नीचे "सेटिंग" में <b>सिर्फ़ बैच वाले (paid) टेस्ट दे सकें</b> चालू करें, और तैयार हों तब <b>Mains सेक्शन सबको दिखाएँ</b>।</li>
    </ol>
    <p class="xla-muted">Test keys से जुड़े विद्यार्थी Live keys डालते ही बैच में नहीं गिने जाएँगे, उन्हें असली ₹<?php echo esc_html(number_format_i18n(eh_mns_fee())); ?> भरना होगा। एडमिन से जोड़े गए विद्यार्थी बने रहेंगे।<?php if (($pk['auth'] ?? '') === 'bad') echo ' <b>अभी की keys Razorpay ने नहीं मानीं' . (!empty($pk['err']) ? ': ' . esc_html($pk['err']) : '') . '।</b>'; ?></p>
    <a class="mn-btn" href="<?php echo esc_url(admin_url('admin.php?page=eh-mns#pay')); ?>">Live keys डालने का पेज खोलें</a>
  </div>
  <?php endif; ?>
  <div class="xla-links">
    <a class="mn-btn" href="<?php echo esc_url(eh_xla_url('check')); ?>">कॉपी जाँच डेस्क<?php echo !empty($c['pend']) ? ' · ' . (int) $c['pend'] . ' बाकी' : ''; ?></a>
    <a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_mns_url()); ?>">Mains पेज देखें</a>
    <a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_mns_url() . 'learn/'); ?>">हर सेक्शन की गाइड</a>
    <a class="mn-btn mn-btn-o" href="<?php echo esc_url(admin_url('admin.php?page=eh-mns#pay')); ?>">Razorpay keys (WP admin)</a>
  </div>
  <?php endif; ?>
</div></section>

<section class="xla-body"><div class="mn-w">
  <nav class="xla-tabs xla-main"><?php foreach (['home' => 'ओवरव्यू', 'typing' => 'टाइपिंग', 'mocks' => 'मॉक टेस्ट', 'rank' => 'रैंक चेकर', 'ahc' => 'AHC Mains', 'check' => 'कॉपी जाँच' . (!empty($c['pend']) ? ' · ' . (int) $c['pend'] : ''), 'admins' => 'एडमिन'] as $k => $l) echo '<a class="' . ($k === $tab || ($k === 'ahc' && $isMns) || ($k === 'check' && $isChk) ? 'on' : '') . ($k === 'check' ? ' xla-chktab' : '') . '" href="' . esc_url(eh_xla_url($k)) . '">' . esc_html($l) . '</a>'; ?></nav>
  <?php if ($isMns): ?>
  <div class="xla-set">
    <form method="post" class="xla-card"><?php wp_nonce_field('eh_xla_set'); ?><input type="hidden" name="xla" value="switches"><input type="hidden" name="t" value="<?php echo esc_attr($tab); ?>">
      <h3>सेटिंग</h3>
      <label class="xla-sw"><input type="checkbox" name="public" value="1" <?php checked(eh_mns_public()); ?>><span><b>Mains सेक्शन सबको दिखाएँ</b><small>बंद = सिर्फ़ एडमिन को दिखता है, बाकी सबको पेज नहीं मिलता।</small></span></label>
      <label class="xla-sw"><input type="checkbox" name="gate" value="1" <?php checked(eh_mns_gate()); ?>><span><b>सिर्फ़ बैच वाले (paid) टेस्ट दे सकें</b><small>चालू = बाकी को ₹<?php echo esc_html(number_format_i18n(eh_mns_fee())); ?> भरकर जुड़ने का बटन दिखेगा।</small></span></label>
      <button class="mn-btn">सेटिंग सेव करें</button>
    </form>
    <form method="post" class="xla-card"><?php wp_nonce_field('eh_xla_set'); ?><input type="hidden" name="xla" value="fee"><input type="hidden" name="t" value="<?php echo esc_attr($tab); ?>">
      <h3>बैच फ़ीस</h3>
      <p class="xla-fee">₹ <input type="number" name="fee" min="1" max="100000" value="<?php echo (int) eh_mns_fee(); ?>" inputmode="numeric"></p>
      <small class="xla-muted">विद्यार्थी को यही रकम दिखेगी और कटेगी।</small>
      <button class="mn-btn mn-btn-o">फ़ीस सेव करें</button>
    </form>
  </div>

  <?php if ($ready): ?>
  <div class="xla-card xla-chk">
    <h3>₹1 से पेमेंट जाँचें</h3>
    <p class="xla-muted"><?php echo $live ? 'Live keys लगी हैं: ₹1 सच में कटेगा और Razorpay में आपके खाते में आएगा।' : 'Test keys लगी हैं: असली पैसा नहीं कटेगा, Razorpay की टेस्ट वाली UPI या कार्ड से भरें।'; ?> यह पेमेंट किसी को बैच में नहीं जोड़ता और कमाई में नहीं गिना जाता, नीचे पेमेंट सूची में "₹1 जाँच" लिखा आएगा।</p>
    <button type="button" class="mn-btn" id="xla-pay1">₹1 का पेमेंट करें</button>
    <p class="xla-res" id="xla-res" hidden></p>
  </div>
  <?php endif; ?>

  <nav class="xla-sub2"><?php foreach (['ahc' => 'स्टूडेंट-वाइज़ कॉपियाँ', 'copies' => 'सभी कॉपियाँ', 'pay' => 'पेमेंट', 'students' => 'बैच के विद्यार्थी', 'study' => 'स्टडी PDF'] as $k => $l) echo '<a class="' . ($k === $tab ? 'on' : '') . '" href="' . esc_url(eh_xla_url($k)) . '">' . esc_html($l) . '</a>'; ?></nav>
  <?php endif; ?>

  <div class="xla-list">
  <?php if (in_array($tab, ['home', 'typing', 'mocks', 'rank', 'ahc'], true)):
    include __DIR__ . '/xl-admin-views.php';
  elseif ($isChk && !empty($_GET['c'])):
    include __DIR__ . '/xl-admin-copy.php';
  elseif ($tab === 'check'):
    include __DIR__ . '/xl-admin-check.php';
  elseif ($tab === 'pay'):
    $rows = eh_mns_pay_rows(100);
    if (!$rows) echo '<p class="xla-empty">अभी कोई पेमेंट नहीं।</p>';
    foreach ($rows as $r): ?>
    <div class="xla-row"><div><b><?php echo esc_html($r['name']); ?></b><small><?php echo esc_html($r['email']); ?></small></div>
      <div class="xla-r"><b><?php echo esc_html($rs($r['amount'])); ?></b><small><?php if (eh_mns_pay_kind_label($r)) echo '<span class="xla-tag">' . esc_html(eh_mns_pay_kind_label($r)) . '</span> '; ?><span class="xla-tag <?php echo $r['status'] === 'paid' ? 'ok' : ''; ?>"><?php echo esc_html(eh_mns_pay_status_label($r['status'])); ?></span> <?php echo $r['mode'] === 'live' ? 'Live' : 'Test'; ?> · <?php echo esc_html($dt($r['paid'] ?: $r['created'])); ?></small></div></div>
  <?php endforeach;
  elseif ($tab === 'study'):
    $have = eh_mns_study_list(); ?>
    <form method="post" enctype="multipart/form-data" class="xla-card xla-study"><?php wp_nonce_field('eh_xla_set'); ?><input type="hidden" name="xla" value="study"><input type="hidden" name="t" value="study">
      <h3>Mains स्टडी PDF</h3>
      <p class="xla-muted">हर खाने में उसकी PDF चुनें और <b>अपलोड करें</b> दबाएँ। फ़ाइलें private फ़ोल्डर में रहती हैं: सिर्फ़ लॉगिन किए Mains विद्यार्थी (बैच वाला नियम चालू हो तो सिर्फ़ paid) ही पढ़/डाउनलोड कर पाएँगे। Mains पेज और हर सेक्शन की गाइड पर दिखेंगी। नई PDF चुनने पर पुरानी बदल जाती है। अधिकतम 40 MB।</p>
      <?php foreach (eh_mns_study_slots() as $k => $m): $x = $have[$k] ?? null; ?>
      <div class="xla-row xla-up"><div><b><?php echo esc_html($k . ' · ' . $m['t']); ?></b><small><?php echo $x ? (!empty($x['theme']) ? 'theme वाली PDF · ' : 'अपलोड है · ') . esc_html(($x['p'] ? $x['p'] . ' पेज · ' : '') . size_format((int) $x['s'], 0) . ' · ' . $dt($x['at'])) . ' · <a href="' . esc_url(eh_mns_study_url($k)) . '" target="_blank" rel="noopener">खोलें</a>' : 'अभी कोई फ़ाइल नहीं'; ?></small></div>
        <div class="xla-r"><input type="file" name="pdf[<?php echo esc_attr($k); ?>]" accept="application/pdf,.pdf"></div></div>
      <?php endforeach; ?>
      <button class="mn-btn">अपलोड करें</button>
    </form>
  <?php elseif ($tab === 'students'):
    $st = eh_mns_batch_students(300);
    if (!$st) echo '<p class="xla-empty">बैच में अभी कोई विद्यार्थी नहीं।</p>';
    foreach ($st as $x): ?>
    <div class="xla-row"><div><b><?php echo esc_html($x['name']); ?></b><small><?php echo esc_html($x['email']); ?></small></div>
      <div class="xla-r"><b><?php echo $x['amount'] ? esc_html($rs($x['amount'])) : '-'; ?></b><small><?php echo esc_html($x['how'] . ' · ' . $dt($x['at'])); ?></small></div></div>
  <?php endforeach;
  elseif ($tab === 'copies'):
    global $wpdb; $tb = eh_mns_table();
    $rows = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tb)) === $tb ? array_map('eh_mns_tick', $wpdb->get_results("SELECT * FROM $tb ORDER BY (status='submitted') DESC, id DESC LIMIT 100", ARRAY_A) ?: []) : [];
    if (function_exists('eh_dpf_form_html')) echo eh_dpf_form_html();
    echo '<p class="xla-muted">जाँच बाकी ' . (int) ($c['pend'] ?? 0) . ' · ड्राफ़्ट तैयार ' . (int) ($c['drafted'] ?? 0) . ' · जारी ' . (int) ($c['rel'] ?? 0) . ' · अभी लिख रहे ' . (int) ($c['running'] ?? 0) . '</p>';
    if (!$rows) echo '<p class="xla-empty">अभी कोई कॉपी नहीं।</p>';
    foreach ($rows as $r): $u = get_userdata((int) $r['uid']); $ts = eh_mns_test($r['test']); ?>
    <div class="xla-row"><div><b>#<?php echo (int) $r['id']; ?> · <?php echo esc_html($u ? $u->display_name : '-'); ?></b><small><?php echo esc_html(($ts['title'] ?? $r['test']) . ' · ' . (eh_mns_modes()[$r['mode']] ?? $r['mode'])); ?></small></div>
      <div class="xla-r"><b><?php echo esc_html(eh_mns_status_label($r)); ?></b><small><?php echo $r['status'] === 'released' ? 'अंक ' . esc_html((float) $r['total']) : esc_html($dt($r['submitted'])); ?><?php if ($r['mode'] !== 'typing') echo ' · <a href="' . esc_url(add_query_arg('c', (int) $r['id'], eh_xla_url('check'))) . '">' . ($r['status'] === 'released' ? 'देखें' : 'जाँचें') . '</a>'; ?></small></div></div>
  <?php endforeach;
  else:
    echo '<p class="xla-muted">वेबसाइट पर ये WordPress अकाउंट एडमिन (Administrator) हैं। इन्हीं से लॉगिन करने पर यह पैनल और Mains पेज दिखता है।</p>';
    foreach (eh_xla_admins() as $a): ?>
    <div class="xla-row"><div><b><?php echo esc_html($a['name']); ?></b><small><?php echo esc_html($a['email']); ?></small></div><div class="xla-r"><span class="xla-tag ok">Admin</span></div></div>
  <?php endforeach; endif; ?>
  </div>
</div></section>
</div>
<?php get_footer();
