<?php
/* AHC Mains home (/ahc-mains/), English (owner, 16 Dec 2026). Included from templates/mains.php: $uid, $ar, $mi, $modes are set there.
 * Order: hero with "continue" card, how the platform helps (journey), learning guides, test library (full-length + 5 sectional tabs), my tests, pattern. */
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
/* one action button for a test: resume an open attempt, else open the start dialog */
$act = function ($t, $mode, $label, $cls) use ($uid, $access, $mine, $login, $sm) {
    foreach ($mine as $r) if ($r['test'] === $t['id'] && $r['mode'] === $mode && in_array($r['status'], ['writing', 'typing'], true))
        return '<a class="' . esc_attr($cls) . ' is-run" href="' . esc_url(eh_mns_next_url($r)) . '">Resume ' . esc_html($label) . '</a>';
    if (!$uid) return '<a class="' . esc_attr($cls) . '" href="' . esc_url($login) . '">' . esc_html($label) . '</a>';
    if (!$access) return '';
    $s = strtoupper($t['sec'] ?? ''); $m = $sm[$s] ?? null;
    return '<button type="button" class="' . esc_attr($cls) . '" data-start="' . esc_attr($t['id']) . '" data-mode="' . esc_attr($mode) . '" data-title="' . esc_attr($t['title']) . '"'
        . (eh_mns_kind($t) === 'sec' ? ' data-kind="sec" data-min="' . (int) ($t['minutes'] ?? ($m['min'] ?? 25)) . '" data-grace="' . (int) ($t['upload_grace'] ?? 10) . '"' : '') . '>' . esc_html($label) . '</button>';
};
$stchip = function ($t) use ($byTest) {
    $r = $byTest[$t['id']] ?? null; if (!$r) return '';
    $mx = eh_mns_total_marks($t);
    if ($r['status'] === 'released') return '<a class="mn-chip ok" href="' . esc_url(eh_mns_url($r['id'])) . '">Checked · ' . esc_html((float) $r['total']) . '/' . (float) $mx . '</a>';
    return '<a class="mn-chip st-' . esc_attr($r['status']) . '" href="' . esc_url(eh_mns_url($r['id'])) . '">' . esc_html(eh_mns_status_en($r)) . '</a>';
}; ?>
<section class="mn-hero"><div class="mn-w mn-hero-in">
  <div class="mn-hero-txt">
    <p class="mn-kick"><i></i>Allahabad High Court · RO / ARO / CA 2026</p>
    <h1>AHC <em>Mains</em> Test Series</h1>
    <p class="mn-lead">Learn every section, practise it on its own, then write full papers under real exam conditions. Upload your copy and get section-wise marks, comments, model answers and your rank.</p>
    <ul class="mn-chips"><li>Written · 150 marks · 2 hours</li><li>Typing · 50 marks · 20 min</li><li><?php echo count($full); ?> full-length + <?php echo (int) $nSec; ?> sectional tests</li></ul>
    <div class="mn-cta">
      <?php if ($uid): ?><a class="mn-btn" href="#journey">How it works<?php echo $ar; ?></a><a class="mn-btn mn-btn-o" href="#tests">Go to tests</a><?php if ($mine): ?><a class="mn-btn mn-btn-o" href="#mine">My tests (<?php echo count($mine); ?>)</a><?php endif; ?>
      <?php else: ?><a class="mn-btn" href="<?php echo esc_url($login); ?>">Log in to start<?php echo $ar; ?></a><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_signup_page_url()); ?>">Create a free account</a><?php endif; ?>
    </div>
  </div>
  <?php if ($open): $ot = eh_mns_test($open['test']); $tm = eh_mns_times($open); ?>
  <?php $begun = $open['status'] !== 'writing' || (int) $open['started']; ?>
  <div class="mn-resume" data-end="<?php echo (int) ($open['status'] === 'writing' && $begun ? $tm['upload_end'] : 0); ?>">
    <p class="mn-tl-h">Continue where you left</p>
    <h3><?php echo esc_html($ot['title'] ?? $open['test']); ?></h3>
    <p><?php echo esc_html(ucfirst(eh_mns_mode_en($open['mode'])) . ($begun ? ' · started ' . wp_date('d M, h:i A', (int) $open['started']) : ' · not started yet')); ?></p>
    <?php if ($open['status'] === 'writing' && $begun): ?><p class="mn-rtime">Time left <b data-left>--:--</b></p><?php endif; ?>
    <a class="mn-btn" href="<?php echo esc_url(eh_mns_next_url($open)); ?>"><?php echo $begun ? 'Resume test' : 'Open instructions'; ?><?php echo $ar; ?></a>
    <small><?php echo $begun ? 'The timer keeps running from the moment the test began.' : 'Your timer starts only when you press Begin test.'; ?></small>
  </div>
  <?php else: ?>
  <div class="mn-tl" aria-label="Exam day timeline">
    <p class="mn-tl-h">Exam day · one sitting</p>
    <ol>
      <li><b>0:00</b><span><strong>Stage-II written</strong>Essay, précis, both translations, comprehension · 2 hours</span></li>
      <li class="gap"><b>2:00</b><span><strong>20-minute gap</strong>Answer books collected, move to the computer</span></li>
      <li><b>2:20</b><span><strong>Stage-III typing</strong>English passage · 20 minutes</span></li>
      <li class="end"><b>2:40</b><span><strong>Exam over</strong>Merit = written + typing</span></li>
    </ol>
  </div>
  <?php endif; ?>
