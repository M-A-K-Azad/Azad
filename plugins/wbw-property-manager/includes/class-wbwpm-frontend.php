<?php
/**
 * Front end: basic [wbw_property_list] grid, "WBW Property List" block and a
 * details table on single properties. WBW Property Listings / Details Pro
 * replace these with their richer versions when they are active.
 *
 * @package WBWPropertyManager
 */

defined( 'ABSPATH' ) || exit;

class WBWPM_Frontend {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 15 );
		add_filter( 'the_content', array( __CLASS__, 'single' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function register() {
		wp_register_style( 'wbwpm-front', WBWPM_URL . 'assets/front.css', array(), WBWPM_VERSION );
		if ( ! shortcode_exists( 'wbw_property_list' ) ) {
			add_shortcode( 'wbw_property_list', array( __CLASS__, 'shortcode' ) );
		}
		wp_register_script( 'wbwpm-block', WBWPM_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ), WBWPM_VERSION, true );
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'wbw/property-list' ) ) {
			register_block_type(
				'wbw/property-list',
				array(
					'api_version'     => 2,
					'editor_script'   => 'wbwpm-block',
					'style'           => 'wbwpm-front',
					'render_callback' => array( __CLASS__, 'render_block' ),
					'attributes'      => array(
						'layout'   => array( 'type' => 'string', 'default' => 'grid' ),
						'columns'  => array( 'type' => 'number', 'default' => 3 ),
						'per_page' => array( 'type' => 'number', 'default' => 6 ),
						'purpose'  => array( 'type' => 'string', 'default' => '' ),
						'type'     => array( 'type' => 'string', 'default' => '' ),
						'location' => array( 'type' => 'string', 'default' => '' ),
						'featured' => array( 'type' => 'boolean', 'default' => false ),
						'orderby'  => array( 'type' => 'string', 'default' => 'newest' ),
						'pagination' => array( 'type' => 'string', 'default' => 'numbers' ),
					),
				)
			);
		}
		$terms = array();
		foreach ( array( 'type', 'purpose', 'location' ) as $t ) {
			$list = get_terms( array( 'taxonomy' => 'wbw_property_' . $t, 'hide_empty' => false ) );
			$terms[ $t ] = array( array( 'label' => __( 'All', 'wbw-property-manager' ), 'value' => '' ) );
			if ( ! is_wp_error( $list ) ) {
				foreach ( $list as $term ) {
					$terms[ $t ][] = array( 'label' => $term->name, 'value' => $term->slug );
				}
			}
		}
		wp_localize_script(
			'wbwpm-block',
			'WBWPM_BLOCK',
			array(
				'terms'    => $terms,
				'listings' => defined( 'WBWPL_VERSION' ),
			)
		);
	}

	public static function assets() {
		if ( is_singular( WBWPM_Data::POST_TYPE ) || is_post_type_archive( WBWPM_Data::POST_TYPE ) ) {
			wp_enqueue_style( 'wbwpm-front' );
		}
		wp_add_inline_style( 'wbwpm-front', ':root{--wbw-accent:' . esc_attr( WBWPM_Data::opt( 'accent' ) ) . '}' );
	}

	public static function render_block( $atts ) {
		$atts['featured'] = ! empty( $atts['featured'] ) ? 'yes' : '';
		return do_shortcode( '[wbw_property_list ' . self::atts_string( $atts ) . ']' );
	}

	public static function atts_string( $atts ) {
		$out = array();
		foreach ( $atts as $k => $v ) {
			if ( is_scalar( $v ) && '' !== (string) $v ) {
				$out[] = sanitize_key( $k ) . '="' . esc_attr( $v ) . '"';
			}
		}
		return implode( ' ', $out );
	}

	/** Basic grid (WBW Property Listings replaces this shortcode with more layouts). */
	public static function shortcode( $atts ) {
		wp_enqueue_style( 'wbwpm-front' );
		$atts = shortcode_atts(
			array(
				'columns'  => WBWPM_Data::opt( 'columns' ),
				'per_page' => WBWPM_Data::opt( 'per_page' ),
				'type'     => '',
				'purpose'  => '',
				'status'   => '',
				'location' => '',
				'featured' => '',
				'verified' => '',
				'orderby'  => 'newest',
				'ids'      => '',
				'pagination' => 'numbers',
			),
			$atts,
			'wbw_property_list'
		);
		$page = max( 1, (int) ( $_GET['wbw_page'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$q    = new WP_Query( WBWPM_Data::build_query( array_merge( $atts, array( 'page' => $page ) ) ) );
		if ( ! $q->have_posts() ) {
			return '<p class="wbwpm-empty">' . esc_html__( 'No properties found.', 'wbw-property-manager' ) . '</p>';
		}
		$html = '<div class="wbwpm-grid" style="--wbw-cols:' . (int) max( 1, min( 4, (int) $atts['columns'] ) ) . '">';
		foreach ( $q->posts as $p ) {
			$html .= self::card( $p->ID );
		}
		$html .= '</div>';
		if ( 'none' !== $atts['pagination'] && $q->max_num_pages > 1 ) {
			$html .= '<nav class="wbwpm-pages">' . paginate_links(
				array(
					'base'    => esc_url_raw( add_query_arg( 'wbw_page', '%#%' ) ),
					'format'  => '',
					'current' => $page,
					'total'   => $q->max_num_pages,
				)
			) . '</nav>';
		}
		wp_reset_postdata();
		return $html;
	}

	public static function card( $id ) {
		$d = WBWPM_Data::get( $id );
		if ( ! $d ) {
			return '';
		}
		$facts = array();
		if ( '' !== (string) $d['bedrooms'] ) {
			$facts[] = sprintf( /* translators: %s: number */ _n( '%s Bed', '%s Beds', (int) $d['bedrooms'], 'wbw-property-manager' ), $d['bedrooms'] );
		}
		if ( '' !== (string) $d['bathrooms'] ) {
			$facts[] = sprintf( /* translators: %s: number */ _n( '%s Bath', '%s Baths', (int) $d['bathrooms'], 'wbw-property-manager' ), $d['bathrooms'] );
		}
		if ( '' !== (string) $d['size'] ) {
			$facts[] = WBWPM_Data::format_number( $d['size'] ) . ' ' . $d['size_unit'];
		}
		ob_start();
		?>
		<article class="wbwpm-card">
			<a class="wbwpm-card-img" href="<?php echo esc_url( $d['url'] ); ?>">
				<?php echo $d['image_id'] ? wp_get_attachment_image( $d['image_id'], 'medium_large', false, array( 'loading' => 'lazy' ) ) : '<span class="wbwpm-ph"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $d['purpose'] ) : ?><span class="wbwpm-badge"><?php echo esc_html( $d['purpose'] ); ?></span><?php endif; ?>
			</a>
			<div class="wbwpm-card-body">
				<?php if ( $d['price_html'] ) : ?><div class="wbwpm-price"><?php echo esc_html( $d['price_html'] ); ?></div><?php endif; ?>
				<h3 class="wbwpm-title"><a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['title'] ); ?></a></h3>
				<?php if ( $d['location'] ) : ?><p class="wbwpm-loc"><?php echo esc_html( $d['location'] ); ?></p><?php endif; ?>
				<?php if ( $facts ) : ?><p class="wbwpm-facts"><?php echo esc_html( implode( ' · ', $facts ) ); ?></p><?php endif; ?>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/** Gallery + details table under the description (only without Details Pro). */
	public static function single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( WBWPM_Data::POST_TYPE ) || ! in_the_loop() || ! is_main_query() || ! WBWPM_Data::opt( 'single_details' ) ) {
			return $content;
		}
		$d = WBWPM_Data::get( get_the_ID() );
		if ( ! $d ) {
			return $content;
		}
		$rows = array(
			__( 'Property ID', 'wbw-property-manager' ) => $d['code'],
			__( 'Price', 'wbw-property-manager' )       => $d['price_html'],
			__( 'Type', 'wbw-property-manager' )        => $d['type'],
			__( 'Purpose', 'wbw-property-manager' )     => $d['purpose'],
			__( 'Status', 'wbw-property-manager' )      => $d['status'],
			__( 'Location', 'wbw-property-manager' )    => $d['location'],
			__( 'Bedrooms', 'wbw-property-manager' )    => $d['bedrooms'],
			__( 'Bathrooms', 'wbw-property-manager' )   => $d['bathrooms'],
			__( 'Size', 'wbw-property-manager' )        => '' !== (string) $d['size'] ? WBWPM_Data::format_number( $d['size'] ) . ' ' . $d['size_unit'] : '',
			__( 'Land size', 'wbw-property-manager' )   => '' !== (string) $d['land_size'] ? WBWPM_Data::format_number( $d['land_size'], 2 ) . ' ' . $d['land_unit'] : '',
			__( 'Floors', 'wbw-property-manager' )      => $d['floors'],
			__( 'Year built', 'wbw-property-manager' )  => $d['year_built'],
			__( 'Parking', 'wbw-property-manager' )     => $d['parking'],
			__( 'Furnishing', 'wbw-property-manager' )  => $d['furnishing_label'],
		);
		$html = '';
		if ( count( $d['gallery_all'] ) > 1 ) {
			$html .= '<div class="wbwpm-gal">';
			foreach ( $d['gallery_all'] as $aid ) {
				$html .= '<a href="' . esc_url( (string) wp_get_attachment_image_url( $aid, 'full' ) ) . '">' . wp_get_attachment_image( $aid, 'medium', false, array( 'loading' => 'lazy' ) ) . '</a>';
			}
			$html .= '</div>';
		}
		$html .= '<table class="wbwpm-specs"><tbody>';
		foreach ( $rows as $label => $val ) {
			if ( '' !== (string) $val ) {
				$html .= '<tr><th>' . esc_html( $label ) . '</th><td>' . esc_html( $val ) . '</td></tr>';
			}
		}
		$html .= '</tbody></table>';
		if ( $d['amenity_terms'] ) {
			$html .= '<ul class="wbwpm-amen">';
			foreach ( $d['amenity_terms'] as $t ) {
				$html .= '<li>' . esc_html( $t->name ) . '</li>';
			}
			$html .= '</ul>';
		}
		if ( $d['agent_name'] || $d['agent_phone'] ) {
			$html .= '<p class="wbwpm-agent"><strong>' . esc_html( $d['agent_name'] ) . '</strong>';
			if ( $d['agent_phone'] ) {
				$html .= ' · <a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $d['agent_phone'] ) ) . '">' . esc_html( $d['agent_phone'] ) . '</a>';
			}
			if ( $d['agent_email'] ) {
				$html .= ' · <a href="mailto:' . esc_attr( antispambot( $d['agent_email'] ) ) . '">' . esc_html( antispambot( $d['agent_email'] ) ) . '</a>';
			}
			$html .= '</p>';
		}
		return '<div class="wbwpm-single">' . $content . $html . '</div>';
	}
}
