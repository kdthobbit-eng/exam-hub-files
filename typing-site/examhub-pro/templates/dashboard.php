<?php
if (!is_user_logged_in()) { wp_safe_redirect(eh_login_page_url(home_url('/my-dashboard/'))); exit; }
$uid = get_current_user_id();
get_header(); ?>
<section class="wrap eh-section dh-wrap"><?php echo eh_dash_home($uid); ?></section>
<?php get_footer();
