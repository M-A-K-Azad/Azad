<?php
/**
 * "Message the agent" button and pop-up, the inbox, shortcodes and blocks.
 *
 * @package WBWMessaging
 */

defined( 'ABSPATH' ) || exit;

class WBWMSG_Front {

	private static $dialog = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'wbw_messages', array( __CLASS__, 'inbox' ) );
		add_shortcode( 'wbw_message_button', array( __CLASS__, 'button_shortcode' ) );
		add_filter( 'wbw_pd_agent_buttons', array( __CLASS__, 'details_button' ), 20, 2 );
		add_filter( 'the_content', array( __CLASS__, 'property_button' ), 30 );
		add_action( 'wp_footer', array( __CLASS__, 'dialog' ) );
	}

	public static function register() {
		wp_register_style( 'wbwmsg', WBWMSG_URL . 'assets/messages.css', array(), WBWMSG_VERSION );
		wp_register_script( 'wbwmsg', WBWMSG_URL . 'assets/messages.js', array(), WBWMSG_VERSION, true );
		$o = WBWMSG_Core::options();
		wp_localize_script(
			'wbwmsg',
			'WBWMSG',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wbwmsg' ),
				'poll'    => max( 5, (int) $o['poll'] ),
				'maxMb'   => (int) $o['max_mb'],
				'sending' => __( 'Sending…', 'wbw-messaging' ),
				'failed'  => __( 'The message was not sent. Please try again.', 'wbw-messaging' ),
				'tooBig'  => __( 'This file is too large.', 'wbw-messaging' ),
				'sent'    => __( 'Sent! The agent will answer you here and by email.', 'wbw-messaging' ),
				'open'    => __( 'Open the conversation', 'wbw-messaging' ),
				'title'   => __( 'Messages', 'wbw-messaging' ),
			)
		);
		wp_register_script( 'wbwmsg-block', WBWMSG_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWMSG_VERSION, true );
		register_block_type(
			'wbw/messages',
			array(
				'editor_script'   => 'wbwmsg-block',
				'render_callback' => static function () {
					return self::inbox();
				},
			)
		);
		register_block_type(
			'wbw/message-button',
			array(
				'editor_script'   => 'wbwmsg-block',
				'attributes'      => array(
					'property' => array( 'type' => 'number', 'default' => 0 ),
					'label'    => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => static function ( $a ) {
					return self::button_shortcode( array( 'property' => $a['property'], 'label' => $a['label'] ) );
				},
			)
		);
	}

	private static function enqueue() {
		wp_enqueue_style( 'wbwmsg' );
		wp_enqueue_script( 'wbwmsg' );
	}

	private static function style() {
		return '--wbwmsg-accent:' . esc_attr( WBWMSG_Core::options()['accent'] );
	}

	private static function icon( $name ) {
		$p = array(
			'chat'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12z"/>',
			'clip'  => '<path d="M21.4 11.1l-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/>',
			'send'  => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
			'back'  => '<path d="M15 18l-6-6 6-6"/>',
			'file'  => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
			'dots'  => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
			'close' => '<path d="M18 6L6 18M6 6l12 12"/>',
		);
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $name ] . '</svg>';
	}

	/* ------------------------------------------------------------ button */

	/** Can the current visitor message about this property? (Not on their own listing.) */
	private static function show_button( $property_id ) {
		if ( ! $property_id || 'publish' !== get_post_status( $property_id ) ) {
			return false;
		}
		if ( class_exists( 'WBWPM_Data' ) ) {
			$d = WBWPM_Data::get( $property_id );
			if ( ! empty( $d['is_closed'] ) ) {
				return false;
			}
		}
		list( $owner ) = WBWMSG_Core::recipient( $property_id );
		return $owner && (int) $owner !== get_current_user_id();
	}

	public static function button( $property_id, $label = '', $class = 'wbwmsg-btn' ) {
		if ( ! self::show_button( $property_id ) ) {
			return '';
		}
		self::enqueue();
		self::$dialog = (int) $property_id;
		$label        = $label ? $label : WBWMSG_Core::options()['button'];
		if ( ! is_user_logged_in() ) {
			$back = get_permalink( $property_id ) . '#wbwmsg-open';
			return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wp_login_url( $back ) ) . '" data-wbwmsg-login>' . self::icon( 'chat' ) . esc_html( $label ) . '</a>';
		}
		return '<button type="button" class="' . esc_attr( $class ) . '" data-wbwmsg-open="' . (int) $property_id . '">' . self::icon( 'chat' ) . esc_html( $label ) . '</button>';
	}

	public static function details_button( $btns, $d ) {
		if ( empty( $d['id'] ) || ! WBWMSG_Core::options()['on_property'] ) {
			return $btns;
		}
		return self::button( (int) $d['id'], '', 'wbw-pd-btn is-msg' ) . $btns;
	}

	/** Without Details Pro: the button under the property text. */
	public static function property_button( $content ) {
		if ( self::$dialog || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() || ! WBWMSG_Core::options()['on_property'] || defined( 'WBWPD_VERSION' ) ) {
			return $content;
		}
		$b = self::button( get_the_ID() );
		return $b ? $content . '<p class="wbwmsg-cta">' . $b . '</p>' : $content;
	}

	public static function button_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'property' => 0, 'label' => '' ), (array) $atts, 'wbw_message_button' );
		$pid  = absint( $atts['property'] );
		if ( ! $pid && 'wbw_property' === get_post_type() ) {
			$pid = get_the_ID();
		}
		$b = self::button( $pid, sanitize_text_field( $atts['label'] ) );
		return $b ? '<span class="wbwmsg-wrap" style="' . self::style() . '">' . $b . '</span>' : '';
	}

	/** The pop-up with the first message, printed once per page. */
	public static function dialog() {
		if ( ! self::$dialog || ! is_user_logged_in() ) {
			return;
		}
		$pid  = self::$dialog;
		$o    = WBWMSG_Core::options();
		$code = class_exists( 'WBWPM_Data' ) ? (string) ( WBWPM_Data::get( $pid )['code'] ?? '' ) : '';
		$text = strtr( $o['prefill'], array( '{title}' => get_the_title( $pid ), '{code}' => $code ? $code : '#' . $pid ) );
		list( $owner, $agent ) = WBWMSG_Core::recipient( $pid );
		$name = $agent ? get_the_title( $agent ) : WBWMSG_Core::name( $owner );
		?>
		<dialog class="wbwmsg-dialog" id="wbwmsg-dialog" style="<?php echo esc_attr( self::style() ); ?>" aria-labelledby="wbwmsg-dt">
			<form class="wbwmsg-start" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<button type="button" class="wbwmsg-x" data-wbwmsg-close aria-label="<?php esc_attr_e( 'Close', 'wbw-messaging' ); ?>"><?php echo self::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<div class="wbwmsg-to">
					<?php echo WBWMSG_Core::avatar( $owner, 48 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div><strong id="wbwmsg-dt"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Message %s', 'wbw-messaging' ), $name ) ); ?></strong><span><?php echo esc_html( get_the_title( $pid ) ); ?></span></div>
				</div>
				<label class="screen-reader-text" for="wbwmsg-first"><?php esc_html_e( 'Your message', 'wbw-messaging' ); ?></label>
				<textarea id="wbwmsg-first" name="text" rows="5" maxlength="3000" required><?php echo esc_textarea( $text ); ?></textarea>
				<input type="hidden" name="action" value="wbwmsg_send"><input type="hidden" name="property" value="<?php echo (int) $pid; ?>">
				<?php wp_nonce_field( 'wbwmsg', 'nonce' ); ?>
				<p class="wbwmsg-status" role="status" aria-live="polite"></p>
				<div class="wbwmsg-dlg-foot"><small><?php esc_html_e( 'Your name and account email are shared with the agent so they can answer you.', 'wbw-messaging' ); ?></small><button type="submit" class="wbwmsg-btn"><?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Send', 'wbw-messaging' ); ?></button></div>
			</form>
		</dialog>
		<?php
	}

	/* ------------------------------------------------------------ inbox */

	public static function time( $mysql ) {
		$ts = strtotime( $mysql . ' UTC' );
		if ( time() - $ts < DAY_IN_SECONDS && wp_date( 'Ymd', $ts ) === wp_date( 'Ymd' ) ) {
			return wp_date( get_option( 'time_format' ), $ts );
		}
		return wp_date( time() - $ts < 6 * DAY_IN_SECONDS ? 'D' : 'j M', $ts );
	}

	public static function bubble( $m, $user_id ) {
		$mine = (int) $m['sender_id'] === (int) $user_id;
		$h    = '<div class="wbwmsg-b' . ( $mine ? ' is-mine' : '' ) . '" data-id="' . (int) $m['id'] . '">';
		if ( '' !== $m['file_path'] ) {
			$url = WBWMSG_Core::file_url( $m['id'] );
			if ( 0 === strpos( $m['file_type'], 'image/' ) ) {
				$h .= '<a class="wbwmsg-img" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $m['file_name'] ) . '" loading="lazy"></a>';
			} else {
				$h .= '<a class="wbwmsg-file" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . self::icon( 'file' ) . '<span>' . esc_html( $m['file_name'] ) . '<small>' . esc_html( size_format( (int) $m['file_size'] ) ) . '</small></span></a>';
			}
		}
		if ( '' !== $m['body'] ) {
			$h .= '<p>' . nl2br( make_clickable( esc_html( $m['body'] ) ) ) . '</p>';
		}
		$ts = strtotime( $m['created'] . ' UTC' );
		$h .= '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '">' . esc_html( wp_date( get_option( 'time_format' ), $ts ) ) . '</time></div>';
		return str_replace( '<a href=', '<a rel="nofollow ugc noopener" target="_blank" href=', $h );
	}

	private static function day( $mysql ) {
		$ts = strtotime( $mysql . ' UTC' );
		if ( wp_date( 'Ymd', $ts ) === wp_date( 'Ymd' ) ) {
			return __( 'Today', 'wbw-messaging' );
		}
		if ( wp_date( 'Ymd', $ts ) === wp_date( 'Ymd', time() - DAY_IN_SECONDS ) ) {
			return __( 'Yesterday', 'wbw-messaging' );
		}
		return wp_date( get_option( 'date_format' ), $ts );
	}

	/** [wbw_messages] and the Messages section of My Account. */
	public static function inbox( $atts = array() ) {
		self::enqueue();
		if ( ! is_user_logged_in() ) {
			return '<div class="wbwmsg wbwmsg-guest" style="' . self::style() . '"><p>' . esc_html__( 'Please log in to read your messages.', 'wbw-messaging' ) . '</p><a class="wbwmsg-btn" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-messaging' ) . '</a></div>';
		}
		$uid     = get_current_user_id();
		$threads = WBWMSG_Store::user_threads( $uid );
		$tid     = isset( $_GET['thread'] ) ? absint( $_GET['thread'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$current = $tid ? WBWMSG_Store::thread( $tid ) : null;
		if ( $current && ! WBWMSG_Core::can_see( $current ) ) {
			$current = null;
		}
		$picked = (bool) $current;
		if ( ! $current && $threads ) {
			$current = $threads[0];
		}
		$note = '';
		$msgs = array( 'hidden' => __( 'The conversation was moved out of your inbox. It comes back if a new message arrives.', 'wbw-messaging' ), 'reported' => __( 'Thank you. The site owner will look at this conversation.', 'wbw-messaging' ) );
		$key  = isset( $_GET['wbwmsg_msg'] ) ? sanitize_key( $_GET['wbwmsg_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $msgs[ $key ] ) ) {
			$note = '<p class="wbwmsg-note">' . esc_html( $msgs[ $key ] ) . '</p>';
		}
		if ( ! empty( $_GET['wbwmsg_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$note .= '<p class="wbwmsg-note is-err">' . esc_html( sanitize_text_field( wp_unslash( $_GET['wbwmsg_err'] ) ) ) . '</p>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! $threads && ! $current ) {
			$search = get_post_type_archive_link( 'wbw_property' );
			return '<div class="wbwmsg wbwmsg-empty" style="' . self::style() . '">' . $note . '<span class="wbwmsg-empty-i">' . self::icon( 'chat' ) . '</span><h3>' . esc_html__( 'No messages yet', 'wbw-messaging' ) . '</h3><p>' . esc_html__( 'Found a home you like? Click "Message the agent" on the property page. Your conversations appear here.', 'wbw-messaging' ) . '</p>' . ( $search ? '<a class="wbwmsg-btn" href="' . esc_url( $search ) . '">' . esc_html__( 'Find properties', 'wbw-messaging' ) . '</a>' : '' ) . '</div>';
		}
		if ( $current ) {
			WBWMSG_Core::mark_read( $current, $uid );
		}
		$base = remove_query_arg( array( 'thread', 'wbwmsg_msg', 'wbwmsg_err' ) );
		$list = '';
		foreach ( $threads as $t ) {
			$other  = WBWMSG_Core::other( $t, $uid );
			$side   = WBWMSG_Core::side( $t, $uid );
			$unread = $side ? (int) $t[ $side . '_unread' ] : 0;
			if ( $current && (int) $t['id'] === (int) $current['id'] ) {
				$unread = 0;
			}
			$thumb = $t['property_id'] && has_post_thumbnail( $t['property_id'] ) ? get_the_post_thumbnail( $t['property_id'], 'thumbnail', array( 'class' => 'wbwmsg-pthumb', 'alt' => '', 'loading' => 'lazy' ) ) : '';
			$list .= '<a class="wbwmsg-row' . ( $current && (int) $t['id'] === (int) $current['id'] ? ' is-active' : '' ) . ( $unread ? ' is-unread' : '' ) . '" href="' . esc_url( add_query_arg( 'thread', (int) $t['id'], $base ) ) . '#wbwmsg" data-thread="' . (int) $t['id'] . '">';
			$list .= '<span class="wbwmsg-row-av">' . WBWMSG_Core::avatar( $other, 44 ) . $thumb . '</span><span class="wbwmsg-row-b"><span class="wbwmsg-row-top"><strong>' . esc_html( WBWMSG_Core::name( $other ) ) . '</strong><time>' . esc_html( self::time( $t['updated'] ) ) . '</time></span>';
			$list .= '<span class="wbwmsg-row-sub">' . esc_html( $t['subject'] ) . '</span><span class="wbwmsg-row-last">' . ( (int) $t['last_sender'] === $uid ? esc_html__( 'You:', 'wbw-messaging' ) . ' ' : '' ) . esc_html( wp_trim_words( $t['last_text'], 12 ) ) . '</span></span>';
			$list .= $unread ? '<b class="wbwmsg-dot">' . (int) $unread . '</b>' : '';
			$list .= '</a>';
		}
		$h  = '<div class="wbwmsg wbwmsg-inbox ' . ( $picked ? 'is-chat' : 'is-list' ) . '" id="wbwmsg" style="' . self::style() . '">' . $note;
		$h .= '<aside class="wbwmsg-list" aria-label="' . esc_attr__( 'Conversations', 'wbw-messaging' ) . '"><div class="wbwmsg-list-h"><strong>' . esc_html__( 'Conversations', 'wbw-messaging' ) . '</strong><span>' . count( $threads ) . '</span></div>' . $list . '</aside>';
		$h .= $current ? self::conversation( $current, $uid, $base ) : '';
		return $h . '</div>';
	}

	private static function conversation( $t, $uid, $base ) {
		$other = WBWMSG_Core::other( $t, $uid );
		$side  = WBWMSG_Core::side( $t, $uid );
		$role  = 'buyer' === $side ? ( $t['agent_id'] ? __( 'Agent', 'wbw-messaging' ) : __( 'Owner', 'wbw-messaging' ) ) : __( 'Interested in your property', 'wbw-messaging' );
		$msgs  = WBWMSG_Store::messages( $t['id'] );
		$last  = $msgs ? (int) end( $msgs )['id'] : 0;
		$h     = '<section class="wbwmsg-chat" data-thread="' . (int) $t['id'] . '" data-after="' . $last . '">';
		$h    .= '<header class="wbwmsg-chat-h"><a class="wbwmsg-back" href="' . esc_url( $base ) . '#wbwmsg" aria-label="' . esc_attr__( 'All conversations', 'wbw-messaging' ) . '">' . self::icon( 'back' ) . '</a>' . WBWMSG_Core::avatar( $other, 42 ) . '<div class="wbwmsg-who"><strong>' . esc_html( WBWMSG_Core::name( $other ) ) . '</strong><span>' . esc_html( $role ) . '</span></div>';
		$menu  = '<a href="' . esc_url( WBWMSG_Core::action_url( $t['id'], 'hide' ) ) . '">' . esc_html__( 'Move out of inbox', 'wbw-messaging' ) . '</a>';
		if ( 'owner' === $side ) {
			$menu .= '<a href="' . esc_url( WBWMSG_Core::action_url( $t['id'], 'open' === $t['status'] ? 'close' : 'open' ) ) . '">' . ( 'open' === $t['status'] ? esc_html__( 'Close conversation', 'wbw-messaging' ) : esc_html__( 'Open conversation again', 'wbw-messaging' ) ) . '</a>';
		}
		if ( ! $t['reported'] ) {
			$menu .= '<a href="' . esc_url( WBWMSG_Core::action_url( $t['id'], 'report' ) ) . '" class="is-danger" data-wbwmsg-confirm="' . esc_attr__( 'Report this conversation to the site owner?', 'wbw-messaging' ) . '">' . esc_html__( 'Report', 'wbw-messaging' ) . '</a>';
		}
		$h .= '<details class="wbwmsg-menu"><summary aria-label="' . esc_attr__( 'More', 'wbw-messaging' ) . '">' . self::icon( 'dots' ) . '</summary><div>' . $menu . '</div></details></header>';
		if ( $t['property_id'] && get_post( $t['property_id'] ) ) {
			$pid   = (int) $t['property_id'];
			$price = class_exists( 'WBWPM_Data' ) ? (string) ( WBWPM_Data::get( $pid )['price_html'] ?? '' ) : '';
			$h    .= '<a class="wbwmsg-prop" href="' . esc_url( get_permalink( $pid ) ) . '">' . ( has_post_thumbnail( $pid ) ? get_the_post_thumbnail( $pid, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) : '' ) . '<span><strong>' . esc_html( get_the_title( $pid ) ) . '</strong>' . ( $price ? '<em>' . wp_kses_post( $price ) . '</em>' : '' ) . '</span><span class="wbwmsg-prop-go">' . esc_html__( 'View', 'wbw-messaging' ) . ' →</span></a>';
		}
		$h  .= '<div class="wbwmsg-msgs" role="log" aria-live="polite" aria-label="' . esc_attr__( 'Messages', 'wbw-messaging' ) . '">';
		$day = '';
		foreach ( $msgs as $m ) {
			$d = self::day( $m['created'] );
			if ( $d !== $day ) {
				$h  .= '<div class="wbwmsg-day"><span>' . esc_html( $d ) . '</span></div>';
				$day = $d;
			}
			$h .= self::bubble( $m, $uid );
		}
		$h .= '</div>';
		if ( 'open' !== $t['status'] ) {
			$h .= '<p class="wbwmsg-closed">' . esc_html__( 'This conversation is closed. No new messages can be sent.', 'wbw-messaging' ) . '</p>';
		} elseif ( $side ) {
			$o  = WBWMSG_Core::options();
			$h .= '<form class="wbwmsg-compose" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
			$h .= '<input type="hidden" name="action" value="wbwmsg_send"><input type="hidden" name="thread" value="' . (int) $t['id'] . '">' . wp_nonce_field( 'wbwmsg', 'nonce', false, false );
			if ( $o['files'] ) {
				/* translators: %d: megabytes */
				$h .= '<label class="wbwmsg-attach" title="' . esc_attr( sprintf( __( 'Add a photo or PDF (up to %d MB)', 'wbw-messaging' ), (int) $o['max_mb'] ) ) . '">' . self::icon( 'clip' ) . '<input type="file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf"><span class="screen-reader-text">' . esc_html__( 'Add a file', 'wbw-messaging' ) . '</span></label>';
			}
			$h .= '<div class="wbwmsg-field"><span class="wbwmsg-chip" hidden></span><label class="screen-reader-text" for="wbwmsg-text-' . (int) $t['id'] . '">' . esc_html__( 'Your message', 'wbw-messaging' ) . '</label><textarea id="wbwmsg-text-' . (int) $t['id'] . '" name="text" rows="1" maxlength="3000" placeholder="' . esc_attr__( 'Write a message…', 'wbw-messaging' ) . '"></textarea></div>';
			$h .= '<button type="submit" class="wbwmsg-send" aria-label="' . esc_attr__( 'Send', 'wbw-messaging' ) . '">' . self::icon( 'send' ) . '</button></form>';
			$h .= '<p class="wbwmsg-tip">' . esc_html__( 'Enter sends, Shift + Enter makes a new line. Never send money before you have seen the property.', 'wbw-messaging' ) . '</p>';
		}
		return $h . '</section>';
	}
}
