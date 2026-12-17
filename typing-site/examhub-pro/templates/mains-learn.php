<?php
/* AHC Mains learning guides: /ahc-mains/learn/ (all guides) and /ahc-mains/learn/<slug>/ (one guide with contents, prev/next and its sectional tests).
 * Included from templates/mains.php before get_header. Text: data/learn/<slug>.html; list: eh_mns_learn_pages() in inc/mains-learn.php. */
if (!defined('ABSPATH')) exit;
$pages = eh_mns_learn_pages(); $slug = (string) get_query_var('eh_mns_l'); $g = $pages[$slug] ?? null;
$ar = '<svg class="mn-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$mi = function ($p) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>'; };
$keys = array_keys($pages); $i = $g ? array_search($slug, $keys, true) : -1;
get_header(); ?>
<div class="mn mn-ln">
<?php if (!$g): ?>
<section class="mn-hero mn-hero-s"><div class="mn-w">
  <p class="mn-crumb"><a href="<?php echo esc_url(eh_mns_url()); ?>">AHC Mains</a> / Learn</p>
  <h1>Learn the <em>Mains</em>, section by section</h1>
  <p class="mn-lead">Eight short guides written for the Allahabad High Court RO / ARO / CA Mains. Start with the pattern and rules, then read each section's guide before you take its tests.</p>
</div></section>
<section class="mn-sec"><div class="mn-w"><div class="mn-learn">
  <?php $n = 0; foreach ($pages as $k => $p): $n++; ?>
  <a class="mn-lc<?php echo $k === 'pattern' ? ' is-first' : ''; ?>" href="<?php echo esc_url(eh_mns_learn_url($k)); ?>"><span class="mn-mi"><?php echo $mi($p['ic']); ?></span><small><?php echo esc_html(sprintf('%02d · %s', $n, $p['k'])); ?></small><h3><?php echo esc_html($p['t']); ?></h3><p><?php echo esc_html($p['s']); ?></p><b>Read guide<?php echo $ar; ?></b></a>
  <?php endforeach; ?>
</div>
<?php $pdfs = function_exists('eh_mns_study_cards') ? eh_mns_study_cards() : ''; if ($pdfs): ?><h2 class="mn-pdfh2">Study material · PDF notes</h2><?php echo $pdfs; endif; ?>
</div></section>
<?php else: $html = eh_mns_learn_html($slug); $toc = eh_mns_learn_toc($html); $sec = $g['sec'] ?? ''; $sm = $sec ? eh_mns_secmeta()[$sec] : null;
$tests = $sec ? eh_mns_tests_kind('sec', $sec) : []; ?>
<section class="mn-hero mn-hero-s"><div class="mn-w">
  <p class="mn-crumb"><a href="<?php echo esc_url(eh_mns_url()); ?>">AHC Mains</a> / <a href="<?php echo esc_url(eh_mns_learn_url()); ?>">Learn</a> / <?php echo esc_html($g['k']); ?></p>
  <h1><?php echo esc_html($g['t']); ?></h1>
  <p class="mn-lead"><?php echo esc_html($g['s']); ?></p>
  <?php if ($sm): ?><ul class="mn-chips"><li><?php echo (int) $sm['marks']; ?> marks</li><li>Suggested time <?php echo (int) $sm['min']; ?> min</li><li><?php echo count($tests); ?> sectional tests</li></ul><?php endif; ?>
</div></section>
<section class="mn-sec"><div class="mn-w mn-lnw">
  <aside class="mn-toc"><p class="mn-tl-h">On this page</p><ol><?php foreach ($toc as $t) echo '<li><a href="#' . esc_attr($t[0]) . '">' . esc_html($t[1]) . '</a></li>'; ?></ol>
    <?php if ($sm): ?><a class="mn-btn mn-tocgo" href="<?php echo esc_url(eh_mns_url() . '?tab=' . $sec . '#tests'); ?>">Practise <?php echo esc_html($sm['label']); ?><?php echo $ar; ?></a><?php else: ?><a class="mn-btn mn-tocgo" href="<?php echo esc_url(eh_mns_url() . '#tests'); ?>">Go to tests<?php echo $ar; ?></a><?php endif; ?>
    <?php $sp = function_exists('eh_mns_study_for_learn') ? eh_mns_study_for_learn($slug) : null; if ($sp && is_user_logged_in() && eh_mns_access()): ?><a class="mn-btn mn-btn-o mn-tocgo mn-tocpdf" href="<?php echo esc_url(eh_mns_study_url($sp[0])); ?>" target="_blank" rel="noopener">PDF notes · <?php echo $sp[1]['p'] ? (int) $sp[1]['p'] . ' pages' : 'Read'; ?></a><?php endif; ?>
  </aside>
  <div class="mn-rdw">
  <div class="mn-rdp" id="mn-rdp"></div>
  <div class="mn-rdbar"><span><b><?php echo max(1, (int) round(str_word_count(wp_strip_all_tags($html)) / 200)); ?> min read</b> · <?php echo count($toc); ?> parts</span><span class="mn-rdfs" role="group" aria-label="Text size"><button type="button" data-fz="s" aria-label="Smaller text">A−</button><button type="button" data-fz="" aria-label="Normal text">A</button><button type="button" data-fz="l" aria-label="Larger text">A+</button><button type="button" data-fz="xl" aria-label="Largest text">A++</button></span></div>
  <article class="mn-art" id="mn-art">
    <?php $ru = $sec ? (eh_mns_sec_rules()[$sec] ?? null) : null; if ($ru): ?><div class="mn-glance"><p class="mn-k2">Exam rules at a glance</p><?php echo eh_mns_rule_html($ru); ?></div><?php endif; ?>
    <?php echo wp_kses_post($html); ?>
    <?php if ($sm && $tests): ?><div class="mn-artcta"><div><p class="mn-k2">Practise now</p><h3>Take a <?php echo esc_html($sm['label']); ?> sectional test</h3><p><?php echo (int) $sm['min']; ?> minutes, <?php echo (int) $sm['marks']; ?> marks, a model answer after you submit.</p></div><a class="mn-btn" href="<?php echo esc_url(eh_mns_url() . '?tab=' . $sec . '#tests'); ?>">See all <?php echo count($tests); ?> tests<?php echo $ar; ?></a></div><?php endif; ?>
    <nav class="mn-pn2">
      <?php if ($i > 0): $pk = $keys[$i - 1]; ?><a href="<?php echo esc_url(eh_mns_learn_url($pk)); ?>"><small>← Previous</small><b><?php echo esc_html($pages[$pk]['t']); ?></b></a><?php else: ?><span></span><?php endif; ?>
      <?php if ($i < count($keys) - 1): $nk = $keys[$i + 1]; ?><a class="nx" href="<?php echo esc_url(eh_mns_learn_url($nk)); ?>"><small>Next →</small><b><?php echo esc_html($pages[$nk]['t']); ?></b></a><?php endif; ?>
    </nav>
  </article>
  </div>
</div></section>
<?php endif; ?>
</div>
<?php get_footer();
