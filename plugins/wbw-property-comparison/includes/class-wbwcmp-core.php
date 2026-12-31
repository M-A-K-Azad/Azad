<?php
/**
 * Comparison: compare buttons, floating compare bar and the side-by-side compare table.
 *
 * @package WBWPropertyComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWCMP_Core {

	const OPTION = 'wbwcmp_settings';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'wbw_pl_card_actions', array( __CLASS__, 'card_button' ), 6, 2 );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details_button' ), 11, 2 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 31 );
		add_action( 'wp_footer', array( __CLASS__, 'bar' ) );
	}

	/* ------------------------------------------------------------ settings */

	/** Every row the table can show: key => label. */
	public static function rows() {
		return array(
			'price'          => __( 'Price', 'wbw-property-comparison' ),
			'price_per_unit' => __( 'Price per unit', 'wbw-property-comparison' ),
			'purpose'        => __( 'Listing for', 'wbw-property-comparison' ),
			'type'           => __( 'Type', 'wbw-property-comparison' ),
			'status'         => __( 'Status', 'wbw-property-comparison' ),
			'location'       => __( 'Location', 'wbw-property-comparison' ),
			'bedrooms'       => __( 'Bedrooms', 'wbw-property-comparison' ),
			'bathrooms'      => __( 'Bathrooms', 'wbw-property-comparison' ),
			'size'           => __( 'Size', 'wbw-property-comparison' ),
			'land_size'      => __( 'Land size', 'wbw-property-comparison' ),
			'floors'         => __( 'Total floors', 'wbw-property-comparison' ),
			'floor_no'       => __( 'Floor number', 'wbw-property-comparison' ),
			'year_built'     => __( 'Year built', 'wbw-property-comparison' ),
			'parking'        => __( 'Parking spaces', 'wbw-property-comparison' ),
			'furnishing'     => __( 'Furnishing', 'wbw-property-comparison' ),
			'facing'         => __( 'Facing', 'wbw-property-comparison' ),
			'ownership'      => __( 'Ownership', 'wbw-property-comparison' ),
			'verified'       => __( 'Verified', 'wbw-property-comparison' ),
			'code'           => __( 'Property ID', 'wbw-property-comparison' ),
			'amenities'      => __( 'Amenities', 'wbw-property-comparison' ),
			'agent'          => __( 'Agent', 'wbw-property-comparison' ),
		);
	}

	public static function defaults() {
		return array(
			'max'        => 4,
			'page'       => 0,
			'browse'     => 0,
			'rows'       => array( 'price', 'price_per_unit', 'purpose', 'type', 'status', 'location', 'bedrooms', 'bathrooms', 'size', 'land_size', 'year_built', 'parking', 'furnishing', 'facing', 'amenities', 'code' ),
			'on_cards'   => 1,
			'on_details' => 1,
			'bar'        => 1,
			'highlight'  => 1,
			'label'      => __( 'Compare', 'wbw-property-comparison' ),
			'accent'     => '#2563eb',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function page_url() {
		$o = self::options();
		return $o['page'] ? (string) get_permalink( (int) $o['page'] ) : '';
	}

	/* ------------------------------------------------------------ assets */

	public static function register_assets() {
		$o = self::options();
		wp_register_style( 'wbwcmp', WBWCMP_URL . 'assets/compare.css', array(), WBWCMP_VERSION );
		wp_add_inline_style( 'wbwcmp', ':root{--wbwcmp-accent:' . esc_attr( $o['accent'] ? $o['accent'] : '#2563eb' ) . '}' );
		wp_register_script( 'wbwcmp', WBWCMP_URL . 'assets/compare.js', array(), WBWCMP_VERSION, true );
		wp_localize_script(
			'wbwcmp',
			'WBWCMP',
			array(
				'max'  => max( 2, min( 4, (int) $o['max'] ) ),
				'page' => self::page_url(),
				'bar'  => (bool) $o['bar'],
				'i18n' => array(
					'add'     => $o['label'],
					'added'   => __( 'Added to compare', 'wbw-property-comparison' ),
					'on'      => __( 'Comparing', 'wbw-property-comparison' ),
					'addA11y' => __( 'Add to compare', 'wbw-property-comparison' ),
					'remA11y' => __( 'Remove from compare', 'wbw-property-comparison' ),
					/* translators: %d: maximum number of properties */
					'full'    => __( 'You can compare up to %d properties. Remove one first.', 'wbw-property-comparison' ),
					'need'    => __( 'Add one more property to compare.', 'wbw-property-comparison' ),
					'now'     => __( 'Compare now', 'wbw-property-comparison' ),
					'clear'   => __( 'Clear', 'wbw-property-comparison' ),
					'remove'  => __( 'Remove', 'wbw-property-comparison' ),
					'title'   => __( 'Compare properties', 'wbw-property-comparison' ),
					'noPage'  => __( 'The compare page has not been set up yet.', 'wbw-property-comparison' ),
					'copied'  => __( 'Link copied', 'wbw-property-comparison' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wbwcmp', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwcmp' );
		wp_enqueue_script( 'wbwcmp' );
	}

	/* ------------------------------------------------------------ buttons */

	private static function icon( $name = 'compare' ) {
		$p = array(
			'compare' => '<path d="M8 4v16M16 4v16M4 8h4M4 16h4M16 8h4M16 16h4"/>',
			'x'       => '<path d="M6 6l12 12M18 6L6 18"/>',
			'check'   => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
			'dash'    => '<path d="M7 12h10"/>',
			'plus'    => '<path d="M12 5v14M5 12h14"/>',
			'print'   => '<path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z"/>',
			'share'   => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>',
		);
		return '<svg class="wbwcmp-i" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $p[ $name ] ?? '' ) . '</svg>';
	}

	public static function is_property( $id ) {
		return $id && 'wbw_property' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	}

	public static function button( $id, $style = 'icon', $extra_class = '' ) {
		$id = absint( $id );
		if ( ! self::is_property( $id ) ) {
			return '';
		}
		self::enqueue();
		$o     = self::options();
		$thumb = get_the_post_thumbnail_url( $id, 'thumbnail' );
		$cls   = trim( 'wbwcmp-btn wbwcmp-' . ( 'text' === $style ? 'text' : 'icon' ) . ' ' . $extra_class );
		$h     = '<button type="button" class="' . esc_attr( $cls ) . '" data-wbwcmp="' . $id . '" data-title="' . esc_attr( get_the_title( $id ) ) . '" data-img="' . esc_url( (string) $thumb ) . '" aria-pressed="false" aria-label="' . esc_attr__( 'Add to compare', 'wbw-property-comparison' ) . '" title="' . esc_attr__( 'Add to compare', 'wbw-property-comparison' ) . '">' . self::icon();
		if ( 'text' === $style ) {
			$h .= '<span class="wbwcmp-label">' . esc_html( $o['label'] ) . '</span>';
		}
		return $h . '</button>';
	}

	public static function card_button( $id ) {
		if ( self::options()['on_cards'] ) {
			echo self::button( $id, 'icon', 'wbw-pl-ic' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function details_button( $html, $id ) {
		if ( ! self::options()['on_details'] ) {
			return $html;
		}
		$btn = self::button( $id, 'text', 'wbw-pd-tool' );
		if ( ! $btn ) {
			return $html;
		}
		if ( false !== strpos( $html, '<div class="wbw-pd-tools">' ) ) {
			return preg_replace( '/<div class="wbw-pd-tools">/', '<div class="wbw-pd-tools">' . addcslashes( $btn, '\\$' ), $html, 1 );
		}
		if ( false !== strpos( $html, '<p class="wbw-pd-meta">' ) ) {
			return preg_replace( '/<p class="wbw-pd-meta">/', '<div class="wbw-pd-tools">' . addcslashes( $btn, '\\$' ) . '</div><p class="wbw-pd-meta">', $html, 1 );
		}
		return $html;
	}

	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! self::options()['on_details'] || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return '<div class="wbwcmp-single">' . self::button( get_the_ID(), 'text' ) . '</div>' . $content;
	}

	/** Floating bar shell, filled by compare.js from the visitor's browser list. */
	public static function bar() {
		if ( ! wp_script_is( 'wbwcmp', 'enqueued' ) || ! self::options()['bar'] ) {
			return;
		}
		echo '<div class="wbwcmp-bar" data-wbwcmp-bar hidden role="region" aria-label="' . esc_attr__( 'Compare properties', 'wbw-property-comparison' ) . '"><div class="wbwcmp-bar-in"><strong class="wbwcmp-bar-t">' . esc_html__( 'Compare', 'wbw-property-comparison' ) . ' <span data-wbwcmp-n>0</span>/' . (int) max( 2, min( 4, (int) self::options()['max'] ) ) . '</strong><ul class="wbwcmp-bar-items" data-wbwcmp-items></ul><div class="wbwcmp-bar-acts"><button type="button" class="wbwcmp-bar-clear" data-wbwcmp-clear>' . esc_html__( 'Clear', 'wbw-property-comparison' ) . '</button><a class="wbwcmp-bar-go" data-wbwcmp-go href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Compare now', 'wbw-property-comparison' ) . '</a></div></div></div>';
	}

	/* ------------------------------------------------------------ shortcodes */

	public static function register() {
		add_shortcode( 'wbw_property_compare', array( __CLASS__, 'sc_table' ) );
		add_shortcode( 'wbw_compare_button', array( __CLASS__, 'sc_button' ) );
		wp_register_script( 'wbwcmp-block', WBWCMP_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWCMP_VERSION, true );
		register_block_type(
			'wbw/property-compare',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwcmp-block',
				'render_callback' => static function ( $a ) {
					return self::sc_table( array( 'ids' => $a['ids'] ?? '' ) );
				},
				'attributes'      => array( 'ids' => array( 'type' => 'string', 'default' => '' ) ),
			)
		);
	}

	public static function sc_button( $atts ) {
		$a = shortcode_atts(
			array(
				'id'    => 0,
				'style' => 'text',
			),
			$atts,
			'wbw_compare_button'
		);
		return self::button( $a['id'] ? absint( $a['id'] ) : get_the_ID(), $a['style'] );
	}

	private static function num( $n, $dec = null ) {
		return function_exists( 'wbw_pm_number' ) ? wbw_pm_number( $n, $dec ) : number_format_i18n( (float) $n, (int) $dec );
	}

	/** Cell value (HTML) and a number used to find the best value, per row. */
	private static function cell( $key, $d ) {
		$num  = null;
		$best = '';
		switch ( $key ) {
			case 'price':
				$v    = $d['price_html'] ? esc_html( $d['price_html'] ) : '';
				$num  = '' !== (string) $d['price'] && ! $d['price_label'] ? (float) $d['price'] : null;
				$best = 'min';
				break;
			case 'price_per_unit':
				$v = '';
				if ( (float) $d['price'] > 0 && (float) $d['size'] > 0 && ! $d['price_label'] ) {
					$o    = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array( 'currency' => '', 'currency_pos' => 'before' );
					$num  = (float) $d['price'] / (float) $d['size'];
					$amt  = self::num( $num );
					$v    = esc_html( ( 'after' === $o['currency_pos'] ? $amt . ' ' . $o['currency'] : $o['currency'] . ' ' . $amt ) . ' / ' . $d['size_unit'] );
					$best = 'min';
				}
				break;
			case 'purpose':
			case 'type':
			case 'status':
			case 'location':
				$v = esc_html( (string) $d[ $key ] );
				break;
			case 'bedrooms':
			case 'bathrooms':
			case 'parking':
			case 'floors':
				$v    = '' !== (string) $d[ $key ] ? esc_html( (string) $d[ $key ] ) : '';
				$num  = '' !== (string) $d[ $key ] ? (float) $d[ $key ] : null;
				$best = 'max';
				break;
			case 'size':
				$v    = '' !== (string) $d['size'] ? esc_html( self::num( $d['size'] ) . ' ' . $d['size_unit'] ) : '';
				$num  = '' !== (string) $d['size'] ? (float) $d['size'] : null;
				$best = 'max';
				break;
			case 'land_size':
				$v    = '' !== (string) $d['land_size'] ? esc_html( self::num( $d['land_size'], 2 ) . ' ' . $d['land_unit'] ) : '';
				$num  = '' !== (string) $d['land_size'] ? (float) $d['land_size'] : null;
				$best = 'max';
				break;
			case 'year_built':
				$v    = '' !== (string) $d['year_built'] ? esc_html( (string) $d['year_built'] ) : '';
				$num  = '' !== (string) $d['year_built'] ? (float) $d['year_built'] : null;
				$best = 'max';
				break;
			case 'furnishing':
				$v = esc_html( (string) $d['furnishing_label'] );
				break;
			case 'facing':
				$v = esc_html( ucwords( (string) $d['facing'], ' -' ) );
				break;
			case 'verified':
				$v = $d['verified'] ? '<span class="wbwcmp-yes">' . self::icon( 'check' ) . '<span class="screen-reader-text">' . esc_html__( 'Yes', 'wbw-property-comparison' ) . '</span></span>' : '<span class="wbwcmp-no">' . self::icon( 'dash' ) . '<span class="screen-reader-text">' . esc_html__( 'No', 'wbw-property-comparison' ) . '</span></span>';
				break;
			case 'agent':
				$v = esc_html( trim( $d['agent_name'] . ( $d['agent_phone'] ? ' · ' . $d['agent_phone'] : '' ) ) );
				break;
			default:
				$v = esc_html( (string) ( $d[ $key ] ?? '' ) );
		}
		return array( $v, $num, $best );
	}

	public static function sc_table( $atts ) {
		$a = shortcode_atts( array( 'ids' => '' ), $atts, 'wbw_property_compare' );
		self::enqueue();
		$o    = self::options();
		$max  = max( 2, min( 4, (int) $o['max'] ) );
		$raw  = $a['ids'] ? $a['ids'] : ( isset( $_GET['compare'] ) ? sanitize_text_field( wp_unslash( $_GET['compare'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$ids  = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $raw ) ), array( __CLASS__, 'is_property' ) ) ) ), 0, $max );
		$data = array_values( array_filter( function_exists( 'wbw_pm_get_property' ) ? array_map( 'wbw_pm_get_property', $ids ) : array() ) );

		$h = '<section class="wbwcmp alignwide" data-wbwcmp-page data-ids="' . esc_attr( implode( ',', $ids ) ) . '">';
		if ( count( $data ) < 2 ) {
			$browse = $o['browse'] ? get_permalink( (int) $o['browse'] ) : get_post_type_archive_link( 'wbw_property' );
			$h     .= '<div class="wbwcmp-empty">' . self::icon() . '<h3>' . esc_html__( 'Pick properties to compare', 'wbw-property-comparison' ) . '</h3><p>' . esc_html( sprintf( /* translators: %d: max properties */ __( 'Tap "Compare" on 2 to %d properties and they appear here side by side.', 'wbw-property-comparison' ), $max ) ) . '</p>' . ( $browse ? '<a class="wbwcmp-cta" href="' . esc_url( $browse ) . '">' . esc_html__( 'Browse properties', 'wbw-property-comparison' ) . '</a>' : '' ) . '</div></section>';
			return $h;
		}
		$rows = array_intersect( array_keys( self::rows() ), (array) $o['rows'] );
		$all  = self::rows();

		// Amenities: one row per amenity any property has.
		$amen = array();
		if ( in_array( 'amenities', $rows, true ) ) {
			foreach ( $data as $d ) {
				foreach ( (array) $d['amenity_terms'] as $t ) {
					$amen[ $t->slug ] = $t->name;
				}
			}
			asort( $amen );
		}

		$h .= '<div class="wbwcmp-tools"><label class="wbwcmp-diff"><input type="checkbox" data-wbwcmp-diff> ' . esc_html__( 'Show only differences', 'wbw-property-comparison' ) . '</label><span class="wbwcmp-tools-r"><button type="button" class="wbwcmp-tool" data-wbwcmp-share>' . self::icon( 'share' ) . esc_html__( 'Share', 'wbw-property-comparison' ) . '</button><button type="button" class="wbwcmp-tool" data-wbwcmp-print>' . self::icon( 'print' ) . esc_html__( 'Print', 'wbw-property-comparison' ) . '</button></span></div>';
		$h .= '<div class="wbwcmp-scroll" tabindex="0" role="region" aria-label="' . esc_attr__( 'Property comparison table', 'wbw-property-comparison' ) . '"><table class="wbwcmp-table" style="--wbwcmp-n:' . count( $data ) . '"><caption class="screen-reader-text">' . esc_html__( 'Property comparison', 'wbw-property-comparison' ) . '</caption><thead><tr><td class="wbwcmp-corner"></td>';
		foreach ( $data as $d ) {
			$img = $d['image_id'] ? wp_get_attachment_image( $d['image_id'], 'medium', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '<span class="wbwcmp-ph"></span>';
			$h  .= '<th scope="col" class="wbwcmp-head" data-id="' . (int) $d['id'] . '"><button type="button" class="wbwcmp-x" data-wbwcmp-remove="' . (int) $d['id'] . '" aria-label="' . esc_attr( sprintf( /* translators: %s: property title */ __( 'Remove %s from compare', 'wbw-property-comparison' ), $d['title'] ) ) . '">' . self::icon( 'x' ) . '</button><a class="wbwcmp-img" href="' . esc_url( $d['url'] ) . '" tabindex="-1">' . $img . '</a><a class="wbwcmp-title" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['title'] ) . '</a><a class="wbwcmp-view" href="' . esc_url( $d['url'] ) . '">' . esc_html__( 'View details', 'wbw-property-comparison' ) . '</a></th>';
		}
		if ( count( $data ) < $max ) {
			$browse = $o['browse'] ? get_permalink( (int) $o['browse'] ) : get_post_type_archive_link( 'wbw_property' );
			$h     .= '<th scope="col" class="wbwcmp-head wbwcmp-add"><a href="' . esc_url( (string) $browse ) . '">' . self::icon( 'plus' ) . '<span>' . esc_html__( 'Add property', 'wbw-property-comparison' ) . '</span></a></th>';
		}
		$h .= '</tr></thead><tbody>';
		foreach ( $rows as $key ) {
			if ( 'amenities' === $key ) {
				if ( ! $amen ) {
					continue;
				}
				$h .= '<tr class="wbwcmp-group"><th scope="rowgroup" colspan="' . ( count( $data ) + 1 + ( count( $data ) < $max ? 1 : 0 ) ) . '">' . esc_html( $all['amenities'] ) . '</th></tr>';
				foreach ( $amen as $slug => $name ) {
					$vals = array();
					$cells = '';
					foreach ( $data as $d ) {
						$has    = in_array( $slug, wp_list_pluck( (array) $d['amenity_terms'], 'slug' ), true );
						$vals[] = $has ? 1 : 0;
						$cells .= '<td>' . ( $has ? '<span class="wbwcmp-yes">' . self::icon( 'check' ) . '<span class="screen-reader-text">' . esc_html__( 'Yes', 'wbw-property-comparison' ) . '</span></span>' : '<span class="wbwcmp-no">' . self::icon( 'dash' ) . '<span class="screen-reader-text">' . esc_html__( 'No', 'wbw-property-comparison' ) . '</span></span>' ) . '</td>';
					}
					$same = count( array_unique( $vals ) ) === 1;
					$h   .= '<tr class="' . ( $same ? 'is-same' : 'is-diff' ) . '"><th scope="row">' . esc_html( $name ) . '</th>' . $cells . ( count( $data ) < $max ? '<td class="wbwcmp-add"></td>' : '' ) . '</tr>';
				}
				continue;
			}
			$cells = array();
			foreach ( $data as $d ) {
				$cells[] = self::cell( $key, $d );
			}
			$texts = wp_list_pluck( $cells, 0 );
			if ( ! array_filter( $texts, 'strlen' ) ) {
				continue; // Nobody has this value.
			}
			$best_val = null;
			$nums     = array_filter( wp_list_pluck( $cells, 1 ), static function ( $v ) { return null !== $v; } );
			if ( $o['highlight'] && count( $nums ) > 1 && count( array_unique( $nums ) ) > 1 ) {
				$dir      = array_values( array_filter( wp_list_pluck( $cells, 2 ) ) );
				$best_val = ( $dir && 'min' === $dir[0] ) ? min( $nums ) : max( $nums );
			}
			$same = count( array_unique( $texts ) ) === 1;
			$h   .= '<tr class="' . ( $same ? 'is-same' : 'is-diff' ) . '"><th scope="row">' . esc_html( $all[ $key ] ) . '</th>';
			foreach ( $cells as $c ) {
				$is_best = null !== $best_val && null !== $c[1] && (float) $c[1] === (float) $best_val;
				$h      .= '<td' . ( $is_best ? ' class="is-best"' : '' ) . '>' . ( '' !== $c[0] ? $c[0] : '<span class="wbwcmp-na">—</span>' ) . ( $is_best ? ' <span class="wbwcmp-best">' . esc_html__( 'Best', 'wbw-property-comparison' ) . '</span>' : '' ) . '</td>';
			}
			$h .= ( count( $data ) < $max ? '<td class="wbwcmp-add"></td>' : '' ) . '</tr>';
		}
		$h .= '</tbody></table></div>';
		if ( $o['highlight'] ) {
			$h .= '<p class="wbwcmp-legend"><span class="wbwcmp-best">' . esc_html__( 'Best', 'wbw-property-comparison' ) . '</span> ' . esc_html__( 'marks the lowest price, the newest building and the most space, rooms and parking.', 'wbw-property-comparison' ) . '</p>';
		}
		return $h . '</section>';
	}
}
