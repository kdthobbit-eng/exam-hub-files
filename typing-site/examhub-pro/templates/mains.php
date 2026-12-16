<?php
/* AHC Mains (/ahc-mains/ and /ahc-mains/a/<n>/). Logic: inc/mains.php, look: assets/eh-mains.css, behaviour: assets/eh-mains.js.
 * Light ivory and white, orange accent, like the HC rank checker and Live Mock pages (owner: no black blocks). */
if (!defined('ABSPATH')) exit;
$view = get_query_var('eh_mns'); $uid = get_current_user_id();
$ar = '<svg class="mn-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$R = null; $T = null;
if ($view === 'a') {
    if (!$uid) { wp_safe_redirect(eh_login_page_url(eh_mns_url((int) get_query_var('eh_mns_id')))); exit; }
    $R = eh_mns_row((int) get_query_var('eh_mns_id'));
    if ($R && (int) $R['uid'] !== $uid && !current_user_can('manage_options')) $R = null;
    $T = $R ? eh_mns_test($R['test']) : null;
}
if ($uid && $view !== 'a' && function_exists('eh_mns_pay_reconcile')) eh_mns_pay_reconcile($uid); /* paid but the browser closed before it reported back */
$cfg = ['api' => esc_url_raw(rest_url('eh/v1/mns/')), 'nonce' => wp_create_nonce('wp_rest'), 'login' => eh_login_page_url(eh_mns_url()), 'in' => (bool) $uid, 'now' => time(), 'chunk' => EH_MNS_CHUNK, 'fileMax' => EH_MNS_FILE_MAX, 'totalMax' => EH_MNS_TOTAL_MAX, 'filesMax' => EH_MNS_FILES_MAX, 'ajax' => admin_url('admin-ajax.php'), 'lognonce' => $uid ? wp_create_nonce('eh_mns_log') : ''];
if ($R && $T) {
    $tm = eh_mns_times($R);
    $cfg['a'] = ['id' => (int) $R['id'], 'status' => $R['status'], 'mode' => $R['mode'], 'started' => (int) $R['started'], 'writeEnd' => $tm['write_end'], 'uploadEnd' => $tm['upload_end'],
        'gap' => $tm['gap'], 'submitted' => (int) $R['submitted'], 'typed' => (int) $R['typing_rid'] > 0, 'typingUrl' => eh_mns_typing_url($R), 'files' => eh_mns_files_public($R),
        'secs' => array_map(function ($s) { return ['k' => strtoupper($s['k']), 'l' => eh_mns_sec_short(strtoupper($s['k'])), 'n' => $s['hi'] ?? $s['name']]; }, $T['sections'] ?? [])];
}
wp_add_inline_script('eh-mns', 'window.EHM=' . wp_json_encode($cfg, JSON_UNESCAPED_UNICODE) . ';', 'before');
$modes = [
    'copy' => ['कॉपी मोड', 'सिर्फ़ लिखित (Stage-II)', 'प्रश्न-पत्र खुलेगा, 2 घंटे का टाइमर चलेगा। हाथ से लिखिए, फिर कॉपी की PDF या फ़ोटो अपलोड कीजिए।', '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
    'typing' => ['टाइपिंग मोड', 'सिर्फ़ टाइपिंग (Stage-III)', '20 मिनट का लंबा English पैसेज (1,000+ शब्द), जितना टाइप कर सकें। सही शब्दों पर स्पीड, 25 WPM ज़रूरी।', '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>'],
    'exam' => ['एग्जाम मोड', 'असली परीक्षा जैसा', 'पहले 2 घंटे लिखित, कॉपी जमा, फिर 20 मिनट का ब्रेक, फिर 20 मिनट टाइपिंग। एक ही बैठक में पूरा Mains।', '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/>'],
];
$mi = function ($p) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>'; };
get_header(); ?>
<div class="mn">
<?php /* settings also kept here: site speed-up tools can delay the inline script above, and the page then called a wrong address (404) */ ?>
<div id="mn-cfg" hidden data-c="<?php echo esc_attr(wp_json_encode($cfg, JSON_UNESCAPED_UNICODE)); ?>"></div>
<?php if ($view !== 'a'): /* ================= HOME ================= */
$tests = eh_mns_tests(); $mine = $uid ? eh_mns_user_rows($uid) : []; $access = eh_mns_access($uid); ?>
<section class="mn-hero"><div class="mn-w mn-hero-in">
  <div class="mn-hero-txt">
    <p class="mn-kick"><i></i>इलाहाबाद हाई कोर्ट · RO / ARO / CA 2026</p>
    <h1>AHC <em>Mains</em> टेस्ट सीरीज़</h1>
    <p class="mn-lead">लिखित कॉपी, टाइपिंग, या दोनों असली परीक्षा की तरह एक साथ। कॉपी की जाँच के बाद हर खण्ड के अंक, टिप्पणी, बैच में रैंक और मॉडल उत्तर।</p>
    <ul class="mn-chips"><li>लिखित 150 अंक · 2 घंटे</li><li>20 मिनट का गैप</li><li>टाइपिंग 20 मिनट · लंबा पैसेज</li></ul>
    <div class="mn-cta">
      <?php if ($uid): ?><a class="mn-btn" href="#tests">टेस्ट चुनें<?php echo $ar; ?></a><?php if ($mine): ?><a class="mn-btn mn-btn-o" href="#mine">मेरे टेस्ट (<?php echo count($mine); ?>)</a><?php endif; ?>
      <?php else: ?><a class="mn-btn" href="<?php echo esc_url(eh_login_page_url(eh_mns_url())); ?>">लॉगिन करके शुरू करें<?php echo $ar; ?></a><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_signup_page_url()); ?>">नया अकाउंट बनाएँ</a><?php endif; ?>
    </div>
  </div>
  <div class="mn-tl" aria-label="Exam day timeline">
    <p class="mn-tl-h">परीक्षा का दिन · एक ही पाली</p>
    <ol>
      <li><b>0:00</b><span><strong>Stage-II लिखित</strong>निबन्ध, सार, दोनों अनुवाद, बोधगम्यता · 2 घंटे</span></li>
      <li class="gap"><b>2:00</b><span><strong>20 मिनट का गैप</strong>कॉपी जमा, कंप्यूटर पर बैठना</span></li>
      <li><b>2:20</b><span><strong>Stage-III टाइपिंग</strong>English पैसेज · 20 मिनट</span></li>
      <li class="end"><b>2:40</b><span><strong>परीक्षा पूरी</strong>मेरिट = लिखित + टाइपिंग</span></li>
    </ol>
  </div>
