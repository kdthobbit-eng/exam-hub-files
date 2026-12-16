<?php
/* Admin Panel: copy checking (/xl-admin/?t=check). Queue of Mains copies with filters, and a report per test.
 * One copy opens in the desk (templates/xl-admin-copy.php). Included from templates/xl-admin.php. */
if (!defined('ABSPATH')) exit;
global $wpdb; $tb = eh_mns_table();
$okT = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tb)) === $tb;
$v = sanitize_key($_GET['v'] ?? 'pend'); if (!in_array($v, ['pend', 'chk', 'rel', 'all', 'rep'], true)) $v = 'pend';
$ft = sanitize_text_field(wp_unslash($_GET['test'] ?? '')); $q = trim(sanitize_text_field(wp_unslash($_GET['q'] ?? '')));
$tests = eh_mns_tests(true); $tname = function ($id) { $t = eh_mns_test($id); return $t['title'] ?? $id; };
$cnt = $okT ? $wpdb->get_row("SELECT SUM(status='submitted' AND marks='') pend, SUM(status='submitted' AND marks<>'') chk, SUM(status='released') rel, SUM(status IN ('submitted','released')) allc FROM $tb WHERE mode<>'typing'", ARRAY_A) : [];
$url = function ($a = []) use ($v, $ft, $q) { return add_query_arg(array_filter($a + ['v' => $v, 'test' => $ft, 'q' => $q], 'strlen'), eh_xla_url('check')); };
$ago = function ($ts) { if (!$ts) return '-'; $d = time() - (int) $ts; return $d < 3600 ? max(1, (int) round($d / 60)) . ' मिनट पहले' : ($d < 86400 ? (int) round($d / 3600) . ' घंटे पहले' : wp_date('d M, h:i A', (int) $ts)); }; ?>
<div class="xlq-top">
  <nav class="xla-sub2">
    <?php foreach (['pend' => ['बिना जाँची', $cnt['pend'] ?? 0], 'chk' => ['जाँची, जारी नहीं', $cnt['chk'] ?? 0], 'rel' => ['रिज़ल्ट जारी', $cnt['rel'] ?? 0], 'all' => ['सब', $cnt['allc'] ?? 0], 'rep' => ['रिपोर्ट', null]] as $k => $l)
        echo '<a class="' . ($k === $v ? 'on' : '') . '" href="' . esc_url($url(['v' => $k])) . '">' . esc_html($l[0]) . ($l[1] !== null ? ' · ' . (int) $l[1] : '') . '</a>'; ?>
  </nav>
  <form class="xlq-f" method="get" action="<?php echo esc_url(eh_xla_url()); ?>">
    <input type="hidden" name="t" value="check"><input type="hidden" name="v" value="<?php echo esc_attr($v); ?>">
    <select name="test" onchange="this.form.submit()"><option value="">सभी टेस्ट</option><?php foreach ($tests as $t) echo '<option value="' . esc_attr($t['id']) . '"' . selected($ft, $t['id'], false) . '>' . esc_html($t['title']) . '</option>'; ?></select>
    <?php if ($v !== 'rep'): ?><input type="search" name="q" value="<?php echo esc_attr($q); ?>" placeholder="नाम या ईमेल"><button class="mn-btn mn-btn-o" style="height:40px">खोजें</button><?php else: ?><button type="button" class="mn-btn mn-btn-o" style="height:40px" onclick="window.print()">रिपोर्ट प्रिंट करें</button><?php endif; ?>
  </form>
</div>
<?php if (!$okT) { echo '<p class="xla-empty">अभी कोई कॉपी नहीं।</p>'; return; }

if ($v !== 'rep'):
    $w = ["mode<>'typing'"]; $args = [];
    if ($v === 'pend') $w[] = "status='submitted' AND marks=''";
    elseif ($v === 'chk') $w[] = "status='submitted' AND marks<>''";
    elseif ($v === 'rel') $w[] = "status='released'";
    else $w[] = "status IN ('submitted','released')";
    if ($ft !== '') { $w[] = 'test=%s'; $args[] = $ft; }
    if ($q !== '') {
        $ids = get_users(['search' => '*' . $q . '*', 'search_columns' => ['display_name', 'user_email', 'user_login'], 'fields' => 'ID', 'number' => 200]);
        $w[] = $ids ? 'uid IN (' . implode(',', array_map('intval', $ids)) . ')' : '1=0';
    }
    $sql = "SELECT * FROM $tb WHERE " . implode(' AND ', $w) . ' ORDER BY ' . ($v === 'pend' ? 'submitted ASC' : 'submitted DESC') . ' LIMIT 200';
    $rows = $wpdb->get_results($args ? $wpdb->prepare($sql, $args) : $sql, ARRAY_A) ?: [];
    if (!$rows) echo '<p class="xla-empty">' . ($v === 'pend' ? 'सब कॉपियाँ जाँची जा चुकी हैं। कोई कॉपी जाँच के लिए बाकी नहीं।' : 'यहाँ कोई कॉपी नहीं।') . '</p>'; ?>
  <div class="xlq-list">
  <?php foreach ($rows as $r): $u = get_userdata((int) $r['uid']); $cls = $r['status'] === 'released' ? 'rel' : ($r['marks'] !== '' ? 'chk' : 'pend');
      $nm = $u ? $u->display_name : '-'; $na = count(eh_mns_ann($r)); $nf = count(eh_mns_files($r)); $sc = eh_mns_sec_count_txt($r); ?>
    <a class="xlq-row <?php echo $cls; ?>" href="<?php echo esc_url(add_query_arg('c', (int) $r['id'], eh_xla_url('check'))); ?>">
      <span class="xlq-av"><?php echo esc_html(mb_strtoupper(mb_substr($nm, 0, 1))); ?></span>
      <span><b><?php echo esc_html($nm); ?> <small style="display:inline">#<?php echo (int) $r['id']; ?></small></b>
        <small><?php echo esc_html($tname($r['test']) . ' · ' . (eh_mns_modes()[$r['mode']] ?? $r['mode'])); ?></small>
        <small><?php echo esc_html($nf . ' फ़ाइल' . ($sc !== '' ? ' (' . $sc . ')' : '') . ($na ? ' · ' . $na . ' पन्नों पर निशान' : '')); ?></small></span>
      <span class="xlq-r"><span class="xla-tag <?php echo $cls === 'rel' ? 'ok' : ''; ?>"><?php echo esc_html($cls === 'rel' ? 'जारी · ' . (float) $r['total'] : ($cls === 'chk' ? 'जाँची · ' . (float) $r['total'] : 'बाकी')); ?></span>
        <small>जमा <?php echo esc_html($ago($r['submitted'])); ?></small><span class="xlq-go"><?php echo $cls === 'pend' ? 'जाँचें →' : 'खोलें →'; ?></span></span>
    </a>
  <?php endforeach; ?>
  </div>
