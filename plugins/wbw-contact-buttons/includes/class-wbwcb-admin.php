<?php
/**
 * Contact Buttons settings: channels, look, where and when, call-backs, clicks and How to Use.
 *
 * @package WBWContactButtons
 */

defined( 'ABSPATH' ) || exit;

class WBWCB_Admin {

	const PAGE = 'wbwcb-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 28 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwcb_cb', array( __CLASS__, 'callback_action' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCB_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'manage_wbw_property_posts_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_wbw_property_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$open = count( wp_list_filter( (array) get_option( WBWCB_Core::CALLBACKS, array() ), array( 'done' => 0 ) ) );
		$name = __( 'Contact Buttons', 'wbw-contact-buttons' ) . ( $open ? ' <span class="awaiting-mod">' . (int) $open . '</span>' : '' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Real Estate Contact Buttons', 'wbw-contact-buttons' ), $name, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Real Estate Contact Buttons', 'wbw-contact-buttons' ), $name, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-contact-buttons' ) . '</a>' );
		return $links;
	}

	public static function column( $cols ) {
		$cols['wbwcb'] = __( 'Contact clicks', 'wbw-contact-buttons' );
		return $cols;
	}

	public static function column_value( $col, $id ) {
		if ( 'wbwcb' === $col ) {
			echo (int) get_post_meta( $id, '_wbwcb_clicks', true );
		}
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWCB_URL . 'assets/wbwre-admin.css', array(), WBWCB_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWCB_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWCB_VERSION, true );
		wp_add_inline_style(
			'wbwre-admin',
			'.wbwcb-ch{display:grid;grid-template-columns:28px 150px minmax(0,1fr);align-items:center;gap:10px;margin:0 0 10px}.wbwcb-ch .dot{width:28px;height:28px;border-radius:50%}.wbwcb-stat{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin:12px 0 18px}.wbwcb-stat div{padding:14px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwcb-stat strong{display:block;font-size:24px}.wbwcb-bars{display:flex;align-items:flex-end;gap:3px;height:120px;padding:10px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwcb-bars span{flex:1;min-height:2px;border-radius:3px 3px 0 0;background:#0e7c66}.wbwcb-cbs td,.wbwcb-cbs th{vertical-align:middle}.wbwcb-cbs tr.is-done{opacity:.55}'
		);
	}

	public static function register() {
		register_setting( 'wbwcb_group', WBWCB_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWCB_Core::defaults();
		$ch  = array_keys( WBWCB_Core::channels() );
		$on  = array();
		foreach ( $ch as $k ) {
			$on[ $k ] = empty( $in['on'][ $k ] ) ? 0 : 1;
		}
		$c    = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$time = static function ( $v, $def ) {
			return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v ) ? $v : $def;
		};
		$ids  = static function ( $v ) {
			return implode( ', ', array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $v ) ) ) );
		};
		return array(
			'on'          => $on,
			'whatsapp'    => sanitize_text_field( (string) ( $in['whatsapp'] ?? '' ) ),
			'phone'       => sanitize_text_field( (string) ( $in['phone'] ?? '' ) ),
			'email'       => sanitize_email( (string) ( $in['email'] ?? '' ) ),
			'messenger'   => sanitize_text_field( (string) ( $in['messenger'] ?? '' ) ),
			'telegram'    => sanitize_text_field( (string) ( $in['telegram'] ?? '' ) ),
			'wa_text'     => sanitize_textarea_field( (string) ( $in['wa_text'] ?? $d['wa_text'] ) ),
			'wa_property' => sanitize_textarea_field( (string) ( $in['wa_property'] ?? $d['wa_property'] ) ),
			'use_agent'   => empty( $in['use_agent'] ) ? 0 : 1,
			'title'       => sanitize_text_field( (string) ( $in['title'] ?? '' ) ) ? sanitize_text_field( $in['title'] ) : $d['title'],
			'subtitle'    => sanitize_text_field( (string) ( $in['subtitle'] ?? '' ) ),
			'greeting'    => sanitize_text_field( (string) ( $in['greeting'] ?? '' ) ),
			'greet_after' => min( 120, max( 0, (int) ( $in['greet_after'] ?? 0 ) ) ),
			'position'    => 'left' === ( $in['position'] ?? '' ) ? 'left' : 'right',
			'offset'      => min( 80, max( 0, (int) ( $in['offset'] ?? 20 ) ) ),
			'mobile'      => in_array( $in['mobile'] ?? '', array( 'bar', 'float', 'hide' ), true ) ? $in['mobile'] : 'bar',
			'bar_items'   => array_slice( array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['bar_items'] ?? array() ) ), $ch ) ), 0, 4 ),
			'accent'      => $c ? $c : $d['accent'],
			'size'        => min( 80, max( 44, (int) ( $in['size'] ?? 60 ) ) ),
			'pulse'       => empty( $in['pulse'] ) ? 0 : 1,
			'show_on'     => in_array( $in['show_on'] ?? '', array( 'all', 'property', 'pages' ), true ) ? $in['show_on'] : 'all',
			'pages'       => $ids( $in['pages'] ?? '' ),
			'hide_pages'  => $ids( $in['hide_pages'] ?? '' ),
			'hours_on'    => empty( $in['hours_on'] ) ? 0 : 1,
			'days'        => array_values( array_intersect( array_map( 'intval', (array) ( $in['days'] ?? array() ) ), range( 0, 6 ) ) ),
			'from'        => $time( $in['from'] ?? '', '09:00' ),
			'to'          => $time( $in['to'] ?? '', '18:00' ),
			'closed_note' => sanitize_text_field( (string) ( $in['closed_note'] ?? '' ) ) ? sanitize_text_field( $in['closed_note'] ) : $d['closed_note'],
			'cb_notify'   => empty( $in['cb_notify'] ) ? 0 : 1,
			'cb_to'       => sanitize_email( (string) ( $in['cb_to'] ?? '' ) ),
			'track'       => empty( $in['track'] ) ? 0 : 1,
		);
	}

	public static function callback_action() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwcb_cb' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-contact-buttons' ) );
		}
		$i   = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : 0;
		$do  = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$all = (array) get_option( WBWCB_Core::CALLBACKS, array() );
		if ( 'clear' === $do ) {
			$all = array_values( wp_list_filter( $all, array( 'done' => 0 ) ) );
		} elseif ( isset( $all[ $i ] ) ) {
			$all[ $i ]['done'] = 'done' === $do ? 1 : 0;
		}
		update_option( WBWCB_Core::CALLBACKS, $all, false );
		wp_safe_redirect( self::url( 'callbacks' ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWCB_Core::options();
		$n    = WBWCB_Core::OPTION;
		$ch   = WBWCB_Core::channels();
		$days = array( __( 'Sun', 'wbw-contact-buttons' ), __( 'Mon', 'wbw-contact-buttons' ), __( 'Tue', 'wbw-contact-buttons' ), __( 'Wed', 'wbw-contact-buttons' ), __( 'Thu', 'wbw-contact-buttons' ), __( 'Fri', 'wbw-contact-buttons' ), __( 'Sat', 'wbw-contact-buttons' ) );
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Real Estate Contact Buttons', 'wbw-contact-buttons' ), __( 'WhatsApp, Call, Email and "Call me back" in one floating button, and a contact bar on phones.', 'wbw-contact-buttons' ), WBWCB_VERSION, WBWCB_SLUG, wbwcb_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Real Estate Contact Buttons', 'wbw-contact-buttons' ) . '</h1>';
		}
		if ( ! $o['phone'] && ! $o['whatsapp'] ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Start here: type your WhatsApp and phone number on the Channels tab and click Save. The buttons appear on your site straight away.', 'wbw-contact-buttons' ) . '</p></div>';
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#channels" class="is-active"><?php esc_html_e( 'Channels', 'wbw-contact-buttons' ); ?></a>
			<a href="#look"><?php esc_html_e( 'Look', 'wbw-contact-buttons' ); ?></a>
			<a href="#where"><?php esc_html_e( 'Where and when', 'wbw-contact-buttons' ); ?></a>
			<a href="#callbacks"><?php esc_html_e( 'Call-backs', 'wbw-contact-buttons' ); ?></a>
			<a href="#clicks"><?php esc_html_e( 'Clicks', 'wbw-contact-buttons' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-contact-buttons' ); ?></a>
		</nav>
		<div class="wbwre-form"><form method="post" action="options.php">
			<?php settings_fields( 'wbwcb_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="channels"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Buttons', 'wbw-contact-buttons' ); ?></th><td>
					<?php
					$fields = array( 'whatsapp' => array( 'whatsapp', __( 'WhatsApp number with country code, e.g. +8801711000000', 'wbw-contact-buttons' ) ), 'call' => array( 'phone', __( 'Phone number for Call and SMS', 'wbw-contact-buttons' ) ), 'sms' => array( '', __( 'Uses the phone number', 'wbw-contact-buttons' ) ), 'email' => array( 'email', __( 'Email address', 'wbw-contact-buttons' ) ), 'messenger' => array( 'messenger', __( 'Facebook page name or m.me link', 'wbw-contact-buttons' ) ), 'telegram' => array( 'telegram', __( 'Telegram username', 'wbw-contact-buttons' ) ), 'callback' => array( '', __( 'A short form: name, phone and best time', 'wbw-contact-buttons' ) ) );
					foreach ( $ch as $k => $c ) :
						?>
						<div class="wbwcb-ch"><span class="dot" style="background:<?php echo esc_attr( $c[1] ); ?>"></span><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on][<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $o['on'][ $k ] ) ); ?>> <strong><?php echo esc_html( $c[0] ); ?></strong></label>
						<?php if ( $fields[ $k ][0] ) : ?>
							<input type="<?php echo 'email' === $k ? 'email' : 'text'; ?>" class="regular-text" name="<?php echo esc_attr( $n . '[' . $fields[ $k ][0] . ']' ); ?>" value="<?php echo esc_attr( $o[ $fields[ $k ][0] ] ); ?>" placeholder="<?php echo esc_attr( $fields[ $k ][1] ); ?>" aria-label="<?php echo esc_attr( $fields[ $k ][1] ); ?>">
						<?php else : ?>
							<span class="description"><?php echo esc_html( $fields[ $k ][1] ); ?></span>
						<?php endif; ?>
						</div>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Empty WhatsApp = the phone number is used.', 'wbw-contact-buttons' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Property pages', 'wbw-contact-buttons' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[use_agent]" value="1" <?php checked( $o['use_agent'], 1 ); ?>> <?php esc_html_e( 'Use the property\'s agent: their name, photo, phone, WhatsApp and email', 'wbw-contact-buttons' ); ?></label><p class="description"><?php esc_html_e( 'Needs WBW Property Manager (and works with WBW Agent and Agency Manager). If the agent has no number, yours is used.', 'wbw-contact-buttons' ); ?></p></td></tr>
				<tr><th><label for="wbwcb_wa"><?php esc_html_e( 'WhatsApp message', 'wbw-contact-buttons' ); ?></label></th><td><textarea id="wbwcb_wa" class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[wa_text]"><?php echo esc_textarea( $o['wa_text'] ); ?></textarea><p class="description"><?php esc_html_e( 'Ready in the chat when a visitor opens WhatsApp. {site} = site name.', 'wbw-contact-buttons' ); ?></p></td></tr>
				<tr><th><label for="wbwcb_wap"><?php esc_html_e( 'WhatsApp message on a property', 'wbw-contact-buttons' ); ?></label></th><td><textarea id="wbwcb_wap" class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[wa_property]"><?php echo esc_textarea( $o['wa_property'] ); ?></textarea><p class="description"><?php esc_html_e( '{title} = property title, {code} = property ID, {url} = link. The agent sees at once which home the visitor means.', 'wbw-contact-buttons' ); ?></p></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="look"><table class="form-table" role="presentation">
				<tr><th><label for="wbwcb_t"><?php esc_html_e( 'Panel title', 'wbw-contact-buttons' ); ?></label></th><td><input id="wbwcb_t" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>"><br><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[subtitle]" value="<?php echo esc_attr( $o['subtitle'] ); ?>" aria-label="<?php esc_attr_e( 'Line under the title', 'wbw-contact-buttons' ); ?>" style="margin-top:6px"></td></tr>
				<tr><th><label for="wbwcb_g"><?php esc_html_e( 'Greeting bubble', 'wbw-contact-buttons' ); ?></label></th><td><input id="wbwcb_g" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[greeting]" value="<?php echo esc_attr( $o['greeting'] ); ?>"><p><label><?php esc_html_e( 'Show it after', 'wbw-contact-buttons' ); ?> <input type="number" min="0" max="120" class="small-text" name="<?php echo esc_attr( $n ); ?>[greet_after]" value="<?php echo (int) $o['greet_after']; ?>"> <?php esc_html_e( 'seconds (0 = never). Once a day per visitor.', 'wbw-contact-buttons' ); ?></label></p></td></tr>
				<tr><th><?php esc_html_e( 'Position', 'wbw-contact-buttons' ); ?></th><td><label><input type="radio" name="<?php echo esc_attr( $n ); ?>[position]" value="right" <?php checked( $o['position'], 'right' ); ?>> <?php esc_html_e( 'Bottom right', 'wbw-contact-buttons' ); ?></label> &nbsp; <label><input type="radio" name="<?php echo esc_attr( $n ); ?>[position]" value="left" <?php checked( $o['position'], 'left' ); ?>> <?php esc_html_e( 'Bottom left', 'wbw-contact-buttons' ); ?></label><p><label><?php esc_html_e( 'Distance from the edge', 'wbw-contact-buttons' ); ?> <input type="number" min="0" max="80" class="small-text" name="<?php echo esc_attr( $n ); ?>[offset]" value="<?php echo (int) $o['offset']; ?>"> px</label> &nbsp; <label><?php esc_html_e( 'Button size', 'wbw-contact-buttons' ); ?> <input type="number" min="44" max="80" class="small-text" name="<?php echo esc_attr( $n ); ?>[size]" value="<?php echo (int) $o['size']; ?>"> px</label></p><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[pulse]" value="1" <?php checked( $o['pulse'], 1 ); ?>> <?php esc_html_e( 'Soft pulse around the button', 'wbw-contact-buttons' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'On phones', 'wbw-contact-buttons' ); ?></th><td>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mobile]" value="bar" <?php checked( $o['mobile'], 'bar' ); ?>> <?php esc_html_e( 'A contact bar fixed at the bottom of the screen (recommended)', 'wbw-contact-buttons' ); ?></label>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mobile]" value="float" <?php checked( $o['mobile'], 'float' ); ?>> <?php esc_html_e( 'The same round button as on computers', 'wbw-contact-buttons' ); ?></label>
					<label style="display:block;margin-bottom:10px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mobile]" value="hide" <?php checked( $o['mobile'], 'hide' ); ?>> <?php esc_html_e( 'Nothing', 'wbw-contact-buttons' ); ?></label>
					<p class="description"><?php esc_html_e( 'Buttons in the bar (up to 4, plus "More"):', 'wbw-contact-buttons' ); ?></p>
					<?php foreach ( $ch as $k => $c ) : ?>
						<label style="margin-right:12px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[bar_items][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['bar_items'], true ) ); ?>> <?php echo esc_html( $c[0] ); ?></label>
					<?php endforeach; ?>
				</td></tr>
				<tr><th><?php esc_html_e( 'Colour', 'wbw-contact-buttons' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="where"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Show on', 'wbw-contact-buttons' ); ?></th><td>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[show_on]" value="all" <?php checked( $o['show_on'], 'all' ); ?>> <?php esc_html_e( 'Every page', 'wbw-contact-buttons' ); ?></label>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[show_on]" value="property" <?php checked( $o['show_on'], 'property' ); ?>> <?php esc_html_e( 'Only property pages and property lists', 'wbw-contact-buttons' ); ?></label>
					<label style="display:block"><input type="radio" name="<?php echo esc_attr( $n ); ?>[show_on]" value="pages" <?php checked( $o['show_on'], 'pages' ); ?>> <?php esc_html_e( 'Only these pages (IDs):', 'wbw-contact-buttons' ); ?> <input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[pages]" value="<?php echo esc_attr( $o['pages'] ); ?>" placeholder="12, 40"></label>
				</td></tr>
				<tr><th><label for="wbwcb_hide"><?php esc_html_e( 'Never on these pages (IDs)', 'wbw-contact-buttons' ); ?></label></th><td><input id="wbwcb_hide" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[hide_pages]" value="<?php echo esc_attr( $o['hide_pages'] ); ?>" placeholder="5, 77"><p class="description"><?php esc_html_e( 'For example the checkout or the contact page. A page\'s ID is in its edit link: post=ID.', 'wbw-contact-buttons' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Office hours', 'wbw-contact-buttons' ); ?></th><td>
					<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hours_on]" value="1" <?php checked( $o['hours_on'], 1 ); ?>> <?php esc_html_e( 'Hide "Call" when the office is closed', 'wbw-contact-buttons' ); ?></label>
					<p><?php foreach ( $days as $i => $dname ) : ?><label style="margin-right:10px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[days][]" value="<?php echo (int) $i; ?>" <?php checked( in_array( $i, array_map( 'intval', (array) $o['days'] ), true ) ); ?>> <?php echo esc_html( $dname ); ?></label><?php endforeach; ?></p>
					<p><label><?php esc_html_e( 'From', 'wbw-contact-buttons' ); ?> <input type="time" name="<?php echo esc_attr( $n ); ?>[from]" value="<?php echo esc_attr( $o['from'] ); ?>"></label> <label><?php esc_html_e( 'to', 'wbw-contact-buttons' ); ?> <input type="time" name="<?php echo esc_attr( $n ); ?>[to]" value="<?php echo esc_attr( $o['to'] ); ?>"></label></p>
					<input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[closed_note]" value="<?php echo esc_attr( $o['closed_note'] ); ?>" aria-label="<?php esc_attr_e( 'Text when closed', 'wbw-contact-buttons' ); ?>">
					<p class="description"><?php /* translators: %s: current time */ echo esc_html( sprintf( __( 'Uses your site\'s time zone (Settings → General). It is now %s.', 'wbw-contact-buttons' ), wp_date( 'D ' . get_option( 'time_format' ) ) ) ); ?> <?php echo WBWCB_Core::is_open() ? '<strong style="color:#047857">' . esc_html__( 'Open', 'wbw-contact-buttons' ) . '</strong>' : '<strong style="color:#b32d2e">' . esc_html__( 'Closed', 'wbw-contact-buttons' ) . '</strong>'; ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Call-back emails', 'wbw-contact-buttons' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[cb_notify]" value="1" <?php checked( $o['cb_notify'], 1 ); ?>> <?php esc_html_e( 'Email each call-back request to', 'wbw-contact-buttons' ); ?></label> <input type="email" class="regular-text" name="<?php echo esc_attr( $n ); ?>[cb_to]" value="<?php echo esc_attr( $o['cb_to'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"><p class="description"><?php esc_html_e( 'On a property page the property\'s agent gets a copy. With WBW Property Inquiry Manager each request is also saved as a lead.', 'wbw-contact-buttons' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Click counts', 'wbw-contact-buttons' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[track]" value="1" <?php checked( $o['track'], 1 ); ?>> <?php esc_html_e( 'Count clicks on each button (no cookies, no personal data)', 'wbw-contact-buttons' ); ?></label></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-contact-buttons' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="callbacks"><?php self::callbacks(); ?></section>
		<section class="wbwre-panel" data-panel="clicks"><?php self::clicks(); ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function callbacks() {
		$all = (array) get_option( WBWCB_Core::CALLBACKS, array() );
		echo '<h2>' . esc_html__( 'Call-back requests', 'wbw-contact-buttons' ) . '</h2>';
		if ( ! $all ) {
			echo '<p>' . esc_html__( 'No requests yet. When a visitor uses "Call me back", the request appears here and in your email.', 'wbw-contact-buttons' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped wbwcb-cbs"><thead><tr><th>' . esc_html__( 'When', 'wbw-contact-buttons' ) . '</th><th>' . esc_html__( 'Name', 'wbw-contact-buttons' ) . '</th><th>' . esc_html__( 'Phone', 'wbw-contact-buttons' ) . '</th><th>' . esc_html__( 'Best time', 'wbw-contact-buttons' ) . '</th><th>' . esc_html__( 'Property', 'wbw-contact-buttons' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $all as $i => $r ) {
			$act = wp_nonce_url( admin_url( 'admin-post.php?action=wbwcb_cb&i=' . (int) $i . '&do=' . ( $r['done'] ? 'undo' : 'done' ) ), 'wbwcb_cb' );
			echo '<tr' . ( $r['done'] ? ' class="is-done"' : '' ) . '><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $r['time'] ) ) . '</td><td><strong>' . esc_html( $r['name'] ) . '</strong></td><td><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $r['phone'] ) ) . '">' . esc_html( $r['phone'] ) . '</a></td><td>' . esc_html( $r['when'] ) . '</td><td>' . ( $r['property'] ? '<a href="' . esc_url( get_permalink( $r['property'] ) ) . '" target="_blank">' . esc_html( get_the_title( $r['property'] ) ) . '</a>' : '—' ) . '</td><td><a class="button button-small" href="' . esc_url( $act ) . '">' . ( $r['done'] ? esc_html__( 'Not done', 'wbw-contact-buttons' ) : esc_html__( 'Mark as called', 'wbw-contact-buttons' ) ) . '</a></td></tr>';
		}
		echo '</tbody></table><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwcb_cb&do=clear' ), 'wbwcb_cb' ) ) . '">' . esc_html__( 'Remove the ones marked as called', 'wbw-contact-buttons' ) . '</a></p>';
	}

	private static function clicks() {
		$s     = WBWCB_Core::stats( 30 );
		$total = array_sum( array_map( 'intval', $s['channels'] ) );
		echo '<h2>' . esc_html__( 'Clicks in the last 30 days', 'wbw-contact-buttons' ) . '</h2><div class="wbwcb-stat"><div><strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>' . esc_html__( 'All buttons', 'wbw-contact-buttons' ) . '</div>';
		foreach ( WBWCB_Core::channels() as $k => $c ) {
			if ( isset( $s['channels'][ $k ] ) ) {
				echo '<div style="border-top:4px solid ' . esc_attr( $c[1] ) . '"><strong>' . esc_html( number_format_i18n( (int) $s['channels'][ $k ] ) ) . '</strong>' . esc_html( $c[0] ) . '</div>';
			}
		}
		echo '</div>';
		$max = max( 1, max( $s['daily'] ) );
		echo '<div class="wbwcb-bars" role="img" aria-label="' . esc_attr__( 'Clicks per day', 'wbw-contact-buttons' ) . '">';
		foreach ( $s['daily'] as $day => $v ) {
			echo '<span style="height:' . esc_attr( round( $v / $max * 100 ) ) . '%" title="' . esc_attr( wp_date( 'j M', strtotime( $day ) ) . ': ' . $v ) . '"></span>';
		}
		echo '</div>';
		if ( $s['top'] ) {
			echo '<h3>' . esc_html__( 'Properties people ask about most', 'wbw-contact-buttons' ) . '</h3><table class="widefat striped" style="max-width:720px"><tbody>';
			foreach ( $s['top'] as $r ) {
				echo '<tr><td><a href="' . esc_url( get_edit_post_link( (int) $r['property_id'] ) ) . '">' . esc_html( get_the_title( (int) $r['property_id'] ) ) . '</a></td><td style="width:90px;text-align:right"><strong>' . (int) $r['n'] . '</strong></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<p class="description">' . esc_html__( 'A visitor who clicks the same button twice within 30 minutes is counted once. The Properties list also has a "Contact clicks" column.', 'wbw-contact-buttons' ) . '</p>';
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add your numbers', 'wbw-contact-buttons' ); ?></h4><p><?php esc_html_e( 'Channels tab: tick the buttons you want, type your WhatsApp with the country code and your phone and email. Save.', 'wbw-contact-buttons' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Choose the look', 'wbw-contact-buttons' ); ?></h4><p><?php esc_html_e( 'Look tab: colour, left or right, the greeting bubble and the bar on phones.', 'wbw-contact-buttons' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Set office hours', 'wbw-contact-buttons' ); ?></h4><p><?php esc_html_e( 'Where and when tab: outside office hours "Call" is hidden and visitors leave their number instead.', 'wbw-contact-buttons' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Answer and measure', 'wbw-contact-buttons' ); ?></h4><p><?php esc_html_e( 'Call-backs arrive by email and in the Call-backs tab. The Clicks tab shows which buttons and homes people use most.', 'wbw-contact-buttons' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Good to know', 'wbw-contact-buttons' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'On a property page the panel shows the property\'s agent, and the WhatsApp message already names the property and its ID', 'wbw-contact-buttons' ); ?></li>
				<li><?php esc_html_e( 'Works on any website: without WBW Property Manager your own numbers are always used', 'wbw-contact-buttons' ); ?></li>
				<li><?php esc_html_e( 'On phones the bar at the bottom keeps Call and WhatsApp one tap away; page content moves up so nothing is hidden', 'wbw-contact-buttons' ); ?></li>
				<li><?php esc_html_e( 'Email addresses are hidden from spam robots', 'wbw-contact-buttons' ); ?></li>
				<li><?php esc_html_e( 'Keyboard friendly: Tab to the button, Enter opens, Esc closes', 'wbw-contact-buttons' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcode and block', 'wbw-contact-buttons' ); ?></h3>
			<div class="wbwre-sc">[wbw_contact_buttons]
[wbw_contact_buttons channels="whatsapp,call" style="icons"]
[wbw_contact_buttons property="123"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-contact-buttons' ); ?></th><th><?php esc_html_e( 'What it does', 'wbw-contact-buttons' ); ?></th></tr>
				<tr><td><code>channels</code></td><td><?php esc_html_e( 'Only these buttons: whatsapp, call, sms, email, messenger, telegram, callback.', 'wbw-contact-buttons' ); ?></td></tr>
				<tr><td><code>style</code></td><td><?php esc_html_e( '"buttons" (with text) or "icons" (round icons).', 'wbw-contact-buttons' ); ?></td></tr>
				<tr><td><code>property</code></td><td><?php esc_html_e( 'Use this property\'s agent and its WhatsApp message.', 'wbw-contact-buttons' ); ?></td></tr>
			</table>
			<p><?php esc_html_e( 'In the block editor add the "WBW Contact Buttons" block, for example on your Contact page.', 'wbw-contact-buttons' ); ?></p>
			<p><a href="https://webbuilderwordpress.com/wbw-contact-buttons-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-contact-buttons' ); ?></a></p>
		</div>
		<?php
	}
}
