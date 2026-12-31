<?php
/**
 * Properties → Investment Calculator (or Settings → Investment Calculator): starting values, costs, currency, display, preview and How to Use.
 *
 * @package WBWInvestmentCalculator
 */

defined( 'ABSPATH' ) || exit;

class WBWIC_Settings {

	const PAGE = 'wbwic-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWIC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		$t = __( 'WBW Property Investment Calculator', 'wbw-investment-calculator' );
		$m = __( 'Investment Calculator', 'wbw-investment-calculator' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, $m, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, $m, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-investment-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwic_group', WBWIC_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWIC_Core::defaults();
		$hex   = static function ( $v, $def ) {
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : $def;
		};
		$range = static function ( $k, $min, $max ) use ( $in, $d ) {
			return max( $min, min( $max, (float) ( $in[ $k ] ?? $d[ $k ] ) ) );
		};
		return array(
			'title'      => sanitize_text_field( $in['title'] ?? $d['title'] ),
			'price'      => max( 0, (float) ( $in['price'] ?? $d['price'] ) ),
			'down'       => $range( 'down', 0, 100 ),
			'closing'    => $range( 'closing', 0, 15 ),
			'loan'       => empty( $in['loan'] ) ? 0 : 1,
			'rate'       => $range( 'rate', 0, 25 ),
			'years'      => (int) $range( 'years', 1, 35 ),
			'rent_pct'   => $range( 'rent_pct', 0, 5 ),
			'vacancy'    => $range( 'vacancy', 0, 50 ),
			'opex_pct'   => $range( 'opex_pct', 0, 10 ),
			'maint'      => $range( 'maint', 0, 30 ),
			'mgmt'       => $range( 'mgmt', 0, 30 ),
			'appr'       => $range( 'appr', 0, 20 ),
			'rentg'      => $range( 'rentg', 0, 20 ),
			'hold'       => (int) $range( 'hold', 1, 30 ),
			'currency'   => mb_substr( sanitize_text_field( $in['currency'] ?? '' ), 0, 6 ),
			'cur_pos'    => in_array( $in['cur_pos'] ?? '', array( 'before', 'after' ), true ) ? $in['cur_pos'] : '',
			'grouping'   => in_array( $in['grouping'] ?? '', array( 'auto', 'western', 'indian' ), true ) ? $in['grouping'] : 'auto',
			'advanced'   => empty( $in['advanced'] ) ? 0 : 1,
			'table'      => empty( $in['table'] ) ? 0 : 1,
			'print'      => empty( $in['print'] ) ? 0 : 1,
			'on_details' => empty( $in['on_details'] ) ? 0 : 1,
			'cta_text'   => sanitize_text_field( $in['cta_text'] ?? '' ),
			'cta_url'    => esc_url_raw( (string) ( $in['cta_url'] ?? '' ) ),
			'disclaimer' => sanitize_textarea_field( $in['disclaimer'] ?? $d['disclaimer'] ),
			'accent'     => $hex( $in['accent'] ?? '', '' ),
			'second_c'   => $hex( $in['second_c'] ?? '', $d['second_c'] ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWIC_URL . 'assets/wbwre-admin.css', array(), WBWIC_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWIC_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWIC_VERSION, true );
		WBWIC_Core::register_assets();
		wp_enqueue_style( 'wbwic' );
		wp_enqueue_script( 'wbwic' );
	}

	private static function hero( $lic ) {
		$title = __( 'WBW Property Investment Calculator', 'wbw-investment-calculator' );
		$tag   = __( 'Show investors the rental yield, monthly cash flow, return on their cash and how the value grows.', 'wbw-investment-calculator' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWIC_VERSION, WBWIC_SLUG, $lic );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWIC_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div><div class="wbwre-hero-l"><span class="wbwre-pill">● ' . esc_html( $lic ? __( 'Free key active', 'wbw-investment-calculator' ) : __( 'Not activated', 'wbw-investment-calculator' ) ) . '</span></div></div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWIC_Core::options();
		$n = WBWIC_Core::OPTION;
		$m = WBWIC_Core::money();
		echo '<div class="wrap wbwre-admin">';
		self::hero( wbwic_licensed() );
		$f = static function ( $key, $label, $attrs = '', $desc = '' ) use ( $o, $n ) {
			echo '<tr><th><label for="wbwic_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input id="wbwic_' . esc_attr( $key ) . '" name="' . esc_attr( $n . '[' . $key . ']' ) . '" value="' . esc_attr( (string) $o[ $key ] ) . '" ' . $attrs . '>' . ( $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		$pct = 'type="number" min="0" step="0.05" class="small-text"';
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#defaults" class="is-active"><?php esc_html_e( 'Starting values', 'wbw-investment-calculator' ); ?></a>
			<a href="#costs"><?php esc_html_e( 'Costs and growth', 'wbw-investment-calculator' ); ?></a>
			<a href="#money"><?php esc_html_e( 'Currency', 'wbw-investment-calculator' ); ?></a>
			<a href="#display"><?php esc_html_e( 'Display', 'wbw-investment-calculator' ); ?></a>
			<a href="#preview"><?php esc_html_e( 'Preview', 'wbw-investment-calculator' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-investment-calculator' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwic_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="defaults">
				<p><?php esc_html_e( 'The numbers visitors see first. Visitors can change every one of them. On property pages the price (and the rent you saved on the property) is filled in.', 'wbw-investment-calculator' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					$f( 'price', __( 'Purchase price', 'wbw-investment-calculator' ), 'type="number" min="0" step="any" class="regular-text"' );
					$f( 'rent_pct', __( 'Monthly rent guess (% of price)', 'wbw-investment-calculator' ), $pct, __( 'Used when no rent is given: 0.45 means a 1,00,00,000 home rents for 45,000 a month (5.4% gross yield).', 'wbw-investment-calculator' ) );
					?>
					<tr><th><?php esc_html_e( 'Loan', 'wbw-investment-calculator' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[loan]" value="1" <?php checked( $o['loan'], 1 ); ?>> <?php esc_html_e( 'Start with "I take a loan" ticked', 'wbw-investment-calculator' ); ?></label></td></tr>
					<?php
					$f( 'down', __( 'Down payment (%)', 'wbw-investment-calculator' ), 'type="number" min="0" max="100" step="1" class="small-text"' );
					$f( 'rate', __( 'Loan interest (% per year)', 'wbw-investment-calculator' ), $pct );
					$f( 'years', __( 'Loan term (years)', 'wbw-investment-calculator' ), 'type="number" min="1" max="35" class="small-text"' );
					$f( 'closing', __( 'Buying costs (% of price)', 'wbw-investment-calculator' ), $pct, __( 'Registration, stamp duty, legal and agent fees paid once when buying.', 'wbw-investment-calculator' ) );
					?>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="costs">
				<table class="form-table" role="presentation">
					<?php
					$f( 'vacancy', __( 'Vacancy (%)', 'wbw-investment-calculator' ), $pct, __( 'Part of the year without a tenant.', 'wbw-investment-calculator' ) );
					$f( 'opex_pct', __( 'Yearly running costs guess (% of price)', 'wbw-investment-calculator' ), $pct, __( 'Property tax, insurance and service charge, used when the property has none saved.', 'wbw-investment-calculator' ) );
					$f( 'maint', __( 'Maintenance (% of rent)', 'wbw-investment-calculator' ), $pct );
					$f( 'mgmt', __( 'Management fee (% of rent collected)', 'wbw-investment-calculator' ), $pct, __( 'Use 0 if owners manage the property themselves.', 'wbw-investment-calculator' ) );
					$f( 'appr', __( 'Value growth (% per year)', 'wbw-investment-calculator' ), $pct );
					$f( 'rentg', __( 'Rent and cost growth (% per year)', 'wbw-investment-calculator' ), $pct );
					$f( 'hold', __( 'Years kept (for the chart and total return)', 'wbw-investment-calculator' ), 'type="number" min="1" max="30" class="small-text"' );
					?>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="money">
				<table class="form-table" role="presentation">
					<?php $f( 'currency', __( 'Currency symbol', 'wbw-investment-calculator' ), 'type="text" class="small-text" placeholder="' . esc_attr( $m['cur'] ) . '"', __( 'Empty = the currency from WBW Property Manager (or $ without it).', 'wbw-investment-calculator' ) ); ?>
					<tr><th><label for="wbwic_pos"><?php esc_html_e( 'Symbol position', 'wbw-investment-calculator' ); ?></label></th><td><select id="wbwic_pos" name="<?php echo esc_attr( $n ); ?>[cur_pos]"><option value=""><?php esc_html_e( 'Same as Property Manager', 'wbw-investment-calculator' ); ?></option><option value="before" <?php selected( $o['cur_pos'], 'before' ); ?>><?php esc_html_e( 'Before the amount (৳ 50,000)', 'wbw-investment-calculator' ); ?></option><option value="after" <?php selected( $o['cur_pos'], 'after' ); ?>><?php esc_html_e( 'After the amount (50,000 €)', 'wbw-investment-calculator' ); ?></option></select></td></tr>
					<tr><th><label for="wbwic_grp"><?php esc_html_e( 'Digit grouping', 'wbw-investment-calculator' ); ?></label></th><td><select id="wbwic_grp" name="<?php echo esc_attr( $n ); ?>[grouping]"><option value="auto" <?php selected( $o['grouping'], 'auto' ); ?>><?php esc_html_e( 'Automatic (Lakh / Crore for ৳ and ₹)', 'wbw-investment-calculator' ); ?></option><option value="indian" <?php selected( $o['grouping'], 'indian' ); ?>>1,00,00,000 (Lakh / Crore)</option><option value="western" <?php selected( $o['grouping'], 'western' ); ?>>10,000,000 (Million)</option></select></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="display">
				<table class="form-table" role="presentation">
					<?php $f( 'title', __( 'Heading', 'wbw-investment-calculator' ), 'type="text" class="regular-text"' ); ?>
					<tr><th><?php esc_html_e( 'Show', 'wbw-investment-calculator' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[advanced]" value="1" <?php checked( $o['advanced'], 1 ); ?>> <?php esc_html_e( 'Growth assumptions visitors can change (value growth, rent growth, years kept)', 'wbw-investment-calculator' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[table]" value="1" <?php checked( $o['table'], 1 ); ?>> <?php esc_html_e( 'Year-by-year table', 'wbw-investment-calculator' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[print]" value="1" <?php checked( $o['print'], 1 ); ?>> <?php esc_html_e( '"Print or save as PDF" button for a one-page report', 'wbw-investment-calculator' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Property pages', 'wbw-investment-calculator' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_details]" value="1" <?php checked( $o['on_details'], 1 ); ?>> <?php esc_html_e( 'Add the calculator to WBW property pages for sale, with the price and rent filled in', 'wbw-investment-calculator' ); ?></label><p class="description"><?php esc_html_e( 'Set the expected rent and running costs in the "Investment calculator" box on the property edit screen.', 'wbw-investment-calculator' ); ?></p></td></tr>
					<?php
					$f( 'cta_text', __( 'Button text (optional)', 'wbw-investment-calculator' ), 'type="text" class="regular-text" placeholder="' . esc_attr__( 'Talk to an investment advisor', 'wbw-investment-calculator' ) . '"' );
					$f( 'cta_url', __( 'Button link', 'wbw-investment-calculator' ), 'type="url" class="large-text" placeholder="https://"', __( 'The button shows when both are filled in.', 'wbw-investment-calculator' ) );
					?>
					<tr><th><label for="wbwic_disc"><?php esc_html_e( 'Disclaimer', 'wbw-investment-calculator' ); ?></label></th><td><textarea id="wbwic_disc" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[disclaimer]"><?php echo esc_textarea( $o['disclaimer'] ); ?></textarea><p class="description"><?php esc_html_e( 'Shown under every calculator and on the printed report. Keep a clear note that results are estimates.', 'wbw-investment-calculator' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Colours', 'wbw-investment-calculator' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"> <input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[second_c]" value="<?php echo esc_attr( $o['second_c'] ); ?>"><p class="description"><?php esc_html_e( 'Main colour (empty = Property Manager accent) and the second chart colour.', 'wbw-investment-calculator' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-investment-calculator' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="preview"><p><?php esc_html_e( 'This is how the calculator looks with your saved settings. Try it!', 'wbw-investment-calculator' ); ?></p><?php echo WBWIC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Set starting values', 'wbw-investment-calculator' ); ?></h4><p><?php esc_html_e( 'Typical loan rate, vacancy, costs and growth for your market.', 'wbw-investment-calculator' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add it to a page', 'wbw-investment-calculator' ); ?></h4><p><?php esc_html_e( 'Add the "WBW Investment Calculator" block or paste [wbw_property_investment_calculator].', 'wbw-investment-calculator' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Property pages', 'wbw-investment-calculator' ); ?></h4><p><?php esc_html_e( 'Type the expected rent in the "Investment calculator" box of a property. Its page shows the calculator with price and rent filled in.', 'wbw-investment-calculator' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Visitors print a report', 'wbw-investment-calculator' ); ?></h4><p><?php esc_html_e( '"Print or save as PDF" gives a clean one-page report with the yearly table and your disclaimer.', 'wbw-investment-calculator' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode examples', 'wbw-investment-calculator' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_investment_calculator]
[wbw_property_investment_calculator price="12000000" rent="55000" down="30" rate="9"]
[wbw_property_investment_calculator property="123" compact="yes" title="Is this a good investment?"]
[wbw_investment_calculator loan="no" table="no" print="no"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-investment-calculator' ); ?></th><th><?php esc_html_e( 'Values', 'wbw-investment-calculator' ); ?></th></tr>
				<tr><td><code>price</code>, <code>rent</code></td><td><?php esc_html_e( 'Purchase price and monthly rent', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>down</code>, <code>rate</code>, <code>years</code></td><td><?php esc_html_e( 'Down payment %, loan interest % and loan term', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>loan</code></td><td><?php esc_html_e( 'no = cash purchase', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>property</code></td><td><?php esc_html_e( 'A WBW property ID – uses its price, rent and costs', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>compact</code></td><td><?php esc_html_e( 'yes = no card frame', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>table</code>, <code>print</code></td><td><?php esc_html_e( 'yes or no – override the settings', 'wbw-investment-calculator' ); ?></td></tr>
				<tr><td><code>title</code></td><td><?php esc_html_e( 'Heading, or none', 'wbw-investment-calculator' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'How the numbers are worked out', 'wbw-investment-calculator' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Gross yield = yearly rent ÷ price', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Net operating income = rent − vacancy − running costs − maintenance − management', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Net yield (cap rate) = net operating income ÷ price', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Cash flow = net operating income − loan payments', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Cash-on-cash return = first-year cash flow ÷ (down payment + buying costs)', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Break-even occupancy = share of the year the home must be let to cover all costs and the loan', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Total return = all cash flow + equity at the end − cash put in (before taxes and selling costs)', 'wbw-investment-calculator' ); ?></li>
				<li><?php esc_html_e( 'Rent and costs rise each year by the rent growth; value grows by the value growth', 'wbw-investment-calculator' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-investment-calculator-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-investment-calculator' ); ?></a></p>
		</div>
		<?php
	}
}
