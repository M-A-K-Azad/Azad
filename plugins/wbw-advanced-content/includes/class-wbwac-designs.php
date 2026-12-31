<?php
/**
 * Ready-made parts and pages.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Designs extends WBWAC_Kit {

	/** Key => kind, name. */
	public static function all() {
		return array(
			'page-service' => array( 'page', __( 'Page for a service', 'wbw-advanced-content' ) ),
			'page-about'   => array( 'page', __( 'Page about you', 'wbw-advanced-content' ) ),
			'page-launch'  => array( 'page', __( 'Page for something new', 'wbw-advanced-content' ) ),
			'faq'          => array( 'part', __( 'Questions and answers', 'wbw-advanced-content' ) ),
			'tabs'         => array( 'part', __( 'Tabs at the side', 'wbw-advanced-content' ) ),
			'boxes'        => array( 'part', __( 'Three reasons with icons', 'wbw-advanced-content' ) ),
			'flip'         => array( 'part', __( 'Boxes that turn', 'wbw-advanced-content' ) ),
			'numbers'      => array( 'part', __( 'Numbers and circles', 'wbw-advanced-content' ) ),
			'history'      => array( 'part', __( 'History on a line', 'wbw-advanced-content' ) ),
			'quotes'       => array( 'part', __( 'Testimonials as a slider', 'wbw-advanced-content' ) ),
			'team'         => array( 'part', __( 'Team', 'wbw-advanced-content' ) ),
			'compare'      => array( 'part', __( 'Before and after', 'wbw-advanced-content' ) ),
		);
	}

	/** Puts one of the included drawings into the media library, once. */
	private static function pic( $name ) {
		static $have = array();
		if ( isset( $have[ $name ] ) ) {
			return $have[ $name ];
		}
		$old = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwac_pic', 'meta_value' => $name ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- once, when a design is made.
		$id  = $old && file_exists( (string) get_attached_file( $old[0] ) ) ? (int) $old[0] : 0;
		if ( ! $id ) {
			$up = wp_upload_bits( 'wbw-' . $name . '.webp', null, (string) file_get_contents( WBWAC_DIR . 'assets/pics/' . $name . '.webp' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of this plugin.
			if ( empty( $up['error'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => self::alts()[ $name ], 'post_status' => 'inherit' ), $up['file'] );
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
				update_post_meta( $id, '_wp_attachment_image_alt', self::alts()[ $name ] );
				update_post_meta( $id, '_wbwac_pic', $name );
			}
		}
		$have[ $name ] = $id ? array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) : array( 'id' => '', 'url' => WBWAC_URL . 'assets/pics/' . $name . '.webp' );
		return $have[ $name ];
	}

	private static function alts() {
		return array(
			'room'     => __( 'Living room with a green sofa, a round table, a lamp and a plant', 'wbw-advanced-content' ),
			'room-old' => __( 'The same living room before, grey and dark', 'wbw-advanced-content' ),
			'kitchen'  => __( 'Kitchen with green cupboards, an oven and open shelves', 'wbw-advanced-content' ),
			'desk'     => __( 'Desk with a screen, a lamp and a blue chair', 'wbw-advanced-content' ),
			'person-1' => __( 'Drawing of a person with long brown hair', 'wbw-advanced-content' ),
			'person-2' => __( 'Drawing of a person with short black hair', 'wbw-advanced-content' ),
			'person-3' => __( 'Drawing of a person with a red bun', 'wbw-advanced-content' ),
		);
	}

	private static function fa( $i ) {
		return array( 'value' => 'fas fa-' . $i, 'library' => 'fa-solid' );
	}

	/** Entries of a repeater. */
	private static function rows( $keys, $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = array( '_id' => self::id() ) + array_combine( array_slice( $keys, 0, count( $r ) ), $r );
		}
		return $out;
	}

	private static function link() {
		return array( 'url' => '#' );
	}

	/** Heading above a part. */
	private static function head( $kick, $title, $text = '', $more = array() ) {
		return self::w( 'head', $more + array( 'kick' => $kick, 'title' => $title, 'text' => $text, 'side' => 'center' ) );
	}

	private static function faq( $more = array() ) {
		$rows = self::rows(
			array( 'title', 'text', 'anchor' ),
			array(
				array( __( 'How long does delivery take?', 'wbw-advanced-content' ), '<p>' . __( 'Two to three working days. You get a message when your parcel is on its way.', 'wbw-advanced-content' ) . '</p>', 'delivery' ),
				array( __( 'Can I send something back?', 'wbw-advanced-content' ), '<p>' . __( 'Yes, within 30 days. Put it back into its box and write to us.', 'wbw-advanced-content' ) . '</p>', 'returns' ),
				array( __( 'How can I pay?', 'wbw-advanced-content' ), '<p>' . __( 'By card, by bank transfer or when you collect your order.', 'wbw-advanced-content' ) . '</p>', 'ways-to-pay' ),
				array( __( 'Do you have a shop I can visit?', 'wbw-advanced-content' ), '<p>' . __( 'Yes. We are there from Tuesday to Saturday, and there is always coffee.', 'wbw-advanced-content' ) . '</p>', 'shop' ),
			)
		);
		return self::w( 'accordion', $more + array( 'items' => $rows, 'look' => 'card', 'mark' => 'round', 'find' => 'yes' ) );
	}

	private static function tabs( $more = array() ) {
		$list = static function ( $x, $l ) {
			return '<p>' . $x . '</p><ul><li>' . implode( '</li><li>', $l ) . '</li></ul>';
		};
		$rows = self::rows(
			array( 'title', 'sub', 'icon', 'text' ),
			array(
				array( __( 'Plan', 'wbw-advanced-content' ), __( 'First week', 'wbw-advanced-content' ), self::fa( 'pencil-ruler' ), $list( __( 'We listen, measure and draw. You get a plan and a fixed price.', 'wbw-advanced-content' ), array( __( 'One visit at your home', 'wbw-advanced-content' ), __( 'Two drawings to choose from', 'wbw-advanced-content' ), __( 'A price that does not change', 'wbw-advanced-content' ) ) ) ),
				array( __( 'Build', 'wbw-advanced-content' ), __( 'Weeks two to five', 'wbw-advanced-content' ), self::fa( 'hammer' ), $list( __( 'Our own people do the work, from the first screw to the last coat of paint.', 'wbw-advanced-content' ), array( __( 'One person to talk to', 'wbw-advanced-content' ), __( 'A message every evening', 'wbw-advanced-content' ), __( 'A clean flat every Friday', 'wbw-advanced-content' ) ) ) ),
				array( __( 'Move in', 'wbw-advanced-content' ), __( 'Week six', 'wbw-advanced-content' ), self::fa( 'key' ), $list( __( 'We walk through every room with you and put right what is not perfect.', 'wbw-advanced-content' ), array( __( 'Everything explained', 'wbw-advanced-content' ), __( 'Five years of guarantee', 'wbw-advanced-content' ), __( 'A visit after one year', 'wbw-advanced-content' ) ) ) ),
			)
		);
		return self::w( 'tabs', $more + array( 'items' => $rows, 'at' => 'start', 'look' => 'pill', 'plook' => 'card' ) );
	}

	private static function boxes( $more = array() ) {
		$rows = self::rows(
			array( 'icon', 'title', 'text' ),
			array(
				array( self::fa( 'leaf' ), __( 'Made to last', 'wbw-advanced-content' ), __( 'Solid wood and steel instead of glue and plastic.', 'wbw-advanced-content' ) ),
				array( self::fa( 'hand-holding-heart' ), __( 'Made nearby', 'wbw-advanced-content' ), __( 'Everything comes from workshops less than 100 km away.', 'wbw-advanced-content' ) ),
				array( self::fa( 'truck' ), __( 'Brought to you', 'wbw-advanced-content' ), __( 'We carry it up the stairs and take the old one with us.', 'wbw-advanced-content' ) ),
			)
		);
		return self::w( 'icons', $more + array( 'items' => $rows, 'hover' => 'lift', 'enter' => 'up' ) );
	}

	private static function flip( $more = array() ) {
		$rows = self::rows(
			array( 'icon', 'title', 'text', 'title2', 'text2', 'btn', 'link' ),
			array(
				array( self::fa( 'seedling' ), __( 'Balcony', 'wbw-advanced-content' ), __( 'Up to 10 m²', 'wbw-advanced-content' ), __( 'Balcony', 'wbw-advanced-content' ), __( 'Three large pots, soil and plants that need little water.', 'wbw-advanced-content' ), __( 'See the plants', 'wbw-advanced-content' ), self::link() ),
				array( self::fa( 'tree' ), __( 'Garden', 'wbw-advanced-content' ), __( 'From 50 m²', 'wbw-advanced-content' ), __( 'Garden', 'wbw-advanced-content' ), __( 'A plan for the whole year, with a tree in the right place.', 'wbw-advanced-content' ), __( 'See the plan', 'wbw-advanced-content' ), self::link() ),
				array( self::fa( 'spa' ), __( 'Rooms', 'wbw-advanced-content' ), __( 'Without a garden', 'wbw-advanced-content' ), __( 'Rooms', 'wbw-advanced-content' ), __( 'Plants for bright and for dark corners, already in their pots.', 'wbw-advanced-content' ), __( 'See the pots', 'wbw-advanced-content' ), self::link() ),
			)
		);
		return self::w( 'flip', $more + array( 'items' => $rows, 'preset' => 'leaf' ) );
	}

	private static function counter( $more = array() ) {
		$rows = self::rows( array( 'n', 'suf', 'title' ), array( array( 1250, '+', __( 'Homes with our work', 'wbw-advanced-content' ) ), array( 18, '', __( 'People in our team', 'wbw-advanced-content' ) ), array( 4.9, ' / 5', __( 'Average rating', 'wbw-advanced-content' ) ) ) );
		return self::w( 'counter', $more + array( 'items' => $rows, 'lines' => 'yes' ) );
	}

	private static function circles( $more = array() ) {
		$rows = self::rows( array( 'title', 'n', 'text' ), array( array( __( 'Recommended', 'wbw-advanced-content' ), 96, __( 'Would choose us again', 'wbw-advanced-content' ) ), array( __( 'On time', 'wbw-advanced-content' ), 88, __( 'Finished on the agreed day', 'wbw-advanced-content' ) ), array( __( 'Used again', 'wbw-advanced-content' ), 72, __( 'Of the material we take out', 'wbw-advanced-content' ) ) ) );
		return self::w( 'circles', $more + array( 'items' => $rows ) );
	}

	private static function history( $more = array() ) {
		$rows = self::rows(
			array( 'date', 'title', 'text', 'sign', 'icon' ),
			array(
				array( '2016', __( 'The idea', 'wbw-advanced-content' ), '<p>' . __( 'Two friends, one table and a lot of coffee.', 'wbw-advanced-content' ) . '</p>', 'icon', self::fa( 'lightbulb' ) ),
				array( '2018', __( 'The first workshop', 'wbw-advanced-content' ), '<p>' . __( 'We open our door in a small side street.', 'wbw-advanced-content' ) . '</p>', 'icon', self::fa( 'store' ) ),
				array( '2021', __( 'More room', 'wbw-advanced-content' ), '<p>' . __( 'We move into the old bakery next door.', 'wbw-advanced-content' ) . '</p>', 'icon', self::fa( 'home' ) ),
				array( '2025', __( 'Our own wood', 'wbw-advanced-content' ), '<p>' . __( 'We plant 2,000 trees on a hill nearby.', 'wbw-advanced-content' ) . '</p>', 'icon', self::fa( 'tree' ) ),
			)
		);
		return self::w( 'timeline', $more + array( 'items' => $rows, 'enter' => 'up', 'when' => 'side' ) );
	}

	private static function quotes( $more = array() ) {
		$say  = __( 'Replace this with what a real customer has written to you.', 'wbw-advanced-content' );
		$rows = self::rows(
			array( 'text', 'title', 'role', 'image', 'stars' ),
			array(
				array( $say, __( 'Name of the customer', 'wbw-advanced-content' ), __( 'Town', 'wbw-advanced-content' ), self::pic( 'person-1' ), 5 ),
				array( $say, __( 'Name of the customer', 'wbw-advanced-content' ), __( 'Company', 'wbw-advanced-content' ), self::pic( 'person-2' ), 4.5 ),
				array( $say, __( 'Name of the customer', 'wbw-advanced-content' ), __( 'Town', 'wbw-advanced-content' ), self::pic( 'person-3' ), 5 ),
				array( $say, __( 'Name of the customer', 'wbw-advanced-content' ), __( 'Company', 'wbw-advanced-content' ), self::pic( 'person-1' ), 5 ),
			)
		);
		return self::w( 'quotes', $more + array( 'items' => $rows, 'view' => 'slider' ) );
	}

	private static function team( $more = array() ) {
		$rows = self::rows(
			array( 'image', 'title', 'role', 'text', 'links' ),
			array(
				array( self::pic( 'person-1' ), __( 'First person', 'wbw-advanced-content' ), __( 'Planning', 'wbw-advanced-content' ), __( 'Draws every room by hand first.', 'wbw-advanced-content' ), "mail@example.com\n+1 555 0101\nlinkedin.com/in/example" ),
				array( self::pic( 'person-2' ), __( 'Second person', 'wbw-advanced-content' ), __( 'Workshop', 'wbw-advanced-content' ), __( 'Knows every piece of wood by name.', 'wbw-advanced-content' ), "mail@example.com\ninstagram.com/example" ),
				array( self::pic( 'person-3' ), __( 'Third person', 'wbw-advanced-content' ), __( 'Customers', 'wbw-advanced-content' ), __( 'Answers before you have finished asking.', 'wbw-advanced-content' ), "mail@example.com\n+1 555 0103" ),
			)
		);
		return self::w( 'team', $more + array( 'items' => $rows, 'hover' => 'lift' ) );
	}

	private static function compare( $more = array() ) {
		return self::w( 'compare', $more + array( 'before' => self::pic( 'room-old' ), 'after' => self::pic( 'room' ), 'cap' => __( 'One room, six weeks', 'wbw-advanced-content' ) ) );
	}

	private static function info( $more = array() ) {
		$rows = self::rows(
			array( 'image', 'kick', 'title', 'text', 'list', 'btn', 'link' ),
			array(
				array( self::pic( 'kitchen' ), __( 'Kitchens', 'wbw-advanced-content' ), __( 'A place where everybody meets', 'wbw-advanced-content' ), __( 'Cupboards that fit to the millimetre, and a table for friends.', 'wbw-advanced-content' ), __( 'Solid fronts', 'wbw-advanced-content' ) . "\n" . __( 'Quiet drawers', 'wbw-advanced-content' ), __( 'See kitchens', 'wbw-advanced-content' ), self::link() ),
				array( self::pic( 'desk' ), __( 'Work', 'wbw-advanced-content' ), __( 'A desk you like to sit at', 'wbw-advanced-content' ), __( 'Good light, room for your legs and no cables in sight.', 'wbw-advanced-content' ), __( 'Height as you need it', 'wbw-advanced-content' ) . "\n" . __( 'Room for two screens', 'wbw-advanced-content' ), __( 'See desks', 'wbw-advanced-content' ), self::link() ),
			)
		);
		return self::w( 'info', $more + array( 'items' => $rows, 'hover' => 'lift' ) );
	}

	/** A part of a page with the same space above and below. */
	private static function part( $in, $tint = '' ) {
		return self::c( array( 'flex_gap' => self::gap( 40 ), 'padding' => self::pad( 72, 20 ), 'padding_mobile' => self::pad( 44, 16 ) ) + ( $tint ? array( 'background_background' => 'classic', 'background_color' => $tint ) : array() ), $in, false );
	}

	/** Elements of one design. */
	public static function elements( $key ) {
		switch ( $key ) {
			case 'page-service':
				return array(
					self::part( array( self::head( __( 'Interior work', 'wbw-advanced-content' ), __( 'Rooms that feel **like you**', 'wbw-advanced-content' ), __( 'We plan, build and bring everything, and you keep one person to talk to.', 'wbw-advanced-content' ), array( 'tag' => 'h1', 'mark' => 'marker', 'enter' => 'fade' ) ), self::compare() ) ),
					self::part( array( self::head( __( 'Why us', 'wbw-advanced-content' ), __( 'Three good reasons', 'wbw-advanced-content' ) ), self::boxes() ), '#faf6ec' ),
					self::part( array( self::head( __( 'What we make', 'wbw-advanced-content' ), __( 'For cooking and for working', 'wbw-advanced-content' ) ), self::info() ) ),
					self::part( array( self::head( __( 'How it works', 'wbw-advanced-content' ), __( 'Six weeks, three steps', 'wbw-advanced-content' ) ), self::tabs() ), '#faf6ec' ),
					self::part( array( self::counter(), self::w( 'divider', array( 'line' => 'wave', 'w' => self::pc( 40 ) ) ), self::quotes() ) ),
					self::part( array( self::head( __( 'Questions', 'wbw-advanced-content' ), __( 'Good to know', 'wbw-advanced-content' ) ), self::faq( array( 'faq' => 'yes' ) ) ), '#faf6ec' ),
				);
			case 'page-about':
				return array(
					self::part( array( self::head( __( 'About us', 'wbw-advanced-content' ), __( 'Two friends and **a workshop**', 'wbw-advanced-content' ), __( 'It began at a kitchen table. Today we are 18 people, and we still drink too much coffee.', 'wbw-advanced-content' ), array( 'tag' => 'h1', 'mark' => 'under' ) ) ) ),
					self::part( array( self::history( array( 'preset' => 'ocean' ) ) ), '#f1f7fb' ),
					self::part( array( self::head( __( 'Our team', 'wbw-advanced-content' ), __( 'The people behind it', 'wbw-advanced-content' ), '', array( 'preset' => 'ocean' ) ), self::team( array( 'preset' => 'ocean' ) ) ) ),
					self::part( array( self::head( '', __( 'In numbers', 'wbw-advanced-content' ), '', array( 'preset' => 'ocean' ) ), self::circles( array( 'preset' => 'ocean' ) ) ), '#f1f7fb' ),
				);
			case 'page-launch':
				return array(
					self::part( array( self::head( __( 'Soon', 'wbw-advanced-content' ), __( 'Something new **is growing**', 'wbw-advanced-content' ), __( 'We open our garden shop. Be there on the first day.', 'wbw-advanced-content' ), array( 'tag' => 'h1', 'mark' => 'color', 'preset' => 'leaf' ) ), self::w( 'countdown', array( 'date' => wp_date( 'Y-m-d H:i', time() + 21 * DAY_IN_SECONDS ), 'look' => 'fill', 'preset' => 'leaf' ) ), self::w( 'notice', array( 'kind' => 'good', 'title' => __( 'Small present', 'wbw-advanced-content' ), 'text' => __( 'The first 100 guests get a pot with herbs.', 'wbw-advanced-content' ) ) ) ), '#f0f7f1' ),
					self::part( array( self::head( __( 'What there is', 'wbw-advanced-content' ), __( 'For every place', 'wbw-advanced-content' ), '', array( 'preset' => 'leaf' ) ), self::flip() ) ),
					self::part( array( self::head( '', __( 'We are nearly there', 'wbw-advanced-content' ), '', array( 'preset' => 'leaf' ) ), self::w( 'bars', array( 'items' => self::rows( array( 'title', 'n' ), array( array( __( 'Greenhouse', 'wbw-advanced-content' ), 100 ), array( __( 'Shelves', 'wbw-advanced-content' ), 80 ), array( __( 'Coffee corner', 'wbw-advanced-content' ), 45 ) ) ), 'look' => 'stripe', 'preset' => 'leaf' ) ) ), '#f0f7f1' ),
					self::part( array( self::faq( array( 'preset' => 'leaf', 'look' => 'line' ) ) ) ),
				);
			case 'faq':
				return array( self::part( array( self::head( __( 'Questions', 'wbw-advanced-content' ), __( 'Good to know', 'wbw-advanced-content' ) ), self::faq() ) ) );
			case 'numbers':
				return array( self::part( array( self::counter(), self::w( 'divider', array( 'line' => 'grad' ) ), self::circles() ) ) );
			case 'tabs':
			case 'boxes':
			case 'flip':
			case 'history':
			case 'quotes':
			case 'team':
			case 'compare':
				return array( self::part( array( self::$key() ) ) );
		}
		return array();
	}
}
