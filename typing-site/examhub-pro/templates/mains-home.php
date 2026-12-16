<?php
/* AHC Mains home (/ahc-mains/). Owner 16 Dec 2026: premium, some Hindi, few words, upload made obvious. Old version: branch backup/mains-old-2026-12-16.
 * Included from templates/mains.php: $uid, $ar, $mi, $modes are set there.
 * Order: hero (stats + "how to submit a copy" card, or "continue"), 4-step path, the five sections, test library, my tests, pattern + modes. */
if (!defined('ABSPATH')) exit;
$sm = eh_mns_secmeta(); $lp = eh_mns_learn_pages();
$full = eh_mns_tests_kind('full'); $mine = $uid ? eh_mns_user_rows($uid) : []; $access = eh_mns_access($uid);
$open = null; foreach ($mine as $r) if (in_array($r['status'], ['writing', 'typing'], true)) { $open = $r; break; }
$byTest = []; foreach ($mine as $r) if (!isset($byTest[$r['test']])) $byTest[$r['test']] = $r; /* newest attempt of each test */
$doneSec = 0; $doneFull = 0; $checked = 0;
foreach ($byTest as $tid => $r) { $tt = eh_mns_test($tid); if (!$tt || $r['status'] === 'expired') continue; if (eh_mns_kind($tt) === 'sec') $doneSec++; else $doneFull++; if ($r['status'] === 'released') $checked++; }
$nSec = count(eh_mns_tests_kind('sec'));
$pay = function_exists('eh_mns_pay_ready') && eh_mns_pay_ready(); $fee = $pay ? eh_mns_fee() : 0; $paid = $uid && function_exists('eh_mns_paid') && eh_mns_paid($uid);
$login = eh_login_page_url(eh_mns_url());
$ck = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
/* one action button for a test: resume an open attempt, else open the start dialog */
$act = function ($t, $mode, $label, $cls) use ($uid, $access, $mine, $login, $sm) {
    foreach ($mine as $r) if ($r['test'] === $t['id'] && $r['mode'] === $mode && in_array($r['status'], ['writing', 'typing'], true))
        return '<a class="' . esc_attr($cls) . ' is-run" href="' . esc_url(eh_mns_next_url($r)) . '">जारी रखें</a>';
    if (!$uid) return '<a class="' . esc_attr($cls) . '" href="' . esc_url($login) . '">' . esc_html($label) . '</a>';
    if (!$access) return '';
    $s = strtoupper($t['sec'] ?? ''); $m = $sm[$s] ?? null;
    return '<button type="button" class="' . esc_attr($cls) . '" data-start="' . esc_attr($t['id']) . '" data-mode="' . esc_attr($mode) . '" data-title="' . esc_attr($t['title']) . '"'
        . (eh_mns_kind($t) === 'sec' ? ' data-kind="sec" data-min="' . (int) ($t['minutes'] ?? ($m['min'] ?? 25)) . '" data-grace="' . (int) ($t['upload_grace'] ?? 10) . '"' : '') . '>' . esc_html($label) . '</button>';
};
$stchip = function ($t) use ($byTest) {
    $r = $byTest[$t['id']] ?? null; if (!$r) return '';
    $mx = eh_mns_total_marks($t);
    if ($r['status'] === 'released') return '<a class="mn-chip ok" href="' . esc_url(eh_mns_url($r['id'])) . '">' . esc_html((float) $r['total']) . '/' . (float) $mx . ' अंक</a>';
    return '<a class="mn-chip st-' . esc_attr($r['status']) . '" href="' . esc_url(eh_mns_url($r['id'])) . '">' . esc_html(eh_mns_status_hi($r)) . '</a>';
}; ?>
<section class="mn-hero mx-hero"><div class="mn-w mn-hero-in">
  <div class="mn-hero-txt">
    <p class="mn-kick"><i></i>इलाहाबाद हाई कोर्ट · RO / ARO / CA 2026</p>
    <h1>AHC <em>Mains</em><br>टेस्ट सीरीज़</h1>
    <p class="mn-lead">पेपर लिखें, कॉपी अपलोड करें, जाँची हुई कॉपी, अंक और रैंक पाएँ।</p>
    <div class="mx-stats">
      <span><b>150</b><small>लिखित अंक · 2 घंटे</small></span>
      <span><b>50</b><small>टाइपिंग · 20 मिनट</small></span>
      <span><b><?php echo count($full) + (int) $nSec; ?></b><small>टेस्ट (<?php echo count($full); ?> फुल + <?php echo (int) $nSec; ?> खण्ड)</small></span>
    </div>
    <div class="mn-cta">
      <?php if ($uid): ?><a class="mn-btn" href="#tests">टेस्ट चुनें<?php echo $ar; ?></a><?php if ($mine): ?><a class="mn-btn mn-btn-o" href="#mine">मेरे टेस्ट (<?php echo count($mine); ?>)</a><?php endif; ?>
      <?php else: ?><a class="mn-btn" href="<?php echo esc_url($login); ?>">लॉगिन करके शुरू करें<?php echo $ar; ?></a><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_signup_page_url()); ?>">फ़्री अकाउंट बनाएँ</a><?php endif; ?>
    </div>
  </div>
  <?php if ($open): $ot = eh_mns_test($open['test']); $tm = eh_mns_times($open); $begun = $open['status'] !== 'writing' || (int) $open['started']; ?>
  <div class="mn-resume" data-end="<?php echo (int) ($open['status'] === 'writing' && $begun ? $tm['upload_end'] : 0); ?>">
    <p class="mn-tl-h">जहाँ छोड़ा था, वहीं से</p>
    <h3><?php echo esc_html($ot['title'] ?? $open['test']); ?></h3>
    <p><?php echo esc_html(eh_mns_mode_hi($open['mode']) . ($begun ? ' · ' . wp_date('d M, h:i A', (int) $open['started']) . ' से' : ' · अभी शुरू नहीं')); ?></p>
    <?php if ($open['status'] === 'writing' && $begun): ?><p class="mn-rtime">बचा समय <b data-left>--:--</b></p><?php endif; ?>
    <a class="mn-btn" href="<?php echo esc_url(eh_mns_next_url($open)); ?>"><?php echo $begun ? 'टेस्ट जारी रखें' : 'निर्देश खोलें'; ?><?php echo $ar; ?></a>
    <small><?php echo $begun ? 'टाइमर रुकता नहीं है।' : 'टाइमर "Begin test" दबाने पर ही शुरू होगा।'; ?></small>
  </div>
  <?php else: ?>
  <div class="mx-how" aria-label="कॉपी कैसे जमा करें">
    <p class="mn-tl-h">कॉपी कैसे जमा करें</p>
    <ol class="mx-how-l">
      <li><span>1</span><div><b>कागज़ पर लिखें</b><small>हर खण्ड नए पन्ने से</small></div></li>
      <li><span>2</span><div><b>खण्ड वाले बॉक्स में अपलोड</b><small>फ़ोटो लें या PDF चुनें</small></div></li>
      <li><span>3</span><div><b>"कॉपी जमा करें" दबाएँ</b><small>फिर अंक और रैंक यहीं</small></div></li>
    </ol>
    <div class="mx-demo" aria-hidden="true">
      <?php $i = 0; foreach ($sm as $k => $m): ?><span class="<?php echo $i++ < 3 ? 'ok' : ''; ?>"><b><?php echo esc_html(eh_mns_sec_short($k)); ?></b><em><?php echo $i <= 3 ? $ck : '+'; ?></em></span><?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>

