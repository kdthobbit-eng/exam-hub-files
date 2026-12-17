<?php
/* AHC Mains (/ahc-mains/ and /ahc-mains/a/<n>/). Logic: inc/mains.php, look: assets/eh-mains.css, behaviour: assets/eh-mains.js.
 * Light ivory and white, orange accent, like the HC rank checker and Live Mock pages (owner: no black blocks). */
if (!defined('ABSPATH')) exit;
$view = get_query_var('eh_mns'); $uid = get_current_user_id();
if ($view === 'learn') { include EH_DIR . '/templates/mains-learn.php'; return; }
$ar = '<svg class="mn-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$R = null; $T = null;
if ($view === 'a') {
    if (!$uid) { wp_safe_redirect(eh_login_page_url(eh_mns_url((int) get_query_var('eh_mns_id')))); exit; }
    $R = eh_mns_row((int) get_query_var('eh_mns_id'));
    if ($R && (int) $R['uid'] !== $uid && !current_user_can('manage_options')) $R = null;
    $T = $R ? eh_mns_test($R['test']) : null;
    /* the student opened the test again: the clock stays stopped until they press Resume Test (not right after Begin test, which reloads this page) */
    if ($R && (int) $R['uid'] === $uid && $R['status'] === 'writing' && (int) $R['started'] && time() - (int) ($R['beat'] ?? 0) > 15) $R = eh_mns_pause_row($R);
}
if ($uid && $view !== 'a' && function_exists('eh_mns_pay_reconcile')) eh_mns_pay_reconcile($uid); /* paid but the browser closed before it reported back */
$cfg = ['api' => esc_url_raw(rest_url('eh/v1/mns/')), 'nonce' => wp_create_nonce('wp_rest'), 'login' => eh_login_page_url(eh_mns_url()), 'in' => (bool) $uid, 'now' => time(), 'chunk' => EH_MNS_CHUNK, 'fileMax' => EH_MNS_FILE_MAX, 'totalMax' => EH_MNS_TOTAL_MAX, 'filesMax' => EH_MNS_FILES_MAX, 'ajax' => admin_url('admin-ajax.php'), 'lognonce' => $uid ? wp_create_nonce('eh_mns_log') : ''];
if ($R && $T) {
    $tm = eh_mns_times($R);
    $cfg['a'] = ['id' => (int) $R['id'], 'status' => $R['status'], 'mode' => $R['mode'], 'started' => (int) $R['started'], 'writeEnd' => $tm['write_end'], 'uploadEnd' => $tm['upload_end'], 'paused' => $tm['paused'], 'dur' => 60 * (int) ($T['minutes'] ?? 120),
        'gap' => $tm['gap'], 'submitted' => (int) $R['submitted'], 'typed' => (int) $R['typing_rid'] > 0, 'typingUrl' => eh_mns_typing_url($R), 'files' => eh_mns_files_public($R),
        'secs' => array_map(function ($s) { return ['k' => strtoupper($s['k']), 'l' => eh_mns_sec_short(strtoupper($s['k'])), 'n' => eh_mns_secmeta()[strtoupper($s['k'])]['hi'] ?? ($s['hi'] ?? $s['name']), 'm' => (float) $s['marks']]; }, $T['sections'] ?? [])];
}
$modes = [
    'copy' => ['Copy Mode', 'Written only · Stage-II', 'Write the paper, upload each section.', '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
    'typing' => ['Typing', 'Typing only · Stage-III', '20 minutes, long English passage.', '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>'],
    'exam' => ['Exam Mode', 'Full exam simulation', '2 hrs written, 20-min break, 20 min typing.', '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/>'],
];
/* start-dialog instructions: short, English with a light Hindi touch, bold where it matters (owner: "jo bhi instructions ho bold me dikhe"; 16 Dec: fewer words) */
$cfg['rules'] = [
    /* team 17 Dec: full rules in easy words inside the test (inc/mains.php eh_mns_write_rules / eh_mns_typing_rules) */
    'copy' => array_merge(['<b>2 घंटे</b> लिखने के, फिर <b>15 मिनट</b> सिर्फ़ upload के।'], eh_mns_write_rules()),
    'typing' => eh_mns_typing_rules(),
    'exam' => ['<b>Exactly like the exam</b>: written first, then typing.', 'Written: <b>2 hours</b> from Begin test, then upload and submit.', 'Then a <b>20-minute break</b> and <b>20 minutes of typing</b>.', 'Left the page? The written <b>timer pauses</b> until you press <b>Resume Test</b>.', 'Typing और copy के पूरे नियम Test Library के नीचे <b>"नियम"</b> में हैं।'],
    'sec' => ['<b>One section</b>, <b>{min}-minute timer</b>, starts on Begin test.', 'Write on <b>plain paper</b>, question number at the top.', 'Then <b>{grace} minutes only for upload</b>.', 'Upload photos or a PDF, then press <b>Submit Copy</b>.'],
];
$cfg['kick'] = ['copy' => 'Copy Mode · Stage-II', 'typing' => 'Typing · Stage-III', 'exam' => 'Exam Mode · Stage-II + III', 'sec' => 'Sectional Test · Copy Mode'];
/* owner 17 Dec: once a test is running, only the test shows (no site header, menu, footer, live badge) and the paper gets an exam-paper serif */
if ($R && $T && $R['status'] === 'writing' && (int) $R['started']) {
    add_filter('body_class', function ($c) { $c[] = 'mn-focus'; return $c; });
    add_action('wp_enqueue_scripts', function () { wp_enqueue_style('eh-mns-paper', 'https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&family=Noto+Serif+Devanagari:wght@400;600;700&display=swap', [], null); }, 30);
}
wp_add_inline_script('eh-mns', 'window.EHM=' . wp_json_encode($cfg, JSON_UNESCAPED_UNICODE) . ';', 'before');

$mi = function ($p) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>'; };
get_header(); ?>
<div class="mn">
<?php /* settings also kept here: site speed-up tools can delay the inline script above, and the page then called a wrong address (404) */ ?>
<div id="mn-cfg" hidden data-c="<?php echo esc_attr(wp_json_encode($cfg, JSON_UNESCAPED_UNICODE)); ?>"></div>
<?php if ($view !== 'a'): include EH_DIR . '/templates/mains-home.php'; /* ================= HOME ================= */ ?>

<?php else: /* ================= ATTEMPT ================= */
if (!$R || !$T): ?>
<section class="mn-sec"><div class="mn-w"><div class="mn-card mn-c"><h2>Test not found</h2><p><a class="mn-btn" href="<?php echo esc_url(eh_mns_url()); ?>">Go to AHC Mains<?php echo $ar; ?></a></p></div></div></section>
<?php else:
$st = $R['status']; $mode = $R['mode']; $mx = eh_mns_total_marks($T); $isSec = eh_mns_kind($T) === 'sec'; $ns = count($T['sections']);
$smeta = eh_mns_secmeta(); $mins = (int) ($T['minutes'] ?? 120); $grace = (int) ($T['upload_grace'] ?? 15);
$sec_label = function ($k) { return $k === 'C1' ? 'C(i)' : ($k === 'C2' ? 'C(ii)' : $k); };
$sname = function ($s) use ($smeta) { return $smeta[strtoupper($s['k'])]['long'] ?? preg_replace('/^Section [A-D]( \((i|ii)\))? · /', '', $s['name']); };
$tlen = $mins >= 60 ? (floor($mins / 60) . ' Hour' . ($mins >= 120 ? 's' : '') . ($mins % 60 ? ' ' . ($mins % 60) . ' Minutes' : '')) : $mins . ' Minutes'; ?>
<section class="mn-bar"><div class="mn-w mn-bar-in">
  <a class="mn-back" href="<?php echo esc_url(eh_mns_url()); ?>" aria-label="AHC Mains">←</a>
  <div><b><?php echo esc_html($T['title']); ?></b><small><?php echo esc_html(ucfirst(eh_mns_mode_en($mode)) . ' · ' . ($T['theme'] ?? '')); ?></small></div>
  <span class="mn-st st-<?php echo esc_attr($st); ?>"><?php echo esc_html(eh_mns_status_en($R)); ?></span>
</div></section>

<?php if ($st === 'writing' && !(int) $R['started']): /* ===== instructions page: the timer starts only on Begin test ===== */
$rules = eh_mns_sec_rules(); $gen = eh_mns_gen_rules($isSec); ?>
<section class="mn-sec mn-ins"><div class="mn-w mn-ins-in" id="mn-begin">
  <div class="mn-card mn-insc">
    <p class="mn-k2">Instructions to candidates</p>
    <h2>Read the instructions, then <em>begin</em></h2>
    <div class="mn-insmeta">
      <span><small>Time</small><b><?php echo esc_html($tlen); ?></b></span>
      <span><small>Maximum marks</small><b><?php echo (float) $mx; ?></b></span>
      <span><small><?php echo $isSec ? 'Section' : 'Sections'; ?></small><b><?php echo $isSec ? esc_html($sec_label(strtoupper($T['sections'][0]['k']))) : (int) $ns; ?></b></span>
      <span><small>Upload time after writing</small><b><?php echo (int) $grace; ?> min</b></span>
    </div>
    <?php if (!$isSec): ?>
    <table class="mn-instab"><thead><tr><th>Section</th><th>Question</th><th>Marks</th><th>Suggested time</th></tr></thead><tbody>
    <?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); ?><tr><td><b><?php echo esc_html($sec_label($k)); ?></b></td><td><?php echo esc_html($sname($s)); ?></td><td><?php echo (float) $s['marks']; ?></td><td><?php echo (int) ($smeta[$k]['min'] ?? 20); ?> min</td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <h3 class="mn-insh">General instructions</h3>
    <ol class="mn-insl"><?php foreach ($gen as $g) echo '<li>' . wp_kses($g, ['b' => []]) . '</li>'; ?></ol>
    <h3 class="mn-insh"><?php echo $isSec ? 'Rules for this section' : 'Rules for each section'; ?></h3>
    <div class="mn-rules">
    <?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); $ru = $rules[$k] ?? null; if (!$ru) continue; ?>
      <details class="mn-rule"<?php echo $i === 0 ? ' open' : ''; ?>><summary><b><?php echo esc_html($sec_label($k)); ?></b><span><?php echo esc_html($sname($s)); ?></span><i><?php echo (float) $s['marks']; ?> marks</i></summary>
        <?php echo eh_mns_rule_html($ru); ?>
      </details>
    <?php endforeach; ?>
    </div>
    <label class="mn-agree"><input type="checkbox" id="mn-bagree"> <span>I have read the instructions. <b>My timer starts when I press Begin test.</b></span></label>
    <div class="mn-bgo"><button type="button" class="mn-btn" id="mn-bgo" disabled>Begin test<?php echo $ar; ?></button><a class="mn-lnk" href="<?php echo esc_url(eh_mns_url() . '#tests'); ?>">Not now</a></div>
    <p class="mn-err" id="mn-berr" hidden></p>
  </div>
