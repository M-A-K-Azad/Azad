<?php
/**
 * Properties → Analytics: dashboard, reports, CSV export, settings and How to Use – and a box on each property.
 *
 * @package WBWAnalytics
 */

defined( 'ABSPATH' ) || exit;

class WBWAN_Admin {

	const PAGE = 'wbwan';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwan_csv', array( __CLASS__, 'csv' ) );
		add_action( 'admin_post_wbwan_reset', array( __CLASS__, 'reset' ) );
		add_action( 'add_meta_boxes_wbw_property', array( __CLASS__, 'metabox' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $args = array(), $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW Property Analytics', 'wbw-property-analytics' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, __( 'Analytics', 'wbw-property-analytics' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Property Analytics', 'wbw-property-analytics' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Dashboard', 'wbw-property-analytics' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWAN_URL . 'assets/wbwre-admin.css', array(), WBWAN_VERSION );
		wp_enqueue_style( 'wbwan-admin', WBWAN_URL . 'assets/admin.css', array( 'wbwre-admin' ), WBWAN_VERSION );
		wp_enqueue_script( 'wbwre-tabs', WBWAN_URL . 'assets/wbwre-tabs.js', array( 'jquery' ), WBWAN_VERSION, true );
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwan_group', WBWAN_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$roles = array_keys( wp_roles()->get_names() );
		return array(
			'enabled'    => empty( $in['enabled'] ) ? 0 : 1,
			'events'     => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['events'] ?? array() ) ), array_keys( WBWAN_Core::events() ) ) ),
			'consent'    => in_array( $in['consent'] ?? '', array( 'none', 'cookie', 'js' ), true ) ? $in['consent'] : 'none',
			'cookie'     => preg_replace( '/[^A-Za-z0-9_\-\.]/', '', (string) ( $in['cookie'] ?? '' ) ),
			'cookie_v'   => sanitize_text_field( $in['cookie_v'] ?? '' ),
			'dnt'        => empty( $in['dnt'] ) ? 0 : 1,
			'skip_roles' => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['skip_roles'] ?? array() ) ), $roles ) ),
			'dedupe'     => max( 0, min( 1440, (int) ( $in['dedupe'] ?? 30 ) ) ),
			'retention'  => max( 30, min( 3650, (int) ( $in['retention'] ?? 395 ) ) ),
			'owner_tab'  => empty( $in['owner_tab'] ) ? 0 : 1,
		);
	}

	/* ------------------------------------------------------------ filters */

	/** Date range and filters from the request. */
	public static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30';
		$to    = current_time( 'Y-m-d' );
		$days  = array( '7' => 7, '30' => 30, '90' => 90, '365' => 365 );
		if ( 'custom' === $range ) {
			$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
			$to2  = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
			$from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ? $from : gmdate( 'Y-m-d', strtotime( $to ) - 29 * DAY_IN_SECONDS );
			$to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to2 ) ? $to2 : $to;
			if ( $from > $to ) {
				list( $from, $to ) = array( $to, $from );
			}
		} elseif ( 'month' === $range ) {
			$from = gmdate( 'Y-m-01', strtotime( $to ) );
		} elseif ( 'lastmonth' === $range ) {
			$from = gmdate( 'Y-m-01', strtotime( gmdate( 'Y-m-01', strtotime( $to ) ) . ' -1 month' ) );
			$to   = gmdate( 'Y-m-t', strtotime( $from ) );
		} else {
			$range = isset( $days[ $range ] ) ? $range : '30';
			$from  = gmdate( 'Y-m-d', strtotime( $to ) - ( $days[ $range ] - 1 ) * DAY_IN_SECONDS );
		}
		$len   = (int) round( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS ) + 1;
		$len   = max( 1, min( 3660, $len ) );
		$pfrom = gmdate( 'Y-m-d', strtotime( $from ) - $len * DAY_IN_SECONDS );
		$pto   = gmdate( 'Y-m-d', strtotime( $from ) - DAY_IN_SECONDS );
		$f     = array(
			'property' => isset( $_GET['property'] ) ? absint( $_GET['property'] ) : 0,
			'agent'    => isset( $_GET['agent'] ) ? absint( $_GET['agent'] ) : 0,
		);
		// phpcs:enable
		return compact( 'range', 'from', 'to', 'pfrom', 'pto', 'f', 'len' );
	}

	private static function agents_list() {
		return post_type_exists( 'wbw_agent' ) ? get_posts( array( 'post_type' => 'wbw_agent', 'post_status' => 'publish', 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC' ) ) : array();
	}

	/* ------------------------------------------------------------ page */

	private static function hero() {
		$title = __( 'WBW Property Analytics', 'wbw-property-analytics' );
		$tag   = __( 'Views, visitors, contacts and leads for every property – with charts, reports and CSV export.', 'wbw-property-analytics' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWAN_VERSION, WBWAN_SLUG, wbwan_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWAN_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div></div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap wbwre-admin wbwan-wrap">';
		self::hero();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#dashboard" class="is-active"><?php esc_html_e( 'Dashboard', 'wbw-property-analytics' ); ?></a>
			<a href="#properties"><?php esc_html_e( 'Properties', 'wbw-property-analytics' ); ?></a>
			<a href="#agents"><?php esc_html_e( 'Agents and leads', 'wbw-property-analytics' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings and privacy', 'wbw-property-analytics' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-analytics' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<?php
		$q = self::filters();
		self::filter_bar( $q );
		echo '<section class="wbwre-panel is-active" data-panel="dashboard">';
		self::dashboard( $q );
		echo '</section><section class="wbwre-panel" data-panel="properties">';
		self::properties( $q );
		echo '</section><section class="wbwre-panel" data-panel="agents">';
		self::agents( $q );
		echo '</section>';
		self::settings();
		echo '<section class="wbwre-panel" data-panel="how-to">';
		self::howto();
		echo '</section></div></div>';
	}

	private static function filter_bar( $q ) {
		$ranges = array(
			'7'         => __( 'Last 7 days', 'wbw-property-analytics' ),
			'30'        => __( 'Last 30 days', 'wbw-property-analytics' ),
			'90'        => __( 'Last 90 days', 'wbw-property-analytics' ),
			'365'       => __( 'Last 12 months', 'wbw-property-analytics' ),
			'month'     => __( 'This month', 'wbw-property-analytics' ),
			'lastmonth' => __( 'Last month', 'wbw-property-analytics' ),
			'custom'    => __( 'Choose dates…', 'wbw-property-analytics' ),
		);
		$props  = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'any', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
		?>
		<form class="wbwan-filter" method="get" action="<?php echo esc_url( admin_url( post_type_exists( 'wbw_property' ) ? 'edit.php' : 'options-general.php' ) ); ?>" data-filter>
			<?php if ( post_type_exists( 'wbw_property' ) ) : ?><input type="hidden" name="post_type" value="wbw_property"><?php endif; ?>
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
			<label><span><?php esc_html_e( 'Period', 'wbw-property-analytics' ); ?></span><select name="range" data-range>
				<?php foreach ( $ranges as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $q['range'], (string) $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
			</select></label>
			<label class="wbwan-dates" <?php echo 'custom' === $q['range'] ? '' : 'hidden'; ?>><span><?php esc_html_e( 'From – to', 'wbw-property-analytics' ); ?></span><span class="wbwan-two"><input type="date" name="from" value="<?php echo esc_attr( $q['from'] ); ?>"><input type="date" name="to" value="<?php echo esc_attr( $q['to'] ); ?>"></span></label>
			<label><span><?php esc_html_e( 'Property', 'wbw-property-analytics' ); ?></span><select name="property"><option value="0"><?php esc_html_e( 'All properties', 'wbw-property-analytics' ); ?></option>
				<?php foreach ( $props as $pid ) : ?><option value="<?php echo (int) $pid; ?>" <?php selected( $q['f']['property'], $pid ); ?>><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?>
			</select></label>
			<?php $agents = self::agents_list(); if ( $agents ) : ?>
			<label><span><?php esc_html_e( 'Agent', 'wbw-property-analytics' ); ?></span><select name="agent"><option value="0"><?php esc_html_e( 'All agents', 'wbw-property-analytics' ); ?></option>
				<?php foreach ( $agents as $a ) : ?><option value="<?php echo (int) $a->ID; ?>" <?php selected( $q['f']['agent'], $a->ID ); ?>><?php echo esc_html( $a->post_title ); ?></option><?php endforeach; ?>
			</select></label>
			<?php endif; ?>
			<button class="button button-primary"><?php esc_html_e( 'Show', 'wbw-property-analytics' ); ?></button>
			<span class="wbwan-actions">
				<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwan_csv', 'report' => 'properties', 'from' => $q['from'], 'to' => $q['to'], 'property' => $q['f']['property'], 'agent' => $q['f']['agent'] ), admin_url( 'admin-post.php' ) ), 'wbwan_csv' ) ); ?>"><?php esc_html_e( 'CSV: properties', 'wbw-property-analytics' ); ?></a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwan_csv', 'report' => 'daily', 'from' => $q['from'], 'to' => $q['to'], 'property' => $q['f']['property'], 'agent' => $q['f']['agent'] ), admin_url( 'admin-post.php' ) ), 'wbwan_csv' ) ); ?>"><?php esc_html_e( 'CSV: by day', 'wbw-property-analytics' ); ?></a>
				<button type="button" class="button" onclick="window.print()"><?php esc_html_e( 'Print report', 'wbw-property-analytics' ); ?></button>
			</span>
		</form>
		<script>document.querySelector('[data-range]').addEventListener('change',function(){document.querySelector('.wbwan-dates').hidden=this.value!=='custom';});jQuery(document).on('wbwre:tab',function(e,id){jQuery('[data-filter],.wbwan-print-head').toggle(id!=='settings'&&id!=='how-to');});</script>
		<p class="wbwan-print-head">
			<?php
			/* translators: 1: from date, 2: to date */
			echo esc_html( sprintf( __( 'Report for %1$s – %2$s', 'wbw-property-analytics' ), date_i18n( get_option( 'date_format' ), strtotime( $q['from'] ) ), date_i18n( get_option( 'date_format' ), strtotime( $q['to'] ) ) ) );
			if ( $q['f']['property'] ) {
				echo ' · ' . esc_html( get_the_title( $q['f']['property'] ) );
			}
			if ( $q['f']['agent'] ) {
				echo ' · ' . esc_html( get_the_title( $q['f']['agent'] ) );
			}
			?>
		</p>
		<?php
	}

	private static function tile( $label, $now, $before, $suffix = '' ) {
		$d = WBWAN_Report::delta( $now, $before );
		if ( null === $d ) {
			$chip = '<em class="up">' . esc_html__( 'new', 'wbw-property-analytics' ) . '</em>';
		} elseif ( 0 === $d ) {
			$chip = '<em>±0%</em>';
		} else {
			$chip = '<em class="' . ( $d > 0 ? 'up' : 'down' ) . '">' . ( $d > 0 ? '▲ ' : '▼ ' ) . esc_html( abs( $d ) ) . '%</em>';
		}
		$val = is_float( $now ) ? number_format_i18n( $now, 1 ) : number_format_i18n( (int) $now );
		return '<div class="wbwan-tile"><span>' . esc_html( $label ) . '</span><strong>' . esc_html( $val . $suffix ) . '</strong>' . $chip . '</div>';
	}

	private static function dashboard( $q ) {
		$t = WBWAN_Report::totals( $q['from'], $q['to'], $q['f'] );
		$p = WBWAN_Report::totals( $q['pfrom'], $q['pto'], $q['f'] );
		if ( ! array_sum( array_intersect_key( $t, WBWAN_Core::events() ) ) && ! array_sum( array_intersect_key( $p, WBWAN_Core::events() ) ) ) {
			echo '<div class="wbwan-empty"><h3>' . esc_html__( 'No visits counted yet', 'wbw-property-analytics' ) . '</h3><p>' . esc_html__( 'Counting starts now. Open a property page in a private window (administrators are not counted) and come back in a minute.', 'wbw-property-analytics' ) . '</p></div>';
		}
		echo '<div class="wbwan-tiles">';
		echo self::tile( __( 'Property views', 'wbw-property-analytics' ), $t['view'], $p['view'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Unique visitors', 'wbw-property-analytics' ), $t['visitors'], $p['visitors'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Inquiries', 'wbw-property-analytics' ), $t['inquiry'], $p['inquiry'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Viewing requests', 'wbw-property-analytics' ), $t['appointment'], $p['appointment'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Calls and WhatsApp', 'wbw-property-analytics' ), $t['phone'] + $t['whatsapp'], $p['phone'] + $p['whatsapp'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Favourites', 'wbw-property-analytics' ), $t['favorite'], $p['favorite'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Compare clicks', 'wbw-property-analytics' ), $t['compare'], $p['compare'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Listing impressions', 'wbw-property-analytics' ), $t['impression'], $p['impression'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Click-through rate', 'wbw-property-analytics' ), (float) $t['ctr'], (float) $p['ctr'], '%' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo self::tile( __( 'Visitors who got in touch', 'wbw-property-analytics' ), (float) $t['conv'], (float) $p['conv'], '%' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</div><p class="description">' . esc_html__( 'Arrows compare with the period of the same length just before.', 'wbw-property-analytics' ) . '</p>';

		$s = WBWAN_Report::series( $q['from'], $q['to'], $q['f'] );
		echo '<div class="wbwan-card"><h3>' . esc_html__( 'Views, visitors and leads per day', 'wbw-property-analytics' ) . '</h3>' . self::chart( $s ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<div class="wbwan-cols"><div class="wbwan-card"><h3>' . esc_html__( 'Most viewed properties', 'wbw-property-analytics' ) . '</h3>';
		self::prop_table( WBWAN_Report::top( $q['from'], $q['to'], $q['f'], 8 ), true );
		echo '</div><div class="wbwan-card"><h3>' . esc_html__( 'Most leads', 'wbw-property-analytics' ) . '</h3>';
		$lead_rows = WBWAN_Report::top( $q['from'], $q['to'], $q['f'], 8, 'inquiry' );
		$lead_rows = array_filter(
			$lead_rows,
			static function ( $r ) {
				return $r['leads'] + $r['contacts'] > 0;
			}
		);
		self::prop_table( $lead_rows, true );
		echo '</div></div>';

		$m = WBWAN_Report::months( $q['f'] );
		echo '<div class="wbwan-card"><h3>' . esc_html__( 'Monthly performance', 'wbw-property-analytics' ) . '</h3>' . self::bars( $m ) . '<div class="wbwan-scroll"><table class="widefat striped wbwan-t"><thead><tr><th>' . esc_html__( 'Month', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Views', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Visitors', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Calls / WhatsApp', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Inquiries', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Viewings', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Favourites', 'wbw-property-analytics' ) . '</th></tr></thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( array_reverse( $m, true ) as $k => $r ) {
			echo '<tr><td>' . esc_html( date_i18n( 'F Y', strtotime( $k . '-01' ) ) ) . '</td><td>' . (int) $r['view'] . '</td><td>' . (int) $r['visitors'] . '</td><td>' . (int) ( $r['phone'] + $r['whatsapp'] ) . '</td><td>' . (int) $r['inquiry'] . '</td><td>' . (int) $r['appointment'] . '</td><td>' . (int) $r['favorite'] . '</td></tr>';
		}
		echo '</tbody></table></div></div>';
	}

	private static function prop_table( $rows, $short = false ) {
		if ( ! $rows ) {
			echo '<p class="wbwan-muted">' . esc_html__( 'Nothing in this period yet.', 'wbw-property-analytics' ) . '</p>';
			return;
		}
		echo '<div class="wbwan-scroll"><table class="widefat striped wbwan-t"><thead><tr><th>' . esc_html__( 'Property', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Views', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Visitors', 'wbw-property-analytics' ) . '</th>';
		if ( ! $short ) {
			echo '<th>' . esc_html__( 'Impressions', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'CTR', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Favourites', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Compare', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Phone', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'WhatsApp', 'wbw-property-analytics' ) . '</th>';
		} else {
			echo '<th>' . esc_html__( 'Calls / WhatsApp', 'wbw-property-analytics' ) . '</th>';
		}
		echo '<th>' . esc_html__( 'Inquiries', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Viewings', 'wbw-property-analytics' ) . '</th>' . ( $short ? '' : '<th>' . esc_html__( 'Got in touch', 'wbw-property-analytics' ) . '</th>' ) . '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$pid   = (int) $r['property_id'];
			$thumb = get_the_post_thumbnail_url( $pid, 'thumbnail' );
			$name  = get_the_title( $pid );
			echo '<tr><td class="wbwan-prop">' . ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="">' : '' ) . '<a href="' . esc_url( self::url( array( 'property' => $pid, 'range' => isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30' ) ) ) . '">' . esc_html( $name ? $name : '#' . $pid ) . '</a></td><td><strong>' . (int) $r['view'] . '</strong></td><td>' . (int) $r['visitors'] . '</td>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! $short ) {
				echo '<td>' . (int) $r['impression'] . '</td><td>' . esc_html( number_format_i18n( $r['ctr'], 1 ) ) . '%</td><td>' . (int) $r['favorite'] . '</td><td>' . (int) $r['compare'] . '</td><td>' . (int) $r['phone'] . '</td><td>' . (int) $r['whatsapp'] . '</td>';
			} else {
				echo '<td>' . (int) ( $r['phone'] + $r['whatsapp'] ) . '</td>';
			}
			echo '<td>' . (int) $r['inquiry'] . '</td><td>' . (int) $r['appointment'] . '</td>' . ( $short ? '' : '<td>' . esc_html( number_format_i18n( $r['conv'], 1 ) ) . '%</td>' ) . '</tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function properties( $q ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'view';
		echo '<p>' . esc_html__( 'Every property with activity in the chosen period. Click a property to see only its numbers.', 'wbw-property-analytics' ) . ' ';
		$sorts = array(
			'view'     => __( 'Views', 'wbw-property-analytics' ),
			'inquiry'  => __( 'Inquiries', 'wbw-property-analytics' ),
			'phone'    => __( 'Phone', 'wbw-property-analytics' ),
			'whatsapp' => __( 'WhatsApp', 'wbw-property-analytics' ),
			'favorite' => __( 'Favourites', 'wbw-property-analytics' ),
		);
		echo esc_html__( 'Sort by:', 'wbw-property-analytics' ) . ' ';
		foreach ( $sorts as $k => $l ) {
			echo '<a class="wbwan-sort' . ( $order === $k ? ' is-on' : '' ) . '" href="' . esc_url( add_query_arg( array( 'orderby' => $k, 'range' => $q['range'], 'from' => $q['from'], 'to' => $q['to'], 'agent' => $q['f']['agent'] ), self::url() ) . '#properties' ) . '">' . esc_html( $l ) . '</a> ';
		}
		echo '</p>';
		self::prop_table( WBWAN_Report::top( $q['from'], $q['to'], $q['f'], 200, $order ) );
	}

	private static function agents( $q ) {
		$rows = WBWAN_Report::agents( $q['from'], $q['to'], $q['f'] );
		echo '<div class="wbwan-card"><h3>' . esc_html__( 'Agent performance', 'wbw-property-analytics' ) . '</h3>';
		if ( ! post_type_exists( 'wbw_agent' ) ) {
			echo '<p class="wbwan-muted">' . esc_html__( 'Install WBW Agent and Agency Manager to see numbers per agent.', 'wbw-property-analytics' ) . '</p>';
		} elseif ( ! $rows ) {
			echo '<p class="wbwan-muted">' . esc_html__( 'Nothing in this period yet. Properties need an agent to appear here.', 'wbw-property-analytics' ) . '</p>';
		} else {
			echo '<div class="wbwan-scroll"><table class="widefat striped wbwan-t"><thead><tr><th>' . esc_html__( 'Agent', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Properties', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Views', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Visitors', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Calls / WhatsApp', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Inquiries', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Viewings', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Got in touch', 'wbw-property-analytics' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td><a href="' . esc_url( self::url( array( 'agent' => $r['agent_id'], 'range' => $q['range'] ) ) ) . '">' . esc_html( get_the_title( $r['agent_id'] ) ) . '</a></td><td>' . (int) $r['props'] . '</td><td><strong>' . (int) $r['view'] . '</strong></td><td>' . (int) $r['visitors'] . '</td><td>' . (int) ( $r['phone'] + $r['whatsapp'] ) . '</td><td>' . (int) $r['inquiry'] . '</td><td>' . (int) $r['appointment'] . '</td><td>' . esc_html( number_format_i18n( $r['conv'], 1 ) ) . '%</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '</div>';
		$l = WBWAN_Report::leads( $q['from'], $q['to'], $q['f'] );
		echo '<div class="wbwan-card"><h3>' . esc_html__( 'Lead statistics', 'wbw-property-analytics' ) . '</h3>';
		if ( null === $l ) {
			echo '<p class="wbwan-muted">' . esc_html__( 'Install WBW Property Inquiry Manager to see where your leads come from and how far they got.', 'wbw-property-analytics' ) . '</p></div>';
			return;
		}
		/* translators: %d: number of leads */
		echo '<p><strong>' . esc_html( sprintf( _n( '%d lead in this period', '%d leads in this period', $l['total'], 'wbw-property-analytics' ), $l['total'] ) ) . '</strong></p><div class="wbwan-cols">';
		foreach ( array( 'source' => __( 'Where they came from', 'wbw-property-analytics' ), 'status' => __( 'Where they are now', 'wbw-property-analytics' ) ) as $k => $title ) {
			echo '<div><h4>' . esc_html( $title ) . '</h4>';
			if ( ! $l[ $k ] ) {
				echo '<p class="wbwan-muted">—</p>';
			}
			foreach ( $l[ $k ] as $name => $n ) {
				$w = $l['total'] ? round( 100 * $n / $l['total'] ) : 0;
				echo '<div class="wbwan-hbar"><span>' . esc_html( $name ) . '</span><i style="width:' . (int) $w . '%"></i><b>' . (int) $n . '</b></div>';
			}
			echo '</div>';
		}
		echo '</div></div>';
	}

	/* ------------------------------------------------------------ charts (inline SVG, no external library) */

	private static function chart( $series ) {
		$w   = 1000;
		$h   = 260;
		$pad = array( 36, 16, 26, 16 ); // left right bottom top.
		$n   = count( $series );
		$max = 1;
		foreach ( $series as $r ) {
			$max = max( $max, $r['view'], $r['visitors'], $r['leads'] + $r['contacts'] );
		}
		$max  = (int) ( ceil( $max / 5 ) * 5 );
		$iw   = $w - $pad[0] - $pad[1];
		$ih   = $h - $pad[2] - $pad[3];
		$x    = static function ( $i ) use ( $n, $iw, $pad ) {
			return $pad[0] + ( $n > 1 ? $iw * $i / ( $n - 1 ) : $iw / 2 );
		};
		$y    = static function ( $v ) use ( $max, $ih, $pad ) {
			return $pad[3] + $ih - $ih * $v / $max;
		};
		$svg  = '<svg class="wbwan-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr__( 'Daily views, visitors and leads', 'wbw-property-analytics' ) . '">';
		for ( $g = 0; $g <= 4; $g++ ) {
			$gy   = $y( $max * $g / 4 );
			$svg .= '<line x1="' . $pad[0] . '" x2="' . ( $w - $pad[1] ) . '" y1="' . round( $gy, 1 ) . '" y2="' . round( $gy, 1 ) . '" class="g"/><text x="' . ( $pad[0] - 6 ) . '" y="' . round( $gy + 4, 1 ) . '" text-anchor="end">' . (int) ( $max * $g / 4 ) . '</text>';
		}
		$bw   = max( 2, min( 18, $iw / max( 1, $n ) * 0.5 ) );
		$i    = 0;
		$lv   = array();
		$lu   = array();
		$step = max( 1, (int) ceil( $n / 10 ) );
		foreach ( $series as $day => $r ) {
			$cx   = $x( $i );
			$lead = $r['leads'] + $r['contacts'];
			if ( $lead ) {
				$svg .= '<rect class="b" x="' . round( $cx - $bw / 2, 1 ) . '" y="' . round( $y( $lead ), 1 ) . '" width="' . round( $bw, 1 ) . '" height="' . round( $pad[3] + $ih - $y( $lead ), 1 ) . '"><title>' . esc_html( $day . ': ' . $lead ) . '</title></rect>';
			}
			$lv[] = round( $cx, 1 ) . ',' . round( $y( $r['view'] ), 1 );
			$lu[] = round( $cx, 1 ) . ',' . round( $y( $r['visitors'] ), 1 );
			if ( 0 === $i % $step ) {
				$svg .= '<text x="' . round( $cx, 1 ) . '" y="' . ( $h - 6 ) . '" text-anchor="middle">' . esc_html( date_i18n( 'j M', strtotime( $day ) ) ) . '</text>';
			}
			++$i;
		}
		if ( $n > 0 ) {
			$svg .= '<polygon class="a" points="' . round( $x( 0 ), 1 ) . ',' . ( $pad[3] + $ih ) . ' ' . implode( ' ', $lv ) . ' ' . round( $x( $n - 1 ), 1 ) . ',' . ( $pad[3] + $ih ) . '"/>';
			$svg .= '<polyline class="v" points="' . implode( ' ', $lv ) . '"/><polyline class="u" points="' . implode( ' ', $lu ) . '"/>';
		}
		$svg .= '</svg>';
		return $svg . '<div class="wbwan-legend"><span class="v">' . esc_html__( 'Views', 'wbw-property-analytics' ) . '</span><span class="u">' . esc_html__( 'Unique visitors', 'wbw-property-analytics' ) . '</span><span class="b">' . esc_html__( 'Leads and contacts', 'wbw-property-analytics' ) . '</span></div>';
	}

	private static function bars( $months ) {
		$max = 1;
		foreach ( $months as $r ) {
			$max = max( $max, $r['view'] );
		}
		$h = '<div class="wbwan-months">';
		foreach ( $months as $k => $r ) {
			$h .= '<div title="' . esc_attr( $r['view'] . ' / ' . $r['leads'] ) . '"><i style="height:' . (int) round( 100 * $r['view'] / $max ) . '%"><b style="height:' . (int) ( $r['view'] ? round( 100 * min( $r['view'], $r['leads'] + $r['contacts'] ) / $r['view'] ) : 0 ) . '%"></b></i><span>' . esc_html( date_i18n( 'M', strtotime( $k . '-01' ) ) ) . '</span></div>';
		}
		return $h . '</div>';
	}

	/* ------------------------------------------------------------ CSV */

	public static function csv() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwan_csv' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-analytics' ) );
		}
		$from   = isset( $_GET['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['from'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : gmdate( 'Y-m-d', time() - 29 * DAY_IN_SECONDS );
		$to     = isset( $_GET['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['to'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : current_time( 'Y-m-d' );
		$f      = array(
			'property' => isset( $_GET['property'] ) ? absint( $_GET['property'] ) : 0,
			'agent'    => isset( $_GET['agent'] ) ? absint( $_GET['agent'] ) : 0,
		);
		$report = isset( $_GET['report'] ) && 'daily' === $_GET['report'] ? 'daily' : 'properties';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=property-analytics-' . $report . '-' . $from . '-to-' . $to . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$cols = array_keys( WBWAN_Core::events() );
		$safe = static function ( $v ) {
			$v = (string) $v;
			return preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v;
		};
		if ( 'daily' === $report ) {
			fputcsv( $out, array_merge( array( 'date', 'visitors' ), $cols ) );
			foreach ( WBWAN_Report::series( $from, $to, $f ) as $day => $r ) {
				$line = array( $day, $r['visitors'] );
				foreach ( $cols as $c ) {
					$line[] = $r[ $c ];
				}
				fputcsv( $out, $line );
			}
		} else {
			fputcsv( $out, array_merge( array( 'property_id', 'property', 'agent', 'url', 'visitors' ), $cols, array( 'ctr_percent', 'got_in_touch_percent' ) ) );
			foreach ( WBWAN_Report::top( $from, $to, $f, 5000 ) as $r ) {
				$agent = (int) get_post_meta( $r['property_id'], '_wbw_agent_id', true );
				$line  = array( $r['property_id'], $safe( get_the_title( $r['property_id'] ) ), $safe( $agent ? get_the_title( $agent ) : '' ), get_permalink( $r['property_id'] ), $r['visitors'] );
				foreach ( $cols as $c ) {
					$line[] = $r[ $c ];
				}
				$line[] = $r['ctr'];
				$line[] = $r['conv'];
				fputcsv( $out, $line );
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwan_reset' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-analytics' ) );
		}
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . WBWAN_Core::table() ); // phpcs:ignore WordPress.DB
		wp_safe_redirect( self::url( array( 'wbwan_msg' => 'reset' ), 'settings' ) );
		exit;
	}

	/* ------------------------------------------------------------ settings tab */

	private static function settings() {
		$o = WBWAN_Core::options();
		$n = WBWAN_Core::OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwan_group' ); ?>
			<section class="wbwre-panel" data-panel="settings">
				<?php if ( isset( $_GET['wbwan_msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?><div class="notice notice-success inline"><p><?php esc_html_e( 'All statistics were deleted.', 'wbw-property-analytics' ); ?></p></div><?php endif; ?>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Counting', 'wbw-property-analytics' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( $o['enabled'], 1 ); ?>> <?php esc_html_e( 'Count visits and clicks', 'wbw-property-analytics' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'What to count', 'wbw-property-analytics' ); ?></th><td><div class="wbwre-checks">
						<?php foreach ( WBWAN_Core::events() as $k => $l ) : ?><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[events][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['events'], true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?>
					</div><p class="description"><?php esc_html_e( 'Phone, WhatsApp and email clicks are counted on any link on a property page or card, including WBW Contact Buttons. Inquiries come from WBW Property Inquiry Manager and viewing requests from WBW Property Appointment Booking.', 'wbw-property-analytics' ); ?></p></td></tr>
					<tr><th><label for="wbwan_dd"><?php esc_html_e( 'Same visit', 'wbw-property-analytics' ); ?></label></th><td><input id="wbwan_dd" type="number" min="0" max="1440" class="small-text" name="<?php echo esc_attr( $n ); ?>[dedupe]" value="<?php echo (int) $o['dedupe']; ?>"> <?php esc_html_e( 'minutes', 'wbw-property-analytics' ); ?><p class="description"><?php esc_html_e( 'Reloading a page or clicking the same button again within this time is counted once.', 'wbw-property-analytics' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Do not count', 'wbw-property-analytics' ); ?></th><td><div class="wbwre-checks">
						<?php foreach ( wp_roles()->get_names() as $k => $l ) : ?><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[skip_roles][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['skip_roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $l ) ); ?></label><?php endforeach; ?>
					</div><p class="description"><?php esc_html_e( 'Logged-in users with these roles. Search engines and other robots are never counted.', 'wbw-property-analytics' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Privacy', 'wbw-property-analytics' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[dnt]" value="1" <?php checked( $o['dnt'], 1 ); ?>> <?php esc_html_e( 'Respect "Do Not Track" and "Global Privacy Control" in the browser', 'wbw-property-analytics' ); ?></label>
						<p class="description"><?php esc_html_e( 'No cookies are set. Visitors get an anonymous code that changes every day; IP addresses are not stored. A text for your privacy policy is added under Settings → Privacy.', 'wbw-property-analytics' ); ?></p>
					</td></tr>
					<tr><th><label for="wbwan_cons"><?php esc_html_e( 'Consent', 'wbw-property-analytics' ); ?></label></th><td><select id="wbwan_cons" name="<?php echo esc_attr( $n ); ?>[consent]">
						<option value="none" <?php selected( $o['consent'], 'none' ); ?>><?php esc_html_e( 'Count every visitor (anonymous, no cookies)', 'wbw-property-analytics' ); ?></option>
						<option value="cookie" <?php selected( $o['consent'], 'cookie' ); ?>><?php esc_html_e( 'Only after consent – read my cookie banner\'s cookie', 'wbw-property-analytics' ); ?></option>
						<option value="js" <?php selected( $o['consent'], 'js' ); ?>><?php esc_html_e( 'Only after consent – my banner calls wbwAnalyticsConsent()', 'wbw-property-analytics' ); ?></option>
					</select>
					<p><input type="text" class="regular-text" placeholder="<?php esc_attr_e( 'Cookie name, e.g. cookieyes-consent', 'wbw-property-analytics' ); ?>" name="<?php echo esc_attr( $n ); ?>[cookie]" value="<?php echo esc_attr( $o['cookie'] ); ?>"> <input type="text" class="regular-text" placeholder="<?php esc_attr_e( 'Must contain, e.g. analytics:yes', 'wbw-property-analytics' ); ?>" name="<?php echo esc_attr( $n ); ?>[cookie_v]" value="<?php echo esc_attr( $o['cookie_v'] ); ?>"></p>
					<p class="description"><?php esc_html_e( 'With "cookie", visits count only when that cookie exists (and contains the text, if you fill it in). With the JavaScript option, nothing is counted until your banner runs wbwAnalyticsConsent(); the choice is remembered in the browser.', 'wbw-property-analytics' ); ?></p></td></tr>
					<tr><th><label for="wbwan_ret"><?php esc_html_e( 'Keep statistics for', 'wbw-property-analytics' ); ?></label></th><td><input id="wbwan_ret" type="number" min="30" max="3650" class="small-text" name="<?php echo esc_attr( $n ); ?>[retention]" value="<?php echo (int) $o['retention']; ?>"> <?php esc_html_e( 'days', 'wbw-property-analytics' ); ?><p class="description"><?php esc_html_e( 'Older counts are deleted every day. 395 days keeps a full year to compare with.', 'wbw-property-analytics' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Owners and agents', 'wbw-property-analytics' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[owner_tab]" value="1" <?php checked( $o['owner_tab'], 1 ); ?>> <?php esc_html_e( 'Show a "Statistics" tab in WBW User Accounts with the numbers of their own properties', 'wbw-property-analytics' ); ?></label><p class="description"><?php esc_html_e( 'Or put [wbw_property_stats] on any page for logged-in owners.', 'wbw-property-analytics' ); ?></p></td></tr>
				</table>
				<p><a class="button button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwan_reset' ), 'wbwan_reset' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete all statistics? This cannot be undone.', 'wbw-property-analytics' ) ); ?>');"><?php esc_html_e( 'Delete all statistics', 'wbw-property-analytics' ); ?></a></p>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-analytics' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Nothing to set up', 'wbw-property-analytics' ); ?></h4><p><?php esc_html_e( 'After you add the key, views and clicks on your property pages and cards are counted.', 'wbw-property-analytics' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Read the dashboard', 'wbw-property-analytics' ); ?></h4><p><?php esc_html_e( 'Pick a period, a property or an agent. Tiles show totals and the change against the period before.', 'wbw-property-analytics' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Export or print', 'wbw-property-analytics' ); ?></h4><p><?php esc_html_e( 'Download CSV files for Excel or Google Sheets, or print a clean report for owners.', 'wbw-property-analytics' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Share with owners', 'wbw-property-analytics' ); ?></h4><p><?php esc_html_e( 'Owners and agents see their own numbers in WBW User Accounts or with [wbw_property_stats].', 'wbw-property-analytics' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What is counted', 'wbw-property-analytics' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Number', 'wbw-property-analytics' ); ?></th><th><?php esc_html_e( 'Meaning', 'wbw-property-analytics' ); ?></th></tr>
				<tr><td><?php esc_html_e( 'Views', 'wbw-property-analytics' ); ?></td><td><?php esc_html_e( 'A property page was opened (once per visitor in the "same visit" time).', 'wbw-property-analytics' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Unique visitors', 'wbw-property-analytics' ); ?></td><td><?php esc_html_e( 'Different visitors per day who opened a property page.', 'wbw-property-analytics' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Listing impressions', 'wbw-property-analytics' ); ?></td><td><?php esc_html_e( 'A property card was actually seen on screen in a listing, search result or featured section.', 'wbw-property-analytics' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Click-through rate', 'wbw-property-analytics' ); ?></td><td><?php esc_html_e( 'Views ÷ impressions.', 'wbw-property-analytics' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Got in touch', 'wbw-property-analytics' ); ?></td><td><?php esc_html_e( 'Inquiries, viewing requests, phone, WhatsApp and email clicks ÷ unique visitors.', 'wbw-property-analytics' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'For developers', 'wbw-property-analytics' ); ?></h3>
			<div class="wbwre-sc">// Count your own button (PHP)
wbw_analytics_track( 'phone', $property_id );

&lt;!-- Or in HTML: any element with data-wbwan --&gt;
&lt;a href="#" data-wbwan="whatsapp" data-wbwan-id="123"&gt;Chat&lt;/a&gt;

// Consent from your cookie banner (JavaScript)
wbwAnalyticsConsent();</div>
			<p><a href="https://webbuilderwordpress.com/wbw-property-analytics-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-analytics' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ property box and dashboard widget */

	public static function metabox() {
		add_meta_box( 'wbwan_box', __( 'Statistics – last 30 days', 'wbw-property-analytics' ), array( __CLASS__, 'box' ), 'wbw_property', 'side', 'default' );
	}

	public static function box( $post ) {
		$to   = current_time( 'Y-m-d' );
		$from = gmdate( 'Y-m-d', strtotime( $to ) - 29 * DAY_IN_SECONDS );
		$t    = WBWAN_Report::totals( $from, $to, array( 'property' => $post->ID ) );
		$rows = array(
			__( 'Views', 'wbw-property-analytics' )             => $t['view'],
			__( 'Unique visitors', 'wbw-property-analytics' )   => $t['visitors'],
			__( 'Seen in listings', 'wbw-property-analytics' )  => $t['impression'],
			__( 'Calls and WhatsApp', 'wbw-property-analytics' ) => $t['phone'] + $t['whatsapp'],
			__( 'Inquiries', 'wbw-property-analytics' )         => $t['inquiry'],
			__( 'Viewing requests', 'wbw-property-analytics' )  => $t['appointment'],
			__( 'Saved as favourite', 'wbw-property-analytics' ) => $t['favorite'],
		);
		echo '<table style="width:100%">';
		foreach ( $rows as $l => $v ) {
			echo '<tr><td>' . esc_html( $l ) . '</td><td style="text-align:right"><strong>' . (int) $v . '</strong></td></tr>';
		}
		echo '</table><p><a href="' . esc_url( self::url( array( 'property' => $post->ID ) ) ) . '">' . esc_html__( 'Full report →', 'wbw-property-analytics' ) . '</a></p>';
	}

	public static function widget() {
		if ( current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget( 'wbwan_widget', __( 'Property analytics – last 7 days', 'wbw-property-analytics' ), array( __CLASS__, 'widget_body' ) );
		}
	}

	public static function widget_body() {
		$to   = current_time( 'Y-m-d' );
		$from = gmdate( 'Y-m-d', strtotime( $to ) - 6 * DAY_IN_SECONDS );
		$t    = WBWAN_Report::totals( $from, $to );
		$top  = WBWAN_Report::top( $from, $to, array(), 3 );
		/* translators: 1: views, 2: visitors, 3: leads */
		echo '<p>' . esc_html( sprintf( __( '%1$d views · %2$d visitors · %3$d leads and contacts', 'wbw-property-analytics' ), $t['view'], $t['visitors'], $t['leads'] + $t['contacts'] ) ) . '</p><ol>';
		foreach ( $top as $r ) {
			echo '<li>' . esc_html( get_the_title( $r['property_id'] ) ) . ' – ' . (int) $r['view'] . '</li>';
		}
		echo '</ol><p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the dashboard →', 'wbw-property-analytics' ) . '</a></p>';
	}
}
