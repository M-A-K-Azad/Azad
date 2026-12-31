<?php
/**
 * Properties → Virtual Tours settings and the tour editor on each property.
 *
 * @package WBWVirtualTour
 */

defined( 'ABSPATH' ) || exit;

class WBWVT_Admin {

	const PAGE = 'wbwvt';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 31 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes_wbw_property', array( __CLASS__, 'box' ) );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWVT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE );
	}

	public static function menu() {
		$title = __( 'WBW Virtual Property Tour', 'wbw-virtual-tour' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $title, __( 'Virtual Tours', 'wbw-virtual-tour' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $title, __( 'Virtual Tours', 'wbw-virtual-tour' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-virtual-tour' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( false !== strpos( $hook, self::PAGE ) ) {
			wp_enqueue_style( 'wbwre-admin', WBWVT_URL . 'assets/wbwre-admin.css', array(), WBWVT_VERSION );
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wbwre-tabs', WBWVT_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWVT_VERSION, true );
		}
		if ( $screen && 'wbw_property' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'pannellum', WBWVT_URL . 'assets/vendor/pannellum/pannellum.css', array(), '2.5.6' );
			wp_enqueue_style( 'wbwvt', WBWVT_URL . 'assets/tour.css', array(), WBWVT_VERSION );
			wp_enqueue_style( 'wbwvt-admin', WBWVT_URL . 'assets/admin-tour.css', array(), WBWVT_VERSION );
			wp_enqueue_script( 'pannellum', WBWVT_URL . 'assets/vendor/pannellum/pannellum.js', array(), '2.5.6', true );
			wp_enqueue_script( 'wbwvt-admin', WBWVT_URL . 'assets/admin-tour.js', array( 'jquery', 'pannellum' ), WBWVT_VERSION, true );
			wp_localize_script(
				'wbwvt-admin',
				'WBWVTA',
				array(
					'pick'      => __( 'Choose 360° photos', 'wbw-virtual-tour' ),
					'use'       => __( 'Add to the tour', 'wbw-virtual-tour' ),
					'room'      => __( 'Room', 'wbw-virtual-tour' ),
					'start'     => __( 'Start here', 'wbw-virtual-tour' ),
					'remove'    => __( 'Remove', 'wbw-virtual-tour' ),
					'up'        => __( 'Move up', 'wbw-virtual-tour' ),
					'door'      => __( 'Door to', 'wbw-virtual-tour' ),
					'info'      => __( 'Info point', 'wbw-virtual-tour' ),
					'infoAsk'   => __( 'Text of the info point (for example: Italian marble floor):', 'wbw-virtual-tour' ),
					'label'     => __( 'Label (optional)', 'wbw-virtual-tour' ),
					'notPano'   => __( 'This photo is not 2:1, so it may not be a 360° panorama. It will look stretched.', 'wbw-virtual-tour' ),
					'noSpots'   => __( 'No doors or info points in this room yet. Turn the view, then use the buttons above.', 'wbw-virtual-tour' ),
					'needTwo'   => __( 'Add a second room to link rooms with doors.', 'wbw-virtual-tour' ),
					'saved'     => __( 'Starting view saved. Remember to update the property.', 'wbw-virtual-tour' ),
					'empty'     => __( 'No 360° photos yet. Click "Add 360° photos" and choose panoramas from your phone or 360° camera.', 'wbw-virtual-tour' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwvt_group', WBWVT_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWVT_Core::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$o  = array(
			'height'     => min( 1200, max( 240, (int) ( $in['height'] ?? 520 ) ) ),
			'height_m'   => min( 900, max( 200, (int) ( $in['height_m'] ?? 360 ) ) ),
			'autorotate' => min( 10, max( 0, round( (float) ( $in['autorotate'] ?? 2 ), 1 ) ) ),
			'hfov'       => min( 120, max( 50, (int) ( $in['hfov'] ?? 100 ) ) ),
			'quality'    => ( $in['quality'] ?? '' ) === 'high' ? 'high' : 'standard',
			'accent'     => $c ? $c : $d['accent'],
			'title'      => sanitize_text_field( $in['title'] ?? '' ),
		);
		foreach ( array( 'autoload', 'compass', 'zoom_btns', 'fullscreen', 'motion', 'menu', 'fade', 'pd_replace', 'basic_page' ) as $k ) {
			$o[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		return $o;
	}

	private static function check( $key, $o, $label ) {
		return '<label style="display:block;margin-bottom:6px"><input type="checkbox" name="' . esc_attr( WBWVT_Core::OPTION ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( $o[ $key ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWVT_Core::options();
		$n = WBWVT_Core::OPTION;
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Virtual Property Tour', 'wbw-virtual-tour' ), __( 'Walk visitors through a home with 360° photos, doors between rooms and info points. Also shows Matterport, Kuula and 360° videos.', 'wbw-virtual-tour' ), WBWVT_VERSION, WBWVT_SLUG, wbwvt_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Virtual Property Tour', 'wbw-virtual-tour' ) . '</h1>';
		}
		settings_errors();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#viewer" class="is-active"><?php esc_html_e( 'Viewer', 'wbw-virtual-tour' ); ?></a>
			<a href="#property"><?php esc_html_e( 'Property page', 'wbw-virtual-tour' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-virtual-tour' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwvt_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="viewer"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Height', 'wbw-virtual-tour' ); ?></th><td><label><?php esc_html_e( 'Computer', 'wbw-virtual-tour' ); ?> <input type="number" min="240" max="1200" class="small-text" name="<?php echo esc_attr( $n ); ?>[height]" value="<?php echo (int) $o['height']; ?>"> px</label> &nbsp; <label><?php esc_html_e( 'Phone', 'wbw-virtual-tour' ); ?> <input type="number" min="200" max="900" class="small-text" name="<?php echo esc_attr( $n ); ?>[height_m]" value="<?php echo (int) $o['height_m']; ?>"> px</label></td></tr>
				<tr><th><?php esc_html_e( 'Start', 'wbw-virtual-tour' ); ?></th><td><?php echo self::check( 'autoload', $o, __( 'Load the tour as soon as the page opens', 'wbw-virtual-tour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Off (recommended): visitors see a photo with a "Start the 360° tour" button, so the page opens faster and tour sites get nothing until the visitor clicks.', 'wbw-virtual-tour' ); ?></p></td></tr>
				<tr><th><label for="wbwvt_rot"><?php esc_html_e( 'Auto-rotate', 'wbw-virtual-tour' ); ?></label></th><td><input id="wbwvt_rot" type="number" step="0.5" min="0" max="10" class="small-text" name="<?php echo esc_attr( $n ); ?>[autorotate]" value="<?php echo esc_attr( $o['autorotate'] ); ?>"> <?php esc_html_e( 'degrees per second (0 = off). It stops while the visitor looks around and starts again after 5 seconds.', 'wbw-virtual-tour' ); ?></td></tr>
				<tr><th><label for="wbwvt_fov"><?php esc_html_e( 'Zoom at start', 'wbw-virtual-tour' ); ?></label></th><td><input id="wbwvt_fov" type="number" min="50" max="120" class="small-text" name="<?php echo esc_attr( $n ); ?>[hfov]" value="<?php echo (int) $o['hfov']; ?>"> <?php esc_html_e( 'degrees of view (smaller = closer). Each room can save its own starting view.', 'wbw-virtual-tour' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Buttons', 'wbw-virtual-tour' ); ?></th><td><?php echo self::check( 'menu', $o, __( 'Room list with small photos under the tour', 'wbw-virtual-tour' ) ) . self::check( 'zoom_btns', $o, __( 'Zoom + and – buttons', 'wbw-virtual-tour' ) ) . self::check( 'fullscreen', $o, __( 'Fullscreen button', 'wbw-virtual-tour' ) ) . self::check( 'motion', $o, __( 'Phone motion button (look around by moving the phone)', 'wbw-virtual-tour' ) ) . self::check( 'compass', $o, __( 'Compass', 'wbw-virtual-tour' ) ) . self::check( 'fade', $o, __( 'Fade between rooms', 'wbw-virtual-tour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><?php esc_html_e( 'Photo quality', 'wbw-virtual-tour' ); ?></th><td>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[quality]" value="standard" <?php checked( $o['quality'], 'standard' ); ?>> <?php esc_html_e( 'Standard – up to 2560 px wide, opens fast and works on every phone (recommended)', 'wbw-virtual-tour' ); ?></label>
					<label style="display:block"><input type="radio" name="<?php echo esc_attr( $n ); ?>[quality]" value="high" <?php checked( $o['quality'], 'high' ); ?>> <?php esc_html_e( 'High – computers load your original upload (up to 8192 px) for sharper detail; phones keep the standard photo', 'wbw-virtual-tour' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Colour', 'wbw-virtual-tour' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Doors, buttons and the loading bar.', 'wbw-virtual-tour' ); ?></p></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="property"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'WBW Property Details Pro', 'wbw-virtual-tour' ); ?></th><td><?php echo self::check( 'pd_replace', $o, __( 'Show this tour in the "Virtual tour" section of property pages', 'wbw-virtual-tour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><?php esc_html_e( 'Basic property page', 'wbw-virtual-tour' ); ?></th><td><?php echo self::check( 'basic_page', $o, __( 'Add the tour under the description when Details Pro is not active', 'wbw-virtual-tour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><label for="wbwvt_title"><?php esc_html_e( 'Section title', 'wbw-virtual-tour' ); ?></label></th><td><input id="wbwvt_title" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>" placeholder="<?php esc_attr_e( 'Virtual tour', 'wbw-virtual-tour' ); ?>"></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-virtual-tour' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Take 360° photos', 'wbw-virtual-tour' ); ?></h4><p><?php esc_html_e( 'Use a 360° camera or the panorama / Photo Sphere mode of your phone, one photo in the middle of each room. They must be 2:1 (for example 6000 × 3000).', 'wbw-virtual-tour' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add them to a property', 'wbw-virtual-tour' ); ?></h4><p><?php esc_html_e( 'Edit a property, find the "Virtual tour" box, click "Add 360° photos" and name each room.', 'wbw-virtual-tour' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Link the rooms', 'wbw-virtual-tour' ); ?></h4><p><?php esc_html_e( 'In the preview, turn until the doorway is in the middle, pick the next room and click "Add a door here". Add info points the same way.', 'wbw-virtual-tour' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Update the property', 'wbw-virtual-tour' ); ?></h4><p><?php esc_html_e( 'The tour shows on the property page. Visitors drag to look around, click doors to walk and go fullscreen.', 'wbw-virtual-tour' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Already have a Matterport or Kuula tour?', 'wbw-virtual-tour' ); ?></h3>
			<p><?php esc_html_e( 'Choose "Tour link" in the Virtual tour box and paste the share link, or choose "360° video" for a YouTube or Vimeo 360° video. A "Virtual tour URL" filled in on the Media tab of Property Manager is used too.', 'wbw-virtual-tour' ); ?></p>
			<h3><?php esc_html_e( 'Shortcode and block', 'wbw-virtual-tour' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-virtual-tour' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-virtual-tour' ); ?></th></tr>
				<tr><td><code>[wbw_virtual_tour]</code></td><td><?php esc_html_e( 'The tour of the property you are on.', 'wbw-virtual-tour' ); ?></td></tr>
				<tr><td><code>[wbw_virtual_tour id="123" height="600"]</code></td><td><?php esc_html_e( 'The tour of property 123 on any page, 600 px high.', 'wbw-virtual-tour' ); ?></td></tr>
				<tr><td><code>[wbw_virtual_tour id="123" scene="kitchen" autoload="1" autorotate="0" menu="0"]</code></td><td><?php esc_html_e( 'Starts at once in the room with the ID "kitchen" (shown under the room name in the editor), without turning and without the room list.', 'wbw-virtual-tour' ); ?></td></tr>
			</table>
			<p><?php esc_html_e( 'Tip: a link ending in #tour-kitchen opens that room straight away.', 'wbw-virtual-tour' ); ?></p>
			<p><a href="https://webbuilderwordpress.com/wbw-virtual-tour-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-virtual-tour' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ editor */

	public static function box() {
		add_meta_box( 'wbwvt-tour', __( 'Virtual tour', 'wbw-virtual-tour' ), array( __CLASS__, 'box_html' ), 'wbw_property', 'normal', 'default' );
	}

	public static function box_html( $post ) {
		wp_nonce_field( 'wbwvt_save', 'wbwvt_nonce' );
		$t = get_post_meta( $post->ID, WBWVT_Core::META, true );
		$t = is_array( $t ) ? array_merge( array( 'mode' => 'panorama', 'scenes' => array(), 'first' => '', 'embed' => '', 'video' => '' ), $t ) : array( 'mode' => 'panorama', 'scenes' => array(), 'first' => '', 'embed' => '', 'video' => '' );
		foreach ( $t['scenes'] as &$s ) {
			$m          = wp_get_attachment_metadata( $s['image'] );
			$s['url']   = wp_get_attachment_url( $s['image'] );
			$s['thumb'] = wp_get_attachment_image_url( $s['image'], 'thumbnail' );
			$s['w']     = (int) ( $m['width'] ?? 0 );
			$s['h']     = (int) ( $m['height'] ?? 0 );
		}
		unset( $s );
		$pm = function_exists( 'wbw_pm_meta' ) ? (string) wbw_pm_meta( $post->ID, 'tour_url' ) : '';
		?>
		<div class="wbwvt-ed" data-mode="<?php echo esc_attr( $t['mode'] ); ?>">
			<input type="hidden" name="wbwvt_tour" class="wbwvt-json" value="<?php echo esc_attr( wp_json_encode( $t ) ); ?>">
			<p class="wbwvt-modes">
				<?php foreach ( WBWVT_Core::modes() as $k => $l ) : ?>
					<label><input type="radio" name="wbwvt_mode" value="<?php echo esc_attr( $k ); ?>" <?php checked( $t['mode'], $k ); ?>> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
			</p>
			<div class="wbwvt-ed-embed">
				<p><label><strong><?php esc_html_e( 'Tour link', 'wbw-virtual-tour' ); ?></strong><br><input type="url" class="large-text wbwvt-embed-url" value="<?php echo esc_attr( $t['embed'] ); ?>" placeholder="https://my.matterport.com/show/?m=…"></label>
				<span class="description"><?php esc_html_e( 'The share link of a Matterport, Kuula, CloudPano or other https tour.', 'wbw-virtual-tour' ); ?><?php echo $pm ? ' ' . esc_html( sprintf( /* translators: %s: link */ __( 'Empty = the Virtual tour URL of the Media tab (%s).', 'wbw-virtual-tour' ), $pm ) ) : ''; ?></span></p>
			</div>
			<div class="wbwvt-ed-video">
				<p><label><strong><?php esc_html_e( '360° video link', 'wbw-virtual-tour' ); ?></strong><br><input type="url" class="large-text wbwvt-video-url" value="<?php echo esc_attr( $t['video'] ); ?>" placeholder="https://www.youtube.com/watch?v=…"></label>
				<span class="description"><?php esc_html_e( 'YouTube and Vimeo play 360° videos with drag-to-look. An .mp4 link plays as a normal video.', 'wbw-virtual-tour' ); ?></span></p>
			</div>
			<div class="wbwvt-ed-pano">
				<p class="wbwvt-ed-bar"><button type="button" class="button button-primary wbwvt-add"><?php esc_html_e( 'Add 360° photos', 'wbw-virtual-tour' ); ?></button> <span class="description"><?php esc_html_e( 'One 2:1 panorama per room. Drag in the preview to look around.', 'wbw-virtual-tour' ); ?></span></p>
				<div class="wbwvt-ed-grid">
					<ol class="wbwvt-ed-rooms"></ol>
					<div class="wbwvt-ed-main">
						<div class="wbwvt-ed-tools">
							<button type="button" class="button wbwvt-set-view"><?php esc_html_e( 'Save this as the starting view', 'wbw-virtual-tour' ); ?></button>
							<span class="wbwvt-ed-door"><select class="wbwvt-door-to"></select> <button type="button" class="button wbwvt-add-door"><?php esc_html_e( 'Add a door here', 'wbw-virtual-tour' ); ?></button></span>
							<button type="button" class="button wbwvt-add-info"><?php esc_html_e( 'Add an info point here', 'wbw-virtual-tour' ); ?></button>
						</div>
						<div class="wbwvt-ed-view wbwvt"><div class="wbwvt-ed-pnlm" id="wbwvt-ed-pnlm"></div><span class="wbwvt-ed-cross" aria-hidden="true"></span></div>
						<p class="wbwvt-ed-msg" aria-live="polite"></p>
						<ul class="wbwvt-ed-spots"></ul>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwvt_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwvt_nonce'] ), 'wbwvt_save' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['wbwvt_tour'] ) ) {
			return;
		}
		$raw = json_decode( wp_unslash( $_POST['wbwvt_tour'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded JSON, cleaned field by field below.
		$t   = WBWVT_Core::sanitize_tour( $raw );
		// Only photos this user may use.
		$t['scenes'] = array_values(
			array_filter(
				$t['scenes'],
				static function ( $s ) {
					return current_user_can( 'edit_post', $s['image'] );
				}
			)
		);
		$t = WBWVT_Core::sanitize_tour( $t ); // Drops doors that led to a removed room.
		if ( ! $t['scenes'] && '' === $t['embed'] && '' === $t['video'] ) {
			delete_post_meta( $post_id, WBWVT_Core::META );
			return;
		}
		update_post_meta( $post_id, WBWVT_Core::META, $t );
	}
}
