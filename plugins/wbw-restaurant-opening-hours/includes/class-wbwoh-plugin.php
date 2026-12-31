<?php
/**
 * Restaurant opening hours: the week, special days, the live label and the data for search engines.
 *
 * @package WBWOH
 */

defined( 'ABSPATH' ) || exit;

class WBWOH_Plugin {

	const DAY   = 'wbwoh_day';
	const AHEAD = 15;

	private static $schema = false;

	public static function menu() {
		return __( 'Opening Hours', 'wbw-restaurant-opening-hours' );
	}

	public static function icon() {
		return 'dashicons-clock';
	}

	public static function about() {
		return __( 'Your weekly hours, holidays and a label that says whether you are open now.', 'wbw-restaurant-opening-hours' );
	}

	/** Main colour and the name of its preset. */
	public static function colours() {
		return array( '#166534', __( 'Fresh Green', 'wbw-restaurant-opening-hours' ) );
	}

	public static function presets() {
		return array(
			__( 'Red Wine', 'wbw-restaurant-opening-hours' )    => array( '#9f1239', '#ffffff', '#111827' ),
			__( 'Espresso', 'wbw-restaurant-opening-hours' )    => array( '#7c4a1e', '#fdf8f3', '#2b1a10' ),
			__( 'Ocean', 'wbw-restaurant-opening-hours' )       => array( '#0e7490', '#ffffff', '#10202a' ),
			__( 'Candlelight', 'wbw-restaurant-opening-hours' ) => array( '#f5b942', '#1c1917', '#f5f0e8' ),
		);
	}

	/* ------------------------------------------------------------ times */

	/** "11:30am-2pm, 17.30 – 22" as "11:30-14:00, 17:30-22:00"; empty for closed; or what is wrong. */
	public static function read( $text ) {
		$text = mb_strtolower( trim( (string) $text ) );
		if ( in_array( $text, array( '', '-', 'closed', mb_strtolower( __( 'Closed', 'wbw-restaurant-opening-hours' ) ) ), true ) ) {
			return '';
		}
		if ( preg_match( '/^24\s*(h|hours|\/\s*7)?$/D', $text ) || mb_strtolower( __( 'Open 24 hours', 'wbw-restaurant-opening-hours' ) ) === $text ) {
			return '00:00-00:00';
		}
		$bad  = new WP_Error( 'wbwoh', __( 'Write times like 11:30-22:00, with a comma between two times. Leave it empty for closed.', 'wbw-restaurant-opening-hours' ) );
		$list = array();
		$time = '(\d{1,2})(?:[:.h](\d{2}))?\s*(a\.?m\.?|p\.?m\.?)?';
		foreach ( preg_split( '/\s*[,;&]\s*/', $text, -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
			if ( ! preg_match( '/^' . $time . '\s*(?:-|–|—|to)\s*' . $time . '$/uD', $part, $m ) ) {
				return $bad;
			}
			$a    = array( (int) $m[1], isset( $m[2] ) ? (int) $m[2] : 0, isset( $m[3] ) && '' !== $m[3] ? $m[3][0] : '' );
			$b    = array( (int) $m[4], isset( $m[5] ) ? (int) $m[5] : 0, isset( $m[6] ) && '' !== $m[6] ? $m[6][0] : '' );
			if ( '' === $a[2] && '' !== $b[2] && $a[0] <= 12 ) {
				// "11-2pm" starts in the morning, "5-10pm" in the evening.
				$a[2] = $a[0] % 12 < $b[0] % 12 || ( $a[0] % 12 === $b[0] % 12 && $a[1] < $b[1] ) ? $b[2] : ( 'p' === $b[2] ? 'a' : 'p' );
			}
			$start = self::minutes( $a );
			$end   = self::minutes( $b );
			if ( null === $start || null === $end || 1440 === $start ) {
				return $bad;
			}
			$end    = $end <= $start ? $end + 1440 : $end;
			$list[] = array( $start, $end );
		}
		sort( $list );
		foreach ( $list as $i => $r ) {
			if ( $i && $r[0] < $list[ $i - 1 ][1] || $r[1] > $list[0][0] + 1440 ) {
				return new WP_Error( 'wbwoh', __( 'Two of these times overlap.', 'wbw-restaurant-opening-hours' ) );
			}
		}
		$out = array();
		foreach ( $list as $r ) {
			$out[] = self::clock( $r[0] ) . '-' . self::clock( $r[1] );
		}
		return implode( ', ', $out );
	}

	private static function minutes( $t ) {
		list( $h, $m, $half ) = $t;
		if ( $m > 59 || ( $half && ( $h < 1 || $h > 12 ) ) || $h > 24 || ( 24 === $h && $m ) ) {
			return null;
		}
		return ( $half ? $h % 12 + ( 'p' === $half ? 12 : 0 ) : $h ) * 60 + $m;
	}

	private static function clock( $minutes ) {
		return sprintf( '%02d:%02d', floor( $minutes / 60 ) % 24, $minutes % 60 );
	}

	/** Saved text as pairs of times: array( '11:30', '14:30' ). */
	private static function pairs( $text ) {
		$out = array();
		foreach ( array_filter( explode( ', ', (string) $text ) ) as $part ) {
			$out[] = explode( '-', $part );
		}
		return $out;
	}

	/** The hours of one day as people read them. */
	public static function say( $text ) {
		if ( '' === (string) $text ) {
			return __( 'Closed', 'wbw-restaurant-opening-hours' );
		}
		if ( '00:00-00:00' === $text ) {
			return __( 'Open 24 hours', 'wbw-restaurant-opening-hours' );
		}
		$out = array();
		foreach ( self::pairs( $text ) as $p ) {
			$out[] = WBWOH_Kit::hour( $p[0] ) . '–' . WBWOH_Kit::hour( $p[1] );
		}
		return implode( ', ', $out );
	}

	/** Weekday names, 1 is Monday and 7 is Sunday, from the first day of the week in WordPress. */
	private static function week() {
		global $wp_locale;
		$first = (int) get_option( 'start_of_week', 1 );
		$out   = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$d                    = ( $first + $i ) % 7;
			$out[ $d ? $d : 7 ] = $wp_locale->get_weekday( $d );
		}
		return $out;
	}

