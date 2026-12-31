<?php
/**
 * The private area of logged-in people: their vehicles and what belongs to them.
 *
 * Every entry belongs to a vehicle and every vehicle to one person. Only that person, the people an administrator
 * gave access to, and editors in the dashboard can open them. can() decides that in one place.
 *
 * WBWSH_Plugin has: portal() => array( 'parts' => type => array( 'add' => button text, 'title' => heading of the form ) ),
 * car_page( $car, $edit ) => HTML, and optional: card( $car ), due( $id ) => list of array( title, date, km ),
 * before_save( $type, $values, $id, $car ), after_save( $id, $type, $values, $old ), act( $do, $id, $raw ), says(), section( $car ).
 *
 * @package WBWSH
 */

defined( 'ABSPATH' ) || exit;

class WBWSH_Portal {

	const CAR = 'wbwsh_vehicle';

	/** True while the mileage of another WBW plugin is taken over. */
	private static $quiet = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
		add_action( 'wbwsh_added', array( __CLASS__, 'added' ), 5, 3 );
		add_action( 'wbwsh_changed', array( __CLASS__, 'changed' ), 5, 4 );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_parts' ) );
		add_action( 'update_option_wbwsh_options', array( __CLASS__, 'plan_all' ), 20, 0 );
		add_action( 'wbwsh_cron', array( __CLASS__, 'remind' ) );
		add_filter( 'wbwsh_file_ok', array( __CLASS__, 'file_ok' ), 10, 2 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		// The WBW plugins with vehicles know each other through these hooks. Nothing leaves this website.
		add_filter( 'wbw_portal_cars', array( __CLASS__, 'give_cars' ), 10, 3 );
		add_filter( 'wbw_portal_sections', array( __CLASS__, 'give_section' ), 10, 4 );
		add_action( 'wbw_portal_mileage', array( __CLASS__, 'take_mileage' ), 10, 5 );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::CAR, array( __CLASS__, 'boxes' ) );
			add_action( 'save_post_' . self::CAR, array( __CLASS__, 'save_owner' ), 20 );
			foreach ( array_keys( WBWSH_Plugin::types() ) as $type ) {
				add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'column_name' ), 20 );
				add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			}
		}
	}

	public static function register() {
		wp_register_style( 'wbwsh-portal', WBWSH_URL . 'assets/portal.css', array( 'wbwsh' ), WBWSH_VERSION );
	}

	/* ------------------------------------------------------------ fields and settings */

	/** The type of the vehicles. $extra: more fields. */
	public static function car_type( $extra = array() ) {
		return array(
			'one'    => __( 'Vehicle', 'wbw-vehicle-service-history' ),
			'many'   => __( 'Vehicles', 'wbw-vehicle-service-history' ),
			'title'  => array( 'year', 'make', 'model', 'trim' ),
			'owned'  => true,
			'csv'    => 'export',
			'fields' => array(
				'make'    => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-vehicle-service-history' ), 'required' => true, 'max' => 60 ),
				'model'   => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-vehicle-service-history' ), 'required' => true, 'max' => 60 ),
				'year'    => array( 'type' => 'year', 'label' => __( 'Year', 'wbw-vehicle-service-history' ), 'required' => true ),
				'trim'    => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-vehicle-service-history' ), 'max' => 60 ),
				'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage now', 'wbw-vehicle-service-history' ), 'unit' => WBWSH_Kit::opt( 'distance' ), 'max' => 9999999, 'column' => __( 'Mileage', 'wbw-vehicle-service-history' ) ),
			) + $extra + array(
				'reg'     => array( 'type' => 'text', 'label' => __( 'Registration number', 'wbw-vehicle-service-history' ), 'max' => 30, 'column' => __( 'Registration', 'wbw-vehicle-service-history' ), 'help' => __( 'Optional. Only you and the team of this website see it.', 'wbw-vehicle-service-history' ) ),
				'photo'   => array( 'type' => 'file', 'label' => __( 'Picture of the vehicle', 'wbw-vehicle-service-history' ), 'mb' => 5, 'types' => array( 'jpg', 'jpeg', 'png', 'webp' ), 'help' => __( 'JPG, PNG or WEBP, up to 5 MB.', 'wbw-vehicle-service-history' ) ),
				'read'    => array( 'type' => 'date', 'label' => __( 'Mileage from', 'wbw-vehicle-service-history' ), 'staff' => true ),
			),
		);
	}

	/** Fields that only the owner sees, not the people with access. */
	private static function secrets( $id ) {
		return self::CAR !== get_post_type( $id ) || self::owns( $id ) ? array() : array_keys( wp_list_filter( WBWSH_Plugin::types()[ self::CAR ]['fields'], array( 'private' => true ) ) );
	}

	public static function monthly_field() {
		return array( 'type' => 'whole', 'label' => __( 'Distance in one month', 'wbw-vehicle-service-history' ), 'unit' => WBWSH_Kit::opt( 'distance' ), 'max' => 50000, 'help' => __( 'Optional. Then reminders by mileage also come when you forget to update the mileage.', 'wbw-vehicle-service-history' ) );
	}

	/** The vehicle that an entry belongs to. */
	public static function car_field() {
		return array( 'type' => 'post', 'post_type' => self::CAR, 'label' => __( 'Vehicle', 'wbw-vehicle-service-history' ), 'required' => true, 'column' => true, 'staff' => true );
	}

	public static function setting_fields() {
		$roles = array();
		foreach ( wp_roles()->role_names as $key => $name ) {
			$roles[ $key ] = translate_user_role( $name );
		}
		return array(
			'page'     => array( 'type' => 'post', 'post_type' => 'page', 'label' => __( 'Page of the dashboard', 'wbw-vehicle-service-history' ), 'empty' => __( 'Find it automatically', 'wbw-vehicle-service-history' ), 'help' => __( 'E-mails link to this page. Automatic: the page where the shortcode was last opened.', 'wbw-vehicle-service-history' ) ),
			'roles'    => array( 'type' => 'checks', 'label' => __( 'Who can use it', 'wbw-vehicle-service-history' ), 'options' => $roles, 'help' => __( 'Nothing ticked: everybody who is logged in.', 'wbw-vehicle-service-history' ) ),
			'most'     => array( 'type' => 'whole', 'label' => __( 'Vehicles for one person', 'wbw-vehicle-service-history' ), 'default' => 20, 'min' => 1, 'max' => 500 ),
			'distance' => WBWSH_Kit::distance_field(),
		);
	}

	public static function mail_settings() {
		return array(
			'mails'   => array( 'type' => 'check', 'label' => __( 'E-mails', 'wbw-vehicle-service-history' ), 'text' => __( 'Send reminders by e-mail', 'wbw-vehicle-service-history' ), 'default' => 1, 'help' => __( 'Everybody can switch off their own e-mails in the dashboard.', 'wbw-vehicle-service-history' ) ),
			'ahead'   => array( 'type' => 'whole', 'label' => __( 'Remind this many days before', 'wbw-vehicle-service-history' ), 'default' => 14, 'min' => 0, 'max' => 365 ),
			'near'    => array( 'type' => 'whole', 'label' => __( 'Remind this distance before', 'wbw-vehicle-service-history' ), 'default' => 500, 'min' => 0, 'max' => 20000, 'help' => __( 'In kilometres or miles, as on the first tab.', 'wbw-vehicle-service-history' ) ),
			'again'   => array( 'type' => 'whole', 'label' => __( 'When overdue, repeat every (days)', 'wbw-vehicle-service-history' ), 'default' => 14, 'min' => 0, 'max' => 365, 'help' => __( '0: no repeats.', 'wbw-vehicle-service-history' ) ),
			'hour'    => array( 'type' => 'whole', 'label' => __( 'Send from this hour', 'wbw-vehicle-service-history' ), 'default' => 8, 'min' => 0, 'max' => 23, 'help' => __( '0 to 23, in the time zone of this website.', 'wbw-vehicle-service-history' ) ),
			'subject' => array( 'type' => 'text', 'label' => __( 'Subject', 'wbw-vehicle-service-history' ), 'default' => __( 'Reminder for your vehicle – {site}', 'wbw-vehicle-service-history' ), 'class' => 'regular-text' ),
			'letter'  => array( 'type' => 'area', 'label' => __( 'Text', 'wbw-vehicle-service-history' ), 'rows' => 9, 'default' => __( "Hello {name},\n\n{list}\n\nOpen your dashboard: {page}\nYou can switch off these e-mails there.\n\n{site}", 'wbw-vehicle-service-history' ), 'help' => __( 'Placeholders: {name}, {list}, {page}, {site}, {url}.', 'wbw-vehicle-service-history' ) ),
		);
	}

	/* ------------------------------------------------------------ who may do what */

	public static function may_use() {
		$user  = wp_get_current_user();
		$roles = (array) WBWSH_Kit::opt( 'roles' );
		return $user->exists() && ( ! array_filter( $roles ) || array_intersect( $roles, $user->roles ) || user_can( $user, 'edit_others_posts' ) );
	}

	/** The vehicle of an entry, or 0. */
	public static function car_of( $id ) {
		$type = get_post_type( $id );
		$car  = self::CAR === $type ? (int) $id : ( WBWSH_Records::type( $type ) ? (int) WBWSH_Records::get( $id, 'vehicle' ) : 0 );
		return $car && self::CAR === get_post_type( $car ) && 'publish' === get_post_status( $car ) && 'publish' === get_post_status( $id ) ? $car : 0;
	}

	/** True when the person may see (or change) an entry on the page. */
	public static function can( $id, $edit = false, $user = 0 ) {
		$user = $user ? $user : get_current_user_id();
		$car  = $user ? self::car_of( $id ) : 0;
		if ( ! $car ) {
			return false;
		}
		if ( (int) get_post_field( 'post_author', $car ) === (int) $user ) {
			return true;
		}
		$people = get_post_meta( $car, '_wbwsh_people', true );
		return is_array( $people ) && isset( $people[ $user ] ) && ( ! $edit || 'edit' === $people[ $user ] );
	}

	public static function owns( $id ) {
		$car = self::car_of( $id );
		return $car && get_current_user_id() && (int) get_post_field( 'post_author', $car ) === get_current_user_id();
	}

	public static function file_ok( $ok, $id ) {
		return $ok || ( self::may_use() && self::can( $id ) );
	}

	/** The vehicles of a person: their own, then those they were given access to. */
	public static function cars( $user = 0 ) {
		$user = $user ? $user : get_current_user_id();
		if ( ! $user ) {
			return array();
		}
		$q = array( 'post_type' => self::CAR, 'post_status' => 'publish', 'numberposts' => 500, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' );
		return array_values( array_unique( array_merge( get_posts( $q + array( 'author' => $user ) ), get_posts( $q + array( 'meta_key' => '_wbwsh_person', 'meta_value' => (string) $user ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** The entries of a vehicle. */
	public static function parts( $car, $type ) {
		return get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1000, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_wbwsh_vehicle', 'meta_value' => (string) $car ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	private static function part_types() {
		return array_values( array_diff( array_keys( WBWSH_Plugin::types() ), array( self::CAR ) ) );
	}

	/* ------------------------------------------------------------ addresses */

	/** The page of the dashboard, with extra values. */
	public static function url( $args = array(), $fixed = false ) {
		$page = $fixed ? '' : ( isset( $_POST['wbwsh_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwsh_page'] ) ), '' ) : ( is_admin() ? '' : WBWSH_Kit::address() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only a page of this website.
		if ( ! $page ) {
			$id   = (int) WBWSH_Kit::opt( 'page' ) ? (int) WBWSH_Kit::opt( 'page' ) : (int) get_option( 'wbwsh_page' );
			$page = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : home_url( '/' );
		}
		$out = array();
		foreach ( $args as $key => $v ) {
			$out[ 'wbwsh_' . $key ] = rawurlencode( $v );
		}
		$query = array();
		wp_parse_str( (string) wp_parse_url( $page, PHP_URL_QUERY ), $query );
		$old = array_filter(
			array_keys( $query ),
			static function ( $key ) {
				return 0 === strpos( (string) $key, 'wbwsh_' );
			}
		);
		return add_query_arg( $out, remove_query_arg( $old, $page ) );
	}

	/** Remembers where the dashboard is. */
	private static function remember() {
		$id = get_queried_object_id();
		if ( is_page() && $id && ! is_preview() && (int) get_option( 'wbwsh_page' ) !== $id && 'publish' === get_post_status( $id ) ) {
			update_option( 'wbwsh_page', $id, false );
		}
	}

	/* ------------------------------------------------------------ the page */

	private static function forms_of() {
		$p   = WBWSH_Plugin::portal();
		$out = array(
			self::CAR => array( 'add' => __( 'Add a vehicle', 'wbw-vehicle-service-history' ), 'title' => __( 'Your vehicle', 'wbw-vehicle-service-history' ) ),
		);
		return $out + $p['parts'];
	}

	private static function short( $type ) {
		return substr( $type, strlen( 'wbwsh_' ) );
	}

	/** Fields that people fill in themselves. */
	private static function front_fields( $type ) {
		$out = array();
		foreach ( WBWSH_Plugin::types()[ $type ]['fields'] as $key => $f ) {
			if ( empty( $f['staff'] ) ) {
				if ( isset( $f['suggest'] ) && true === $f['suggest'] ) {
					unset( $f['suggest'] );
				}
				unset( $f['group'] );
				$out[ $key ] = $f;
			}
		}
		return $out;
	}

	/** The forms of this area, for WBWSH_Plugin::forms(). */
	public static function forms() {
		$out = array();
		foreach ( self::forms_of() as $type => $texts ) {
			$out[ self::short( $type ) ] = array(
				'login'  => true,
				'button' => __( 'Save', 'wbw-vehicle-service-history' ),
				'fields' => self::front_fields( $type ),
				'call'   => static function ( $v, $raw ) use ( $type ) {
					return self::save( $type, $v, $raw );
				},
			);
		}
		$out['act']   = array( 'login' => true, 'button' => __( 'Delete', 'wbw-vehicle-service-history' ), 'fields' => array(), 'call' => array( __CLASS__, 'act' ) );
		$out['drive'] = array(
			'login'  => true,
			'button' => __( 'Update', 'wbw-vehicle-service-history' ),
			'fields' => array( 'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage now', 'wbw-vehicle-service-history' ), 'unit' => WBWSH_Kit::opt( 'distance' ), 'max' => 9999999, 'required' => true ) ),
			'call'   => array( __CLASS__, 'drive' ),
		);
		return $out;
	}

	/** A small form with one button: do something with an entry. */
	public static function button( $do, $id, $text, $sure = '', $quiet = true ) {
		return WBWSH_Forms::render( 'act', array(), array( 'do' => $do, 'id' => $id ), array( 'button' => $text, 'quiet' => $quiet, 'sure' => $sure, 'class' => 'wbwsh-inline' ) );
	}

	public static function link( $url, $text, $quiet = true, $small = false ) {
		return '<a class="wbwsh-btn' . ( $quiet ? ' is-quiet' : '' ) . ( $small ? ' is-small' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	private static function gate( $title ) {
		$here = self::url();
		$out  = '<p class="wbwsh-say">' . esc_html__( 'Log in to see your vehicles. Only you can open them.', 'wbw-vehicle-service-history' ) . '</p><p class="wbwsh-acts">' . self::link( wp_login_url( $here ), __( 'Log in', 'wbw-vehicle-service-history' ), false );
		if ( get_option( 'users_can_register' ) ) {
			$out .= self::link( wp_registration_url(), __( 'Create an account', 'wbw-vehicle-service-history' ) );
		}
		return $title . $out . '</p>';
	}

	/** The whole area for a shortcode. */
	public static function show( $own_title = '' ) {
		wp_enqueue_style( 'wbwsh-portal' );
		self::remember();
		$out   = WBWSH_Kit::open( 'wbwsh-portal' );
		$title = WBWSH_Kit::title( $own_title, WBWSH_Kit::opt( 'title' ) );
		if ( ! is_user_logged_in() ) {
			return $out . self::gate( $title ) . WBWSH_Kit::close();
		}
		if ( ! self::may_use() ) {
			return $out . $title . '<p class="wbwsh-say">' . esc_html__( 'Your account cannot use this area. Please contact us.', 'wbw-vehicle-service-history' ) . '</p>' . WBWSH_Kit::close();
		}
		$say  = self::said();
		$edit = absint( WBWSH_Kit::get( 'wbwsh_edit' ) );
		$car  = absint( WBWSH_Kit::get( 'wbwsh_car' ) );
		$add  = 'wbwsh_' . sanitize_key( WBWSH_Kit::get( 'wbwsh_add' ) );
		$all  = self::forms_of();
		$body = '';
		if ( $edit ) {
			$type = get_post_type( $edit );
			$body = isset( $all[ $type ] ) && self::can( $edit, true ) ? self::form_page( $type, $edit, self::car_of( $edit ) ) : self::missing();
		} elseif ( isset( $all[ $add ] ) ) {
			$body = self::CAR === $add || self::can( $car, true ) ? self::form_page( $add, 0, $car ) : self::missing();
		} elseif ( $car ) {
			$body = self::CAR === get_post_type( $car ) && self::can( $car ) ? self::car_page( $car ) : self::missing();
		}
		return $out . ( $body ? '' : $title ) . $say . ( $body ? $body : self::home() ) . WBWSH_Kit::close();
	}

	private static function missing() {
		return self::to_list() . '<p class="wbwsh-say is-bad">' . esc_html__( 'This entry does not exist, or it is not yours.', 'wbw-vehicle-service-history' ) . '</p>';
	}

	private static function to_list( $car = 0 ) {
		return '<p class="wbwsh-back"><a href="' . esc_url( self::url( $car ? array( 'car' => $car ) : array() ) ) . '"><span aria-hidden="true">← </span>' . esc_html( $car ? WBWSH_Kit::name( $car ) : __( 'All vehicles', 'wbw-vehicle-service-history' ) ) . '</a></p>';
	}

	private static function said() {
		$says = array(
			'saved'   => __( 'Saved.', 'wbw-vehicle-service-history' ),
			'added'   => __( 'Added.', 'wbw-vehicle-service-history' ),
			'deleted' => __( 'Deleted.', 'wbw-vehicle-service-history' ),
			'mailon'  => __( 'You get reminders by e-mail.', 'wbw-vehicle-service-history' ),
			'mailoff' => __( 'You get no more reminders by e-mail.', 'wbw-vehicle-service-history' ),
		) + ( method_exists( 'WBWSH_Plugin', 'says' ) ? WBWSH_Plugin::says() : array() );
		$key  = WBWSH_Kit::get( 'wbwsh_say' );
		return isset( $says[ $key ] ) ? '<p class="wbwsh-say is-good" id="wbwsh-say" role="status">' . esc_html( $says[ $key ] ) . '</p>' : '';
	}

	public static function photo( $car ) {
		$list = WBWSH_Records::get( $car, 'photo' );
		return '<div class="wbwsh-pic">' . ( is_array( $list ) && $list ? '<img src="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwsh_file&id=' . $car . '&field=photo&n=0&v=' . substr( md5( $list[0]['file'] ), 0, 6 ) ), 'wbwsh_file' ) ) . '" alt="" loading="lazy">' : WBWSH_Kit::car() );
	}

	private static function home() {
		$cars = self::cars();
		$mine = array_filter( $cars, array( __CLASS__, 'owns' ) );
		$out  = '';
		foreach ( $cars as $car ) {
			$out .= '<li class="wbwsh-card">' . self::photo( $car ) . self::worst( $car ) . '</div><div class="wbwsh-text"><h3><a href="' . esc_url( self::url( array( 'car' => $car ) ) ) . '">' . esc_html( WBWSH_Kit::name( $car ) ) . '</a></h3>' . WBWSH_Kit::facts( WBWSH_Records::rows( $car, array( 'mileage', 'reg' ) ) + ( method_exists( 'WBWSH_Plugin', 'card' ) ? WBWSH_Plugin::card( $car ) : array() ) ) . ( self::owns( $car ) ? '' : '<p class="wbwsh-note">' . esc_html__( 'Shared with you', 'wbw-vehicle-service-history' ) . '</p>' ) . '</div></li>';
		}
		$out  = $out ? '<ul class="wbwsh-cards wbwsh-c3" role="list">' . $out . '</ul>' : '<p class="wbwsh-none">' . esc_html__( 'You have no vehicles here yet. Add your first one.', 'wbw-vehicle-service-history' ) . '</p>';
		$acts = count( $mine ) < self::most() ? self::link( self::url( array( 'add' => 'vehicle' ) ), self::forms_of()[ self::CAR ]['add'], false ) : '';
		return $out . '<div class="wbwsh-acts">' . $acts . '</div>' . ( $acts ? self::offers( $mine ) : '' ) . self::mail_switch();
	}

	private static function most() {
		return max( 1, (int) WBWSH_Kit::opt( 'most' ) );
	}

	private static function mail_switch() {
		if ( ! method_exists( 'WBWSH_Plugin', 'due' ) || ! WBWSH_Kit::opt( 'mails' ) ) {
			return '';
		}
		$off = get_user_meta( get_current_user_id(), 'wbwsh_no_mail', true );
		return '<div class="wbwsh-switch"><span>' . esc_html( $off ? __( 'Reminders by e-mail are off.', 'wbw-vehicle-service-history' ) : __( 'Reminders by e-mail are on.', 'wbw-vehicle-service-history' ) ) . '</span>' . self::button( $off ? 'mailon' : 'mailoff', 0, $off ? __( 'Switch on', 'wbw-vehicle-service-history' ) : __( 'Switch off', 'wbw-vehicle-service-history' ) ) . '</div>';
	}

	/** A form on its own, with the way back. */
	private static function form_page( $type, $id, $car ) {
		$texts  = self::forms_of()[ $type ];
		$name   = self::short( $type );
		$hidden = $id ? array( 'id' => $id ) : ( self::CAR === $type ? array() : array( 'car' => $car ) );
		$values = $id ? WBWSH_Records::all( $id ) : ( method_exists( 'WBWSH_Plugin', 'start' ) ? WBWSH_Plugin::start( $type, $car ) : array() );
		$files  = '';
		foreach ( $id ? self::front_fields( $type ) : array() as $key => $f ) {
			$list = 'file' === $f['type'] ? WBWSH_Records::get( $id, $key ) : '';
			if ( is_array( $list ) && $list ) {
				$ticks = '';
				foreach ( $list as $i => $file ) {
					$ticks .= '<label class="wbwsh-tick"><input type="checkbox" name="wbwsh[drop_' . esc_attr( $key ) . '][]" value="' . (int) $i . '"> <span>' . esc_html( $file['name'] ) . '</span></label>';
				}
				$files .= '<fieldset class="wbwsh-set"><legend>' . esc_html__( 'Tick files to remove them', 'wbw-vehicle-service-history' ) . '</legend><div class="wbwsh-ticks">' . $ticks . '</div></fieldset>';
			}
		}
		$out = self::to_list( self::CAR === $type && ! $id ? 0 : $car ) . '<h2 class="wbwsh-title">' . esc_html( $texts['title'] ) . '</h2>';
		return $out . WBWSH_Forms::render( $name, $values, $hidden, array( 'skip' => $id ? self::secrets( $id ) : array(), 'after' => $files, 'more' => self::link( self::url( $car ? array( 'car' => $car ) : array() ), __( 'Cancel', 'wbw-vehicle-service-history' ) ) ) );
	}

	/** One vehicle with everything that belongs to it. */
	private static function car_page( $car ) {
		$edit = self::can( $car, true );
		$rows = WBWSH_Records::rows( $car, array(), array_merge( self::secrets( $car ), array( 'make', 'model', 'year', 'trim', 'photo', 'read', 'mileage' ) ) );
		$km   = WBWSH_Records::get( $car, 'mileage' );
		$read = WBWSH_Records::get( $car, 'read' );
		$out  = self::to_list() . '<div class="wbwsh-head">' . self::photo( $car ) . '</div><div><h2 class="wbwsh-title">' . esc_html( WBWSH_Kit::name( $car ) ) . '</h2>';
		if ( '' !== (string) $km ) {
			$rows = array( __( 'Mileage', 'wbw-vehicle-service-history' ) => WBWSH_Records::show( $car, 'mileage' ) . ( $read ? ' (' . WBWSH_Kit::day( $read ) . ')' : '' ) ) + $rows;
		}
		$out .= WBWSH_Kit::facts( $rows );
		if ( $edit ) {
			$out .= WBWSH_Forms::render( 'drive', array(), array( 'id' => $car ), array( 'class' => 'wbwsh-inline wbwsh-drive wbwsh-noprint', 'quiet' => true ) );
			$out .= '<div class="wbwsh-acts">' . self::link( self::url( array( 'edit' => $car ) ), __( 'Edit vehicle', 'wbw-vehicle-service-history' ), true, true ) . ( self::owns( $car ) ? self::button( 'delete', $car, __( 'Delete vehicle', 'wbw-vehicle-service-history' ), __( 'Delete this vehicle and everything that belongs to it?', 'wbw-vehicle-service-history' ) ) : '' ) . '</div>';
		}
		$out .= '</div></div>' . WBWSH_Plugin::car_page( $car, $edit );
		return $out . ( self::owns( $car ) ? self::others( $car ) : '' );
	}

	/** Edit and delete for an entry in a list. */
	public static function tools( $id ) {
		return '<div class="wbwsh-tools wbwsh-noprint">' . self::link( self::url( array( 'edit' => $id ) ), __( 'Edit', 'wbw-vehicle-service-history' ), true, true ) . self::button( 'delete', $id, __( 'Delete', 'wbw-vehicle-service-history' ), __( 'Delete this for good?', 'wbw-vehicle-service-history' ) ) . '</div>';
	}

	/** A heading with the button that adds an entry. */
	public static function head( $title, $type, $car, $edit ) {
		$all = self::forms_of();
		return '<div class="wbwsh-top"><h3>' . esc_html( $title ) . '</h3>' . ( $edit ? self::link( self::url( array( 'car' => $car, 'add' => self::short( $type ) ) ), $all[ $type ]['add'], false, true ) : '' ) . '</div>';
	}

	/* ------------------------------------------------------------ saving */

	private static function no() {
		return new WP_Error( 'wbwsh', __( 'This entry does not exist, or it is not yours.', 'wbw-vehicle-service-history' ) );
	}

	private static function save( $type, $v, $raw ) {
		if ( ! self::may_use() ) {
			return self::no();
		}
		$id  = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		$car = 0;
		if ( $id ) {
			if ( get_post_type( $id ) !== $type || ! self::can( $id, true ) ) {
				return self::no();
			}
			$car = self::car_of( $id );
			$v   = array_diff_key( $v, array_flip( self::secrets( $id ) ) );
		} elseif ( self::CAR !== $type ) {
			$car = isset( $raw['car'] ) && is_scalar( $raw['car'] ) ? absint( $raw['car'] ) : 0;
			if ( self::CAR !== get_post_type( $car ) || ! self::can( $car, true ) ) {
				return self::no();
			}
			if ( count( self::parts( $car, $type ) ) >= 1000 ) {
				return new WP_Error( 'wbwsh', __( 'This list is full. Delete old entries first.', 'wbw-vehicle-service-history' ) );
			}
		} elseif ( count( array_filter( self::cars(), array( __CLASS__, 'owns' ) ) ) >= self::most() ) {
			return new WP_Error( 'wbwsh', __( 'You cannot add more vehicles.', 'wbw-vehicle-service-history' ) );
		}
		if ( method_exists( 'WBWSH_Plugin', 'before_save' ) ) {
			$v = WBWSH_Plugin::before_save( $type, $v, $id, $car );
			if ( is_wp_error( $v ) ) {
				return $v;
			}
		}
		$gone = array();
		foreach ( $id ? self::front_fields( $type ) : array() as $key => $f ) {
			if ( 'file' !== $f['type'] ) {
				continue;
			}
			$old  = WBWSH_Records::get( $id, $key );
			$old  = is_array( $old ) ? $old : array();
			$drop = isset( $raw[ 'drop_' . $key ] ) && is_array( $raw[ 'drop_' . $key ] ) ? array_map( 'absint', array_filter( $raw[ 'drop_' . $key ], 'is_scalar' ) ) : array();
			$new  = isset( $v[ $key ] ) && is_array( $v[ $key ] ) ? $v[ $key ] : array();
			$most = empty( $f['many'] ) ? 1 : ( is_int( $f['many'] ) ? $f['many'] : WBWSH_Forms::MAX_FILES );
			$keep = $new && 1 === $most ? array() : array_diff_key( $old, array_flip( $drop ) );
			if ( count( $keep ) + count( $new ) > $most ) {
				/* translators: %s: number of files */
				return new WP_Error( 'wbwsh', sprintf( __( 'You can keep up to %s files here. Tick old ones to remove them.', 'wbw-vehicle-service-history' ), number_format_i18n( $most ) ) );
			}
			$gone      = array_merge( $gone, array_values( array_diff_key( $old, $keep ) ) );
			$v[ $key ] = array_merge( array_values( $keep ), $new );
		}
		if ( self::CAR === $type && isset( $v['mileage'] ) && '' !== $v['mileage'] && ( ! $id || (string) WBWSH_Records::get( $id, 'mileage' ) !== (string) $v['mileage'] ) ) {
			$v['read'] = WBWSH_Kit::today();
		}
		$old = $id ? WBWSH_Records::all( $id ) : array();
		if ( $id ) {
			WBWSH_Records::change( $id, $v );
			WBWSH_Forms::remove_files( $gone );
			$say = 'saved';
		} else {
			foreach ( WBWSH_Records::type( $type )['fields'] as $key => $f ) {
				if ( ! empty( $f['staff'] ) && isset( $f['default'] ) && ! isset( $v[ $key ] ) ) {
					$v[ $key ] = $f['default'];
				}
			}
			$id = WBWSH_Records::add( $type, ( $car ? array( 'vehicle' => (string) $car ) : array() ) + $v, array( 'post_author' => $car ? (int) get_post_field( 'post_author', $car ) : get_current_user_id() ) );
			if ( is_wp_error( $id ) ) {
				return new WP_Error( 'wbwsh', __( 'This could not be saved. Try again.', 'wbw-vehicle-service-history' ) );
			}
			$say = 'added';
		}
		if ( $car && self::CAR !== $type && isset( $v['mileage'] ) ) {
			self::seen( $car, $v['mileage'] );
		}
		if ( method_exists( 'WBWSH_Plugin', 'after_save' ) ) {
			$more = WBWSH_Plugin::after_save( $id, $type, $v, $old );
			$say  = $more ? $more : $say;
		}
		return self::done( $say, $car ? $car : $id );
	}

	/** The answer of a form: back to the vehicle, with a message. */
	public static function done( $say, $car = 0 ) {
		return array( 'message' => '', 'url' => self::url( ( $car ? array( 'car' => $car ) : array() ) + array( 'say' => $say ) ) . '#wbwsh-say' );
	}

	public static function act( $v, $raw ) {
		$do = isset( $raw['do'] ) && is_scalar( $raw['do'] ) ? sanitize_key( $raw['do'] ) : '';
		$id = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		if ( ! self::may_use() ) {
			return self::no();
		}
		if ( 'mailon' === $do || 'mailoff' === $do ) {
			if ( 'mailoff' === $do ) {
				update_user_meta( get_current_user_id(), 'wbwsh_no_mail', 1 );
			} else {
				delete_user_meta( get_current_user_id(), 'wbwsh_no_mail' );
			}
			return self::done( $do );
		}
		if ( 'take' === $do ) {
			return self::take( isset( $raw['from'] ) && is_scalar( $raw['from'] ) ? sanitize_key( $raw['from'] ) : '', $id );
		}
		$car = self::can( $id, true ) ? self::car_of( $id ) : 0;
		if ( ! $car || ( 'delete' === $do && $car === $id && ! self::owns( $id ) ) ) {
			return self::no();
		}
		if ( 'delete' === $do ) {
			wp_delete_post( $id, true );
			return self::done( 'deleted', $car === $id ? 0 : $car );
		}
		$r = method_exists( 'WBWSH_Plugin', 'act' ) ? WBWSH_Plugin::act( $do, $id, $raw ) : null;
		return $r ? $r : self::no();
	}

	public static function drive( $v, $raw ) {
		$id = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		if ( ! self::may_use() || self::CAR !== get_post_type( $id ) || ! self::can( $id, true ) ) {
			return self::no();
		}
		WBWSH_Records::change( $id, array( 'mileage' => $v['mileage'], 'read' => WBWSH_Kit::today() ) );
		return self::done( 'saved', $id );
	}

	/** A higher mileage in an entry is also the newest mileage of the vehicle. */
	public static function seen( $car, $km ) {
		if ( '' !== (string) $km && (int) $km > (int) WBWSH_Records::get( $car, 'mileage' ) ) {
			WBWSH_Records::change( $car, array( 'mileage' => (string) (int) $km, 'read' => WBWSH_Kit::today() ) );
		}
	}

	public static function added( $id, $type, $v ) {
		self::changed( $id, $type, $v, array() );
	}

	/** After every change: owner, next reminder, and the mileage for the other WBW plugins. */
	public static function changed( $id, $type, $v, $old ) {
		if ( self::CAR !== $type ) {
			$car = self::car_of( $id );
			if ( $car && get_post_field( 'post_author', $car ) !== get_post_field( 'post_author', $id ) ) {
				self::give( $id, (int) get_post_field( 'post_author', $car ) );
			}
			self::plan( $id );
			return;
		}
		$km = isset( $v['mileage'] ) ? (string) $v['mileage'] : '';
		if ( ( isset( $old['mileage'] ) ? (string) $old['mileage'] : '' ) !== $km || ( isset( $old['monthly'], $v['monthly'] ) && (string) $old['monthly'] !== (string) $v['monthly'] ) ) {
			if ( is_admin() && ! wp_doing_ajax() && isset( $old['read'], $v['read'] ) && $old['read'] === $v['read'] && isset( $old['mileage'] ) && (string) $old['mileage'] !== $km ) {
				WBWSH_Records::set( $id, 'read', WBWSH_Kit::today() );
			}
			foreach ( self::part_types() as $part ) {
				array_map( array( __CLASS__, 'plan' ), self::parts( $id, $part ) );
			}
			if ( ! self::$quiet && '' !== $km ) {
				do_action( 'wbw_portal_mileage', (int) get_post_field( 'post_author', $id ), self::card( $id ), (int) $km, (string) WBWSH_Kit::opt( 'distance' ), 'wbwsh' );
			}
		}
	}

	/** Changes the owner of a stored entry without running the save hooks again. */
	private static function give( $id, $user ) {
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_author' => $user ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
	}

	public static function delete_parts( $id ) {
		if ( self::CAR === get_post_type( $id ) ) {
			foreach ( self::part_types() as $type ) {
				foreach ( get_posts( array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_wbwsh_vehicle', 'meta_value' => (string) $id ) ) as $part ) { // phpcs:ignore WordPress.DB.SlowDBQuery
					wp_delete_post( $part, true );
				}
			}
		}
	}

	/* ------------------------------------------------------------ what is due */

	/** The mileage of today: the last one that was entered, plus the usual distance since then when that is known. */
	public static function km_now( $car ) {
		$km = WBWSH_Records::get( $car, 'mileage' );
		if ( '' === (string) $km ) {
			return null;
		}
		$month = (int) WBWSH_Records::get( $car, 'monthly' );
		$read  = WBWSH_Records::get( $car, 'read' );
		return (int) $km + ( $month && $read ? (int) round( max( 0, -WBWSH_Kit::days_to( $read ) ) * $month / 30.4 ) : 0 );
	}

	/** The day on which a mileage is reached: today when it is, null when nobody can say. */
	private static function km_day( $car, $km ) {
		$now = self::km_now( $car );
		if ( null === $now ) {
			return null;
		}
		if ( $now >= $km ) {
			return WBWSH_Kit::today();
		}
		$month = (int) WBWSH_Records::get( $car, 'monthly' );
		return $month ? self::plus( WBWSH_Kit::today(), (int) ceil( ( $km - $now ) / $month * 30.4 ) ) : null;
	}

	private static function plus( $date, $days ) {
		return gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + $days * DAY_IN_SECONDS );
	}

	/** How an entry stands: array( tone, text, order ). The earlier of date and mileage counts. */
	public static function state( $car, $date, $km ) {
		$say   = array();
		$worst = 0;
		$order = 99999;
		if ( $date ) {
			$d     = WBWSH_Kit::days_to( $date );
			$order = $d;
			$worst = $d < 0 ? 2 : ( $d <= (int) WBWSH_Kit::opt( 'ahead' ) ? 1 : 0 );
			if ( 0 === $d ) {
				$say[] = __( 'today', 'wbw-vehicle-service-history' );
			} elseif ( $d < 0 ) {
				/* translators: %s: number of days */
				$say[] = sprintf( _n( '%s day late', '%s days late', -$d, 'wbw-vehicle-service-history' ), number_format_i18n( -$d ) );
			} else {
				/* translators: %s: number of days */
				$say[] = sprintf( _n( 'in %s day', 'in %s days', $d, 'wbw-vehicle-service-history' ), number_format_i18n( $d ) );
			}
		}
		$now = '' !== (string) $km ? self::km_now( $car ) : null;
		if ( null !== $now ) {
			$left  = (int) $km - $now;
			$worst = max( $worst, $left < 0 ? 2 : ( $left <= (int) WBWSH_Kit::opt( 'near' ) ? 1 : 0 ) );
			$order = min( $order, (int) ( $left / 40 ) );
			$text  = number_format_i18n( abs( $left ) ) . ' ' . WBWSH_Kit::opt( 'distance' );
			/* translators: %s: distance, for example 300 km */
			$say[] = $left < 0 ? sprintf( __( '%s over', 'wbw-vehicle-service-history' ), $text ) : sprintf( __( 'in %s', 'wbw-vehicle-service-history' ), $text );
		}
		$tones = array( 'plain', 'warn', 'bad' );
		return array( $say ? $tones[ $worst ] : '', implode( ' / ', $say ), $order );
	}

	public static function when( $date, $km ) {
		return implode( ' / ', array_filter( array( $date ? WBWSH_Kit::day( $date ) : '', '' !== (string) $km ? number_format_i18n( (int) $km ) . ' ' . WBWSH_Kit::opt( 'distance' ) : '' ) ) );
	}

	/** Every due item of a vehicle: array( id, title, date, km, tone, text, order ), the first one to do first. */
	public static function dues( $car ) {
		$out = array();
		foreach ( method_exists( 'WBWSH_Plugin', 'due' ) ? self::part_types() : array() as $type ) {
			foreach ( self::parts( $car, $type ) as $id ) {
				foreach ( WBWSH_Plugin::due( $id ) as $d ) {
					$s     = self::state( $car, $d[1], $d[2] );
					$out[] = array( 'id' => $id, 'title' => $d[0], 'date' => $d[1], 'km' => $d[2], 'tone' => $s[0], 'text' => $s[1], 'order' => $s[2] );
				}
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $a['order'] <=> $b['order'];
			}
		);
		return $out;
	}

	/** The badge on the card of a vehicle. */
	private static function worst( $car ) {
		$late = 0;
		$soon = 0;
		foreach ( self::dues( $car ) as $d ) {
			$late += 'bad' === $d['tone'] ? 1 : 0;
			$soon += 'warn' === $d['tone'] ? 1 : 0;
		}
		if ( $late ) {
			/* translators: %s: number of entries */
			return WBWSH_Kit::badge( sprintf( __( '%s overdue', 'wbw-vehicle-service-history' ), number_format_i18n( $late ) ), 'bad' );
		}
		/* translators: %s: number of entries */
		return $soon ? WBWSH_Kit::badge( sprintf( __( '%s due soon', 'wbw-vehicle-service-history' ), number_format_i18n( $soon ) ), 'warn' ) : '';
	}

	/* ------------------------------------------------------------ reminders by e-mail */

	/** What to say on a day about one item: '' (nothing), soon or late; and the day of the next e-mail. */
	private static function step( $car, $item, $told ) {
		list( , $date, $km ) = $item;
		$today = WBWSH_Kit::today();
		$soon  = array_filter( array( $date ? self::plus( $date, -(int) WBWSH_Kit::opt( 'ahead' ) ) : null, '' !== (string) $km ? self::km_day( $car, (int) $km - (int) WBWSH_Kit::opt( 'near' ) ) : null ) );
		$late  = array_filter( array( $date ? $date : null, '' !== (string) $km ? self::km_day( $car, (int) $km ) : null ) );
		$is    = $late && min( $late ) <= $today ? 'late' : ( $soon && min( $soon ) <= $today ? 'soon' : '' );
		$sig   = $date . '|' . $km;
		$told  = isset( $told[2] ) && $told[2] === $sig ? $told : array( '', '', $sig );
		$again = (int) WBWSH_Kit::opt( 'again' );
		if ( 'late' === $told[0] ) {
			$next = $again ? self::plus( $told[1], $again ) : null;
			return array( 'late' === $is && $next && $next <= $today ? 'late' : '', $next, $sig );
		}
		if ( 'soon' === $told[0] ) {
			return array( 'late' === $is ? 'late' : '', $late ? max( min( $late ), $today ) : null, $sig );
		}
		return array( $is, $soon || $late ? min( array_merge( $soon, $late ) ) : null, $sig );
	}

	/** Stores the day of the next e-mail about an entry, so that the hourly job needs only one small query. */
	public static function plan( $id, $from = '' ) {
		if ( ! method_exists( 'WBWSH_Plugin', 'due' ) ) {
			return;
		}
		$car  = self::car_of( $id );
		$told = get_post_meta( $id, '_wbwsh_told', true );
		$next = array();
		foreach ( $car ? WBWSH_Plugin::due( $id ) : array() as $item ) {
			$s = self::step( $car, $item, isset( $told[ $item[0] ] ) ? $told[ $item[0] ] : array() );
			if ( $s[1] ) {
				$next[] = $s[1];
			}
		}
		if ( $next ) {
			// The earliest e-mail is tomorrow: nobody needs one about what they just typed.
			update_post_meta( $id, '_wbwsh_next', max( min( $next ), $from ? $from : self::plus( WBWSH_Kit::today(), 1 ) ) );
		} else {
			delete_post_meta( $id, '_wbwsh_next' );
		}
	}

	public static function plan_all() {
		if ( method_exists( 'WBWSH_Plugin', 'due' ) && self::part_types() ) {
			array_map( array( __CLASS__, 'plan' ), get_posts( array( 'post_type' => self::part_types(), 'post_status' => 'publish', 'numberposts' => 3000, 'fields' => 'ids' ) ) );
		}
	}

	public static function remind() {
		if ( ! method_exists( 'WBWSH_Plugin', 'due' ) || ! WBWSH_Kit::opt( 'mails' ) || (int) current_time( 'G' ) < (int) WBWSH_Kit::opt( 'hour' ) ) {
			return;
		}
		$lock = WBWSH_Kit::lock( 'remind' );
		if ( ! $lock ) {
			return;
		}
		$today = WBWSH_Kit::today();
		$ids   = get_posts( array( 'post_type' => self::part_types(), 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids', 'orderby' => 'author', 'meta_query' => array( array( 'key' => '_wbwsh_next', 'value' => $today, 'compare' => '<=' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$all   = array();
		foreach ( $ids as $id ) {
			$all[ (int) get_post_field( 'post_author', $id ) ][] = $id;
		}
		foreach ( $all as $user => $list ) {
			$u     = get_userdata( $user );
			$off   = ! $u || ! is_email( $u->user_email ) || get_user_meta( $user, 'wbwsh_no_mail', true );
			$lines = array();
			$new   = array();
			foreach ( $off ? array() : $list as $id ) {
				$car  = self::car_of( $id );
				$told = get_post_meta( $id, '_wbwsh_told', true );
				$told = is_array( $told ) ? $told : array();
				foreach ( $car ? WBWSH_Plugin::due( $id ) : array() as $item ) {
					$s = self::step( $car, $item, isset( $told[ $item[0] ] ) ? $told[ $item[0] ] : array() );
					if ( $s[0] ) {
						$state             = self::state( $car, $item[1], $item[2] );
						$lines[ $car ][]   = '- ' . $item[0] . ': ' . self::when( $item[1], $item[2] ) . ' (' . $state[1] . ')';
						$told[ $item[0] ]  = array( $s[0], $today, $s[2] );
						$new[ $id ]        = $told;
					}
				}
			}
			$sent = true;
			if ( $lines ) {
				$text = '';
				foreach ( $lines as $car => $rows ) {
					$text .= WBWSH_Kit::name( $car ) . "\n" . implode( "\n", $rows ) . "\n\n";
				}
				$sent = WBWSH_Kit::mail( $u->user_email, WBWSH_Kit::opt( 'subject' ), WBWSH_Kit::opt( 'letter' ), array( 'name' => $u->display_name, 'list' => trim( $text ) . ( method_exists( 'WBWSH_Plugin', 'mail_note' ) ? "\n\n" . WBWSH_Plugin::mail_note() : '' ), 'page' => self::url( array(), true ) ) );
			}
			foreach ( $list as $id ) {
				if ( $sent && isset( $new[ $id ] ) ) {
					update_post_meta( $id, '_wbwsh_told', $new[ $id ] );
				}
				self::plan( $id );
			}
		}
		WBWSH_Kit::unlock( $lock );
	}

	/* ------------------------------------------------------------ other WBW plugins on this website */

	/** What another plugin may know of a vehicle. No registration number, no VIN. */
	private static function card( $car ) {
		$out = array( 'from' => 'wbwsh', 'app' => 'WBW Vehicle Service History Manager', 'id' => $car, 'name' => WBWSH_Kit::name( $car ), 'unit' => (string) WBWSH_Kit::opt( 'distance' ) );
		foreach ( array( 'make', 'model', 'year', 'trim', 'mileage', 'fuel' ) as $key ) {
			$out[ $key ] = (string) WBWSH_Records::get( $car, $key );
		}
		return $out;
	}

	private static function same( $a, $b ) {
		$key = static function ( $c ) {
			return mb_strtolower( preg_replace( '/[\s-]+/u', '', $c['make'] . '|' . $c['model'] . '|' . $c['year'] ) );
		};
		$t   = static function ( $c ) {
			return mb_strtolower( trim( $c['trim'] ) );
		};
		return $key( $a ) === $key( $b ) && ( '' === $t( $a ) || '' === $t( $b ) || $t( $a ) === $t( $b ) );
	}

	private static function own_cars( $user ) {
		return $user ? get_posts( array( 'post_type' => self::CAR, 'post_status' => 'publish', 'numberposts' => 500, 'fields' => 'ids', 'author' => $user ) ) : array();
	}

	public static function give_cars( $list, $user, $from ) {
		if ( 'wbwsh' !== $from && (int) $user === get_current_user_id() ) {
			foreach ( self::own_cars( $user ) as $car ) {
				$list[] = self::card( $car );
			}
		}
		return $list;
	}

	public static function give_section( $list, $user, $other, $from ) {
		if ( 'wbwsh' === $from || (int) $user !== get_current_user_id() || ! method_exists( 'WBWSH_Plugin', 'section' ) || ! self::may_use() ) {
			return $list;
		}
		foreach ( self::own_cars( $user ) as $car ) {
			if ( self::same( self::card( $car ), $other ) ) {
				$list[] = array( 'app' => 'WBW Vehicle Service History Manager', 'items' => WBWSH_Plugin::section( $car ), 'url' => self::url( array( 'car' => $car ), true ) );
				break;
			}
		}
		return $list;
	}

	public static function take_mileage( $user, $other, $km, $unit, $from ) {
		if ( 'wbwsh' === $from ) {
			return;
		}
		$here = (string) WBWSH_Kit::opt( 'distance' );
		$km   = $unit === $here ? (int) $km : (int) round( 'km' === $here ? $km * 1.609344 : $km / 1.609344 );
		foreach ( self::own_cars( $user ) as $car ) {
			if ( self::same( self::card( $car ), $other ) && $km > (int) WBWSH_Records::get( $car, 'mileage' ) ) {
				self::$quiet = true;
				WBWSH_Records::change( $car, array( 'mileage' => (string) $km, 'read' => WBWSH_Kit::today() ) );
				self::$quiet = false;
			}
		}
	}

	/** Vehicles that the person already typed into another WBW plugin. */
	private static function offers( $mine ) {
		$have = array_map( array( __CLASS__, 'card' ), $mine );
		$out  = '';
		foreach ( (array) apply_filters( 'wbw_portal_cars', array(), get_current_user_id(), 'wbwsh' ) as $c ) {
			foreach ( $have as $h ) {
				if ( self::same( $h, $c ) ) {
					continue 2;
				}
			}
			$have[] = $c;
			$out   .= '<li><span>' . esc_html( $c['name'] ) . ' <small>' . esc_html( $c['app'] ) . '</small></span>' . WBWSH_Forms::render( 'act', array(), array( 'do' => 'take', 'id' => $c['id'], 'from' => $c['from'] ), array( 'button' => __( 'Add here', 'wbw-vehicle-service-history' ), 'quiet' => true, 'class' => 'wbwsh-inline' ) ) . '</li>';
		}
		return $out ? '<div class="wbwsh-panel wbwsh-offers"><h3>' . esc_html__( 'Your vehicles from our other tools', 'wbw-vehicle-service-history' ) . '</h3><ul>' . $out . '</ul></div>' : '';
	}

	private static function take( $from, $id ) {
		foreach ( (array) apply_filters( 'wbw_portal_cars', array(), get_current_user_id(), 'wbwsh' ) as $c ) {
			if ( $c['from'] !== $from || (int) $c['id'] !== $id ) {
				continue;
			}
			$v = array();
			foreach ( self::front_fields( self::CAR ) as $key => $f ) {
				$one = 'file' === $f['type'] || ! isset( $c[ $key ] ) ? '' : WBWSH_Kit::clean( $f, $c[ $key ] );
				if ( ! is_wp_error( $one ) && '' !== $one ) {
					$v[ $key ] = $one;
				}
			}
			if ( isset( $v['mileage'] ) && $c['unit'] !== WBWSH_Kit::opt( 'distance' ) ) {
				$v['mileage'] = (string) round( 'mi' === $c['unit'] ? $v['mileage'] * 1.609344 : $v['mileage'] / 1.609344 );
			}
			return self::save( self::CAR, $v, array() );
		}
		return self::no();
	}

	/** What the other WBW plugins know about this vehicle. */
	private static function others( $car ) {
		$out = '';
		foreach ( (array) apply_filters( 'wbw_portal_sections', array(), get_current_user_id(), self::card( $car ), 'wbwsh' ) as $s ) {
			$rows = '';
			foreach ( $s['items'] as $label => $text ) {
				$rows .= '<li><span>' . esc_html( $label ) . '</span><span>' . esc_html( $text ) . '</span></li>';
			}
			$out .= '<section class="wbwsh-panel wbwsh-noprint"><h3>' . esc_html( preg_replace( '/^WBW /', '', $s['app'] ) ) . '</h3>' . ( $rows ? '<ul class="wbwsh-lines">' . $rows . '</ul>' : '<p>' . esc_html__( 'Nothing here yet.', 'wbw-vehicle-service-history' ) . '</p>' ) . '<p class="wbwsh-acts">' . self::link( $s['url'], __( 'Open', 'wbw-vehicle-service-history' ), true, true ) . '</p></section>';
		}
		return $out;
	}

	/* ------------------------------------------------------------ dashboard */

	public static function column_name( $columns ) {
		$date = isset( $columns['date'] ) ? array( 'date' => $columns['date'] ) : array();
		unset( $columns['date'] );
		return $columns + array( 'wbwsh_owner' => __( 'Owner', 'wbw-vehicle-service-history' ) ) + $date;
	}

	public static function column( $column, $id ) {
		if ( 'wbwsh_owner' === $column ) {
			$u = get_userdata( (int) get_post_field( 'post_author', $id ) );
			echo esc_html( $u ? $u->display_name : '—' );
		}
	}

	public static function boxes() {
		add_meta_box( 'wbwsh-owner', __( 'Owner and access', 'wbw-vehicle-service-history' ), array( __CLASS__, 'owner_box' ), self::CAR, 'side', 'high' );
	}

	public static function owner_box( $post ) {
		$u      = get_userdata( (int) $post->post_author );
		$people = get_post_meta( $post->ID, '_wbwsh_people', true );
		$lines  = '';
		foreach ( is_array( $people ) ? $people : array() as $id => $how ) {
			$p      = get_userdata( $id );
			$lines .= $p ? $p->user_login . ( 'edit' === $how ? ' | edit' : '' ) . "\n" : '';
		}
		wp_nonce_field( 'wbwsh_owner', 'wbwsh_owner_nonce' );
		echo '<p><label for="wbwsh-owner-in"><strong>' . esc_html__( 'Owner', 'wbw-vehicle-service-history' ) . '</strong></label><br><input type="text" class="widefat" id="wbwsh-owner-in" name="wbwsh_owner" value="' . esc_attr( $u ? $u->user_login : '' ) . '"><span class="description">' . esc_html__( 'User name or e-mail address of a user of this website.', 'wbw-vehicle-service-history' ) . '</span></p>';
		echo '<p><label for="wbwsh-people-in"><strong>' . esc_html__( 'Other people with access', 'wbw-vehicle-service-history' ) . '</strong></label><br><textarea class="widefat" rows="3" id="wbwsh-people-in" name="wbwsh_people">' . esc_textarea( $lines ) . '</textarea><span class="description">' . esc_html__( 'One user name or e-mail address in each line. They can look. Add | edit behind a name to let the person change things, for example: workshop | edit', 'wbw-vehicle-service-history' ) . '</span></p>';
	}

	private static function find( $text ) {
		$text = trim( $text );
		$u    = is_email( $text ) ? get_user_by( 'email', $text ) : false;
		return $u ? $u : get_user_by( 'login', $text );
	}

	public static function save_owner( $id ) {
		if ( ! isset( $_POST['wbwsh_owner_nonce'], $_POST['wbwsh_owner'], $_POST['wbwsh_people'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwsh_owner_nonce'] ) ), 'wbwsh_owner' ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$bad   = array();
		$owner = sanitize_text_field( wp_unslash( $_POST['wbwsh_owner'] ) );
		$u     = self::find( $owner );
		if ( ! $u ) {
			$bad[] = $owner;
		} elseif ( (int) $u->ID !== (int) get_post_field( 'post_author', $id ) ) {
			self::give( $id, (int) $u->ID );
			foreach ( self::part_types() as $type ) {
				foreach ( self::parts( $id, $type ) as $part ) {
					self::give( $part, (int) $u->ID );
				}
			}
		}
		$people = array();
		foreach ( array_filter( array_map( 'trim', preg_split( '/\R/', sanitize_textarea_field( wp_unslash( $_POST['wbwsh_people'] ) ) ) ) ) as $line ) {
			$part = array_map( 'trim', explode( '|', $line ) );
			$p    = self::find( $part[0] );
			if ( $p ) {
				$people[ $p->ID ] = isset( $part[1] ) && 'edit' === strtolower( $part[1] ) ? 'edit' : 'see';
			} else {
				$bad[] = $part[0];
			}
		}
		delete_post_meta( $id, '_wbwsh_person' );
		if ( $people ) {
			update_post_meta( $id, '_wbwsh_people', $people );
			foreach ( array_keys( $people ) as $p ) {
				add_post_meta( $id, '_wbwsh_person', (string) $p );
			}
		} else {
			delete_post_meta( $id, '_wbwsh_people' );
		}
		if ( $bad ) {
			$key           = 'wbwsh_notes_' . get_current_user_id();
			$notes         = get_transient( $key );
			$notes         = is_array( $notes ) ? $notes : array();
			/* translators: %s: names */
			$notes['more'] = trim( ( isset( $notes['more'] ) ? $notes['more'] . ' ' : '' ) . sprintf( __( 'No user of this website was found for: %s', 'wbw-vehicle-service-history' ), implode( ', ', $bad ) ) );
			set_transient( $key, $notes, 5 * MINUTE_IN_SECONDS );
		}
	}

	/* ------------------------------------------------------------ privacy */

	private static function all_of( $email ) {
		$u = get_user_by( 'email', $email );
		return $u ? get_posts( array( 'post_type' => array_keys( WBWSH_Plugin::types() ), 'post_status' => 'any', 'numberposts' => 2000, 'fields' => 'ids', 'author' => $u->ID ) ) : array();
	}

	public static function exporters( $list ) {
		$list['wbw-vehicle-service-history-vehicles'] = array(
			'exporter_friendly_name' => 'WBW Vehicle Service History Manager',
			'callback'               => static function ( $email ) {
				$out = array();
				foreach ( self::all_of( $email ) as $id ) {
					$data = array();
					foreach ( WBWSH_Records::rows( $id ) as $label => $text ) {
						$data[] = array( 'name' => $label, 'value' => $text );
					}
					$out[] = array( 'group_id' => 'wbwsh-vehicles', 'group_label' => 'WBW Vehicle Service History Manager', 'item_id' => 'wbwsh-' . $id, 'data' => $data );
				}
				return array( 'data' => $out, 'done' => true );
			},
		);
		return $list;
	}

	public static function erasers( $list ) {
		$list['wbw-vehicle-service-history-vehicles'] = array(
			'eraser_friendly_name' => 'WBW Vehicle Service History Manager',
			'callback'             => static function ( $email ) {
				$n = 0;
				foreach ( self::all_of( $email ) as $id ) {
					$n += wp_delete_post( $id, true ) ? 1 : 0;
				}
				return array( 'items_removed' => $n, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $list;
	}
}
