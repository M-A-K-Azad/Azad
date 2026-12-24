<?php
/**
 * "Save this search" button and pop-up, the "My alerts" page, shortcodes and blocks.
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'dialog' ), 5 );
		add_shortcode( 'wbw_save_search', array( __CLASS__, 'save_button' ) );
		add_shortcode( 'wbw_property_alerts', array( __CLASS__, 'manage_view' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	public static function register() {
		$o = WBWAL_Core::options();
		wp_register_style( 'wbwal', WBWAL_URL . 'assets/alerts.css', array(), WBWAL_VERSION );
		wp_register_script( 'wbwal', WBWAL_URL . 'assets/alerts.js', array(), WBWAL_VERSION, true );
		wp_localize_script(
			'wbwal',
			'WBWAL',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wbwal' ),
				'auto'    => (int) $o['auto_button'],
				'button'  => $o['button'],
				'all'     => __( 'All new properties', 'wbw-property-alerts' ),
				'saving'  => __( 'Saving…', 'wbw-property-alerts' ),
				'failed'  => __( 'Sorry, something went wrong. Please try again.', 'wbw-property-alerts' ),
				'manage'  => __( 'See my alerts', 'wbw-property-alerts' ),
			)
		);
		wp_register_script( 'wbwal-block', WBWAL_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWAL_VERSION, true );
		register_block_type(
			'wbw/save-search',
			array(
				'editor_script'   => 'wbwal-block',
				'editor_style'    => 'wbwal',
				'attributes'      => array( 'label' => array( 'type' => 'string', 'default' => '' ) ),
				'render_callback' => static function ( $a ) {
					return self::save_button( $a );
				},
			)
		);
		register_block_type(
			'wbw/property-alerts',
			array(
				'editor_script'   => 'wbwal-block',
				'editor_style'    => 'wbwal',
				'render_callback' => static function () {
					return self::manage_view();
				},
			)
		);
	}

	/** Pages with a property search get the automatic "Save this search" button. */
	private static function search_page() {
		if ( is_post_type_archive( 'wbw_property' ) || is_tax( array( 'wbw_property_type', 'wbw_property_location', 'wbw_property_purpose', 'wbw_property_status' ) ) ) {
			return true;
		}
		$post = is_singular() ? get_post() : null;
		if ( ! $post ) {
			return false;
		}
		return has_shortcode( $post->post_content, 'wbw_property_search' ) || has_shortcode( $post->post_content, 'wbw_property_search_results' ) || has_block( 'wbw/property-search', $post ) || has_block( 'wbw/save-search', $post ) || has_shortcode( $post->post_content, 'wbw_save_search' );
	}

	public static function enqueue() {
		if ( WBWAL_Core::options()['auto_button'] && self::search_page() ) {
			wp_enqueue_style( 'wbwal' );
			wp_enqueue_script( 'wbwal' );
		}
	}

	public static function visible( $rows ) {
		return array_values(
			array_filter(
				(array) $rows,
				static function ( $r ) {
					return 'off' !== $r['frequency'];
				}
			)
		);
	}

	/** The "My alerts" page (own page, or the Alerts tab of WBW User Accounts). */
	public static function manage_url( $s = null, $msg = '', $email = '' ) {
		$id   = (int) WBWAL_Core::options()['manage_page'];
		$base = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
		if ( ! $base && class_exists( 'WBWUA_Core' ) && function_exists( 'wbwua_licensed' ) && wbwua_licensed() ) {
			$base = WBWUA_Core::page_url( 'alerts' );
		}
		$base = $base ? $base : home_url( '/' );
		$args = array();
		if ( $s && ! $s['user_id'] ) {
			$args['t'] = $s['token'];
		}
		if ( $msg ) {
			$args['wbwal_msg'] = $msg;
		}
		return add_query_arg( $args, $base ) . ( $msg ? '#wbwal' : '' );
	}

	public static function make_page() {
		$id = (int) WBWAL_Core::options()['manage_page'];
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'My Property Alerts', 'wbw-property-alerts' ),
				'post_content' => '<!-- wp:wbw/property-alerts /-->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o                = get_option( WBWAL_Core::OPTION, array() );
			$o                = is_array( $o ) ? $o : array();
			$o['manage_page'] = (int) $id;
			update_option( WBWAL_Core::OPTION, $o );
			return (int) $id;
		}
		return 0;
	}

	public static function post_state( $states, $post ) {
		if ( (int) WBWAL_Core::options()['manage_page'] === $post->ID ) {
			$states['wbwal'] = __( 'Property Alerts page', 'wbw-property-alerts' );
		}
		return $states;
	}

	private static function icon( $k ) {
		$p = array(
			'bell'  => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/>',
			'pause' => '<path d="M9 5v14M15 5v14"/>',
			'play'  => '<path d="M7 4l13 8-13 8z"/>',
			'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
			'eye'   => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		);
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $k ] . '</svg>';
	}

	/** [wbw_save_search label=""] */
	public static function save_button( $atts = array() ) {
		$atts = shortcode_atts( array( 'label' => '' ), (array) $atts, 'wbw_save_search' );
		wp_enqueue_style( 'wbwal' );
		wp_enqueue_script( 'wbwal' );
		$label = $atts['label'] ? $atts['label'] : WBWAL_Core::options()['button'];
		return '<button type="button" class="wbwal-save" style="--wbwal-accent:' . esc_attr( WBWAL_Core::options()['accent'] ) . '">' . self::icon( 'bell' ) . '<span>' . esc_html( $label ) . '</span></button>';
	}

	public static function dialog() {
		if ( ! wp_script_is( 'wbwal', 'enqueued' ) ) {
			return;
		}
		$o    = WBWAL_Core::options();
		$user = wp_get_current_user();
		$fr   = WBWAL_Core::frequencies();
		?>
		<dialog id="wbwal-dialog" class="wbwal-dialog" aria-labelledby="wbwal-d-title" style="--wbwal-accent:<?php echo esc_attr( $o['accent'] ); ?>">
			<form method="dialog" class="wbwal-d-form" novalidate>
				<div class="wbwal-d-head"><span class="wbwal-d-ic"><?php echo self::icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><div><h2 id="wbwal-d-title"><?php esc_html_e( 'Get new homes by email', 'wbw-property-alerts' ); ?></h2><p><?php esc_html_e( 'We tell you when a new home matches this search.', 'wbw-property-alerts' ); ?></p></div><button type="button" class="wbwal-d-x" value="cancel" aria-label="<?php esc_attr_e( 'Close', 'wbw-property-alerts' ); ?>">×</button></div>
				<div class="wbwal-d-body">
					<p class="wbwal-d-sum"></p>
					<label for="wbwal-name"><?php esc_html_e( 'Name of this alert', 'wbw-property-alerts' ); ?></label>
					<input id="wbwal-name" name="name" maxlength="120" autocomplete="off">
					<fieldset class="wbwal-d-freq"><legend><?php esc_html_e( 'How often?', 'wbw-property-alerts' ); ?></legend>
						<?php foreach ( WBWAL_Core::allowed_freqs() as $k ) : ?>
							<label><input type="radio" name="frequency" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, in_array( $o['default_freq'], WBWAL_Core::allowed_freqs(), true ) ? $o['default_freq'] : WBWAL_Core::allowed_freqs()[0] ); ?>><span><?php echo esc_html( $fr[ $k ] ); ?></span></label>
						<?php endforeach; ?>
					</fieldset>
					<?php if ( $user->ID ) : ?>
						<p class="wbwal-d-to"><?php /* translators: %s: email */ echo esc_html( sprintf( __( 'Emails go to %s', 'wbw-property-alerts' ), $user->user_email ) ); ?></p>
					<?php elseif ( $o['guests'] ) : ?>
						<label for="wbwal-email"><?php esc_html_e( 'Your email', 'wbw-property-alerts' ); ?></label>
						<input id="wbwal-email" name="email" type="email" required autocomplete="email" inputmode="email">
						<label class="wbwal-d-consent"><input type="checkbox" name="consent" value="1" required> <span><?php esc_html_e( 'Yes, email me new homes for this search. I can stop it with one click in every email.', 'wbw-property-alerts' ); ?></span></label>
					<?php else : ?>
						<p class="wbwal-d-to"><a href="<?php echo esc_url( wp_login_url( home_url( add_query_arg( array() ) ) ) ); ?>"><?php esc_html_e( 'Log in to save searches', 'wbw-property-alerts' ); ?></a></p>
					<?php endif; ?>
					<input type="text" name="website" class="wbwal-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
					<p class="wbwal-d-status" role="status" aria-live="polite"></p>
				</div>
				<div class="wbwal-d-foot"><button type="button" class="wbwal-d-cancel" value="cancel"><?php esc_html_e( 'Cancel', 'wbw-property-alerts' ); ?></button><?php if ( $user->ID || $o['guests'] ) : ?><button type="submit" class="wbwal-d-go"><?php esc_html_e( 'Save alert', 'wbw-property-alerts' ); ?></button><?php endif; ?></div>
			</form>
		</dialog>
		<?php
	}

	private static function notice( $msg ) {
		$m = array(
			'confirmed'  => __( 'Your alert is on. We will email you when new homes match.', 'wbw-property-alerts' ),
			'stopped'    => __( 'Done. You will not get emails for that alert any more.', 'wbw-property-alerts' ),
			'stoppedall' => __( 'Done. All your property alerts are stopped.', 'wbw-property-alerts' ),
			'favoff'     => __( 'Done. No more emails about homes you saved.', 'wbw-property-alerts' ),
			'saved'      => __( 'Saved.', 'wbw-property-alerts' ),
			'deleted'    => __( 'The alert is deleted.', 'wbw-property-alerts' ),
			'gone'       => __( 'This alert no longer exists.', 'wbw-property-alerts' ),
		);
		return isset( $m[ $msg ] ) ? '<div class="wbwal-notice" role="status">' . esc_html( $m[ $msg ] ) . '</div>' : '';
	}

	/** [wbw_property_alerts] – also the "Alerts" tab in WBW User Accounts. */
	public static function manage_view( $user = null ) {
		wp_enqueue_style( 'wbwal' );
		$o     = WBWAL_Core::options();
		$user  = $user instanceof WP_User ? $user : wp_get_current_user();
		$token = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$msg   = isset( $_GET['wbwal_msg'] ) ? sanitize_key( $_GET['wbwal_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$h     = '<div class="wbwal-manage" id="wbwal" style="--wbwal-accent:' . esc_attr( $o['accent'] ) . '">' . self::notice( $msg );
		$tok   = $token ? WBWAL_Store::by_token( $token ) : null;
		if ( $user->ID ) {
			$rows = WBWAL_Store::mine( $user->ID, $user->user_email );
		} elseif ( $tok ) {
			$rows = WBWAL_Store::mine( 0, $tok['email'] );
		} else {
			$h .= '<div class="wbwal-empty">' . self::icon( 'bell' ) . '<h3>' . esc_html__( 'Your property alerts', 'wbw-property-alerts' ) . '</h3><p>' . esc_html__( 'Open "Manage my alerts" in any of our emails to see your alerts here, or log in.', 'wbw-property-alerts' ) . '</p><p><a class="wbwal-btn" href="' . esc_url( wp_login_url( home_url( add_query_arg( array() ) ) ) ) . '">' . esc_html__( 'Log in', 'wbw-property-alerts' ) . '</a></p></div>';
			return $h . '</div>';
		}
		$rows = self::visible( $rows );
		$back = remove_query_arg( 'wbwal_msg', home_url( add_query_arg( array() ) ) );
		$form = static function ( $s, $do, $inner, $class = '' ) use ( $token, $back ) {
			return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwal-f ' . esc_attr( $class ) . '">' . wp_nonce_field( 'wbwal_manage', '_wpnonce', false, false ) . '<input type="hidden" name="action" value="wbwal_manage"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) ( $s['id'] ?? 0 ) . '"><input type="hidden" name="t" value="' . esc_attr( $token ) . '"><input type="hidden" name="back" value="' . esc_attr( $back ) . '">' . $inner . '</form>';
		};
		$h .= '<div class="wbwal-top"><h3>' . esc_html__( 'Saved searches', 'wbw-property-alerts' ) . '</h3>';
		$search = class_exists( 'WBWPS_Search' ) && (int) WBWPS_Search::options()['results_page'] ? get_permalink( (int) WBWPS_Search::options()['results_page'] ) : get_post_type_archive_link( 'wbw_property' );
		$h .= $search ? '<a class="wbwal-btn is-ghost" href="' . esc_url( $search ) . '">' . esc_html__( 'New search', 'wbw-property-alerts' ) . '</a>' : '';
		$h .= '</div>';
		if ( ! $rows ) {
			$h .= '<div class="wbwal-empty">' . self::icon( 'bell' ) . '<p>' . esc_html__( 'No alerts yet. Search for homes, then click "Save this search" and we email you when new ones match.', 'wbw-property-alerts' ) . '</p></div>';
		}
		$fr = WBWAL_Core::frequencies();
		foreach ( $rows as $s ) {
			$state = ! $s['confirmed'] ? array( 'is-wait', __( 'Check your email to start it', 'wbw-property-alerts' ) ) : ( $s['active'] ? array( 'is-on', __( 'On', 'wbw-property-alerts' ) ) : array( 'is-off', __( 'Paused', 'wbw-property-alerts' ) ) );
			$sel   = '<label class="screen-reader-text" for="wbwal-f-' . (int) $s['id'] . '">' . esc_html__( 'How often', 'wbw-property-alerts' ) . '</label><select id="wbwal-f-' . (int) $s['id'] . '" name="frequency" onchange="this.form.submit()">';
			foreach ( WBWAL_Core::allowed_freqs() as $k ) {
				$sel .= '<option value="' . esc_attr( $k ) . '"' . selected( $s['frequency'], $k, false ) . '>' . esc_html( $fr[ $k ] ) . '</option>';
			}
			$sel .= '</select><noscript><button type="submit">' . esc_html__( 'Save', 'wbw-property-alerts' ) . '</button></noscript>';
			$h   .= '<div class="wbwal-item"><div class="wbwal-item-t"><strong>' . esc_html( $s['name'] ) . '</strong><span class="wbwal-state ' . $state[0] . '">' . esc_html( $state[1] ) . '</span>';
			$desc = WBWAL_Core::describe( $s['filters'] );
			$h   .= $desc !== $s['name'] ? '<small>' . esc_html( $desc ) . '</small>' : '';
			/* translators: %s: date */
			$h   .= '<small>' . ( $s['last_sent'] ? esc_html( sprintf( __( 'Last email: %s', 'wbw-property-alerts' ), wp_date( get_option( 'date_format' ), strtotime( $s['last_sent'] . ' UTC' ) ) ) ) : esc_html__( 'No email yet – nothing new so far.', 'wbw-property-alerts' ) ) . '</small></div>';
			$h   .= '<div class="wbwal-item-a">' . $form( $s, 'freq', $sel, 'is-freq' );
			$h   .= '<a class="wbwal-ic-btn" href="' . esc_url( WBWAL_Core::search_url( $s ) ) . '">' . self::icon( 'eye' ) . '<span>' . esc_html__( 'See homes', 'wbw-property-alerts' ) . '</span></a>';
			if ( $s['confirmed'] ) {
				$h .= $form( $s, $s['active'] ? 'pause' : 'resume', '<button type="submit" class="wbwal-ic-btn">' . self::icon( $s['active'] ? 'pause' : 'play' ) . '<span>' . esc_html( $s['active'] ? __( 'Pause', 'wbw-property-alerts' ) : __( 'Turn on', 'wbw-property-alerts' ) ) . '</span></button>' );
			}
			$h .= $form( $s, 'delete', '<button type="submit" class="wbwal-ic-btn is-del" onclick="return confirm(\'' . esc_js( __( 'Delete this alert?', 'wbw-property-alerts' ) ) . '\')">' . self::icon( 'trash' ) . '<span>' . esc_html__( 'Delete', 'wbw-property-alerts' ) . '</span></button>' ) . '</div></div>';
		}
		if ( $user->ID && $o['fav_alerts'] && class_exists( 'WBWFAV_Core' ) ) {
			$on = ! get_user_meta( $user->ID, 'wbwal_fav_off', true );
			$h .= '<div class="wbwal-top"><h3>' . esc_html__( 'Homes you saved', 'wbw-property-alerts' ) . '</h3></div>';
			$h .= $form( null, 'fav', '<label class="wbwal-switch"><input type="checkbox" name="on" value="1" ' . checked( $on, true, false ) . ' onchange="this.form.submit()"> <span>' . esc_html__( 'Email me when a home I saved gets cheaper, is sold or rented', 'wbw-property-alerts' ) . '</span></label><noscript><button type="submit">' . esc_html__( 'Save', 'wbw-property-alerts' ) . '</button></noscript>', 'is-fav' );
		}
		return $h . '</div>';
	}
}
