<?php
/**
 * Which part fits which vehicle: records that the owner enters, the vehicle drop-downs and the answers.
 *
 * WBWCK_Plugin::fitment() returns: items (post types that records can belong to), first (post type for new records), numbers (meta keys with part numbers).
 * Nothing is guessed: an answer comes only from a record, and without one it says so.
 *
 * @package WBWCK
 */

defined( 'ABSPATH' ) || exit;

class WBWCK_Fitment {

	const VEHICLE = 'wbwck_vehicle';
	const FIT     = 'wbwck_fit';
	const PARTS   = array( 'year', 'make', 'model', 'trim', 'engine' );

	private static $index = null;

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwck_fit', array( __CLASS__, 'ajax' ) );
		}
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
		foreach ( array( 'wbwck_added', 'wbwck_changed' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'stale' ) );
		}
		add_action( 'transition_post_status', array( __CLASS__, 'moved' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'gone' ), 10, 2 );
		if ( WBWCK_Kit::opt( 'fit_box' ) ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_box' ), 25 );
			add_filter( 'the_content', array( __CLASS__, 'content_box' ), 15 );
		}
		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ), 10, 2 );
			add_action( 'save_post', array( __CLASS__, 'save_box' ), 20, 2 );
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		}
	}

	public static function register() {
		wp_register_script( 'wbwck-fitment', WBWCK_URL . 'assets/fitment.js', array( 'wbwck' ), WBWCK_VERSION, true );
		wp_register_style( 'wbwck-fitment', WBWCK_URL . 'assets/fitment.css', array( 'wbwck' ), WBWCK_VERSION );
	}

	private static function assets() {
		wp_enqueue_script( 'wbwck-fitment' );
		wp_enqueue_style( 'wbwck-fitment' );
		if ( ! wp_scripts()->get_data( 'wbwck-fitment', 'data' ) ) {
			wp_localize_script(
				'wbwck-fitment',
				'WBWCK_FIT',
				array(
					'wait'   => __( 'Checking…', 'wbw-vehicle-compatibility-checker' ),
					'failed' => __( 'This could not be checked. Try again.', 'wbw-vehicle-compatibility-checker' ),
					'choose' => __( 'Choose make and model first.', 'wbw-vehicle-compatibility-checker' ),
					'any'    => __( 'Not sure', 'wbw-vehicle-compatibility-checker' ),
					'pick'   => __( 'Choose…', 'wbw-vehicle-compatibility-checker' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------ entries */

	public static function states() {
		return array(
			'compatible'   => __( 'Compatible', 'wbw-vehicle-compatibility-checker' ),
			'incompatible' => __( 'Not compatible', 'wbw-vehicle-compatibility-checker' ),
			'unverified'   => __( 'Unverified', 'wbw-vehicle-compatibility-checker' ),
		);
	}

	private static function vehicle_fields( $all_trims ) {
		return array(
			'year_from' => array( 'type' => 'year', 'label' => __( 'Year from', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'column' => true ),
			'year_to'   => array( 'type' => 'year', 'label' => __( 'Year to', 'wbw-vehicle-compatibility-checker' ), 'column' => true, 'help' => __( 'Empty: only that one year.', 'wbw-vehicle-compatibility-checker' ) ),
			'make'      => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
			'model'     => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'max' => 60, 'suggest' => true ),
			'trim'      => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-vehicle-compatibility-checker' ), 'max' => 60, 'suggest' => true, 'column' => true, 'help' => $all_trims ),
			'engine'    => array( 'type' => 'text', 'label' => __( 'Engine', 'wbw-vehicle-compatibility-checker' ), 'max' => 60, 'suggest' => true, 'column' => true, 'help' => $all_trims ),
		);
	}

	/** The two kinds of entries for WBWCK_Plugin::types(). */
	public static function types() {
		return array(
			self::FIT     => array(
				'one'    => __( 'Compatibility record', 'wbw-vehicle-compatibility-checker' ),
				'many'   => __( 'Compatibility', 'wbw-vehicle-compatibility-checker' ),
				'title'  => array( 'item', 'make', 'model', 'trim' ),
				'glue'   => ' – ',
				'csv'    => 'both',
				'intro'  => __( 'One record says whether one part fits one vehicle. Enter only what you have checked, for example in the catalogue of the manufacturer.', 'wbw-vehicle-compatibility-checker' ),
				'fields' => array(
					'item'   => array( 'type' => 'text', 'label' => __( 'Part or product', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'wide' => true, 'resolve' => array( __CLASS__, 'find_item' ), 'say' => array( __CLASS__, 'item_name' ), 'suggest' => is_admin() ? self::item_list() : array(), 'help' => __( 'Its name, part number, SKU or number (#).', 'wbw-vehicle-compatibility-checker' ) ),
				) + self::vehicle_fields( __( 'Empty: the record is for all of them.', 'wbw-vehicle-compatibility-checker' ) ) + array(
					'status' => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-vehicle-compatibility-checker' ), 'empty' => false, 'default' => 'unverified', 'options' => self::states(), 'column' => true, 'filter' => true ),
					'note'   => array( 'type' => 'text', 'label' => __( 'Note for customers', 'wbw-vehicle-compatibility-checker' ), 'max' => 200, 'wide' => true, 'help' => __( 'For example: only with 16 inch wheels.', 'wbw-vehicle-compatibility-checker' ) ),
				),
			),
			self::VEHICLE => array(
				'one'    => __( 'Vehicle', 'wbw-vehicle-compatibility-checker' ),
				'many'   => __( 'Vehicles', 'wbw-vehicle-compatibility-checker' ),
				'title'  => array( 'make', 'model', 'trim', 'engine' ),
				'csv'    => 'both',
				'intro'  => __( 'Vehicles that customers can choose. Vehicles from your compatibility records are in the drop-downs already, so add only others here.', 'wbw-vehicle-compatibility-checker' ),
				'fields' => self::vehicle_fields( '' ),
			),
		);
	}

	public static function setting_fields() {
		return array(
			'fit_box'  => array( 'type' => 'check', 'label' => __( 'Product pages', 'wbw-vehicle-compatibility-checker' ), 'text' => __( 'Show “Does it fit my vehicle?” on every product or part that has records', 'wbw-vehicle-compatibility-checker' ), 'default' => 1 ),
			'fit_note' => array( 'type' => 'area', 'label' => __( 'Note by every answer', 'wbw-vehicle-compatibility-checker' ), 'default' => __( 'Answers come from the records of this shop and are no guarantee. Compare the part number, and ask us before you order if you are not sure.', 'wbw-vehicle-compatibility-checker' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-compatibility-checker' ) ),
		);
	}

	/* ------------------------------------------------------------ parts and products */

	private static function config() {
		static $c = null;
		if ( null === $c ) {
			$c          = WBWCK_Plugin::fitment() + array( 'numbers' => array() );
			$c['items'] = array_values( array_filter( $c['items'], 'strlen' ) );
		}
		return $c;
	}

	public static function is_item( $id ) {
		return $id && in_array( get_post_type( $id ), self::config()['items'], true );
	}

	public static function item_name( $id ) {
		return self::is_item( $id ) ? WBWCK_Kit::name( $id ) . ' (#' . (int) $id . ')' : ( ctype_digit( (string) $id ) ? __( '(deleted)', 'wbw-vehicle-compatibility-checker' ) : (string) $id );
	}

	private static function item_list() {
		$screen = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
		if ( ! in_array( $screen, array( 'post.php', 'post-new.php' ), true ) ) {
			return array();
		}
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::config()['items'], 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$out[] = self::item_name( $p->ID );
		}
		return $out;
	}

	/** The part that somebody means with a number, a SKU or a name. */
	public static function find_item( $v ) {
		$v   = trim( (string) $v );
		$all = self::config()['items'];
		if ( preg_match( '/#(\d+)\)?$/D', $v, $m ) && self::is_item( (int) $m[1] ) ) {
			return $m[1];
		}
		$ids = self::by_number( $v );
		if ( ! $ids ) {
			$ids = get_posts( array( 'post_type' => $all, 'post_status' => array( 'publish', 'draft', 'private' ), 'title' => $v, 'numberposts' => 2, 'fields' => 'ids', 'suppress_filters' => false ) );
		}
		if ( ! $ids && ctype_digit( $v ) && self::is_item( (int) $v ) ) {
			$ids = array( (int) $v );
		}
		if ( 1 === count( $ids ) ) {
			return (string) $ids[0];
		}
		/* translators: %s: what was typed */
		return new WP_Error( 'wbwck', sprintf( $ids ? __( 'More than one part matches “%s”. Use its number with #.', 'wbw-vehicle-compatibility-checker' ) : __( 'No part or product matches “%s”.', 'wbw-vehicle-compatibility-checker' ), $v ) );
	}

	/** Parts with exactly this number; spaces, dots and dashes do not matter. */
	public static function by_number( $v, $status = array( 'publish', 'draft', 'private' ) ) {
		global $wpdb;
		$keys  = array_merge( array( '_sku' ), array_map( static function ( $k ) { return '_wbwck_' . $k; }, self::config()['numbers'] ) ); // phpcs:ignore
		$plain = strtolower( preg_replace( '/[\s.\-_\/]+/', '', $v ) );
		if ( '' === $plain || ! self::config()['items'] ) {
			return array();
		}
		$in  = static function ( $list ) {
			return implode( ',', array_fill( 0, count( $list ), '%s' ) );
		};
		$all = self::config()['items'];
		// phpcs:disable WordPress.DB -- the placeholders are made above, one for each value.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE m.meta_key IN (" . $in( $keys ) . ') AND p.post_type IN (' . $in( $all ) . ') AND p.post_status IN (' . $in( $status ) . ") AND LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(m.meta_value,' ',''),'.',''),'-',''),'_',''),'/','')) = %s ORDER BY p.ID LIMIT 20", array_merge( $keys, $all, $status, array( $plain ) ) ) );
		// phpcs:enable
		// Your own parts come before products with the same number.
		foreach ( $all as $type ) {
			$found = array();
			foreach ( $ids as $id ) {
				if ( get_post_type( (int) $id ) === $type ) {
					$found[] = (int) $id;
				}
			}
			if ( $found ) {
				return $found;
			}
		}
		return array();
	}

	/* ------------------------------------------------------------ the records, ready to search */

	public static function stale() {
		self::$index = null;
		delete_option( 'wbwck_store' );
	}

	public static function moved( $new, $old, $post ) {
		if ( $new !== $old && in_array( $post->post_type, array( self::FIT, self::VEHICLE ), true ) ) {
			self::stale();
		}
	}

	public static function gone( $id, $post ) {
		if ( $post && in_array( $post->post_type, array( self::FIT, self::VEHICLE ), true ) ) {
			self::stale();
		}
	}

	/** Rows of array( id, item, from, to, make, model, trim, engine, status, note ). Vehicles without a part have item 0. */
	private static function index() {
		if ( null !== self::$index ) {
			return self::$index;
		}
		$saved = get_option( 'wbwck_store' );
		if ( is_array( $saved ) && isset( $saved['v'], $saved['rows'] ) && WBWCK_VERSION === $saved['v'] ) {
			self::$index = $saved['rows'];
			return self::$index;
		}
		global $wpdb;
		$by = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- stored in an option until a record changes.
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_type, m.meta_key, m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type IN (%s, %s) AND p.post_status = 'publish' AND SUBSTR(m.meta_key, 1, 7) = '_wbwck_' ORDER BY p.ID", self::FIT, self::VEHICLE ) ) as $r ) {
			$by[ $r->ID ]['type']                        = $r->post_type;
			$by[ $r->ID ][ substr( $r->meta_key, 7 ) ] = $r->meta_value;
		}
		$rows = array();
		foreach ( $by as $id => $v ) {
			$v += array_fill_keys( array( 'item', 'year_from', 'year_to', 'make', 'model', 'trim', 'engine', 'status', 'note' ), '' );
			if ( '' === $v['make'] || '' === $v['model'] || '' === $v['year_from'] || ( self::FIT === $v['type'] && ! $v['item'] ) ) {
				continue;
			}
			$from   = (int) $v['year_from'];
			$to     = '' === $v['year_to'] ? $from : (int) $v['year_to'];
			$rows[] = array( (int) $id, self::FIT === $v['type'] ? (int) $v['item'] : 0, min( $from, $to ), max( $from, $to ), $v['make'], $v['model'], $v['trim'], $v['engine'], $v['status'], $v['note'] );
		}
		update_option( 'wbwck_store', array( 'v' => WBWCK_VERSION, 'rows' => $rows ), false );
		self::$index = $rows;
		return $rows;
	}

	private static function same( $a, $b ) {
		return mb_strtolower( trim( (string) $a ) ) === mb_strtolower( trim( (string) $b ) );
	}

	/** Has the owner entered records for this part? */
	public static function has_records( $item ) {
		foreach ( self::index() as $r ) {
			if ( $r[1] === (int) $item ) {
				return true;
			}
		}
		return false;
	}

	/** The records of one part, for its page and its edit screen. */
	public static function records( $item ) {
		$out = array();
		foreach ( self::index() as $r ) {
			if ( $r[1] === (int) $item ) {
				$out[] = array( 'id' => $r[0], 'years' => $r[2] === $r[3] ? (string) $r[2] : $r[2] . '–' . $r[3], 'make' => $r[4], 'model' => $r[5], 'trim' => $r[6], 'engine' => $r[7], 'status' => isset( self::states()[ $r[8] ] ) ? $r[8] : 'unverified', 'note' => $r[9] );
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strnatcasecmp( $a['make'] . ' ' . $a['model'] . ' ' . $a['years'], $b['make'] . ' ' . $b['model'] . ' ' . $b['years'] );
			}
		);
		return $out;
	}

	/* ------------------------------------------------------------ choosing a vehicle */

	/**
	 * The choices of every drop-down for what is chosen so far.
	 *
	 * @return array lists (part => values) and chosen (part => value that exists).
	 */
	public static function lists( $chosen ) {
		$rows  = self::index();
		$lists = array_fill_keys( self::PARTS, array() );
		$ok    = array_fill_keys( self::PARTS, '' );
		foreach ( $rows as $r ) {
			for ( $y = $r[2]; $y <= $r[3]; $y++ ) {
				$lists['year'][ $y ] = (string) $y;
			}
		}
		krsort( $lists['year'] );
		$lists['year'] = array_values( $lists['year'] );
		$ok['year']    = in_array( (string) $chosen['year'], $lists['year'], true ) ? (string) $chosen['year'] : '';
		if ( '' !== $ok['year'] ) {
			$rows = array_filter(
				$rows,
				static function ( $r ) use ( $ok ) {
					return $r[2] <= (int) $ok['year'] && $r[3] >= (int) $ok['year'];
				}
			);
			foreach ( array( 'make' => 4, 'model' => 5, 'trim' => 6, 'engine' => 7 ) as $part => $at ) {
				$seen = array();
				foreach ( $rows as $r ) {
					$k = mb_strtolower( trim( $r[ $at ] ) );
					if ( '' !== $k && ! isset( $seen[ $k ] ) ) {
						$seen[ $k ] = trim( $r[ $at ] );
					}
				}
				natcasesort( $seen );
				$lists[ $part ] = array_values( $seen );
				$k              = mb_strtolower( trim( (string) $chosen[ $part ] ) );
				$ok[ $part ]    = isset( $seen[ $k ] ) ? $seen[ $k ] : '';
				$open           = in_array( $part, array( 'trim', 'engine' ), true );
				if ( '' === $ok[ $part ] ) {
					if ( $open ) {
						continue;
					}
					break;
				}
				$rows = array_filter(
					$rows,
					static function ( $r ) use ( $ok, $part, $at, $open ) {
						return WBWCK_Fitment::equal( $r[ $at ], $ok[ $part ] ) || ( $open && '' === $r[ $at ] );
					}
				);
			}
		}
		return array( 'lists' => $lists, 'chosen' => $ok );
	}

	public static function equal( $a, $b ) {
		return self::same( $a, $b );
	}

	/** The vehicle in the address of the page: part => value, with only values that exist. */
	public static function chosen() {
		static $c = null;
		if ( null === $c ) {
			$in = array();
			foreach ( self::PARTS as $part ) {
				$in[ $part ] = mb_substr( WBWCK_Kit::get( 'wbwck_' . $part ), 0, 60 );
			}
			$c = self::lists( $in )['chosen'];
		}
		return $c;
	}

	public static function complete( $v ) {
		return '' !== $v['model'];
	}

	public static function label( $v ) {
		return trim( implode( ' ', array_filter( array( $v['year'], $v['make'], $v['model'], $v['trim'], $v['engine'] ), 'strlen' ) ) );
	}

	/** Parts of the address that keep the vehicle. */
	public static function keep( $v ) {
		$out = array();
		foreach ( $v as $part => $text ) {
			if ( '' !== $text ) {
				$out[ 'wbwck_' . $part ] = $text;
			}
		}
		return $out;
	}

	/** The five drop-downs, without a form around them. */
	public static function selects( $chosen ) {
		self::assets();
		$l     = self::lists( $chosen );
		$names = array( 'year' => __( 'Year', 'wbw-vehicle-compatibility-checker' ), 'make' => __( 'Make', 'wbw-vehicle-compatibility-checker' ), 'model' => __( 'Model', 'wbw-vehicle-compatibility-checker' ), 'trim' => __( 'Trim', 'wbw-vehicle-compatibility-checker' ), 'engine' => __( 'Engine', 'wbw-vehicle-compatibility-checker' ) );
		$out   = '<div class="wbwck-ymm" data-wbwck-ymm>';
		foreach ( $names as $part => $label ) {
			$id    = wp_unique_id( 'wbwck-ymm-' );
			$open  = in_array( $part, array( 'trim', 'engine' ), true );
			$list  = $l['lists'][ $part ];
			$out  .= '<div class="wbwck-f"' . ( $open && ! $list ? ' hidden' : '' ) . '><label for="' . $id . '">' . esc_html( $label ) . '</label><select id="' . $id . '" name="wbwck_' . $part . '" data-part="' . $part . '" autocomplete="off"' . ( $list ? '' : ' disabled' ) . '><option value="">' . esc_html( $open ? __( 'Not sure', 'wbw-vehicle-compatibility-checker' ) : __( 'Choose…', 'wbw-vehicle-compatibility-checker' ) ) . '</option>';
			foreach ( $list as $v ) {
				$out .= '<option value="' . esc_attr( $v ) . '"' . selected( $l['chosen'][ $part ], $v, false ) . '>' . esc_html( $v ) . '</option>';
			}
			$out .= '</select></div>';
		}
		return $out . '</div>';
	}

	/**
	 * A form that chooses a vehicle.
	 *
	 * @param array $args item (id: answer in place), action (address), button, before, after.
	 */
	public static function form( $args = array() ) {
		$base   = isset( $args['action'] ) ? $args['action'] : WBWCK_Kit::address();
		$chosen = self::chosen();
		$item   = isset( $args['item'] ) ? (int) $args['item'] : 0;
		$out    = '<form class="wbwck-vehicle" method="get" action="' . esc_url( $base ) . '" data-wbwck-vehicle' . ( $item ? ' data-item="' . $item . '"' : '' ) . '>' . WBWCK_Kit::query_fields( $base ) . ( isset( $args['before'] ) ? $args['before'] : '' );
		$out   .= '<p class="wbwck-mine"' . ( self::complete( $chosen ) ? '' : ' hidden' ) . '><span>' . esc_html__( 'Your vehicle:', 'wbw-vehicle-compatibility-checker' ) . ' <strong>' . esc_html( self::label( $chosen ) ) . '</strong></span> <a href="' . esc_url( $base ) . '" data-clear>' . esc_html__( 'Clear', 'wbw-vehicle-compatibility-checker' ) . '</a></p>';
		$out   .= self::selects( $chosen ) . ( isset( $args['after'] ) ? $args['after'] : '' );
		$out   .= '<div class="wbwck-acts"><button type="submit" class="wbwck-btn">' . esc_html( isset( $args['button'] ) ? $args['button'] : __( 'Check', 'wbw-vehicle-compatibility-checker' ) ) . '</button></div>';
		if ( $item ) {
			$out .= '<div data-answer role="status">' . ( self::complete( $chosen ) ? self::answer( $item, $chosen ) : '' ) . '</div>';
		} elseif ( '' !== $chosen['year'] && ! self::complete( $chosen ) ) {
			$out .= '<p class="wbwck-say">' . esc_html__( 'Now choose make and model, then press the button again.', 'wbw-vehicle-compatibility-checker' ) . '</p>';
		}
		return $out . '</form>';
	}

	/* ------------------------------------------------------------ answers */

	/**
	 * What the records say about one part and one vehicle.
	 *
	 * The most exact record counts. When two equally exact records differ, the careful one counts.
	 * When a trim or engine that was not chosen could change the answer, the state is "ask".
	 *
	 * @return array state (compatible, incompatible, unverified, ask, none) and note.
	 */
	public static function check( $item, $v ) {
		$best  = null;
		$other = array();
		$order = array( 'compatible' => 0, 'unverified' => 1, 'incompatible' => 2 );
		foreach ( self::index() as $r ) {
			if ( $r[1] !== (int) $item || (int) $v['year'] < $r[2] || (int) $v['year'] > $r[3] || ! self::same( $r[4], $v['make'] ) || ! self::same( $r[5], $v['model'] ) ) {
				continue;
			}
			$exact = 0;
			$maybe = false;
			foreach ( array( 'trim' => 6, 'engine' => 7 ) as $part => $at ) {
				if ( '' === $r[ $at ] ) {
					continue;
				}
				if ( '' === $v[ $part ] ) {
					$maybe = true;
				} elseif ( ! self::same( $r[ $at ], $v[ $part ] ) ) {
					continue 2;
				}
				++$exact;
			}
			$state = isset( $order[ $r[8] ] ) ? $r[8] : 'unverified';
			if ( $maybe ) {
				$other[] = array( $exact, $state );
			} elseif ( ! $best || $exact > $best[0] || ( $exact === $best[0] && $order[ $state ] > $order[ $best[1] ] ) ) {
				$best = array( $exact, $state, $r[9] );
			}
		}
		foreach ( $other as $o ) {
			if ( ! $best || ( $o[0] > $best[0] && $o[1] !== $best[1] ) ) {
				return array( 'state' => 'ask', 'note' => '' );
			}
		}
		return $best ? array( 'state' => $best[1], 'note' => $best[2] ) : array( 'state' => 'none', 'note' => '' );
	}

	public static function badge( $state ) {
		$all = array(
			'compatible'   => array( __( 'Listed as compatible', 'wbw-vehicle-compatibility-checker' ), 'good' ),
			'incompatible' => array( __( 'Listed as not compatible', 'wbw-vehicle-compatibility-checker' ), 'bad' ),
			'unverified'   => array( __( 'Unverified', 'wbw-vehicle-compatibility-checker' ), 'warn' ),
			'ask'          => array( __( 'Depends on trim or engine', 'wbw-vehicle-compatibility-checker' ), 'warn' ),
			'none'         => array( __( 'Unverified', 'wbw-vehicle-compatibility-checker' ), 'warn' ),
		);
		return WBWCK_Kit::badge( $all[ $state ][0], $all[ $state ][1] );
	}

	/** The answer with its explanation. */
	public static function answer( $item, $v ) {
		$r    = self::check( $item, $v );
		$car  = self::label( $v );
		$text = array(
			/* translators: %s: vehicle */
			'compatible'   => __( 'This shop lists the part as compatible with the %s.', 'wbw-vehicle-compatibility-checker' ),
			/* translators: %s: vehicle */
			'incompatible' => __( 'This shop lists the part as not compatible with the %s.', 'wbw-vehicle-compatibility-checker' ),
			/* translators: %s: vehicle */
			'unverified'   => __( 'There is a record for the %s, but nobody has verified it yet. Please ask before you order.', 'wbw-vehicle-compatibility-checker' ),
			/* translators: %s: vehicle */
			'ask'          => __( 'For the %s, the answer depends on the trim or the engine. Choose them above to see it.', 'wbw-vehicle-compatibility-checker' ),
			/* translators: %s: vehicle */
			'none'         => __( 'There is no record for the %s. That does not say whether the part fits. Please ask before you order.', 'wbw-vehicle-compatibility-checker' ),
		);
		$tone = array( 'compatible' => 'good', 'incompatible' => 'bad', 'unverified' => 'warn', 'ask' => 'warn', 'none' => 'warn' );
		$note = (string) WBWCK_Kit::opt( 'fit_note' );
		return '<div class="wbwck-say is-' . $tone[ $r['state'] ] . '"><p>' . self::badge( $r['state'] ) . '</p><p>' . esc_html( sprintf( $text[ $r['state'] ], $car ) ) . '</p>' . ( '' !== $r['note'] ? '<p><strong>' . esc_html__( 'Note:', 'wbw-vehicle-compatibility-checker' ) . '</strong> ' . esc_html( $r['note'] ) . '</p>' : '' ) . ( '' !== $note ? '<p class="wbwck-help">' . esc_html( $note ) . '</p>' : '' ) . '</div>';
	}

	/** Parts for a vehicle: id => state, the compatible ones first. */
	public static function matching( $v ) {
		$out = array( 'compatible' => array(), 'ask' => array(), 'unverified' => array() );
		foreach ( array_unique( array_filter( wp_list_pluck( self::index(), 1 ) ) ) as $item ) {
			$state = self::check( $item, $v )['state'];
			if ( isset( $out[ $state ] ) && self::is_item( $item ) && 'publish' === get_post_status( $item ) ) {
				$out[ $state ][ $item ] = $state;
			}
		}
		return $out['compatible'] + $out['ask'] + $out['unverified'];
	}

	/** Used by assets/fitment.js: the next drop-downs, or an answer. Reads only. */
	public static function ajax() {
		nocache_headers();
		$in = array();
		foreach ( self::PARTS as $part ) {
			$in[ $part ] = mb_substr( WBWCK_Kit::get( $part ), 0, 60 );
		}
		$out  = self::lists( $in );
		$item = absint( WBWCK_Kit::get( 'item' ) );
		$out += array( 'label' => self::complete( $out['chosen'] ) ? self::label( $out['chosen'] ) : '', 'html' => '' );
		if ( $item && self::is_item( $item ) && 'publish' === get_post_status( $item ) && self::complete( $out['chosen'] ) ) {
			$out['html'] = self::answer( $item, $out['chosen'] );
		}
		wp_send_json( $out );
	}

	/* ------------------------------------------------------------ on product pages */

	/** The question on the page of one part. */
	public static function item_box( $id, $level = 2 ) {
		return '<section class="wbwck-panel"><h' . $level . '>' . esc_html__( 'Does it fit my vehicle?', 'wbw-vehicle-compatibility-checker' ) . '</h' . $level . '>' . self::form( array( 'item' => $id, 'action' => get_permalink( $id ) ) ) . '</section>';
	}

	/** What the records say, as a table. */
	public static function item_table( $id, $level = 2 ) {
		$rows = array();
		foreach ( self::records( $id ) as $r ) {
			$tone   = array( 'compatible' => 'good', 'incompatible' => 'bad', 'unverified' => 'warn' );
			$rows[] = array( $r['years'], $r['make'] . ' ' . $r['model'], implode( ', ', array_filter( array( $r['trim'], $r['engine'] ) ) ), array( 'html' => WBWCK_Kit::badge( self::states()[ $r['status'] ], $tone[ $r['status'] ] ) . ( '' !== $r['note'] ? '<br><small>' . esc_html( $r['note'] ) . '</small>' : '' ) ) );
		}
		return $rows ? '<section class="wbwck-specs wbwck-fits"><h' . $level . '>' . esc_html__( 'Vehicles in our records', 'wbw-vehicle-compatibility-checker' ) . '</h' . $level . '>' . WBWCK_Kit::table( array( __( 'Years', 'wbw-vehicle-compatibility-checker' ), __( 'Vehicle', 'wbw-vehicle-compatibility-checker' ), __( 'Trim, engine', 'wbw-vehicle-compatibility-checker' ), __( 'Status', 'wbw-vehicle-compatibility-checker' ) ), $rows ) . '</section>' : '';
	}

	public static function product_box() {
		$id = get_the_ID();
		if ( self::is_item( $id ) && self::has_records( $id ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
			echo WBWCK_Kit::open( 'wbwck-fitbox' ) . self::item_box( $id ) . WBWCK_Kit::close();
		}
	}

	/** Other kinds of entries: under their text. */
	public static function content_box( $content ) {
		$id = get_the_ID();
		if ( ! is_singular() || ! is_main_query() || ! in_the_loop() || (int) get_queried_object_id() !== (int) $id || ! self::is_item( $id ) || doing_filter( 'get_the_excerpt' ) || 'product' === get_post_type( $id ) || WBWCK_Records::type( get_post_type( $id ) ) || ! self::has_records( $id ) ) {
			return $content;
		}
		return $content . WBWCK_Kit::open( 'wbwck-fitbox' ) . self::item_box( $id ) . WBWCK_Kit::close();
	}

	/** A card for a part or a product. */
	public static function item_card( $id, $level, $badge ) {
		$link    = is_post_type_viewable( get_post_type( $id ) ) ? get_permalink( $id ) : (string) WBWCK_Records::get( $id, 'link' );
		$name    = esc_html( WBWCK_Kit::name( $id ) );
		$product = 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		$picture = get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '', 'sizes' => '(max-width: 600px) 100vw, 400px' ) );
		return '<div class="wbwck-pic">' . ( $picture ? $picture : WBWCK_Kit::car() ) . '</div><div class="wbwck-text"><h' . $level . '>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $name . '</a>' : $name ) . '</h' . $level . '><p>' . $badge . '</p>' . ( $product && $product->get_price_html() ? '<p class="wbwck-price">' . wp_kses_post( $product->get_price_html() ) . '</p>' : '' ) . '</div>';
	}

	/* ------------------------------------------------------------ on the edit screen of a part */

	public static function boxes( $type, $post = null ) {
		if ( $post instanceof WP_Post && in_array( $type, self::config()['items'], true ) && current_user_can( 'edit_others_posts' ) ) {
			add_meta_box( 'wbwck-fit', __( 'Vehicle compatibility', 'wbw-vehicle-compatibility-checker' ), array( __CLASS__, 'box' ), $type, 'normal', 'default' );
		}
	}

	public static function box( $post ) {
		$rows = array();
		foreach ( self::records( $post->ID ) as $r ) {
			$rows[] = array( $r['years'], $r['make'], $r['model'], $r['trim'], $r['engine'], self::states()[ $r['status'] ], $r['note'], $r['id'] );
		}
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr>';
			foreach ( array( __( 'Years', 'wbw-vehicle-compatibility-checker' ), __( 'Make', 'wbw-vehicle-compatibility-checker' ), __( 'Model', 'wbw-vehicle-compatibility-checker' ), __( 'Trim', 'wbw-vehicle-compatibility-checker' ), __( 'Engine', 'wbw-vehicle-compatibility-checker' ), __( 'Status', 'wbw-vehicle-compatibility-checker' ), __( 'Note', 'wbw-vehicle-compatibility-checker' ), __( 'Change', 'wbw-vehicle-compatibility-checker' ) ) as $h ) {
				echo '<th>' . esc_html( $h ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$id = array_pop( $r );
				echo '<tr><td>' . implode( '</td><td>', array_map( 'esc_html', $r ) ) . '</td><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit', 'wbw-vehicle-compatibility-checker' ) . '</a></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No records yet.', 'wbw-vehicle-compatibility-checker' ) . '</p>';
		}
		wp_nonce_field( 'wbwck_fit', 'wbwck_fit_nonce' );
		echo '<p><label for="wbwck-fit-add"><strong>' . esc_html__( 'Add records', 'wbw-vehicle-compatibility-checker' ) . '</strong></label></p><textarea id="wbwck-fit-add" name="wbwck_fit_add" rows="4" style="width:100%" placeholder="2018-2022 | Sample Motors | Boulder | Touring | 2.0 L | yes"></textarea><p class="description">' . esc_html__( 'One on each line: years | make | model | trim | engine | yes, no or ? | note. Trim, engine and note can stay empty. Without yes or no, the record is saved as unverified.', 'wbw-vehicle-compatibility-checker' ) . '</p>';
	}

	/** One typed line as clean values, or what is wrong with it. */
	public static function parse_line( $line ) {
		$p = array_pad( array_map( 'trim', explode( '|', $line ) ), 7, '' );
		if ( ! preg_match( '/^(\d{4})(?:\s*[-–]\s*(\d{4}))?$/uD', $p[0], $y ) || '' === $p[1] || '' === $p[2] ) {
			return new WP_Error( 'wbwck', __( 'years, make and model are needed', 'wbw-vehicle-compatibility-checker' ) );
		}
		$word = strtolower( $p[5] );
		$in   = array(
			'year_from' => $y[1],
			'year_to'   => isset( $y[2] ) ? $y[2] : '',
			'make'      => $p[1],
			'model'     => $p[2],
			'trim'      => $p[3],
			'engine'    => $p[4],
			'status'    => in_array( $word, array( 'yes', 'y', 'fits', 'compatible' ), true ) ? 'compatible' : ( in_array( $word, array( 'no', 'n', 'incompatible', 'not compatible' ), true ) ? 'incompatible' : 'unverified' ),
			'note'      => $p[6],
		);
		$f    = self::types()[ self::FIT ]['fields'];
		foreach ( $in as $key => $v ) {
			$in[ $key ] = WBWCK_Kit::clean( $f[ $key ], $v );
			if ( is_wp_error( $in[ $key ] ) ) {
				return $in[ $key ];
			}
		}
		return $in;
	}

	public static function save_box( $id, $post ) {
		if ( ! isset( $_POST['wbwck_fit_nonce'], $_POST['wbwck_fit_add'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! in_array( $post->post_type, self::config()['items'], true ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['wbwck_fit_nonce'] ), 'wbwck_fit' ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$text = sanitize_textarea_field( wp_unslash( $_POST['wbwck_fit_add'] ) );
		unset( $_POST['wbwck_fit_add'] );
		$n    = 0;
		$bad  = array();
		foreach ( array_slice( array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' ), 0, 200 ) as $line ) {
			$v = self::parse_line( $line );
			if ( is_wp_error( $v ) ) {
				$bad[] = $line . ' (' . rtrim( $v->get_error_message(), '.' ) . ')';
				continue;
			}
			WBWCK_Records::add( self::FIT, array( 'item' => (string) $id ) + $v );
			++$n;
		}
		if ( $n || $bad ) {
			set_transient( 'wbwck_fitnote_' . get_current_user_id(), array( $n, $bad ), 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notice() {
		$key = 'wbwck_fitnote_' . get_current_user_id();
		$r   = get_transient( $key );
		if ( ! is_array( $r ) ) {
			return;
		}
		delete_transient( $key );
		/* translators: %s: number of records */
		echo '<div class="notice notice-' . ( $r[1] ? 'warning' : 'success' ) . '"><p>' . esc_html( sprintf( _n( '%s compatibility record added.', '%s compatibility records added.', $r[0], 'wbw-vehicle-compatibility-checker' ), number_format_i18n( $r[0] ) ) ) . '</p>';
		if ( $r[1] ) {
			echo '<p>' . esc_html__( 'These lines could not be used:', 'wbw-vehicle-compatibility-checker' ) . '</p><ul style="list-style:disc;padding-left:20px"><li>' . implode( '</li><li>', array_map( 'esc_html', $r[1] ) ) . '</li></ul>';
		}
		echo '</div>';
	}
}
