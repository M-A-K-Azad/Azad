<?php
/**
 * Service records of the vehicles of customers.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const CAR    = 'wbwqq_vehicle';
	const RECORD = 'wbwqq_record';

	public static function init() {
		add_action( 'admin_post_wbwqq_report', array( __CLASS__, 'report' ) );
	}

	public static function menu() {
		return __( 'Service History', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-clipboard';
	}

	public static function about() {
		return __( 'Service records with costs and invoices, private for every customer.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#1e3a8a', __( 'Workshop Blue', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	private static function kinds() {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWQQ_Kit::opt( 'kinds' ) ) ), 'strlen' );
		$list = $list ? $list : array( __( 'Service', 'wbw-qq-slug' ) );
		return array_combine( $list, $list );
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::RECORD => array(
				'one'    => __( 'Service record', 'wbw-qq-slug' ),
				'many'   => __( 'Service records', 'wbw-qq-slug' ),
				'title'  => array( 'kind', 'date' ),
				'glue'   => ', ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle'    => WBWQQ_Portal::car_field(),
					'date'       => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'max' => WBWQQ_Kit::today() ),
					'mileage'    => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => WBWQQ_Kit::opt( 'distance' ), 'max' => 9999999, 'column' => true ),
					'kind'       => array( 'type' => 'choice', 'label' => __( 'Category', 'wbw-qq-slug' ), 'options' => self::kinds(), 'required' => true, 'filter' => true ),
					'workshop'   => array( 'type' => 'text', 'label' => __( 'Workshop', 'wbw-qq-slug' ), 'max' => 150, 'column' => true, 'help' => __( 'Name, and the address or phone number if you like.', 'wbw-qq-slug' ) ),
					'parts'      => array( 'type' => 'area', 'label' => __( 'Parts replaced', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 ),
					'labour'     => array( 'type' => 'money', 'label' => __( 'Labor cost', 'wbw-qq-slug' ), 'column' => true ),
					'parts_cost' => array( 'type' => 'money', 'label' => __( 'Parts cost', 'wbw-qq-slug' ), 'column' => true ),
					'notes'      => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-qq-slug' ), 'max' => 3000, 'rows' => 3 ),
					'files'      => array( 'type' => 'file', 'label' => __( 'Invoices and documents', 'wbw-qq-slug' ), 'many' => 5, 'mb' => 8, 'help' => __( 'Up to 5 files, 8 MB each: JPG, PNG, WEBP or PDF.', 'wbw-qq-slug' ) ),
				),
			),
			self::CAR    => WBWQQ_Portal::car_type( array( 'vin' => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'upper' => true, 'private' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-qq-slug' ), 'help' => __( 'Optional. Only you and the team of this website see it.', 'wbw-qq-slug' ) ) ) ),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Dashboard', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Service history', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'kinds' => array( 'type' => 'lines', 'label' => __( 'Service categories', 'wbw-qq-slug' ), 'rows' => 11, 'default' => implode( "\n", array( __( 'Regular service', 'wbw-qq-slug' ), __( 'Oil change', 'wbw-qq-slug' ), __( 'Brakes', 'wbw-qq-slug' ), __( 'Tires', 'wbw-qq-slug' ), __( 'Battery and electrics', 'wbw-qq-slug' ), __( 'Engine', 'wbw-qq-slug' ), __( 'Transmission', 'wbw-qq-slug' ), __( 'Suspension and steering', 'wbw-qq-slug' ), __( 'Body and paint', 'wbw-qq-slug' ), __( 'Inspection', 'wbw-qq-slug' ), __( 'Other repair', 'wbw-qq-slug' ) ) ), 'help' => __( 'One in each line. Records keep a category that you remove here.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Portal::setting_fields() + WBWQQ_Kit::currency_fields( '2' ),
			),
		);
	}

	/* ------------------------------------------------------------ the dashboard of the customer */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_service_history' => array(
				'title'    => __( 'WBW Vehicle Service History', 'wbw-qq-slug' ),
				'about'    => __( 'The private dashboard with vehicles and service records.', 'wbw-qq-slug' ),
				'icon'     => 'clipboard',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_service_history title="My service book"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWQQ_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array( 'parts' => array( self::RECORD => array( 'add' => __( 'Add a service', 'wbw-qq-slug' ), 'title' => __( 'Service record', 'wbw-qq-slug' ) ) ) );
	}

	public static function forms() {
		return WBWQQ_Portal::forms();
	}

	public static function start( $type ) {
		return self::RECORD === $type ? array( 'date' => WBWQQ_Kit::today() ) : array();
	}

	public static function before_save( $type, $v ) {
		if ( self::RECORD === $type && $v['date'] > WBWQQ_Kit::today() ) {
			return new WP_Error( 'wbwqq', __( 'Some details need your attention.', 'wbw-qq-slug' ), array( 'date' => __( 'This day is in the future.', 'wbw-qq-slug' ) ) );
		}
		return $v;
	}

	private static function cost( $r ) {
		return (float) $r['labour'] + (float) $r['parts_cost'];
	}

	/** The records of a vehicle, newest first: id => values. */
	private static function records( $car ) {
		$out = array();
		foreach ( WBWQQ_Portal::parts( $car, self::RECORD ) as $id ) {
			$out[ $id ] = WBWQQ_Records::all( $id );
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
		return array( 'q' => mb_substr( WBWQQ_Kit::get( 'wbwqq_q' ), 0, 100 ), 'kind' => WBWQQ_Kit::get( 'wbwqq_kind' ), 'year' => preg_match( '/^\d{4}$/D', WBWQQ_Kit::get( 'wbwqq_year' ) ) ? WBWQQ_Kit::get( 'wbwqq_year' ) : '' );
	}

	private static function filter( $all, $w ) {
		return array_filter(
			$all,
			static function ( $r ) use ( $w ) {
				$text = mb_strtolower( implode( ' ', array( $r['kind'], $r['workshop'], $r['parts'], $r['notes'], WBWQQ_Kit::day( $r['date'] ) ) ) );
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
		return array( __( 'Records', 'wbw-qq-slug' ) => number_format_i18n( count( $all ) ), __( 'Last service', 'wbw-qq-slug' ) => $r ? WBWQQ_Kit::day( $r['date'] ) : '' );
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( self::records( $car ), 0, 5, true ) as $r ) {
			$out[ WBWQQ_Kit::day( $r['date'] ) . ': ' . $r['kind'] ] = self::cost( $r ) ? WBWQQ_Kit::money( self::cost( $r ) ) : ( '' !== $r['mileage'] ? number_format_i18n( (int) $r['mileage'] ) . ' ' . WBWQQ_Kit::opt( 'distance' ) : '' );
		}
		return $out;
	}

	private static function select( $key, $label, $options, $now ) {
		$dom = wp_unique_id( 'wbwqq-s' );
		$out = '<div class="wbwqq-f"><label for="' . $dom . '">' . esc_html( $label ) . '</label><select id="' . $dom . '" name="wbwqq_' . $key . '"><option value="">' . esc_html__( 'All', 'wbw-qq-slug' ) . '</option>';
		foreach ( $options as $v ) {
			$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $v, $now, false ) . '>' . esc_html( $v ) . '</option>';
		}
		return $out . '</select></div>';
	}

	public static function car_page( $car, $edit ) {
		$all = self::records( $car );
		$out = WBWQQ_Portal::head( __( 'Service history', 'wbw-qq-slug' ), self::RECORD, $car, $edit );
		if ( ! $all ) {
			return $out . '<p class="wbwqq-none">' . esc_html__( 'No service records yet.', 'wbw-qq-slug' ) . '</p>';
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
		$page = WBWQQ_Portal::url( array( 'car' => $car ) );
		$dom  = wp_unique_id( 'wbwqq-s' );
		$out .= '<form class="wbwqq-search" method="get" action="' . esc_url( strtok( $page, '?' ) ) . '#wbwqq-list" data-wbwqq-search>' . WBWQQ_Kit::query_fields( $page ) . '<div class="wbwqq-f"><label for="' . $dom . '">' . esc_html__( 'Search', 'wbw-qq-slug' ) . '</label><input type="text" id="' . $dom . '" name="wbwqq_q" value="' . esc_attr( $w['q'] ) . '"></div>' . self::select( 'kind', __( 'Category', 'wbw-qq-slug' ), $kinds, $w['kind'] ) . self::select( 'year', __( 'Year', 'wbw-qq-slug' ), $years, $w['year'] ) . '<div class="wbwqq-go"><button type="submit" class="wbwqq-btn">' . esc_html__( 'Search', 'wbw-qq-slug' ) . '</button></div></form>';
		$file = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'wbwqq_report', 'car' => $car, 'wbwqq_q' => rawurlencode( $w['q'] ), 'wbwqq_kind' => rawurlencode( $w['kind'] ), 'wbwqq_year' => $w['year'] ) ), admin_url( 'admin-post.php' ) ), 'wbwqq_report' );
		/* translators: %s: number of records */
		$out .= '<div class="wbwqq-bar" id="wbwqq-list"><p class="wbwqq-count">' . esc_html( sprintf( _n( '%s record', '%s records', count( $some ), 'wbw-qq-slug' ), number_format_i18n( count( $some ) ) ) ) . ( count( $some ) < count( $all ) ? ' <a class="wbwqq-noprint" href="' . esc_url( $page ) . '">' . esc_html__( 'Show all', 'wbw-qq-slug' ) . '</a>' : '' ) . '</p><p class="wbwqq-tools wbwqq-noprint">' . WBWQQ_Kit::print_button( __( 'Print', 'wbw-qq-slug' ) ) . WBWQQ_Portal::link( $file, __( 'Export (CSV)', 'wbw-qq-slug' ), true, true ) . '</p></div>';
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
			$rows .= '<li><span>' . esc_html( $kind ) . '</span><span>' . esc_html( WBWQQ_Kit::money( $sum ) ) . '</span></li>';
		}
		return '<div class="wbwqq-cols wbwqq-sums"><div class="wbwqq-big"><p>' . esc_html__( 'Total cost', 'wbw-qq-slug' ) . '</p><strong>' . esc_html( WBWQQ_Kit::money( $labour + $parts ) ) . '</strong><p>' . esc_html( __( 'Labor', 'wbw-qq-slug' ) . ' ' . WBWQQ_Kit::money( $labour ) . ' · ' . __( 'Parts', 'wbw-qq-slug' ) . ' ' . WBWQQ_Kit::money( $parts ) ) . '</p></div><ul class="wbwqq-lines">' . $rows . '</ul></div>';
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
			$files = WBWQQ_Forms::file_links( $id, 'files' );
			$out  .= '<article class="wbwqq-item"><h4><span>' . esc_html( WBWQQ_Kit::day( $r['date'] ) . ': ' . $r['kind'] ) . '</span>' . ( $cost ? '<span>' . esc_html( WBWQQ_Kit::money( $cost ) ) . '</span>' : '' ) . '</h4>' . WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'mileage', 'workshop', 'labour', 'parts_cost', 'parts', 'notes' ) ) ) . $files . ( $edit ? WBWQQ_Portal::tools( $id ) : '' ) . '</article>';
		}
		return '<div class="wbwqq-items">' . ( $out ? $out : '<p class="wbwqq-none">' . esc_html__( 'Nothing found. Search for something else.', 'wbw-qq-slug' ) . '</p>' ) . '</div>';
	}

	/** The list as a file, only for people who may see the vehicle. */
	public static function report() {
		check_admin_referer( 'wbwqq_report' );
		$car = isset( $_GET['car'] ) ? absint( $_GET['car'] ) : 0;
		if ( WBWQQ_Portal::CAR !== get_post_type( $car ) || ! ( WBWQQ_Portal::may_use() && WBWQQ_Portal::can( $car ) ) ) {
			wp_die( esc_html__( 'This entry does not exist, or it is not yours.', 'wbw-qq-slug' ), 403 );
		}
		$fields = self::types()[ self::RECORD ]['fields'];
		$keys   = array( 'date', 'mileage', 'kind', 'workshop', 'parts', 'labour', 'parts_cost', 'notes' );
		$head   = array( __( 'Vehicle', 'wbw-qq-slug' ) );
		foreach ( $keys as $key ) {
			$head[] = $fields[ $key ]['label'];
		}
		$rows = array( array_merge( $head, array( __( 'Total', 'wbw-qq-slug' ) ) ) );
		foreach ( self::filter( self::records( $car ), self::wanted() ) as $r ) {
			$row = array( WBWQQ_Kit::name( $car ) );
			foreach ( $keys as $key ) {
				$row[] = $r[ $key ];
			}
			$row[]  = self::cost( $r ) ? (string) round( self::cost( $r ), 2 ) : '';
			$rows[] = $row;
		}
		WBWQQ_Records::send_csv( 'service-history-' . sanitize_title( WBWQQ_Kit::name( $car ) ), $rows );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the dashboard to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Service History” block or the shortcode. Customers must be logged in.', 'wbw-qq-slug' ) ),
			array( __( 'Let people register', 'wbw-qq-slug' ), __( 'Settings → General → Membership, or your own membership plugin. You can also allow only some user roles.', 'wbw-qq-slug' ) ),
			array( __( 'Check the categories and the currency', 'wbw-qq-slug' ), __( 'On the Dashboard tab.', 'wbw-qq-slug' ) ),
			array( __( 'Enter records for your customers', 'wbw-qq-slug' ), __( 'Service History → Vehicles: add the vehicle and type the user name of the owner. Then add records. The customer sees them in the dashboard.', 'wbw-qq-slug' ) ),
			array( __( 'Give access', 'wbw-qq-slug' ), __( 'In a vehicle, “Other people with access” lets a second user look or change things, for example your workshop.', 'wbw-qq-slug' ) ),
		);
	}
}
