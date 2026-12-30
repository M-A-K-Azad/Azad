<?php
/**
 * The inspection checklist, the saved reports and their print view.
 *
 * @package WBWIP
 */

defined( 'ABSPATH' ) || exit;

class WBWIP_Plugin {

	const REPORT = 'wbwip_report';

	public static function menu() {
		return __( 'Inspections', 'wbw-vehicle-inspection-checklist' );
	}

	public static function icon() {
		return 'dashicons-yes-alt';
	}

	public static function about() {
		return __( 'A checklist for vehicle inspections, with reports to print, save and share.', 'wbw-vehicle-inspection-checklist' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Inspection Teal', 'wbw-vehicle-inspection-checklist' ) );
	}

	public static function init() {
		add_filter( 'wbwip_file_ok', array( __CLASS__, 'file_ok' ), 10, 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	/* ------------------------------------------------------------ the checklist */

	/** The parts of the checklist: key => name, points that are there at first. */
	private static function parts() {
		static $p = null;
		if ( null === $p ) {
			$p = array(
				'body'     => array( __( 'Exterior body', 'wbw-vehicle-inspection-checklist' ), array( __( 'Panels straight, gaps even', 'wbw-vehicle-inspection-checklist' ), __( 'Paint, scratches and dents', 'wbw-vehicle-inspection-checklist' ), __( 'Rust', 'wbw-vehicle-inspection-checklist' ), __( 'Windscreen and windows', 'wbw-vehicle-inspection-checklist' ), __( 'Doors, bonnet and boot open and close', 'wbw-vehicle-inspection-checklist' ), __( 'Mirrors', 'wbw-vehicle-inspection-checklist' ) ) ),
				'tires'    => array( __( 'Tires and wheels', 'wbw-vehicle-inspection-checklist' ), array( __( 'Tread depth', 'wbw-vehicle-inspection-checklist' ), __( 'Sidewalls without cracks or bulges', 'wbw-vehicle-inspection-checklist' ), __( 'Even wear', 'wbw-vehicle-inspection-checklist' ), __( 'Tire pressure', 'wbw-vehicle-inspection-checklist' ), __( 'Wheels and wheel nuts', 'wbw-vehicle-inspection-checklist' ), __( 'Spare wheel or repair kit', 'wbw-vehicle-inspection-checklist' ) ) ),
				'engine'   => array( __( 'Engine compartment', 'wbw-vehicle-inspection-checklist' ), array( __( 'Oil level and condition', 'wbw-vehicle-inspection-checklist' ), __( 'Coolant level and condition', 'wbw-vehicle-inspection-checklist' ), __( 'Leaks', 'wbw-vehicle-inspection-checklist' ), __( 'Belts and hoses', 'wbw-vehicle-inspection-checklist' ), __( 'Air filter', 'wbw-vehicle-inspection-checklist' ), __( 'Cold start and idle', 'wbw-vehicle-inspection-checklist' ) ) ),
				'battery'  => array( __( 'Battery', 'wbw-vehicle-inspection-checklist' ), array( __( 'Battery test', 'wbw-vehicle-inspection-checklist' ), __( 'Terminals clean and tight', 'wbw-vehicle-inspection-checklist' ), __( 'Charging voltage', 'wbw-vehicle-inspection-checklist' ) ) ),
				'brakes'   => array( __( 'Brakes', 'wbw-vehicle-inspection-checklist' ), array( __( 'Pads and shoes', 'wbw-vehicle-inspection-checklist' ), __( 'Discs and drums', 'wbw-vehicle-inspection-checklist' ), __( 'Brake fluid', 'wbw-vehicle-inspection-checklist' ), __( 'Lines and hoses', 'wbw-vehicle-inspection-checklist' ), __( 'Parking brake', 'wbw-vehicle-inspection-checklist' ) ) ),
				'suspend'  => array( __( 'Suspension', 'wbw-vehicle-inspection-checklist' ), array( __( 'Shock absorbers and springs', 'wbw-vehicle-inspection-checklist' ), __( 'Bushes and ball joints', 'wbw-vehicle-inspection-checklist' ), __( 'Steering play', 'wbw-vehicle-inspection-checklist' ), __( 'Wheel bearings', 'wbw-vehicle-inspection-checklist' ) ) ),
				'interior' => array( __( 'Interior', 'wbw-vehicle-inspection-checklist' ), array( __( 'Seats and adjustment', 'wbw-vehicle-inspection-checklist' ), __( 'Heating and air conditioning', 'wbw-vehicle-inspection-checklist' ), __( 'Dashboard and warning lights', 'wbw-vehicle-inspection-checklist' ), __( 'Windows and locks', 'wbw-vehicle-inspection-checklist' ), __( 'Smell, damp and water marks', 'wbw-vehicle-inspection-checklist' ) ) ),
				'lights'   => array( __( 'Lights and electrical systems', 'wbw-vehicle-inspection-checklist' ), array( __( 'Headlights', 'wbw-vehicle-inspection-checklist' ), __( 'Rear and brake lights', 'wbw-vehicle-inspection-checklist' ), __( 'Indicators and hazard lights', 'wbw-vehicle-inspection-checklist' ), __( 'Wipers and washers', 'wbw-vehicle-inspection-checklist' ), __( 'Horn', 'wbw-vehicle-inspection-checklist' ), __( 'Radio, camera and sensors', 'wbw-vehicle-inspection-checklist' ) ) ),
				'safety'   => array( __( 'Safety equipment', 'wbw-vehicle-inspection-checklist' ), array( __( 'Seat belts', 'wbw-vehicle-inspection-checklist' ), __( 'Airbag warning light goes out', 'wbw-vehicle-inspection-checklist' ), __( 'Child seat anchors', 'wbw-vehicle-inspection-checklist' ), __( 'Jack, triangle and first aid kit', 'wbw-vehicle-inspection-checklist' ) ) ),
				'road'     => array( __( 'Road-test observations', 'wbw-vehicle-inspection-checklist' ), array( __( 'Engine power and noise', 'wbw-vehicle-inspection-checklist' ), __( 'Gear changes and clutch', 'wbw-vehicle-inspection-checklist' ), __( 'Drives straight', 'wbw-vehicle-inspection-checklist' ), __( 'Brakes straight, without shaking', 'wbw-vehicle-inspection-checklist' ), __( 'Noises from the suspension', 'wbw-vehicle-inspection-checklist' ) ) ),
			);
		}
		return $p;
	}

	/** The checklist from the settings: name of the part => array( key => point ). */
	private static function points() {
		$out  = array();
		$list = array();
		foreach ( self::parts() as $key => $p ) {
			$list[] = array( $p[0], (string) WBWIP_Kit::opt( 'c_' . $key ) );
		}
		$own = trim( (string) WBWIP_Kit::opt( 'own_name' ) );
		if ( '' !== $own ) {
			$list[] = array( $own, (string) WBWIP_Kit::opt( 'own_points' ) );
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
			'pass' => __( 'Pass', 'wbw-vehicle-inspection-checklist' ),
			'fail' => __( 'Fail', 'wbw-vehicle-inspection-checklist' ),
			'na'   => __( 'Not applicable', 'wbw-vehicle-inspection-checklist' ),
		);
	}

	private static function warning() {
		return __( 'This checklist does not replace an inspection by a qualified professional. It shows only what the inspector saw on that day, and is no guarantee that the vehicle is safe or free of faults.', 'wbw-vehicle-inspection-checklist' );
	}

	/* ------------------------------------------------------------ entries */

	/** Fields of the form, in groups. */
	private static function asked() {
		static $f = null;
		if ( null === $f ) {
			$f = array(
				'car'       => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-vehicle-inspection-checklist' ), 'required' => true, 'max' => 100, 'group' => 'vehicle', 'heading' => __( 'Vehicle', 'wbw-vehicle-inspection-checklist' ) ),
				'year'      => array( 'type' => 'year', 'label' => __( 'Year made', 'wbw-vehicle-inspection-checklist' ), 'group' => 'vehicle' ),
				'plate'     => array( 'type' => 'text', 'label' => __( 'Registration number', 'wbw-vehicle-inspection-checklist' ), 'max' => 20, 'group' => 'vehicle', 'column' => __( 'Registration', 'wbw-vehicle-inspection-checklist' ) ),
				'vin'       => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-vehicle-inspection-checklist' ), 'max' => 17, 'upper' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-vehicle-inspection-checklist' ), 'group' => 'vehicle' ),
				'mileage'   => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-vehicle-inspection-checklist' ), 'unit' => WBWIP_Kit::raw( 'distance', 'km' ), 'max' => 9999999, 'group' => 'vehicle' ),
				'inspector' => array( 'type' => 'text', 'label' => __( 'Inspector', 'wbw-vehicle-inspection-checklist' ), 'required' => true, 'max' => 100, 'group' => 'work', 'column' => true, 'heading' => __( 'Inspection', 'wbw-vehicle-inspection-checklist' ) ),
				'company'   => array( 'type' => 'text', 'label' => __( 'Garage or company', 'wbw-vehicle-inspection-checklist' ), 'max' => 100, 'group' => 'work' ),
				'date'      => array( 'type' => 'date', 'label' => __( 'Inspection date', 'wbw-vehicle-inspection-checklist' ), 'required' => true, 'max' => WBWIP_Kit::today(), 'group' => 'work', 'column' => true ),
				'customer'  => array( 'type' => 'text', 'label' => __( 'Customer', 'wbw-vehicle-inspection-checklist' ), 'max' => 100, 'group' => 'work' ),
				'email'     => array( 'type' => 'email', 'label' => __( 'E-mail of the customer', 'wbw-vehicle-inspection-checklist' ), 'group' => 'work' ),
			);
		}
		return $f;
	}

	private static function closing() {
		return array(
			'verdict' => array( 'type' => 'choice', 'label' => __( 'Overall result', 'wbw-vehicle-inspection-checklist' ), 'group' => 'work', 'column' => true, 'filter' => true, 'heading' => __( 'Summary', 'wbw-vehicle-inspection-checklist' ), 'empty' => __( 'No overall result', 'wbw-vehicle-inspection-checklist' ), 'options' => array( 'good' => __( 'No faults found', 'wbw-vehicle-inspection-checklist' ), 'small' => __( 'Small faults', 'wbw-vehicle-inspection-checklist' ), 'repair' => __( 'Needs repairs', 'wbw-vehicle-inspection-checklist' ), 'stop' => __( 'Do not drive before it is repaired', 'wbw-vehicle-inspection-checklist' ) ) ),
			'summary' => array( 'type' => 'area', 'label' => __( 'Remarks', 'wbw-vehicle-inspection-checklist' ), 'max' => 5000, 'group' => 'work' ),
			'photos'  => array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-vehicle-inspection-checklist' ), 'many' => 8, 'mb' => 8, 'types' => array( 'jpg', 'jpeg', 'png', 'webp' ), 'group' => 'work', 'help' => __( 'Up to 8 photos, 8 MB each: JPG, PNG or WEBP.', 'wbw-vehicle-inspection-checklist' ) ),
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
					'one'    => __( 'Inspection report', 'wbw-vehicle-inspection-checklist' ),
					'many'   => __( 'Inspection reports', 'wbw-vehicle-inspection-checklist' ),
					'title'  => array( 'car', 'year', 'plate' ),
					'add'    => false,
					'csv'    => 'export',
					'intro'  => __( 'You can correct these details. The checklist itself stays as the inspector sent it.', 'wbw-vehicle-inspection-checklist' ),
					'groups' => array( 'vehicle' => __( 'Vehicle', 'wbw-vehicle-inspection-checklist' ), 'work' => __( 'Inspection', 'wbw-vehicle-inspection-checklist' ) ),
					'fields' => $fields + array( 'failed' => array( 'type' => 'whole', 'label' => __( 'Failed points', 'wbw-vehicle-inspection-checklist' ), 'column' => __( 'Failed', 'wbw-vehicle-inspection-checklist' ), 'group' => 'none' ) ),
				),
			);
		}
		return $types;
	}

	/** The checklist of a report on its edit screen. */
	public static function boxes( $post ) {
		add_meta_box(
			'wbwip-checked',
			__( 'Checklist', 'wbw-vehicle-inspection-checklist' ),
			static function ( $post ) {
				$url = self::link( $post->ID );
				echo '<p><a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">' . esc_html__( 'Open report to print or save as PDF', 'wbw-vehicle-inspection-checklist' ) . '</a></p><p>' . esc_html__( 'Everybody who has this address can read the report:', 'wbw-vehicle-inspection-checklist' ) . '<br><code>' . esc_html( $url ) . '</code></p>';
				echo self::lists( self::results( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lists().
			},
			$post->post_type,
			'normal',
			'default'
		);
	}

	public static function row_actions( $actions, $post ) {
		return $actions + array( 'wbwip_open' => '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Open report', 'wbw-vehicle-inspection-checklist' ) . '</a>' );
	}

	private static function results( $id ) {
		$r = get_post_meta( $id, '_wbwip_results', true );
		return is_array( $r ) ? $r : array();
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$list = array();
		foreach ( self::parts() as $key => $p ) {
			$list[ 'c_' . $key ] = array( 'type' => 'lines', 'label' => $p[0], 'default' => implode( "\n", $p[1] ), 'rows' => 6 );
		}
		$mail = WBWIP_Kit::mail_fields( '' );
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-vehicle-inspection-checklist' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-inspection-checklist' ), 'default' => __( 'Vehicle inspection', 'wbw-vehicle-inspection-checklist' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-inspection-checklist' ) ),
					'company'  => array( 'type' => 'text', 'label' => __( 'Your garage or company', 'wbw-vehicle-inspection-checklist' ), 'max' => 100, 'help' => __( 'Filled in already in the form.', 'wbw-vehicle-inspection-checklist' ) ),
					'who'      => array( 'type' => 'choice', 'label' => __( 'Who can save reports', 'wbw-vehicle-inspection-checklist' ), 'default' => 'login', 'options' => array( 'staff' => __( 'Editors and administrators', 'wbw-vehicle-inspection-checklist' ), 'login' => __( 'Everybody who is logged in', 'wbw-vehicle-inspection-checklist' ), 'all' => __( 'All visitors', 'wbw-vehicle-inspection-checklist' ) ) ),
					'guests'   => array( 'type' => 'check', 'label' => __( 'Other visitors', 'wbw-vehicle-inspection-checklist' ), 'text' => __( 'Can fill in the checklist and print it. Nothing is stored.', 'wbw-vehicle-inspection-checklist' ), 'default' => 1 ),
					'distance' => WBWIP_Kit::distance_field(),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own note on reports', 'wbw-vehicle-inspection-checklist' ), 'default' => '', 'help' => __( 'The warning that this does not replace a professional inspection is always shown.', 'wbw-vehicle-inspection-checklist' ) ),
				),
			),
			'list'    => array(
				'label'  => __( 'Checklist', 'wbw-vehicle-inspection-checklist' ),
				'intro'  => __( 'One point on each line. Leave a part empty to leave it out. Reports that are saved already do not change.', 'wbw-vehicle-inspection-checklist' ),
				'fields' => $list + array(
					'own_name'   => array( 'type' => 'text', 'label' => __( 'Name of your own part', 'wbw-vehicle-inspection-checklist' ), 'max' => 80 ),
					'own_points' => array( 'type' => 'lines', 'label' => __( 'Points of your own part', 'wbw-vehicle-inspection-checklist' ), 'rows' => 5 ),
				),
			),
			'mail'    => array(
				'label'  => __( 'E-mail and privacy', 'wbw-vehicle-inspection-checklist' ),
				'fields' => array(
					'tell' => array( 'type' => 'check', 'label' => __( 'New report', 'wbw-vehicle-inspection-checklist' ), 'text' => __( 'Send an e-mail when a report is saved', 'wbw-vehicle-inspection-checklist' ), 'default' => 0 ),
				) + array_intersect_key( $mail, array( 'notify' => 1, 'consent' => 1, 'hourly' => 1, 'keep_months' => 1 ) ),
			),
		);
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_inspection' => array(
				'title'    => __( 'WBW Vehicle Inspection Checklist', 'wbw-vehicle-inspection-checklist' ),
				'about'    => __( 'A checklist that makes an inspection report.', 'wbw-vehicle-inspection-checklist' ),
				'icon'     => 'yes-alt',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_inspection title="Used car check"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-vehicle-inspection-checklist' ), __( 'Type none to hide it.', 'wbw-vehicle-inspection-checklist' ) ),
				),
			),
		);
	}

	private static function may_save() {
		$who = WBWIP_Kit::opt( 'who' );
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
				'button' => self::may_save() ? __( 'Save report', 'wbw-vehicle-inspection-checklist' ) : __( 'Make report', 'wbw-vehicle-inspection-checklist' ),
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
		return array( 'points' => __( 'Mark at least one point of the checklist.', 'wbw-vehicle-inspection-checklist' ) );
	}

	/** The checklist inside the form. */
	private static function checklist() {
		$back = WBWIP_Forms::back( 'inspection' );
		$in   = $back ? $back['values'] : array();
		$err  = $back && isset( $back['wrong']['points'] ) ? $back['wrong']['points'] : '';
		$out  = '<div class="wbwip-list" data-field="points"><div class="wbwip-progress" hidden><p role="status"></p><div class="wbwip-track"><i></i></div></div>';
		foreach ( self::points() as $part => $points ) {
			$out .= '<fieldset class="wbwip-set"><legend>' . esc_html( $part ) . '</legend>';
			foreach ( $points as $key => $point ) {
				$id   = wp_unique_id( 'wbwip-p-' );
				$now  = isset( $in['s'][ $key ] ) ? $in['s'][ $key ] : '';
				$out .= '<div class="wbwip-point" role="group" aria-labelledby="' . $id . '"><span class="wbwip-what" id="' . $id . '">' . esc_html( $point ) . '</span><span class="wbwip-marks">';
				foreach ( self::states() as $s => $label ) {
					$out .= '<label class="is-' . $s . '"><input type="radio" name="wbwip[s][' . esc_attr( $key ) . ']" value="' . $s . '"' . checked( $now, $s, false ) . '><span>' . esc_html( 'na' === $s ? __( 'N/A', 'wbw-vehicle-inspection-checklist' ) : $label ) . '</span></label>';
				}
				$out .= '</span><input type="text" class="wbwip-remark" name="wbwip[n][' . esc_attr( $key ) . ']" maxlength="300" autocomplete="off" value="' . esc_attr( isset( $in['n'][ $key ] ) ? $in['n'][ $key ] : '' ) . '" placeholder="' . esc_attr__( 'Note', 'wbw-vehicle-inspection-checklist' ) . '" aria-label="' . esc_attr( __( 'Note', 'wbw-vehicle-inspection-checklist' ) . ': ' . $point ) . '"></div>';
			}
			$out .= '</fieldset>';
		}
		return $out . '<p class="wbwip-err"' . ( $err ? '' : ' hidden' ) . '>' . esc_html( $err ) . '</p></div>';
	}

	public static function show( $atts ) {
		$atts = (array) $atts;
		$key  = WBWIP_Kit::get( 'wbwip_report' );
		if ( '' !== $key ) {
			$id = self::find( $key );
			return WBWIP_Kit::open( 'wbwip-insp' ) . ( $id ? self::report( WBWIP_Records::all( $id ), self::results( $id ), WBWIP_Forms::file_links( $id, 'photos', $key ) ) : '<p class="wbwip-say is-bad">' . esc_html__( 'This report does not exist any more.', 'wbw-vehicle-inspection-checklist' ) . '</p>' ) . WBWIP_Kit::close();
		}
		$out = WBWIP_Kit::open( 'wbwip-insp' ) . WBWIP_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWIP_Kit::opt( 'title' ) );
		$may = self::may_save();
		if ( ! $may && ! WBWIP_Kit::opt( 'guests' ) ) {
			return $out . '<p class="wbwip-say">' . esc_html__( 'Please log in to use the checklist.', 'wbw-vehicle-inspection-checklist' ) . ( is_user_logged_in() ? '' : ' <a href="' . esc_url( wp_login_url( WBWIP_Kit::address() ) ) . '">' . esc_html__( 'Log in', 'wbw-vehicle-inspection-checklist' ) . '</a>' ) . '</p>' . WBWIP_Kit::close();
		}
		$user = wp_get_current_user();
		$out .= '<p class="wbwip-say is-warn">' . esc_html( self::warning() ) . '</p>';
		$out .= $may ? '' : '<p>' . esc_html__( 'You can print the report or save it as a PDF. This website does not store it.', 'wbw-vehicle-inspection-checklist' ) . '</p>';
		$form = WBWIP_Forms::render( 'inspection', array( 'date' => WBWIP_Kit::today(), 'company' => WBWIP_Kit::opt( 'company' ), 'inspector' => $user->ID ? $user->display_name : '' ) );
		// The checklist stands between the details and the summary.
		$at   = strpos( $form, '<h3 class="wbwip-wide wbwip-part">' . esc_html( self::closing()['verdict']['heading'] ) );
		$form = false === $at ? $form : substr( $form, 0, $at ) . '</div>' . self::checklist() . '<div class="wbwip-grid">' . substr( $form, $at );
		return $out . $form . WBWIP_Kit::close();
	}

	/* ------------------------------------------------------------ a report */

	public static function inspect( $v, $raw ) {
		$results = self::ticked( $raw );
		$photos  = isset( $v['photos'] ) ? $v['photos'] : array();
		if ( ! self::may_save() ) {
			if ( ! WBWIP_Kit::opt( 'guests' ) ) {
				return new WP_Error( 'wbwip', __( 'Please log in to use the checklist.', 'wbw-vehicle-inspection-checklist' ) );
			}
			$html = self::report( $v, $results, self::inline( $photos ) );
			WBWIP_Forms::remove_files( $photos );
			return array( 'message' => __( 'Your report is ready. Print it or save it as a PDF now: this website does not store it.', 'wbw-vehicle-inspection-checklist' ), 'html' => $html );
		}
		$v['failed'] = (string) count( array_filter( $results, static function ( $r ) { return 'fail' === $r[2]; } ) ); // phpcs:ignore
		$id          = WBWIP_Records::add( self::REPORT, $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwip', __( 'The report could not be saved. Try again.', 'wbw-vehicle-inspection-checklist' ) );
		}
		$key = wp_generate_password( 24, false );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked before this is called.
		$page = isset( $_POST['wbwip_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwip_page'] ) ), '' ) : '';
		update_post_meta( $id, '_wbwip_results', wp_slash( $results ) );
		update_post_meta( $id, '_wbwip_secret', $key );
		update_post_meta( $id, '_wbwip_page', $page );
		if ( WBWIP_Kit::opt( 'tell' ) ) {
			/* translators: %s: vehicle */
			WBWIP_Forms::announce( $id, sprintf( __( 'Inspection report: %s', 'wbw-vehicle-inspection-checklist' ), WBWIP_Kit::name( $id ) ), WBWIP_Records::rows( $id, array( 'car', 'year', 'plate', 'inspector', 'date', 'verdict', 'failed' ) ) );
		}
		$more = '';
		if ( ! empty( $v['email'] ) && current_user_can( 'edit_posts' ) ) {
			/* translators: %s: vehicle */
			$sent = WBWIP_Kit::mail( $v['email'], sprintf( __( 'Inspection report: %s', 'wbw-vehicle-inspection-checklist' ), WBWIP_Kit::name( $id ) ), __( 'Your inspection report is ready:', 'wbw-vehicle-inspection-checklist' ) . "\n" . self::link( $id ) . "\n\n" . self::warning() . "\n\n{site}\n{url}\n", array(), WBWIP_Kit::team()[0] );
			/* translators: %s: e-mail address */
			$more = ' ' . ( $sent ? sprintf( __( 'Its address was sent to %s.', 'wbw-vehicle-inspection-checklist' ), $v['email'] ) : __( 'The e-mail to the customer could not be sent.', 'wbw-vehicle-inspection-checklist' ) );
		}
		return array(
			'message' => __( 'The report is saved.', 'wbw-vehicle-inspection-checklist' ) . $more,
			'html'    => '<p class="wbwip-noprint">' . esc_html__( 'Address of the report. Everybody who has it can read the report:', 'wbw-vehicle-inspection-checklist' ) . '<br><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html( self::link( $id ) ) . '</a></p>' . self::report( WBWIP_Records::all( $id ), $results, WBWIP_Forms::file_links( $id, 'photos', $key ) ),
		);
	}

	/** The secret address of a report. */
	private static function link( $id ) {
		$page = (string) get_post_meta( $id, '_wbwip_page', true );
		return add_query_arg( 'wbwip_report', (string) get_post_meta( $id, '_wbwip_secret', true ), $page ? $page : home_url( '/' ) );
	}

	private static function find( $key ) {
		if ( ! preg_match( '/^[A-Za-z0-9]{24}$/D', $key ) ) {
			return 0;
		}
		$ids = get_posts( array( 'post_type' => self::REPORT, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwip_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwip_secret', true ), $key ) ? $ids[0] : 0;
	}

	/** Photos of a report open with its secret address. */
	public static function file_ok( $ok, $id ) {
		$key = WBWIP_Kit::get( 'k' );
		return $ok || ( '' !== $key && $id && self::find( $key ) === (int) $id );
	}

	/** One saved report is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWIP_Kit::get( 'wbwip_report' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** Photos for a report that is not stored: small copies inside the page. */
	private static function inline( $photos ) {
		$out = '';
		foreach ( $photos as $p ) {
			$dir  = wp_upload_dir( null, false );
			$file = trailingslashit( $dir['basedir'] ) . get_option( 'wbwip_folder' ) . '/' . $p['file'];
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
		return $out ? '<ul class="wbwip-files">' . $out . '</ul>' : '';
	}

	/** Every point with its result. */
	private static function lists( $results ) {
		$tone = array( 'pass' => 'good', 'fail' => 'bad', 'na' => 'plain' );
		$out  = '';
		$part = null;
		$rows = array();
		$end  = static function () use ( &$out, &$part, &$rows ) {
			if ( $rows ) {
				$out .= '<section class="wbwip-specs"><h3>' . esc_html( $part ) . '</h3>' . WBWIP_Kit::table( array( __( 'Point', 'wbw-vehicle-inspection-checklist' ), __( 'Result', 'wbw-vehicle-inspection-checklist' ), __( 'Note', 'wbw-vehicle-inspection-checklist' ) ), $rows ) . '</section>';
			}
			$rows = array();
		};
		foreach ( $results as $r ) {
			if ( $part !== $r[0] ) {
				$end();
				$part = $r[0];
			}
			$rows[] = array( $r[1], array( 'html' => $r[2] ? WBWIP_Kit::badge( self::states()[ $r[2] ], $tone[ $r[2] ] ) : esc_html__( 'Not checked', 'wbw-vehicle-inspection-checklist' ) ), $r[3] );
		}
		$end();
		return $out;
	}

	/** The report: details, summary, faults, checklist and photos. */
	private static function report( $v, $results, $photos ) {
		$rows = array();
		foreach ( self::asked() as $key => $f ) {
			$text = isset( $v[ $key ] ) && 'email' !== $key ? WBWIP_Kit::show( $f, $v[ $key ] ) : '';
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
		$out  = '<div class="wbwip-report"><h2>' . esc_html__( 'Vehicle inspection report', 'wbw-vehicle-inspection-checklist' ) . '</h2>' . WBWIP_Kit::facts( $rows, 'is-box' );
		$out .= '<div class="wbwip-big"><p>' . esc_html__( 'Overall result', 'wbw-vehicle-inspection-checklist' ) . '</p><strong>' . esc_html( empty( $v['verdict'] ) ? sprintf( /* translators: %s: number */ _n( '%s point failed', '%s points failed', $total['fail'], 'wbw-vehicle-inspection-checklist' ), number_format_i18n( $total['fail'] ) ) : WBWIP_Kit::show( self::closing()['verdict'], $v['verdict'] ) ) . '</strong><p>' . esc_html( sprintf( /* translators: numbers of points */ __( '%1$s passed · %2$s failed · %3$s not applicable · %4$s not checked', 'wbw-vehicle-inspection-checklist' ), number_format_i18n( $total['pass'] ), number_format_i18n( $total['fail'] ), number_format_i18n( $total['na'] ), number_format_i18n( $total[''] ) ) ) . '</p></div>';
		$out .= empty( $v['summary'] ) ? '' : '<h3>' . esc_html__( 'Remarks', 'wbw-vehicle-inspection-checklist' ) . '</h3><p>' . nl2br( esc_html( $v['summary'] ) ) . '</p>';
		$out .= $bad ? '<h3>' . esc_html__( 'Failed points', 'wbw-vehicle-inspection-checklist' ) . '</h3><ul class="wbwip-faults">' . $bad . '</ul>' : '';
		$out .= '<h3>' . esc_html__( 'Summary by part', 'wbw-vehicle-inspection-checklist' ) . '</h3><div class="wbwip-sums">' . WBWIP_Kit::table( array( __( 'Part', 'wbw-vehicle-inspection-checklist' ), __( 'Pass', 'wbw-vehicle-inspection-checklist' ), __( 'Fail', 'wbw-vehicle-inspection-checklist' ), __( 'N/A', 'wbw-vehicle-inspection-checklist' ), __( 'Not checked', 'wbw-vehicle-inspection-checklist' ) ), $table ) . '</div>';
		$out .= self::lists( $results );
		$out .= $photos ? '<h3>' . esc_html__( 'Photos', 'wbw-vehicle-inspection-checklist' ) . '</h3>' . $photos : '';
		$out .= '<p class="wbwip-sign">' . esc_html__( 'Signature of the inspector:', 'wbw-vehicle-inspection-checklist' ) . '</p>';
		$note = (string) WBWIP_Kit::opt( 'note' );
		$out .= '<p class="wbwip-say is-warn">' . esc_html( self::warning() ) . '</p>' . ( '' !== $note ? '<p class="wbwip-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' );
		return $out . '<div class="wbwip-acts">' . WBWIP_Kit::print_button( __( 'Print or save as PDF', 'wbw-vehicle-inspection-checklist' ) ) . '</div><p class="wbwip-help wbwip-noprint">' . esc_html__( 'For a PDF, choose “Save as PDF” as the printer.', 'wbw-vehicle-inspection-checklist' ) . '</p></div>';
	}

	public static function js_text() {
		return array(
			/* translators: {done}, {all} and {bad} are replaced by numbers */
			'progress' => __( '{done} of {all} points checked, {bad} failed', 'wbw-vehicle-inspection-checklist' ),
			'all'      => __( 'Mark the rest as passed', 'wbw-vehicle-inspection-checklist' ),
		);
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who can save', 'wbw-vehicle-inspection-checklist' ), __( 'On the General tab. Other visitors can fill in and print the checklist, or have to log in.', 'wbw-vehicle-inspection-checklist' ) ),
			array( __( 'Change the checklist', 'wbw-vehicle-inspection-checklist' ), __( 'On the Checklist tab, one point on each line. You can also add a part of your own.', 'wbw-vehicle-inspection-checklist' ) ),
			array( __( 'Add it to a page', 'wbw-vehicle-inspection-checklist' ), __( 'Add the “WBW Vehicle Inspection Checklist” block or the shortcode to a page.', 'wbw-vehicle-inspection-checklist' ) ),
			array( __( 'Inspect a vehicle', 'wbw-vehicle-inspection-checklist' ), __( 'Mark each point, write notes, add photos and save. It works on a phone next to the car.', 'wbw-vehicle-inspection-checklist' ) ),
			array( __( 'Print, save as PDF or share', 'wbw-vehicle-inspection-checklist' ), __( 'Print the report, choose “Save as PDF” as the printer, or send its secret address to the customer.', 'wbw-vehicle-inspection-checklist' ) ),
		);
	}
}
