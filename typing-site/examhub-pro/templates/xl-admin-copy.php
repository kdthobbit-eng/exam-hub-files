<?php
/* Admin Panel: check one Mains copy (/xl-admin/?t=copies&c=ID). Included from templates/xl-admin.php.
 * Same save as WP admin (eh_mns_release). "Save" keeps marks hidden; only the release button shows them to the student. */
if (!defined('ABSPATH')) exit;
$r = eh_mns_row((int) $_GET['c']);
$back = eh_xla_url('copies');
if (!$r) { echo '<p class="xla-empty">यह कॉपी नहीं मिली। <a href="' . esc_url($back) . '">← सब कॉपियाँ</a></p>'; return; }
$r = eh_mns_tick($r);
$ts = eh_mns_test($r['test']); $u = get_userdata((int) $r['uid']);
$mk = eh_mns_json($r['marks']); $dr = eh_mns_json($r['draft']); $use = $mk ?: $dr; $fromDraft = !$mk && $dr;
$files = eh_mns_files($r); $can = in_array($r['status'], ['submitted', 'released'], true);
$max = 0; foreach (eh_mns_sections($r) as $s) $max += (float) $s['marks'];
global $wpdb; $nx = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . eh_mns_table() . " WHERE status='submitted' AND id<>%d ORDER BY submitted ASC LIMIT 1", (int) $r['id']));
$sv = sanitize_key($_GET['saved'] ?? ''); ?>
<div class="xlc">
  <p class="xlc-nav"><a href="<?php echo esc_url($back); ?>">← सब कॉपियाँ</a><?php if ($nx) echo '<a href="' . esc_url(add_query_arg('c', $nx, $back)) . '">अगली जाँच बाकी कॉपी →</a>'; ?></p>
  <?php if ($sv) echo '<p class="xla-ok">' . esc_html($sv === 'release' ? 'रिज़ल्ट जारी हो गया, विद्यार्थी को अब दिखेगा।' : ($sv === 'unrelease' ? 'रिज़ल्ट वापस ले लिया, विद्यार्थी को अब नहीं दिखेगा।' : 'अंक सेव हो गए। विद्यार्थी को अभी नहीं दिखेंगे।')) . '</p>'; ?>
  <div class="xlc-head">
    <div><h2>#<?php echo (int) $r['id']; ?> · <?php echo esc_html($u ? $u->display_name : '-'); ?></h2>
      <p><?php echo esc_html(($u ? $u->user_email . ' · ' : '') . ($ts['title'] ?? $r['test']) . ' · ' . (eh_mns_modes()[$r['mode']] ?? $r['mode'])); ?></p></div>
    <div class="xlc-st"><span class="xla-tag <?php echo $r['status'] === 'released' ? 'ok' : ''; ?>"><?php echo esc_html(eh_mns_status_label($r)); ?></span>
      <small>जमा: <?php echo $r['submitted'] ? esc_html(wp_date('d M, h:i A', (int) $r['submitted'])) : '-'; ?><?php if ((int) $r['typing_rid']) echo ' · टाइपिंग ' . (int) $r['typing_net'] . ' WPM, ' . esc_html((float) $r['typing_acc']) . '% सटीक'; ?></small></div>
  </div>

  <?php /* section-wise copy: each section's pages sit next to its marks; pages without a section (older copies) come first */
  $bys = eh_mns_files_by_sec($r);
  $pg = function ($i, $f) use ($r) { $url = eh_mns_file_url($r, $i); $img = strpos($f['t'], 'image/') === 0; ?>
    <figure class="xlc-pg">
      <?php if ($img): ?><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url($url); ?>" alt="पन्ना <?php echo $i + 1; ?>" loading="lazy"></a>
      <?php else: ?><object data="<?php echo esc_url($url); ?>" type="application/pdf"><p class="xla-muted">PDF यहाँ नहीं खुली, नीचे "पूरा खोलें" दबाएँ।</p></object><?php endif; ?>
      <figcaption><b><?php echo $i + 1; ?>. <?php echo $img ? 'फ़ोटो' : 'PDF'; ?></b> · <?php echo esc_html(size_format($f['s'])); ?>
        <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">पूरा खोलें</a> <a href="<?php echo esc_url(eh_mns_file_url($r, $i, true)); ?>">डाउनलोड</a></figcaption>
    </figure>
  <?php };
  $pages = function ($l) use ($pg) { echo '<div class="xlc-pages">'; foreach ($l as $i => $f) $pg($i, $f); echo '</div>'; }; ?>
  <h3 class="xlc-h">कॉपी के पन्ने (<?php echo count($files); ?>)<?php if (($sc = eh_mns_sec_count_txt($r)) !== '') echo ' <small class="xla-muted">' . esc_html($sc) . '</small>'; ?></h3>
  <?php if (!$files) echo '<p class="xla-empty">इस कॉपी में कोई फ़ाइल नहीं है।</p>'; ?>
  <?php if ($bys['']) { echo '<p class="xla-muted">इन पन्नों पर खण्ड नहीं चुना गया था:</p>'; $pages($bys['']); } ?>
  <?php if (!$can) foreach (eh_mns_sections($r) as $s) { $k = strtoupper($s['k']); if (empty($bys[$k])) continue; echo '<h4 class="xlc-sech">' . esc_html($s['name']) . ' · ' . count($bys[$k]) . ' पन्ने</h4>'; $pages($bys[$k]); } ?>

  <?php if (!$can): ?>
    <p class="xla-muted">यह कॉपी अभी जमा नहीं हुई (<?php echo esc_html(eh_mns_status_label($r)); ?>), इसलिए अंक नहीं दिए जा सकते।</p>
  <?php else: ?>
  <form method="post" class="xlc-form" id="xlc-form"><?php wp_nonce_field('eh_xla_set'); ?><input type="hidden" name="xla" value="mark"><input type="hidden" name="t" value="copies"><input type="hidden" name="a" value="<?php echo (int) $r['id']; ?>">
    <h3 class="xlc-h">अंक और टिप्पणी <?php if ($fromDraft) echo '<span class="xla-tag">ड्राफ़्ट से भरा है, जाँचकर सेव करें</span>'; ?></h3>
    <?php foreach (eh_mns_sections($r) as $s): $v = $use[$s['k']] ?? []; ?>
    <div class="xlc-sec">
      <div class="xlc-sh"><b><?php echo esc_html($s['name']); ?></b>
        <label><input type="number" inputmode="decimal" step="0.5" min="0" max="<?php echo (float) $s['marks']; ?>" name="mk[<?php echo esc_attr($s['k']); ?>][m]" value="<?php echo isset($v['m']) && $v['m'] !== null ? esc_attr($v['m']) : ''; ?>" data-xlc-m> / <?php echo (float) $s['marks']; ?></label></div>
      <?php $kk = strtoupper($s['k']); if (!empty($bys[$kk])) $pages($bys[$kk]); elseif ($files && !$bys['']) echo '<p class="xla-muted">इस खण्ड के पन्ने नहीं चढ़ाए गए।</p>'; ?>
      <textarea name="mk[<?php echo esc_attr($s['k']); ?>][c]" rows="3" placeholder="इस खण्ड पर टिप्पणी (विद्यार्थी को रिज़ल्ट के साथ दिखेगी)"><?php echo esc_textarea($v['c'] ?? ''); ?></textarea>
      <details><summary>प्रश्न और मॉडल उत्तर देखें</summary><div class="xlc-q"><?php echo wp_kses_post($s['q']); ?><hr><?php echo wp_kses_post($s['model']); ?></div></details>
    </div>
    <?php endforeach; ?>
    <div class="xlc-sec"><b>पूरी कॉपी पर राय</b><textarea name="mk[F]" rows="4" placeholder="लिखावट, प्रस्तुति, क्या सुधारें"><?php echo esc_textarea($use['F'] ?? ''); ?></textarea></div>
    <div class="xlc-bar">
      <p>कुल: <b id="xlc-sum">0</b> / <?php echo esc_html($max); ?></p>
      <button class="mn-btn mn-btn-o" name="go" value="save">सेव करें (विद्यार्थी को नहीं दिखेगा)</button>
      <button class="mn-btn" name="go" value="release" data-xlc-rel>रिज़ल्ट जारी करें</button>
      <?php if ($r['status'] === 'released') echo '<button class="mn-btn mn-btn-o" name="go" value="unrelease">रिज़ल्ट वापस लें</button>'; ?>
    </div>
  </form>
  <?php endif; ?>
</div>
