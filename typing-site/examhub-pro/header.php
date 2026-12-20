<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php $tick = eh_ticker_items(); if ($tick): ?>
<div class="eh-ticker" data-n="<?php echo count($tick); ?>">
  <div class="wrap eh-ticker-in">
    <button type="button" class="tk-prev" aria-label="Previous">‹</button><button type="button" class="tk-next" aria-label="Next">›</button>
    <div class="tk-items"><?php foreach ($tick as $i => $t): ?><a class="tk<?php echo $i ? '' : ' on'; ?>" href="<?php echo esc_url($t[1]); ?>"><span class="tk-n"><?php echo ($i + 1) . '/' . count($tick); ?>.</span> <?php echo esc_html($t[0]); ?> <b><?php echo esc_html($t[2]); ?></b></a><?php endforeach; ?></div>
  </div>
</div>
<?php endif; ?>
<?php
/* owner (17 Dec): floating rounded top bar + left slide-in side menu. Old header: branch backup/header-before-sidebar-2026-12-17 */
$xh_in = is_user_logged_in(); $xh_u = $xh_in ? wp_get_current_user() : null;
$xh_path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') . '/';
$xh_ic = function ($d) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>'; };
$xh_logo = '<img src="' . esc_url(EH_URI . '/assets/logo-mark-128.webp') . '" alt="" width="64" height="64"><span class="xh-name">' . eh_last_em(eh_brand_name()) . '</span>';
?>
<header class="xh<?php echo $xh_in ? ' xh-in' : ''; ?>">
  <div class="xh-bar">
    <button type="button" class="xh-side" data-xh-open aria-controls="xh-drawer" aria-expanded="false" aria-label="Menu"><?php echo $xh_ic('<rect x="3" y="4" width="18" height="16" rx="3.5"/><path d="M9.5 4v16M5.8 8h1.2M5.8 11h1.2"/>'); ?></button>
    <span class="xh-sep" aria-hidden="true"></span>
    <a class="xh-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(eh_opt('brand')); ?>"><?php echo $xh_logo; ?></a>
    <nav class="xh-pills" aria-label="Quick links">
      <a class="xh-pill xh-p-live" href="<?php echo esc_url(home_url('/mock-test/')); ?>"><i aria-hidden="true"></i><span>Live Mock</span></a>
      <a class="xh-pill xh-p-lt" href="<?php echo esc_url(home_url('/live-typing/')); ?>"><?php echo $xh_ic('<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/>'); ?><span>Live Typing</span></a>
      <a class="xh-pill xh-wide" href="<?php echo esc_url(home_url('/exams/')); ?>"><?php echo $xh_ic('<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>'); ?><span>Typing</span></a>
      <a class="xh-pill xh-wide" href="<?php echo esc_url(home_url('/typing-tutor/')); ?>"><?php echo $xh_ic('<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M7.5 14h5"/><path d="m15.5 9.5 2 2-2 2"/>'); ?><span>Typing Tutor</span></a>
      <a class="xh-pill xh-wide" href="<?php echo esc_url(home_url('/ahc-ro-aro-rank/')); ?>"><?php echo $xh_ic('<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>'); ?><span>HC RO/ARO Rank</span></a>
    </nav>
    <div class="xh-act">
      <?php if ($xh_in): ?>
        <a class="xh-ghost xh-wide" href="<?php echo esc_url(home_url('/my-dashboard/')); ?>">Dashboard</a>
        <button type="button" class="xh-av" data-xh-open aria-controls="xh-drawer" aria-expanded="false" aria-label="My account"><?php echo esc_html(eh_initials($xh_u->display_name)); ?></button>
      <?php else: ?>
        <a class="xh-ghost" href="<?php echo esc_url(eh_login_page_url()); ?>">Login</a>
        <a class="xh-solid xh-wide" href="<?php echo esc_url(eh_signup_page_url()); ?>">New User</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<div class="xh-drawer" id="xh-drawer" hidden>
  <div class="xh-scrim" data-xh-close></div>
  <aside class="xh-panel" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="xh-ph">
      <a class="xh-logo xh-logo-lg" href="<?php echo esc_url(home_url('/')); ?>"><?php echo $xh_logo; ?></a>
      <button type="button" class="xh-x" data-xh-close aria-label="Close">✕</button>
      <p class="xh-tag"><?php echo eh_opt('brand_sub') ? esc_html(eh_opt('brand_sub')) . ' · ' : ''; ?>नौकरी लगने से पहले का घर</p>
    </div>
    <p class="xh-lbl">Typing World</p>
    <div class="xh-tiles">
      <a class="xh-tile xh-t-en" href="<?php echo esc_url(home_url('/exams/?lang=en')); ?>"><b>A</b><span>English Typing</span></a>
      <a class="xh-tile xh-t-hi" href="<?php echo esc_url(home_url('/exams/?lang=hi')); ?>"><b>अ</b><span>हिंदी टाइपिंग</span></a>
      <a class="xh-tile xh-t-tt" href="<?php echo esc_url(home_url('/typing-tutor/')); ?>"><b>⌨</b><span>Typing Tutor <em>English + हिंदी</em></span></a>
    </div>
    <ul class="xh-list">
      <?php foreach (eh_side_items() as $it):
        $on = ($it[0] === '/' && is_front_page() && !$xh_in) || ($it[0] === '/?site=1' && is_front_page()) || ($it[0] !== '/' && strpos($it[0], '?') === false && strpos($it[0], '#') === false && $xh_path === $it[0]);
        echo '<li><a class="' . ($on ? 'on' : '') . ($it[2] ? ' xh-' . $it[2] : '') . '" href="' . esc_url(home_url($it[0])) . '"' . ($on ? ' aria-current="page"' : '') . '>' . eh_menu_icon($it[0]) . '<span class="xh-ml">' . esc_html($it[1]) . '</span>' . ($it[3] ? '<em class="xh-bd">' . esc_html($it[3]) . '</em>' : '') . '</a></li>';
      endforeach; ?>
    </ul>
    <div class="xh-foot">
      <div class="xh-soc">
        <a href="<?php echo esc_url(eh_opt('youtube')); ?>" target="_blank" rel="noopener" aria-label="YouTube" class="xh-yt"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M22.5 7.2a3 3 0 0 0-2.1-2.1C18.5 4.6 12 4.6 12 4.6s-6.5 0-8.4.5A3 3 0 0 0 1.5 7.2 31 31 0 0 0 1 12a31 31 0 0 0 .5 4.8 3 3 0 0 0 2.1 2.1c1.9.5 8.4.5 8.4.5s6.5 0 8.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 23 12a31 31 0 0 0-.5-4.8z"/><path fill="#fff" d="m9.8 15.1 5.4-3.1-5.4-3.1z"/></svg></a>
        <a href="<?php echo esc_url(eh_opt('tg_channel')); ?>" target="_blank" rel="noopener" aria-label="Telegram" class="xh-tg"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path fill="#fff" d="m5.6 11.7 11-4.3c.5-.2 1 .1.8.9l-1.9 8.8c-.1.6-.5.8-1 .5l-2.8-2.1-1.4 1.3c-.2.2-.3.3-.6.3l.2-2.9 5.2-4.7c.2-.2 0-.3-.3-.1l-6.4 4-2.8-.9c-.6-.2-.6-.6.1-.8z"/></svg></a>
        <a href="<?php echo esc_url(eh_wa_url()); ?>" target="_blank" rel="noopener" aria-label="WhatsApp" class="xh-wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5A10.4 10.4 0 0 0 3 17.1L1.6 22.4l5.4-1.4A10.4 10.4 0 1 0 12 1.5zm6.1 14.7c-.3.7-1.5 1.4-2.1 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.7-.6a13.3 13.3 0 0 1-5.1-4.5c-.4-.5-1.3-1.7-1.3-3.3s.8-2.3 1.1-2.7c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.2.5.1.7-.1l.9-1.1c.2-.3.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg></a>
      </div>
      <?php if ($xh_in): ?>
        <div class="xh-me">
          <span class="xh-av xh-av-lg" aria-hidden="true"><?php echo esc_html(eh_initials($xh_u->display_name)); ?></span>
          <div><b><?php echo esc_html($xh_u->display_name); ?></b><span><a href="<?php echo esc_url(admin_url('profile.php')); ?>">Edit Profile</a> · <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Logout</a></span></div>
        </div>
      <?php else: ?>
        <div class="xh-auth2">
          <a class="xh-signin" href="<?php echo esc_url(eh_login_page_url()); ?>"><?php echo $xh_ic('<path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>'); ?>Login</a>
          <a class="xh-signup" href="<?php echo esc_url(eh_signup_page_url()); ?>">New User</a>
        </div>
      <?php endif; ?>
    </div>
  </aside>
</div>
<main class="eh-main">