</div></section>

<section class="mn-sec"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">तीन तरीके</p><h2>जैसी तैयारी, वैसा <em>मोड</em></h2></div>
  <div class="mn-modes">
    <?php foreach ($modes as $k => $m): ?>
    <div class="mn-mode mn-mode-<?php echo esc_attr($k); ?>"><span class="mn-mi"><?php echo $mi($m[3]); ?></span><h3><?php echo esc_html($m[0]); ?></h3><p class="mn-ms"><?php echo esc_html($m[1]); ?></p><p><?php echo esc_html($m[2]); ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec mn-alt" id="tests"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">टेस्ट</p><h2>Mains <em>टेस्ट</em></h2><p>हर टेस्ट नए प्रश्नों के साथ, विज्ञापन के पैटर्न पर।</p></div>
  <?php $pay = function_exists('eh_mns_pay_ready') && eh_mns_pay_ready(); $fee = $pay ? eh_mns_fee() : 0; $paid = $uid && function_exists('eh_mns_paid') && eh_mns_paid($uid);
  if ($uid && $access && $paid && isset($_GET['joined'])): ?><div class="mn-note mn-ok">पेमेंट हो गया, आप AHC Mains बैच में जुड़ गए। अब कोई भी टेस्ट और मोड चुनकर शुरू करें।</div>
  <?php elseif ($uid && !$access && $pay): ?>
  <div class="mn-pay"><div class="mn-pay-txt"><p class="mn-k2">AHC Mains बैच</p><h3>सभी Mains टेस्ट, तीनों मोड, कॉपी की जाँच के साथ</h3>
    <ul><li>हर खण्ड के अंक और टिप्पणी</li><li>बैच में आपकी रैंक</li><li>मॉडल उत्तर और लंबे पैसेज पर टाइपिंग</li></ul></div>
    <div class="mn-pay-go"><p class="mn-fee"><b>₹<?php echo esc_html(number_format_i18n($fee)); ?></b><span>एक बार</span></p><button type="button" class="mn-btn" data-pay>Pay &amp; Join ₹<?php echo esc_html(number_format_i18n($fee)); ?><?php echo $ar; ?></button><p class="mn-pay-msg" id="mn-paymsg" hidden></p><small>UPI, कार्ड, नेट बैंकिंग · Razorpay से सुरक्षित पेमेंट</small></div></div>
  <?php elseif ($uid && !$access): ?><div class="mn-note">यह टेस्ट सीरीज़ बैच के विद्यार्थियों के लिए है। जुड़ने के लिए <a href="<?php echo esc_url(eh_wa_url('Hello, I want to join the AHC Mains batch.')); ?>" target="_blank" rel="noopener">व्हाट्सऐप पर मैसेज करें</a>।</div>
  <?php elseif ($uid && $pay && !$paid && current_user_can('manage_options')): ?><div class="mn-note">एडमिन के लिए: पेमेंट आज़माने के लिए <button type="button" class="mn-lnk" data-pay>Pay &amp; Join ₹<?php echo esc_html(number_format_i18n($fee)); ?></button> (<?php echo eh_rzp_mode() === 'live' ? 'Live keys, असली पैसा कटेगा' : 'Test keys, असली पैसा नहीं कटेगा'; ?>)। यह पट्टी विद्यार्थियों को नहीं दिखती। <span class="mn-pay-msg" id="mn-paymsg" hidden></span></div>
  <?php endif; ?>
  <div class="mn-tests">
  <?php foreach ($tests as $t): $done = array_filter($mine, function ($r) use ($t) { return $r['test'] === $t['id']; }); ?>
    <article class="mn-test">
      <div class="mn-test-top"><span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span><div><h3><?php echo esc_html($t['title']); ?></h3><p><?php echo esc_html($t['theme'] ?? ''); ?></p></div><?php if ($done): ?><span class="mn-tag">दिया: <?php echo count($done); ?></span><?php endif; ?></div>
      <ul class="mn-secs"><?php foreach ($t['sections'] as $s) echo '<li><b>' . esc_html($s['k'] === 'C1' ? 'C(i)' : ($s['k'] === 'C2' ? 'C(ii)' : $s['k'])) . '</b> ' . esc_html(preg_replace('/^Section [A-D]( \((i|ii)\))? · /', '', $s['name'])) . ' <i>' . (float) $s['marks'] . '</i></li>'; ?><li class="ty"><b>T</b> Typing · <?php echo number_format_i18n((int) ($t['typing']['words'] ?? 500)); ?> words <i>20 मि.</i></li></ul>
      <div class="mn-go">
        <?php foreach ($modes as $k => $m): ?>
        <?php if (!$uid): ?><a class="mn-gb mn-gb-<?php echo esc_attr($k); ?>" href="<?php echo esc_url(eh_login_page_url(eh_mns_url())); ?>"><?php echo esc_html($m[0]); ?></a>
        <?php elseif ($access): ?><button type="button" class="mn-gb mn-gb-<?php echo esc_attr($k); ?>" data-start="<?php echo esc_attr($t['id']); ?>" data-mode="<?php echo esc_attr($k); ?>" data-title="<?php echo esc_attr($t['title']); ?>"><?php echo esc_html($m[0]); ?></button><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </article>
  <?php endforeach; if (!$tests) echo '<p class="mn-empty">नया टेस्ट जल्द आ रहा है।</p>'; ?>
  </div>
