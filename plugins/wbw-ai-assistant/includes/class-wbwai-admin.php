<?php
/**
 * Properties → AI Assistant: dashboard, conversations, settings and How to Use.
 *
 * @package WBWAIAssistant
 */

defined( 'ABSPATH' ) || exit;

class WBWAI_Admin {

	const PAGE = 'wbwai';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 29 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwai_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'admin_post_wbwai_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_wbwai_delete_all', array( __CLASS__, 'handle_delete_all' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAI_FILE ), array( __CLASS__, 'action_links' ) );
	}

	private static function base() {
		return post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
	}

	public static function url( $args = array(), $tab = '' ) {
		return add_query_arg( $args, admin_url( self::base() . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW AI Property Assistant', 'wbw-ai-assistant' );
		$l = __( 'AI Assistant', 'wbw-ai-assistant' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, $l, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, $l, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'settings' ) ) . '">' . esc_html__( 'Settings', 'wbw-ai-assistant' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWAI_URL . 'assets/wbwre-admin.css', array(), WBWAI_VERSION );
		wp_enqueue_style( 'wbwai-admin', WBWAI_URL . 'assets/admin.css', array( 'wbwre-admin' ), WBWAI_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWAI_URL . 'assets/wbwre-tabs.js', array( 'jquery' ), WBWAI_VERSION, true );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script(
			'wbwre-tabs',
			'jQuery(function($){$(".wbwai-color").wpColorPicker();function p(){var v=$("#wbwai_provider").val();$("[data-prov]").each(function(){$(this).toggle(String($(this).data("prov")).split(" ").indexOf(v)>-1);});}$("#wbwai_provider").on("change",p);p();});'
		);
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwai_group', WBWAI_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = WBWAI_Core::defaults();

		// The API key is kept in its own option (not autoloaded) and never printed back.
		if ( ! empty( $in['remove_key'] ) ) {
			delete_option( WBWAI_Core::KEY_OPTION );
		} elseif ( isset( $in['api_key_new'] ) && '' !== trim( (string) $in['api_key_new'] ) ) {
			$key = preg_replace( '/\s+/', '', sanitize_text_field( (string) $in['api_key_new'] ) );
			delete_option( WBWAI_Core::KEY_OPTION );
			add_option( WBWAI_Core::KEY_OPTION, $key, '', false );
		}

		$text = static function ( $k ) use ( $in, $def ) {
			return isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $def[ $k ];
		};
		$area = static function ( $k ) use ( $in, $def ) {
			return isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : $def[ $k ];
		};
		$int  = static function ( $k, $min, $max ) use ( $in, $def ) {
			return isset( $in[ $k ] ) ? max( $min, min( $max, (int) $in[ $k ] ) ) : $def[ $k ];
		};
		$bool = static function ( $k ) use ( $in ) {
			return empty( $in[ $k ] ) ? 0 : 1;
		};
		$prov = sanitize_key( $in['provider'] ?? 'none' );
		return array(
			'enabled'      => $bool( 'enabled' ),
			'show_on'      => in_array( $in['show_on'] ?? '', array( 'all', 'properties', 'shortcode' ), true ) ? $in['show_on'] : 'all',
			'exclude'      => implode( ',', array_filter( array_map( 'absint', explode( ',', (string) ( $in['exclude'] ?? '' ) ) ) ) ),
			'position'     => 'left' === ( $in['position'] ?? '' ) ? 'left' : 'right',
			'accent'       => sanitize_hex_color( $in['accent'] ?? '' ) ? sanitize_hex_color( $in['accent'] ) : $def['accent'],
			'name'         => $text( 'name' ) ? $text( 'name' ) : $def['name'],
			'welcome'      => $area( 'welcome' ) ? $area( 'welcome' ) : $def['welcome'],
			'suggestions'  => $area( 'suggestions' ),
			'disclosure'   => $area( 'disclosure' ) ? $area( 'disclosure' ) : $def['disclosure'],
			'behavior'     => mb_substr( $area( 'behavior' ), 0, 3000 ),
			'provider'     => isset( WBWAI_Core::providers()[ $prov ] ) ? $prov : 'none',
			'model'        => preg_replace( '/[^a-zA-Z0-9._:\/-]/', '', $text( 'model' ) ) ? preg_replace( '/[^a-zA-Z0-9._:\/-]/', '', $text( 'model' ) ) : $def['model'],
			'openai_model' => preg_replace( '/[^a-zA-Z0-9._:\/-]/', '', $text( 'openai_model' ) ),
			'gemini_model' => preg_replace( '/[^a-zA-Z0-9._-]/', '', $text( 'gemini_model' ) ),
			'effort'       => in_array( $in['effort'] ?? '', array( 'low', 'medium', 'high' ), true ) ? $in['effort'] : 'low',
			'base_url'     => esc_url_raw( $in['base_url'] ?? '' ) ? untrailingslashit( esc_url_raw( $in['base_url'] ) ) : $def['base_url'],
			'src_price'    => $bool( 'src_price' ),
			'src_address'  => $bool( 'src_address' ),
			'src_agent'    => $bool( 'src_agent' ),
			'src_content'  => $bool( 'src_content' ),
			'src_closed'   => $bool( 'src_closed' ),
			'site_info'    => mb_substr( $area( 'site_info' ), 0, 4000 ),
			'phone'        => $text( 'phone' ),
			'whatsapp'     => $text( 'whatsapp' ),
			'handoff_text' => $area( 'handoff_text' ) ? $area( 'handoff_text' ) : $def['handoff_text'],
			'lead_form'    => $bool( 'lead_form' ),
			'lead_consent' => $area( 'lead_consent' ),
			'max_day'      => $int( 'max_day', 0, 1000 ),
			'max_chat'     => $int( 'max_chat', 0, 500 ),
			'max_month'    => $int( 'max_month', 0, 1000000 ),
			'max_chars'    => $int( 'max_chars', 100, 4000 ),
			'max_tokens'   => $int( 'max_tokens', 256, 8000 ),
			'store'        => in_array( $in['store'] ?? '', array( 'never', 'consent', 'always' ), true ) ? $in['store'] : 'consent',
			'retention'    => $int( 'retention', 0, 3650 ),
			'guests'       => $bool( 'guests' ),
		);
	}

	private static function hero() {
		$title = __( 'WBW AI Property Assistant', 'wbw-ai-assistant' );
		$tag   = __( 'A chat assistant that finds properties, answers questions and turns visitors into enquiries.', 'wbw-ai-assistant' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWAI_VERSION, WBWAI_SLUG, wbwai_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWAI_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div></div>';
	}

	private static function flash() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$m = isset( $_GET['wbwai_msg'] ) ? sanitize_key( $_GET['wbwai_msg'] ) : '';
		if ( 'test_ok' === $m ) {
			$t = get_transient( 'wbwai_test_' . get_current_user_id() );
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Connection works.', 'wbw-ai-assistant' ) . '</strong> ' . esc_html( is_string( $t ) ? $t : '' ) . '</p></div>';
		} elseif ( 'test_fail' === $m ) {
			$t = get_transient( 'wbwai_test_' . get_current_user_id() );
			echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'The test did not work.', 'wbw-ai-assistant' ) . '</strong> ' . esc_html( is_string( $t ) ? $t : '' ) . '</p></div>';
		} elseif ( 'deleted' === $m ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Deleted.', 'wbw-ai-assistant' ) . '</p></div>';
		}
		// phpcs:enable
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap wbwre-admin wbwai-admin">';
		self::hero();
		self::flash();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['chat'] ) ? absint( $_GET['chat'] ) : 0;
		if ( $view ) {
			self::chat_view( $view );
			echo '</div>';
			return;
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#dashboard" class="is-active"><?php esc_html_e( 'Dashboard', 'wbw-ai-assistant' ); ?></a>
			<a href="#chats"><?php esc_html_e( 'Conversations', 'wbw-ai-assistant' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-ai-assistant' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-ai-assistant' ); ?></a>
		</nav>
		<div class="wbwre-form">
			<section class="wbwre-panel is-active" data-panel="dashboard"><?php self::dashboard(); ?></section>
			<section class="wbwre-panel" data-panel="chats"><?php self::chats(); ?></section>
			<section class="wbwre-panel" data-panel="settings"><?php self::settings(); ?></section>
			<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ dashboard */

	private static function dashboard() {
		$o     = WBWAI_Core::options();
		$u     = WBWAI_Core::usage();
		$p     = WBWAI_Core::active_provider();
		$m     = $u['months'][ gmdate( 'Ym' ) ] ?? array();
		$sum   = array(
			'msgs'     => 0,
			'ai'       => 0,
			'leads'    => 0,
			'handoffs' => 0,
		);
		$days  = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$d          = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$row        = $u['days'][ $d ] ?? array();
			$days[ $d ] = (int) ( $row['msgs'] ?? 0 );
			foreach ( $sum as $k => $v ) {
				$sum[ $k ] += (int) ( $row[ $k ] ?? 0 );
			}
		}
		$today = (int) ( $u['days'][ gmdate( 'Y-m-d' ) ]['msgs'] ?? 0 );
		$err   = get_option( 'wbwai_last_error' );

		echo '<div class="wbwai-status ' . ( 'none' === $p ? 'is-smart' : 'is-ai' ) . '">';
		if ( ! $o['enabled'] ) {
			echo '<strong>' . esc_html__( 'The chat is turned off.', 'wbw-ai-assistant' ) . '</strong> ' . esc_html__( 'Turn it on in Settings.', 'wbw-ai-assistant' );
		} elseif ( 'none' === $p ) {
			echo '<strong>' . esc_html__( 'Running in Smart Search mode (no AI).', 'wbw-ai-assistant' ) . '</strong> ' . esc_html__( 'Visitors can search by area, type, budget and bedrooms. Add an AI provider and key in Settings for natural conversations.', 'wbw-ai-assistant' );
		} else {
			/* translators: %s: provider name */
			echo '<strong>' . esc_html( sprintf( __( 'Answering with %s.', 'wbw-ai-assistant' ), WBWAI_Core::providers()[ $p ] ) ) . '</strong> ';
			if ( (int) $o['max_month'] ) {
				/* translators: 1: messages used, 2: monthly limit */
				echo esc_html( sprintf( __( '%1$s of %2$s AI messages used this month.', 'wbw-ai-assistant' ), number_format_i18n( (int) ( $m['msgs'] ?? 0 ) ), number_format_i18n( (int) $o['max_month'] ) ) );
			}
		}
		echo '</div>';
		if ( is_array( $err ) && ! empty( $err['t'] ) && $err['t'] > time() - 7 * DAY_IN_SECONDS ) {
			/* translators: 1: time ago, 2: error text */
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'Last AI error %1$s ago: %2$s – visitors got Smart Search answers instead.', 'wbw-ai-assistant' ), human_time_diff( $err['t'] ), $err['msg'] ) ) . '</p></div>';
		}

		$tiles = array(
			array( number_format_i18n( $today ), __( 'Messages today', 'wbw-ai-assistant' ) ),
			array( number_format_i18n( $sum['msgs'] ), __( 'Messages, last 30 days', 'wbw-ai-assistant' ) ),
			array( number_format_i18n( WBWAI_Core::count_chats( time() - 30 * DAY_IN_SECONDS ) ), __( 'Saved chats, 30 days', 'wbw-ai-assistant' ) ),
			array( number_format_i18n( $sum['leads'] ), __( 'Enquiries sent, 30 days', 'wbw-ai-assistant' ) ),
			array( number_format_i18n( $sum['handoffs'] ), __( 'Call / WhatsApp taps, 30 days', 'wbw-ai-assistant' ) ),
			array( number_format_i18n( (int) ( $m['in'] ?? 0 ) + (int) ( $m['out'] ?? 0 ) ), __( 'AI tokens this month', 'wbw-ai-assistant' ) ),
		);
		echo '<div class="wbwai-tiles">';
		foreach ( $tiles as $t ) {
			echo '<div><strong>' . esc_html( $t[0] ) . '</strong><span>' . esc_html( $t[1] ) . '</span></div>';
		}
		echo '</div>';

		echo '<h3>' . esc_html__( 'Messages per day', 'wbw-ai-assistant' ) . '</h3>';
		$max = max( 1, max( $days ) );
		$w   = 720;
		$h   = 160;
		$bw  = $w / 30;
		echo '<svg class="wbwai-chart" viewBox="0 0 ' . (int) $w . ' ' . (int) ( $h + 24 ) . '" role="img" aria-label="' . esc_attr__( 'Messages per day, last 30 days', 'wbw-ai-assistant' ) . '">';
		$i = 0;
		foreach ( $days as $d => $n ) {
			$bh = $n ? max( 2, round( $n / $max * $h ) ) : 0;
			$x  = $i * $bw + 3;
			echo '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( $h - $bh ) . '" width="' . esc_attr( $bw - 6 ) . '" height="' . esc_attr( $bh ) . '" rx="3"><title>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $d ) ) . ': ' . $n ) . '</title></rect>';
			if ( 0 === $i % 5 ) {
				echo '<text x="' . esc_attr( $x ) . '" y="' . (int) ( $h + 18 ) . '">' . esc_html( date_i18n( 'j M', strtotime( $d ) ) ) . '</text>';
			}
			++$i;
		}
		echo '</svg>';
		echo '<p class="description">' . esc_html__( 'Counts every answered message, with or without AI. Enquiries also appear in Properties → Inquiries with the note "Sent from the AI Property Assistant chat".', 'wbw-ai-assistant' ) . '</p>';
	}

	/* ------------------------------------------------------------ conversations */

	private static function chats() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$filter = isset( $_GET['f'] ) ? sanitize_key( $_GET['f'] ) : '';
		$paged  = isset( $_GET['p'] ) ? max( 1, absint( $_GET['p'] ) ) : 1;
		// phpcs:enable
		list( $rows, $total ) = WBWAI_Core::chats(
			array(
				'filter' => $filter,
				'page'   => $paged,
			)
		);
		$store = WBWAI_Core::opt( 'store' );
		if ( 'never' === $store ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Saving chats is turned off in Settings → Privacy, so no new conversations are kept.', 'wbw-ai-assistant' ) . '</p></div>';
		}
		echo '<p class="wbwai-filters">';
		foreach ( array(
			''        => __( 'All', 'wbw-ai-assistant' ),
			'lead'    => __( 'With an enquiry', 'wbw-ai-assistant' ),
			'handoff' => __( 'Asked for a person', 'wbw-ai-assistant' ),
		) as $k => $label ) {
			echo '<a class="button' . ( $k === $filter ? ' button-primary' : '' ) . '" href="' . esc_url( self::url( $k ? array( 'f' => $k ) : array(), 'chats' ) ) . '">' . esc_html( $label ) . '</a> ';
		}
		echo '</p>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No saved conversations yet.', 'wbw-ai-assistant' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped wbwai-table"><thead><tr><th>' . esc_html__( 'Last message', 'wbw-ai-assistant' ) . '</th><th>' . esc_html__( 'First question', 'wbw-ai-assistant' ) . '</th><th>' . esc_html__( 'Messages', 'wbw-ai-assistant' ) . '</th><th>' . esc_html__( 'Result', 'wbw-ai-assistant' ) . '</th><th>' . esc_html__( 'Answered by', 'wbw-ai-assistant' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$msgs  = json_decode( (string) $r->messages, true );
			$first = '';
			foreach ( (array) $msgs as $mm ) {
				if ( 'user' === ( $mm['role'] ?? '' ) ) {
					$first = $mm['text'];
					break;
				}
			}
			$res = array();
			if ( $r->lead_id ) {
				$res[] = '<a href="' . esc_url( get_edit_post_link( $r->lead_id ) ? get_edit_post_link( $r->lead_id ) : '#' ) . '">' . esc_html__( 'Enquiry', 'wbw-ai-assistant' ) . '</a>';
			}
			if ( $r->handoff ) {
				$res[] = esc_html__( 'Asked for a person', 'wbw-ai-assistant' );
			}
			echo '<tr><td>' . esc_html( human_time_diff( strtotime( $r->updated . ' UTC' ) ) ) . ' ' . esc_html__( 'ago', 'wbw-ai-assistant' ) . '</td><td><a href="' . esc_url( self::url( array( 'chat' => (int) $r->id ) ) ) . '">' . esc_html( wp_trim_words( $first, 14 ) ) . '</a></td><td>' . (int) $r->turns . '</td><td>' . wp_kses_post( implode( ' · ', $res ) ) . '</td><td>' . esc_html( 'none' === $r->provider ? __( 'Smart Search', 'wbw-ai-assistant' ) : ucfirst( $r->provider ) ) . '</td><td><a href="' . esc_url( self::url( array( 'chat' => (int) $r->id ) ) ) . '">' . esc_html__( 'Open', 'wbw-ai-assistant' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / 30 );
		if ( $pages > 1 ) {
			echo '<p class="wbwai-pages">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				echo $i === $paged ? '<strong>' . (int) $i . '</strong> ' : '<a href="' . esc_url( self::url( array_filter( array( 'f' => $filter, 'p' => $i ) ), 'chats' ) ) . '">' . (int) $i . '</a> ';
			}
			echo '</p>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete all saved conversations? This cannot be undone.', 'wbw-ai-assistant' ) ); ?>');">
			<input type="hidden" name="action" value="wbwai_delete_all"><?php wp_nonce_field( 'wbwai_delete_all' ); ?>
			<p><button class="button button-link-delete"><?php esc_html_e( 'Delete all conversations', 'wbw-ai-assistant' ); ?></button></p>
		</form>
		<?php
	}

	private static function chat_view( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBWAI_Core::table() . ' WHERE id = %d', $id ) );
		echo '<p><a href="' . esc_url( self::url( array(), 'chats' ) ) . '">← ' . esc_html__( 'All conversations', 'wbw-ai-assistant' ) . '</a></p>';
		if ( ! $r ) {
			echo '<p>' . esc_html__( 'This conversation no longer exists.', 'wbw-ai-assistant' ) . '</p>';
			return;
		}
		$user = $r->user_id ? get_userdata( $r->user_id ) : null;
		echo '<div class="wbwai-facts">';
		echo '<span><b>' . esc_html__( 'Started', 'wbw-ai-assistant' ) . '</b> ' . esc_html( get_date_from_gmt( $r->created, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</span>';
		echo '<span><b>' . esc_html__( 'Visitor', 'wbw-ai-assistant' ) . '</b> ' . esc_html( $user ? $user->display_name : __( 'Guest', 'wbw-ai-assistant' ) ) . '</span>';
		if ( $r->page ) {
			echo '<span><b>' . esc_html__( 'Page', 'wbw-ai-assistant' ) . '</b> <a href="' . esc_url( $r->page ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $r->page, PHP_URL_PATH ) ? wp_parse_url( $r->page, PHP_URL_PATH ) : '/' ) . '</a></span>';
		}
		if ( $r->lead_id ) {
			echo '<span><b>' . esc_html__( 'Enquiry', 'wbw-ai-assistant' ) . '</b> <a href="' . esc_url( (string) get_edit_post_link( $r->lead_id ) ) . '">#' . (int) $r->lead_id . '</a></span>';
		}
		if ( $r->tokens_in || $r->tokens_out ) {
			/* translators: 1: input tokens, 2: output tokens */
			echo '<span><b>' . esc_html__( 'Tokens', 'wbw-ai-assistant' ) . '</b> ' . esc_html( sprintf( __( '%1$s in / %2$s out', 'wbw-ai-assistant' ), number_format_i18n( $r->tokens_in ), number_format_i18n( $r->tokens_out ) ) ) . '</span>';
		}
		echo '</div><div class="wbwai-transcript">';
		foreach ( (array) json_decode( (string) $r->messages, true ) as $m ) {
			$role = 'assistant' === ( $m['role'] ?? '' ) ? 'assistant' : 'user';
			echo '<div class="wbwai-t-' . esc_attr( $role ) . '"><div class="wbwai-t-text">' . nl2br( esc_html( (string) ( $m['text'] ?? '' ) ) ) . '</div>';
			if ( ! empty( $m['cards'] ) ) {
				$links = array();
				foreach ( (array) $m['cards'] as $pid ) {
					$links[] = '<a href="' . esc_url( (string) get_permalink( (int) $pid ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( (int) $pid ) ) . '</a>';
				}
				echo '<div class="wbwai-t-cards">' . esc_html__( 'Showed:', 'wbw-ai-assistant' ) . ' ' . wp_kses_post( implode( ', ', $links ) ) . '</div>';
			}
			if ( ! empty( $m['t'] ) ) {
				echo '<time>' . esc_html( wp_date( get_option( 'time_format' ), (int) $m['t'] ) ) . '</time>';
			}
			echo '</div>';
		}
		echo '</div>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this conversation?', 'wbw-ai-assistant' ) ); ?>');">
			<input type="hidden" name="action" value="wbwai_delete"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><?php wp_nonce_field( 'wbwai_delete_' . (int) $r->id ); ?>
			<p><button class="button button-link-delete"><?php esc_html_e( 'Delete this conversation', 'wbw-ai-assistant' ); ?></button></p>
		</form>
		<?php
	}

	/* ------------------------------------------------------------ settings form */

	private static function settings() {
		$o      = WBWAI_Core::options();
		$n      = WBWAI_Core::OPTION;
		$has    = '' !== WBWAI_Core::api_key();
		$const  = defined( 'WBWAI_API_KEY' ) && WBWAI_API_KEY;
		$chk    = static function ( $k, $label ) use ( $o, $n ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $n . '[' . $k . ']' ) . '" value="1" ' . checked( ! empty( $o[ $k ] ), true, false ) . '> ' . esc_html( $label ) . '</label><br>';
		};
		?>
		<form method="post" action="options.php" class="wbwai-settings">
			<?php settings_fields( 'wbwai_group' ); ?>

			<h3><?php esc_html_e( 'Chat window', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Chat', 'wbw-ai-assistant' ); ?></th><td><?php $chk( 'enabled', __( 'Show the chat assistant on the website', 'wbw-ai-assistant' ) ); ?><?php $chk( 'guests', __( 'Visitors who are not logged in can chat', 'wbw-ai-assistant' ) ); ?></td></tr>
				<tr><th><label for="wbwai_show"><?php esc_html_e( 'Show on', 'wbw-ai-assistant' ); ?></label></th><td><select id="wbwai_show" name="<?php echo esc_attr( $n ); ?>[show_on]">
					<option value="all" <?php selected( $o['show_on'], 'all' ); ?>><?php esc_html_e( 'Every page (floating button)', 'wbw-ai-assistant' ); ?></option>
					<option value="properties" <?php selected( $o['show_on'], 'properties' ); ?>><?php esc_html_e( 'Property pages and listings only', 'wbw-ai-assistant' ); ?></option>
					<option value="shortcode" <?php selected( $o['show_on'], 'shortcode' ); ?>><?php esc_html_e( 'Only where I put [wbw_ai_assistant]', 'wbw-ai-assistant' ); ?></option>
				</select>
				<p><label><?php esc_html_e( 'Hide on page IDs', 'wbw-ai-assistant' ); ?> <input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[exclude]" value="<?php echo esc_attr( $o['exclude'] ); ?>" placeholder="12, 45"></label></p></td></tr>
				<tr><th><?php esc_html_e( 'Look', 'wbw-ai-assistant' ); ?></th><td>
					<label><?php esc_html_e( 'Button side', 'wbw-ai-assistant' ); ?> <select name="<?php echo esc_attr( $n ); ?>[position]"><option value="right" <?php selected( $o['position'], 'right' ); ?>><?php esc_html_e( 'Right', 'wbw-ai-assistant' ); ?></option><option value="left" <?php selected( $o['position'], 'left' ); ?>><?php esc_html_e( 'Left', 'wbw-ai-assistant' ); ?></option></select></label>
					<p><input type="text" class="wbwai-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></p></td></tr>
				<tr><th><label for="wbwai_name"><?php esc_html_e( 'Assistant name', 'wbw-ai-assistant' ); ?></label></th><td><input id="wbwai_name" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $o['name'] ); ?>"></td></tr>
				<tr><th><label for="wbwai_w"><?php esc_html_e( 'Welcome message', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_w" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[welcome]"><?php echo esc_textarea( $o['welcome'] ); ?></textarea></td></tr>
				<tr><th><label for="wbwai_s"><?php esc_html_e( 'Suggested questions', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_s" class="large-text" rows="4" name="<?php echo esc_attr( $n ); ?>[suggestions]"><?php echo esc_textarea( $o['suggestions'] ); ?></textarea><p class="description"><?php esc_html_e( 'One per line, up to 6. Shown as buttons before the first message.', 'wbw-ai-assistant' ); ?></p></td></tr>
			</table>

			<h3><?php esc_html_e( 'AI provider', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><label for="wbwai_provider"><?php esc_html_e( 'Answers come from', 'wbw-ai-assistant' ); ?></label></th><td><select id="wbwai_provider" name="<?php echo esc_attr( $n ); ?>[provider]">
					<?php foreach ( WBWAI_Core::providers() as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['provider'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Smart Search needs no key and understands area, type, buy or rent, budget and bedrooms. An AI provider holds real conversations, answers questions about properties and writes friendlier replies; you pay the provider for what you use.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr data-prov="anthropic openai gemini"><th><label for="wbwai_key"><?php esc_html_e( 'API key', 'wbw-ai-assistant' ); ?></label></th><td>
					<?php if ( $const ) : ?>
						<p><strong><?php esc_html_e( 'The key is set in wp-config.php (WBWAI_API_KEY).', 'wbw-ai-assistant' ); ?></strong></p>
					<?php else : ?>
						<input id="wbwai_key" type="password" class="regular-text" autocomplete="new-password" name="<?php echo esc_attr( $n ); ?>[api_key_new]" value="" placeholder="<?php echo esc_attr( $has ? __( 'A key is saved – type a new one to replace it', 'wbw-ai-assistant' ) : __( 'Paste your API key', 'wbw-ai-assistant' ) ); ?>">
						<?php if ( $has ) : ?>
							<span class="wbwai-ok">✔ <?php esc_html_e( 'Key saved', 'wbw-ai-assistant' ); ?></span>
							<p><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[remove_key]" value="1"> <?php esc_html_e( 'Remove the saved key', 'wbw-ai-assistant' ); ?></label></p>
						<?php endif; ?>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'The key is stored on your server only. It is never shown again here, never sent to visitors\' browsers, and only used by your server to call the provider. For extra safety you can put define( \'WBWAI_API_KEY\', \'…\' ); in wp-config.php instead.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr data-prov="anthropic"><th><label for="wbwai_model"><?php esc_html_e( 'Claude model', 'wbw-ai-assistant' ); ?></label></th><td>
					<input id="wbwai_model" type="text" class="regular-text" list="wbwai_models" name="<?php echo esc_attr( $n ); ?>[model]" value="<?php echo esc_attr( $o['model'] ); ?>">
					<datalist id="wbwai_models"><?php foreach ( WBWAI_Core::models()['anthropic'] as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></datalist>
					<p class="description"><?php esc_html_e( 'claude-opus-5-6 gives the best answers; claude-sonnet-5-6 or claude-haiku-5-5 cost less per message. Get a key at platform.claude.com.', 'wbw-ai-assistant' ); ?></p>
					<p><label><?php esc_html_e( 'Effort', 'wbw-ai-assistant' ); ?> <select name="<?php echo esc_attr( $n ); ?>[effort]">
						<option value="low" <?php selected( $o['effort'], 'low' ); ?>><?php esc_html_e( 'Low – quick, lowest cost (good for chat)', 'wbw-ai-assistant' ); ?></option>
						<option value="medium" <?php selected( $o['effort'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'wbw-ai-assistant' ); ?></option>
						<option value="high" <?php selected( $o['effort'], 'high' ); ?>><?php esc_html_e( 'High – most thorough', 'wbw-ai-assistant' ); ?></option>
					</select></label></p></td></tr>
				<tr data-prov="openai"><th><label for="wbwai_om"><?php esc_html_e( 'Model and address', 'wbw-ai-assistant' ); ?></label></th><td>
					<input id="wbwai_om" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[openai_model]" value="<?php echo esc_attr( $o['openai_model'] ); ?>" placeholder="<?php esc_attr_e( 'Model name from your provider', 'wbw-ai-assistant' ); ?>">
					<p><input type="url" class="regular-text" name="<?php echo esc_attr( $n ); ?>[base_url]" value="<?php echo esc_attr( $o['base_url'] ); ?>"></p>
					<p class="description"><?php esc_html_e( 'Any API that follows the OpenAI Chat Completions format with tool calling: OpenAI, Azure OpenAI, OpenRouter, Groq, Mistral, a local server and more. Change the address for other services.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr data-prov="gemini"><th><label for="wbwai_gm"><?php esc_html_e( 'Gemini model', 'wbw-ai-assistant' ); ?></label></th><td><input id="wbwai_gm" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[gemini_model]" value="<?php echo esc_attr( $o['gemini_model'] ); ?>" placeholder="<?php esc_attr_e( 'Model name from Google AI Studio', 'wbw-ai-assistant' ); ?>"></td></tr>
				<tr><th><label for="wbwai_b"><?php esc_html_e( 'Behaviour', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_b" class="large-text" rows="4" name="<?php echo esc_attr( $n ); ?>[behavior]"><?php echo esc_textarea( $o['behavior'] ); ?></textarea><p class="description"><?php esc_html_e( 'Tone and rules for the AI, in your own words. Safety rules (only your listings, no invented facts, no personal details in the chat) are always added.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr><th><label for="wbwai_d"><?php esc_html_e( 'AI notice', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_d" class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[disclosure]"><?php echo esc_textarea( $o['disclosure'] ); ?></textarea><p class="description"><?php esc_html_e( 'Shown under the chat whenever an AI provider answers, so visitors know replies are AI-generated.', 'wbw-ai-assistant' ); ?></p></td></tr>
			</table>
			<?php if ( $has && 'none' !== $o['provider'] ) : ?>
				<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwai_test' ), 'wbwai_test' ) ); ?>"><?php esc_html_e( 'Test the connection', 'wbw-ai-assistant' ); ?></a> <span class="description"><?php esc_html_e( 'Save first, then test. Sends one short question and shows the answer.', 'wbw-ai-assistant' ); ?></span></p>
			<?php endif; ?>

			<h3><?php esc_html_e( 'What the assistant may use', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Property data', 'wbw-ai-assistant' ); ?></th><td>
					<?php
					$chk( 'src_price', __( 'Prices', 'wbw-ai-assistant' ) );
					$chk( 'src_content', __( 'Property descriptions', 'wbw-ai-assistant' ) );
					$chk( 'src_agent', __( 'Agent names and their phone / WhatsApp for hand-off', 'wbw-ai-assistant' ) );
					$chk( 'src_address', __( 'Full street addresses (otherwise only the area)', 'wbw-ai-assistant' ) );
					$chk( 'src_closed', __( 'Sold and rented properties', 'wbw-ai-assistant' ) );
					?>
					<p class="description"><?php esc_html_e( 'Only published properties are ever used. Types, purposes, areas and price ranges are always known.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr><th><label for="wbwai_si"><?php esc_html_e( 'About your business', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_si" class="large-text" rows="5" name="<?php echo esc_attr( $n ); ?>[site_info]" placeholder="<?php esc_attr_e( 'Office hours, areas you cover, fees, how viewings work, FAQ…', 'wbw-ai-assistant' ); ?>"><?php echo esc_textarea( $o['site_info'] ); ?></textarea><p class="description"><?php esc_html_e( 'Facts the AI may use in answers (not used in Smart Search mode).', 'wbw-ai-assistant' ); ?></p></td></tr>
			</table>

			<h3><?php esc_html_e( 'Hand-off and enquiries', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Your contacts', 'wbw-ai-assistant' ); ?></th><td><label><?php esc_html_e( 'Phone', 'wbw-ai-assistant' ); ?> <input type="text" name="<?php echo esc_attr( $n ); ?>[phone]" value="<?php echo esc_attr( $o['phone'] ); ?>"></label> <label><?php esc_html_e( 'WhatsApp', 'wbw-ai-assistant' ); ?> <input type="text" name="<?php echo esc_attr( $n ); ?>[whatsapp]" value="<?php echo esc_attr( $o['whatsapp'] ); ?>" placeholder="8801XXXXXXXXX"></label><p class="description"><?php esc_html_e( 'Used when the visitor asks for a person. On a property page the listing agent\'s number is used if it has one.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr><th><label for="wbwai_h"><?php esc_html_e( 'Hand-off message', 'wbw-ai-assistant' ); ?></label></th><td><textarea id="wbwai_h" class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[handoff_text]"><?php echo esc_textarea( $o['handoff_text'] ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Enquiry form', 'wbw-ai-assistant' ); ?></th><td><?php $chk( 'lead_form', __( 'Offer the enquiry form in the chat (saved in WBW Property Inquiry Manager)', 'wbw-ai-assistant' ) ); ?>
					<?php if ( ! class_exists( 'WBWIQ_Core' ) ) : ?><p class="description"><?php esc_html_e( 'Install and activate WBW Property Inquiry Manager to collect enquiries.', 'wbw-ai-assistant' ); ?></p><?php endif; ?>
					<p><label><?php esc_html_e( 'Agreement text (leave empty for no checkbox)', 'wbw-ai-assistant' ); ?><br><textarea class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[lead_consent]"><?php echo esc_textarea( $o['lead_consent'] ); ?></textarea></label></p></td></tr>
			</table>

			<h3><?php esc_html_e( 'Limits', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Messages', 'wbw-ai-assistant' ); ?></th><td>
					<label><input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_day]" value="<?php echo (int) $o['max_day']; ?>"> <?php esc_html_e( 'per visitor per day', 'wbw-ai-assistant' ); ?></label><br>
					<label><input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_chat]" value="<?php echo (int) $o['max_chat']; ?>"> <?php esc_html_e( 'per chat', 'wbw-ai-assistant' ); ?></label><br>
					<label><input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_month]" value="<?php echo (int) $o['max_month']; ?>"> <?php esc_html_e( 'AI messages per month for the whole site (keeps your bill predictable)', 'wbw-ai-assistant' ); ?></label>
					<p class="description"><?php esc_html_e( '0 means no limit. When a limit is reached, the visitor is offered the contact buttons.', 'wbw-ai-assistant' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Length', 'wbw-ai-assistant' ); ?></th><td>
					<label><input type="number" min="100" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_chars]" value="<?php echo (int) $o['max_chars']; ?>"> <?php esc_html_e( 'characters per visitor message', 'wbw-ai-assistant' ); ?></label><br>
					<label><input type="number" min="256" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_tokens]" value="<?php echo (int) $o['max_tokens']; ?>"> <?php esc_html_e( 'maximum answer length in tokens', 'wbw-ai-assistant' ); ?></label></td></tr>
			</table>

			<h3><?php esc_html_e( 'Privacy', 'wbw-ai-assistant' ); ?></h3>
			<table class="form-table">
				<tr><th><label for="wbwai_store"><?php esc_html_e( 'Save conversations', 'wbw-ai-assistant' ); ?></label></th><td><select id="wbwai_store" name="<?php echo esc_attr( $n ); ?>[store]">
					<option value="consent" <?php selected( $o['store'], 'consent' ); ?>><?php esc_html_e( 'Only when the visitor agrees (asked in the chat)', 'wbw-ai-assistant' ); ?></option>
					<option value="always" <?php selected( $o['store'], 'always' ); ?>><?php esc_html_e( 'Always (say so in your privacy policy)', 'wbw-ai-assistant' ); ?></option>
					<option value="never" <?php selected( $o['store'], 'never' ); ?>><?php esc_html_e( 'Never', 'wbw-ai-assistant' ); ?></option>
				</select>
				<p><label><?php esc_html_e( 'Delete saved chats after', 'wbw-ai-assistant' ); ?> <input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[retention]" value="<?php echo (int) $o['retention']; ?>"> <?php esc_html_e( 'days (0 = keep)', 'wbw-ai-assistant' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'IP addresses are never stored. A suggested paragraph for your privacy policy is added under Settings → Privacy.', 'wbw-ai-assistant' ); ?></p></td></tr>
			</table>
			<div class="wbwre-save"><?php submit_button( __( 'Save changes', 'wbw-ai-assistant' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<?php
	}

	/* ------------------------------------------------------------ handlers */

	public static function handle_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wbw-ai-assistant' ) );
		}
		check_admin_referer( 'wbwai_test' );
		$p = WBWAI_Core::active_provider();
		if ( 'none' === $p ) {
			set_transient( 'wbwai_test_' . get_current_user_id(), __( 'Choose a provider and save a key first.', 'wbw-ai-assistant' ), 120 );
			wp_safe_redirect( self::url( array( 'wbwai_msg' => 'test_fail' ), 'settings' ) );
			exit;
		}
		WBWAI_Tools::reset();
		$r = WBWAI_Providers::answer(
			array(
				array(
					'role' => 'user',
					'text' => 'Hello! In one sentence, what can you help me with on this website?',
				),
			),
			$p
		);
		if ( $r['ok'] ) {
			/* translators: 1: answer, 2: tokens */
			set_transient( 'wbwai_test_' . get_current_user_id(), sprintf( __( 'Answer: "%1$s" (%2$s tokens)', 'wbw-ai-assistant' ), mb_substr( $r['text'], 0, 300 ), number_format_i18n( $r['in'] + $r['out'] ) ), 120 );
			wp_safe_redirect( self::url( array( 'wbwai_msg' => 'test_ok' ), 'settings' ) );
		} else {
			WBWAI_Core::log_error( $p, $r['error'] );
			set_transient( 'wbwai_test_' . get_current_user_id(), $r['refused'] ? __( 'The provider declined the test question.', 'wbw-ai-assistant' ) : $r['error'], 120 );
			wp_safe_redirect( self::url( array( 'wbwai_msg' => 'test_fail' ), 'settings' ) );
		}
		exit;
	}

	public static function handle_delete() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wbw-ai-assistant' ) );
		}
		check_admin_referer( 'wbwai_delete_' . $id );
		WBWAI_Core::delete_chat( $id );
		wp_safe_redirect( self::url( array( 'wbwai_msg' => 'deleted' ), 'chats' ) );
		exit;
	}

	public static function handle_delete_all() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wbw-ai-assistant' ) );
		}
		check_admin_referer( 'wbwai_delete_all' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'TRUNCATE TABLE ' . WBWAI_Core::table() );
		wp_safe_redirect( self::url( array( 'wbwai_msg' => 'deleted' ), 'chats' ) );
		exit;
	}

	/* ------------------------------------------------------------ how to use */

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'It works right away', 'wbw-ai-assistant' ); ?></h4><p><?php esc_html_e( 'After activation a chat button appears on your site in Smart Search mode – no AI key needed. Visitors type what they want and see matching listings.', 'wbw-ai-assistant' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add an AI provider (optional)', 'wbw-ai-assistant' ); ?></h4><p><?php esc_html_e( 'Settings → AI provider: choose Claude, an OpenAI-compatible API or Gemini, paste your key, save and press "Test the connection".', 'wbw-ai-assistant' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Make it yours', 'wbw-ai-assistant' ); ?></h4><p><?php esc_html_e( 'Set the name, colour, welcome message, suggested questions, your business facts and the phone / WhatsApp for hand-off.', 'wbw-ai-assistant' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Follow up', 'wbw-ai-assistant' ); ?></h4><p><?php esc_html_e( 'Enquiries go to Properties → Inquiries. Read saved chats under Conversations to see what visitors ask and improve your listings.', 'wbw-ai-assistant' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What visitors can do', 'wbw-ai-assistant' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Search in their own words: "3 bed apartment for rent in Banani under 80k", "plots for sale between 50 lakh and 1 crore"', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'See matching properties as cards with photo, price, area and size', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Ask about the property they are looking at ("Is there parking?", "How big is it?") – with an AI provider', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Get suggestions by budget and area, based on your real listings', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Book a viewing or ask for a call through the enquiry form, or tap Call / WhatsApp', 'wbw-ai-assistant' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Smart Search or AI?', 'wbw-ai-assistant' ); ?></h3>
			<table class="wbwre-table">
				<tr><th></th><th><?php esc_html_e( 'Smart Search', 'wbw-ai-assistant' ); ?></th><th><?php esc_html_e( 'AI provider', 'wbw-ai-assistant' ); ?></th></tr>
				<tr><td><?php esc_html_e( 'Cost', 'wbw-ai-assistant' ); ?></td><td><?php esc_html_e( 'Free', 'wbw-ai-assistant' ); ?></td><td><?php esc_html_e( 'Pay your provider per message (set a monthly limit)', 'wbw-ai-assistant' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Understands', 'wbw-ai-assistant' ); ?></td><td><?php esc_html_e( 'Area, type, buy / rent, budget, bedrooms, "agent", "viewing"', 'wbw-ai-assistant' ); ?></td><td><?php esc_html_e( 'Full conversations in many languages, follow-up questions, property questions', 'wbw-ai-assistant' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'If the AI is down', 'wbw-ai-assistant' ); ?></td><td>—</td><td><?php esc_html_e( 'Visitors automatically get Smart Search answers; the error shows on the Dashboard', 'wbw-ai-assistant' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Security and privacy', 'wbw-ai-assistant' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'API keys are stored on your server and never sent to the browser; the chat talks only to your own site', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'The AI only sees published listings and the fields you allow; it never asks for phone numbers in the chat', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Limits per visitor, per chat and per month protect you from abuse and surprise bills', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Chats are saved only as you choose (with consent by default) and deleted after the retention period; IP addresses are never stored', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'A clear notice tells visitors that answers are AI-generated', 'wbw-ai-assistant' ); ?></li>
				<li><?php esc_html_e( 'Claude Opus 5.6 needs your Anthropic organization to allow 30-day data retention; under zero data retention choose another Claude model', 'wbw-ai-assistant' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-ai-assistant' ); ?></h3>
			<table class="wbwre-table">
				<tr><td><code>[wbw_ai_assistant]</code></td><td><?php esc_html_e( 'Puts the chat inside a page (for example a "Find my home" page) instead of the floating button.', 'wbw-ai-assistant' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-ai-property-assistant-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-ai-assistant' ); ?></a></p>
		</div>
		<?php
	}
}
