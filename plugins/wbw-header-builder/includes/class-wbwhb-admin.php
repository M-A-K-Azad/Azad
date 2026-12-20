<?php
/**
 * Dashboard: WBW Header page with the drag-and-drop builder, content, colours, settings and a how-to.
 *
 * @package WBWHeaderBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHB_Admin {

	const PAGE = 'wbw-header';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_wbwhb_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'admin_notices', array( __CLASS__, 'ready_notice' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
		add_action( 'update_option_' . WBWHB_Settings::OPT, array( __CLASS__, 'after_save' ), 10, 2 );
	}

	public static function menu() {
		$svg = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#a7aaad"><rect x="2" y="2" width="16" height="3" rx="1"/><rect x="2" y="7" width="16" height="5" rx="1.2"/><rect x="2" y="14" width="10" height="3" rx="1"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_menu_page( __( 'WBW Header Builder', 'wbw-header-builder' ), __( 'WBW Header', 'wbw-header-builder' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ), $svg, 59 );
	}

	public static function register() {
		register_setting(
			'wbwhb_group',
			WBWHB_Settings::OPT,
			array( 'sanitize_callback' => array( 'WBWHB_Settings', 'sanitize' ) )
		);
	}

	/** Remember whether the header was just switched on or off, for the message after saving. */
	public static function after_save( $old, $new ) {
		$was = ! empty( $old['general']['enabled'] );
		$now = ! empty( $new['general']['enabled'] );
		if ( $was !== $now ) {
			set_transient( 'wbwhb_switched_' . get_current_user_id(), $now ? 'on' : 'off', MINUTE_IN_SECONDS );
		}
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwhb-admin', WBWHB_URL . 'assets/admin/admin.css', array(), WBWHB_VERSION );
		wp_enqueue_script( 'wbwhb-admin', WBWHB_URL . 'assets/admin/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), WBWHB_VERSION, true );

		$types = array();
		foreach ( WBWHB_Settings::types() as $k => $t ) {
			$types[ $k ] = array(
				'label' => $t[0],
				'icon'  => WBWHB_Icons::get( $t[1] ),
				'desc'  => $t[2],
				'opts'  => $t[3],
			);
		}
		$menus = array( array( 0, __( 'Automatic (menu location, then your main menu)', 'wbw-header-builder' ) ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[] = array( (int) $m->term_id, $m->name );
		}
		$icons = array();
		foreach ( WBWHB_Settings::icon_choices() as $i ) {
			$icons[ $i ] = $i ? WBWHB_Icons::get( $i ) : '';
		}
		$s = WBWHB_Settings::get();
		wp_localize_script(
			'wbwhb-admin',
			'WBWHB',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'wbwhb_preview' ),
				'layout'   => $s['layout'],
				'defaults' => WBWHB_Settings::default_layout(),
				'types'    => $types,
				'rows'     => WBWHB_Settings::rows(),
				'menus'    => $menus,
				'icons'    => $icons,
				'presets'  => WBWHB_Settings::presets(),
				'keys'     => WBWHB_Settings::preset_keys(),
				'enabled'  => (int) $s['general']['enabled'],
				'i18n'     => array(
					'show_m'   => __( 'Show on phones', 'wbw-header-builder' ),
					'show_t'   => __( 'Show text next to the icon', 'wbw-header-builder' ),
					'btn_text' => __( 'Button text', 'wbw-header-builder' ),
					'btn_url'  => __( 'Link', 'wbw-header-builder' ),
					'btn_icon' => __( 'Icon', 'wbw-header-builder' ),
					'newtab'   => __( 'Open in a new tab', 'wbw-header-builder' ),
					'style'    => __( 'Style', 'wbw-header-builder' ),
					'filled'   => __( 'Filled', 'wbw-header-builder' ),
					'outline'  => __( 'Outline', 'wbw-header-builder' ),
					'txt'      => __( 'Text', 'wbw-header-builder' ),
					'url'      => __( 'Link (optional)', 'wbw-header-builder' ),
					'html'     => __( 'HTML or shortcode', 'wbw-header-builder' ),
					'menu'     => __( 'Menu', 'wbw-header-builder' ),
					'mega'     => __( 'Mega menu: drop-downs with sub-items become a wide panel with columns', 'wbw-header-builder' ),
					'cd_end'   => __( 'Ends on (your site’s time zone)', 'wbw-header-builder' ),
					'cd_txt'   => __( 'Sale ends in', 'wbw-header-builder' ),
					'none'     => __( 'No icon', 'wbw-header-builder' ),
					'remove'   => __( 'Remove', 'wbw-header-builder' ),
					'settings' => __( 'Options', 'wbw-header-builder' ),
					'drop'     => __( 'Drop items here', 'wbw-header-builder' ),
					'reset'    => __( 'Put every item back where it started? Your content and colours stay.', 'wbw-header-builder' ),
					'select'   => __( 'Choose logo', 'wbw-header-builder' ),
					'loading'  => __( 'Updating preview…', 'wbw-header-builder' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------- preview */

	public static function ajax_preview() {
		check_ajax_referer( 'wbwhb_preview', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		$raw = isset( $_POST[ WBWHB_Settings::OPT ] ) ? wp_unslash( $_POST[ WBWHB_Settings::OPT ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised next.
		$s   = WBWHB_Settings::sanitize( $raw );
		echo self::preview_document( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_die();
	}

	/** A small stand-alone page (loaded into an iframe) that shows the header exactly like the site. */
	public static function preview_document( $s ) {
		$css    = WBWHB_URL . 'assets/css/wbwhb.css?ver=' . WBWHB_VERSION;
		$mcss   = WBWHB_URL . 'assets/css/wbwhb-mobile.css?ver=' . WBWHB_VERSION;
		$js     = WBWHB_URL . 'assets/js/wbwhb.js?ver=' . WBWHB_VERSION;
		$header = WBWHB_Render::markup( $s, true );
		$lines  = '';
		for ( $i = 0; $i < 3; $i++ ) {
			$lines .= '<div class="pv-card"><div class="pv-img"></div><i style="width:70%"></i><i style="width:45%"></i></div>';
		}
		ob_start();
		?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?php echo esc_url( $css ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( $mcss ); ?>" media="(max-width: <?php echo (int) $s['general']['breakpoint']; ?>px)">
<style><?php echo WBWHB_Render::css_vars( $s ); // phpcs:ignore ?>
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f7f8fc;color:#1f2937}
.pv-hero{max-width:var(--wbwhb-w,1240px);margin:26px auto 0;padding:0 20px}
.pv-hero b{display:block;height:26px;width:46%;border-radius:8px;background:#dfe3ee;margin-bottom:12px}
.pv-hero i{display:block;height:12px;border-radius:6px;background:#e7eaf2;margin-bottom:8px}
.pv-grid{max-width:var(--wbwhb-w,1240px);margin:20px auto 40px;padding:0 20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px}
.pv-card{background:#fff;border-radius:14px;padding:12px;box-shadow:0 10px 24px -18px rgba(15,23,42,.4)}
.pv-img{height:110px;border-radius:10px;background:linear-gradient(135deg,#eef2ff,#f5f3ff);margin-bottom:10px}
.pv-card i{display:block;height:10px;border-radius:5px;background:#e7eaf2;margin-bottom:7px}
#wbwhb{position:relative!important;top:auto!important}
</style></head>
<body class="wbwhb-on wbwhb-pv">
		<?php echo $header; // phpcs:ignore ?>
<div class="pv-hero"><b></b><i style="width:80%"></i><i style="width:62%"></i></div>
<div class="pv-grid"><?php echo $lines; // phpcs:ignore ?></div>
<script src="<?php echo esc_url( $js ); ?>"></script>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(a){e.preventDefault();}},true);document.addEventListener('submit',function(e){e.preventDefault();},true);</script>
</body></html>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------- notices */

	public static function ready_notice() {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || WBWHB_Settings::enabled() || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'themes' ), true ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'WBW Header Builder is installed but switched off.', 'wbw-header-builder' ) . '</strong> ' . esc_html__( 'Your current header is still showing. Build your new header, then switch it on: the theme header (and any other header plugin) will be hidden while WBW Header is on.', 'wbw-header-builder' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Build my header →', 'wbw-header-builder' ) . '</a></p></div>';
	}

	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) || is_admin() || ! is_admin_bar_showing() ) {
			return;
		}
		$on = WBWHB_Settings::enabled();
		$bar->add_node(
			array(
				'id'    => 'wbwhb',
				'title' => '<span style="color:' . ( $on ? '#7ee2a8' : '#c3c4c7' ) . '">● </span>' . esc_html__( 'WBW Header', 'wbw-header-builder' ),
				'href'  => admin_url( 'admin.php?page=' . self::PAGE ),
			)
		);
	}

	/* ------------------------------------------------------------- helpers */

	private static function name( $group, $key, $sub = '' ) {
		return esc_attr( WBWHB_Settings::OPT . '[' . $group . '][' . $key . ']' . ( '' !== $sub ? '[' . $sub . ']' : '' ) );
	}

	private static function switch_field( $group, $key, $value, $label, $desc = '' ) {
		echo '<div class="wbwhb-field"><span class="wbwhb-field-l">' . esc_html( $label ) . '</span><div class="wbwhb-field-c"><label class="wbwhb-switch"><input type="checkbox" name="' . self::name( $group, $key ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '><span></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	private static function text_field( $group, $key, $value, $label, $type = 'text', $desc = '', $attrs = '' ) {
		echo '<div class="wbwhb-field"><label class="wbwhb-field-l" for="wbwhb-' . esc_attr( $group . '-' . $key ) . '">' . esc_html( $label ) . '</label><div class="wbwhb-field-c"><input id="wbwhb-' . esc_attr( $group . '-' . $key ) . '" type="' . esc_attr( $type ) . '" class="regular-text" name="' . self::name( $group, $key ) . '" value="' . esc_attr( $value ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	private static function range_field( $group, $key, $value, $label, $min, $max, $unit = 'px' ) {
		echo '<div class="wbwhb-field"><label class="wbwhb-field-l">' . esc_html( $label ) . '</label><div class="wbwhb-field-c wbwhb-range"><input type="range" min="' . (int) $min . '" max="' . (int) $max . '" name="' . self::name( $group, $key ) . '" value="' . esc_attr( $value ) . '"><output>' . esc_html( $value ) . '</output>' . esc_html( $unit ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function color_field( $key, $value, $label ) {
		$d = WBWHB_Settings::defaults();
		echo '<div class="wbwhb-field wbwhb-color-row"><span class="wbwhb-field-l">' . esc_html( $label ) . '</span><div class="wbwhb-field-c"><input type="text" class="wbwhb-color" data-key="' . esc_attr( $key ) . '" data-default-color="' . esc_attr( $d['style'][ $key ] ) . '" name="' . self::name( 'style', $key ) . '" value="' . esc_attr( $value ) . '"></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function license_box() {
		if ( wbwhb_licensed() ) {
			echo '<span class="wbwhb-pill ok">● ' . esc_html__( 'Free key active', 'wbw-header-builder' ) . '</span>';
			return;
		}
		echo '<span class="wbwhb-pill off">● ' . esc_html__( 'Not activated', 'wbw-header-builder' ) . '</span> ';
		echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( WBWHB_SLUG ) ) . '">' . esc_html__( 'Get free key →', 'wbw-header-builder' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-header-builder' ) . '</a>';
	}

	/* ------------------------------------------------------------- page */

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s        = WBWHB_Settings::get();
		$g        = $s['general'];
		$c        = $s['content'];
		$st       = $s['style'];
		$on       = ! empty( $g['enabled'] );
		$switched = get_transient( 'wbwhb_switched_' . get_current_user_id() );
		if ( $switched ) {
			delete_transient( 'wbwhb_switched_' . get_current_user_id() );
		}
		$detected = WBWHB_Takeover::detect();
		?>
		<div class="wrap wbwhb-wrap-admin">
			<hr class="wp-header-end">
			<div class="wbwhb-hero">
				<div class="wbwhb-logo-badge">WBW</div>
				<div class="wbwhb-hero-t">
					<h1><?php esc_html_e( 'WBW Header Builder', 'wbw-header-builder' ); ?> <span class="wbwhb-ver">v<?php echo esc_html( WBWHB_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Top bar, main header and below-header row for any theme. Switch items on or off, drag them where you want, use your brand colours.', 'wbw-header-builder' ); ?></p>
				</div>
				<div class="wbwhb-hero-l"><?php self::license_box(); ?></div>
			</div>

			<?php if ( 'on' === $switched ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'WBW Header is on.', 'wbw-header-builder' ); ?></strong> <?php esc_html_e( 'Your theme header is hidden and your new header is live.', 'wbw-header-builder' ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site →', 'wbw-header-builder' ); ?></a></p></div>
			<?php elseif ( 'off' === $switched ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'WBW Header is off. Your theme header is back, exactly as it was.', 'wbw-header-builder' ); ?></p></div>
			<?php elseif ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Header saved.', 'wbw-header-builder' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['welcome'] ) && ! $on ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="wbwhb-welcome">
					<h2><?php esc_html_e( '👋 Welcome! Your new header is ready to build.', 'wbw-header-builder' ); ?></h2>
					<ol>
						<li><?php esc_html_e( 'Switch items on or off and drag them where you want them (the preview updates as you go).', 'wbw-header-builder' ); ?></li>
						<li><?php esc_html_e( 'Fill in your phone, email, social links and announcement on the Content tab.', 'wbw-header-builder' ); ?></li>
						<li><?php esc_html_e( 'Pick your brand colours, then turn on “WBW Header” at the top and click Save.', 'wbw-header-builder' ); ?></li>
					</ol>
					<p><?php esc_html_e( 'Until you switch it on, your visitors keep seeing your current header.', 'wbw-header-builder' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! wbwhb_licensed() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Without the free key only the main header shows on your site; the top bar and the below-header row pause. Get your free key to switch them on – you can build everything here first.', 'wbw-header-builder' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php" id="wbwhb-form">
				<?php settings_fields( 'wbwhb_group' ); ?>
				<input type="hidden" id="wbwhb-layout" name="<?php echo esc_attr( WBWHB_Settings::OPT ); ?>[layout]" value="<?php echo esc_attr( wp_json_encode( $s['layout'] ) ); ?>">
				<input type="hidden" name="<?php echo self::name( 'style', 'preset' ); // phpcs:ignore ?>" id="wbwhb-preset" value="<?php echo esc_attr( $st['preset'] ); ?>">

				<div class="wbwhb-master <?php echo $on ? 'is-on' : ''; ?>">
					<label class="wbwhb-switch wbwhb-switch--big"><input type="checkbox" id="wbwhb-enabled" name="<?php echo self::name( 'general', 'enabled' ); // phpcs:ignore ?>" value="1" <?php checked( $on ); ?>><span></span></label>
					<div class="wbwhb-master-t">
						<strong class="on-text"><?php esc_html_e( 'WBW Header is ON – your new header is live', 'wbw-header-builder' ); ?></strong>
						<strong class="off-text"><?php esc_html_e( 'WBW Header is OFF – visitors see your current header', 'wbw-header-builder' ); ?></strong>
						<span><?php esc_html_e( 'While it is on, the theme header and other header plugins are hidden (not deleted). Switch off any time to get them back.', 'wbw-header-builder' ); ?></span>
					</div>
					<?php submit_button( __( 'Save header', 'wbw-header-builder' ), 'primary large', 'wbwhb_save', false ); ?>
				</div>

				<nav class="wbwhb-tabs" role="tablist">
					<a href="#builder" class="is-active" role="tab"><?php esc_html_e( 'Header Builder', 'wbw-header-builder' ); ?></a>
					<a href="#content" role="tab"><?php esc_html_e( 'Content', 'wbw-header-builder' ); ?></a>
					<a href="#colours" role="tab"><?php esc_html_e( 'Colours & Style', 'wbw-header-builder' ); ?></a>
					<a href="#settings" role="tab"><?php esc_html_e( 'Settings', 'wbw-header-builder' ); ?></a>
					<a href="#how-to" role="tab"><?php esc_html_e( 'How to Use', 'wbw-header-builder' ); ?></a>
				</nav>

				<div class="wbwhb-panels">
					<?php if ( $g['show_preview'] ) : ?>
					<div class="wbwhb-preview-box">
						<div class="wbwhb-preview-bar">
							<strong><?php esc_html_e( 'Live preview', 'wbw-header-builder' ); ?></strong>
							<span class="wbwhb-pv-status"></span>
							<span class="wbwhb-devices">
								<button type="button" class="is-active" data-device="desktop"><span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'wbw-header-builder' ); ?></button>
								<button type="button" data-device="phone"><span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Phone', 'wbw-header-builder' ); ?></button>
							</span>
						</div>
						<div class="wbwhb-preview-stage"><iframe id="wbwhb-preview" title="<?php esc_attr_e( 'Header preview', 'wbw-header-builder' ); ?>"></iframe></div>
					</div>
					<?php endif; ?>

					<!-- Builder -->
					<section class="wbwhb-panel is-active" data-panel="builder">
						<p class="wbwhb-hint"><span class="dashicons dashicons-move"></span> <?php esc_html_e( 'Drag items to rearrange them, or into another row or column. Use the switch to show or hide an item, and the gear for its options.', 'wbw-header-builder' ); ?></p>
						<?php foreach ( WBWHB_Settings::rows() as $row => $label ) : ?>
							<div class="wbwhb-rowbox" data-row="<?php echo esc_attr( $row ); ?>">
								<div class="wbwhb-rowbox-h">
									<h3><?php echo esc_html( $label ); ?></h3>
									<?php if ( 'main' !== $row ) : ?>
										<label class="wbwhb-mini"><label class="wbwhb-switch"><input type="checkbox" name="<?php echo self::name( 'style', $row . '_on' ); // phpcs:ignore ?>" value="1" <?php checked( ! empty( $st[ $row . '_on' ] ) ); ?>><span></span></label> <?php esc_html_e( 'Show this row', 'wbw-header-builder' ); ?></label>
										<label class="wbwhb-mini"><label class="wbwhb-switch"><input type="checkbox" name="<?php echo self::name( 'style', $row . '_mobile' ); // phpcs:ignore ?>" value="1" <?php checked( ! empty( $st[ $row . '_mobile' ] ) ); ?>><span></span></label> <?php esc_html_e( 'On phones', 'wbw-header-builder' ); ?></label>
									<?php else : ?>
										<span class="wbwhb-mini"><?php esc_html_e( 'Always shown · on phones the menu moves into a side drawer', 'wbw-header-builder' ); ?></span>
									<?php endif; ?>
								</div>
								<div class="wbwhb-zones">
									<?php foreach ( WBWHB_Settings::zones() as $zone => $zl ) : ?>
										<div class="wbwhb-zonebox">
											<div class="wbwhb-zonebox-h"><?php echo esc_html( $zl ); ?></div>
											<ul class="wbwhb-sortable" data-row="<?php echo esc_attr( $row ); ?>" data-zone="<?php echo esc_attr( $zone ); ?>"></ul>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>

						<div class="wbwhb-add">
							<strong><?php esc_html_e( 'Add another item:', 'wbw-header-builder' ); ?></strong>
							<select id="wbwhb-add-type">
								<?php foreach ( WBWHB_Settings::types() as $k => $t ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t[0] ); ?></option>
								<?php endforeach; ?>
							</select>
							<select id="wbwhb-add-row">
								<?php foreach ( WBWHB_Settings::rows() as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="button" class="button" id="wbwhb-add-btn"><?php esc_html_e( '+ Add', 'wbw-header-builder' ); ?></button>
							<button type="button" class="button-link wbwhb-reset" id="wbwhb-reset"><?php esc_html_e( 'Reset layout', 'wbw-header-builder' ); ?></button>
						</div>
					</section>

					<!-- Content -->
					<section class="wbwhb-panel" data-panel="content">
						<div class="wbwhb-cards">
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-phone"></span> <?php esc_html_e( 'Contact details', 'wbw-header-builder' ); ?></h3>
								<?php
								self::text_field( 'content', 'phone', $c['phone'], __( 'Phone number', 'wbw-header-builder' ) );
								self::text_field( 'content', 'email', $c['email'], __( 'Email', 'wbw-header-builder' ), 'email' );
								self::text_field( 'content', 'whatsapp', $c['whatsapp'], __( 'WhatsApp number', 'wbw-header-builder' ), 'text', __( 'With country code, e.g. 15550102030.', 'wbw-header-builder' ) );
								self::text_field( 'content', 'whatsapp_label', $c['whatsapp_label'], __( 'WhatsApp text', 'wbw-header-builder' ) );
								self::text_field( 'content', 'address', $c['address'], __( 'Address', 'wbw-header-builder' ) );
								self::text_field( 'content', 'hours', $c['hours'], __( 'Opening hours', 'wbw-header-builder' ) );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-megaphone"></span> <?php esc_html_e( 'Announcement', 'wbw-header-builder' ); ?></h3>
								<div class="wbwhb-field"><label class="wbwhb-field-l" for="wbwhb-announce"><?php esc_html_e( 'Messages', 'wbw-header-builder' ); ?></label><div class="wbwhb-field-c"><textarea id="wbwhb-announce" rows="4" class="large-text" name="<?php echo self::name( 'content', 'announce' ); // phpcs:ignore ?>"><?php echo esc_textarea( $c['announce'] ); ?></textarea><p class="description"><?php esc_html_e( 'One message per line. Emoji welcome.', 'wbw-header-builder' ); ?></p></div></div>
								<div class="wbwhb-field"><span class="wbwhb-field-l"><?php esc_html_e( 'Movement', 'wbw-header-builder' ); ?></span><div class="wbwhb-field-c">
									<select name="<?php echo self::name( 'content', 'announce_dir' ); // phpcs:ignore ?>">
										<option value="rtl" <?php selected( $c['announce_dir'], 'rtl' ); ?>><?php esc_html_e( 'Right to left ←', 'wbw-header-builder' ); ?></option>
										<option value="ltr" <?php selected( $c['announce_dir'], 'ltr' ); ?>><?php esc_html_e( 'Left to right →', 'wbw-header-builder' ); ?></option>
										<option value="static" <?php selected( $c['announce_dir'], 'static' ); ?>><?php esc_html_e( 'Not moving', 'wbw-header-builder' ); ?></option>
									</select>
								</div></div>
								<?php
								self::range_field( 'content', 'announce_speed', $c['announce_speed'], __( 'Time for one loop', 'wbw-header-builder' ), 5, 120, 's' );
								self::switch_field( 'content', 'announce_pause', $c['announce_pause'], __( 'Pause on mouse over', 'wbw-header-builder' ) );
								self::text_field( 'content', 'announce_url', $c['announce_url'], __( 'Link (optional)', 'wbw-header-builder' ), 'url' );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-share"></span> <?php esc_html_e( 'Social links', 'wbw-header-builder' ); ?></h3>
								<p class="description"><?php esc_html_e( 'Only the networks you fill in are shown.', 'wbw-header-builder' ); ?></p>
								<?php foreach ( WBWHB_Settings::socials() as $net => $name ) : ?>
									<div class="wbwhb-field"><label class="wbwhb-field-l" for="wbwhb-soc-<?php echo esc_attr( $net ); ?>"><span class="wbwhb-soc-ic"><?php echo WBWHB_Icons::get( $net ); // phpcs:ignore ?></span> <?php echo esc_html( $name ); ?></label><div class="wbwhb-field-c"><input id="wbwhb-soc-<?php echo esc_attr( $net ); ?>" type="url" class="regular-text" placeholder="https://" name="<?php echo self::name( 'content', 'social', $net ); // phpcs:ignore ?>" value="<?php echo esc_attr( $c['social'][ $net ] ); ?>"></div></div>
								<?php endforeach; ?>
								<?php self::switch_field( 'content', 'social_newtab', $c['social_newtab'], __( 'Open in a new tab', 'wbw-header-builder' ) ); ?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Logo', 'wbw-header-builder' ); ?></h3>
								<div class="wbwhb-field"><span class="wbwhb-field-l"><?php esc_html_e( 'Logo image', 'wbw-header-builder' ); ?></span><div class="wbwhb-field-c">
									<input type="hidden" id="wbwhb-logo-id" name="<?php echo self::name( 'content', 'logo_id' ); // phpcs:ignore ?>" value="<?php echo (int) $c['logo_id']; ?>">
									<div class="wbwhb-logo-pick"><span id="wbwhb-logo-thumb"><?php echo $c['logo_id'] ? wp_get_attachment_image( $c['logo_id'], 'thumbnail' ) : ''; ?></span>
										<button type="button" class="button" id="wbwhb-logo-btn"><?php esc_html_e( 'Choose logo', 'wbw-header-builder' ); ?></button>
										<button type="button" class="button-link" id="wbwhb-logo-clear"><?php esc_html_e( 'Use the site logo', 'wbw-header-builder' ); ?></button></div>
									<p class="description"><?php esc_html_e( 'Empty = the logo from Appearance → Customize / Site Identity.', 'wbw-header-builder' ); ?></p>
								</div></div>
								<?php
								self::range_field( 'content', 'logo_width', $c['logo_width'], __( 'Logo width', 'wbw-header-builder' ), 30, 400 );
								self::range_field( 'content', 'logo_width_m', $c['logo_width_m'], __( 'Logo width on phones', 'wbw-header-builder' ), 30, 300 );
								?>
								<div class="wbwhb-field"><span class="wbwhb-field-l"><?php esc_html_e( 'Site title', 'wbw-header-builder' ); ?></span><div class="wbwhb-field-c">
									<select name="<?php echo self::name( 'content', 'show_title' ); // phpcs:ignore ?>">
										<option value="auto" <?php selected( $c['show_title'], 'auto' ); ?>><?php esc_html_e( 'Only when there is no logo', 'wbw-header-builder' ); ?></option>
										<option value="yes" <?php selected( $c['show_title'], 'yes' ); ?>><?php esc_html_e( 'Always, next to the logo', 'wbw-header-builder' ); ?></option>
										<option value="no" <?php selected( $c['show_title'], 'no' ); ?>><?php esc_html_e( 'Never', 'wbw-header-builder' ); ?></option>
									</select>
								</div></div>
								<?php self::switch_field( 'content', 'show_tagline', $c['show_tagline'], __( 'Show tagline', 'wbw-header-builder' ) ); ?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-cart"></span> <?php esc_html_e( 'Account, wishlist & cart', 'wbw-header-builder' ); ?></h3>
								<?php
								self::text_field( 'content', 'account_label', $c['account_label'], __( 'Text when logged in', 'wbw-header-builder' ) );
								self::text_field( 'content', 'login_label', $c['login_label'], __( 'Text when logged out', 'wbw-header-builder' ) );
								self::text_field( 'content', 'account_url', $c['account_url'], __( 'Account link', 'wbw-header-builder' ), 'url', __( 'Empty = WooCommerce My Account page, or the WordPress login.', 'wbw-header-builder' ) );
								self::text_field( 'content', 'wishlist_label', $c['wishlist_label'], __( 'Wishlist text', 'wbw-header-builder' ) );
								self::text_field( 'content', 'wishlist_url', $c['wishlist_url'], __( 'Wishlist link', 'wbw-header-builder' ), 'url', __( 'Empty = detected automatically (YITH or TI Wishlist).', 'wbw-header-builder' ) );
								self::text_field( 'content', 'cart_label', $c['cart_label'], __( 'Cart text', 'wbw-header-builder' ) );
								self::text_field( 'content', 'cart_url', $c['cart_url'], __( 'Cart link', 'wbw-header-builder' ), 'url', __( 'Empty = WooCommerce cart page.', 'wbw-header-builder' ) );
								self::switch_field( 'content', 'cart_total', $c['cart_total'], __( 'Show cart total', 'wbw-header-builder' ) );
								self::switch_field( 'content', 'login_popup', $c['login_popup'], __( 'Login popup', 'wbw-header-builder' ), __( 'Logged-out visitors who click My Account get a login box on the same page.', 'wbw-header-builder' ) );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-search"></span> <?php esc_html_e( 'Search & categories', 'wbw-header-builder' ); ?></h3>
								<?php
								self::text_field( 'content', 'search_placeholder', $c['search_placeholder'], __( 'Search placeholder', 'wbw-header-builder' ) );
								self::text_field( 'content', 'search_button', $c['search_button'], __( 'Search button text', 'wbw-header-builder' ) );
								self::switch_field( 'content', 'search_products', $c['search_products'], __( 'Search products only', 'wbw-header-builder' ), __( 'WooCommerce stores: results show products.', 'wbw-header-builder' ) );
								self::text_field( 'content', 'cats_label', $c['cats_label'], __( 'Categories button text', 'wbw-header-builder' ) );
								self::range_field( 'content', 'cats_max', $c['cats_max'], __( 'Categories to list', 'wbw-header-builder' ), 1, 40, '' );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><span class="dashicons dashicons-translation"></span> <?php esc_html_e( 'Languages', 'wbw-header-builder' ); ?></h3>
								<?php if ( function_exists( 'pll_the_languages' ) || has_filter( 'wpml_active_languages' ) || function_exists( 'trp_custom_language_switcher' ) ) : ?>
									<p class="description"><strong><?php esc_html_e( 'Your translation plugin was found: the Language switcher item uses its languages automatically.', 'wbw-header-builder' ); ?></strong></p>
								<?php else : ?>
									<div class="wbwhb-field"><label class="wbwhb-field-l" for="wbwhb-languages"><?php esc_html_e( 'Language list', 'wbw-header-builder' ); ?></label><div class="wbwhb-field-c"><textarea id="wbwhb-languages" rows="4" class="large-text" placeholder="English | https://example.com/&#10;Español | https://example.com/es/" name="<?php echo self::name( 'content', 'languages' ); // phpcs:ignore ?>"><?php echo esc_textarea( $c['languages'] ); ?></textarea><p class="description"><?php esc_html_e( 'One language per line: name | link. Polylang, WPML and TranslatePress are detected automatically, so you only need this without them.', 'wbw-header-builder' ); ?></p></div></div>
								<?php endif; ?>
							</div>
						</div>
					</section>

					<!-- Colours -->
					<section class="wbwhb-panel" data-panel="colours">
						<div class="wbwhb-presets">
							<strong><?php esc_html_e( 'Quick presets:', 'wbw-header-builder' ); ?></strong>
							<?php foreach ( WBWHB_Settings::presets() as $id => $p ) : ?>
								<button type="button" class="wbwhb-preset<?php echo $st['preset'] === $id ? ' is-active' : ''; ?>" data-preset="<?php echo esc_attr( $id ); ?>"><i style="background:<?php echo esc_attr( $p[1][0] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][4] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][8] ); ?>"></i><?php echo esc_html( $p[0] ); ?></button>
							<?php endforeach; ?>
						</div>
						<div class="wbwhb-cards">
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Top bar', 'wbw-header-builder' ); ?></h3>
								<?php
								self::color_field( 'top_bg', $st['top_bg'], __( 'Background', 'wbw-header-builder' ) );
								self::color_field( 'top_color', $st['top_color'], __( 'Text & icons', 'wbw-header-builder' ) );
								self::range_field( 'style', 'top_height', $st['top_height'], __( 'Height', 'wbw-header-builder' ), 28, 80 );
								self::range_field( 'style', 'top_font', $st['top_font'], __( 'Text size', 'wbw-header-builder' ), 10, 20 );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Main header', 'wbw-header-builder' ); ?></h3>
								<?php
								self::color_field( 'main_bg', $st['main_bg'], __( 'Background', 'wbw-header-builder' ) );
								self::color_field( 'main_color', $st['main_color'], __( 'Text & icons', 'wbw-header-builder' ) );
								self::range_field( 'style', 'main_height', $st['main_height'], __( 'Height', 'wbw-header-builder' ), 50, 160 );
								self::range_field( 'style', 'main_font', $st['main_font'], __( 'Text size', 'wbw-header-builder' ), 12, 22 );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Below header', 'wbw-header-builder' ); ?></h3>
								<?php
								self::color_field( 'bottom_bg', $st['bottom_bg'], __( 'Background', 'wbw-header-builder' ) );
								self::color_field( 'bottom_color', $st['bottom_color'], __( 'Text & icons', 'wbw-header-builder' ) );
								self::range_field( 'style', 'bottom_height', $st['bottom_height'], __( 'Height', 'wbw-header-builder' ), 36, 110 );
								self::range_field( 'style', 'bottom_font', $st['bottom_font'], __( 'Text size', 'wbw-header-builder' ), 10, 20 );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Brand colours', 'wbw-header-builder' ); ?></h3>
								<?php
								self::color_field( 'accent', $st['accent'], __( 'Accent (hover, badges, search)', 'wbw-header-builder' ) );
								self::color_field( 'accent_text', $st['accent_text'], __( 'Text on accent', 'wbw-header-builder' ) );
								self::color_field( 'btn_bg', $st['btn_bg'], __( 'Button background', 'wbw-header-builder' ) );
								self::color_field( 'btn_text', $st['btn_text'], __( 'Button text', 'wbw-header-builder' ) );
								self::range_field( 'style', 'radius', $st['radius'], __( 'Corner roundness', 'wbw-header-builder' ), 0, 30 );
								self::switch_field( 'style', 'border', $st['border'], __( 'Thin line under rows', 'wbw-header-builder' ) );
								self::color_field( 'trans_color', $st['trans_color'], __( 'Text on the see-through home header', 'wbw-header-builder' ) );
								?>
							</div>
						</div>
					</section>

					<!-- Settings -->
					<section class="wbwhb-panel" data-panel="settings">
						<div class="wbwhb-cards">
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Layout & behaviour', 'wbw-header-builder' ); ?></h3>
								<div class="wbwhb-field"><span class="wbwhb-field-l"><?php esc_html_e( 'Sticky header', 'wbw-header-builder' ); ?></span><div class="wbwhb-field-c">
									<select name="<?php echo self::name( 'general', 'sticky' ); // phpcs:ignore ?>">
										<option value="main" <?php selected( $g['sticky'], 'main' ); ?>><?php esc_html_e( 'Main header stays on top (top bar scrolls away)', 'wbw-header-builder' ); ?></option>
										<option value="all" <?php selected( $g['sticky'], 'all' ); ?>><?php esc_html_e( 'Whole header stays on top', 'wbw-header-builder' ); ?></option>
										<option value="smart" <?php selected( $g['sticky'], 'smart' ); ?>><?php esc_html_e( 'Hide when scrolling down, show when scrolling up', 'wbw-header-builder' ); ?></option>
										<option value="none" <?php selected( $g['sticky'], 'none' ); ?>><?php esc_html_e( 'Not sticky', 'wbw-header-builder' ); ?></option>
									</select>
								</div></div>
								<?php
								self::switch_field( 'general', 'shadow', $g['shadow'], __( 'Soft shadow when scrolling', 'wbw-header-builder' ) );
								self::switch_field( 'general', 'top_close', $g['top_close'], __( 'Close button on the top bar', 'wbw-header-builder' ), __( 'Visitors can close the top bar. It comes back when you change its content.', 'wbw-header-builder' ) );
								self::switch_field( 'general', 'transparent', $g['transparent'], __( 'See-through header on the home page', 'wbw-header-builder' ), __( 'The header sits over your home page banner and gets its colours back when visitors scroll. Pick the text colour on the Colours & Style tab.', 'wbw-header-builder' ) );
								self::range_field( 'general', 'container', $g['container'], __( 'Content width', 'wbw-header-builder' ), 800, 1920 );
								self::switch_field( 'general', 'full_width', $g['full_width'], __( 'Full width', 'wbw-header-builder' ), __( 'Use the whole screen width instead of the content width.', 'wbw-header-builder' ) );
								self::range_field( 'general', 'breakpoint', $g['breakpoint'], __( 'Phone layout below', 'wbw-header-builder' ), 600, 1300 );
								self::switch_field( 'general', 'show_preview', $g['show_preview'], __( 'Live preview on this page', 'wbw-header-builder' ) );
								?>
							</div>
							<div class="wbwhb-card">
								<h3><?php esc_html_e( 'Other headers', 'wbw-header-builder' ); ?></h3>
								<p><?php esc_html_e( 'While WBW Header is on, these are hidden automatically:', 'wbw-header-builder' ); ?></p>
								<ul class="wbwhb-detected">
									<?php foreach ( $detected as $d ) : ?>
										<li><?php echo esc_html( $d ); ?></li>
									<?php endforeach; ?>
									<li><?php esc_html_e( 'Common header areas of other themes and header builders', 'wbw-header-builder' ); ?></li>
								</ul>
								<?php
								self::text_field( 'general', 'hide_extra', $g['hide_extra'], __( 'Also hide (CSS selectors)', 'wbw-header-builder' ), 'text', __( 'Still see a second header? Add its CSS class or ID here, e.g. .my-header, #old-topbar', 'wbw-header-builder' ) );
								self::text_field( 'general', 'exclude_ids', $g['exclude_ids'], __( 'Keep the theme header on these pages', 'wbw-header-builder' ), 'text', __( 'Page or post IDs, separated by commas (e.g. a landing page).', 'wbw-header-builder' ) );
								?>
							</div>
						</div>
					</section>

					<!-- How to -->
					<section class="wbwhb-panel" data-panel="how-to">
						<div class="wbwhb-steps">
							<div class="wbwhb-step"><b>1</b><h4><?php esc_html_e( 'Activate your free key', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'Get it on webbuilderwordpress.com and paste it in Settings → WBW Licenses. Renew free once a month – we remind you before it expires.', 'wbw-header-builder' ); ?></p></div>
							<div class="wbwhb-step"><b>2</b><h4><?php esc_html_e( 'Build the three rows', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'Header Builder tab: switch items on or off, drag them between Left, Center and Right or into another row. Click the gear for options like “Show on phones”.', 'wbw-header-builder' ); ?></p></div>
							<div class="wbwhb-step"><b>3</b><h4><?php esc_html_e( 'Add your details', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'Content tab: phone, email, social links, announcement messages, logo, account / wishlist / cart links and search text.', 'wbw-header-builder' ); ?></p></div>
							<div class="wbwhb-step"><b>4</b><h4><?php esc_html_e( 'Use your brand colours', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'Colours & Style tab: click a preset, then fine-tune each row, the accent and the button colour. Watch the live preview.', 'wbw-header-builder' ); ?></p></div>
							<div class="wbwhb-step"><b>5</b><h4><?php esc_html_e( 'Switch it on', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'Turn on “WBW Header” at the top and confirm. Your theme header is hidden (not deleted) and your new header goes live.', 'wbw-header-builder' ); ?></p></div>
							<div class="wbwhb-step"><b>6</b><h4><?php esc_html_e( 'Menus', 'wbw-header-builder' ); ?></h4><p><?php esc_html_e( 'The main menu uses your theme menu automatically. To choose another, go to Appearance → Menus and assign “WBW Header – main menu”, or pick a menu in the item options.', 'wbw-header-builder' ); ?></p></div>
						</div>
						<h3><?php esc_html_e( 'What you can put in your header', 'wbw-header-builder' ); ?></h3>
						<ul class="wbwhb-feat">
							<?php foreach ( WBWHB_Settings::types() as $t ) : ?>
								<li><strong><?php echo esc_html( $t[0] ); ?></strong> – <?php echo esc_html( $t[2] ); ?></li>
							<?php endforeach; ?>
						</ul>
						<p><a class="button button-primary" href="https://webbuilderwordpress.com/wbw-header-builder-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with video →', 'wbw-header-builder' ); ?></a></p>
					</section>
				</div>

				<div class="wbwhb-savebar"><?php submit_button( __( 'Save header', 'wbw-header-builder' ), 'primary large', 'wbwhb_save2', false ); ?></div>
			</form>

			<div class="wbwhb-modal" id="wbwhb-confirm" hidden>
				<div class="wbwhb-modal-box" role="dialog" aria-modal="true" aria-labelledby="wbwhb-confirm-t">
					<h2 id="wbwhb-confirm-t"><?php esc_html_e( 'Switch on WBW Header?', 'wbw-header-builder' ); ?></h2>
					<p><?php esc_html_e( 'Your new header will replace the existing header on every page. These will be hidden while WBW Header is on:', 'wbw-header-builder' ); ?></p>
					<ul class="wbwhb-detected">
						<?php foreach ( $detected as $d ) : ?>
							<li><?php echo esc_html( $d ); ?></li>
						<?php endforeach; ?>
						<li><?php esc_html_e( 'Any other header or top bar added by a header plugin', 'wbw-header-builder' ); ?></li>
					</ul>
					<p class="wbwhb-safe"><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Nothing is deleted. Switch WBW Header off at any time and your old header comes back exactly as it was.', 'wbw-header-builder' ); ?></p>
					<div class="wbwhb-modal-actions">
						<button type="button" class="button button-large" data-confirm="no"><?php esc_html_e( 'Cancel', 'wbw-header-builder' ); ?></button>
						<button type="button" class="button button-primary button-large" data-confirm="yes"><?php esc_html_e( 'Yes, switch on & save', 'wbw-header-builder' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
