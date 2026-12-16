<?php
/* Admin Panel tabs: home (overview), typing, mocks, rank, ahc (student-wise copies). Data: inc/xl-admin-views.php. */
if (!defined('ABSPATH')) exit;
$n = function ($v) { return number_format_i18n((int) $v); };
$ex = function ($slug) { $e = function_exists('eh_exam') ? eh_exam($slug) : null; return $e['name'] ?? $slug; };
$ago = function ($ts) { if (!$ts) return '-'; $d = time() - (int) $ts; return $d < 3600 ? max(1, (int) round($d / 60)) . ' मिनट पहले' : ($d < 86400 ? (int) round($d / 3600) . ' घंटे पहले' : wp_date('d M, h:i A', (int) $ts)); };
$sqlt = function ($s) { $t = strtotime((string) $s . ' ' . wp_timezone_string()); return $t ?: 0; };

if ($tab === 'home'):
    $ty = $ty ?? eh_xlv_typing(); $mk = eh_xlv_mocks(); $rk = eh_xlv_rank(); $ms = eh_xlv_mns_students();
    $mkLive = array_sum(array_column($mk, 'live')); $mkDone = array_sum(array_column($mk, 'done')); ?>
  <div class="xlv-grid">
    <a class="xlv-sec" href="<?php echo esc_url(eh_xla_url('typing')); ?>"><h3>टाइपिंग</h3>
      <p><b><?php echo $n($ty['k']['today'] ?? 0); ?></b> आज · <b><?php echo $n($ty['k']['week'] ?? 0); ?></b> 7 दिन में · कुल <?php echo $n($ty['k']['n'] ?? 0); ?></p>
      <small>औसत नेट स्पीड (7 दिन): <?php echo (int) round((float) ($ty['k']['net'] ?? 0)); ?> WPM · पास <?php echo (int) round(100 * (float) ($ty['k']['pass'] ?? 0)); ?>%</small><i>पूरा देखें →</i></a>
    <a class="xlv-sec" href="<?php echo esc_url(eh_xla_url('mocks')); ?>"><h3>मॉक टेस्ट</h3>
      <p><b><?php echo $n($mkLive); ?></b> अभी दे रहे · <b><?php echo $n($mkDone); ?></b> सबमिट हुए</p>
      <small><?php echo count(array_filter($mk, function ($m) { return $m['state'] === 'चालू' && !$m['hidden']; })); ?> टेस्ट चालू</small><i>पूरा देखें →</i></a>
    <a class="xlv-sec" href="<?php echo esc_url(eh_xla_url('rank')); ?>"><h3>HC RO/ARO रैंक चेकर</h3>
      <p><b><?php echo $n($rk['total'] ?? 0); ?></b> शीट · <b><?php echo $n($rk['day'] ?? 0); ?></b> पिछले 24 घंटे</p>
      <small>अंक निकले: <?php echo $n($rk['scored'] ?? 0); ?> · आंसर की में <?php echo $n($rk['keyed_q'] ?? 0); ?> प्रश्न</small><i>पूरा देखें →</i></a>
    <a class="xlv-sec" href="<?php echo esc_url(eh_xla_url('ahc')); ?>"><h3>AHC Mains</h3>
      <p><b><?php echo (int) ($c['pend'] ?? 0); ?></b> कॉपी जाँच बाकी · <b><?php echo count($ms); ?></b> विद्यार्थी</p>
      <small>जारी <?php echo (int) ($c['rel'] ?? 0); ?> · अभी लिख रहे <?php echo (int) ($c['running'] ?? 0); ?> · सेक्शन <?php echo eh_mns_public() ? 'सबको दिखता है' : 'सिर्फ़ एडमिन को'; ?></small><i>पूरा देखें →</i></a>
  </div>
  <p class="xla-muted">विज़िटर: आज <?php echo $n($vis['today']); ?> · 7 दिन में <?php echo $n($vis['week']); ?> (एक व्यक्ति दिन में एक बार गिना जाता है)।
    WP admin: <a href="<?php echo esc_url(admin_url('admin.php?page=eh-stats')); ?>">Visitors &amp; Tests</a> · <a href="<?php echo esc_url(admin_url('admin.php?page=eh-hcr')); ?>">HC RO Rank</a> · <a href="<?php echo esc_url(admin_url('admin.php?page=eh-mns')); ?>">AHC Mains</a></p>