	/** Published special days: list of array( name, from, to, hours, note ), first one first. */
	private static function special() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			foreach ( get_posts( array( 'post_type' => self::DAY, 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
				$v     = WBWOH_Records::all( $p->ID );
				$to    = $v['until'] && $v['until'] >= $v['date'] ? $v['until'] : $v['date'];
				$out[] = array( 'name' => (string) $v['name'], 'from' => (string) $v['date'], 'to' => (string) $to, 'hours' => (string) $v['hours'], 'note' => (string) $v['note'] );
			}
			usort(
				$out,
				static function ( $a, $b ) {
					return strcmp( $a['from'], $b['from'] );
				}
			);
		}
		return $out;
	}

	/** The special day of a date, or null. A single day wins over a longer period. */
	private static function found( $date ) {
		$found = null;
		foreach ( self::special() as $s ) {
			if ( $s['from'] <= $date && $s['to'] >= $date && ( ! $found || $s['from'] === $s['to'] ) ) {
				$found = $s;
			}
		}
		return $found;
	}

	/** The hours of a date. */
	private static function on( $date ) {
		$found = self::found( $date );
		return $found ? $found['hours'] : (string) WBWOH_Kit::opt( 'd' . gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) ) );
	}

	/**
	 * What the label needs for the next two weeks.
	 *
	 * @return array days: list of array( moment it begins, weekday, 1 to 7, date, text of a special day ); open: list of array( from, to, text of from, text of to, text of the last order, moment of it ).
	 */
	private static function plan( $moment = 0 ) {
		$zone = wp_timezone();
		$now  = new DateTimeImmutable( '@' . ( $moment ? $moment : time() ) );
		$now  = $now->setTimezone( $zone );
		$days = array();
		$open = array();
		$last = (int) WBWOH_Kit::opt( 'last' );
		$name = self::week();
		for ( $i = -1; $i <= self::AHEAD; $i++ ) {
			$day    = $now->modify( ( $i < 0 ? '' : '+' ) . $i . ' days' );
			$date   = $day->format( 'Y-m-d' );
			$n      = (int) $day->format( 'N' );
			$found  = self::found( $date );
			$days[] = array( ( new DateTimeImmutable( $date . ' 00:00:00', $zone ) )->getTimestamp(), $name[ $n ], $n, WBWOH_Kit::day( $date ), $found ? $found['name'] . ': ' . self::say( $found['hours'] ) : '' );
			if ( self::AHEAD === $i ) {
				break;
			}
			foreach ( self::pairs( self::on( $date ) ) as $p ) {
				$from = new DateTimeImmutable( $date . ' ' . $p[0] . ':00', $zone );
				$end  = $p[1] > $p[0] ? $date : ( new DateTimeImmutable( $date . ' 12:00:00', $zone ) )->modify( '+1 day' )->format( 'Y-m-d' );
				$to   = new DateTimeImmutable( $end . ' ' . $p[1] . ':00', $zone );
				$k    = count( $open ) - 1;
				if ( $k >= 0 && $open[ $k ][1] >= $from->getTimestamp() ) {
					$open[ $k ][1] = max( $open[ $k ][1], $to->getTimestamp() );
				} else {
					$open[] = array( $from->getTimestamp(), $to->getTimestamp() );
				}
			}
		}
		foreach ( $open as $k => $o ) {
			$kitchen    = $last && $o[1] - $last * 60 > $o[0] ? $o[1] - $last * 60 : 0;
			$open[ $k ] = array( $o[0], $o[1], wp_date( get_option( 'time_format' ), $o[0] ), wp_date( get_option( 'time_format' ), $o[1] ), $kitchen ? wp_date( get_option( 'time_format' ), $kitchen ) : '', $kitchen );
		}
		return array( 'days' => $days, 'open' => $open );
	}

	/** The label for this moment: array( state, text, more text ). The same rules are in app.js. */
	private static function now( $plan, $moment = 0 ) {
		$now  = $moment ? $moment : time();
		$t    = self::js_text();
		$end  = end( $plan['days'] );
		foreach ( $plan['open'] as $o ) {
			if ( $o[0] <= $now && $o[1] > $now ) {
				if ( $o[1] >= $end[0] ) {
					return array( 'open', $t['open'], $t['always'] );
				}
				$soon = $o[1] - $now <= 60 * (int) WBWOH_Kit::opt( 'soon' );
				$more = str_replace( '%s', $o[3], $t['closes'] );
				if ( $o[5] ) {
					$more .= '. ' . ( $o[5] > $now ? str_replace( '%s', $o[4], $t['kitchen'] ) : $t['nokitchen'] );
				}
				return array( $soon ? 'soon' : 'open', $soon ? $t['soon'] : $t['open'], $more );
			}
			if ( $o[0] > $now ) {
				$day = array( 0, 0 );
				foreach ( $plan['days'] as $i => $d ) {
					$day[0] = $d[0] <= $now ? $i : $day[0];
					$day[1] = $d[0] <= $o[0] ? $i : $day[1];
				}
				$gap  = $day[1] - $day[0];
				$more = $gap < 1 ? $t['today'] : ( 1 === $gap ? $t['tomorrow'] : ( $gap < 7 ? $t['day'] : $t['later'] ) );
				return array( 'closed', $t['closed'], str_replace( array( '%1$s', '%2$s' ), array( $o[2], $plan['days'][ $day[1] ][ $gap < 7 ? 1 : 3 ] ), $more ) );
			}
		}
		return array( 'closed', $t['closed'], '' );
	}

	public static function js_text() {
		return array(
			'open'      => __( 'Open now', 'wbw-restaurant-opening-hours' ),
			'soon'      => __( 'Closing soon', 'wbw-restaurant-opening-hours' ),
			'closed'    => __( 'Closed now', 'wbw-restaurant-opening-hours' ),
			'always'    => __( 'day and night', 'wbw-restaurant-opening-hours' ),
			/* translators: %s: time */
			'closes'    => __( 'until %s', 'wbw-restaurant-opening-hours' ),
			/* translators: %s: time */
			'kitchen'   => __( 'Last kitchen orders at %s', 'wbw-restaurant-opening-hours' ),
			'nokitchen' => __( 'The kitchen is closed', 'wbw-restaurant-opening-hours' ),
			/* translators: %1$s: time */
			'today'     => __( 'opens today at %1$s', 'wbw-restaurant-opening-hours' ),
			/* translators: %1$s: time */
			'tomorrow'  => __( 'opens tomorrow at %1$s', 'wbw-restaurant-opening-hours' ),
			/* translators: 1: time, 2: day of the week */
			'day'       => __( 'opens on %2$s at %1$s', 'wbw-restaurant-opening-hours' ),
			/* translators: 1: time, 2: date */
			'later'     => __( 'opens on %2$s, %1$s', 'wbw-restaurant-opening-hours' ),
		);
	}

	/* ------------------------------------------------------------ entries and settings */

	private static function hours_field( $label ) {
		return array( 'type' => 'text', 'label' => $label, 'max' => 120, 'resolve' => array( __CLASS__, 'read' ) );
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$types = array(
				self::DAY => array(
					'one'    => __( 'Special day', 'wbw-restaurant-opening-hours' ),
					'many'   => __( 'Special days', 'wbw-restaurant-opening-hours' ),
					'title'  => array( 'name', 'date' ),
					'glue'   => ' – ',
					'csv'    => 'both',
					'intro'  => __( 'A holiday, a private event or any other date with its own hours. On these dates the hours here replace the usual ones.', 'wbw-restaurant-opening-hours' ),
					'fields' => array(
						'name'  => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-opening-hours' ), 'required' => true, 'max' => 80, 'suggest' => array( 'New Year', 'Easter', 'Eid', 'Christmas', 'Summer holidays', 'Private event' ) ),
						'date'  => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-restaurant-opening-hours' ), 'required' => true, 'column' => true ),
						'until' => array( 'type' => 'date', 'label' => __( 'Last day', 'wbw-restaurant-opening-hours' ), 'column' => true, 'help' => __( 'Only for more than one day.', 'wbw-restaurant-opening-hours' ) ),
						'hours' => self::hours_field( __( 'Hours', 'wbw-restaurant-opening-hours' ) ) + array( 'column' => true, 'help' => __( 'For example 12:00-16:00. Leave empty when you are closed.', 'wbw-restaurant-opening-hours' ) ),
						'note'  => array( 'type' => 'text', 'label' => __( 'Note', 'wbw-restaurant-opening-hours' ), 'max' => 160 ),
					),
				),
			);
		}
		return $types;
	}

	/** Tells when the last day is before the first one. */
	public static function saved( $id, $type, $values, $old ) {
		return $values['until'] && $values['until'] < $values['date'] ? __( 'The last day is before the date, so only the date is used.', 'wbw-restaurant-opening-hours' ) : '';
	}

	public static function settings() {
		$week = array();
		foreach ( self::week() as $d => $name ) {
			$week[ 'd' . $d ] = self::hours_field( $name ) + array( 'default' => 7 === $d ? '' : ( $d > 4 ? '11:30-14:30, 17:30-23:00' : '11:30-14:30, 17:30-22:00' ) );
		}
		$zone = get_option( 'timezone_string' ) ? get_option( 'timezone_string' ) : wp_timezone_string();
		return array(
			'hours'   => array(
				'label'  => __( 'Hours', 'wbw-restaurant-opening-hours' ),
				/* translators: 1: time, 2: time zone */
				'intro'  => __( 'Write times like 11:30-22:00 or 11:30am-10pm. A comma makes a break: 11:30-14:30, 17:30-22:00. Leave a day empty when you are closed, write 24 when you never close, and 18:00-02:00 for a late night.', 'wbw-restaurant-opening-hours' ) . ' ' . sprintf( __( 'On your website it is now %1$s (%2$s). If that is wrong, change the time zone under Settings → General.', 'wbw-restaurant-opening-hours' ), wp_date( get_option( 'time_format' ) ), $zone ),
				'fields' => $week + array(
					'last' => array( 'type' => 'whole', 'label' => __( 'Kitchen closes earlier by', 'wbw-restaurant-opening-hours' ), 'unit' => __( 'minutes', 'wbw-restaurant-opening-hours' ), 'default' => 0, 'max' => 600, 'help' => __( '0 shows nothing about the kitchen.', 'wbw-restaurant-opening-hours' ) ),
				),
			),
			'display' => array(
				'label'  => __( 'Display', 'wbw-restaurant-opening-hours' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-opening-hours' ), 'default' => __( 'Opening hours', 'wbw-restaurant-opening-hours' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-opening-hours' ) ),
					'status'   => array( 'type' => 'check', 'label' => __( 'Label', 'wbw-restaurant-opening-hours' ), 'text' => __( 'Show “Open now” or “Closed now” above the hours', 'wbw-restaurant-opening-hours' ), 'default' => 1 ),
					'soon'     => array( 'type' => 'whole', 'label' => __( '“Closing soon” from', 'wbw-restaurant-opening-hours' ), 'unit' => __( 'minutes before you close', 'wbw-restaurant-opening-hours' ), 'default' => 30, 'max' => 240 ),
					'together' => array( 'type' => 'check', 'label' => __( 'Days', 'wbw-restaurant-opening-hours' ), 'text' => __( 'Put days with the same hours together', 'wbw-restaurant-opening-hours' ), 'default' => 1 ),
					'special'  => array( 'type' => 'whole', 'label' => __( 'Show special days', 'wbw-restaurant-opening-hours' ), 'unit' => __( 'days ahead', 'wbw-restaurant-opening-hours' ), 'default' => 30, 'max' => 366, 'help' => __( '0 hides the list. The label always knows them.', 'wbw-restaurant-opening-hours' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Note under the hours', 'wbw-restaurant-opening-hours' ) ),
				),
			),
			'place'   => array(
				'label'  => __( 'Restaurant', 'wbw-restaurant-opening-hours' ),
				'fields' => array(
					'phone'   => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-restaurant-opening-hours' ), 'help' => __( 'Shows a button to call you. Leave empty for none.', 'wbw-restaurant-opening-hours' ) ),
					'address' => array( 'type' => 'text', 'label' => __( 'Address', 'wbw-restaurant-opening-hours' ), 'max' => 200, 'help' => __( 'Shows the address with a link to the map.', 'wbw-restaurant-opening-hours' ) ),
					'schema'  => array( 'type' => 'check', 'label' => __( 'Search engines', 'wbw-restaurant-opening-hours' ), 'text' => __( 'Add your hours as data for search engines (schema.org). Needs the address', 'wbw-restaurant-opening-hours' ), 'default' => 1 ),
					'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-opening-hours' ), 'help' => __( 'Empty: the name of this website.', 'wbw-restaurant-opening-hours' ) ),
					'kind'    => array( 'type' => 'choice', 'label' => __( 'Kind', 'wbw-restaurant-opening-hours' ), 'default' => 'Restaurant', 'options' => array( 'Restaurant' => __( 'Restaurant', 'wbw-restaurant-opening-hours' ), 'CafeOrCoffeeShop' => __( 'Café', 'wbw-restaurant-opening-hours' ), 'BarOrPub' => __( 'Bar or pub', 'wbw-restaurant-opening-hours' ), 'Bakery' => __( 'Bakery', 'wbw-restaurant-opening-hours' ), 'FastFoodRestaurant' => __( 'Fast food', 'wbw-restaurant-opening-hours' ), 'IceCreamShop' => __( 'Ice cream shop', 'wbw-restaurant-opening-hours' ), 'LocalBusiness' => __( 'Other business', 'wbw-restaurant-opening-hours' ) ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		$show  = array( 'yes' => __( 'Yes', 'wbw-restaurant-opening-hours' ), 'no' => __( 'No', 'wbw-restaurant-opening-hours' ) );
		$words = array( 'hours', 'restaurant', 'open' );
		return array(
			'wbw_opening_hours' => array(
				'title'    => __( 'WBW Opening Hours', 'wbw-restaurant-opening-hours' ),
				'about'    => __( 'Your hours for the week, special days and a label that says whether you are open.', 'wbw-restaurant-opening-hours' ),
				'icon'     => 'clock',
				'words'    => $words,
				'call'     => array( __CLASS__, 'hours' ),
				'examples' => array( '[wbw_opening_hours days="today" title="none"]', '[wbw_opening_hours together="no" special="no" contact="no"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-restaurant-opening-hours' ), __( 'Type none to hide it.', 'wbw-restaurant-opening-hours' ) ),
					'days'     => array( __( 'Days', 'wbw-restaurant-opening-hours' ), '', array( 'week' => __( 'The week', 'wbw-restaurant-opening-hours' ), 'today' => __( 'Only today', 'wbw-restaurant-opening-hours' ) ) ),
					'together' => array( __( 'Same hours together', 'wbw-restaurant-opening-hours' ), '', $show ),
					'status'   => array( __( 'Label “Open now”', 'wbw-restaurant-opening-hours' ), '', $show ),
					'special'  => array( __( 'Special days', 'wbw-restaurant-opening-hours' ), '', $show ),
					'contact'  => array( __( 'Phone and address', 'wbw-restaurant-opening-hours' ), '', $show ),
				),
			),
			'wbw_open_now'      => array(
				'title' => __( 'WBW Open Now', 'wbw-restaurant-opening-hours' ),
				'about' => __( 'Only the label, for a header, a footer or a sidebar.', 'wbw-restaurant-opening-hours' ),
				'icon'  => 'clock',
				'words' => $words,
				'call'  => array( __CLASS__, 'label' ),
				'atts'  => array(),
			),
		);
	}

	private static function data( $plan ) {
		return array( 'plan' => $plan, 'soon' => (int) WBWOH_Kit::opt( 'soon' ) );
	}

	private static function status( $plan ) {
		$s = self::now( $plan );
		return '<p class="wbwoh-status is-' . $s[0] . '" data-status><strong>' . esc_html( $s[1] ) . '</strong> <span>' . esc_html( $s[2] ) . '</span></p>';
	}

	public static function label( $atts = array() ) {
		$plan = self::plan();
		return WBWOH_Kit::open( 'wbwoh-now', self::data( $plan ) ) . self::status( $plan ) . WBWOH_Kit::close();
	}

	public static function hours( $atts ) {
		$a     = array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) ) + array_fill_keys( array( 'title', 'days', 'together', 'status', 'special', 'contact' ), '' );
		$plan  = self::plan();
		$today = 'today' === $a['days'];
		$n     = (int) wp_date( 'N' );
		$title = WBWOH_Kit::title( $a['title'], WBWOH_Kit::opt( 'title' ) );
		$out   = WBWOH_Kit::open( 'wbwoh-hours', self::data( $plan ) ) . $title;
		$out  .= WBWOH_Kit::yes( $a['status'], WBWOH_Kit::opt( 'status' ) ) ? self::status( $plan ) : '';
		$other = (string) $plan['days'][1][4];
		$out  .= '<p class="wbwoh-say wbwoh-other" data-other' . ( '' === $other ? ' hidden' : '' ) . '><strong>' . esc_html__( 'Other hours today.', 'wbw-restaurant-opening-hours' ) . '</strong> <span>' . esc_html( $other ) . '</span></p>';
		$rows  = array();
		$join  = ! $today && WBWOH_Kit::yes( $a['together'], WBWOH_Kit::opt( 'together' ) );
		foreach ( self::week() as $d => $name ) {
			$text = (string) WBWOH_Kit::opt( 'd' . $d );
			$k    = count( $rows ) - 1;
			if ( $join && $k >= 0 && $rows[ $k ]['text'] === $text ) {
				$rows[ $k ]['days'][]  = $d;
				$rows[ $k ]['names'][] = $name;
			} else {
				$rows[] = array( 'text' => $text, 'days' => array( $d ), 'names' => array( $name ) );
			}
		}
		$out .= '<table class="wbwoh-week"><caption class="wbwoh-sr">' . esc_html__( 'Usual opening hours', 'wbw-restaurant-opening-hours' ) . '</caption><tbody>';
		foreach ( $rows as $r ) {
			$on   = in_array( $n, $r['days'], true );
			$name = count( $r['names'] ) > 2 ? $r['names'][0] . '–' . end( $r['names'] ) : implode( ', ', $r['names'] );
			$text = '';
			foreach ( '' === $r['text'] || '00:00-00:00' === $r['text'] ? array( self::say( $r['text'] ) ) : explode( ', ', $r['text'] ) as $part ) {
				$text .= '<span>' . esc_html( strpos( $part, '-' ) && preg_match( '/^\d\d:/', $part ) ? self::say( $part ) : $part ) . '</span> ';
			}
			$out .= '<tr data-days="' . esc_attr( implode( ' ', $r['days'] ) ) . '" class="' . ( $on ? 'is-today' : '' ) . ( '' === $r['text'] ? ' is-off' : '' ) . '"' . ( $today && ( ! $on || '' !== $other ) ? ' hidden' : '' ) . ( $today ? ' data-only' : '' ) . '><th scope="row">' . esc_html( $name ) . '<em' . ( $on ? '' : ' hidden' ) . '> ' . esc_html__( 'Today', 'wbw-restaurant-opening-hours' ) . '</em></th><td>' . trim( $text ) . '</td></tr>';
		}
		$out .= '</tbody></table>';
		if ( WBWOH_Kit::yes( $a['special'], true ) ) {
			$out .= self::special_list( $title ? 3 : 2 );
		}
		$note  = (string) WBWOH_Kit::opt( 'note' );
		$out  .= '' !== $note ? '<p class="wbwoh-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		$phone = (string) WBWOH_Kit::opt( 'phone' );
		$place = (string) WBWOH_Kit::opt( 'address' );
		if ( WBWOH_Kit::yes( $a['contact'], true ) && ( $phone || $place ) ) {
			$out .= '<div class="wbwoh-acts">';
			/* translators: %s: phone number */
			$out .= $phone ? '<a class="wbwoh-btn" href="' . esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( sprintf( __( 'Call %s', 'wbw-restaurant-opening-hours' ), $phone ) ) . '</a>' : '';
			$out .= $place ? '<a href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $place ) ) . '" target="_blank" rel="noopener">' . esc_html( $place ) . '</a>' : '';
			$out .= '</div>';
		}
		return $out . WBWOH_Kit::close() . self::schema();
	}

	private static function special_list( $level ) {
		$ahead = (int) WBWOH_Kit::opt( 'special' );
		$today = WBWOH_Kit::today();
		$limit = wp_date( 'Y-m-d', time() + $ahead * DAY_IN_SECONDS );
		$out   = '';
		foreach ( $ahead ? self::special() : array() as $s ) {
			if ( $s['to'] < $today || $s['from'] > $limit ) {
				continue;
			}
			$date = WBWOH_Kit::day( $s['from'] ) . ( $s['to'] > $s['from'] ? ' – ' . WBWOH_Kit::day( $s['to'] ) : '' );
			$out .= '<li><p><strong>' . esc_html( $s['name'] ) . '</strong> <span>' . esc_html( $date ) . '</span></p><p>' . esc_html( self::say( $s['hours'] ) ) . '</p>' . ( '' !== $s['note'] ? '<p class="wbwoh-small">' . esc_html( $s['note'] ) . '</p>' : '' ) . '</li>';
		}
		return $out ? '<section class="wbwoh-special"><h' . $level . '>' . esc_html__( 'Special days', 'wbw-restaurant-opening-hours' ) . '</h' . $level . '><ul role="list">' . $out . '</ul></section>' : '';
	}

	/** Once on a page, with the address only: search engines need it. */
	private static function schema() {
		$place = (string) WBWOH_Kit::opt( 'address' );
		if ( self::$schema || is_admin() || '' === $place || ! WBWOH_Kit::opt( 'schema' ) ) {
			return '';
		}
		self::$schema = true;
		$names        = array( 1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		$spec         = static function ( $pair ) {
			return array( '@type' => 'OpeningHoursSpecification', 'opens' => $pair[0], 'closes' => '00:00' === $pair[0] && '00:00' === $pair[1] ? '23:59' : $pair[1] );
		};
		$week         = array();
		foreach ( $names as $d => $name ) {
			foreach ( self::pairs( WBWOH_Kit::opt( 'd' . $d ) ) as $p ) {
				$key = implode( '-', $p );
				if ( ! isset( $week[ $key ] ) ) {
					$week[ $key ] = $spec( $p ) + array( 'dayOfWeek' => array() );
				}
				$week[ $key ]['dayOfWeek'][] = $name;
			}
		}
		$extra = array();
		foreach ( self::special() as $s ) {
			if ( $s['to'] >= WBWOH_Kit::today() ) {
				$dates = array( 'validFrom' => $s['from'], 'validThrough' => $s['to'] );
				foreach ( self::pairs( $s['hours'] ) as $p ) {
					$extra[] = $spec( $p ) + $dates;
				}
				if ( '' === $s['hours'] ) {
					$extra[] = array( '@type' => 'OpeningHoursSpecification', 'opens' => '00:00', 'closes' => '00:00' ) + $dates;
				}
			}
		}
		$name = (string) WBWOH_Kit::opt( 'name' );
		$data = array_filter(
			array(
				'@context'                         => 'https://schema.org',
				'@type'                            => WBWOH_Kit::opt( 'kind' ),
				'name'                             => '' !== $name ? $name : html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
				'url'                              => home_url( '/' ),
				'telephone'                        => (string) WBWOH_Kit::opt( 'phone' ),
				'address'                          => $place,
				'openingHoursSpecification'        => array_values( $week ),
				'specialOpeningHoursSpecification' => $extra,
			)
		);
		return '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::hours( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Check the time zone', 'wbw-restaurant-opening-hours' ), __( 'The Hours tab shows the time on your website. If it is wrong, choose your city under Settings → General → Time zone.', 'wbw-restaurant-opening-hours' ) ),
			array( __( 'Type your hours', 'wbw-restaurant-opening-hours' ), __( 'One line for each day. A comma makes a break, and an empty line means closed.', 'wbw-restaurant-opening-hours' ) ),
			array( __( 'Add holidays', 'wbw-restaurant-opening-hours' ), __( 'Opening Hours → Add: Special day. Choose the date and type its hours, or leave them empty when you are closed.', 'wbw-restaurant-opening-hours' ) ),
			array( __( 'Show the hours', 'wbw-restaurant-opening-hours' ), __( 'Add the “WBW Opening Hours” block or the shortcode to a page.', 'wbw-restaurant-opening-hours' ) ),
			array( __( 'Show the label everywhere', 'wbw-restaurant-opening-hours' ), __( 'Add the “WBW Open Now” block or [wbw_open_now] to your header, footer or sidebar.', 'wbw-restaurant-opening-hours' ) ),
			array( __( 'Help people find you', 'wbw-restaurant-opening-hours' ), __( 'On the Restaurant tab, add your phone number and address.', 'wbw-restaurant-opening-hours' ) ),
		);
	}
}
