<?php
/**
 * Main template (blog, archives, search fallback).
 */
get_header();
?>
<main id="primary" class="site-main">
	<?php wbw_starter_breadcrumbs(); ?>
	<?php if ( is_archive() || is_search() || ( is_home() && ! is_front_page() ) ) : ?>
		<header class="page-header">
			<h1 class="page-title">
				<?php
				if ( is_search() ) {
					/* translators: %s: search query */
					printf( esc_html__( 'Search results for: %s', 'wbw-starter' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
				} elseif ( is_archive() ) {
					echo wp_kses_post( get_the_archive_title() );
				} else {
					single_post_title();
				}
				?>
			</h1>
			<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
		</header>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry-card' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail( 'wbw-card' ); ?></a>
				<?php endif; ?>
				<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php wbw_starter_posted_on(); ?>
				<div class="entry-summary"><?php the_excerpt(); ?></div>
				<a class="read-more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more →', 'wbw-starter' ); ?></a>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found. Try a search:', 'wbw-starter' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</main>
<?php
get_sidebar();
get_footer();