</div></section>

<?php if ($mine): ?>
<section class="mn-sec" id="mine"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">आपकी प्रगति</p><h2>मेरे <em>टेस्ट</em></h2></div>
  <div class="mn-mine">
  <?php foreach ($mine as $r): $tt = eh_mns_test($r['test']); $mx = $tt ? eh_mns_total_marks($tt) : 150; ?>
    <a class="mn-row st-<?php echo esc_attr($r['status']); ?>" href="<?php echo esc_url(eh_mns_next_url($r)); ?>">
      <span class="mn-row-t"><b><?php echo esc_html($tt['title'] ?? $r['test']); ?></b><small><?php echo esc_html((eh_mns_modes()[$r['mode']] ?? '') . ' · ' . wp_date('d M, h:i A', (int) $r['started'])); ?></small></span>
      <span class="mn-row-s"><?php if ($r['status'] === 'released') echo '<b>' . esc_html((float) $r['total']) . '</b><small>/ ' . (float) $mx . '</small>'; elseif ((int) $r['typing_rid'] && $r['mode'] === 'typing') echo '<b>' . (int) $r['typing_net'] . '</b><small>WPM</small>'; else echo '<em>' . esc_html(eh_mns_status_label($r)) . '</em>'; ?></span>
      <?php echo $ar; ?>
    </a>
  <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="mn-sec mn-alt"><div class="mn-w mn-2">
  <div>
    <div class="mn-head"><p class="mn-k2">पैटर्न</p><h2>Stage-II और <em>Stage-III</em></h2></div>
    <table class="mn-tbl"><thead><tr><th>खण्ड</th><th>विषय</th><th>अंक</th></tr></thead><tbody>
      <tr><td>A</td><td>English में निबन्ध (~200 शब्द)</td><td>30</td></tr>
      <tr><td>B</td><td>English में सार लेखन (Précis)</td><td>30</td></tr>
      <tr><td>C(i)</td><td>English से हिन्दी अनुवाद</td><td>25</td></tr>
      <tr><td>C(ii)</td><td>हिन्दी से English अनुवाद</td><td>25</td></tr>
      <tr><td>D</td><td>English बोधगम्यता (Comprehension)</td><td>40</td></tr>
      <tr class="sum"><td colspan="2">Stage-II लिखित · 2 घंटे · न्यूनतम 50</td><td>150</td></tr>
      <tr class="ty"><td>III</td><td>English टाइपिंग · ~500 शब्द · 20 मिनट · न्यूनतम 25</td><td>50</td></tr>
    </tbody></table>
    <p class="mn-src">स्रोत: उच्च न्यायालय का विज्ञापन (1 जून 2026), खण्ड 5.1, 5.10, 5.11। Stage-II और III एक ही दिन, एक ही पाली में, बीच में 20 मिनट का गैप।</p>
  </div>
  <div>
    <div class="mn-head"><p class="mn-k2">कैसे चलता है</p><h2>लिखिए, अपलोड कीजिए, <em>अंक पाइए</em></h2></div>
    <ol class="mn-steps">
      <li><b>टेस्ट शुरू करें</b>प्रश्न-पत्र खुलते ही टाइमर चलेगा। सादे कागज़ पर साफ़ हाथ से लिखिए।</li>
      <li><b>कॉपी अपलोड करें</b>हर पन्ने की फ़ोटो या एक PDF। समय खत्म होने के बाद अपलोड के लिए 15 मिनट और मिलते हैं।</li>
      <li><b>जाँच</b>हर खण्ड पर अंक और सुधार की टिप्पणी। आपकी कॉपी सिर्फ़ जाँचने वाले देख सकते हैं।</li>
      <li><b>रिज़ल्ट</b>कुल अंक, बैच में रैंक, टाइपिंग स्पीड और हर प्रश्न का मॉडल उत्तर।</li>
    </ol>
  </div>
