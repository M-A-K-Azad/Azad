<?php
if ( ! is_active_sidebar( 'sidebar-1' ) || 'none' === get_theme_mod( 'wbw_layout', 'right' ) ) {
	return;
}
?>
<aside id="secondary" class="widget-area"><?php dynamic_sidebar( 'sidebar-1' ); ?></aside>
