<?php
/**
 * Product filter, product search and lists of categories.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWEW_W_filter extends WBWEW_Widget {

	const KEY = 'filter';

	private static function kinds() {
		$l = array( 'cat' => __( 'Categories', 'wbw-woocommerce-widgets' ) );
		if ( taxonomy_exists( 'product_brand' ) ) {
			$l['brand'] = __( 'Brands', 'wbw-woocommerce-widgets' );
		}
		$l['tag'] = __( 'Tags', 'wbw-woocommerce-widgets' );
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			/* translators: %s: name of an attribute */
			$l[ 'a_' . $a->attribute_name ] = sprintf( __( 'Attribute: %s', 'wbw-woocommerce-widgets' ), $a->attribute_label );
		}
		return $l + array( 'price' => __( 'Price', 'wbw-woocommerce-widgets' ), 'rate' => __( 'Rating', 'wbw-woocommerce-widgets' ), 'state' => __( 'On sale, in stock', 'wbw-woocommerce-widgets' ), 'q' => __( 'Search', 'wbw-woocommerce-widgets' ), 'order' => __( 'Sort', 'wbw-woocommerce-widgets' ) );
	}

	protected function register_controls() {
		$this->open( 'f', __( 'Filters', 'wbw-woocommerce-widgets' ) );
		$r = new \Elementor\Repeater();
		$r->add_control( 'k', array( 'label' => __( 'Filter', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => self::kinds(), 'default' => 'cat' ) );
		$r->add_control( 'title', array( 'label' => __( 'Heading', 'wbw-woocommerce-widgets' ), 'type' => C::TEXT, 'default' => '', 'description' => __( 'Empty: the name of the filter.', 'wbw-woocommerce-widgets' ) ) );
		$no = array( 'k!' => array( 'price', 'rate', 'state', 'q', 'order' ) );
		$r->add_control( 'look', array( 'label' => __( 'Looks like', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( 'list' => __( 'List with check boxes', 'wbw-woocommerce-widgets' ), 'chips' => __( 'Buttons', 'wbw-woocommerce-widgets' ), 'color' => __( 'Colours', 'wbw-woocommerce-widgets' ), 'select' => __( 'Drop-down', 'wbw-woocommerce-widgets' ) ), 'default' => 'list', 'condition' => $no, 'description' => __( 'Colours come from WBW Variation Swatches, from WooCommerce, or are guessed by name.', 'wbw-woocommerce-widgets' ) ) );
		$r->add_control( 'max', array( 'label' => __( 'Show at first', 'wbw-woocommerce-widgets' ), 'type' => C::NUMBER, 'min' => 0, 'max' => 200, 'default' => 8, 'description' => __( 'The rest opens with “Show more”. 0: all.', 'wbw-woocommerce-widgets' ), 'condition' => $no ) );
		$r->add_control( 'shut', array( 'label' => __( 'Closed at first', 'wbw-woocommerce-widgets' ), 'type' => C::SWITCHER, 'default' => '' ) );
		$this->add_control( 'groups', array( 'label' => __( 'Filters', 'wbw-woocommerce-widgets' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => array( array( 'k' => 'cat' ), array( 'k' => 'price' ), array( 'k' => 'rate' ), array( 'k' => 'state' ) ), 'title_field' => '{{{ title || (' . wp_json_encode( self::kinds() ) . ')[k] }}}' ) );
		$this->yes( 'count', __( 'Number of products', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'hide0', __( 'Hide choices without products', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'chips', __( 'Show what is chosen above', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'apply', __( 'The list changes', 'wbw-woocommerce-widgets' ), array( 'now' => __( 'at once', 'wbw-woocommerce-widgets' ), 'button' => __( 'with a button', 'wbw-woocommerce-widgets' ) ), 'now' );
		$this->pick( 'look', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'v' => __( 'Below each other', 'wbw-woocommerce-widgets' ), 'h' => __( 'Beside each other', 'wbw-woocommerce-widgets' ) ), 'v' );
		$this->pick( 'panel', __( 'As a panel behind a button', 'wbw-woocommerce-widgets' ), array( 'phone' => __( 'On phones', 'wbw-woocommerce-widgets' ), 'tablet' => __( 'On phones and tablets', 'wbw-woocommerce-widgets' ), 'always' => __( 'Always', 'wbw-woocommerce-widgets' ), 'never' => __( 'Never', 'wbw-woocommerce-widgets' ) ), 'phone' );
		$this->text( 'open', __( 'Text of the button', 'wbw-woocommerce-widgets' ), __( 'Filter', 'wbw-woocommerce-widgets' ), array( 'panel!' => 'never' ) );
		$this->end_controls_section();

		$this->open( 's_f', __( 'Filter', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->color( 'c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-filter' );
		$this->typo( 't', '.wbwew-filter' );
		$this->back( 'b', '.wbwew-fbox' );
		$this->border( 'o', '.wbwew-fbox' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-fbox', 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-woocommerce-widgets' ), '.wbwew-fbox' );
		$this->end_controls_section();
		$this->text_style( 'h', __( 'Headings', 'wbw-woocommerce-widgets' ), '.wbwew-group>summary' );
		$this->button_style( 'btn', __( 'Buttons', 'wbw-woocommerce-widgets' ), '.wbwew-fopen|.wbwew-apply' );
	}

	/** Settings of the first list in the same document that is changed by filters. */
	private static function target( $elements ) {
		foreach ( $elements as $e ) {
			$type = $e['widgetType'] ?? '';
			if ( 0 === strpos( $type, 'wbwew_' ) && in_array( substr( $type, 6 ), array_keys( WBWEW_Options::widgets()['lists']['items'] ), true ) ) {
				$w = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $e );
				$s = $w ? $w->get_settings_for_display() : array();
				if ( $s && 'yes' === $s['listen'] && in_array( $s['layout'], array( 'grid', 'list', 'masonry' ), true ) ) {
					return $s;
				}
			}
			$in = empty( $e['elements'] ) ? null : self::target( $e['elements'] );
			if ( $in ) {
				return $in;
			}
		}
		return null;
	}

	/** Colour of a value of an attribute. */
	private static function colour( $t ) {
		foreach ( array( 'wbwsw_color', 'color', 'product_attribute_color' ) as $k ) {
			$c = sanitize_hex_color( (string) get_term_meta( $t->term_id, $k, true ) );
			if ( $c ) {
				return $c;
			}
		}
		if ( class_exists( 'WBWSW_Data' ) && method_exists( 'WBWSW_Data', 'guess' ) && WBWSW_Data::guess( $t->name ) ) {
			return WBWSW_Data::guess( $t->name );
		}
		$plain = array( 'black' => '#000000', 'white' => '#ffffff', 'red' => '#d62828', 'green' => '#2e8b3d', 'blue' => '#1d5fd1', 'yellow' => '#f7d038', 'orange' => '#f3802b', 'purple' => '#7b3fb5', 'pink' => '#f39ab9', 'brown' => '#7a4a2b', 'gray' => '#8a8d91', 'grey' => '#8a8d91', 'silver' => '#c0c4c8', 'gold' => '#d4a937', 'beige' => '#e8dcc3', 'navy' => '#14274e' );
		return $plain[ sanitize_title( $t->name ) ] ?? '';
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$doc  = \Elementor\Plugin::$instance->documents->get_current();
		$list = $doc ? self::target( $doc->get_elements_data() ) : null;
		if ( ! $list ) {
			self::note( __( 'There is no list on this page that the filter can change. Add “WBW Products Grid” and turn on “Changed by the Product Filter” under Layout.', 'wbw-woocommerce-widgets' ) );
			if ( ! WBWEW_Data::editing() ) {
				return;
			}
			$list = array( 'source' => is_product_taxonomy() ? 'current' : 'all' );
		}
		$req  = WBWEW_Data::request();
		$kept = array_diff_key( $req, array( 'order' => 1 ) );
		$id   = 'wbwew-f' . $this->get_id();
		$n    = 0;
		foreach ( $kept as $v ) {
			$n += is_array( $v ) ? count( $v ) : 1;
		}
		echo '<div class="wbwew wbwew-filter f-' . esc_attr( $s['look'] ) . ' p-' . esc_attr( $s['panel'] ) . '" data-filter="' . esc_attr( $this->get_id() ) . '" data-apply="' . esc_attr( $s['apply'] ) . '">';
		if ( 'never' !== $s['panel'] ) {
			echo '<button type="button" class="wbwew-fopen" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">' . WBWEW_Parts::icon( 'filter' ) . '<span>' . esc_html( $s['open'] ? $s['open'] : __( 'Filter', 'wbw-woocommerce-widgets' ) ) . '</span><b class="wbwew-fn"' . ( $n ? '' : ' hidden' ) . '>' . (int) $n . '</b></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<div class="wbwew-fbox" id="' . esc_attr( $id ) . '"><div class="wbwew-fhead"><strong>' . esc_html( $s['open'] ? $s['open'] : __( 'Filter', 'wbw-woocommerce-widgets' ) ) . '</strong><button type="button" class="wbwew-fclose" aria-label="' . esc_attr__( 'Close', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'close' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<form method="get" class="wbwew-form"><div class="wbwew-fbody">';
		$names = array( 'ww_min', 'ww_max', 'ww_rate', 'ww_stock', 'ww_sale', 'ww_q', 'ww_cat', 'ww_tag', 'ww_brand' );
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$names[] = 'ww_a_' . $a->attribute_name;
		}
		$shown = wp_list_pluck( (array) $s['groups'], 'k' );
		if ( in_array( 'order', $shown, true ) ) {
			$names[] = 'ww_order';
		}
		WBWEW_List::keep( $names );
		if ( 'yes' === $s['chips'] ) {
			self::chips( $kept );
		}
		echo '<div class="wbwew-groups">';
		foreach ( (array) $s['groups'] as $g ) {
			$this->group( $g, $s, $list, $req );
		}
		echo '</div>';
		$all   = WBWEW_Data::facts( WBWEW_Data::args( $list, $req ) );
		$found = (int) $all['n'];
		/* translators: %s: number of products */
		$label = sprintf( _n( 'Show %s product', 'Show %s products', $found, 'wbw-woocommerce-widgets' ), number_format_i18n( $found ) );
		if ( 'button' !== $s['apply'] ) {
			echo '<noscript><p><button type="submit" class="wbwew-apply">' . esc_html__( 'Apply', 'wbw-woocommerce-widgets' ) . '</button></p></noscript>';
		}
		echo '<div class="wbwew-ffoot"><button type="submit" class="wbwew-apply">' . esc_html( 'button' === $s['apply'] ? __( 'Apply', 'wbw-woocommerce-widgets' ) : $label ) . '</button></div></div></form></div></div>';
	}

	/** What is chosen, each with a link that takes it away. */
	private static function chips( $req ) {
		$out = '';
		$add = static function ( $label, $change ) use ( &$out ) {
			/* translators: %s: a chosen filter */
			$out .= '<a class="wbwew-chip" rel="nofollow" href="' . esc_url( WBWEW_List::link( $change ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove filter: %s', 'wbw-woocommerce-widgets' ), $label ) ) . '">' . esc_html( $label ) . '<span aria-hidden="true">×</span></a>';
		};
		$money = static function ( $v ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $v, array( 'decimals' => floor( $v ) == $v ? 0 : wc_get_price_decimals() ) ) ), ENT_QUOTES, 'UTF-8' ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		};
		foreach ( $req as $k => $v ) {
			$tax = WBWEW_Data::taxonomy( $k );
			if ( $tax ) {
				foreach ( $v as $slug ) {
					$t    = get_term_by( 'slug', $slug, $tax );
					$rest = array_diff( $v, array( $slug ) );
					$add( $t ? html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) : $slug, array( 'ww_' . $k => $rest ? implode( ',', array_map( 'rawurlencode', $rest ) ) : null ) );
				}
			} elseif ( 'min' === $k || 'max' === $k ) {
				/* translators: %s: price */
				$add( sprintf( 'min' === $k ? __( 'From %s', 'wbw-woocommerce-widgets' ) : __( 'To %s', 'wbw-woocommerce-widgets' ), $money( $v ) ), array( 'ww_' . $k => null ) );
			} elseif ( 'rate' === $k ) {
				/* translators: %s: number of stars */
				$add( sprintf( __( '%s stars or more', 'wbw-woocommerce-widgets' ), $v ), array( 'ww_rate' => null ) );
			} elseif ( 'q' === $k ) {
				$add( '“' . $v . '”', array( 'ww_q' => null ) );
			} else {
				$add( 'sale' === $k ? __( 'On sale', 'wbw-woocommerce-widgets' ) : __( 'In stock', 'wbw-woocommerce-widgets' ), array( 'ww_' . $k => null ) );
			}
		}
		if ( $out ) {
			$none = array();
			foreach ( array_keys( $req ) as $k ) {
				$none[ 'ww_' . $k ] = null;
			}
			echo '<div class="wbwew-chips">' . $out . '<a class="wbwew-clear" rel="nofollow" href="' . esc_url( WBWEW_List::link( $none ) ) . '">' . esc_html__( 'Clear all', 'wbw-woocommerce-widgets' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
	}

	private function group( $g, $s, $list, $req ) {
		$k     = $g['k'];
		$kinds = self::kinds();
		if ( ! isset( $kinds[ $k ] ) ) {
			return;
		}
		$tax  = WBWEW_Data::taxonomy( $k );
		$html = $tax ? $this->terms( $k, $tax, $g, $s, $list, $req ) : $this->other( $k, $s, $list, $req );
		if ( ! $html ) {
			return;
		}
		$title = '' !== (string) $g['title'] ? $g['title'] : ( 0 === strpos( $k, 'a_' ) ? wc_attribute_label( $tax ) : $kinds[ $k ] );
		$used  = isset( $req[ $k ] ) || ( 'price' === $k && ( isset( $req['min'] ) || isset( $req['max'] ) ) ) || ( 'state' === $k && ( isset( $req['sale'] ) || isset( $req['stock'] ) ) );
		echo '<details class="wbwew-group g-' . esc_attr( sanitize_html_class( $k ) ) . '" data-g="' . esc_attr( $g['_id'] ?? $k ) . '"' . ( 'yes' === $g['shut'] && ! $used ? '' : ' open' ) . '><summary>' . esc_html( $title ) . '</summary><div class="wbwew-gin" role="group" aria-label="' . esc_attr( $title ) . '">' . $html . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped below.
	}

	private function terms( $k, $tax, $g, $s, $list, $req ) {
		$n     = WBWEW_Data::counts( WBWEW_Data::args( $list, array_diff_key( $req, array( $k => 1 ) ) ), $tax );
		$on    = $req[ $k ] ?? array();
		$name  = 'ww_' . $k;
		$look  = $g['look'];
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		$tree = array();
		foreach ( $terms as $t ) {
			if ( ( 'yes' === $s['hide0'] && empty( $n[ $t->term_id ] ) && ! in_array( $t->slug, $on, true ) ) || ( 'product_cat' === $tax && (int) get_option( 'default_product_cat' ) === $t->term_id && empty( $n[ $t->term_id ] ) ) ) {
				continue;
			}
			$tree[ $t->parent ][] = $t;
		}
		$known = array();
		foreach ( $tree as $l ) {
			foreach ( $l as $t ) {
				$known[ $t->term_id ] = 1;
			}
		}
		$flat = array();
		$walk = static function ( $parent, $deep ) use ( &$walk, &$flat, $tree ) {
			foreach ( $tree[ $parent ] ?? array() as $t ) {
				$flat[] = array( $t, $deep );
				$walk( $t->term_id, $deep + 1 );
			}
		};
		foreach ( array_keys( $tree ) as $parent ) { // Also children whose parent is not in the list.
			if ( ! isset( $known[ $parent ] ) ) {
				$walk( $parent, 0 );
			}
		}
		if ( ! $flat ) {
			return '';
		}
		if ( 'select' === $look ) {
			$html = '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( get_taxonomy( $tax )->labels->singular_name ) . '"><option value="">' . esc_html__( 'All', 'wbw-woocommerce-widgets' ) . '</option>';
			foreach ( $flat as $x ) {
				$html .= '<option value="' . esc_attr( rawurldecode( $x[0]->slug ) ) . '"' . selected( in_array( $x[0]->slug, $on, true ), true, false ) . '>' . esc_html( str_repeat( '– ', $x[1] ) . html_entity_decode( $x[0]->name, ENT_QUOTES, 'UTF-8' ) . ( 'yes' === $s['count'] ? ' (' . number_format_i18n( $n[ $x[0]->term_id ] ?? 0 ) . ')' : '' ) ) . '</option>';
			}
			return $html . '</select>';
		}
		$max  = (int) $g['max'];
		$html = '<ul class="wbwew-opts o-' . esc_attr( $look ) . '">';
		$rest = 0;
		foreach ( $flat as $i => $x ) {
			list( $t, $deep ) = $x;
			$is     = in_array( $t->slug, $on, true );
			$hidden = $max && $i >= $max && ! $is;
			$rest  += $hidden ? 1 : 0;
			$num    = $n[ $t->term_id ] ?? 0;
			$dot    = '';
			if ( 'color' === $look ) {
				$c   = self::colour( $t );
				$dot = '<i class="wbwew-dot"' . ( $c ? ' style="background:' . esc_attr( $c ) . '"' : '' ) . '>' . ( $c ? '' : esc_html( mb_substr( $t->name, 0, 1 ) ) ) . '</i>';
			}
			$html .= '<li' . ( $hidden ? ' class="is-extra"' : '' ) . ( $deep ? ' style="--deep:' . (int) $deep . '"' : '' ) . '><label' . ( $num || $is ? '' : ' class="is-0"' ) . '><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( rawurldecode( $t->slug ) ) . '"' . checked( $is, true, false ) . '>' . $dot . '<span>' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</span>' . ( 'yes' === $s['count'] ? '<small>' . esc_html( number_format_i18n( $num ) ) . '</small>' : '' ) . '</label></li>';
		}
		/* translators: %s: number of further choices */
		return $html . '</ul>' . ( $rest ? '<button type="button" class="wbwew-all" aria-expanded="false">' . esc_html( sprintf( __( 'Show %s more', 'wbw-woocommerce-widgets' ), number_format_i18n( $rest ) ) ) . '</button>' : '' );
	}

	private function other( $k, $s, $list, $req ) {
		if ( 'price' === $k ) {
			$f  = WBWEW_Data::facts( WBWEW_Data::args( $list, array_diff_key( $req, array( 'min' => 1, 'max' => 1 ) ) ) );
			$lo = (int) floor( $f['lo'] );
			$hi = (int) ceil( $f['hi'] );
			if ( $hi <= $lo && ! isset( $req['min'] ) && ! isset( $req['max'] ) ) {
				return '';
			}
			$hi = max( $hi, $lo + 1 );
			$a  = isset( $req['min'] ) ? $req['min'] : '';
			$b  = isset( $req['max'] ) ? $req['max'] : '';
			$sy = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
			$r  = static function ( $class, $v, $label ) use ( $lo, $hi ) {
				return '<input type="range" class="' . $class . '" min="' . $lo . '" max="' . $hi . '" value="' . esc_attr( min( $hi, max( $lo, (float) $v ) ) ) . '" step="1" aria-label="' . esc_attr( $label ) . '">';
			};
			$i  = static function ( $name, $v, $hint, $label ) use ( $sy ) {
				return '<label><span>' . esc_html( $sy ) . '</span><input type="number" name="' . $name . '" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $hint ) . '" min="0" step="any" inputmode="decimal" aria-label="' . esc_attr( $label ) . '"></label>';
			};
			$la = __( 'Lowest price', 'wbw-woocommerce-widgets' );
			$lb = __( 'Highest price', 'wbw-woocommerce-widgets' );
			return '<div class="wbwew-range"><span class="wbwew-rail"><i></i></span>' . $r( 'r-lo', '' === $a ? $lo : $a, $la ) . $r( 'r-hi', '' === $b ? $hi : $b, $lb ) . '</div><div class="wbwew-from">' . $i( 'ww_min', $a, $lo, $la ) . '<span>–</span>' . $i( 'ww_max', $b, $hi, $lb ) . '</div>';
		}
		if ( 'rate' === $k ) {
			if ( ! wc_review_ratings_enabled() ) {
				return '';
			}
			$f    = WBWEW_Data::facts( WBWEW_Data::args( $list, array_diff_key( $req, array( 'rate' => 1 ) ) ) );
			$html = '';
			foreach ( array( 4, 3, 2, 1 ) as $r ) {
				$is = isset( $req['rate'] ) && (float) $r === $req['rate'];
				if ( ! $f[ 'r' . $r ] && ! $is && 'yes' === $s['hide0'] ) {
					continue;
				}
				/* translators: %s: number of stars */
				$html .= '<li><label><input type="radio" name="ww_rate" value="' . $r . '"' . checked( $is, true, false ) . '><span class="wbwew-stars" style="--r:' . ( $r * 20 ) . '%" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( sprintf( __( '%s stars or more', 'wbw-woocommerce-widgets' ), $r ) ) . '</span><span aria-hidden="true">+</span>' . ( 'yes' === $s['count'] ? '<small>' . esc_html( number_format_i18n( $f[ 'r' . $r ] ) ) . '</small>' : '' ) . '</label></li>';
			}
			return $html ? '<ul class="wbwew-opts o-list">' . $html . '</ul>' : '';
		}
		if ( 'state' === $k ) {
			$html = '';
			foreach ( array( 'sale' => __( 'On sale', 'wbw-woocommerce-widgets' ), 'stock' => __( 'In stock', 'wbw-woocommerce-widgets' ) ) as $x => $l ) {
				$f = WBWEW_Data::facts( WBWEW_Data::args( $list, array_diff_key( $req, array( $x => 1 ) ) ) );
				if ( ! $f[ $x ] && ! isset( $req[ $x ] ) && 'yes' === $s['hide0'] ) {
					continue;
				}
				$html .= '<li><label><input type="checkbox" name="ww_' . $x . '" value="1"' . checked( isset( $req[ $x ] ), true, false ) . '><span>' . esc_html( $l ) . '</span>' . ( 'yes' === $s['count'] ? '<small>' . esc_html( number_format_i18n( $f[ $x ] ) ) . '</small>' : '' ) . '</label></li>';
			}
			return $html ? '<ul class="wbwew-opts o-list">' . $html . '</ul>' : '';
		}
		if ( 'q' === $k ) {
			return '<input type="search" name="ww_q" value="' . esc_attr( $req['q'] ?? '' ) . '" placeholder="' . esc_attr__( 'Search in this list', 'wbw-woocommerce-widgets' ) . '" aria-label="' . esc_attr__( 'Search in this list', 'wbw-woocommerce-widgets' ) . '" maxlength="100">';
		}
		$html = '<select name="ww_order" aria-label="' . esc_attr__( 'Sort by', 'wbw-woocommerce-widgets' ) . '"><option value="">' . esc_html__( 'Fitting', 'wbw-woocommerce-widgets' ) . '</option>';
		foreach ( WBWEW_Data::orders() as $o => $l ) {
			$html .= 'menu' === $o ? '' : '<option value="' . esc_attr( $o ) . '"' . selected( $req['order'] ?? '', $o, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $html . '</select>';
	}
}

class WBWEW_W_search extends WBWEW_Widget {

	const KEY = 'search';

	protected function register_controls() {
		$this->open( 'c', __( 'Search', 'wbw-woocommerce-widgets' ) );
		$this->text( 'hint', __( 'Text in the field', 'wbw-woocommerce-widgets' ), __( 'Search products…', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'btn', __( 'Button', 'wbw-woocommerce-widgets' ), array( 'icon' => __( 'Icon', 'wbw-woocommerce-widgets' ), 'text' => __( 'Text', 'wbw-woocommerce-widgets' ), 'none' => __( 'None', 'wbw-woocommerce-widgets' ) ), 'icon' );
		$this->text( 'btn_text', __( 'Text of the button', 'wbw-woocommerce-widgets' ), __( 'Search', 'wbw-woocommerce-widgets' ), array( 'btn' => 'text' ) );
		$this->yes( 'cats', __( 'Choice of a category', 'wbw-woocommerce-widgets' ), '' );
		$this->yes( 'live', __( 'Products while typing', 'wbw-woocommerce-widgets' ) );
		$this->num( 'n', __( 'Number of products', 'wbw-woocommerce-widgets' ), 6, 1, 20, array( 'live' => 'yes' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Field', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->typo( 't', '.wbwew-search :is(input,select)' );
		$this->color( 'c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-search :is(input,select)' );
		$this->color( 'b', __( 'Background', 'wbw-woocommerce-widgets' ), '.wbwew-sbox', 'background' );
		$this->border( 'o', '.wbwew-sbox' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-sbox', 'border-radius', 60 );
		$this->size( 'h', __( 'Height', 'wbw-woocommerce-widgets' ), '.wbwew-sbox', 'min-height', 120 );
		$this->end_controls_section();
		$this->button_style( 'go', __( 'Button', 'wbw-woocommerce-widgets' ), '.wbwew-go', array( 'btn!' => 'none' ) );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$id  = 'wbwew-s' . $this->get_id() . wp_unique_id();
		$q   = is_search() && 'product' === get_query_var( 'post_type' ) ? get_search_query( false ) : '';
		$cat = is_product_category() ? get_queried_object()->slug : (string) get_query_var( 'product_cat' );
		echo '<div class="wbwew wbwew-search" data-n="' . ( 'yes' === $s['live'] ? (int) max( 1, $s['n'] ) : 0 ) . '"><form role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><div class="wbwew-sbox">';
		if ( 'yes' === $s['cats'] ) {
			echo '<select name="product_cat" aria-label="' . esc_attr__( 'Category', 'wbw-woocommerce-widgets' ) . '"><option value="">' . esc_html__( 'All categories', 'wbw-woocommerce-widgets' ) . '</option>';
			$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 100 ) );
			foreach ( is_array( $cats ) ? $cats : array() as $t ) {
				echo '<option value="' . esc_attr( rawurldecode( $t->slug ) ) . '" data-id="' . (int) $t->term_id . '"' . selected( $cat, $t->slug, false ) . '>' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
			}
			echo '</select>';
		}
		echo '<input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( $s['hint'] ) . '" aria-label="' . esc_attr( $s['hint'] ? $s['hint'] : __( 'Search products', 'wbw-woocommerce-widgets' ) ) . '" autocomplete="off" required' . ( 'yes' === $s['live'] ? ' role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="' . esc_attr( $id ) . '"' : '' ) . '>';
		echo '<input type="hidden" name="post_type" value="product">';
		if ( 'none' !== $s['btn'] ) {
			echo '<button type="submit" class="wbwew-go"' . ( 'icon' === $s['btn'] ? ' aria-label="' . esc_attr__( 'Search', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'search' ) : '>' . esc_html( $s['btn_text'] ) ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div></form>' . ( 'yes' === $s['live'] ? '<div class="wbwew-found" id="' . esc_attr( $id ) . '" role="listbox" aria-label="' . esc_attr__( 'Products', 'wbw-woocommerce-widgets' ) . '" hidden></div><p class="screen-reader-text" role="status"></p>' : '' ) . '</div>';
	}
}

abstract class WBWEW_Cats extends WBWEW_Widget {

	const LAYOUT = 'grid';

	protected function register_controls() {
		$swipe = 'carousel' === static::LAYOUT;
		$this->open( 'c', __( 'Categories', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'what', __( 'Show', 'wbw-woocommerce-widgets' ), array( 'top' => __( 'Main categories', 'wbw-woocommerce-widgets' ), 'all' => __( 'All categories', 'wbw-woocommerce-widgets' ), 'kids' => __( 'Below one category', 'wbw-woocommerce-widgets' ), 'here' => __( 'Below the category of the page', 'wbw-woocommerce-widgets' ), 'hand' => __( 'Chosen by hand', 'wbw-woocommerce-widgets' ) ), 'top' );
		$this->find( 'pick', __( 'Categories', 'wbw-woocommerce-widgets' ), 'cat', array( 'what' => 'hand' ) );
		$this->find( 'parent', __( 'Category', 'wbw-woocommerce-widgets' ), 'cat', array( 'what' => 'kids' ), false );
		$this->num( 'n', __( 'Number at most', 'wbw-woocommerce-widgets' ), 8, 1, 100 );
		$this->pick( 'by', __( 'Order', 'wbw-woocommerce-widgets' ), array( 'menu' => __( 'Order of the store', 'wbw-woocommerce-widgets' ), 'name' => __( 'Name', 'wbw-woocommerce-widgets' ), 'count' => __( 'Most products first', 'wbw-woocommerce-widgets' ) ), 'menu', array( 'what!' => 'hand' ) );
		$this->yes( 'empty', __( 'Also without products', 'wbw-woocommerce-widgets' ), '' );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-woocommerce-widgets' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 10, 'step' => 0.1, 'default' => 4, 'tablet_default' => 3, 'mobile_default' => 2, 'selectors' => array( '{{WRAPPER}}' => '--wbwew-cols: {{VALUE}};' ) ) );
		$this->size( 'gap', __( 'Space between', 'wbw-woocommerce-widgets' ), '', '--wbwew-gap', 80 );
		$this->pick( 'look', __( 'Design', 'wbw-woocommerce-widgets' ), array( 'below' => __( 'Name below the picture', 'wbw-woocommerce-widgets' ), 'over' => __( 'Name on the picture', 'wbw-woocommerce-widgets' ), 'round' => __( 'Round picture', 'wbw-woocommerce-widgets' ), 'side' => __( 'Small picture beside the name', 'wbw-woocommerce-widgets' ) ), 'over' );
		$this->yes( 'num', __( 'Number of products', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'tag', __( 'HTML tag of the name', 'wbw-woocommerce-widgets' ), self::tags(), 'h3' );
		if ( $swipe ) {
			$this->yes( 'arrows', __( 'Arrows', 'wbw-woocommerce-widgets' ) );
			$this->yes( 'dots', __( 'Dots', 'wbw-woocommerce-widgets' ) );
			$this->yes( 'loop', __( 'Begin again after the last one', 'wbw-woocommerce-widgets' ) );
			$this->num( 'auto', __( 'Moves by itself every … seconds', 'wbw-woocommerce-widgets' ), 0, 0, 60 );
		}
		$this->end_controls_section();
		$this->open( 's', __( 'Card', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape of the picture', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Default', 'wbw-woocommerce-widgets' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', '16/9' => '16:9' ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-ratio: {{VALUE}};' ), 'condition' => array( 'look!' => 'round' ) ) );
		$this->back( 'b', '.wbwew-cat' );
		$this->border( 'o', '.wbwew-cat' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-cat', 'border-radius', 60, array( 'look!' => 'round' ) );
		$this->shadow( 'sh', '.wbwew-cat' );
		$this->end_controls_section();
		$this->text_style( 'name', __( 'Name', 'wbw-woocommerce-widgets' ), '.wbwew-cname' );
		$this->text_style( 'cn', __( 'Number of products', 'wbw-woocommerce-widgets' ), '.wbwew-cnum', array( 'num' => 'yes' ) );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$args = array( 'taxonomy' => 'product_cat', 'hide_empty' => 'yes' !== $s['empty'], 'number' => max( 1, (int) $s['n'] ), 'exclude' => array_filter( array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( 'name' === $s['by'] ) {
			$args['orderby'] = 'name';
		} elseif ( 'count' === $s['by'] ) {
			$args['orderby'] = 'count';
			$args['order']   = 'DESC';
		} else {
			$args['orderby'] = 'menu_order';
		}
		if ( 'hand' === $s['what'] ) {
			$args = array( 'include' => array_filter( array_map( 'absint', (array) $s['pick'] ) ), 'orderby' => 'include', 'exclude' => array() ) + $args;
			if ( ! $args['include'] ) {
				self::note( __( 'Choose categories.', 'wbw-woocommerce-widgets' ) );
				return;
			}
		} elseif ( 'top' === $s['what'] ) {
			$args['parent'] = 0;
		} elseif ( 'kids' === $s['what'] ) {
			$args['parent'] = absint( is_array( $s['parent'] ) ? reset( $s['parent'] ) : $s['parent'] );
		} elseif ( 'here' === $s['what'] ) {
			$args['parent'] = is_product_category() ? get_queried_object_id() : 0;
		}
		$list = get_terms( $args );
		if ( ! is_array( $list ) || ! $list ) {
			self::note( __( 'No categories found, so visitors do not see this widget.', 'wbw-woocommerce-widgets' ) );
			return;
		}
		$swipe = 'carousel' === static::LAYOUT;
		$cfg   = $swipe ? wp_json_encode( array( 'loop' => 'yes' === $s['loop'], 'step' => 'page', 'auto' => (float) $s['auto'], 'dots' => 'yes' === $s['dots'] ) ) : '';
		$tag   = WBWEW_Parts::tag( $s['tag'] );
		echo '<div class="wbwew wbwew-cats l-' . esc_attr( static::LAYOUT ) . ' c-' . esc_attr( $s['look'] ) . ( $swipe ? ' wbwew-swipe a-side" role="region" aria-label="' . esc_attr__( 'Categories', 'wbw-woocommerce-widgets' ) . '" data-swipe="' . esc_attr( $cfg ) : '' ) . '">';
		if ( $swipe && 'yes' === $s['arrows'] && count( $list ) > 1 ) {
			echo '<div class="wbwew-arrows"><button type="button" class="wbwew-arrow is-prev" aria-label="' . esc_attr__( 'Back', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'prev' ) . '</button><button type="button" class="wbwew-arrow is-next" aria-label="' . esc_attr__( 'Next', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'next' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<ul class="wbwew-items"' . ( $swipe ? ' tabindex="0"' : '' ) . '>';
		foreach ( $list as $t ) {
			$img = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$pic = $img ? wp_get_attachment_image( $img, 'medium_large', false, array( 'class' => 'wbwew-img', 'alt' => '' ) ) : '';
			/* translators: %s: number of products */
			$num = 'yes' === $s['num'] ? '<span class="wbwew-cnum">' . esc_html( sprintf( _n( '%s product', '%s products', $t->count, 'wbw-woocommerce-widgets' ), number_format_i18n( $t->count ) ) ) . '</span>' : '';
			echo '<li class="wbwew-cat' . ( $pic ? '' : ' no-pic' ) . '"><a href="' . esc_url( get_term_link( $t ) ) . '"><span class="wbwew-pic">' . ( $pic ? $pic : '<b aria-hidden="true">' . esc_html( mb_substr( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 0, 1 ) ) . '</b>' ) . '</span><span class="wbwew-ctext"><' . $tag . ' class="wbwew-cname">' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</' . $tag . '>' . $num . '</span></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
		}
		echo '</ul></div>';
	}
}

class WBWEW_W_cats extends WBWEW_Cats {
	const KEY = 'cats';
}

class WBWEW_W_catcar extends WBWEW_Cats {
	const KEY    = 'catcar';
	const LAYOUT = 'carousel';
}
