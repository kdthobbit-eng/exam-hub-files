<?php
/* Admin Panel: copy checking desk for one Mains copy (/xl-admin/?t=check&c=ID). Included from templates/xl-admin.php.
 * Left: the copy's pages, section by section; "निशान लगाएँ" opens the page in the marker (assets/eh-xlk.js), the marked page is saved next to the original.
 * Right: marks, comments, guidance. "Save" keeps everything hidden; only "रिज़ल्ट जारी करें" shows marks, marked pages and guidance to the student. */
if (!defined('ABSPATH')) exit;
$r = eh_mns_row((int) $_GET['c']);
$back = eh_xla_url('check');
if (!$r) { echo '<p class="xla-empty">यह कॉपी नहीं मिली। <a href="' . esc_url($back) . '">← जाँच की सूची</a></p>'; return; }
$r = eh_mns_tick($r);
$ts = eh_mns_test($r['test']); $u = get_userdata((int) $r['uid']);
$mk = eh_mns_json($r['marks']); $dr = eh_mns_json($r['draft']); $use = $mk ?: $dr; $fromDraft = !$mk && $dr;
$files = eh_mns_files($r); $can = in_array($r['status'], ['submitted', 'released'], true);
$ann = eh_mns_ann($r); $annU = []; foreach ($ann as $k => $a) $annU[(string) $k] = eh_mns_ann_url($r, (string) $k);
$max = 0; foreach (eh_mns_sections($r) as $s) $max += (float) $s['marks'];
global $wpdb; $tb = eh_mns_table();
$nx = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $tb WHERE status='submitted' AND id<>%d AND marks='' ORDER BY submitted ASC LIMIT 1", (int) $r['id']));
$sv = sanitize_key($_GET['saved'] ?? '');
$chips = ['अच्छा उत्तर, बिंदु साफ़ हैं', 'लिखावट सुधारें', 'शब्द सीमा का ध्यान रखें', 'मुख्य बिंदु छूट गए', 'वर्तनी और व्याकरण की गलतियाँ', 'उदाहरण और तथ्य जोड़ें', 'प्रस्तावना और निष्कर्ष कमज़ोर', 'प्रश्न ध्यान से पढ़ें'];
$gchips = ['हर दिन एक निबंध 45 मिनट में लिखें', 'प्रेसी में मूल लेख का एक तिहाई रखें', 'उत्तर बिंदुओं में लिखें, शीर्षक दें', 'मॉडल उत्तर से अपना उत्तर मिलाएँ', 'हर हफ़्ते एक पूरा टेस्ट समय में दें', 'अनुवाद में शब्दशः नहीं, भाव रखें'];
$pg = function ($i, $f) use ($r, $annU) {
    $url = eh_mns_file_url($r, $i); $img = strpos($f['t'], 'image/') === 0; $k = (string) $i;
    if (!$img): /* a PDF: eh-xlk.js draws each of its pages with its own marker button */
        $pa = []; foreach ($annU as $ak => $au) if (strpos($ak, $i . '-') === 0) $pa[$ak] = $au; ?>
    <div class="xlk-pdf" data-pdf="<?php echo esc_url($url); ?>" data-i="<?php echo (int) $i; ?>" data-ann="<?php echo esc_attr(wp_json_encode((object) $pa)); ?>">
      <p class="xlk-pdfh"><b><?php echo $i + 1; ?>. PDF</b> · <?php echo esc_html(size_format($f['s'])); ?> · <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">पूरा खोलें</a> · <a href="<?php echo esc_url(eh_mns_file_url($r, $i, true)); ?>">डाउनलोड</a></p>
      <div class="xlk-pages"><p class="xla-muted xlk-load">PDF के पन्ने खुल रहे हैं…</p></div>
    </div>
    <?php return; endif; $has = isset($annU[$k]); ?>
    <figure class="xlk-pg<?php echo $has ? ' done' : ''; ?>" data-k="<?php echo esc_attr($k); ?>" data-src="<?php echo esc_url($url); ?>" data-ann="<?php echo $has ? esc_url($annU[$k]) : ''; ?>">
      <button type="button" class="xlk-open" data-xlk-open><img src="<?php echo esc_url($has ? $annU[$k] : $url); ?>" alt="पन्ना <?php echo $i + 1; ?>" loading="lazy"></button>
      <figcaption><b><?php echo $i + 1; ?></b><span class="xlk-ok">✓ जाँचा</span>
        <button type="button" class="xlk-btn" data-xlk-open>✏ निशान लगाएँ</button>
        <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">मूल</a></figcaption>
    </figure>
<?php };
$pages = function ($l) use ($pg) {
    $im = array_filter($l, function ($f) { return strpos($f['t'], 'image/') === 0; });
    if ($im) { echo '<div class="xlk-pages">'; foreach ($im as $i => $f) $pg($i, $f); echo '</div>'; }
    foreach ($l as $i => $f) if (!isset($im[$i])) $pg($i, $f);
};
$bys = eh_mns_files_by_sec($r); ?>
<div class="xlk" id="xlk" data-a="<?php echo (int) $r['id']; ?>">
  <div class="xlk-nav"><a href="<?php echo esc_url($back); ?>">← जाँच की सूची</a>
    <span><?php if ($nx) echo '<a href="' . esc_url(add_query_arg('c', $nx, $back)) . '">अगली बिना जाँची कॉपी →</a>'; ?></span></div>
  <?php if ($sv) echo '<p class="xla-ok">' . esc_html($sv === 'release' ? 'रिज़ल्ट जारी हो गया। विद्यार्थी को अब अंक, जाँचे पन्ने और गाइड दिखेंगे।' : ($sv === 'unrelease' ? 'रिज़ल्ट वापस ले लिया, विद्यार्थी को अब नहीं दिखेगा।' : 'सेव हो गया। विद्यार्थी को अभी नहीं दिखेगा।')) . '</p>'; ?>

  <header class="xlk-head">
    <div class="xlk-av"><?php echo esc_html(mb_strtoupper(mb_substr($u ? $u->display_name : '?', 0, 1))); ?></div>
    <div class="xlk-who"><h2><?php echo esc_html($u ? $u->display_name : '-'); ?> <small>#<?php echo (int) $r['id']; ?></small></h2>
      <p><?php echo esc_html(($ts['title'] ?? $r['test']) . ' · ' . (eh_mns_modes()[$r['mode']] ?? $r['mode']) . ($u ? ' · ' . $u->user_email : '')); ?></p></div>
    <div class="xlk-meta">
      <span class="xla-tag <?php echo $r['status'] === 'released' ? 'ok' : ''; ?>"><?php echo esc_html(eh_mns_status_label($r)); ?></span>
      <small>जमा: <?php echo $r['submitted'] ? esc_html(wp_date('d M, h:i A', (int) $r['submitted'])) : '-'; ?> · पन्ने <?php echo count($files); ?> · जाँचे <b id="xlk-n"><?php echo count($ann); ?></b></small>
      <?php if ((int) $r['typing_rid']) echo '<small>टाइपिंग ' . (int) $r['typing_net'] . ' WPM · ' . esc_html((float) $r['typing_acc']) . '% सटीक</small>'; ?>
    </div>
  </header>

  <div class="xlk-grid">
    <div class="xlk-left">
      <?php if (!$files) echo '<p class="xla-empty">इस कॉपी में कोई फ़ाइल नहीं है।</p>'; ?>
      <?php if ($bys['']) { echo '<h3 class="xlk-sh">बिना खण्ड वाले पन्ने <small>' . count($bys['']) . '</small></h3>'; $pages($bys['']); } ?>
      <?php foreach (eh_mns_sections($r) as $s): $kk = strtoupper($s['k']); if (empty($bys[$kk])) continue; ?>
        <h3 class="xlk-sh" id="xlk-s-<?php echo esc_attr($kk); ?>"><?php echo esc_html($s['name']); ?> <small><?php echo count($bys[$kk]); ?> फ़ाइल</small></h3>
        <?php $pages($bys[$kk]); ?>
      <?php endforeach; ?>
      <?php if ($files) echo '<p class="xla-muted xlk-tip">पन्ने पर दबाएँ: लाल पेन से गलती घेरें, पीले से ज़रूरी बात रंगें, ✓ ✗ के ठप्पे लगाएँ, कहीं भी लिखें। "सेव करें" दबाने पर जाँचा पन्ना यहीं जुड़ जाता है। विद्यार्थी को यह रिज़ल्ट जारी होने के बाद ही दिखता है।</p>'; ?>
    </div>

    <div class="xlk-right">
    <?php if (!$can): ?>
      <div class="xla-card"><p class="xla-muted">यह कॉपी अभी जमा नहीं हुई (<?php echo esc_html(eh_mns_status_label($r)); ?>), इसलिए अंक नहीं दिए जा सकते।</p></div>
    <?php else: ?>
    <form method="post" class="xlk-form" id="xlc-form"><?php wp_nonce_field('eh_xla_set'); ?><input type="hidden" name="xla" value="mark"><input type="hidden" name="t" value="check"><input type="hidden" name="a" value="<?php echo (int) $r['id']; ?>">
      <div class="xlk-total"><span>कुल अंक</span><b><i id="xlc-sum">0</i> / <?php echo esc_html($max); ?></b>
        <?php if ($fromDraft) echo '<em class="xla-tag">ड्राफ़्ट से भरा है, जाँचकर सेव करें</em>'; ?></div>
      <?php foreach (eh_mns_sections($r) as $s): $v = $use[$s['k']] ?? []; $kk = strtoupper($s['k']); ?>
      <div class="xlk-sec">
        <div class="xlk-sec-h"><a href="#xlk-s-<?php echo esc_attr($kk); ?>"><?php echo esc_html($s['name']); ?></a>
          <label><input type="number" inputmode="decimal" step="0.5" min="0" max="<?php echo (float) $s['marks']; ?>" name="mk[<?php echo esc_attr($s['k']); ?>][m]" value="<?php echo isset($v['m']) && $v['m'] !== null ? esc_attr($v['m']) : ''; ?>" data-xlc-m> / <?php echo (float) $s['marks']; ?></label></div>
        <textarea name="mk[<?php echo esc_attr($s['k']); ?>][c]" rows="2" placeholder="इस खण्ड पर टिप्पणी"><?php echo esc_textarea($v['c'] ?? ''); ?></textarea>
        <div class="xlk-chips"><?php foreach ($chips as $ch) echo '<button type="button" data-chip>' . esc_html($ch) . '</button>'; ?></div>
        <details><summary>प्रश्न और मॉडल उत्तर</summary><div class="xlc-q"><?php echo wp_kses_post($s['q']); ?><hr><?php echo wp_kses_post($s['model']); ?></div></details>
      </div>
      <?php endforeach; ?>
      <div class="xlk-sec xlk-g"><b>कैसे सुधारें (विद्यार्थी के लिए गाइड)</b>
        <textarea name="mk[G]" rows="4" placeholder="आगे क्या करें: रोज़ का अभ्यास, कौन सा खण्ड पहले सुधारें, कितने समय में लिखें"><?php echo esc_textarea($use['G'] ?? ''); ?></textarea>
        <div class="xlk-chips"><?php foreach ($gchips as $ch) echo '<button type="button" data-chip>' . esc_html($ch) . '</button>'; ?></div></div>
      <div class="xlk-sec"><b>पूरी कॉपी पर राय</b><textarea name="mk[F]" rows="3" placeholder="लिखावट, प्रस्तुति, समय"><?php echo esc_textarea($use['F'] ?? ''); ?></textarea></div>
      <div class="xlk-bar">
        <button class="mn-btn mn-btn-o" name="go" value="save">सेव करें (छिपा रहेगा)</button>
        <button class="mn-btn" name="go" value="release" data-xlc-rel>रिज़ल्ट जारी करें</button>
        <?php if ($r['status'] === 'released') echo '<button class="mn-btn mn-btn-o" name="go" value="unrelease">रिज़ल्ट वापस लें</button>'; ?>
      </div>
    </form>
    <?php endif; ?>
    </div>
  </div>
