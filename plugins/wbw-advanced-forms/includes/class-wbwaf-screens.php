<?php
/**
 * The parts of the dashboard that only this plugin has: submissions, forms with their numbers, export and settings.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Screens {

	const PER = 20;

	public static function init() {
		add_action( 'admin_post_wbwaf_bulk', array( __CLASS__, 'post_bulk' ) );
		add_action( 'admin_menu', array( __CLASS__, 'bubble' ), 99 );
	}

	/** New submissions next to the menu entry. */
	public static function bubble() {
		global $menu;
		$n = current_user_can( WBWAF_Admin::CAP ) ? WBWAF_Store::count( array( 'state' => 'new' ) ) : 0;
		foreach ( $n && is_array( $menu ) ? $menu : array() as $i => $m ) {
			if ( WBWAF_Admin::PAGE === ( $m[2] ?? '' ) ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . esc_html( number_format_i18n( $n ) ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	public static function tabs() {
		return array( 'entries' => __( 'Submissions', 'wbw-advanced-forms' ), 'forms' => __( 'Forms', 'wbw-advanced-forms' ) );
	}

	public static function kinds() {
		return array(
			'page' => array( __( 'Pages with a form', 'wbw-advanced-forms' ), __( 'They are made as a draft, so nobody sees them until you publish.', 'wbw-advanced-forms' ) ),
			'form' => array( __( 'Forms', 'wbw-advanced-forms' ), __( 'They become an Elementor template. Insert it on any page with the folder button in Elementor.', 'wbw-advanced-forms' ) ),
		);
	}

	public static function steps() {
		return array(
			array( __( 'Your first form', 'wbw-advanced-forms' ), array( __( 'Open a page in Elementor and drag the widget “WBW Form” onto it, or begin with a design under Templates.', 'wbw-advanced-forms' ), __( 'Add, change and sort the fields on the left. Give every field a short name, such as email.', 'wbw-advanced-forms' ), __( 'Under “E-mails” write who gets the message. Publish the page and send a test yourself.', 'wbw-advanced-forms' ) ) ),
			array( __( 'Conditions and steps', 'wbw-advanced-forms' ), array( __( 'Open a field, choose “When” and turn on “Only under conditions”.', 'wbw-advanced-forms' ), __( 'Write the short name of the other field, the comparison and the value, such as topic · is · Offer.', 'wbw-advanced-forms' ), __( 'For steps, add a field of the type “New step” before the first field of each step. A whole step can have conditions too.', 'wbw-advanced-forms' ) ) ),
			array( 'Google Sheets', array( __( 'Open your spreadsheet and choose Extensions > Apps Script. Replace everything there with the script below.', 'wbw-advanced-forms' ), __( 'Choose Deploy > New deployment > Web app. Execute as: Me. Who has access: Anyone.', 'wbw-advanced-forms' ), __( 'Copy the address that ends in /exec into the form under “Saving and connections”. Everybody who knows this address can add rows, so keep it to yourself.', 'wbw-advanced-forms' ) ) ),
			array( __( 'Data protection', 'wbw-advanced-forms' ), array( __( 'Ask only for what you need, and add a consent checkbox where you need one.', 'wbw-advanced-forms' ), __( 'Under Settings choose after how many days submissions are deleted by themselves.', 'wbw-advanced-forms' ), __( 'Under Tools > Export or Erase Personal Data, WordPress finds submissions by their e-mail address.', 'wbw-advanced-forms' ) ) ),
		);
	}

	/* ------------------------------------------------------------ settings */

	public static function settings_in() {
		$p   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security -- checked by WBWAF_Admin, cleaned by WBWAF_Options::clean().
		$out = array();
		$old = WBWAF_Options::get();
		foreach ( array( 'keep', 'ip', 'stats', 'words', 'links', 'limit', 'akismet', 'cap', 'cap_site', 'cap_secret', 'hubspot', 'mailchimp', 'brevo', 'mail_logo', 'mail_foot', 'mail_html' ) as $k ) {
			$out[ $k ] = $p[ $k ] ?? '';
		}
		foreach ( array( 'cap_secret', 'hubspot', 'mailchimp', 'brevo' ) as $k ) { // An untouched secret comes back as dots.
			if ( is_string( $out[ $k ] ) && false !== strpos( $out[ $k ], '•' ) ) {
				$out[ $k ] = $old[ $k ];
			}
		}
		if ( is_string( $out['mail_html'] ) && ! current_user_can( 'unfiltered_html' ) ) {
			$out['mail_html'] = wp_kses_post( $out['mail_html'] );
		}
		return $out;
	}

	private static function row( $label, $field, $help = '' ) {
		echo '<div class="wbwaf-row"><label><span>' . esc_html( $label ) . '</span>' . $field . '</label>' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- made by the functions below.
	}

	private static function select( $name, $value, $options ) {
		$h = '<select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	private static function input( $name, $value, $type = 'text', $more = '' ) {
		return '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . $more . '>';
	}

	private static function secret( $name, $value ) {
		return self::input( $name, '' === $value ? '' : str_repeat( '•', 12 ) . substr( $value, -4 ), 'text', 'autocomplete="off" spellcheck="false"' );
	}

	public static function settings_out() {
		$o = WBWAF_Options::get();
		echo '<h2>' . esc_html__( 'Privacy', 'wbw-advanced-forms' ) . '</h2>';
		self::row( __( 'Delete submissions after so many days', 'wbw-advanced-forms' ), self::input( 'keep', $o['keep'], 'number', 'min="0" max="3650"' ), __( '0 keeps them until you delete them. Files are deleted together with the submission. Spam is always deleted after 30 days.', 'wbw-advanced-forms' ) );
		self::row( __( 'Address (IP) of the visitor', 'wbw-advanced-forms' ), self::select( 'ip', $o['ip'], array( 'no' => __( 'Do not save it', 'wbw-advanced-forms' ), 'part' => __( 'Save it without its last part', 'wbw-advanced-forms' ), 'full' => __( 'Save it', 'wbw-advanced-forms' ) ) ) );
		echo '<p><label><input type="checkbox" name="stats" value="1"' . checked( $o['stats'], 1, false ) . '> ' . esc_html__( 'Count views, starts and the field where people stop. Without cookies, addresses or answers. Browsers that ask not to be tracked are not counted.', 'wbw-advanced-forms' ) . '</label></p>';

		echo '<h2>' . esc_html__( 'Spam', 'wbw-advanced-forms' ) . '</h2>';
		self::row( __( 'Words that visitors may not use', 'wbw-advanced-forms' ), '<textarea name="words" rows="4">' . esc_textarea( $o['words'] ) . '</textarea>', __( 'One per line, also e-mail addresses or parts of them. Such submissions go to the spam list.', 'wbw-advanced-forms' ) );
		self::row( __( 'Links that are allowed in a message', 'wbw-advanced-forms' ), self::input( 'links', $o['links'], 'number', 'min="0" max="99"' ) );
		self::row( __( 'Submissions per visitor in ten minutes', 'wbw-advanced-forms' ), self::input( 'limit', $o['limit'], 'number', 'min="0" max="999"' ), __( '0 = no limit. If your website runs behind a proxy that hides the addresses of visitors, choose a higher number.', 'wbw-advanced-forms' ) );
		echo '<p><label><input type="checkbox" name="akismet" value="1"' . checked( $o['akismet'], 1, false ) . '> ' . ( WBWAF_Spam::has_akismet() ? esc_html__( 'Ask Akismet. The text and the address of the visitor are sent to Akismet.', 'wbw-advanced-forms' ) : esc_html__( 'Ask Akismet. The Akismet plugin must be active and have a key.', 'wbw-advanced-forms' ) ) . '</label></p>';
		self::row( 'CAPTCHA', self::select( 'cap', $o['cap'], array( '' => __( 'None', 'wbw-advanced-forms' ) ) + wp_list_pluck( WBWAF_Spam::services(), 0 ) ), __( 'You get both keys from the service. Then turn it on in each form under “Spam and limits”. It is loaded only when somebody begins to fill in the form.', 'wbw-advanced-forms' ) );
		self::row( __( 'Site key', 'wbw-advanced-forms' ), self::input( 'cap_site', $o['cap_site'] ) );
		self::row( __( 'Secret key', 'wbw-advanced-forms' ), self::secret( 'cap_secret', $o['cap_secret'] ) );

		echo '<h2>' . esc_html__( 'Keys of other services', 'wbw-advanced-forms' ) . '</h2>';
		self::row( 'HubSpot', self::secret( 'hubspot', $o['hubspot'] ), __( 'Access token of a private app with the right to write contacts.', 'wbw-advanced-forms' ) );
		self::row( 'Mailchimp', self::secret( 'mailchimp', $o['mailchimp'] ), __( 'API key, ends like -us12.', 'wbw-advanced-forms' ) );
		self::row( 'Brevo', self::secret( 'brevo', $o['brevo'] ), __( 'API key (v3).', 'wbw-advanced-forms' ) );

		echo '<h2>' . esc_html__( 'Design of the e-mails', 'wbw-advanced-forms' ) . '</h2>';
		self::row( __( 'Address of a logo', 'wbw-advanced-forms' ), self::input( 'mail_logo', $o['mail_logo'], 'url' ), __( 'Empty: the name of your website.', 'wbw-advanced-forms' ) );
		self::row( __( 'Text at the end', 'wbw-advanced-forms' ), '<textarea name="mail_foot" rows="3">' . esc_textarea( $o['mail_foot'] ) . '</textarea>' );
		echo '<details' . ( $o['mail_html'] ? ' open' : '' ) . '><summary>' . esc_html__( 'My own HTML', 'wbw-advanced-forms' ) . '</summary>';
		self::row( __( 'HTML of all e-mails', 'wbw-advanced-forms' ), '<textarea name="mail_html" rows="8" class="code">' . esc_textarea( $o['mail_html'] ) . '</textarea>', __( 'It must contain {content}. You can also use {logo}, {footer}, {site} and {color}.', 'wbw-advanced-forms' ) );
		echo '</details><p><button class="button" name="wbwaf_test" value="1">' . esc_html( /* translators: %s: e-mail address */ sprintf( __( 'Save and send a test to %s', 'wbw-advanced-forms' ), wp_get_current_user()->user_email ) ) . '</button></p>';
	}

	/** Called after the settings were saved with the test button. */
	public static function send_test() {
		$c = array( 'data' => array( array( 'key' => 'name', 'label' => __( 'Name', 'wbw-advanced-forms' ), 'type' => 'text', 'value' => 'Alex', 'text' => 'Alex' ), array( 'key' => 'message', 'label' => __( 'Message', 'wbw-advanced-forms' ), 'type' => 'textarea', 'value' => '', 'text' => __( 'This is a test of your forms.', 'wbw-advanced-forms' ) ) ), 'email' => '', 'form' => __( 'Test', 'wbw-advanced-forms' ), 'title' => '', 'url' => home_url( '/' ), 'site' => get_bloginfo( 'name' ), 'id' => 0, 'keys' => array() );
		return true === WBWAF_Mail::send( array( 'to' => wp_get_current_user()->user_email, 'subject' => __( 'Test from {site}', 'wbw-advanced-forms' ) ), $c, array() );
	}

	/* ------------------------------------------------------------ submissions */

	private static function get( $k ) {
		return isset( $_GET[ $k ] ) && is_scalar( $_GET[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function query( $from = null ) {
		$q = array();
		foreach ( array( 'form', 'state', 's', 'from', 'to' ) as $k ) {
			$q[ $k ] = null === $from ? self::get( $k ) : ( isset( $from[ $k ] ) && is_scalar( $from[ $k ] ) ? sanitize_text_field( wp_unslash( $from[ $k ] ) ) : '' );
		}
		return array_filter( $q, 'strlen' );
	}

	public static function url( $args = array() ) {
		return add_query_arg( array_map( 'rawurlencode', $args ), admin_url( 'admin.php?page=wbwaf' ) );
	}

	public static function tab_entries() {
		$one = absint( self::get( 'entry' ) );
		if ( $one ) {
			self::entry( $one );
			return;
		}
		$q     = self::query();
		$names = WBWAF_Store::names();
		$n     = WBWAF_Store::count( $q );
		if ( ! $names ) {
			echo '<div class="wbwaf-none"><h2>' . esc_html__( 'Nobody has sent a form yet', 'wbw-advanced-forms' ) . '</h2><p>' . esc_html__( 'Put the widget “WBW Form” on a page in Elementor, or begin with a ready-made form. Everything that visitors send then stands here.', 'wbw-advanced-forms' ) . '</p><p><a class="button button-primary" href="#templates">' . esc_html__( 'Choose a form', 'wbw-advanced-forms' ) . '</a></p></div>';
			return;
		}
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wbwaf-filter"><input type="hidden" name="page" value="wbwaf">';
		echo '<label>' . esc_html__( 'Form', 'wbw-advanced-forms' ) . self::select( 'form', $q['form'] ?? '', array( '' => __( 'All', 'wbw-advanced-forms' ) ) + $names ) . '</label><label>' . esc_html__( 'Status', 'wbw-advanced-forms' ) . self::select( 'state', $q['state'] ?? '', array( '' => __( 'All but spam', 'wbw-advanced-forms' ) ) + WBWAF_Store::states() ) . '</label><label>' . esc_html__( 'From', 'wbw-advanced-forms' ) . self::input( 'from', $q['from'] ?? '', 'date' ) . '</label><label>' . esc_html__( 'Until', 'wbw-advanced-forms' ) . self::input( 'to', $q['to'] ?? '', 'date' ) . '</label><label>' . esc_html__( 'Contains', 'wbw-advanced-forms' ) . self::input( 's', $q['s'] ?? '', 'search' ) . '</label><button class="button">' . esc_html__( 'Show', 'wbw-advanced-forms' ) . '</button>' . ( $q ? ' <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Reset', 'wbw-advanced-forms' ) . '</a>' : '' ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput -- made above.

		$page = max( 1, absint( self::get( 'p' ) ) );
		$list = WBWAF_Store::find( $q, self::PER, ( $page - 1 ) * self::PER );
		WBWAF_Admin::form( 'bulk', 'wbwaf-list' );
		foreach ( $q as $k => $v ) {
			echo '<input type="hidden" name="q[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
		}
		/* translators: %s: number of submissions */
		echo '<div class="wbwaf-acts"><strong>' . esc_html( sprintf( _n( '%s submission', '%s submissions', $n, 'wbw-advanced-forms' ), number_format_i18n( $n ) ) ) . '</strong><span class="wbwaf-grow"></span><label class="screen-reader-text" for="wbwaf-do">' . esc_html__( 'With the ticked ones', 'wbw-advanced-forms' ) . '</label><select name="do" id="wbwaf-do"><option value="">' . esc_html__( 'With the ticked ones…', 'wbw-advanced-forms' ) . '</option><option value="read">' . esc_html__( 'Mark as read', 'wbw-advanced-forms' ) . '</option><option value="new">' . esc_html__( 'Mark as new', 'wbw-advanced-forms' ) . '</option><option value="spam">' . esc_html__( 'Move to spam', 'wbw-advanced-forms' ) . '</option><option value="delete">' . esc_html__( 'Delete for good', 'wbw-advanced-forms' ) . '</option></select><button class="button">' . esc_html__( 'Apply', 'wbw-advanced-forms' ) . '</button><button class="button" name="sep" value=",">' . esc_html__( 'Download CSV', 'wbw-advanced-forms' ) . '</button><button class="button" name="sep" value=";" title="' . esc_attr__( 'With semicolons, for Excel in many European countries', 'wbw-advanced-forms' ) . '">' . esc_html__( 'CSV with ;', 'wbw-advanced-forms' ) . '</button></div>';
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'Nothing found.', 'wbw-advanced-forms' ) . '</p></form>';
			return;
		}
		echo '<div class="wbwaf-scroll"><table class="wbwaf-table"><thead><tr><td><input type="checkbox" data-tick aria-label="' . esc_attr__( 'Tick all', 'wbw-advanced-forms' ) . '"></td><th scope="col">' . esc_html__( 'From', 'wbw-advanced-forms' ) . '</th><th scope="col">' . esc_html__( 'Message', 'wbw-advanced-forms' ) . '</th><th scope="col">' . esc_html__( 'Form', 'wbw-advanced-forms' ) . '</th><th scope="col">' . esc_html__( 'Date', 'wbw-advanced-forms' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $r ) {
			$who  = '';
			$text = '';
			foreach ( $r->data as $d ) {
				if ( '' === $d['text'] || in_array( $d['type'], array( 'hidden', 'accept' ), true ) ) {
					continue;
				}
				if ( ! $who && 'text' === $d['type'] ) {
					$who = $d['text'];
				} elseif ( $d['text'] !== $r->email ) {
					$text .= ( $text ? ' · ' : '' ) . $d['text'];
				}
			}
			$who = $who ? $who : ( $r->email ? $r->email : __( 'No name', 'wbw-advanced-forms' ) );
			echo '<tr class="is-' . esc_attr( $r->state ) . '"><td><input type="checkbox" name="ids[]" value="' . (int) $r->id . '" aria-label="' . esc_attr( $who ) . '"></td><td><a href="' . esc_url( self::url( array( 'entry' => $r->id ) ) ) . '"><b>' . esc_html( $who ) . '</b></a>' . ( 'new' === $r->state ? ' <i>' . esc_html__( 'New', 'wbw-advanced-forms' ) . '</i>' : ( 'spam' === $r->state ? ' <i class="is-spam">' . esc_html__( 'Spam', 'wbw-advanced-forms' ) . '</i>' : '' ) ) . '<span>' . esc_html( $who === $r->email ? '' : $r->email ) . '</span></td><td class="wbwaf-text">' . esc_html( wp_html_excerpt( $text, 140, '…' ) ) . '</td><td>' . esc_html( $r->name ) . '</td><td>' . esc_html( get_date_from_gmt( $r->made, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></div></form>';
		$pages = (int) ceil( $n / self::PER );
		if ( $pages > 1 ) {
			echo '<p class="wbwaf-pages">' . wp_kses_post( paginate_links( array( 'base' => self::url( $q ) . '%_%', 'format' => '&p=%#%', 'current' => $page, 'total' => $pages ) ) ) . '</p>';
		}
	}

	private static function entry( $id ) {
		$r = WBWAF_Store::get( $id );
		echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'All submissions', 'wbw-advanced-forms' ) . '</a></p>';
		if ( ! $r ) {
			echo '<p>' . esc_html__( 'This submission no longer exists.', 'wbw-advanced-forms' ) . '</p>';
			return;
		}
		if ( 'new' === $r->state ) {
			WBWAF_Store::mark( array( $id ), 'read' );
		}
		echo '<h2>' . esc_html( $r->name ) . ' <span class="wbwaf-num">#' . (int) $id . '</span></h2>';
		if ( 'spam' === $r->state ) {
			/* translators: %s: reason */
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'Sorted out as spam: %s. No e-mail was sent for it.', 'wbw-advanced-forms' ), $r->info['why'] ?? __( 'marked by you', 'wbw-advanced-forms' ) ) ) . '</p></div>';
		}
		echo '<div class="wbwaf-two"><table class="wbwaf-one">';
		foreach ( $r->data as $d ) {
			echo '<tr><th scope="row">' . esc_html( $d['label'] ) . '</th><td>';
			if ( 'file' === $d['type'] ) {
				foreach ( is_array( $d['value'] ) ? $d['value'] : array() as $x ) {
					echo '<a href="' . esc_url( WBWAF_Store::link( $id, $x['file'] ) ) . '">' . esc_html( $x['name'] ) . '</a> (' . esc_html( size_format( $x['size'] ) ) . ')<br>';
				}
			} elseif ( 'email' === $d['type'] && $d['text'] ) {
				echo '<a href="' . esc_url( 'mailto:' . $d['text'] ) . '">' . esc_html( $d['text'] ) . '</a>';
			} else {
				echo '' === $d['text'] ? '–' : nl2br( esc_html( $d['text'] ) );
			}
			echo '</td></tr>';
		}
		echo '</table><div class="wbwaf-side"><p><b>' . esc_html__( 'Sent', 'wbw-advanced-forms' ) . '</b><br>' . esc_html( get_date_from_gmt( $r->made, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</p>';
		if ( ! empty( $r->info['url'] ) ) {
			echo '<p><b>' . esc_html__( 'Page', 'wbw-advanced-forms' ) . '</b><br><a href="' . esc_url( $r->info['url'] ) . '">' . esc_html( $r->info['url'] ) . '</a></p>';
		}
		if ( ! empty( $r->info['ip'] ) ) {
			echo '<p><b>IP</b><br>' . esc_html( $r->info['ip'] ) . '</p>';
		}
		if ( ! empty( $r->info['log'] ) ) {
			echo '<p><b>' . esc_html__( 'What happened', 'wbw-advanced-forms' ) . '</b></p><ul>';
			foreach ( $r->info['log'] as $l ) {
				echo '<li>' . esc_html( $l ) . '</li>';
			}
			echo '</ul>';
		}
		WBWAF_Admin::form( 'bulk' );
		echo '<input type="hidden" name="ids[]" value="' . (int) $id . '"><p>';
		if ( $r->email ) {
			echo '<a class="button button-primary" href="' . esc_url( 'mailto:' . $r->email ) . '">' . esc_html__( 'Answer', 'wbw-advanced-forms' ) . '</a> ';
		}
		echo 'spam' === $r->state ? '<button class="button" name="do" value="read">' . esc_html__( 'No spam', 'wbw-advanced-forms' ) . '</button> ' : '<button class="button" name="do" value="spam">' . esc_html__( 'Spam', 'wbw-advanced-forms' ) . '</button> ';
		echo '<button class="button-link is-del" name="do" value="delete">' . esc_html__( 'Delete for good', 'wbw-advanced-forms' ) . '</button></p></form></div></div>';
	}

	public static function post_bulk() {
		WBWAF_Admin::check( 'bulk' );
		if ( isset( $_POST['sep'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::export();
		}
		$ids = array_map( 'absint', array_filter( (array) ( $_POST['ids'] ?? array() ), 'is_scalar' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$do  = isset( $_POST['do'] ) && is_string( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $ids && 'delete' === $do ) {
			WBWAF_Store::delete( $ids );
		} elseif ( $ids && isset( WBWAF_Store::states()[ $do ] ) ) {
			WBWAF_Store::mark( $ids, $do );
		}
		wp_safe_redirect( self::url( self::query( isset( $_POST['q'] ) && is_array( $_POST['q'] ) ? $_POST['q'] : array() ) + ( $ids && $do ? array( 'wbwaf_note' => 'saved' ) : array() ) ) ); // phpcs:ignore WordPress.Security
		exit;
	}

	/** Everything that the filter shows, as a CSV file. */
	private static function export() {
		$q = self::query( isset( $_POST['q'] ) && is_array( $_POST['q'] ) ? $_POST['q'] : array() ); // phpcs:ignore WordPress.Security
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="submissions-' . wp_date( 'Y-m-d' ) . '.csv"' );
		WBWAF_Store::csv( $q, isset( $_POST['sep'] ) && ';' === $_POST['sep'] ? ';' : ',' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		exit;
	}

	/* ------------------------------------------------------------ forms and numbers */

	private static function dig( $list, &$out ) {
		foreach ( is_array( $list ) ? $list : array() as $e ) {
			if ( in_array( $e['widgetType'] ?? '', array( 'wbwaf_form', 'wbwaf_window' ), true ) ) {
				$out[ $e['id'] ] = is_array( $e['settings'] ?? null ) ? $e['settings'] : array();
			}
			self::dig( $e['elements'] ?? array(), $out );
		}
	}

	/** Every form in pages and templates: id => array( post, name, fields ). */
	private static function forms() {
		global $wpdb;
		$out = array();
		$ids = $wpdb->get_col( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_elementor_data' AND ( m.meta_value LIKE '%wbwaf\\_form%' OR m.meta_value LIKE '%wbwaf\\_window%' ) AND p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft') ORDER BY p.post_modified DESC LIMIT 300" ); // phpcs:ignore WordPress.DB
		foreach ( $ids as $p ) {
			$found = array();
			self::dig( json_decode( (string) get_post_meta( $p, '_elementor_data', true ), true ), $found );
			foreach ( $found as $id => $s ) {
				$out[ $id ] = array( 'post' => (int) $p, 'name' => ! empty( $s['form_name'] ) ? $s['form_name'] : __( 'Contact form', 'wbw-advanced-forms' ), 'fields' => array_column( array_map( static function ( $f ) {
					return array( $f['key'], WBWAF_Fields::label( $f ) );
				}, WBWAF_Fields::all( $s ) ), 1, 0 ) );
			}
		}
		return $out;
	}

	public static function tab_forms() {
		$days  = in_array( self::get( 'days' ), array( '7', '90', '365' ), true ) ? (int) self::get( 'days' ) : 30;
		$forms = self::forms();
		$stats = WBWAF_Store::stats( $days );
		if ( ! $forms ) {
			echo '<div class="wbwaf-none"><h2>' . esc_html__( 'No form yet', 'wbw-advanced-forms' ) . '</h2><p>' . esc_html__( 'Forms are made in Elementor with the widget “WBW Form”. They are listed here as soon as you save the page.', 'wbw-advanced-forms' ) . '</p><p><a class="button button-primary" href="#templates">' . esc_html__( 'Choose a form', 'wbw-advanced-forms' ) . '</a></p></div>';
			return;
		}
		echo '<p class="wbwaf-days">';
		foreach ( array( 7, 30, 90, 365 ) as $d ) {
			/* translators: %d: number of days */
			$l = sprintf( __( '%d days', 'wbw-advanced-forms' ), $d );
			echo $d === $days ? '<b>' . esc_html( $l ) . '</b> ' : '<a href="' . esc_url( self::url( array( 'days' => $d ) ) . '#forms' ) . '">' . esc_html( $l ) . '</a> ';
		}
		echo '</p>';
		if ( ! WBWAF_Options::get( 'stats' ) ) {
			echo '<p>' . esc_html__( 'Counting is turned off under Settings.', 'wbw-advanced-forms' ) . '</p>';
		}
		foreach ( $forms as $id => $f ) {
			$s    = ( $stats[ $id ] ?? array() ) + array( 'view' => 0, 'start' => 0, 'send' => 0, 'error' => 0 );
			$top  = max( 1, $s['view'], $s['start'], $s['send'] );
			$left = array();
			foreach ( $s as $k => $n ) {
				if ( 0 === strpos( $k, 'left:' ) ) {
					$left[ substr( $k, 5 ) ] = $n;
				}
			}
			arsort( $left );
			$p = get_post( $f['post'] );
			echo '<article class="wbwaf-form"><header><h2>' . esc_html( $f['name'] ) . '</h2><p>' . esc_html( get_the_title( $p ) ) . ( 'publish' !== $p->post_status ? ' (' . esc_html__( 'not published', 'wbw-advanced-forms' ) . ')' : '' ) . ' · <a href="' . esc_url( admin_url( 'post.php?post=' . $f['post'] . '&action=elementor' ) ) . '">' . esc_html__( 'Change in Elementor', 'wbw-advanced-forms' ) . '</a>';
			if ( 'publish' === $p->post_status && 'elementor_library' !== $p->post_type ) {
				echo ' · <a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html__( 'See the page', 'wbw-advanced-forms' ) . '</a>';
			}
			/* translators: %s: number of submissions */
			echo ' · <a href="' . esc_url( self::url( array( 'form' => $id ) ) ) . '">' . esc_html( sprintf( __( '%s saved submissions', 'wbw-advanced-forms' ), number_format_i18n( WBWAF_Store::count( array( 'form' => $id ) ) ) ) ) . '</a></p></header>';
			echo '<div class="wbwaf-nums"><table>';
			foreach ( array( 'view' => __( 'Seen', 'wbw-advanced-forms' ), 'start' => __( 'Started', 'wbw-advanced-forms' ), 'send' => __( 'Sent', 'wbw-advanced-forms' ) ) as $k => $l ) {
				echo '<tr><th scope="row">' . esc_html( $l ) . '</th><td><i style="width:' . esc_attr( round( 100 * $s[ $k ] / $top, 1 ) ) . '%"></i></td><td>' . esc_html( number_format_i18n( $s[ $k ] ) ) . '</td></tr>';
			}
			echo '</table><div>';
			if ( $s['start'] ) {
				/* translators: %s: percentage */
				echo '<p>' . esc_html( sprintf( __( '%s of those who started have sent the form.', 'wbw-advanced-forms' ), min( 100, round( 100 * $s['send'] / $s['start'] ) ) . ' %' ) ) . '</p>';
			}
			if ( $left ) {
				echo '<p><b>' . esc_html__( 'Last field before people left', 'wbw-advanced-forms' ) . '</b></p><ol>';
				foreach ( array_slice( $left, 0, 3, true ) as $k => $n ) {
					echo '<li>' . esc_html( ( ! empty( $f['fields'][ $k ] ) ? $f['fields'][ $k ] : $k ) . ' (' . number_format_i18n( $n ) . ')' ) . '</li>';
				}
				echo '</ol>';
			} elseif ( ! $s['view'] ) {
				echo '<p>' . esc_html__( 'No numbers in this time.', 'wbw-advanced-forms' ) . '</p>';
			}
			echo '</div></div></article>';
		}
	}
}