</div></section>

<div class="mn-modal" id="mn-modal" hidden><div class="mn-mbox" role="dialog" aria-modal="true" aria-labelledby="mn-mh">
  <p class="mn-k2" id="mn-mk"></p><h3 id="mn-mh"></h3><ul id="mn-ml"></ul>
  <label class="mn-agree"><input type="checkbox" id="mn-mag"> मैंने निर्देश पढ़ लिए हैं</label>
  <p class="mn-err" id="mn-merr" hidden></p>
  <div class="mn-mbtn"><button type="button" class="mn-btn mn-btn-o" data-close>रद्द</button><button type="button" class="mn-btn" id="mn-mgo" disabled>टेस्ट शुरू करें<?php echo $ar; ?></button></div>
</div></div>

<?php else: /* ================= ATTEMPT ================= */
if (!$R || !$T): ?>
<section class="mn-sec"><div class="mn-w"><div class="mn-card mn-c"><h2>टेस्ट नहीं मिला</h2><p><a class="mn-btn" href="<?php echo esc_url(eh_mns_url()); ?>">AHC Mains पर जाएँ<?php echo $ar; ?></a></p></div></div></section>
<?php else:
$st = $R['status']; $mode = $R['mode']; $mx = eh_mns_total_marks($T);
$sec_label = function ($k) { return $k === 'C1' ? 'C(i)' : ($k === 'C2' ? 'C(ii)' : $k); }; ?>
<section class="mn-bar"><div class="mn-w mn-bar-in">
  <a class="mn-back" href="<?php echo esc_url(eh_mns_url()); ?>" aria-label="AHC Mains">←</a>
  <div><b><?php echo esc_html($T['title']); ?></b><small><?php echo esc_html((eh_mns_modes()[$mode] ?? '') . ' · ' . ($T['theme'] ?? '')); ?></small></div>
  <span class="mn-st st-<?php echo esc_attr($st); ?>"><?php echo esc_html(eh_mns_status_label($R)); ?></span>
