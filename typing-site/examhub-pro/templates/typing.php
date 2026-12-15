<?php get_header();
$slug = get_query_var('eh_slug');
if ($slug === 'demo') {
    $l = (isset($_GET['lang']) && $_GET['lang'] === 'hi') ? 'hi' : 'en';
    $eh_exam = ['slug' => 'demo', 'name' => $l === 'hi' ? 'Demo Hindi Typing' : 'Demo English Typing', 'lang' => $l, 'unit' => 'words', 'target' => $l === 'hi' ? 250 : 300, 'minutes' => 5, 'cat' => 'other', 'allowed' => (float) eh_opt('allowed_error'), 'retype' => false];
} else { $eh_exam = eh_exam($slug); if (in_array($eh_exam['lang'], ['mr', 'or'], true)) $eh_exam['lang'] = 'en'; }
$eh_cfg = [];
/* 3284 Full Exam: English first, then Hindi on its own (?full=1 English, ?full=2 Hindi, &fs = set number, &kb = Hindi keyboard) */
$eh_full = (int) ($_GET['full'] ?? 0);
if (in_array($eh_full, [1, 2], true) && $slug === ($eh_full === 1 ? 'upsssc-assistants-english-typing-test' : 'upsssc-assistants-hindi-typing-test')) {
    $fl = $eh_full === 1 ? 'en' : 'hi';
    $fp = array_values(array_filter(eh_passages($fl), function ($p) { return ($p['day'] ?? '') === 'full3284'; }));
    if ($fp) {
        $fs = max(1, min(count($fp), (int) ($_GET['fs'] ?? 1)));
        $seq = array_merge(array_slice($fp, $fs - 1), array_slice($fp, 0, $fs - 1));
        $fkb = in_array($_GET['kb'] ?? '', ['krutidev', 'inscript'], true) ? $_GET['kb'] : 'krutidev';
        $eh_exam['name'] = 'UPSSSC 3284 Full Exam · ' . ($fl === 'en' ? 'Part 1 English' : 'Part 2 Hindi');
        $eh_cfg = ['fixedPassage' => $seq[0]['id'], 'passages' => $seq, 'lockTime' => true, 'full' => $eh_full, 'fullSet' => $fs, 'fullKb' => $fkb,
            'fullCount' => count($fp), 'fullFirst' => home_url('/typing/upsssc-assistants-english-typing-test/'), 'fullNext' => add_query_arg(['full' => 2, 'fs' => $fs, 'kb' => $fkb], home_url('/typing/upsssc-assistants-hindi-typing-test/'))];
        if ($eh_full === 2) $eh_cfg['layout'] = $fkb;
    }
}
/* AHC Mains (?mains=<attempt>): that test's own passage, time locked; the result is linked back to the Mains attempt */
if (!empty($_GET['mains']) && function_exists('eh_mns_typing_cfg')) {
    $eh_mcfg = eh_mns_typing_cfg((int) $_GET['mains'], $slug);
    if ($eh_mcfg) { $eh_cfg = $eh_mcfg; $eh_exam['name'] = 'AHC Mains · ' . $eh_mcfg['mainsTitle'] . ' · Stage-III Typing Test'; }
}
?>
<section class="eh-page-head slim"><div class="wrap">
  <h1><?php echo esc_html($eh_exam['name']); ?><?php echo ($slug === 'demo' || stripos($eh_exam['name'], 'test') !== false) ? '' : ' — Typing Test'; ?></h1>
  <?php if ($slug === 'demo'): ?><p class="eh-switch"><a class="<?php echo $eh_exam['lang'] === 'en' ? 'on' : ''; ?>" href="<?php echo esc_url(home_url('/demo-typing/')); ?>">English</a><a class="<?php echo $eh_exam['lang'] === 'hi' ? 'on' : ''; ?>" href="<?php echo esc_url(home_url('/demo-typing/?lang=hi')); ?>">Hindi</a></p><?php endif; ?>
</div></section>
<section class="wrap eh-section"><?php if (!is_user_logged_in()): $eh_back = home_url($_SERVER['REQUEST_URI'] ?? '/'); /* every typing test needs an account: no guest typing */ ?>
  <div class="eh-panel eh-live-lock"><span class="eh-live-lock-ic">🔒</span>
    <h2>Log in to start the typing test</h2>
    <p class="muted">Typing tests are free. Log in once, and every result is saved to your account with your speed, mistakes and rank.<br>टाइपिंग टेस्ट देने के लिए लॉगिन करें। टेस्ट फ्री है।</p>
    <div class="eh-live-lock-btns"><a class="btn dark" href="<?php echo esc_url(eh_login_page_url($eh_back)); ?>">Log in →</a>
    <a class="btn ghost" href="<?php echo esc_url(add_query_arg('redirect_to', rawurlencode($eh_back), eh_signup_page_url())); ?>">New user? Sign up</a></div>
  </div>
<?php else: include __DIR__ . '/_test-ui.php'; if (!empty($eh_cfg['mains'])) wp_add_inline_script('eh-typing', eh_mns_typing_js(), 'after'); endif; ?></section>
<?php get_footer();
