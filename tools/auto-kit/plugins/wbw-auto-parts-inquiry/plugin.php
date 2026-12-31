<?php
/**
 * Inquiries for car parts: the form on the page and the quotations in the dashboard.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const INQUIRY = 'wbwqq_inquiry';

	public static function menu() {
		return __( 'Parts Inquiries', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-admin-tools';
	}

	public static function about() {
		return __( 'A form for customers who need a car part, and your quotations.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#b45309', __( 'Parts Amber', 'wbw-qq-slug' ) );
	}

	/** Fields that customers fill in. */
	private static function asked() {
		return array(
			'part'     => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'heading' => __( 'The part', 'wbw-qq-slug' ) ),
			'oem'      => array( 'type' => 'text', 'label' => __( 'OEM part number', 'wbw-qq-slug' ), 'max' => 60, 'upper' => true, 'help' => __( 'If you know it. It is often printed on the old part.', 'wbw-qq-slug' ) ),
			'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-qq-slug' ), 'required' => true, 'min' => 1, 'max' => 10000, 'default' => 1 ),
			'car'      => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-qq-slug' ), 'required' => true, 'max' => 100, 'heading' => __( 'The vehicle', 'wbw-qq-slug' ) ),
			'year'     => array( 'type' => 'year', 'label' => __( 'Year made', 'wbw-qq-slug' ), 'required' => true ),
			'vin'      => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'max' => 17, 'upper' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-qq-slug' ), 'help' => __( 'Optional. It helps us find the right part.', 'wbw-qq-slug' ) ),
			'message'  => array( 'type' => 'area', 'label' => __( 'Additional requirements', 'wbw-qq-slug' ), 'max' => 3000 ),
			'files'    => array( 'type' => 'file', 'label' => __( 'Pictures or a document', 'wbw-qq-slug' ), 'many' => 4, 'mb' => 5, 'help' => __( 'Up to 4 files, 5 MB each: JPG, PNG, WEBP or PDF.', 'wbw-qq-slug' ) ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$fields = array(
			'status'   => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'group' => 'answer', 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'working' => __( 'Looking for the part', 'wbw-qq-slug' ), 'answered' => __( 'Quotation sent', 'wbw-qq-slug' ), 'won' => __( 'Ordered', 'wbw-qq-slug' ), 'lost' => __( 'Closed without an order', 'wbw-qq-slug' ) ) ),
			'price'    => array( 'type' => 'money', 'label' => __( 'Quoted price for all', 'wbw-qq-slug' ), 'group' => 'answer', 'column' => __( 'Price', 'wbw-qq-slug' ) ),
			'delivery' => array( 'type' => 'text', 'label' => __( 'Delivery time', 'wbw-qq-slug' ), 'group' => 'answer', 'max' => 80 ),
			'valid'    => array( 'type' => 'date', 'label' => __( 'Quotation valid until', 'wbw-qq-slug' ), 'group' => 'answer' ),
		) + WBWQQ_Forms::answer_fields() + array(
			'note'     => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'group' => 'answer', 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
			'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'group' => 'person' ),
			'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'required' => true, 'group' => 'person' ),
			'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true, 'group' => 'person' ),
		);
		foreach ( self::asked() as $key => $f ) {
			unset( $f['heading'], $f['help'] );
			$fields[ $key ] = $f + array( 'group' => in_array( $key, array( 'car', 'year', 'vin' ), true ) ? 'vehicle' : 'part' );
		}
		$types = array(
			self::INQUIRY => array(
				'one'    => __( 'Parts inquiry', 'wbw-qq-slug' ),
				'many'   => __( 'Parts inquiries', 'wbw-qq-slug' ),
				'title'  => array( 'part', 'car', 'year' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'groups' => array(
					'answer'  => __( 'Your quotation', 'wbw-qq-slug' ),
					'part'    => __( 'Part', 'wbw-qq-slug' ),
					'vehicle' => __( 'Vehicle', 'wbw-qq-slug' ),
					'person'  => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => $fields,
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'form'  => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Ask for a part', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro' => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => __( 'Tell us which part you need. We check price and availability and send you a quotation.', 'wbw-qq-slug' ) ),
					'hide'  => array( 'type' => 'checks', 'label' => __( 'Fields to leave out', 'wbw-qq-slug' ), 'options' => array( 'oem' => __( 'OEM part number', 'wbw-qq-slug' ), 'vin' => __( 'VIN', 'wbw-qq-slug' ), 'message' => __( 'Additional requirements', 'wbw-qq-slug' ), 'files' => __( 'Files', 'wbw-qq-slug' ) ) ),
					'phone' => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'text' => __( 'Customers must enter a phone number', 'wbw-qq-slug' ), 'default' => 0 ),
				) + WBWQQ_Kit::currency_fields( '2' ),
			),
			'mail'  => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you. We received your inquiry and will send you a quotation.', 'wbw-qq-slug' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-qq-slug' ), 'default' => __( 'We use your details and files only to answer this inquiry. Only our team can see them.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_auto_parts_inquiry' => array(
				'title'    => __( 'WBW Auto Parts Inquiry', 'wbw-qq-slug' ),
				'about'    => __( 'A form for customers who need a car part.', 'wbw-qq-slug' ),
				'icon'     => 'admin-tools',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_auto_parts_inquiry part="Brake pads, front" oem="ABC-123"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'part'  => array( __( 'Part name', 'wbw-qq-slug' ), __( 'Filled in already.', 'wbw-qq-slug' ) ),
					'oem'   => array( __( 'OEM part number', 'wbw-qq-slug' ), __( 'Filled in already.', 'wbw-qq-slug' ) ),
					'car'   => array( __( 'Vehicle make and model', 'wbw-qq-slug' ), __( 'Filled in already.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-qq-slug' ),
				'fields' => array_diff_key( self::asked(), array_flip( (array) WBWQQ_Kit::opt( 'hide' ) ) ) + self::person(),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	private static function person() {
		$p                    = WBWQQ_Forms::person( (bool) WBWQQ_Kit::opt( 'phone' ) );
		$p['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		return $p;
	}

	public static function show( $atts ) {
		$atts   = (array) $atts;
		$values = array();
		// A link such as /parts/?part=Mirror&oem=123 fills in the form too.
		foreach ( array( 'part', 'oem', 'car' ) as $key ) {
			$v              = isset( $atts[ $key ] ) && '' !== $atts[ $key ] ? (string) $atts[ $key ] : WBWQQ_Kit::get( 'wbwqq_' . $key );
			$values[ $key ] = mb_substr( $v, 0, 120 );
		}
		$intro   = (string) WBWQQ_Kit::opt( 'intro' );
		$privacy = (string) WBWQQ_Kit::opt( 'privacy' );
		return WBWQQ_Kit::open( 'wbwqq-ask' ) . WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) )
			. ( '' !== $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' )
			. WBWQQ_Forms::render( 'inquiry', array_filter( $values, 'strlen' ), array(), array( 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I need a car part.', 'wbw-qq-slug' ) ), 'after' => '' !== $privacy ? '<p class="wbwqq-note">' . esc_html( $privacy ) . '</p>' : '' ) )
			. WBWQQ_Kit::close();
	}

	/** What the customer sees again in e-mails. */
	private static function rows( $id ) {
		return WBWQQ_Records::rows( $id, array( 'part', 'oem', 'quantity', 'car', 'year', 'vin', 'message', 'name', 'email', 'phone' ) );
	}

	public static function inquire( $v ) {
		$id = WBWQQ_Records::add( self::INQUIRY, array( 'status' => 'new' ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your inquiry could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$rows = self::rows( $id );
		$n    = isset( $v['files'] ) ? count( $v['files'] ) : 0;
		if ( $n ) {
			$rows[ __( 'Files', 'wbw-qq-slug' ) ] = (string) $n;
		}
		/* translators: %s: name of the part */
		WBWQQ_Forms::announce( $id, sprintf( __( 'Parts inquiry: %s', 'wbw-qq-slug' ), $v['part'] ), $rows, $v['email'], sprintf( __( 'Your inquiry: %s', 'wbw-qq-slug' ), $v['part'] ), WBWQQ_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ) );
	}

	/** Sends the quotation when the box is ticked. */
	public static function saved( $id, $type, $v ) {
		/* translators: %s: name of the part */
		return WBWQQ_Forms::answer( $id, $v, sprintf( __( 'Your quotation: %s', 'wbw-qq-slug' ), $v['part'] ), WBWQQ_Records::rows( $id, array( 'part', 'oem', 'quantity', 'car', 'year', 'price', 'delivery', 'valid' ) ) );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-qq-slug' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form', 'wbw-qq-slug' ), __( 'Add the “WBW Auto Parts Inquiry” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Link from a product', 'wbw-qq-slug' ), __( 'Add ?wbwqq_part=Mirror&wbwqq_oem=123 to the address of that page to fill in the part.', 'wbw-qq-slug' ) ),
			array( __( 'Send a quotation', 'wbw-qq-slug' ), __( 'Open the inquiry, enter price, delivery time and your answer, tick “E-mail this answer” and save.', 'wbw-qq-slug' ) ),
			array( __( 'Search and export', 'wbw-qq-slug' ), __( 'Search the list by name, part number or VIN, filter by status, and use the CSV button for a spreadsheet.', 'wbw-qq-slug' ) ),
		);
	}
}