</div></section>

<?php if ($st === 'writing'): ?>
<section class="mn-run"><div class="mn-w mn-run-in">
  <aside class="mn-side" id="mn-side">
    <div class="mn-timer"><small id="mn-ph">लिखने का समय बाकी</small><b id="mn-clock">--:--:--</b><span class="mn-tbar"><i id="mn-tfill"></i></span></div>
    <p class="mn-hint" id="mn-hint">सादे कागज़ पर लिखिए। हर खण्ड (A, B, C(i), C(ii), D) नए पन्ने से शुरू करें और पन्नों पर नंबर डालें।</p>
    <div class="mn-up">
      <p class="mn-up-h">कॉपी अपलोड करें · खण्डवार</p>
      <p class="mn-small mn-secq">पहले खण्ड चुनें, फिर उसी खण्ड के पन्ने चढ़ाएँ:</p>
      <div class="mn-secpick" id="mn-secpick"><?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); ?><button type="button" data-sec="<?php echo esc_attr($k); ?>" class="<?php echo $i ? '' : 'on'; ?>" title="<?php echo esc_attr($s['hi'] ?? $s['name']); ?>"><b><?php echo esc_html($sec_label($k)); ?></b><i data-cnt="<?php echo esc_attr($k); ?>">0</i></button><?php endforeach; ?></div>
      <p class="mn-small mn-secnow" id="mn-secnow"></p>
      <div class="mn-pick">
        <label class="mn-pk"><input type="file" id="mn-cam" accept="image/*" capture="environment" multiple hidden><?php echo $mi('<path d="M3 8h3l2-3h8l2 3h3v12H3z"/><circle cx="12" cy="13.5" r="3.5"/>'); ?>फ़ोटो खींचें</label>
        <label class="mn-pk"><input type="file" id="mn-file" accept="application/pdf,image/jpeg,image/png,image/webp" multiple hidden><?php echo $mi('<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v5h16v-5"/>'); ?>PDF / गैलरी</label>
      </div>
      <ul class="mn-uphelp"><li><b>फ़ोटो खींचें</b>: फ़ोन का कैमरा खुलेगा। हर पन्ने के लिए दोबारा दबाएँ।</li><li><b>PDF / गैलरी</b>: पहले से खींची फ़ोटो या स्कैन की हुई PDF, एक साथ कई चुन सकते हैं।</li><li>एक फ़ाइल <?php echo (int) (EH_MNS_FILE_MAX / 1048576); ?> MB तक, पूरी कॉपी <?php echo (int) (EH_MNS_TOTAL_MAX / 1048576); ?> MB और <?php echo (int) EH_MNS_FILES_MAX; ?> फ़ाइल तक। फ़ोटो अपने आप छोटी होकर जाती हैं।</li><li>हर खण्ड के पन्ने अलग दिखेंगे, ↑ से खण्ड के अंदर क्रम बदल सकते हैं।</li></ul>
      <p class="mn-small" id="mn-used" hidden></p>
      <ul class="mn-files" id="mn-files"></ul>
      <p class="mn-err" id="mn-uerr" hidden></p>
      <button type="button" class="mn-btn mn-sub" id="mn-submit" disabled>कॉपी जमा करें<?php echo $ar; ?></button>
      <?php if ($mode === 'exam'): ?><p class="mn-small">जमा करने के बाद 20 मिनट का ब्रेक, फिर टाइपिंग टेस्ट।</p><?php endif; ?>
    </div>
  </aside>
  <div class="mn-paper">
    <div class="mn-ptop"><div><b>HIGH COURT OF JUDICATURE AT ALLAHABAD</b><small>RO / ARO / CA Recruitment 2026 · Stage-II (Practice)</small></div><span>Time 2 Hours · Max. Marks <?php echo (float) $mx; ?></span></div>
    <nav class="mn-jump" id="mn-jump"><?php foreach ($T['sections'] as $s) echo '<a href="#sec-' . esc_attr($s['k']) . '" data-tab="' . esc_attr(strtoupper($s['k'])) . '">' . esc_html($sec_label($s['k'])) . '<i>' . (float) $s['marks'] . '</i></a>'; ?><a href="#mn-all" data-tab="all" class="all">पूरा पेपर</a></nav>
    <?php $ns = count($T['sections']); foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); ?>
    <section class="mn-q" id="sec-<?php echo esc_attr($s['k']); ?>" data-sec="<?php echo esc_attr($k); ?>"><h2><?php echo esc_html($s['name']); ?><span><?php echo (float) $s['marks']; ?></span></h2><p class="mn-qhi"><?php echo esc_html($s['hi']); ?></p><div class="mn-qb"><?php echo wp_kses_post($s['q']); ?></div>
      <div class="mn-qnav"><?php if ($i) echo '<button type="button" class="mn-btn mn-btn-o" data-go="' . esc_attr(strtoupper($T['sections'][$i - 1]['k'])) . '">← खण्ड ' . esc_html($sec_label(strtoupper($T['sections'][$i - 1]['k']))) . '</button>'; ?><span>खण्ड <?php echo $i + 1; ?> / <?php echo $ns; ?></span><?php if ($i < $ns - 1) echo '<button type="button" class="mn-btn" data-go="' . esc_attr(strtoupper($T['sections'][$i + 1]['k'])) . '">खण्ड ' . esc_html($sec_label(strtoupper($T['sections'][$i + 1]['k']))) . ' →</button>'; ?></div></section>
    <?php endforeach; ?>
    <p class="mn-endp">*** प्रश्न-पत्र समाप्त ***</p>
  </div>
