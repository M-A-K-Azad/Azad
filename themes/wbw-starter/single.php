<?php
/**
 * Single post.
 */
get_header();
?>
<main id="primary" class="site-main">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php wbw_starter_breadcrumbs(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="entry-header">
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<?php wbw_starter_posted_on(); ?>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="post-thumbnail"><?php the_post_thumbnail( 'post-thumbnail', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
			<?php if ( is_active_sidebar( 'before-content' ) ) : ?>
				<div class="wbw-ad-slot"><?php dynamic_sidebar( 'before-content' ); ?></div>
			<?php endif; ?>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'wbw-starter' ), 'after' => '</div>' ) );
				?>
			</div>
			<?php if ( is_active_sidebar( 'after-content' ) ) : ?>
				<div class="wbw-ad-slot"><?php dynamic_sidebar( 'after-content' ); ?></div>
			<?php endif; ?>
			<footer class="entry-footer">
				<?php the_tags( '<p class="entry-meta">' . esc_html__( 'Tags: ', 'wbw-starter' ), ', ', '</p>' ); ?>
				<?php wbw_starter_share(); ?>
				<?php wbw_starter_author_box(); ?>
			</footer>
		</article>
		<?php wbw_starter_related(); ?>
		<?php the_post_navigation( array( 'prev_text' => '← %title', 'next_text' => '%title →' ) ); ?>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	<?php endwhile; ?>
</main>
<?php
get_sidebar();
get_footer();