</div></section>
<?php elseif ($st === 'writing'): ?>
<div class="mn-fs" id="mn-fs" hidden><div class="mn-fsbox" role="dialog" aria-modal="true" aria-labelledby="mn-fsh">
  <?php if (!empty($cfg['a']['paused'])): $pl = max(0, (int) $cfg['a']['uploadEnd'] - time()); $pw = max(0, (int) $cfg['a']['writeEnd'] - time()); ?>
  <p class="mn-k2"><?php echo esc_html($T['title']); ?></p><h3 id="mn-fsh"><span class="mx-pz"></span>Test paused</h3>
  <p class="mx-pzt"><?php echo $pw > 0 ? 'Writing time left' : 'Upload time left'; ?><b><?php echo esc_html(sprintf('%d:%02d:%02d', intdiv($pw ?: $pl, 3600), intdiv(($pw ?: $pl) % 3600, 60), ($pw ?: $pl) % 60)); ?></b></p>
  <ul class="mn-fsl"><li>The timer is <b>stopped</b>. It runs again only when you press <b>Resume Test</b>. <span class="mx-thi">Resume दबाने पर ही टाइमर चलेगा</span></li><li>Keep your paper and pen ready before you resume.</li></ul>
  <button type="button" class="mn-btn" data-resume>Resume Test<?php echo $ar; ?></button>
  <p class="mn-err" id="mn-rerr" hidden></p>
  <?php else: ?>
  <p class="mn-k2"><?php echo esc_html($T['title']); ?></p><h3 id="mn-fsh">Your test is ready</h3>
  <ul class="mn-fsl"><li><b>The timer has started.</b> If you leave the page it pauses until you press Resume Test.</li><li><b>Plain paper</b>, <?php echo $isSec ? 'question number at the top' : 'each section on a new page'; ?>. <span class="mx-thi"><?php echo $isSec ? 'ऊपर प्रश्न संख्या' : 'हर खण्ड नए पन्ने से'; ?></span></li><li>Upload in <b><?php echo $isSec ? 'the upload box' : "each section's own box"; ?></b>, then <b>Submit Copy</b>.</li></ul>
  <button type="button" class="mn-btn" data-fs>Enter Full Screen<?php echo $ar; ?></button>
  <button type="button" class="mn-lnk" data-fsno>Continue without full screen</button>
  <?php endif; ?>
