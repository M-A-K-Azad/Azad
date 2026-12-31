<?php
/**
 * Settings → Mortgage Calculator (or Properties → Mortgage Calculator): defaults, money, property pages, texts and How to Use.
 *
 * @package WBWMortgageCalculator
 */

defined( 'ABSPATH' ) || exit;

class WBWMC_Settings {

	const PAGE = 'wbwmc-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 24 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Mortgage and EMI Calculator', 'wbw-mortgage-calculator' ), __( 'Mortgage Calculator', 'wbw-mortgage-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Mortgage and EMI Calculator', 'wbw-mortgage-calculator' ), __( 'Mortgage Calculator', 'wbw-mortgage-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-mortgage-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwmc_group', WBWMC_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWMC_Core::defaults();
		$hex = static function ( $v, $def ) {
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : $def;
		};
		$max_y = max( 5, min( 40, (int) ( $in['max_years'] ?? 35 ) ) );
		$max_r = max( 5, min( 40, (float) ( $in['max_rate'] ?? 20 ) ) );
		return array(
			'title'      => sanitize_text_field( $in['title'] ?? $d['title'] ),
			'price'      => max( 0, (float) ( $in['price'] ?? $d['price'] ) ),
			'down'       => max( 0, min( 100, (float) ( $in['down'] ?? $d['down'] ) ) ),
			'rate'       => max( 0, min( $max_r, (float) ( $in['rate'] ?? $d['rate'] ) ) ),
			'years'      => max( 1, min( $max_y, (int) ( $in['years'] ?? $d['years'] ) ) ),
			'max_years'  => $max_y,
			'max_rate'   => $max_r,
			'currency'   => mb_substr( sanitize_text_field( $in['currency'] ?? '' ), 0, 6 ),
			'cur_pos'    => in_array( $in['cur_pos'] ?? '', array( 'before', 'after' ), true ) ? $in['cur_pos'] : '',
			'grouping'   => in_array( $in['grouping'] ?? '', array( 'auto', 'western', 'indian' ), true ) ? $in['grouping'] : 'auto',
			'extras'     => empty( $in['extras'] ) ? 0 : 1,
			'schedule'   => empty( $in['schedule'] ) ? 0 : 1,
			'on_details' => empty( $in['on_details'] ) ? 0 : 1,
			'rent_too'   => empty( $in['rent_too'] ) ? 0 : 1,
			'cta_text'   => sanitize_text_field( $in['cta_text'] ?? '' ),
			'cta_url'    => esc_url_raw( (string) ( $in['cta_url'] ?? '' ) ),
			'disclaimer' => sanitize_text_field( $in['disclaimer'] ?? $d['disclaimer'] ),
			'accent'     => $hex( $in['accent'] ?? '', '' ),
			'interest_c' => $hex( $in['interest_c'] ?? '', $d['interest_c'] ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWMC_URL . 'assets/wbwre-admin.css', array(), WBWMC_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWMC_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWMC_VERSION, true );
		WBWMC_Core::register_assets();
		wp_enqueue_style( 'wbwmc' );
		wp_enqueue_script( 'wbwmc' );
	}

	private static function hero( $lic ) {
		$title = __( 'WBW Mortgage and EMI Calculator', 'wbw-mortgage-calculator' );
		$tag   = __( 'Show buyers what they would pay each month: EMI, total interest and a year-by-year schedule.', 'wbw-mortgage-calculator' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWMC_VERSION, WBWMC_SLUG, $lic );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWMC_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div><div class="wbwre-hero-l"><span class="wbwre-pill">● ' . esc_html( $lic ? __( 'Free key active', 'wbw-mortgage-calculator' ) : __( 'Not activated', 'wbw-mortgage-calculator' ) ) . '</span></div></div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWMC_Core::options();
		$n = WBWMC_Core::OPTION;
		$m = WBWMC_Core::money();
		echo '<div class="wrap wbwre-admin">';
		self::hero( wbwmc_licensed() );
		$f = static function ( $key, $label, $attrs = '', $desc = '' ) use ( $o, $n ) {
			echo '<tr><th><label for="wbwmc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input id="wbwmc_' . esc_attr( $key ) . '" name="' . esc_attr( $n . '[' . $key . ']' ) . '" value="' . esc_attr( (string) $o[ $key ] ) . '" ' . $attrs . '>' . ( $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#defaults" class="is-active"><?php esc_html_e( 'Starting values', 'wbw-mortgage-calculator' ); ?></a>
			<a href="#money"><?php esc_html_e( 'Currency', 'wbw-mortgage-calculator' ); ?></a>
			<a href="#display"><?php esc_html_e( 'Display', 'wbw-mortgage-calculator' ); ?></a>
			<a href="#preview"><?php esc_html_e( 'Preview', 'wbw-mortgage-calculator' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-mortgage-calculator' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwmc_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="defaults">
				<p><?php esc_html_e( 'The numbers visitors see first. On property pages the price is filled in from the property.', 'wbw-mortgage-calculator' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					$f( 'price', __( 'Property price', 'wbw-mortgage-calculator' ), 'type="number" min="0" step="any" class="regular-text"' );
					$f( 'down', __( 'Down payment (%)', 'wbw-mortgage-calculator' ), 'type="number" min="0" max="100" step="0.5" class="small-text"' );
					$f( 'rate', __( 'Interest rate (% per year)', 'wbw-mortgage-calculator' ), 'type="number" min="0" max="40" step="0.05" class="small-text"', __( 'Use a typical home loan rate in your country.', 'wbw-mortgage-calculator' ) );
					$f( 'years', __( 'Loan term (years)', 'wbw-mortgage-calculator' ), 'type="number" min="1" max="40" class="small-text"' );
					$f( 'max_years', __( 'Longest loan term on the slider', 'wbw-mortgage-calculator' ), 'type="number" min="5" max="40" class="small-text"' );
					$f( 'max_rate', __( 'Highest rate on the slider (%)', 'wbw-mortgage-calculator' ), 'type="number" min="5" max="40" class="small-text"' );
					?>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="money">
				<table class="form-table" role="presentation">
					<?php $f( 'currency', __( 'Currency symbol', 'wbw-mortgage-calculator' ), 'type="text" class="small-text" placeholder="' . esc_attr( $m['cur'] ) . '"', __( 'Empty = the currency from WBW Property Manager (or $ without it).', 'wbw-mortgage-calculator' ) ); ?>
					<tr><th><label for="wbwmc_pos"><?php esc_html_e( 'Symbol position', 'wbw-mortgage-calculator' ); ?></label></th><td><select id="wbwmc_pos" name="<?php echo esc_attr( $n ); ?>[cur_pos]"><option value=""><?php esc_html_e( 'Same as Property Manager', 'wbw-mortgage-calculator' ); ?></option><option value="before" <?php selected( $o['cur_pos'], 'before' ); ?>><?php esc_html_e( 'Before the amount (৳ 50,000)', 'wbw-mortgage-calculator' ); ?></option><option value="after" <?php selected( $o['cur_pos'], 'after' ); ?>><?php esc_html_e( 'After the amount (50,000 €)', 'wbw-mortgage-calculator' ); ?></option></select></td></tr>
					<tr><th><label for="wbwmc_grp"><?php esc_html_e( 'Digit grouping', 'wbw-mortgage-calculator' ); ?></label></th><td><select id="wbwmc_grp" name="<?php echo esc_attr( $n ); ?>[grouping]"><option value="auto" <?php selected( $o['grouping'], 'auto' ); ?>><?php esc_html_e( 'Automatic (Lakh / Crore for ৳ and ₹)', 'wbw-mortgage-calculator' ); ?></option><option value="indian" <?php selected( $o['grouping'], 'indian' ); ?>>1,00,00,000 (Lakh / Crore)</option><option value="western" <?php selected( $o['grouping'], 'western' ); ?>>10,000,000 (Million)</option></select></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="display">
				<table class="form-table" role="presentation">
					<?php $f( 'title', __( 'Heading', 'wbw-mortgage-calculator' ), 'type="text" class="regular-text"' ); ?>
					<tr><th><?php esc_html_e( 'Show', 'wbw-mortgage-calculator' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[schedule]" value="1" <?php checked( $o['schedule'], 1 ); ?>> <?php esc_html_e( 'Yearly schedule (principal, interest, balance)', 'wbw-mortgage-calculator' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[extras]" value="1" <?php checked( $o['extras'], 1 ); ?>> <?php esc_html_e( 'Optional property tax, insurance and service charge fields', 'wbw-mortgage-calculator' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Property pages', 'wbw-mortgage-calculator' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_details]" value="1" <?php checked( $o['on_details'], 1 ); ?>> <?php esc_html_e( 'Add the calculator to WBW property pages that have a price, with the price filled in', 'wbw-mortgage-calculator' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[rent_too]" value="1" <?php checked( $o['rent_too'], 1 ); ?>> <?php esc_html_e( 'Also on properties for rent or lease', 'wbw-mortgage-calculator' ); ?></label>
					</td></tr>
					<?php
					$f( 'cta_text', __( 'Button text (optional)', 'wbw-mortgage-calculator' ), 'type="text" class="regular-text" placeholder="' . esc_attr__( 'Talk to a loan advisor', 'wbw-mortgage-calculator' ) . '"' );
					$f( 'cta_url', __( 'Button link', 'wbw-mortgage-calculator' ), 'type="url" class="large-text" placeholder="https://"', __( 'For example your contact page or a partner bank. The button shows when both are filled in.', 'wbw-mortgage-calculator' ) );
					$f( 'disclaimer', __( 'Small print', 'wbw-mortgage-calculator' ), 'type="text" class="large-text"' );
					?>
					<tr><th><?php esc_html_e( 'Colours', 'wbw-mortgage-calculator' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"> <input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[interest_c]" value="<?php echo esc_attr( $o['interest_c'] ); ?>"><p class="description"><?php esc_html_e( 'Main colour (empty = Property Manager accent) and the interest colour in the chart.', 'wbw-mortgage-calculator' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-mortgage-calculator' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="preview"><p><?php esc_html_e( 'This is how the calculator looks with your saved settings. Try it!', 'wbw-mortgage-calculator' ); ?></p><?php echo WBWMC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Set starting values', 'wbw-mortgage-calculator' ); ?></h4><p><?php esc_html_e( 'Typical price, down payment, rate and term for your market.', 'wbw-mortgage-calculator' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add it to a page', 'wbw-mortgage-calculator' ); ?></h4><p><?php esc_html_e( 'Add the "WBW Mortgage Calculator" block or paste [wbw_mortgage_calculator].', 'wbw-mortgage-calculator' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Property pages', 'wbw-mortgage-calculator' ); ?></h4><p><?php esc_html_e( 'With WBW Property Manager, every property for sale gets the calculator with its own price.', 'wbw-mortgage-calculator' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode examples', 'wbw-mortgage-calculator' ); ?></h3>
			<div class="wbwre-sc">[wbw_mortgage_calculator]
[wbw_mortgage_calculator price="12000000" down="25" rate="8.5" years="15"]
[wbw_mortgage_calculator property="123" compact="yes" title="What would I pay?"]
[wbw_emi_calculator extras="no" schedule="no"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-mortgage-calculator' ); ?></th><th><?php esc_html_e( 'Values', 'wbw-mortgage-calculator' ); ?></th></tr>
				<tr><td><code>price</code></td><td><?php esc_html_e( 'Starting property price', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>down</code></td><td><?php esc_html_e( 'Down payment in % of the price', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>rate</code>, <code>years</code></td><td><?php esc_html_e( 'Interest rate per year and loan term', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>property</code></td><td><?php esc_html_e( 'A WBW property ID – uses its price', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>compact</code></td><td><?php esc_html_e( 'yes = no card frame, for sidebars and property pages', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>extras</code>, <code>schedule</code></td><td><?php esc_html_e( 'yes or no – override the settings', 'wbw-mortgage-calculator' ); ?></td></tr>
				<tr><td><code>title</code></td><td><?php esc_html_e( 'Heading, or none', 'wbw-mortgage-calculator' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'How the installment is worked out', 'wbw-mortgage-calculator' ); ?></h3>
			<p><?php esc_html_e( 'Standard reducing-balance EMI: EMI = P × r × (1 + r)^n ÷ ((1 + r)^n − 1), where P is the loan amount (price minus down payment), r is the yearly rate ÷ 12 ÷ 100 and n is the number of months. Taxes, insurance and service charges are added on top when visitors fill them in.', 'wbw-mortgage-calculator' ); ?></p>
			<h3><?php esc_html_e( 'What you get', 'wbw-mortgage-calculator' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Price, down payment (amount or %), rate and term with sliders', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Monthly installment, loan amount, total interest and total payment', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Principal vs interest donut chart', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Year-by-year schedule with bars', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Optional taxes, insurance and service charge', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Lakh / Crore or Million number style', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Automatic calculator on property pages with the price filled in', 'wbw-mortgage-calculator' ); ?></li>
				<li><?php esc_html_e( 'Optional button to your loan advisor or partner bank', 'wbw-mortgage-calculator' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-mortgage-calculator-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-mortgage-calculator' ); ?></a></p>
		</div>
		<?php
	}
}
