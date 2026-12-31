<?php
/**
 * Plugin Name:       WBW Orbit Search – Animated Live Product Search
 * Plugin URI:        https://webbuilderwordpress.com/wbw-orbit-search-plugin/
 * Description:       A premium search bar with your own icons orbiting around it and live product suggestions with images and prices. Choose, upload and add as many orbit icons as you like. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           2.3.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       wbw-orbit-search
 * Requires at least: 5.8
 * Requires PHP:      7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WBWOS_VER', '2.3.0' );
define( 'WBWOS_SLUG', 'wbw-orbit-search' );
define( 'WBWOS_FILE', __FILE__ );
define( 'WBWOS_PATH', plugin_dir_path( __FILE__ ) );
define( 'WBWOS_URL', plugin_dir_url( __FILE__ ) );
define( 'WBWOS_OPT', 'wbwos_options' );

require_once WBWOS_PATH . 'inc/class-wbw-license-client.php';
require_once WBWOS_PATH . 'includes/icons.php';

WBW_License_Client::register(
	array(
		'slug' => WBWOS_SLUG,
		'name' => 'WBW Orbit Search',
		'type' => 'plugin',
	)
);

if ( is_admin() ) {
	require_once WBWOS_PATH . 'includes/admin.php';
}

/* ---------------------------------------------------------------------------
 * Options
 * ------------------------------------------------------------------------- */

function wbwos_defaults() {
	return array(
		'enabled'      => 'yes',
		'placement'    => 'auto',
		'orbit'        => 'yes',
		'icons'        => wbwos_default_icons(),
		'icon_size'    => 30,
		'speed'        => 24,
		'hints'        => "Search products…\nSearch notebooks…\nSearch pens & pencils…\nSearch A4 paper…",
		'button'       => 'Search',
		'popular_t'    => 'Popular searches',
		'popular'      => "Notebook\nPen\nFile\nClipboard\nA4 paper",
		'all_t'        => 'See all results',
		'none_t'       => 'No products found for “%s”. Try another word.',
		'error_t'      => 'Suggestions are not loading right now. Press the search button.',
		'per_page'     => 6,
		'max_width'    => 700,
		'c_btn1'       => '#4361ee',
		'c_btn2'       => '#7b4fe0',
		'c_ring'       => '#ff5d73,#ffb703,#2ec4b6,#4361ee,#a06cd5',
		'c_bg'         => '#ffffff',
		'c_text'       => '#1e2a4a',
		'font'         => 'inherit',
	);
}

function wbwos_opts() {
	$saved = get_option( WBWOS_OPT, array() );
	$o     = wp_parse_args( is_array( $saved ) ? $saved : array(), wbwos_defaults() );
	if ( ! is_array( $o['icons'] ) ) {
		$o['icons'] = wbwos_default_icons();
	}
	return $o;
}

function wbwos_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
}

function wbwos_licensed() {
	return WBW_License_Client::is_active( WBWOS_SLUG );
}

/* ---------------------------------------------------------------------------
 * Retire the older Borno versions so two search bars never show.
 * ------------------------------------------------------------------------- */

function wbwos_retire_old() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	foreach ( array( 'borno-orbit-search/borno-orbit-search.php', 'borno-premium-search/borno-premium-search.php' ) as $old ) {
		if ( is_plugin_active( $old ) ) {
			deactivate_plugins( $old, true );
		}
	}
}
register_activation_hook( __FILE__, 'wbwos_retire_old' );
add_action( 'admin_init', 'wbwos_retire_old' );

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=wbw-orbit-search' ) ) . '">' . esc_html__( 'Settings', 'wbw-orbit-search' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'options-general.php?page=wbw-orbit-search#how-to' ) ) . '">' . esc_html__( 'How to use', 'wbw-orbit-search' ) . '</a>'
		);
		return $links;
	}
);

/* ---------------------------------------------------------------------------
 * Front-end
 * ------------------------------------------------------------------------- */

function wbwos_active() {
	if ( defined( 'BPS_VER' ) || defined( 'BSO_VER' ) ) {
		return false; // An old Borno version is still loaded in this request.
	}
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return false;
	}
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	$o = wbwos_opts();
	return 'yes' === $o['enabled'] && wbwos_licensed();
}

function wbwos_woo() {
	return class_exists( 'WooCommerce' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! wbwos_active() ) {
			return;
		}
		$o = wbwos_opts();
		if ( 'hind' === $o['font'] ) {
			wp_enqueue_style( 'wbwos-fonts', 'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap', array(), null );
		} elseif ( 'poppins' === $o['font'] ) {
			wp_enqueue_style( 'wbwos-fonts', 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap', array(), null );
		}
		wp_enqueue_style( 'wbwos', WBWOS_URL . 'assets/wbwos.css', array(), WBWOS_VER );
		wp_add_inline_style( 'wbwos', wbwos_css_vars( $o ) );
		wp_enqueue_script( 'wbwos', WBWOS_URL . 'assets/wbwos.js', array(), WBWOS_VER, true );
		/**
		 * Filters the search bar's script data. A site can set 'api' (a URL that takes ?search= and ?per_page=)
		 * and 'mode' => 'posts' to use its own results: [ { title, url, label, image } ].
		 */
		$data = apply_filters(
			'wbwos_script_data',
			array(
				'api'       => esc_url_raw( wbwos_woo() ? rest_url( 'wc/store/v1/products' ) : rest_url( 'wp/v2/search' ) ),
				'mode'      => wbwos_woo() ? 'products' : 'posts',
				'home'      => esc_url_raw( home_url( '/' ) ),
				'auto'      => 'auto' === $o['placement'],
				'perPage'   => (int) $o['per_page'],
				'speed'     => (int) $o['speed'],
				'hints'     => wbwos_lines( $o['hints'] ),
				'popular'   => wbwos_lines( $o['popular'] ),
				'popularT'  => $o['popular_t'],
				'noneT'     => $o['none_t'],
				'errorT'    => $o['error_t'],
			),
			$o
		);
		wp_localize_script( 'wbwos', 'WBWOS', $data );
	}
);