<?php elseif ($tab === 'typing'):
    $ty = $ty ?? eh_xlv_typing(); $k = $ty['k'] ?? []; $mx = max(1, max(array_map('intval', array_column($ty['days'] ?? [], 'n')) ?: [1])); ?>
  <div class="xlv-kp">
    <div><b><?php echo $n($k['today'] ?? 0); ?></b><span>आज टेस्ट</span></div>
    <div><b><?php echo $n($k['week'] ?? 0); ?></b><span>7 दिन में टेस्ट</span></div>
    <div><b><?php echo $n($k['users'] ?? 0); ?></b><span>7 दिन में विद्यार्थी (लॉगिन)</span></div>
    <div><b><?php echo (int) round((float) ($k['net'] ?? 0)); ?> WPM</b><span>औसत नेट (7 दिन)</span></div>
    <div><b><?php echo (int) round(100 * (float) ($k['pass'] ?? 0)); ?>%</b><span>पास (7 दिन)</span></div>
    <div><b><?php echo $n($k['n'] ?? 0); ?></b><span>कुल टेस्ट</span></div>
  </div>
  <h3 class="xlv-h">पिछले 14 दिन</h3>
  <div class="xlv-bars"><?php foreach ($ty['days'] ?? [] as $d): ?><div title="<?php echo esc_attr($d['d'] . ': ' . $d['n']); ?>"><i style="height:<?php echo max(3, (int) round(100 * $d['n'] / $mx)); ?>%"></i><b><?php echo $n($d['n']); ?></b><small><?php echo esc_html(wp_date('d M', strtotime($d['d'] . ' 12:00'))); ?></small></div><?php endforeach; ?></div>
  <div class="xlv-2">
    <div><h3 class="xlv-h">एग्ज़ाम-वाइज़ (7 दिन)</h3>
      <table class="xlv-t"><thead><tr><th>एग्ज़ाम</th><th>टेस्ट</th><th>औसत नेट</th><th>पास</th></tr></thead><tbody>
      <?php foreach ($ty['exams'] ?? [] as $e): ?><tr><td><?php echo esc_html($ex($e['exam'])); ?></td><td><?php echo $n($e['n']); ?></td><td><?php echo (int) round((float) $e['net']); ?></td><td><?php echo (int) round(100 * (float) $e['pass']); ?>%</td></tr><?php endforeach; ?>
      <?php if (empty($ty['exams'])) echo '<tr><td colspan="4" class="xla-muted">7 दिन में कोई टेस्ट नहीं।</td></tr>'; ?>
      </tbody></table></div>
    <div><h3 class="xlv-h">आज के टॉप (नेट स्पीड)</h3>
      <table class="xlv-t"><thead><tr><th>#</th><th>नाम</th><th>एग्ज़ाम</th><th>नेट</th></tr></thead><tbody>
      <?php foreach ($ty['top'] ?? [] as $i => $r): ?><tr><td><?php echo $i + 1; ?></td><td><?php echo esc_html($r['name'] ?: '#' . $r['user_id']); ?></td><td><?php echo esc_html($ex($r['exam'])); ?></td><td><b><?php echo (int) $r['net']; ?></b></td></tr><?php endforeach; ?>
      <?php if (empty($ty['top'])) echo '<tr><td colspan="4" class="xla-muted">आज अभी कोई नहीं।</td></tr>'; ?>
      </tbody></table></div>
  </div>
  <h3 class="xlv-h">ताज़ा 40 टेस्ट</h3>
  <div class="xlv-scroll"><table class="xlv-t"><thead><tr><th>समय</th><th>नाम</th><th>एग्ज़ाम</th><th>नेट / ग्रॉस</th><th>एक्यूरेसी</th><th>नतीजा</th></tr></thead><tbody>
  <?php foreach ($ty['recent'] ?? [] as $r): ?><tr><td><?php echo esc_html($ago($sqlt($r['created']))); ?></td><td><?php echo esc_html($r['name'] ?: ($r['user_id'] ? '#' . $r['user_id'] : 'गेस्ट')); ?></td><td><?php echo esc_html($ex($r['exam'])); ?></td><td><?php echo (int) $r['net'] . ' / ' . (int) $r['gross']; ?></td><td><?php echo esc_html(round((float) $r['acc'], 1)); ?>%</td><td><span class="xla-tag <?php echo $r['pass'] ? 'ok' : ''; ?>"><?php echo $r['pass'] ? 'पास' : 'फ़ेल'; ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div>

