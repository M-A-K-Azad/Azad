<?php
/**
 * Tires of the vehicles of members: where they are, what happened to them, and when to look at them again.
 *
 * @package WBWTR
 */

defined( 'ABSPATH' ) || exit;

class WBWTR_Plugin {

	const CAR   = 'wbwtr_vehicle';
	const TIRE  = 'wbwtr_tire';
	const EVENT = 'wbwtr_event';

	public static function menu() {
		return __( 'Tire Reminders', 'wbw-tire-replacement-reminder' );
	}

	public static function icon() {
		return 'dashicons-marker';
	}

	public static function about() {
		return __( 'Every tire with its rotations, inspections and replacement.', 'wbw-tire-replacement-reminder' );
	}

	public static function colours() {
		return array( '#4d7c0f', __( 'Track Green', 'wbw-tire-replacement-reminder' ) );
	}

	/** Mileage alone never says that a tire is safe. */
	public static function notice() {
		return __( 'Mileage and age alone do not show whether a tire is safe. Check pressure, tread and damage often, and let a tire professional inspect your tires. Follow the manual of your vehicle and the tire maker. Have a tire with a cut, a bulge or low tread checked at once, whatever this page says.', 'wbw-tire-replacement-reminder' );
	}

	public static function mail_note() {
		return self::notice();
	}

	private static function places() {
		return array(
			'fl'     => __( 'Front left', 'wbw-tire-replacement-reminder' ),
			'fr'     => __( 'Front right', 'wbw-tire-replacement-reminder' ),
			'rl'     => __( 'Rear left', 'wbw-tire-replacement-reminder' ),
			'rr'     => __( 'Rear right', 'wbw-tire-replacement-reminder' ),
			'spare'  => __( 'Spare tire', 'wbw-tire-replacement-reminder' ),
			'stored' => __( 'In storage', 'wbw-tire-replacement-reminder' ),
			'other'  => __( 'Other position', 'wbw-tire-replacement-reminder' ),
		);
	}

	private static function kinds() {
		return array(
			'new'     => __( 'Installed', 'wbw-tire-replacement-reminder' ),
			'check'   => __( 'Inspected', 'wbw-tire-replacement-reminder' ),
			'move'    => __( 'Moved', 'wbw-tire-replacement-reminder' ),
			'replace' => __( 'Replaced', 'wbw-tire-replacement-reminder' ),
		);
	}

