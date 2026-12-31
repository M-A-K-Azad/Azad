<?php
/**
 * Service records of the vehicles of customers.
 *
 * @package WBWSH
 */

defined( 'ABSPATH' ) || exit;

class WBWSH_Plugin {

	const CAR    = 'wbwsh_vehicle';
	const RECORD = 'wbwsh_record';

	public static function init() {
		add_action( 'admin_post_wbwsh_report', array( __CLASS__, 'report' ) );
	}

	public static function menu() {
		return __( 'Service History', 'wbw-vehicle-service-history' );
	}

	public static function icon() {
		return 'dashicons-clipboard';
	}

	public static function about() {
		return __( 'Service records with costs and invoices, private for every customer.', 'wbw-vehicle-service-history' );
	}

	public static function colours() {
		return array( '#1e3a8a', __( 'Workshop Blue', 'wbw-vehicle-service-history' ) );
	}

	/* ------------------------------------------------------------ entries */

	private static function kinds() {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWSH_Kit::opt( 'kinds' ) ) ), 'strlen' );
		$list = $list ? $list : array( __( 'Service', 'wbw-vehicle-service-history' ) );
		return array_combine( $list, $list );
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::RECORD => array(
				'one'    => __( 'Service record', 'wbw-vehicle-service-history' ),
				'many'   => __( 'Service records', 'wbw-vehicle-service-history' ),
				'title'  => array( 'kind', 'date' ),
				'glue'   => ', ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle'    => WBWSH_Portal::car_field(),
					'date'       => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-vehicle-service-history' ), 'required' => true, 'column' => true, 'max' => WBWSH_Kit::today() ),
					'mileage'    => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-vehicle-service-history' ), 'unit' => WBWSH_Kit::opt( 'distance' ), 'max' => 9999999, 'column' => true ),
					'kind'       => array( 'type' => 'choice', 'label' => __( 'Category', 'wbw-vehicle-service-history' ), 'options' => self::kinds(), 'required' => true, 'filter' => true ),
					'workshop'   => array( 'type' => 'text', 'label' => __( 'Workshop', 'wbw-vehicle-service-history' ), 'max' => 150, 'column' => true, 'help' => __( 'Name, and the address or phone number if you like.', 'wbw-vehicle-service-history' ) ),
					'parts'      => array( 'type' => 'area', 'label' => __( 'Parts replaced', 'wbw-vehicle-service-history' ), 'max' => 2000, 'rows' => 3 ),
					'labour'     => array( 'type' => 'money', 'label' => __( 'Labor cost', 'wbw-vehicle-service-history' ), 'column' => true ),
					'parts_cost' => array( 'type' => 'money', 'label' => __( 'Parts cost', 'wbw-vehicle-service-history' ), 'column' => true ),
					'notes'      => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-vehicle-service-history' ), 'max' => 3000, 'rows' => 3 ),
					'files'      => array( 'type' => 'file', 'label' => __( 'Invoices and documents', 'wbw-vehicle-service-history' ), 'many' => 5, 'mb' => 8, 'help' => __( 'Up to 5 files, 8 MB each: JPG, PNG, WEBP or PDF.', 'wbw-vehicle-service-history' ) ),
				),
			),
			self::CAR    => WBWSH_Portal::car_type( array( 'vin' => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-vehicle-service-history' ), 'upper' => true, 'private' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-vehicle-service-history' ), 'help' => __( 'Optional. Only you and the team of this website see it.', 'wbw-vehicle-service-history' ) ) ) ),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Dashboard', 'wbw-vehicle-service-history' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-service-history' ), 'default' => __( 'Service history', 'wbw-vehicle-service-history' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-service-history' ) ),
					'kinds' => array( 'type' => 'lines', 'label' => __( 'Service categories', 'wbw-vehicle-service-history' ), 'rows' => 11, 'default' => implode( "\n", array( __( 'Regular service', 'wbw-vehicle-service-history' ), __( 'Oil change', 'wbw-vehicle-service-history' ), __( 'Brakes', 'wbw-vehicle-service-history' ), __( 'Tires', 'wbw-vehicle-service-history' ), __( 'Battery and electrics', 'wbw-vehicle-service-history' ), __( 'Engine', 'wbw-vehicle-service-history' ), __( 'Transmission', 'wbw-vehicle-service-history' ), __( 'Suspension and steering', 'wbw-vehicle-service-history' ), __( 'Body and paint', 'wbw-vehicle-service-history' ), __( 'Inspection', 'wbw-vehicle-service-history' ), __( 'Other repair', 'wbw-vehicle-service-history' ) ) ), 'help' => __( 'One in each line. Records keep a category that you remove here.', 'wbw-vehicle-service-history' ) ),
				) + WBWSH_Portal::setting_fields() + WBWSH_Kit::currency_fields( '2' ),
			),
		);
	}

	/* ------------------------------------------------------------ the dashboard of the customer */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_service_history' => array(
				'title'    => __( 'WBW Vehicle Service History', 'wbw-vehicle-service-history' ),
				'about'    => __( 'The private dashboard with vehicles and service records.', 'wbw-vehicle-service-history' ),
				'icon'     => 'clipboard',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_service_history title="My service book"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-vehicle-service-history' ), __( 'Type none to hide it.', 'wbw-vehicle-service-history' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWSH_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array( 'parts' => array( self::RECORD => array( 'add' => __( 'Add a service', 'wbw-vehicle-service-history' ), 'title' => __( 'Service record', 'wbw-vehicle-service-history' ) ) ) );
	}

	public static function forms() {
		return WBWSH_Portal::forms();
	}

	public static function start( $type ) {
		return self::RECORD === $type ? array( 'date' => WBWSH_Kit::today() ) : array();
	}

	public static function before_save( $type, $v ) {
		if ( self::RECORD === $type && $v['date'] > WBWSH_Kit::today() ) {
			return new WP_Error( 'wbwsh', __( 'Some details need your attention.', 'wbw-vehicle-service-history' ), array( 'date' => __( 'This day is in the future.', 'wbw-vehicle-service-history' ) ) );
		}
		return $v;
	}

	private static function cost( $r ) {
		return (float) $r['labour'] + (float) $r['parts_cost'];
	}

	/** The records of a vehicle, newest first: id => values. */
	private static function records( $car ) {
		$out = array();
		foreach ( WBWSH_Portal::parts( $car, self::RECORD ) as $id ) {
			$out[ $id ] = WBWSH_Records::all( $id );
		}
		uksort(
			$out,
			static function ( $a, $b ) use ( $out ) {
				return array( $out[ $b ]['date'], (int) $out[ $b ]['mileage'], $b ) <=> array( $out[ $a ]['date'], (int) $out[ $a ]['mileage'], $a );
			}
		);
		return $out;
	}

	/** What the visitor searched for. */
	private static function wanted() {
		return array( 'q' => mb_substr( WBWSH_Kit::get( 'wbwsh_q' ), 0, 100 ), 'kind' => WBWSH_Kit::get( 'wbwsh_kind' ), 'year' => preg_match( '/^\d{4}$/D', WBWSH_Kit::get( 'wbwsh_year' ) ) ? WBWSH_Kit::get( 'wbwsh_year' ) : '' );
	}

	private static function filter( $all, $w ) {
		return array_filter(
			$all,
			static function ( $r ) use ( $w ) {
				$text = mb_strtolower( implode( ' ', array( $r['kind'], $r['workshop'], $r['parts'], $r['notes'], WBWSH_Kit::day( $r['date'] ) ) ) );
				foreach ( preg_split( '/\s+/u', mb_strtolower( $w['q'] ), -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
					if ( false === mb_strpos( $text, $word ) ) {
						return false;
					}
				}
				return ( '' === $w['kind'] || $r['kind'] === $w['kind'] ) && ( '' === $w['year'] || substr( $r['date'], 0, 4 ) === $w['year'] );
			}
		);
	}

	public static function card( $car ) {
		$all = self::records( $car );
		$r   = reset( $all );
		/* translators: %s: number of records */
		return array( __( 'Records', 'wbw-vehicle-service-history' ) => number_format_i18n( count( $all ) ), __( 'Last service', 'wbw-vehicle-service-history' ) => $r ? WBWSH_Kit::day( $r['date'] ) : '' );
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( self::records( $car ), 0, 5, true ) as $r ) {
			$out[ WBWSH_Kit::day( $r['date'] ) . ': ' . $r['kind'] ] = self::cost( $r ) ? WBWSH_Kit::money( self::cost( $r ) ) : ( '' !== $r['mileage'] ? number_format_i18n( (int) $r['mileage'] ) . ' ' . WBWSH_Kit::opt( 'distance' ) : '' );
		}
		return $out;
	}

	private static function select( $key, $label, $options, $now ) {
		$dom = wp_unique_id( 'wbwsh-s' );
		$out = '<div class="wbwsh-f"><label for="' . $dom . '">' . esc_html( $label ) . '</label><select id="' . $dom . '" name="wbwsh_' . $key . '"><option value="">' . esc_html__( 'All', 'wbw-vehicle-service-history' ) . '</option>';
		foreach ( $options as $v ) {
			$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $v, $now, false ) . '>' . esc_html( $v ) . '</option>';
		}
		return $out . '</select></div>';
	}

	public static function car_page( $car, $edit ) {
		$all = self::records( $car );
		$out = WBWSH_Portal::head( __( 'Service history', 'wbw-vehicle-service-history' ), self::RECORD, $car, $edit );
		if ( ! $all ) {
			return $out . '<p class="wbwsh-none">' . esc_html__( 'No service records yet.', 'wbw-vehicle-service-history' ) . '</p>';
		}
		$w     = self::wanted();
		$some  = self::filter( $all, $w );
		$years = array();
		$kinds = array();
		foreach ( $all as $r ) {
			$years[ substr( $r['date'], 0, 4 ) ] = substr( $r['date'], 0, 4 );
			$kinds[ $r['kind'] ]                 = $r['kind'];
		}
		ksort( $kinds );
		$page = WBWSH_Portal::url( array( 'car' => $car ) );
		$dom  = wp_unique_id( 'wbwsh-s' );
		$out .= '<form class="wbwsh-search" method="get" action="' . esc_url( strtok( $page, '?' ) ) . '#wbwsh-list" data-wbwsh-search>' . WBWSH_Kit::query_fields( $page ) . '<div class="wbwsh-f"><label for="' . $dom . '">' . esc_html__( 'Search', 'wbw-vehicle-service-history' ) . '</label><input type="text" id="' . $dom . '" name="wbwsh_q" value="' . esc_attr( $w['q'] ) . '"></div>' . self::select( 'kind', __( 'Category', 'wbw-vehicle-service-history' ), $kinds, $w['kind'] ) . self::select( 'year', __( 'Year', 'wbw-vehicle-service-history' ), $years, $w['year'] ) . '<div class="wbwsh-go"><button type="submit" class="wbwsh-btn">' . esc_html__( 'Search', 'wbw-vehicle-service-history' ) . '</button></div></form>';
		$file = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'wbwsh_report', 'car' => $car, 'wbwsh_q' => rawurlencode( $w['q'] ), 'wbwsh_kind' => rawurlencode( $w['kind'] ), 'wbwsh_year' => $w['year'] ) ), admin_url( 'admin-post.php' ) ), 'wbwsh_report' );
		/* translators: %s: number of records */
		$out .= '<div class="wbwsh-bar" id="wbwsh-list"><p class="wbwsh-count">' . esc_html( sprintf( _n( '%s record', '%s records', count( $some ), 'wbw-vehicle-service-history' ), number_format_i18n( count( $some ) ) ) ) . ( count( $some ) < count( $all ) ? ' <a class="wbwsh-noprint" href="' . esc_url( $page ) . '">' . esc_html__( 'Show all', 'wbw-vehicle-service-history' ) . '</a>' : '' ) . '</p><p class="wbwsh-tools wbwsh-noprint">' . WBWSH_Kit::print_button( __( 'Print', 'wbw-vehicle-service-history' ) ) . WBWSH_Portal::link( $file, __( 'Export (CSV)', 'wbw-vehicle-service-history' ), true, true ) . '</p></div>';
		return $out . ( $some ? self::totals( $some ) : '' ) . self::items( $some, $edit );
	}

	/** Costs together, and for each category. */
	private static function totals( $some ) {
		$labour = 0;
		$parts  = 0;
		$by     = array();
		foreach ( $some as $r ) {
			$labour           += (float) $r['labour'];
			$parts            += (float) $r['parts_cost'];
			$by[ $r['kind'] ]  = ( isset( $by[ $r['kind'] ] ) ? $by[ $r['kind'] ] : 0 ) + self::cost( $r );
		}
		if ( $labour + $parts <= 0 ) {
			return '';
		}
		arsort( $by );
		$rows = '';
		foreach ( array_filter( $by ) as $kind => $sum ) {
			$rows .= '<li><span>' . esc_html( $kind ) . '</span><span>' . esc_html( WBWSH_Kit::money( $sum ) ) . '</span></li>';
		}
		return '<div class="wbwsh-cols wbwsh-sums"><div class="wbwsh-big"><p>' . esc_html__( 'Total cost', 'wbw-vehicle-service-history' ) . '</p><strong>' . esc_html( WBWSH_Kit::money( $labour + $parts ) ) . '</strong><p>' . esc_html( __( 'Labor', 'wbw-vehicle-service-history' ) . ' ' . WBWSH_Kit::money( $labour ) . ' · ' . __( 'Parts', 'wbw-vehicle-service-history' ) . ' ' . WBWSH_Kit::money( $parts ) ) . '</p></div><ul class="wbwsh-lines">' . $rows . '</ul></div>';
	}

	private static function items( $some, $edit ) {
		$out  = '';
		$year = '';
		foreach ( $some as $id => $r ) {
			if ( substr( $r['date'], 0, 4 ) !== $year ) {
				$year = substr( $r['date'], 0, 4 );
				$out .= '<h3>' . esc_html( $year ) . '</h3>';
			}
			$cost  = self::cost( $r );
			$files = WBWSH_Forms::file_links( $id, 'files' );
			$out  .= '<article class="wbwsh-item"><h4><span>' . esc_html( WBWSH_Kit::day( $r['date'] ) . ': ' . $r['kind'] ) . '</span>' . ( $cost ? '<span>' . esc_html( WBWSH_Kit::money( $cost ) ) . '</span>' : '' ) . '</h4>' . WBWSH_Kit::facts( WBWSH_Records::rows( $id, array( 'mileage', 'workshop', 'labour', 'parts_cost', 'parts', 'notes' ) ) ) . $files . ( $edit ? WBWSH_Portal::tools( $id ) : '' ) . '</article>';
		}
		return '<div class="wbwsh-items">' . ( $out ? $out : '<p class="wbwsh-none">' . esc_html__( 'Nothing found. Search for something else.', 'wbw-vehicle-service-history' ) . '</p>' ) . '</div>';
	}

	/** The list as a file, only for people who may see the vehicle. */
	public static function report() {
		check_admin_referer( 'wbwsh_report' );
		$car = isset( $_GET['car'] ) ? absint( $_GET['car'] ) : 0;
		if ( WBWSH_Portal::CAR !== get_post_type( $car ) || ! ( WBWSH_Portal::may_use() && WBWSH_Portal::can( $car ) ) ) {
			wp_die( esc_html__( 'This entry does not exist, or it is not yours.', 'wbw-vehicle-service-history' ), 403 );
		}
		$fields = self::types()[ self::RECORD ]['fields'];
		$keys   = array( 'date', 'mileage', 'kind', 'workshop', 'parts', 'labour', 'parts_cost', 'notes' );
		$head   = array( __( 'Vehicle', 'wbw-vehicle-service-history' ) );
		foreach ( $keys as $key ) {
			$head[] = $fields[ $key ]['label'];
		}
		$rows = array( array_merge( $head, array( __( 'Total', 'wbw-vehicle-service-history' ) ) ) );
		foreach ( self::filter( self::records( $car ), self::wanted() ) as $r ) {
			$row = array( WBWSH_Kit::name( $car ) );
			foreach ( $keys as $key ) {
				$row[] = $r[ $key ];
			}
			$row[]  = self::cost( $r ) ? (string) round( self::cost( $r ), 2 ) : '';
			$rows[] = $row;
		}
		WBWSH_Records::send_csv( 'service-history-' . sanitize_title( WBWSH_Kit::name( $car ) ), $rows );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the dashboard to a page', 'wbw-vehicle-service-history' ), __( 'Add the “WBW Vehicle Service History” block or the shortcode. Customers must be logged in.', 'wbw-vehicle-service-history' ) ),
			array( __( 'Let people register', 'wbw-vehicle-service-history' ), __( 'Settings → General → Membership, or your own membership plugin. You can also allow only some user roles.', 'wbw-vehicle-service-history' ) ),
			array( __( 'Check the categories and the currency', 'wbw-vehicle-service-history' ), __( 'On the Dashboard tab.', 'wbw-vehicle-service-history' ) ),
			array( __( 'Enter records for your customers', 'wbw-vehicle-service-history' ), __( 'Service History → Vehicles: add the vehicle and type the user name of the owner. Then add records. The customer sees them in the dashboard.', 'wbw-vehicle-service-history' ) ),
			array( __( 'Give access', 'wbw-vehicle-service-history' ), __( 'In a vehicle, “Other people with access” lets a second user look or change things, for example your workshop.', 'wbw-vehicle-service-history' ) ),
		);
	}
}