</div>

<div class="xlk-ed" id="xlk-ed" hidden>
  <div class="xlk-tb">
    <div class="xlk-tools">
      <button type="button" data-t="pen" class="on">✎ पेन</button>
      <button type="button" data-t="hl">▮ हाइलाइट</button>
      <button type="button" data-t="tick" title="सही">✓</button>
      <button type="button" data-t="cross" title="गलत">✗</button>
      <button type="button" data-t="text">T लिखें</button>
      <span class="xlk-cols"><button type="button" data-c="#d62718" class="on" style="--c:#d62718" title="लाल"></button><button type="button" data-c="#0f8a4f" style="--c:#0f8a4f" title="हरा"></button><button type="button" data-c="#1d4ed8" style="--c:#1d4ed8" title="नीला"></button></span>
    </div>
    <div class="xlk-tools">
      <button type="button" data-a="undo">↶ वापस</button>
      <button type="button" data-a="rot">⟳ घुमाएँ</button>
      <button type="button" data-a="zo" title="छोटा">−</button><button type="button" data-a="fit">पूरा</button><button type="button" data-a="zi" title="बड़ा">+</button>
      <button type="button" data-a="orig" title="सब निशान हटाकर मूल पन्ने से शुरू">मूल से</button>
    </div>
    <div class="xlk-tools xlk-end">
      <span class="xlk-msg" id="xlk-msg"></span>
      <button type="button" data-a="close">बंद करें</button>
      <button type="button" data-a="save" class="xlk-save">सेव करें</button>
    </div>
  </div>
  <div class="xlk-stage" id="xlk-stage"><canvas id="xlk-cv"></canvas></div>
</div>