<section class="mn-sec mx-steps" id="journey"><div class="mn-w">
  <ol class="mx-path">
    <li><span class="mn-mi"><?php echo $mi('<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>'); ?></span><b>1. सीखें</b><small>हर खण्ड की गाइड</small><a href="#learn">गाइड देखें</a></li>
    <li><span class="mn-mi"><?php echo $mi('<path d="M4 20h4L19 9l-4-4L4 16z"/>'); ?></span><b>2. खण्ड अभ्यास</b><small><?php echo $uid ? (int) $doneSec . ' / ' . (int) $nSec . ' पूरे' : 'हर खण्ड अलग टाइमर'; ?></small><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $nSec ? round(100 * $doneSec / $nSec) : 0; ?>%"></i></em><?php endif; ?><a href="#tests" data-tabgo="A">शुरू करें</a></li>
    <li><span class="mn-mi"><?php echo $mi('<path d="M5 3h10l4 4v14H5z"/><path d="M14 3v5h5M8.5 12h7M8.5 16h7"/>'); ?></span><b>3. पूरा पेपर</b><small><?php echo $uid ? (int) $doneFull . ' / ' . count($full) . ' पूरे' : '2 घंटे, असली जैसा'; ?></small><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $full ? round(100 * min($doneFull, count($full)) / count($full)) : 0; ?>%"></i></em><?php endif; ?><a href="#tests" data-tabgo="full">फुल टेस्ट</a></li>
    <li><span class="mn-mi"><?php echo $mi('<circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 8 5-3 5 3-1.5-8"/>'); ?></span><b>4. अंक और रैंक</b><small><?php echo $uid ? (int) $checked . ' कॉपी जाँची गईं' : 'खण्ड-वार अंक, टिप्पणी'; ?></small><a href="<?php echo esc_url($mine ? '#mine' : eh_mns_learn_url('strategy')); ?>"><?php echo $mine ? 'मेरी कॉपियाँ' : '8 हफ़्ते का प्लान'; ?></a></li>
  </ol>
