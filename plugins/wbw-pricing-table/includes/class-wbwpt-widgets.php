<?php
/**
 * The widgets: pricing table, single card, comparison, switch, price list.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

/** What the table and the single card share. */
abstract class WBWPT_Cards extends WBWPT_Base {

	/** Fields of one plan. $a adds one control. */
	protected static function plan_fields( $a, $tabs = null ) {
		$item = '{{WRAPPER}} .wbwpt-plans ' . ( $tabs ? '{{CURRENT_ITEM}}' : '.wbwpt-plan' );
		$tab = static function ( $id, $label ) use ( $tabs ) {
			if ( $tabs ) {
				if ( 'text' !== $id ) {
					$tabs->end_controls_tab();
				}
				$tabs->start_controls_tab( 't_' . $id, array( 'label' => $label ) );
			}
		};
		$tab( 'text', __( 'Plan', 'wbw-pricing-table' ) );
		$a( 'title', __( 'Name', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'My plan', 'wbw-pricing-table' ) ) );
		$a( 'sub', __( 'Short description', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 2 ) );
		$a( 'icon', __( 'Icon', 'wbw-pricing-table' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false ) );
		$a( 'image', __( 'Or a picture', 'wbw-pricing-table' ), C::MEDIA );
		if ( $tabs ) {
			$a( 'list', __( 'Features, one per line', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 9, 'default' => __( 'First feature', 'wbw-pricing-table' ) . "\n" . __( 'Second feature', 'wbw-pricing-table' ) . "\n- " . __( 'Not included', 'wbw-pricing-table' ), 'description' => __( '“- ” in front: not included. “# ” in front: heading. After “|”: an explanation that opens with a small i. **bold**.', 'wbw-pricing-table' ) ) );
		}
		$a( 'btn', __( 'Button', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'Choose', 'wbw-pricing-table' ) ) );
		$a( 'link', __( 'Link', 'wbw-pricing-table' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'foot', __( 'Text below the button', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 2 ) );

		$tab( 'price', __( 'Price', 'wbw-pricing-table' ) );
		$a( 'src', __( 'Price comes from', 'wbw-pricing-table' ), C::SELECT, array( 'options' => array( '' => __( 'Here', 'wbw-pricing-table' ), 'product' => __( 'WooCommerce product', 'wbw-pricing-table' ) ), 'default' => '' ) );
		$own  = array( 'src' => '' );
		$shop = array( 'src' => 'product' );
		foreach ( array( 1, 2, 3 ) as $i ) {
			$n = sprintf( /* translators: %d: number of the period */ __( 'Period %d', 'wbw-pricing-table' ), $i ) . ': ';
			$a( 'prod' . $i, $n . __( 'product', 'wbw-pricing-table' ), C::SELECT2, array( 'options' => self::products(), 'condition' => $shop, 'separator' => 'before', 'description' => 1 === $i ? ( WBWPT_Price::woo() ? __( 'Price, reduced price and the link to the cart come from the product.', 'wbw-pricing-table' ) : __( 'WooCommerce is not active.', 'wbw-pricing-table' ) ) : '' ) );
			$a( 'price' . $i, $n . __( 'price', 'wbw-pricing-table' ), C::TEXT, array( 'condition' => $own, 'separator' => 'before', 'placeholder' => 1 === $i ? '29' : __( 'empty', 'wbw-pricing-table' ), 'description' => 1 === $i ? __( 'A number, or a word such as Free.', 'wbw-pricing-table' ) : ( 2 === $i ? __( 'Empty: calculated as set under Billing periods.', 'wbw-pricing-table' ) : '' ) ) );
			$a( 'old' . $i, $n . __( 'price before', 'wbw-pricing-table' ), C::TEXT, array( 'condition' => $own ) );
			$a( 'unit' . $i, $n . __( 'text after the price', 'wbw-pricing-table' ), C::TEXT );
			$a( 'note' . $i, $n . __( 'small text', 'wbw-pricing-table' ), C::TEXT );
			if ( $i > 1 ) {
				$a( 'link' . $i, $n . __( 'own link', 'wbw-pricing-table' ), C::URL, array( 'description' => __( 'Empty: the link of the button.', 'wbw-pricing-table' ) ) );
			}
		}
		$a( 'from', __( 'Word before the price', 'wbw-pricing-table' ), C::TEXT, array( 'placeholder' => __( 'from', 'wbw-pricing-table' ), 'condition' => $own, 'separator' => 'before' ) );

		$tab( 'look', __( 'Look', 'wbw-pricing-table' ) );
		$a( 'top', __( 'Highlight this plan', 'wbw-pricing-table' ), C::SWITCHER );
		$a( 'badge', __( 'Ribbon', 'wbw-pricing-table' ), C::TEXT, array( 'placeholder' => __( 'Most popular', 'wbw-pricing-table' ) ) );
		$a( 'badge_c', __( 'Colour of the ribbon', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-badge: {{VALUE}};' ) ) );
		$a( 'badge_t', __( 'Text of the ribbon', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-badgeink: {{VALUE}};' ) ) );
		$a( 'acc', __( 'Main colour', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-acc: {{VALUE}}; --pt-topacc: {{VALUE}};' ) ) );
		$a( 'on', __( 'Text on the main colour', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-on: {{VALUE}}; --pt-topon: {{VALUE}};' ) ) );
		$a( 'bg', __( 'Background', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-card: {{VALUE}};' ) ) );
		$a( 'ink', __( 'Text', 'wbw-pricing-table' ), C::COLOR, array( 'selectors' => array( $item => '--pt-cardink: {{VALUE}}; --pt-cardsoft: {{VALUE}};' ) ) );
		$a( 'photo', __( 'Background picture', 'wbw-pricing-table' ), C::MEDIA );
		$a( 'day1', __( 'Shown from (date)', 'wbw-pricing-table' ), C::TEXT, array( 'placeholder' => '2027-01-31', 'separator' => 'before' ) );
		$a( 'day2', __( 'Shown until (date)', 'wbw-pricing-table' ), C::TEXT, array( 'placeholder' => '2027-02-28', 'description' => __( 'Including this day, in the time zone of your website.', 'wbw-pricing-table' ) ) );
		if ( $tabs ) {
			$tabs->end_controls_tab();
		}
	}

	protected function look_controls( $many = true ) {
		$this->open( 'look', __( 'Look', 'wbw-pricing-table' ) );
		$this->preset();
		$this->pick( 'look', __( 'Shape', 'wbw-pricing-table' ), array( 'line' => __( 'Cards with a line', 'wbw-pricing-table' ), 'soft' => __( 'Cards with a shadow', 'wbw-pricing-table' ), 'head' => __( 'Coloured head', 'wbw-pricing-table' ), 'bare' => __( 'Without a card', 'wbw-pricing-table' ), 'full' => __( 'Filled with colour', 'wbw-pricing-table' ) ) + ( $many ? array( 'join' => __( 'Joined columns', 'wbw-pricing-table' ) ) : array() ), 'line' );
		$this->pick( 'order', __( 'Order', 'wbw-pricing-table' ), array( '' => __( 'Name, price, button, features', 'wbw-pricing-table' ), 'list' => __( 'Name, price, features, button', 'wbw-pricing-table' ), 'price' => __( 'Price first', 'wbw-pricing-table' ) ), 'list' );
		$this->pick( 'ribbon', __( 'Ribbon', 'wbw-pricing-table' ), array( 'pill' => __( 'On the edge', 'wbw-pricing-table' ), 'corner' => __( 'Across the corner', 'wbw-pricing-table' ), 'bar' => __( 'Bar at the top', 'wbw-pricing-table' ), 'tag' => __( 'Next to the name', 'wbw-pricing-table' ), 'flag' => __( 'Flag at the side', 'wbw-pricing-table' ) ), 'pill' );
		$this->pick( 'mark', __( 'Sign before features', 'wbw-pricing-table' ), array( 'check' => __( 'Tick', 'wbw-pricing-table' ), 'circle' => __( 'Tick in a circle', 'wbw-pricing-table' ), 'full' => __( 'Tick in a filled circle', 'wbw-pricing-table' ), 'star' => __( 'Star', 'wbw-pricing-table' ), 'arrow' => __( 'Arrow', 'wbw-pricing-table' ), 'plus' => __( 'Plus', 'wbw-pricing-table' ), 'dot' => __( 'Dot', 'wbw-pricing-table' ), 'none' => __( 'None', 'wbw-pricing-table' ) ), 'check' );
		$this->pick( 'missing', __( 'Features that are not included', 'wbw-pricing-table' ), array( 'dim' => __( 'Light, with a cross', 'wbw-pricing-table' ), 'strike' => __( 'Crossed out', 'wbw-pricing-table' ), 'hide' => __( 'Not shown', 'wbw-pricing-table' ) ), 'dim' );
		$this->yes( 'lines', __( 'Lines between features', 'wbw-pricing-table' ), '' );
		$this->num( 'fold', __( 'Show only this many features', 'wbw-pricing-table' ), '', 1, 100, array(), __( 'The others open with a button. Empty: all.', 'wbw-pricing-table' ) );
		$this->text( 'more', __( 'Text of this button', 'wbw-pricing-table' ), __( 'All features', 'wbw-pricing-table' ), array( 'fold!' => '' ) );
		$this->text( 'less', __( 'Text when they are open', 'wbw-pricing-table' ), __( 'Fewer features', 'wbw-pricing-table' ), array( 'fold!' => '' ) );
		$this->pick( 'tag', __( 'Name is a', 'wbw-pricing-table' ), self::tags(), 'h3' );
		$this->side( 'side', '.wbwpt-plan', '--pt-side' );
		$this->pick( 'btn_look', __( 'Buttons', 'wbw-pricing-table' ), array( 'line' => __( 'With a line, filled in the highlighted plan', 'wbw-pricing-table' ), 'full' => __( 'All filled', 'wbw-pricing-table' ), 'link' => __( 'Only text', 'wbw-pricing-table' ) ), 'line' );
		$this->end_controls_section();
	}

	protected function motion_controls( $many = true ) {
		$this->open( 'move', __( 'Movement', 'wbw-pricing-table' ) );
		$this->pick( 'enter', __( 'When it comes into view', 'wbw-pricing-table' ), array( '' => __( 'None', 'wbw-pricing-table' ), 'fade' => __( 'Fade in', 'wbw-pricing-table' ), 'up' => __( 'From below', 'wbw-pricing-table' ), 'zoom' => __( 'Grow', 'wbw-pricing-table' ), 'flip' => __( 'Turn', 'wbw-pricing-table' ) ) );
		if ( $many ) {
			$this->num( 'delay', __( 'One after the other: pause in ms', 'wbw-pricing-table' ), 100, 0, 1000, array( 'enter!' => '' ) );
		}
		$this->pick( 'hover', __( 'Under the mouse', 'wbw-pricing-table' ), array( '' => __( 'None', 'wbw-pricing-table' ), 'lift' => __( 'Rise', 'wbw-pricing-table' ), 'grow' => __( 'Grow', 'wbw-pricing-table' ), 'line' => __( 'Coloured line', 'wbw-pricing-table' ), 'glow' => __( 'Glow', 'wbw-pricing-table' ) ) );
		$this->pick( 'swap', __( 'When prices change', 'wbw-pricing-table' ), array( 'fade' => __( 'Fade in', 'wbw-pricing-table' ), 'slide' => __( 'Slide in', 'wbw-pricing-table' ), '' => __( 'None', 'wbw-pricing-table' ) ), 'fade', array( 'per!' => '1' ) );
		$this->end_controls_section();
	}

	protected function card_style( $many = true ) {
		$p = '.wbwpt-plan';
		$this->open( 's_card', __( 'Card', 'wbw-pricing-table' ), true );
		$this->color( 'c_acc', __( 'Main colour', 'wbw-pricing-table' ), $p, '--pt-topacc: {{VALUE}}; --pt-acc' );
		$this->color( 'c_on', __( 'Text on the main colour', 'wbw-pricing-table' ), $p, '--pt-topon: {{VALUE}}; --pt-on' );
		$this->back( 'c_back', $p );
		$this->border( 'c_border', $p );
		$this->shadow( 'c_shadow', $p );
		$this->size( 'c_r', __( 'Round corners', 'wbw-pricing-table' ), $many ? '.wbwpt' : '.wbwpt', '--pt-r', 60 );
		$this->box( 'c_pad', __( 'Space inside', 'wbw-pricing-table' ), $p, '--pt-none: 0; padding' );
		$this->end_controls_section();
		if ( $many ) {
			$t = '.wbwpt-plan.is-top';
			$this->open( 's_top', __( 'Highlighted plan', 'wbw-pricing-table' ), true );
			$this->back( 'h_back', $t );
			$this->color( 'h_ink', __( 'Text', 'wbw-pricing-table' ), $t, '--pt-cardink' );
			$this->color( 'h_soft', __( 'Small text', 'wbw-pricing-table' ), $t, '--pt-cardsoft' );
			$this->color( 'h_acc', __( 'Main colour', 'wbw-pricing-table' ), $t, '--pt-topacc: {{VALUE}}; --pt-acc' );
			$this->color( 'h_on', __( 'Text on the main colour', 'wbw-pricing-table' ), $t, '--pt-topon: {{VALUE}}; --pt-on' );
			$this->border( 'h_border', $t );
			$this->shadow( 'h_shadow', $t );
			$this->size( 'h_up', __( 'Higher than the others', 'wbw-pricing-table' ), '.wbwpt-plans', '--pt-up', 40 );
			$this->end_controls_section();
		}
		$this->open( 's_icon', __( 'Icon and picture', 'wbw-pricing-table' ), true );
		$this->color( 'i_c', __( 'Colour', 'wbw-pricing-table' ), '.wbwpt-ic', 'color' );
		$this->color( 'i_b', __( 'Background', 'wbw-pricing-table' ), '.wbwpt-ic', '--pt-icpad: 14px; background' );
		$this->size( 'i_s', __( 'Size', 'wbw-pricing-table' ), '.wbwpt-ic', '--pt-ic', 200 );
		$this->size( 'i_r', __( 'Round corners', 'wbw-pricing-table' ), '.wbwpt-ic', 'border-radius', 100 );
		$this->end_controls_section();
		$this->text_style( 'title', __( 'Name', 'wbw-pricing-table' ), '.wbwpt-title' );
		$this->text_style( 'sub', __( 'Short description', 'wbw-pricing-table' ), '.wbwpt-sub' );
		$this->open( 's_price', __( 'Price', 'wbw-pricing-table' ), true );
		$this->color( 'pr_c', __( 'Colour', 'wbw-pricing-table' ), '.wbwpt-amount' );
		$this->typo( 'pr_t', '.wbwpt-num' );
		$this->typo( 'pr_cur', '.wbwpt-cur', array(), __( 'Sign', 'wbw-pricing-table' ) );
		$this->color( 'pr_uc', __( 'Text after the price', 'wbw-pricing-table' ), '.wbwpt-unit' );
		$this->typo( 'pr_ut', '.wbwpt-unit', array(), __( 'Text after the price', 'wbw-pricing-table' ) );
		$this->color( 'pr_oc', __( 'Price before', 'wbw-pricing-table' ), '.wbwpt-old' );
		$this->typo( 'pr_ot', '.wbwpt-old', array(), __( 'Price before', 'wbw-pricing-table' ) );
		$this->color( 'pr_nc', __( 'Small text', 'wbw-pricing-table' ), '.wbwpt-note2' );
		$this->typo( 'pr_nt', '.wbwpt-note2', array(), __( 'Small text', 'wbw-pricing-table' ) );
		$this->end_controls_section();
		$this->open( 's_list', __( 'Features', 'wbw-pricing-table' ), true );
		$this->color( 'f_c', __( 'Text', 'wbw-pricing-table' ), '.wbwpt-list' );
		$this->typo( 'f_t', '.wbwpt-list' );
		$this->color( 'f_i', __( 'Sign', 'wbw-pricing-table' ), '.wbwpt-list', '--pt-mark' );
		$this->color( 'f_no', __( 'Not included', 'wbw-pricing-table' ), '.wbwpt-list .is-no' );
		$this->color( 'f_h', __( 'Headings', 'wbw-pricing-table' ), '.wbwpt-list .is-head' );
		$this->color( 'f_l', __( 'Lines', 'wbw-pricing-table' ), '.wbwpt-list', '--pt-line' );
		$this->size( 'f_g', __( 'Space between', 'wbw-pricing-table' ), '.wbwpt-list', '--pt-fg', 40 );
		$this->end_controls_section();
		$this->button_style( 'btn', __( 'Button', 'wbw-pricing-table' ), '.wbwpt-btn' );
		$this->button_style( 'btn2', __( 'Button of the highlighted plan', 'wbw-pricing-table' ), '.wbwpt-plan.is-top .wbwpt-btn' );
		$this->open( 's_ribbon', __( 'Ribbon', 'wbw-pricing-table' ), true );
		$this->color( 'r_c', __( 'Text', 'wbw-pricing-table' ), '.wbwpt-badge', '--pt-badgeink' );
		$this->color( 'r_b', __( 'Background', 'wbw-pricing-table' ), '.wbwpt-badge', '--pt-badge' );
		$this->typo( 'r_t', '.wbwpt-badge' );
		$this->end_controls_section();
		$this->open( 's_tip', __( 'Explanations', 'wbw-pricing-table' ), true );
		$this->color( 't_c', __( 'Text', 'wbw-pricing-table' ), '.wbwpt-tip [role=tooltip]' );
		$this->color( 't_b', __( 'Background', 'wbw-pricing-table' ), '.wbwpt-tip [role=tooltip]', '--pt-tip' );
		$this->color( 't_i', __( 'Sign', 'wbw-pricing-table' ), '.wbwpt-tip button' );
		$this->size( 't_w', __( 'Width', 'wbw-pricing-table' ), '.wbwpt-tip [role=tooltip]', 'width', 400 );
		$this->end_controls_section();
		$this->switch_style( array( 'per!' => '1' ) );
	}

	/* ------------------------------------------------------------ output */

	/** Dates of a plan: is it shown today? */
	protected static function today( $p ) {
		$now = wp_date( 'Y-m-d' );
		$ok  = static function ( $d ) {
			return is_string( $d ) && preg_match( '/^\d{4}-\d{2}-\d{2}/', trim( $d ) ) ? substr( trim( $d ), 0, 10 ) : '';
		};
		$a = $ok( $p['day1'] ?? '' );
		$b = $ok( $p['day2'] ?? '' );
		return self::editing() || ( ( ! $a || $now >= $a ) && ( ! $b || $now <= $b ) );
	}

	protected function features( $list, $s, $id ) {
		$list = array_values( array_filter( $list, static function ( $f ) use ( $s ) {
			return 'no' !== $f['type'] || 'hide' !== ( $s['missing'] ?? '' );
		} ) );
		if ( ! $list ) {
			return;
		}
		$signs = array( 'check' => 'check', 'circle' => 'circle-check', 'full' => 'check', 'star' => 'star', 'arrow' => 'arrow-right', 'plus' => 'plus' );
		$mark  = $s['mark'] ?? 'check';
		$fold  = (int) ( $s['fold'] ?? 0 );
		$fold  = $fold > 0 && $fold < count( $list ) ? $fold : 0;
		echo '<ul class="wbwpt-list is-' . esc_attr( $mark ) . ( 'yes' === ( $s['lines'] ?? '' ) ? ' has-lines' : '' ) . ( 'strike' === ( $s['missing'] ?? '' ) ? ' is-strike' : '' ) . '" id="' . esc_attr( $id ) . '" role="list">';
		foreach ( $list as $i => $f ) {
			$no = 'no' === $f['type'];
			echo '<li class="is-' . esc_attr( $f['type'] ) . ( $fold && $i >= $fold ? ' is-fold" hidden' : '"' ) . ( empty( $f['color'] ) ? '' : ' style="--pt-mark:' . esc_attr( $f['color'] ) . '"' ) . '>';
			if ( 'head' !== $f['type'] ) {
				if ( ! empty( $f['icon']['value'] ) ) {
					echo '<span class="wbwpt-m">';
					\Elementor\Icons_Manager::render_icon( $f['icon'], array( 'aria-hidden' => 'true' ) );
					echo '</span>';
				} elseif ( 'none' !== $mark ) {
					echo '<span class="wbwpt-m">' . ( $no ? WBWPT_Icons::svg( 'x' ) : ( isset( $signs[ $mark ] ) ? WBWPT_Icons::svg( $signs[ $mark ] ) : '' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed drawings.
				}
			}
			echo '<span class="wbwpt-t">' . ( $no ? '<span class="wbwpt-sr">' . esc_html__( 'Not included:', 'wbw-pricing-table' ) . ' </span>' : '' ) . self::inline( $f['text'] ) . self::tip( $f['tip'], $f['text'] ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
		if ( $fold ) {
			echo '<button type="button" class="wbwpt-more" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-less="' . esc_attr( $s['less'] ?? '' ) . '"><span>' . esc_html( $s['more'] ?? '' ) . '</span>' . WBWPT_Icons::svg( 'chevron-down' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/** One plan as a card. */
	protected function card( $p, $plan, $list, $s, $m, $id, $nr ) {
		$top   = 'yes' === ( $p['top'] ?? '' );
		$tag   = isset( self::tags()[ $s['tag'] ?? '' ] ) ? $s['tag'] : 'h3';
		$rib   = $s['ribbon'] ?? 'pill';
		$badge = '' !== trim( (string) ( $p['badge'] ?? '' ) ) ? '<span class="wbwpt-badge is-' . esc_attr( $rib ) . '"><span>' . esc_html( $p['badge'] ) . '</span></span>' : '';
		$photo = empty( $p['photo']['url'] ) ? '' : ' style="background-image:url(' . esc_url( $p['photo']['url'] ) . ')"';
		$btn   = 'full' === ( $s['btn_look'] ?? '' ) || ( $top && 'line' === ( $s['btn_look'] ?? '' ) ) ? ' is-full' : ( 'link' === ( $s['btn_look'] ?? '' ) ? ' is-link' : '' );
		echo '<div class="wbwpt-plan' . ( $top ? ' is-top' : '' ) . ( $badge ? ' has-' . esc_attr( $rib ) : '' ) . ( $photo ? ' has-photo' : '' ) . ( empty( $p['_id'] ) ? '' : ' elementor-repeater-item-' . esc_attr( $p['_id'] ) ) . '" role="group" aria-labelledby="' . esc_attr( $id ) . '-t" data-nr="' . (int) $nr . '"' . $photo . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $badge && 'tag' !== $rib ) {
			echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<div class="wbwpt-head">';
		if ( ! empty( $p['image']['url'] ) ) {
			echo '<div class="wbwpt-ic is-img"><img src="' . esc_url( $p['image']['url'] ) . '" alt="" loading="lazy"></div>';
		} elseif ( ! empty( $p['icon']['value'] ) ) {
			echo '<div class="wbwpt-ic">';
			\Elementor\Icons_Manager::render_icon( $p['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</div>';
		}
		echo '<' . $tag . ' class="wbwpt-title" id="' . esc_attr( $id ) . '-t">' . self::inline( $p['title'] ?? '' ) . ( $badge && 'tag' === $rib ? ' ' . $badge : '' ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( '' !== trim( (string) ( $p['sub'] ?? '' ) ) ) {
			echo '<div class="wbwpt-sub">' . self::inline( nl2br( $p['sub'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div><div class="wbwpt-prices">';
		$this->price( $plan, $s, $m );
		echo '</div><div class="wbwpt-body">';
		$this->features( $list, $s, $id . '-f' );
		echo '</div><div class="wbwpt-act">';
		$this->button( $p['btn'] ?? '', $plan, $s, $p['title'] ?? '', $btn );
		if ( '' !== trim( (string) ( $p['foot'] ?? '' ) ) ) {
			echo '<div class="wbwpt-foot">' . self::inline( nl2br( $p['foot'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div></div>';
	}

	protected static function classes( $s ) {
		$out = 'look-' . sanitize_html_class( $s['look'] ?? 'line' ) . ' order-' . sanitize_html_class( ( $s['order'] ?? '' ) ? $s['order'] : 'btn' );
		foreach ( array( 'hover', 'swap', 'enter' ) as $k ) {
			$out .= empty( $s[ $k ] ) ? '' : ' ' . $k . '-' . sanitize_html_class( $s[ $k ] );
		}
		return $out;
	}
}

class WBWPT_W_table extends WBWPT_Cards {

	const KEY = 'table';

	protected function register_controls() {
		$this->open( 'plans', __( 'Plans', 'wbw-pricing-table' ) );
		$r = new \Elementor\Repeater();
		$r->start_controls_tabs( 'tabs' );
		self::plan_fields( self::add( $r ), $r );
		$r->end_controls_tabs();
		$list = __( 'One website', 'wbw-pricing-table' ) . "\n" . __( '10 GB of space', 'wbw-pricing-table' ) . "\n";
		$this->add_control( 'plans', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}{{{ "yes" === top ? " ★" : "" }}}', 'default' => array(
			array( 'title' => __( 'Basic', 'wbw-pricing-table' ), 'price1' => '9', 'list' => $list . '- ' . __( 'Support by phone', 'wbw-pricing-table' ), 'btn' => __( 'Choose', 'wbw-pricing-table' ) ),
			array( 'title' => __( 'Plus', 'wbw-pricing-table' ), 'price1' => '19', 'top' => 'yes', 'badge' => __( 'Most popular', 'wbw-pricing-table' ), 'list' => $list . __( 'Support by phone', 'wbw-pricing-table' ) . ' | ' . __( 'Monday to Friday, 9 to 17', 'wbw-pricing-table' ), 'btn' => __( 'Choose', 'wbw-pricing-table' ) ),
			array( 'title' => __( 'Pro', 'wbw-pricing-table' ), 'price1' => '39', 'list' => $list . __( 'Support by phone', 'wbw-pricing-table' ), 'btn' => __( 'Choose', 'wbw-pricing-table' ) ),
		) ) );
		$this->end_controls_section();
		$this->periods_controls();
		$this->switch_controls();
		$this->money_controls();
		$this->look_controls();
		$this->open( 'cols', __( 'Columns and phones', 'wbw-pricing-table' ) );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-pricing-table' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Automatic', 'wbw-pricing-table' ) ) + array_combine( range( 1, 6 ), range( 1, 6 ) ), 'default' => '', 'mobile_default' => '1', 'selectors' => array( '{{WRAPPER}} .wbwpt-plans' => '--pt-cols: {{VALUE}}; --pt-min: 0px;' ) ) );
		$this->size( 'min', __( 'Narrowest column (automatic)', 'wbw-pricing-table' ), '.wbwpt-plans', '--pt-min', 500, array( 'cols' => '' ) );
		$this->size( 'gap', __( 'Space between', 'wbw-pricing-table' ), '.wbwpt-plans', '--pt-gap', 80 );
		$this->size( 'wide', __( 'Largest width', 'wbw-pricing-table' ), '.wbwpt-plans', 'max-width', 1600, array(), array( 'px', '%' ) );
		$this->pick( 'phone', __( 'On phones', 'wbw-pricing-table' ), array( '' => __( 'Below each other', 'wbw-pricing-table' ), 'first' => __( 'Below each other, highlighted plan first', 'wbw-pricing-table' ), 'swipe' => __( 'Next to each other, to swipe', 'wbw-pricing-table' ) ) );
		$this->end_controls_section();
		$this->motion_controls();
		$this->card_style();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$m     = WBWPT_Price::money( $s );
		$cards = array();
		$plans = array();
		foreach ( is_array( $s['plans'] ?? null ) ? $s['plans'] : array() as $p ) {
			if ( self::today( $p ) ) {
				$cards[] = $p;
				$plans[] = WBWPT_Price::plan( $p, $s, $m );
			}
		}
		if ( ! $cards ) {
			self::note( __( 'Add the first plan on the left.', 'wbw-pricing-table' ) );
			return;
		}
		$phone = $s['phone'] ?? '';
		$this->start( $s, 'wbwpt-table ' . self::classes( $s ), empty( $s['enter'] ) ? '' : ' data-enter="' . absint( $s['delay'] ?? 100 ) . '"' );
		self::no_js();
		if ( (int) $s['per'] > 1 && 'yes' === ( $s['sw'] ?? '' ) ) {
			$this->toggle( $s, WBWPT_Price::saving( $plans, $s ) );
		}
		echo '<div class="wbwpt-plans' . ( 'swipe' === $phone ? ' is-swipe" tabindex="0" role="group" aria-label="' . esc_attr__( 'Plans, swipe to see more', 'wbw-pricing-table' ) : ( 'first' === $phone ? ' is-topfirst' : '' ) ) . '" style="--pt-n:' . count( $cards ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( $cards as $i => $p ) {
			$this->card( $p, $plans[ $i ], self::lines( $p['list'] ?? '' ), $s, $m, 'wbwpt-' . $this->get_id() . '-' . $i, $i );
		}
		echo '</div></div>';
	}
}

class WBWPT_W_single extends WBWPT_Cards {

	const KEY = 'single';

	protected function register_controls() {
		$this->open( 'plan', __( 'Plan', 'wbw-pricing-table' ) );
		self::plan_fields( self::add( $this ) );
		$this->end_controls_section();
		$this->open( 'features', __( 'Features', 'wbw-pricing-table' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'text', __( 'Text', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'My feature', 'wbw-pricing-table' ) ) );
		$a( 'type', __( 'Kind', 'wbw-pricing-table' ), C::SELECT, array( 'options' => array( 'yes' => __( 'Included', 'wbw-pricing-table' ), 'no' => __( 'Not included', 'wbw-pricing-table' ), 'head' => __( 'Heading', 'wbw-pricing-table' ) ), 'default' => 'yes' ) );
		$a( 'tip', __( 'Explanation', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 2 ) );
		$a( 'icon', __( 'Own icon', 'wbw-pricing-table' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false ) );
		$a( 'color', __( 'Colour of the icon', 'wbw-pricing-table' ), C::COLOR );
		$this->add_control( 'items', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ text }}}', 'default' => array( array( 'text' => __( 'First feature', 'wbw-pricing-table' ), 'type' => 'yes' ), array( 'text' => __( 'Second feature', 'wbw-pricing-table' ), 'type' => 'yes' ), array( 'text' => __( 'Third feature', 'wbw-pricing-table' ), 'type' => 'yes' ) ) ) );
		$this->end_controls_section();
		$this->periods_controls( true, '1' );
		$this->switch_controls();
		$this->money_controls();
		$this->look_controls( false );
		$this->motion_controls( false );
		$this->card_style( false );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! self::today( $s ) ) {
			return;
		}
		$m    = WBWPT_Price::money( $s );
		$plan = WBWPT_Price::plan( $s, $s, $m );
		$list = array();
		foreach ( is_array( $s['items'] ?? null ) ? $s['items'] : array() as $f ) {
			if ( '' !== trim( (string) $f['text'] ) ) {
				$list[] = array( 'type' => in_array( $f['type'], array( 'no', 'head' ), true ) ? $f['type'] : 'yes', 'text' => $f['text'], 'tip' => $f['tip'] ?? '', 'icon' => $f['icon'] ?? array(), 'color' => $f['color'] ?? '' );
			}
		}
		$this->start( $s, 'wbwpt-single ' . self::classes( $s ), empty( $s['enter'] ) ? '' : ' data-enter="0"' );
		self::no_js();
		if ( (int) $s['per'] > 1 && 'yes' === ( $s['sw'] ?? '' ) ) {
			$this->toggle( $s, WBWPT_Price::saving( array( $plan ), $s ) );
		}
		echo '<div class="wbwpt-plans">';
		$this->card( array( '_id' => '' ) + $s, $plan, $list, $s, $m, 'wbwpt-' . $this->get_id(), 0 );
		echo '</div></div>';
	}
}

class WBWPT_W_compare extends WBWPT_Base {

	const KEY = 'compare';

	protected function register_controls() {
		$this->open( 'plans', __( 'Plans', 'wbw-pricing-table' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'title', __( 'Name', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'My plan', 'wbw-pricing-table' ) ) );
		$a( 'src', __( 'Price comes from', 'wbw-pricing-table' ), C::SELECT, array( 'options' => array( '' => __( 'Here', 'wbw-pricing-table' ), 'product' => __( 'WooCommerce product', 'wbw-pricing-table' ) ), 'default' => '' ) );
		foreach ( array( 1, 2, 3 ) as $i ) {
			$n = sprintf( /* translators: %d: number of the period */ __( 'Period %d', 'wbw-pricing-table' ), $i ) . ': ';
			$a( 'prod' . $i, $n . __( 'product', 'wbw-pricing-table' ), C::SELECT2, array( 'options' => self::products(), 'condition' => array( 'src' => 'product' ) ) );
			$a( 'price' . $i, $n . __( 'price', 'wbw-pricing-table' ), C::TEXT, array( 'condition' => array( 'src' => '' ) ) );
			$a( 'unit' . $i, $n . __( 'text after the price', 'wbw-pricing-table' ) );
		}
		$a( 'btn', __( 'Button', 'wbw-pricing-table' ) );
		$a( 'link', __( 'Link', 'wbw-pricing-table' ), C::URL );
		$a( 'link2', __( 'Link in period 2', 'wbw-pricing-table' ), C::URL );
		$a( 'link3', __( 'Link in period 3', 'wbw-pricing-table' ), C::URL );
		$a( 'top', __( 'Highlight this plan', 'wbw-pricing-table' ), C::SWITCHER );
		$a( 'badge', __( 'Ribbon', 'wbw-pricing-table' ) );
		$this->add_control( 'plans', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => array( array( 'title' => __( 'Basic', 'wbw-pricing-table' ), 'price1' => '9', 'btn' => __( 'Choose', 'wbw-pricing-table' ) ), array( 'title' => __( 'Plus', 'wbw-pricing-table' ), 'price1' => '19', 'top' => 'yes', 'btn' => __( 'Choose', 'wbw-pricing-table' ) ), array( 'title' => __( 'Pro', 'wbw-pricing-table' ), 'price1' => '39', 'btn' => __( 'Choose', 'wbw-pricing-table' ) ) ) ) );
		$this->end_controls_section();

		$this->open( 'rows', __( 'Rows', 'wbw-pricing-table' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'text', __( 'Text', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'My feature', 'wbw-pricing-table' ) ) );
		$a( 'head', __( 'This is a heading', 'wbw-pricing-table' ), C::SWITCHER );
		$a( 'tip', __( 'Explanation', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 2, 'condition' => array( 'head!' => 'yes' ) ) );
		$a( 'vals', __( 'Answers, one line per plan', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 5, 'default' => "yes\nyes\nyes", 'condition' => array( 'head!' => 'yes' ), 'description' => __( 'yes = tick, no = cross, or your own text. After “|”: an explanation.', 'wbw-pricing-table' ) ) );
		$this->add_control( 'rows', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ "yes" === head ? "# " : "" }}}{{{ text }}}', 'default' => array(
			array( 'text' => __( 'Basics', 'wbw-pricing-table' ), 'head' => 'yes' ),
			array( 'text' => __( 'Websites', 'wbw-pricing-table' ), 'vals' => "1\n5\n" . __( 'as many as you like', 'wbw-pricing-table' ) ),
			array( 'text' => __( 'Space', 'wbw-pricing-table' ), 'vals' => "10 GB\n50 GB\n200 GB" ),
			array( 'text' => __( 'Support', 'wbw-pricing-table' ), 'head' => 'yes' ),
			array( 'text' => __( 'E-mail', 'wbw-pricing-table' ), 'vals' => "yes\nyes\nyes" ),
			array( 'text' => __( 'Phone', 'wbw-pricing-table' ), 'vals' => "no\nyes\nyes", 'tip' => __( 'Monday to Friday, 9 to 17', 'wbw-pricing-table' ) ),
		) ) );
		$this->text( 'corner', __( 'Text in the corner', 'wbw-pricing-table' ), __( 'Compare the plans', 'wbw-pricing-table' ) );
		$this->end_controls_section();
		$this->periods_controls();
		$this->switch_controls();
		$this->money_controls();
		$this->open( 'look', __( 'Look', 'wbw-pricing-table' ) );
		$this->preset();
		$this->pick( 'look', __( 'Shape', 'wbw-pricing-table' ), array( 'line' => __( 'Lines', 'wbw-pricing-table' ), 'zebra' => __( 'Coloured rows', 'wbw-pricing-table' ), 'box' => __( 'Every cell with a line', 'wbw-pricing-table' ) ), 'line' );
		$this->yes( 'stick', __( 'Names of the plans stay at the top', 'wbw-pricing-table' ) );
		$this->size( 'stick_y', __( 'Distance from the top', 'wbw-pricing-table' ), '.wbwpt', '--pt-sticky', 300, array( 'stick' => 'yes' ) );
		$this->yes( 'diff', __( 'Visitors can show only the differences', 'wbw-pricing-table' ), '' );
		$this->text( 'diff_t', __( 'Text', 'wbw-pricing-table' ), __( 'Only differences', 'wbw-pricing-table' ), array( 'diff' => 'yes' ) );
		$this->pick( 'phone', __( 'On phones', 'wbw-pricing-table' ), array( 'one' => __( 'One plan at a time', 'wbw-pricing-table' ), 'two' => __( 'Two plans at a time', 'wbw-pricing-table' ), 'scroll' => __( 'Everything, to scroll sideways', 'wbw-pricing-table' ) ), 'one' );
		$this->pick( 'swap', __( 'When prices change', 'wbw-pricing-table' ), array( 'fade' => __( 'Fade in', 'wbw-pricing-table' ), 'slide' => __( 'Slide in', 'wbw-pricing-table' ), '' => __( 'None', 'wbw-pricing-table' ) ), 'fade', array( 'per!' => '1' ) );
		$this->end_controls_section();

		$this->open( 's_all', __( 'Table', 'wbw-pricing-table' ), true );
		$this->color( 'a_acc', __( 'Main colour', 'wbw-pricing-table' ), '.wbwpt', '--pt-acc' );
		$this->color( 'a_on', __( 'Text on the main colour', 'wbw-pricing-table' ), '.wbwpt', '--pt-on' );
		$this->color( 'a_ink', __( 'Text', 'wbw-pricing-table' ), '.wbwpt', '--pt-ink' );
		$this->color( 'a_bg', __( 'Background', 'wbw-pricing-table' ), '.wbwpt', '--pt-bg' );
		$this->color( 'a_line', __( 'Lines', 'wbw-pricing-table' ), '.wbwpt', '--pt-line' );
		$this->color( 'a_top', __( 'Highlighted plan', 'wbw-pricing-table' ), '.wbwpt', '--pt-top' );
		$this->color( 'a_topink', __( 'Highlighted plan: text', 'wbw-pricing-table' ), '.wbwpt', '--pt-topink' );
		$this->typo( 'a_t', 'table' );
		$this->size( 'a_pad', __( 'Space in the cells', 'wbw-pricing-table' ), '.wbwpt', '--pt-cell', 40 );
		$this->size( 'a_first', __( 'Width of the first column', 'wbw-pricing-table' ), '.wbwpt', '--pt-first', 600 );
		$this->end_controls_section();
		$this->text_style( 'title', __( 'Names of the plans', 'wbw-pricing-table' ), '.wbwpt-title' );
		$this->text_style( 'num', __( 'Prices', 'wbw-pricing-table' ), '.wbwpt-amount' );
		$this->open( 's_rows', __( 'Rows', 'wbw-pricing-table' ), true );
		$this->color( 'r_hc', __( 'Headings', 'wbw-pricing-table' ), '.wbwpt-sec th' );
		$this->typo( 'r_ht', '.wbwpt-sec th' );
		$this->color( 'r_yes', __( 'Tick', 'wbw-pricing-table' ), '.wbwpt', '--pt-mark' );
		$this->color( 'r_no', __( 'Cross', 'wbw-pricing-table' ), '.wbwpt', '--pt-nomark' );
		$this->end_controls_section();
		$this->button_style( 'btn', __( 'Button', 'wbw-pricing-table' ), '.wbwpt-btn' );
		$this->switch_style( array( 'per!' => '1' ) );
	}

	private static function cell( $v, $about ) {
		$p = array_map( 'trim', explode( '|', (string) $v, 2 ) );
		$b = self::bool( $p[0] );
		$t = null === $b ? '<span class="wbwpt-v">' . self::inline( $p[0] ) . '</span>' : '<span class="wbwpt-' . ( $b ? 'y' : 'n' ) . '">' . WBWPT_Icons::svg( $b ? 'check' : 'minus' ) . '<span class="wbwpt-sr">' . ( $b ? esc_html__( 'Yes', 'wbw-pricing-table' ) : esc_html__( 'No', 'wbw-pricing-table' ) ) . '</span></span>';
		return $t . self::tip( $p[1] ?? '', $about );
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$plans = is_array( $s['plans'] ?? null ) ? array_values( $s['plans'] ) : array();
		if ( ! $plans ) {
			self::note( __( 'Add the first plan on the left.', 'wbw-pricing-table' ) );
			return;
		}
		$m     = WBWPT_Price::money( $s );
		$price = array();
		$cur   = 0;
		foreach ( $plans as $i => $p ) {
			$price[ $i ] = WBWPT_Price::plan( $p, $s, $m );
			$cur         = ! $cur && 'yes' === ( $p['top'] ?? '' ) ? $i : $cur;
		}
		$n    = count( $plans );
		$two  = 'two' === $s['phone'] && $n > 2;
		$also = $two ? ( $cur + 1 < $n ? $cur + 1 : $cur - 1 ) : -1;
		$cls  = static function ( $i ) use ( $plans, $cur, $also ) {
			return ( 'yes' === ( $plans[ $i ]['top'] ?? '' ) ? 'is-top ' : '' ) . ( $i === $cur || $i === $also ? 'is-cur' : '' );
		};
		$id = 'wbwpt-' . $this->get_id();
		$this->start( $s, 'wbwpt-compare look-' . sanitize_html_class( $s['look'] ) . ' phone-' . sanitize_html_class( $s['phone'] ) . ( 'yes' === $s['stick'] ? ' is-sticky' : '' ) . ( empty( $s['swap'] ) ? '' : ' swap-' . sanitize_html_class( $s['swap'] ) ) );
		self::no_js();
		if ( (int) $s['per'] > 1 && 'yes' === ( $s['sw'] ?? '' ) ) {
			$this->toggle( $s, WBWPT_Price::saving( $price, $s ) );
		}
		if ( 'scroll' !== $s['phone'] && $n > 1 ) {
			echo '<div class="wbwpt-picks">';
			foreach ( $two ? array( $cur, $also ) : array( $cur ) as $k => $sel ) {
				echo '<label><span class="wbwpt-sr">' . esc_html( sprintf( /* translators: %d: 1 or 2 */ __( 'Plan %d', 'wbw-pricing-table' ), $k + 1 ) ) . '</span><select data-pick="' . (int) $k . '">';
				foreach ( $plans as $i => $p ) {
					echo '<option value="' . (int) $i . '"' . selected( $i, $sel, false ) . '>' . esc_html( wp_strip_all_tags( $p['title'] ) ) . '</option>';
				}
				echo '</select></label>';
			}
			echo '</div>';
		}
		if ( 'yes' === $s['diff'] ) {
			echo '<label class="wbwpt-diff"><input type="checkbox" data-diff> ' . esc_html( $s['diff_t'] ) . '</label>';
		}
		echo '<div class="wbwpt-scroll"' . ( 'scroll' === $s['phone'] ? ' tabindex="0" role="region" aria-label="' . esc_attr( $s['corner'] ) . '"' : '' ) . '><table><thead><tr><td class="wbwpt-corner">' . esc_html( $s['corner'] ) . '</td>';
		foreach ( $plans as $i => $p ) {
			echo '<th scope="col" data-col="' . (int) $i . '" class="' . esc_attr( trim( $cls( $i ) ) ) . '" id="' . esc_attr( $id . '-c' . $i ) . '">' . ( '' === trim( (string) $p['badge'] ) ? '' : '<span class="wbwpt-badge is-tag"><span>' . esc_html( $p['badge'] ) . '</span></span>' ) . '<span class="wbwpt-title">' . self::inline( $p['title'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$this->price( $price[ $i ], $s, $m, false );
			$this->button( $p['btn'], $price[ $i ], $s, $p['title'], 'yes' === ( $p['top'] ?? '' ) ? ' is-full' : '' );
			echo '</th>';
		}
		echo '</tr></thead>';
		$open = false;
		$rows = is_array( $s['rows'] ?? null ) ? array_values( $s['rows'] ) : array();
		foreach ( $rows as $r => $row ) {
			if ( 'yes' === ( $row['head'] ?? '' ) || ! $open ) {
				echo $open ? '</tbody><tbody>' : '<tbody>';
				$open = true;
			}
			if ( 'yes' === ( $row['head'] ?? '' ) ) {
				echo '<tr class="wbwpt-sec"><th scope="colgroup" colspan="' . (int) ( $n + 1 ) . '">' . self::inline( $row['text'] ) . '</th></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				continue;
			}
			$v    = array_slice( array_pad( preg_split( '/\r\n|\r|\n/', (string) ( $row['vals'] ?? '' ) ), $n, '' ), 0, $n );
			$same = $n > 1 && 1 === count( array_unique( array_map( static function ( $x ) {
				$b = self::bool( explode( '|', $x )[0] );
				return null === $b ? mb_strtolower( trim( $x ) ) : (string) (int) $b . 'b';
			}, $v ) ) );
			echo '<tr' . ( $same ? ' class="is-same"' : '' ) . '><th scope="row">' . self::inline( $row['text'] ) . self::tip( $row['tip'] ?? '', $row['text'] ) . '</th>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			foreach ( $v as $i => $x ) {
				echo '<td data-col="' . (int) $i . '" class="' . esc_attr( trim( $cls( $i ) ) ) . '">' . self::cell( $x, $row['text'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			}
			echo '</tr>';
		}
		echo ( $open ? '</tbody>' : '' ) . '</table></div></div>';
	}
}

class WBWPT_W_switch extends WBWPT_Base {

	const KEY = 'switch';

	protected function register_controls() {
		$this->periods_controls( false );
		$this->switch_controls( false );
		$this->open( 'look', __( 'Look', 'wbw-pricing-table' ) );
		$this->preset();
		$this->end_controls_section();
		$this->switch_style();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( (int) $s['per'] < 2 ) {
			self::note( __( 'Choose two or three billing periods.', 'wbw-pricing-table' ) );
			return;
		}
		$this->start( $s, 'wbwpt-alone' );
		self::no_js();
		$this->toggle( $s );
		echo '</div>';
	}
}

class WBWPT_W_list extends WBWPT_Base {

	const KEY = 'list';

	protected function register_controls() {
		$this->open( 'items', __( 'Entries', 'wbw-pricing-table' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'title', __( 'Name', 'wbw-pricing-table' ), C::TEXT, array( 'default' => __( 'My service', 'wbw-pricing-table' ) ) );
		$a( 'head', __( 'This is a heading', 'wbw-pricing-table' ), C::SWITCHER );
		$if = array( 'condition' => array( 'head!' => 'yes' ) );
		$a( 'text', __( 'Description', 'wbw-pricing-table' ), C::TEXTAREA, array( 'rows' => 2 ) );
		$a( 'price', __( 'Price', 'wbw-pricing-table' ), C::TEXT, $if + array( 'default' => '10' ) );
		$a( 'from', __( 'Word before the price', 'wbw-pricing-table' ), C::TEXT, $if );
		$a( 'old', __( 'Price before', 'wbw-pricing-table' ), C::TEXT, $if );
		$a( 'unit', __( 'Text after the price', 'wbw-pricing-table' ), C::TEXT, $if );
		$a( 'prod', __( 'Or a WooCommerce product', 'wbw-pricing-table' ), C::SELECT2, $if + array( 'options' => self::products() ) );
		$a( 'badge', __( 'Label', 'wbw-pricing-table' ), C::TEXT, $if );
		$a( 'image', __( 'Picture', 'wbw-pricing-table' ), C::MEDIA, $if );
		$a( 'link', __( 'Link', 'wbw-pricing-table' ), C::URL, $if );
		$this->add_control( 'items', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ "yes" === head ? "# " : "" }}}{{{ title }}}', 'default' => array( array( 'title' => __( 'First service', 'wbw-pricing-table' ), 'price' => '25', 'text' => __( 'What is included', 'wbw-pricing-table' ) ), array( 'title' => __( 'Second service', 'wbw-pricing-table' ), 'price' => '40' ), array( 'title' => __( 'Third service', 'wbw-pricing-table' ), 'price' => '60' ) ) ) );
		$this->end_controls_section();
		$this->money_controls();
		$this->open( 'look', __( 'Look', 'wbw-pricing-table' ) );
		$this->preset();
		$this->pick( 'look', __( 'Shape', 'wbw-pricing-table' ), array( 'dots' => __( 'Dotted line to the price', 'wbw-pricing-table' ), 'line' => __( 'Line below each entry', 'wbw-pricing-table' ), 'card' => __( 'Cards', 'wbw-pricing-table' ) ), 'dots' );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-pricing-table' ), 'type' => C::SELECT, 'options' => array_combine( range( 1, 4 ), range( 1, 4 ) ), 'default' => '1', 'tablet_default' => '1', 'mobile_default' => '1', 'selectors' => array( '{{WRAPPER}} .wbwpt-items' => '--pt-cols: {{VALUE}};' ) ) );
		$this->size( 'gap', __( 'Space between entries', 'wbw-pricing-table' ), '.wbwpt-items', '--pt-gap', 60 );
		$this->pick( 'tag', __( 'Name is a', 'wbw-pricing-table' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->text_style( 'title', __( 'Name', 'wbw-pricing-table' ), '.wbwpt-title' );
		$this->text_style( 'desc', __( 'Description', 'wbw-pricing-table' ), '.wbwpt-sub' );
		$this->text_style( 'num', __( 'Price', 'wbw-pricing-table' ), '.wbwpt-amount' );
		$this->text_style( 'hd', __( 'Headings', 'wbw-pricing-table' ), '.wbwpt-lhead' );
		$this->open( 's_more', __( 'More', 'wbw-pricing-table' ), true );
		$this->color( 'l_dots', __( 'Lines', 'wbw-pricing-table' ), '.wbwpt', '--pt-line' );
		$this->color( 'l_bg', __( 'Background of cards', 'wbw-pricing-table' ), '.wbwpt', '--pt-bg' );
		$this->color( 'l_bc', __( 'Label: text', 'wbw-pricing-table' ), '.wbwpt', '--pt-badgeink' );
		$this->color( 'l_bb', __( 'Label: background', 'wbw-pricing-table' ), '.wbwpt', '--pt-badge' );
		$this->size( 'l_img', __( 'Size of the pictures', 'wbw-pricing-table' ), '.wbwpt', '--pt-img', 200 );
		$this->size( 'l_r', __( 'Round corners', 'wbw-pricing-table' ), '.wbwpt', '--pt-r', 60 );
		$this->end_controls_section();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$m   = WBWPT_Price::money( $s );
		$tag = isset( self::tags()[ $s['tag'] ] ) ? $s['tag'] : 'h3';
		if ( empty( $s['items'] ) ) {
			self::note( __( 'Add the first entry on the left.', 'wbw-pricing-table' ) );
			return;
		}
		$this->start( array( 'per' => 1 ) + $s, 'wbwpt-pl look-' . sanitize_html_class( $s['look'] ) );
		echo '<ul class="wbwpt-items" role="list">';
		foreach ( $s['items'] as $p ) {
			if ( 'yes' === ( $p['head'] ?? '' ) ) {
				echo '<li class="is-head"><div class="wbwpt-lhead" role="heading" aria-level="' . ( 'h' === $tag[0] ? max( 2, (int) $tag[1] - 1 ) : 2 ) . '">' . self::inline( $p['title'] ) . '</div>' . ( '' === trim( (string) $p['text'] ) ? '' : '<div class="wbwpt-sub">' . self::inline( nl2br( $p['text'] ) ) . '</div>' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				continue;
			}
			$mm   = $m;
			$one  = WBWPT_Price::plan( array( 'src' => empty( $p['prod'] ) ? '' : 'product', 'prod1' => $p['prod'] ?? 0, 'price1' => $p['price'] ?? '', 'old1' => $p['old'] ?? '', 'unit1' => $p['unit'] ?? '', 'from' => $p['from'] ?? '', 'link' => $p['link'] ?? array() ), array( 'per' => 1 ), $mm );
			$link = $p['link'];
			if ( ! empty( $p['prod'] ) && empty( $link['url'] ) ) {
				$link = array( 'url' => (string) get_permalink( (int) $p['prod'] ) );
			}
			$name = self::inline( $p['title'] );
			if ( ! empty( $link['url'] ) ) {
				$name = '<a href="' . esc_url( $link['url'] ) . '"' . ( empty( $link['is_external'] ) ? '' : ' target="_blank" rel="noopener' . ( empty( $link['nofollow'] ) ? '' : ' nofollow' ) . '"' ) . ( empty( $link['is_external'] ) && ! empty( $link['nofollow'] ) ? ' rel="nofollow"' : '' ) . '>' . $name . '</a>';
			}
			echo '<li>' . ( empty( $p['image']['url'] ) ? '' : '<img class="wbwpt-img" src="' . esc_url( $p['image']['url'] ) . '" alt="" loading="lazy">' ) . '<div class="wbwpt-in"><div class="wbwpt-row"><' . $tag . ' class="wbwpt-title">' . $name . ( '' === trim( (string) $p['badge'] ) ? '' : ' <span class="wbwpt-badge is-tag"><span>' . esc_html( $p['badge'] ) . '</span></span>' ) . '</' . $tag . '><span class="wbwpt-dots" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$this->price( $one, array( 'per' => 1 ), $mm, false );
			echo '</div>' . ( '' === trim( (string) $p['text'] ) ? '' : '<div class="wbwpt-sub">' . self::inline( nl2br( $p['text'] ) ) . '</div>' ) . '</div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul></div>';
	}
}
