<?php get_header(); $exams = eh_ja_first(eh_exams()); $att = eh_attempt_counts(); ?>
<section class="eh-page-head"><div class="wrap">
  <h1>All Typing Exams</h1><p class="muted"><?php echo count($exams); ?> exams. Pick yours and start a test.</p>
</div></section>
<section class="wrap eh-section">
  <?php $hcx = 'allahabad-high-court-ro-aro-english-typing-ahc'; /* 3284 band hidden 15 Dec 2026 (exam over); the 3284 set still opens at /live-typing/?set=3284 */ ?>
  <div class="eh-hc-band"><div><b>⚖️ इलाहाबाद हाईकोर्ट RO/ARO टाइपिंग 2026</b><span>विज्ञापन: कंप्यूटर पर English टाइपिंग कम से कम 25 WPM · 20 मिनट का टेस्ट · एग्जाम जैसी स्क्रीन, तुरंत रिजल्ट</span></div><a class="go" href="<?php echo esc_url(home_url('/typing/' . $hcx . '/')); ?>">अभी टाइप करें →</a><a class="go alt" href="<?php echo esc_url(home_url('/exam/' . $hcx . '/')); ?>">नियम और टॉप रिजल्ट →</a></div>
  <div class="eh-filters">
    <input id="eh-exam-search" type="search" placeholder="Search exams… e.g. SSC, High Court, UPSSSC" autocomplete="off">
    <select id="eh-f-cat"><option value="">All Category</option><?php foreach (['court', 'central', 'central-org', 'state'] as $c) echo '<option value="' . $c . '">' . esc_html(eh_cat_label($c)) . '</option>'; ?></select>
    <select id="eh-f-lang"><option value="">All Language</option><option value="en">English</option><option value="hi">Hindi</option><option value="mr">Marathi</option><option value="or">Odia</option></select>
    <span class="muted"><b id="eh-count"><?php echo count($exams); ?></b> exams</span>
  </div>
  <div class="eh-quick">
    <?php foreach (['HC RO/ARO', 'AHC', 'AIIMS', 'BSF', 'Bombay', 'Delhi High Court', 'KVS', 'CPCT', 'NTPC', 'PHHC', 'RSSB', 'SCI', 'SSC CGL', 'SSC CHSL', 'UP Police', 'UPSSSC', 'DSSSB'] as $k) echo '<button type="button" data-q="' . esc_attr(strtolower($k)) . '">' . esc_html($k) . '</button>'; ?>
  </div>
  <div class="eh-grid"><?php foreach ($exams as $e) echo eh_exam_card($e, $att[$e['slug']] ?? 0); ?></div>
</section>
<?php get_footer();
