<?php
/**
 * Footer.
 */
?>
</div><!-- .site-content -->
<footer class="site-footer">
	<div class="wbw-container">
		<?php if ( is_active_sidebar( 'footer-1' ) || is_active_sidebar( 'footer-2' ) || is_active_sidebar( 'footer-3' ) ) : ?>
			<div class="footer-widgets">
				<?php foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $wbw_area ) : ?>
					<div><?php dynamic_sidebar( $wbw_area ); ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav class="footer-menu" aria-label="<?php esc_attr_e( 'Footer', 'wbw-starter' ); ?>"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'depth' => 1 ) ); ?></nav>
		<?php endif; ?>
		<p>
			<?php
			$wbw_footer = get_theme_mod( 'wbw_footer_text', '' );
			if ( $wbw_footer ) {
				echo wp_kses_post( $wbw_footer );
			} else {
				echo '&copy; ' . esc_html( gmdate( 'Y' ) ) . ' ' . esc_html( get_bloginfo( 'name' ) );
			}
			?>
			· <?php esc_html_e( 'Theme:', 'wbw-starter' ); ?> <a href="https://webbuilderwordpress.com/wbw-starter-theme/">WBW Starter</a>
		</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
