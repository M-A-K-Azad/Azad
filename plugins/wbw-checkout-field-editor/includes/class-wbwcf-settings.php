<?php
/**
 * WooCommerce → Checkout Fields: the editor, the settings, export, import and help.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Settings {

	const PAGE  = 'wbwcf-settings';
	const GROUP = 'wbwcf_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'reset', 'export', 'import', 'full' ) as $do ) {
			add_action( 'admin_post_wbwcf_' . $do, array( __CLASS__, $do ) );
		}
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCF_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Checkout Field Editor', 'wbw-checkout-field-editor' ), __( 'Checkout Fields', 'wbw-checkout-field-editor' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Edit fields', 'wbw-checkout-field-editor' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWCF_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWCF_Options', 'sanitize' ) ) );
		register_setting( self::GROUP, WBWCF_Fields::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWCF_Fields', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function tabs() {
		return array(
			'fields'   => __( 'Fields', 'wbw-checkout-field-editor' ),
			'settings' => __( 'Settings', 'wbw-checkout-field-editor' ),
			'style'    => __( 'Style', 'wbw-checkout-field-editor' ),
			'tools'    => __( 'Tools', 'wbw-checkout-field-editor' ),
			'how-to'   => __( 'How to use', 'wbw-checkout-field-editor' ),
		);
	}

	/* ------------------------------------------------------------ actions */

	private static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-checkout-field-editor' ), 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( $note, $tab = 'tools' ) {
		wp_safe_redirect( self::url( array( 'wbwcf_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwcf_reset' );
		delete_option( WBWCF_Options::OPTION );
		delete_option( WBWCF_Fields::OPTION );
		self::back( 'reset', 'fields' );
	}

	/** One click from the notice about the checkout block. */
	public static function full() {
		self::check( 'wbwcf_full' );
		update_option( WBWCF_Options::OPTION, WBWCF_Options::sanitize( array( 'full' => 1 ) + WBWCF_Options::all() ) );
		self::back( 'full', 'fields' );
	}

	public static function export() {
		self::check( 'wbwcf_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-checkout-fields-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWCF_SLUG, 'version' => WBWCF_VERSION, 'options' => WBWCF_Options::all(), 'fields' => WBWCF_Fields::all() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwcf_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < 2 * MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['fields'] ) || WBWCF_SLUG !== $data['plugin'] || ! is_array( $data['fields'] ) ) {
			self::back( 'bad' );
		}
		if ( isset( $data['options'] ) && is_array( $data['options'] ) ) {
			update_option( WBWCF_Options::OPTION, WBWCF_Options::sanitize( $data['options'] + WBWCF_Options::all() ) );
		}
		update_option( WBWCF_Fields::OPTION, WBWCF_Fields::sanitize( $data['fields'] ) );
		self::back( 'imported', 'fields' );
	}

	/* ------------------------------------------------------------ the editor's data */

	private static function choices() {
		$cats = array();
		$list = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 2000 ) );
		foreach ( is_array( $list ) ? $list : array() as $t ) {
			$cats[] = array( (string) $t->term_id, $t->name . ( $t->parent ? ' (' . implode( ' › ', array_reverse( array_map( static function ( $id ) {
				return get_term( $id )->name;
			}, get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) ) ) ) . ')' : '' ) );
		}
		$ship = array();
		foreach ( WC()->shipping()->get_shipping_methods() as $id => $m ) {
			$ship[] = array( $id, $m->get_method_title() );
		}
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			foreach ( $z['shipping_methods'] as $m ) {
				$ship[] = array( $m->id . ':' . $m->instance_id, $m->get_title() . ' (' . $z['zone_name'] . ')' );
			}
		}
		foreach ( ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods() as $m ) {
			$ship[] = array( $m->id . ':' . $m->instance_id, $m->get_title() );
		}
		$pay = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $g ) {
			if ( 'yes' === $g->enabled ) {
				$pay[] = array( $g->id, wp_strip_all_tags( $g->get_title() ? $g->get_title() : $g->get_method_title() ) );
			}
		}
		$land = array();
		foreach ( WC()->countries->get_countries() as $k => $n ) {
			$land[] = array( $k, html_entity_decode( $n, ENT_QUOTES, 'UTF-8' ) );
		}
		$role = array( array( 'guest', __( 'Guest (not logged in)', 'wbw-checkout-field-editor' ) ) );
		foreach ( wp_roles()->get_names() as $k => $n ) {
			$role[] = array( $k, translate_user_role( $n ) );
		}
		return array( 'category' => $cats, 'shipping' => $ship, 'payment' => $pay, 'country' => $land, 'role' => $role );
	}

	private static function data() {
		$secs  = WBWCF_Fields::all();
		$names = array();
		$core  = array();
		foreach ( $secs as $s ) {
			foreach ( array_merge( array( $s ), $s['fields'] ) as $x ) {
				foreach ( $x['cond']['rules'] as $r ) {
					if ( 'product' === $r['s'] ) {
						foreach ( array_filter( array_map( 'absint', explode( ',', $r['v'] ) ) ) as $id ) {
							$p            = wc_get_product( $id );
							$names[ $id ] = $p ? wp_strip_all_tags( $p->get_formatted_name() ) : '#' . $id;
						}
					}
				}
			}
			foreach ( $s['core'] ? WBWCF_Fields::core( $s['id'] ) : array() as $id => $f ) {
				$core[ $id ] = array( isset( $f['label'] ) ? wp_strip_all_tags( $f['label'] ) : $id, isset( $f['placeholder'] ) ? $f['placeholder'] : '', empty( $f['required'] ) ? 0 : 1 );
			}
		}
		return array(
			'secs'   => $secs,
			'core'   => $core,
			'std'    => array( 'billing' => __( 'Billing details', 'wbw-checkout-field-editor' ), 'shipping' => __( 'Ship to a different address?', 'wbw-checkout-field-editor' ), 'order' => __( 'Additional information', 'wbw-checkout-field-editor' ) ),
			'blank'  => WBWCF_Fields::blank(),
			'types'  => WBWCF_Fields::types(),
			'places' => array_map(
				static function ( $p ) {
					return $p[1];
				},
				WBWCF_Fields::places()
			),
			'pick'   => self::choices(),
			'names'  => (object) $names,
			'ext'    => implode( ', ', WBWCF_Files::allowed() ),
			'block'  => WBWCF_Block::used() && ! WBWCF_Options::get( 'full' ) ? 1 : 0,
			'cur'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'days'   => array_values( $GLOBALS['wp_locale']->weekday ),
			't'      => self::texts(),
		);
	}

	private static function texts() {
		return array(
			'add'      => __( 'Add a field', 'wbw-checkout-field-editor' ),
			'addsec'   => __( 'Add a section', 'wbw-checkout-field-editor' ),
			'newsec'   => __( 'New section', 'wbw-checkout-field-editor' ),
			'g_text'   => __( 'Typing', 'wbw-checkout-field-editor' ),
			'g_choice' => __( 'Choosing', 'wbw-checkout-field-editor' ),
			'g_more'   => __( 'Special', 'wbw-checkout-field-editor' ),
			'g_show'   => __( 'Only to read', 'wbw-checkout-field-editor' ),
			'none'     => __( 'Click a field to change it, or add a new one.', 'wbw-checkout-field-editor' ),
			'empty'    => __( 'No fields yet.', 'wbw-checkout-field-editor' ),
			'drag'     => __( 'Drag to move', 'wbw-checkout-field-editor' ),
			'up'       => __( 'Move up', 'wbw-checkout-field-editor' ),
			'down'     => __( 'Move down', 'wbw-checkout-field-editor' ),
			'copy'     => __( 'Copy', 'wbw-checkout-field-editor' ),
			'copied'   => __( 'copy', 'wbw-checkout-field-editor' ),
			'del'      => __( 'Delete', 'wbw-checkout-field-editor' ),
			'delf'     => __( 'Delete this field? Answers in earlier orders are kept.', 'wbw-checkout-field-editor' ),
			'dels'     => __( 'Delete this section with all its fields? Answers in earlier orders are kept.', 'wbw-checkout-field-editor' ),
			'onoff'    => __( 'Show at the checkout', 'wbw-checkout-field-editor' ),
			'edit'     => __( 'Edit section', 'wbw-checkout-field-editor' ),
			'wc'       => __( 'WooCommerce', 'wbw-checkout-field-editor' ),
			'cond'     => __( 'Condition', 'wbw-checkout-field-editor' ),
			'price'    => __( 'Price', 'wbw-checkout-field-editor' ),
			'noblock'  => __( 'Not in the checkout block', 'wbw-checkout-field-editor' ),
			'basic'    => __( 'Field', 'wbw-checkout-field-editor' ),
			'type'     => __( 'Kind of field', 'wbw-checkout-field-editor' ),
			'label'    => __( 'Label', 'wbw-checkout-field-editor' ),
			'labelh'   => __( 'Links are possible: <a href="…">terms</a>', 'wbw-checkout-field-editor' ),
			'text'     => __( 'Text', 'wbw-checkout-field-editor' ),
			'htext'    => __( 'Text below the heading', 'wbw-checkout-field-editor' ),
			'ph'       => __( 'Example text in the empty field', 'wbw-checkout-field-editor' ),
			'phs'      => __( 'First line of the drop-down', 'wbw-checkout-field-editor' ),
			'phf'      => __( 'Text of the upload box', 'wbw-checkout-field-editor' ),
			'help'     => __( 'Help below the field', 'wbw-checkout-field-editor' ),
			'def'      => __( 'Already filled in with', 'wbw-checkout-field-editor' ),
			'defd'     => __( 'A date, or +2 for the day after tomorrow', 'wbw-checkout-field-editor' ),
			'defc'     => __( 'The text of a choice; several with commas', 'wbw-checkout-field-editor' ),
			'defh'     => __( 'Value', 'wbw-checkout-field-editor' ),
			'ticked'   => __( 'Ticked from the start', 'wbw-checkout-field-editor' ),
			'req'      => __( 'Must be filled in', 'wbw-checkout-field-editor' ),
			'auto'     => __( 'As WooCommerce does it for each country', 'wbw-checkout-field-editor' ),
			'yes'      => __( 'Yes', 'wbw-checkout-field-editor' ),
			'no'       => __( 'No', 'wbw-checkout-field-editor' ),
			'width'    => __( 'Width', 'wbw-checkout-field-editor' ),
			'full'     => __( 'Whole row', 'wbw-checkout-field-editor' ),
			'first'    => __( 'Left half', 'wbw-checkout-field-editor' ),
			'last'     => __( 'Right half', 'wbw-checkout-field-editor' ),
			'opts'     => __( 'Choices', 'wbw-checkout-field-editor' ),
			'optl'     => __( 'Text', 'wbw-checkout-field-editor' ),
			'optp'     => __( 'Extra price', 'wbw-checkout-field-editor' ),
			'addopt'   => __( 'Add a choice', 'wbw-checkout-field-editor' ),
			'bulk'     => __( 'Paste a list', 'wbw-checkout-field-editor' ),
			'bulkh'    => __( 'One choice per line. An extra price goes behind a |, for example: Express | 12.50', 'wbw-checkout-field-editor' ),
			'bulkgo'   => __( 'Add these choices', 'wbw-checkout-field-editor' ),
			'opth'     => __( 'Prices: 5 adds, -5 is a discount, 10% is a part of the products in the cart.', 'wbw-checkout-field-editor' ),
			'view'     => __( 'Look', 'wbw-checkout-field-editor' ),
			'v_list'   => __( 'List', 'wbw-checkout-field-editor' ),
			'v_pills'  => __( 'Buttons', 'wbw-checkout-field-editor' ),
			'pr'       => __( 'Extra price', 'wbw-checkout-field-editor' ),
			'prt'      => __( 'When it is filled in', 'wbw-checkout-field-editor' ),
			'p_none'   => __( 'No extra price', 'wbw-checkout-field-editor' ),
			'p_fixed'  => __( 'Add an amount', 'wbw-checkout-field-editor' ),
			'p_perc'   => __( 'Add a percentage of the products', 'wbw-checkout-field-editor' ),
			'p_each'   => __( 'Amount × the number entered', 'wbw-checkout-field-editor' ),
			'p_eachc'  => __( 'Amount × the number of choices', 'wbw-checkout-field-editor' ),
			'p_a'      => __( 'Amount', 'wbw-checkout-field-editor' ),
			'p_neg'    => __( 'With a minus it is a discount.', 'wbw-checkout-field-editor' ),
			'p_name'   => __( 'Name in the order', 'wbw-checkout-field-editor' ),
			'p_tax'    => __( 'Tax is added to it', 'wbw-checkout-field-editor' ),
			'val'      => __( 'Checks', 'wbw-checkout-field-editor' ),
			'rule'     => __( 'Allowed', 'wbw-checkout-field-editor' ),
			'r_none'   => __( 'Everything', 'wbw-checkout-field-editor' ),
			'r_let'    => __( 'Only letters', 'wbw-checkout-field-editor' ),
			'r_dig'    => __( 'Only digits', 'wbw-checkout-field-editor' ),
			'r_aln'    => __( 'Only letters and digits', 'wbw-checkout-field-editor' ),
			'r_mail'   => __( 'An email address', 'wbw-checkout-field-editor' ),
			'r_tel'    => __( 'A phone number', 'wbw-checkout-field-editor' ),
			'r_url'    => __( 'A web address', 'wbw-checkout-field-editor' ),
			'r_post'   => __( 'A postcode of the chosen country', 'wbw-checkout-field-editor' ),
			'r_re'     => __( 'My own pattern', 'wbw-checkout-field-editor' ),
			're'       => __( 'Pattern (regular expression)', 'wbw-checkout-field-editor' ),
			'rebad'    => __( 'This pattern does not work.', 'wbw-checkout-field-editor' ),
			'msg'      => __( 'Message when it is wrong', 'wbw-checkout-field-editor' ),
			'len0'     => __( 'Fewest characters', 'wbw-checkout-field-editor' ),
			'len1'     => __( 'Most characters', 'wbw-checkout-field-editor' ),
			'num0'     => __( 'Lowest number', 'wbw-checkout-field-editor' ),
			'num1'     => __( 'Highest number', 'wbw-checkout-field-editor' ),
			'cnt0'     => __( 'Fewest choices', 'wbw-checkout-field-editor' ),
			'cnt1'     => __( 'Most choices', 'wbw-checkout-field-editor' ),
			'tim0'     => __( 'Earliest time', 'wbw-checkout-field-editor' ),
			'tim1'     => __( 'Latest time', 'wbw-checkout-field-editor' ),
			'date'     => __( 'Possible days', 'wbw-checkout-field-editor' ),
			'd_from'   => __( 'Earliest: days from today', 'wbw-checkout-field-editor' ),
			'd_to'     => __( 'Latest: days from today', 'wbw-checkout-field-editor' ),
			'd_cut'    => __( 'One day later after this time', 'wbw-checkout-field-editor' ),
			'd_days'   => __( 'Not possible on', 'wbw-checkout-field-editor' ),
			'd_off'    => __( 'Days off', 'wbw-checkout-field-editor' ),
			'd_offh'   => __( '2027-04-05 for one day, 12-25 for every year; with commas between them', 'wbw-checkout-field-editor' ),
			'file'     => __( 'Files', 'wbw-checkout-field-editor' ),
			'f_ext'    => __( 'Allowed types', 'wbw-checkout-field-editor' ),
			'f_exth'   => __( 'Possible:', 'wbw-checkout-field-editor' ),
			'f_mb'     => __( 'Largest file (MB)', 'wbw-checkout-field-editor' ),
			'f_max'    => __( 'How many files', 'wbw-checkout-field-editor' ),
			'cset'     => __( 'Conditions', 'wbw-checkout-field-editor' ),
			'c_show'   => __( 'Show it when', 'wbw-checkout-field-editor' ),
			'c_hide'   => __( 'Hide it when', 'wbw-checkout-field-editor' ),
			'c_all'    => __( 'all of these are true', 'wbw-checkout-field-editor' ),
			'c_any'    => __( 'one of these is true', 'wbw-checkout-field-editor' ),
			'c_add'    => __( 'Add a condition', 'wbw-checkout-field-editor' ),
			'c_none'   => __( 'Always shown. Add a condition to show it only for some orders.', 'wbw-checkout-field-editor' ),
			'c_hid'    => __( 'A hidden field is never required and adds no price.', 'wbw-checkout-field-editor' ),
			's_total'  => __( 'Price of the products', 'wbw-checkout-field-editor' ),
			's_qty'    => __( 'Number of items', 'wbw-checkout-field-editor' ),
			's_prod'   => __( 'Product in the cart', 'wbw-checkout-field-editor' ),
			's_cat'    => __( 'Category in the cart', 'wbw-checkout-field-editor' ),
			's_ship'   => __( 'Shipping method', 'wbw-checkout-field-editor' ),
			's_pay'    => __( 'Payment method', 'wbw-checkout-field-editor' ),
			's_land'   => __( 'Country of delivery', 'wbw-checkout-field-editor' ),
			's_role'   => __( 'Role of the customer', 'wbw-checkout-field-editor' ),
			's_coup'   => __( 'Coupon code', 'wbw-checkout-field-editor' ),
			's_order'  => __( 'Order', 'wbw-checkout-field-editor' ),
			's_field'  => __( 'Answer in the field', 'wbw-checkout-field-editor' ),
			'o_is'     => __( 'is', 'wbw-checkout-field-editor' ),
			'o_not'    => __( 'is not', 'wbw-checkout-field-editor' ),
			'o_has'    => __( 'contains', 'wbw-checkout-field-editor' ),
			'o_ge'     => __( 'is at least', 'wbw-checkout-field-editor' ),
			'o_le'     => __( 'is at most', 'wbw-checkout-field-editor' ),
			'o_empty'  => __( 'is empty', 'wbw-checkout-field-editor' ),
			'o_filled' => __( 'is filled in', 'wbw-checkout-field-editor' ),
			'pickp'    => __( 'Type to search products', 'wbw-checkout-field-editor' ),
			'choose'   => __( 'Choose', 'wbw-checkout-field-editor' ),
			'showin'   => __( 'Where the answer appears', 'wbw-checkout-field-editor' ),
			'w_email'  => __( 'In emails about the order', 'wbw-checkout-field-editor' ),
			'w_order'  => __( 'On the “Thank you” page and in My account', 'wbw-checkout-field-editor' ),
			'w_list'   => __( 'As a column in the list of orders', 'wbw-checkout-field-editor' ),
			'w_admin'  => __( 'You always see it in the order itself.', 'wbw-checkout-field-editor' ),
			'more'     => __( 'More', 'wbw-checkout-field-editor' ),
			'keep'     => __( 'Fill in the last answer of logged-in customers', 'wbw-checkout-field-editor' ),
			'cls'      => __( 'CSS class', 'wbw-checkout-field-editor' ),
			'id'       => __( 'Name for exports and code', 'wbw-checkout-field-editor' ),
			'sec'      => __( 'Section', 'wbw-checkout-field-editor' ),
			'stitle'   => __( 'Heading', 'wbw-checkout-field-editor' ),
			'stext'    => __( 'Text below the heading', 'wbw-checkout-field-editor' ),
			'splace'   => __( 'Place in the checkout', 'wbw-checkout-field-editor' ),
			'nomail'   => __( 'Without an email address, customers get no order emails and some payment methods do not work.', 'wbw-checkout-field-editor' ),
			'noland'   => __( 'All orders then count as from the country of your store, also for shipping and taxes.', 'wbw-checkout-field-editor' ),
			'nolabel'  => __( 'Please give this field a label.', 'wbw-checkout-field-editor' ),
			'noopts'   => __( 'Please add at least one choice.', 'wbw-checkout-field-editor' ),
			'leave'    => __( 'You have changes that are not saved.', 'wbw-checkout-field-editor' ),
			'reset'    => __( 'Put all fields and settings back to those of WooCommerce? Your own fields are deleted; answers in orders are kept.', 'wbw-checkout-field-editor' ),
		);
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwcf-admin', WBWCF_URL . 'assets/admin.css', array(), WBWCF_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'wbwcf-admin', WBWCF_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wc-enhanced-select' ), WBWCF_VERSION, true );
		wp_add_inline_script( 'wbwcf-admin', 'window.WBWCF_ADMIN=' . wp_json_encode( self::data(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/* ------------------------------------------------------------ the page */

	private static function field( $key, $f, $now ) {
		$name  = WBWCF_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwcf_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwcf-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		$html = '<tr' . ( 'style' === $f[0] && ! in_array( $key, array( 'look', 'accent' ), true ) ? ' class="wbwcf-own"' : '' ) . '><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[3] ) . '</label></th><td>';
		if ( 'select' === $f[1] ) {
			$html .= '<select' . $data . '>';
			foreach ( $extra['choices'] as $v => $label ) {
				$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select>';
		} elseif ( 'number' === $f[1] ) {
			$html .= '<input type="number" class="small-text" min="' . (int) $extra['min'] . '" max="' . (int) $extra['max'] . '" value="' . (int) $now . '"' . $data . '>';
		} elseif ( 'color' === $f[1] ) {
			$html .= '<input type="text" class="wbwcf-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} else {
			$html .= '<input type="text" class="regular-text" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( $extra['hint'] ) . '"' . $data . '>';
		}
		return $html . $help . '</td></tr>';
	}

	private static function button( $do, $text, $class = 'button' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="wbwcf-do-' . esc_attr( $do ) . '"><input type="hidden" name="action" value="wbwcf_' . esc_attr( $do ) . '">';
		wp_nonce_field( 'wbwcf_' . $do );
		echo '<button class="' . esc_attr( $class ) . '">' . esc_html( $text ) . '</button></form>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWCF_Options::all();
		$note  = isset( $_GET['wbwcf_note'] ) ? sanitize_key( $_GET['wbwcf_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All fields are back to those of WooCommerce.', 'wbw-checkout-field-editor' ) ),
			'imported' => array( 'success', __( 'The fields and settings were imported.', 'wbw-checkout-field-editor' ) ),
			'full'     => array( 'success', __( 'Your checkout now shows the classic form, where all features work. You can turn this off on the Settings tab.', 'wbw-checkout-field-editor' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Checkout Field Editor. Nothing was changed.', 'wbw-checkout-field-editor' ) ),
		);
		$saved = isset( $_GET['settings-updated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap wbwcf-admin">
			<hr class="wp-header-end">
			<div class="wbwcf-hero">
				<div class="wbwcf-logo">WBW</div>
				<div class="wbwcf-hero-t">
					<h1><?php esc_html_e( 'WBW Checkout Field Editor', 'wbw-checkout-field-editor' ); ?> <span class="wbwcf-ver">v<?php echo esc_html( WBWCF_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Ask at the checkout exactly what you need to know.', 'wbw-checkout-field-editor' ); ?></p>
				</div>
				<a class="wbwcf-pill" href="<?php echo esc_url( wc_get_checkout_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the checkout', 'wbw-checkout-field-editor' ); ?></a>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwcf-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-checkout-field-editor' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! $saved ) : ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<?php if ( WBWCF_Block::used() && ! $o['full'] ) : ?>
				<div class="wbwcf-block">
					<div><strong><?php esc_html_e( 'Your checkout page uses the newer checkout block.', 'wbw-checkout-field-editor' ); ?></strong>
					<p><?php esc_html_e( 'The block shows simple fields only: text, email, phone, number, web address, drop-down and tick box, without conditions, prices and own sections. For everything else, show the classic form instead. Your page is not changed, and you can go back at any time.', 'wbw-checkout-field-editor' ); ?></p></div>
					<?php self::button( 'full', __( 'Use the classic form', 'wbw-checkout-field-editor' ), 'button button-primary' ); ?>
				</div>
			<?php endif; ?>
			<nav class="wbwcf-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-checkout-field-editor' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwcf-body">
				<form method="post" action="options.php" id="wbwcf-form">
					<?php settings_fields( self::GROUP ); ?>
					<input type="hidden" name="<?php echo esc_attr( WBWCF_Fields::OPTION ); ?>" id="wbwcf-json" value="<?php echo esc_attr( wp_json_encode( WBWCF_Fields::all() ) ); ?>">
					<section data-panel="fields" class="wbwcf-editor">
						<div class="wbwcf-secs"><noscript><p><?php esc_html_e( 'Please allow JavaScript to edit the fields.', 'wbw-checkout-field-editor' ); ?></p></noscript></div>
						<aside class="wbwcf-side" aria-live="off"></aside>
					</section>
					<?php
					foreach ( array( 'settings', 'style', 'tools' ) as $tab ) {
						echo '<section data-panel="' . esc_attr( $tab ) . '" hidden><table class="form-table" role="presentation">';
						foreach ( WBWCF_Options::schema() as $key => $f ) {
							if ( $tab === $f[0] ) {
								echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
							}
						}
						echo '</table></section>';
					}
					?>
					<div class="wbwcf-save"><?php submit_button( __( 'Save changes', 'wbw-checkout-field-editor' ), 'primary large', 'submit', false ); ?><span class="wbwcf-dirty" role="status"></span></div>
				</form>
				<section data-panel="tools" class="wbwcf-tools" hidden>
					<h2><?php esc_html_e( 'Export and import', 'wbw-checkout-field-editor' ); ?></h2>
					<p><?php esc_html_e( 'All fields and settings as one file, for example for another store. An import replaces the fields you have now.', 'wbw-checkout-field-editor' ); ?></p>
					<?php self::button( 'export', __( 'Download export file', 'wbw-checkout-field-editor' ) ); ?>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwcf_import"><?php wp_nonce_field( 'wbwcf_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-checkout-field-editor' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-checkout-field-editor' ); ?></button></form>
					<h2><?php esc_html_e( 'Reset', 'wbw-checkout-field-editor' ); ?></h2>
					<?php self::button( 'reset', __( 'Reset all fields and settings', 'wbw-checkout-field-editor' ) ); ?>
				</section>
				<section data-panel="how-to" hidden><?php self::how_to(); ?></section>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Tidy up first', 'wbw-checkout-field-editor' ), __( 'On the Fields tab, turn off what you do not need, such as “Company name”. Click a field to change its label, or whether it must be filled in.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Add your own fields', 'wbw-checkout-field-editor' ), __( 'Click “Add a field” in a section and choose the kind, for example a date for the delivery. Drag fields into order; two halves share one row.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Make a section', 'wbw-checkout-field-editor' ), __( 'A section has its own heading and place, for example “Gift options” before the payment.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Set conditions', 'wbw-checkout-field-editor' ), __( 'Show a field only for some products, countries, shipping methods or answers, for example the gift text only when “This is a gift” is ticked.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Ask for a price', 'wbw-checkout-field-editor' ), __( 'A field or a choice can add an amount or a percentage, or give a discount. The total changes at once.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Read the answers', 'wbw-checkout-field-editor' ), __( 'You find them in the order, in the emails and, if you like, in the list of orders. In the order you can correct them.', 'wbw-checkout-field-editor' ) ),
			array( __( 'Renew your key', 'wbw-checkout-field-editor' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the checkout has the normal WooCommerce fields; your fields and all answers are kept.', 'wbw-checkout-field-editor' ) ),
		);
		echo '<ol class="wbwcf-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'For exports and code', 'wbw-checkout-field-editor' ) . '</h2><p>' . esc_html__( 'Each answer is saved in the order under the name you see at the end of the field’s settings, with _wbwcf_ in front. In a template:', 'wbw-checkout-field-editor' ) . '</p><pre>&lt;?php echo esc_html( wbwcf_get( $order, \'gift_text\' ) ); ?&gt;</pre><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-checkout-field-editor-plugin/">' . esc_html__( 'Full tutorial', 'wbw-checkout-field-editor' ) . '</a></p>';
	}
}