</div></div>
<div class="mn-fsbar" id="mn-fsbar" hidden><span>You are not in full screen.</span><button type="button" class="mn-lnk" data-fs>Return to full screen</button></div>
<section class="mn-run"><div class="mn-w mn-run-in">
  <aside class="mn-side" id="mn-side">
    <div class="mn-timer"><small id="mn-ph">Writing time left</small><b id="mn-clock">--:--:--</b><span class="mn-tbar"><i id="mn-tfill"></i></span></div>
    <p class="mn-hint" id="mn-hint"><?php echo $isSec ? '<b>Plain paper</b>, question number at the top.' : '<b>Plain paper</b>, each section on a <b>new page</b>. <span class="mx-thi">हर खण्ड नए पन्ने से</span>'; ?></p>
    <div class="mn-up mx-up">
      <div class="mx-uph"><div><b>Upload Your Copy</b><small><?php echo $ns > 1 ? 'Each section in its own box · हर खण्ड अपने बॉक्स में' : 'Camera or PDF · फ़ोटो या PDF'; ?></small></div><span id="mn-upn"><?php echo $ns > 1 ? '0/' . (int) $ns : '0'; ?></span></div>
      <span class="mx-upbar"><i id="mn-upfill"></i></span>
      <div class="mx-board<?php echo $ns > 1 ? '' : ' one'; ?>" id="mn-board">
      <?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); $hiN = $smeta[$k]['hi'] ?? ''; $lb = $smeta[$k]['label'] ?? $sname($s); ?>
        <div class="mx-bt<?php echo $i ? '' : ' on'; ?>" data-bt="<?php echo esc_attr($k); ?>">
          <div class="mx-bth"><span class="mx-badge"><?php echo esc_html($sec_label($k)); ?></span><span class="mx-btn"><b><?php echo esc_html($lb); ?></b><small><?php echo esc_html(($hiN ? $hiN . ' · ' : '') . (float) $s['marks'] . ' marks'); ?></small></span><em data-cnt="<?php echo esc_attr($k); ?>">Empty</em></div>
          <div class="mx-bta"><button type="button" data-pick="cam" data-sec="<?php echo esc_attr($k); ?>"><?php echo $mi('<path d="M3 8h3l2-3h8l2 3h3v12H3z"/><circle cx="12" cy="13.5" r="3.5"/>'); ?>Camera</button><button type="button" data-pick="file" data-sec="<?php echo esc_attr($k); ?>"><?php echo $mi('<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v5h16v-5"/>'); ?>PDF / Gallery</button></div>
          <ul class="mn-files mx-btl" data-list="<?php echo esc_attr($k); ?>"></ul>
        </div>
      <?php endforeach; ?>
      </div>
      <input type="file" id="mn-cam" accept="image/*" capture="environment" multiple hidden>
      <input type="file" id="mn-file" accept="application/pdf,image/jpeg,image/png,image/webp" multiple hidden>
      <ul class="mn-files" id="mn-files"></ul>
      <p class="mn-small" id="mn-used" hidden></p>
      <p class="mn-err" id="mn-uerr" hidden></p>
      <button type="button" class="mn-btn mn-sub" id="mn-submit" disabled>Submit Copy<?php echo $ar; ?></button>
      <?php if ($mode === 'exam'): ?><p class="mn-small">After submitting: <b>20-minute break</b>, then typing.</p><?php endif; ?>
      <details class="mx-help"><summary>Help · मदद</summary><ul><li><b>Camera</b> opens the phone camera; press again for each page.</li><li><b>PDF / Gallery</b> picks saved photos or a PDF, several at once.</li><li>Up to <?php echo (int) (EH_MNS_FILE_MAX / 1048576); ?> MB a file, <?php echo (int) (EH_MNS_TOTAL_MAX / 1048576); ?> MB and <?php echo (int) EH_MNS_FILES_MAX; ?> files a copy. Photos shrink automatically.</li><li><b>↑</b> moves a page up, <b>✕</b> removes it.</li></ul></details>
    </div>
  </aside>
  <div class="mn-paper<?php echo $ns > 1 ? '' : ' one'; ?>">
    <div class="mn-ptop"><div><b>HIGH COURT OF JUDICATURE AT ALLAHABAD</b><small>RO / ARO / CA Recruitment 2026 · Stage-II (Practice)<?php echo $isSec ? ' · Sectional' : ''; ?></small></div><span>Time <?php echo esc_html($tlen); ?> · Max. Marks <?php echo (float) $mx; ?></span></div>
    <div class="mn-inst"><b>Instructions:</b> <?php echo $isSec ? '<b>Answer the question below.</b> Write the section and question number at the top of your answer.' : '<b>All questions are compulsory.</b> Start each section on a new page and write its number in the margin.'; ?> <b>Write the word count</b> at the end of the essay and the précis.</div>
    <?php if ($ns > 1): ?><nav class="mn-jump" id="mn-jump"><?php foreach ($T['sections'] as $s) echo '<a href="#sec-' . esc_attr($s['k']) . '" data-tab="' . esc_attr(strtoupper($s['k'])) . '">' . esc_html($sec_label($s['k'])) . '<i>' . (float) $s['marks'] . '</i></a>'; ?><a href="#mn-all" data-tab="all" class="all">Full paper</a></nav><?php endif; ?>
    <?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); ?>
    <section class="mn-q<?php echo $ns > 1 ? '' : ' on'; ?>" id="sec-<?php echo esc_attr($s['k']); ?>" data-sec="<?php echo esc_attr($k); ?>"><h2><?php echo esc_html($s['name']); ?><span><?php echo (float) $s['marks']; ?></span></h2><div class="mn-qb"><?php echo wp_kses_post($s['q']); ?></div>
      <?php if ($ns > 1): ?><div class="mn-qnav"><?php if ($i) echo '<button type="button" class="mn-btn mn-btn-o" data-go="' . esc_attr(strtoupper($T['sections'][$i - 1]['k'])) . '">← Section ' . esc_html($sec_label(strtoupper($T['sections'][$i - 1]['k']))) . '</button>'; ?><span>Section <?php echo $i + 1; ?> of <?php echo $ns; ?></span><?php if ($i < $ns - 1) echo '<button type="button" class="mn-btn" data-go="' . esc_attr(strtoupper($T['sections'][$i + 1]['k'])) . '">Section ' . esc_html($sec_label(strtoupper($T['sections'][$i + 1]['k']))) . ' →</button>'; ?></div><?php endif; ?></section>
    <?php endforeach; ?>
    <p class="mn-endp">*** End of question paper ***</p>
  </div>