<?php else:
    /* report per test: checked copies (saved or released) */
    $sql = "SELECT * FROM $tb WHERE mode<>'typing' AND status IN ('submitted','released') AND marks<>''" . ($ft !== '' ? ' AND test=%s' : '') . ' ORDER BY test, total DESC LIMIT 2000';
    $rows = $wpdb->get_results($ft !== '' ? $wpdb->prepare($sql, $ft) : $sql, ARRAY_A) ?: [];
    $by = []; foreach ($rows as $r) $by[$r['test']][] = $r;
    if (!$by) echo '<p class="xla-empty">अभी कोई जाँची हुई कॉपी नहीं, इसलिए रिपोर्ट खाली है।</p>';
    foreach ($by as $tid => $list): $t = eh_mns_test($tid); if (!$t) continue; $mx = eh_mns_total_marks($t);
        $tot = array_map(function ($r) { return (float) $r['total']; }, $list); $n = count($tot); $avg = $n ? array_sum($tot) / $n : 0;
        $pass = $mx * 50 / 150; $np = count(array_filter($tot, function ($x) use ($pass) { return $x >= $pass; })); ?>
  <section class="xlr">
    <h3><?php echo esc_html($t['title']); ?></h3>
    <div class="xlv-kp">
      <div><b><?php echo (int) $n; ?></b><span>जाँची कॉपियाँ (<?php echo count(array_filter($list, function ($r) { return $r['status'] === 'released'; })); ?> जारी)</span></div>
      <div><b><?php echo esc_html(round($avg, 1)); ?></b><span>औसत / <?php echo esc_html($mx); ?></span></div>
      <div><b><?php echo esc_html(max($tot)); ?></b><span>सबसे ज़्यादा</span></div>
      <div><b><?php echo esc_html(min($tot)); ?></b><span>सबसे कम</span></div>
      <div><b><?php echo (int) $np; ?></b><span><?php echo esc_html(round($pass, 1)); ?> या ज़्यादा</span></div>
    </div>
    <div class="xlr-secs"><?php foreach ($t['sections'] as $s): $ms = []; foreach ($list as $r) { $m = eh_mns_json($r['marks'])[$s['k']]['m'] ?? null; if ($m !== null) $ms[] = (float) $m; }
        $a = $ms ? array_sum($ms) / count($ms) : 0; ?>
      <div class="xlr-sec"><b><?php echo esc_html($s['name']); ?></b><span><i style="width:<?php echo (int) round(100 * $a / max(1, (float) $s['marks'])); ?>%"></i></span><small><?php echo esc_html(round($a, 1) . ' / ' . (float) $s['marks']); ?> औसत</small></div>
    <?php endforeach; ?></div>
    <div class="xlv-scroll"><table class="xlv-t"><thead><tr><th>#</th><th>विद्यार्थी</th><?php foreach ($t['sections'] as $s) echo '<th>' . esc_html(eh_mns_sec_short(strtoupper($s['k']))) . '</th>'; ?><th>कुल</th><th>स्थिति</th></tr></thead><tbody>
    <?php foreach (array_slice($list, 0, 100) as $i => $r): $u = get_userdata((int) $r['uid']); $m = eh_mns_json($r['marks']); ?>
      <tr><td><?php echo $i + 1; ?></td><td><a href="<?php echo esc_url(add_query_arg('c', (int) $r['id'], eh_xla_url('check'))); ?>"><?php echo esc_html($u ? $u->display_name : '-'); ?></a><small><?php echo esc_html($u ? $u->user_email : ''); ?></small></td>
        <?php foreach ($t['sections'] as $s) { $x = $m[$s['k']]['m'] ?? null; echo '<td>' . ($x === null ? '-' : esc_html($x)) . '</td>'; } ?>
        <td><b><?php echo esc_html((float) $r['total']); ?></b></td><td><?php echo $r['status'] === 'released' ? 'जारी' : 'छिपा'; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </section>
<?php endforeach; endif;
