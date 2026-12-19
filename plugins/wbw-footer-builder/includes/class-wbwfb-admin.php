<?php
/**
 * Dashboard: WBW Footer page with the drag-and-drop builder, content, colours, settings and a how-to.
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWFB_Admin {

	const PAGE = 'wbw-footer';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_wbwfb_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'admin_notices', array( __CLASS__, 'ready_notice' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 91 );
		add_action( 'update_option_' . WBWFB_Settings::OPT, array( __CLASS__, 'after_save' ), 10, 2 );
		add_action( 'add_option_' . WBWFB_Settings::OPT, array( __CLASS__, 'after_add' ), 10, 2 );
	}

	public static function menu() {
		$svg = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#a7aaad"><rect x="2" y="3" width="10" height="3" rx="1"/><rect x="2" y="8" width="16" height="5" rx="1.2"/><rect x="2" y="15" width="16" height="3" rx="1"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_menu_page( __( 'WBW Footer Builder', 'wbw-footer-builder' ), __( 'WBW Footer', 'wbw-footer-builder' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ), $svg, 60 );
	}

	public static function register() {
		register_setting(
			'wbwfb_group',
			WBWFB_Settings::OPT,
			array( 'sanitize_callback' => array( 'WBWFB_Settings', 'sanitize' ) )
		);
	}

	/** Remember whether the footer was just switched on or off, for the message after saving. */
	public static function after_save( $old, $new ) {
		$was = ! empty( $old['general']['enabled'] );
		$now = ! empty( $new['general']['enabled'] );
		if ( $was !== $now ) {
			set_transient( 'wbwfb_switched_' . get_current_user_id(), $now ? 'on' : 'off', MINUTE_IN_SECONDS );
		}
	}

	public static function after_add( $name, $value ) {
		self::after_save( array(), $value );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwfb-admin', WBWFB_URL . 'assets/admin/admin.css', array(), WBWFB_VERSION );
		wp_enqueue_script( 'wbwfb-admin', WBWFB_URL . 'assets/admin/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), WBWFB_VERSION, true );

		$types = array();
		foreach ( WBWFB_Settings::types() as $k => $t ) {
			$types[ $k ] = array(
				'label' => $t[0],
				'icon'  => WBWFB_Icons::get( $t[1] ),
				'desc'  => $t[2],
				'opts'  => $t[3],
			);
		}
		$menus = array( array( 0, __( 'Automatic (menu location, then your first menu)', 'wbw-footer-builder' ) ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[] = array( (int) $m->term_id, $m->name );
		}
		$icons = array();
		foreach ( WBWFB_Settings::icon_choices() as $i ) {
			$icons[ $i ] = WBWFB_Icons::get( $i );
		}
		$s = WBWFB_Settings::get();
		wp_localize_script(
			'wbwfb-admin',
			'WBWFB',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'wbwfb_preview' ),
				'layout'   => $s['layout'],
				'defaults' => WBWFB_Settings::default_layout(),
				'types'    => $types,
				'rows'     => WBWFB_Settings::rows(),
				'maxCols'  => WBWFB_Settings::max_cols(),
				'menus'    => $menus,
				'icons'    => $icons,
				'presets'  => WBWFB_Settings::presets(),
				'keys'     => WBWFB_Settings::preset_keys(),
				'enabled'  => (int) $s['general']['enabled'],
				'i18n'     => array(
					'show_m'   => __( 'Show on phones', 'wbw-footer-builder' ),
					'title'    => __( 'Heading', 'wbw-footer-builder' ),
					'txt'      => __( 'Text', 'wbw-footer-builder' ),
					'lines'    => __( 'Lines', 'wbw-footer-builder' ),
					'lines_l'  => __( 'One link per line: Label | Link (e.g. About us | /about/)', 'wbw-footer-builder' ),
					'lines_h'  => __( 'One per line: icon | Title | Short text', 'wbw-footer-builder' ),
					'btn_text' => __( 'Button text', 'wbw-footer-builder' ),
					'btn_url'  => __( 'Button link', 'wbw-footer-builder' ),
					'icon'     => __( 'Icon', 'wbw-footer-builder' ),
					'shape'    => __( 'Icon style', 'wbw-footer-builder' ),
					'round'    => __( 'Round', 'wbw-footer-builder' ),
					'square'   => __( 'Square', 'wbw-footer-builder' ),
					'plain'    => __( 'Plain', 'wbw-footer-builder' ),
					'html'     => __( 'HTML or shortcode', 'wbw-footer-builder' ),
					'menu'     => __( 'Menu', 'wbw-footer-builder' ),
					'copy_h'   => __( '{year} = current year, {site} = site name', 'wbw-footer-builder' ),
					'remove'   => __( 'Remove', 'wbw-footer-builder' ),
					'dup'      => __( 'Duplicate', 'wbw-footer-builder' ),
					'settings' => __( 'Options', 'wbw-footer-builder' ),
					'drop'     => __( 'Drop items here', 'wbw-footer-builder' ),
					'column'   => __( 'Column', 'wbw-footer-builder' ),
					'reset'    => __( 'Put every item back where it started? Your content and colours stay.', 'wbw-footer-builder' ),
					'select'   => __( 'Choose logo', 'wbw-footer-builder' ),
					'loading'  => __( 'Updating preview…', 'wbw-footer-builder' ),
					'icons_h'  => __( 'Icons you can use:', 'wbw-footer-builder' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------- preview */

	public static function ajax_preview() {
		check_ajax_referer( 'wbwfb_preview', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		$raw = isset( $_POST[ WBWFB_Settings::OPT ] ) ? wp_unslash( $_POST[ WBWFB_Settings::OPT ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised next.
		$s   = WBWFB_Settings::sanitize( $raw );
		echo self::preview_document( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_die();
	}

	/** A small stand-alone page (loaded into an iframe) that shows the footer exactly like the site. */
	public static function preview_document( $s ) {
		$css    = WBWFB_URL . 'assets/css/wbwfb.css?ver=' . WBWFB_VERSION;
		$js     = WBWFB_URL . 'assets/js/wbwfb.js?ver=' . WBWFB_VERSION;
		$footer = WBWFB_Render::markup( $s, true );
		ob_start();
		?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?php echo esc_url( $css ); ?>">
<style><?php echo WBWFB_Render::css_vars( $s ); // phpcs:ignore ?>
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f7f8fc;color:#1f2937}
.pv{max-width:var(--wbwfb-w,1240px);margin:0 auto;padding:22px 20px 30px}
.pv b{display:block;height:20px;width:40%;border-radius:8px;background:#dfe3ee;margin-bottom:12px}
.pv i{display:block;height:11px;border-radius:6px;background:#e7eaf2;margin-bottom:8px}
.wbwfb-top-btn{position:absolute!important}
.screen-reader-text{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
</style></head>
<body class="wbwfb-on">
<div class="pv"><b></b><i style="width:86%"></i><i style="width:64%"></i></div>
		<?php echo $footer; // phpcs:ignore ?>
<script>window.WBWFB={url:'',err:''};</script>
<script src="<?php echo esc_url( $js ); ?>"></script>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(a){e.preventDefault();}},true);document.addEventListener('submit',function(e){e.preventDefault();e.stopImmediatePropagation();},true);</script>
</body></html>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------- notices */

	public static function ready_notice() {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || WBWFB_Settings::enabled() || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'themes' ), true ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'WBW Footer Builder is installed but switched off.', 'wbw-footer-builder' ) . '</strong> ' . esc_html__( 'Your current footer is still showing. Build your new footer, then switch it on: the theme footer (and any other footer plugin) will be hidden while WBW Footer is on.', 'wbw-footer-builder' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Build my footer →', 'wbw-footer-builder' ) . '</a></p></div>';
	}

	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) || is_admin() || ! is_admin_bar_showing() ) {
			return;
		}
		$on = WBWFB_Settings::enabled();
		$bar->add_node(
			array(
				'id'    => 'wbwfb',
				'title' => '<span style="color:' . ( $on ? '#7ee2a8' : '#c3c4c7' ) . '">● </span>' . esc_html__( 'WBW Footer', 'wbw-footer-builder' ),
				'href'  => admin_url( 'admin.php?page=' . self::PAGE ),
			)
		);
	}

	/* ------------------------------------------------------------- helpers */

	private static function name( $group, $key, $sub = '' ) {
		return esc_attr( WBWFB_Settings::OPT . '[' . $group . '][' . $key . ']' . ( '' !== $sub ? '[' . $sub . ']' : '' ) );
	}

	private static function switch_field( $group, $key, $value, $label, $desc = '' ) {
		echo '<div class="wbwfb-field"><span class="wbwfb-field-l">' . esc_html( $label ) . '</span><div class="wbwfb-field-c"><label class="wbwfb-switch"><input type="checkbox" name="' . self::name( $group, $key ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '><span></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	private static function text_field( $group, $key, $value, $label, $type = 'text', $desc = '' ) {
		echo '<div class="wbwfb-field"><label class="wbwfb-field-l" for="wbwfb-' . esc_attr( $group . '-' . $key ) . '">' . esc_html( $label ) . '</label><div class="wbwfb-field-c"><input id="wbwfb-' . esc_attr( $group . '-' . $key ) . '" type="' . esc_attr( $type ) . '" class="regular-text" name="' . self::name( $group, $key ) . '" value="' . esc_attr( $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	private static function range_field( $group, $key, $value, $label, $min, $max, $unit = 'px' ) {
		echo '<div class="wbwfb-field"><label class="wbwfb-field-l">' . esc_html( $label ) . '</label><div class="wbwfb-field-c wbwfb-range"><input type="range" min="' . (int) $min . '" max="' . (int) $max . '" name="' . self::name( $group, $key ) . '" value="' . esc_attr( $value ) . '"><output>' . esc_html( $value ) . '</output>' . esc_html( $unit ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function color_field( $key, $value, $label ) {
		$d = WBWFB_Settings::defaults();
		echo '<div class="wbwfb-field wbwfb-color-row"><span class="wbwfb-field-l">' . esc_html( $label ) . '</span><div class="wbwfb-field-c"><input type="text" class="wbwfb-color" data-key="' . esc_attr( $key ) . '" data-default-color="' . esc_attr( $d['style'][ $key ] ) . '" name="' . self::name( 'style', $key ) . '" value="' . esc_attr( $value ) . '"></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function license_box() {
		if ( wbwfb_licensed() ) {
			echo '<span class="wbwfb-pill ok">● ' . esc_html__( 'Free key active', 'wbw-footer-builder' ) . '</span>';
			return;
		}
		echo '<span class="wbwfb-pill off">● ' . esc_html__( 'Not activated', 'wbw-footer-builder' ) . '</span> ';
		echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( WBWFB_SLUG ) ) . '">' . esc_html__( 'Get free key →', 'wbw-footer-builder' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-footer-builder' ) . '</a>';
	}

	/* ------------------------------------------------------------- page */

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s        = WBWFB_Settings::get();
		$g        = $s['general'];
		$c        = $s['content'];
		$st       = $s['style'];
		$on       = ! empty( $g['enabled'] );
		$switched = get_transient( 'wbwfb_switched_' . get_current_user_id() );
		if ( $switched ) {
			delete_transient( 'wbwfb_switched_' . get_current_user_id() );
		}
		$detected = WBWFB_Takeover::detect();
		$max      = WBWFB_Settings::max_cols();
		$subs     = WBWFB_Newsletter::count();
		?>
		<div class="wrap wbwfb-wrap-admin">
			<hr class="wp-header-end">
			<div class="wbwfb-hero">
				<div class="wbwfb-logo-badge">WBW</div>
				<div class="wbwfb-hero-t">
					<h1><?php esc_html_e( 'WBW Footer Builder', 'wbw-footer-builder' ); ?> <span class="wbwfb-ver">v<?php echo esc_html( WBWFB_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Above footer, primary footer and below footer for any theme. Switch items on or off, drag them where you want, use your brand colours.', 'wbw-footer-builder' ); ?></p>
				</div>
				<div class="wbwfb-hero-l"><?php self::license_box(); ?></div>
			</div>

			<?php if ( 'on' === $switched ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'WBW Footer is on.', 'wbw-footer-builder' ); ?></strong> <?php esc_html_e( 'Your old footer is hidden and your new footer is live.', 'wbw-footer-builder' ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site →', 'wbw-footer-builder' ); ?></a></p></div>
			<?php elseif ( 'off' === $switched ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'WBW Footer is off. Your old footer is back, exactly as it was.', 'wbw-footer-builder' ); ?></p></div>
			<?php elseif ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Footer saved.', 'wbw-footer-builder' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['welcome'] ) && ! $on ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="wbwfb-welcome">
					<h2><?php esc_html_e( '👋 Welcome! Your new footer is ready to build.', 'wbw-footer-builder' ); ?></h2>
					<ol>
						<li><?php esc_html_e( 'Switch items on or off and drag them where you want them (the preview updates as you go).', 'wbw-footer-builder' ); ?></li>
						<li><?php esc_html_e( 'Add your logo, about text, contact details, social links and payment methods on the Content tab.', 'wbw-footer-builder' ); ?></li>
						<li><?php esc_html_e( 'Pick your brand colours, then turn on “WBW Footer” at the top and click Save.', 'wbw-footer-builder' ); ?></li>
					</ol>
					<p><?php esc_html_e( 'Until you switch it on, your visitors keep seeing your current footer.', 'wbw-footer-builder' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! wbwfb_licensed() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Without the free key the primary footer and the below-footer row show on your site, and the above-footer row (brand, highlights, newsletter, promotion) pauses. Get your free key to switch it on – you can build everything here first.', 'wbw-footer-builder' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php" id="wbwfb-form">
				<?php settings_fields( 'wbwfb_group' ); ?>
				<input type="hidden" id="wbwfb-layout" name="<?php echo esc_attr( WBWFB_Settings::OPT ); ?>[layout]" value="<?php echo esc_attr( wp_json_encode( $s['layout'] ) ); ?>">
				<input type="hidden" name="<?php echo self::name( 'style', 'preset' ); // phpcs:ignore ?>" id="wbwfb-preset" value="<?php echo esc_attr( $st['preset'] ); ?>">

				<div class="wbwfb-master <?php echo $on ? 'is-on' : ''; ?>">
					<label class="wbwfb-switch wbwfb-switch--big"><input type="checkbox" id="wbwfb-enabled" name="<?php echo self::name( 'general', 'enabled' ); // phpcs:ignore ?>" value="1" <?php checked( $on ); ?>><span></span></label>
					<div class="wbwfb-master-t">
						<strong class="on-text"><?php esc_html_e( 'WBW Footer is ON – your new footer is live', 'wbw-footer-builder' ); ?></strong>
						<strong class="off-text"><?php esc_html_e( 'WBW Footer is OFF – visitors see your current footer', 'wbw-footer-builder' ); ?></strong>
						<span><?php esc_html_e( 'While it is on, the theme footer and other footer plugins are hidden (not deleted). Switch off any time to get them back.', 'wbw-footer-builder' ); ?></span>
					</div>
					<?php submit_button( __( 'Save footer', 'wbw-footer-builder' ), 'primary large', 'wbwfb_save', false ); ?>
				</div>

				<nav class="wbwfb-tabs" role="tablist">
					<a href="#builder" class="is-active" role="tab"><?php esc_html_e( 'Footer Builder', 'wbw-footer-builder' ); ?></a>
					<a href="#content" role="tab"><?php esc_html_e( 'Content', 'wbw-footer-builder' ); ?></a>
					<a href="#colours" role="tab"><?php esc_html_e( 'Colours & Style', 'wbw-footer-builder' ); ?></a>
					<a href="#settings" role="tab"><?php esc_html_e( 'Settings', 'wbw-footer-builder' ); ?></a>
					<a href="#how-to" role="tab"><?php esc_html_e( 'How to Use', 'wbw-footer-builder' ); ?></a>
				</nav>

				<div class="wbwfb-panels">
					<?php if ( $g['show_preview'] ) : ?>
					<div class="wbwfb-preview-box">
						<div class="wbwfb-preview-bar">
							<strong><?php esc_html_e( 'Live preview', 'wbw-footer-builder' ); ?></strong>
							<span class="wbwfb-pv-status"></span>
							<span class="wbwfb-devices">
								<button type="button" class="is-active" data-device="desktop"><span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'wbw-footer-builder' ); ?></button>
								<button type="button" data-device="phone"><span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Phone', 'wbw-footer-builder' ); ?></button>
							</span>
						</div>
						<div class="wbwfb-preview-stage"><iframe id="wbwfb-preview" title="<?php esc_attr_e( 'Footer preview', 'wbw-footer-builder' ); ?>"></iframe></div>
					</div>
					<?php endif; ?>

					<!-- Builder -->
					<section class="wbwfb-panel is-active" data-panel="builder">
						<p class="wbwfb-hint"><span class="dashicons dashicons-move"></span> <?php esc_html_e( 'Drag items to rearrange them, or into another column or row. Use the switch to show or hide an item, and the gear for its options (heading, links, text).', 'wbw-footer-builder' ); ?></p>
						<?php foreach ( WBWFB_Settings::rows() as $row => $label ) : ?>
							<div class="wbwfb-rowbox<?php echo empty( $st[ $row . '_on' ] ) ? ' is-off' : ''; ?>" data-row="<?php echo esc_attr( $row ); ?>">
								<div class="wbwfb-rowbox-h">
									<h3><?php echo esc_html( $label ); ?></h3>
									<label class="wbwfb-mini"><label class="wbwfb-switch"><input type="checkbox" class="wbwfb-row-on" name="<?php echo self::name( 'style', $row . '_on' ); // phpcs:ignore ?>" value="1" <?php checked( ! empty( $st[ $row . '_on' ] ) ); ?>><span></span></label> <?php esc_html_e( 'Show this row', 'wbw-footer-builder' ); ?></label>
									<label class="wbwfb-mini"><?php esc_html_e( 'Columns', 'wbw-footer-builder' ); ?>
										<select class="wbwfb-cols" data-row="<?php echo esc_attr( $row ); ?>" name="<?php echo self::name( 'style', $row . '_cols' ); // phpcs:ignore ?>">
											<?php for ( $i = 1; $i <= $max[ $row ]; $i++ ) : ?>
												<option value="<?php echo (int) $i; ?>" <?php selected( (int) $st[ $row . '_cols' ], $i ); ?>><?php echo (int) $i; ?></option>
											<?php endfor; ?>
										</select>
									</label>
									<?php if ( 'main' === $row ) : ?>
										<label class="wbwfb-mini"><label class="wbwfb-switch"><input type="checkbox" name="<?php echo self::name( 'style', 'main_wide' ); // phpcs:ignore ?>" value="1" <?php checked( ! empty( $st['main_wide'] ) ); ?>><span></span></label> <?php esc_html_e( 'First column wider', 'wbw-footer-builder' ); ?></label>
									<?php endif; ?>
								</div>
								<div class="wbwfb-zones" data-row="<?php echo esc_attr( $row ); ?>"></div>
							</div>
						<?php endforeach; ?>

						<div class="wbwfb-add">
							<strong><?php esc_html_e( 'Add another item:', 'wbw-footer-builder' ); ?></strong>
							<select id="wbwfb-add-type">
								<?php foreach ( WBWFB_Settings::types() as $k => $t ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t[0] ); ?></option>
								<?php endforeach; ?>
							</select>
							<select id="wbwfb-add-row">
								<?php foreach ( WBWFB_Settings::rows() as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, 'main' ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="button" class="button" id="wbwfb-add-btn"><?php esc_html_e( '+ Add', 'wbw-footer-builder' ); ?></button>
							<button type="button" class="button-link wbwfb-reset" id="wbwfb-reset"><?php esc_html_e( 'Reset layout', 'wbw-footer-builder' ); ?></button>
						</div>
					</section>

					<!-- Content -->
					<section class="wbwfb-panel" data-panel="content">
						<div class="wbwfb-cards">
							<div class="wbwfb-card">
								<h3><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Brand introduction', 'wbw-footer-builder' ); ?></h3>
								<div class="wbwfb-field"><span class="wbwfb-field-l"><?php esc_html_e( 'Logo', 'wbw-footer-builder' ); ?></span><div class="wbwfb-field-c">
									<input type="hidden" id="wbwfb-logo-id" name="<?php echo self::name( 'content', 'logo_id' ); // phpcs:ignore ?>" value="<?php echo (int) $c['logo_id']; ?>">
									<div class="wbwfb-logo-pick"><span id="wbwfb-logo-thumb"><?php echo $c['logo_id'] ? wp_get_attachment_image( $c['logo_id'], 'thumbnail' ) : ''; ?></span>
										<button type="button" class="button" id="wbwfb-logo-btn"><?php esc_html_e( 'Choose logo', 'wbw-footer-builder' ); ?></button>
										<button type="button" class="button-link" id="wbwfb-logo-clear"><?php esc_html_e( 'Use the site logo', 'wbw-footer-builder' ); ?></button></div>
									<p class="description"><?php esc_html_e( 'Tip: on a dark footer, upload a white version of your logo.', 'wbw-footer-builder' ); ?></p>
								</div></div>
								<?php self::range_field( 'content', 'logo_width', $c['logo_width'], __( 'Logo width', 'wbw-footer-builder' ), 30, 400 ); ?>
								<div class="wbwfb-field"><span class="wbwfb-field-l"><?php esc_html_e( 'Site title', 'wbw-footer-builder' ); ?></span><div class="wbwfb-field-c">
									<select name="<?php echo self::name( 'content', 'show_title' ); // phpcs:ignore ?>">
										<option value="auto" <?php selected( $c['show_title'], 'auto' ); ?>><?php esc_html_e( 'Only when there is no logo', 'wbw-footer-builder' ); ?></option>
										<option value="yes" <?php selected( $c['show_title'], 'yes' ); ?>><?php esc_html_e( 'Always, next to the logo', 'wbw-footer-builder' ); ?></option>
										<option value="no" <?php selected( $c['show_title'], 'no' ); ?>><?php esc_html_e( 'Never', 'wbw-footer-builder' ); ?></option>
									</select>
								</div></div>
								<div class="wbwfb-field"><label class="wbwfb-field-l" for="wbwfb-about"><?php esc_html_e( 'About text', 'wbw-footer-builder' ); ?></label><div class="wbwfb-field-c"><textarea id="wbwfb-about" rows="4" class="large-text" name="<?php echo self::name( 'content', 'about' ); // phpcs:ignore ?>"><?php echo esc_textarea( $c['about'] ); ?></textarea><p class="description"><?php esc_html_e( 'Two or three sentences about your business.', 'wbw-footer-builder' ); ?></p></div></div>
							</div>
							<div class="wbwfb-card">
								<h3><span class="dashicons dashicons-phone"></span> <?php esc_html_e( 'Contact information', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::text_field( 'content', 'phone', $c['phone'], __( 'Phone number', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'email', $c['email'], __( 'Email', 'wbw-footer-builder' ), 'email', __( 'Shown protected from spam bots.', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'whatsapp', $c['whatsapp'], __( 'WhatsApp number', 'wbw-footer-builder' ), 'text', __( 'With country code, e.g. 15550102030. Empty = hidden.', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'address', $c['address'], __( 'Address', 'wbw-footer-builder' ), 'text', __( 'Links to Google Maps.', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'hours', $c['hours'], __( 'Opening hours', 'wbw-footer-builder' ) );
								?>
								<p class="description"><?php esc_html_e( 'Leave a field empty to hide that line.', 'wbw-footer-builder' ); ?></p>
							</div>
							<div class="wbwfb-card">
								<h3><span class="dashicons dashicons-share"></span> <?php esc_html_e( 'Social media', 'wbw-footer-builder' ); ?></h3>
								<p class="description"><?php esc_html_e( 'Only the networks you fill in are shown. Used by every Social icons item.', 'wbw-footer-builder' ); ?></p>
								<?php foreach ( WBWFB_Settings::socials() as $net => $name ) : ?>
									<div class="wbwfb-field"><label class="wbwfb-field-l" for="wbwfb-soc-<?php echo esc_attr( $net ); ?>"><span class="wbwfb-soc-ic"><?php echo WBWFB_Icons::get( $net ); // phpcs:ignore ?></span> <?php echo esc_html( $name ); ?></label><div class="wbwfb-field-c"><input id="wbwfb-soc-<?php echo esc_attr( $net ); ?>" type="url" class="regular-text" placeholder="https://" name="<?php echo self::name( 'content', 'social', $net ); // phpcs:ignore ?>" value="<?php echo esc_attr( $c['social'][ $net ] ); ?>"></div></div>
								<?php endforeach; ?>
								<?php self::switch_field( 'content', 'social_newtab', $c['social_newtab'], __( 'Open in a new tab', 'wbw-footer-builder' ) ); ?>
							</div>
							<div class="wbwfb-card">
								<h3><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Newsletter', 'wbw-footer-builder' ); ?></h3>
								<div class="wbwfb-field"><span class="wbwfb-field-l"><?php esc_html_e( 'Send sign-ups to', 'wbw-footer-builder' ); ?></span><div class="wbwfb-field-c">
									<select name="<?php echo self::name( 'content', 'nl_mode' ); // phpcs:ignore ?>" id="wbwfb-nl-mode">
										<option value="save" <?php selected( $c['nl_mode'], 'save' ); ?>><?php esc_html_e( 'This website (export as CSV)', 'wbw-footer-builder' ); ?></option>
										<option value="action" <?php selected( $c['nl_mode'], 'action' ); ?>><?php esc_html_e( 'Mailchimp or another service (form URL)', 'wbw-footer-builder' ); ?></option>
									</select>
								</div></div>
								<div class="wbwfb-nl-action">
									<?php
									self::text_field( 'content', 'nl_action', $c['nl_action'], __( 'Form action URL', 'wbw-footer-builder' ), 'url', __( 'From your Mailchimp / Brevo / MailerLite embedded form code: the action="…" address.', 'wbw-footer-builder' ) );
									self::text_field( 'content', 'nl_field', $c['nl_field'], __( 'Email field name', 'wbw-footer-builder' ), 'text', __( 'Mailchimp uses EMAIL.', 'wbw-footer-builder' ) );
									?>
								</div>
								<div class="wbwfb-nl-save">
									<?php self::switch_field( 'content', 'nl_notify', $c['nl_notify'], __( 'Email me for each new subscriber', 'wbw-footer-builder' ) ); ?>
									<div class="wbwfb-field"><span class="wbwfb-field-l"><?php esc_html_e( 'Subscribers', 'wbw-footer-builder' ); ?></span><div class="wbwfb-field-c">
										<strong class="wbwfb-subs"><?php echo esc_html( number_format_i18n( $subs ) ); ?></strong>
										<?php if ( $subs ) : ?>
											<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwfb_export' ), 'wbwfb_export' ) ); ?>"><?php esc_html_e( 'Download CSV', 'wbw-footer-builder' ); ?></a>
											<a class="button-link wbwfb-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwfb_clear' ), 'wbwfb_clear' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete all saved subscribers? Download the CSV first.', 'wbw-footer-builder' ) ); ?>')"><?php esc_html_e( 'Delete all', 'wbw-footer-builder' ); ?></a>
										<?php endif; ?>
									</div></div>
								</div>
								<?php
								self::text_field( 'content', 'nl_placeholder', $c['nl_placeholder'], __( 'Placeholder', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'nl_button', $c['nl_button'], __( 'Button text', 'wbw-footer-builder' ) );
								self::text_field( 'content', 'nl_success', $c['nl_success'], __( 'Thank-you message', 'wbw-footer-builder' ) );
								?>
							</div>
							<div class="wbwfb-card">
								<h3><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Payment methods', 'wbw-footer-builder' ); ?></h3>
								<p class="description"><?php esc_html_e( 'Tick the payment methods you accept. They appear in every Payment methods item.', 'wbw-footer-builder' ); ?></p>
								<input type="hidden" name="<?php echo esc_attr( WBWFB_Settings::OPT . '[content][payments][]' ); ?>" value="">
								<div class="wbwfb-paygrid">
									<?php foreach ( WBWFB_Icons::payments() as $k => $p ) : ?>
										<label><input type="checkbox" name="<?php echo esc_attr( WBWFB_Settings::OPT . '[content][payments][]' ); ?>" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $c['payments'], true ) ); ?>> <?php echo WBWFB_Icons::payment( $k ); // phpcs:ignore ?> <span><?php echo esc_html( $p[0] ); ?></span></label>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</section>

					<!-- Colours -->
					<section class="wbwfb-panel" data-panel="colours">
						<div class="wbwfb-presets">
							<strong><?php esc_html_e( 'Quick presets:', 'wbw-footer-builder' ); ?></strong>
							<?php foreach ( WBWFB_Settings::presets() as $id => $p ) : ?>
								<button type="button" class="wbwfb-preset<?php echo $st['preset'] === $id ? ' is-active' : ''; ?>" data-preset="<?php echo esc_attr( $id ); ?>"><i style="background:<?php echo esc_attr( $p[1][0] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][3] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][9] ); ?>"></i><?php echo esc_html( $p[0] ); ?></button>
							<?php endforeach; ?>
						</div>
						<div class="wbwfb-cards">
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Above footer', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::color_field( 'top_bg', $st['top_bg'], __( 'Background', 'wbw-footer-builder' ) );
								self::color_field( 'top_color', $st['top_color'], __( 'Text', 'wbw-footer-builder' ) );
								self::color_field( 'top_head', $st['top_head'], __( 'Headings', 'wbw-footer-builder' ) );
								self::range_field( 'style', 'top_pad', $st['top_pad'], __( 'Space above & below', 'wbw-footer-builder' ), 16, 120 );
								?>
							</div>
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Primary footer', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::color_field( 'main_bg', $st['main_bg'], __( 'Background', 'wbw-footer-builder' ) );
								self::color_field( 'main_color', $st['main_color'], __( 'Text & links', 'wbw-footer-builder' ) );
								self::color_field( 'main_head', $st['main_head'], __( 'Headings', 'wbw-footer-builder' ) );
								self::range_field( 'style', 'main_pad', $st['main_pad'], __( 'Space above & below', 'wbw-footer-builder' ), 16, 140 );
								?>
							</div>
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Below footer', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::color_field( 'bottom_bg', $st['bottom_bg'], __( 'Background', 'wbw-footer-builder' ) );
								self::color_field( 'bottom_color', $st['bottom_color'], __( 'Text & links', 'wbw-footer-builder' ) );
								self::range_field( 'style', 'bottom_pad', $st['bottom_pad'], __( 'Space above & below', 'wbw-footer-builder' ), 8, 60 );
								?>
							</div>
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Brand colours & text', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::color_field( 'accent', $st['accent'], __( 'Accent (link hover, icons)', 'wbw-footer-builder' ) );
								self::color_field( 'btn_bg', $st['btn_bg'], __( 'Button background', 'wbw-footer-builder' ) );
								self::color_field( 'btn_text', $st['btn_text'], __( 'Button text', 'wbw-footer-builder' ) );
								self::range_field( 'style', 'font', $st['font'], __( 'Text size', 'wbw-footer-builder' ), 11, 20 );
								self::range_field( 'style', 'head_font', $st['head_font'], __( 'Heading size', 'wbw-footer-builder' ), 12, 28 );
								self::range_field( 'style', 'gap', $st['gap'], __( 'Space between columns', 'wbw-footer-builder' ), 8, 80 );
								self::range_field( 'style', 'radius', $st['radius'], __( 'Corner roundness', 'wbw-footer-builder' ), 0, 30 );
								self::switch_field( 'style', 'divider', $st['divider'], __( 'Thin line between rows', 'wbw-footer-builder' ) );
								?>
							</div>
						</div>
					</section>

					<!-- Settings -->
					<section class="wbwfb-panel" data-panel="settings">
						<div class="wbwfb-cards">
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Layout & behaviour', 'wbw-footer-builder' ); ?></h3>
								<?php
								self::range_field( 'general', 'container', $g['container'], __( 'Content width', 'wbw-footer-builder' ), 800, 1920 );
								self::switch_field( 'general', 'full_width', $g['full_width'], __( 'Full width', 'wbw-footer-builder' ), __( 'Use the whole screen width instead of the content width.', 'wbw-footer-builder' ) );
								self::range_field( 'general', 'breakpoint', $g['breakpoint'], __( 'Phone layout below', 'wbw-footer-builder' ), 480, 1100 );
								self::switch_field( 'general', 'accordion', $g['accordion'], __( 'Fold link lists on phones', 'wbw-footer-builder' ), __( 'Primary footer headings open and close their links on phones, so the footer stays short.', 'wbw-footer-builder' ) );
								self::switch_field( 'general', 'backtop', $g['backtop'], __( 'Back-to-top button', 'wbw-footer-builder' ) );
								self::switch_field( 'general', 'show_preview', $g['show_preview'], __( 'Live preview on this page', 'wbw-footer-builder' ) );
								?>
							</div>
							<div class="wbwfb-card">
								<h3><?php esc_html_e( 'Other footers', 'wbw-footer-builder' ); ?></h3>
								<p><?php esc_html_e( 'While WBW Footer is on, these are hidden automatically:', 'wbw-footer-builder' ); ?></p>
								<ul class="wbwfb-detected">
									<?php foreach ( $detected as $d ) : ?>
										<li><?php echo esc_html( $d ); ?></li>
									<?php endforeach; ?>
									<li><?php esc_html_e( 'Common footer areas of other themes and footer builders', 'wbw-footer-builder' ); ?></li>
								</ul>
								<?php
								self::text_field( 'general', 'hide_extra', $g['hide_extra'], __( 'Also hide (CSS selectors)', 'wbw-footer-builder' ), 'text', __( 'Still see a second footer? Add its CSS class or ID here, e.g. .my-footer, #old-bottom-bar', 'wbw-footer-builder' ) );
								self::text_field( 'general', 'exclude_ids', $g['exclude_ids'], __( 'Keep the theme footer on these pages', 'wbw-footer-builder' ), 'text', __( 'Page or post IDs, separated by commas (e.g. a landing page).', 'wbw-footer-builder' ) );
								?>
							</div>
						</div>
					</section>

					<!-- How to -->
					<section class="wbwfb-panel" data-panel="how-to">
						<div class="wbwfb-steps">
							<div class="wbwfb-step"><b>1</b><h4><?php esc_html_e( 'Activate your free key', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Get it on webbuilderwordpress.com and paste it in Settings → WBW Licenses. Renew free once a month – we remind you before it expires.', 'wbw-footer-builder' ); ?></p></div>
							<div class="wbwfb-step"><b>2</b><h4><?php esc_html_e( 'Build the three rows', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Footer Builder tab: choose how many columns each row has, switch items on or off and drag them between columns and rows.', 'wbw-footer-builder' ); ?></p></div>
							<div class="wbwfb-step"><b>3</b><h4><?php esc_html_e( 'Edit headings and links', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Click the gear on an item. Link lists take one link per line: Label | /page/. Highlights take icon | Title | Text.', 'wbw-footer-builder' ); ?></p></div>
							<div class="wbwfb-step"><b>4</b><h4><?php esc_html_e( 'Add your details', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Content tab: logo and about text, contact information, social media, newsletter and the payment methods you accept.', 'wbw-footer-builder' ); ?></p></div>
							<div class="wbwfb-step"><b>5</b><h4><?php esc_html_e( 'Use your brand colours', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Colours & Style tab: click a preset, then fine-tune each row, the accent and the button colour. Watch the live preview.', 'wbw-footer-builder' ); ?></p></div>
							<div class="wbwfb-step"><b>6</b><h4><?php esc_html_e( 'Switch it on', 'wbw-footer-builder' ); ?></h4><p><?php esc_html_e( 'Turn on “WBW Footer” at the top and confirm. Your old footer is hidden (not deleted) and your new footer goes live.', 'wbw-footer-builder' ); ?></p></div>
						</div>
						<h3><?php esc_html_e( 'What you can put in your footer', 'wbw-footer-builder' ); ?></h3>
						<ul class="wbwfb-feat">
							<?php foreach ( WBWFB_Settings::types() as $t ) : ?>
								<li><strong><?php echo esc_html( $t[0] ); ?></strong> – <?php echo esc_html( $t[2] ); ?></li>
							<?php endforeach; ?>
						</ul>
						<p><a class="button button-primary" href="https://webbuilderwordpress.com/wbw-footer-builder-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with video →', 'wbw-footer-builder' ); ?></a></p>
					</section>
				</div>

				<div class="wbwfb-savebar"><?php submit_button( __( 'Save footer', 'wbw-footer-builder' ), 'primary large', 'wbwfb_save2', false ); ?></div>
			</form>

			<div class="wbwfb-modal" id="wbwfb-confirm" hidden>
				<div class="wbwfb-modal-box" role="dialog" aria-modal="true" aria-labelledby="wbwfb-confirm-t">
					<h2 id="wbwfb-confirm-t"><?php esc_html_e( 'Switch on WBW Footer?', 'wbw-footer-builder' ); ?></h2>
					<p><?php esc_html_e( 'Your new footer will replace the existing footer on every page. These will be deactivated (hidden) while WBW Footer is on:', 'wbw-footer-builder' ); ?></p>
					<ul class="wbwfb-detected">
						<?php foreach ( $detected as $d ) : ?>
							<li><?php echo esc_html( $d ); ?></li>
						<?php endforeach; ?>
						<li><?php esc_html_e( 'Any other footer added by a footer plugin or page builder', 'wbw-footer-builder' ); ?></li>
					</ul>
					<p class="wbwfb-safe"><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Nothing is deleted. Switch WBW Footer off at any time and your old footer comes back exactly as it was.', 'wbw-footer-builder' ); ?></p>
					<div class="wbwfb-modal-actions">
						<button type="button" class="button button-large" data-confirm="no"><?php esc_html_e( 'Cancel', 'wbw-footer-builder' ); ?></button>
						<button type="button" class="button button-primary button-large" data-confirm="yes"><?php esc_html_e( 'Yes, switch on & save', 'wbw-footer-builder' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
