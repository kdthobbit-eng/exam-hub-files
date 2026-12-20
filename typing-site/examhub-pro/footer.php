</main>
<section class="eh-cta-strip">
  <div class="wrap">
    <div><h3>Get exam updates first</h3><p>Join us on Telegram for exam notices, new batches, free PDFs and typing tips.</p></div>
    <?php echo eh_tg_buttons(); ?>
  </div>
</section>
<footer class="eh-footer hf">
  <div class="wrap hf-panel">
    <div class="hf-brand">
      <a class="eh-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo eh_logo(); ?></a>
      <p class="hf-tag">नौकरी लगने से पहले का घर</p>
      <div class="hf-qr"><img class="eh-qr" src="<?php echo esc_url(EH_URI . '/assets/qr-site.svg'); ?>" width="84" height="84" alt="QR code — <?php echo esc_attr(wp_parse_url(home_url(), PHP_URL_HOST)); ?>" loading="lazy"><span>स्कैन करें<b><?php echo esc_html(wp_parse_url(home_url(), PHP_URL_HOST)); ?></b></span></div>
    </div>
    <div class="hf-col"><h4>Typing</h4><ul>
      <li><a href="<?php echo esc_url(home_url('/exams/')); ?>">Exams</a></li>
      <li><a href="<?php echo esc_url(home_url('/live-typing/')); ?>">Live Typing</a></li>
      <li><a href="<?php echo esc_url(home_url('/typing-tutor/')); ?>">Typing Tutor</a></li>
      <li><a href="<?php echo esc_url(home_url('/demo-typing/')); ?>">Demo Typing</a></li>
      <li><a href="<?php echo esc_url(home_url('/download-passages/')); ?>">Passage PDF</a></li>
    </ul></div>
    <div class="hf-col"><h4>Results &amp; Help</h4><ul>
      <li><a href="<?php echo esc_url(home_url('/exam-based-result/')); ?>">Exam Based Result</a></li>
      <li><a href="<?php echo esc_url(home_url('/faqs/')); ?>">FAQs</a></li>
      <li><a href="<?php echo esc_url(home_url('/blog/')); ?>">Typing Tips (Blog)</a></li>
      <li><a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Contact us</a></li>
    </ul></div>
    <div class="hf-col hf-legal"><h4>Legal</h4><ul>
      <li><a href="<?php echo esc_url(home_url('/about-us/')); ?>">About us</a></li>
      <li><a href="<?php echo esc_url(home_url('/declaration/')); ?>">Declaration</a></li>
      <li><a href="<?php echo esc_url(home_url('/terms-of-service/')); ?>">Terms of service</a></li>
      <li><a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></li>
    </ul></div>
    <div class="hf-col hf-social"><h4>Social</h4>
      <p class="hf-note">सिर्फ़ एग्जाम और टाइपिंग अपडेट।</p>
      <div class="hf-pills">
        <a class="hf-pill hf-tg" href="<?php echo esc_url(eh_opt('tg_channel')); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M9.8 15.3 9.6 19c.4 0 .6-.2.8-.4l2-1.9 4.1 3c.8.4 1.3.2 1.5-.7l2.7-12.7c.3-1.1-.4-1.6-1.2-1.3L3.7 10.8c-1.1.4-1.1 1.1-.2 1.4l4.1 1.3 9.5-6c.4-.3.9-.1.6.2z"/></svg> Channel</a>
        <a class="hf-pill hf-tg" href="<?php echo esc_url(eh_opt('tg_group')); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M9.8 15.3 9.6 19c.4 0 .6-.2.8-.4l2-1.9 4.1 3c.8.4 1.3.2 1.5-.7l2.7-12.7c.3-1.1-.4-1.6-1.2-1.3L3.7 10.8c-1.1.4-1.1 1.1-.2 1.4l4.1 1.3 9.5-6c.4-.3.9-.1.6.2z"/></svg> Group</a>
        <a class="hf-pill hf-yt" href="<?php echo esc_url(eh_opt('youtube')); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8c1.6.4 7.8.4 7.8.4s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8zM10 15V9l5.2 3z"/></svg> YouTube</a>
        <a class="hf-pill hf-wa" href="<?php echo esc_url(eh_wa_url()); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.2-1.6-1.2-3s.8-2.2 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.3 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.7-.1l2 .9c.3.2.5.2.5.4.1.1.1.7-.1 1.3z"/></svg> WhatsApp</a>
      </div>
    </div>
  </div>
  <div class="wrap hf-bar"><span>© <?php echo wp_date('Y'); ?> <?php echo esc_html(eh_opt('brand')); ?> · <?php echo esc_html(wp_parse_url(home_url(), PHP_URL_HOST)); ?></span><span class="hf-free">100% Free</span></div>
  <button type="button" class="eh-totop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Back to top">↑</button>
</footer>

<?php wp_footer(); ?>
</body>
</html>
