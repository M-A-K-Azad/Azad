<?php
/**
 * Category and tag filter, search filter and the filter panel.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWBW_Filter extends WBWBW_Widget {

	/** Settings of the first list in the same document that is changed by filters. */
	private static function look_for( $elements ) {
		static $lists = null;
		$lists = null === $lists ? array_keys( WBWBW_Options::widgets()['lists']['items'] ) : $lists;
		foreach ( $elements as $e ) {
			$type = $e['widgetType'] ?? '';
			if ( 0 === strpos( $type, 'wbwbw_' ) && in_array( substr( $type, 6 ), $lists, true ) ) {
				$w = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $e );
				$s = $w ? $w->get_settings_for_display() : array();
				if ( $s && 'yes' === $s['listen'] && ! in_array( $s['layout'], array( 'carousel', 'slider' ), true ) ) {
					return $s;
				}
			}
			$in = empty( $e['elements'] ) ? null : self::look_for( $e['elements'] );
			if ( $in ) {
				return $in;
			}
		}
		return null;
	}

	/** The list that is changed. Null for visitors when there is none. */
	protected static function target() {
		$doc  = \Elementor\Plugin::$instance->documents->get_current();
		$list = $doc ? self::look_for( $doc->get_elements_data() ) : null;
		if ( ! $list && WBWBW_Data::editing() ) {
			self::note( __( 'There is no list on this page that the filter can change. Add “WBW Post Grid” and turn on “Changed by the filters” under Layout.', 'wbw-post-grid' ) );
			$list = array( 'source' => 'all' );
		}
		return $list;
	}

	/** Terms that can be chosen, parents before their children: list of term, depth, number of posts. */
	protected static function terms( $k, $tax, $list, $req, $hide0, $only = array(), $not = array() ) {
		$n     = WBWBW_Data::counts( WBWBW_Data::args( $list, array_diff_key( $req, array( $k => 1 ) ) ), $tax );
		$on    = $req[ $k ] ?? array();
		$args  = array( 'taxonomy' => $tax, 'hide_empty' => true, 'exclude' => $not );
		$terms = get_terms( $only ? array( 'include' => $only, 'orderby' => 'include' ) + $args : $args );
		$tree  = array();
		$known = array();
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			if ( $hide0 && empty( $n[ $t->term_id ] ) && ! in_array( $t->slug, $on, true ) ) {
				continue;
			}
			$tree[ $only ? 0 : $t->parent ][] = $t;
			$known[ $t->term_id ]             = 1;
		}
		$flat = array();
		$walk = static function ( $parent, $deep ) use ( &$walk, &$flat, $tree, $n ) {
			foreach ( $tree[ $parent ] ?? array() as $t ) {
				$flat[] = array( $t, $deep, $n[ $t->term_id ] ?? 0 );
				if ( $parent !== $t->term_id ) {
					$walk( $t->term_id, $deep + 1 );
				}
			}
		};
		if ( $only ) {
			foreach ( $tree[0] ?? array() as $t ) {
				$flat[] = array( $t, 0, $n[ $t->term_id ] ?? 0 );
			}
			return $flat;
		}
		foreach ( array_keys( $tree ) as $parent ) { // Also children whose parent is not in the list.
			if ( ! isset( $known[ $parent ] ) ) {
				$walk( $parent, 0 );
			}
		}
		return $flat;
	}

	protected static function plain( $text ) {
		return html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	}

	protected static function joined( $slugs ) {
		return $slugs ? implode( ',', array_map( 'rawurlencode', array_map( 'rawurldecode', $slugs ) ) ) : null;
	}
}

/** One group as a row of links. They are real links, so they work without JavaScript too. */
abstract class WBWBW_Bar extends WBWBW_Filter {

	const TAX = 'category';

