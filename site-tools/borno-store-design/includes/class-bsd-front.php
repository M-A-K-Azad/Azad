<?php
/** Puts the Elementor layouts and the styles on the site. @package Borno_Store_Design */

defined( 'ABSPATH' ) || exit;

class BSD_Front {

	public static function init() {
		add_filter( 'pre_render_block', array( __CLASS__, 'parts' ), 10, 2 );
		add_filter( 'render_block_core/group', array( __CLASS__, 'blog_band' ), 10, 2 );
		add_filter( 'render_block_core/post-date', array( __CLASS__, 'date' ), 10, 3 );
		add_filter( 'wp_theme_json_data_user', array( __CLASS__, 'theme_json' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 1000 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'template_include', array( __CLASS__, 'editor_canvas' ), 999 );
		// Elementor's editor and its preview need the same look, whichever design visitors see.
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'styles' ) );
	}

	/** The header, footer and blog intro open in the editor on an empty page. */
	public static function editor_canvas( $template ) {
		$canvas = ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
		return isset( $_GET['elementor-preview'] ) && is_singular( 'elementor_library' ) && BSD_Switch::is_on() && is_file( $canvas ) ? $canvas : $template; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function on() {
		return ! is_admin() && BSD_Switch::is_on();
	}

	/** An Elementor layout, with its own CSS. */
	private static function layout( $key ) {
		$id = BSD_Layouts::id( $key );
		return $id ? \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true ) : '';
	}

	/** Replaces the header and footer. When a layout is empty, the old one stays. */
	public static function parts( $html, $block ) {
		if ( null !== $html || 'core/template-part' !== $block['blockName'] || ! self::on() ) {
			return $html;
		}
		$slug = isset( $block['attrs']['slug'] ) ? $block['attrs']['slug'] : '';
		if ( 'checkout-header' === $slug ) {
			return '<header class="bsd bsd-checkout-header"><div>' . get_custom_logo() . '<a href="' . esc_url( wc_get_cart_url() ) . '">কার্টে ফিরুন</a></div></header>';
		}
		if ( 'header' !== $slug && 'footer' !== $slug ) {
			return $html;
		}
		$layout = self::layout( $slug );
		return $layout ? '<' . $slug . ' class="wp-block-template-part bsd bsd-' . $slug . '">' . $layout . '</' . $slug . '>' : $html;
	}

	/** The blog page gets the Elementor intro; category pages keep their title and get the topic links. */
	public static function blog_band( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		if ( false === strpos( $class, 'borno-blog-band' ) || ! self::on() ) {
			return $html;
		}
		if ( is_home() ) {
			$layout = self::layout( 'blog' );
			return $layout ? '<div class="bsd bsd-blog-intro">' . $layout . '</div>' : $html;
		}
		if ( is_category() || is_tag() || is_date() || is_author() ) {
			return preg_replace( '/<\/div>\s*$/', bsd_topics() . '</div>', $html );
		}
		return $html;
	}

	public static function date( $html, $block, $instance ) {
		if ( ! self::on() || empty( $instance->context['postId'] ) ) {
			return $html;
		}
		return preg_replace( '/(<time[^>]*>).*?(<\/time>)/su', '${1}' . bsd_date( $instance->context['postId'] ) . '${2}', $html );
	}

	/** Leaves out the old custom CSS and colours without deleting them. */
	public static function theme_json( $json ) {
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! self::on() ) {
			return $json;
		}
		$data   = $json->get_data();
		$family = "'Anek Bangla', 'Noto Sans Bengali', system-ui, sans-serif";
		$new    = array(
			'version'  => $data['version'],
			'settings' => isset( $data['settings'] ) ? $data['settings'] : array(),
			'styles'   => array(
				'color'      => array( 'background' => '#ffffff', 'text' => '#1c2433' ),
				'typography' => array( 'fontFamily' => $family, 'fontSize' => '17px', 'lineHeight' => '1.7', 'fontWeight' => '400', 'letterSpacing' => '0' ),
				'elements'   => array(
					'heading' => array( 'typography' => array( 'fontFamily' => $family, 'fontWeight' => '700', 'letterSpacing' => '0' ), 'color' => array( 'text' => '#0b2a66' ) ),
					'link'    => array( 'color' => array( 'text' => '#12419b' ) ),
				),
			),
		);
		return new WP_Theme_JSON_Data( $new, 'custom' );
	}

	public static function styles() {
		wp_enqueue_style( 'bsd', BSD_URL . 'assets/store.css', array(), BSD_VERSION );
	}

	public static function assets() {
		if ( ! self::on() ) {
			return;
		}
		self::styles();
		wp_dequeue_style( 'bornobd' ); // store.css styles the blog too.
		wp_enqueue_script( 'bsd', BSD_URL . 'assets/store.js', array(), BSD_VERSION, true );
		if ( wp_script_is( 'bsc', 'enqueued' ) ) {
			// Borno Smart Cart: same behaviour, Bangla labels and calm buttons.
			wp_add_inline_script( 'bsc', file_get_contents( BSD_DIR . 'assets/smart-cart.js' ), 'before' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	public static function head() {
		if ( self::on() ) {
			echo '<link rel="preload" href="' . esc_url( BSD_URL . 'fonts/anek-bangla-bengali-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	}

	public static function body_class( $classes ) {
		if ( self::on() ) {
			$classes[] = 'bsd-on';
			foreach ( array( 'header', 'footer' ) as $key ) {
				if ( is_singular( 'elementor_library' ) && get_queried_object_id() === BSD_Layouts::id( $key ) ) {
					array_push( $classes, 'bsd', 'bsd-' . $key ); // Editing the layout on its own.
				}
			}
			if ( is_page() ) {
				$classes[] = 'bsd-page-' . sanitize_html_class( get_queried_object()->post_name );
			}
		}
		return $classes;
	}
}

/** Links to the blog categories that have posts. */
function bsd_topics( $limit = 9 ) {
	$terms = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => $limit, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
	if ( ! $terms ) {
		return '';
	}
	$here = is_category() ? get_queried_object_id() : 0;
	$blog = get_permalink( get_option( 'page_for_posts' ) );
	$out  = '<li><a href="' . esc_url( $blog ) . '"' . ( is_home() ? ' aria-current="page"' : '' ) . '>সব লেখা</a></li>';
	foreach ( $terms as $term ) {
		$out .= '<li><a href="' . esc_url( get_category_link( $term ) ) . '"' . ( $here === $term->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $term->name ) . '</a></li>';
	}
	return '<nav class="bsd-topics" aria-label="ব্লগের বিষয়"><ul>' . $out . '</ul></nav>';
}
