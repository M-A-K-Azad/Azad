<?php
/**
 * Plugin Name:       WBW Smart TOC
 * Plugin URI:        https://webbuilderwordpress.com/wbw-smart-toc-plugin/
 * Description:       Free automatic Table of Contents, reading-time badge and back-to-top button. Lightweight, no jQuery. Needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.1.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       wbw-smart-toc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WBWTOC_VERSION', '1.1.1' );
define( 'WBWTOC_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => 'wbw-smart-toc',
		'name' => 'WBW Smart TOC',
		'type' => 'plugin',
	)
);

/**
 * Settings.
 */
function wbwtoc_settings() {
	return wp_parse_args(
		get_option( 'wbwtoc_settings', array() ),
		array(
			'post_types'   => array( 'post' ),
			'min_headings' => 3,
			'depth'        => 3,
			'title'        => 'Table of Contents',
			'collapsed'    => 0,
			'reading_time' => 1,
			'wpm'          => 220,
			'back_to_top'  => 1,
		)
	);
}

function wbwtoc_enabled() {
	return WBW_License_Client::is_active( 'wbw-smart-toc' );
}

/**
 * Build the TOC from the post HTML, adding ids to headings.
 *
 * @return array [ html_with_ids, toc_html, heading_count ]
 */
function wbwtoc_build( $content ) {
	$s     = wbwtoc_settings();
	$depth = min( 6, max( 2, (int) $s['depth'] ) );
	$items = array();
	$used  = array();

	$content = preg_replace_callback(
		'/<h([2-' . $depth . '])([^>]*)>(.*?)<\/h\1>/is',
		function ( $m ) use ( &$items, &$used ) {
			$text = trim( wp_strip_all_tags( $m[3] ) );
			if ( '' === $text ) {
				return $m[0];
			}
			if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $m[2], $idm ) ) {
				$id    = $idm[1];
				$attrs = $m[2];
			} else {
				$base = sanitize_title( $text );
				$base = $base ? $base : 'section';
				$id   = $base;
				$i    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $i++;
				}
				$attrs = $m[2] . ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$items[]     = array(
				'level' => (int) $m[1],
				'id'    => $id,
				'text'  => $text,
			);
			return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
		},
		$content
	);

	if ( count( $items ) < (int) $s['min_headings'] ) {
		return array( $content, '', count( $items ) );
	}

	$list = '';
	foreach ( $items as $it ) {
		$list .= '<li class="wbwtoc-l' . (int) $it['level'] . '"><a href="#' . esc_attr( $it['id'] ) . '">' . esc_html( $it['text'] ) . '</a></li>';
	}
	$open = $s['collapsed'] ? '' : ' open';
	$toc  = '<nav class="wbwtoc" aria-label="' . esc_attr( $s['title'] ) . '"><details' . $open . '><summary>' . esc_html( $s['title'] ) . '</summary><ol>' . $list . '</ol></details></nav>';
	return array( $content, $toc, count( $items ) );
}

function wbwtoc_reading_time( $content ) {
	$s     = wbwtoc_settings();
	$text  = wp_strip_all_tags( $content );
	$words = preg_match_all( '/[\p{L}\p{N}]+/u', $text );
	$min   = max( 1, (int) ceil( $words / max( 100, (int) $s['wpm'] ) ) );
	/* translators: %d: minutes */
	return '<p class="wbwtoc-rt">⏱ ' . esc_html( sprintf( _n( '%d min read', '%d min read', $min, 'wbw-smart-toc' ), $min ) ) . '</p>';
}

add_filter(
	'the_content',
	function ( $content ) {
		if ( ! wbwtoc_enabled() || is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$s = wbwtoc_settings();
		$manual = has_shortcode( get_post_field( 'post_content', get_the_ID() ), 'wbw_toc' );
		if ( ! $manual && ! in_array( get_post_type(), (array) $s['post_types'], true ) ) {
			return $content;
		}
		if ( get_post_meta( get_the_ID(), '_wbwtoc_disable', true ) ) {
			return $content;
		}
		list( $content, $toc ) = wbwtoc_build( $content );
		$prefix                = $s['reading_time'] ? wbwtoc_reading_time( $content ) : '';

		if ( $manual ) {
			$content = str_replace( '<!--wbwtoc-->', $toc, $content );
			return $prefix . $content;
		}
		if ( $toc ) {
			// Insert before the first heading (after the intro paragraph).
			$pos = stripos( $content, '<h2' );
			if ( false === $pos ) {
				$pos = stripos( $content, '<h3' );
			}
			$content = false === $pos ? $toc . $content : substr( $content, 0, $pos ) . $toc . substr( $content, $pos );
		}
		return $prefix . $content;
	},
	12 // After wpautop (10) and do_shortcode (11).
);

add_shortcode(
	'wbw_toc',
	function () {
		return wbwtoc_enabled() ? '<!--wbwtoc-->' : '';
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! wbwtoc_enabled() || ! is_singular() ) {
			return;
		}
		wp_enqueue_style( 'wbwtoc', WBWTOC_URL . 'assets/toc.css', array(), WBWTOC_VERSION );
		if ( wbwtoc_settings()['back_to_top'] ) {
			wp_enqueue_script( 'wbwtoc', WBWTOC_URL . 'assets/toc.js', array(), WBWTOC_VERSION, true );
		}
	}
);

