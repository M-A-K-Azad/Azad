<?php
/**
 * A product page designed in Elementor, with the header and footer of the theme.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

if ( wp_is_block_theme() ) {
	// First the content, then the head, so that all styles are known in the head.
	ob_start();
	block_template_part( 'header' );
	$wbwew_head = ob_get_clean();
	$wbwew_main = WBWEW_Pages::html();
	ob_start();
	block_template_part( 'footer' );
	$wbwew_foot = ob_get_clean();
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
	<header class="wp-block-template-part"><?php echo $wbwew_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks. ?></header>
	<main id="main" class="wbwew-main"><?php echo $wbwew_main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor. ?></main>
	<footer class="wp-block-template-part"><?php echo $wbwew_foot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks. ?></footer>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header( 'shop' );
echo '<main id="main" class="wbwew-main">' . WBWEW_Pages::html() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
get_footer( 'shop' );
