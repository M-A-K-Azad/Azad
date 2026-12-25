<?php
/**
 * Structured data (JSON-LD) and breadcrumbs.
 *
 * RealEstateListing and RealEstateAgent are always ours (general SEO plugins do not make them).
 * Organization and BreadcrumbList are left to another SEO plugin when one is active, so nothing is doubled.
 *
 * @package WBWSEO
 */

defined( 'ABSPATH' ) || exit;

class WBWSEO_Schema {

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
		add_filter( 'the_content', array( __CLASS__, 'auto_crumbs' ), 99 );
	}

	/** ISO 4217 currency code for the price. */
	public static function currency() {
		$code = strtoupper( trim( (string) WBWSEO_Core::opt( 'currency_code' ) ) );
		if ( preg_match( '/^[A-Z]{3}$/', $code ) ) {
			return $code;
		}
		$sym = function_exists( 'wbw_pm_options' ) ? trim( (string) ( wbw_pm_options()['currency'] ?? '' ) ) : '';
		$map = array( '৳' => 'BDT', 'Tk' => 'BDT', 'TK' => 'BDT', '$' => 'USD', 'US$' => 'USD', '€' => 'EUR', '£' => 'GBP', '₹' => 'INR', 'Rs' => 'INR', 'AED' => 'AED', 'د.إ' => 'AED', 'SAR' => 'SAR', '﷼' => 'SAR', 'RM' => 'MYR', 'S$' => 'SGD', 'A$' => 'AUD', 'C$' => 'CAD', '¥' => 'JPY', '₦' => 'NGN', 'R' => 'ZAR', '₱' => 'PHP', '₨' => 'PKR', 'Rp' => 'IDR', '฿' => 'THB', '₺' => 'TRY' );
		if ( isset( $map[ $sym ] ) ) {
			return $map[ $sym ];
		}
		return preg_match( '/^[A-Za-z]{3}$/', $sym ) ? strtoupper( $sym ) : 'USD';
	}

	/* ------------------------------------------------------------ graph */

	public static function output() {
		$c = WBWSEO_Core::context();
		if ( ! $c || is_feed() ) {
			return;
		}
		$other = '' !== WBWSEO_Core::other_plugin();
		$graph = array();
		if ( 'property' === $c['type'] && WBWSEO_Core::opt( 'schema_listing' ) ) {
			$graph[] = self::listing( $c['id'] );
		}
		if ( in_array( $c['type'], array( 'agent', 'agency' ), true ) && WBWSEO_Core::opt( 'schema_agent' ) ) {
			$graph[] = 'agent' === $c['type'] ? self::agent( $c['id'] ) : self::agency( $c['id'] );
		}
		if ( ! $other && WBWSEO_Core::opt( 'schema_org' ) && self::organization() ) {
			$graph[] = self::organization();
		}
		if ( ! $other && WBWSEO_Core::opt( 'schema_crumbs' ) ) {
			$items = self::trail();
			if ( count( $items ) > 1 ) {
				$list = array();
				foreach ( $items as $i => $it ) {
					$row = array(
						'@type'    => 'ListItem',
						'position' => $i + 1,
						'name'     => $it['name'],
					);
					if ( ! empty( $it['url'] ) ) {
						$row['item'] = $it['url'];
					}
					$list[] = $row;
				}
				$graph[] = array(
					'@type'           => 'BreadcrumbList',
					'@id'             => WBWSEO_Core::canonical( $c ) . '#breadcrumb',
					'itemListElement' => $list,
				);
			}
		}
		$graph = array_values( array_filter( (array) apply_filters( 'wbwseo_schema_graph', $graph, $c ) ) );
		if ( ! $graph ) {
			return;
		}
		echo "\n" . '<script type="application/ld+json" class="wbwseo-schema">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}

	private static function clean( $a ) {
		foreach ( $a as $k => $v ) {
			if ( is_array( $v ) ) {
				$v       = self::clean( $v );
				$a[ $k ] = $v;
			}
			if ( null === $v || '' === $v || array() === $v ) {
				unset( $a[ $k ] );
			}
		}
		return $a;
	}

	/** Schema type of the home itself, from the property type. */
	private static function accommodation( $type_slug, $type_name ) {
		$s = strtolower( $type_slug . ' ' . $type_name );
		if ( preg_match( '/apartment|flat|condo|duplex|penthouse/', $s ) ) {
			return 'Apartment';
		}
		if ( preg_match( '/house|villa|bungalow|cottage|townhouse/', $s ) ) {
			return 'SingleFamilyResidence';
		}
		if ( preg_match( '/room|hostel|sublet|mess/', $s ) ) {
			return 'Room';
		}
		if ( preg_match( '/land|plot|commercial|office|shop|warehouse|factory|garage/', $s ) ) {
			return 'Place';
		}
		return 'Accommodation';
	}

	public static function listing( $id ) {
		if ( ! function_exists( 'wbw_pm_get_property' ) ) {
			return null;
		}
		$d = wbw_pm_get_property( $id );
		if ( ! $d ) {
			return null;
		}
		$url    = get_permalink( $id );
		$images = array();
		foreach ( array_slice( (array) ( $d['gallery_all'] ?? array( $d['image_id'] ) ), 0, 6 ) as $img ) {
			$src = $img ? wp_get_attachment_image_url( $img, 'large' ) : '';
			if ( $src ) {
				$images[] = $src;
			}
		}
		$terms = get_the_terms( $id, 'wbw_property_location' );
		$loc   = array();
		if ( $terms && ! is_wp_error( $terms ) ) {
			usort(
				$terms,
				static function ( $a, $b ) {
					return count( get_ancestors( $b->term_id, 'wbw_property_location' ) ) - count( get_ancestors( $a->term_id, 'wbw_property_location' ) );
				}
			);
			$loc[] = $terms[0]->name;
			foreach ( get_ancestors( $terms[0]->term_id, 'wbw_property_location' ) as $anc ) {
				$t = get_term( $anc );
				if ( $t && ! is_wp_error( $t ) ) {
					$loc[] = $t->name;
				}
			}
		}
		$address = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $d['address'] ?? '',
			'addressLocality' => $loc[0] ?? '',
			'addressRegion'   => count( $loc ) > 2 ? $loc[ count( $loc ) - 2 ] : '',
			'addressCountry'  => count( $loc ) > 1 ? end( $loc ) : WBWSEO_Core::opt( 'org_country' ),
			'postalCode'      => $d['zip'] ?? '',
		);
		$home  = array(
			'@type'                  => self::accommodation( $d['type_slug'] ?? '', $d['type'] ?? '' ),
			'name'                   => $d['title'],
			'address'                => $address,
			'numberOfBedrooms'       => $d['bedrooms'] ? (float) $d['bedrooms'] : null,
			'numberOfBathroomsTotal' => $d['bathrooms'] ? (float) $d['bathrooms'] : null,
			'floorSize'              => $d['size'] ? array(
				'@type'    => 'QuantitativeValue',
				'value'    => (float) $d['size'],
				'unitText' => $d['size_unit'],
			) : null,
			'yearBuilt'              => ! empty( $d['year_built'] ) ? (int) $d['year_built'] : null,
		);
		if ( 'Place' === $home['@type'] ) {
			unset( $home['numberOfBedrooms'], $home['numberOfBathroomsTotal'], $home['floorSize'], $home['yearBuilt'] );
		}
		if ( is_numeric( $d['lat'] ?? '' ) && is_numeric( $d['lng'] ?? '' ) && ( (float) $d['lat'] || (float) $d['lng'] ) ) {
			$home['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $d['lat'],
				'longitude' => (float) $d['lng'],
			);
		}
		$price = (float) get_post_meta( $id, '_wbw_price', true );
		$offer = null;
		if ( $price > 0 ) {
			$offer = array(
				'@type'         => 'Offer',
				'price'         => $price,
				'priceCurrency' => self::currency(),
				'availability'  => ! empty( $d['is_closed'] ) ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
				'url'           => $url,
			);
			$purpose = strtolower( (string) ( $d['purpose_slug'] ?? '' ) );
			if ( false !== strpos( $purpose, 'rent' ) || false !== strpos( $purpose, 'let' ) ) {
				$offer['businessFunction'] = 'http://purl.org/goodrelations/v1#LeaseOut';
			}
		}
		$agent   = null;
		$agentid = (int) get_post_meta( $id, '_wbw_agent_id', true );
		if ( $agentid && 'publish' === get_post_status( $agentid ) ) {
			$agent = array(
				'@type' => 'RealEstateAgent',
				'@id'   => get_permalink( $agentid ) . '#agent',
				'name'  => get_the_title( $agentid ),
				'url'   => get_permalink( $agentid ),
			);
		} elseif ( ! empty( $d['agent_name'] ) ) {
			$agent = array(
				'@type'     => 'RealEstateAgent',
				'name'      => $d['agent_name'],
				'telephone' => $d['agent_phone'] ?? '',
			);
		}
		$post = get_post( $id );
		$out  = array(
			'@type'         => 'RealEstateListing',
			'@id'           => $url . '#listing',
			'url'           => $url,
			'name'          => $d['title'],
			'description'   => WBWSEO_Core::trim_desc( $d['excerpt'] ?? '', 300 ),
			'image'         => $images,
			'datePosted'    => get_post_time( 'c', true, $post ),
			'dateModified'  => get_post_modified_time( 'c', true, $post ),
			'identifier'    => $d['code'] ?? '',
			'mainEntity'    => $home,
			'offers'        => $offer,
			'provider'      => $agent,
		);
		return self::clean( apply_filters( 'wbwseo_listing_schema', $out, $id, $d ) );
	}

	public static function agent( $id ) {
		$m   = static function ( $k ) use ( $id ) {
			return (string) get_post_meta( $id, '_wbwag_' . $k, true );
		};
		$url = get_permalink( $id );
		$img = get_the_post_thumbnail_url( $id, 'large' );
		$agency = (int) $m( 'agency' );
		$same   = array_values( array_filter( array( $m( 'website' ), $m( 'facebook' ), $m( 'linkedin' ) ) ) );
		$out    = array(
			'@type'       => 'RealEstateAgent',
			'@id'         => $url . '#agent',
			'name'        => get_the_title( $id ),
			'url'         => $url,
			'image'       => $img ? $img : '',
			'description' => WBWSEO_Core::trim_desc( get_post_field( 'post_excerpt', $id ) ? get_post_field( 'post_excerpt', $id ) : wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 300 ),
			'telephone'   => $m( 'phone' ),
			'email'       => $m( 'email' ),
			'jobTitle'    => $m( 'title' ),
			'knowsLanguage' => $m( 'languages' ) ? array_map( 'trim', explode( ',', $m( 'languages' ) ) ) : array(),
			'areaServed'  => $m( 'areas' ) ? array_map( 'trim', explode( ',', $m( 'areas' ) ) ) : array(),
			'sameAs'      => $same,
			'parentOrganization' => $agency && 'publish' === get_post_status( $agency ) ? array( '@type' => 'RealEstateAgent', '@id' => get_permalink( $agency ) . '#agency', 'name' => get_the_title( $agency ), 'url' => get_permalink( $agency ) ) : null,
		);
		return self::clean( apply_filters( 'wbwseo_agent_schema', $out, $id ) );
	}

	public static function agency( $id ) {
		$m   = static function ( $k ) use ( $id ) {
			return (string) get_post_meta( $id, '_wbwag_' . $k, true );
		};
		$url = get_permalink( $id );
		$img = get_the_post_thumbnail_url( $id, 'large' );
		$out = array(
			'@type'        => 'RealEstateAgent',
			'@id'          => $url . '#agency',
			'name'         => get_the_title( $id ),
			'url'          => $url,
			'logo'         => $img ? $img : '',
			'image'        => $img ? $img : '',
			'description'  => WBWSEO_Core::trim_desc( get_post_field( 'post_excerpt', $id ) ? get_post_field( 'post_excerpt', $id ) : wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 300 ),
			'telephone'    => $m( 'phone' ),
			'email'        => $m( 'email' ),
			'address'      => $m( 'address' ),
			'foundingDate' => $m( 'founded' ),
			'sameAs'       => array_values( array_filter( array( $m( 'website' ), $m( 'facebook' ) ) ) ),
		);
		return self::clean( apply_filters( 'wbwseo_agency_schema', $out, $id ) );
	}

	public static function organization() {
		$o    = WBWSEO_Core::options();
		$name = $o['org_name'] ? $o['org_name'] : get_bloginfo( 'name' );
		if ( ! $name ) {
			return null;
		}
		$logo = $o['org_logo'] ? wp_get_attachment_image_url( (int) $o['org_logo'], 'full' ) : '';
		if ( ! $logo && get_theme_mod( 'custom_logo' ) ) {
			$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		}
		$out = array(
			'@type'     => in_array( $o['org_type'], array( 'RealEstateAgent', 'Organization', 'LocalBusiness' ), true ) ? $o['org_type'] : 'Organization',
			'@id'       => home_url( '/#organization' ),
			'name'      => $name,
			'url'       => home_url( '/' ),
			'logo'      => $logo,
			'telephone' => $o['org_phone'],
			'email'     => $o['org_email'],
			'address'   => ( $o['org_address'] || $o['org_city'] ) ? array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $o['org_address'],
				'addressLocality' => $o['org_city'],
				'addressCountry'  => $o['org_country'],
			) : null,
			'sameAs'    => array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\s+/', (string) $o['org_social'] ) ) ) ) ),
		);
		if ( 'Organization' !== $out['@type'] && $logo ) {
			$out['image'] = $logo;
		}
		return self::clean( $out );
	}

	/* ------------------------------------------------------------ breadcrumbs */

	/** Breadcrumb trail for the current page: list of [name, url]. */
	public static function trail() {
		$c = WBWSEO_Core::context();
		if ( ! $c ) {
			return array();
		}
		$o     = WBWSEO_Core::options();
		$items = array( array( 'name' => $o['crumbs_home'] ? $o['crumbs_home'] : __( 'Home', 'wbw-real-estate-seo' ), 'url' => home_url( '/' ) ) );
		$arch  = get_post_type_archive_link( 'wbw_property' );
		$pto   = get_post_type_object( 'wbw_property' );
		$all   = array( 'name' => $pto ? $pto->labels->name : __( 'Properties', 'wbw-real-estate-seo' ), 'url' => $arch );
		$add_location = static function ( $term_id ) use ( &$items ) {
			foreach ( array_reverse( get_ancestors( $term_id, 'wbw_property_location' ) ) as $anc ) {
				$t = get_term( $anc );
				if ( $t && ! is_wp_error( $t ) ) {
					$items[] = array( 'name' => $t->name, 'url' => get_term_link( $t ) );
				}
			}
		};
		switch ( $c['type'] ) {
			case 'property':
				if ( $arch ) {
					$items[] = $all;
				}
				$terms = get_the_terms( $c['id'], 'wbw_property_location' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					usort(
						$terms,
						static function ( $a, $b ) {
							return count( get_ancestors( $b->term_id, 'wbw_property_location' ) ) - count( get_ancestors( $a->term_id, 'wbw_property_location' ) );
						}
					);
					$add_location( $terms[0]->term_id );
					$items[] = array( 'name' => $terms[0]->name, 'url' => get_term_link( $terms[0] ) );
				}
				$items[] = array( 'name' => get_the_title( $c['id'] ), 'url' => '' );
				break;
			case 'location':
			case 'term':
				if ( $arch ) {
					$items[] = $all;
				}
				$t = get_term( $c['id'] );
				if ( $t && ! is_wp_error( $t ) ) {
					if ( 'location' === $c['type'] ) {
						$add_location( $t->term_id );
					}
					$items[] = array( 'name' => $t->name, 'url' => '' );
				}
				break;
			case 'agent':
			case 'agency':
				$pt  = get_post_type_object( 'agent' === $c['type'] ? 'wbw_agent' : 'wbw_agency' );
				$lnk = get_post_type_archive_link( 'agent' === $c['type'] ? 'wbw_agent' : 'wbw_agency' );
				if ( $pt && $lnk ) {
					$items[] = array( 'name' => $pt->labels->name, 'url' => $lnk );
				}
				$items[] = array( 'name' => get_the_title( $c['id'] ), 'url' => '' );
				break;
			case 'archive':
				$items[] = array( 'name' => $all['name'], 'url' => '' );
				break;
		}
		foreach ( $items as $k => $it ) {
			if ( is_wp_error( $it['url'] ) ) {
				$items[ $k ]['url'] = '';
			}
		}
		return apply_filters( 'wbwseo_breadcrumbs', $items, $c );
	}

	public static function breadcrumbs_html() {
		$items = self::trail();
		if ( count( $items ) < 2 ) {
			return '';
		}
		$sep  = WBWSEO_Core::opt( 'crumbs_sep' );
		$html = '<nav class="wbwseo-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'wbw-real-estate-seo' ) . '"><ol>';
		$last = count( $items ) - 1;
		foreach ( $items as $i => $it ) {
			$html .= '<li>' . ( $i < $last && $it['url'] ? '<a href="' . esc_url( $it['url'] ) . '">' . esc_html( $it['name'] ) . '</a>' : '<span aria-current="page">' . esc_html( $it['name'] ) . '</span>' ) . ( $i < $last ? '<i aria-hidden="true">' . esc_html( $sep ) . '</i>' : '' ) . '</li>';
		}
		$html .= '</ol></nav>';
		$css   = '.wbwseo-crumbs{margin:0 0 14px;font-size:14px}.wbwseo-crumbs ol{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:4px 0}.wbwseo-crumbs li{display:inline-flex;align-items:center;color:#6b7280}.wbwseo-crumbs i{font-style:normal;margin:0 8px;opacity:.6}.wbwseo-crumbs a{color:inherit;text-decoration:none}.wbwseo-crumbs a:hover{color:#0e7c66;text-decoration:underline}.wbwseo-crumbs span{color:#111827;font-weight:600}';
		static $styled = false;
		if ( ! $styled ) {
			$styled = true;
			$html   = '<style>' . $css . '</style>' . $html;
		}
		return $html;
	}

	public static function breadcrumbs_shortcode() {
		return self::breadcrumbs_html();
	}

	/** Put the breadcrumbs above property and agent content when "automatic" is on. */
	public static function auto_crumbs( $content ) {
		if ( ! WBWSEO_Core::opt( 'crumbs_auto' ) || ! in_the_loop() || ! is_main_query() || ! is_singular( array( 'wbw_property', 'wbw_agent', 'wbw_agency' ) ) || has_shortcode( $content, 'wbw_breadcrumbs' ) ) {
			return $content;
		}
		if ( function_exists( 'yoast_breadcrumb' ) && current_theme_supports( 'yoast-seo-breadcrumbs' ) ) {
			return $content;
		}
		return self::breadcrumbs_html() . $content;
	}
}