</div></section>

<?php else: /* submitted / released / expired / typing / done */
$files = eh_mns_files_public($R); $mk = $st === 'released' ? eh_mns_json($R['marks']) : [];
$trow = null; if ((int) $R['typing_rid']) { global $wpdb; $trow = $wpdb->get_row($wpdb->prepare('SELECT id, rkey, net, gross, acc, words, minutes FROM ' . eh_table() . ' WHERE id = %d', (int) $R['typing_rid']), ARRAY_A); }
$needTyping = in_array($mode, ['exam', 'typing'], true) && !(int) $R['typing_rid'] && $st !== 'expired'; ?>
<section class="mn-sec mn-res"><div class="mn-w mn-res-in">

<?php if ($needTyping && $mode === 'exam'): ?>
  <div class="mn-card mn-break" id="mn-break">
    <span class="mn-ok">✓</span><h2>लिखित कॉपी जमा हो गई</h2>
    <p>अब Stage-III टाइपिंग टेस्ट। असली परीक्षा की तरह 20 मिनट का गैप है।</p>
    <div class="mn-bclock"><small>टाइपिंग शुरू होने में</small><b id="mn-bclock">20:00</b></div>
    <a class="mn-btn" id="mn-tgo" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">टाइपिंग टेस्ट शुरू करें<?php echo $ar; ?></a>
    <p class="mn-small"><a href="<?php echo esc_url(eh_mns_typing_url($R)); ?>" id="mn-skip">ब्रेक छोड़कर अभी शुरू करें</a> · 20 मिनट · लंबा English पैसेज</p>
  </div>
