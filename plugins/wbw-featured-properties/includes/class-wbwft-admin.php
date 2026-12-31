<?php
/**
 * Properties → Featured: featured now, waiting line, history, settings, How to Use – and a box on each property.
 *
 * @package WBWFeatured
 */

defined( 'ABSPATH' ) || exit;

class WBWFT_Admin {

	const PAGE = 'wbwft';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 28 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwft_admin', array( __CLASS__, 'action' ) );
		add_action( 'add_meta_boxes_' . WBWFT_Core::CPT, array( __CLASS__, 'metabox' ) );
		add_action( 'save_post_' . WBWFT_Core::CPT, array( __CLASS__, 'save' ), 30, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $args = array(), $tab = '' ) {
		$base = post_type_exists( WBWFT_Core::CPT ) ? 'edit.php?post_type=' . WBWFT_Core::CPT . '&page=' : 'options-general.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW Featured Property Manager', 'wbw-featured-properties' );
		if ( post_type_exists( WBWFT_Core::CPT ) ) {
			add_submenu_page( 'edit.php?post_type=' . WBWFT_Core::CPT, $t, __( 'Featured', 'wbw-featured-properties' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Featured', 'wbw-featured-properties' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'settings' ) ) . '">' . esc_html__( 'Settings', 'wbw-featured-properties' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWFT_URL . 'assets/wbwre-admin.css', array(), WBWFT_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWFT_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWFT_VERSION, true );
		wp_add_inline_style( 'wbwre-admin', '.wbwft-stat{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin:14px 0 18px}.wbwft-stat div{padding:14px 16px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwft-stat strong{display:block;font-size:22px}.wbwft-stat span{color:#50575e}.wbwft-src{display:inline-block;padding:1px 8px;border-radius:99px;font-size:12px;background:#f0f0f1}.wbwft-src.is-paid{background:#dcfce7;color:#166534}.wbwft-src.is-plan{background:#e0f2fe;color:#075985}.wbwft-add{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:8px 0 18px;padding:14px 16px;border:1px dashed #c3c4c7;border-radius:12px;background:#fbfdfc}.wbwft-add select{max-width:320px}.column-thumb img{width:54px;height:40px;object-fit:cover;border-radius:6px}' );
	}

	public static function register() {
		register_setting( 'wbwft_group', WBWFT_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$c    = sanitize_hex_color( (string) ( $in['color'] ?? '' ) );
		$pkgs = array();
		foreach ( explode( "\n", (string) ( $in['packages'] ?? '' ) ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) >= 2 && (int) $p[0] > 0 && (float) $p[1] > 0 ) {
				$pkgs[ (int) $p[0] ] = (int) $p[0] . '|' . ( (float) $p[1] + 0 );
			}
		}
		ksort( $pkgs );
		return array(
			'max'        => max( 0, min( 500, (int) ( $in['max'] ?? 0 ) ) ),
			'days'       => max( 0, min( 3650, (int) ( $in['days'] ?? 30 ) ) ),
			'sort_first' => empty( $in['sort_first'] ) ? 0 : 1,
			'rotate'     => empty( $in['rotate'] ) ? 0 : 1,
			'highlight'  => empty( $in['highlight'] ) ? 0 : 1,
			'color'      => $c ? $c : '#f59e0b',
			'paid'       => empty( $in['paid'] ) ? 0 : 1,
			'packages'   => implode( "\n", $pkgs ),
			'plan'       => empty( $in['plan'] ) ? 0 : 1,
			'plan_days'  => max( 1, min( 365, (int) ( $in['plan_days'] ?? 30 ) ) ),
			'page'       => absint( $in['page'] ?? 0 ),
			'mail'       => empty( $in['mail'] ) ? 0 : 1,
			'remind'     => max( 0, min( 14, (int) ( $in['remind'] ?? 2 ) ) ),
		);
	}

	/* ------------------------------------------------------------ property box */

	public static function metabox() {
		add_meta_box( 'wbwft_box', __( 'Featured', 'wbw-featured-properties' ), array( __CLASS__, 'box' ), WBWFT_Core::CPT, 'side', 'high' );
	}

	public static function box( $post ) {
		wp_nonce_field( 'wbwft_box', 'wbwft_box_nonce' );
		$live  = WBWFT_Core::live( $post->ID );
		$sched = WBWFT_Core::scheduled( $post->ID );
		$fmt   = get_option( 'date_format' );
		if ( $live ) {
			echo '<p><strong>★ ' . esc_html( $live['ends'] ? sprintf( /* translators: %s: date */ __( 'Featured until %s', 'wbw-featured-properties' ), wp_date( $fmt, strtotime( $live['ends'] . ' UTC' ) ) ) : __( 'Featured – no end date', 'wbw-featured-properties' ) ) . '</strong><br><small>' . esc_html( WBWFT_Core::sources()[ $live['source'] ] ?? '' ) . ' · ' . esc_html( sprintf( /* translators: 1: impressions, 2: views */ __( 'shown %1$d, opened %2$d', 'wbw-featured-properties' ), $live['impressions'], $live['views'] ) ) . '</small></p>';
		} elseif ( $sched ) {
			/* translators: %s: date */
			echo '<p>' . esc_html( sprintf( __( 'Starts on %s', 'wbw-featured-properties' ), wp_date( $fmt, strtotime( $sched['starts'] . ' UTC' ) ) ) ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Not featured.', 'wbw-featured-properties' ) . '</p>';
		}
		echo '<p><label>' . esc_html( $live ? __( 'Add days', 'wbw-featured-properties' ) : __( 'Feature for (days)', 'wbw-featured-properties' ) ) . '<br><input type="number" min="0" max="3650" name="wbwft_days" class="small-text" placeholder="' . esc_attr( (string) WBWFT_Core::options()['days'] ) . '"></label></p>';
		if ( ! $live ) {
			echo '<p><label>' . esc_html__( 'Start on (empty = now)', 'wbw-featured-properties' ) . '<br><input type="date" name="wbwft_from"></label></p><p><label><input type="checkbox" name="wbwft_go" value="1"> ' . esc_html__( 'Feature this property', 'wbw-featured-properties' ) . '</label></p>';
		} else {
			echo '<p><label><input type="checkbox" name="wbwft_stop" value="1"> ' . esc_html__( 'Stop featuring now', 'wbw-featured-properties' ) . '</label></p>';
		}
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwft_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwft_box_nonce'] ), 'wbwft_box' ) || ! current_user_can( 'edit_others_posts' ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$days = isset( $_POST['wbwft_days'] ) && '' !== $_POST['wbwft_days'] ? absint( $_POST['wbwft_days'] ) : (int) WBWFT_Core::options()['days'];
		$live = WBWFT_Core::live( $post_id );
		if ( $live && ! empty( $_POST['wbwft_stop'] ) ) {
			WBWFT_Core::stop( $post_id );
		} elseif ( $live && ! empty( $_POST['wbwft_days'] ) ) {
			WBWFT_Core::start( $post_id, $days, 'admin' );
		} elseif ( ! $live && ! empty( $_POST['wbwft_go'] ) ) {
			$from = isset( $_POST['wbwft_from'] ) ? sanitize_text_field( wp_unslash( $_POST['wbwft_from'] ) ) : '';
			WBWFT_Core::start( $post_id, $days, 'admin', 0, array( 'from' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ? $from : '' ) );
		}
	}

	/* ------------------------------------------------------------ actions */

	public static function action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-featured-properties' ) );
		}
		check_admin_referer( 'wbwft_admin' );
		$do  = isset( $_REQUEST['do'] ) ? sanitize_key( $_REQUEST['do'] ) : '';
		$id  = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$msg = 'done';
		if ( 'add' === $do ) {
			$pid  = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
			$from = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
			$msg  = WBWFT_Core::start( $pid, isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0, 'admin', 0, array( 'from' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ? $from : '', 'note' => isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '' ) ) ? 'added' : 'error';
		} elseif ( 'cancel' === $do ) {
			$msg = WBWFT_Core::cancel_entry( $id ) ? 'removed' : 'error';
		} elseif ( 'extend' === $do ) {
			$e   = WBWFT_Core::get( $id );
			$msg = $e && WBWFT_Core::start( $e['property_id'], 7, 'admin' ) ? 'extended' : 'error';
		} elseif ( 'run' === $do ) {
			WBWFT_Core::tick();
		} elseif ( 'page' === $do ) {
			$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Promote your property', 'wbw-featured-properties' ), 'post_content' => '<!-- wp:shortcode -->[wbw_feature_property]<!-- /wp:shortcode -->' ) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				$o         = WBWFT_Core::options();
				$o['page'] = (int) $pid;
				update_option( WBWFT_Core::OPTION, $o );
			}
		}
		wp_safe_redirect( self::url( array( 'wbwft_msg' => $msg ) ) );
		exit;
	}

