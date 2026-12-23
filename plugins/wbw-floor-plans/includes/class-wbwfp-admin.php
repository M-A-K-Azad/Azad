<?php
/**
 * Properties → Floor Plans settings and the "Floor plans" box on each property.
 *
 * @package WBWFloorPlans
 */

defined( 'ABSPATH' ) || exit;

class WBWFP_Admin {

	const PAGE = 'wbwfp';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 32 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes_wbw_property', array( __CLASS__, 'box' ) );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE );
	}

	public static function menu() {
		$title = __( 'WBW Property Floor Plans', 'wbw-floor-plans' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $title, __( 'Floor Plans', 'wbw-floor-plans' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $title, __( 'Floor Plans', 'wbw-floor-plans' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-floor-plans' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( false !== strpos( $hook, self::PAGE ) ) {
			wp_enqueue_style( 'wbwre-admin', WBWFP_URL . 'assets/wbwre-admin.css', array(), WBWFP_VERSION );
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wbwre-tabs', WBWFP_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWFP_VERSION, true );
		}
		if ( $screen && 'wbw_property' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'wbwfp-admin', WBWFP_URL . 'assets/admin-plans.js', array( 'jquery' ), WBWFP_VERSION, true );
			wp_localize_script(
				'wbwfp-admin',
				'WBWFPA',
				array(
					'pick'    => __( 'Choose the floor plan (image or PDF)', 'wbw-floor-plans' ),
					'pickPdf' => __( 'Choose a file to download (PDF or image)', 'wbw-floor-plans' ),
					'use'     => __( 'Use this file', 'wbw-floor-plans' ),
					'bad'     => __( 'Please choose an image (JPG, PNG or WebP) or a PDF file.', 'wbw-floor-plans' ),
					'confirm' => __( 'Remove this floor?', 'wbw-floor-plans' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwfp_group', WBWFP_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWFP_Core::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$o  = array(
			'layout' => isset( WBWFP_Core::layouts()[ $in['layout'] ?? '' ] ) ? $in['layout'] : $d['layout'],
			'accent' => $c ? $c : $d['accent'],
			'title'  => sanitize_text_field( $in['title'] ?? '' ),
		);
		foreach ( array( 'rooms', 'zoom', 'download', 'facts', 'pd_replace', 'basic_page' ) as $k ) {
			$o[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		return $o;
	}

	private static function check( $key, $o, $label ) {
		return '<label style="display:block;margin-bottom:6px"><input type="checkbox" name="' . esc_attr( WBWFP_Core::OPTION ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( $o[ $key ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWFP_Core::options();
		$n = WBWFP_Core::OPTION;
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Floor Plans', 'wbw-floor-plans' ), __( 'A plan for every floor with room sizes, a zoom viewer, PDF downloads and links into the 360° tour.', 'wbw-floor-plans' ), WBWFP_VERSION, WBWFP_SLUG, wbwfp_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Floor Plans', 'wbw-floor-plans' ) . '</h1>';
		}
		settings_errors();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#look" class="is-active"><?php esc_html_e( 'Look', 'wbw-floor-plans' ); ?></a>
			<a href="#property"><?php esc_html_e( 'Property page', 'wbw-floor-plans' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-floor-plans' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwfp_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="look"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Layout', 'wbw-floor-plans' ); ?></th><td>
					<?php foreach ( WBWFP_Core::layouts() as $k => $l ) : ?>
						<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $o['layout'], $k ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'A property with one floor always shows its plan without tabs.', 'wbw-floor-plans' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Show', 'wbw-floor-plans' ); ?></th><td><?php echo self::check( 'facts', $o, __( 'Floor size, bedrooms and bathrooms', 'wbw-floor-plans' ) ) . self::check( 'rooms', $o, __( 'Table of rooms with sizes', 'wbw-floor-plans' ) ) . self::check( 'zoom', $o, __( 'Zoom viewer (click the plan, then zoom with the mouse wheel, buttons or two fingers)', 'wbw-floor-plans' ) ) . self::check( 'download', $o, __( 'Download button', 'wbw-floor-plans' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><?php esc_html_e( 'Colour', 'wbw-floor-plans' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="property"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'WBW Property Details Pro', 'wbw-floor-plans' ); ?></th><td><?php echo self::check( 'pd_replace', $o, __( 'Show these floor plans in the "Floor plans" section of property pages', 'wbw-floor-plans' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><?php esc_html_e( 'Basic property page', 'wbw-floor-plans' ); ?></th><td><?php echo self::check( 'basic_page', $o, __( 'Add the floor plans under the description when Details Pro is not active', 'wbw-floor-plans' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<tr><th><label for="wbwfp_title"><?php esc_html_e( 'Section title', 'wbw-floor-plans' ); ?></label></th><td><input id="wbwfp_title" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>" placeholder="<?php esc_attr_e( 'Floor plans', 'wbw-floor-plans' ); ?>"></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-floor-plans' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Open a property', 'wbw-floor-plans' ); ?></h4><p><?php esc_html_e( 'Properties → All Properties → Edit, then scroll to the "Floor plans" box.', 'wbw-floor-plans' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add a floor', 'wbw-floor-plans' ); ?></h4><p><?php esc_html_e( 'Name it (Ground floor, First floor…), choose the plan image or PDF, and add the floor size, bedrooms and bathrooms.', 'wbw-floor-plans' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'List the rooms', 'wbw-floor-plans' ); ?></h4><p><?php esc_html_e( 'Add each room with its size, for example Living room, 6.2 × 4.8 m, 30 m². Pick a 360° room to show a "View in 360°" link.', 'wbw-floor-plans' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Update the property', 'wbw-floor-plans' ); ?></h4><p><?php esc_html_e( 'The plans appear on the property page in the layout you chose here.', 'wbw-floor-plans' ); ?></p></div>
			</div>
			<p><?php esc_html_e( 'Properties that only have images in the "Floor plans" field of the Media tab show those images as simple plans, so nothing is lost.', 'wbw-floor-plans' ); ?></p>
			<h3><?php esc_html_e( 'Shortcode and block', 'wbw-floor-plans' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-floor-plans' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-floor-plans' ); ?></th></tr>
				<tr><td><code>[wbw_property_floor_plans]</code></td><td><?php esc_html_e( 'The floor plans of the property you are on.', 'wbw-floor-plans' ); ?></td></tr>
				<tr><td><code>[wbw_property_floor_plans id="123" layout="accordion"]</code></td><td><?php esc_html_e( 'Layouts: tabs, accordion, thumbs, stack.', 'wbw-floor-plans' ); ?></td></tr>
				<tr><td><code>[wbw_property_floor_plans id="123" floor="2" rooms="0" download="0"]</code></td><td><?php esc_html_e( 'Opens on the second floor, without the room table and the download button.', 'wbw-floor-plans' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-floor-plans-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-floor-plans' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ property box */

	public static function box() {
		add_meta_box( 'wbwfp-plans', __( 'Floor plans', 'wbw-floor-plans' ), array( __CLASS__, 'box_html' ), 'wbw_property', 'normal', 'default' );
	}

	private static function file_preview( $aid ) {
		if ( ! $aid ) {
			return '';
		}
		if ( WBWFP_Core::is_pdf( $aid ) ) {
			return '<span class="wbwfp-a-pdf">PDF</span> ' . esc_html( basename( (string) get_attached_file( $aid ) ) );
		}
		return wp_get_attachment_image( $aid, 'thumbnail' );
	}

	private static function room_row( $f, $r, $room, $scenes ) {
		$base = 'wbwfp[' . $f . '][rooms][' . $r . ']';
		?>
		<tr class="wbwfp-a-room">
			<td><input type="text" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $room['name'] ); ?>" placeholder="<?php esc_attr_e( 'Living room', 'wbw-floor-plans' ); ?>"></td>
			<td><input type="text" name="<?php echo esc_attr( $base ); ?>[dims]" value="<?php echo esc_attr( $room['dims'] ); ?>" placeholder="6.2 × 4.8 m"></td>
			<td><input type="text" name="<?php echo esc_attr( $base ); ?>[area]" value="<?php echo esc_attr( $room['area'] ); ?>" placeholder="30 m²"></td>
			<td><?php if ( $scenes ) : ?>
				<select name="<?php echo esc_attr( $base ); ?>[scene]"><option value=""><?php esc_html_e( '—', 'wbw-floor-plans' ); ?></option><?php foreach ( $scenes as $id => $t ) : ?><option value="<?php echo esc_attr( $id ); ?>" <?php selected( $room['scene'], $id ); ?>><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select>
			<?php else : ?>
				<input type="text" name="<?php echo esc_attr( $base ); ?>[scene]" value="<?php echo esc_attr( $room['scene'] ); ?>" placeholder="<?php esc_attr_e( 'room ID', 'wbw-floor-plans' ); ?>" class="small-text">
			<?php endif; ?></td>
			<td><button type="button" class="button-link wbwfp-a-del-room" aria-label="<?php esc_attr_e( 'Remove room', 'wbw-floor-plans' ); ?>">✕</button></td>
		</tr>
		<?php
	}

	private static function floor_block( $i, $f, $scenes ) {
		$base = 'wbwfp[' . $i . ']';
		?>
		<div class="wbwfp-a-floor" data-f="<?php echo esc_attr( $i ); ?>">
			<div class="wbwfp-a-head"><input type="text" class="wbwfp-a-name" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $f['name'] ); ?>" placeholder="<?php esc_attr_e( 'Floor name, for example Ground floor', 'wbw-floor-plans' ); ?>">
				<button type="button" class="button-link wbwfp-a-up">↑ <?php esc_html_e( 'Move up', 'wbw-floor-plans' ); ?></button>
				<button type="button" class="button-link wbwfp-a-del" style="color:#b32d2e"><?php esc_html_e( 'Remove floor', 'wbw-floor-plans' ); ?></button></div>
			<div class="wbwfp-a-grid">
				<div class="wbwfp-a-files">
					<div class="wbwfp-a-file" data-kind="plan"><span class="wbwfp-a-prev"><?php echo self::file_preview( $f['file'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><input type="hidden" name="<?php echo esc_attr( $base ); ?>[file]" value="<?php echo (int) $f['file']; ?>"><button type="button" class="button wbwfp-a-pick"><?php esc_html_e( 'Plan image or PDF', 'wbw-floor-plans' ); ?></button></div>
					<div class="wbwfp-a-file" data-kind="pdf"><span class="wbwfp-a-prev"><?php echo self::file_preview( $f['pdf'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><input type="hidden" name="<?php echo esc_attr( $base ); ?>[pdf]" value="<?php echo (int) $f['pdf']; ?>"><button type="button" class="button wbwfp-a-pick"><?php esc_html_e( 'Download file (optional)', 'wbw-floor-plans' ); ?></button> <button type="button" class="button-link wbwfp-a-clear"><?php esc_html_e( 'Clear', 'wbw-floor-plans' ); ?></button></div>
				</div>
				<div class="wbwfp-a-fields">
					<label><?php esc_html_e( 'Floor size', 'wbw-floor-plans' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[size]" value="<?php echo esc_attr( $f['size'] ); ?>" placeholder="1,250 sq ft"></label>
					<label><?php esc_html_e( 'Bedrooms', 'wbw-floor-plans' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[beds]" value="<?php echo esc_attr( $f['beds'] ); ?>" class="small-text"></label>
					<label><?php esc_html_e( 'Bathrooms', 'wbw-floor-plans' ); ?><input type="text" name="<?php echo esc_attr( $base ); ?>[baths]" value="<?php echo esc_attr( $f['baths'] ); ?>" class="small-text"></label>
					<label class="is-wide"><?php esc_html_e( 'Description (optional)', 'wbw-floor-plans' ); ?><textarea name="<?php echo esc_attr( $base ); ?>[desc]" rows="2"><?php echo esc_textarea( $f['desc'] ); ?></textarea></label>
				</div>
			</div>
			<table class="wbwfp-a-rooms" data-next="<?php echo (int) count( $f['rooms'] ); ?>"><thead><tr><th><?php esc_html_e( 'Room', 'wbw-floor-plans' ); ?></th><th><?php esc_html_e( 'Size', 'wbw-floor-plans' ); ?></th><th><?php esc_html_e( 'Area', 'wbw-floor-plans' ); ?></th><th><?php esc_html_e( '360° room', 'wbw-floor-plans' ); ?></th><th></th></tr></thead><tbody>
				<?php
				foreach ( array_values( $f['rooms'] ) as $r => $room ) {
					self::room_row( $i, $r, $room, $scenes );
				}
				?>
			</tbody></table>
			<p><button type="button" class="button wbwfp-a-add-room"><?php esc_html_e( 'Add a room', 'wbw-floor-plans' ); ?></button></p>
		</div>
		<?php
	}

	public static function box_html( $post ) {
		wp_nonce_field( 'wbwfp_save', 'wbwfp_nonce' );
		$plans  = get_post_meta( $post->ID, WBWFP_Core::META, true );
		$plans  = is_array( $plans ) ? $plans : array();
		$scenes = WBWFP_Core::tour_scenes( $post->ID );
		$empty  = array( 'name' => '', 'level' => 0, 'file' => 0, 'pdf' => 0, 'size' => '', 'beds' => '', 'baths' => '', 'desc' => '', 'rooms' => array() );
		?>
		<style>.wbwfp-a-floor{border:1px solid #dcdcde;border-radius:10px;padding:12px;margin-bottom:12px;background:#fff}.wbwfp-a-head{display:flex;gap:12px;align-items:center;margin-bottom:10px}.wbwfp-a-name{flex:1;font-size:15px;font-weight:600}.wbwfp-a-grid{display:grid;grid-template-columns:260px 1fr;gap:14px}.wbwfp-a-file{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px}.wbwfp-a-prev img{width:72px;height:72px;object-fit:contain;border:1px solid #dcdcde;border-radius:6px;background:#f6f7f7;display:block}.wbwfp-a-pdf{display:inline-block;padding:3px 6px;border-radius:4px;background:#b32d2e;color:#fff;font-weight:700;font-size:11px}.wbwfp-a-fields{display:flex;flex-wrap:wrap;gap:10px}.wbwfp-a-fields label{display:flex;flex-direction:column;gap:3px;font-size:12px;color:#50575e}.wbwfp-a-fields .is-wide{flex:1 1 100%}.wbwfp-a-fields textarea{width:100%}.wbwfp-a-rooms{width:100%;margin-top:10px;border-collapse:collapse}.wbwfp-a-rooms th{text-align:left;font-size:12px;color:#50575e;padding:4px}.wbwfp-a-rooms td{padding:3px 4px}.wbwfp-a-rooms input[type=text]{width:100%}.wbwfp-a-rooms td:last-child{width:24px}@media(max-width:900px){.wbwfp-a-grid{grid-template-columns:1fr}}</style>
		<div class="wbwfp-a" data-next="<?php echo (int) count( $plans ); ?>">
			<?php if ( ! $plans ) : ?>
				<p class="description wbwfp-a-hint"><?php esc_html_e( 'No floors yet. Click "Add a floor". Until then the "Floor plans" images of the Media tab are shown.', 'wbw-floor-plans' ); ?></p>
			<?php endif; ?>
			<div class="wbwfp-a-list">
				<?php
				foreach ( array_values( $plans ) as $i => $f ) {
					self::floor_block( $i, array_merge( $empty, $f ), $scenes );
				}
				?>
			</div>
			<p><button type="button" class="button button-primary wbwfp-a-add"><?php esc_html_e( 'Add a floor', 'wbw-floor-plans' ); ?></button>
				<?php if ( ! $scenes ) : ?><span class="description"><?php esc_html_e( 'Tip: with WBW Virtual Property Tour, each room can link to its 360° photo.', 'wbw-floor-plans' ); ?></span><?php endif; ?></p>
			<script type="text/html" class="wbwfp-a-tmpl-room"><?php self::room_row( '__f__', '__r__', array( 'name' => '', 'dims' => '', 'area' => '', 'scene' => '' ), $scenes ); ?></script>
			<script type="text/html" class="wbwfp-a-tmpl-floor"><?php self::floor_block( '__f__', $empty, $scenes ); ?></script>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwfp_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwfp_nonce'] ), 'wbwfp_save' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in    = isset( $_POST['wbwfp'] ) && is_array( $_POST['wbwfp'] ) ? wp_unslash( $_POST['wbwfp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned field by field in sanitize_plans().
		$plans = WBWFP_Core::sanitize_plans( array_values( $in ) );
		foreach ( $plans as $i => &$f ) {
			$f['level'] = $i;
			// Only files this user may use.
			foreach ( array( 'file', 'pdf' ) as $k ) {
				if ( $f[ $k ] && ! current_user_can( 'edit_post', $f[ $k ] ) ) {
					$f[ $k ] = 0;
				}
			}
		}
		unset( $f );
		$plans ? update_post_meta( $post_id, WBWFP_Core::META, $plans ) : delete_post_meta( $post_id, WBWFP_Core::META );
	}
}