</div></section>

<?php else: /* submitted / released / expired / typing / done */
$files = eh_mns_files_public($R); $mk = $st === 'released' ? eh_mns_json($R['marks']) : [];
$trow = null; if ((int) $R['typing_rid']) { global $wpdb; $trow = $wpdb->get_row($wpdb->prepare('SELECT id, rkey, net, gross, acc, words, minutes FROM ' . eh_table() . ' WHERE id = %d', (int) $R['typing_rid']), ARRAY_A); }
$needTyping = in_array($mode, ['exam', 'typing'], true) && !(int) $R['typing_rid'] && $st !== 'expired';
$pass = (float) $mx * 50 / 150; /* Stage-II minimum 50 of 150, scaled for a sectional test */ ?>
<section class="mn-sec mn-res"><div class="mn-w mn-res-in">

<?php if ($needTyping && $mode === 'exam'): ?>
  <div class="mn-card mn-break" id="mn-break">
    <span class="mn-ok">✓</span><h2>Written copy submitted</h2>
    <p>Next: Stage-III typing, after a <b>20-minute break</b> as in the exam.</p>
    <div class="mn-bclock"><small>Typing starts in</small><b id="mn-bclock">20:00</b></div>
    <a class="mn-btn" id="mn-tgo" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">Start Typing Test<?php echo $ar; ?></a>
    <p class="mn-small"><a href="<?php echo esc_url(eh_mns_typing_url($R)); ?>" id="mn-skip">Skip the break</a> · 20 minutes</p>
  </div>