	private static function act( $do, $id, $label, $confirm = '' ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=wbwft_admin&do=' . $do . '&id=' . (int) $id ), 'wbwft_admin' );
		return '<a class="button button-small" href="' . esc_url( $url ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWFT_Core::options();
		$msg = isset( $_GET['wbwft_msg'] ) ? sanitize_key( $_GET['wbwft_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap wbwre-admin">';
		$title = __( 'WBW Featured Property Manager', 'wbw-featured-properties' );
		$tag   = __( 'Feature properties for a set time, sell featured days, include them in membership plans and see how often they are seen.', 'wbw-featured-properties' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWFT_VERSION, WBWFT_SLUG, wbwft_licensed() );
		} else {
			echo '<h1>' . esc_html( $title ) . '</h1>';
		}
		$notes = array(
			'added'    => __( 'Property featured.', 'wbw-featured-properties' ),
			'removed'  => __( 'Removed from featured.', 'wbw-featured-properties' ),
			'extended' => __( 'Added 7 days.', 'wbw-featured-properties' ),
			'done'     => __( 'Done.', 'wbw-featured-properties' ),
			'error'    => __( 'That did not work.', 'wbw-featured-properties' ),
		);
		if ( isset( $notes[ $msg ] ) ) {
			echo '<div class="notice notice-' . ( 'error' === $msg ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $notes[ $msg ] ) . '</p></div>';
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#now" class="is-active"><?php esc_html_e( 'Featured now', 'wbw-featured-properties' ); ?></a>
			<a href="#waiting"><?php esc_html_e( 'Waiting', 'wbw-featured-properties' ); ?></a>
			<a href="#history"><?php esc_html_e( 'History', 'wbw-featured-properties' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-featured-properties' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-featured-properties' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<section class="wbwre-panel is-active" data-panel="now"><?php self::now_tab( $o ); ?></section>
		<section class="wbwre-panel" data-panel="waiting"><?php self::table( WBWFT_Core::rows( 'scheduled' ), 'scheduled' ); ?></section>
		<section class="wbwre-panel" data-panel="history"><?php self::table( WBWFT_Core::rows( 'history', 100 ), 'history' ); ?></section>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwft_group' ); ?>
			<section class="wbwre-panel" data-panel="settings"><?php self::settings( $o ); ?></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-featured-properties' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function now_tab( $o ) {
		global $wpdb;
		$t     = WBWFT_Core::table();
		$live  = WBWFT_Core::rows( 'live' );
		$sold  = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(price) FROM {$t} WHERE source = 'paid' AND created >= %s", gmdate( 'Y-m-01 00:00:00' ) ) ); // phpcs:ignore
		$wait  = count( WBWFT_Core::rows( 'scheduled' ) );
		$views = array_sum( wp_list_pluck( $live, 'views' ) );
		echo '<div class="wbwft-stat"><div><strong>' . (int) WBWFT_Core::count_live() . ( $o['max'] ? ' / ' . (int) $o['max'] : '' ) . '</strong><span>' . esc_html__( 'Featured now', 'wbw-featured-properties' ) . '</span></div>';
		echo '<div><strong>' . (int) $wait . '</strong><span>' . esc_html__( 'Waiting to start', 'wbw-featured-properties' ) . '</span></div>';
		echo '<div><strong>' . (int) $views . '</strong><span>' . esc_html__( 'Opened while featured', 'wbw-featured-properties' ) . '</span></div>';
		echo '<div><strong>' . esc_html( class_exists( 'WBWPAY_Core' ) ? WBWPAY_Core::money( $sold ) : (string) $sold ) . '</strong><span>' . esc_html__( 'Featured days sold this month', 'wbw-featured-properties' ) . '</span></div></div>';
		$props = get_posts( array( 'post_type' => WBWFT_Core::CPT, 'post_status' => 'publish', 'posts_per_page' => 300, 'orderby' => 'date', 'order' => 'DESC' ) );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwft-add">
			<input type="hidden" name="action" value="wbwft_admin"><input type="hidden" name="do" value="add"><?php wp_nonce_field( 'wbwft_admin' ); ?>
			<strong><?php esc_html_e( 'Feature a property', 'wbw-featured-properties' ); ?></strong>
			<select name="property" required><option value=""><?php esc_html_e( '— Choose —', 'wbw-featured-properties' ); ?></option><?php foreach ( $props as $p ) : ?><option value="<?php echo (int) $p->ID; ?>"><?php echo esc_html( $p->post_title ); ?></option><?php endforeach; ?></select>
			<label><?php esc_html_e( 'for', 'wbw-featured-properties' ); ?> <input type="number" name="days" min="0" class="small-text" value="<?php echo (int) $o['days']; ?>"> <?php esc_html_e( 'days (0 = no end)', 'wbw-featured-properties' ); ?></label>
			<label><?php esc_html_e( 'from', 'wbw-featured-properties' ); ?> <input type="date" name="from"></label>
			<input type="text" name="note" placeholder="<?php esc_attr_e( 'Note', 'wbw-featured-properties' ); ?>">
			<button class="button button-primary"><?php esc_html_e( 'Feature', 'wbw-featured-properties' ); ?></button>
		</form>
		<?php
		self::table( $live, 'live' );
		echo '<p>' . self::act( 'run', 0, __( 'Check endings and start dates now', 'wbw-featured-properties' ) ) . ' <span class="description">' . esc_html__( 'This also runs by itself every hour.', 'wbw-featured-properties' ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private static function table( $rows, $kind ) {
		if ( ! $rows ) {
			echo '<p>' . esc_html( 'live' === $kind ? __( 'No property is featured right now.', 'wbw-featured-properties' ) : ( 'scheduled' === $kind ? __( 'Nothing is waiting. Properties wait here when they are set to start later, or when all featured spots are taken.', 'wbw-featured-properties' ) : __( 'No history yet.', 'wbw-featured-properties' ) ) ) . '</p>';
			return;
		}
		$src = WBWFT_Core::sources();
		$st  = WBWFT_Core::statuses();
		$fmt = get_option( 'date_format' );
		echo '<table class="widefat striped"><thead><tr><th class="column-thumb"></th><th>' . esc_html__( 'Property', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Owner', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'How', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'From', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Until', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Shown', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Opened', 'wbw-featured-properties' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$u = get_userdata( $r['user_id'] );
			echo '<tr><td class="column-thumb">' . get_the_post_thumbnail( $r['property_id'], 'thumbnail' ) . '</td><td><a href="' . esc_url( (string) get_edit_post_link( $r['property_id'] ) ) . '"><strong>' . esc_html( get_the_title( $r['property_id'] ) ) . '</strong></a>' . ( 'history' === $kind ? '<br><small>' . esc_html( $st[ $r['status'] ] ?? '' ) . '</small>' : '' ) . ( $r['note'] ? '<br><small class="description">' . esc_html( $r['note'] ) . '</small>' : '' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td>' . esc_html( $u ? $u->display_name : '—' ) . '</td><td><span class="wbwft-src is-' . esc_attr( $r['source'] ) . '">' . esc_html( $src[ $r['source'] ] ?? $r['source'] ) . '</span>' . ( $r['price'] > 0 ? '<br><small>' . esc_html( class_exists( 'WBWPAY_Core' ) ? WBWPAY_Core::money( $r['price'] ) : (string) $r['price'] ) . '</small>' : '' ) . '</td>';
			echo '<td>' . esc_html( $r['starts'] ? wp_date( $fmt, strtotime( $r['starts'] . ' UTC' ) ) : '—' ) . '</td><td>' . esc_html( $r['ends'] ? wp_date( $fmt, strtotime( $r['ends'] . ' UTC' ) ) : __( 'No end', 'wbw-featured-properties' ) ) . '</td>';
			echo '<td>' . (int) $r['impressions'] . '</td><td>' . (int) $r['views'] . '</td><td>';
			if ( 'live' === $kind ) {
				echo self::act( 'extend', $r['id'], __( '+7 days', 'wbw-featured-properties' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( 'history' !== $kind ) {
				echo self::act( 'cancel', $r['id'], __( 'Remove', 'wbw-featured-properties' ), __( 'Remove this property from featured?', 'wbw-featured-properties' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function settings( $o ) {
		$n = WBWFT_Core::OPTION;
		?>
		<table class="form-table" role="presentation">
			<tr><th><label for="wbwft_max"><?php esc_html_e( 'Featured spots', 'wbw-featured-properties' ); ?></label></th><td><input id="wbwft_max" type="number" min="0" max="500" class="small-text" name="<?php echo esc_attr( $n ); ?>[max]" value="<?php echo (int) $o['max']; ?>"> <?php esc_html_e( 'at the same time (0 = no limit)', 'wbw-featured-properties' ); ?><p class="description"><?php esc_html_e( 'When all spots are taken, paid and plan features wait in line and start when a spot frees up. You can always feature more by hand.', 'wbw-featured-properties' ); ?></p></td></tr>
			<tr><th><label for="wbwft_days"><?php esc_html_e( 'Default length', 'wbw-featured-properties' ); ?></label></th><td><input id="wbwft_days" type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[days]" value="<?php echo (int) $o['days']; ?>"> <?php esc_html_e( 'days when you feature a property (also the star in the property list; 0 = no end)', 'wbw-featured-properties' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Where they show', 'wbw-featured-properties' ); ?></th><td>
				<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[sort_first]" value="1" <?php checked( $o['sort_first'], 1 ); ?>> <?php esc_html_e( 'Featured properties first in search results and listings sorted by newest', 'wbw-featured-properties' ); ?></label><br>
				<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[rotate]" value="1" <?php checked( $o['rotate'], 1 ); ?>> <?php esc_html_e( 'Change the order of featured sections on every visit, so every owner gets a fair share', 'wbw-featured-properties' ); ?></label><br>
				<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[highlight]" value="1" <?php checked( $o['highlight'], 1 ); ?>> <?php esc_html_e( 'Coloured frame around featured cards', 'wbw-featured-properties' ); ?></label> &nbsp; <input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[color]" value="<?php echo esc_attr( $o['color'] ); ?>"></td></tr>
			<tr><th><label for="wbwft_pk"><?php esc_html_e( 'Sell featured days', 'wbw-featured-properties' ); ?></label></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[paid]" value="1" <?php checked( $o['paid'], 1 ); ?>> <?php esc_html_e( 'Owners can buy featured days (needs WBW Real Estate Payments)', 'wbw-featured-properties' ); ?></label>
				<p><textarea id="wbwft_pk" class="regular-text" rows="4" name="<?php echo esc_attr( $n ); ?>[packages]"><?php echo esc_textarea( $o['packages'] ); ?></textarea></p><p class="description"><?php esc_html_e( 'One option per line: days|price. Example: 7|499', 'wbw-featured-properties' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Membership plans', 'wbw-featured-properties' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[plan]" value="1" <?php checked( $o['plan'], 1 ); ?>> <?php esc_html_e( 'Members use the featured listings in their plan (WBW Real Estate Membership)', 'wbw-featured-properties' ); ?></label><br><?php esc_html_e( 'Each one lasts', 'wbw-featured-properties' ); ?> <input type="number" min="1" class="small-text" name="<?php echo esc_attr( $n ); ?>[plan_days]" value="<?php echo (int) $o['plan_days']; ?>"> <?php esc_html_e( 'days', 'wbw-featured-properties' ); ?></td></tr>
			<tr><th><label for="wbwft_page"><?php esc_html_e( 'Promote page', 'wbw-featured-properties' ); ?></label></th><td><?php wp_dropdown_pages( array( 'id' => 'wbwft_page', 'name' => esc_attr( $n ) . '[page]', 'selected' => (int) $o['page'], 'show_option_none' => esc_html__( '— My Account tab / none —', 'wbw-featured-properties' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo $o['page'] ? '' : self::act( 'page', 0, __( 'Create the page', 'wbw-featured-properties' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'The page with [wbw_feature_property], where owners feature their listings. With WBW User Accounts they also get a "Promote" tab.', 'wbw-featured-properties' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Emails', 'wbw-featured-properties' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[mail]" value="1" <?php checked( $o['mail'], 1 ); ?>> <?php esc_html_e( 'Email owners when a paid or plan feature starts, ends soon and has ended (with views)', 'wbw-featured-properties' ); ?></label><br><?php esc_html_e( 'Reminder', 'wbw-featured-properties' ); ?> <input type="number" min="0" max="14" class="small-text" name="<?php echo esc_attr( $n ); ?>[remind]" value="<?php echo (int) $o['remind']; ?>"> <?php esc_html_e( 'days before the end (0 = none)', 'wbw-featured-properties' ); ?></td></tr>
		</table>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Feature by hand', 'wbw-featured-properties' ); ?></h4><p><?php esc_html_e( 'Featured now → pick a property and the days, or use the Featured box on the property edit screen.', 'wbw-featured-properties' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Show them', 'wbw-featured-properties' ); ?></h4><p><?php esc_html_e( 'Add [wbw_featured_carousel] to the home page, or the "WBW Featured Properties" block.', 'wbw-featured-properties' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Sell featured days', 'wbw-featured-properties' ); ?></h4><p><?php esc_html_e( 'Settings: set your prices; owners pay through WBW Real Estate Payments and the feature starts by itself.', 'wbw-featured-properties' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Watch the numbers', 'wbw-featured-properties' ); ?></h4><p><?php esc_html_e( 'See how often each featured property was shown and opened; owners see it too.', 'wbw-featured-properties' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-featured-properties' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-featured-properties' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-featured-properties' ); ?></th></tr>
				<tr><td><code>[wbw_featured_properties count="8" columns="4" layout="grid" title="Featured homes"]</code></td><td><?php esc_html_e( 'Featured properties. Layouts: grid, carousel, featured, list, masonry, compact (with WBW Property Listings). Filter with purpose, type and location slugs.', 'wbw-featured-properties' ); ?></td></tr>
				<tr><td><code>[wbw_featured_carousel count="10"]</code></td><td><?php esc_html_e( 'Featured properties as a sliding row.', 'wbw-featured-properties' ); ?></td></tr>
				<tr><td><code>[wbw_feature_property]</code></td><td><?php esc_html_e( 'Owners\' page: their listings with "Use my plan" and buy buttons, status and views.', 'wbw-featured-properties' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Good to know', 'wbw-featured-properties' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'The star in Properties → All Properties and the "Featured property" box of WBW Property Manager feature a property for the default length', 'wbw-featured-properties' ); ?></li>
				<li><?php esc_html_e( 'Buying more days for a featured property adds them to its end date', 'wbw-featured-properties' ); ?></li>
				<li><?php esc_html_e( 'A feature starts only after the payment is confirmed; a refund ends it', 'wbw-featured-properties' ); ?></li>
				<li><?php esc_html_e( '"Shown" counts featured cards seen in featured sections; "Opened" counts visits to the property page while featured (not your own visits)', 'wbw-featured-properties' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-featured-properties-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-featured-properties' ); ?></a></p>
		</div>
		<?php
	}
}