<?php elseif ($needTyping): ?>
  <div class="mn-card mn-break"><h2>टाइपिंग टेस्ट</h2><p>20 मिनट · लंबा English पैसेज · सही शब्दों पर स्पीड।</p><a class="mn-btn" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">टाइपिंग शुरू करें<?php echo $ar; ?></a></div>
<?php endif; ?>

<?php if ($mode !== 'typing'): ?>
  <?php if ($st === 'released'): $rk = eh_mns_rank($R); $pass = (float) $R['total'] >= 50; ?>
  <div class="mn-card mn-score">
    <div class="mn-ring" style="--p:<?php echo round(100 * (float) $R['total'] / max(1, $mx)); ?>"><span><b><?php echo esc_html((float) $R['total']); ?></b><small>/ <?php echo (float) $mx; ?></small></span></div>
    <div class="mn-kpis">
      <span><small>बैच में रैंक</small><b>#<?php echo (int) $rk['rank']; ?></b><em>कुल <?php echo (int) $rk['of']; ?></em></span>
      <span><small>टॉपर</small><b><?php echo esc_html($rk['top']); ?></b><em>औसत <?php echo esc_html($rk['avg']); ?></em></span>
      <span class="<?php echo $pass ? 'ok' : 'no'; ?>"><small>न्यूनतम 50</small><b><?php echo $pass ? 'पास' : 'पास नहीं'; ?></b><em>Stage-II</em></span>
    </div>
  </div>
  <div class="mn-card"><h3 class="mn-ch">खण्डवार अंक</h3>
    <div class="mn-marks"><?php foreach ($T['sections'] as $s): $v = $mk[$s['k']] ?? []; $m = $v['m'] ?? null; ?>
      <div class="mn-mrow"><div class="mn-mtop"><b><?php echo esc_html($sec_label($s['k'])); ?></b><span><?php echo esc_html(preg_replace('/^Section [A-D]( \((i|ii)\))? · /', '', $s['name'])); ?></span><strong><?php echo $m === null ? '-' : esc_html($m); ?><small>/ <?php echo (float) $s['marks']; ?></small></strong></div>
        <span class="mn-mbar"><i style="width:<?php echo $m === null ? 0 : round(100 * $m / max(1, $s['marks'])); ?>%"></i></span>
        <?php if (!empty($v['c'])) echo '<p class="mn-cmt">' . nl2br(esc_html($v['c'])) . '</p>'; ?></div>
    <?php endforeach; ?></div>
    <?php if (!empty($mk['F'])) echo '<div class="mn-fb"><b>पूरी कॉपी पर राय</b><p>' . nl2br(esc_html($mk['F'])) . '</p></div>'; ?>
  </div>
  <?php elseif ($st === 'submitted'): ?>
  <div class="mn-card mn-wait"><span class="mn-dot"></span><div><h2>आपकी कॉपी जाँच में है</h2><p>जमा: <?php echo esc_html(wp_date('d M Y, h:i A', (int) $R['submitted'])); ?>। अंक, टिप्पणी और रैंक जारी होते ही यहीं दिखेंगे। तब तक नीचे मॉडल उत्तरों से अपनी कॉपी मिलाइए।</p></div></div>
  <?php elseif ($st === 'expired'): ?>
  <div class="mn-card mn-wait"><div><h2>समय खत्म हो गया</h2><p>तय समय में कॉपी अपलोड नहीं हुई। यह टेस्ट दोबारा शुरू कर सकते हैं।</p><a class="mn-btn" href="<?php echo esc_url(eh_mns_url() . '#tests'); ?>">टेस्ट पर जाएँ<?php echo $ar; ?></a></div></div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($trow): $tp = (int) $R['typing_net'] >= 25; ?>
  <div class="mn-card mn-type"><h3 class="mn-ch">Stage-III टाइपिंग</h3>
    <div class="mn-kpis">
      <span><small>नेट स्पीड</small><b><?php echo (int) $R['typing_net']; ?></b><em>WPM</em></span>
      <span><small>सटीकता</small><b><?php echo esc_html((float) $R['typing_acc']); ?>%</b><em><?php echo (int) $trow['words']; ?> शब्द</em></span>
      <span class="<?php echo $tp ? 'ok' : 'no'; ?>"><small>न्यूनतम 25 WPM</small><b><?php echo $tp ? 'पास' : 'पास नहीं'; ?></b><em>20 मिनट</em></span>
    </div>
    <a class="mn-link" href="<?php echo esc_url(eh_result_url((int) $trow['id'], $trow['rkey'])); ?>">गलतियों के साथ पूरा टाइपिंग रिज़ल्ट<?php echo $ar; ?></a>
  </div>
