<?php
/**
 * Ready-made pictures with points, and pages.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Designs extends WBWII_Kit {

	/** Key => kind, name. */
	public static function all() {
		return array(
			'page-look' => array( 'page', __( 'Page for a room with its products', 'wbw-interactive-image' ) ),
			'page-home' => array( 'page', __( 'Page for a flat or a house', 'wbw-interactive-image' ) ),
			'room'      => array( 'image', __( 'Living room with texts', 'wbw-interactive-image' ) ),
			'prices'    => array( 'image', __( 'Prices on the picture', 'wbw-interactive-image' ) ),
			'plan'      => array( 'image', __( 'Floor plan with areas', 'wbw-interactive-image' ) ),
			'tour'      => array( 'image', __( 'Tour from point to point', 'wbw-interactive-image' ) ),
			'windows'   => array( 'image', __( 'Large windows with more text', 'wbw-interactive-image' ) ),
			'scenes'    => array( 'image', __( 'Three rooms, one after the other', 'wbw-interactive-image' ) ),
			'thumbs'    => array( 'image', __( 'Rooms with small pictures', 'wbw-interactive-image' ) ),
			'look'      => array( 'image', __( 'Shop the look', 'wbw-interactive-image' ) ),
			'bike'      => array( 'image', __( 'Parts with lines', 'wbw-interactive-image' ) ),
			'numbers'   => array( 'image', __( 'Parts with numbers and cards', 'wbw-interactive-image' ) ),
		);
	}

	/** Puts one of the included drawings into the media library, once. */
	private static function pic( $name ) {
		static $have = array();
		if ( isset( $have[ $name ] ) ) {
			return $have[ $name ];
		}
		$old = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwii_pic', 'meta_value' => $name ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- once, when a design is made.
		$id  = $old && file_exists( (string) get_attached_file( $old[0] ) ) ? (int) $old[0] : 0;
		if ( ! $id ) {
			$up = wp_upload_bits( 'wbw-' . $name . '.webp', null, (string) file_get_contents( WBWII_DIR . 'assets/pics/' . $name . '.webp' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of this plugin.
			if ( empty( $up['error'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => self::alts()[ $name ], 'post_status' => 'inherit' ), $up['file'] );
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
				update_post_meta( $id, '_wp_attachment_image_alt', self::alts()[ $name ] );
				update_post_meta( $id, '_wbwii_pic', $name );
			}
		}
		$have[ $name ] = $id ? array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) : array( 'id' => '', 'url' => WBWII_URL . 'assets/pics/' . $name . '.webp' );
		return $have[ $name ];
	}

	private static function alts() {
		return array(
			'room'    => __( 'Living room with a green sofa, a round table, a lamp and a plant', 'wbw-interactive-image' ),
			'kitchen' => __( 'Kitchen with green cupboards, an oven and open shelves', 'wbw-interactive-image' ),
			'bedroom' => __( 'Bedroom with a purple bed, a lamp and a window', 'wbw-interactive-image' ),
			'plan'    => __( 'Floor plan with five rooms', 'wbw-interactive-image' ),
			'bike'    => __( 'Orange bicycle seen from the side', 'wbw-interactive-image' ),
			'desk'    => __( 'Desk with a screen, a lamp and a blue chair', 'wbw-interactive-image' ),
		);
	}

	/** Points as short rows: title, x, y, text, more. */
	private static function pts( $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = ( $r[4] ?? array() ) + array( '_id' => self::id(), 'title' => $r[0], 'x' => self::pc( $r[1] ), 'y' => self::pc( $r[2] ), 'text' => $r[3] ?? '' );
		}
		return $out;
	}

	private static function room( $price = false ) {
		$rows = array(
			array( __( 'Sofa for two', 'wbw-interactive-image' ), 54, 62, __( 'Soft cover that can be washed. 186 cm wide.', 'wbw-interactive-image' ), '$549' ),
			array( __( 'Round table', 'wbw-interactive-image' ), 50, 82, __( 'Solid oak, oiled by hand.', 'wbw-interactive-image' ), '$189' ),
			array( __( 'Floor lamp', 'wbw-interactive-image' ), 90, 30, __( 'Warm light that can be dimmed.', 'wbw-interactive-image' ), '$129' ),
			array( __( 'Plant in a pot', 'wbw-interactive-image' ), 18, 62, __( 'Grows in half shade. Water it once a week.', 'wbw-interactive-image' ), '$39' ),
		);
		return self::pts(
			array_map(
				static function ( $r ) use ( $price ) {
					$r[4] = $price ? array( 'price' => $r[4], 'btn' => __( 'View product', 'wbw-interactive-image' ), 'link' => array( 'url' => '#' ) ) : array();
					return $r;
				},
				$rows
			)
		);
	}

	private static function rooms() {
		$go = static function ( $to ) {
			return array( 'act' => 'scene', 'to' => $to, 'sign' => 'text' );
		};
		$rows = array(
			array( __( 'To the kitchen', 'wbw-interactive-image' ), 87, 74, '', array( 'scene' => 1 ) + $go( 2 ) ),
			array( __( 'Sofa for two', 'wbw-interactive-image' ), 54, 62, __( 'Soft cover that can be washed.', 'wbw-interactive-image' ), array( 'scene' => 1, 'sign' => 'plus' ) ),
			array( __( 'Floor lamp', 'wbw-interactive-image' ), 90, 30, __( 'Warm light that can be dimmed.', 'wbw-interactive-image' ), array( 'scene' => 1, 'sign' => 'plus' ) ),
			array( __( 'To the bedroom', 'wbw-interactive-image' ), 86, 88, '', array( 'scene' => 2 ) + $go( 3 ) ),
			array( __( 'Oven', 'wbw-interactive-image' ), 52, 70, __( 'With hot air and a door that closes softly.', 'wbw-interactive-image' ), array( 'scene' => 2, 'sign' => 'plus' ) ),
			array( __( 'Open shelves', 'wbw-interactive-image' ), 79, 22, __( 'Everything you need every day is at hand.', 'wbw-interactive-image' ), array( 'scene' => 2, 'sign' => 'plus' ) ),
			array( __( 'Back to the living room', 'wbw-interactive-image' ), 84, 90, '', array( 'scene' => 3 ) + $go( 1 ) ),
			array( __( 'Bed', 'wbw-interactive-image' ), 40, 80, __( '160 × 200 cm, with a soft headboard.', 'wbw-interactive-image' ), array( 'scene' => 3, 'sign' => 'plus' ) ),
		);
		return self::pts( $rows );
	}

	private static function scenes( $more = array() ) {
		$all = array();
		foreach ( array( 'room' => __( 'Living room', 'wbw-interactive-image' ), 'kitchen' => __( 'Kitchen', 'wbw-interactive-image' ), 'bedroom' => __( 'Bedroom', 'wbw-interactive-image' ) ) as $k => $name ) {
			$all[] = array( '_id' => self::id(), 'name' => $name, 'image' => self::pic( $k ) );
		}
		return self::w( 'scenes', $more + array( 'scenes' => $all, 'points' => self::rooms(), 'i_r' => self::pad( 16 ), 'preset' => 'leaf' ) );
	}

	private static function look( $more = array() ) {
		return self::w( 'look', $more + array( 'image' => self::pic( 'room' ), 'points' => self::room( true ), 'i_r' => self::pad( 16 ), 'preset' => 'leaf' ) );
	}

	private static function plan( $more = array() ) {
		$box  = static function ( $w, $h, $c ) {
			return array( 'sign' => 'area', 'w' => self::pc( $w ), 'h' => self::pc( $h ), 'c1' => $c );
		};
		$rows = array(
			array( __( 'Living room', 'wbw-interactive-image' ), 31.2, 31.8, __( '28 m². Two large windows to the south.', 'wbw-interactive-image' ), $box( 37, 36, '#b45309' ) + array( 'label' => '28 m²' ) ),
			array( __( 'Kitchen', 'wbw-interactive-image' ), 70, 26, __( '16 m². With room for a table for four.', 'wbw-interactive-image' ), $box( 35, 26, '#0f766e' ) + array( 'label' => '16 m²' ) ),
			array( __( 'Bathroom', 'wbw-interactive-image' ), 23.7, 69.5, __( '12 m². Bath, toilet and window.', 'wbw-interactive-image' ), $box( 22.5, 32, '#0369a1' ) + array( 'label' => '12 m²' ) ),
			array( __( 'Study', 'wbw-interactive-image' ), 52, 69.5, __( '15 m². Quiet, with a door to the bedroom.', 'wbw-interactive-image' ), $box( 29, 32, '#a16207' ) + array( 'label' => '15 m²' ) ),
			array( __( 'Bedroom', 'wbw-interactive-image' ), 78.6, 63.5, __( '18 m². The sun shines in here in the morning.', 'wbw-interactive-image' ), $box( 18, 44, '#6d28d9' ) + array( 'label' => '18 m²' ) ),
		);
		return self::w( 'image', $more + array( 'image' => self::pic( 'plan' ), 'points' => self::pts( $rows ), 'sign' => 'area', 'anim' => '', 'i_r' => self::pad( 16 ) ) );
	}

	private static function bike( $more = array() ) {
		$rows = array(
			array( __( 'Saddle', 'wbw-interactive-image' ), 35.6, 31.5, __( 'Leather that takes on your shape', 'wbw-interactive-image' ) ),
			array( __( 'Carrier', 'wbw-interactive-image' ), 25, 42, __( 'Carries up to 25 kg', 'wbw-interactive-image' ) ),
			array( __( 'Chain', 'wbw-interactive-image' ), 37, 65, __( 'Runs quietly and needs little oil', 'wbw-interactive-image' ) ),
			array( __( 'Handlebar', 'wbw-interactive-image' ), 63.5, 27.5, __( 'Upright, for a good view in town', 'wbw-interactive-image' ) ),
			array( __( 'Light', 'wbw-interactive-image' ), 68.8, 40.8, __( 'Powered by the hub, always ready', 'wbw-interactive-image' ) ),
			array( __( 'Tyres', 'wbw-interactive-image' ), 86.6, 66, __( 'Protected against glass and thorns', 'wbw-interactive-image' ) ),
		);
		return self::w( 'notes', $more + array( 'image' => self::pic( 'bike' ), 'points' => self::pts( $rows ), 'i_r' => self::pad( 16 ), 'preset' => 'fire', 'enter' => 'pop' ) );
	}

	private static function page( $in ) {
		return array( self::c( array( 'padding' => self::pad( 70, 24 ), 'flex_gap' => self::gap( 24 ) ), $in, false ) );
	}

	private static function text( $t ) {
		return self::w( '-text-editor', array( 'editor' => '<p>' . esc_html( $t ) . '</p>' ) );
	}

	public static function elements( $key ) {
		$round = array( 'i_r' => self::pad( 16 ) );
		switch ( $key ) {
			case 'page-look':
				return array_merge(
					self::page( array( self::heading( __( 'A living room to come home to', 'wbw-interactive-image' ), 'h1' ), self::text( __( 'Point at a product in the picture, or choose from the list.', 'wbw-interactive-image' ) ), self::look() ) ),
					self::page( array( self::heading( __( 'More rooms', 'wbw-interactive-image' ) ), self::scenes( array( 'nav' => 'thumbs' ) ) ) )
				);
			case 'page-home':
				return array_merge(
					self::page( array( self::heading( __( 'Bright flat with four rooms', 'wbw-interactive-image' ), 'h1' ), self::text( __( '89 m² on the second floor, with windows on three sides. Point at a room to learn more.', 'wbw-interactive-image' ) ), self::plan() ) ),
					self::page( array( self::heading( __( 'Look around', 'wbw-interactive-image' ) ), self::text( __( 'The labels in the picture lead you from room to room.', 'wbw-interactive-image' ) ), self::scenes( array( 'arrows' => 'yes' ) ) ) )
				);
			case 'room':
				$in = self::w( 'image', array( 'image' => self::pic( 'room' ), 'points' => self::room(), 'enter' => 'pop' ) + $round );
				break;
			case 'prices':
				$in = self::w( 'image', array( 'image' => self::pic( 'room' ), 'points' => self::room( true ), 'sign' => 'price', 'preset' => 'snow', 'anim' => '', 'lay' => 'side' ) + $round );
				break;
			case 'plan':
				$in = self::plan();
				break;
			case 'tour':
				$in = self::w( 'image', array( 'image' => self::pic( 'desk' ), 'preset' => 'ocean', 'sign' => 'number', 'tour' => 'yes', 'x' => 'yes', 'on' => 'click', 'open' => 1, 'sheet' => 'yes', 'points' => self::pts( array(
					array( __( 'Large screen', 'wbw-interactive-image' ), 51, 38, __( 'The upper edge is as high as your eyes, so your neck can relax.', 'wbw-interactive-image' ) ),
					array( __( 'Chair', 'wbw-interactive-image' ), 49, 74, __( 'Your feet are flat on the floor, your knees are at a right angle.', 'wbw-interactive-image' ) ),
					array( __( 'Lamp', 'wbw-interactive-image' ), 82, 38, __( 'The light comes from the side and does not mirror in the screen.', 'wbw-interactive-image' ) ),
					array( __( 'Order', 'wbw-interactive-image' ), 73, 88, __( 'What you need once a week does not have to stand on the table.', 'wbw-interactive-image' ) ),
				) ) ) + $round );
				break;
			case 'windows':
				$more = static function ( $t ) {
					return array( 'act' => 'window', 'more' => '<p>' . $t . '</p><ul><li>' . esc_html( __( 'Delivery in 3 to 5 days', 'wbw-interactive-image' ) ) . '</li><li>' . esc_html( __( '30 days to change your mind', 'wbw-interactive-image' ) ) . '</li></ul>' );
				};
				$in   = self::w( 'image', array( 'image' => self::pic( 'kitchen' ), 'preset' => 'night', 'sign' => 'icon', 'icon' => array( 'value' => 'fas fa-info', 'library' => 'fa-solid' ), 'anim' => 'glow', 'points' => self::pts( array(
					array( __( 'Cupboards', 'wbw-interactive-image' ), 20, 24, __( 'Painted wood in deep green.', 'wbw-interactive-image' ), $more( esc_html( __( 'Every cupboard is made to measure. Choose between twelve colours and four handles.', 'wbw-interactive-image' ) ) ) ),
					array( __( 'Oven', 'wbw-interactive-image' ), 52, 70, __( 'With hot air and a door that closes softly.', 'wbw-interactive-image' ), $more( esc_html( __( 'The oven cleans itself with steam. A light shows from far away when the food is ready.', 'wbw-interactive-image' ) ) ) ),
					array( __( 'Worktop', 'wbw-interactive-image' ), 90, 55, __( 'Light stone that is easy to clean.', 'wbw-interactive-image' ), $more( esc_html( __( 'The stone does not mind heat, knives and lemon juice. It is 3 cm thick.', 'wbw-interactive-image' ) ) ) ),
				) ) ) + $round );
				break;
			case 'scenes':
				$in = self::scenes( array( 'arrows' => 'yes' ) );
				break;
			case 'thumbs':
				$in = self::scenes( array( 'nav' => 'thumbs', 'nav_at' => 'bottom', 'preset' => 'grape', 'fade' => 'zoom' ) );
				break;
			case 'look':
				$in = self::look();
				break;
			case 'bike':
				$in = self::bike();
				break;
			default:
				$in = self::bike( array( 'line' => 'bend', 'num' => 'yes', 'nlook' => 'card', 'preset' => 'ocean' ) );
		}
		return self::page( array( $in ) );
	}
}