/** CSS custom properties built from the settings. */
function wbwos_css_vars( $o ) {
	$ring = array_filter( array_map( 'sanitize_hex_color', explode( ',', (string) $o['c_ring'] ) ) );
	if ( count( $ring ) < 2 ) {
		$ring = explode( ',', wbwos_defaults()['c_ring'] );
	}
	$ring[] = reset( $ring );
	$font   = array(
		'hind'    => "'Hind Siliguri','Noto Sans Bengali',system-ui,sans-serif",
		'poppins' => "'Poppins',system-ui,sans-serif",
		'inherit' => 'inherit',
	);
	$vars = array(
		'--wbwos-btn1'  => $o['c_btn1'],
		'--wbwos-btn2'  => $o['c_btn2'],
		'--wbwos-ring'  => implode( ',', $ring ),
		'--wbwos-bg'    => $o['c_bg'],
		'--wbwos-ink'   => $o['c_text'],
		'--wbwos-brand' => $o['c_btn1'],
		'--wbwos-ic'    => absint( $o['icon_size'] ) . 'px',
		'--wbwos-max'   => absint( $o['max_width'] ) . 'px',
		'--wbwos-font'  => isset( $font[ $o['font'] ] ) ? $font[ $o['font'] ] : 'inherit',
	);
	$css = '#wbwosSearch{';
	foreach ( $vars as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	return $css . '}';
}

/** One orbit icon (built-in SVG or uploaded image). */
function wbwos_icon_html( $icon, $i ) {
	$style = ' style="--i:' . (int) $i . '"';
	if ( isset( $icon['type'] ) && 'image' === $icon['type'] && ! empty( $icon['value'] ) ) {
		return '<img class="wbwos-ic" src="' . esc_url( $icon['value'] ) . '" alt="" loading="eager" decoding="async"' . $style . '>';
	}
	$svg = wbwos_icon_svg( isset( $icon['value'] ) ? $icon['value'] : '', 'wbwos-ic' );
	return $svg ? str_replace( '<svg ', '<svg' . $style . ' ', $svg ) : '';
}

function wbwos_markup() {
	static $done = false;
	if ( $done || ! wbwos_active() ) {
		return '';
	}
	$done  = true;
	$o     = wbwos_opts();
	$hints = wbwos_lines( $o['hints'] );
	$first = $hints ? $hints[0] : __( 'Search…', 'wbw-orbit-search' );
	$icons = '';
	if ( 'yes' === $o['orbit'] ) {
		foreach ( array_values( $o['icons'] ) as $i => $icon ) {
			$icons .= wbwos_icon_html( $icon, $i );
		}
	}
	ob_start();
	?>
<div class="wbwos-search" id="wbwosSearch">
	<div class="wbwos-wrap">
		<div class="wbwos-orbit" aria-hidden="true"><?php echo $icons; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></div>
		<form class="wbwos-bar" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" autocomplete="off">
			<?php if ( wbwos_woo() ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<span class="wbwos-lead" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
			</span>
			<input class="wbwos-input" id="wbwosInput" type="search" name="s" placeholder="<?php echo esc_attr( $first ); ?>" aria-label="<?php esc_attr_e( 'Search', 'wbw-orbit-search' ); ?>" aria-autocomplete="list" aria-controls="wbwosList" aria-expanded="false" enterkeyhint="search">
			<button class="wbwos-btn" type="submit"><span class="wbwos-btn-t"><?php echo esc_html( $o['button'] ); ?></span><svg class="wbwos-btn-i" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
		</form>
		<div class="wbwos-drop" id="wbwosDrop" hidden>
			<ul class="wbwos-list" id="wbwosList" role="listbox"></ul>
			<a class="wbwos-all" id="wbwosAll" href="#" hidden><?php echo esc_html( $o['all_t'] ); ?></a>
		</div>
	</div>
</div>
	<?php
	return ob_get_clean();
}

/** Block themes: print the bar right after the header, so the page does not move when the script runs. */
add_filter(
	'render_block_core/template-part',
	function ( $html ) {
		static $placed = false;
		if ( $placed || is_admin() || ! preg_match( '/^\s*<header\b/i', (string) $html ) ) {
			return $html;
		}
		$o = wbwos_opts();
		if ( 'auto' !== $o['placement'] ) {
			return $html;
		}
		$bar = wbwos_markup();
		if ( ! $bar ) {
			return $html;
		}
		$placed = true;
		return $html . str_replace( 'class="wbwos-search"', 'class="wbwos-search wbwos-ready" data-placed="1"', $bar );
	},
	20
);

add_action(
	'wp_footer',
	function () {
		$o = wbwos_opts();
		if ( 'auto' === $o['placement'] ) {
			echo wbwos_markup(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	5
);
add_shortcode( 'wbw_orbit_search', 'wbwos_markup' );
add_shortcode( 'borno_search', 'wbwos_markup' ); // Old shortcode keeps working.