</div></section>

<section class="mn-sec" id="journey"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2"><?php echo $mine ? 'Your path' : 'Start here'; ?></p><h2>How this platform <em>helps you</em></h2><p>Five steps, in this order. Each one builds on the one before it.</p></div>
  <ol class="mn-path">
    <li><span class="mn-pn">1</span><div><h3>Learn the rules</h3><p>Read the exam pattern and the guide for each section: what is asked, how to structure the answer, worked examples and common mistakes.</p><a href="<?php echo esc_url(eh_mns_learn_url('pattern')); ?>">Open the guides<?php echo $ar; ?></a></div></li>
    <li><span class="mn-pn">2</span><div><h3>Practise one section at a time</h3><p>Ten sectional tests for each section, each with its own timer: essay, précis, both translations and comprehension.</p><a href="#tests" data-tabgo="A">Sectional tests<?php echo $ar; ?></a><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $nSec ? round(100 * $doneSec / $nSec) : 0; ?>%"></i></em><small><?php echo (int) $doneSec; ?> of <?php echo (int) $nSec; ?> done</small><?php endif; ?></div></li>
    <li><span class="mn-pn">3</span><div><h3>Write full papers</h3><p>The complete Stage-II paper in two hours, exactly like the exam. Exam mode adds the break and the typing test.</p><a href="#tests" data-tabgo="full">Full-length tests<?php echo $ar; ?></a><?php if ($uid): ?><em class="mn-prog"><i style="width:<?php echo $full ? round(100 * min($doneFull, count($full)) / count($full)) : 0; ?>%"></i></em><small><?php echo (int) $doneFull; ?> of <?php echo count($full); ?> done</small><?php endif; ?></div></li>
    <li><span class="mn-pn">4</span><div><h3>Upload and get checked</h3><p>Write on plain paper, upload photos or a PDF section by section. You see the status of every copy live, then marks and comments for each section.</p><?php if ($mine): ?><a href="#mine">Track my copies<?php echo $ar; ?></a><small><?php echo (int) $checked; ?> checked so far</small><?php endif; ?></div></li>
    <li><span class="mn-pn">5</span><div><h3>Improve with model answers and rank</h3><p>Compare your copy with the model answer, see your rank among students who took the same test, and rewrite your weakest answer.</p><a href="<?php echo esc_url(eh_mns_learn_url('strategy')); ?>">Eight-week plan<?php echo $ar; ?></a></div></li>
  </ol>
</div></section>