</div></section>

<section class="mn-sec mn-alt" id="learn"><div class="mn-w">
  <div class="mn-head mx-head"><h2>पाँच <em>खण्ड</em></h2><a class="mn-link" href="<?php echo esc_url(eh_mns_learn_url('pattern')); ?>">पैटर्न और नियम<?php echo $ar; ?></a></div>
  <div class="mx-secs">
  <?php foreach ($sm as $k => $m): ?>
    <div class="mx-sc">
      <div class="mx-sc-t"><span class="mx-badge"><?php echo esc_html(eh_mns_sec_short($k)); ?></span><span class="mn-mi"><?php echo $mi($m['ic']); ?></span></div>
      <h3><?php echo esc_html($m['hi']); ?></h3>
      <p><?php echo esc_html($m['label']); ?> · <b><?php echo (int) $m['marks']; ?> अंक</b> · <?php echo (int) $m['min']; ?> मिनट</p>
      <div class="mx-sc-a"><a href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">गाइड</a><a href="#tests" data-tabgo="<?php echo esc_attr($k); ?>">टेस्ट<?php echo $ar; ?></a></div>
    </div>
  <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec" id="tests"><div class="mn-w">
  <div class="mn-head mx-head"><h2>टेस्ट <em>लाइब्रेरी</em></h2><span class="mn-small">हर टेस्ट के साथ मॉडल उत्तर</span></div>
  <?php if ($uid && $access && $paid && isset($_GET['joined'])): ?><div class="mn-note mn-ok">पेमेंट मिल गया। आप AHC Mains बैच में जुड़ गए, कोई भी टेस्ट शुरू करें।</div>
  <?php elseif ($uid && !$access && $pay): ?>
  <div class="mn-pay mx-pay"><div class="mn-pay-txt"><p class="mn-k2">AHC Mains बैच</p><h3>सारे टेस्ट, कॉपी जाँच के साथ</h3>
    <ul class="mx-ticks"><li><?php echo $ck; ?>हर खण्ड के अंक और टिप्पणी</li><li><?php echo $ck; ?>बैच में आपकी रैंक</li><li><?php echo $ck; ?>मॉडल उत्तर और टाइपिंग टेस्ट</li></ul></div>
    <div class="mn-pay-go"><p class="mn-fee"><b>₹<?php echo esc_html(number_format_i18n($fee)); ?></b><span>एक बार</span></p><button type="button" class="mn-btn" data-pay>बैच जॉइन करें<?php echo $ar; ?></button><p class="mn-pay-msg" id="mn-paymsg" hidden></p><small>UPI · कार्ड · नेट बैंकिंग · Razorpay</small></div></div>
  <?php elseif ($uid && !$access): ?><div class="mn-note">यह टेस्ट सीरीज़ बैच वालों के लिए है। जुड़ने के लिए <a href="<?php echo esc_url(eh_wa_url('नमस्ते, मुझे AHC Mains बैच जॉइन करना है।')); ?>" target="_blank" rel="noopener">WhatsApp करें</a>।</div>
  <?php elseif ($uid && $pay && !$paid && current_user_can('manage_options')): ?><div class="mn-note">एडमिन के लिए: पेमेंट आज़माने के लिए <button type="button" class="mn-lnk" data-pay>बैच जॉइन करें ₹<?php echo esc_html(number_format_i18n($fee)); ?></button> (<?php echo eh_rzp_mode() === 'live' ? 'Live keys, असली पैसा कटेगा' : 'Test keys, असली पैसा नहीं कटेगा'; ?>)। यह पट्टी विद्यार्थियों को नहीं दिखती। <span class="mn-pay-msg" id="mn-paymsg" hidden></span></div>
  <?php endif; ?>

  <div class="mn-tabs" role="tablist" id="mn-tabs">
    <button type="button" role="tab" data-tab="full" class="on">फुल पेपर<i><?php echo count($full); ?></i></button>
    <?php foreach ($sm as $k => $m): ?><button type="button" role="tab" data-tab="<?php echo esc_attr($k); ?>"><?php echo esc_html(eh_mns_sec_short($k) . ' · ' . preg_replace('/^अनुवाद: /', '', preg_replace('/ \(.*\)$/', '', $m['hi']))); ?><i><?php echo count(eh_mns_tests_kind('sec', $k)); ?></i></button><?php endforeach; ?>
  </div>

  <div class="mn-tp on" data-panel="full">
    <div class="mn-tests">
    <?php foreach ($full as $t): $tm = eh_mns_test_modes($t); ?>
      <article class="mn-test">
        <div class="mn-test-top"><span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span><div><h3><?php echo esc_html($t['title']); ?></h3><p><?php echo esc_html($t['theme'] ?? ''); ?></p></div><?php echo $stchip($t); ?></div>
        <ul class="mx-secl"><?php foreach ($t['sections'] as $s) echo '<li title="' . esc_attr($sm[strtoupper($s['k'])]['hi'] ?? $s['name']) . '"><b>' . esc_html(eh_mns_sec_short(strtoupper($s['k']))) . '</b>' . (float) $s['marks'] . '</li>'; ?><?php if (!empty($t['typing'])): ?><li class="ty" title="टाइपिंग"><b>T</b>20′</li><?php endif; ?></ul>
        <div class="mn-go"><?php foreach ($modes as $k => $m) if (in_array($k, $tm, true)) echo $act($t, $k, $m[0], 'mn-gb mn-gb-' . $k); ?></div>
      </article>
    <?php endforeach; if (!$full) echo '<p class="mn-empty">नया टेस्ट जल्द आएगा।</p>'; ?>
    </div>
  </div>
  <?php foreach ($sm as $k => $m): $list = eh_mns_tests_kind('sec', $k); ?>
  <div class="mn-tp" data-panel="<?php echo esc_attr($k); ?>" hidden>
    <div class="mn-tpbar"><p><b><?php echo esc_html($m['hi']); ?></b> · हर टेस्ट <?php echo (int) $m['min']; ?> मिनट · <?php echo (int) $m['marks']; ?> अंक</p><a href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">पहले गाइड पढ़ें<?php echo $ar; ?></a></div>
    <div class="mn-stests">
    <?php foreach ($list as $t): ?>
      <article class="mn-stest">
        <span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span>
        <div class="mn-stx"><h3><?php echo esc_html($t['theme'] ?? $t['title']); ?></h3><p><?php echo (int) ($t['minutes'] ?? $m['min']); ?> मिनट · <?php echo (float) eh_mns_total_marks($t); ?> अंक</p></div>
        <div class="mn-sgo"><?php echo $stchip($t); echo $act($t, 'copy', 'शुरू करें', 'mn-gb'); ?></div>
      </article>
    <?php endforeach; if (!$list) echo '<p class="mn-empty">इस खण्ड के टेस्ट जुड़ रहे हैं।</p>'; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div></section>