<?php elseif ($needTyping): ?>
  <div class="mn-card mn-break"><h2>Typing test</h2><p><b>20 minutes</b> · long English passage · speed on correct words only.</p><a class="mn-btn" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">Start typing<?php echo $ar; ?></a></div>
<?php endif; ?>

<?php if ($mode !== 'typing' && $st !== 'expired'): ?>
  <div class="mn-card mn-live" id="mn-trk-live"><p class="mn-k2">Copy status · live</p><?php echo eh_mns_track_html($R); ?>
    <p class="mn-small"><?php if ($R['submitted']) echo 'Submitted on <b>' . esc_html(wp_date('d M Y, h:i A', (int) $R['submitted'])) . '</b>'; ?><?php if ($st === 'released' && $R['released']) echo ' · result out on <b>' . esc_html(wp_date('d M Y, h:i A', (int) $R['released'])) . '</b>'; ?></p></div>
<?php endif; ?>

<?php if ($mode !== 'typing'): ?>
  <?php if ($st === 'released'): $rk = eh_mns_rank($R); $ok = (float) $R['total'] >= $pass; ?>
  <div class="mn-card mn-score">
    <div class="mn-ring" style="--p:<?php echo round(100 * (float) $R['total'] / max(1, $mx)); ?>"><span><b><?php echo esc_html((float) $R['total']); ?></b><small>/ <?php echo (float) $mx; ?></small></span></div>
    <div class="mn-kpis">
      <span><small>Rank in batch</small><b>#<?php echo (int) $rk['rank']; ?></b><em>of <?php echo (int) $rk['of']; ?></em></span>
      <span><small>Topper</small><b><?php echo esc_html($rk['top']); ?></b><em>average <?php echo esc_html($rk['avg']); ?></em></span>
      <span class="<?php echo $ok ? 'ok' : 'no'; ?>"><small><?php echo $isSec ? 'Benchmark ' . round($pass, 1) : 'Minimum 50'; ?></small><b><?php echo $ok ? 'Pass' : 'Below'; ?></b><em><?php echo $isSec ? 'one-third of marks' : 'Stage-II'; ?></em></span>
    </div>
  </div>
  <div class="mn-card"><h3 class="mn-ch">Section-wise marks</h3>
    <div class="mn-marks"><?php foreach ($T['sections'] as $s): $v = $mk[$s['k']] ?? []; $m = $v['m'] ?? null; ?>
      <div class="mn-mrow"><div class="mn-mtop"><b><?php echo esc_html($sec_label($s['k'])); ?></b><span><?php echo esc_html($sname($s)); ?></span><strong><?php echo $m === null ? '-' : esc_html($m); ?><small>/ <?php echo (float) $s['marks']; ?></small></strong></div>
        <span class="mn-mbar"><i style="width:<?php echo $m === null ? 0 : round(100 * $m / max(1, $s['marks'])); ?>%"></i></span>
        <?php if (!empty($v['c'])) echo '<p class="mn-cmt">' . nl2br(esc_html($v['c'])) . '</p>'; ?></div>
    <?php endforeach; ?></div>
    <?php if (!empty($mk['F'])) echo '<div class="mn-fb"><b>Overall feedback</b><p>' . nl2br(esc_html($mk['F'])) . '</p></div>'; ?>
    <?php if (!empty($mk['G'])) echo '<div class="mn-fb mn-guide"><b>How to improve</b><p>' . nl2br(esc_html($mk['G'])) . '</p></div>'; ?>
    <p class="mn-c mn-noprint"><button type="button" class="mn-btn mn-btn-o" onclick="window.print()">Print or save report card</button></p>
  </div>
  <?php $ann = eh_mns_ann_sorted($R); if ($ann): ?>
  <div class="mn-card mn-checked"><h3 class="mn-ch">Your checked copy <small><?php echo count($ann); ?> <?php echo count($ann) === 1 ? 'page' : 'pages'; ?></small></h3>
    <p class="mn-small">Red marks show mistakes, yellow shows what matters most. Tap a page to see it full size.</p>
    <div class="mn-thumbs mn-cpages"><?php foreach ($ann as $k => $a) { $u = eh_mns_ann_url($R, (string) $k); $pp = explode('-', (string) $k);
      echo '<a href="' . esc_url($u) . '" target="_blank" rel="noopener"><img loading="lazy" src="' . esc_url($u) . '" alt=""><small>Page ' . ((int) $pp[0] + 1) . (isset($pp[1]) ? '.' . (int) $pp[1] : '') . '</small></a>'; } ?></div>
  </div>
  <?php endif; ?>
  <?php elseif ($st === 'submitted'): ?>
  <div class="mn-card mn-wait"><span class="mn-dot"></span><div><h2><?php echo eh_mns_checking($R) ? 'Your copy is being checked' : 'Your copy is in the checking queue'; ?></h2><p>Marks, remarks and rank will appear here. Meanwhile, <b>compare with the model answers below</b>.</p></div></div>
  <?php elseif ($st === 'expired'): ?>
  <div class="mn-card mn-wait"><div><h2>Time over</h2><p>No copy was uploaded in time. You can start this test again.</p><a class="mn-btn" href="<?php echo esc_url(eh_mns_url() . '#tests'); ?>">Go to tests<?php echo $ar; ?></a></div></div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($trow): $tp = (int) $R['typing_net'] >= 25; ?>
  <div class="mn-card mn-type"><h3 class="mn-ch">Stage-III typing</h3>
    <div class="mn-kpis">
      <span><small>Net speed</small><b><?php echo (int) $R['typing_net']; ?></b><em>WPM</em></span>
      <span><small>Accuracy</small><b><?php echo esc_html((float) $R['typing_acc']); ?>%</b><em><?php echo (int) $trow['words']; ?> words</em></span>
      <span class="<?php echo $tp ? 'ok' : 'no'; ?>"><small>Practice pass 25 WPM</small><b><?php echo $tp ? 'Pass' : 'Below'; ?></b><em>20 minutes</em></span>
    </div>
    <a class="mn-link" href="<?php echo esc_url(eh_result_url((int) $trow['id'], $trow['rkey'])); ?>">Full typing result with mistakes<?php echo $ar; ?></a>
  </div>