	private static function results() {
		return array(
			'good'  => __( 'No problem found', 'wbw-tire-replacement-reminder' ),
			'watch' => __( 'Watch it: look again soon', 'wbw-tire-replacement-reminder' ),
			'soon'  => __( 'Replace it, as advised', 'wbw-tire-replacement-reminder' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$unit  = WBWTR_Kit::opt( 'distance' );
		$km    = static function ( $label, $more = array() ) use ( $unit ) {
			return $more + array( 'type' => 'whole', 'label' => $label, 'unit' => $unit, 'max' => 9999999 );
		};
		$types = array(
			self::TIRE  => array(
				'one'    => __( 'Tire', 'wbw-tire-replacement-reminder' ),
				'many'   => __( 'Tires', 'wbw-tire-replacement-reminder' ),
				'title'  => array( 'place', 'brand', 'size' ),
				'glue'   => ', ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle'    => WBWTR_Portal::car_field(),
					'place'      => array( 'type' => 'choice', 'label' => __( 'Position', 'wbw-tire-replacement-reminder' ), 'options' => self::places(), 'required' => true ),
					'brand'      => array( 'type' => 'text', 'label' => __( 'Tire brand and model', 'wbw-tire-replacement-reminder' ), 'required' => true, 'max' => 100 ),
					'size'       => array( 'type' => 'text', 'label' => __( 'Tire size', 'wbw-tire-replacement-reminder' ), 'max' => 40, 'required' => true, 'help' => __( 'As on the side of the tire, for example 205/55 R16 91V.', 'wbw-tire-replacement-reminder' ) ),
					'date'       => array( 'type' => 'date', 'label' => __( 'Installed on', 'wbw-tire-replacement-reminder' ), 'required' => true, 'column' => true ),
					'km'         => $km( __( 'Mileage when installed', 'wbw-tire-replacement-reminder' ), array( 'required' => true ) ),
					'inspect_m'  => array( 'type' => 'whole', 'label' => __( 'Inspect every (months)', 'wbw-tire-replacement-reminder' ), 'max' => 120, 'help' => __( '0: no reminder by date.', 'wbw-tire-replacement-reminder' ) ),
					'inspect_k'  => $km( __( 'Inspect after a distance of', 'wbw-tire-replacement-reminder' ), array( 'max' => 200000, 'help' => __( '0: no reminder by mileage.', 'wbw-tire-replacement-reminder' ) ) ),
					'plan'       => array( 'type' => 'date', 'label' => __( 'Planned replacement', 'wbw-tire-replacement-reminder' ), 'help' => __( 'Optional. The day that you or your tire professional chose.', 'wbw-tire-replacement-reminder' ), 'column' => true ),
					'plan_km'    => $km( __( 'Planned replacement at', 'wbw-tire-replacement-reminder' ), array( 'help' => __( 'Optional.', 'wbw-tire-replacement-reminder' ) ) ),
					'notes'      => array( 'type' => 'area', 'label' => __( 'Inspection notes', 'wbw-tire-replacement-reminder' ), 'max' => 1000, 'rows' => 3 ),
					'status'     => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-tire-replacement-reminder' ), 'options' => array( 'use' => __( 'In use', 'wbw-tire-replacement-reminder' ), 'gone' => __( 'Replaced', 'wbw-tire-replacement-reminder' ) ), 'default' => 'use', 'empty' => false, 'column' => true, 'filter' => true, 'staff' => true ),
					'checked'    => array( 'type' => 'date', 'label' => __( 'Last inspection', 'wbw-tire-replacement-reminder' ), 'staff' => true, 'column' => true ),
					'checked_km' => $km( __( 'Mileage at the last inspection', 'wbw-tire-replacement-reminder' ), array( 'staff' => true ) ),
					'result'     => array( 'type' => 'choice', 'label' => __( 'Result', 'wbw-tire-replacement-reminder' ), 'options' => self::results(), 'staff' => true ),
					'out'        => array( 'type' => 'date', 'label' => __( 'Replaced on', 'wbw-tire-replacement-reminder' ), 'staff' => true ),
					'out_km'     => $km( __( 'Replaced at', 'wbw-tire-replacement-reminder' ), array( 'staff' => true ) ),
				),
			),
			self::EVENT => array(
				'one'    => __( 'Tire event', 'wbw-tire-replacement-reminder' ),
				'many'   => __( 'Tire history', 'wbw-tire-replacement-reminder' ),
				'title'  => array( 'kind', 'what' ),
				'glue'   => ': ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWTR_Portal::car_field(),
					'kind'    => array( 'type' => 'choice', 'label' => __( 'Event', 'wbw-tire-replacement-reminder' ), 'options' => self::kinds(), 'required' => true, 'filter' => true ),
					'what'    => array( 'type' => 'area', 'label' => __( 'Tires', 'wbw-tire-replacement-reminder' ), 'max' => 1000 ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-tire-replacement-reminder' ), 'required' => true, 'column' => true ),
					'mileage' => $km( __( 'Mileage', 'wbw-tire-replacement-reminder' ), array( 'column' => true ) ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Note', 'wbw-tire-replacement-reminder' ), 'max' => 1000, 'rows' => 3 ),
				),
			),
			self::CAR   => WBWTR_Portal::car_type( array( 'monthly' => WBWTR_Portal::monthly_field() ) ),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Dashboard', 'wbw-tire-replacement-reminder' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-tire-replacement-reminder' ), 'default' => __( 'My tires', 'wbw-tire-replacement-reminder' ), 'help' => __( 'Leave empty to hide it.', 'wbw-tire-replacement-reminder' ) ),
					'inspect_m' => array( 'type' => 'whole', 'label' => __( 'Suggested inspection: months', 'wbw-tire-replacement-reminder' ), 'default' => 6, 'min' => 0, 'max' => 120, 'help' => __( 'Filled in for a new tire. Members can change it.', 'wbw-tire-replacement-reminder' ) ),
					'inspect_k' => array( 'type' => 'whole', 'label' => __( 'Suggested inspection: distance', 'wbw-tire-replacement-reminder' ), 'default' => 10000, 'min' => 0, 'max' => 200000 ),
				) + WBWTR_Portal::setting_fields(),
			),
			'mail'    => array(
				'label'  => __( 'E-mails', 'wbw-tire-replacement-reminder' ),
				'intro'  => __( 'The safety notice about tires is always added to the text.', 'wbw-tire-replacement-reminder' ),
				'fields' => WBWTR_Portal::mail_settings(),
			),
		);
	}

	/* ------------------------------------------------------------ the dashboard of the member */

	public static function shortcodes() {
		return array(
			'wbw_tire_replacement_reminder' => array(
				'title'    => __( 'WBW Tire Replacement Reminder', 'wbw-tire-replacement-reminder' ),
				'about'    => __( 'The private dashboard with vehicles and tires.', 'wbw-tire-replacement-reminder' ),
				'icon'     => 'marker',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_tire_replacement_reminder title="My tires"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-tire-replacement-reminder' ), __( 'Type none to hide it.', 'wbw-tire-replacement-reminder' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWTR_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array( 'parts' => array( self::TIRE => array( 'add' => __( 'Add tires', 'wbw-tire-replacement-reminder' ), 'title' => __( 'Tire', 'wbw-tire-replacement-reminder' ) ) ) );
	}

	public static function start( $type, $car ) {
		return self::TIRE === $type ? array( 'place' => 'all', 'date' => WBWTR_Kit::today(), 'km' => (string) WBWTR_Records::get( $car, 'mileage' ), 'inspect_m' => (string) WBWTR_Kit::opt( 'inspect_m' ), 'inspect_k' => (string) WBWTR_Kit::opt( 'inspect_k' ) ) : array();
	}

	public static function forms() {
		$out  = WBWTR_Portal::forms();
		$when = array(
			'date'    => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-tire-replacement-reminder' ), 'required' => true, 'max' => WBWTR_Kit::today() ),
			'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-tire-replacement-reminder' ), 'unit' => WBWTR_Kit::opt( 'distance' ), 'max' => 9999999, 'required' => true ),
		);
		$note = array( 'note' => array( 'type' => 'area', 'label' => __( 'Note', 'wbw-tire-replacement-reminder' ), 'max' => 1000, 'rows' => 2 ) );
		if ( ! WBWTR_Kit::get( 'wbwtr_edit' ) ) {
			$out['tire']['fields']['place']['options'] = array( 'all' => __( 'All four wheels', 'wbw-tire-replacement-reminder' ) ) + self::places();
		}
		$form = static function ( $text, $fields, $do ) {
			return array( 'login' => true, 'button' => $text, 'fields' => $fields, 'check' => array( __CLASS__, 'past' ), 'call' => static function ( $v, $raw ) use ( $do ) {
				return self::event( $do, $v, $raw );
			} );
		};
		return $out + array(
			'check'   => $form( __( 'Save inspection', 'wbw-tire-replacement-reminder' ), $when + array( 'result' => array( 'type' => 'choice', 'label' => __( 'Result', 'wbw-tire-replacement-reminder' ), 'options' => self::results(), 'required' => true, 'wide' => true ) ) + $note, 'check' ),
			'move'    => $form( __( 'Save new positions', 'wbw-tire-replacement-reminder' ), $when + $note, 'move' ),
			'replace' => $form( __( 'Save replacement', 'wbw-tire-replacement-reminder' ), $when + array(
				'brand' => array( 'type' => 'text', 'label' => __( 'New tire brand and model', 'wbw-tire-replacement-reminder' ), 'max' => 100, 'help' => __( 'Leave empty to add no new tires.', 'wbw-tire-replacement-reminder' ) ),
				'size'  => array( 'type' => 'text', 'label' => __( 'New tire size', 'wbw-tire-replacement-reminder' ), 'max' => 40, 'help' => __( 'Empty: the same size as before.', 'wbw-tire-replacement-reminder' ) ),
			) + $note, 'replace' ),
		);
	}

	public static function past( $v ) {
		return $v['date'] > WBWTR_Kit::today() ? array( 'date' => __( 'This day is in the future.', 'wbw-tire-replacement-reminder' ) ) : array();
	}

	public static function says() {
		return array(
			'check'   => __( 'The inspection is saved. The next one is planned.', 'wbw-tire-replacement-reminder' ),
			'move'    => __( 'The new positions are saved.', 'wbw-tire-replacement-reminder' ),
			'replace' => __( 'The replacement is saved.', 'wbw-tire-replacement-reminder' ),
		);
	}

	private static function wrong( $key, $text ) {
		return new WP_Error( 'wbwtr', __( 'Some details need your attention.', 'wbw-tire-replacement-reminder' ), array( $key => $text ) );
	}

	public static function before_save( $type, $v, $id, $car ) {
		if ( self::TIRE !== $type ) {
			return $v;
		}
		if ( $v['date'] > WBWTR_Kit::today() ) {
			return self::wrong( 'date', __( 'This day is in the future.', 'wbw-tire-replacement-reminder' ) );
		}
		if ( $id && ! isset( self::places()[ $v['place'] ] ) ) {
			return self::wrong( 'place', __( 'Choose one of the options.', 'wbw-tire-replacement-reminder' ) );
		}
		foreach ( 'all' === $v['place'] ? array( 'fl', 'fr', 'rl', 'rr' ) : array( $v['place'] ) as $place ) {
			$there = self::at( $car, $place );
			if ( $there && $there !== $id ) {
				/* translators: %s: position of a tire */
				return self::wrong( 'place', sprintf( __( 'There is already a tire here: %s. Use “Replace tires” for it.', 'wbw-tire-replacement-reminder' ), self::places()[ $place ] ) );
			}
		}
		return $v;
	}

	/** The tire at one wheel, or 0. */
	private static function at( $car, $place ) {
		foreach ( in_array( $place, array( 'fl', 'fr', 'rl', 'rr' ), true ) ? self::tires( $car ) : array() as $id => $t ) {
			if ( $t['place'] === $place ) {
				return $id;
			}
		}
		return 0;
	}

	/** “All four wheels” becomes four tires. */
	public static function after_save( $id, $type, $v, $old ) {
		if ( self::TIRE !== $type || $old ) {
			return '';
		}
		$car    = WBWTR_Portal::car_of( $id );
		$places = array( $v['place'] );
		if ( 'all' === $v['place'] ) {
			$places = array( 'fl', 'fr', 'rl', 'rr' );
			WBWTR_Records::change( $id, array( 'place' => 'fl' ) );
			foreach ( array( 'fr', 'rl', 'rr' ) as $place ) {
				self::add( $car, array( 'place' => $place ) + WBWTR_Records::all( $id ) );
			}
		}
		self::log( $car, 'new', self::names( $places ) . "\n" . $v['brand'] . ', ' . $v['size'], $v['date'], $v['km'] );
		WBWTR_Portal::seen( $car, $v['km'] );
		return '';
	}

	private static function add( $car, $v ) {
		return WBWTR_Records::add( self::TIRE, array( 'vehicle' => (string) $car, 'status' => 'use' ) + $v, array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
	}

	private static function log( $car, $kind, $what, $date, $km, $note = '' ) {
		WBWTR_Records::add( self::EVENT, array( 'vehicle' => (string) $car, 'kind' => $kind, 'what' => $what, 'date' => $date, 'mileage' => (string) $km, 'note' => $note ), array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
	}

	private static function names( $places ) {
		return implode( ', ', array_intersect_key( self::places(), array_flip( $places ) ) );
	}

	/** The tires in use of a vehicle, in the order of the positions: id => values. */
	private static function tires( $car, $status = 'use' ) {
		$out = array();
		foreach ( WBWTR_Portal::parts( $car, self::TIRE ) as $id ) {
			$t = WBWTR_Records::all( $id );
			if ( $t['status'] === $status ) {
				$out[ $id ] = $t;
			}
		}
		$order = array_flip( array_keys( self::places() ) );
		uasort(
			$out,
			static function ( $a, $b ) use ( $order ) {
				return ( isset( $order[ $a['place'] ] ) ? $order[ $a['place'] ] : 9 ) <=> ( isset( $order[ $b['place'] ] ) ? $order[ $b['place'] ] : 9 );
			}
		);
		return $out;
	}

	/** Inspection, rotation or replacement of some tires of one vehicle. */
	public static function event( $do, $v, $raw ) {
		$car = isset( $raw['car'] ) && is_scalar( $raw['car'] ) ? absint( $raw['car'] ) : 0;
		if ( ! WBWTR_Portal::may_use() || self::CAR !== get_post_type( $car ) || ! WBWTR_Portal::can( $car, true ) ) {
			return new WP_Error( 'wbwtr', __( 'This entry does not exist, or it is not yours.', 'wbw-tire-replacement-reminder' ) );
		}
		$tires  = self::tires( $car );
		$places = self::places();
		if ( 'move' === $do ) {
			$to    = isset( $raw['to'] ) && is_array( $raw['to'] ) ? array_intersect_key( $raw['to'], $tires ) : array();
			$used  = array();
			$lines = array();
			foreach ( $tires as $id => $t ) {
				$new = isset( $to[ $id ] ) && is_string( $to[ $id ] ) && isset( $places[ $to[ $id ] ] ) ? $to[ $id ] : $t['place'];
				if ( in_array( $new, array( 'fl', 'fr', 'rl', 'rr' ), true ) ) {
					if ( isset( $used[ $new ] ) ) {
						/* translators: %s: position of a tire */
						return new WP_Error( 'wbwtr', sprintf( __( 'Two tires cannot be at one wheel: %s.', 'wbw-tire-replacement-reminder' ), $places[ $new ] ) );
					}
					$used[ $new ] = true;
				}
				if ( $new !== $t['place'] ) {
					$lines[ $id ] = $new;
				}
			}
			if ( ! $lines ) {
				return new WP_Error( 'wbwtr', __( 'Choose a new position for at least one tire.', 'wbw-tire-replacement-reminder' ) );
			}
			$text = array();
			foreach ( $lines as $id => $new ) {
				$text[] = $places[ $tires[ $id ]['place'] ] . ' → ' . $places[ $new ];
				WBWTR_Records::change( $id, array( 'place' => $new ) );
			}
			self::log( $car, 'move', implode( "\n", $text ), $v['date'], $v['mileage'], $v['note'] );
		} else {
			$ids = isset( $raw['tires'] ) && is_array( $raw['tires'] ) ? array_intersect( array_keys( $tires ), array_map( 'absint', array_filter( $raw['tires'], 'is_scalar' ) ) ) : array();
			if ( ! $ids ) {
				return new WP_Error( 'wbwtr', __( 'Tick at least one tire.', 'wbw-tire-replacement-reminder' ) );
			}
			$at = array();
			foreach ( $ids as $id ) {
				$t    = $tires[ $id ];
				$at[] = $t['place'];
				if ( $v['date'] < $t['date'] ) {
					return self::wrong( 'date', __( 'This day is before the tire was installed.', 'wbw-tire-replacement-reminder' ) );
				}
			}
			foreach ( $ids as $id ) {
				if ( 'check' === $do ) {
					// An older inspection that is added later does not change the plan.
					if ( $v['date'] >= $tires[ $id ]['checked'] ) {
						WBWTR_Records::change( $id, array( 'checked' => $v['date'], 'checked_km' => $v['mileage'], 'result' => $v['result'] ) );
					}
				} else {
					WBWTR_Records::change( $id, array( 'status' => 'gone', 'out' => $v['date'], 'out_km' => $v['mileage'] ) );
					if ( '' !== $v['brand'] ) {
						self::add( $car, array( 'place' => $tires[ $id ]['place'], 'brand' => $v['brand'], 'size' => '' !== $v['size'] ? $v['size'] : $tires[ $id ]['size'], 'date' => $v['date'], 'km' => $v['mileage'], 'inspect_m' => $tires[ $id ]['inspect_m'], 'inspect_k' => $tires[ $id ]['inspect_k'] ) );
					}
				}
			}
			$more = 'check' === $do ? self::results()[ $v['result'] ] : ( '' !== $v['brand'] ? __( 'New:', 'wbw-tire-replacement-reminder' ) . ' ' . $v['brand'] . ( '' !== $v['size'] ? ', ' . $v['size'] : '' ) : '' );
			self::log( $car, $do, self::names( $at ) . ( $more ? "\n" . $more : '' ), $v['date'], $v['mileage'], $v['note'] );
		}
		WBWTR_Portal::seen( $car, $v['mileage'] );
		return WBWTR_Portal::done( $do, $car );
	}

	/** Next inspection and planned replacement. */
	public static function due( $id ) {
		$t = self::TIRE === get_post_type( $id ) ? WBWTR_Records::all( $id ) : array( 'status' => '' );
		if ( 'use' !== $t['status'] ) {
			return array();
		}
		$place = isset( self::places()[ $t['place'] ] ) ? self::places()[ $t['place'] ] : __( 'Tire', 'wbw-tire-replacement-reminder' );
		$from  = $t['checked'] ? $t['checked'] : $t['date'];
		$km    = '' !== (string) $t['checked_km'] ? $t['checked_km'] : $t['km'];
		$date  = $from && (int) $t['inspect_m'] ? WBWTR_Kit::add_months( $from, (int) $t['inspect_m'] ) : '';
		$dist  = '' !== (string) $km && (int) $t['inspect_k'] ? (string) ( (int) $km + (int) $t['inspect_k'] ) : '';
		$out   = array();
		if ( $date || '' !== $dist ) {
			/* translators: %s: position of a tire */
			$out[] = array( sprintf( __( 'Inspect tire: %s', 'wbw-tire-replacement-reminder' ), $place ), $date, $dist );
		}
		if ( $t['plan'] || '' !== (string) $t['plan_km'] ) {
			/* translators: %s: position of a tire */
			$out[] = array( sprintf( __( 'Planned replacement: %s', 'wbw-tire-replacement-reminder' ), $place ), $t['plan'], $t['plan_km'] );
		}
		return $out;
	}

	public static function card( $car ) {
		$d = WBWTR_Portal::dues( $car );
		return array( __( 'Tires', 'wbw-tire-replacement-reminder' ) => number_format_i18n( count( self::tires( $car ) ) ) ) + ( $d ? array( __( 'Next', 'wbw-tire-replacement-reminder' ) => WBWTR_Portal::when( $d[0]['date'], $d[0]['km'] ) ) : array() );
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( WBWTR_Portal::dues( $car ), 0, 6 ) as $d ) {
			$out[ $d['title'] ] = $d['text'] ? $d['text'] : WBWTR_Portal::when( $d['date'], $d['km'] );
		}
		return $out;
	}

	private static function box( $title, $form ) {
		return '<details class="wbwtr-panel wbwtr-noprint"><summary>' . esc_html( $title ) . '</summary>' . $form . '</details>';
	}

	public static function car_page( $car, $edit ) {
		$tires = self::tires( $car );
		$unit  = WBWTR_Kit::opt( 'distance' );
		$now   = WBWTR_Portal::km_now( $car );
		$dues  = array();
		foreach ( WBWTR_Portal::dues( $car ) as $d ) {
			$dues[ $d['id'] ][] = $d;
		}
		$out = '<p class="wbwtr-say is-warn">' . esc_html( self::notice() ) . '</p>' . WBWTR_Portal::head( __( 'Tires in use', 'wbw-tire-replacement-reminder' ), self::TIRE, $car, $edit ) . '<div class="wbwtr-items wbwtr-wheels">';
		foreach ( $tires as $id => $t ) {
			$own   = isset( $dues[ $id ] ) ? $dues[ $id ] : array();
			$rows  = array( __( 'Tire', 'wbw-tire-replacement-reminder' ) => $t['brand'] . ', ' . $t['size'], __( 'Installed on', 'wbw-tire-replacement-reminder' ) => WBWTR_Portal::when( $t['date'], $t['km'] ) );
			$rows += null !== $now && $now >= (int) $t['km'] ? array( __( 'Driven since then', 'wbw-tire-replacement-reminder' ) => number_format_i18n( $now - (int) $t['km'] ) . ' ' . $unit ) : array();
			$rows += $t['checked'] ? array( __( 'Last inspection', 'wbw-tire-replacement-reminder' ) => WBWTR_Portal::when( $t['checked'], $t['checked_km'] ) . ( $t['result'] ? "\n" . WBWTR_Records::show( $id, 'result' ) : '' ) ) : array();
			$list  = '';
			foreach ( $own as $d ) {
				$list .= '<p>' . esc_html( trim( strtok( $d['title'], ':' ) ) . ': ' . WBWTR_Portal::when( $d['date'], $d['km'] ) ) . ' ' . ( $d['text'] ? WBWTR_Kit::badge( $d['text'], $d['tone'] ) : '' ) . '</p>';
			}
			$tone = in_array( $t['result'], array( 'soon' ), true ) ? 'bad' : ( $own ? $own[0]['tone'] : '' );
			$out .= '<article class="wbwtr-item is-' . esc_attr( $tone ) . '"><h4>' . esc_html( WBWTR_Records::show( $id, 'place' ) ) . '</h4>' . WBWTR_Kit::facts( $rows ) . $list . ( $t['notes'] ? '<p>' . nl2br( esc_html( $t['notes'] ) ) . '</p>' : '' ) . ( $edit ? WBWTR_Portal::tools( $id ) : '' ) . '</article>';
		}
		$out .= ( $tires ? '' : '<p class="wbwtr-none">' . esc_html__( 'No tires yet.', 'wbw-tire-replacement-reminder' ) . '</p>' ) . '</div>';
		if ( $edit && $tires ) {
			$start = array( 'date' => WBWTR_Kit::today(), 'mileage' => null === $now ? '' : (string) $now );
			$ticks = '';
			$moves = '';
			foreach ( $tires as $id => $t ) {
				$name   = WBWTR_Records::show( $id, 'place' ) . ' (' . $t['brand'] . ')';
				$ticks .= '<label class="wbwtr-tick"><input type="checkbox" name="wbwtr[tires][]" value="' . (int) $id . '"%' . $t['place'] . '%> <span>' . esc_html( $name ) . '</span></label>';
				$dom    = wp_unique_id( 'wbwtr-to-' );
				$moves .= '<div class="wbwtr-f"><label for="' . $dom . '">' . esc_html( $name ) . '</label><select id="' . $dom . '" name="wbwtr[to][' . (int) $id . ']">';
				foreach ( self::places() as $key => $label ) {
					$moves .= '<option value="' . esc_attr( $key ) . '"' . selected( $key, $t['place'], false ) . '>' . esc_html( $label ) . '</option>';
				}
				$moves .= '</select></div>';
			}
			$tick = static function ( $on ) use ( $ticks ) {
				return '<fieldset class="wbwtr-set"><legend>' . esc_html__( 'Which tires?', 'wbw-tire-replacement-reminder' ) . '</legend><div class="wbwtr-ticks">' . preg_replace( array( '/%(stored|spare|other|)%/', '/%\w\w%/' ), array( '', $on ? ' checked' : '' ), $ticks ) . '</div></fieldset><br>';
			};
			$out .= self::box( __( 'Record an inspection', 'wbw-tire-replacement-reminder' ), WBWTR_Forms::render( 'check', $start, array( 'car' => $car ), array( 'before' => $tick( true ) ) ) );
			$out .= self::box( __( 'Record a rotation', 'wbw-tire-replacement-reminder' ), WBWTR_Forms::render( 'move', $start, array( 'car' => $car ), array( 'before' => '<fieldset class="wbwtr-set"><legend>' . esc_html__( 'New position of each tire', 'wbw-tire-replacement-reminder' ) . '</legend><div class="wbwtr-grid">' . $moves . '</div></fieldset><br>' ) ) );
			$out .= self::box( __( 'Replace tires', 'wbw-tire-replacement-reminder' ), WBWTR_Forms::render( 'replace', $start, array( 'car' => $car ), array( 'before' => $tick( false ) ) ) );
		}
		$rows = array();
		foreach ( WBWTR_Portal::parts( $car, self::EVENT ) as $id ) {
			$e = WBWTR_Records::all( $id );
			$rows[ $e['date'] . sprintf( '%012d', $id ) ] = array( WBWTR_Kit::day( $e['date'] ), WBWTR_Records::show( $id, 'mileage' ), WBWTR_Records::show( $id, 'kind' ), array( 'html' => '<span>' . nl2br( esc_html( $e['what'] . ( $e['note'] ? "\n" . $e['note'] : '' ) ) ) . '</span>' ) );
		}
		krsort( $rows );
		$out .= $rows ? '<h3>' . esc_html__( 'Tire history', 'wbw-tire-replacement-reminder' ) . '</h3><div class="wbwtr-stack">' . WBWTR_Kit::table( array( __( 'Date', 'wbw-tire-replacement-reminder' ), __( 'Mileage', 'wbw-tire-replacement-reminder' ), __( 'Event', 'wbw-tire-replacement-reminder' ), __( 'Tires', 'wbw-tire-replacement-reminder' ) ), $rows ) . '</div>' : '';
		return $out . ( $tires || $rows ? '<p class="wbwtr-acts">' . WBWTR_Kit::print_button( __( 'Print tire record', 'wbw-tire-replacement-reminder' ) ) . '</p>' : '' );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the dashboard to a page', 'wbw-tire-replacement-reminder' ), __( 'Add the “WBW Tire Replacement Reminder” block or the shortcode. Members must be logged in.', 'wbw-tire-replacement-reminder' ) ),
			array( __( 'Let people register', 'wbw-tire-replacement-reminder' ), __( 'Settings → General → Membership, or your own membership plugin.', 'wbw-tire-replacement-reminder' ) ),
			array( __( 'Check the suggested intervals', 'wbw-tire-replacement-reminder' ), __( 'On the Dashboard tab: how often tires should be inspected.', 'wbw-tire-replacement-reminder' ) ),
			array( __( 'Check the e-mail', 'wbw-tire-replacement-reminder' ), __( 'On the E-mails tab. The safety notice is always added.', 'wbw-tire-replacement-reminder' ) ),
			array( __( 'Look after the entries', 'wbw-tire-replacement-reminder' ), __( 'Tire Reminders shows everything. In a vehicle you can change the owner and give other users access.', 'wbw-tire-replacement-reminder' ) ),
		);
	}
}
