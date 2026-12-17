<?php
/* AHC Mains home (/ahc-mains/). Owner 16 Dec 2026 (2nd pass): sell it as a premium paid course; English first with light Hindi, professional, few words, section-wise.
 * Old version: git branch backup/mains-old-2026-12-16. Included from templates/mains.php: $uid, $ar, $mi, $modes are set there.
 * Order (team, 17 Dec: tests near the top): hero (+ sample report preview, or "continue"), test library (+ batch box, rules), my tests, features, 4-step path, five sections, pattern + modes. */
if (!defined('ABSPATH')) exit;
$sm = eh_mns_secmeta();
$full = eh_mns_tests_kind('full'); $mine = $uid ? eh_mns_user_rows($uid) : []; $access = eh_mns_access($uid);
$open = null; foreach ($mine as $r) if (in_array($r['status'], ['writing', 'typing'], true)) { $open = $r; break; }
$byTest = []; foreach ($mine as $r) if (!isset($byTest[$r['test']])) $byTest[$r['test']] = $r; /* newest attempt of each test */
$doneSec = 0; $doneFull = 0; $checked = 0;
foreach ($byTest as $tid => $r) { $tt = eh_mns_test($tid); if (!$tt || $r['status'] === 'expired') continue; $kd = eh_mns_kind($tt); if ($kd === 'sec') $doneSec++; elseif ($kd === 'full') $doneFull++; if ($r['status'] === 'released') $checked++; }
$nSec = count(eh_mns_tests_kind('sec')); $typ = eh_mns_tests_kind('typ'); /* owner 17 Dec: 50 Stage-III typing tests in their own tab, as a list */
$pay = function_exists('eh_mns_pay_ready') && eh_mns_pay_ready(); $fee = $pay ? eh_mns_fee() : 0; $paid = $uid && function_exists('eh_mns_paid') && eh_mns_paid($uid);
$login = eh_login_page_url(eh_mns_url());
$ck = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
$hi = function ($k) use ($sm) { return $sm[$k]['hi'] ?? ''; };
/* photos: Unsplash (free licence, same source as the home page); served as WebP/AVIF by auto=format, lazy, sized per screen */
$pu = function ($id, $w) { return 'https://images.unsplash.com/photo-' . $id . '?auto=format&fit=crop&q=60&w=' . (int) $w; };
$pic = function ($id, $cap, $hcap = '', $cls = 'mx-ph', $eager = false) use ($pu) {
    $set = []; foreach ([480, 800, 1200] as $x) $set[] = esc_url($pu($id, $x)) . ' ' . $x . 'w';
    return '<figure class="' . esc_attr($cls) . '"><img src="' . esc_url($pu($id, 800)) . '" srcset="' . implode(', ', $set) . '" sizes="(max-width: 900px) 100vw, 1100px" width="1200" height="300" alt="" ' . ($eager ? 'fetchpriority="low"' : 'loading="lazy"') . ' decoding="async">'
        . ($cap !== '' ? '<figcaption><b>' . esc_html($cap) . '</b>' . ($hcap !== '' ? '<small>' . esc_html($hcap) . '</small>' : '') . '</figcaption>' : '') . '</figure>';
};
$PH = ['court' => '1589829545856-d10d557cf95f', 'write' => '1434030216411-0b793f4b4173', 'paper' => '1450101499163-c8848c66ca85', 'books' => '1456513080510-7bf3a84b82f8', 'desk' => '1513258496099-48168024aec0', 'keys' => '1556505619-560ec2cb7c94'];
/* one action button for a test: resume an open attempt, else open the start dialog */
$act = function ($t, $mode, $label, $cls) use ($uid, $access, $mine, $login, $sm) {
    foreach ($mine as $r) if ($r['test'] === $t['id'] && $r['mode'] === $mode && in_array($r['status'], ['writing', 'typing'], true))
        return '<a class="' . esc_attr($cls) . ' is-run" href="' . esc_url(eh_mns_next_url($r)) . '">Resume</a>';
    if (!$uid) return '<a class="' . esc_attr($cls) . '" href="' . esc_url($login) . '">' . esc_html($label) . '</a>';
    if (!$access) return '';
    $s = strtoupper($t['sec'] ?? ''); $m = $sm[$s] ?? null;
    return '<button type="button" class="' . esc_attr($cls) . '" data-start="' . esc_attr($t['id']) . '" data-mode="' . esc_attr($mode) . '" data-title="' . esc_attr($t['title']) . '"'
        . (eh_mns_kind($t) === 'sec' ? ' data-kind="sec" data-min="' . (int) ($t['minutes'] ?? ($m['min'] ?? 25)) . '" data-grace="' . (int) ($t['upload_grace'] ?? 10) . '"' : '') . '>' . esc_html($label) . '</button>';
};
$stchip = function ($t) use ($byTest) {
    $r = $byTest[$t['id']] ?? null; if (!$r || $r['status'] !== 'expired') return ''; /* other states live in the test's own status box */
    $mx = eh_mns_total_marks($t);
    if ($r['status'] === 'released') return '<a class="mn-chip ok" href="' . esc_url(eh_mns_url($r['id'])) . '">Scored ' . esc_html((float) $r['total']) . '/' . (float) $mx . '</a>';
    return '<a class="mn-chip st-' . esc_attr($r['status']) . '" href="' . esc_url(eh_mns_url($r['id'])) . '">' . esc_html(eh_mns_status_en($r)) . '</a>';
};
/* the test's own status box (team, 17 Dec): Resume/Start, Submitted + evaluation progress, View Results; updated live by eh-mains.js */
$stbox = function ($t) use ($mine, $byTest) {
    $r = null; foreach ($mine as $x) if ($x['test'] === $t['id'] && in_array($x['status'], ['writing', 'typing'], true)) { $r = $x; break; }
    if (!$r) $r = $byTest[$t['id']] ?? null;
    if (!$r || $r['status'] === 'expired') return '';
    return '<div class="mx-stw" data-st="' . (int) $r['id'] . '">' . eh_mns_state_html($r) . '</div>';
};
$feat = [
    ['Exam Simulator', 'असली परीक्षा जैसा माहौल', '2 hrs written, 20-min break, then typing.', '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4M7 9l2.5 2.5L7 14M12 14h5"/>'],
    ['Section-wise Upload', 'हर खण्ड का अलग बॉक्स', 'Camera or PDF, one box per section.', '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 14v5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5"/>'],
    ['Copy Evaluation', 'हर खण्ड के अंक व टिप्पणी', 'Marks and remarks on every answer.', '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
    ['Live Tracking', 'कॉपी कहाँ तक पहुँची', 'Submitted, checking, result: live.', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>'],
    ['Model Answers', 'आदर्श उत्तर से मिलान', 'Compare your copy with the ideal answer.', '<path d="M5 3h10l4 4v14H5z"/><path d="M14 3v5h5M8.5 13l2 2 4-4"/>'],
    ['Batch Rank', 'बैच में आपकी रैंक', 'See where you stand, test by test.', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
]; ?>
<section class="mn-hero mx-hero"><div class="mn-w mn-hero-in">
  <div class="mn-hero-txt">
    <p class="mn-kick"><i></i>Allahabad High Court · RO / ARO / CA 2026</p>
    <h1>AHC Mains<br><em>Test Series</em></h1>
    <p class="mx-tag">लिखिए · अपलोड कीजिए · जाँची हुई कॉपी पाइए</p>
    <p class="mn-lead">Real exam simulation with section-wise evaluation, model answers and batch rank.</p>
    <div class="mx-stats">
      <span><b>150</b><small>Written marks</small></span>
      <span><b>50</b><small>Typing marks</small></span>
      <span><b><?php echo count($full) + (int) $nSec + count($typ); ?></b><small>Tests · <?php echo count($full); ?> full + <?php echo (int) $nSec; ?> sectional<?php if ($typ) echo ' + ' . count($typ) . ' typing'; ?></small></span>
    </div>
    <div class="mn-cta">
      <?php if ($uid): ?><a class="mn-btn" href="#tests">Start a Test<?php echo $ar; ?></a><?php if ($mine): ?><a class="mn-btn mn-btn-o" href="#mine">My Tests (<?php echo count($mine); ?>)</a><?php else: ?><a class="mn-btn mn-btn-o" href="#how">How it works</a><?php endif; ?>
      <?php else: ?><a class="mn-btn" href="<?php echo esc_url($login); ?>">Login to Start<?php echo $ar; ?></a><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_signup_page_url()); ?>">Create Free Account</a><?php endif; ?>
    </div>
  </div>
  <div class="mx-art"><?php echo $pic($PH['court'], '', '', 'mx-hph', true); ?>
  <?php /* owner 17 Dec: no resume card up here; Resume lives on the test's own card below */ ?>
  <div class="mx-rep" aria-label="Sample report card">
    <div class="mx-rep-h"><span><span class="mx-live"></span>Report Card</span><em>Sample · नमूना</em></div>
    <div class="mx-rep-b">
      <div class="mn-ring mx-ring" style="--p:73"><span><b>110</b><small>/ 150</small></span></div>
      <div class="mx-rep-k"><span><small>Batch rank</small><b>#4</b><em>of 52</em></span><span><small>Typing</small><b>38</b><em>WPM net</em></span></div>
    </div>
    <ul class="mx-bars">
      <?php foreach (['A' => 24, 'B' => 21, 'C1' => 19, 'C2' => 17, 'D' => 29] as $k => $v): $m = (int) ($sm[$k]['marks'] ?? 30); ?>
      <li><b><?php echo esc_html(eh_mns_sec_short($k)); ?></b><span><i style="--w:<?php echo round(100 * $v / max(1, $m)); ?>%"></i></span><em><?php echo $v; ?>/<?php echo $m; ?></em></li>
      <?php endforeach; ?>
    </ul>
    <p class="mx-rep-f"><?php echo $ck; ?>Section-wise remarks + checked copy</p>
  </div>
  </div>
</div></section>

<?php $pdfs = function_exists('eh_mns_study_cards') ? eh_mns_study_cards() : ''; if ($pdfs): ?>
<section class="mn-sec mn-notes" id="notes"><div class="mn-w">
  <div class="mx-h mx-hr"><div><p class="mx-eye">Premium notes · PDF</p><h2>Study <em>Material</em></h2></div><span class="mn-small">Master Guide + Section A to D · पढ़ें या डाउनलोड करें</span></div>
  <?php echo $pdfs; ?>
</div></section>
<?php endif; ?>

<section class="mn-sec mn-alt" id="tests"><div class="mn-w">
  <div class="mx-h mx-hr"><div><p class="mx-eye">Test Library</p><h2>Choose your <em>test</em></h2></div><span class="mn-small">Every test comes with model answers · हर टेस्ट के साथ मॉडल उत्तर</span></div>
  <?php if ($uid && $access && $paid && isset($_GET['joined'])): ?><div class="mn-note mn-ok">Payment received. Welcome to the AHC Mains batch! अब कोई भी टेस्ट शुरू करें।</div>
  <?php elseif ($uid && !$access && $pay): ?>
  <div class="mn-pay mx-pay"><div class="mn-pay-txt"><p class="mx-eye">AHC Mains Batch · Full Access</p><h3>All tests, with copy evaluation</h3>
    <ul class="mx-ticks"><li><?php echo $ck; ?>Section-wise marks &amp; remarks</li><li><?php echo $ck; ?>Batch rank on every test</li><li><?php echo $ck; ?>Model answers + Stage-III typing</li></ul></div>
    <div class="mn-pay-go"><p class="mn-fee"><b>₹<?php echo esc_html(number_format_i18n($fee)); ?></b><span>one-time</span></p><button type="button" class="mn-btn" data-pay>Join Batch<?php echo $ar; ?></button><p class="mn-pay-msg" id="mn-paymsg" hidden></p><small>UPI · Card · Net Banking · Secured by Razorpay</small></div></div>
  <?php elseif (!$uid && $pay && eh_mns_gate()): ?>
  <div class="mn-pay mx-pay"><div class="mn-pay-txt"><p class="mx-eye">AHC Mains Batch · Full Access</p><h3>All tests, with copy evaluation</h3>
    <ul class="mx-ticks"><li><?php echo $ck; ?>Section-wise marks &amp; remarks</li><li><?php echo $ck; ?>Batch rank on every test</li><li><?php echo $ck; ?>Model answers + Stage-III typing</li></ul></div>
    <div class="mn-pay-go"><p class="mn-fee"><b>₹<?php echo esc_html(number_format_i18n($fee)); ?></b><span>one-time</span></p><a class="mn-btn" href="<?php echo esc_url($login); ?>">Login &amp; Join<?php echo $ar; ?></a><small>पहले लॉगिन करें, फिर UPI · Card · Net Banking से जुड़ें</small></div></div>
  <?php elseif ($uid && !$access): ?><div class="mn-note">This series is for batch students. To join, <a href="<?php echo esc_url(eh_wa_url('Hello, I want to join the AHC Mains batch.')); ?>" target="_blank" rel="noopener">message us on WhatsApp</a>.</div>
  <?php elseif ($uid && $pay && !$paid && current_user_can('manage_options')): ?><div class="mn-note">एडमिन के लिए: पेमेंट आज़माने के लिए <button type="button" class="mn-lnk" data-pay>Join Batch ₹<?php echo esc_html(number_format_i18n($fee)); ?></button> (<?php echo eh_rzp_mode() === 'live' ? 'Live keys, असली पैसा कटेगा' : 'Test keys, असली पैसा नहीं कटेगा'; ?>)। यह पट्टी विद्यार्थियों को नहीं दिखती। <span class="mn-pay-msg" id="mn-paymsg" hidden></span></div>
  <?php endif; ?>

  <div class="mn-tabs" role="tablist" id="mn-tabs">
    <button type="button" role="tab" data-tab="full" class="on">Full Papers<i><?php echo count($full); ?></i></button>
    <?php foreach ($sm as $k => $m): ?><button type="button" role="tab" data-tab="<?php echo esc_attr($k); ?>"><?php echo esc_html(eh_mns_sec_short($k) . ' · ' . $m['label']); ?><i><?php echo count(eh_mns_tests_kind('sec', $k)); ?></i></button><?php endforeach; ?>
    <?php if ($typ): ?><button type="button" role="tab" data-tab="typ" class="mn-tab-ty">⌨ Typing · टाइपिंग<i><?php echo count($typ); ?></i></button><?php endif; ?>
  </div>

  <div class="mn-tp on" data-panel="full">
    <div class="mn-tests">
    <?php foreach ($full as $t): $tm = eh_mns_test_modes($t); ?>
      <article class="mn-test">
        <div class="mn-test-top"><span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span><div><h3><?php echo esc_html($t['title']); ?></h3><p><?php echo esc_html($t['theme'] ?? ''); ?></p></div><?php echo $stchip($t); ?></div>
        <?php echo $stbox($t); ?>
        <div class="mx-mk6"><?php foreach ($t['sections'] as $s) { $k = strtoupper($s['k']); echo '<span title="' . esc_attr(($sm[$k]['label'] ?? $s['name']) . ' · ' . $hi($k)) . '"><small>' . esc_html(eh_mns_sec_short($k)) . '</small><b>' . (float) $s['marks'] . '</b></span>'; } ?><?php if (!empty($t['typing'])): ?><span class="ty" title="Stage-III typing · 20 min"><small>Typing</small><b>50</b></span><?php endif; ?></div>
        <?php $wm = (float) eh_mns_total_marks($t); ?><p class="mx-mkt"><?php if (!empty($t['typing'])): ?><b><?php echo $wm + 50; ?> marks</b> · लिखित <?php echo $wm; ?> + टाइपिंग 50 · Typing 20 min<?php else: ?><b><?php echo $wm; ?> marks</b> · लिखित<?php endif; ?></p>
        <div class="mn-go mx-go"><?php $lb = ['exam' => 'Start Full Exam', 'copy' => 'Copy · लिखित', 'typing' => 'Typing · टाइपिंग'];
          foreach (['exam', 'copy', 'typing'] as $k) if (isset($modes[$k]) && in_array($k, $tm, true)) echo $act($t, $k, $lb[$k], 'mn-gb mn-gb-' . $k); ?></div>
      </article>
    <?php endforeach; if (!$full) echo '<p class="mn-empty">A new test is coming soon.</p>'; ?>
    </div>
  </div>
  <?php foreach ($sm as $k => $m): $list = eh_mns_tests_kind('sec', $k); ?>
  <div class="mn-tp" data-panel="<?php echo esc_attr($k); ?>" hidden>
    <div class="mn-tpbar"><p><b><?php echo esc_html($m['long']); ?></b> · <?php echo esc_html($hi($k)); ?> · <?php echo (int) $m['min']; ?> min · <?php echo (int) $m['marks']; ?> marks</p><a href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">Read the guide<?php echo $ar; ?></a></div>
    <div class="mn-stests">
    <?php foreach ($list as $t): ?>
      <article class="mn-stest">
        <span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span>
        <div class="mn-stx"><h3><?php echo esc_html($t['theme'] ?? $t['title']); ?></h3><p><?php echo (int) ($t['minutes'] ?? $m['min']); ?> min · <?php echo (float) eh_mns_total_marks($t); ?> marks</p></div>
        <div class="mn-sgo"><?php echo $stchip($t); echo $act($t, 'copy', isset($byTest[$t['id']]) ? 'Retake' : 'Start', 'mn-gb'); ?></div>
        <?php echo $stbox($t); ?>
      </article>
    <?php endforeach; if (!$list) echo '<p class="mn-empty">Tests for this section are being added.</p>'; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if ($typ): ?>
  <div class="mn-tp" data-panel="typ" hidden>
    <div class="mn-tpbar"><p><b>Stage-III · English Typing</b> · अंग्रेज़ी टाइपिंग · 20 min · 50 marks · login ज़रूरी</p><a href="#rules">Typing rules<?php echo $ar; ?></a></div>
    <ol class="mn-tylist">
    <?php foreach ($typ as $t): $w = (int) ($t['typing']['words'] ?? 0); $r = $byTest[$t['id']] ?? null; $ch = '';
      if ($r && $r['status'] === 'done' && (int) $r['typing_rid']) $ch = '<a class="mn-chip ok" href="' . esc_url(eh_mns_url($r['id'])) . '">' . (int) $r['typing_net'] . ' WPM</a>';
      elseif ($r && $r['status'] === 'typing') $ch = '<span class="mn-chip st-typing">In progress</span>'; ?>
      <li class="mn-ty<?php echo $r ? ' is-' . esc_attr($r['status']) : ''; ?>">
        <span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span>
        <div class="mn-tyx"><h3><?php echo esc_html($t['typing']['title'] ?? ($t['theme'] ?? $t['title'])); ?></h3><p><?php echo $w ? '≈' . number_format_i18n($w) . ' words · ' : ''; ?><?php echo (int) ($t['minutes'] ?? 20); ?> min · English</p></div>
        <div class="mn-sgo"><?php echo $ch; echo $act($t, 'typing', ($r && $r['status'] !== 'typing') ? 'Retake' : 'Start', 'mn-gb'); ?></div>
      </li>
    <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>

  <div class="mx-rules" id="rules">
    <div class="mx-rcol"><h3><span>⌨</span>Typing passage के नियम<small>Stage-III · 20 min</small></h3><ol><?php foreach (eh_mns_typing_rules() as $x) echo '<li>' . wp_kses($x, ['b' => []]) . '</li>'; ?></ol></div>
    <div class="mx-rcol"><h3><span>✍</span>Copy लिखने के नियम<small>Stage-II · written</small></h3><ol><?php foreach (eh_mns_write_rules() as $x) echo '<li>' . wp_kses($x, ['b' => []]) . '</li>'; ?></ol></div>
  </div>
</div></section>

<?php if ($mine): ?>
<section class="mn-sec" id="mine"><div class="mn-w">
  <div class="mx-h mx-hr"><div><p class="mx-eye"><span class="mx-live"></span>Live status</p><h2>My <em>Tests</em></h2></div><span class="mn-small">Updates by itself · अपने आप अपडेट</span></div>
  <div class="mn-mine" id="mn-mine">
  <?php foreach ($mine as $r): $tt = eh_mns_test($r['test']); $mx = $tt ? eh_mns_total_marks($tt) : 150; ?>
    <a class="mn-row st-<?php echo esc_attr($r['status']); ?>" href="<?php echo esc_url(eh_mns_next_url($r)); ?>" data-row="<?php echo (int) $r['id']; ?>">
      <span class="mn-row-t"><b><?php echo esc_html($tt['title'] ?? $r['test']); ?></b><small><?php echo esc_html(ucfirst(eh_mns_mode_en($r['mode'])) . ' · ' . ((int) $r['started'] ? wp_date('d M, h:i A', (int) $r['started']) : 'not started')); ?></small></span>
      <?php echo eh_mns_track_html($r); ?>
      <span class="mn-row-s" data-score><?php if ($r['status'] === 'released') echo '<b>' . esc_html((float) $r['total']) . '</b><small>/ ' . (float) $mx . '</small>'; elseif ((int) $r['typing_rid'] && $r['mode'] === 'typing') echo '<b>' . (int) $r['typing_net'] . '</b><small>WPM</small>'; else echo '<em>' . esc_html(eh_mns_status_en($r)) . '</em>'; ?></span>
      <?php echo $ar; ?>
    </a>
  <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="mn-sec mx-feat<?php echo $mine ? ' mn-alt' : ''; ?>"><div class="mn-w">
  <div class="mx-h"><p class="mx-eye">Why this series</p><h2>Built like the <em>real exam</em></h2></div>
  <?php echo $pic($PH['write'], 'Write on paper, like the exam hall', 'परीक्षा हॉल जैसा अभ्यास'); ?>
  <div class="mx-fgrid">
  <?php foreach ($feat as $f): ?>
    <div class="mx-f"><span class="mx-fi"><?php echo $mi($f[3]); ?></span><h3><?php echo esc_html($f[0]); ?></h3><p class="mx-fh"><?php echo esc_html($f[1]); ?></p><p><?php echo esc_html($f[2]); ?></p></div>
  <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec mx-how2<?php echo $mine ? '' : ' mn-alt'; ?>" id="how"><div class="mn-w">
  <div class="mx-h"><p class="mx-eye">How it works</p><h2>4 steps to <em>Mains</em></h2></div>
  <?php echo $pic($PH['paper'], 'Write, click, upload, get checked', 'लिखें, फ़ोटो लें, अपलोड करें'); ?>
  <ol class="mx-path">
    <li><span class="mx-n">01</span><b>Learn</b><small>Guide for every section · हर खण्ड की गाइड</small><a href="#learn">Open guides<?php echo $ar; ?></a></li>
    <li><span class="mx-n">02</span><b>Practise Sections</b><small><?php echo $uid ? (int) $doneSec . ' of ' . (int) $nSec . ' done' : 'One section, own timer · अलग टाइमर'; ?></small><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $nSec ? round(100 * $doneSec / $nSec) : 0; ?>%"></i></em><?php endif; ?><a href="#tests" data-tabgo="A">Sectional tests<?php echo $ar; ?></a></li>
    <li><span class="mx-n">03</span><b>Write Full Papers</b><small><?php echo $uid ? (int) $doneFull . ' of ' . count($full) . ' done' : '2 hours, exam pattern · पूरा पेपर'; ?></small><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $full ? round(100 * min($doneFull, count($full)) / count($full)) : 0; ?>%"></i></em><?php endif; ?><a href="#tests" data-tabgo="full">Full-length<?php echo $ar; ?></a></li>
    <li><span class="mx-n">04</span><b>Get Evaluated</b><small><?php echo $uid ? (int) $checked . ' copies checked' : 'Marks, remarks, rank · अंक और रैंक'; ?></small><a href="<?php echo esc_url($mine ? '#mine' : eh_mns_learn_url('strategy')); ?>"><?php echo $mine ? 'My copies' : '8-week plan'; ?><?php echo $ar; ?></a></li>
  </ol>
</div></section>

<section class="mn-sec<?php echo $mine ? ' mn-alt' : ''; ?>" id="learn"><div class="mn-w">
  <div class="mx-h mx-hr"><div><p class="mx-eye">Stage-II · 150 marks</p><h2>Five <em>Sections</em></h2></div><a class="mn-link" href="<?php echo esc_url(eh_mns_learn_url('pattern')); ?>">Pattern &amp; rules<?php echo $ar; ?></a></div>
  <?php echo $pic($PH['books'], 'Guides and model answers for every section', 'हर खण्ड की गाइड'); ?>
  <div class="mx-secs">
  <?php foreach ($sm as $k => $m): ?>
    <div class="mx-sc">
      <div class="mx-sc-t"><span class="mx-badge"><?php echo esc_html(eh_mns_sec_short($k)); ?></span><span class="mx-mk"><?php echo (int) $m['marks']; ?><small>marks</small></span></div>
      <h3><?php echo esc_html($m['label']); ?></h3>
      <p class="mx-fh"><?php echo esc_html($hi($k)); ?></p>
      <p class="mx-sc-m"><?php echo (int) $m['min']; ?> min · <?php echo count(eh_mns_tests_kind('sec', $k)); ?> tests</p>
      <div class="mx-sc-a"><a href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">Guide</a><a href="#tests" data-tabgo="<?php echo esc_attr($k); ?>">Practice<?php echo $ar; ?></a></div>
    </div>
  <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec<?php echo $mine ? '' : ' mn-alt'; ?>"><div class="mn-w"><?php echo $pic($PH['keys'], 'Stage-II writing + Stage-III typing', 'लिखित + टाइपिंग, एक ही दिन'); ?></div><div class="mn-w mn-2">
  <div>
    <div class="mx-h"><p class="mx-eye">Official pattern</p><h2>Stage-II &amp; <em>Stage-III</em></h2></div>
    <table class="mn-tbl"><thead><tr><th>Section</th><th>Paper</th><th>Marks</th></tr></thead><tbody>
      <?php foreach ($sm as $k => $m) echo '<tr><td>' . esc_html(eh_mns_sec_short($k)) . '</td><td>' . esc_html($m['long']) . ' <small class="mx-thi">' . esc_html($hi($k)) . '</small></td><td>' . (int) $m['marks'] . '</td></tr>'; ?>
      <tr class="sum"><td colspan="2">Stage-II Written · 2 hours · minimum 50</td><td>150</td></tr>
      <tr class="ty"><td>III</td><td>English Typing · 20 minutes · minimum 25</td><td>50</td></tr>
    </tbody></table>
    <p class="mn-src">Source: High Court advertisement, 1 June 2026 (cl. 5.1, 5.10, 5.11). Same day, 20-minute gap.</p>
  </div>
  <div>
    <div class="mx-h"><p class="mx-eye">Practice modes</p><h2>Train your <em>way</em></h2></div>
    <div class="mn-modes mn-modes-s">
      <?php foreach ($modes as $k => $m): ?>
      <div class="mn-mode mn-mode-<?php echo esc_attr($k); ?>"><span class="mn-mi"><?php echo $mi($m[3]); ?></span><div><h3><?php echo esc_html($m[0]); ?></h3><p class="mn-ms"><?php echo esc_html($m[1]); ?></p><p><?php echo esc_html($m[2]); ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>

<div class="mn-modal" id="mn-modal" hidden><div class="mn-mbox" role="dialog" aria-modal="true" aria-labelledby="mn-mh">
  <p class="mn-k2" id="mn-mk"></p><h3 id="mn-mh"></h3><ul id="mn-ml"></ul>
  <label class="mn-agree"><input type="checkbox" id="mn-mag"> <b>I have read the instructions</b></label>
  <p class="mn-err" id="mn-merr" hidden></p>
  <div class="mn-mbtn"><button type="button" class="mn-btn mn-btn-o" data-close>Cancel</button><button type="button" class="mn-btn" id="mn-mgo" disabled>Start Test<?php echo $ar; ?></button></div>
</div></div>
