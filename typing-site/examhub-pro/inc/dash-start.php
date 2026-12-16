<?php
/* Dashboard top: quick links (with a link to the site's home page), the platform walkthrough for new students,
   and the student's AHC Mains copies with live status. Owner (16 Dec): students land here after login/signup. */
if (!defined('ABSPATH')) exit;

function eh_dash_links($uid) {
    $l = [
        ['/exams/', 'Typing tests', 'Exam-wise passages, easy to hard', 'kb'],
        ['/mock-test/', 'Live mock tests', 'Full mocks with all-India rank', 'doc'],
        ['/exam-hall-typing/', 'Exam Hall Typing', 'Practise on an exam-like screen', 'hall'],
        ['/live-typing/', 'Live Typing', 'Daily live test, same passage for all', 'bolt'],
    ];
    if (function_exists('eh_mns_visible') && eh_mns_visible($uid)) $l[] = ['/ahc-mains/', 'AHC Mains', 'Descriptive tests and copy checking', 'pen'];
    $l[] = ['/' . (defined('EH_HCR_SLUG') ? EH_HCR_SLUG : 'ahc-ro-aro-rank') . '/', 'Rank checker', 'HC RO/ARO marks and rank', 'cup'];
    return $l;
}
function eh_dash_ico($k) {
    $d = ['kb' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>',
        'doc' => '<path d="M7 3.5h7l4 4v13H7z"/><path d="M14 3.5v4h4M10 12h5M10 16h5"/>',
        'hall' => '<path d="M3 21h18M5 21v-9M9.5 21v-9M14.5 21v-9M19 21v-9M2.5 9.5 12 4l9.5 5.5z"/>',
        'bolt' => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/>',
        'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'cup' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v12h13V9"/><path d="M10 21v-6h4v6"/>'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($d[$k] ?? '') . '</svg>';
}
function eh_dash_start($uid) {
    global $wpdb;
    $nTy = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . eh_table() . ' WHERE user_id = %d', $uid));
    $nMk = function_exists('eh_stm_table') ? (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . eh_stm_table() . ' WHERE uid = %d AND submitted > 0', $uid)) : 0;
    $mns = function_exists('eh_mns_visible') && eh_mns_visible($uid);
    $auto = isset($_GET['welcome']) || get_user_meta($uid, 'eh_welcome', true) || ($nTy + $nMk === 0);
    $u = wp_get_current_user(); $first = ($u->first_name ?? "") ?: (($u->display_name ?? "") ?: ($u->user_login ?? "Student"));
    $h = (int) wp_date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
    $rows = $mns && function_exists('eh_mns_user_rows') ? eh_mns_user_rows($uid) : [];
    $steps = [
        ['Pick your exam and practise typing', 'Open <b>Typing tests</b> and choose your exam. Every test follows that exam\'s own rules for time, passage length and marking. Start with easy passages and move to hard ones as your speed grows.'],
        ['Take live mock tests', 'Live mocks are full papers on the exam pattern. After you submit, you see your score, <b>your all-India rank</b> and how you did in each section.'],
        ['Practise like the exam day', '<b>Exam Hall Typing</b> and <b>Live Typing</b> give you the real screen and a fixed time, so the exam itself feels familiar.'],
        ['Track every attempt here', 'This dashboard keeps <b>all your results</b>: speed, accuracy, scores, ranks and the weak sections to work on. You can reattempt or retype from here.'],
    ];
    if ($mns) $steps[] = ['Prepare for AHC Mains', 'Read the <b>section guides</b>, write sectional and full-length tests on paper, upload your copy and follow its <b>status live</b> until your marks come.'];
    $steps[] = ['Come back every day', 'Twenty to thirty minutes of daily practice does more than a long session once a week. Your progress chart will show the difference.'];
    ob_start(); ?>
