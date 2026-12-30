<?php
/**
 * Inquiries about vehicles, and the leads that come from them.
 *
 * @package WBWLD
 */

defined( 'ABSPATH' ) || exit;

class WBWLD_Plugin {

	const LEAD = 'wbwld_lead';

	public static function menu() {
		return __( 'Vehicle Leads', 'wbw-vehicle-inquiry' );
	}

	public static function icon() {
		return 'dashicons-groups';
	}

	public static function about() {
		return __( 'Inquiry forms for your vehicles, and a list where your team follows them up.', 'wbw-vehicle-inquiry' );
	}

	public static function colours() {
		return array( '#1d4ed8', __( 'Dealer Blue', 'wbw-vehicle-inquiry' ) );
	}

	public static function init() {
		add_action( 'wbwld_cron', array( __CLASS__, 'remind' ) );
	}

	/* ------------------------------------------------------------ leads */

	private static function kinds() {
		return array(
			'price'        => __( 'Vehicle price', 'wbw-vehicle-inquiry' ),
			'availability' => __( 'Availability', 'wbw-vehicle-inquiry' ),
			'financing'    => __( 'Financing', 'wbw-vehicle-inquiry' ),
			'details'      => __( 'More details', 'wbw-vehicle-inquiry' ),
			'callback'     => __( 'Please call me back', 'wbw-vehicle-inquiry' ),
		);
	}

