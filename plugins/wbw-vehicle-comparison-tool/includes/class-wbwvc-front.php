<?php
/**
 * What visitors see: choosing vehicles, the comparison table, the block and the link on vehicle pages.
 *
 * Every step is a normal link or a GET form, so a comparison has its own address and works without JavaScript.
 * compare.js only loads the next step without a page reload.
 *
 * @package WBWVehicleComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWVC_Front {

	const PER_PAGE = 6;

	/** The first comparison on a page with a choice of vehicles answers to the web address. */
	private static $live  = 0;
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_shortcode( 'wbw_vehicle_comparison', array( __CLASS__, 'comparison' ) );
		add_filter( 'the_content', array( __CLASS__, 'vehicle_page' ), 21 );
	}

	public static function register() {
		wp_register_style( 'wbwvc', WBWVC_URL . 'assets/compare.css', array(), WBWVC_VERSION );
		wp_register_script( 'wbwvc', WBWVC_URL . 'assets/compare.js', array(), WBWVC_VERSION, true );
		wp_register_script( 'wbwvc-block', WBWVC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWVC_VERSION, true );
		$keys = array( 'ids', 'max', 'picker', 'title' );
		register_block_type(
			'wbw/vehicle-comparison',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Vehicle Comparison', 'wbw-vehicle-comparison-tool' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwvc-block',
				'attributes'      => array_fill_keys( $keys, array( 'type' => 'string', 'default' => '' ) ),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'render_callback' => static function ( $atts ) use ( $keys ) {
					return '<div ' . get_block_wrapper_attributes() . '>' . self::comparison( array_intersect_key( (array) $atts, array_flip( $keys ) ) ) . '</div>';
				},
			)
		);
	}

	/** Names for the drop-downs of the block. */
	public static function editor_data() {
		$vehicles = array();
		foreach ( WBWVC_Data::query( array( 's' => '', 'make' => '', 'model' => '', 'year' => '', 'page' => 1, 'per_page' => 500 ) )->posts as $p ) {
			$vehicles[] = array( 'value' => (string) $p->ID, 'label' => WBWVC_Data::title( $p->ID ) );
		}
		wp_localize_script( 'wbwvc-block', 'WBWVC_BLOCK', array( 'vehicles' => $vehicles ) );
	}

	/* ------------------------------------------------------------ helpers */

	/** The chosen colours, for the style attribute. */
	private static function style() {
		$o     = WBWVC_Data::options();
		$light = 0;
		$hex   = 4 === strlen( $o['accent'] ) ? '#' . preg_replace( '/([0-9a-f])/i', '$1$1', substr( $o['accent'], 1 ) ) : $o['accent'];
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c      = hexdec( substr( $hex, 1 + $i * 2, 2 ) ) / 255;
			$light += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return sprintf( '--wbwvc-a:%s;--wbwvc-ai:%s;--wbwvc-bg:%s;--wbwvc-t:%s', $o['accent'], $light > 0.179 ? '#000000' : '#ffffff', $o['background'], $o['text'] );
	}

	/** A message that only people who can edit see. */
	private static function hint( $text ) {
		return current_user_can( 'edit_posts' ) ? '<p class="wbwvc-hint">' . esc_html( $text ) . ' <small>' . esc_html__( '(Visitors do not see this message.)', 'wbw-vehicle-comparison-tool' ) . '</small></p>' : '';
	}

	private static function get( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public comparison changes nothing.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) : '';
	}

	/** "12-34" or "12, 34" → vehicles that can be compared, each one once. */
	private static function ids( $text, $max ) {
		$ids = array();
		foreach ( array_slice( (array) preg_split( '/\D+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY ), 0, 20 ) as $id ) {
			$id = strlen( $id ) < 19 ? (int) $id : 0;
			if ( ! in_array( $id, $ids, true ) && WBWVC_Data::available( $id ) ) {
				$ids[] = $id;
			}
		}
		return array_slice( $ids, 0, $max );
	}

	/** The address of this page without a comparison. */
	private static function address() {
		$id = get_queried_object_id();
		if ( is_singular() && $id ) {
			return get_permalink( $id );
		}
		return remove_query_arg( array( 'vc', 'vc_at', 'vc_s', 'vc_make', 'vc_model', 'vc_year', 'vc_page', 'vc_diff' ) );
	}

	/** An address for a step, for example with one vehicle less. */
	private static function step( $s, $change = array() ) {
		$ids  = isset( $change['ids'] ) ? $change['ids'] : $s['ids'];
		$args = array( 'vc' => $ids ? implode( '-', $ids ) : '0' );
		$diff = isset( $change['diff'] ) ? $change['diff'] : $s['diff'];
		if ( $diff !== $s['diff_default'] ) {
			$args['vc_diff'] = $diff ? '1' : '0';
		}
		return add_query_arg( $args + ( isset( $change['args'] ) ? $change['args'] : array() ), self::address() ) . '#' . $s['dom'];
	}

	private static function link( $url, $text, $class = '', $label = '' ) {
		return '<a rel="nofollow" data-wbwvc-go class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . esc_html( $text ) . '</a>';
	}

	private static function picture( $id, $size, $sizes ) {
		$image = WBWVC_Data::image( $id );
		return '<span class="wbwvc-pic">' . ( $image ? wp_get_attachment_image( $image, $size, false, array( 'alt' => '', 'sizes' => $sizes ) ) : '<svg viewBox="0 0 120 60" aria-hidden="true" focusable="false"><path d="M10 40v-9c0-3 2-5 5-6l15-3 12-10c2-2 4-3 7-3h22c4 0 6 1 9 4l9 9 14 3c5 1 7 4 7 8v7M10 40h11m18 0h42m18 0h11M36 22h50M61 10v12" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><circle cx="30" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="90" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/></svg>' ) . '</span>';
	}

	/* ------------------------------------------------------------ comparison */

	/** [wbw_vehicle_comparison] */
	public static function comparison( $atts ) {
		$o = WBWVC_Data::options();
		$a = shortcode_atts(
			array(
				'ids'    => '',
				'max'    => '',
				'picker' => '',
				'title'  => '',
			),
			(array) $atts,
			'wbw_vehicle_comparison'
		);
		$a      = array_map( 'trim', array_map( 'strval', $a ) );
		$max    = in_array( $a['max'], array( '2', '3', '4' ), true ) ? (int) $a['max'] : (int) $o['max'];
		$picker = ! in_array( strtolower( $a['picker'] ), array( 'no', '0', 'false', 'off' ), true );
		$live   = $picker && ! self::$live++;
		$n      = ++self::$count;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public comparison changes nothing.
		$asked = $live && isset( $_GET['vc'] );
		$ids   = self::ids( $asked ? self::get( 'vc' ) : $a['ids'], $max );
		if ( ! $picker && count( $ids ) < 2 ) {
			return self::hint( __( 'This comparison needs at least two published vehicles, for example ids="12,34".', 'wbw-vehicle-comparison-tool' ) );
		}
		if ( $picker && ! $live ) {
			return self::hint( __( 'A page can have one comparison in which visitors choose the vehicles. Add picker="no" to the others.', 'wbw-vehicle-comparison-tool' ) );
		}
		if ( ! WBWVC_Data::total() ) {
			return self::hint( WBWVC_Data::uses_database() ? __( 'Add and publish vehicles under Vehicle Specs first.', 'wbw-vehicle-comparison-tool' ) : __( 'Add and publish vehicles under Vehicle Compare first.', 'wbw-vehicle-comparison-tool' ) );
		}
		$default = (bool) $o['differences'];
		$diff    = $live ? self::get( 'vc_diff' ) : '';
		$s       = array(
			'ids'          => $ids,
			'max'          => $max,
			'dom'          => 'wbwvc-' . $n,
			'picker'       => $picker,
			'diff'         => in_array( $diff, array( '0', '1' ), true ) ? '1' === $diff : $default,
			'diff_default' => $default,
			'at'           => 0,
		);
		// The place that the next chosen vehicle takes. Below two vehicles that is always the next free one.
		if ( $live ) {
			$at = self::get( 'vc_at' );
			$at = ctype_digit( $at ) && strlen( $at ) < 3 ? (int) $at : 0;
			if ( $at >= 1 && $at <= min( $max, count( $ids ) + 1 ) ) {
				$s['at'] = $at;
			} elseif ( count( $ids ) < 2 ) {
				$s['at'] = count( $ids ) + 1;
			}
		}

		wp_enqueue_style( 'wbwvc' );
		wp_enqueue_script( 'wbwvc' );
		$title = 'none' === strtolower( $a['title'] ) ? '' : ( '' !== $a['title'] ? $a['title'] : $o['title'] );
		$text  = array(
			'copied'  => __( 'Link copied.', 'wbw-vehicle-comparison-tool' ),
			'copy'    => __( 'Copy this link:', 'wbw-vehicle-comparison-tool' ),
			'loading' => __( 'Loading…', 'wbw-vehicle-comparison-tool' ),
		);
		$out   = '<div class="wbwvc" id="' . esc_attr( $s['dom'] ) . '" style="' . esc_attr( self::style() ) . '" data-text="' . esc_attr( wp_json_encode( $text ) ) . '"><p class="wbwvc-sr" role="status"></p><div class="wbwvc-in">';
		if ( '' !== $title ) {
			$out .= '<h2 class="wbwvc-title">' . esc_html( $title ) . '</h2>';
		}
		$out .= self::slots( $s );
		if ( $s['at'] ) {
			$out .= self::picker( $s );
		}
		if ( count( $ids ) > 1 ) {
			$out .= self::table( $s );
		}
		return $out . '</div></div>';
	}

	/** The chosen vehicles, each with Replace and Remove, and one free place. */
	private static function slots( $s ) {
		$o    = WBWVC_Data::options();
		$ids  = $s['ids'];
		$have = count( $ids );
		$out  = '';
		if ( $s['picker'] ) {
			/* translators: 1: number of chosen vehicles, 2: highest number */
			$line = sprintf( __( '%1$d of %2$d vehicles chosen.', 'wbw-vehicle-comparison-tool' ), $have, $s['max'] );
			$out .= '<p class="wbwvc-count" tabindex="-1">' . esc_html( $line . ( $have < 2 ? ' ' . __( 'Choose at least two to compare them.', 'wbw-vehicle-comparison-tool' ) : '' ) ) . '</p>';
		}
		$free = $s['picker'] && $have < $s['max'];
		if ( ! $have ) {
			return $out;
		}
		$out .= '<ul class="wbwvc-slots" role="list" style="--n:' . (int) ( $have + ( $free ? 1 : 0 ) ) . '">';
		foreach ( $ids as $i => $id ) {
			$name = WBWVC_Data::title( $id );
			$url  = WBWVC_Data::link( $id );
			$out .= '<li class="wbwvc-slot' . ( $s['at'] === $i + 1 ? ' is-now' : '' ) . '">' . ( $o['pictures'] ? self::picture( $id, 'medium_large', '(max-width: 600px) 50vw, 300px' ) : '' );
			$out .= '<strong>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</strong>';
			if ( $s['picker'] ) {
				/* translators: %s: vehicle */
				$out .= '<span class="wbwvc-acts">' . self::link( self::step( $s, array( 'args' => array( 'vc_at' => $i + 1 ) ) ), __( 'Replace', 'wbw-vehicle-comparison-tool' ), '', sprintf( __( 'Replace %s', 'wbw-vehicle-comparison-tool' ), $name ) );
				/* translators: %s: vehicle */
				$out .= self::link( self::step( $s, array( 'ids' => array_values( array_diff( $ids, array( $id ) ) ) ) ), __( 'Remove', 'wbw-vehicle-comparison-tool' ), '', sprintf( __( 'Remove %s', 'wbw-vehicle-comparison-tool' ), $name ) ) . '</span>';
			}
			$out .= '</li>';
		}
		if ( $free ) {
			$out .= '<li class="wbwvc-slot wbwvc-free' . ( $s['at'] === $have + 1 ? ' is-now' : '' ) . '">' . ( $s['at'] === $have + 1 ? '<span>' . esc_html__( 'Choose a vehicle below', 'wbw-vehicle-comparison-tool' ) . '</span>' : self::link( self::step( $s, array( 'args' => array( 'vc_at' => $have + 1 ) ) ), __( '+ Add a vehicle', 'wbw-vehicle-comparison-tool' ) ) ) . '</li>';
		}
		return $out . '</ul>';
	}

	/* ------------------------------------------------------------ choosing */

	private static function picker( $s ) {
		$ids     = $s['ids'];
		$replace = $s['at'] <= count( $ids );
		$rows    = WBWVC_Data::facets();
		$q       = array(
			's'        => self::get( 'vc_s' ),
			'make'     => sanitize_title( self::get( 'vc_make' ) ),
			'model'    => self::get( 'vc_model' ),
			'year'     => preg_match( '/^\d{4}$/D', self::get( 'vc_year' ) ) ? self::get( 'vc_year' ) : '',
			'page'     => max( 1, min( 100000, (int) self::get( 'vc_page' ) ) ),
			'per_page' => self::PER_PAGE,
		);
		$id     = $s['dom'] . '-';
		$option = static function ( $value, $label, $on ) {
			return '<option value="' . esc_attr( $value ) . '"' . ( $on ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		};
		$select = static function ( $key, $label, $all, $options ) use ( $id ) {
			return '<div class="wbwvc-field"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id . $key ) . '" name="vc_' . esc_attr( $key ) . '"><option value="">' . esc_html( $all ) . '</option>' . $options . '</select></div>';
		};
		/* translators: %s: vehicle */
		$head = $replace ? sprintf( __( 'Replace %s', 'wbw-vehicle-comparison-tool' ), WBWVC_Data::title( $ids[ $s['at'] - 1 ] ) ) : __( 'Add a vehicle', 'wbw-vehicle-comparison-tool' );
		$out  = '<section class="wbwvc-picker" aria-labelledby="' . esc_attr( $id . 'pick' ) . '"><h3 id="' . esc_attr( $id . 'pick' ) . '" tabindex="-1">' . esc_html( $head ) . '</h3>';
		if ( count( $ids ) > 1 ) {
			$out .= self::link( self::step( $s ), __( 'Cancel', 'wbw-vehicle-comparison-tool' ), 'wbwvc-cancel' );
		}
		$json = array_map(
			static function ( $r ) {
				return array( $r[0], $r[2], $r[3] );
			},
			$rows
		);
		$action = self::address();
		$out   .= '<form class="wbwvc-form" method="get" role="search" action="' . esc_url( $action ) . '#' . esc_attr( $s['dom'] ) . '" data-rows="' . esc_attr( wp_json_encode( $json ) ) . '">';
		// Addresses such as ?page_id=12: a GET form drops the query of its action.
		$keep = array();
		wp_parse_str( (string) wp_parse_url( $action, PHP_URL_QUERY ), $keep );
		$keep['vc']    = $ids ? implode( '-', $ids ) : '0';
		$keep['vc_at'] = $s['at'];
		if ( $s['diff'] !== $s['diff_default'] ) {
			$keep['vc_diff'] = $s['diff'] ? '1' : '0';
		}
		foreach ( $keep as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
		}
		$out .= '<div class="wbwvc-field wbwvc-wide"><label for="' . esc_attr( $id . 's' ) . '">' . esc_html__( 'Search', 'wbw-vehicle-comparison-tool' ) . '</label><input type="search" id="' . esc_attr( $id . 's' ) . '" name="vc_s" value="' . esc_attr( $q['s'] ) . '" maxlength="100" autocomplete="off" placeholder="' . esc_attr__( 'Make, model or year', 'wbw-vehicle-comparison-tool' ) . '"></div>';

		$makes  = array();
		$models = array();
		$years  = array();
		foreach ( $rows as $r ) {
			$makes[ $r[0] ]           = $r[1];
			$models[ $r[0] ][ $r[2] ] = $r[2];
			$years[ $r[3] ]           = $r[3];
		}
		krsort( $years );
		$list = '';
		foreach ( $makes as $slug => $name ) {
			$list .= $option( $slug, $name, (string) $slug === $q['make'] );
		}
		$out .= $select( 'make', __( 'Make', 'wbw-vehicle-comparison-tool' ), __( 'All makes', 'wbw-vehicle-comparison-tool' ), $list );
		$list = '';
		$done = false;
		foreach ( $models as $slug => $names ) {
			$list .= '<optgroup label="' . esc_attr( $makes[ $slug ] ) . '">';
			foreach ( $names as $name ) {
				$on    = ! $done && '' !== $q['model'] && 0 === strcasecmp( (string) $name, $q['model'] ) && ( '' === $q['make'] || (string) $slug === $q['make'] );
				$done  = $done || $on;
				$list .= $option( $name, $name, $on );
			}
			$list .= '</optgroup>';
		}
		$out .= $select( 'model', __( 'Model', 'wbw-vehicle-comparison-tool' ), __( 'All models', 'wbw-vehicle-comparison-tool' ), $list );
		$list = '';
		foreach ( $years as $year ) {
			$list .= $option( $year, $year, (string) $year === $q['year'] );
		}
		$out .= $select( 'year', __( 'Year', 'wbw-vehicle-comparison-tool' ), __( 'All years', 'wbw-vehicle-comparison-tool' ), $list );
		$out .= '<div class="wbwvc-field wbwvc-go"><button type="submit">' . esc_html__( 'Search', 'wbw-vehicle-comparison-tool' ) . '</button></div></form>';
		return $out . '<div class="wbwvc-results">' . self::results( $s, $q ) . '</div></section>';
	}

	private static function results( $s, $q ) {
		$found = WBWVC_Data::query( $q );
		if ( ! $found->posts && $q['page'] > 1 ) {
			$q['page'] = 1;
			$found     = WBWVC_Data::query( $q );
		}
		$total = (int) $found->found_posts;
		/* translators: %s: number of vehicles */
		$out = '<p class="wbwvc-found">' . esc_html( sprintf( _n( '%s vehicle', '%s vehicles', $total, 'wbw-vehicle-comparison-tool' ), number_format_i18n( $total ) ) ) . '</p>';
		if ( ! $total ) {
			return $out . '<p class="wbwvc-none">' . esc_html__( 'No vehicle matches your search. Try fewer words or another year.', 'wbw-vehicle-comparison-tool' ) . '</p>';
		}
		$pictures = WBWVC_Data::options()['pictures'];
		$out     .= '<ul class="wbwvc-list" role="list">';
		foreach ( $found->posts as $p ) {
			$name = WBWVC_Data::title( $p->ID );
			$out .= '<li>' . ( $pictures ? self::picture( $p->ID, 'thumbnail', '72px' ) : '' ) . '<strong>' . esc_html( $name ) . '</strong>';
			if ( in_array( $p->ID, $s['ids'], true ) ) {
				$out .= '<span class="wbwvc-in-it">' . esc_html__( 'Chosen', 'wbw-vehicle-comparison-tool' ) . '</span>';
			} else {
				$ids                 = $s['ids'];
				$ids[ $s['at'] - 1 ] = $p->ID;
				/* translators: %s: vehicle */
				$out .= self::link( self::step( $s, array( 'ids' => $ids ) ), __( 'Choose', 'wbw-vehicle-comparison-tool' ), 'wbwvc-choose', sprintf( __( 'Choose %s', 'wbw-vehicle-comparison-tool' ), $name ) );
			}
			$out .= '</li>';
		}
		$out .= '</ul>';
		$max  = (int) $found->max_num_pages;
		if ( $max > 1 ) {
			$args = array( 'vc_at' => $s['at'] );
			foreach ( array( 's', 'make', 'model', 'year' ) as $key ) {
				if ( '' !== $q[ $key ] ) {
					$args[ 'vc_' . $key ] = rawurlencode( $q[ $key ] );
				}
			}
			$go = static function ( $page, $text ) use ( $s, $args ) {
				return self::link( self::step( $s, array( 'args' => $args + array( 'vc_page' => $page ) ) ), $text, 'wbwvc-turn' );
			};
			/* translators: 1: page, 2: number of pages */
			$out .= '<nav class="wbwvc-pages" aria-label="' . esc_attr__( 'Pages of vehicles', 'wbw-vehicle-comparison-tool' ) . '">' . ( $q['page'] > 1 ? $go( $q['page'] - 1, __( 'Previous', 'wbw-vehicle-comparison-tool' ) ) : '' ) . '<span>' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'wbw-vehicle-comparison-tool' ), $q['page'], $max ) ) . '</span>' . ( $q['page'] < $max ? $go( $q['page'] + 1, __( 'Next', 'wbw-vehicle-comparison-tool' ) ) : '' ) . '</nav>';
		}
		return $out;
	}

	/* ------------------------------------------------------------ table */

	private static function table( $s ) {
		$o      = WBWVC_Data::options();
		$ids    = $s['ids'];
		$groups = WBWVC_Data::compare( $ids );
		$names  = array_map( array( 'WBWVC_Data', 'title' ), $ids );
		$short  = array_map( array( 'WBWVC_Data', 'short' ), $ids );
		// The same model twice, for example from two years: the short name is not enough.
		$short = count( array_unique( $short ) ) < count( $short ) ? $names : $short;
		$all   = 0;
		$diffs = 0;
		$body  = '';
		$label = WBWVC_Data::groups();
		foreach ( $groups as $group => $rows ) {
			$html = '';
			foreach ( $rows as $row ) {
				++$all;
				$diffs += $row['diff'] ? 1 : 0;
				if ( $s['diff'] && ! $row['diff'] ) {
					continue;
				}
				$html .= '<tr' . ( $row['diff'] ? ' class="is-diff"' : '' ) . '><th scope="row">' . esc_html( $row['label'] ) . ( $row['diff'] ? '<span class="wbwvc-sr"> ' . esc_html__( '(different)', 'wbw-vehicle-comparison-tool' ) . '</span>' : '' ) . '</th>';
				foreach ( $row['cells'] as $i => $c ) {
					$best = isset( $row['best'][ $i ] );
					if ( true === $c ) {
						$text = '<span class="wbwvc-yes"><span aria-hidden="true">✓ </span>' . esc_html__( 'Yes', 'wbw-vehicle-comparison-tool' ) . '</span>';
					} elseif ( ! WBWVC_Data::filled( $c ) ) {
						$text = '<span class="wbwvc-no"><span aria-hidden="true">–</span><span class="wbwvc-sr">' . esc_html__( 'Not listed', 'wbw-vehicle-comparison-tool' ) . '</span></span>';
					} else {
						$text = esc_html( $c );
					}
					$html .= '<td' . ( $best ? ' class="is-best"' : '' ) . '>' . $text . ( $best ? ' <span class="wbwvc-mark">' . esc_html( $row['mark'] ) . '</span>' : '' ) . '</td>';
				}
				$html .= '</tr>';
			}
			if ( $html ) {
				$heads = '';
				foreach ( $short as $name ) {
					$heads .= '<td aria-hidden="true">' . esc_html( $name ) . '</td>';
				}
				$body .= '<tbody><tr class="wbwvc-group"><th scope="rowgroup">' . esc_html( isset( $label[ $group ] ) ? $label[ $group ] : $group ) . '</th>' . $heads . '</tr>' . $html . '</tbody>';
			}
		}
		$out = '<div class="wbwvc-bar">';
		if ( ! $all ) {
			$out .= '<p>' . esc_html__( 'There are no specifications for these vehicles yet.', 'wbw-vehicle-comparison-tool' ) . '</p></div>';
			return $out;
		}
		/* translators: 1: number of rows with a difference, 2: number of rows */
		$out .= '<p class="wbwvc-key">' . esc_html( sprintf( __( 'Differences: %1$d of %2$d specifications', 'wbw-vehicle-comparison-tool' ), $diffs, $all ) ) . '</p>';
		if ( $s['picker'] && $diffs && $diffs < $all ) {
			$out .= self::link( self::step( $s, array( 'diff' => ! $s['diff'], 'args' => $s['at'] && count( $ids ) > 1 ? array( 'vc_at' => $s['at'] ) : array() ) ), $s['diff'] ? __( 'Show all specifications', 'wbw-vehicle-comparison-tool' ) : __( 'Show only differences', 'wbw-vehicle-comparison-tool' ), 'wbwvc-btn wbwvc-diff' );
		}
		// Shown by compare.js: they do nothing without it.
		if ( $o['share'] && $s['picker'] ) {
			$out .= '<button type="button" class="wbwvc-btn" data-wbwvc-copy="' . esc_url( self::step( $s ) ) . '" hidden>' . esc_html__( 'Copy link', 'wbw-vehicle-comparison-tool' ) . '</button><button type="button" class="wbwvc-btn" data-wbwvc-share="' . esc_url( self::step( $s ) ) . '" data-title="' . esc_attr( implode( ' / ', $names ) ) . '" hidden>' . esc_html__( 'Share', 'wbw-vehicle-comparison-tool' ) . '</button>';
		}
		if ( $o['print'] ) {
			$out .= '<button type="button" class="wbwvc-btn" data-wbwvc-print hidden>' . esc_html__( 'Print', 'wbw-vehicle-comparison-tool' ) . '</button>';
		}
		$out .= '</div>';
		if ( ! $body ) {
			$out .= '<p class="wbwvc-none">' . esc_html__( 'All listed specifications are the same.', 'wbw-vehicle-comparison-tool' ) . '</p>';
		} else {
			$heads = '';
			foreach ( $names as $name ) {
				$heads .= '<th scope="col">' . esc_html( $name ) . '</th>';
			}
			$out .= '<div class="wbwvc-scroll" role="region" tabindex="0" aria-label="' . esc_attr__( 'Comparison table', 'wbw-vehicle-comparison-tool' ) . '"><table class="wbwvc-table wbwvc-n' . count( $ids ) . '"><thead><tr><th scope="col"><span class="wbwvc-sr">' . esc_html__( 'Specification', 'wbw-vehicle-comparison-tool' ) . '</span></th>' . $heads . '</tr></thead>' . $body . '</table></div>';
			if ( $diffs ) {
				$out .= '<p class="wbwvc-note"><i class="wbwvc-dot" aria-hidden="true"></i>' . esc_html__( 'This row is different, or not listed for every vehicle.', 'wbw-vehicle-comparison-tool' ) . '</p>';
			}
		}
		return $out . ( '' !== $o['note'] ? '<p class="wbwvc-note">' . esc_html( $o['note'] ) . '</p>' : '' );
	}

	/* ------------------------------------------------------------ vehicle pages */

	/** A link from a page of the WBW Vehicle Specification Database to the comparison. */
	public static function vehicle_page( $content ) {
		$page = (int) WBWVC_Data::options()['page'];
		$id   = get_the_ID();
		if ( ! $page || ! WBWVC_Data::uses_database() || ! is_singular( WBWVS_Data::TYPE ) || (int) get_queried_object_id() !== (int) $id || doing_filter( 'get_the_excerpt' ) || 'publish' !== get_post_status( $page ) || ! WBWVC_Data::available( $id ) ) {
			return $content;
		}
		wp_enqueue_style( 'wbwvc' );
		return $content . '<div class="wbwvc wbwvc-from" style="' . esc_attr( self::style() ) . '"><p><a class="wbwvc-btn" rel="nofollow" href="' . esc_url( add_query_arg( 'vc', $id, get_permalink( $page ) ) ) . '">' . esc_html__( 'Compare with other vehicles', 'wbw-vehicle-comparison-tool' ) . '</a></p></div>';
	}
}