<div class="dk dks">
 <div class="dks-top">
  <div><span class="dk-k"><?php echo esc_html($greet); ?></span><h2><?php echo esc_html($first); ?>, what would you like to do today?</h2></div>
  <div class="dks-acts"><button type="button" class="dks-lnk" data-wel-open>How this platform helps you</button><a class="dks-home" href="<?php echo esc_url(eh_site_home_url()); ?>"><?php echo eh_dash_ico('home'); ?>Website home</a></div>
 </div>
 <div class="dks-wel" id="dks-wel" data-auto="<?php echo $auto ? '1' : '0'; ?>" hidden>
  <div class="dks-wh"><div><span class="dk-k">Your guide</span><h3>How XL Study helps you prepare</h3><p>Everything you need is in one place. Here is the path most successful students follow.</p></div><button type="button" class="dks-x" data-wel-close aria-label="Close">×</button></div>
  <ol class="dks-steps"><?php foreach ($steps as $i => $s): ?><li><i><?php echo $i + 1; ?></i><div><b><?php echo esc_html($s[0]); ?></b><p><?php echo wp_kses_post($s[1]); ?></p></div></li><?php endforeach; ?></ol>
  <div class="dks-wf"><a class="dk-btn" href="<?php echo esc_url(home_url('/exams/')); ?>">Start with a typing test</a><button type="button" class="dk-btn ghost" data-wel-close>Got it, close this</button></div>
 </div>
 <div class="dks-grid"><?php foreach (eh_dash_links($uid) as $l): ?>
  <a class="dks-card" href="<?php echo esc_url(home_url($l[0])); ?>"><i><?php echo eh_dash_ico($l[3]); ?></i><b><?php echo esc_html($l[1]); ?></b><span><?php echo esc_html($l[2]); ?></span></a>
 <?php endforeach; ?></div>
 <?php if ($rows): ?>
 <div class="dk-card dks-mns" id="dks-mns"><h3>My AHC Mains copies <small>status updates by itself</small></h3>
  <?php foreach (array_slice($rows, 0, 6) as $r): $T = eh_mns_test($r['test']); if (!$T) continue; ?>
   <a class="dks-mr" data-row="<?php echo (int) $r['id']; ?>" href="<?php echo esc_url(eh_mns_next_url($r)); ?>"><div><b><?php echo esc_html($T['title']); ?></b><small><?php echo esc_html(eh_mns_mode_en($r['mode']) . ' · ' . wp_date('d M, h:i A', (int) $r['started'])); ?></small></div><?php echo eh_mns_track_html($r); ?><em data-score><?php echo esc_html(eh_mns_status_en($r)); ?></em></a>
  <?php endforeach; ?>
  <a class="dks-more" href="<?php echo esc_url(home_url('/ahc-mains/#mine')); ?>">All my Mains tests →</a>
 </div>
 <?php endif; ?>
</div>
<script>(function(){var w=document.getElementById('dks-wel');if(!w)return;var K='eh_dk_wel_off',q=/[?&]welcome=/.test(location.search),off=false;try{off=localStorage.getItem(K)==='1'}catch(e){}
function show(v){w.hidden=!v;if(v&&!q)w.scrollIntoView({behavior:'smooth',block:'start'})}
if(w.dataset.auto==='1'&&(q||!off))w.hidden=false;
[].forEach.call(document.querySelectorAll('[data-wel-open]'),function(b){b.onclick=function(){show(true)}});
[].forEach.call(document.querySelectorAll('[data-wel-close]'),function(b){b.onclick=function(){show(false);try{localStorage.setItem(K,'1')}catch(e){}
fetch('<?php echo esc_url_raw(rest_url('eh/v1/me/welcome')); ?>',{method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':'<?php echo wp_create_nonce('wp_rest'); ?>'}}).catch(function(){});
if(q&&history.replaceState)history.replaceState(null,'',location.pathname)}});
var m=document.getElementById('dks-mns');if(!m||!window.fetch)return;
function poll(){if(document.hidden)return;fetch('<?php echo esc_url_raw(rest_url('eh/v1/mns/mine')); ?>',{credentials:'same-origin',headers:{'X-WP-Nonce':'<?php echo wp_create_nonce('wp_rest'); ?>'},cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(!j||!j.ok)return;(j.rows||[]).forEach(function(x){var a=m.querySelector('[data-row="'+x.id+'"]');if(!a)return;var t=a.querySelector('.mn-trk');if(t&&x.track!==undefined&&t.outerHTML!==x.track)t.outerHTML=x.track||'<span class="mn-trk"></span>';var s=a.querySelector('[data-score]');if(s)s.textContent=x.score?(x.score.v+' / '+x.score.of):x.label})}).catch(function(){})}
setInterval(poll,30000)})();</script>
<?php return ob_get_clean();
}
add_action('rest_api_init', function () {
    register_rest_route('eh/v1', '/me/welcome', ['methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); }, 'callback' => function () {
        delete_user_meta(get_current_user_id(), 'eh_welcome'); return ['ok' => true];
    }]);
});