<?php elseif ($tab === 'mocks'):
    $mk = eh_xlv_mocks(); $rid = sanitize_text_field($_GET['r'] ?? '');
    if ($rid !== ''):
        $one = null; foreach ($mk as $m) if ($m['id'] === $rid) $one = $m;
        if (!$one): echo '<p class="xla-empty">यह टेस्ट नहीं मिला।</p>'; else: $top = eh_xlv_mock_top($rid); ?>
  <p class="xlc-nav"><a href="<?php echo esc_url(eh_xla_url('mocks')); ?>">← सभी मॉक टेस्ट</a></p>
  <div class="xlc-head"><div><h2><?php echo esc_html($one['name']); ?></h2><p><?php echo esc_html($one['state'] . ' · ' . wp_date('d M, h:i A', $one['start']) . ' से ' . wp_date('d M, h:i A', $one['end'])); ?></p></div>
    <div class="xlc-st"><b><?php echo $n($one['done']); ?> सबमिट</b><small>शुरू किया <?php echo $n($one['started']); ?> · अभी दे रहे <?php echo $n($one['live']); ?> · औसत <?php echo esc_html($one['avg']); ?> · टॉप <?php echo (int) $one['top']; ?></small></div></div>
  <h3 class="xlv-h">रैंक लिस्ट (पहला प्रयास, टॉप 15)</h3>
  <table class="xlv-t"><thead><tr><th>रैंक</th><th>नाम</th><th>अंक</th><th>सही / गलत</th><th>समय</th></tr></thead><tbody>
  <?php foreach ($top as $i => $r): ?><tr><td><?php echo $i + 1; ?></td><td><?php echo esc_html($r['name'] ?: '#' . $r['uid']); ?></td><td><b><?php echo (int) $r['score']; ?></b></td><td><?php echo (int) $r['correct'] . ' / ' . (int) $r['wrong']; ?></td><td><?php echo esc_html(gmdate('H:i:s', (int) $r['used'])); ?></td></tr><?php endforeach; ?>
  <?php if (!$top) echo '<tr><td colspan="5" class="xla-muted">अभी किसी ने सबमिट नहीं किया।</td></tr>'; ?>
  </tbody></table>
  <?php endif; else:
        $act = array_values(array_filter($mk, function ($m) { return $m['seen'] > 0 || ($m['state'] === 'चालू' && !$m['hidden']); })); $rest = count($mk) - count($act); ?>
  <p class="xla-muted">हर टेस्ट: कितनों ने खोला, शुरू किया, सबमिट किया (पहला प्रयास), अभी कितने दे रहे हैं। छिपाए गए टेस्ट का डेटा भी यहाँ दिखता है।</p>
  <div class="xlv-scroll"><table class="xlv-t"><thead><tr><th>टेस्ट</th><th>हाल</th><th>खोला</th><th>शुरू</th><th>सबमिट</th><th>अभी</th><th>औसत / टॉप</th><th></th></tr></thead><tbody>
  <?php foreach ($act as $m): ?><tr><td><b><?php echo esc_html($m['name']); ?></b><?php if ($m['hidden']) echo ' <span class="xla-tag">छिपा</span>'; ?></td><td><?php echo esc_html($m['state']); ?></td><td><?php echo $n($m['seen']); ?></td><td><?php echo $n($m['started']); ?></td><td><?php echo $n($m['done']); ?></td><td><?php echo $m['live'] ? '<span class="xla-tag ok">' . $n($m['live']) . '</span>' : '0'; ?></td><td><?php echo esc_html($m['avg']) . ' / ' . (int) $m['top']; ?></td><td><a href="<?php echo esc_url(add_query_arg('r', $m['id'], eh_xla_url('mocks'))); ?>">रैंक लिस्ट</a></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if ($rest > 0) echo '<p class="xla-muted">' . (int) $rest . ' और टेस्ट हैं जिन्हें अभी किसी ने नहीं खोला।</p>'; ?>
  <?php endif; ?>

