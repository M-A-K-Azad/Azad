<?php
/**
 * Properties → Gallery settings, and the "Gallery extras" box on each property (videos, before-and-after, style).
 *
 * @package WBWPropertyGallery
 */

defined( 'ABSPATH' ) || exit;

class WBWPG_Admin {

	const PAGE = 'wbwpg';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes_wbw_property', array( __CLASS__, 'box' ) );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$title = __( 'WBW Property Gallery', 'wbw-property-gallery' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $title, __( 'Gallery', 'wbw-property-gallery' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $title, __( 'Property Gallery', 'wbw-property-gallery' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-gallery' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( false !== strpos( $hook, self::PAGE ) ) {
			wp_enqueue_style( 'wbwre-admin', WBWPG_URL . 'assets/wbwre-admin.css', array(), WBWPG_VERSION );
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wbwre-tabs', WBWPG_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWPG_VERSION, true );
			wp_add_inline_style( 'wbwre-admin', '.wbwpg-ok{color:#166534;font-weight:600}.wbwpg-no{color:#92400e;font-weight:600}.wbwpg-lay{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;max-width:820px}.wbwpg-lay label{display:block;border:2px solid #dcdcde;border-radius:10px;padding:10px;background:#fff;cursor:pointer}.wbwpg-lay input{margin:0 6px 0 0}.wbwpg-lay label:has(input:checked){border-color:#2271b1;background:#f0f6fc}.wbwpg-lay i{display:block;height:54px;margin-top:8px;border-radius:6px;background:#c3d0dc}.wbwpg-pv-grid{background:linear-gradient(90deg,#c3d0dc 31%,#fff 31% 34%,#c3d0dc 34% 65%,#fff 65% 68%,#c3d0dc 68%)!important}.wbwpg-pv-masonry{background:linear-gradient(90deg,#c3d0dc 48%,#fff 48% 52%,#9fb3c2 52%)!important}.wbwpg-pv-thumbs{background:linear-gradient(#9fb3c2 70%,#fff 70% 76%,#c3d0dc 76%)!important}.wbwpg-pv-fullwidth{background:#9fb3c2!important}.wbwpg-pv-carousel{background:linear-gradient(90deg,#c3d0dc 23%,#fff 23% 26%,#c3d0dc 26% 49%,#fff 49% 52%,#c3d0dc 52% 74%,#fff 74% 77%,#e2e8f0 77%)!important}.wbwpg-pv-beforeafter{background:linear-gradient(90deg,#7d8f9c 50%,#fff 50% 52%,#c3d0dc 52%)!important}' );
		}
		if ( $screen && 'wbw_property' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'wbwpg-meta', WBWPG_URL . 'assets/admin-meta.js', array( 'jquery' ), WBWPG_VERSION, true );
			wp_localize_script(
				'wbwpg-meta',
				'WBWPGM',
				array(
					'pick'   => __( 'Choose a photo', 'wbw-property-gallery' ),
					'use'    => __( 'Use this photo', 'wbw-property-gallery' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwpg_group', WBWPG_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWPG_Core::defaults();
		$l  = WBWPG_Core::layouts();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$pl = $l;
		unset( $pl['beforeafter'] );
		return array(
			'layout'     => isset( $l[ $in['layout'] ?? '' ] ) ? $in['layout'] : $d['layout'],
			'columns'    => min( 8, max( 1, (int) ( $in['columns'] ?? 3 ) ) ),
			'columns_m'  => min( 4, max( 1, (int) ( $in['columns_m'] ?? 2 ) ) ),
			'ratio'      => isset( WBWPG_Core::ratios()[ $in['ratio'] ?? '' ] ) ? $in['ratio'] : $d['ratio'],
			'gap'        => min( 40, max( 0, (int) ( $in['gap'] ?? 10 ) ) ),
			'radius'     => min( 40, max( 0, (int) ( $in['radius'] ?? 12 ) ) ),
			'limit'      => min( 100, max( 0, (int) ( $in['limit'] ?? 9 ) ) ),
			'captions'   => empty( $in['captions'] ) ? 0 : 1,
			'lightbox'   => empty( $in['lightbox'] ) ? 0 : 1,
			'zoom'       => empty( $in['zoom'] ) ? 0 : 1,
			'autoplay'   => min( 30, max( 0, (int) ( $in['autoplay'] ?? 0 ) ) ),
			'videos'     => empty( $in['videos'] ) ? 0 : 1,
			'accent'     => $c ? $c : $d['accent'],
			'pd_replace' => empty( $in['pd_replace'] ) ? 0 : 1,
			'pd_layout'  => isset( $pl[ $in['pd_layout'] ?? '' ] ) ? $in['pd_layout'] : $d['pd_layout'],
			'pd_pairs'   => empty( $in['pd_pairs'] ) ? 0 : 1,
			'webp'       => empty( $in['webp'] ) ? 0 : 1,
		);
	}

	private static function check( $n, $key, $o, $label ) {
		return '<label style="display:block;margin-bottom:6px"><input type="checkbox" name="' . esc_attr( $n ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( $o[ $key ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
	}

	private static function layout_picker( $name, $current, $skip_pairs = false ) {
		$h = '<div class="wbwpg-lay">';
		foreach ( WBWPG_Core::layouts() as $k => $label ) {
			if ( $skip_pairs && 'beforeafter' === $k ) {
				continue;
			}
			$h .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '" ' . checked( $current, $k, false ) . '>' . esc_html( $label ) . '<i class="wbwpg-pv-' . esc_attr( $k ) . '"></i></label>';
		}
		return $h . '</div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWPG_Core::options();
		$n = WBWPG_Core::OPTION;
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Gallery', 'wbw-property-gallery' ), __( 'Photo and video galleries with a lightbox, zoom, fullscreen and swipe. Six layouts, including before and after.', 'wbw-property-gallery' ), WBWPG_VERSION, WBWPG_SLUG, wbwpg_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Gallery', 'wbw-property-gallery' ) . '</h1>';
		}
		settings_errors();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#look" class="is-active"><?php esc_html_e( 'Look', 'wbw-property-gallery' ); ?></a>
			<a href="#property"><?php esc_html_e( 'Property page', 'wbw-property-gallery' ); ?></a>
			<a href="#images"><?php esc_html_e( 'Images', 'wbw-property-gallery' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-gallery' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwpg_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="look"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Layout for shortcodes and blocks', 'wbw-property-gallery' ); ?></th><td><?php echo self::layout_picker( $n . '[layout]', $o['layout'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><?php esc_html_e( 'Columns', 'wbw-property-gallery' ); ?></th><td><label><?php esc_html_e( 'Computer', 'wbw-property-gallery' ); ?> <input type="number" min="1" max="8" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo (int) $o['columns']; ?>"></label> &nbsp; <label><?php esc_html_e( 'Phone', 'wbw-property-gallery' ); ?> <input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns_m]" value="<?php echo (int) $o['columns_m']; ?>"></label><p class="description"><?php esc_html_e( 'For the grid, masonry and carousel layouts.', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><label for="wbwpg_ratio"><?php esc_html_e( 'Photo shape', 'wbw-property-gallery' ); ?></label></th><td><select id="wbwpg_ratio" name="<?php echo esc_attr( $n ); ?>[ratio]"><?php foreach ( WBWPG_Core::ratios() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['ratio'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Photos are cropped to the same shape so rows line up. The lightbox always shows the whole photo.', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Spacing and corners', 'wbw-property-gallery' ); ?></th><td><label><?php esc_html_e( 'Gap', 'wbw-property-gallery' ); ?> <input type="number" min="0" max="40" class="small-text" name="<?php echo esc_attr( $n ); ?>[gap]" value="<?php echo (int) $o['gap']; ?>"> px</label> &nbsp; <label><?php esc_html_e( 'Rounded corners', 'wbw-property-gallery' ); ?> <input type="number" min="0" max="40" class="small-text" name="<?php echo esc_attr( $n ); ?>[radius]" value="<?php echo (int) $o['radius']; ?>"> px</label></td></tr>
				<tr><th><label for="wbwpg_limit"><?php esc_html_e( 'Photos shown in a grid', 'wbw-property-gallery' ); ?></label></th><td><input id="wbwpg_limit" type="number" min="0" max="100" class="small-text" name="<?php echo esc_attr( $n ); ?>[limit]" value="<?php echo (int) $o['limit']; ?>"><p class="description"><?php esc_html_e( 'The last one shows "+5" for the rest, which open in the lightbox. 0 = show all.', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Lightbox', 'wbw-property-gallery' ); ?></th><td><?php echo self::check( $n, 'lightbox', $o, __( 'Open photos in a full-screen lightbox', 'wbw-property-gallery' ) ) . self::check( $n, 'zoom', $o, __( 'Allow zoom (button, mouse wheel, double-click, pinch on phones)', 'wbw-property-gallery' ) ) . self::check( $n, 'captions', $o, __( 'Show captions (the caption of each photo in the media library)', 'wbw-property-gallery' ) ) . self::check( $n, 'videos', $o, __( 'Add the property\'s videos to its gallery', 'wbw-property-gallery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><label for="wbwpg_auto"><?php esc_html_e( 'Carousel autoplay', 'wbw-property-gallery' ); ?></label></th><td><input id="wbwpg_auto" type="number" min="0" max="30" class="small-text" name="<?php echo esc_attr( $n ); ?>[autoplay]" value="<?php echo (int) $o['autoplay']; ?>"> <?php esc_html_e( 'seconds per slide (0 = off). It pauses when the visitor points at it.', 'wbw-property-gallery' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Colour', 'wbw-property-gallery' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="property"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Property pages', 'wbw-property-gallery' ); ?></th><td><?php echo self::check( $n, 'pd_replace', $o, __( 'Use this gallery at the top of every property page', 'wbw-property-gallery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Replaces the photos of WBW Property Details Pro (all layouts except "Luxury") or of the basic Property Manager page.', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Layout on property pages', 'wbw-property-gallery' ); ?></th><td><?php echo self::layout_picker( $n . '[pd_layout]', $o['pd_layout'], true ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Each property can choose its own in the "Gallery extras" box.', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Before and after', 'wbw-property-gallery' ); ?></th><td><?php echo self::check( $n, 'pd_pairs', $o, __( 'Show before-and-after sliders under the gallery when a property has them', 'wbw-property-gallery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="images"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Your server', 'wbw-property-gallery' ); ?></th><td>
					<p><?php echo WBWPG_Core::webp_supported() ? '<span class="wbwpg-ok">✓ ' . esc_html__( 'Can make WebP images', 'wbw-property-gallery' ) . '</span>' : '<span class="wbwpg-no">✗ ' . esc_html__( 'Cannot make WebP images (ask your host to enable WebP in Imagick or GD)', 'wbw-property-gallery' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<p><?php echo WBWPG_Core::avif_supported() ? '<span class="wbwpg-ok">✓ ' . esc_html__( 'Can make AVIF images', 'wbw-property-gallery' ) . '</span>' : '<span class="wbwpg-no">– ' . esc_html__( 'Cannot make AVIF images, but you can still upload and show AVIF photos', 'wbw-property-gallery' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<p class="description"><?php esc_html_e( 'WebP and AVIF uploads are allowed. Every gallery loads the right size for the screen and loads photos further down only when needed (lazy loading).', 'wbw-property-gallery' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Lighter photos', 'wbw-property-gallery' ); ?></th><td><?php echo self::check( $n, 'webp', $o, __( 'Save the smaller sizes of new JPEG and PNG uploads as WebP', 'wbw-property-gallery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'About 30 % smaller files, so pages open faster. Your original photo is kept as uploaded. Photos uploaded before stay as they are.', 'wbw-property-gallery' ); ?></p></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-gallery' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add photos as usual', 'wbw-property-gallery' ); ?></h4><p><?php esc_html_e( 'The featured image and the "Gallery images" of each property (Media tab) are the gallery. Drag them to change the order.', 'wbw-property-gallery' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Pick a layout', 'wbw-property-gallery' ); ?></h4><p><?php esc_html_e( 'On the Property page tab choose how galleries look at the top of property pages.', 'wbw-property-gallery' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Add videos and before-and-after', 'wbw-property-gallery' ); ?></h4><p><?php esc_html_e( 'In the "Gallery extras" box of a property paste YouTube or Vimeo links and pick before and after photos of a renovated room.', 'wbw-property-gallery' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Galleries anywhere', 'wbw-property-gallery' ); ?></h4><p><?php esc_html_e( 'Use the WBW Property Gallery block or the shortcode on any page, for one property or for photos you choose.', 'wbw-property-gallery' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'In the lightbox', 'wbw-property-gallery' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Arrows, or the ← → keys, or swipe on phones to move; Esc or swipe down to close', 'wbw-property-gallery' ); ?></li>
				<li><?php esc_html_e( 'Zoom with the magnifier button, the mouse wheel, a double-click, a double-tap or two fingers; drag to look around', 'wbw-property-gallery' ); ?></li>
				<li><?php esc_html_e( 'The fullscreen button (or F) uses the whole screen; videos play inside the lightbox', 'wbw-property-gallery' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcode and block', 'wbw-property-gallery' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-gallery' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-property-gallery' ); ?></th></tr>
				<tr><td><code>[wbw_property_gallery]</code></td><td><?php esc_html_e( 'The gallery of the property you are on, in the layout from the Look tab.', 'wbw-property-gallery' ); ?></td></tr>
				<tr><td><code>[wbw_property_gallery layout="masonry"]</code></td><td><?php esc_html_e( 'Layouts: grid, masonry, thumbs, fullwidth, carousel, beforeafter.', 'wbw-property-gallery' ); ?></td></tr>
				<tr><td><code>[wbw_property_gallery id="123" layout="carousel" columns="4" autoplay="4"]</code></td><td><?php esc_html_e( 'A carousel of property 123 with 4 photos side by side, moving every 4 seconds.', 'wbw-property-gallery' ); ?></td></tr>
				<tr><td><code>[wbw_property_gallery ids="11,12,13" ratio="16:9"]</code></td><td><?php esc_html_e( 'Photos you choose (their IDs from the media library). Also: mobile_columns, limit, captions="0", lightbox="0", videos="0".', 'wbw-property-gallery' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-property-gallery-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-gallery' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ property box */

	public static function box() {
		add_meta_box( 'wbwpg-extras', __( 'Gallery extras', 'wbw-property-gallery' ), array( __CLASS__, 'box_html' ), 'wbw_property', 'normal', 'default' );
	}

	private static function thumb( $aid ) {
		return $aid ? wp_get_attachment_image( $aid, 'thumbnail' ) : '';
	}

	public static function box_html( $post ) {
		wp_nonce_field( 'wbwpg_save', 'wbwpg_nonce' );
		$layout = (string) get_post_meta( $post->ID, '_wbwpg_layout', true );
		$videos = WBWPG_Core::property_videos( $post->ID );
		$pairs  = get_post_meta( $post->ID, '_wbwpg_pairs', true );
		$pairs  = is_array( $pairs ) ? $pairs : array();
		$lines  = array();
		foreach ( $videos as $v ) {
			$lines[] = $v['url'] . ( '' !== $v['title'] ? ' | ' . $v['title'] : '' );
		}
		?>
		<style>.wbwpg-box p{margin:0 0 12px}.wbwpg-pairs{display:grid;gap:10px}.wbwpg-pair{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:10px;border:1px solid #dcdcde;border-radius:8px;background:#f6f7f7}.wbwpg-pick{display:flex;flex-direction:column;align-items:center;gap:4px;width:110px}.wbwpg-pick .wbwpg-pv{width:96px;height:72px;border-radius:6px;background:#dcdcde center/cover;overflow:hidden;display:flex;align-items:center;justify-content:center;color:#646970;font-size:12px}.wbwpg-pick .wbwpg-pv img{width:100%;height:100%;object-fit:cover}</style>
		<div class="wbwpg-box">
			<p><label for="wbwpg_layout"><strong><?php esc_html_e( 'Gallery style on this property\'s page', 'wbw-property-gallery' ); ?></strong></label><br>
				<select id="wbwpg_layout" name="wbwpg_layout"><option value=""><?php esc_html_e( 'Same as the settings', 'wbw-property-gallery' ); ?></option><?php foreach ( WBWPG_Core::layouts() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $layout, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></p>
			<p><label for="wbwpg_videos"><strong><?php esc_html_e( 'More videos', 'wbw-property-gallery' ); ?></strong></label><br>
				<textarea id="wbwpg_videos" name="wbwpg_videos" rows="3" class="large-text" placeholder="https://www.youtube.com/watch?v=… | Drone view"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
				<span class="description"><?php esc_html_e( 'One per line: a YouTube, Vimeo or .mp4 link, then optionally | and a caption. The "Video URL" of the Media tab is added first by itself.', 'wbw-property-gallery' ); ?></span></p>
			<p><strong><?php esc_html_e( 'Before and after photos', 'wbw-property-gallery' ); ?></strong><br><span class="description"><?php esc_html_e( 'Two photos of the same room taken from the same spot, for example before and after a renovation. Visitors drag a handle to compare.', 'wbw-property-gallery' ); ?></span></p>
			<div class="wbwpg-pairs" data-next="<?php echo (int) max( 1, count( $pairs ) ); ?>">
				<?php
				$rows = $pairs ? $pairs : array( array( 'before' => 0, 'after' => 0, 'label' => '' ) );
				foreach ( array_values( $rows ) as $i => $p ) {
					self::pair_row( $i, $p );
				}
				?>
			</div>
			<p style="margin-top:10px"><button type="button" class="button wbwpg-add-pair"><?php esc_html_e( 'Add another pair', 'wbw-property-gallery' ); ?></button></p>
			<script type="text/html" id="tmpl-wbwpg-pair"><?php self::pair_row( '__i__', array( 'before' => 0, 'after' => 0, 'label' => '' ) ); ?></script>
		</div>
		<?php
	}

	private static function pair_row( $i, $p ) {
		$b = absint( $p['before'] ?? 0 );
		$a = absint( $p['after'] ?? 0 );
		?>
		<div class="wbwpg-pair">
			<?php foreach ( array( 'before' => array( $b, __( 'Before', 'wbw-property-gallery' ) ), 'after' => array( $a, __( 'After', 'wbw-property-gallery' ) ) ) as $k => $v ) : ?>
				<div class="wbwpg-pick"><span class="wbwpg-pv"><?php echo $v[0] ? self::thumb( $v[0] ) : esc_html( $v[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<input type="hidden" name="wbwpg_pairs[<?php echo esc_attr( $i ); ?>][<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) $v[0]; ?>">
					<button type="button" class="button button-small wbwpg-choose"><?php echo esc_html( $v[1] ); ?></button></div>
			<?php endforeach; ?>
			<input type="text" class="regular-text" name="wbwpg_pairs[<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $p['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Caption, for example Kitchen', 'wbw-property-gallery' ); ?>">
			<button type="button" class="button-link wbwpg-remove" style="color:#b32d2e"><?php esc_html_e( 'Remove', 'wbw-property-gallery' ); ?></button>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwpg_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwpg_nonce'] ), 'wbwpg_save' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$layout = isset( $_POST['wbwpg_layout'] ) ? sanitize_key( $_POST['wbwpg_layout'] ) : '';
		if ( isset( WBWPG_Core::layouts()[ $layout ] ) ) {
			update_post_meta( $post_id, '_wbwpg_layout', $layout );
		} else {
			delete_post_meta( $post_id, '_wbwpg_layout' );
		}
		$videos = array();
		$raw    = isset( $_POST['wbwpg_videos'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wbwpg_videos'] ) ) : '';
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( WBWPG_Core::video( $parts[0] ) ) {
				$videos[] = array( 'url' => esc_url_raw( $parts[0] ), 'title' => sanitize_text_field( $parts[1] ?? '' ) );
			}
		}
		$videos ? update_post_meta( $post_id, '_wbwpg_videos', array_slice( $videos, 0, 20 ) ) : delete_post_meta( $post_id, '_wbwpg_videos' );
		$pairs = array();
		$in    = isset( $_POST['wbwpg_pairs'] ) && is_array( $_POST['wbwpg_pairs'] ) ? wp_unslash( $_POST['wbwpg_pairs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $in as $p ) {
			$b = absint( $p['before'] ?? 0 );
			$a = absint( $p['after'] ?? 0 );
			// Only real images from the media library that this user may use.
			if ( $b && $a && $b !== $a && wp_attachment_is_image( $b ) && wp_attachment_is_image( $a ) && current_user_can( 'edit_post', $b ) && current_user_can( 'edit_post', $a ) ) {
				$pairs[] = array( 'before' => $b, 'after' => $a, 'label' => sanitize_text_field( $p['label'] ?? '' ) );
			}
		}
		$pairs ? update_post_meta( $post_id, '_wbwpg_pairs', array_slice( $pairs, 0, 12 ) ) : delete_post_meta( $post_id, '_wbwpg_pairs' );
	}
}
