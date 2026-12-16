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
}
if ($uid && $view !== 'a' && function_exists('eh_mns_pay_reconcile')) eh_mns_pay_reconcile($uid); /* paid but the browser closed before it reported back */
$cfg = ['api' => esc_url_raw(rest_url('eh/v1/mns/')), 'nonce' => wp_create_nonce('wp_rest'), 'login' => eh_login_page_url(eh_mns_url()), 'in' => (bool) $uid, 'now' => time(), 'chunk' => EH_MNS_CHUNK, 'fileMax' => EH_MNS_FILE_MAX, 'totalMax' => EH_MNS_TOTAL_MAX, 'filesMax' => EH_MNS_FILES_MAX, 'ajax' => admin_url('admin-ajax.php'), 'lognonce' => $uid ? wp_create_nonce('eh_mns_log') : ''];
if ($R && $T) {
    $tm = eh_mns_times($R);
    $cfg['a'] = ['id' => (int) $R['id'], 'status' => $R['status'], 'mode' => $R['mode'], 'started' => (int) $R['started'], 'writeEnd' => $tm['write_end'], 'uploadEnd' => $tm['upload_end'],
        'gap' => $tm['gap'], 'submitted' => (int) $R['submitted'], 'typed' => (int) $R['typing_rid'] > 0, 'typingUrl' => eh_mns_typing_url($R), 'files' => eh_mns_files_public($R),
        'secs' => array_map(function ($s) { return ['k' => strtoupper($s['k']), 'l' => eh_mns_sec_short(strtoupper($s['k'])), 'n' => eh_mns_secmeta()[strtoupper($s['k'])]['hi'] ?? ($s['hi'] ?? $s['name']), 'm' => (float) $s['marks']]; }, $T['sections'] ?? [])];
}
$modes = [
    'copy' => ['कॉपी मोड', 'सिर्फ़ लिखित · Stage-II', 'पेपर लिखें, फिर हर खण्ड की फ़ोटो या PDF डालें।', '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
    'typing' => ['टाइपिंग', 'सिर्फ़ टाइपिंग · Stage-III', '20 मिनट, लंबा English पैसेज।', '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>'],
    'exam' => ['एग्ज़ाम मोड', 'असली परीक्षा जैसा', '2 घंटे लिखना → 20 मिनट ब्रेक → 20 मिनट टाइपिंग।', '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/>'],
];
/* start-dialog instructions, short Hindi, bold where it matters (owner: "jo bhi instructions ho bold me dikhe"; 16 Dec: fewer words) */
$cfg['rules'] = [
    'copy' => ['पहले <b>निर्देश पेज</b> खुलेगा। <b>2 घंटे का टाइमर "Begin test" दबाने पर</b> शुरू होगा।', '<b>सादे कागज़</b> पर लिखें, <b>हर खण्ड नए पन्ने से</b>।', 'समय खत्म होने पर <b>15 मिनट सिर्फ़ अपलोड</b> के लिए।', 'हर खण्ड के <b>अपने बॉक्स</b> में फ़ोटो या PDF डालें, फिर <b>कॉपी जमा करें</b>।', 'पेज बंद हो जाए तो <b>मेरे टेस्ट</b> से खोलें। <b>टाइमर रुकता नहीं।</b>'],
    'typing' => ['<b>20 मिनट</b> का लंबा English पैसेज।', 'स्पीड सिर्फ़ <b>सही शब्दों</b> से गिनी जाती है।', 'अभ्यास में पास: <b>25 WPM net</b>।'],
    'exam' => ['<b>बिल्कुल असली परीक्षा जैसा</b>: पहले लिखित, फिर टाइपिंग।', 'लिखित <b>2 घंटे</b>, "Begin test" दबाने से। फिर कॉपी अपलोड करके जमा करें।', 'फिर <b>20 मिनट ब्रेक</b>, उसके बाद <b>20 मिनट English टाइपिंग</b>।', 'पेज बंद हो जाए तो <b>मेरे टेस्ट</b> से खोलें। <b>टाइमर रुकता नहीं।</b>'],
    'sec' => ['<b>एक खण्ड</b>, <b>{min} मिनट</b> का टाइमर, "Begin test" दबाने पर शुरू।', '<b>सादे कागज़</b> पर लिखें, ऊपर प्रश्न संख्या लिखें।', 'समय खत्म होने पर <b>{grace} मिनट सिर्फ़ अपलोड</b> के लिए।', 'फ़ोटो या PDF डालें, फिर <b>कॉपी जमा करें</b>।'],
];
$cfg['kick'] = ['copy' => 'कॉपी मोड · Stage-II', 'typing' => 'टाइपिंग · Stage-III', 'exam' => 'एग्ज़ाम मोड · Stage-II + III', 'sec' => 'खण्ड टेस्ट · कॉपी मोड'];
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
  <div><b><?php echo esc_html($T['title']); ?></b><small><?php echo esc_html(eh_mns_mode_hi($mode) . ' · ' . ($T['theme'] ?? '')); ?></small></div>
  <span class="mn-st st-<?php echo esc_attr($st); ?>"><?php echo esc_html(eh_mns_status_hi($R)); ?></span>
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
  <p class="mn-k2"><?php echo esc_html($T['title']); ?></p><h3 id="mn-fsh">आपका टेस्ट तैयार है</h3>
  <ul class="mn-fsl"><li><b>टाइमर शुरू हो गया।</b> पेज छोड़ने पर भी नहीं रुकेगा।</li><li><b>सादे कागज़ पर लिखें</b>, <?php echo $isSec ? 'ऊपर प्रश्न संख्या लिखें' : 'हर खण्ड नए पन्ने से'; ?>।</li><li>बाईं ओर <b><?php echo $isSec ? 'अपलोड बॉक्स' : 'हर खण्ड के अपने बॉक्स'; ?></b> में फ़ोटो/PDF डालें, फिर <b>कॉपी जमा करें</b>।</li></ul>
  <button type="button" class="mn-btn" data-fs>फुल स्क्रीन में शुरू करें<?php echo $ar; ?></button>
  <button type="button" class="mn-lnk" data-fsno>बिना फुल स्क्रीन</button>
</div></div>
<div class="mn-fsbar" id="mn-fsbar" hidden><span>आप फुल स्क्रीन में नहीं हैं।</span><button type="button" class="mn-lnk" data-fs>फुल स्क्रीन करें</button></div>
<section class="mn-run"><div class="mn-w mn-run-in">
  <aside class="mn-side" id="mn-side">
    <div class="mn-timer"><small id="mn-ph">लिखने का बचा समय</small><b id="mn-clock">--:--:--</b><span class="mn-tbar"><i id="mn-tfill"></i></span></div>
    <p class="mn-hint" id="mn-hint"><?php echo $isSec ? '<b>सादे कागज़ पर लिखें</b>, ऊपर प्रश्न संख्या।' : '<b>सादे कागज़ पर लिखें</b>, हर खण्ड <b>नए पन्ने</b> से।'; ?></p>
    <div class="mn-up mx-up">
      <div class="mx-uph"><b>कॉपी अपलोड</b><span id="mn-upn"><?php echo $ns > 1 ? '0 / ' . (int) $ns . ' खण्ड' : '0 पन्ने'; ?></span></div>
      <span class="mx-upbar"><i id="mn-upfill"></i></span>
      <div class="mx-board<?php echo $ns > 1 ? '' : ' one'; ?>" id="mn-board">
      <?php foreach ($T['sections'] as $i => $s): $k = strtoupper($s['k']); $hi = $smeta[$k]['hi'] ?? $sname($s); ?>
        <div class="mx-bt<?php echo $i ? '' : ' on'; ?>" data-bt="<?php echo esc_attr($k); ?>">
          <div class="mx-bth"><span class="mx-badge"><?php echo esc_html($sec_label($k)); ?></span><span class="mx-btn"><b><?php echo esc_html($hi); ?></b><small><?php echo (float) $s['marks']; ?> अंक</small></span><em data-cnt="<?php echo esc_attr($k); ?>">0</em></div>
          <div class="mx-bta"><button type="button" data-pick="cam" data-sec="<?php echo esc_attr($k); ?>"><?php echo $mi('<path d="M3 8h3l2-3h8l2 3h3v12H3z"/><circle cx="12" cy="13.5" r="3.5"/>'); ?>फ़ोटो लें</button><button type="button" data-pick="file" data-sec="<?php echo esc_attr($k); ?>"><?php echo $mi('<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v5h16v-5"/>'); ?>PDF / गैलरी</button></div>
          <ul class="mn-files mx-btl" data-list="<?php echo esc_attr($k); ?>"></ul>
        </div>
      <?php endforeach; ?>
      </div>
      <input type="file" id="mn-cam" accept="image/*" capture="environment" multiple hidden>
      <input type="file" id="mn-file" accept="application/pdf,image/jpeg,image/png,image/webp" multiple hidden>
      <ul class="mn-files" id="mn-files"></ul>
      <p class="mn-small" id="mn-used" hidden></p>
      <p class="mn-err" id="mn-uerr" hidden></p>
      <button type="button" class="mn-btn mn-sub" id="mn-submit" disabled>कॉपी जमा करें<?php echo $ar; ?></button>
      <?php if ($mode === 'exam'): ?><p class="mn-small">जमा करने के बाद <b>20 मिनट ब्रेक</b>, फिर टाइपिंग।</p><?php endif; ?>
      <details class="mx-help"><summary>मदद</summary><ul><li><b>फ़ोटो लें</b>: कैमरा खुलेगा, हर पन्ने के लिए दोबारा दबाएँ।</li><li><b>PDF / गैलरी</b>: पहले से ली फ़ोटो या PDF, एक साथ कई।</li><li>एक फ़ाइल <?php echo (int) (EH_MNS_FILE_MAX / 1048576); ?> MB तक, पूरी कॉपी <?php echo (int) (EH_MNS_TOTAL_MAX / 1048576); ?> MB / <?php echo (int) EH_MNS_FILES_MAX; ?> फ़ाइल। फ़ोटो अपने आप छोटी होती है।</li><li>↑ से पन्नों का क्रम बदलें, ✕ से हटाएँ।</li></ul></details>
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
    <span class="mn-ok">✓</span><h2>लिखित कॉपी जमा हो गई</h2>
    <p>अब Stage-III टाइपिंग। असली परीक्षा की तरह <b>20 मिनट का ब्रेक</b>।</p>
    <div class="mn-bclock"><small>टाइपिंग शुरू होगी</small><b id="mn-bclock">20:00</b></div>
    <a class="mn-btn" id="mn-tgo" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">टाइपिंग शुरू करें<?php echo $ar; ?></a>
    <p class="mn-small"><a href="<?php echo esc_url(eh_mns_typing_url($R)); ?>" id="mn-skip">ब्रेक छोड़कर अभी शुरू करें</a> · 20 मिनट</p>
  </div>
<?php elseif ($needTyping): ?>
  <div class="mn-card mn-break"><h2>Typing test</h2><p><b>20 minutes</b> · long English passage · speed on correct words only.</p><a class="mn-btn" href="<?php echo esc_url(eh_mns_typing_url($R)); ?>">Start typing<?php echo $ar; ?></a></div>
<?php endif; ?>

<?php if ($mode !== 'typing' && $st !== 'expired'): ?>
  <div class="mn-card mn-live" id="mn-trk-live"><p class="mn-k2">कॉपी का स्टेटस · अपने आप बदलता है</p><?php echo eh_mns_track_html($R); ?>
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
  <div class="mn-card"><h3 class="mn-ch">खण्ड-वार अंक</h3>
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
  <div class="mn-card mn-wait"><span class="mn-dot"></span><div><h2><?php echo eh_mns_checking($R) ? 'आपकी कॉपी जाँची जा रही है' : 'आपकी कॉपी जाँच की कतार में है'; ?></h2><p>रिज़ल्ट आते ही अंक, टिप्पणी और रैंक यहीं दिखेंगे। तब तक <b>नीचे मॉडल उत्तर से मिलान करें</b>।</p></div></div>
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
  <div class="mn-card mn-noprint"><h3 class="mn-ch">प्रश्न और मॉडल उत्तर</h3>
  <?php foreach ($T['sections'] as $i => $s): ?>
    <details class="mn-ma"<?php echo $i === 0 ? ' open' : ''; ?>><summary><b><?php echo esc_html($sec_label($s['k'])); ?></b><?php echo esc_html($sname($s)); ?><i><?php echo (float) $s['marks']; ?></i></summary>
      <div class="mn-qb mn-qsm"><?php echo wp_kses_post($s['q']); ?></div><div class="mn-model"><p class="mn-k2">Model answer</p><?php echo wp_kses_post($s['model']); ?></div></details>
  <?php endforeach; ?></div>
<?php endif; ?>
  <p class="mn-c"><a class="mn-btn mn-btn-o" href="<?php echo esc_url(eh_mns_url() . ($isSec ? '?tab=' . strtoupper($T['sec'] ?? '') . '#tests' : '#tests')); ?>"><?php echo $isSec ? 'More sectional tests' : 'All Mains tests'; ?></a></p>
</div></section>
<?php endif; endif; endif; ?>
</div>
<?php get_footer();