<?php endif; ?>

<?php if ($files): ?>
  <div class="mn-card"><h3 class="mn-ch">आपकी कॉपी</h3><?php
    $grp = []; foreach ($files as $f) $grp[$f['sec']][] = $f;
    $order = array_merge(array_map(function ($s) { return strtoupper($s['k']); }, $T['sections']), ['']);
    foreach ($order as $k) { if (empty($grp[$k])) continue;
      if (count($grp) > 1 || $k !== '') echo '<p class="mn-tgh">' . esc_html($k === '' ? 'बिना खण्ड' : 'खण्ड ' . $sec_label($k)) . ' · ' . count($grp[$k]) . ' पन्ने</p>';
      echo '<div class="mn-thumbs">'; foreach ($grp[$k] as $f) echo '<a href="' . esc_url($f['url']) . '" target="_blank" rel="noopener">' . ($f['img'] ? '<img loading="lazy" src="' . esc_url($f['url']) . '" alt="">' : '<span class="pdf">PDF</span>') . '<small>' . esc_html($f['name']) . '</small></a>'; echo '</div>'; } ?></div>
<?php endif; ?>

<?php if ($mode !== 'typing' && in_array($st, ['submitted', 'released'], true)): ?>
  <div class="mn-card"><h3 class="mn-ch">प्रश्न और मॉडल उत्तर</h3>
  <?php foreach ($T['sections'] as $i => $s): ?>
    <details class="mn-ma"<?php echo $i === 0 ? ' open' : ''; ?>><summary><b><?php echo esc_html($sec_label($s['k'])); ?></b><?php echo esc_html(preg_replace('/^Section [A-D]( \((i|ii)\))? · /', '', $s['name'])); ?><i><?php echo (float) $s['marks']; ?></i></summary>
      <div class="mn-qb mn-qsm"><?php echo wp_kses_post($s['q']); ?></div><div class="mn-model"><p class="mn-k2">मॉडल उत्तर</p><?php echo wp_kses_post($s['model']); ?></div></details>
  <?php endforeach; ?></div>
<?php endif; ?>
  <p class="mn-c"><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_mns_url()); ?>">सभी Mains टेस्ट</a></p>
</div></section>
<?php endif; endif; endif; ?>
</div>
<?php get_footer();