	/** The kinds that the owner offers. */
	private static function offered() {
		$on  = (array) WBWLD_Kit::opt( 'kinds' );
		$all = array_intersect_key( self::kinds(), array_flip( $on ) );
		return $all ? $all : self::kinds();
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::LEAD => array(
				'one'     => __( 'Lead', 'wbw-vehicle-inquiry' ),
				'many'    => __( 'Leads', 'wbw-vehicle-inquiry' ),
				'title'   => array( 'name', 'vehicle' ),
				'glue'    => ' – ',
				'add'     => true,
				'csv'     => 'export',
				'intro'   => __( 'Leads come from the form. You can also add one yourself, for example after a call.', 'wbw-vehicle-inquiry' ),
				'groups'  => array(
					'work'   => __( 'Your work', 'wbw-vehicle-inquiry' ),
					'asked'  => __( 'Inquiry', 'wbw-vehicle-inquiry' ),
					'person' => __( 'Customer', 'wbw-vehicle-inquiry' ),
					'answer' => __( 'Answer', 'wbw-vehicle-inquiry' ),
				),
				'columns' => array( 'due' => __( 'Follow-up', 'wbw-vehicle-inquiry' ) ),
				'fields'  => array(
					'status'  => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Lead status', 'wbw-vehicle-inquiry' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-vehicle-inquiry' ), 'answered' => __( 'Contacted', 'wbw-vehicle-inquiry' ), 'interested' => __( 'Interested', 'wbw-vehicle-inquiry' ), 'offer' => __( 'Offer made', 'wbw-vehicle-inquiry' ), 'won' => __( 'Sold', 'wbw-vehicle-inquiry' ), 'lost' => __( 'Not interested', 'wbw-vehicle-inquiry' ) ) ),
					'sales'   => array( 'group' => 'work', 'type' => 'user', 'label' => __( 'Salesperson', 'wbw-vehicle-inquiry' ), 'empty' => __( 'Nobody yet', 'wbw-vehicle-inquiry' ), 'column' => true, 'filter' => true, 'help' => __( 'Editors and administrators of this website.', 'wbw-vehicle-inquiry' ) ),
					'follow'  => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'Follow up on', 'wbw-vehicle-inquiry' ) ),
					'note'    => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Internal notes', 'wbw-vehicle-inquiry' ), 'help' => __( 'The customer does not see them.', 'wbw-vehicle-inquiry' ) ),
					'kind'    => array( 'group' => 'asked', 'type' => 'choice', 'label' => __( 'Inquiry about', 'wbw-vehicle-inquiry' ), 'column' => __( 'About', 'wbw-vehicle-inquiry' ), 'filter' => true, 'options' => self::kinds() ),
					'vehicle' => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-vehicle-inquiry' ), 'max' => 160 ),
					'stock'   => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Stock number', 'wbw-vehicle-inquiry' ), 'max' => 60 ),
					'when'    => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Good time to call', 'wbw-vehicle-inquiry' ), 'max' => 100 ),
					'down'    => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Down payment', 'wbw-vehicle-inquiry' ) ),
					'months'  => array( 'group' => 'asked', 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-vehicle-inquiry' ), 'unit' => __( 'months', 'wbw-vehicle-inquiry' ), 'max' => 240 ),
					'message' => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'Message', 'wbw-vehicle-inquiry' ) ),
					'page'    => array( 'group' => 'asked', 'type' => 'url', 'label' => __( 'Sent from this page', 'wbw-vehicle-inquiry' ) ),
					'name'    => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-vehicle-inquiry' ), 'required' => true ),
					'email'   => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-vehicle-inquiry' ) ),
					'phone'   => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-vehicle-inquiry' ), 'column' => true ),
				) + WBWLD_Forms::answer_fields(),
			),
		);
		return $types;
	}

	/** The follow-up date in the list, marked when it has come. */
	public static function column( $key, $id ) {
		$date = WBWLD_Records::get( $id, 'follow' );
		if ( '' === $date ) {
			return '—';
		}
		$open = ! in_array( WBWLD_Records::get( $id, 'status' ), array( 'won', 'lost' ), true );
		$days = WBWLD_Kit::days_to( $date );
		return esc_html( WBWLD_Kit::day( $date ) ) . ( $open && $days <= 0 ? '<br><strong style="color:#b32d2e">' . esc_html( 0 === $days ? __( 'Today', 'wbw-vehicle-inquiry' ) : __( 'Overdue', 'wbw-vehicle-inquiry' ) ) . '</strong>' : '' );
	}

	/** After saving in the dashboard: tell a new salesperson, and send the answer when asked to. */
	public static function saved( $id, $type, $v, $old ) {
		if ( '' !== (string) $v['sales'] && (string) $v['sales'] !== (string) $old['sales'] && (int) $v['sales'] !== get_current_user_id() && WBWLD_Kit::opt( 'tell_sales' ) ) {
			$user = get_userdata( (int) $v['sales'] );
			if ( $user ) {
				self::tell( $user->user_email, __( 'A lead for you: {name}', 'wbw-vehicle-inquiry' ), $id );
			}
		}
		if ( $v['follow'] !== $old['follow'] ) {
			delete_post_meta( $id, '_wbwld_told' );
		}
		/* translators: %s: vehicle */
		return WBWLD_Forms::answer( $id, $v, '' !== $v['vehicle'] ? sprintf( __( 'Your inquiry: %s', 'wbw-vehicle-inquiry' ), $v['vehicle'] ) : __( 'Your inquiry', 'wbw-vehicle-inquiry' ) );
	}

	private static function tell( $to, $subject, $id ) {
		$rows = WBWLD_Records::rows( $id, array( 'follow', 'kind', 'vehicle', 'stock', 'name', 'phone', 'email', 'when', 'message', 'note' ) );
		WBWLD_Kit::mail( $to, $subject, WBWLD_Kit::lines( $rows ) . "\n" . __( 'Open it:', 'wbw-vehicle-inquiry' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n\n{site}\n", array( 'name' => WBWLD_Kit::name( $id ) ) );
	}

	/** One e-mail to the salesperson on the follow-up day. */
	public static function remind() {
		if ( ! WBWLD_Kit::opt( 'remind' ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::LEAD,
				'post_status' => 'publish',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_wbwld_follow', 'value' => WBWLD_Kit::today(), 'compare' => '<=', 'type' => 'CHAR' ),
					array( 'key' => '_wbwld_told', 'compare' => 'NOT EXISTS' ),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_wbwld_told', WBWLD_Kit::today() );
			if ( in_array( WBWLD_Records::get( $id, 'status' ), array( 'won', 'lost' ), true ) ) {
				continue;
			}
			$user = get_userdata( (int) WBWLD_Records::get( $id, 'sales' ) );
			self::tell( $user ? $user->user_email : WBWLD_Kit::team(), __( 'Follow up today: {name}', 'wbw-vehicle-inquiry' ), $id );
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'form'  => array(
				'label'  => __( 'Form', 'wbw-vehicle-inquiry' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-inquiry' ), 'default' => __( 'Ask about this vehicle', 'wbw-vehicle-inquiry' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-inquiry' ) ),
					'kinds' => array( 'type' => 'checks', 'label' => __( 'Customers can ask for', 'wbw-vehicle-inquiry' ), 'options' => self::kinds(), 'default' => array_keys( self::kinds() ) ),
					'phone' => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-vehicle-inquiry' ), 'text' => __( 'Customers must always enter a phone number', 'wbw-vehicle-inquiry' ), 'default' => 0, 'help' => __( 'For a callback it is always needed.', 'wbw-vehicle-inquiry' ) ),
				) + WBWLD_Kit::currency_fields(),
			),
			'leads' => array(
				'label'  => __( 'Leads', 'wbw-vehicle-inquiry' ),
				'fields' => array(
					'tell_sales' => array( 'type' => 'check', 'label' => __( 'New salesperson', 'wbw-vehicle-inquiry' ), 'text' => __( 'Send an e-mail when a lead is given to somebody', 'wbw-vehicle-inquiry' ), 'default' => 1 ),
					'remind'     => array( 'type' => 'check', 'label' => __( 'Follow-up date', 'wbw-vehicle-inquiry' ), 'text' => __( 'Send the salesperson an e-mail on that day', 'wbw-vehicle-inquiry' ), 'default' => 1, 'help' => __( 'Without a salesperson, it goes to the addresses for new messages.', 'wbw-vehicle-inquiry' ) ),
				),
			),
			'mail'  => array(
				'label'  => __( 'E-mail and privacy', 'wbw-vehicle-inquiry' ),
				'fields' => WBWLD_Kit::mail_fields( __( 'Thank you. We received your inquiry and will answer soon.', 'wbw-vehicle-inquiry' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-vehicle-inquiry' ), 'default' => __( 'We use your details only to answer this inquiry. We do not send advertising.', 'wbw-vehicle-inquiry' ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------ the form */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_inquiry' => array(
				'title'    => __( 'WBW Vehicle Inquiry', 'wbw-vehicle-inquiry' ),
				'about'    => __( 'An inquiry form for a vehicle.', 'wbw-vehicle-inquiry' ),
				'icon'     => 'groups',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_inquiry vehicle="page"]', '[wbw_vehicle_inquiry vehicle="2022 Sample SUV" stock="A-104" kind="price" price="$24,900"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-vehicle-inquiry' ), __( 'Type none to hide it.', 'wbw-vehicle-inquiry' ) ),
					'vehicle' => array( __( 'Vehicle', 'wbw-vehicle-inquiry' ), __( 'Type page to use the title of the page. Empty: the customer types it.', 'wbw-vehicle-inquiry' ) ),
					'stock'   => array( __( 'Stock number', 'wbw-vehicle-inquiry' ), '' ),
					'price'   => array( __( 'Price', 'wbw-vehicle-inquiry' ), __( 'Only shown above the form.', 'wbw-vehicle-inquiry' ) ),
					'kind'    => array( __( 'Inquiry about', 'wbw-vehicle-inquiry' ), __( 'Chosen already.', 'wbw-vehicle-inquiry' ), self::kinds() ),
				),
			),
		);
	}

	public static function forms() {
		$fields = array(
			'kind'    => array( 'type' => 'choice', 'label' => __( 'I would like to know about', 'wbw-vehicle-inquiry' ), 'empty' => false, 'options' => self::offered(), 'required' => true, 'wide' => true ),
			'vehicle' => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-vehicle-inquiry' ), 'max' => 160, 'required' => true, 'wide' => true ),
		);
		if ( isset( self::offered()['financing'] ) ) {
			$fields['down']   = array( 'type' => 'money', 'label' => __( 'Down payment', 'wbw-vehicle-inquiry' ), 'help' => __( 'Optional, for financing.', 'wbw-vehicle-inquiry' ) );
			$fields['months'] = array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-vehicle-inquiry' ), 'unit' => __( 'months', 'wbw-vehicle-inquiry' ), 'max' => 240, 'help' => __( 'Optional, for financing.', 'wbw-vehicle-inquiry' ) );
		}
		$fields += WBWLD_Forms::person( (bool) WBWLD_Kit::opt( 'phone' ) );
		if ( isset( self::offered()['callback'] ) ) {
			$fields['when'] = array( 'type' => 'text', 'label' => __( 'Good time to call', 'wbw-vehicle-inquiry' ), 'max' => 100, 'help' => __( 'For a callback.', 'wbw-vehicle-inquiry' ) );
		}
		$fields['message'] = array( 'type' => 'area', 'label' => __( 'Your message', 'wbw-vehicle-inquiry' ), 'max' => 3000 );
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-vehicle-inquiry' ),
				'fields' => $fields,
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function check( $v ) {
		return 'callback' === $v['kind'] && '' === $v['phone'] ? array( 'phone' => __( 'We need your phone number to call you back.', 'wbw-vehicle-inquiry' ) ) : array();
	}

	public static function show( $atts ) {
		$atts    = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'vehicle' => '', 'stock' => '', 'price' => '', 'kind' => '' );
		$vehicle = trim( $atts['vehicle'] );
		if ( 'page' === strtolower( $vehicle ) ) {
			$vehicle = is_singular() && get_queried_object_id() ? WBWLD_Kit::name( get_queried_object_id() ) : '';
		}
		$vehicle = mb_substr( $vehicle, 0, 160 );
		$hidden  = array_filter( array( 'stock' => mb_substr( $atts['stock'], 0, 60 ) ), 'strlen' );
		$box     = '';
		if ( '' !== $vehicle ) {
			$hidden['vehicle'] = $vehicle;
			$box               = WBWLD_Kit::facts( array( __( 'Vehicle', 'wbw-vehicle-inquiry' ) => $vehicle, __( 'Stock number', 'wbw-vehicle-inquiry' ) => $atts['stock'], __( 'Price', 'wbw-vehicle-inquiry' ) => $atts['price'] ), 'is-box' );
		}
		/* translators: %s: vehicle */
		$ask     = '' !== $vehicle ? sprintf( __( 'Hello, I have a question about the %s.', 'wbw-vehicle-inquiry' ), $vehicle ) . ' ' . WBWLD_Kit::address() : __( 'Hello, I have a question about a vehicle.', 'wbw-vehicle-inquiry' );
		$privacy = (string) WBWLD_Kit::opt( 'privacy' );
		$offered = self::offered();
		return WBWLD_Kit::open( 'wbwld-ask' ) . WBWLD_Kit::title( $atts['title'], WBWLD_Kit::opt( 'title' ) ) . $box
			. WBWLD_Forms::render(
				'inquiry',
				array( 'kind' => isset( $offered[ $atts['kind'] ] ) ? $atts['kind'] : key( $offered ) ),
				$hidden,
				array(
					'skip'  => '' !== $vehicle ? array( 'vehicle' ) : array(),
					'more'  => WBWLD_Kit::whatsapp( $ask ),
					'after' => '' !== $privacy ? '<p class="wbwld-note">' . esc_html( $privacy ) . '</p>' : '',
				)
			)
			. WBWLD_Kit::close();
	}

	public static function inquire( $v, $raw ) {
		if ( 'financing' !== $v['kind'] ) {
			unset( $v['down'], $v['months'] );
		}
		if ( 'callback' !== $v['kind'] ) {
			unset( $v['when'] );
		}
		$t          = self::types()[ self::LEAD ]['fields'];
		$v['stock'] = WBWLD_Kit::clean( $t['stock'], isset( $raw['stock'] ) ? $raw['stock'] : '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked before this is called.
		$page       = isset( $_POST['wbwld_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwld_page'] ) ), '' ) : '';
		$id         = WBWLD_Records::add( self::LEAD, array( 'status' => 'new', 'page' => $page ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwld', __( 'Your inquiry could not be saved. Please call us.', 'wbw-vehicle-inquiry' ) );
		}
		$rows = WBWLD_Records::rows( $id, array( 'kind', 'vehicle', 'stock', 'down', 'months', 'message', 'name', 'email', 'phone', 'when' ) );
		/* translators: 1: kind of inquiry, 2: vehicle */
		WBWLD_Forms::announce( $id, sprintf( __( '%1$s: %2$s', 'wbw-vehicle-inquiry' ), WBWLD_Records::show( $id, 'kind' ), $v['vehicle'] ), $rows, $v['email'], sprintf( __( 'Your inquiry: %s', 'wbw-vehicle-inquiry' ), $v['vehicle'] ), WBWLD_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWLD_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'vehicle' => __( 'Sample vehicle', 'wbw-vehicle-inquiry' ), 'stock' => 'A-104' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-vehicle-inquiry' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-vehicle-inquiry' ) ),
			array( __( 'Add the form to a vehicle page', 'wbw-vehicle-inquiry' ), __( 'Add the block or the shortcode. With vehicle="page" the form uses the title of the page.', 'wbw-vehicle-inquiry' ) ),
			array( __( 'Work on a lead', 'wbw-vehicle-inquiry' ), __( 'Open it, set the status, choose a salesperson and a follow-up date, and write notes.', 'wbw-vehicle-inquiry' ) ),
			array( __( 'Answer', 'wbw-vehicle-inquiry' ), __( 'Write your answer in the lead, tick “E-mail this answer” and save.', 'wbw-vehicle-inquiry' ) ),
			array( __( 'Find and export', 'wbw-vehicle-inquiry' ), __( 'Filter by status, salesperson or kind of inquiry, search by name or vehicle, and use the CSV button for a spreadsheet.', 'wbw-vehicle-inquiry' ) ),
		);
	}
}