<?php endif; ?>

<?php if ($files): ?>
  <div class="mn-card mn-noprint"><h3 class="mn-ch"><?php echo $st === 'released' && eh_mns_ann($R) ? 'Your copy as you uploaded it' : 'Your copy'; ?></h3><?php
    $grp = []; foreach ($files as $f) $grp[$f['sec']][] = $f;
    $order = array_merge(array_map(function ($s) { return strtoupper($s['k']); }, $T['sections']), ['']);
    foreach ($order as $k) { if (empty($grp[$k])) continue;
      if (count($grp) > 1 || ($k !== '' && $ns > 1)) echo '<p class="mn-tgh">' . esc_html($k === '' ? 'No section' : 'Section ' . $sec_label($k)) . ' · ' . count($grp[$k]) . (count($grp[$k]) === 1 ? ' page' : ' pages') . '</p>';
      echo '<div class="mn-thumbs">'; foreach ($grp[$k] as $f) echo '<a href="' . esc_url($f['url']) . '" target="_blank" rel="noopener">' . ($f['img'] ? '<img loading="lazy" src="' . esc_url($f['url']) . '" alt="">' : '<span class="pdf">PDF</span>') . '<small>' . esc_html($f['name']) . '</small></a>'; echo '</div>'; } ?></div>
