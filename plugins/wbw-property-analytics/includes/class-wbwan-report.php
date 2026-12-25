<?php
/**
 * Report queries: totals, daily series, top properties, agents, months and lead sources.
 *
 * Filters: ids (array of property IDs), property (one ID), agent (agent post ID).
 *
 * @package WBWAnalytics
 */

defined( 'ABSPATH' ) || exit;

class WBWAN_Report {

	/** WHERE clause for a date range and filters. */
	private static function where( $from, $to, $f ) {
		global $wpdb;
		$w = $wpdb->prepare( 'day BETWEEN %s AND %s', $from, $to );
		if ( ! empty( $f['property'] ) ) {
			$w .= $wpdb->prepare( ' AND property_id = %d', (int) $f['property'] );
		}
		if ( ! empty( $f['agent'] ) ) {
			$w .= $wpdb->prepare( ' AND agent_id = %d', (int) $f['agent'] );
		}
		if ( isset( $f['ids'] ) ) {
			$ids = array_filter( array_map( 'intval', (array) $f['ids'] ) );
			$w  .= $ids ? ' AND property_id IN (' . implode( ',', $ids ) . ')' : ' AND 1=0';
		}
		return $w;
	}

	private static function sums( $group = '' ) {
		$s = array();
		foreach ( array_keys( WBWAN_Core::events() ) as $e ) {
			$s[] = "SUM(event = '" . esc_sql( $e ) . "') AS `" . esc_sql( $e ) . '`';
		}
		$s[] = "COUNT(DISTINCT CASE WHEN event = 'view' THEN CONCAT(day, visitor) END) AS visitors";
		return ( $group ? $group . ', ' : '' ) . implode( ', ', $s );
	}

	private static function finish( $r ) {
		foreach ( array_keys( WBWAN_Core::events() ) as $e ) {
			$r[ $e ] = (int) ( $r[ $e ] ?? 0 );
		}
		$r['visitors'] = (int) ( $r['visitors'] ?? 0 );
		$r['contacts'] = $r['phone'] + $r['whatsapp'] + $r['email'];
		$r['leads']    = $r['inquiry'] + $r['appointment'];
		$r['ctr']      = $r['impression'] ? round( 100 * $r['view'] / $r['impression'], 1 ) : 0;
		$r['conv']     = $r['visitors'] ? round( 100 * ( $r['leads'] + $r['contacts'] ) / $r['visitors'], 1 ) : 0;
		return $r;
	}

