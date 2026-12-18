<?php
defined( 'ABSPATH' ) || exit;

class WBW_Orbit_Search_Admin {

	const PAGE      = 'wbw-orbit-search';
	const MAX_ICONS = 40;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_options_page( 'WBW Orbit Search', 'WBW Orbit Search', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function register() {
		register_setting( 'wbwos_group', WBWOS_OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwos', WBWOS_URL . 'assets/wbwos.css', array(), WBWOS_VER );
		wp_enqueue_style( 'wbwos-admin', WBWOS_URL . 'assets/admin.css', array(), WBWOS_VER );
		wp_enqueue_script( 'wbwos-admin', WBWOS_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), WBWOS_VER, true );
		$lib = array();
		foreach ( wbwos_icon_library() as $id => $i ) {
			$lib[ $id ] = array(
				'label' => $i[0],
				'group' => $i[1],
				'svg'   => wbwos_icon_svg( $id ),
			);
		}
		wp_localize_script(
			'wbwos-admin',
			'WBWOS_ADMIN',
			array(
				'library' => $lib,
				'max'     => self::MAX_ICONS,
				'i18n'    => array(
					'choose' => __( 'Choose an orbit icon', 'wbw-orbit-search' ),
					'use'    => __( 'Use this image', 'wbw-orbit-search' ),
					'change' => __( 'Change', 'wbw-orbit-search' ),
					'remove' => __( 'Remove', 'wbw-orbit-search' ),
					'max'    => __( 'You have reached the maximum number of icons.', 'wbw-orbit-search' ),
				),
			)
		);
	}

	public static function sanitize( $in ) {
		$d   = wbwos_defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		foreach ( array( 'enabled', 'orbit' ) as $k ) {
			$out[ $k ] = ( isset( $in[ $k ] ) && 'yes' === $in[ $k ] ) ? 'yes' : 'no';
		}
		$out['placement'] = ( isset( $in['placement'] ) && 'shortcode' === $in['placement'] ) ? 'shortcode' : 'auto';
		$out['font']      = ( isset( $in['font'] ) && in_array( $in['font'], array( 'inherit', 'hind', 'poppins' ), true ) ) ? $in['font'] : 'inherit';

		$ranges = array(
			'icon_size' => array( 16, 64 ),
			'speed'     => array( 6, 90 ),
			'per_page'  => array( 3, 12 ),
			'max_width' => array( 420, 1200 ),
		);
		foreach ( $ranges as $k => $r ) {
			$v         = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : $d[ $k ];
			$out[ $k ] = min( $r[1], max( $r[0], $v ) );
		}

		foreach ( array( 'button', 'popular_t', 'all_t', 'none_t', 'error_t' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
			$out[ $k ] = '' !== $v ? $v : $d[ $k ];
		}
		foreach ( array( 'hints', 'popular' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? implode( "\n", array_map( 'sanitize_text_field', wbwos_lines( $in[ $k ] ) ) ) : $d[ $k ];
		}

		foreach ( array( 'c_btn1', 'c_btn2', 'c_bg', 'c_text' ) as $k ) {
			$c         = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$ring = array();
		for ( $i = 1; $i <= 5; $i++ ) {
			$c = isset( $in[ 'ring_' . $i ] ) ? sanitize_hex_color( $in[ 'ring_' . $i ] ) : '';
			if ( $c ) {
				$ring[] = $c;
			}
		}
		if ( ! $ring && ! empty( $in['c_ring'] ) ) {
			// Second sanitize pass (WordPress runs it twice when the option is first created).
			$ring = array_filter( array_map( 'sanitize_hex_color', explode( ',', (string) $in['c_ring'] ) ) );
		}
		$out['c_ring'] = count( $ring ) >= 2 ? implode( ',', $ring ) : $d['c_ring'];

		// Orbit icons arrive as JSON from the icon manager.
		$icons = array();
		$raw   = isset( $in['icons_json'] ) ? json_decode( wp_unslash( $in['icons_json'] ), true ) : null;
		if ( null === $raw && isset( $in['icons'] ) && is_array( $in['icons'] ) ) {
			$raw = $in['icons']; // Already-saved list (second sanitize pass).
		}
		$lib   = wbwos_icon_library();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $icon ) {
				if ( ! is_array( $icon ) || empty( $icon['type'] ) || empty( $icon['value'] ) ) {
					continue;
				}
				if ( 'builtin' === $icon['type'] && isset( $lib[ $icon['value'] ] ) ) {
					$icons[] = array(
						'type'  => 'builtin',
						'value' => $icon['value'],
					);
				} elseif ( 'image' === $icon['type'] ) {
					$url = esc_url_raw( $icon['value'], array( 'http', 'https' ) );
					if ( $url ) {
						$icons[] = array(
							'type'  => 'image',
							'value' => $url,
						);
					}
				}
				if ( count( $icons ) >= self::MAX_ICONS ) {
					break;
				}
			}
			$out['icons'] = $icons;
		} else {
			$out['icons'] = wbwos_opts()['icons'];
		}
		return $out;
	}

	private static function name( $k ) {
		return esc_attr( WBWOS_OPT . '[' . $k . ']' );
	}

	private static function switch_row( $o, $k, $label, $desc = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label class="wbwos-switch"><input type="checkbox" name="' . self::name( $k ) . '" value="yes" ' . checked( $o[ $k ], 'yes', false ) . '><span></span> ' . esc_html__( 'On', 'wbw-orbit-search' ) . '</label>';
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function text_row( $o, $k, $label, $desc = '' ) {
		echo '<tr><th scope="row"><label for="wbwos-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="regular-text" id="wbwos-' . esc_attr( $k ) . '" name="' . self::name( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '" data-pv="' . esc_attr( $k ) . '">';
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function area_row( $o, $k, $label, $desc ) {
		echo '<tr><th scope="row"><label for="wbwos-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><textarea class="large-text" rows="5" id="wbwos-' . esc_attr( $k ) . '" name="' . self::name( $k ) . '" data-pv="' . esc_attr( $k ) . '">' . esc_textarea( $o[ $k ] ) . '</textarea><p class="description">' . esc_html( $desc ) . '</p></td></tr>';
	}

	private static function colour_row( $k, $label, $value, $var = '' ) {
		echo '<div class="wbwos-crow"><span>' . esc_html( $label ) . '</span><input type="text" class="wbwos-color" name="' . self::name( $k ) . '" value="' . esc_attr( $value ) . '" data-var="' . esc_attr( $var ) . '"></div>';
	}

	private static function license_box() {
		if ( wbwos_licensed() ) {
			echo '<span class="wbwos-pill ok">● ' . esc_html__( 'Free key active', 'wbw-orbit-search' ) . '</span>';
			return;
		}
		echo '<span class="wbwos-pill off">● ' . esc_html__( 'Not activated', 'wbw-orbit-search' ) . '</span> ';
		echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( WBWOS_SLUG ) ) . '">' . esc_html__( 'Get free key →', 'wbw-orbit-search' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-orbit-search' ) . '</a>';
	}

	/** Live preview: the real search bar styles with an admin-side orbit animation. */
	private static function preview( $o ) {
		$hints = wbwos_lines( $o['hints'] );
		echo '<div class="wbwos-pv-shell"><div class="wbwos-pv-head">' . esc_html__( 'Live preview', 'wbw-orbit-search' ) . ' <small>' . esc_html__( 'try typing a product name', 'wbw-orbit-search' ) . '</small></div>';
		echo '<div class="wbwos-search wbwos-ready" id="wbwosSearch" style="' . esc_attr( str_replace( array( '#wbwosSearch{', '}' ), '', wbwos_css_vars( $o ) ) ) . '">';
		echo '<div class="wbwos-wrap"><div class="wbwos-orbit wbwos-on" aria-hidden="true"></div>';
		echo '<form class="wbwos-bar" onsubmit="return false"><span class="wbwos-lead" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg></span>';
		echo '<input class="wbwos-input" type="search" placeholder="' . esc_attr( $hints ? $hints[0] : '' ) . '" aria-label="' . esc_attr__( 'Preview search', 'wbw-orbit-search' ) . '">';
		echo '<button class="wbwos-btn" type="button"><span class="wbwos-btn-t" data-pv-text="button">' . esc_html( $o['button'] ) . '</span></button></form></div></div></div>';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = wbwos_opts();
		$ring = explode( ',', $o['c_ring'] );
		?>
		<div class="wrap wbwos-wrap-admin">
			<hr class="wp-header-end">
			<div class="wbwos-hero">
				<div class="wbwos-logo">WBW</div>
				<div class="wbwos-hero-t">
					<h1><?php esc_html_e( 'WBW Orbit Search', 'wbw-orbit-search' ); ?> <span class="wbwos-ver">v<?php echo esc_html( WBWOS_VER ); ?></span></h1>
					<p><?php esc_html_e( 'An animated search bar with your own icons orbiting around it and live product suggestions.', 'wbw-orbit-search' ); ?></p>
				</div>
				<div class="wbwos-hero-l"><?php self::license_box(); ?></div>
			</div>

			<?php if ( ! wbwos_licensed() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'The search bar appears on your site as soon as you activate the free key. You can design it here first.', 'wbw-orbit-search' ); ?></p></div>
			<?php endif; ?>

			<?php self::preview( $o ); ?>

			<nav class="wbwos-tabs" role="tablist">
				<a href="#icons" class="is-active" role="tab"><?php esc_html_e( 'Orbit Icons', 'wbw-orbit-search' ); ?></a>
				<a href="#general" role="tab"><?php esc_html_e( 'General', 'wbw-orbit-search' ); ?></a>
				<a href="#text" role="tab"><?php esc_html_e( 'Text', 'wbw-orbit-search' ); ?></a>
				<a href="#colours" role="tab"><?php esc_html_e( 'Colours', 'wbw-orbit-search' ); ?></a>
				<a href="#how-to" role="tab"><?php esc_html_e( 'How to Use', 'wbw-orbit-search' ); ?></a>
			</nav>

			<form method="post" action="options.php" class="wbwos-form">
				<?php settings_fields( 'wbwos_group' ); ?>
				<input type="hidden" id="wbwos-icons-json" name="<?php echo self::name( 'icons_json' ); // phpcs:ignore ?>" value="<?php echo esc_attr( wp_json_encode( array_values( $o['icons'] ) ) ); ?>">

				<section class="wbwos-panel is-active" data-panel="icons">
					<p class="wbwos-lead-p"><?php esc_html_e( 'These icons fly around your search bar. Click an icon to change it, drag to reorder, or add more. Use our built-in icons or upload your own logo / product images (PNG, SVG, WebP, JPG).', 'wbw-orbit-search' ); ?></p>
					<div class="wbwos-icons" id="wbwos-icons"></div>
					<p class="wbwos-icon-actions">
						<button type="button" class="button button-primary" id="wbwos-add-builtin">＋ <?php esc_html_e( 'Add icon', 'wbw-orbit-search' ); ?></button>
						<button type="button" class="button" id="wbwos-add-upload">⬆ <?php esc_html_e( 'Upload your own icon', 'wbw-orbit-search' ); ?></button>
						<button type="button" class="button-link" id="wbwos-reset"><?php esc_html_e( 'Reset to default icons', 'wbw-orbit-search' ); ?></button>
						<span class="wbwos-count"><b id="wbwos-count"><?php echo count( $o['icons'] ); ?></b> <?php esc_html_e( 'icons in orbit', 'wbw-orbit-search' ); ?></span>
					</p>
					<table class="form-table" role="presentation">
						<?php self::switch_row( $o, 'orbit', __( 'Show orbit', 'wbw-orbit-search' ) ); ?>
						<tr><th scope="row"><?php esc_html_e( 'Icon size', 'wbw-orbit-search' ); ?></th><td><input type="range" min="16" max="64" id="wbwos-size" name="<?php echo self::name( 'icon_size' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o['icon_size'] ); ?>"> <output><?php echo esc_html( $o['icon_size'] ); ?></output>px</td></tr>
						<tr><th scope="row"><?php esc_html_e( 'One lap takes', 'wbw-orbit-search' ); ?></th><td><input type="range" min="6" max="90" id="wbwos-speed" name="<?php echo self::name( 'speed' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o['speed'] ); ?>"> <output><?php echo esc_html( $o['speed'] ); ?></output> <?php esc_html_e( 'seconds (smaller = faster)', 'wbw-orbit-search' ); ?></td></tr>
					</table>

					<div class="wbwos-picker" id="wbwos-picker" hidden>
						<div class="wbwos-picker-in" role="dialog" aria-modal="true" aria-labelledby="wbwos-picker-t">
							<div class="wbwos-picker-h"><h2 id="wbwos-picker-t"><?php esc_html_e( 'Choose an icon', 'wbw-orbit-search' ); ?></h2><input type="search" id="wbwos-picker-q" placeholder="<?php esc_attr_e( 'Search icons…', 'wbw-orbit-search' ); ?>"><button type="button" class="button-link wbwos-picker-x" aria-label="<?php esc_attr_e( 'Close', 'wbw-orbit-search' ); ?>">✕</button></div>
							<div class="wbwos-picker-b" id="wbwos-picker-b"></div>
							<div class="wbwos-picker-f"><button type="button" class="button" id="wbwos-picker-upload">⬆ <?php esc_html_e( 'Upload your own image instead', 'wbw-orbit-search' ); ?></button></div>
						</div>
					</div>
				</section>

				<section class="wbwos-panel" data-panel="general">
					<table class="form-table" role="presentation">
						<?php self::switch_row( $o, 'enabled', __( 'Orbit Search', 'wbw-orbit-search' ), __( 'Turn the search bar on or off.', 'wbw-orbit-search' ) ); ?>
						<tr><th scope="row"><?php esc_html_e( 'Where to show it', 'wbw-orbit-search' ); ?></th><td>
							<label><input type="radio" name="<?php echo self::name( 'placement' ); // phpcs:ignore ?>" value="auto" <?php checked( $o['placement'], 'auto' ); ?>> <?php esc_html_e( 'Automatically, just below the site header (every page)', 'wbw-orbit-search' ); ?></label><br>
							<label><input type="radio" name="<?php echo self::name( 'placement' ); // phpcs:ignore ?>" value="shortcode" <?php checked( $o['placement'], 'shortcode' ); ?>> <?php esc_html_e( 'Only where I place the shortcode', 'wbw-orbit-search' ); ?> <code>[wbw_orbit_search]</code></label>
						</td></tr>
						<tr><th scope="row"><?php esc_html_e( 'Suggestions shown', 'wbw-orbit-search' ); ?></th><td><input type="number" min="3" max="12" class="small-text" name="<?php echo self::name( 'per_page' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o['per_page'] ); ?>"></td></tr>
						<tr><th scope="row"><?php esc_html_e( 'Bar width (max)', 'wbw-orbit-search' ); ?></th><td><input type="number" min="420" max="1200" step="10" class="small-text" id="wbwos-maxw" name="<?php echo self::name( 'max_width' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o['max_width'] ); ?>"> px</td></tr>
						<tr><th scope="row"><?php esc_html_e( 'Font', 'wbw-orbit-search' ); ?></th><td><select name="<?php echo self::name( 'font' ); // phpcs:ignore ?>">
							<option value="inherit" <?php selected( $o['font'], 'inherit' ); ?>><?php esc_html_e( 'Same as my theme', 'wbw-orbit-search' ); ?></option>
							<option value="hind" <?php selected( $o['font'], 'hind' ); ?>>Hind Siliguri (বাংলা)</option>
							<option value="poppins" <?php selected( $o['font'], 'poppins' ); ?>>Poppins</option>
						</select></td></tr>
					</table>
				</section>

				<section class="wbwos-panel" data-panel="text">
					<table class="form-table" role="presentation">
						<?php
						self::area_row( $o, 'hints', __( 'Typing placeholder', 'wbw-orbit-search' ), __( 'One per line. They are typed out one after another inside the empty search box.', 'wbw-orbit-search' ) );
						self::text_row( $o, 'button', __( 'Button text', 'wbw-orbit-search' ) );
						self::text_row( $o, 'popular_t', __( 'Popular searches title', 'wbw-orbit-search' ) );
						self::area_row( $o, 'popular', __( 'Popular searches', 'wbw-orbit-search' ), __( 'One per line. Shown as chips when someone clicks the empty search box. Leave empty to hide.', 'wbw-orbit-search' ) );
						self::text_row( $o, 'all_t', __( '“See all results” link', 'wbw-orbit-search' ) );
						self::text_row( $o, 'none_t', __( 'No results message', 'wbw-orbit-search' ), __( '%s is replaced by what the visitor typed.', 'wbw-orbit-search' ) );
						self::text_row( $o, 'error_t', __( 'Connection error message', 'wbw-orbit-search' ) );
						?>
					</table>
				</section>

				<section class="wbwos-panel" data-panel="colours">
					<div class="wbwos-cgrid">
						<div class="wbwos-cbox"><h3><?php esc_html_e( 'Search button', 'wbw-orbit-search' ); ?></h3>
							<?php
							self::colour_row( 'c_btn1', __( 'Gradient start', 'wbw-orbit-search' ), $o['c_btn1'], '--wbwos-btn1' );
							self::colour_row( 'c_btn2', __( 'Gradient end', 'wbw-orbit-search' ), $o['c_btn2'], '--wbwos-btn2' );
							?>
						</div>
						<div class="wbwos-cbox"><h3><?php esc_html_e( 'Rainbow border', 'wbw-orbit-search' ); ?></h3>
							<?php
							for ( $i = 1; $i <= 5; $i++ ) {
								/* translators: %d: number */
								self::colour_row( 'ring_' . $i, sprintf( __( 'Colour %d', 'wbw-orbit-search' ), $i ), isset( $ring[ $i - 1 ] ) ? $ring[ $i - 1 ] : '#ffffff', 'ring' );
							}
							?>
						</div>
						<div class="wbwos-cbox"><h3><?php esc_html_e( 'Section', 'wbw-orbit-search' ); ?></h3>
							<?php
							self::colour_row( 'c_bg', __( 'Background', 'wbw-orbit-search' ), $o['c_bg'], '--wbwos-bg' );
							self::colour_row( 'c_text', __( 'Text', 'wbw-orbit-search' ), $o['c_text'], '--wbwos-ink' );
							?>
						</div>
					</div>
				</section>

				<section class="wbwos-panel" data-panel="how-to"><?php self::how_to(); ?></section>

				<div class="wbwos-save"><?php submit_button( __( 'Save changes', 'wbw-orbit-search' ), 'primary large', 'submit', false ); ?></div>
			</form>
		</div>
		<?php
	}

	private static function how_to() {
		?>
		<div class="wbwos-howto">
			<div class="wbwos-steps">
				<div class="wbwos-step"><b>1</b><h4><?php esc_html_e( 'Activate your free key', 'wbw-orbit-search' ); ?></h4><p><?php esc_html_e( 'Click “Get free key”, enter your site address and email, copy the key and paste it in Settings → WBW Licenses → Save & check.', 'wbw-orbit-search' ); ?></p></div>
				<div class="wbwos-step"><b>2</b><h4><?php esc_html_e( 'Choose your orbit icons', 'wbw-orbit-search' ); ?></h4><p><?php esc_html_e( 'In “Orbit Icons” click any icon → pick a new one or upload your own. Use “Add icon” for more icons, drag to reorder, and set the size and speed.', 'wbw-orbit-search' ); ?></p></div>
				<div class="wbwos-step"><b>3</b><h4><?php esc_html_e( 'Write your text & colours', 'wbw-orbit-search' ); ?></h4><p><?php esc_html_e( 'Set the typing placeholder, popular searches and button text in your language, then match the colours to your brand.', 'wbw-orbit-search' ); ?></p></div>
				<div class="wbwos-step"><b>4</b><h4><?php esc_html_e( 'Save & check your site', 'wbw-orbit-search' ); ?></h4><p><?php esc_html_e( 'The bar appears below your header automatically, or wherever you place [wbw_orbit_search]. Clear your cache if you use one.', 'wbw-orbit-search' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Features', 'wbw-orbit-search' ); ?></h3>
			<ul class="wbwos-feat">
				<li><?php esc_html_e( 'Your own icons orbit around the search bar – 45+ built-in icons for every kind of shop', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Upload your logo or product images as orbit icons', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Add up to 40 icons, drag to reorder, change size and speed', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Live product suggestions with image, category and price (WooCommerce)', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Works without WooCommerce too – suggests posts and pages', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Typing placeholder, popular-search chips, keyboard navigation', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Rainbow animated border and button in your brand colours', 'wbw-orbit-search' ); ?></li>
				<li><?php esc_html_e( 'Auto placement below the header or [wbw_orbit_search] shortcode', 'wbw-orbit-search' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Tips for good orbit icons', 'wbw-orbit-search' ); ?></h3>
			<p><?php esc_html_e( 'Use square images with a transparent background (PNG, SVG or WebP), about 128×128 px. 6–10 icons look best on most screens.', 'wbw-orbit-search' ); ?></p>
			<p><a class="button button-hero" href="https://webbuilderwordpress.com/wbw-orbit-search-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-orbit-search' ); ?></a></p>
		</div>
		<?php
	}
}

WBW_Orbit_Search_Admin::init();