<?php elseif ($tab === 'rank'):
    $rk = eh_xlv_rank(); $cats = function_exists('eh_hcr_cats') ? eh_hcr_cats() : []; $posts = function_exists('eh_hcr_posts') ? eh_hcr_posts() : [];
    if (!$rk): echo '<p class="xla-empty">रैंक चेकर का डेटा नहीं मिला।</p>'; else: ?>
  <div class="xlv-kp">
    <div><b><?php echo $n($rk['total']); ?></b><span>कुल रिस्पॉन्स शीट</span></div>
    <div><b><?php echo $n($rk['scored']); ?></b><span>जिनके अंक निकले</span></div>
    <div><b><?php echo $n($rk['day']); ?></b><span>पिछले 24 घंटे में</span></div>
    <div><b><?php echo $n($rk['keyed_q']); ?></b><span>आंसर की में प्रश्न</span></div>
  </div>
  <p class="xla-links"><a class="mn-btn mn-btn-o" href="<?php echo esc_url(home_url('/' . (defined('EH_HCR_SLUG') ? EH_HCR_SLUG : 'ahc-ro-aro-rank') . '/')); ?>">रैंक चेकर पेज</a> <a class="mn-btn mn-btn-o" href="<?php echo esc_url(admin_url('admin.php?page=eh-hcr')); ?>">आंसर की और रिपोर्ट (WP admin)</a></p>
  <div class="xlv-2">
    <div><h3 class="xlv-h">शिफ़्ट-वाइज़</h3><table class="xlv-t"><thead><tr><th>शिफ़्ट</th><th>शीट</th><th>औसत</th><th>टॉप</th></tr></thead><tbody>
      <?php foreach ($rk['shifts'] as $r): ?><tr><td><?php echo esc_html($r['shift']); ?></td><td><?php echo $n($r['n']); ?></td><td><?php echo esc_html($r['avg']); ?></td><td><?php echo esc_html($r['top']); ?></td></tr><?php endforeach; ?></tbody></table></div>
    <div><h3 class="xlv-h">कैटेगरी-वाइज़</h3><table class="xlv-t"><thead><tr><th>कैटेगरी</th><th>शीट</th><th>औसत</th></tr></thead><tbody>
      <?php foreach ($rk['cats'] as $r): ?><tr><td><?php echo esc_html($cats[$r['k']] ?? ($r['k'] ?: '-')); ?></td><td><?php echo $n($r['n']); ?></td><td><?php echo esc_html($r['avg']); ?></td></tr><?php endforeach; ?></tbody></table>
      <h3 class="xlv-h">पद</h3><p class="xla-muted"><?php echo esc_html(implode(' · ', array_map(function ($r) use ($posts, $n) { return ($posts[$r['k']] ?? ($r['k'] ?: '-')) . ': ' . $n($r['n']); }, $rk['posts']))); ?></p></div>
  </div>
  <div class="xlv-2">
    <div><h3 class="xlv-h">टॉप 10</h3><table class="xlv-t"><thead><tr><th>#</th><th>नाम</th><th>शिफ़्ट</th><th>अंक</th></tr></thead><tbody>
      <?php foreach ($rk['top'] as $i => $r): ?><tr><td><?php echo $i + 1; ?></td><td><?php echo esc_html($r['name'] ?: '-'); ?></td><td><?php echo esc_html($r['shift']); ?></td><td><b><?php echo esc_html($r['score']); ?></b></td></tr><?php endforeach; ?></tbody></table></div>
    <div><h3 class="xlv-h">ताज़ा 25</h3><div class="xlv-scroll"><table class="xlv-t"><thead><tr><th>समय</th><th>नाम</th><th>शिफ़्ट</th><th>अंक</th></tr></thead><tbody>
      <?php foreach ($rk['recent'] as $r): ?><tr><td><?php echo esc_html($ago($sqlt($r['created']))); ?></td><td><?php echo esc_html($r['name'] ?: '-'); ?></td><td><?php echo esc_html($r['shift'] . ' · ' . $r['cat']); ?></td><td><?php echo esc_html($r['score']); ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'ahc'):
    $uid = (int) ($_GET['u'] ?? 0);
    if ($uid):
        $u = get_userdata($uid); $rows = eh_xlv_mns_copies($uid); ?>
  <p class="xlc-nav"><a href="<?php echo esc_url(eh_xla_url('ahc')); ?>">← सभी विद्यार्थी</a></p>
  <div class="xlc-head"><div><h2><?php echo esc_html($u ? $u->display_name : '#' . $uid); ?></h2><p><?php echo esc_html($u ? $u->user_email : ''); ?></p></div>
    <div class="xlc-st"><b><?php echo count($rows); ?> टेस्ट</b><small><?php echo (string) get_user_meta($uid, 'eh_mns_paid', true) === '1' ? 'बैच में है' : 'बैच में नहीं'; ?></small></div></div>
  <?php foreach ($rows as $r): $T = eh_mns_test($r['test']); $mx = $T ? eh_mns_total_marks($T) : 0; ?>
  <div class="xla-row xlv-cp"><div><b>#<?php echo (int) $r['id']; ?> · <?php echo esc_html($T['title'] ?? $r['test']); ?></b><small><?php echo esc_html((eh_mns_modes()[$r['mode']] ?? $r['mode']) . ' · शुरू ' . wp_date('d M, h:i A', (int) $r['started']) . ($r['submitted'] ? ' · जमा ' . wp_date('d M, h:i A', (int) $r['submitted']) : '')); ?></small><?php echo eh_mns_track_html($r); ?></div>
    <div class="xla-r"><b><?php echo esc_html(eh_mns_status_label($r)); ?></b><small><?php echo $r['status'] === 'released' ? 'अंक ' . esc_html((float) $r['total']) . ($mx ? ' / ' . esc_html($mx) : '') : (trim((string) $r['draft']) !== '' ? 'ड्राफ़्ट अंक तैयार' : ''); ?><?php if ($r['mode'] !== 'typing' && $r['status'] !== 'writing') echo ' · <a href="' . esc_url(add_query_arg('c', (int) $r['id'], eh_xla_url('copies'))) . '">' . ($r['status'] === 'released' ? 'देखें' : 'जाँचें') . '</a>'; ?></small></div></div>
  <?php endforeach; echo $rows ? '' : '<p class="xla-empty">इस विद्यार्थी की कोई कॉपी नहीं।</p>';
    else:
        $ms = eh_xlv_mns_students(); ?>
  <p class="xla-muted">हर विद्यार्थी की कॉपियाँ अलग। जिनकी कॉपी जाँच बाकी है वे ऊपर हैं। नाम पर दबाएँ तो उसकी सारी कॉपियाँ और हर एक का हाल दिखेगा।</p>
  <div class="xlv-scroll"><table class="xlv-t xlv-st"><thead><tr><th>विद्यार्थी</th><th>कॉपियाँ</th><th>जाँच बाकी</th><th>जारी</th><th>लिख रहे</th><th>सबसे अच्छे अंक</th><th>आख़िरी बार</th></tr></thead><tbody>
  <?php foreach ($ms as $r): $url = add_query_arg('u', (int) $r['uid'], eh_xla_url('ahc')); ?><tr><td><a href="<?php echo esc_url($url); ?>"><b><?php echo esc_html($r['name']); ?></b></a><?php if ($r['paid']) echo ' <span class="xla-tag ok">बैच</span>'; ?><small><?php echo esc_html($r['email']); ?></small></td><td><?php echo (int) $r['n']; ?></td><td><?php echo (int) $r['pend'] ? '<span class="xla-tag">' . (int) $r['pend'] . '</span>' : '0'; ?></td><td><?php echo (int) $r['rel']; ?></td><td><?php echo (int) $r['wr']; ?></td><td><?php echo $r['best'] !== null ? esc_html((float) $r['best']) : '-'; ?></td><td><?php echo esc_html($ago($r['last'])); ?></td></tr><?php endforeach; ?>
  <?php if (!$ms) echo '<tr><td colspan="7" class="xla-muted">अभी किसी विद्यार्थी ने कॉपी नहीं दी।</td></tr>'; ?>
  </tbody></table></div>
  <?php endif; ?>
<?php endif;
