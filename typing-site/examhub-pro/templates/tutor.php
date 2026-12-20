<?php /* XL Study Typing Tutor page (inc/tutor.php). Login only. */
get_header(); ?>
<section class="xt-top"><div class="wrap">
  <div class="hb-nav"><a class="hb-pill" href="<?php echo esc_url(is_user_logged_in() ? home_url('/my-dashboard/') : home_url('/')); ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg><?php echo is_user_logged_in() ? 'Dashboard' : 'Home'; ?></a><a class="hb-pill hb-pill-r" href="<?php echo esc_url(home_url('/exams/')); ?>">Typing Test</a></div>
  <div class="xt-hero">
    <div class="xt-hero-tx">
      <p class="xt-kick"><i></i>XL Study Typing Tutor</p>
      <h1>Learn touch typing, <em>key by key.</em></h1>
      <p class="xt-sub">English और हिंदी (Remington Gail, Krutidev, Mangal Inscript) — होम रो से पैराग्राफ और स्पीड टेस्ट तक। हर पाठ में उंगली का इशारा, कीबोर्ड पर अगली कुंजी, स्पीड और Accuracy।</p>
      <div class="xt-facts"><span><b>3</b> कोर्स</span><span><b>269</b> पाठ</span><span><b>41</b> चैप्टर</span><span><b>Free</b> लॉगिन के साथ</span></div>
    </div>
    <div class="xt-hero-kb" aria-hidden="true">
      <div class="xt-mk"><?php foreach (['QWERTYUIOP', 'ASDFGHJKL', 'ZXCVBNM'] as $ri => $row): ?><div class="xt-mkr r<?php echo $ri; ?>"><?php foreach (str_split($row) as $k) echo '<span' . (in_array($k, ['F', 'J'], true) ? ' class="hm"' : '') . '>' . $k . '</span>'; ?></div><?php endforeach; ?></div>
    </div>
  </div>
</div></section>
<section class="wrap eh-section xt-sec">
<?php if (!is_user_logged_in()): $eh_back = home_url('/' . EH_TUT_SLUG . '/'); ?>
  <div class="eh-panel eh-live-lock xt-lock"><span class="eh-live-lock-ic">🔒</span>
    <h2>Log in to use the Typing Tutor</h2>
    <p class="muted">Typing Tutor फ्री है। एक बार लॉगिन करें — आपके हर पाठ के स्टार, स्पीड और प्रगति आपके अकाउंट में सेव रहेंगे।</p>
    <div class="eh-live-lock-btns"><a class="btn dark" href="<?php echo esc_url(eh_login_page_url($eh_back)); ?>">Log in →</a>
    <a class="btn ghost" href="<?php echo esc_url(add_query_arg('redirect_to', rawurlencode($eh_back), eh_signup_page_url())); ?>">New user? Sign up</a></div>
    <ul class="xt-lock-list"><li><b>English</b> — 80 पाठ: Home row, Shift, Numbers, Symbols, Paragraphs</li><li><b>Remington Gail / Krutidev</b> — 96 पाठ: आधे अक्षर, बारहखड़ी, रेफ, संयुक्त अक्षर</li><li><b>Mangal Inscript</b> — 93 पाठ: हलंत, शॉर्टकट, नुक्ता, स्पीड टेस्ट</li></ul>
  </div>
<?php else: ?>
  <div id="xt-app" class="xt-app"><div class="xt-loading">Typing Tutor खुल रहा है…</div></div>
  <noscript><p>Typing Tutor के लिए JavaScript चालू करें।</p></noscript>
<?php endif; ?>
</section>
<?php get_footer();