/* Per-post "disable TOC" checkbox. */
add_action(
	'add_meta_boxes',
	function () {
		foreach ( (array) wbwtoc_settings()['post_types'] as $pt ) {
			add_meta_box(
				'wbwtoc',
				'WBW Smart TOC',
				function ( $post ) {
					wp_nonce_field( 'wbwtoc_meta', 'wbwtoc_nonce' );
					echo '<label><input type="checkbox" name="wbwtoc_disable" value="1" ' . checked( get_post_meta( $post->ID, '_wbwtoc_disable', true ), '1', false ) . '> Disable TOC on this post</label>';
				},
				$pt,
				'side'
			);
		}
	}
);

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['wbwtoc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbwtoc_nonce'] ) ), 'wbwtoc_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['wbwtoc_disable'] ) ) {
			update_post_meta( $post_id, '_wbwtoc_disable', '1' );
		} else {
			delete_post_meta( $post_id, '_wbwtoc_disable' );
		}
	}
);

/* Settings page: Settings → Smart TOC. */
add_action(
	'admin_menu',
	function () {
		add_options_page( 'WBW Smart TOC', 'Smart TOC', 'manage_options', 'wbwtoc', 'wbwtoc_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'wbwtoc',
			'wbwtoc_settings',
			array(
				'sanitize_callback' => function ( $in ) {
					$types = isset( $in['post_types'] ) ? array_map( 'sanitize_key', (array) $in['post_types'] ) : array();
					return array(
						'post_types'   => $types,
						'min_headings' => max( 1, absint( $in['min_headings'] ?? 3 ) ),
						'depth'        => min( 6, max( 2, absint( $in['depth'] ?? 3 ) ) ),
						'title'        => sanitize_text_field( $in['title'] ?? 'Table of Contents' ),
						'collapsed'    => empty( $in['collapsed'] ) ? 0 : 1,
						'reading_time' => empty( $in['reading_time'] ) ? 0 : 1,
						'wpm'          => max( 100, absint( $in['wpm'] ?? 220 ) ),
						'back_to_top'  => empty( $in['back_to_top'] ) ? 0 : 1,
					);
				},
			)
		);
	}
);

function wbwtoc_settings_page() {
	$s = wbwtoc_settings();
	?>
	<div class="wrap">
		<h1>WBW Smart TOC</h1>
		<?php if ( ! wbwtoc_enabled() ) : ?>
			<div class="notice notice-warning inline"><p>WBW Smart TOC is disabled until you add a valid license key in <a href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>">Settings → WBW Licenses</a>.</p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwtoc' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Show on</th><td>
				<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) : ?>
					<?php if ( 'attachment' === $pt->name ) { continue; } ?>
					<label style="margin-right:12px"><input type="checkbox" name="wbwtoc_settings[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, (array) $s['post_types'], true ) ); ?>> <?php echo esc_html( $pt->labels->singular_name ); ?></label>
				<?php endforeach; ?>
				</td></tr>
				<tr><th>Minimum headings</th><td><input type="number" min="1" name="wbwtoc_settings[min_headings]" value="<?php echo esc_attr( $s['min_headings'] ); ?>"></td></tr>
				<tr><th>Deepest heading level</th><td><select name="wbwtoc_settings[depth]"><?php foreach ( array( 2, 3, 4, 5, 6 ) as $lv ) : ?><option value="<?php echo esc_attr( $lv ); ?>" <?php selected( (int) $s['depth'], $lv ); ?>>H<?php echo esc_html( $lv ); ?></option><?php endforeach; ?></select></td></tr>
				<tr><th>TOC title</th><td><input type="text" class="regular-text" name="wbwtoc_settings[title]" value="<?php echo esc_attr( $s['title'] ); ?>"></td></tr>
				<tr><th>Start collapsed</th><td><input type="checkbox" name="wbwtoc_settings[collapsed]" value="1" <?php checked( $s['collapsed'] ); ?>></td></tr>
				<tr><th>Reading time badge</th><td><input type="checkbox" name="wbwtoc_settings[reading_time]" value="1" <?php checked( $s['reading_time'] ); ?>> Words per minute <input type="number" min="100" style="width:80px" name="wbwtoc_settings[wpm]" value="<?php echo esc_attr( $s['wpm'] ); ?>"></td></tr>
				<tr><th>Back-to-top button</th><td><input type="checkbox" name="wbwtoc_settings[back_to_top]" value="1" <?php checked( $s['back_to_top'] ); ?>></td></tr>
			</table>
			<p>Place the TOC manually with the shortcode <code>[wbw_toc]</code>.</p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=wbwtoc' ) ) . '">Settings</a>', '<a href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">License</a>' );
		return $links;
	}
);
