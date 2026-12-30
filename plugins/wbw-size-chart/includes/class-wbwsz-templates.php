<?php
/**
 * Ready-made charts to start from. Body sizes follow common European size steps, gloves follow EN 420,
 * shoes follow the Paris point and barleycorn systems. Every maker cuts differently, so the editor asks
 * the owner to compare the numbers with their own products.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Templates {

	/** "Size|Chest:cm" and lines of values → a table. */
	private static function table( $name, $head, $rows, $countries = array(), $note = '' ) {
		$cols = array();
		foreach ( explode( '|', $head ) as $h ) {
			$h      = explode( ':', $h );
			$cols[] = array( 'h' => $h[0], 'u' => isset( $h[1] ) ? $h[1] : '' );
		}
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = explode( '|', $r );
		}
		return array( 'name' => $name, 'countries' => $countries, 'cols' => $cols, 'rows' => $out, 'note' => $note );
	}

	private static function steps( $figure, $only = 9 ) {
		$out = array();
		foreach ( array_slice( WBWSZ_Figures::all()[ $figure ][2], 0, $only ) as $m ) {
			$out[] = array( 't' => $m[3], 'x' => $m[4] );
		}
		return $out;
	}

	public static function all() {
		$size    = __( 'Size', 'wbw-size-chart' );
		$chest   = __( 'Chest', 'wbw-size-chart' );
		$waist   = __( 'Waist', 'wbw-size-chart' );
		$hips    = __( 'Hips', 'wbw-size-chart' );
		$leg     = __( 'Inside leg', 'wbw-size-chart' );
		$foot    = __( 'Foot length', 'wbw-size-chart' );
		$body    = __( 'Body measurements', 'wbw-size-chart' );
		$world   = __( 'Country sizes', 'wbw-size-chart' );
		$between = __( 'Between two sizes? Choose the larger one for a loose fit.', 'wbw-size-chart' );
		$list    = array(
			'women'    => array(
				__( 'Women’s clothing', 'wbw-size-chart' ), 'dress',
				array(
					'tables' => array(
						self::table( $body, "$size|$chest:cm|$waist:cm|$hips:cm", array( 'XS|76–79|61–64|86–89', 'S|80–87|65–71|90–96', 'M|88–95|72–79|97–102', 'L|96–103|80–87|103–108', 'XL|104–113|88–97|109–116' ), array(), $between ),
						self::table( $world, "$size|US|UK / AU|DE|FR|IT|JP", array( 'XS|0–2|4–6|30–32|32–34|36–38|3–5', 'S|4–6|8–10|34–36|36–38|40–42|7–9', 'M|8–10|12–14|38–40|40–42|44–46|11–13', 'L|12–14|16–18|42–44|44–46|48–50|15–17', 'XL|16–18|20–22|46–48|48–50|52–54|19–21' ) ),
					),
					'figure' => 'body', 'steps' => self::steps( 'body', 3 ),
				),
			),
			'men'      => array(
				__( 'Men’s clothing', 'wbw-size-chart' ), 'top',
				array(
					'tables' => array(
						self::table( $body, "$size|$chest:cm|$waist:cm|" . __( 'Neck', 'wbw-size-chart' ) . ':cm', array( 'S|88–95|78–85|37–38', 'M|96–103|86–93|39–40', 'L|104–111|94–101|41–42', 'XL|112–119|102–109|43–44', 'XXL|120–127|110–117|45–46' ), array(), $between ),
						self::table( $world, "$size|US / UK|EU", array( 'S|34–36|44–46', 'M|38–40|48–50', 'L|42–44|52–54', 'XL|46–48|56–58', 'XXL|50–52|60–62' ) ),
					),
					'figure' => 'body', 'steps' => self::steps( 'body', 2 ),
				),
			),
			'kids'     => array(
				__( 'Children’s clothing', 'wbw-size-chart' ), 'top',
				array(
					'tables' => array( self::table( $body, __( 'Age', 'wbw-size-chart' ) . '|' . __( 'EU size', 'wbw-size-chart' ) . '|' . __( 'Height', 'wbw-size-chart' ) . ":cm|$chest:cm|$waist:cm", array( '2|92|87–92|54|51', '3|98|93–98|55|52', '4|104|99–104|57|54', '5|110|105–110|59|55', '6|116|111–116|61|57', '7|122|117–122|63|58', '8|128|123–128|66|60', '10|140|135–140|71|64', '12|152|147–152|76|67' ), array(), __( 'Height matters more than age. Choose by the height of the child.', 'wbw-size-chart' ) ) ),
					'figure' => 'body', 'steps' => self::steps( 'body', 2 ),
				),
			),
			'garment'  => array(
				__( 'T-shirt, measured flat', 'wbw-size-chart' ), 'top',
				array(
					'tables' => array( self::table( __( 'Garment measurements', 'wbw-size-chart' ), $size . '|' . __( 'Width', 'wbw-size-chart' ) . ':cm|' . __( 'Length', 'wbw-size-chart' ) . ':cm|' . __( 'Sleeve', 'wbw-size-chart' ) . ':cm', array( 'S|48|70|20', 'M|51|72|21', 'L|54|74|22', 'XL|57|76|23', 'XXL|60|78|24' ), array(), __( 'Compare with a T-shirt that fits you well.', 'wbw-size-chart' ) ) ),
					'figure' => 'top', 'steps' => self::steps( 'top' ),
				),
			),
			'jeans'    => array(
				__( 'Jeans and trousers', 'wbw-size-chart' ), 'trousers',
				array(
					'tables' => array(
						self::table( __( 'Waist and hips', 'wbw-size-chart' ), "$size|$waist:cm|$hips:cm", array( 'W28|71|88', 'W29|74|91', 'W30|76|93', 'W31|79|96', 'W32|81|98', 'W33|84|101', 'W34|86|103', 'W36|91|108', 'W38|97|113' ) ),
						self::table( __( 'Length', 'wbw-size-chart' ), "$size|$leg:cm", array( 'L30|76', 'L32|81', 'L34|86', 'L36|91' ) ),
					),
					'figure' => 'trousers', 'steps' => self::steps( 'trousers' ),
				),
			),
			'shoes_w'  => array(
				__( 'Women’s shoes', 'wbw-size-chart' ), 'foot',
				array(
					'tables' => array( self::table( __( 'Shoe sizes', 'wbw-size-chart' ), "EU|UK|US|$foot:cm", array( '35|2.5|4.5|21.8', '36|3.5|5.5|22.5', '37|4|6|23.2', '38|5|7|23.8', '39|6|8|24.5', '40|6.5|8.5|25.2', '41|7.5|9.5|25.8', '42|8|10|26.5' ) ) ),
					'figure' => 'foot', 'steps' => self::steps( 'foot', 1 ),
				),
			),
			'shoes_m'  => array(
				__( 'Men’s shoes', 'wbw-size-chart' ), 'foot',
				array(
					'tables' => array( self::table( __( 'Shoe sizes', 'wbw-size-chart' ), "EU|UK|US|$foot:cm", array( '39|6|7|24.5', '40|6.5|7.5|25.2', '41|7.5|8.5|25.8', '42|8|9|26.5', '43|9|10|27.2', '44|9.5|10.5|27.8', '45|10.5|11.5|28.5', '46|11|12|29.2', '47|12|13|29.8' ) ) ),
					'figure' => 'foot', 'steps' => self::steps( 'foot', 1 ),
				),
			),
			'shoes_k'  => array(
				__( 'Children’s shoes', 'wbw-size-chart' ), 'foot',
				array(
					'tables' => array( self::table( __( 'Shoe sizes', 'wbw-size-chart' ), "EU|UK|US|$foot:cm", array( '20|4|5|11.8', '22|5.5|6.5|13.2', '24|7|8|14.5', '26|8.5|9.5|15.8', '28|10|11|17.2', '30|11.5|12.5|18.5', '32|13|1|19.8', '34|2|3|21.2' ), array(), __( 'Children’s feet need about 1 cm of space in front of the toes.', 'wbw-size-chart' ) ) ),
					'figure' => 'foot', 'steps' => self::steps( 'foot', 1 ),
				),
			),
			'gloves'   => array(
				__( 'Gloves', 'wbw-size-chart' ), 'hand',
				array(
					'tables' => array( self::table( __( 'Hand measurements', 'wbw-size-chart' ), $size . '|' . __( 'Number', 'wbw-size-chart' ) . '|' . __( 'Around the hand', 'wbw-size-chart' ) . ':mm|' . __( 'Length', 'wbw-size-chart' ) . ':mm', array( 'XS|6|152|160', 'S|7|178|171', 'M|8|203|182', 'L|9|229|192', 'XL|10|254|204', 'XXL|11|279|215' ) ) ),
					'figure' => 'hand', 'steps' => self::steps( 'hand' ),
				),
			),
			'hats'     => array(
				__( 'Hats and caps', 'wbw-size-chart' ), 'head',
				array(
					'tables' => array( self::table( __( 'Hat sizes', 'wbw-size-chart' ), $size . '|' . __( 'Around the head', 'wbw-size-chart' ) . ':cm|US|UK', array( 'S|55|6 7/8|6 3/4', 'S|56|7|6 7/8', 'M|57|7 1/8|7', 'M|58|7 1/4|7 1/8', 'L|59|7 3/8|7 1/4', 'L|60|7 1/2|7 3/8', 'XL|61|7 5/8|7 1/2', 'XL|62|7 3/4|7 5/8' ) ) ),
					'figure' => 'head', 'steps' => self::steps( 'head' ),
				),
			),
			'rings'    => array(
				__( 'Rings', 'wbw-size-chart' ), 'table',
				array(
					'tables' => array( self::table( __( 'Ring sizes', 'wbw-size-chart' ), 'US|UK|' . __( 'Inside diameter', 'wbw-size-chart' ) . ':mm|' . __( 'Inside circumference', 'wbw-size-chart' ) . ':mm', array( '5|J ½|15.7|49.3', '6|L ½|16.5|51.9', '7|N ½|17.3|54.4', '8|P ½|18.1|57', '9|R ½|18.9|59.5', '10|T ½|19.8|62.1', '11|V ½|20.6|64.6', '12|X ½|21.4|67.2' ) ) ),
					'steps'  => array( array( 't' => __( 'Use a ring that fits', 'wbw-size-chart' ), 'x' => __( 'Measure straight across the inside, from edge to edge. This is the inside diameter.', 'wbw-size-chart' ) ), array( 't' => __( 'Or measure the finger', 'wbw-size-chart' ), 'x' => __( 'Wrap a strip of paper around the finger, mark where it meets and measure the strip. The ring must also pass over the knuckle.', 'wbw-size-chart' ) ) ),
				),
			),
			'countries' => array(
				__( 'Women’s sizes, one tab per country', 'wbw-size-chart' ), 'table',
				array(
					'tables' => array(
						self::table( 'EU', "DE|$chest:cm|$waist:cm|$hips:cm", array( '34|80|65|90', '36|84|68|94', '38|88|72|97', '40|92|76|100', '42|96|80|103', '44|100|84|106' ), array( 'DE', 'AT', 'NL', 'CH', 'DK', 'SE', 'NO', 'FI' ) ),
						self::table( 'UK', "UK|$chest:cm|$waist:cm|$hips:cm", array( '8|80|65|90', '10|84|68|94', '12|88|72|97', '14|92|76|100', '16|96|80|103', '18|100|84|106' ), array( 'GB', 'IE', 'AU', 'NZ' ) ),
						self::table( 'US', "US|$chest:cm|$waist:cm|$hips:cm", array( '4|80|65|90', '6|84|68|94', '8|88|72|97', '10|92|76|100', '12|96|80|103', '14|100|84|106' ), array( 'US', 'CA' ) ),
						self::table( 'FR', "FR|$chest:cm|$waist:cm|$hips:cm", array( '36|80|65|90', '38|84|68|94', '40|88|72|97', '42|92|76|100', '44|96|80|103', '46|100|84|106' ), array( 'FR', 'BE', 'ES', 'PT' ) ),
					),
					'figure' => 'body', 'steps' => self::steps( 'body', 3 ),
				),
			),
			'image'    => array(
				__( 'Picture with a text', 'wbw-size-chart' ), 'image',
				array( 'intro' => __( 'Our sizes at a glance.', 'wbw-size-chart' ) ),
			),
			'blank'    => array(
				__( 'Empty table', 'wbw-size-chart' ), 'blank',
				array( 'tables' => array( self::table( '', "$size||", array( 'S||', 'M||', 'L||', 'XL||' ) ) ) ),
			),
		);
		foreach ( $list as $id => $t ) {
			$list[ $id ] = array( 'id' => $id, 'name' => $t[0], 'pic' => $t[1], 'chart' => WBWSZ_Charts::clean( $t[2] ) );
		}
		return array_values( $list );
	}
}
