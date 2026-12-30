<?php
/**
 * Inquiries about vehicles, and the leads that come from them.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const LEAD = 'wbwqq_lead';

	public static function menu() {
		return __( 'Vehicle Leads', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-groups';
	}

	public static function about() {
		return __( 'Inquiry forms for your vehicles, and a list where your team follows them up.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#1d4ed8', __( 'Dealer Blue', 'wbw-qq-slug' ) );
	}

	public static function init() {
		add_action( 'wbwqq_cron', array( __CLASS__, 'remind' ) );
	}

	/* ------------------------------------------------------------ leads */

	private static function kinds() {
		return array(
			'price'        => __( 'Vehicle price', 'wbw-qq-slug' ),
			'availability' => __( 'Availability', 'wbw-qq-slug' ),
			'financing'    => __( 'Financing', 'wbw-qq-slug' ),
			'details'      => __( 'More details', 'wbw-qq-slug' ),
			'callback'     => __( 'Please call me back', 'wbw-qq-slug' ),
		);
	}

	/** The kinds that the owner offers. */
	private static function offered() {
		$on  = (array) WBWQQ_Kit::opt( 'kinds' );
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
				'one'     => __( 'Lead', 'wbw-qq-slug' ),
				'many'    => __( 'Leads', 'wbw-qq-slug' ),
				'title'   => array( 'name', 'vehicle' ),
				'glue'    => ' – ',
				'add'     => true,
				'csv'     => 'export',
				'intro'   => __( 'Leads come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups'  => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'asked'  => __( 'Inquiry', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
					'answer' => __( 'Answer', 'wbw-qq-slug' ),
				),
				'columns' => array( 'due' => __( 'Follow-up', 'wbw-qq-slug' ) ),
				'fields'  => array(
					'status'  => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Lead status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'answered' => __( 'Contacted', 'wbw-qq-slug' ), 'interested' => __( 'Interested', 'wbw-qq-slug' ), 'offer' => __( 'Offer made', 'wbw-qq-slug' ), 'won' => __( 'Sold', 'wbw-qq-slug' ), 'lost' => __( 'Not interested', 'wbw-qq-slug' ) ) ),
					'sales'   => array( 'group' => 'work', 'type' => 'user', 'label' => __( 'Salesperson', 'wbw-qq-slug' ), 'empty' => __( 'Nobody yet', 'wbw-qq-slug' ), 'column' => true, 'filter' => true, 'help' => __( 'Editors and administrators of this website.', 'wbw-qq-slug' ) ),
					'follow'  => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'Follow up on', 'wbw-qq-slug' ) ),
					'note'    => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Internal notes', 'wbw-qq-slug' ), 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
					'kind'    => array( 'group' => 'asked', 'type' => 'choice', 'label' => __( 'Inquiry about', 'wbw-qq-slug' ), 'column' => __( 'About', 'wbw-qq-slug' ), 'filter' => true, 'options' => self::kinds() ),
					'vehicle' => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'max' => 160 ),
					'stock'   => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Stock number', 'wbw-qq-slug' ), 'max' => 60 ),
					'when'    => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Good time to call', 'wbw-qq-slug' ), 'max' => 100 ),
					'down'    => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Down payment', 'wbw-qq-slug' ) ),
					'months'  => array( 'group' => 'asked', 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-qq-slug' ), 'unit' => __( 'months', 'wbw-qq-slug' ), 'max' => 240 ),
					'message' => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'Message', 'wbw-qq-slug' ) ),
					'page'    => array( 'group' => 'asked', 'type' => 'url', 'label' => __( 'Sent from this page', 'wbw-qq-slug' ) ),
					'name'    => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true ),
					'email'   => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ) ),
					'phone'   => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
				) + WBWQQ_Forms::answer_fields(),
			),
		);
		return $types;
	}

	/** The follow-up date in the list, marked when it has come. */
	public static function column( $key, $id ) {
		$date = WBWQQ_Records::get( $id, 'follow' );
		if ( '' === $date ) {
			return '—';
		}
		$open = ! in_array( WBWQQ_Records::get( $id, 'status' ), array( 'won', 'lost' ), true );
		$days = WBWQQ_Kit::days_to( $date );
		return esc_html( WBWQQ_Kit::day( $date ) ) . ( $open && $days <= 0 ? '<br><strong style="color:#b32d2e">' . esc_html( 0 === $days ? __( 'Today', 'wbw-qq-slug' ) : __( 'Overdue', 'wbw-qq-slug' ) ) . '</strong>' : '' );
	}

	/** After saving in the dashboard: tell a new salesperson, and send the answer when asked to. */
	public static function saved( $id, $type, $v, $old ) {
		if ( '' !== (string) $v['sales'] && (string) $v['sales'] !== (string) $old['sales'] && (int) $v['sales'] !== get_current_user_id() && WBWQQ_Kit::opt( 'tell_sales' ) ) {
			$user = get_userdata( (int) $v['sales'] );
			if ( $user ) {
				self::tell( $user->user_email, __( 'A lead for you: {name}', 'wbw-qq-slug' ), $id );
			}
		}
		if ( $v['follow'] !== $old['follow'] ) {
			delete_post_meta( $id, '_wbwqq_told' );
		}
		/* translators: %s: vehicle */
		return WBWQQ_Forms::answer( $id, $v, '' !== $v['vehicle'] ? sprintf( __( 'Your inquiry: %s', 'wbw-qq-slug' ), $v['vehicle'] ) : __( 'Your inquiry', 'wbw-qq-slug' ) );
	}

	private static function tell( $to, $subject, $id ) {
		$rows = WBWQQ_Records::rows( $id, array( 'follow', 'kind', 'vehicle', 'stock', 'name', 'phone', 'email', 'when', 'message', 'note' ) );
		WBWQQ_Kit::mail( $to, $subject, WBWQQ_Kit::lines( $rows ) . "\n" . __( 'Open it:', 'wbw-qq-slug' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n\n{site}\n", array( 'name' => WBWQQ_Kit::name( $id ) ) );
	}

	/** One e-mail to the salesperson on the follow-up day. */
	public static function remind() {
		if ( ! WBWQQ_Kit::opt( 'remind' ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::LEAD,
				'post_status' => 'publish',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_wbwqq_follow', 'value' => WBWQQ_Kit::today(), 'compare' => '<=', 'type' => 'CHAR' ),
					array( 'key' => '_wbwqq_told', 'compare' => 'NOT EXISTS' ),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_wbwqq_told', WBWQQ_Kit::today() );
			if ( in_array( WBWQQ_Records::get( $id, 'status' ), array( 'won', 'lost' ), true ) ) {
				continue;
			}
			$user = get_userdata( (int) WBWQQ_Records::get( $id, 'sales' ) );
			self::tell( $user ? $user->user_email : WBWQQ_Kit::team(), __( 'Follow up today: {name}', 'wbw-qq-slug' ), $id );
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'form'  => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Ask about this vehicle', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'kinds' => array( 'type' => 'checks', 'label' => __( 'Customers can ask for', 'wbw-qq-slug' ), 'options' => self::kinds(), 'default' => array_keys( self::kinds() ) ),
					'phone' => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'text' => __( 'Customers must always enter a phone number', 'wbw-qq-slug' ), 'default' => 0, 'help' => __( 'For a callback it is always needed.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Kit::currency_fields(),
			),
			'leads' => array(
				'label'  => __( 'Leads', 'wbw-qq-slug' ),
				'fields' => array(
					'tell_sales' => array( 'type' => 'check', 'label' => __( 'New salesperson', 'wbw-qq-slug' ), 'text' => __( 'Send an e-mail when a lead is given to somebody', 'wbw-qq-slug' ), 'default' => 1 ),
					'remind'     => array( 'type' => 'check', 'label' => __( 'Follow-up date', 'wbw-qq-slug' ), 'text' => __( 'Send the salesperson an e-mail on that day', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'Without a salesperson, it goes to the addresses for new messages.', 'wbw-qq-slug' ) ),
				),
			),
			'mail'  => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you. We received your inquiry and will answer soon.', 'wbw-qq-slug' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-qq-slug' ), 'default' => __( 'We use your details only to answer this inquiry. We do not send advertising.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------ the form */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_inquiry' => array(
				'title'    => __( 'WBW Vehicle Inquiry', 'wbw-qq-slug' ),
				'about'    => __( 'An inquiry form for a vehicle.', 'wbw-qq-slug' ),
				'icon'     => 'groups',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_inquiry vehicle="page"]', '[wbw_vehicle_inquiry vehicle="2022 Sample SUV" stock="A-104" kind="price" price="$24,900"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'vehicle' => array( __( 'Vehicle', 'wbw-qq-slug' ), __( 'Type page to use the title of the page. Empty: the customer types it.', 'wbw-qq-slug' ) ),
					'stock'   => array( __( 'Stock number', 'wbw-qq-slug' ), '' ),
					'price'   => array( __( 'Price', 'wbw-qq-slug' ), __( 'Only shown above the form.', 'wbw-qq-slug' ) ),
					'kind'    => array( __( 'Inquiry about', 'wbw-qq-slug' ), __( 'Chosen already.', 'wbw-qq-slug' ), self::kinds() ),
				),
			),
		);
	}

	public static function forms() {
		$fields = array(
			'kind'    => array( 'type' => 'choice', 'label' => __( 'I would like to know about', 'wbw-qq-slug' ), 'empty' => false, 'options' => self::offered(), 'required' => true, 'wide' => true ),
			'vehicle' => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'max' => 160, 'required' => true, 'wide' => true ),
		);
		if ( isset( self::offered()['financing'] ) ) {
			$fields['down']   = array( 'type' => 'money', 'label' => __( 'Down payment', 'wbw-qq-slug' ), 'help' => __( 'Optional, for financing.', 'wbw-qq-slug' ) );
			$fields['months'] = array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-qq-slug' ), 'unit' => __( 'months', 'wbw-qq-slug' ), 'max' => 240, 'help' => __( 'Optional, for financing.', 'wbw-qq-slug' ) );
		}
		$fields += WBWQQ_Forms::person( (bool) WBWQQ_Kit::opt( 'phone' ) );
		if ( isset( self::offered()['callback'] ) ) {
			$fields['when'] = array( 'type' => 'text', 'label' => __( 'Good time to call', 'wbw-qq-slug' ), 'max' => 100, 'help' => __( 'For a callback.', 'wbw-qq-slug' ) );
		}
		$fields['message'] = array( 'type' => 'area', 'label' => __( 'Your message', 'wbw-qq-slug' ), 'max' => 3000 );
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-qq-slug' ),
				'fields' => $fields,
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function check( $v ) {
		return 'callback' === $v['kind'] && '' === $v['phone'] ? array( 'phone' => __( 'We need your phone number to call you back.', 'wbw-qq-slug' ) ) : array();
	}

	public static function show( $atts ) {
		$atts    = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'vehicle' => '', 'stock' => '', 'price' => '', 'kind' => '' );
		$vehicle = trim( $atts['vehicle'] );
		if ( 'page' === strtolower( $vehicle ) ) {
			$vehicle = is_singular() && get_queried_object_id() ? WBWQQ_Kit::name( get_queried_object_id() ) : '';
		}
		$vehicle = mb_substr( $vehicle, 0, 160 );
		$hidden  = array_filter( array( 'stock' => mb_substr( $atts['stock'], 0, 60 ) ), 'strlen' );
		$box     = '';
		if ( '' !== $vehicle ) {
			$hidden['vehicle'] = $vehicle;
			$box               = WBWQQ_Kit::facts( array( __( 'Vehicle', 'wbw-qq-slug' ) => $vehicle, __( 'Stock number', 'wbw-qq-slug' ) => $atts['stock'], __( 'Price', 'wbw-qq-slug' ) => $atts['price'] ), 'is-box' );
		}
		/* translators: %s: vehicle */
		$ask     = '' !== $vehicle ? sprintf( __( 'Hello, I have a question about the %s.', 'wbw-qq-slug' ), $vehicle ) . ' ' . WBWQQ_Kit::address() : __( 'Hello, I have a question about a vehicle.', 'wbw-qq-slug' );
		$privacy = (string) WBWQQ_Kit::opt( 'privacy' );
		$offered = self::offered();
		return WBWQQ_Kit::open( 'wbwqq-ask' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . $box
			. WBWQQ_Forms::render(
				'inquiry',
				array( 'kind' => isset( $offered[ $atts['kind'] ] ) ? $atts['kind'] : key( $offered ) ),
				$hidden,
				array(
					'skip'  => '' !== $vehicle ? array( 'vehicle' ) : array(),
					'more'  => WBWQQ_Kit::whatsapp( $ask ),
					'after' => '' !== $privacy ? '<p class="wbwqq-note">' . esc_html( $privacy ) . '</p>' : '',
				)
			)
			. WBWQQ_Kit::close();
	}

	public static function inquire( $v, $raw ) {
		if ( 'financing' !== $v['kind'] ) {
			unset( $v['down'], $v['months'] );
		}
		if ( 'callback' !== $v['kind'] ) {
			unset( $v['when'] );
		}
		$t          = self::types()[ self::LEAD ]['fields'];
		$v['stock'] = WBWQQ_Kit::clean( $t['stock'], isset( $raw['stock'] ) ? $raw['stock'] : '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked before this is called.
		$page       = isset( $_POST['wbwqq_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwqq_page'] ) ), '' ) : '';
		$id         = WBWQQ_Records::add( self::LEAD, array( 'status' => 'new', 'page' => $page ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your inquiry could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$rows = WBWQQ_Records::rows( $id, array( 'kind', 'vehicle', 'stock', 'down', 'months', 'message', 'name', 'email', 'phone', 'when' ) );
		/* translators: 1: kind of inquiry, 2: vehicle */
		WBWQQ_Forms::announce( $id, sprintf( __( '%1$s: %2$s', 'wbw-qq-slug' ), WBWQQ_Records::show( $id, 'kind' ), $v['vehicle'] ), $rows, $v['email'], sprintf( __( 'Your inquiry: %s', 'wbw-qq-slug' ), $v['vehicle'] ), WBWQQ_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'vehicle' => __( 'Sample vehicle', 'wbw-qq-slug' ), 'stock' => 'A-104' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-qq-slug' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a vehicle page', 'wbw-qq-slug' ), __( 'Add the block or the shortcode. With vehicle="page" the form uses the title of the page.', 'wbw-qq-slug' ) ),
			array( __( 'Work on a lead', 'wbw-qq-slug' ), __( 'Open it, set the status, choose a salesperson and a follow-up date, and write notes.', 'wbw-qq-slug' ) ),
			array( __( 'Answer', 'wbw-qq-slug' ), __( 'Write your answer in the lead, tick “E-mail this answer” and save.', 'wbw-qq-slug' ) ),
			array( __( 'Find and export', 'wbw-qq-slug' ), __( 'Filter by status, salesperson or kind of inquiry, search by name or vehicle, and use the CSV button for a spreadsheet.', 'wbw-qq-slug' ) ),
		);
	}
}
