<?php
defined( 'ABSPATH' ) || exit;

class WBW_Smart_Cart_Admin {

	const PAGE = 'wbw-smart-cart';

	/** Colour fields: key => [ label, CSS variable used by the live preview ]. */
	public static function colour_groups() {
		return array(
			'qty'  => array(
				'title'  => __( 'Quantity counter (− and + buttons)', 'wbw-smart-cart' ),
				'fields' => array(
					'color_minus_bg'   => array( __( '− button background', 'wbw-smart-cart' ), '--wbwsc-mb' ),
					'color_minus_ic'   => array( __( '− button icon', 'wbw-smart-cart' ), '--wbwsc-mi' ),
					'color_plus_bg'    => array( __( '+ button background', 'wbw-smart-cart' ), '--wbwsc-pb' ),
					'color_plus_ic'    => array( __( '+ button icon', 'wbw-smart-cart' ), '--wbwsc-pi' ),
					'color_qty_num'    => array( __( 'Number', 'wbw-smart-cart' ), '--wbwsc-qn' ),
					'color_qty_bg'     => array( __( 'Box background', 'wbw-smart-cart' ), '--wbwsc-qbg' ),
					'color_qty_border' => array( __( 'Box border', 'wbw-smart-cart' ), '--wbwsc-qbd' ),
				),
			),
			'cart' => array(
				'title'  => __( 'Add to cart button', 'wbw-smart-cart' ),
				'style'  => 'cart_style',
				'fields' => array(
					'color_cart_1'    => array( __( 'Background (start)', 'wbw-smart-cart' ), '--wbwsc-c1' ),
					'color_cart_2'    => array( __( 'Background (end)', 'wbw-smart-cart' ), '--wbwsc-c2' ),
					'color_cart_text' => array( __( 'Text & icon', 'wbw-smart-cart' ), '--wbwsc-ct' ),
				),
			),
			'buy'  => array(
				'title'  => __( 'Buy now button', 'wbw-smart-cart' ),
				'style'  => 'buy_style',
				'fields' => array(
					'color_buy_1'    => array( __( 'Background (start)', 'wbw-smart-cart' ), '--wbwsc-b1' ),
					'color_buy_2'    => array( __( 'Background (end)', 'wbw-smart-cart' ), '--wbwsc-b2' ),
					'color_buy_text' => array( __( 'Text & icon', 'wbw-smart-cart' ), '--wbwsc-bt' ),
				),
			),
			'misc' => array(
				'title'  => __( 'Other', 'wbw-smart-cart' ),
				'fields' => array(
					'color_ok'   => array( __( 'Success (“Added”)', 'wbw-smart-cart' ), '--wbwsc-ok' ),
					'color_text' => array( __( 'Message text', 'wbw-smart-cart' ), '--wbwsc-text' ),
				),
			),
		);
	}

	/** One-click colour presets (also shown in the tutorial). */
	public static function presets() {
		return array(
			'wbw'    => array( 'WBW Default', array( '#00b8a9', '#ffffff', '#00b8a9', '#ffffff', '#1d2147', '#ffffff', '#b3ebe6', '#2f6bff', '#7a3cf0', '#ffffff', '#ff9500', '#ff3d71', '#ffffff' ) ),
			'ocean'  => array( 'Ocean', array( '#e0f2fe', '#0369a1', '#0284c7', '#ffffff', '#0c4a6e', '#ffffff', '#bae6fd', '#0ea5e9', '#2563eb', '#ffffff', '#0f172a', '#334155', '#ffffff' ) ),
			'sunset' => array( 'Sunset', array( '#fde68a', '#92400e', '#f97316', '#ffffff', '#7c2d12', '#fff7ed', '#fed7aa', '#f97316', '#ef4444', '#ffffff', '#facc15', '#f59e0b', '#422006' ) ),
			'forest' => array( 'Forest', array( '#dcfce7', '#166534', '#16a34a', '#ffffff', '#14532d', '#ffffff', '#bbf7d0', '#16a34a', '#15803d', '#ffffff', '#14532d', '#052e16', '#ffffff' ) ),
			'mono'   => array( 'Mono', array( '#f1f5f9', '#0f172a', '#0f172a', '#ffffff', '#0f172a', '#ffffff', '#cbd5e1', '#0f172a', '#334155', '#ffffff', '#ffffff', '#f1f5f9', '#0f172a' ) ),
			'candy'  => array( 'Candy', array( '#fce7f3', '#be185d', '#db2777', '#ffffff', '#831843', '#ffffff', '#fbcfe8', '#a855f7', '#ec4899', '#ffffff', '#06b6d4', '#3b82f6', '#ffffff' ) ),
		);
	}