	public static function totals( $from, $to, $f = array() ) {
		global $wpdb;
		$r = $wpdb->get_row( 'SELECT ' . self::sums() . ' FROM ' . WBWAN_Core::table() . ' WHERE ' . self::where( $from, $to, $f ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return self::finish( (array) $r );
	}

	/** One row per day (every day in the range, zeros included). */
	public static function series( $from, $to, $f = array() ) {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT ' . self::sums( 'day' ) . ' FROM ' . WBWAN_Core::table() . ' WHERE ' . self::where( $from, $to, $f ) . ' GROUP BY day', ARRAY_A ); // phpcs:ignore WordPress.DB
		$by   = array();
		foreach ( (array) $rows as $r ) {
			$by[ $r['day'] ] = self::finish( $r );
		}
		$out = array();
		for ( $t = strtotime( $from ), $end = strtotime( $to ); $t <= $end; $t += DAY_IN_SECONDS ) {
			$d         = gmdate( 'Y-m-d', $t );
			$out[ $d ] = $by[ $d ] ?? self::finish( array() );
		}
		return $out;
	}

	public static function top( $from, $to, $f = array(), $limit = 20, $order = 'view' ) {
		global $wpdb;
		$order = in_array( $order, array_merge( array_keys( WBWAN_Core::events() ), array( 'visitors' ) ), true ) ? $order : 'view';
		$rows  = $wpdb->get_results( 'SELECT ' . self::sums( 'property_id' ) . ' FROM ' . WBWAN_Core::table() . ' WHERE ' . self::where( $from, $to, $f ) . ' AND property_id > 0 GROUP BY property_id ORDER BY `' . esc_sql( $order ) . '` DESC LIMIT ' . absint( $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'finish' ), (array) $rows );
	}

	public static function agents( $from, $to, $f = array() ) {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT ' . self::sums( 'agent_id' ) . ', COUNT(DISTINCT property_id) AS props FROM ' . WBWAN_Core::table() . ' WHERE ' . self::where( $from, $to, $f ) . ' AND agent_id > 0 GROUP BY agent_id ORDER BY `view` DESC LIMIT 50', ARRAY_A ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$x          = self::finish( $r );
			$x['props'] = (int) $r['props'];
			$out[]      = $x;
		}
		return $out;
	}

	/** Last 12 months, oldest first. */
	public static function months( $f = array(), $n = 12 ) {
		global $wpdb;
		$to   = current_time( 'Y-m-d' );
		$from = gmdate( 'Y-m-01', strtotime( gmdate( 'Y-m-01', strtotime( $to ) ) . ' -' . ( $n - 1 ) . ' months' ) );
		$rows = $wpdb->get_results( 'SELECT ' . self::sums( "DATE_FORMAT(day, '%Y-%m') AS m" ) . ' FROM ' . WBWAN_Core::table() . ' WHERE ' . self::where( $from, $to, $f ) . ' GROUP BY m', ARRAY_A ); // phpcs:ignore WordPress.DB
		$by   = array();
		foreach ( (array) $rows as $r ) {
			$by[ $r['m'] ] = self::finish( $r );
		}
		$out = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$m         = gmdate( 'Y-m', strtotime( $from . ' +' . $i . ' months' ) );
			$out[ $m ] = $by[ $m ] ?? self::finish( array() );
		}
		return $out;
	}

	/** Leads from WBW Property Inquiry Manager in the range, by source and by status. */
	public static function leads( $from, $to, $f = array() ) {
		if ( ! post_type_exists( 'wbw_inquiry' ) ) {
			return null;
		}
		$args = array(
			'post_type'      => 'wbw_inquiry',
			'post_status'    => class_exists( 'WBWIQ_Core' ) ? array_keys( WBWIQ_Core::statuses() ) : 'any',
			'posts_per_page' => 2000,
			'fields'         => 'ids',
			'date_query'     => array(
				array(
					'after'     => $from . ' 00:00:00',
					'before'    => $to . ' 23:59:59',
					'inclusive' => true,
				),
			),
		);
		$mq = array();
		if ( ! empty( $f['property'] ) ) {
			$mq[] = array( 'key' => '_wbwiq_property_id', 'value' => (int) $f['property'] );
		}
		if ( ! empty( $f['agent'] ) ) {
			$mq[] = array( 'key' => '_wbwiq_agent_id', 'value' => (int) $f['agent'] );
		}
		if ( $mq ) {
			$args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$ids     = get_posts( $args );
		$sources = class_exists( 'WBWIQ_Core' ) ? WBWIQ_Core::sources() : array();
		$out     = array(
			'total'  => count( $ids ),
			'source' => array(),
			'status' => array(),
		);
		foreach ( $ids as $id ) {
			$s = (string) get_post_meta( $id, '_wbwiq_source', true );
			$s = $sources[ $s ] ?? ( $s ? $s : __( 'Other', 'wbw-property-analytics' ) );
			$out['source'][ $s ] = ( $out['source'][ $s ] ?? 0 ) + 1;
			$st  = get_post_status_object( get_post_status( $id ) );
			$lab = $st ? $st->label : get_post_status( $id );
			$out['status'][ $lab ] = ( $out['status'][ $lab ] ?? 0 ) + 1;
		}
		arsort( $out['source'] );
		arsort( $out['status'] );
		return $out;
	}

	/** Change in % against the previous period of the same length. */
	public static function delta( $now, $before ) {
		if ( ! $before ) {
			return $now ? null : 0;
		}
		return round( 100 * ( $now - $before ) / $before );
	}
}
