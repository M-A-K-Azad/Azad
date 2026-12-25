<?php
/**
 * Location page. Copy to yourtheme/wbw/location.php to change it.
 *
 * Works with classic themes (header.php / footer.php) and block themes (header and footer template parts).
 *
 * @package WBWLocations
 */

defined( 'ABSPATH' ) || exit;

$wbwloc_term    = get_queried_object();
$wbwloc_content = WBWLOC_Front::landing( $wbwloc_term );

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
	$wbwloc_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$wbwloc_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'wbwloc-page' ); ?>>
	<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $wbwloc_header; // phpcs:ignore WordPress.Security.EscapeOutput ?>
<main id="wp--skip-link--target" class="wbwloc-main"><?php echo $wbwloc_content; // phpcs:ignore WordPress.Security.EscapeOutput ?></main>
	<?php echo $wbwloc_footer; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
?>
<main id="primary" class="site-main wbwloc-main"><?php echo $wbwloc_content; // phpcs:ignore WordPress.Security.EscapeOutput ?></main>
<?php
get_footer();