	protected function register_controls() {
		$this->open( 'c', __( 'Filter', 'wbw-post-grid' ) );
		$this->pick( 'tax', __( 'Group', 'wbw-post-grid' ), WBWBW_Data::taxonomies(), static::TAX );
		$this->find( 'only', __( 'Only these', 'wbw-post-grid' ), 'term', array(), true, __( 'Empty: all that have posts. The order in which you choose them is kept.', 'wbw-post-grid' ) );
		$this->find( 'not', __( 'Not these', 'wbw-post-grid' ), 'term', array( 'only' => array() ) );
		$this->pick( 'level', __( 'Levels', 'wbw-post-grid' ), array( '' => __( 'All', 'wbw-post-grid' ), 'top' => __( 'Only main categories', 'wbw-post-grid' ) ), 'category' === static::TAX ? 'top' : '', array( 'only' => array() ) );
		$this->num( 'max', __( 'Number at most', 'wbw-post-grid' ), 'category' === static::TAX ? 12 : 16, 1, 100 );
		$this->pick( 'look', __( 'Looks like', 'wbw-post-grid' ), array( 'pills' => __( 'Buttons', 'wbw-post-grid' ), 'tabs' => __( 'Tabs with line', 'wbw-post-grid' ), 'plain' => __( 'Text', 'wbw-post-grid' ), 'below' => __( 'List below each other', 'wbw-post-grid' ), 'select' => __( 'Drop-down', 'wbw-post-grid' ) ), 'pills' );
		$this->yes( 'all', __( 'With “All”', 'wbw-post-grid' ) );
		$this->text( 'all_text', __( 'Text for “All”', 'wbw-post-grid' ), __( 'All', 'wbw-post-grid' ), array( 'all' => 'yes' ) );
		$this->yes( 'multi', __( 'Several can be chosen', 'wbw-post-grid' ), 'post_tag' === static::TAX ? 'yes' : '', array( 'look!' => 'select' ) );
		$this->yes( 'count', __( 'Number of posts', 'wbw-post-grid' ), '' );
		$this->yes( 'hide0', __( 'Hide choices without posts', 'wbw-post-grid' ) );
		$this->yes( 'swipe', __( 'One row to swipe on phones', 'wbw-post-grid' ), 'yes', array( 'look' => array( 'pills', 'tabs', 'plain' ) ) );
		$this->end_controls_section();

		$sel = '.wbwbw-bar :is(a,select)';
		$this->open( 's', __( 'Filter', 'wbw-post-grid' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-post-grid' ), '', '--wbwbw-main' );
		$this->side( 'align', '.wbwbw-bar', '--wbwbw-side' );
		$this->typo( 't', $sel );
		$this->size( 'gap', __( 'Space between', 'wbw-post-grid' ), '.wbwbw-bar ul', 'gap', 60 );
		$this->color( 'c', __( 'Text', 'wbw-post-grid' ), $sel );
		$this->color( 'b', __( 'Background', 'wbw-post-grid' ), $sel, 'background-color' );
		$this->color( 'on_c', __( 'Text of the chosen one', 'wbw-post-grid' ), '.wbwbw-bar a[aria-current]' );
		$this->color( 'on_b', __( 'Background of the chosen one', 'wbw-post-grid' ), '.wbwbw-bar a[aria-current]', 'background-color' );
		$this->border( 'o', $sel );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), $sel, 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-post-grid' ), $sel );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! isset( WBWBW_Data::taxonomies()[ $s['tax'] ] ) ) {
			return;
		}
		$list = self::target();
		if ( ! $list ) {
			return;
		}
		$k    = WBWBW_Data::tax_key( $s['tax'] );
		$req  = WBWBW_Data::request();
		$on   = $req[ $k ] ?? array();
		$ids  = static function ( $v ) {
			return array_filter( array_map( 'absint', (array) $v ) );
		};
		$flat = self::terms( $k, $s['tax'], $list, $req, 'yes' === $s['hide0'], $ids( $s['only'] ), $ids( $s['not'] ) );
		if ( 'top' === $s['level'] && ! $ids( $s['only'] ) ) {
			$flat = array_filter(
				$flat,
				static function ( $x ) {
					return 0 === $x[1];
				}
			);
		}
		$flat = array_slice( $flat, 0, max( 1, (int) $s['max'] ) );
		if ( ! $flat ) {
			self::note( __( 'There is nothing to choose from here, so visitors do not see this filter.', 'wbw-post-grid' ) );
			if ( ! $on ) {
				echo '<div class="wbwbw wbwbw-bar" data-filter="' . esc_attr( $this->get_id() ) . '" hidden></div>';
				return;
			}
		}
		$name  = 'wbg_' . $k;
		$label = get_taxonomy( $s['tax'] )->labels->name;
		$num   = static function ( $n ) use ( $s ) {
			return 'yes' === $s['count'] ? $n : null;
		};
		$all   = '' !== (string) $s['all_text'] ? $s['all_text'] : __( 'All', 'wbw-post-grid' );
		if ( 'select' === $s['look'] ) {
			echo '<form method="get" class="wbwbw wbwbw-bar b-select" data-filter="' . esc_attr( $this->get_id() ) . '">';
			WBWBW_List::keep( array( $name ) );
			echo '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( $all ) . '</option>';
			foreach ( $flat as $x ) {
				echo '<option value="' . esc_attr( rawurldecode( $x[0]->slug ) ) . '"' . selected( in_array( $x[0]->slug, $on, true ), true, false ) . '>' . esc_html( str_repeat( '– ', $x[1] ) . self::plain( $x[0]->name ) . ( null !== $num( $x[2] ) ? ' (' . number_format_i18n( $x[2] ) . ')' : '' ) ) . '</option>';
			}
			echo '</select><noscript><button>' . esc_html__( 'Apply', 'wbw-post-grid' ) . '</button></noscript></form>';
			return;
		}
		echo '<nav class="wbwbw wbwbw-bar b-' . esc_attr( $s['look'] ) . ( 'yes' === $s['swipe'] ? ' is-swipe' : '' ) . '" data-filter="' . esc_attr( $this->get_id() ) . '" aria-label="' . esc_attr( $label ) . '"><ul>';
		if ( 'yes' === $s['all'] ) {
			echo '<li><a rel="nofollow" href="' . esc_url( WBWBW_List::link( array( $name => null ) ) ) . '"' . ( $on ? '' : ' aria-current="true"' ) . '>' . esc_html( $all ) . '</a></li>';
		}
		foreach ( $flat as $x ) {
			$slug = $x[0]->slug;
			$is   = in_array( $slug, $on, true );
			$new  = $is ? array_diff( $on, array( $slug ) ) : ( 'yes' === $s['multi'] ? array_merge( $on, array( $slug ) ) : array( $slug ) );
			$new  = $is && 'yes' !== $s['multi'] ? array() : $new;
			echo '<li' . ( $x[1] ? ' style="--deep:' . (int) $x[1] . '"' : '' ) . '><a rel="nofollow" href="' . esc_url( WBWBW_List::link( array( $name => self::joined( $new ) ) ) ) . '"' . ( $is ? ' aria-current="true"' : '' ) . '>' . esc_html( self::plain( $x[0]->name ) ) . ( null !== $num( $x[2] ) ? ' <small>' . esc_html( number_format_i18n( $x[2] ) ) . '</small>' : '' ) . '</a></li>';
		}
		echo '</ul></nav>';
	}
}