<?php endif; ?>

<?php if ($mode !== 'typing' && in_array($st, ['submitted', 'released'], true)): ?>
  <div class="mn-card mn-noprint"><h3 class="mn-ch">Questions &amp; model answers</h3>
  <?php foreach ($T['sections'] as $i => $s): ?>
    <details class="mn-ma"<?php echo $i === 0 ? ' open' : ''; ?>><summary><b><?php echo esc_html($sec_label($s['k'])); ?></b><?php echo esc_html($sname($s)); ?><i><?php echo (float) $s['marks']; ?></i></summary>
      <div class="mn-qb mn-qsm"><?php echo wp_kses_post($s['q']); ?></div><div class="mn-model"><p class="mn-k2">Model answer</p><?php echo wp_kses_post($s['model']); ?></div></details>
  <?php endforeach; ?></div>
<?php endif; ?>
  <p class="mn-c"><a class="mn-btn mn-btn-o" href="<?php $isTyp = eh_mns_kind($T) === 'typ'; echo esc_url(eh_mns_url() . ($isSec ? '?tab=' . strtoupper($T['sec'] ?? '') . '#tests' : ($isTyp ? '?tab=typ#tests' : '#tests'))); ?>"><?php echo $isSec ? 'More sectional tests' : ($isTyp ? 'More typing tests' : 'All Mains tests'); ?></a></p>
</div></section>
<?php endif; endif; endif; ?>
</div>
<?php get_footer();
