<?php
/**
 * Inquiries for car parts: the form on the page and the quotations in the dashboard.
 *
 * @package WBWPI
 */

defined( 'ABSPATH' ) || exit;

class WBWPI_Plugin {

	const INQUIRY = 'wbwpi_inquiry';

	public static function menu() {
		return __( 'Parts Inquiries', 'wbw-auto-parts-inquiry' );
	}

	public static function icon() {
		return 'dashicons-admin-tools';
	}

	public static function about() {
		return __( 'A form for customers who need a car part, and your quotations.', 'wbw-auto-parts-inquiry' );
	}

	public static function colours() {
		return array( '#b45309', __( 'Parts Amber', 'wbw-auto-parts-inquiry' ) );
	}

	/** Fields that customers fill in. */
	private static function asked() {
		return array(
			'part'     => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-auto-parts-inquiry' ), 'required' => true, 'max' => 120, 'heading' => __( 'The part', 'wbw-auto-parts-inquiry' ) ),
			'oem'      => array( 'type' => 'text', 'label' => __( 'OEM part number', 'wbw-auto-parts-inquiry' ), 'max' => 60, 'upper' => true, 'help' => __( 'If you know it. It is often printed on the old part.', 'wbw-auto-parts-inquiry' ) ),
			'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-auto-parts-inquiry' ), 'required' => true, 'min' => 1, 'max' => 10000, 'default' => 1 ),
			'car'      => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-auto-parts-inquiry' ), 'required' => true, 'max' => 100, 'heading' => __( 'The vehicle', 'wbw-auto-parts-inquiry' ) ),
			'year'     => array( 'type' => 'year', 'label' => __( 'Year made', 'wbw-auto-parts-inquiry' ), 'required' => true ),
			'vin'      => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-auto-parts-inquiry' ), 'max' => 17, 'upper' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-auto-parts-inquiry' ), 'help' => __( 'Optional. It helps us find the right part.', 'wbw-auto-parts-inquiry' ) ),
			'message'  => array( 'type' => 'area', 'label' => __( 'Additional requirements', 'wbw-auto-parts-inquiry' ), 'max' => 3000 ),
			'files'    => array( 'type' => 'file', 'label' => __( 'Pictures or a document', 'wbw-auto-parts-inquiry' ), 'many' => 4, 'mb' => 5, 'help' => __( 'Up to 4 files, 5 MB each: JPG, PNG, WEBP or PDF.', 'wbw-auto-parts-inquiry' ) ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$fields = array(
			'status'   => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-auto-parts-inquiry' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'group' => 'answer', 'options' => array( 'new' => __( 'New', 'wbw-auto-parts-inquiry' ), 'working' => __( 'Looking for the part', 'wbw-auto-parts-inquiry' ), 'answered' => __( 'Quotation sent', 'wbw-auto-parts-inquiry' ), 'won' => __( 'Ordered', 'wbw-auto-parts-inquiry' ), 'lost' => __( 'Closed without an order', 'wbw-auto-parts-inquiry' ) ) ),
			'price'    => array( 'type' => 'money', 'label' => __( 'Quoted price for all', 'wbw-auto-parts-inquiry' ), 'group' => 'answer', 'column' => __( 'Price', 'wbw-auto-parts-inquiry' ) ),
			'delivery' => array( 'type' => 'text', 'label' => __( 'Delivery time', 'wbw-auto-parts-inquiry' ), 'group' => 'answer', 'max' => 80 ),
			'valid'    => array( 'type' => 'date', 'label' => __( 'Quotation valid until', 'wbw-auto-parts-inquiry' ), 'group' => 'answer' ),
		) + WBWPI_Forms::answer_fields() + array(
			'note'     => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-auto-parts-inquiry' ), 'group' => 'answer', 'help' => __( 'The customer does not see them.', 'wbw-auto-parts-inquiry' ) ),
			'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-auto-parts-inquiry' ), 'required' => true, 'column' => true, 'group' => 'person' ),
			'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-auto-parts-inquiry' ), 'required' => true, 'group' => 'person' ),
			'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-auto-parts-inquiry' ), 'column' => true, 'group' => 'person' ),
		);
		foreach ( self::asked() as $key => $f ) {
			unset( $f['heading'], $f['help'] );
			$fields[ $key ] = $f + array( 'group' => in_array( $key, array( 'car', 'year', 'vin' ), true ) ? 'vehicle' : 'part' );
		}
		$types = array(
			self::INQUIRY => array(
				'one'    => __( 'Parts inquiry', 'wbw-auto-parts-inquiry' ),
				'many'   => __( 'Parts inquiries', 'wbw-auto-parts-inquiry' ),
				'title'  => array( 'part', 'car', 'year' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'groups' => array(
					'answer'  => __( 'Your quotation', 'wbw-auto-parts-inquiry' ),
					'part'    => __( 'Part', 'wbw-auto-parts-inquiry' ),
					'vehicle' => __( 'Vehicle', 'wbw-auto-parts-inquiry' ),
					'person'  => __( 'Customer', 'wbw-auto-parts-inquiry' ),
				),
				'fields' => $fields,
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'form'  => array(
				'label'  => __( 'Form', 'wbw-auto-parts-inquiry' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-auto-parts-inquiry' ), 'default' => __( 'Ask for a part', 'wbw-auto-parts-inquiry' ), 'help' => __( 'Leave empty to hide it.', 'wbw-auto-parts-inquiry' ) ),
					'intro' => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-auto-parts-inquiry' ), 'default' => __( 'Tell us which part you need. We check price and availability and send you a quotation.', 'wbw-auto-parts-inquiry' ) ),
					'hide'  => array( 'type' => 'checks', 'label' => __( 'Fields to leave out', 'wbw-auto-parts-inquiry' ), 'options' => array( 'oem' => __( 'OEM part number', 'wbw-auto-parts-inquiry' ), 'vin' => __( 'VIN', 'wbw-auto-parts-inquiry' ), 'message' => __( 'Additional requirements', 'wbw-auto-parts-inquiry' ), 'files' => __( 'Files', 'wbw-auto-parts-inquiry' ) ) ),
					'phone' => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-auto-parts-inquiry' ), 'text' => __( 'Customers must enter a phone number', 'wbw-auto-parts-inquiry' ), 'default' => 0 ),
				) + WBWPI_Kit::currency_fields( '2' ),
			),
			'mail'  => array(
				'label'  => __( 'E-mail and privacy', 'wbw-auto-parts-inquiry' ),
				'fields' => WBWPI_Kit::mail_fields( __( 'Thank you. We received your inquiry and will send you a quotation.', 'wbw-auto-parts-inquiry' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-auto-parts-inquiry' ), 'default' => __( 'We use your details and files only to answer this inquiry. Only our team can see them.', 'wbw-auto-parts-inquiry' ) ),
				),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_auto_parts_inquiry' => array(
				'title'    => __( 'WBW Auto Parts Inquiry', 'wbw-auto-parts-inquiry' ),
				'about'    => __( 'A form for customers who need a car part.', 'wbw-auto-parts-inquiry' ),
				'icon'     => 'admin-tools',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_auto_parts_inquiry part="Brake pads, front" oem="ABC-123"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-auto-parts-inquiry' ), __( 'Type none to hide it.', 'wbw-auto-parts-inquiry' ) ),
					'part'  => array( __( 'Part name', 'wbw-auto-parts-inquiry' ), __( 'Filled in already.', 'wbw-auto-parts-inquiry' ) ),
					'oem'   => array( __( 'OEM part number', 'wbw-auto-parts-inquiry' ), __( 'Filled in already.', 'wbw-auto-parts-inquiry' ) ),
					'car'   => array( __( 'Vehicle make and model', 'wbw-auto-parts-inquiry' ), __( 'Filled in already.', 'wbw-auto-parts-inquiry' ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-auto-parts-inquiry' ),
				'fields' => array_diff_key( self::asked(), array_flip( (array) WBWPI_Kit::opt( 'hide' ) ) ) + self::person(),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	private static function person() {
		$p                    = WBWPI_Forms::person( (bool) WBWPI_Kit::opt( 'phone' ) );
		$p['name']['heading'] = __( 'Your details', 'wbw-auto-parts-inquiry' );
		return $p;
	}

	public static function show( $atts ) {
		$atts   = (array) $atts;
		$values = array();
		// A link such as /parts/?part=Mirror&oem=123 fills in the form too.
		foreach ( array( 'part', 'oem', 'car' ) as $key ) {
			$v              = isset( $atts[ $key ] ) && '' !== $atts[ $key ] ? (string) $atts[ $key ] : WBWPI_Kit::get( 'wbwpi_' . $key );
			$values[ $key ] = mb_substr( $v, 0, 120 );
		}
		$intro   = (string) WBWPI_Kit::opt( 'intro' );
		$privacy = (string) WBWPI_Kit::opt( 'privacy' );
		return WBWPI_Kit::open( 'wbwpi-ask' ) . WBWPI_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWPI_Kit::opt( 'title' ) )
			. ( '' !== $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' )
			. WBWPI_Forms::render( 'inquiry', array_filter( $values, 'strlen' ), array(), array( 'more' => WBWPI_Kit::whatsapp( __( 'Hello, I need a car part.', 'wbw-auto-parts-inquiry' ) ), 'after' => '' !== $privacy ? '<p class="wbwpi-note">' . esc_html( $privacy ) . '</p>' : '' ) )
			. WBWPI_Kit::close();
	}

	/** What the customer sees again in e-mails. */
	private static function rows( $id ) {
		return WBWPI_Records::rows( $id, array( 'part', 'oem', 'quantity', 'car', 'year', 'vin', 'message', 'name', 'email', 'phone' ) );
	}

	public static function inquire( $v ) {
		$id = WBWPI_Records::add( self::INQUIRY, array( 'status' => 'new' ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwpi', __( 'Your inquiry could not be saved. Please call us.', 'wbw-auto-parts-inquiry' ) );
		}
		$rows = self::rows( $id );
		$n    = isset( $v['files'] ) ? count( $v['files'] ) : 0;
		if ( $n ) {
			$rows[ __( 'Files', 'wbw-auto-parts-inquiry' ) ] = (string) $n;
		}
		/* translators: %s: name of the part */
		WBWPI_Forms::announce( $id, sprintf( __( 'Parts inquiry: %s', 'wbw-auto-parts-inquiry' ), $v['part'] ), $rows, $v['email'], sprintf( __( 'Your inquiry: %s', 'wbw-auto-parts-inquiry' ), $v['part'] ), WBWPI_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWPI_Kit::opt( 'thanks' ) );
	}

	/** Sends the quotation when the box is ticked. */
	public static function saved( $id, $type, $v ) {
		/* translators: %s: name of the part */
		return WBWPI_Forms::answer( $id, $v, sprintf( __( 'Your quotation: %s', 'wbw-auto-parts-inquiry' ), $v['part'] ), WBWPI_Records::rows( $id, array( 'part', 'oem', 'quantity', 'car', 'year', 'price', 'delivery', 'valid' ) ) );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-auto-parts-inquiry' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-auto-parts-inquiry' ) ),
			array( __( 'Add the form', 'wbw-auto-parts-inquiry' ), __( 'Add the “WBW Auto Parts Inquiry” block or the shortcode to a page.', 'wbw-auto-parts-inquiry' ) ),
			array( __( 'Link from a product', 'wbw-auto-parts-inquiry' ), __( 'Add ?wbwpi_part=Mirror&wbwpi_oem=123 to the address of that page to fill in the part.', 'wbw-auto-parts-inquiry' ) ),
			array( __( 'Send a quotation', 'wbw-auto-parts-inquiry' ), __( 'Open the inquiry, enter price, delivery time and your answer, tick “E-mail this answer” and save.', 'wbw-auto-parts-inquiry' ) ),
			array( __( 'Search and export', 'wbw-auto-parts-inquiry' ), __( 'Search the list by name, part number or VIN, filter by status, and use the CSV button for a spreadsheet.', 'wbw-auto-parts-inquiry' ) ),
		);
	}
}
