<?php
/* The student dashboard as one page (owner's team, 16 Dec): a big greeting, the batch they joined first,
   time spent on the site, quick starts, then one tab each for Typing (with the typing insights), Mock tests and AHC Mains.
   Mains copies show only inside the AHC Mains tab. */
if (!defined('ABSPATH')) exit;

function eh_dh_ico($k) {
    $d = ['kb' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>',
        'doc' => '<path d="M7 3.5h7l4 4v13H7z"/><path d="M14 3.5v4h4M10 12h5M10 16h5"/>',
        'bolt' => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/>',
        'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'cup' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'chart' => '<path d="M3.5 3.5v17h17"/><path d="m7.5 15 4-4.5 3 3 5.5-6.5"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v12h13V9"/><path d="M10 21v-6h4v6"/>',
        'dl' => '<path d="M12 3.5v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 20.5h15"/>',
        'star' => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($d[$k] ?? '') . '</svg>';
}

/* typing insights for the last $days days: best net speed per day, accuracy, time typed, words most often typed wrong */
function eh_dh_insight($uid, $days) {
    global $wpdb; $t = eh_table();
    $since = wp_date('Y-m-d 00:00:00', current_time('timestamp') - ($days - 1) * DAY_IN_SECONDS);
    $rows = $wpdb->get_results($wpdb->prepare("SELECT net, gross, acc, minutes, mist, pass, created FROM $t WHERE user_id = %d AND created >= %s ORDER BY id ASC LIMIT 2000", $uid, $since), ARRAY_A) ?: [];
    $by = []; $miss = []; $min = 0; $acc = 0; $pass = 0; $best = 0;
    foreach ($rows as $r) {
        $d = substr($r['created'], 0, 10); $by[$d] = max($by[$d] ?? 0, (int) $r['net']);
        $min += (float) $r['minutes']; $acc += (float) $r['acc']; $pass += (int) $r['pass']; $best = max($best, (int) $r['net']);
        foreach ((array) json_decode((string) $r['mist'], true) as $m) { if (!is_array($m) || count($m) !== 2) continue; $k = (string) $m[0]; if ($k === '') continue; $miss[$k] = ($miss[$k] ?? 0) + 1; }
    }
    arsort($miss); $n = count($rows);
    $series = []; for ($i = $days - 1; $i >= 0; $i--) { $d = wp_date('Y-m-d', current_time('timestamp') - $i * DAY_IN_SECONDS); $series[$d] = $by[$d] ?? 0; }
    return ['n' => $n, 'days' => count($by), 'min' => (int) round($min), 'acc' => $n ? round($acc / $n) : 0, 'pass' => $pass, 'best' => $best, 'series' => $series, 'miss' => array_slice($miss, 0, 8, true)];
}
function eh_dh_bars($series) {
    $mx = max(10, max($series ?: [0])); $mx = (int) (ceil($mx / 10) * 10); $n = count($series); $w = 100 / max(1, $n);
    $h = '<div class="dh-bars" style="--n:' . $n . '"><span class="dh-bmax">' . $mx . ' wpm</span>';
    $i = 0; foreach ($series as $d => $v) { $lbl = wp_date('j M', strtotime($d . ' 12:00'));
        $h .= '<i style="height:' . ($v ? max(4, round($v * 100 / $mx)) : 0) . '%" title="' . esc_attr($lbl . ': ' . ($v ? $v . ' wpm' : 'no test')) . '"' . ($v ? '' : ' class="z"') . '><b>' . ($v ?: '') . '</b></i>'; $i++; }
    $h .= '</div><div class="dh-bx"><span>' . esc_html(wp_date('j M', strtotime(array_key_first($series) . ' 12:00'))) . '</span><span>Today</span></div>';
    return $h;
}

function eh_dh_history($uid) {
    global $wpdb; $t = eh_table();
    $f = isset($_GET['f']) && in_array($_GET['f'], ['q', 'u'], true) ? $_GET['f'] : '';
    $where = $wpdb->prepare('user_id = %d', $uid) . ($f === 'q' ? ' AND pass = 1' : ($f === 'u' ? ' AND pass = 0' : ''));
    $agg = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) n, SUM(pass) q FROM $t WHERE user_id = %d", $uid), ARRAY_A);
    $per = 15; $pg = max(1, (int) ($_GET['pg'] ?? 1));
    $cnt = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $where");
    $rows = $wpdb->get_results("SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), ARRAY_A) ?: [];
    $n = (int) $agg['n']; $nq = (int) $agg['q'];
    $ps = []; if ($rows) foreach (eh_passages() as $p) $ps[$p['id']] = $p;
    ob_start(); ?>
  <div class="dh-card dh-hist" id="dh-hist">
   <div class="dh-ch"><h3>Attempt history</h3>
    <div class="dh-chips">
     <a class="<?php echo $f === '' ? 'on' : ''; ?>" href="<?php echo esc_url(add_query_arg('tab', 't', remove_query_arg(['f', 'pg']))); ?>#dh-hist">All <i><?php echo $n; ?></i></a>
     <a class="<?php echo $f === 'q' ? 'on' : ''; ?>" href="<?php echo esc_url(add_query_arg(['f' => 'q', 'tab' => 't'], remove_query_arg('pg'))); ?>#dh-hist">Qualified <i><?php echo $nq; ?></i></a>
     <a class="<?php echo $f === 'u' ? 'on' : ''; ?>" href="<?php echo esc_url(add_query_arg(['f' => 'u', 'tab' => 't'], remove_query_arg('pg'))); ?>#dh-hist">Not qualified <i><?php echo $n - $nq; ?></i></a>
    </div></div>
   <?php if (!$rows): ?><div class="dh-empty"><b>No typing tests here yet</b><p>Pick your exam and take a test. Every result is saved here.</p><a class="dh-btn" href="<?php echo esc_url(home_url('/exams/')); ?>">Start typing</a></div>
   <?php else: ?>
   <div class="dh-tl">
   <?php foreach ($rows as $r):
        $e = eh_exam($r['exam']); $p = $ps[$r['passage']] ?? null; $tw = eh_target_wpm($e); list($gw, $nw, $rpass, $rkeys) = eh_row_speeds($r, $e);
        $retype = $r['exam'] === 'demo' ? home_url('/demo-typing/') : home_url('/typing/' . $r['exam'] . '/');
        if ($r['passage']) $retype = add_query_arg('passage', $r['passage'], $retype); ?>
    <div class="dh-tr">
     <div class="dh-tn"><b><?php echo esc_html($e ? $e['name'] : ($r['exam'] === 'demo' ? 'Demo Typing' : $r['exam'])); ?></b><small><?php echo esc_html($r['title'] ?: ($p['title'] ?? '')); ?> · <?php echo esc_html(mysql2date('d M Y', $r['created'])); ?><?php echo $r['live_date'] ? ' · Live' : ''; ?></small></div>
     <div class="dh-tm"><span><b class="<?php echo $tw && $nw >= $tw ? 'g' : 'r'; ?>"><?php echo esc_html($nw); ?></b><small>net wpm</small></span><span><b><?php echo esc_html($gw); ?></b><small>gross</small></span><span><b><?php echo esc_html($r['acc']); ?>%</b><small>accuracy</small></span></div>
     <em class="<?php echo $rpass ? 'ok' : 'no'; ?>"><?php echo $rpass ? 'Qualified' : 'Not qualified'; ?></em>
     <div class="dh-ta"><?php if ($r['rkey']): ?><a class="dh-btn ghost sm" href="<?php echo esc_url(eh_result_url($r['id'], $r['rkey'])); ?>">Result</a><?php endif; ?><a class="dh-btn sm" href="<?php echo esc_url($retype); ?>">Retype</a></div>
    </div>
   <?php endforeach; ?></div>
   <?php if ($cnt > $per): $last = (int) ceil($cnt / $per); ?><div class="dh-pager"><?php for ($k = 1; $k <= $last; $k++) { if ($last > 9 && $k > 2 && $k < $last - 1 && abs($k - $pg) > 1) { if ($k === 3 || $k === $last - 2) echo '<span>…</span>'; continue; } echo '<a class="' . ($k === $pg ? 'on' : '') . '" href="' . esc_url(add_query_arg(['pg' => $k, 'tab' => 't'])) . '#dh-hist">' . $k . '</a>'; } ?></div><?php endif; ?>
   <?php endif; ?>
  </div>
<?php return ob_get_clean();
}

function eh_dash_home($uid) {
    global $wpdb;
    $u = wp_get_current_user(); $first = trim((string) ($u->first_name ?? '')) ?: (($u->display_name ?? '') ?: ($u->user_login ?? 'Student'));
    $first = preg_split('/\s+/u', $first)[0] ?: $first;
    $hr = (int) wp_date('G'); $greet = $hr < 12 ? 'Good Morning' : ($hr < 17 ? 'Good Afternoon' : 'Good Evening');
    $tm = function_exists('eh_time_get') ? eh_time_get($uid) : ['total' => 0, 'today' => 0];
    $ty = $wpdb->get_row($wpdb->prepare('SELECT COUNT(*) n, MAX(net) b, AVG(acc) a FROM ' . eh_table() . ' WHERE user_id = %d', $uid), ARRAY_A);
    $nMk = function_exists('eh_stm_table') ? (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . eh_stm_table() . ' WHERE uid = %d AND submitted > 0', $uid)) : 0;
    $mnsV = function_exists('eh_mns_visible') && eh_mns_visible($uid);
    $paid = $mnsV && function_exists('eh_mns_paid') && eh_mns_paid($uid);
    $mrows = $mnsV && function_exists('eh_mns_user_rows') ? eh_mns_user_rows($uid) : [];
    $live = null; foreach ($mrows as $r) if (in_array($r['status'], ['writing', 'typing'], true)) { $live = $r; break; }
    $released = array_values(array_filter($mrows, function ($r) { return $r['status'] === 'released'; }));
    $auto = isset($_GET['welcome']) || get_user_meta($uid, 'eh_welcome', true) || ((int) $ty['n'] + $nMk === 0);
    $nm = $u->display_name ?: $u->user_login; $lc = (int) get_user_meta($uid, 'eh_name_changed', true); $wait = $lc ? max(0, 7 - (int) floor((time() - $lc) / DAY_IN_SECONDS)) : 0;
    $tab = in_array($_GET['tab'] ?? '', ['t', 'm', 'a'], true) ? $_GET['tab'] : ((isset($_GET['f']) || isset($_GET['pg'])) ? 't' : '');
    $ins7 = eh_dh_insight($uid, 7); $ins30 = eh_dh_insight($uid, 30);
    $steps = [
        ['Pick your exam and practise typing', 'Open <b>Typing</b> and choose your exam. Every test follows that exam\'s own rules for time, passage length and marking.'],
        ['Take live mock tests', 'Full papers on the exam pattern. After you submit you see your score, <b>your all-India rank</b> and each section.'],
        ['Watch your progress here', 'This page keeps <b>every result</b>: speed, accuracy, the words you miss most, mock scores and ranks.'],
    ];
    if ($mnsV) $steps[] = ['Prepare for AHC Mains', 'Read the <b>section guides</b>, write tests on paper, upload your copy and follow its <b>status live</b> until your checked copy comes back.'];
    $steps[] = ['Come back every day', 'Twenty to thirty minutes a day does more than one long session a week. The time you spend here is counted on this page.'];
    ob_start(); ?>
<div class="dh">
 <section class="dh-hero">
  <div class="dh-hl">
   <p class="dh-date"><?php echo esc_html(wp_date('l, j F')); ?></p>
   <h1><span class="dh-gr"><?php echo esc_html($greet); ?>,</span> <span class="dh-nm"><?php echo esc_html($first); ?></span></h1>
   <p class="dh-sub"><?php echo $live ? 'Your AHC Mains test is waiting for you.' : ((int) $ty['n'] + $nMk ? 'Good to see you again. Pick up where you left off.' : 'Welcome to XL Study. Your first test is one click away.'); ?></p>
   <div class="dh-hacts">
    <button type="button" class="dh-lnk" data-wel-open>How this platform helps you</button>
    <button type="button" class="dh-lnk" id="dk-edit" <?php echo $wait ? 'data-wait="' . $wait . '"' : ''; ?>>Edit name</button>
    <a class="dh-lnk" href="<?php echo esc_url(eh_site_home_url()); ?>"><?php echo eh_dh_ico('home'); ?>Website home</a>
   </div>
  </div>
  <div class="dh-hs">
   <div class="dh-st s1"><i><?php echo eh_dh_ico('clock'); ?></i><b><?php echo esc_html(eh_time_fmt($tm['today'])); ?></b><span>on XL Study today</span><small><?php echo esc_html(eh_time_fmt($tm['total'])); ?> in all</small></div>
   <div class="dh-st s2"><i><?php echo eh_dh_ico('kb'); ?></i><b><?php echo (int) $ty['n']; ?></b><span>typing tests</span><small>best <?php echo (int) $ty['b']; ?> wpm net</small></div>
   <div class="dh-st s3"><i><?php echo eh_dh_ico('doc'); ?></i><b><?php echo $nMk; ?></b><span>mock tests</span><small><?php echo $mnsV ? count($mrows) . ' Mains tests' : 'with all-India rank'; ?></small></div>
  </div>
 </section>

 <?php if ($mnsV && ($paid || current_user_can('manage_options') || $mrows)): $nT = function_exists('eh_mns_tests') ? count(eh_mns_tests()) : 0; ?>
 <section class="dh-batch">
  <div class="dh-bl"><span class="dh-tag"><?php echo $paid ? 'Enrolled' : 'Your batch'; ?></span><h2>AHC Mains 2026 batch</h2>
   <p><?php echo $live ? 'You have a test open. Continue from where you stopped.' : ($released ? count($released) . ' checked ' . (count($released) > 1 ? 'copies are' : 'copy is') . ' back. Open it to see your marks and guidance.' : $nT . ' tests, section guides and checked copies with guidance.'); ?></p></div>
  <div class="dh-ba">
   <?php if ($live): ?><a class="dh-btn" href="<?php echo esc_url(eh_mns_next_url($live)); ?>">Continue test</a><?php elseif ($released): ?><a class="dh-btn" href="<?php echo esc_url(eh_mns_url($released[0]['id'])); ?>">See checked copy</a><?php else: ?><a class="dh-btn" href="<?php echo esc_url(home_url('/ahc-mains/#tests')); ?>">Start a test</a><?php endif; ?>
   <a class="dh-btn ghost" href="<?php echo esc_url(home_url('/ahc-mains/')); ?>">Open batch</a>
  </div>
 </section>
 <?php endif; ?>

 <section class="dh-go">
  <a class="dh-gc g1" href="<?php echo esc_url(home_url('/exams/')); ?>"><i><?php echo eh_dh_ico('kb'); ?></i><b>Typing</b><span>Every exam, easy to hard passages</span><em>Start →</em></a>
  <a class="dh-gc g2" href="<?php echo esc_url(home_url('/mock-test/')); ?>"><i><?php echo eh_dh_ico('doc'); ?></i><b>Live Mock</b><span>Full papers with all-India rank</span><em>Open →</em></a>
  <a class="dh-gc g3" href="<?php echo esc_url(home_url('/live-typing/')); ?>"><i><?php echo eh_dh_ico('bolt'); ?></i><b>Live Typing</b><span>Same passage for everyone today</span><em>Type now →</em></a>
  <a class="dh-gc g1 dh-gc-tt" href="<?php echo esc_url(home_url('/typing-tutor/')); ?>"><i><?php echo eh_dh_ico('kb'); ?></i><b>Typing Tutor</b><span>Learn typing key by key: English + हिंदी</span><em>Learn →</em></a>
  <?php if ($mnsV): ?><a class="dh-gc g4" href="<?php echo esc_url(home_url('/ahc-mains/')); ?>"><i><?php echo eh_dh_ico('pen'); ?></i><b>AHC Mains</b><span>Descriptive tests and copy checking</span><em>Open →</em></a>
  <?php else: ?><a class="dh-gc g4" href="<?php echo esc_url(home_url('/download-passages/')); ?>"><i><?php echo eh_dh_ico('dl'); ?></i><b>Passage PDFs</b><span>English and Hindi, by date</span><em>Download →</em></a><?php endif; ?>
 </section>

 <nav class="dh-tabs" id="dh-tabs" role="tablist">
  <button type="button" data-t="t">Typing <i><?php echo (int) $ty['n']; ?></i></button>
  <button type="button" data-t="m">Mock tests <i><?php echo $nMk; ?></i></button>
  <?php if ($mnsV): ?><button type="button" data-t="a">AHC Mains <i><?php echo count($mrows); ?></i></button><?php endif; ?>
 </nav>

 <div class="dh-p" data-p="t">
  <div class="dh-card dh-ins">
   <div class="dh-ch"><h3><?php echo eh_dh_ico('chart'); ?>Typing insights</h3><div class="dh-seg" id="dh-rng"><button type="button" data-r="7" class="on">7 days</button><button type="button" data-r="30">30 days</button></div></div>
   <?php foreach ([7 => $ins7, 30 => $ins30] as $rg => $I): ?>
   <div class="dh-rg" data-rg="<?php echo $rg; ?>"<?php echo $rg === 30 ? ' hidden' : ''; ?>>
    <?php if (!$I['n']): ?><div class="dh-empty sm"><b>No typing tests in the last <?php echo $rg; ?> days</b><p>Take a test and your speed, accuracy and the words you miss will show here.</p></div>
    <?php else: ?>
    <div class="dh-kp"><div><b><?php echo $I['n']; ?></b><span>tests</span></div><div><b><?php echo $I['best']; ?></b><span>best net wpm</span></div><div><b><?php echo $I['acc']; ?>%</b><span>average accuracy</span></div><div><b><?php echo $I['min']; ?></b><span>minutes typed</span></div><div><b><?php echo $I['days']; ?>/<?php echo $rg; ?></b><span>days practised</span></div></div>
    <div class="dh-ig">
     <div><h4>Best net speed each day</h4><?php echo eh_dh_bars($I['series']); ?></div>
     <div><h4>Words you miss most</h4><?php if ($I['miss']): ?><ol class="dh-miss"><?php foreach ($I['miss'] as $w => $c): ?><li><b><?php echo esc_html($w); ?></b><span><?php echo (int) $c; ?>×</span></li><?php endforeach; ?></ol><p class="dh-note">Type these words slowly a few times before your next test.</p><?php else: ?><p class="dh-note">No mistakes saved in this period. Well done.</p><?php endif; ?></div>
    </div>
    <?php endif; ?>
   </div>
   <?php endforeach; ?>
  </div>
  <?php echo eh_dh_history($uid); ?>
 </div>

 <div class="dh-p" data-p="m"><div class="dk"><?php echo function_exists('eh_dash_mock_panel') ? eh_dash_mock_panel($uid) : ''; ?></div></div>

 <?php if ($mnsV): ?>
 <div class="dh-p" data-p="a">
  <div class="dh-card" id="dks-mns"><div class="dh-ch"><h3><?php echo eh_dh_ico('pen'); ?>My AHC Mains copies</h3><small class="dh-live">Status updates by itself</small></div>
  <?php if (!$mrows): ?><div class="dh-empty sm"><b>No Mains test yet</b><p>Read a section guide, then write your first sectional test on paper.</p><a class="dh-btn" href="<?php echo esc_url(home_url('/ahc-mains/#tests')); ?>">See tests</a></div>
  <?php else: foreach (array_slice($mrows, 0, 12) as $r): $T = eh_mns_test($r['test']); if (!$T) continue; ?>
   <a class="dks-mr dh-mr" data-row="<?php echo (int) $r['id']; ?>" href="<?php echo esc_url(eh_mns_next_url($r)); ?>"><div><b><?php echo esc_html($T['title']); ?></b><small><?php echo esc_html(eh_mns_mode_en($r['mode']) . ((int) $r['started'] ? ' · ' . wp_date('d M, h:i A', (int) $r['started']) : '')); ?></small></div><?php echo eh_mns_track_html($r); ?><em data-score><?php echo $r['status'] === 'released' ? esc_html(rtrim(rtrim(number_format((float) $r['total'], 1), '0'), '.') . ' / ' . eh_mns_total_marks($T)) : esc_html(eh_mns_status_en($r)); ?></em></a>
  <?php endforeach; endif; ?>
  <a class="dh-more" href="<?php echo esc_url(home_url('/ahc-mains/#mine')); ?>">All my Mains tests →</a>
  </div>
 </div>
 <?php endif; ?>

 <div class="dh-wel" id="dks-wel" data-auto="<?php echo $auto ? '1' : '0'; ?>" hidden><div class="dh-wbox">
  <div class="dh-wh"><div><span class="dh-tag">Your guide</span><h3>How XL Study helps you prepare</h3></div><button type="button" class="dh-x" data-wel-close aria-label="Close">×</button></div>
  <ol class="dh-steps"><?php foreach ($steps as $i => $s): ?><li><i><?php echo $i + 1; ?></i><div><b><?php echo esc_html($s[0]); ?></b><p><?php echo wp_kses_post($s[1]); ?></p></div></li><?php endforeach; ?></ol>
  <div class="dh-wf"><a class="dh-btn" href="<?php echo esc_url(home_url('/exams/')); ?>">Start with a typing test</a><button type="button" class="dh-btn ghost" data-wel-close>Got it</button></div>
 </div></div>

 <div class="dk-modal" id="dk-modal" hidden><div class="dk-mbox"><h3>नाम बदलें</h3><p>यही नाम मॉक टेस्ट, रिज़ल्ट और रैंक सूची में दिखेगा। नाम 7 दिन में एक बार बदला जा सकता है।</p>
  <input id="dk-nin" maxlength="40" value="<?php echo esc_attr($nm); ?>" autocomplete="name"><small id="dk-msg"></small>
  <div class="dk-mb"><button type="button" class="btn ghost" id="dk-cancel">रद्द करें</button><button type="button" class="btn dark" id="dk-save">सेव करें</button></div></div></div>
</div>
<script>(function(){var $=function(s,c){return(c||document).querySelector(s)},$$=function(s,c){return[].slice.call((c||document).querySelectorAll(s))};
var B=$$('#dh-tabs button'),P=$$('.dh-p');function go(t){if(!B.some(function(b){return b.dataset.t===t}))t='t';B.forEach(function(x){x.classList.toggle('on',x.dataset.t===t);x.setAttribute('aria-selected',x.dataset.t===t)});P.forEach(function(p){p.hidden=p.dataset.p!==t});try{localStorage.setItem('eh_dh_tab',t)}catch(e){}}
B.forEach(function(b){b.onclick=function(){go(b.dataset.t)}});var s=<?php echo wp_json_encode($tab); ?>;if(!s){try{s=localStorage.getItem('eh_dh_tab')}catch(e){}}go(s||'t');
$$('#dh-rng button').forEach(function(b){b.onclick=function(){$$('#dh-rng button').forEach(function(x){x.classList.toggle('on',x===b)});$$('.dh-rg').forEach(function(g){g.hidden=g.dataset.rg!==b.dataset.r})}});
var w=$('#dks-wel'),K='eh_dk_wel_off',q=/[?&]welcome=/.test(location.search),off=false;try{off=localStorage.getItem(K)==='1'}catch(e){}
if(w){if(w.dataset.auto==='1'&&(q||!off))w.hidden=false;$$('[data-wel-open]').forEach(function(b){b.onclick=function(){w.hidden=false}});
w.onclick=function(e){if(e.target===w)close()};$$('[data-wel-close]').forEach(function(b){b.onclick=close});}
function close(){w.hidden=true;try{localStorage.setItem(K,'1')}catch(e){}fetch(<?php echo wp_json_encode(esc_url_raw(rest_url('eh/v1/me/welcome'))); ?>,{method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':<?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>}}).catch(function(){});if(q&&history.replaceState)history.replaceState(null,'',location.pathname)}
var e=$('#dk-edit'),m=$('#dk-modal'),i=$('#dk-nin'),g=$('#dk-msg'),sv=$('#dk-save');
if(e){e.onclick=function(){if(e.dataset.wait){alert('आप '+e.dataset.wait+' दिन बाद फिर से नाम बदल सकते हैं।');return}m.hidden=false;i.focus()};$('#dk-cancel').onclick=function(){m.hidden=true};
sv.onclick=function(){var v=i.value.trim().replace(/\s+/g,' ');if(v.length<3||v.length>40){g.textContent='नाम 3 से 40 अक्षर का होना चाहिए।';return}sv.disabled=true;g.textContent='सेव हो रहा है…';
fetch(<?php echo wp_json_encode(esc_url_raw(rest_url('eh/v1/me/name'))); ?>,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':<?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>},body:JSON.stringify({name:v})}).then(function(r){return r.json()}).then(function(d){sv.disabled=false;if(d&&d.ok){location.reload()}else{g.textContent=(d&&d.msg)||'कुछ गड़बड़ हुई, फिर कोशिश करें।'}}).catch(function(){sv.disabled=false;g.textContent='नेटवर्क समस्या।'})}}
var mn=$('#dks-mns');if(!mn||!window.fetch||!mn.querySelector('[data-row]'))return;
function poll(){if(document.hidden||mn.closest('.dh-p').hidden)return;fetch(<?php echo wp_json_encode(esc_url_raw(rest_url('eh/v1/mns/mine'))); ?>,{credentials:'same-origin',headers:{'X-WP-Nonce':<?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>},cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(!j||!j.ok)return;(j.rows||[]).forEach(function(x){var a=mn.querySelector('[data-row="'+x.id+'"]');if(!a)return;var t=a.querySelector('.mn-trk');if(t&&x.track!==undefined&&t.outerHTML!==x.track)t.outerHTML=x.track||'<span class="mn-trk"></span>';var s=a.querySelector('[data-score]');if(s)s.textContent=x.score?(x.score.v+' / '+x.score.of):x.label})}).catch(function(){})}
setInterval(poll,30000)})();</script>
<?php return ob_get_clean();
}