<?php if ($mine): ?>
<section class="mn-sec mn-alt" id="mine"><div class="mn-w">
  <div class="mn-head mx-head"><h2>मेरे <em>टेस्ट</em></h2><span class="mn-small">स्टेटस अपने आप बदलता है</span></div>
  <div class="mn-mine" id="mn-mine">
  <?php foreach ($mine as $r): $tt = eh_mns_test($r['test']); $mx = $tt ? eh_mns_total_marks($tt) : 150; ?>
    <a class="mn-row st-<?php echo esc_attr($r['status']); ?>" href="<?php echo esc_url(eh_mns_next_url($r)); ?>" data-row="<?php echo (int) $r['id']; ?>">
      <span class="mn-row-t"><b><?php echo esc_html($tt['title'] ?? $r['test']); ?></b><small><?php echo esc_html(eh_mns_mode_hi($r['mode']) . ' · ' . ((int) $r['started'] ? wp_date('d M, h:i A', (int) $r['started']) : 'शुरू नहीं')); ?></small></span>
      <?php echo eh_mns_track_html($r); ?>
      <span class="mn-row-s" data-score><?php if ($r['status'] === 'released') echo '<b>' . esc_html((float) $r['total']) . '</b><small>/ ' . (float) $mx . '</small>'; elseif ((int) $r['typing_rid'] && $r['mode'] === 'typing') echo '<b>' . (int) $r['typing_net'] . '</b><small>WPM</small>'; else echo '<em>' . esc_html(eh_mns_status_hi($r)) . '</em>'; ?></span>
      <?php echo $ar; ?>
    </a>
  <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="mn-sec"><div class="mn-w mn-2">
  <div>
    <div class="mn-head mx-head"><h2>परीक्षा <em>पैटर्न</em></h2></div>
    <table class="mn-tbl"><thead><tr><th>खण्ड</th><th>विषय</th><th>अंक</th></tr></thead><tbody>
      <?php foreach ($sm as $k => $m) echo '<tr><td>' . esc_html(eh_mns_sec_short($k)) . '</td><td>' . esc_html($m['hi']) . '</td><td>' . (int) $m['marks'] . '</td></tr>'; ?>
      <tr class="sum"><td colspan="2">Stage-II लिखित · 2 घंटे · न्यूनतम 50</td><td>150</td></tr>
      <tr class="ty"><td>III</td><td>English टाइपिंग · 20 मिनट · न्यूनतम 25</td><td>50</td></tr>
    </tbody></table>
    <p class="mn-src">स्रोत: हाई कोर्ट का विज्ञापन, 1 जून 2026 (5.1, 5.10, 5.11)। दोनों एक ही दिन, बीच में 20 मिनट।</p>
  </div>
  <div>
    <div class="mn-head mx-head"><h2>तीन <em>मोड</em></h2></div>
    <div class="mn-modes mn-modes-s">
      <?php foreach ($modes as $k => $m): ?>
      <div class="mn-mode mn-mode-<?php echo esc_attr($k); ?>"><span class="mn-mi"><?php echo $mi($m[3]); ?></span><div><h3><?php echo esc_html($m[0]); ?></h3><p class="mn-ms"><?php echo esc_html($m[1]); ?></p><p><?php echo esc_html($m[2]); ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>

<div class="mn-modal" id="mn-modal" hidden><div class="mn-mbox" role="dialog" aria-modal="true" aria-labelledby="mn-mh">
  <p class="mn-k2" id="mn-mk"></p><h3 id="mn-mh"></h3><ul id="mn-ml"></ul>
  <label class="mn-agree"><input type="checkbox" id="mn-mag"> <b>मैंने निर्देश पढ़ लिए</b></label>
  <p class="mn-err" id="mn-merr" hidden></p>
  <div class="mn-mbtn"><button type="button" class="mn-btn mn-btn-o" data-close>रद्द करें</button><button type="button" class="mn-btn" id="mn-mgo" disabled>टेस्ट शुरू करें<?php echo $ar; ?></button></div>
</div></div>
