<?php
/**
 * Progress bars, circles, counters and countdown.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWAC_Numbers extends WBWAC_Base {

	/** Ways to write numbers: thousands, decimals. */
	protected static function ways() {
		return array( 'en' => array( ',', '.' ), 'de' => array( '.', ',' ), 'fr' => array( "\xc2\xa0", ',' ), 'ch' => array( '’', '.' ), 'no' => array( '', '.' ) );
	}

	protected function way() {
		$this->pick( 'way', __( 'Numbers are written', 'wbw-advanced-content' ), array( 'en' => '1,234.5', 'de' => '1.234,5', 'fr' => '1 234,5', 'ch' => '1’234.5', 'no' => '1234.5' ), 'en' );
	}

	public static function number( $n, $dec, $way ) {
		$w = self::ways()[ $way ] ?? self::ways()['en'];
		return number_format( (float) $n, max( 0, min( 4, (int) $dec ) ), $w[1], $w[0] );
	}

	/** The number in the page, with what the script needs to count up to it. */
	protected static function count( $n, $dec, $s, $from = 0 ) {
		$way = isset( self::ways()[ $s['way'] ?? '' ] ) ? $s['way'] : 'en';
		$sep = self::ways()[ $way ];
		return '<span class="wbwac-n" data-n="' . esc_attr( (string) (float) $n ) . '" data-from="' . esc_attr( (string) (float) $from ) . '" data-dec="' . (int) $dec . '" data-sep="' . esc_attr( $sep[0] . '|' . $sep[1] ) . '" data-time="' . max( 0, min( 20000, (int) ( $s['speed'] ?? 1600 ) ) ) . '">' . esc_html( self::number( $n, $dec, $way ) ) . '</span>';
	}

	protected static function num_of( $v, $default = 0 ) {
		return is_numeric( $v ) ? (float) $v : $default;
	}

	protected static function decimals( $n ) {
		$p = strpos( (string) $n, '.' );
		return false === $p || false !== stripos( (string) $n, 'e' ) ? 0 : min( 4, strlen( (string) $n ) - $p - 1 );
	}

	/** Entries of bars and circles. */
	protected function values( $default, $icon = false ) {
		$this->open( 'items', __( 'Entries', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'n', __( 'Value', 'wbw-advanced-content' ), C::NUMBER, array( 'default' => 75, 'step' => 'any', 'dynamic' => array( 'active' => true ) ) );
		$a( 'of', __( 'Out of', 'wbw-advanced-content' ), C::NUMBER, array( 'default' => 100, 'min' => 0, 'step' => 'any' ) );
		$a( 'word', __( 'Text instead of the number', 'wbw-advanced-content' ) );
		if ( $icon ) {
			$a( 'icon', __( 'Icon', 'wbw-advanced-content' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false ) );
			$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 2 ) );
		}
		$a( 'c1', __( 'Colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$a( 'c2', __( 'Second colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--acc2: {{VALUE}};' ), 'description' => __( 'Then the colour changes from one to the other.', 'wbw-advanced-content' ) ) );
		$this->repeat( 'items', __( 'Entries', 'wbw-advanced-content' ), $r, $default );
		$this->pick( 'unit', __( 'Show', 'wbw-advanced-content' ), array( '%' => __( 'Percent', 'wbw-advanced-content' ), 'n' => __( 'The value', 'wbw-advanced-content' ), 'of' => __( 'The value and the whole', 'wbw-advanced-content' ), '' => __( 'No number', 'wbw-advanced-content' ) ), '%' );
		$this->text( 'after', __( 'Text after the number', 'wbw-advanced-content' ), '', array( 'unit' => array( 'n', 'of' ) ) );
		$this->way();
		$this->num( 'speed', __( 'Counting takes … ms', 'wbw-advanced-content' ), 1600, 0, 20000 );
		$this->end_controls_section();
	}

	/** Part of the whole in percent, and what is written. */
	protected static function value( $r, $s ) {
		$of  = self::num_of( $r['of'] ?? '', 100 );
		$n   = self::num_of( $r['n'] ?? '' );
		$p   = $of > 0 ? max( 0, min( 100, $n / $of * 100 ) ) : 0;
		$txt = '';
		if ( '' !== self::str( $r, 'word' ) ) {
			$txt = self::plain( self::str( $r, 'word' ) );
		} elseif ( '%' === ( $s['unit'] ?? '%' ) ) {
			$txt = self::count( $of > 0 ? round( $n / $of * 100 ) : 0, 0, $s ) . '<span>%</span>';
		} elseif ( '' !== ( $s['unit'] ?? '' ) ) {
			$after = '' === self::str( $s, 'after' ) ? '' : '<span class="wbwac-af"> ' . self::plain( self::str( $s, 'after' ) ) . '</span>';
			$txt   = self::count( $n, self::decimals( $r['n'] ?? '' ), $s ) . ( 'of' === $s['unit'] ? '<span class="wbwac-af">&nbsp;/ ' . esc_html( self::number( $of, self::decimals( $r['of'] ?? '' ), $s['way'] ?? 'en' ) ) . '</span>' : '' ) . $after;
		}
		return array( round( $p, 2 ), $txt );
	}

	/** Role and values for screen readers. */
	protected static function meter( $r, $p, $txt ) {
		$name = wp_strip_all_tags( self::str( $r, 'title' ) );
		return ' role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) round( $p ) ) . '"' . ( '' === $txt ? '' : ' aria-valuetext="' . esc_attr( html_entity_decode( wp_strip_all_tags( $txt ), ENT_QUOTES ) ) . '"' ) . ' aria-label="' . esc_attr( '' === $name ? __( 'Progress', 'wbw-advanced-content' ) : $name ) . '"';
	}
}

