<?php
/**
 * The inspection checklist, the saved reports and their print view.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const REPORT = 'wbwqq_report';

	public static function menu() {
		return __( 'Inspections', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-yes-alt';
	}

	public static function about() {
		return __( 'A checklist for vehicle inspections, with reports to print, save and share.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Inspection Teal', 'wbw-qq-slug' ) );
	}

	public static function init() {
		add_filter( 'wbwqq_file_ok', array( __CLASS__, 'file_ok' ), 10, 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	/* ------------------------------------------------------------ the checklist */

	/** The parts of the checklist: key => name, points that are there at first. */
	private static function parts() {
		static $p = null;
		if ( null === $p ) {
			$p = array(
				'body'     => array( __( 'Exterior body', 'wbw-qq-slug' ), array( __( 'Panels straight, gaps even', 'wbw-qq-slug' ), __( 'Paint, scratches and dents', 'wbw-qq-slug' ), __( 'Rust', 'wbw-qq-slug' ), __( 'Windscreen and windows', 'wbw-qq-slug' ), __( 'Doors, bonnet and boot open and close', 'wbw-qq-slug' ), __( 'Mirrors', 'wbw-qq-slug' ) ) ),
				'tires'    => array( __( 'Tires and wheels', 'wbw-qq-slug' ), array( __( 'Tread depth', 'wbw-qq-slug' ), __( 'Sidewalls without cracks or bulges', 'wbw-qq-slug' ), __( 'Even wear', 'wbw-qq-slug' ), __( 'Tire pressure', 'wbw-qq-slug' ), __( 'Wheels and wheel nuts', 'wbw-qq-slug' ), __( 'Spare wheel or repair kit', 'wbw-qq-slug' ) ) ),
				'engine'   => array( __( 'Engine compartment', 'wbw-qq-slug' ), array( __( 'Oil level and condition', 'wbw-qq-slug' ), __( 'Coolant level and condition', 'wbw-qq-slug' ), __( 'Leaks', 'wbw-qq-slug' ), __( 'Belts and hoses', 'wbw-qq-slug' ), __( 'Air filter', 'wbw-qq-slug' ), __( 'Cold start and idle', 'wbw-qq-slug' ) ) ),
				'battery'  => array( __( 'Battery', 'wbw-qq-slug' ), array( __( 'Battery test', 'wbw-qq-slug' ), __( 'Terminals clean and tight', 'wbw-qq-slug' ), __( 'Charging voltage', 'wbw-qq-slug' ) ) ),
				'brakes'   => array( __( 'Brakes', 'wbw-qq-slug' ), array( __( 'Pads and shoes', 'wbw-qq-slug' ), __( 'Discs and drums', 'wbw-qq-slug' ), __( 'Brake fluid', 'wbw-qq-slug' ), __( 'Lines and hoses', 'wbw-qq-slug' ), __( 'Parking brake', 'wbw-qq-slug' ) ) ),
				'suspend'  => array( __( 'Suspension', 'wbw-qq-slug' ), array( __( 'Shock absorbers and springs', 'wbw-qq-slug' ), __( 'Bushes and ball joints', 'wbw-qq-slug' ), __( 'Steering play', 'wbw-qq-slug' ), __( 'Wheel bearings', 'wbw-qq-slug' ) ) ),
				'interior' => array( __( 'Interior', 'wbw-qq-slug' ), array( __( 'Seats and adjustment', 'wbw-qq-slug' ), __( 'Heating and air conditioning', 'wbw-qq-slug' ), __( 'Dashboard and warning lights', 'wbw-qq-slug' ), __( 'Windows and locks', 'wbw-qq-slug' ), __( 'Smell, damp and water marks', 'wbw-qq-slug' ) ) ),
				'lights'   => array( __( 'Lights and electrical systems', 'wbw-qq-slug' ), array( __( 'Headlights', 'wbw-qq-slug' ), __( 'Rear and brake lights', 'wbw-qq-slug' ), __( 'Indicators and hazard lights', 'wbw-qq-slug' ), __( 'Wipers and washers', 'wbw-qq-slug' ), __( 'Horn', 'wbw-qq-slug' ), __( 'Radio, camera and sensors', 'wbw-qq-slug' ) ) ),
				'safety'   => array( __( 'Safety equipment', 'wbw-qq-slug' ), array( __( 'Seat belts', 'wbw-qq-slug' ), __( 'Airbag warning light goes out', 'wbw-qq-slug' ), __( 'Child seat anchors', 'wbw-qq-slug' ), __( 'Jack, triangle and first aid kit', 'wbw-qq-slug' ) ) ),
				'road'     => array( __( 'Road-test observations', 'wbw-qq-slug' ), array( __( 'Engine power and noise', 'wbw-qq-slug' ), __( 'Gear changes and clutch', 'wbw-qq-slug' ), __( 'Drives straight', 'wbw-qq-slug' ), __( 'Brakes straight, without shaking', 'wbw-qq-slug' ), __( 'Noises from the suspension', 'wbw-qq-slug' ) ) ),
			);
		}
		return $p;
	}

	/** The checklist from the settings: name of the part => array( key => point ). */
	private static function points() {
		$out  = array();
		$list = array();
		foreach ( self::parts() as $key => $p ) {
			$list[] = array( $p[0], (string) WBWQQ_Kit::opt( 'c_' . $key ) );
		}
		$own = trim( (string) WBWQQ_Kit::opt( 'own_name' ) );
		if ( '' !== $own ) {
			$list[] = array( $own, (string) WBWQQ_Kit::opt( 'own_points' ) );
		}
		foreach ( $list as $l ) {
			foreach ( array_filter( array_map( 'trim', explode( "\n", $l[1] ) ), 'strlen' ) as $point ) {
				$out[ $l[0] ][ substr( md5( $l[0] . '|' . $point ), 0, 10 ) ] = $point;
			}
		}
		return $out;
	}

	private static function states() {
		return array(
			'pass' => __( 'Pass', 'wbw-qq-slug' ),
			'fail' => __( 'Fail', 'wbw-qq-slug' ),
			'na'   => __( 'Not applicable', 'wbw-qq-slug' ),
		);
	}

	private static function warning() {
		return __( 'This checklist does not replace an inspection by a qualified professional. It shows only what the inspector saw on that day, and is no guarantee that the vehicle is safe or free of faults.', 'wbw-qq-slug' );
	}

	/* ------------------------------------------------------------ entries */

	/** Fields of the form, in groups. */
	private static function asked() {
		static $f = null;
		if ( null === $f ) {
			$f = array(
				'car'       => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-qq-slug' ), 'required' => true, 'max' => 100, 'group' => 'vehicle', 'heading' => __( 'Vehicle', 'wbw-qq-slug' ) ),
				'year'      => array( 'type' => 'year', 'label' => __( 'Year made', 'wbw-qq-slug' ), 'group' => 'vehicle' ),
				'plate'     => array( 'type' => 'text', 'label' => __( 'Registration number', 'wbw-qq-slug' ), 'max' => 20, 'group' => 'vehicle', 'column' => __( 'Registration', 'wbw-qq-slug' ) ),
				'vin'       => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'max' => 17, 'upper' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-qq-slug' ), 'group' => 'vehicle' ),
				'mileage'   => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => WBWQQ_Kit::raw( 'distance', 'km' ), 'max' => 9999999, 'group' => 'vehicle' ),
				'inspector' => array( 'type' => 'text', 'label' => __( 'Inspector', 'wbw-qq-slug' ), 'required' => true, 'max' => 100, 'group' => 'work', 'column' => true, 'heading' => __( 'Inspection', 'wbw-qq-slug' ) ),
				'company'   => array( 'type' => 'text', 'label' => __( 'Garage or company', 'wbw-qq-slug' ), 'max' => 100, 'group' => 'work' ),
				'date'      => array( 'type' => 'date', 'label' => __( 'Inspection date', 'wbw-qq-slug' ), 'required' => true, 'max' => WBWQQ_Kit::today(), 'group' => 'work', 'column' => true ),
				'customer'  => array( 'type' => 'text', 'label' => __( 'Customer', 'wbw-qq-slug' ), 'max' => 100, 'group' => 'work' ),
				'email'     => array( 'type' => 'email', 'label' => __( 'E-mail of the customer', 'wbw-qq-slug' ), 'group' => 'work' ),
			);
		}
		return $f;
	}

	private static function closing() {
		return array(
			'verdict' => array( 'type' => 'choice', 'label' => __( 'Overall result', 'wbw-qq-slug' ), 'group' => 'work', 'column' => true, 'filter' => true, 'heading' => __( 'Summary', 'wbw-qq-slug' ), 'empty' => __( 'No overall result', 'wbw-qq-slug' ), 'options' => array( 'good' => __( 'No faults found', 'wbw-qq-slug' ), 'small' => __( 'Small faults', 'wbw-qq-slug' ), 'repair' => __( 'Needs repairs', 'wbw-qq-slug' ), 'stop' => __( 'Do not drive before it is repaired', 'wbw-qq-slug' ) ) ),
			'summary' => array( 'type' => 'area', 'label' => __( 'Remarks', 'wbw-qq-slug' ), 'max' => 5000, 'group' => 'work' ),
			'photos'  => array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'many' => 8, 'mb' => 8, 'types' => array( 'jpg', 'jpeg', 'png', 'webp' ), 'group' => 'work', 'help' => __( 'Up to 8 photos, 8 MB each: JPG, PNG or WEBP.', 'wbw-qq-slug' ) ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$fields = array();
			foreach ( self::asked() + self::closing() as $key => $f ) {
				unset( $f['heading'], $f['help'] );
				$fields[ $key ] = $f;
			}
			$types = array(
				self::REPORT => array(
					'one'    => __( 'Inspection report', 'wbw-qq-slug' ),
					'many'   => __( 'Inspection reports', 'wbw-qq-slug' ),
					'title'  => array( 'car', 'year', 'plate' ),
					'add'    => false,
					'csv'    => 'export',
					'intro'  => __( 'You can correct these details. The checklist itself stays as the inspector sent it.', 'wbw-qq-slug' ),
					'groups' => array( 'vehicle' => __( 'Vehicle', 'wbw-qq-slug' ), 'work' => __( 'Inspection', 'wbw-qq-slug' ) ),
					'fields' => $fields + array( 'failed' => array( 'type' => 'whole', 'label' => __( 'Failed points', 'wbw-qq-slug' ), 'column' => __( 'Failed', 'wbw-qq-slug' ), 'group' => 'none' ) ),
				),
			);
		}
		return $types;
	}

	/** The checklist of a report on its edit screen. */
	public static function boxes( $post ) {
		add_meta_box(
			'wbwqq-checked',
			__( 'Checklist', 'wbw-qq-slug' ),
			static function ( $post ) {
				$url = self::link( $post->ID );
				echo '<p><a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">' . esc_html__( 'Open report to print or save as PDF', 'wbw-qq-slug' ) . '</a></p><p>' . esc_html__( 'Everybody who has this address can read the report:', 'wbw-qq-slug' ) . '<br><code>' . esc_html( $url ) . '</code></p>';
				echo self::lists( self::results( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lists().
			},
			$post->post_type,
			'normal',
			'default'
		);
	}

	public static function row_actions( $actions, $post ) {
		return $actions + array( 'wbwqq_open' => '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Open report', 'wbw-qq-slug' ) . '</a>' );
	}

	private static function results( $id ) {
		$r = get_post_meta( $id, '_wbwqq_results', true );
		return is_array( $r ) ? $r : array();
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$list = array();
		foreach ( self::parts() as $key => $p ) {
			$list[ 'c_' . $key ] = array( 'type' => 'lines', 'label' => $p[0], 'default' => implode( "\n", $p[1] ), 'rows' => 6 );
		}
		$mail = WBWQQ_Kit::mail_fields( '' );
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Vehicle inspection', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'company'  => array( 'type' => 'text', 'label' => __( 'Your garage or company', 'wbw-qq-slug' ), 'max' => 100, 'help' => __( 'Filled in already in the form.', 'wbw-qq-slug' ) ),
					'who'      => array( 'type' => 'choice', 'label' => __( 'Who can save reports', 'wbw-qq-slug' ), 'default' => 'login', 'options' => array( 'staff' => __( 'Editors and administrators', 'wbw-qq-slug' ), 'login' => __( 'Everybody who is logged in', 'wbw-qq-slug' ), 'all' => __( 'All visitors', 'wbw-qq-slug' ) ) ),
					'guests'   => array( 'type' => 'check', 'label' => __( 'Other visitors', 'wbw-qq-slug' ), 'text' => __( 'Can fill in the checklist and print it. Nothing is stored.', 'wbw-qq-slug' ), 'default' => 1 ),
					'distance' => WBWQQ_Kit::distance_field(),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own note on reports', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'The warning that this does not replace a professional inspection is always shown.', 'wbw-qq-slug' ) ),
				),
			),
			'list'    => array(
				'label'  => __( 'Checklist', 'wbw-qq-slug' ),
				'intro'  => __( 'One point on each line. Leave a part empty to leave it out. Reports that are saved already do not change.', 'wbw-qq-slug' ),
				'fields' => $list + array(
					'own_name'   => array( 'type' => 'text', 'label' => __( 'Name of your own part', 'wbw-qq-slug' ), 'max' => 80 ),
					'own_points' => array( 'type' => 'lines', 'label' => __( 'Points of your own part', 'wbw-qq-slug' ), 'rows' => 5 ),
				),
			),
			'mail'    => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => array(
					'tell' => array( 'type' => 'check', 'label' => __( 'New report', 'wbw-qq-slug' ), 'text' => __( 'Send an e-mail when a report is saved', 'wbw-qq-slug' ), 'default' => 0 ),
				) + array_intersect_key( $mail, array( 'notify' => 1, 'consent' => 1, 'hourly' => 1, 'keep_months' => 1 ) ),
			),
		);
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_inspection' => array(
				'title'    => __( 'WBW Vehicle Inspection Checklist', 'wbw-qq-slug' ),
				'about'    => __( 'A checklist that makes an inspection report.', 'wbw-qq-slug' ),
				'icon'     => 'yes-alt',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_inspection title="Used car check"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	private static function may_save() {
		$who = WBWQQ_Kit::opt( 'who' );
		return current_user_can( 'edit_others_posts' ) || 'all' === $who || ( 'login' === $who && is_user_logged_in() );
	}

	public static function forms() {
		$fields = self::asked() + self::closing();
		if ( ! self::may_save() ) {
			unset( $fields['customer'], $fields['email'] );
		}
		$head = array_diff_key( $fields, self::closing() );
		return array(
			'inspection' => array(
				'button' => self::may_save() ? __( 'Save report', 'wbw-qq-slug' ) : __( 'Make report', 'wbw-qq-slug' ),
				'fields' => $head + self::closing(),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'inspect' ),
			),
		);
	}

	/** What was ticked: list of array( part, point, state, note ). */
	private static function ticked( $raw ) {
		$out = array();
		foreach ( self::points() as $part => $points ) {
			foreach ( $points as $key => $point ) {
				$s     = isset( $raw['s'][ $key ] ) && is_string( $raw['s'][ $key ] ) && isset( self::states()[ $raw['s'][ $key ] ] ) ? $raw['s'][ $key ] : '';
				$n     = isset( $raw['n'][ $key ] ) && is_string( $raw['n'][ $key ] ) ? mb_substr( sanitize_text_field( $raw['n'][ $key ] ), 0, 300 ) : '';
				$out[] = array( $part, $point, $s, $n );
			}
		}
		return $out;
	}

	public static function check( $v, $raw ) {
		foreach ( self::ticked( $raw ) as $r ) {
			if ( '' !== $r[2] ) {
				return array();
			}
		}
		return array( 'points' => __( 'Mark at least one point of the checklist.', 'wbw-qq-slug' ) );
	}

	/** The checklist inside the form. */
	private static function checklist() {
		$back = WBWQQ_Forms::back( 'inspection' );
		$in   = $back ? $back['values'] : array();
		$err  = $back && isset( $back['wrong']['points'] ) ? $back['wrong']['points'] : '';
		$out  = '<div class="wbwqq-list" data-field="points"><div class="wbwqq-progress" hidden><p role="status"></p><div class="wbwqq-track"><i></i></div></div>';
		foreach ( self::points() as $part => $points ) {
			$out .= '<fieldset class="wbwqq-set"><legend>' . esc_html( $part ) . '</legend>';
			foreach ( $points as $key => $point ) {
				$id   = wp_unique_id( 'wbwqq-p-' );
				$now  = isset( $in['s'][ $key ] ) ? $in['s'][ $key ] : '';
				$out .= '<div class="wbwqq-point" role="group" aria-labelledby="' . $id . '"><span class="wbwqq-what" id="' . $id . '">' . esc_html( $point ) . '</span><span class="wbwqq-marks">';
				foreach ( self::states() as $s => $label ) {
					$out .= '<label class="is-' . $s . '"><input type="radio" name="wbwqq[s][' . esc_attr( $key ) . ']" value="' . $s . '"' . checked( $now, $s, false ) . '><span>' . esc_html( 'na' === $s ? __( 'N/A', 'wbw-qq-slug' ) : $label ) . '</span></label>';
				}
				$out .= '</span><input type="text" class="wbwqq-remark" name="wbwqq[n][' . esc_attr( $key ) . ']" maxlength="300" autocomplete="off" value="' . esc_attr( isset( $in['n'][ $key ] ) ? $in['n'][ $key ] : '' ) . '" placeholder="' . esc_attr__( 'Note', 'wbw-qq-slug' ) . '" aria-label="' . esc_attr( __( 'Note', 'wbw-qq-slug' ) . ': ' . $point ) . '"></div>';
			}
			$out .= '</fieldset>';
		}
		return $out . '<p class="wbwqq-err"' . ( $err ? '' : ' hidden' ) . '>' . esc_html( $err ) . '</p></div>';
	}

	public static function show( $atts ) {
		$atts = (array) $atts;
		$key  = WBWQQ_Kit::get( 'wbwqq_report' );
		if ( '' !== $key ) {
			$id = self::find( $key );
			return WBWQQ_Kit::open( 'wbwqq-insp' ) . ( $id ? self::report( WBWQQ_Records::all( $id ), self::results( $id ), WBWQQ_Forms::file_links( $id, 'photos', $key ) ) : '<p class="wbwqq-say is-bad">' . esc_html__( 'This report does not exist any more.', 'wbw-qq-slug' ) . '</p>' ) . WBWQQ_Kit::close();
		}
		$out = WBWQQ_Kit::open( 'wbwqq-insp' ) . WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) );
		$may = self::may_save();
		if ( ! $may && ! WBWQQ_Kit::opt( 'guests' ) ) {
			return $out . '<p class="wbwqq-say">' . esc_html__( 'Please log in to use the checklist.', 'wbw-qq-slug' ) . ( is_user_logged_in() ? '' : ' <a href="' . esc_url( wp_login_url( WBWQQ_Kit::address() ) ) . '">' . esc_html__( 'Log in', 'wbw-qq-slug' ) . '</a>' ) . '</p>' . WBWQQ_Kit::close();
		}
		$user = wp_get_current_user();
		$out .= '<p class="wbwqq-say is-warn">' . esc_html( self::warning() ) . '</p>';
		$out .= $may ? '' : '<p>' . esc_html__( 'You can print the report or save it as a PDF. This website does not store it.', 'wbw-qq-slug' ) . '</p>';
		$form = WBWQQ_Forms::render( 'inspection', array( 'date' => WBWQQ_Kit::today(), 'company' => WBWQQ_Kit::opt( 'company' ), 'inspector' => $user->ID ? $user->display_name : '' ) );
		// The checklist stands between the details and the summary.
		$at   = strpos( $form, '<h3 class="wbwqq-wide wbwqq-part">' . esc_html( self::closing()['verdict']['heading'] ) );
		$form = false === $at ? $form : substr( $form, 0, $at ) . '</div>' . self::checklist() . '<div class="wbwqq-grid">' . substr( $form, $at );
		return $out . $form . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ a report */

	public static function inspect( $v, $raw ) {
		$results = self::ticked( $raw );
		$photos  = isset( $v['photos'] ) ? $v['photos'] : array();
		if ( ! self::may_save() ) {
			if ( ! WBWQQ_Kit::opt( 'guests' ) ) {
				return new WP_Error( 'wbwqq', __( 'Please log in to use the checklist.', 'wbw-qq-slug' ) );
			}
			$html = self::report( $v, $results, self::inline( $photos ) );
			WBWQQ_Forms::remove_files( $photos );
			return array( 'message' => __( 'Your report is ready. Print it or save it as a PDF now: this website does not store it.', 'wbw-qq-slug' ), 'html' => $html );
		}
		$v['failed'] = (string) count( array_filter( $results, static function ( $r ) { return 'fail' === $r[2]; } ) ); // phpcs:ignore
		$id          = WBWQQ_Records::add( self::REPORT, $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'The report could not be saved. Try again.', 'wbw-qq-slug' ) );
		}
		$key = wp_generate_password( 24, false );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked before this is called.
		$page = isset( $_POST['wbwqq_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwqq_page'] ) ), '' ) : '';
		update_post_meta( $id, '_wbwqq_results', wp_slash( $results ) );
		update_post_meta( $id, '_wbwqq_secret', $key );
		update_post_meta( $id, '_wbwqq_page', $page );
		if ( WBWQQ_Kit::opt( 'tell' ) ) {
			/* translators: %s: vehicle */
			WBWQQ_Forms::announce( $id, sprintf( __( 'Inspection report: %s', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ) ), WBWQQ_Records::rows( $id, array( 'car', 'year', 'plate', 'inspector', 'date', 'verdict', 'failed' ) ) );
		}
		$more = '';
		if ( ! empty( $v['email'] ) && current_user_can( 'edit_posts' ) ) {
			/* translators: %s: vehicle */
			$sent = WBWQQ_Kit::mail( $v['email'], sprintf( __( 'Inspection report: %s', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ) ), __( 'Your inspection report is ready:', 'wbw-qq-slug' ) . "\n" . self::link( $id ) . "\n\n" . self::warning() . "\n\n{site}\n{url}\n", array(), WBWQQ_Kit::team()[0] );
			/* translators: %s: e-mail address */
			$more = ' ' . ( $sent ? sprintf( __( 'Its address was sent to %s.', 'wbw-qq-slug' ), $v['email'] ) : __( 'The e-mail to the customer could not be sent.', 'wbw-qq-slug' ) );
		}
		return array(
			'message' => __( 'The report is saved.', 'wbw-qq-slug' ) . $more,
			'html'    => '<p class="wbwqq-noprint">' . esc_html__( 'Address of the report. Everybody who has it can read the report:', 'wbw-qq-slug' ) . '<br><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html( self::link( $id ) ) . '</a></p>' . self::report( WBWQQ_Records::all( $id ), $results, WBWQQ_Forms::file_links( $id, 'photos', $key ) ),
		);
	}

	/** The secret address of a report. */
	private static function link( $id ) {
		$page = (string) get_post_meta( $id, '_wbwqq_page', true );
		return add_query_arg( 'wbwqq_report', (string) get_post_meta( $id, '_wbwqq_secret', true ), $page ? $page : home_url( '/' ) );
	}

	private static function find( $key ) {
		if ( ! preg_match( '/^[A-Za-z0-9]{24}$/D', $key ) ) {
			return 0;
		}
		$ids = get_posts( array( 'post_type' => self::REPORT, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwqq_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwqq_secret', true ), $key ) ? $ids[0] : 0;
	}

	/** Photos of a report open with its secret address. */
	public static function file_ok( $ok, $id ) {
		$key = WBWQQ_Kit::get( 'k' );
		return $ok || ( '' !== $key && $id && self::find( $key ) === (int) $id );
	}

	/** One saved report is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_report' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** Photos for a report that is not stored: small copies inside the page. */
	private static function inline( $photos ) {
		$out = '';
		foreach ( $photos as $p ) {
			$dir  = wp_upload_dir( null, false );
			$file = trailingslashit( $dir['basedir'] ) . get_option( 'wbwqq_folder' ) . '/' . $p['file'];
			$img  = wp_get_image_editor( $file );
			if ( is_wp_error( $img ) ) {
				continue;
			}
			$img->resize( 900, 900 );
			$small = $img->save( $file . '-s.jpg', 'image/jpeg' );
			if ( ! is_wp_error( $small ) ) {
				$out .= '<li><img src="data:image/jpeg;base64,' . base64_encode( (string) file_get_contents( $small['path'] ) ) . '" alt=""><span>' . esc_html( $p['name'] ) . '</span></li>'; // phpcs:ignore
				wp_delete_file( $small['path'] );
			}
		}
		return $out ? '<ul class="wbwqq-files">' . $out . '</ul>' : '';
	}

	/** Every point with its result. */
	private static function lists( $results ) {
		$tone = array( 'pass' => 'good', 'fail' => 'bad', 'na' => 'plain' );
		$out  = '';
		$part = null;
		$rows = array();
		$end  = static function () use ( &$out, &$part, &$rows ) {
			if ( $rows ) {
				$out .= '<section class="wbwqq-specs"><h3>' . esc_html( $part ) . '</h3>' . WBWQQ_Kit::table( array( __( 'Point', 'wbw-qq-slug' ), __( 'Result', 'wbw-qq-slug' ), __( 'Note', 'wbw-qq-slug' ) ), $rows ) . '</section>';
			}
			$rows = array();
		};
		foreach ( $results as $r ) {
			if ( $part !== $r[0] ) {
				$end();
				$part = $r[0];
			}
			$rows[] = array( $r[1], array( 'html' => $r[2] ? WBWQQ_Kit::badge( self::states()[ $r[2] ], $tone[ $r[2] ] ) : esc_html__( 'Not checked', 'wbw-qq-slug' ) ), $r[3] );
		}
		$end();
		return $out;
	}

	/** The report: details, summary, faults, checklist and photos. */
	private static function report( $v, $results, $photos ) {
		$rows = array();
		foreach ( self::asked() as $key => $f ) {
			$text = isset( $v[ $key ] ) && 'email' !== $key ? WBWQQ_Kit::show( $f, $v[ $key ] ) : '';
			if ( '' !== $text ) {
				$rows[ $f['label'] ] = 'year' === $key ? $v[ $key ] : $text;
			}
		}
		$sum   = array();
		$total = array( 'pass' => 0, 'fail' => 0, 'na' => 0, '' => 0 );
		$bad   = '';
		foreach ( $results as $r ) {
			if ( ! isset( $sum[ $r[0] ] ) ) {
				$sum[ $r[0] ] = array( 'pass' => 0, 'fail' => 0, 'na' => 0, '' => 0 );
			}
			++$sum[ $r[0] ][ $r[2] ];
			++$total[ $r[2] ];
			$bad .= 'fail' === $r[2] ? '<li><strong>' . esc_html( $r[0] ) . ':</strong> ' . esc_html( $r[1] . ( '' !== $r[3] ? ' – ' . $r[3] : '' ) ) . '</li>' : '';
		}
		$table = array();
		foreach ( $sum as $part => $n ) {
			$table[] = array( $part, $n['pass'], $n['fail'], $n['na'], $n[''] );
		}
		$out  = '<div class="wbwqq-report"><h2>' . esc_html__( 'Vehicle inspection report', 'wbw-qq-slug' ) . '</h2>' . WBWQQ_Kit::facts( $rows, 'is-box' );
		$out .= '<div class="wbwqq-big"><p>' . esc_html__( 'Overall result', 'wbw-qq-slug' ) . '</p><strong>' . esc_html( empty( $v['verdict'] ) ? sprintf( /* translators: %s: number */ _n( '%s point failed', '%s points failed', $total['fail'], 'wbw-qq-slug' ), number_format_i18n( $total['fail'] ) ) : WBWQQ_Kit::show( self::closing()['verdict'], $v['verdict'] ) ) . '</strong><p>' . esc_html( sprintf( /* translators: numbers of points */ __( '%1$s passed · %2$s failed · %3$s not applicable · %4$s not checked', 'wbw-qq-slug' ), number_format_i18n( $total['pass'] ), number_format_i18n( $total['fail'] ), number_format_i18n( $total['na'] ), number_format_i18n( $total[''] ) ) ) . '</p></div>';
		$out .= empty( $v['summary'] ) ? '' : '<h3>' . esc_html__( 'Remarks', 'wbw-qq-slug' ) . '</h3><p>' . nl2br( esc_html( $v['summary'] ) ) . '</p>';
		$out .= $bad ? '<h3>' . esc_html__( 'Failed points', 'wbw-qq-slug' ) . '</h3><ul class="wbwqq-faults">' . $bad . '</ul>' : '';
		$out .= '<h3>' . esc_html__( 'Summary by part', 'wbw-qq-slug' ) . '</h3><div class="wbwqq-sums">' . WBWQQ_Kit::table( array( __( 'Part', 'wbw-qq-slug' ), __( 'Pass', 'wbw-qq-slug' ), __( 'Fail', 'wbw-qq-slug' ), __( 'N/A', 'wbw-qq-slug' ), __( 'Not checked', 'wbw-qq-slug' ) ), $table ) . '</div>';
		$out .= self::lists( $results );
		$out .= $photos ? '<h3>' . esc_html__( 'Photos', 'wbw-qq-slug' ) . '</h3>' . $photos : '';
		$out .= '<p class="wbwqq-sign">' . esc_html__( 'Signature of the inspector:', 'wbw-qq-slug' ) . '</p>';
		$note = (string) WBWQQ_Kit::opt( 'note' );
		$out .= '<p class="wbwqq-say is-warn">' . esc_html( self::warning() ) . '</p>' . ( '' !== $note ? '<p class="wbwqq-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' );
		return $out . '<div class="wbwqq-acts">' . WBWQQ_Kit::print_button( __( 'Print or save as PDF', 'wbw-qq-slug' ) ) . '</div><p class="wbwqq-help wbwqq-noprint">' . esc_html__( 'For a PDF, choose “Save as PDF” as the printer.', 'wbw-qq-slug' ) . '</p></div>';
	}

	public static function js_text() {
		return array(
			/* translators: {done}, {all} and {bad} are replaced by numbers */
			'progress' => __( '{done} of {all} points checked, {bad} failed', 'wbw-qq-slug' ),
			'all'      => __( 'Mark the rest as passed', 'wbw-qq-slug' ),
		);
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who can save', 'wbw-qq-slug' ), __( 'On the General tab. Other visitors can fill in and print the checklist, or have to log in.', 'wbw-qq-slug' ) ),
			array( __( 'Change the checklist', 'wbw-qq-slug' ), __( 'On the Checklist tab, one point on each line. You can also add a part of your own.', 'wbw-qq-slug' ) ),
			array( __( 'Add it to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Inspection Checklist” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Inspect a vehicle', 'wbw-qq-slug' ), __( 'Mark each point, write notes, add photos and save. It works on a phone next to the car.', 'wbw-qq-slug' ) ),
			array( __( 'Print, save as PDF or share', 'wbw-qq-slug' ), __( 'Print the report, choose “Save as PDF” as the printer, or send its secret address to the customer.', 'wbw-qq-slug' ) ),
		);
	}
}
