<?php
/**
 * Ready-made pricing tables, lists and pages.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Designs extends WBWPT_Kit {

	/** Key => kind, name. */
	public static function all() {
		return array(
			'page-prices'  => array( 'page', __( 'Page with prices and comparison', 'wbw-pricing-table' ) ),
			'page-service' => array( 'page', __( 'Page for a price list', 'wbw-pricing-table' ) ),
			'three'        => array( 'table', __( 'Three plans, monthly and yearly', 'wbw-pricing-table' ) ),
			'night'        => array( 'table', __( 'Dark, with a glow', 'wbw-pricing-table' ) ),
			'joined'       => array( 'table', __( 'Joined columns', 'wbw-pricing-table' ) ),
			'colour'       => array( 'table', __( 'Filled with colour', 'wbw-pricing-table' ) ),
			'head'         => array( 'table', __( 'Coloured heads', 'wbw-pricing-table' ) ),
			'two'          => array( 'table', __( 'Two plans, large', 'wbw-pricing-table' ) ),
			'compare'      => array( 'table', __( 'Comparison table', 'wbw-pricing-table' ) ),
			'card'         => array( 'table', __( 'One plan with a list', 'wbw-pricing-table' ) ),
			'list'         => array( 'table', __( 'Price list', 'wbw-pricing-table' ) ),
			'menu'         => array( 'table', __( 'Menu in two columns', 'wbw-pricing-table' ) ),
		);
	}

	/** Plans as short rows: name, text, price, features, more. */
	private static function plans( $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = ( $r[4] ?? array() ) + array( '_id' => self::id(), 'title' => $r[0], 'sub' => $r[1], 'price1' => $r[2], 'list' => implode( "\n", $r[3] ), 'btn' => __( 'Choose', 'wbw-pricing-table' ), 'link' => array( 'url' => '#' ) );
		}
		return $out;
	}

	private static function top( $badge = '' ) {
		return array( 'top' => 'yes', 'badge' => $badge ? $badge : __( 'Most popular', 'wbw-pricing-table' ) );
	}

	private static function icon( $name ) {
		return array( 'value' => 'fas fa-' . $name, 'library' => 'fa-solid' );
	}

	private static function hosting( $mode = 0 ) {
		$ssl = __( 'SSL certificate', 'wbw-pricing-table' );
		$tip = __( 'Backups', 'wbw-pricing-table' ) . ' | ' . __( 'Every night, kept for 30 days', 'wbw-pricing-table' );
		return self::plans(
			array(
				array( __( 'Starter', 'wbw-pricing-table' ), __( 'For a first website', 'wbw-pricing-table' ), '9', array( __( '1 website', 'wbw-pricing-table' ), __( '10 GB of space', 'wbw-pricing-table' ), $ssl, '- ' . $tip, '- ' . __( 'Support by phone', 'wbw-pricing-table' ) ), $mode ? array( 'icon' => self::icon( 'seedling' ) ) : array() ),
				array( __( 'Business', 'wbw-pricing-table' ), __( 'For growing companies', 'wbw-pricing-table' ), '19', array( __( '10 websites', 'wbw-pricing-table' ), __( '50 GB of space', 'wbw-pricing-table' ), $ssl, $tip, '- ' . __( 'Support by phone', 'wbw-pricing-table' ) ), self::top() + ( $mode ? array( 'icon' => self::icon( 'store' ) ) : array() ) ),
				array( __( 'Agency', 'wbw-pricing-table' ), __( 'For many customers', 'wbw-pricing-table' ), '49', array( __( 'Websites without limit', 'wbw-pricing-table' ), __( '200 GB of space', 'wbw-pricing-table' ), $ssl, $tip, __( 'Support by phone', 'wbw-pricing-table' ) ), $mode ? array( 'icon' => self::icon( 'rocket' ) ) : array() ),
			)
		);
	}

	private static function rows( $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = array( '_id' => self::id(), 'text' => $r[0] ) + ( isset( $r[1] ) ? array( 'vals' => implode( "\n", $r[1] ), 'tip' => $r[2] ?? '' ) : array( 'head' => 'yes' ) );
		}
		return $out;
	}

	private static function items( $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = ( $r[3] ?? array() ) + array( '_id' => self::id(), 'title' => $r[0], 'text' => $r[1] ?? '', 'price' => $r[2] ?? '' ) + ( isset( $r[2] ) ? array() : array( 'head' => 'yes' ) );
		}
		return $out;
	}

	private static function comparison( $more = array() ) {
		return self::w(
			'compare',
			$more + array(
				'preset' => 'leaf',
				'diff'   => 'yes',
				'plans'  => array_map(
					static function ( $p ) {
						unset( $p['list'], $p['sub'] );
						return $p;
					},
					self::hosting()
				),
				'rows'   => self::rows(
					array(
						array( __( 'Space', 'wbw-pricing-table' ) ),
						array( __( 'Websites', 'wbw-pricing-table' ), array( '1', '10', __( 'without limit', 'wbw-pricing-table' ) ) ),
						array( __( 'Disk space', 'wbw-pricing-table' ), array( '10 GB', '50 GB', '200 GB' ) ),
						array( __( 'E-mail addresses', 'wbw-pricing-table' ), array( '5', '50', __( 'without limit', 'wbw-pricing-table' ) ) ),
						array( __( 'Security', 'wbw-pricing-table' ) ),
						array( __( 'SSL certificate', 'wbw-pricing-table' ), array( 'yes', 'yes', 'yes' ) ),
						array( __( 'Backups', 'wbw-pricing-table' ), array( 'no', 'yes', 'yes' ), __( 'Every night, kept for 30 days', 'wbw-pricing-table' ) ),
						array( __( 'Protection against attacks', 'wbw-pricing-table' ), array( 'no', 'yes', 'yes' ) ),
						array( __( 'Help', 'wbw-pricing-table' ) ),
						array( __( 'Support by e-mail', 'wbw-pricing-table' ), array( 'yes', 'yes', 'yes' ) ),
						array( __( 'Support by phone', 'wbw-pricing-table' ), array( 'no', 'no', 'yes' ), __( 'Monday to Friday, 9 to 17', 'wbw-pricing-table' ) ),
					)
				),
			)
		);
	}

	private static function salon() {
		return self::items(
			array(
				array( __( 'Hair', 'wbw-pricing-table' ) ),
				array( __( 'Haircut', 'wbw-pricing-table' ), __( 'Wash, cut and dry', 'wbw-pricing-table' ), '38' ),
				array( __( 'Colour', 'wbw-pricing-table' ), __( 'Colour for the whole hair, with care', 'wbw-pricing-table' ), '65', array( 'from' => __( 'from', 'wbw-pricing-table' ) ) ),
				array( __( 'Children up to 12', 'wbw-pricing-table' ), '', '22' ),
				array( __( 'Care', 'wbw-pricing-table' ) ),
				array( __( 'Massage', 'wbw-pricing-table' ), __( '45 minutes for back and neck', 'wbw-pricing-table' ), '49', array( 'old' => '59', 'badge' => __( 'Offer', 'wbw-pricing-table' ) ) ),
				array( __( 'Facial treatment', 'wbw-pricing-table' ), __( 'Cleaning, mask and cream', 'wbw-pricing-table' ), '55' ),
			)
		);
	}

	private static function one( $key ) {
		$two = array( 'per' => '2', 'calc' => 'yes', 'calc_off' => 20 );
		switch ( $key ) {
			case 'three':
				return self::w( 'table', $two + array( 'preset' => 'leaf', 'look' => 'line', 'mark' => 'full', 'plans' => self::hosting() ) );
			case 'night':
				return self::w( 'table', $two + array( 'preset' => 'night', 'look' => 'line', 'hover' => 'glow', 'ribbon' => 'flag', 'mark' => 'circle', 'sw_look' => 'flip', 'enter' => 'up', 'h_up' => array( 'unit' => 'px', 'size' => 14 ), 'plans' => self::hosting( 1 ) ) );
			case 'joined':
				return self::w( 'table', array( 'per' => '1', 'preset' => 'ocean', 'look' => 'join', 'ribbon' => 'tag', 'side' => 'center', 'lines' => 'yes', 'mark' => 'none', 'plans' => self::hosting() ) );
			case 'colour':
				$c = self::hosting();
				foreach ( array( '#0369a1', '#6d28d9', '#be185d' ) as $i => $v ) {
					$c[ $i ] += array( 'acc' => $v, 'on' => '#ffffff' );
				}
				return self::w( 'table', array( 'per' => '1', 'look' => 'full', 'c_r' => array( 'unit' => 'px', 'size' => 22 ), 'ribbon' => 'pill', 'btn_look' => 'full', 'hover' => 'lift', 'plans' => $c ) );
			case 'head':
				return self::w( 'table', $two + array( 'preset' => 'grape', 'look' => 'head', 'ribbon' => 'corner', 'sw_look' => 'line', 'btn_look' => 'full', 'plans' => self::hosting() ) );
			case 'two':
				return self::w(
					'table',
					array(
						'per'    => '1',
						'preset' => 'fire',
						'look'   => 'soft',
						'cols'   => '2',
						'cols_tablet' => '2',
						'cols_mobile' => '1',
						'wide'   => array( 'unit' => 'px', 'size' => 860 ),
						'mark'   => 'star',
						'btn_look' => 'full',
						'p1'     => '',
						'u1'     => __( 'per person', 'wbw-pricing-table' ),
						'plans'  => self::plans(
							array(
								array( __( 'Day ticket', 'wbw-pricing-table' ), __( 'One day, everything open', 'wbw-pricing-table' ), '59', array( __( 'All talks of the day', 'wbw-pricing-table' ), __( 'Lunch and coffee', 'wbw-pricing-table' ), '- ' . __( 'Evening event', 'wbw-pricing-table' ), '- ' . __( 'Recordings', 'wbw-pricing-table' ) ) ),
								array( __( 'Weekend', 'wbw-pricing-table' ), __( 'Both days with evening event', 'wbw-pricing-table' ), '99', array( __( 'All talks on both days', 'wbw-pricing-table' ), __( 'Lunch and coffee', 'wbw-pricing-table' ), __( 'Evening event', 'wbw-pricing-table' ), __( 'Recordings', 'wbw-pricing-table' ) . ' | ' . __( 'Online two weeks later', 'wbw-pricing-table' ) ), self::top( __( 'Best value', 'wbw-pricing-table' ) ) + array( 'old1' => '118' ) ),
							)
						),
					)
				);
			case 'compare':
				return self::comparison( $two );
			case 'card':
				$f = array();
				foreach ( array( array( 'users', __( 'Courses in small groups', 'wbw-pricing-table' ) ), array( 'dumbbell', __( 'All machines', 'wbw-pricing-table' ) ), array( 'spa', __( 'Sauna on weekends', 'wbw-pricing-table' ) ), array( 'calendar-check', __( 'Cancel every month', 'wbw-pricing-table' ) ) ) as $r ) {
					$f[] = array( '_id' => self::id(), 'text' => $r[1], 'type' => 'yes', 'icon' => self::icon( $r[0] ) );
				}
				return self::c(
					array( 'content_width' => 'full', 'width' => array( 'unit' => 'px', 'size' => 430 ), 'width_mobile' => self::pc( 100 ) ),
					array( self::w( 'single', array( 'per' => '1', 'preset' => 'rose', 'look' => 'soft', 'title' => __( 'Membership', 'wbw-pricing-table' ), 'sub' => __( 'Train whenever you like', 'wbw-pricing-table' ), 'icon' => self::icon( 'heart' ), 'price1' => '34.90', 'small' => 'yes', 'u1' => __( '/month', 'wbw-pricing-table' ), 'badge' => __( 'No joining fee', 'wbw-pricing-table' ), 'ribbon' => 'bar', 'items' => $f, 'btn' => __( 'Become a member', 'wbw-pricing-table' ), 'btn_look' => 'full', 'foot' => __( 'First week for free', 'wbw-pricing-table' ), 'link' => array( 'url' => '#' ) ) ) ),
					true
				);
			case 'list':
				return self::w( 'list', array( 'preset' => 'rose', 'look' => 'dots', 'items' => self::salon() ) );
			case 'menu':
				$m = array();
				foreach ( array( array( __( 'Tomato soup', 'wbw-pricing-table' ), __( 'With basil and bread', 'wbw-pricing-table' ), '6.50' ), array( __( 'Goat cheese salad', 'wbw-pricing-table' ), __( 'Walnuts, honey, pear', 'wbw-pricing-table' ), '11.90', array( 'badge' => __( 'Vegetarian', 'wbw-pricing-table' ) ) ), array( __( 'Mushroom risotto', 'wbw-pricing-table' ), __( 'Parmesan and parsley', 'wbw-pricing-table' ), '15.50' ), array( __( 'Grilled trout', 'wbw-pricing-table' ), __( 'Potatoes and lemon butter', 'wbw-pricing-table' ), '21.90' ), array( __( 'Chocolate cake', 'wbw-pricing-table' ), __( 'Warm, with vanilla ice cream', 'wbw-pricing-table' ), '7.90' ), array( __( 'Panna cotta', 'wbw-pricing-table' ), __( 'With raspberries', 'wbw-pricing-table' ), '6.90' ) ) as $r ) {
					$m[] = $r;
				}
				return self::w( 'list', array( 'preset' => 'sand', 'look' => 'card', 'dec' => 'yes', 'cols' => '2', 'cols_tablet' => '2', 'cols_mobile' => '1', 'items' => self::items( $m ) ) );
		}
		return array();
	}

	private static function box( $in, $wide = 1140, $extra = array() ) {
		return self::c( $extra + array( 'boxed_width' => array( 'unit' => 'px', 'size' => $wide ), 'flex_align_items' => 'center', 'flex_gap' => self::gap( 14 ), 'padding' => self::pad( 60, 20 ), 'padding_mobile' => self::pad( 40, 14 ) ), $in, false );
	}

	private static function middle( $text, $tag, $css = array() ) {
		return self::w( '-heading', $css + array( 'title' => $text, 'header_size' => $tag, 'align' => 'center' ) );
	}

	private static function text( $t ) {
		return self::w( '-text-editor', array( 'editor' => '<p style="text-align:center">' . esc_html( $t ) . '</p>' ) );
	}

	public static function elements( $key ) {
		if ( 'page-prices' === $key ) {
			return array(
				self::box( array( self::middle( __( 'Prices without surprises', 'wbw-pricing-table' ), 'h1' ), self::text( __( 'Change or cancel your plan every month.', 'wbw-pricing-table' ) ), self::one( 'three' ) ) ),
				self::box( array( self::middle( __( 'All features compared', 'wbw-pricing-table' ), 'h2' ), self::comparison( array( 'per' => '2', 'calc' => 'yes', 'calc_off' => 20, 'sw' => '' ) ) ), 1140, array( 'background_background' => 'classic', 'background_color' => '#f3f8f5' ) ),
			);
		}
		if ( 'page-service' === $key ) {
			return array( self::box( array( self::middle( __( 'What it costs', 'wbw-pricing-table' ), 'h1' ), self::text( __( 'All prices include tax.', 'wbw-pricing-table' ) ), self::one( 'list' ) ), 820 ) );
		}
		return array( self::box( array( self::one( $key ) ), 'list' === $key ? 820 : 1140, 'night' === $key ? array( 'background_background' => 'classic', 'background_color' => '#0b0f19' ) : array() ) );
	}
}
