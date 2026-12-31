<?php
/**
 * Front end: [wbw_submit_property] (step-by-step form, also for editing) and
 * [wbw_my_properties] (the owner's dashboard), plus the two blocks.
 *
 * @package WBWPropertySubmission
 */

defined( 'ABSPATH' ) || exit;

class WBWSUB_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'wbw_submit_property', array( __CLASS__, 'form' ) );
		add_shortcode( 'wbw_my_properties', array( __CLASS__, 'dashboard' ) );
	}

	public static function register() {
		$o = WBWSUB_Core::options();
		wp_register_style( 'wbwsub', WBWSUB_URL . 'assets/submit.css', array(), WBWSUB_VERSION );
		wp_add_inline_style( 'wbwsub', '.wbwsub{--wbwsub-accent:' . sanitize_hex_color( $o['accent'] ) . '}' );
		wp_register_script( 'wbwsub', WBWSUB_URL . 'assets/submit.js', array(), WBWSUB_VERSION, true );
		wp_localize_script(
			'wbwsub',
			'WBWSUB',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'maxPhotos' => (int) $o['max_photos'],
				'maxMb'     => (int) $o['max_mb'],
				'required'  => __( 'Please fill in this field.', 'wbw-property-submission' ),
				'tooBig'    => __( 'is too big', 'wbw-property-submission' ),
				'tooMany'   => __( 'Too many photos. The limit is', 'wbw-property-submission' ),
				'sending'   => __( 'Uploading… please keep this page open', 'wbw-property-submission' ),
				'err'       => __( 'Sorry, something went wrong. Please try again.', 'wbw-property-submission' ),
				'cover'     => __( 'Cover', 'wbw-property-submission' ),
				'remove'    => __( 'Remove photo', 'wbw-property-submission' ),
				'sure'      => __( 'Delete this property? This cannot be undone.', 'wbw-property-submission' ),
				'view'      => __( 'View property', 'wbw-property-submission' ),
				'dash'      => __( 'Go to My Properties', 'wbw-property-submission' ),
			)
		);
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwsub-block', WBWSUB_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n', 'wp-components' ), WBWSUB_VERSION, true );
			register_block_type( 'wbw/submit-property', array( 'editor_script' => 'wbwsub-block', 'render_callback' => array( __CLASS__, 'form' ) ) );
			register_block_type( 'wbw/my-properties', array( 'editor_script' => 'wbwsub-block', 'render_callback' => array( __CLASS__, 'dashboard' ) ) );
		}
	}

	private static function enqueue() {
		wp_enqueue_style( 'wbwsub' );
		wp_enqueue_script( 'wbwsub' );
	}

	private static function login_box( $text ) {
		$h  = '<div class="wbwsub wbwsub-login"><p>' . esc_html( $text ) . '</p>';
		$h .= wp_login_form( array( 'echo' => false, 'redirect' => esc_url_raw( home_url( add_query_arg( array() ) ) ) ) );
		if ( get_option( 'users_can_register' ) ) {
			$h .= '<p><a href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'No account yet? Register free', 'wbw-property-submission' ) . '</a></p>';
		}
		return $h . '</div>';
	}

	/* ------------------------------------------------------------ form */

	private static function terms( $tax ) {
		$t = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'wbw_property_purpose' === $tax ? 'term_id' : 'name' ) );
		return is_wp_error( $t ) ? array() : $t;
	}

	private static function term_of( $id, $tax ) {
		if ( ! $id ) {
			return 0;
		}
		$t = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
		return is_wp_error( $t ) || ! $t ? 0 : (int) $t[0];
	}

	/** Location terms as an indented list (Division → District → Area). */
	private static function location_options( $sel ) {
		$terms = self::terms( 'wbw_property_location' );
		$kids  = array();
		foreach ( $terms as $t ) {
			$kids[ (int) $t->parent ][] = $t;
		}
		$out  = '';
		$walk = static function ( $parent, $depth ) use ( &$walk, &$out, $kids, $sel ) {
			foreach ( $kids[ $parent ] ?? array() as $t ) {
				$out .= '<option value="' . (int) $t->term_id . '"' . selected( $sel, $t->term_id, false ) . '>' . str_repeat( '— ', $depth ) . esc_html( $t->name ) . '</option>';
				$walk( (int) $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $out;
	}

	private static function input( $name, $label, $value, $args = array() ) {
		$args = wp_parse_args( $args, array( 'type' => 'text', 'req' => false, 'help' => '', 'wide' => false, 'attrs' => '', 'ph' => '' ) );
		$id   = 'wbwsub-' . $name;
		$h    = '<p class="wbwsub-f' . ( $args['wide'] ? ' is-wide' : '' ) . '" data-field="' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $args['req'] ? ' <span class="wbwsub-req" aria-hidden="true">*</span>' : '' ) . '</label>';
		if ( 'textarea' === $args['type'] ) {
			$h .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="7"' . ( $args['req'] ? ' required' : '' ) . ' placeholder="' . esc_attr( $args['ph'] ) . '" ' . $args['attrs'] . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			$h .= '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $args['type'] ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( $args['req'] ? ' required' : '' ) . ' placeholder="' . esc_attr( $args['ph'] ) . '" ' . $args['attrs'] . '>';
		}
		if ( $args['help'] ) {
			$h .= '<small>' . esc_html( $args['help'] ) . '</small>';
		}
		return $h . '</p>';
	}

	private static function select( $name, $label, $options, $sel, $req = false ) {
		$h = '<p class="wbwsub-f" data-field="' . esc_attr( $name ) . '"><label for="wbwsub-' . esc_attr( $name ) . '">' . esc_html( $label ) . ( $req ? ' <span class="wbwsub-req" aria-hidden="true">*</span>' : '' ) . '</label><select id="wbwsub-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . '>';
		foreach ( $options as $v => $l ) {
			$h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $sel, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select></p>';
	}

	/** Nothing works without WBW Property Manager. Visitors see nothing, administrators a hint. */
	private static function missing() {
		return current_user_can( 'activate_plugins' ) ? '<p>' . esc_html__( 'WBW Property Submission needs the free WBW Property Manager plugin.', 'wbw-property-submission' ) . '</p>' : '';
	}

	public static function form( $atts = array() ) {
		if ( ! class_exists( 'WBWPM_Data' ) ) {
			return self::missing();
		}
		$o    = WBWSUB_Core::options();
		$user = wp_get_current_user();
		self::enqueue();
		if ( ! $user->exists() && 'users' === $o['who'] ) {
			return self::login_box( __( 'Please log in to list your property.', 'wbw-property-submission' ) );
		}
		$edit = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- read only; ownership is checked.
		if ( $edit && ! WBWSUB_Core::is_owner( $edit ) ) {
			return '<div class="wbwsub wbwsub-note">' . esc_html__( 'You can only edit your own properties.', 'wbw-property-submission' ) . '</div>';
		}
		if ( ! $edit && $user->exists() && $o['max_per_user'] && WBWSUB_Core::user_count( $user->ID ) >= $o['max_per_user'] && ! current_user_can( 'edit_others_posts' ) ) {
			/* translators: %d: number */
			return '<div class="wbwsub wbwsub-note">' . esc_html( sprintf( __( 'You can list up to %d properties. Delete one in My Properties to add another.', 'wbw-property-submission' ), $o['max_per_user'] ) ) . ' <a href="' . esc_url( WBWSUB_Core::page_url( 'dash' ) ) . '">' . esc_html__( 'My Properties', 'wbw-property-submission' ) . '</a></div>';
		}
		$m = static function ( $k, $d = '' ) use ( $edit ) {
			return $edit ? (string) get_post_meta( $edit, '_wbw_' . $k, true ) : $d;
		};
		$name  = $m( 'agent_name', $user->exists() ? $user->display_name : '' );
		$email = $m( 'agent_email', $user->exists() ? $user->user_email : '' );
		if ( ! $edit && $user->exists() ) {
			$last = get_posts( array( 'post_type' => WBWSUB_Core::CPT, 'author' => $user->ID, 'numberposts' => 1, 'post_status' => array( 'publish', 'pending', 'draft' ), 'fields' => 'ids' ) );
			$prev = $last ? $last[0] : 0;
		} else {
			$prev = 0;
		}
		$phone = $edit ? $m( 'agent_phone' ) : ( $prev ? (string) get_post_meta( $prev, '_wbw_agent_phone', true ) : '' );
		$wa    = $edit ? $m( 'agent_whatsapp' ) : ( $prev ? (string) get_post_meta( $prev, '_wbw_agent_whatsapp', true ) : '' );

		$purpose = self::term_of( $edit, 'wbw_property_purpose' );
		$type    = self::term_of( $edit, 'wbw_property_type' );
		$loc     = self::term_of( $edit, 'wbw_property_location' );
		$amen    = $edit ? wp_get_object_terms( $edit, 'wbw_property_amenity', array( 'fields' => 'ids' ) ) : array();
		$amen    = is_wp_error( $amen ) ? array() : array_map( 'intval', $amen );
		$units   = WBWPM_Data::area_units();
		$rej     = $edit ? (string) get_post_meta( $edit, WBWSUB_Core::P . 'rejected', true ) : '';
		$cur     = WBWPM_Data::opt( 'currency' );

		$steps = array(
			'basics'   => __( 'Basics', 'wbw-property-submission' ),
			'details'  => __( 'Details', 'wbw-property-submission' ),
			'location' => __( 'Location', 'wbw-property-submission' ),
			'photos'   => __( 'Photos', 'wbw-property-submission' ),
			'contact'  => __( 'Contact', 'wbw-property-submission' ),
		);
		ob_start();
		?>
		<div class="wbwsub wbwsub-wrap">
			<?php if ( $rej ) : ?>
				<div class="wbwsub-alert"><strong><?php esc_html_e( 'Please change this before we can publish it:', 'wbw-property-submission' ); ?></strong><br><?php echo nl2br( esc_html( $rej ) ); ?></div>
			<?php endif; ?>
			<h2 class="wbwsub-title"><?php echo esc_html( $edit ? __( 'Edit your property', 'wbw-property-submission' ) : $o['form_title'] ); ?></h2>
			<ol class="wbwsub-progress" aria-label="<?php esc_attr_e( 'Steps', 'wbw-property-submission' ); ?>">
				<?php $i = 0; foreach ( $steps as $k => $label ) : ?>
					<li data-step-dot="<?php echo esc_attr( $k ); ?>"<?php echo 0 === $i++ ? ' class="is-current" aria-current="step"' : ''; ?>><span><?php echo (int) $i; ?></span><b><?php echo esc_html( $label ); ?></b></li>
				<?php endforeach; ?>
			</ol>
			<form class="wbwsub-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="wbwsub_submit">
				<input type="hidden" name="edit" value="<?php echo (int) $edit; ?>">
				<input type="hidden" name="t" value="<?php echo esc_attr( (string) time() ); ?>">
				<?php wp_nonce_field( 'wbwsub_submit', 'wbwsub_nonce', false ); ?>
				<p class="wbwsub-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></p>

				<fieldset class="wbwsub-step is-current" data-step="basics">
					<legend><?php esc_html_e( 'What are you listing?', 'wbw-property-submission' ); ?></legend>
					<div class="wbwsub-f is-wide" data-field="purpose" role="radiogroup" aria-label="<?php esc_attr_e( 'Listing purpose', 'wbw-property-submission' ); ?>">
						<span class="wbwsub-lab"><?php esc_html_e( 'I want to', 'wbw-property-submission' ); ?> <span class="wbwsub-req" aria-hidden="true">*</span></span>
						<div class="wbwsub-pills">
							<?php foreach ( self::terms( 'wbw_property_purpose' ) as $j => $t ) : ?>
								<label class="wbwsub-pill"><input type="radio" name="purpose" value="<?php echo (int) $t->term_id; ?>" <?php checked( $purpose ? $purpose : ( 0 === $j ? $t->term_id : 0 ), $t->term_id ); ?> required><span><?php echo esc_html( $t->name ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</div>
					<?php
					$types = array( '' => __( 'Choose…', 'wbw-property-submission' ) );
					foreach ( self::terms( 'wbw_property_type' ) as $t ) {
						$types[ $t->term_id ] = $t->name;
					}
					echo self::select( 'type', __( 'Property type', 'wbw-property-submission' ), $types, $type, true ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo self::input( 'title', __( 'Title', 'wbw-property-submission' ), $edit ? get_the_title( $edit ) : '', array( 'req' => true, 'wide' => true, 'ph' => __( 'e.g. 3 bedroom apartment with lake view in Gulshan', 'wbw-property-submission' ), 'attrs' => 'maxlength="120" minlength="5"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					/* translators: %s: currency symbol */
					echo self::input( 'price', sprintf( __( 'Price (%s)', 'wbw-property-submission' ), $cur ), $m( 'price' ), array( 'type' => 'number', 'attrs' => 'min="0" step="any" inputmode="decimal"', 'help' => __( 'Leave empty to show "Call for price".', 'wbw-property-submission' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					if ( WBWSUB_Core::shows( 'price_suffix' ) ) {
						echo self::input( 'price_suffix', __( 'Price note', 'wbw-property-submission' ), $m( 'price_suffix' ), array( 'ph' => __( '/month, negotiable…', 'wbw-property-submission' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</fieldset>

				<fieldset class="wbwsub-step" data-step="details" hidden>
					<legend><?php esc_html_e( 'Tell buyers about it', 'wbw-property-submission' ); ?></legend>
					<?php
					foreach ( array( 'bedrooms' => __( 'Bedrooms', 'wbw-property-submission' ), 'bathrooms' => __( 'Bathrooms', 'wbw-property-submission' ), 'parking' => __( 'Parking spaces', 'wbw-property-submission' ), 'year_built' => __( 'Year built', 'wbw-property-submission' ) ) as $k => $label ) {
						if ( WBWSUB_Core::shows( $k ) ) {
							echo self::input( $k, $label, $m( $k ), array( 'type' => 'number', 'attrs' => 'min="0" inputmode="numeric"' . ( 'year_built' === $k ? ' max="' . ( (int) gmdate( 'Y' ) + 5 ) . '"' : ' max="99"' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
					}
					if ( WBWSUB_Core::shows( 'size' ) ) {
						echo self::input( 'size', __( 'Size', 'wbw-property-submission' ), $m( 'size' ), array( 'type' => 'number', 'attrs' => 'min="0" step="any" inputmode="decimal"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						echo self::select( 'size_unit', __( 'Size unit', 'wbw-property-submission' ), $units, $m( 'size_unit', (string) WBWPM_Data::opt( 'area_unit' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					if ( WBWSUB_Core::shows( 'furnishing' ) ) {
						echo self::select( 'furnishing', __( 'Furnishing', 'wbw-property-submission' ), WBWPM_Data::furnishing(), $m( 'furnishing' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					if ( WBWSUB_Core::shows( 'floor_no' ) ) {
						echo self::input( 'floor_no', __( 'Floor number', 'wbw-property-submission' ), $m( 'floor_no' ), array( 'ph' => __( 'e.g. 5th', 'wbw-property-submission' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo self::input( 'description', __( 'Description', 'wbw-property-submission' ), $edit ? WBWSUB_Core::to_text( get_post_field( 'post_content', $edit ) ) : '', array( 'type' => 'textarea', 'req' => true, 'wide' => true, 'attrs' => 'minlength="30" maxlength="5000"', 'ph' => __( 'What makes it special? Rooms, views, condition, what is nearby…', 'wbw-property-submission' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					$amenities = WBWSUB_Core::shows( 'amenities' ) ? self::terms( 'wbw_property_amenity' ) : array();
					if ( $amenities ) :
						?>
						<div class="wbwsub-f is-wide" data-field="amenities"><span class="wbwsub-lab"><?php esc_html_e( 'Amenities', 'wbw-property-submission' ); ?></span>
							<div class="wbwsub-checks">
								<?php foreach ( $amenities as $t ) : ?>
									<label class="wbwsub-pill is-check"><input type="checkbox" name="amenities[]" value="<?php echo (int) $t->term_id; ?>" <?php checked( in_array( (int) $t->term_id, $amen, true ) ); ?>><span><?php echo esc_html( $t->name ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</fieldset>

				<fieldset class="wbwsub-step" data-step="location" hidden>
					<legend><?php esc_html_e( 'Where is it?', 'wbw-property-submission' ); ?></legend>
					<?php
					$locs = self::location_options( $loc );
					if ( $locs ) {
						echo '<p class="wbwsub-f is-wide" data-field="location"><label for="wbwsub-location">' . esc_html__( 'Area', 'wbw-property-submission' ) . ' <span class="wbwsub-req" aria-hidden="true">*</span></label><select id="wbwsub-location" name="location" required><option value="">' . esc_html__( 'Choose…', 'wbw-property-submission' ) . '</option>' . $locs . '</select></p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in location_options().
					}
					echo self::input( 'address', __( 'Address', 'wbw-property-submission' ), $m( 'address' ), array( 'req' => true, 'wide' => true, 'ph' => __( 'House, road, area', 'wbw-property-submission' ), 'attrs' => 'autocomplete="street-address"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					if ( WBWSUB_Core::shows( 'zip' ) ) {
						echo self::input( 'zip', __( 'ZIP / Postal code', 'wbw-property-submission' ), $m( 'zip' ), array( 'attrs' => 'autocomplete="postal-code"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</fieldset>

				<fieldset class="wbwsub-step" data-step="photos" hidden>
					<legend><?php esc_html_e( 'Add photos', 'wbw-property-submission' ); ?></legend>
					<div class="wbwsub-f is-wide" data-field="photos">
						<label class="wbwsub-drop" for="wbwsub-photos">
							<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path fill="currentColor" d="M19 7v2.99s-1.99.01-2 0V7h-3s.01-1.99 0-2h3V2h2v3h3v2h-3zm-3 4V8h-3V5H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2v-8h-3zM5 19l3-4 2 3 3-4 4 5H5z"/></svg>
							<b><?php esc_html_e( 'Tap to add photos', 'wbw-property-submission' ); ?></b>
							<?php /* translators: 1: number of photos 2: size in MB */ ?>
							<small><?php echo esc_html( sprintf( __( 'JPG, PNG or WebP · up to %1$d photos · %2$d MB each. The first photo is the cover.', 'wbw-property-submission' ), $o['max_photos'], $o['max_mb'] ) ); ?></small>
							<input id="wbwsub-photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
						</label>
						<ul class="wbwsub-thumbs" aria-live="polite">
							<?php foreach ( $edit ? WBWSUB_Core::photos( $edit ) : array() as $n => $aid ) : ?>
								<li class="is-old"><?php echo wp_get_attachment_image( $aid, 'thumbnail', false, array( 'alt' => '' ) ); ?><input type="hidden" name="keep[]" value="<?php echo (int) $aid; ?>"><?php if ( 0 === $n ) : ?><em><?php esc_html_e( 'Cover', 'wbw-property-submission' ); ?></em><?php endif; ?><button type="button" class="wbwsub-x" aria-label="<?php esc_attr_e( 'Remove photo', 'wbw-property-submission' ); ?>">&times;</button></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( (int) $o['min_photos'] > 0 ) : ?>
							<?php /* translators: %d: number */ ?>
							<small class="wbwsub-min" data-min="<?php echo (int) $o['min_photos']; ?>"><?php echo esc_html( sprintf( _n( 'At least %d photo is needed.', 'At least %d photos are needed.', $o['min_photos'], 'wbw-property-submission' ), $o['min_photos'] ) ); ?></small>
						<?php endif; ?>
					</div>
					<?php
					if ( WBWSUB_Core::shows( 'video_url' ) ) {
						echo self::input( 'video_url', __( 'Video link (optional)', 'wbw-property-submission' ), $m( 'video_url' ), array( 'type' => 'url', 'wide' => true, 'ph' => 'https://www.youtube.com/watch?v=…' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</fieldset>

				<fieldset class="wbwsub-step" data-step="contact" hidden>
					<legend><?php esc_html_e( 'How can buyers reach you?', 'wbw-property-submission' ); ?></legend>
					<?php
					echo self::input( 'agent_name', __( 'Your name', 'wbw-property-submission' ), $name, array( 'req' => true, 'attrs' => 'autocomplete="name" maxlength="100"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					echo self::input( 'agent_phone', __( 'Phone', 'wbw-property-submission' ), $phone, array( 'type' => 'tel', 'req' => true, 'attrs' => 'autocomplete="tel" maxlength="40"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					if ( WBWSUB_Core::shows( 'agent_whatsapp' ) ) {
						echo self::input( 'agent_whatsapp', __( 'WhatsApp number', 'wbw-property-submission' ), $wa, array( 'type' => 'tel', 'attrs' => 'maxlength="40"', 'help' => __( 'With country code, e.g. 8801712345678', 'wbw-property-submission' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo self::input( 'agent_email', __( 'Email', 'wbw-property-submission' ), $email, array( 'type' => 'email', 'req' => ! $user->exists(), 'attrs' => 'autocomplete="email" maxlength="120"', 'help' => $user->exists() ? '' : ( $o['create_account'] ? __( 'We create a free account with this email so you can change the listing later.', 'wbw-property-submission' ) : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
					<?php if ( '' !== $o['consent'] ) : ?>
						<p class="wbwsub-f is-wide" data-field="consent"><label class="wbwsub-consent"><input type="checkbox" name="consent" value="1" required <?php checked( (bool) $edit ); ?>> <?php echo esc_html( $o['consent'] ); ?></label></p>
					<?php endif; ?>
				</fieldset>

				<div class="wbwsub-msg" role="alert" aria-live="assertive"></div>
				<div class="wbwsub-nav">
					<button type="button" class="wbwsub-btn is-ghost" data-prev hidden><?php esc_html_e( 'Back', 'wbw-property-submission' ); ?></button>
					<button type="button" class="wbwsub-btn" data-next><?php esc_html_e( 'Next', 'wbw-property-submission' ); ?></button>
					<button type="submit" class="wbwsub-btn" data-submit hidden><?php echo esc_html( $edit ? __( 'Save changes', 'wbw-property-submission' ) : $o['button'] ); ?></button>
				</div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function dashboard() {
		if ( ! class_exists( 'WBWPM_Data' ) ) {
			return self::missing();
		}
		self::enqueue();
		if ( ! is_user_logged_in() ) {
			return self::login_box( __( 'Log in to see and manage your properties.', 'wbw-property-submission' ) );
		}
		$ids = get_posts(
			array(
				'post_type'   => WBWSUB_Core::CPT,
				'post_status' => array( 'publish', 'pending', 'draft', 'future', 'private' ),
				'author'      => get_current_user_id(),
				'numberposts' => 100,
				'fields'      => 'ids',
			)
		);
		$msg   = isset( $_GET['wbwsub_msg'] ) ? sanitize_key( $_GET['wbwsub_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts = array(
			'live'    => __( 'Your property is live!', 'wbw-property-submission' ),
			'pending' => __( 'Thank you! Your property has been sent for review.', 'wbw-property-submission' ),
			'deleted' => __( 'The property has been deleted.', 'wbw-property-submission' ),
			'marked'  => __( 'Status updated.', 'wbw-property-submission' ),
		);
		$counts = array( 'live' => 0, 'pending' => 0, 'rejected' => 0 );
		foreach ( $ids as $id ) {
			$k = WBWSUB_Core::owner_status( $id )[0];
			if ( isset( $counts[ $k ] ) ) {
				++$counts[ $k ];
			}
		}
		$sold = get_term_by( 'slug', 'sold', 'wbw_property_status' );
		$rent = get_term_by( 'slug', 'rented', 'wbw_property_status' );
		ob_start();
		?>
		<div class="wbwsub wbwsub-dash">
			<?php if ( isset( $texts[ $msg ] ) ) : ?>
				<div class="wbwsub-ok" role="status"><?php echo esc_html( $texts[ $msg ] ); ?></div>
			<?php endif; ?>
			<div class="wbwsub-dash-head">
				<div class="wbwsub-stats">
					<span><b><?php echo (int) count( $ids ); ?></b> <?php esc_html_e( 'Properties', 'wbw-property-submission' ); ?></span>
					<span class="is-live"><b><?php echo (int) $counts['live']; ?></b> <?php esc_html_e( 'Live', 'wbw-property-submission' ); ?></span>
					<span class="is-pending"><b><?php echo (int) $counts['pending']; ?></b> <?php esc_html_e( 'In review', 'wbw-property-submission' ); ?></span>
					<?php if ( $counts['rejected'] ) : ?>
						<span class="is-rejected"><b><?php echo (int) $counts['rejected']; ?></b> <?php esc_html_e( 'Need changes', 'wbw-property-submission' ); ?></span>
					<?php endif; ?>
				</div>
				<a class="wbwsub-btn" href="<?php echo esc_url( WBWSUB_Core::page_url( 'submit' ) ); ?>">+ <?php esc_html_e( 'Add a property', 'wbw-property-submission' ); ?></a>
			</div>
			<?php if ( ! $ids ) : ?>
				<div class="wbwsub-empty"><p><?php esc_html_e( 'You have not listed a property yet.', 'wbw-property-submission' ); ?></p></div>
			<?php else : ?>
				<ul class="wbwsub-list">
					<?php
					foreach ( $ids as $id ) :
						list( $key, $label, $extra ) = WBWSUB_Core::owner_status( $id );
						$st    = wp_get_object_terms( $id, 'wbw_property_status', array( 'fields' => 'slugs' ) );
						$st    = is_wp_error( $st ) ? array() : $st;
						$act   = static function ( $do ) use ( $id ) {
							return wp_nonce_url( admin_url( 'admin-post.php?action=wbwsub_owner&do=' . $do . '&id=' . $id ), 'wbwsub_owner_' . $id );
						};
						$views = (int) get_post_meta( $id, '_wbw_views', true );
						?>
						<li class="wbwsub-item">
							<a class="wbwsub-item-img" href="<?php echo esc_url( 'publish' === get_post_status( $id ) ? get_permalink( $id ) : WBWSUB_Core::page_url( 'submit', array( 'edit' => $id ) ) ); ?>" tabindex="-1" aria-hidden="true">
								<?php echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'medium', array( 'alt' => '', 'loading' => 'lazy' ) ) : '<span class="wbwsub-noimg"></span>'; ?>
							</a>
							<div class="wbwsub-item-body">
								<span class="wbwsub-badge is-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></span>
								<?php if ( in_array( 'sold', $st, true ) || in_array( 'rented', $st, true ) ) : ?>
									<span class="wbwsub-badge is-sold"><?php echo esc_html( in_array( 'sold', $st, true ) ? __( 'Sold', 'wbw-property-submission' ) : __( 'Rented', 'wbw-property-submission' ) ); ?></span>
								<?php endif; ?>
								<h3><?php echo esc_html( get_the_title( $id ) ); ?></h3>
								<p class="wbwsub-meta"><?php echo esc_html( WBWPM_Data::format_price( $id ) ); ?> · <?php echo esc_html( (string) get_post_meta( $id, '_wbw_code', true ) ); ?><?php if ( 'live' === $key ) : ?> · <?php /* translators: %s: number */ echo esc_html( sprintf( _n( '%s view', '%s views', $views, 'wbw-property-submission' ), number_format_i18n( $views ) ) ); ?><?php endif; ?></p>
								<?php if ( $extra ) : ?>
									<p class="wbwsub-reason"><?php echo nl2br( esc_html( $extra ) ); ?></p>
								<?php endif; ?>
								<p class="wbwsub-actions">
									<a href="<?php echo esc_url( WBWSUB_Core::page_url( 'submit', array( 'edit' => $id ) ) ); ?>"><?php echo esc_html( 'rejected' === $key ? __( 'Edit and send again', 'wbw-property-submission' ) : __( 'Edit', 'wbw-property-submission' ) ); ?></a>
									<?php if ( 'live' === $key ) : ?>
										<a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php esc_html_e( 'View', 'wbw-property-submission' ); ?></a>
										<?php if ( $sold && ! in_array( 'sold', $st, true ) && ! in_array( 'rented', $st, true ) ) : ?>
											<a href="<?php echo esc_url( $act( 'sold' ) ); ?>"><?php esc_html_e( 'Mark as sold', 'wbw-property-submission' ); ?></a>
										<?php endif; ?>
										<?php if ( $rent && ! in_array( 'sold', $st, true ) && ! in_array( 'rented', $st, true ) ) : ?>
											<a href="<?php echo esc_url( $act( 'rented' ) ); ?>"><?php esc_html_e( 'Mark as rented', 'wbw-property-submission' ); ?></a>
										<?php endif; ?>
										<?php if ( in_array( 'sold', $st, true ) || in_array( 'rented', $st, true ) ) : ?>
											<a href="<?php echo esc_url( $act( 'available' ) ); ?>"><?php esc_html_e( 'Available again', 'wbw-property-submission' ); ?></a>
										<?php endif; ?>
									<?php endif; ?>
									<a class="is-del" data-wbwsub-del href="<?php echo esc_url( $act( 'delete' ) ); ?>"><?php esc_html_e( 'Delete', 'wbw-property-submission' ); ?></a>
								</p>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