class WBWAC_W_bars extends WBWAC_Numbers {

	const KEY = 'bars';

	protected function register_controls() {
		$this->values( array( array( 'title' => __( 'Design', 'wbw-advanced-content' ), 'n' => 92 ), array( 'title' => __( 'Photography', 'wbw-advanced-content' ), 'n' => 78 ), array( 'title' => __( 'Writing', 'wbw-advanced-content' ), 'n' => 64 ) ) );
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Style', 'wbw-advanced-content' ), array( 'line' => __( 'Line, title above', 'wbw-advanced-content' ), 'in' => __( 'Thick, title inside', 'wbw-advanced-content' ), 'stripe' => __( 'Stripes', 'wbw-advanced-content' ), 'steps' => __( 'Steps', 'wbw-advanced-content' ), 'bubble' => __( 'Number above the end', 'wbw-advanced-content' ) ), 'line' );
		$this->num( 'steps', __( 'Number of steps', 'wbw-advanced-content' ), 10, 2, 30, array( 'look' => 'steps' ) );
		$this->yes( 'move', __( 'Stripes move', 'wbw-advanced-content' ), '', array( 'look' => 'stripe' ), __( 'They stop after ten seconds.', 'wbw-advanced-content' ) );
		$this->motion( false );
		$this->end_controls_section();
		$this->open( 's_bar', __( 'Lines', 'wbw-advanced-content' ), true );
		$this->size( 'h', __( 'Thickness', 'wbw-advanced-content' ), '.wbwac-bars', '--h', 80 );
		$this->size( 'gap', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-bars', 'gap', 100 );
		$this->size( 'r', __( 'Round corners', 'wbw-advanced-content' ), '.wbwac-bars', '--barr', 60 );
		$this->color( 'c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac', '--ac-acc' );
		$this->color( 'b', __( 'Rest of the line', 'wbw-advanced-content' ), '.wbwac-bars', '--rest' );
		$this->end_controls_section();
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-bt' );
		$this->text_style( 'nu', __( 'Numbers', 'wbw-advanced-content' ), '.wbwac-bn' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add an entry on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$look  = self::one_of( $s['look'] ?? '', array( 'line', 'in', 'stripe', 'steps', 'bubble' ), 'line' );
		$steps = max( 2, min( 30, (int) ( $s['steps'] ?? 10 ) ) );
		$this->start( $s, '', ' data-fill' );
		echo '<div class="wbwac-bars b-' . esc_attr( $look ) . ( 'yes' === ( $s['move'] ?? '' ) ? ' is-moving' : '' ) . '" style="--steps:' . (int) $steps . '">';
		foreach ( $all as $i => $r ) {
			list( $p, $txt ) = self::value( $r, $s );
			$p     = 'steps' === $look ? round( $p / 100 * $steps ) / $steps * 100 : $p;
			$title = self::el( 'span', 'bt', self::inline( self::str( $r, 'title' ) ) );
			$num   = self::el( 'span', 'bn', $txt );
			$bar   = '<div class="wbwac-bar"' . self::meter( $r, $p, $txt ) . '><i class="wbwac-fill">' . ( 'bubble' === $look ? $num : '' ) . '</i></div>';
			echo '<div class="wbwac-b wbwac-in elementor-repeater-item-' . esc_attr( self::str( $r, '_id' ) ) . '" style="--n:' . (int) $i . ';--p:' . esc_attr( (string) $p ) . self::own( $r ) . '">' . ( 'in' === $look ? '<div class="wbwac-over">' . $bar . '<div class="wbwac-bh">' . $title . $num . '</div></div>' : '<div class="wbwac-bh">' . $title . ( 'bubble' === $look ? '' : $num ) . '</div>' . $bar ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		echo '</div></div>';
	}
}

class WBWAC_W_circles extends WBWAC_Numbers {

	const KEY = 'circles';

	protected function register_controls() {
		$this->values( array( array( 'title' => __( 'Recommended', 'wbw-advanced-content' ), 'n' => 96 ), array( 'title' => __( 'Delivered on time', 'wbw-advanced-content' ), 'n' => 88 ), array( 'title' => __( 'Recycled material', 'wbw-advanced-content' ), 'n' => 72 ) ), true );
		$this->columns( 3, false );
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Shape', 'wbw-advanced-content' ), array( 'full' => __( 'Circle', 'wbw-advanced-content' ), 'half' => __( 'Half circle', 'wbw-advanced-content' ), 'gauge' => __( 'Three quarters', 'wbw-advanced-content' ), 'pie' => __( 'Filled', 'wbw-advanced-content' ) ), 'full' );
		$this->yes( 'round', __( 'Round ends', 'wbw-advanced-content' ) );
		$this->motion( false );
		$this->end_controls_section();
		$this->open( 's_c', __( 'Circles', 'wbw-advanced-content' ), true );
		$this->size( 'd', __( 'Size', 'wbw-advanced-content' ), '.wbwac-list', '--d', 500 );
		$this->num( 'w', __( 'Thickness (2 to 40)', 'wbw-advanced-content' ), 9, 2, 40, array( 'look!' => 'pie' ) );
		$this->color( 'c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac', '--ac-acc' );
		$this->color( 'b', __( 'Rest of the circle', 'wbw-advanced-content' ), '.wbwac-list', '--rest' );
		$this->end_controls_section();
		$this->text_style( 'nu', __( 'Numbers', 'wbw-advanced-content' ), '.wbwac-cn' );
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add an entry on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$look = self::one_of( $s['look'] ?? '', array( 'full', 'half', 'gauge', 'pie' ), 'full' );
		$w    = 'pie' === $look ? 50 : max( 2, min( 40, (int) ( $s['w'] ?? 9 ) ) );
		$rad  = 50 - $w / 2;
		$arc  = array( 'full' => 100, 'half' => 50, 'gauge' => 75, 'pie' => 100 )[ $look ];
		$this->start( $s, '', ' data-fill' );
		$this->list_open( array(), count( $all ) );
		foreach ( $all as $i => $r ) {
			list( $p, $txt ) = self::value( $r, $s );
			$id   = 'wbwac-g' . $this->get_id() . $i;
			$dual = '' !== self::str( $r, 'c2' );
			$icon = self::icon( $r['icon'] ?? array() );
			$cap  = 'yes' === ( $s['round'] ?? '' ) && 'pie' !== $look ? ' stroke-linecap="round"' : '';
			$ring = static function ( $class, $more ) use ( $rad, $w ) {
				return '<circle class="' . $class . '" cx="50" cy="50" r="' . $rad . '" fill="none" stroke-width="' . $w . '" pathLength="100"' . $more . '/>';
			};
			self::item( $r, $i, 'wbwac-circ' );
			echo '<div class="wbwac-ring o-' . esc_attr( $look ) . '"' . self::meter( $r, $p, $txt ) . '><svg viewBox="0 0 100 ' . ( 'half' === $look ? 50 : 100 ) . '" aria-hidden="true">' . ( $dual ? '<defs><linearGradient id="' . esc_attr( $id ) . '" x1="1" x2="0"><stop class="wbwac-g1"/><stop class="wbwac-g2" offset="1"/></linearGradient></defs>' : '' ) . $ring( 'wbwac-r0', ' stroke-dasharray="' . $arc . ' 100"' . $cap ) . $ring( 'wbwac-r1', $cap . ' style="--a:' . esc_attr( (string) round( $p * $arc / 100, 2 ) ) . ( $dual ? ';stroke:url(#' . esc_attr( $id ) . ')' : '' ) . '"' ) . '</svg>' . ( $icon || $txt ? '<div class="wbwac-cn">' . self::el( 'span', 'ci', $icon ) . self::el( 'span', 'cv', $txt ) . '</div>' : '' ) . '</div>' . self::el( 'div', 't', self::inline( self::str( $r, 'title' ) ) ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( array(), count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_counter extends WBWAC_Numbers {

	const KEY = 'counter';

	protected function register_controls() {
		$this->open( 'items', __( 'Numbers', 'wbw-advanced-content' ) );
		$r     = new \Elementor\Repeater();
		$a     = self::add( $r );
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $k => $t ) {
			$types[ $k ] = $t->labels->name;
		}
		$a( 'from_what', __( 'Number', 'wbw-advanced-content' ), C::SELECT, array( 'options' => array( '' => __( 'Written here', 'wbw-advanced-content' ), 'posts' => __( 'How many posts, pages or products', 'wbw-advanced-content' ), 'comments' => __( 'How many comments and reviews', 'wbw-advanced-content' ), 'users' => __( 'How many registered users', 'wbw-advanced-content' ), 'years' => __( 'Years since a date', 'wbw-advanced-content' ), 'days' => __( 'Days since a date', 'wbw-advanced-content' ) ), 'default' => '' ) );
		$a( 'n', __( 'Number', 'wbw-advanced-content' ), C::NUMBER, array( 'default' => 100, 'step' => 'any', 'dynamic' => array( 'active' => true ), 'condition' => array( 'from_what' => '' ) ) );
		$a( 'type', __( 'Kind', 'wbw-advanced-content' ), C::SELECT, array( 'options' => $types, 'default' => 'post', 'condition' => array( 'from_what' => 'posts' ) ) );
		$a( 'since', __( 'Date', 'wbw-advanced-content' ), C::DATE_TIME, array( 'picker_options' => array( 'enableTime' => false ), 'condition' => array( 'from_what' => array( 'years', 'days' ) ) ) );
		$a( 'begin', __( 'Begin with', 'wbw-advanced-content' ), C::NUMBER, array( 'default' => 0, 'step' => 'any' ) );
		$a( 'dec', __( 'Places after the point', 'wbw-advanced-content' ), C::NUMBER, array( 'min' => 0, 'max' => 4, 'description' => __( 'Empty: as in the number.', 'wbw-advanced-content' ) ) );
		$a( 'pre', __( 'Before the number', 'wbw-advanced-content' ) );
		$a( 'suf', __( 'After the number', 'wbw-advanced-content' ) );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 2 ) );
		self::sign_fields( $a, 'none' );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$this->repeat( 'items', __( 'Numbers', 'wbw-advanced-content' ), $r, array( array( 'n' => 1250, 'suf' => '+', 'title' => __( 'Happy customers', 'wbw-advanced-content' ) ), array( 'n' => 4.9, 'suf' => ' / 5', 'title' => __( 'Average rating', 'wbw-advanced-content' ) ), array( 'n' => 24, 'suf' => ' h', 'title' => __( 'Until it is on its way', 'wbw-advanced-content' ) ) ), 'title' );
		$this->way();
		$this->num( 'speed', __( 'Counting takes … ms', 'wbw-advanced-content' ), 1600, 0, 20000 );
		$this->end_controls_section();
		$this->columns( 3, false );
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'plain' );
		$this->pick( 'at', __( 'Sign', 'wbw-advanced-content' ), array( 'top' => __( 'Above', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ) ), 'top' );
		$this->yes( 'lines', __( 'Lines between the columns', 'wbw-advanced-content' ), '' );
		$this->yes( 'above', __( 'Title above the number', 'wbw-advanced-content' ), '' );
		$this->side( 'side', '.wbwac-box', '--side' );
		$this->motion();
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-box' );
		$this->text_style( 'nu', __( 'Numbers', 'wbw-advanced-content' ), '.wbwac-num' );
		$this->text_style( 'ps', __( 'Before and after the number', 'wbw-advanced-content' ), '.wbwac-pre|.wbwac-suf' );
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->sign_style();
	}

	/** The number of an entry. */
	public static function live( $r ) {
		switch ( $r['from_what'] ?? '' ) {
			case 'posts':
				$type = is_string( $r['type'] ?? null ) && is_post_type_viewable( $r['type'] ) ? $r['type'] : 'post';
				return (int) ( wp_count_posts( $type )->publish ?? 0 );
			case 'comments':
				return (int) wp_count_comments()->approved;
			case 'users':
				return (int) get_user_count();
			case 'years':
			case 'days':
				$d = is_string( $r['since'] ?? null ) && '' !== trim( $r['since'] ) ? date_create( $r['since'], wp_timezone() ) : false;
				if ( ! $d ) {
					return 0;
				}
				$x = $d->diff( current_datetime() );
				return $x->invert ? 0 : ( 'days' === $r['from_what'] ? (int) $x->days : (int) $x->y );
		}
		return self::num_of( $r['n'] ?? '' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a number on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$this->start( $s, 'at-' . self::one_of( $s['at'] ?? '', array( 'top', 'start' ), 'top' ) . self::shape( $s ) . ( 'yes' === ( $s['lines'] ?? '' ) ? ' has-lines' : '' ), ' data-fill' );
		$this->list_open( array(), count( $all ) );
		foreach ( $all as $i => $r ) {
			$n     = self::live( $r );
			$dec   = is_numeric( $r['dec'] ?? '' ) ? max( 0, min( 4, (int) $r['dec'] ) ) : self::decimals( $n );
			$title = self::el( 'div', 't', self::inline( self::str( $r, 'title' ) ) );
			$pre   = is_scalar( $r['pre'] ?? null ) ? (string) $r['pre'] : '';
			$suf   = is_scalar( $r['suf'] ?? null ) ? (string) $r['suf'] : '';
			$num   = '<div class="wbwac-num">' . self::el( 'span', 'pre', self::plain( $pre ) ) . self::count( $n, $dec, $s, self::num_of( $r['begin'] ?? '' ) ) . self::el( 'span', 'suf', self::plain( $suf ) ) . '</div>';
			self::item( $r, $i, 'wbwac-box ' . self::surface( $s['look'] ?? 'plain' ) );
			echo self::sign( $r, $i + 1 ) . '<div class="wbwac-in2">' . ( 'yes' === ( $s['above'] ?? '' ) ? $title . $num : $num . $title ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( array(), count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_countdown extends WBWAC_Base {

	const KEY = 'countdown';

	protected function register_controls() {
		$days = array();
		foreach ( array( 1, 2, 3, 4, 5, 6, 0 ) as $d ) {
			$days[ $d ] = $GLOBALS['wp_locale']->get_weekday( $d );
		}
		$this->open( 'time', __( 'Time', 'wbw-advanced-content' ) );
		$a = self::add( $this );
		$this->pick( 'kind', __( 'Counts', 'wbw-advanced-content' ), array( 'date' => __( 'To a date', 'wbw-advanced-content' ), 'daily' => __( 'To the same time every day', 'wbw-advanced-content' ), 'weekly' => __( 'To a day of the week', 'wbw-advanced-content' ), 'visitor' => __( 'A time that begins for each visitor', 'wbw-advanced-content' ) ), 'date', array(), __( 'In the time zone of your website.', 'wbw-advanced-content' ) );
		$a( 'date', __( 'Date', 'wbw-advanced-content' ), C::DATE_TIME, array( 'default' => wp_date( 'Y-m-d H:i', time() + 12 * DAY_IN_SECONDS ), 'condition' => array( 'kind' => 'date' ) ) );
		$this->pick( 'day', __( 'Day', 'wbw-advanced-content' ), $days, '5', array( 'kind' => 'weekly' ) );
		$a( 'at', __( 'Time', 'wbw-advanced-content' ), C::TEXT, array( 'default' => '18:00', 'placeholder' => '18:00', 'label_block' => false, 'condition' => array( 'kind' => array( 'daily', 'weekly' ) ) ) );
		$this->num( 'h', __( 'Hours', 'wbw-advanced-content' ), 24, 0, 2000, array( 'kind' => 'visitor' ), __( 'It begins with the first visit and goes on when the visitor comes back.', 'wbw-advanced-content' ) );
		$this->num( 'mi', __( 'Minutes', 'wbw-advanced-content' ), 0, 0, 59, array( 'kind' => 'visitor' ) );
		$this->yes( 'again', __( 'Begin again when it has ended', 'wbw-advanced-content' ), '', array( 'kind' => 'visitor' ) );
		$this->end_controls_section();
		$this->open( 'text', __( 'Texts', 'wbw-advanced-content' ) );
		$this->text( 'title', __( 'Title', 'wbw-advanced-content' ) );
		foreach ( array( 'd' => __( 'Days', 'wbw-advanced-content' ), 'hh' => __( 'Hours', 'wbw-advanced-content' ), 'm' => __( 'Minutes', 'wbw-advanced-content' ), 's' => __( 'Seconds', 'wbw-advanced-content' ) ) as $k => $label ) {
			$this->yes( 'on_' . $k, $label );
			$this->text( 'l_' . $k, sprintf( /* translators: %s: days, hours, minutes or seconds */ __( 'Another word for “%s”', 'wbw-advanced-content' ), $label ), '', array( 'on_' . $k => 'yes' ) );
		}
		$this->end_controls_section();
		$this->open( 'end', __( 'When it has ended', 'wbw-advanced-content' ), false, array( 'kind' => array( 'date', 'visitor' ) ) );
		$this->pick( 'after', __( 'Then', 'wbw-advanced-content' ), array( 'zero' => __( 'Show zeros', 'wbw-advanced-content' ), 'hide' => __( 'Hide everything', 'wbw-advanced-content' ), 'text' => __( 'Show a text', 'wbw-advanced-content' ), 'tpl' => __( 'Show a template', 'wbw-advanced-content' ) ), 'text' );
		$a( 'done', __( 'Text', 'wbw-advanced-content' ), C::WYSIWYG, array( 'default' => '<p>' . __( 'The time is over.', 'wbw-advanced-content' ) . '</p>', 'condition' => array( 'after' => 'text' ) ) );
		$a( 'tpl', __( 'Template', 'wbw-advanced-content' ), C::SELECT2, array( 'options' => self::templates(), 'default' => '', 'condition' => array( 'after' => 'tpl' ) ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Style', 'wbw-advanced-content' ), array( 'card' => __( 'Cards', 'wbw-advanced-content' ), 'fill' => __( 'Full colour', 'wbw-advanced-content' ), 'line' => __( 'Boxes with a border', 'wbw-advanced-content' ), 'ring' => __( 'Circles that empty', 'wbw-advanced-content' ), 'join' => __( 'One bar', 'wbw-advanced-content' ), 'plain' => __( 'Only numbers', 'wbw-advanced-content' ), 'text' => __( 'In one line', 'wbw-advanced-content' ) ), 'card' );
		$this->yes( 'colon', __( 'Colons between', 'wbw-advanced-content' ), '' );
		$this->yes( 'zero', __( 'Two digits', 'wbw-advanced-content' ) );
		$this->side( 'side', '.wbwac-cd', '--side' );
		$this->motion( false );
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-u' );
		$this->text_style( 'nu', __( 'Numbers', 'wbw-advanced-content' ), '.wbwac-un' );
		$this->text_style( 'wo', __( 'Words', 'wbw-advanced-content' ), '.wbwac-ul' );
		$this->text_style( 'ti', __( 'Title', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->open( 's_g', __( 'Space', 'wbw-advanced-content' ), true );
		$this->size( 'gap', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-units', '--gap', 100 );
		$this->size( 'uw', __( 'Width of a box', 'wbw-advanced-content' ), '.wbwac-units', '--uw', 300 );
		$this->end_controls_section();
	}

	private static function hour( $t ) {
		return is_string( $t ) && preg_match( '/^\s*([01]?\d|2[0-3])[:.]([0-5]\d)\s*$/', $t, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( 0, 0 );
	}

	/** When it ends, as a time stamp. 0: no valid date. */
	public static function target( $s, $now = null ) {
		$now = null === $now ? time() : $now;
		$tz  = wp_timezone();
		switch ( $s['kind'] ?? 'date' ) {
			case 'visitor':
				return $now + max( 60, (int) ( $s['h'] ?? 0 ) * HOUR_IN_SECONDS + (int) ( $s['mi'] ?? 0 ) * MINUTE_IN_SECONDS );
			case 'daily':
			case 'weekly':
				$d = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
				list( $h, $m ) = self::hour( $s['at'] ?? '' );
				if ( 'weekly' === $s['kind'] ) {
					$d = $d->modify( '+' . ( ( (int) ( $s['day'] ?? 0 ) - (int) $d->format( 'w' ) + 7 ) % 7 ) . ' days' );
				}
				$t = $d->setTime( $h, $m );
				return ( $t->getTimestamp() > $now ? $t : $t->modify( 'daily' === $s['kind'] ? '+1 day' : '+7 days' ) )->getTimestamp();
		}
		$d = is_string( $s['date'] ?? null ) && '' !== trim( $s['date'] ) ? date_create( $s['date'], $tz ) : false;
		return $d ? $d->getTimestamp() : 0;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$kind = self::one_of( $s['kind'] ?? '', array( 'date', 'daily', 'weekly', 'visitor' ), 'date' );
		$end  = self::target( array( 'kind' => $kind ) + $s );
		if ( ! $end ) {
			self::note( __( 'Choose a date on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$left  = max( 0, $end - time() );
		$loop  = in_array( $kind, array( 'daily', 'weekly' ), true );
		$after = $loop ? 'zero' : self::one_of( $s['after'] ?? '', array( 'zero', 'hide', 'text', 'tpl' ), 'zero' );
		$look  = self::one_of( $s['look'] ?? '', array( 'card', 'fill', 'line', 'ring', 'join', 'plain', 'text' ), 'card' );
		$over  = ! $left && 'zero' !== $after;
		if ( $over && 'hide' === $after ) {
			self::note( __( 'This countdown has ended and is hidden.', 'wbw-advanced-content' ) );
			return;
		}
		$words = array( 'd' => array( __( 'Day', 'wbw-advanced-content' ), __( 'Days', 'wbw-advanced-content' ), DAY_IN_SECONDS, max( 1, ceil( $left / DAY_IN_SECONDS ) ) ), 'hh' => array( __( 'Hour', 'wbw-advanced-content' ), __( 'Hours', 'wbw-advanced-content' ), HOUR_IN_SECONDS, 24 ), 'm' => array( __( 'Minute', 'wbw-advanced-content' ), __( 'Minutes', 'wbw-advanced-content' ), MINUTE_IN_SECONDS, 60 ), 's' => array( __( 'Second', 'wbw-advanced-content' ), __( 'Seconds', 'wbw-advanced-content' ), 1, 60 ) );
		$words = array_filter( $words, static function ( $k ) use ( $s ) {
			return 'yes' === ( $s[ 'on_' . $k ] ?? 'yes' );
		}, ARRAY_FILTER_USE_KEY );
		$words = $words ? $words : array( 'd' => array( __( 'Day', 'wbw-advanced-content' ), __( 'Days', 'wbw-advanced-content' ), DAY_IN_SECONDS, 1 ) );
		$data  = ' data-count="' . esc_attr( $kind ) . '" data-end="' . (int) $end . '" data-after="' . esc_attr( $after ) . '"' . ( $loop ? ' data-each="' . ( 'daily' === $kind ? DAY_IN_SECONDS : WEEK_IN_SECONDS ) . '"' : '' ) . ( 'visitor' === $kind ? ' data-for="' . (int) $left . '" data-key="' . esc_attr( $this->get_id() . '-' . $left ) . '"' . ( 'yes' === ( $s['again'] ?? '' ) ? ' data-again' : '' ) : '' ) . ( 'yes' === ( $s['zero'] ?? '' ) ? ' data-two' : '' );
		$this->start( $s, '', $data );
		echo '<div class="wbwac-cd wbwac-in c-' . esc_attr( $look ) . ( 'yes' === ( $s['colon'] ?? '' ) ? ' has-colon' : '' ) . '"' . ( $over ? ' hidden' : '' ) . '>' . self::el( 'div', 't', self::inline( self::str( $s, 'title' ) ) ) . '<div class="wbwac-units" role="timer">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		$rest = $left;
		foreach ( $words as $k => $w ) {
			$n    = intdiv( $rest, $w[2] );
			$rest = $rest % $w[2];
			$own  = self::str( $s, 'l_' . $k );
			$one  = '' === $own ? $w[0] : $own;
			$many = '' === $own ? $w[1] : $own;
			echo '<div class="wbwac-u' . ( in_array( $look, array( 'card', 'fill', 'line' ), true ) ? ' ' . esc_attr( self::surface( $look ) ) : '' ) . '" data-u="' . (int) $w[2] . '" data-max="' . (int) $w[3] . '" data-one="' . esc_attr( $one ) . '" data-many="' . esc_attr( $many ) . '">' . ( 'ring' === $look ? '<svg viewBox="0 0 100 100" aria-hidden="true"><circle class="wbwac-r0" cx="50" cy="50" r="46" fill="none" stroke-width="6"/><circle class="wbwac-r1" cx="50" cy="50" r="46" fill="none" stroke-width="6" stroke-linecap="round" pathLength="100" style="--a:' . esc_attr( (string) round( min( 1, $n / $w[3] ) * 100, 1 ) ) . '"/></svg>' : '' ) . '<span class="wbwac-un">' . esc_html( 'yes' === ( $s['zero'] ?? '' ) ? sprintf( '%02d', $n ) : (string) $n ) . '</span> <span class="wbwac-ul">' . esc_html( 1 === $n ? $one : $many ) . '</span></div>';
		}
		echo '</div></div>';
		if ( 'text' === $after || 'tpl' === $after ) {
			echo '<div class="wbwac-done" data-done' . ( $over ? '' : ' hidden' ) . '>' . ( 'tpl' === $after ? self::template( $s['tpl'] ?? 0 ) : self::rich( $s['done'] ?? '' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there, or an Elementor template.
		}
		echo '</div>';
	}
}
