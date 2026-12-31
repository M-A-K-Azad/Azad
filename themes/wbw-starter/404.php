<?php
get_header();
?>
<main id="primary" class="site-main">
	<h1><?php esc_html_e( 'Page not found', 'wbw-starter' ); ?></h1>
	<p><?php esc_html_e( 'The page you are looking for does not exist. Try searching:', 'wbw-starter' ); ?></p>
	<?php get_search_form(); ?>
	<h2><?php esc_html_e( 'Latest posts', 'wbw-starter' ); ?></h2>
	<ul>
		<?php foreach ( get_posts( array( 'numberposts' => 6 ) ) as $wbw_p ) : ?>
			<li><a href="<?php echo esc_url( get_permalink( $wbw_p ) ); ?>"><?php echo esc_html( get_the_title( $wbw_p ) ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</main>
<?php
get_sidebar();
get_footer();