<section class="mn-sec mn-sec-rules" id="rules"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">Exam rules</p><h2>Rules for every <em>section</em></h2><p>What each question asks, how long to write, what earns marks and what loses them. The same rules appear before every test.</p></div>
  <div class="mn-rules">
  <?php $sr = eh_mns_sec_rules(); $n = 0; foreach ($sm as $k => $m): $ru = $sr[$k] ?? null; if (!$ru) continue; ?>
    <details class="mn-rule"<?php echo $n++ ? '' : ' open'; ?>><summary><b><?php echo esc_html(eh_mns_sec_short($k)); ?></b><span><?php echo esc_html($m['long']); ?></span><i><?php echo (int) $m['marks']; ?> marks · <?php echo (int) $m['min']; ?> min</i></summary>
      <?php echo eh_mns_rule_html($ru); ?>
      <p class="mn-small" style="padding:0 18px 14px;margin:0"><a class="mn-link" href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">Read the full guide<?php echo $ar; ?></a></p>
    </details>
  <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec mn-alt" id="learn"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">Learn</p><h2>Guides for every <em>section</em></h2><p>Written for this exam. Read the guide, then take that section's tests.</p></div>
  <div class="mn-learn">
  <?php foreach ($lp as $slug => $g): ?>
    <a class="mn-lc<?php echo $slug === 'pattern' ? ' is-first' : ''; ?>" href="<?php echo esc_url(eh_mns_learn_url($slug)); ?>"><span class="mn-mi"><?php echo $mi($g['ic']); ?></span><small><?php echo esc_html($g['k']); ?></small><h3><?php echo esc_html($g['t']); ?></h3><p><?php echo esc_html($g['s']); ?></p><b>Read guide<?php echo $ar; ?></b></a>
  <?php endforeach; ?>
  </div>
</div></section>

<section class="mn-sec" id="tests"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">Tests</p><h2>Test <em>library</em></h2><p>Every test has fresh questions on the pattern of the advertisement, with model answers.</p></div>
  <?php if ($uid && $access && $paid && isset($_GET['joined'])): ?><div class="mn-note mn-ok">Payment received. You have joined the AHC Mains batch; choose any test to begin.</div>
  <?php elseif ($uid && !$access && $pay): ?>
  <div class="mn-pay"><div class="mn-pay-txt"><p class="mn-k2">AHC Mains batch</p><h3>All Mains tests, all three modes, with copy checking</h3>
    <ul><li>Marks and comments for every section</li><li>Your rank in the batch</li><li>Model answers and long typing passages</li></ul></div>
    <div class="mn-pay-go"><p class="mn-fee"><b>₹<?php echo esc_html(number_format_i18n($fee)); ?></b><span>one time</span></p><button type="button" class="mn-btn" data-pay>Pay &amp; Join ₹<?php echo esc_html(number_format_i18n($fee)); ?><?php echo $ar; ?></button><p class="mn-pay-msg" id="mn-paymsg" hidden></p><small>UPI, card, net banking · secure payment by Razorpay</small></div></div>
  <?php elseif ($uid && !$access): ?><div class="mn-note">This test series is for batch students. To join, <a href="<?php echo esc_url(eh_wa_url('Hello, I want to join the AHC Mains batch.')); ?>" target="_blank" rel="noopener">send us a WhatsApp message</a>.</div>
  <?php elseif ($uid && $pay && !$paid && current_user_can('manage_options')): ?><div class="mn-note">एडमिन के लिए: पेमेंट आज़माने के लिए <button type="button" class="mn-lnk" data-pay>Pay &amp; Join ₹<?php echo esc_html(number_format_i18n($fee)); ?></button> (<?php echo eh_rzp_mode() === 'live' ? 'Live keys, असली पैसा कटेगा' : 'Test keys, असली पैसा नहीं कटेगा'; ?>)। यह पट्टी विद्यार्थियों को नहीं दिखती। <span class="mn-pay-msg" id="mn-paymsg" hidden></span></div>
  <?php endif; ?>

  <div class="mn-tabs" role="tablist" id="mn-tabs">
    <button type="button" role="tab" data-tab="full" class="on">Full-length<i><?php echo count($full); ?></i></button>
    <?php foreach ($sm as $k => $m): ?><button type="button" role="tab" data-tab="<?php echo esc_attr($k); ?>"><?php echo esc_html($m['label']); ?><i><?php echo count(eh_mns_tests_kind('sec', $k)); ?></i></button><?php endforeach; ?>
  </div>

  <div class="mn-tp on" data-panel="full">
    <div class="mn-tests">
    <?php foreach ($full as $t): $tm = eh_mns_test_modes($t); ?>
      <article class="mn-test">
        <div class="mn-test-top"><span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span><div><h3><?php echo esc_html($t['title']); ?></h3><p><?php echo esc_html($t['theme'] ?? ''); ?></p></div><?php echo $stchip($t); ?></div>
        <ul class="mn-secs"><?php foreach ($t['sections'] as $s) echo '<li><b>' . esc_html(eh_mns_sec_short(strtoupper($s['k']))) . '</b> ' . esc_html($sm[strtoupper($s['k'])]['label'] ?? $s['name']) . ' <i>' . (float) $s['marks'] . '</i></li>'; ?><?php if (!empty($t['typing'])): ?><li class="ty"><b>T</b> Typing · <?php echo number_format_i18n((int) ($t['typing']['words'] ?? 500)); ?> words <i>20 min</i></li><?php endif; ?></ul>
        <div class="mn-go"><?php foreach ($modes as $k => $m) if (in_array($k, $tm, true)) echo $act($t, $k, $m[0], 'mn-gb mn-gb-' . $k); ?></div>
      </article>
    <?php endforeach; if (!$full) echo '<p class="mn-empty">A new test is coming soon.</p>'; ?>
    </div>
  </div>
  <?php foreach ($sm as $k => $m): $list = eh_mns_tests_kind('sec', $k); ?>
  <div class="mn-tp" data-panel="<?php echo esc_attr($k); ?>" hidden>
    <div class="mn-tpbar"><p><b><?php echo esc_html($m['long']); ?></b> · <?php echo (int) $m['min']; ?> minutes · <?php echo (int) $m['marks']; ?> marks each</p><a href="<?php echo esc_url(eh_mns_learn_url($m['slug'])); ?>">Read the guide first<?php echo $ar; ?></a></div>
    <div class="mn-stests">
    <?php foreach ($list as $t): ?>
      <article class="mn-stest">
        <span class="mn-no"><?php echo esc_html(str_pad((string) ($t['no'] ?? ''), 2, '0', STR_PAD_LEFT)); ?></span>
        <div class="mn-stx"><h3><?php echo esc_html($t['theme'] ?? $t['title']); ?></h3><p><?php echo (int) ($t['minutes'] ?? $m['min']); ?> min · <?php echo (float) eh_mns_total_marks($t); ?> marks</p></div>
        <div class="mn-sgo"><?php echo $stchip($t); echo $act($t, 'copy', 'Start', 'mn-gb'); ?></div>
      </article>
    <?php endforeach; if (!$list) echo '<p class="mn-empty">Tests for this section are being added.</p>'; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div></section>