	/** Field order used by presets(). */
	public static function preset_keys() {
		return array( 'color_minus_bg', 'color_minus_ic', 'color_plus_bg', 'color_plus_ic', 'color_qty_num', 'color_qty_bg', 'color_qty_border', 'color_cart_1', 'color_cart_2', 'color_cart_text', 'color_buy_1', 'color_buy_2', 'color_buy_text' );
	}

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function menu() {
		add_options_page(
			__( 'WBW Smart Cart', 'wbw-smart-cart' ),
			__( 'WBW Smart Cart', 'wbw-smart-cart' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	public function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwsc-admin', WBWSC_URL . 'assets/admin.css', array(), WBWSC_VERSION );
		wp_enqueue_script( 'wbwsc-admin', WBWSC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWSC_VERSION, true );
		wp_localize_script(
			'wbwsc-admin',
			'WBWSC_ADMIN',
			array(
				'presets' => self::presets(),
				'keys'    => self::preset_keys(),
			)
		);
	}

	public function register() {
		register_setting(
			'wbwsc_group',
			WBW_Smart_Cart::OPT,
			array( 'sanitize_callback' => array( $this, 'sanitize' ) )
		);
	}

	public function sanitize( $in ) {
		$d   = WBW_Smart_Cart::defaults();
		$out = array();
		$in  = is_array( $in ) ? $in : array();

		foreach ( array( 'enabled', 'show_buy_now', 'hide_others' ) as $k ) {
			$out[ $k ] = ( isset( $in[ $k ] ) && 'yes' === $in[ $k ] ) ? 'yes' : 'no';
		}
		$out['buy_redirect'] = ( isset( $in['buy_redirect'] ) && 'cart' === $in['buy_redirect'] ) ? 'cart' : 'checkout';
		foreach ( array( 'cart_style', 'buy_style' ) as $k ) {
			$out[ $k ] = ( isset( $in[ $k ] ) && 'solid' === $in[ $k ] ) ? 'solid' : 'gradient';
		}

		foreach ( self::colour_groups() as $g ) {
			foreach ( array_keys( $g['fields'] ) as $k ) {
				$c         = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
				$out[ $k ] = $c ? $c : $d[ $k ];
			}
		}

		$out['radius'] = (string) min( 30, max( 0, isset( $in['radius'] ) ? absint( $in['radius'] ) : 14 ) );

		foreach ( array( 'label_cart', 'label_buy', 'label_added', 'label_select', 'label_view' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
			$out[ $k ] = '' !== $v ? $v : $d[ $k ];
		}

		$out['ignore'] = isset( $in['ignore'] ) ? sanitize_text_field( $in['ignore'] ) : '';
		return $out;
	}

	private function name( $k ) {
		return esc_attr( WBW_Smart_Cart::OPT . '[' . $k . ']' );
	}

	private function check( $o, $k, $label, $desc = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label class="wbwsc-switch"><input type="checkbox" name="' . $this->name( $k ) . '" value="yes" ' . checked( $o[ $k ], 'yes', false ) . '><span></span> ' . esc_html__( 'On', 'wbw-smart-cart' ) . '</label>';
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	private function text( $o, $k, $label, $preview = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><input type="text" class="regular-text" name="' . $this->name( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '"' . ( $preview ? ' data-preview-text="' . esc_attr( $preview ) . '"' : '' ) . '></td></tr>';
	}

	private function license_box() {
		$slug = WBWSC_SLUG;
		if ( WBW_Smart_Cart::licensed() ) {
			echo '<span class="wbwsc-pill ok">● ' . esc_html__( 'Free key active', 'wbw-smart-cart' ) . '</span>';
			return;
		}
		echo '<span class="wbwsc-pill off">● ' . esc_html__( 'Not activated', 'wbw-smart-cart' ) . '</span> ';
		echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( $slug ) ) . '">' . esc_html__( 'Get free key →', 'wbw-smart-cart' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-smart-cart' ) . '</a>';
	}

	private function preview( $o ) {
		?>
		<div class="wbwsc-preview" id="wbwsc-preview">
			<div class="wbwsc-pv-head"><?php esc_html_e( 'Live preview', 'wbw-smart-cart' ); ?> <small><?php esc_html_e( 'changes as you pick colours', 'wbw-smart-cart' ); ?></small></div>
			<div class="wbwsc-pv-card">
				<div class="wbwsc-pv-img"><svg viewBox="0 0 120 90" aria-hidden="true"><rect x="22" y="12" width="62" height="70" rx="6" fill="#4361ee"/><rect x="30" y="12" width="6" height="70" fill="#23305e" opacity=".35"/><rect x="44" y="28" width="32" height="5" rx="2.5" fill="#fff" opacity=".9"/><rect x="44" y="38" width="22" height="4" rx="2" fill="#fff" opacity=".6"/><path d="M92 18l8 8-30 30-10 2 2-10z" fill="#ffb703"/></svg></div>
				<div class="wbwsc-pv-title"><?php esc_html_e( 'Premium Notebook – A5', 'wbw-smart-cart' ); ?></div>
				<div class="wbwsc-pv-price">$12.00</div>
				<div class="wbwsc-pv-box">
					<div class="wbwsc-pv-qty"><button type="button" class="q minus" tabindex="-1">−</button><span class="num">2</span><button type="button" class="q plus" tabindex="-1">+</button></div>
					<div class="wbwsc-pv-actions">
						<button type="button" class="btn add" tabindex="-1"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.2a2 2 0 002 1.6h8.2a2 2 0 002-1.5L21.5 8H6"/></svg><span data-label="label_cart"><?php echo esc_html( $o['label_cart'] ); ?></span></button>
						<button type="button" class="btn buy" tabindex="-1"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></svg><span data-label="label_buy"><?php echo esc_html( $o['label_buy'] ); ?></span></button>
					</div>
					<div class="wbwsc-pv-done"><button type="button" class="btn done" tabindex="-1">✓ <span data-label="label_added"><?php echo esc_html( $o['label_added'] ); ?></span></button></div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBW_Smart_Cart::opts();
		?>
		<div class="wrap wbwsc-wrap">
			<hr class="wp-header-end">
			<div class="wbwsc-hero">
				<div class="wbwsc-logo">WBW</div>
				<div class="wbwsc-hero-t">
					<h1><?php esc_html_e( 'WBW Smart Cart', 'wbw-smart-cart' ); ?> <span class="wbwsc-ver">v<?php echo esc_html( WBWSC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'One animated quantity counter, Add to Cart and Buy Now for every product in your store.', 'wbw-smart-cart' ); ?></p>
				</div>
				<div class="wbwsc-hero-l"><?php $this->license_box(); ?></div>
			</div>

			<?php if ( ! WBW_Smart_Cart::licensed() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your store shows its normal buttons until you activate the free key. You can still set everything up here first.', 'wbw-smart-cart' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwsc-tabs" role="tablist">
				<a href="#general" class="is-active" role="tab"><?php esc_html_e( 'General', 'wbw-smart-cart' ); ?></a>
				<a href="#colours" role="tab"><?php esc_html_e( 'Colours & Style', 'wbw-smart-cart' ); ?></a>
				<a href="#text" role="tab"><?php esc_html_e( 'Button Text', 'wbw-smart-cart' ); ?></a>
				<a href="#how-to" role="tab"><?php esc_html_e( 'How to Use', 'wbw-smart-cart' ); ?></a>
			</nav>

			<form method="post" action="options.php" class="wbwsc-form">
				<?php settings_fields( 'wbwsc_group' ); ?>

				<section class="wbwsc-panel is-active" data-panel="general">
					<table class="form-table" role="presentation">
						<?php
						$this->check( $o, 'enabled', __( 'Smart Cart', 'wbw-smart-cart' ), __( 'Turn the whole plugin on or off.', 'wbw-smart-cart' ) );
						$this->check( $o, 'show_buy_now', __( 'Buy Now button', 'wbw-smart-cart' ) );
						$this->check( $o, 'hide_others', __( 'Hide all other buttons', 'wbw-smart-cart' ), __( 'Hides every other quantity box, Add to Cart and Buy Now button (theme, page builder or other plugins) wherever a product is shown.', 'wbw-smart-cart' ) );
						?>
						<tr>
							<th scope="row"><?php esc_html_e( 'After “Buy now”', 'wbw-smart-cart' ); ?></th>
							<td>
								<select name="<?php echo $this->name( 'buy_redirect' ); // phpcs:ignore ?>">
									<option value="checkout" <?php selected( $o['buy_redirect'], 'checkout' ); ?>><?php esc_html_e( 'Go to Checkout', 'wbw-smart-cart' ); ?></option>
									<option value="cart" <?php selected( $o['buy_redirect'], 'cart' ); ?>><?php esc_html_e( 'Go to Cart', 'wbw-smart-cart' ); ?></option>
								</select>
							</td>
						</tr>
						<?php $this->text( $o, 'ignore', __( 'Leave these areas alone (CSS selector)', 'wbw-smart-cart' ) ); ?>
					</table>
					<p class="description"><?php esc_html_e( 'Optional. Example: .my-special-section, #landing-offer – product buttons inside those areas stay as they are.', 'wbw-smart-cart' ); ?></p>
				</section>

				<section class="wbwsc-panel" data-panel="colours">
					<div class="wbwsc-cols">
						<div class="wbwsc-fields">
							<div class="wbwsc-presets">
								<strong><?php esc_html_e( 'Quick presets:', 'wbw-smart-cart' ); ?></strong>
								<?php foreach ( self::presets() as $id => $p ) : ?>
									<button type="button" class="wbwsc-preset" data-preset="<?php echo esc_attr( $id ); ?>">
										<i style="background:<?php echo esc_attr( $p[1][2] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][7] ); ?>"></i><i style="background:<?php echo esc_attr( $p[1][10] ); ?>"></i>
										<?php echo esc_html( $p[0] ); ?>
									</button>
								<?php endforeach; ?>
							</div>

							<?php foreach ( self::colour_groups() as $gid => $g ) : ?>
								<div class="wbwsc-group wbwsc-group-<?php echo esc_attr( $gid ); ?>">
									<h3><?php echo esc_html( $g['title'] ); ?></h3>
									<?php if ( ! empty( $g['style'] ) ) : ?>
										<div class="wbwsc-row wbwsc-style-row">
											<span><?php esc_html_e( 'Style', 'wbw-smart-cart' ); ?></span>
											<label><input type="radio" name="<?php echo $this->name( $g['style'] ); // phpcs:ignore ?>" value="gradient" data-style="<?php echo esc_attr( $gid ); ?>" <?php checked( $o[ $g['style'] ], 'gradient' ); ?>> <?php esc_html_e( 'Gradient', 'wbw-smart-cart' ); ?></label>
											<label><input type="radio" name="<?php echo $this->name( $g['style'] ); // phpcs:ignore ?>" value="solid" data-style="<?php echo esc_attr( $gid ); ?>" <?php checked( $o[ $g['style'] ], 'solid' ); ?>> <?php esc_html_e( 'Solid colour', 'wbw-smart-cart' ); ?></label>
										</div>
									<?php endif; ?>
									<?php foreach ( $g['fields'] as $k => $f ) : ?>
										<div class="wbwsc-row" data-key="<?php echo esc_attr( $k ); ?>">
											<span><?php echo esc_html( $f[0] ); ?></span>
											<input type="text" class="wbwsc-color" name="<?php echo $this->name( $k ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o[ $k ] ); ?>" data-key="<?php echo esc_attr( $k ); ?>" data-var="<?php echo esc_attr( $f[1] ); ?>" data-default-color="<?php echo esc_attr( WBW_Smart_Cart::defaults()[ $k ] ); ?>">
										</div>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>

							<div class="wbwsc-group">
								<h3><?php esc_html_e( 'Shape', 'wbw-smart-cart' ); ?></h3>
								<div class="wbwsc-row">
									<span><?php esc_html_e( 'Corner roundness', 'wbw-smart-cart' ); ?></span>
									<input type="range" min="0" max="30" id="wbwsc-radius" name="<?php echo $this->name( 'radius' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $o['radius'] ); ?>"> <output for="wbwsc-radius"><?php echo esc_html( $o['radius'] ); ?></output>px
								</div>
							</div>
						</div>
						<?php $this->preview( $o ); ?>
					</div>
				</section>

				<section class="wbwsc-panel" data-panel="text">
					<table class="form-table" role="presentation">
						<?php
						$this->text( $o, 'label_cart', __( 'Add to cart', 'wbw-smart-cart' ), 'label_cart' );
						$this->text( $o, 'label_buy', __( 'Buy now', 'wbw-smart-cart' ), 'label_buy' );
						$this->text( $o, 'label_added', __( 'After adding', 'wbw-smart-cart' ), 'label_added' );
						$this->text( $o, 'label_select', __( 'Variable products (shop pages)', 'wbw-smart-cart' ) );
						$this->text( $o, 'label_view', __( 'Grouped / other products (shop pages)', 'wbw-smart-cart' ) );
						?>
					</table>
					<p class="description"><?php esc_html_e( 'Tip: write the text in your own language, e.g. “কার্টে যোগ করুন” and “এখনই কিনুন”.', 'wbw-smart-cart' ); ?></p>
				</section>

				<section class="wbwsc-panel" data-panel="how-to">
					<?php $this->how_to(); ?>
				</section>

				<div class="wbwsc-save"><?php submit_button( __( 'Save changes', 'wbw-smart-cart' ), 'primary large', 'submit', false ); ?></div>
			</form>
		</div>
		<?php
	}

	private function how_to() {
		$tutorial = 'https://webbuilderwordpress.com/wbw-smart-cart-plugin/';
		?>
		<div class="wbwsc-howto">
			<div class="wbwsc-steps">
				<div class="wbwsc-step"><b>1</b><h4><?php esc_html_e( 'Activate your free key', 'wbw-smart-cart' ); ?></h4><p><?php esc_html_e( 'Click “Get free key”, enter your site address and email, copy the key and paste it in Settings → WBW Licenses → Save & check. Renew free once a month with one click.', 'wbw-smart-cart' ); ?></p></div>
				<div class="wbwsc-step"><b>2</b><h4><?php esc_html_e( 'Pick your colours', 'wbw-smart-cart' ); ?></h4><p><?php esc_html_e( 'Open “Colours & Style”. Choose a preset or set your own colour for the − and + buttons, the Add to Cart and the Buy Now button. The live preview shows the result instantly.', 'wbw-smart-cart' ); ?></p></div>
				<div class="wbwsc-step"><b>3</b><h4><?php esc_html_e( 'Write your button text', 'wbw-smart-cart' ); ?></h4><p><?php esc_html_e( 'Change “Add to cart”, “Buy now” and “Added” to any words or language you like.', 'wbw-smart-cart' ); ?></p></div>
				<div class="wbwsc-step"><b>4</b><h4><?php esc_html_e( 'Save & clear cache', 'wbw-smart-cart' ); ?></h4><p><?php esc_html_e( 'Click Save changes, then clear any page cache / CDN / Elementor CSS cache and open your shop.', 'wbw-smart-cart' ); ?></p></div>
			</div>

			<h3><?php esc_html_e( 'Features', 'wbw-smart-cart' ); ?></h3>
			<ul class="wbwsc-feat">
				<li><?php esc_html_e( 'Works on shop, category, tag, search, related, up-sell, cross-sell and single product pages', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Works with WooCommerce blocks, Elementor and most themes', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Separate colours for the − and + buttons, their icons, the number and the box', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Gradient or solid Add to Cart and Buy Now buttons with your own text colour', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Buy Now goes straight to Checkout (or Cart)', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'AJAX add to cart with animations, stock and min/max checks', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Hides duplicate buttons from the theme or other plugins', 'wbw-smart-cart' ); ?></li>
				<li><?php esc_html_e( 'Own button text in any language, keyboard and screen-reader friendly', 'wbw-smart-cart' ); ?></li>
			</ul>

			<h3><?php esc_html_e( 'Questions', 'wbw-smart-cart' ); ?></h3>
			<p><strong><?php esc_html_e( 'I still see my theme’s buttons.', 'wbw-smart-cart' ); ?></strong> <?php esc_html_e( 'Check that the free key is active, then clear your cache. If one area must keep its own buttons, add its CSS selector under General → “Leave these areas alone”.', 'wbw-smart-cart' ); ?></p>
			<p><strong><?php esc_html_e( 'What if the key expires?', 'wbw-smart-cart' ); ?></strong> <?php esc_html_e( 'You get a reminder 5 days before. If you do not get a new key in time, WBW Smart Cart is disabled automatically and your store shows its normal WooCommerce buttons until you add a new key.', 'wbw-smart-cart' ); ?></p>
			<p><a class="button button-hero" href="<?php echo esc_url( $tutorial ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-smart-cart' ); ?></a></p>
		</div>
		<?php
	}
}
