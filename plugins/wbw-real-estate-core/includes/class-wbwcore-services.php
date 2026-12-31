<?php
/**
 * What Core does on the site while its key is valid: email sender and SMTP for every plugin,
 * SMS and WhatsApp, notifications with a log, Google Analytics and Meta Pixel with lead events,
 * one brand colour for all WBW plugins, the Real Estate Manager role and duplicate library clean-up.
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

class WBWCORE_Services {

	const LOG  = 'wbwcore_log';
	const CAP  = 'manage_wbw_real_estate';
	const ROLE = 'wbw_re_manager';

	/** Same file name loaded twice under different handles: keep one. */
	const LIBS = array( 'leaflet.js', 'leaflet.css', 'leaflet.markercluster.js', 'markercluster.css', 'markercluster.default.css', 'pannellum.js', 'pannellum.css', 'chart.umd.js', 'chart.min.js', 'chart.js', 'swiper-bundle.min.js', 'swiper-bundle.min.css', 'glightbox.min.js', 'glightbox.min.css' );

	public static function init() {
		add_filter( 'wp_mail_from', array( __CLASS__, 'mail_from' ), 20 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'mail_from_name' ), 20 );
		add_action( 'phpmailer_init', array( __CLASS__, 'smtp' ), 20 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'mail_failed' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'design' ), 999 );
		add_action( 'wp_footer', array( __CLASS__, 'lead_events' ), 99 );
		add_action( 'wp_print_scripts', array( __CLASS__, 'dedupe_scripts' ), 1 );
		add_action( 'wp_print_styles', array( __CLASS__, 'dedupe_styles' ), 1 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'dedupe_scripts' ), 1 );
		add_shortcode( 'wbw_whatsapp_link', array( __CLASS__, 'sc_whatsapp' ) );
		// On init, because the texts of the settings can be translated from then on.
		add_action( 'init', array( __CLASS__, 'sms_hooks' ), 1 );
	}

	/** Sends the owner an SMS for the chosen events of other WBW plugins. */
	public static function sms_hooks() {
		foreach ( (array) WBWCORE_Settings::get( 'sms_events', array() ) as $event ) {
			$e = self::sms_events()[ $event ] ?? null;
			if ( $e ) {
				add_action(
					$e['hook'],
					static function ( $id = 0, $data = null ) use ( $event, $e ) {
						$name = is_array( $data ) ? ( $data['name'] ?? '' ) : ( is_array( $id ) ? ( $id['name'] ?? '' ) : '' );
						$num  = is_array( $id ) ? ( $id['id'] ?? '' ) : $id;
						self::notify(
							array(
								'to'      => '-',
								/* translators: 1: what happened, 2: site */
								'subject' => sprintf( __( '%1$s on %2$s', 'wbw-real-estate-core' ), $e['label'], get_bloginfo( 'name' ) ),
								'message' => trim( ( $num && is_scalar( $num ) ? '#' . $num . ' ' : '' ) . ( $name ? $name : '' ) ),
								'sms'     => 'admin',
								'event'   => $event,
							)
						);
					},
					20,
					2
				);
			}
		}
	}

	/** Events of other WBW plugins that can send the owner an SMS. */
	public static function sms_events() {
		return apply_filters(
			'wbw_re_sms_events',
			array(
				'inquiry'    => array( 'hook' => 'wbwiq_created', 'label' => __( 'New inquiry', 'wbw-real-estate-core' ), 'plugin' => 'WBW Property Inquiry Manager' ),
				'booking'    => array( 'hook' => 'wbwbk_booked', 'label' => __( 'New viewing request', 'wbw-real-estate-core' ), 'plugin' => 'WBW Property Appointment Booking' ),
				'callback'   => array( 'hook' => 'wbwcb_callback', 'label' => __( 'New call-back request', 'wbw-real-estate-core' ), 'plugin' => 'WBW Contact Buttons' ),
				'submission' => array( 'hook' => 'wbwsub_submitted', 'label' => __( 'New property submitted', 'wbw-real-estate-core' ), 'plugin' => 'WBW Property Submission' ),
			)
		);
	}

	public static function activate() {
		self::roles( (bool) WBWCORE_Settings::get( 'role_on', 1 ) );
		if ( false === get_option( WBWCORE_Settings::OPTION ) ) {
			add_option( WBWCORE_Settings::OPTION, WBWCORE_Settings::defaults() );
		}
	}

	public static function deactivate() {
		// The role stays so nobody loses access by accident; uninstall removes it.
	}

	/* ------------------------------------------------------------ roles */

	/** Adds or removes the "Real Estate Manager" role. Administrators always have the capability. */
	public static function roles( $on ) {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( self::CAP );
		}
		if ( ! $on ) {
			remove_role( self::ROLE );
			return;
		}
		if ( get_role( self::ROLE ) ) {
			return;
		}
		$caps = array( 'read', 'upload_files', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'publish_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'read_private_posts', 'edit_private_posts', 'delete_private_posts', 'manage_categories', 'moderate_comments', 'list_users', self::CAP );
		add_role( self::ROLE, __( 'Real Estate Manager', 'wbw-real-estate-core' ), array_fill_keys( $caps, true ) );
	}

	/** Who may open the WBW Real Estate dashboard. */
	public static function can_view() {
		return current_user_can( self::CAP ) || current_user_can( 'manage_options' );
	}

	/* ------------------------------------------------------------ email */

	public static function mail_from( $from ) {
		$e = WBWCORE_Settings::get( 'from_email' );
		return is_email( $e ) ? $e : $from;
	}

	public static function mail_from_name( $name ) {
		$n = WBWCORE_Settings::get( 'from_name' );
		return $n ? $n : $name;
	}

	public static function smtp( $mail ) {
		$o = WBWCORE_Settings::all();
		if ( empty( $o['smtp_on'] ) || ! $o['smtp_host'] ) {
			return;
		}
		$mail->isSMTP();
		$mail->Host       = $o['smtp_host']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mail->Port       = (int) $o['smtp_port']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mail->SMTPSecure = 'none' === $o['smtp_secure'] ? '' : $o['smtp_secure']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mail->SMTPAutoTLS = 'none' !== $o['smtp_secure']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( $o['smtp_user'] ) {
			$mail->SMTPAuth = true; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			$mail->Username = $o['smtp_user']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			$mail->Password = WBWCORE_Settings::secret( 'smtp_pass' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		}
		$mail->Timeout = 15; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	}

	public static function mail_failed( $error ) {
		if ( is_wp_error( $error ) ) {
			self::log( 'email', '', __( 'Email failed', 'wbw-real-estate-core' ), $error->get_error_message(), false );
		}
	}

	/* ------------------------------------------------------------ SMS and WhatsApp */

	/** "01712 345678" → "+8801712345678" with the default country code. */
	public static function phone( $number ) {
		$n = preg_replace( '/[^0-9+]/', '', (string) $number );
		if ( '' === $n ) {
			return '';
		}
		if ( 0 === strpos( $n, '00' ) ) {
			return '+' . substr( $n, 2 );
		}
		if ( '+' !== $n[0] ) {
			$cc = preg_replace( '/[^0-9]/', '', (string) WBWCORE_Settings::get( 'sms_country', '' ) );
			$n  = '+' . $cc . ltrim( $n, '0' );
		}
		return $n;
	}

	/**
	 * Sends a text message with the chosen provider.
	 *
	 * @return true|WP_Error
	 */
	public static function sms( $to, $message ) {
		$o        = WBWCORE_Settings::all();
		$to       = self::phone( $to );
		$message  = wp_strip_all_tags( (string) $message );
		/**
		 * Send SMS with your own provider: return true or a WP_Error to stop the built-in ones.
		 *
		 * @param null|true|WP_Error $sent    Null to let Core send it.
		 * @param string             $to      Number in +country format.
		 * @param string             $message Text.
		 * @param string             $provider Chosen provider.
		 */
		$custom = apply_filters( 'wbw_re_send_sms', null, $to, $message, $o['sms_provider'] );
		if ( null !== $custom ) {
			return $custom;
		}
		if ( ! $to || '' === $message ) {
			return new WP_Error( 'wbwcore_sms', __( 'A phone number and a message are needed.', 'wbw-real-estate-core' ) );
		}
		if ( 'twilio' === $o['sms_provider'] ) {
			$token = WBWCORE_Settings::secret( 'twilio_token' );
			if ( ! $o['twilio_sid'] || ! $token || ! $o['twilio_from'] ) {
				return new WP_Error( 'wbwcore_sms', __( 'Add the Twilio account SID, auth token and sender number.', 'wbw-real-estate-core' ) );
			}
			$r = wp_remote_post(
				'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $o['twilio_sid'] ) . '/Messages.json',
				array(
					'timeout' => 15,
					'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $o['twilio_sid'] . ':' . $token ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
					'body'    => array( 'To' => $to, 'From' => $o['twilio_from'], 'Body' => $message ),
				)
			);
		} elseif ( 'http' === $o['sms_provider'] && $o['sms_url'] ) {
			$url = str_replace( array( '{to}', '{message}' ), array( rawurlencode( $to ), rawurlencode( $message ) ), $o['sms_url'] );
			$r   = 'POST' === $o['sms_method'] ? wp_remote_post( $url, array( 'timeout' => 15 ) ) : wp_remote_get( $url, array( 'timeout' => 15 ) );
		} else {
			return new WP_Error( 'wbwcore_sms', __( 'No SMS provider is chosen.', 'wbw-real-estate-core' ) );
		}
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code < 200 || $code >= 300 ) {
			/* translators: %d: HTTP status */
			return new WP_Error( 'wbwcore_sms', sprintf( __( 'The SMS provider answered with status %d.', 'wbw-real-estate-core' ), $code ) . ' ' . wp_trim_words( wp_strip_all_tags( wp_remote_retrieve_body( $r ) ), 20 ) );
		}
		return true;
	}

	/** wa.me link to the site's WhatsApp number (or another number) with a message. */
	public static function whatsapp_url( $message = '', $number = '' ) {
		$num = preg_replace( '/[^0-9]/', '', self::phone( $number ? $number : WBWCORE_Settings::get( 'wa_number' ) ) );
		if ( ! $num ) {
			return '';
		}
		$msg = '' !== $message ? $message : WBWCORE_Settings::get( 'wa_message' );
		return 'https://wa.me/' . $num . ( $msg ? '?text=' . rawurlencode( $msg ) : '' );
	}

	/** [wbw_whatsapp_link text="Chat on WhatsApp" message=""] */
	public static function sc_whatsapp( $atts ) {
		$a   = shortcode_atts( array( 'text' => __( 'Chat on WhatsApp', 'wbw-real-estate-core' ), 'message' => '', 'number' => '' ), $atts, 'wbw_whatsapp_link' );
		$url = self::whatsapp_url( $a['message'], $a['number'] );
		return $url ? '<a class="wbwcore-wa" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $a['text'] ) . '</a>' : '';
	}

	/** Sends a WhatsApp text through the WhatsApp Cloud API (needs Meta approval). */
	public static function whatsapp_send( $to, $message ) {
		$o     = WBWCORE_Settings::all();
		$token = WBWCORE_Settings::secret( 'wa_token' );
		if ( empty( $o['wa_cloud'] ) || ! $token || ! $o['wa_phone_id'] ) {
			return new WP_Error( 'wbwcore_wa', __( 'The WhatsApp Cloud API is not set up.', 'wbw-real-estate-core' ) );
		}
		$r = wp_remote_post(
			'https://graph.facebook.com/v19.0/' . rawurlencode( $o['wa_phone_id'] ) . '/messages',
			array(
				'timeout' => 15,
				'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'messaging_product' => 'whatsapp', 'to' => ltrim( self::phone( $to ), '+' ), 'type' => 'text', 'text' => array( 'body' => wp_strip_all_tags( $message ) ) ) ),
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		/* translators: %d: HTTP status */
		return ( $code >= 200 && $code < 300 ) ? true : new WP_Error( 'wbwcore_wa', sprintf( __( 'WhatsApp answered with status %d.', 'wbw-real-estate-core' ), $code ) );
	}

	/* ------------------------------------------------------------ notifications */

	/**
	 * One notification by email and, if asked, SMS and WhatsApp. Every attempt is logged.
	 *
	 * @param array $args to (email, default: notification email; "-" for no email), subject, message, sms (number or "admin"),
	 *                    whatsapp (number), event (short name, e.g. inquiry), html (bool).
	 * @return array channel => true|WP_Error
	 */
	public static function notify( $args ) {
		$a = wp_parse_args(
			$args,
			array( 'to' => '', 'subject' => '', 'message' => '', 'sms' => '', 'whatsapp' => '', 'event' => 'general', 'html' => false )
		);
		$a      = apply_filters( 'wbw_re_notification', $a );
		$result = array();
		$to     = $a['to'] ? $a['to'] : ( WBWCORE_Settings::get( 'notify_email' ) ? WBWCORE_Settings::get( 'notify_email' ) : get_option( 'admin_email' ) );
		if ( '-' !== $to && $to && ( $a['subject'] || $a['message'] ) ) {
			$headers = $a['html'] ? array( 'Content-Type: text/html; charset=UTF-8' ) : array();
			$ok      = wp_mail( $to, $a['subject'] ? $a['subject'] : get_bloginfo( 'name' ), $a['message'], $headers );
			$result['email'] = $ok ? true : new WP_Error( 'wbwcore_mail', __( 'wp_mail() could not send the email.', 'wbw-real-estate-core' ) );
			self::log( $a['event'], is_array( $to ) ? implode( ', ', $to ) : $to, $a['subject'], 'email', $ok );
		}
		$sms = 'admin' === $a['sms'] ? WBWCORE_Settings::get( 'notify_sms_to' ) : $a['sms'];
		if ( $sms ) {
			$plain         = trim( ( $a['subject'] ? $a['subject'] . ': ' : '' ) . wp_strip_all_tags( $a['message'] ) );
			$result['sms'] = self::sms( $sms, mb_substr( $plain, 0, 320 ) );
			self::log( $a['event'], $sms, $a['subject'], 'sms' . ( is_wp_error( $result['sms'] ) ? ': ' . $result['sms']->get_error_message() : '' ), true === $result['sms'] );
		}
		if ( $a['whatsapp'] ) {
			$result['whatsapp'] = self::whatsapp_send( $a['whatsapp'], trim( $a['subject'] . "\n" . wp_strip_all_tags( $a['message'] ) ) );
			self::log( $a['event'], $a['whatsapp'], $a['subject'], 'whatsapp', true === $result['whatsapp'] );
		}
		do_action( 'wbw_re_notification_sent', $a, $result );
		return $result;
	}

	/** Keeps the last 50 notifications: time, event, to, subject, channel, ok. Message text is not kept. */
	public static function log( $event, $to, $subject, $channel, $ok ) {
		if ( ! WBWCORE_Settings::get( 'log_on', 1 ) ) {
			return;
		}
		$log = get_option( self::LOG, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'event'   => sanitize_key( $event ),
				'to'      => self::hide_address( (string) $to ),
				'subject' => mb_substr( wp_strip_all_tags( (string) $subject ), 0, 120 ),
				'channel' => mb_substr( (string) $channel, 0, 160 ),
				'ok'      => (bool) $ok,
			)
		);
		update_option( self::LOG, array_slice( $log, 0, 50 ), false );
	}

	/** "ra****@gmail.com", "+88017*****78" – the log is useful without holding full addresses. */
	private static function hide_address( $to ) {
		return implode(
			', ',
			array_map(
				static function ( $t ) {
					$t = trim( $t );
					if ( false !== strpos( $t, '@' ) ) {
						list( $u, $d ) = explode( '@', $t, 2 );
						return mb_substr( $u, 0, 2 ) . '****@' . $d;
					}
					return strlen( $t ) > 6 ? substr( $t, 0, 6 ) . str_repeat( '*', max( 0, strlen( $t ) - 8 ) ) . substr( $t, -2 ) : $t;
				},
				explode( ',', $to )
			)
		);
	}

	/* ------------------------------------------------------------ analytics */

	public static function head() {
		$o = WBWCORE_Settings::all();
		if ( is_admin() || ( is_user_logged_in() && current_user_can( 'manage_options' ) && apply_filters( 'wbw_re_skip_admin_tracking', true ) ) ) {
			return;
		}
		if ( preg_match( '/^G-[A-Z0-9]{4,}$/', (string) $o['ga4'] ) ) {
			echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id=" . esc_attr( $o['ga4'] ) . "\"></script>\n<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config'," . wp_json_encode( $o['ga4'] ) . ");</script>\n";
		}
		if ( preg_match( '/^\d{8,20}$/', (string) $o['pixel'] ) ) {
			echo "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init'," . wp_json_encode( $o['pixel'] ) . ");fbq('track','PageView');</script>\n";
		}
	}

	/** Lead events for GA4 and Meta Pixel from the forms and buttons of the WBW plugins. */
	public static function lead_events() {
		$o = WBWCORE_Settings::all();
		if ( empty( $o['track_leads'] ) || ( ! $o['ga4'] && ! $o['pixel'] ) || ( is_user_logged_in() && current_user_can( 'manage_options' ) ) ) {
			return;
		}
		?>
<script>(function(){function ev(g,f,p){try{if(window.gtag){gtag('event',g,p||{});}if(window.fbq){fbq('track',f,p||{});}}catch(e){}}
document.addEventListener('submit',function(e){var f=e.target;if(!f||!f.closest)return;var w=f.closest('[class*="wbwiq"],[class*="wbwbk"],[class*="wbwcb"],[class*="wbwal"],[class*="wbwmsg"],[class*="wbw-pd"]');if(w){ev('generate_lead','Lead',{form:(w.className||'').split(' ')[0]});}},true);
document.addEventListener('click',function(e){var a=e.target&&e.target.closest?e.target.closest('a[href^="tel:"],a[href*="wa.me/"],a[href*="api.whatsapp.com"],a[href^="mailto:"]'):null;if(a){var h=a.getAttribute('href');ev('contact','Contact',{method:h.indexOf('tel:')===0?'phone':(h.indexOf('mailto:')===0?'email':'whatsapp')});}},true);})();</script>
		<?php
	}

	/* ------------------------------------------------------------ design */

	/** CSS variables of every WBW real estate plugin. */
	public static function accent_vars() {
		return apply_filters( 'wbw_re_accent_vars', array( '--wbw-accent', '--wbw-pl-accent', '--wbw-pl-price', '--wbw-pl-btn', '--wbw-ps-accent', '--wbw-pd-accent', '--wbwmap-accent', '--wbwfav-accent', '--wbwcmp-accent', '--wbwmc-accent', '--wbwag-accent', '--wbwiq-accent', '--wbwbk-accent', '--wbwsub-accent', '--wbwua-accent', '--wbwmsg-accent', '--wbwcb-accent', '--wbwal-accent', '--wbwpg-accent', '--wbwvt-accent', '--wbwfp-accent', '--wbwrv-accent', '--wbwic-accent', '--wbwai-accent', '--wbwloc-accent' ) );
	}

	public static function design_css() {
		$o     = WBWCORE_Settings::all();
		$color = sanitize_hex_color( $o['brand_color'] ) ? sanitize_hex_color( $o['brand_color'] ) : '#0e7c66';
		$font  = trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', (string) $o['brand_font'] ) );
		$css   = ':root{--wbwre-primary:' . $color . ';--wbwre-radius:' . (int) $o['brand_radius'] . 'px;' . ( $font ? '--wbwre-font:' . $font . ';' : '' ) . '}';
		if ( ! empty( $o['brand_on'] ) ) {
			$vars = '';
			foreach ( self::accent_vars() as $v ) {
				$vars .= $v . ':' . $color . '!important;';
			}
			// Declared on every WBW container, so it also wins over a colour a plugin sets on its own box.
			$css .= ':root,[class^="wbw"],[class*=" wbw"]{' . $vars . '}';
			if ( $font ) {
				$css .= '[class^="wbw"],[class*=" wbw"]{font-family:' . $font . '}';
			}
		}
		return $css;
	}

	public static function design() {
		wp_register_style( 'wbwcore-design', false, array(), WBWCORE_VERSION );
		wp_enqueue_style( 'wbwcore-design' );
		wp_add_inline_style( 'wbwcore-design', self::design_css() );
	}

	/* ------------------------------------------------------------ duplicate libraries */

	public static function dedupe_scripts() {
		if ( WBWCORE_Settings::get( 'dedupe', 1 ) ) {
			self::dedupe( wp_scripts() );
		}
	}

	public static function dedupe_styles() {
		if ( WBWCORE_Settings::get( 'dedupe', 1 ) ) {
			self::dedupe( wp_styles() );
		}
	}

	/**
	 * When the same library file (e.g. leaflet.js) is queued under two handles, the second becomes
	 * an empty alias that depends on the first, so the browser loads it once and nothing breaks.
	 *
	 * @param WP_Dependencies $deps Scripts or styles.
	 * @return string[] Handles turned into aliases.
	 */
	public static function dedupe( $deps ) {
		$libs   = apply_filters( 'wbw_re_dedupe_files', self::LIBS );
		$seen   = array();
		$merged = array();
		$queue  = $deps->queue;
		$all    = array();
		$walk   = static function ( $h ) use ( &$walk, &$all, $deps ) {
			if ( isset( $all[ $h ] ) || ! isset( $deps->registered[ $h ] ) ) {
				return;
			}
			$all[ $h ] = true;
			foreach ( (array) $deps->registered[ $h ]->deps as $d ) {
				$walk( $d );
			}
		};
		foreach ( $queue as $h ) {
			$walk( $h );
		}
		foreach ( array_keys( $all ) as $h ) {
			$obj = $deps->registered[ $h ];
			if ( ! $obj->src || ! is_string( $obj->src ) ) {
				continue;
			}
			$file = strtolower( basename( wp_parse_url( $obj->src, PHP_URL_PATH ) ) );
			if ( ! in_array( $file, $libs, true ) ) {
				continue;
			}
			if ( ! isset( $seen[ $file ] ) ) {
				$seen[ $file ] = $h;
				continue;
			}
			$keep = $seen[ $file ];
			if ( in_array( $h, (array) $deps->registered[ $keep ]->deps, true ) ) {
				continue;
			}
			$obj->src  = false;
			$obj->deps = array_values( array_unique( array_merge( (array) $obj->deps, array( $keep ) ) ) );
			$merged[]  = $h . ' → ' . $keep;
		}
		if ( $merged ) {
			$prev = (array) get_transient( 'wbwcore_dedupe' );
			set_transient( 'wbwcore_dedupe', array_slice( array_values( array_unique( array_merge( $merged, $prev ) ) ), 0, 20 ), WEEK_IN_SECONDS );
		}
		return $merged;
	}
}
