<?php
/**
 * A post page designed in Elementor, with the header and footer of the theme.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

if ( wp_is_block_theme() ) {
	// First the content, then the head, so that all styles are known in the head.
	ob_start();
	block_template_part( 'header' );
	$wbwbw_head = ob_get_clean();
	$wbwbw_main = WBWBW_Pages::html();
	ob_start();
	block_template_part( 'footer' );
	$wbwbw_foot = ob_get_clean();
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<header class="wp-block-template-part"><?php echo $wbwbw_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks. ?></header>
	<main id="main" class="wbwbw-main"><?php echo $wbwbw_main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor. ?></main>
	<footer class="wp-block-template-part"><?php echo $wbwbw_foot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks. ?></footer>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
echo '<main id="main" class="wbwbw-main">' . WBWBW_Pages::html() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
get_footer();
