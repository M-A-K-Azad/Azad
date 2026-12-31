<?php
/**
 * Accordion, tabs, content switcher and content reveal.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

/** Lists of panels, also one inside the other. */
abstract class WBWAC_Panels extends WBWAC_Base {

	protected function panels( $label, $default, $nested = true, $badge = false ) {
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'sub', $badge ? __( 'Label, such as −20 %', 'wbw-advanced-content' ) : __( 'Small line below the title', 'wbw-advanced-content' ) );
		$a( 'icon', __( 'Icon', 'wbw-advanced-content' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false ) );
		self::body_fields( $a );
		if ( $nested ) {
			$a( 'sub_of', __( 'Belongs to the entry above', 'wbw-advanced-content' ), C::SWITCHER, array( 'default' => '', 'separator' => 'before', 'description' => __( 'Then it is shown inside that entry, below its text.', 'wbw-advanced-content' ) ) );
		}
		$a( 'anchor', __( 'Address (ID)', 'wbw-advanced-content' ), C::TEXT, array( 'description' => __( 'A link to #address opens this entry. Letters, numbers and hyphens.', 'wbw-advanced-content' ) ) );
		$this->repeat( 'items', $label, $r, $default, 'title', array( 'src' => '' ) );
	}

	/** Entries with the ones that belong to them. */
	protected static function tree( $all ) {
		$out = array();
		foreach ( $all as $i => $r ) {
			$r['n'] = $i;
			if ( 'yes' === ( $r['sub_of'] ?? '' ) && $out ) {
				$out[ count( $out ) - 1 ]['kids'][] = $r;
			} else {
				$r['kids'] = array();
				$out[]     = $r;
			}
		}
		return $out;
	}

	protected static function title( $r, $sub = true ) {
		$icon = self::icon( $r['icon'] ?? array() );
		return ( $icon ? '<span class="wbwac-ti" aria-hidden="true">' . $icon . '</span>' : '' ) . '<span class="wbwac-tt"><span>' . self::plain( self::str( $r, 'title' ) ) . '</span>' . ( $sub ? self::el( 'small', 'tsub', self::plain( self::str( $r, 'sub' ) ) ) : '' ) . '</span>';
	}

	protected static function content( $r ) {
		return isset( $r['html'] ) ? '<div class="wbwac-entry' . ( ! empty( $r['media'] ) ? ' has-pic' : '' ) . '">' . $r['html'] . '</div>' : self::body( $r );
	}

	/** Tabs, a switch, buttons or a list, with their panels. */
	protected function tabs( $all, $s, $nav, $class, $depth = 0 ) {
		$now = $depth ? 0 : max( 0, min( count( $all ) - 1, (int) ( $s['open'] ?? 1 ) - 1 ) );
		echo '<div class="wbwac-tabs' . esc_attr( ( $depth ? ' is-sub' : '' ) . $class ) . '" data-nav="' . esc_attr( $nav ) . '"' . ( 'yes' === ( $s['mouse'] ?? '' ) ? ' data-mouse' : '' ) . '>';
		$label = '' === self::str( $s, 'name' ) ? __( 'Choose a content', 'wbw-advanced-content' ) : self::str( $s, 'name' );
		if ( 'switch' === $nav ) {
			$two = array_slice( $all, 0, 2 );
			echo '<div class="wbwac-nav wbwac-two">';
			foreach ( $two as $i => $r ) {
				echo '<button type="button" class="wbwac-side' . ( $i === $now ? ' is-on' : '' ) . '" data-to="' . (int) $i . '" tabindex="-1">' . self::title( $r ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
				if ( 0 === $i ) {
					echo '<button type="button" role="switch" class="wbwac-switch" aria-checked="' . ( $now ? 'true' : 'false' ) . '" aria-label="' . esc_attr( wp_strip_all_tags( self::str( $two[1] ?? array(), 'title' ) ) ) . '"><i></i></button>';
				}
			}
			echo '</div>';
		} elseif ( 'select' === $nav ) {
			echo '<div class="wbwac-nav"><select class="wbwac-select" aria-label="' . esc_attr( $label ) . '">';
			foreach ( $all as $i => $r ) {
				echo '<option value="' . (int) $i . '"' . selected( $i, $now, false ) . '>' . esc_html( html_entity_decode( wp_strip_all_tags( self::str( $r, 'title' ) ), ENT_QUOTES ) ) . '</option>';
			}
			echo '</select></div>';
		} else {
			echo '<div class="wbwac-nav" role="tablist" aria-label="' . esc_attr( $label ) . '"' . ( in_array( $s['at'] ?? '', array( 'start', 'end' ), true ) && ! $depth ? ' aria-orientation="vertical"' : '' ) . '>';
			foreach ( $all as $i => $r ) {
				$id = self::uid( $this, $r, $r['n'] );
				echo '<button type="button" role="tab" class="wbwac-tab' . ( $i === $now ? ' is-on' : '' ) . '" id="' . esc_attr( $id ) . '-t" aria-controls="' . esc_attr( $id ) . '" aria-selected="' . ( $i === $now ? 'true' : 'false' ) . '"' . ( $i === $now ? '' : ' tabindex="-1"' ) . '>' . self::title( $r ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			}
			echo '</div>';
		}
		echo '<div class="wbwac-panels' . ( $depth || 'tabs' !== $nav ? '' : ' ' . esc_attr( self::surface( $s['plook'] ?? 'plain' ) ) ) . '">';
		foreach ( $all as $i => $r ) {
			$id = self::uid( $this, $r, $r['n'] );
			$t  = 'tabs' === $nav || 'buttons' === $nav;
			echo '<div class="wbwac-tabwrap' . ( $i === $now ? ' is-on' : '' ) . '"><button type="button" class="wbwac-tabhead" aria-expanded="' . ( $i === $now ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '">' . self::title( $r ) . '<span class="wbwac-mark is-plus" aria-hidden="true"></span></button><div class="wbwac-panel" id="' . esc_attr( $id ) . '"' . ( $t ? ' role="tabpanel" aria-labelledby="' . esc_attr( $id ) . '-t" tabindex="0"' : ' role="group" aria-label="' . esc_attr( wp_strip_all_tags( self::str( $r, 'title' ) ) ) . '"' ) . '><div>' . self::content( $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there; a template or the text of the person who designs.
			if ( ! empty( $r['kids'] ) ) {
				$this->tabs( $r['kids'], $s, 'tabs', ' k-pill', 1 );
			}
			echo '</div></div></div>';
		}
		echo '</div></div>';
	}

	protected static function lorem() {
		return array( __( 'Write your text here. It can have lists, pictures and links.', 'wbw-advanced-content' ), __( 'A second text. You can also show an Elementor template here.', 'wbw-advanced-content' ), __( 'A third text, as long as you like.', 'wbw-advanced-content' ) );
	}
}

class WBWAC_W_accordion extends WBWAC_Panels {

	const KEY = 'accordion';

	protected function register_controls() {
		$t = self::lorem();
		$this->open( 'items', __( 'Entries', 'wbw-advanced-content' ) );
		$this->source();
		$this->panels( __( 'Entries', 'wbw-advanced-content' ), array( array( 'title' => __( 'First question', 'wbw-advanced-content' ), 'text' => $t[0] ), array( 'title' => __( 'Second question', 'wbw-advanced-content' ), 'text' => $t[1] ), array( 'title' => __( 'Third question', 'wbw-advanced-content' ), 'text' => $t[2] ) ) );
		$this->end_controls_section();
		$this->open( 'act', __( 'How it works', 'wbw-advanced-content' ) );
		$this->pick( 'first', __( 'Open at first', 'wbw-advanced-content' ), array( 'first' => __( 'The first entry', 'wbw-advanced-content' ), 'none' => __( 'None', 'wbw-advanced-content' ), 'all' => __( 'All', 'wbw-advanced-content' ) ), 'first' );
		$this->yes( 'single', __( 'Only one open at a time', 'wbw-advanced-content' ) );
		$this->yes( 'all', __( 'Button to open and close all', 'wbw-advanced-content' ), '', array( 'single' => '' ) );
		$this->yes( 'find', __( 'Search field', 'wbw-advanced-content' ), '', array(), __( 'Shows only entries that contain the words.', 'wbw-advanced-content' ) );
		$this->yes( 'faq', __( 'Tell search engines that these are questions and answers', 'wbw-advanced-content' ), '', array(), __( 'Adds FAQ data (schema.org). Only for real questions with answers, once per page.', 'wbw-advanced-content' ) );
		$this->pick( 'tag', __( 'Titles are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Style', 'wbw-advanced-content' ), array( 'card' => __( 'Cards', 'wbw-advanced-content' ), 'line' => __( 'Boxes with a border', 'wbw-advanced-content' ), 'join' => __( 'One box', 'wbw-advanced-content' ), 'tint' => __( 'Light colour', 'wbw-advanced-content' ), 'rule' => __( 'Lines only', 'wbw-advanced-content' ) ), 'line' );
		$this->pick( 'mark', __( 'Sign', 'wbw-advanced-content' ), array( 'plus' => __( 'Plus and minus', 'wbw-advanced-content' ), 'arrow' => __( 'Arrow', 'wbw-advanced-content' ), 'round' => __( 'Plus in a circle', 'wbw-advanced-content' ), 'none' => __( 'None', 'wbw-advanced-content' ) ), 'plus' );
		$this->pick( 'mark_at', __( 'Place of the sign', 'wbw-advanced-content' ), array( 'end' => __( 'At the end', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ) ), 'end' );
		$this->yes( 'num', __( 'Number the entries', 'wbw-advanced-content' ), '' );
		$this->motion( false );
		$this->end_controls_section();
		$this->open( 's_item', __( 'Entries', 'wbw-advanced-content' ), true );
		$this->size( 'gap', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-acc', '--gap', 60 );
		$this->color( 'i_b', __( 'Background', 'wbw-advanced-content' ), '.wbwac-item', '--bg' );
		$this->color( 'i_l', __( 'Border', 'wbw-advanced-content' ), '.wbwac-item', '--line' );
		$this->size( 'i_r', __( 'Round corners', 'wbw-advanced-content' ), '.wbwac-acc', '--r', 60 );
		$this->end_controls_section();
		$this->open( 's_ti', __( 'Titles', 'wbw-advanced-content' ), true );
		$this->color( 'ti_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-q' );
		$this->color( 'ti_o', __( 'Colour when open', 'wbw-advanced-content' ), '.is-open>.wbwac-h>.wbwac-q' );
		$this->color( 'ti_b', __( 'Background', 'wbw-advanced-content' ), '.wbwac-q', 'background' );
		$this->color( 'ti_ob', __( 'Background when open', 'wbw-advanced-content' ), '.is-open>.wbwac-h>.wbwac-q', 'background' );
		$this->typo( 'ti_t', '.wbwac-q' );
		$this->box( 'ti_p', __( 'Space inside', 'wbw-advanced-content' ), '.wbwac-q' );
		$this->color( 'ma_c', __( 'Sign', 'wbw-advanced-content' ), '.wbwac-mark' );
		$this->end_controls_section();
		$this->open( 's_tx', __( 'Texts', 'wbw-advanced-content' ), true );
		$this->color( 'tx_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-panel' );
		$this->typo( 'tx_t', '.wbwac-panel' );
		$this->box( 'tx_p', __( 'Space inside', 'wbw-advanced-content' ), '.wbwac-panel>div>.wbwac-pin' );
		$this->end_controls_section();
	}

	/** One level of entries. */
	private function level( $all, $s, $tag, $depth ) {
		foreach ( $all as $i => $r ) {
			$id   = self::uid( $this, $r, $r['n'] );
			$open = 'all' === ( $s['first'] ?? '' ) || ( 0 === $i && ! $depth && 'first' === ( $s['first'] ?? '' ) );
			$mark = self::one_of( $s['mark'] ?? '', array( 'plus', 'arrow', 'round', 'none' ), 'plus' );
			echo '<div class="wbwac-item wbwac-in' . ( $open ? ' is-open' : '' ) . '" style="--n:' . (int) $i . '"><' . $tag . ' class="wbwac-h"><button type="button" class="wbwac-q" id="' . esc_attr( $id ) . '-t" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '">' . ( 'yes' === ( $s['num'] ?? '' ) && ! $depth ? '<span class="wbwac-no">' . (int) ( $i + 1 ) . '</span>' : '' ) . self::title( $r ) . ( 'none' === $mark ? '' : '<span class="wbwac-mark is-' . esc_attr( $mark ) . '" aria-hidden="true">' . ( 'arrow' === $mark ? WBWAC_Icons::svg( 'chevron-down' ) : '' ) . '</span>' ) . '</button></' . $tag . '><div class="wbwac-panel" id="' . esc_attr( $id ) . '" role="region" aria-labelledby="' . esc_attr( $id ) . '-t"><div><div class="wbwac-pin">' . self::content( $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag from a list; the rest is escaped there.
			if ( ! empty( $r['kids'] ) ) {
				echo '<div class="wbwac-kids">';
				$this->level( $r['kids'], $s, array( 'h1' => 'h2', 'h2' => 'h3', 'h3' => 'h4', 'h4' => 'h5', 'h5' => 'h6' )[ $tag ] ?? $tag, $depth + 1 );
				echo '</div>';
			}
			echo '</div></div></div></div>';
		}
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( $s );
		if ( ! $all ) {
			self::note( __( 'There is nothing to show yet.', 'wbw-advanced-content' ) );
			return;
		}
		$look = self::one_of( $s['look'] ?? '', array( 'card', 'line', 'join', 'tint', 'rule' ), 'line' );
		$this->start( $s, 'wbwac-accw' );
		$all_btn = 'yes' === ( $s['all'] ?? '' ) && 'yes' !== ( $s['single'] ?? '' );
		if ( 'yes' === ( $s['find'] ?? '' ) || $all_btn ) {
			echo '<div class="wbwac-tools">';
			if ( 'yes' === ( $s['find'] ?? '' ) ) {
				echo '<label class="wbwac-find">' . WBWAC_Icons::svg( 'search' ) . '<input type="search" data-find placeholder="' . esc_attr__( 'Search…', 'wbw-advanced-content' ) . '" aria-label="' . esc_attr__( 'Search these entries', 'wbw-advanced-content' ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( $all_btn ) {
				echo '<button type="button" class="wbwac-openall" data-all aria-pressed="false" data-b="' . esc_attr__( 'Close all', 'wbw-advanced-content' ) . '">' . esc_html__( 'Open all', 'wbw-advanced-content' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		}
		echo '<div class="wbwac-acc l-' . esc_attr( $look ) . ( 'start' === ( $s['mark_at'] ?? '' ) ? ' m-start' : '' ) . '"' . ( 'yes' === ( $s['single'] ?? '' ) ? ' data-single' : '' ) . '>';
		$this->level( self::tree( $all ), $s, self::tag( $s['tag'] ?? '' ), 0 );
		echo '</div><p class="wbwac-nohit" role="status" data-nohit hidden>' . esc_html__( 'Nothing found.', 'wbw-advanced-content' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( 'yes' === ( $s['faq'] ?? '' ) && ! self::editing() ) {
			$list = array();
			foreach ( $all as $r ) {
				$q = html_entity_decode( wp_strip_all_tags( self::str( $r, 'title' ) ), ENT_QUOTES );
				$x = trim( isset( $r['html'] ) ? ( $r['text'] ?? '' ) : ( 'tpl' === ( $r['what'] ?? '' ) ? wp_strip_all_tags( self::body( $r ), true ) : wp_kses( self::rich( $r['text'] ?? '' ), array( 'p' => array(), 'br' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'strong' => array(), 'em' => array(), 'a' => array( 'href' => true ) ) ) ) );
				if ( '' !== $q && '' !== $x ) {
					$list[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $x ) );
				}
			}
			if ( $list ) {
				echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $list ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON without < and &.
			}
		}
	}
}

class WBWAC_W_tabs extends WBWAC_Panels {

	const KEY = 'tabs';

	protected function register_controls() {
		$t = self::lorem();
		$this->open( 'items', __( 'Tabs', 'wbw-advanced-content' ) );
		$this->source();
		$this->panels( __( 'Tabs', 'wbw-advanced-content' ), array( array( 'title' => __( 'First', 'wbw-advanced-content' ), 'text' => $t[0] ), array( 'title' => __( 'Second', 'wbw-advanced-content' ), 'text' => $t[1] ), array( 'title' => __( 'Third', 'wbw-advanced-content' ), 'text' => $t[2] ) ) );
		$this->end_controls_section();
		$this->open( 'act', __( 'How it works', 'wbw-advanced-content' ) );
		$this->pick( 'at', __( 'Place of the tabs', 'wbw-advanced-content' ), array( 'top' => __( 'Above', 'wbw-advanced-content' ), 'bottom' => __( 'Below', 'wbw-advanced-content' ), 'start' => __( 'At the beginning of the line', 'wbw-advanced-content' ), 'end' => __( 'At the end of the line', 'wbw-advanced-content' ) ), 'top' );
		$this->pick( 'phone', __( 'On phones', 'wbw-advanced-content' ), array( 'acc' => __( 'Accordion', 'wbw-advanced-content' ), 'scroll' => __( 'Tabs to swipe', 'wbw-advanced-content' ), 'stack' => __( 'Tabs below each other', 'wbw-advanced-content' ) ), 'acc' );
		$this->num( 'open', __( 'Open at first: number', 'wbw-advanced-content' ), 1, 1, 30 );
		$this->yes( 'mouse', __( 'Open under the mouse', 'wbw-advanced-content' ), '' );
		$this->text( 'name', __( 'Name for screen readers', 'wbw-advanced-content' ), '', array(), __( 'What the tabs are about, such as “Our services”.', 'wbw-advanced-content' ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Tabs', 'wbw-advanced-content' ), array( 'under' => __( 'Line below', 'wbw-advanced-content' ), 'pill' => __( 'Pills', 'wbw-advanced-content' ), 'box' => __( 'Boxes', 'wbw-advanced-content' ), 'folder' => __( 'Folders', 'wbw-advanced-content' ), 'bar' => __( 'In one bar', 'wbw-advanced-content' ) ), 'under' );
		$this->pick( 'plook', __( 'Content', 'wbw-advanced-content' ), self::looks(), 'plain' );
		$this->pick( 'fade', __( 'Change of the content', 'wbw-advanced-content' ), array( '' => __( 'At once', 'wbw-advanced-content' ), 'fade' => __( 'Fade', 'wbw-advanced-content' ), 'slide' => __( 'From below', 'wbw-advanced-content' ), 'zoom' => __( 'Grow', 'wbw-advanced-content' ) ), 'fade' );
		$this->pick( 'icon_at', __( 'Icon', 'wbw-advanced-content' ), array( '' => __( 'Next to the title', 'wbw-advanced-content' ), 'top' => __( 'Above the title', 'wbw-advanced-content' ) ) );
		$this->motion( false );
		$this->end_controls_section();
		$this->tab_style();
	}

	protected function tab_style() {
		$this->open( 's_tab', __( 'Tabs', 'wbw-advanced-content' ), true );
		$this->add_responsive_control( 'side', array( 'label' => __( 'Alignment', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => array( 'flex-start' => __( 'Start', 'wbw-advanced-content' ), 'center' => __( 'Centre', 'wbw-advanced-content' ), 'flex-end' => __( 'End', 'wbw-advanced-content' ), 'stretch' => __( 'Full width', 'wbw-advanced-content' ) ), 'default' => '', 'selectors' => array( '{{WRAPPER}} .wbwac-tabs:not(.is-sub)' => '--side: {{VALUE}};' ), 'selectors_dictionary' => array( 'stretch' => 'stretch; --grow: 1' ) ) );
		$this->size( 'ta_g', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-tabs', '--gap', 60 );
		$this->size( 'ta_w', __( 'Width at the side', 'wbw-advanced-content' ), '.wbwac-tabs', '--navw', 500, array( 'at' => array( 'start', 'end' ) ), array( 'px', '%' ) );
		$this->typo( 'ta_t', '.wbwac-tab|.wbwac-tabhead|.wbwac-side' );
		$this->color( 'ta_c', __( 'Text', 'wbw-advanced-content' ), '.wbwac-tab|.wbwac-side' );
		$this->color( 'ta_b', __( 'Background', 'wbw-advanced-content' ), '.wbwac-tab', 'background' );
		$this->color( 'ta_oc', __( 'Text of the open tab', 'wbw-advanced-content' ), '.wbwac-tab.is-on' );
		$this->color( 'ta_ob', __( 'Colour of the open tab', 'wbw-advanced-content' ), '.wbwac-tabs', '--tabon' );
		$this->box( 'ta_p', __( 'Space inside', 'wbw-advanced-content' ), '.wbwac-tab' );
		$this->size( 'ta_r', __( 'Round corners', 'wbw-advanced-content' ), '.wbwac-tab', 'border-radius', 60 );
		$this->end_controls_section();
		$this->surface_style( 'pa', __( 'Content', 'wbw-advanced-content' ), '.wbwac-tabs:not(.is-sub)>.wbwac-panels' );
		$this->text_style( 'tx', __( 'Text', 'wbw-advanced-content' ), '.wbwac-panel' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( $s );
		if ( ! $all ) {
			self::note( __( 'There is nothing to show yet.', 'wbw-advanced-content' ) );
			return;
		}
		$this->start( $s );
		$this->tabs( self::tree( $all ), $s, 'tabs', ' wbwac-in k-' . self::one_of( $s['look'] ?? '', array( 'under', 'pill', 'box', 'folder', 'bar' ), 'under' ) . ' at-' . self::one_of( $s['at'] ?? '', array( 'top', 'bottom', 'start', 'end' ), 'top' ) . ' ph-' . self::one_of( $s['phone'] ?? '', array( 'acc', 'scroll', 'stack' ), 'acc' ) . ( 'top' === ( $s['icon_at'] ?? '' ) ? ' i-top' : '' ) . ' f-' . self::one_of( $s['fade'] ?? '', array( 'fade', 'slide', 'zoom' ), 'none' ) );
		echo '</div>';
	}
}

class WBWAC_W_switch extends WBWAC_W_tabs {

	const KEY = 'switch';

	protected function register_controls() {
		$t = self::lorem();
		$this->open( 'items', __( 'Contents', 'wbw-advanced-content' ) );
		$this->add_control( 'src', array( 'type' => C::HIDDEN, 'default' => '' ) );
		$this->panels( __( 'Contents', 'wbw-advanced-content' ), array( array( 'title' => __( 'For you', 'wbw-advanced-content' ), 'text' => $t[0] ), array( 'title' => __( 'For companies', 'wbw-advanced-content' ), 'text' => $t[1] ) ), false, true );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'nav', __( 'Visitors choose with', 'wbw-advanced-content' ), array( 'switch' => __( 'Switch between two', 'wbw-advanced-content' ), 'buttons' => __( 'Buttons', 'wbw-advanced-content' ), 'select' => __( 'List to open', 'wbw-advanced-content' ) ), 'switch', array(), __( 'The switch uses the first two contents.', 'wbw-advanced-content' ) );
		$this->num( 'open', __( 'Open at first: number', 'wbw-advanced-content' ), 1, 1, 30 );
		$this->pick( 'fade', __( 'Change of the content', 'wbw-advanced-content' ), array( '' => __( 'At once', 'wbw-advanced-content' ), 'fade' => __( 'Fade', 'wbw-advanced-content' ), 'slide' => __( 'From below', 'wbw-advanced-content' ), 'zoom' => __( 'Grow', 'wbw-advanced-content' ) ), 'fade' );
		$this->text( 'name', __( 'Name for screen readers', 'wbw-advanced-content' ) );
		$this->motion( false );
		$this->end_controls_section();
		$this->tab_style();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::tree( self::entries( array( 'src' => '' ) + $s ) );
		if ( ! $all ) {
			self::note( __( 'There is nothing to show yet.', 'wbw-advanced-content' ) );
			return;
		}
		$nav = self::one_of( $s['nav'] ?? '', array( 'switch', 'buttons', 'select' ), 'switch' );
		$nav = 'switch' === $nav && count( $all ) < 2 ? 'buttons' : $nav;
		$this->start( $s );
		$this->tabs( 'switch' === $nav ? array_slice( $all, 0, 2 ) : $all, $s, $nav, ' wbwac-in is-sw k-bar at-top ph-scroll f-' . self::one_of( $s['fade'] ?? '', array( 'fade', 'slide', 'zoom' ), 'none' ) );
		echo '</div>';
	}
}

class WBWAC_W_reveal extends WBWAC_Base {

	const KEY = 'reveal';

	protected function register_controls() {
		$this->open( 'text', __( 'Content', 'wbw-advanced-content' ) );
		$this->add_control( 'what', array( 'label' => __( 'Content', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Text', 'wbw-advanced-content' ), 'tpl' => __( 'Elementor template', 'wbw-advanced-content' ) ), 'default' => '' ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-advanced-content' ), 'show_label' => false, 'type' => C::WYSIWYG, 'dynamic' => array( 'active' => true ), 'condition' => array( 'what' => '' ), 'default' => '<p>' . __( 'Visitors see the beginning of this text. The rest appears when they press the button. That keeps long pages tidy, and nobody has to leave the page to read on.', 'wbw-advanced-content' ) . '</p><p>' . __( 'The text stays on the page, so search engines can read it. If it is shorter than the visible height, there is no button.', 'wbw-advanced-content' ) . '</p><p>' . __( 'Choose the height for computers, tablets and phones on the left. You can also show an Elementor template here, for example a long table or a gallery.', 'wbw-advanced-content' ) . '</p>' ) );
		$this->add_control( 'tpl', array( 'label' => __( 'Template', 'wbw-advanced-content' ), 'type' => C::SELECT2, 'label_block' => true, 'options' => self::templates(), 'default' => '', 'condition' => array( 'what' => 'tpl' ) ) );
		$this->end_controls_section();
		$this->open( 'act', __( 'How it works', 'wbw-advanced-content' ) );
		$this->add_responsive_control( 'high', array( 'label' => __( 'Visible height', 'wbw-advanced-content' ), 'type' => C::SLIDER, 'size_units' => array( 'px', 'em', 'vh' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 1000 ) ), 'default' => array( 'unit' => 'px', 'size' => 130 ), 'selectors' => array( '{{WRAPPER}} .wbwac-cut' => '--high: {{SIZE}}{{UNIT}};' ) ) );
		$this->text( 'more', __( 'Button', 'wbw-advanced-content' ), __( 'Read more', 'wbw-advanced-content' ) );
		$this->text( 'less', __( 'Button to close', 'wbw-advanced-content' ), __( 'Show less', 'wbw-advanced-content' ), array(), __( 'Empty: the text cannot be closed again.', 'wbw-advanced-content' ) );
		$this->yes( 'fade', __( 'Fade out at the end', 'wbw-advanced-content' ) );
		$this->pick( 'btn', __( 'Button looks like', 'wbw-advanced-content' ), array( 'link' => __( 'Link', 'wbw-advanced-content' ), 'btn' => __( 'Button', 'wbw-advanced-content' ), 'line' => __( 'Button with a border', 'wbw-advanced-content' ) ), 'link' );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'plain' );
		$this->motion( false );
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Box', 'wbw-advanced-content' ), '.wbwac-rev' );
		$this->text_style( 'tx', __( 'Text', 'wbw-advanced-content' ), '.wbwac-cut' );
		$this->button_style( 'b', __( 'Button', 'wbw-advanced-content' ), '.wbwac-rbtn' );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = self::body( $s );
		if ( '' === trim( $html ) ) {
			self::note( __( 'There is nothing to show yet.', 'wbw-advanced-content' ) );
			return;
		}
		$id   = 'wbwac-' . $this->get_id();
		$more = self::plain( self::str( $s, 'more' ) );
		$more = '' === $more ? esc_html__( 'Read more', 'wbw-advanced-content' ) : $more;
		$this->start( $s );
		echo '<div class="wbwac-rev wbwac-in ' . esc_attr( self::surface( $s['look'] ?? 'plain' ) ) . '"><div class="wbwac-cut' . ( 'yes' === ( $s['fade'] ?? '' ) ? ' has-fade' : '' ) . '" id="' . esc_attr( $id ) . '"><div>' . $html . '</div></div><button type="button" class="wbwac-rbtn is-' . esc_attr( self::one_of( $s['btn'] ?? '', array( 'link', 'btn', 'line' ), 'link' ) ) . '" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"' . ( '' === self::str( $s, 'less' ) ? ' data-once' : '' ) . '><span data-m>' . $more . '</span><span data-l hidden>' . self::plain( self::str( $s, 'less' ) ) . '</span>' . WBWAC_Icons::svg( 'chevron-down' ) . '</button></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