<?php if ($mine): ?>
<section class="mn-sec mn-alt" id="mine"><div class="mn-w">
  <div class="mn-head"><p class="mn-k2">Your progress</p><h2>My <em>tests</em></h2><p>The status of every copy updates here by itself.</p></div>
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

<section class="mn-sec"><div class="mn-w mn-2">
  <div>
    <div class="mn-head"><p class="mn-k2">Pattern</p><h2>Stage-II and <em>Stage-III</em></h2></div>
    <table class="mn-tbl"><thead><tr><th>Section</th><th>Subject</th><th>Marks</th></tr></thead><tbody>
      <tr><td>A</td><td>Essay in English (about 200 words)</td><td>30</td></tr>
      <tr><td>B</td><td>Précis writing in English</td><td>30</td></tr>
      <tr><td>C(i)</td><td>Translation, English to Hindi</td><td>25</td></tr>
      <tr><td>C(ii)</td><td>Translation, Hindi to English</td><td>25</td></tr>
      <tr><td>D</td><td>Comprehension in English</td><td>40</td></tr>
      <tr class="sum"><td colspan="2">Stage-II written · 2 hours · minimum 50</td><td>150</td></tr>
      <tr class="ty"><td>III</td><td>English typing · about 500 words · 20 minutes · minimum 25</td><td>50</td></tr>
    </tbody></table>
    <p class="mn-src">Source: the High Court's advertisement of 1 June 2026, clauses 5.1, 5.10 and 5.11. Stage-II and III are on the same day, in one shift, with a 20-minute gap.</p>
  </div>
  <div>
    <div class="mn-head"><p class="mn-k2">Three modes</p><h2>Practise the way <em>you need</em></h2></div>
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
  <div class="mn-mbtn"><button type="button" class="mn-btn mn-btn-o" data-close>Cancel</button><button type="button" class="mn-btn" id="mn-mgo" disabled>Start test<?php echo $ar; ?></button></div>
</div></div>