class WBWBW_W_fcat extends WBWBW_Bar {
	const KEY = 'fcat';
	const TAX = 'category';
}

class WBWBW_W_ftag extends WBWBW_Bar {
	const KEY = 'ftag';
	const TAX = 'post_tag';
}

class WBWBW_W_fsearch extends WBWBW_Filter {

	const KEY = 'fsearch';

	protected function register_controls() {
		$this->open( 'c', __( 'Search', 'wbw-post-grid' ) );
		$this->text( 'hint', __( 'Text in the field', 'wbw-post-grid' ), __( 'Search in the posts…', 'wbw-post-grid' ) );
		$this->pick( 'btn', __( 'Button', 'wbw-post-grid' ), array( 'icon' => __( 'Icon', 'wbw-post-grid' ), 'text' => __( 'Text', 'wbw-post-grid' ), 'none' => __( 'None', 'wbw-post-grid' ) ), 'icon' );
		$this->text( 'btn_text', __( 'Text of the button', 'wbw-post-grid' ), __( 'Search', 'wbw-post-grid' ), array( 'btn' => 'text' ) );
		$this->yes( 'live', __( 'The list changes while typing', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Field', 'wbw-post-grid' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-post-grid' ), '', '--wbwbw-main' );
		$this->typo( 't', '.wbwbw-sbox input' );
		$this->color( 'c', __( 'Text', 'wbw-post-grid' ), '.wbwbw-sbox input' );
		$this->color( 'b', __( 'Background', 'wbw-post-grid' ), '.wbwbw-sbox', 'background' );
		$this->border( 'o', '.wbwbw-sbox' );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), '.wbwbw-sbox', 'border-radius', 60 );
		$this->size( 'h', __( 'Height', 'wbw-post-grid' ), '.wbwbw-sbox', 'min-height', 120 );
		$this->end_controls_section();
		$this->button_style( 'go', __( 'Button', 'wbw-post-grid' ), '.wbwbw-find', array( 'btn!' => 'none' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! self::target() ) {
			return;
		}
		echo '<form role="search" method="get" class="wbwbw wbwbw-search" data-now="' . ( 'yes' === $s['live'] ? 1 : 0 ) . '">';
		WBWBW_List::keep( array( 'wbg_q' ) );
		echo '<div class="wbwbw-sbox"><input type="search" name="wbg_q" value="' . esc_attr( WBWBW_Data::request()['q'] ?? '' ) . '" placeholder="' . esc_attr( $s['hint'] ) . '" aria-label="' . esc_attr( $s['hint'] ? $s['hint'] : __( 'Search in the posts', 'wbw-post-grid' ) ) . '" maxlength="100" autocomplete="off">';
		if ( 'none' !== $s['btn'] ) {
			echo '<button type="submit" class="wbwbw-find"' . ( 'icon' === $s['btn'] ? ' aria-label="' . esc_attr__( 'Search', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'search' ) : '>' . esc_html( $s['btn_text'] ) ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div></form>';
	}
}

class WBWBW_W_filter extends WBWBW_Filter {

	const KEY = 'filter';

	private static function kinds() {
		$l = array();
		foreach ( WBWBW_Data::taxonomies() as $t => $label ) {
			$l[ WBWBW_Data::tax_key( $t ) ] = $label;
		}
		return $l + array( 'author' => __( 'Author', 'wbw-post-grid' ), 'month' => __( 'Month', 'wbw-post-grid' ), 'q' => __( 'Search', 'wbw-post-grid' ), 'order' => __( 'Sort', 'wbw-post-grid' ) );
	}

	protected function register_controls() {
		$this->open( 'f', __( 'Filters', 'wbw-post-grid' ) );
		$r = new \Elementor\Repeater();
		$r->add_control( 'k', array( 'label' => __( 'Filter', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => self::kinds(), 'default' => 'cat' ) );
		$r->add_control( 'title', array( 'label' => __( 'Heading', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '', 'description' => __( 'Empty: the name of the filter.', 'wbw-post-grid' ) ) );
		$no = array( 'k!' => array( 'month', 'q', 'order' ) );
		$r->add_control( 'look', array( 'label' => __( 'Looks like', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( 'list' => __( 'List with check boxes', 'wbw-post-grid' ), 'chips' => __( 'Buttons', 'wbw-post-grid' ), 'select' => __( 'Drop-down', 'wbw-post-grid' ) ), 'default' => 'list', 'condition' => $no ) );
		$r->add_control( 'max', array( 'label' => __( 'Show at first', 'wbw-post-grid' ), 'type' => C::NUMBER, 'min' => 0, 'max' => 200, 'default' => 8, 'description' => __( 'The rest opens with “Show more”. 0: all.', 'wbw-post-grid' ), 'condition' => $no ) );
		$r->add_control( 'shut', array( 'label' => __( 'Closed at first', 'wbw-post-grid' ), 'type' => C::SWITCHER, 'default' => '' ) );
		$this->add_control( 'groups', array( 'label' => __( 'Filters', 'wbw-post-grid' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => array( array( 'k' => 'q' ), array( 'k' => 'cat' ), array( 'k' => 'tag', 'look' => 'chips' ), array( 'k' => 'author' ), array( 'k' => 'month' ) ), 'title_field' => '{{{ title || (' . wp_json_encode( self::kinds() ) . ')[k] }}}' ) );
		$this->yes( 'count', __( 'Number of posts', 'wbw-post-grid' ) );
		$this->yes( 'hide0', __( 'Hide choices without posts', 'wbw-post-grid' ) );
		$this->yes( 'chips', __( 'Show what is chosen above', 'wbw-post-grid' ) );
		$this->pick( 'apply', __( 'The list changes', 'wbw-post-grid' ), array( 'now' => __( 'at once', 'wbw-post-grid' ), 'button' => __( 'with a button', 'wbw-post-grid' ) ), 'now' );
		$this->pick( 'look', __( 'Layout', 'wbw-post-grid' ), array( 'v' => __( 'Below each other', 'wbw-post-grid' ), 'h' => __( 'Beside each other', 'wbw-post-grid' ) ), 'v' );
		$this->pick( 'panel', __( 'As a panel behind a button', 'wbw-post-grid' ), array( 'phone' => __( 'On phones', 'wbw-post-grid' ), 'tablet' => __( 'On phones and tablets', 'wbw-post-grid' ), 'always' => __( 'Always', 'wbw-post-grid' ), 'never' => __( 'Never', 'wbw-post-grid' ) ), 'phone' );
		$this->text( 'open', __( 'Text of the button', 'wbw-post-grid' ), __( 'Filter', 'wbw-post-grid' ), array( 'panel!' => 'never' ) );
		$this->end_controls_section();

		$this->open( 's_f', __( 'Filter', 'wbw-post-grid' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-post-grid' ), '', '--wbwbw-main' );
		$this->color( 'c', __( 'Text', 'wbw-post-grid' ), '.wbwbw-filter' );
		$this->typo( 't', '.wbwbw-filter' );
		$this->back( 'b', '.wbwbw-fbox' );
		$this->border( 'o', '.wbwbw-fbox' );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), '.wbwbw-fbox', 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-post-grid' ), '.wbwbw-fbox' );
		$this->end_controls_section();
		$this->text_style( 'h', __( 'Headings', 'wbw-post-grid' ), '.wbwbw-group>summary' );
		$this->button_style( 'btn', __( 'Buttons', 'wbw-post-grid' ), '.wbwbw-fopen|.wbwbw-apply' );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$list = self::target();
		if ( ! $list ) {
			return;
		}
		$req  = WBWBW_Data::request();
		$kept = array_diff_key( $req, array( 'order' => 1 ) );
		$id   = 'wbwbw-f' . $this->get_id();
		$n    = 0;
		foreach ( $kept as $v ) {
			$n += is_array( $v ) ? count( $v ) : 1;
		}
		$name = $s['open'] ? $s['open'] : __( 'Filter', 'wbw-post-grid' );
		echo '<div class="wbwbw wbwbw-filter f-' . esc_attr( $s['look'] ) . ' p-' . esc_attr( $s['panel'] ) . '" data-filter="' . esc_attr( $this->get_id() ) . '" data-apply="' . esc_attr( $s['apply'] ) . '">';
		if ( 'never' !== $s['panel'] ) {
			echo '<button type="button" class="wbwbw-fopen" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">' . WBWBW_Parts::icon( 'filter' ) . '<span>' . esc_html( $name ) . '</span><b class="wbwbw-fn"' . ( $n ? '' : ' hidden' ) . '>' . (int) $n . '</b></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<div class="wbwbw-fbox" id="' . esc_attr( $id ) . '"><div class="wbwbw-fhead"><strong>' . esc_html( $name ) . '</strong><button type="button" class="wbwbw-fclose" aria-label="' . esc_attr__( 'Close', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'close' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<form method="get" class="wbwbw-form"><div class="wbwbw-fbody">';
		$names = array();
		foreach ( wp_list_pluck( (array) $s['groups'], 'k' ) as $k ) {
			$names[] = 'wbg_' . $k;
		}
		WBWBW_List::keep( $names );
		if ( 'yes' === $s['chips'] ) {
			self::chips( $kept );
		}
		echo '<div class="wbwbw-groups">';
		foreach ( (array) $s['groups'] as $g ) {
			$this->group( $g, $s, $list, $req );
		}
		echo '</div>';
		$found = WBWBW_Data::total( WBWBW_Data::args( $list, $req ) );
		/* translators: %s: number of posts */
		$label = sprintf( _n( 'Show %s post', 'Show %s posts', $found, 'wbw-post-grid' ), number_format_i18n( $found ) );
		if ( 'button' !== $s['apply'] ) {
			echo '<noscript><p><button type="submit" class="wbwbw-apply">' . esc_html__( 'Apply', 'wbw-post-grid' ) . '</button></p></noscript>';
		}
		echo '<div class="wbwbw-ffoot"><button type="submit" class="wbwbw-apply">' . esc_html( 'button' === $s['apply'] ? __( 'Apply', 'wbw-post-grid' ) : $label ) . '</button></div></div></form></div></div>';
	}

	private static function month( $v ) {
		global $wp_locale;
		return $wp_locale->get_month( substr( $v, 5 ) ) . ' ' . substr( $v, 0, 4 );
	}

	/** What is chosen, each with a link that takes it away. */
	private static function chips( $req ) {
		$out = '';
		$add = static function ( $label, $change ) use ( &$out ) {
			/* translators: %s: a chosen filter */
			$out .= '<a class="wbwbw-chip" rel="nofollow" href="' . esc_url( WBWBW_List::link( $change ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove filter: %s', 'wbw-post-grid' ), $label ) ) . '">' . esc_html( $label ) . '<span aria-hidden="true">×</span></a>';
		};
		foreach ( $req as $k => $v ) {
			if ( is_array( $v ) ) {
				foreach ( $v as $slug ) {
					$t = 'author' === $k ? get_user_by( 'slug', $slug ) : get_term_by( 'slug', $slug, WBWBW_Data::taxonomy( $k ) );
					if ( $t ) {
						$add( self::plain( 'author' === $k ? $t->display_name : $t->name ), array( 'wbg_' . $k => self::joined( array_diff( $v, array( $slug ) ) ) ) );
					}
				}
			} else {
				$add( 'month' === $k ? self::month( $v ) : '“' . $v . '”', array( 'wbg_' . $k => null ) );
			}
		}
		if ( $out ) {
			$none = array();
			foreach ( array_keys( $req ) as $k ) {
				$none[ 'wbg_' . $k ] = null;
			}
			echo '<div class="wbwbw-chips">' . $out . '<a class="wbwbw-clear" rel="nofollow" href="' . esc_url( WBWBW_List::link( $none ) ) . '">' . esc_html__( 'Clear all', 'wbw-post-grid' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
	}

	private function group( $g, $s, $list, $req ) {
		$k     = $g['k'];
		$kinds = self::kinds();
		if ( ! isset( $kinds[ $k ] ) ) {
			return;
		}
		$tax   = WBWBW_Data::taxonomy( $k );
		$title = '' !== (string) $g['title'] ? $g['title'] : ( $tax ? get_taxonomy( $tax )->labels->name : $kinds[ $k ] );
		$count = 'yes' === $s['count'];
		$rows  = array(); // Value, name, depth, number.
		if ( $tax ) {
			foreach ( self::terms( $k, $tax, $list, $req, 'yes' === $s['hide0'] ) as $x ) {
				$rows[] = array( rawurldecode( $x[0]->slug ), self::plain( $x[0]->name ), $x[1], $x[2], in_array( $x[0]->slug, $req[ $k ] ?? array(), true ) );
			}
		} elseif ( 'author' === $k || 'month' === $k ) {
			$args = WBWBW_Data::args( $list, array_diff_key( $req, array( $k => 1 ) ) );
			foreach ( 'author' === $k ? WBWBW_Data::authors( $args ) : WBWBW_Data::months( $args ) as $x ) {
				$rows[] = array( $x->slug, $x->name, 0, (int) $x->n, in_array( $x->slug, (array) ( $req[ $k ] ?? array() ), true ) );
			}
		}
		if ( 'q' === $k ) {
			$html = '<input type="search" name="wbg_q" value="' . esc_attr( $req['q'] ?? '' ) . '" placeholder="' . esc_attr__( 'Search in the posts', 'wbw-post-grid' ) . '" aria-label="' . esc_attr__( 'Search in the posts', 'wbw-post-grid' ) . '" maxlength="100">';
		} elseif ( 'order' === $k ) {
			ob_start();
			WBWBW_List::order_select();
			$html = ob_get_clean();
		} elseif ( ! $rows ) {
			return;
		} else {
			$html = 'month' === $k || 'select' === $g['look'] ? self::drop( $k, $rows, $title, $count ) : self::boxes( $k, $rows, $g, $count );
		}
		echo '<details class="wbwbw-group g-' . esc_attr( sanitize_html_class( $k ) ) . '" data-g="' . esc_attr( $g['_id'] ?? $k ) . '"' . ( 'yes' === $g['shut'] && ! isset( $req[ $k ] ) ? '' : ' open' ) . '><summary>' . esc_html( $title ) . '</summary><div class="wbwbw-gin" role="group" aria-label="' . esc_attr( $title ) . '">' . $html . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here and below.
	}

	private static function drop( $k, $rows, $title, $count ) {
		$html = '<select name="wbg_' . esc_attr( $k ) . '" aria-label="' . esc_attr( $title ) . '"><option value="">' . esc_html__( 'All', 'wbw-post-grid' ) . '</option>';
		foreach ( $rows as $x ) {
			$html .= '<option value="' . esc_attr( $x[0] ) . '"' . selected( $x[4], true, false ) . '>' . esc_html( str_repeat( '– ', $x[2] ) . $x[1] . ( $count ? ' (' . number_format_i18n( $x[3] ) . ')' : '' ) ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function boxes( $k, $rows, $g, $count ) {
		$max  = (int) $g['max'];
		$rest = 0;
		$html = '<ul class="wbwbw-opts o-' . esc_attr( $g['look'] ) . '">';
		foreach ( $rows as $i => $x ) {
			$hidden = $max && $i >= $max && ! $x[4];
			$rest  += $hidden ? 1 : 0;
			$html  .= '<li' . ( $hidden ? ' class="is-extra"' : '' ) . ( $x[2] ? ' style="--deep:' . (int) $x[2] . '"' : '' ) . '><label' . ( $x[3] || $x[4] ? '' : ' class="is-0"' ) . '><input type="checkbox" name="wbg_' . esc_attr( $k ) . '[]" value="' . esc_attr( $x[0] ) . '"' . checked( $x[4], true, false ) . '><span>' . esc_html( $x[1] ) . '</span>' . ( $count ? '<small>' . esc_html( number_format_i18n( $x[3] ) ) . '</small>' : '' ) . '</label></li>';
		}
		/* translators: %s: number of further choices */
		return $html . '</ul>' . ( $rest ? '<button type="button" class="wbwbw-all" aria-expanded="false">' . esc_html( sprintf( __( 'Show %s more', 'wbw-post-grid' ), number_format_i18n( $rest ) ) ) . '</button>' : '' );
	}
}
