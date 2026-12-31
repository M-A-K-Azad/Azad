<?php
/**
 * What the widgets with prices share: periods, currency, the switch, features and tooltips.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWPT_Base extends WBWPT_Widget {

	/** Texts may have simple formatting. */
	public static function inline( $t ) {
		$t = is_scalar( $t ) ? (string) $t : '';
		$t = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t );
		return wp_kses( $t, array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'del' => array(), 'small' => array(), 'sup' => array(), 'sub' => array(), 'br' => array(), 'span' => array( 'style' => true, 'class' => true ), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) );
	}

	protected static function add( $r ) {
		return static function ( $id, $label, $type = C::TEXT, $more = array() ) use ( $r ) {
			$r->add_control( $id, $more + array( 'label' => $label, 'type' => $type ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::SELECT2 ), true ) ? array( 'label_block' => true ) : array() ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::MEDIA ), true ) ? array( 'dynamic' => array( 'active' => true ) ) : array() ) );
		};
	}

	/** Names of products, for the list in the editor. */
	protected static function products() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			if ( WBWPT_Price::woo() ) {
				foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
					$out[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
				}
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ controls */

	protected function preset() {
		$this->pick( 'preset', __( 'Style preset', 'wbw-pricing-table' ), WBWPT_Styles::names(), '', array(), __( 'Colours for all tables of your website. Make your own under Pricing Tables > Style presets.', 'wbw-pricing-table' ) );
	}

	protected function periods_controls( $calc = true, $n = '2' ) {
		$this->open( 'per', __( 'Billing periods', 'wbw-pricing-table' ) );
		$this->pick( 'per', __( 'How many', 'wbw-pricing-table' ), array( '1' => __( 'One price', 'wbw-pricing-table' ), '2' => __( 'Two, such as monthly and yearly', 'wbw-pricing-table' ), '3' => __( 'Three', 'wbw-pricing-table' ) ), $n );
		foreach ( array( 1 => array( __( 'Monthly', 'wbw-pricing-table' ), __( '/month', 'wbw-pricing-table' ) ), 2 => array( __( 'Yearly', 'wbw-pricing-table' ), __( '/month', 'wbw-pricing-table' ) ), 3 => array( __( 'Once', 'wbw-pricing-table' ), '' ) ) as $i => $d ) {
			$if = 1 === $i ? array() : array( 'per' => 2 === $i ? array( '2', '3' ) : '3' );
			if ( 1 === $i ) {
				$this->text( 'p1', sprintf( /* translators: %d: number */ __( 'Name of period %d', 'wbw-pricing-table' ), 1 ), $d[0], array( 'per!' => '1' ) );
			} else {
				$this->text( 'p' . $i, sprintf( /* translators: %d: number */ __( 'Name of period %d', 'wbw-pricing-table' ), $i ), $d[0], $if );
			}
			$this->text( 'u' . $i, __( 'Text after the price', 'wbw-pricing-table' ), $d[1], $if );
		}
		if ( $calc ) {
			$two = array( 'per' => array( '2', '3' ) );
			$this->yes( 'calc', __( 'Calculate empty prices of period 2', 'wbw-pricing-table' ), 'yes', $two, __( 'From the first price, with a reduction. A price that you write yourself always counts more.', 'wbw-pricing-table' ) );
			$yes = $two + array( 'calc' => 'yes' );
			$this->num( 'calc_off', __( 'Reduction in %', 'wbw-pricing-table' ), 20, 0, 100, $yes );
			$this->yes( 'calc_old', __( 'Show the normal price crossed out', 'wbw-pricing-table' ), 'yes', $yes );
			$this->num( 'calc_months', __( 'Months in period 2', 'wbw-pricing-table' ), 12, 1, 120, $two );
			$this->pick( 'calc_show', __( 'Price of period 2 is shown', 'wbw-pricing-table' ), array( 'month' => __( 'Per month', 'wbw-pricing-table' ), 'total' => __( 'For the whole period', 'wbw-pricing-table' ) ), 'month', $two, __( 'With a WooCommerce product that costs the whole year, choose “For the whole period”.', 'wbw-pricing-table' ) );
			$this->text( 'calc_note', __( 'Small text below the price', 'wbw-pricing-table' ), __( '{total} paid once a year', 'wbw-pricing-table' ), $two, __( '{total} = price of the whole period, {month} = price per month.', 'wbw-pricing-table' ) );
		}
		$this->pick( 'start', __( 'Shown first', 'wbw-pricing-table' ), array( '1' => __( 'Period 1', 'wbw-pricing-table' ), '2' => __( 'Period 2', 'wbw-pricing-table' ), '3' => __( 'Period 3', 'wbw-pricing-table' ) ), '1', array( 'per!' => '1' ) );
		$this->text( 'group', __( 'Group', 'wbw-pricing-table' ), '', array( 'per!' => '1' ), __( 'Tables and switches with the same group change together. Empty: all of this page.', 'wbw-pricing-table' ) );
		$this->end_controls_section();
	}

	protected function switch_controls( $ask = true ) {
		$this->open( 'switch', __( 'Switch', 'wbw-pricing-table' ), false, $ask ? array( 'per!' => '1' ) : array() );
		if ( $ask ) {
			$this->yes( 'sw', __( 'Show the switch', 'wbw-pricing-table' ), 'yes', array(), __( 'Turn it off if you use the widget “Billing Switch”.', 'wbw-pricing-table' ) );
		}
		$if = $ask ? array( 'sw' => 'yes' ) : array();
		$this->pick( 'sw_look', __( 'Look', 'wbw-pricing-table' ), array( 'pill' => __( 'Buttons in a row', 'wbw-pricing-table' ), 'flip' => __( 'Switch', 'wbw-pricing-table' ), 'line' => __( 'Underlined', 'wbw-pricing-table' ) ), 'pill', $if );
		$this->text( 'sw_save', __( 'Note next to period 2', 'wbw-pricing-table' ), $ask ? __( 'Save {save} %', 'wbw-pricing-table' ) : __( 'Save 20 %', 'wbw-pricing-table' ), $if, $ask ? __( '{save} is calculated from your prices.', 'wbw-pricing-table' ) : '' );
		$this->text( 'sw_name', __( 'Name for screen readers', 'wbw-pricing-table' ), __( 'Billing period', 'wbw-pricing-table' ), $if );
		$this->end_controls_section();
	}

	protected function money_controls() {
		$cur = array();
		foreach ( WBWPT_Price::currencies() as $k => $v ) {
			$cur[ $k ] = $k . ' (' . $v . ')';
		}
		$this->open( 'money', __( 'Currency', 'wbw-pricing-table' ) );
		$this->pick( 'cur', __( 'Currency', 'wbw-pricing-table' ), array( '' => __( 'As under Settings', 'wbw-pricing-table' ), 'own' => __( 'My own sign', 'wbw-pricing-table' ), 'woo' => __( 'As in WooCommerce', 'wbw-pricing-table' ) ) + $cur );
		$this->text( 'sym', __( 'Sign', 'wbw-pricing-table' ), '€', array( 'cur' => 'own' ) );
		$this->pick( 'pos', __( 'Place of the sign', 'wbw-pricing-table' ), array( '' => __( 'As under Settings', 'wbw-pricing-table' ) ) + WBWPT_Price::places() );
		$this->pick( 'fmt', __( 'Numbers', 'wbw-pricing-table' ), array( '' => __( 'As under Settings', 'wbw-pricing-table' ) ) + WBWPT_Price::formats() );
		$this->pick( 'dec', __( 'Decimals', 'wbw-pricing-table' ), array( 'auto' => __( 'Only if there are any', 'wbw-pricing-table' ), 'yes' => __( 'Always', 'wbw-pricing-table' ), 'no' => __( 'Never (rounded)', 'wbw-pricing-table' ) ), 'auto' );
		$this->yes( 'small', __( 'Small decimals', 'wbw-pricing-table' ), '' );
		$this->end_controls_section();
	}

	protected function switch_style( $if = array() ) {
		$this->open( 's_switch', __( 'Switch', 'wbw-pricing-table' ), true, $if );
		$this->side( 'sw_side', '.wbwpt-switch', '--pt-swside' );
		$this->typo( 'sw_t', '.wbwpt-switch' );
		$this->color( 'sw_c', __( 'Text', 'wbw-pricing-table' ), '.wbwpt-switch', '--pt-swink' );
		$this->color( 'sw_b', __( 'Background', 'wbw-pricing-table' ), '.wbwpt-switch', '--pt-swbg' );
		$this->color( 'sw_on', __( 'Chosen: background', 'wbw-pricing-table' ), '.wbwpt-switch', '--pt-swon' );
		$this->color( 'sw_onc', __( 'Chosen: text', 'wbw-pricing-table' ), '.wbwpt-switch', '--pt-swonink' );
		$this->color( 'sw_nc', __( 'Note: text', 'wbw-pricing-table' ), '.wbwpt-save', 'color' );
		$this->color( 'sw_nb', __( 'Note: background', 'wbw-pricing-table' ), '.wbwpt-save', 'background' );
		$this->size( 'sw_gap', __( 'Space below', 'wbw-pricing-table' ), '.wbwpt-switch', 'margin-bottom', 100 );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------ output */

	protected static function group( $s ) {
		return sanitize_title( $s['group'] ?? '' );
	}

	/** Opens the outer box. */
	protected function start( $s, $class = '', $more = '' ) {
		$preset = $s['preset'] ?? '';
		$per    = (int) ( $s['per'] ?? 1 );
		echo '<div class="wbwpt' . esc_attr( ( isset( WBWPT_Styles::own_and_ready()[ $preset ] ) ? ' is-' . $preset : '' ) . ( $class ? ' ' . $class : '' ) ) . '"' . ( $per > 1 ? ' data-wbwpt="' . esc_attr( self::group( $s ) ) . '" data-start="' . (int) WBWPT_Price::start( $s ) . '"' : '' ) . $more . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $more is made of fixed texts and escaped values.
	}

	protected function toggle( $s, $save = 0 ) {
		$look = in_array( $s['sw_look'] ?? '', array( 'flip', 'line' ), true ) ? $s['sw_look'] : 'pill';
		$all  = WBWPT_Price::periods( $s );
		$look = 'flip' === $look && 2 !== count( $all ) ? 'pill' : $look;
		$now  = WBWPT_Price::start( $s );
		$note = trim( (string) ( $s['sw_save'] ?? '' ) );
		$note = false !== strpos( $note, '{save}' ) ? ( $save > 0 ? str_replace( '{save}', $save, $note ) : '' ) : $note;
		echo '<div class="wbwpt-switch is-' . esc_attr( $look ) . '" role="radiogroup" aria-label="' . esc_attr( $s['sw_name'] ?? '' ) . '">';
		foreach ( $all as $i => $p ) {
			echo '<label class="wbwpt-opt"><input type="radio" name="wbwpt-' . esc_attr( $this->get_id() ) . '" value="' . (int) $i . '"' . checked( $i, $now, false ) . '><span>' . esc_html( $p['name'] ) . '</span>' . ( 2 === $i && $note ? ' <span class="wbwpt-save">' . esc_html( $note ) . '</span>' : '' ) . '</label>';
			if ( 'flip' === $look && 1 === $i ) {
				echo '<span class="wbwpt-track" data-flip aria-hidden="true"></span>';
			}
		}
		echo '</div><span class="wbwpt-sr" role="status" data-say></span>';
	}

	/** Without JavaScript all prices are visible, and the switch is not. */
	protected static function no_js() {
		static $done = false;
		if ( ! $done && ! self::editing() ) {
			$done = true;
			echo '<noscript><style>.wbwpt [data-p][hidden],.wbwpt .is-fold[hidden]{display:revert!important}.wbwpt-switch,.wbwpt-more{display:none!important}</style></noscript>';
		}
	}

	/** A small "i" with an explanation. */
	protected static function tip( $text, $about = '' ) {
		static $n = 0;
		if ( '' === trim( (string) $text ) ) {
			return '';
		}
		$id = 'wbwpt-tip-' . ( ++$n ) . wp_rand( 100, 999 );
		return '<span class="wbwpt-tip"><button type="button" aria-describedby="' . $id . '" aria-label="' . esc_attr( $about ? sprintf( /* translators: %s: feature */ __( 'Explanation: %s', 'wbw-pricing-table' ), wp_strip_all_tags( $about ) ) : __( 'Explanation', 'wbw-pricing-table' ) ) . '">' . WBWPT_Icons::svg( 'info' ) . '</button><span role="tooltip" id="' . $id . '">' . self::inline( $text ) . '</span></span>';
	}

	/** Lines "+ text | explanation", "- text" and "# heading" as a list. */
	protected static function lines( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $l ) {
			$l = trim( $l );
			if ( '' === $l ) {
				continue;
			}
			$type = 'yes';
			if ( preg_match( '/^([+#]|[-–−])\s+(.*)$/u', $l, $m ) ) {
				$type = '+' === $m[1] ? 'yes' : ( '#' === $m[1] ? 'head' : 'no' );
				$l    = $m[2];
			}
			$p     = array_map( 'trim', explode( '|', $l, 2 ) );
			$out[] = array( 'type' => $type, 'text' => $p[0], 'tip' => $p[1] ?? '' );
		}
		return $out;
	}

	protected static function bool( $v ) {
		$v = mb_strtolower( trim( (string) $v ) );
		if ( in_array( $v, array( 'yes', '✓', '✔', '+', mb_strtolower( __( 'yes', 'wbw-pricing-table' ) ) ), true ) ) {
			return true;
		}
		return in_array( $v, array( '', 'no', '✗', '✕', '-', '–', mb_strtolower( __( 'no', 'wbw-pricing-table' ) ) ), true ) ? false : null;
	}

	/** Price, old price, unit and small text in every period. */
	protected function price( $plan, $s, $m, $full = true ) {
		$now = WBWPT_Price::start( $s );
		foreach ( $plan as $i => $p ) {
			$old = is_float( $p['old'] ) || is_int( $p['old'] ) ? (float) $p['old'] : WBWPT_Price::parse( $p['old'] );
			echo '<div class="wbwpt-price" data-p="' . (int) $i . '"' . ( $i === $now ? '' : ' hidden' ) . '>';
			if ( '' !== trim( (string) $p['from'] ) && null !== $p['n'] ) {
				echo '<span class="wbwpt-from">' . esc_html( $p['from'] ) . '</span> ';
			}
			if ( null !== $old && $old !== $p['n'] ) {
				echo '<del class="wbwpt-old"><span class="wbwpt-sr">' . esc_html__( 'Before:', 'wbw-pricing-table' ) . ' </span>' . esc_html( WBWPT_Price::text( $old, $m ) ) . '</del> ';
			}
			echo '<span class="wbwpt-amount">' . WBWPT_Price::html( $p['v'], $m ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			if ( '' !== trim( (string) $p['unit'] ) && null !== $p['n'] ) {
				echo ' <span class="wbwpt-unit">' . esc_html( $p['unit'] ) . '</span>';
			}
			if ( $full ) {
				echo '<span class="wbwpt-note2">' . self::inline( $p['note'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		}
	}

	/** One button, or one for each period if the links differ. */
	protected function button( $text, $plan, $s, $about, $class = '' ) {
		if ( '' === trim( (string) $text ) ) {
			return;
		}
		$urls = array_unique( array_map( static function ( $p ) {
			return (string) ( $p['link']['url'] ?? '' );
		}, $plan ) );
		$now  = WBWPT_Price::start( $s );
		$list = 1 === count( $urls ) ? array( 0 => reset( $plan ) ) : $plan;
		foreach ( $list as $i => $p ) {
			$l   = is_array( $p['link'] ) ? $p['link'] : array();
			$url = (string) ( $l['url'] ?? '' );
			$at  = $i ? ' data-p="' . (int) $i . '"' . ( $i === $now ? '' : ' hidden' ) : '';
			$rel = trim( ( ! empty( $l['is_external'] ) ? 'noopener ' : '' ) . ( ! empty( $l['nofollow'] ) ? 'nofollow' : '' ) );
			$sr  = $about ? '<span class="wbwpt-sr">: ' . esc_html( wp_strip_all_tags( $about ) ) . '</span>' : '';
			if ( $p['gone'] ) {
				echo '<span class="wbwpt-btn is-gone' . esc_attr( $class ) . '"' . $at . '>' . esc_html__( 'Sold out', 'wbw-pricing-table' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				continue;
			}
			echo '<a class="wbwpt-btn' . esc_attr( $class ) . '"' . ( '' === $url ? '' : ' href="' . esc_url( $url ) . '"' ) . $at . ( ! empty( $l['is_external'] ) ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' ) . '>' . self::inline( $text ) . $sr . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
