<?php
/**
 * WooCommerce → Product Compare.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Settings {

	const PAGE  = 'wbwpc-settings';
	const GROUP = 'wbwpc_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpc_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwpc_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwpc_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPC_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Product Compare', 'wbw-product-compare' ), __( 'Product Compare', 'wbw-product-compare' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-product-compare' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWPC_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWPC_Options', 'sanitize' ) ) );
		register_setting( self::GROUP, WBWPC_Fields::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWPC_Fields', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwpc-admin', WBWPC_URL . 'assets/admin.css', array(), WBWPC_VERSION );
		wp_enqueue_style( 'wbwpc', WBWPC_URL . 'assets/compare.css', array(), WBWPC_VERSION );
		wp_add_inline_style( 'wbwpc', WBWPC_Options::css() );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwpc-admin', WBWPC_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), WBWPC_VERSION, true );
		wp_localize_script(
			'wbwpc-admin',
			'WBWPC_ADMIN',
			array(
				'icons' => WBWPC_Buttons::icons(),
				'reset' => __( 'Put all settings and the list of rows back to their original values? The values on your products are kept.', 'wbw-product-compare' ),
				'gone'  => __( 'Take this row out of the comparison? The values on your products are kept.', 'wbw-product-compare' ),
			)
		);
	}

	/* ------------------------------------------------------------ tools */

	public static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-product-compare' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function back( $note, $tab = 'advanced' ) {
		wp_safe_redirect( self::url( array( 'wbwpc_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwpc_reset' );
		delete_option( WBWPC_Options::OPTION );
		delete_option( WBWPC_Fields::OPTION );
		self::back( 'reset' );
	}

	public static function export() {
		self::check( 'wbwpc_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-product-compare-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWPC_SLUG, 'version' => WBWPC_VERSION, 'options' => WBWPC_Options::all(), 'fields' => self::rows() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwpc_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWPC_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWPC_Options::OPTION, WBWPC_Options::sanitize( $data['options'] + WBWPC_Options::all() ) );
		if ( isset( $data['fields'] ) && is_array( $data['fields'] ) ) {
			update_option( WBWPC_Fields::OPTION, WBWPC_Fields::sanitize( $data['fields'] ) );
		}
		self::back( 'imported' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'general'  => __( 'General', 'wbw-product-compare' ),
			'button'   => __( 'Compare button', 'wbw-product-compare' ),
			'table'    => __( 'Comparison table', 'wbw-product-compare' ),
			'fields'   => __( 'Fields', 'wbw-product-compare' ),
			'mobile'   => __( 'Mobile', 'wbw-product-compare' ),
			'rules'    => __( 'Display rules', 'wbw-product-compare' ),
			'advanced' => __( 'Advanced', 'wbw-product-compare' ),
			'how-to'   => __( 'How to Use', 'wbw-product-compare' ),
		);
	}

	private static function field( $key, $f, $now ) {
		$name  = WBWPC_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwpc_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '"' . ( isset( $extra['var'] ) ? ' data-var="' . esc_attr( $extra['var'] ) . '" data-unit="' . esc_attr( isset( $extra['unit'] ) ? $extra['unit'] : '' ) . '"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwpc-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		$html = '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[3] ) . '</label></th><td>';
		if ( 'select' === $f[1] ) {
			$html .= '<select' . $data . '>';
			foreach ( $extra['choices'] as $v => $label ) {
				$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select>';
		} elseif ( 'number' === $f[1] ) {
			$html .= '<input type="number" class="small-text" min="' . (int) $extra['min'] . '" max="' . (int) $extra['max'] . '" value="' . (int) $now . '"' . $data . '>';
		} elseif ( 'color' === $f[1] ) {
			$html .= '<input type="text" class="wbwpc-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} elseif ( 'text' === $f[1] ) {
			$html .= '<input type="text" class="regular-text" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( $extra['hint'] ) . '"' . $data . '>';
		} else {
			$html .= '<textarea class="large-text code" rows="6"' . ( current_user_can( 'manage_options' ) ? '' : ' readonly' ) . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWPC_Options::all();
		$note  = isset( $_GET['wbwpc_note'] ) ? sanitize_key( $_GET['wbwpc_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-product-compare' ) ),
			'imported' => array( 'success', __( 'The settings were imported.', 'wbw-product-compare' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Product Compare. Nothing was changed.', 'wbw-product-compare' ) ),
		);
		?>
		<div class="wrap wbwpc-admin">
			<hr class="wp-header-end">
			<div class="wbwpc-hero">
				<div class="wbwpc-logo">WBW</div>
				<div class="wbwpc-hero-t">
					<h1><?php esc_html_e( 'WBW Product Compare', 'wbw-product-compare' ); ?> <span class="wbwpc-ver">v<?php echo esc_html( WBWPC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Shoppers see products side by side and find the right one.', 'wbw-product-compare' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwpc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-product-compare' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwpc-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-product-compare' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwpc-body">
				<div class="wbwpc-col">
					<form method="post" action="options.php" id="wbwpc-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							if ( 'fields' === $tab ) {
								echo '<section data-panel="fields">';
								self::fields();
								echo '</section>';
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation">';
							foreach ( WBWPC_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwpc-save"><?php submit_button( __( 'Save changes', 'wbw-product-compare' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwpc-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-product-compare' ); ?></h2>
						<p><?php esc_html_e( 'All settings and the list of rows as one file, for example for another store.', 'wbw-product-compare' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwpc_export"><?php wp_nonce_field( 'wbwpc_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-product-compare' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwpc_import"><?php wp_nonce_field( 'wbwpc_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-product-compare' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-product-compare' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-product-compare' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwpc-reset"><input type="hidden" name="action" value="wbwpc_reset"><?php wp_nonce_field( 'wbwpc_reset' ); ?><button class="button"><?php esc_html_e( 'Reset all settings', 'wbw-product-compare' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwpc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-product-compare' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-product-compare' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-product-compare' ); ?></p>
					<?php self::preview(); ?>
				</aside>
			</div>
		</div>
		<?php
	}

	/** The rows as they are saved and exported. */
	private static function rows() {
		return array_values(
			array_map(
				static function ( $f ) {
					return array( 'id' => $f['id'], 'on' => $f['on'], 'label' => $f['label'], 'key' => $f['key'] );
				},
				WBWPC_Fields::all()
			)
		);
	}

	private static function row( $f ) {
		$own  = 0 === strpos( $f['id'], 'own' );
		$kind = $own ? __( 'Your own field', 'wbw-product-compare' ) : ( 0 === strpos( $f['id'], 'attr:' ) ? __( 'Attribute', 'wbw-product-compare' ) : __( 'WooCommerce', 'wbw-product-compare' ) );
		return '<li data-id="' . esc_attr( $f['id'] ) . '"><span class="wbwpc-grip" aria-hidden="true">⠿</span>'
			. '<label class="wbwpc-on"><input type="checkbox" data-f="on"' . checked( $f['on'], 1, false ) . '> <span>' . esc_html( $f['name'] ) . '</span> <small>' . esc_html( $kind ) . '</small></label>'
			/* translators: %s: row of the comparison */
			. '<input type="text" data-f="label" maxlength="80" value="' . esc_attr( $f['label'] ) . '" placeholder="' . esc_attr( $f['name'] ) . '" aria-label="' . esc_attr( sprintf( __( 'Name of the row %s', 'wbw-product-compare' ), $f['name'] ) ) . '">'
			. ( $own ? '<input type="text" data-f="key" maxlength="200" value="' . esc_attr( $f['key'] ) . '" placeholder="' . esc_attr__( 'Existing field (optional)', 'wbw-product-compare' ) . '" aria-label="' . esc_attr__( 'Name of an existing custom field', 'wbw-product-compare' ) . '">' : '' )
			. '<span class="wbwpc-moves"><button type="button" class="button-link" data-move="-1" aria-label="' . esc_attr__( 'Move up', 'wbw-product-compare' ) . '">↑</button><button type="button" class="button-link" data-move="1" aria-label="' . esc_attr__( 'Move down', 'wbw-product-compare' ) . '">↓</button>'
			. ( $own ? '<button type="button" class="button-link" data-gone aria-label="' . esc_attr__( 'Delete', 'wbw-product-compare' ) . '">×</button>' : '' ) . '</span></li>';
	}

	private static function fields() {
		echo '<p>' . esc_html__( 'Tick the rows of the comparison and drag them into the order you want. A name you write here is shown instead of the original one. Rows that no product fills are left out.', 'wbw-product-compare' ) . '</p>';
		echo '<input type="hidden" name="' . esc_attr( WBWPC_Fields::OPTION ) . '" id="wbwpc-rows" value="' . esc_attr( wp_json_encode( self::rows() ) ) . '"><ul class="wbwpc-rows">';
		foreach ( WBWPC_Fields::all() as $f ) {
			echo self::row( $f ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		}
		echo '</ul><template id="wbwpc-new">' . self::row( array( 'id' => 'own', 'on' => 1, 'label' => '', 'name' => __( 'New row', 'wbw-product-compare' ), 'key' => '' ) ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><button type="button" class="button" id="wbwpc-add">' . esc_html__( 'Add your own row', 'wbw-product-compare' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'Fill in your own rows on each product, under Product data → Compare. If your products already have the value in a custom field, for example from another plugin, write the name of that field in the second box.', 'wbw-product-compare' ) . '</p>';
	}

	/** The real button and the real table with example content, so the preview looks like the store. */
	private static function preview() {
		$o    = WBWPC_Options::all();
		$over = in_array( $o['loop_place'], array( 'left', 'right' ), true );
		$pics = array(
			'<svg class="wbwpc-img" viewBox="0 0 100 100"><path d="M34 26 45 22q5 6 10 0l11 4 14 12-8 9-7-5v36H35V42l-7 5-8-9z"/></svg>',
			'<svg class="wbwpc-img" viewBox="0 0 100 100"><path d="M34 26 45 22q5 6 10 0l11 4 18 34-9 5-10-17v30H35V48L25 65l-9-5z"/></svg>',
		);
		echo '<div data-show="button"><div class="wbwpc-demo"><div class="wbwpc-demo-pic">' . $pics[0] . '</div><p><strong>' . esc_html__( 'Everyday T-shirt', 'wbw-product-compare' ) . '</strong><br>' . wp_kses_post( wc_price( 24 ) ) . '</p><span class="button wbwpc-b">' . esc_html__( 'Add to cart', 'wbw-product-compare' ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed drawings.
			. WBWPC_Buttons::button( null, $o['loop_style'], 'wbwpc-loop wbwpc-p-' . ( $over ? $o['loop_place'] : 'after' ) ) . '</div><p><button type="button" class="button" id="wbwpc-try">' . esc_html__( 'Show it after a click', 'wbw-product-compare' ) . '</button></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		$heads = array(
			array( 'k' => '1', 'name' => __( 'Everyday T-shirt', 'wbw-product-compare' ), 'url' => '#', 'img' => $pics[0], 'more' => array() ),
			array( 'k' => '2', 'name' => __( 'Long-sleeve shirt', 'wbw-product-compare' ), 'url' => '#', 'img' => $pics[1], 'more' => array() ),
		);
		$line  = static function ( $id, $label, $a, $b, $same = false ) {
			return array( 'id' => $id, 'label' => $label, 'cells' => array( $a, $b ), 'same' => $same, 'tint' => ! $same && 'cart' !== $id );
		};
		$cart  = '<span class="button wbwpc-b">' . esc_html__( 'Add to cart', 'wbw-product-compare' ) . '</span>';
		$low   = '<span class="wbwpc-low"' . ( 'none' === $o['prices'] ? ' hidden' : '' ) . '>' . esc_html__( 'Lowest price', 'wbw-product-compare' ) . '</span>';
		$high  = '<span class="wbwpc-high"' . ( 'both' === $o['prices'] ? '' : ' hidden' ) . '>' . esc_html__( 'Highest price', 'wbw-product-compare' ) . '</span>';
		$rows  = array(
			$line( 'cart', __( 'Add to cart', 'wbw-product-compare' ), $cart, $cart ),
			$line( 'price', __( 'Price', 'wbw-product-compare' ), wc_price( 24 ) . $low, wc_price( 32 ) . $high ),
			$line( 'fabric', __( 'Fabric', 'wbw-product-compare' ), esc_html__( 'Cotton', 'wbw-product-compare' ), esc_html__( 'Linen', 'wbw-product-compare' ) ),
			$line( 'stock', __( 'Stock', 'wbw-product-compare' ), esc_html__( 'In stock', 'wbw-product-compare' ), esc_html__( 'In stock', 'wbw-product-compare' ), true ),
			$line( 'sku', __( 'Washable', 'wbw-product-compare' ), esc_html__( '40 °C', 'wbw-product-compare' ), esc_html__( '30 °C', 'wbw-product-compare' ) ),
		);
		echo '<div data-show="table" inert><div class="wbwpc-stage">';
		foreach ( array_keys( WBWPC_Options::layouts() ) as $layout ) {
			echo '<div class="wbwpc-page" data-layout="' . esc_attr( $layout ) . '"' . ( $layout === $o['layout'] ? '' : ' hidden' ) . '>' . WBWPC_Table::render( $heads, $rows, 'own', $layout ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().
		}
		echo '</div></div>';
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Look at your shop', 'wbw-product-compare' ), __( 'Each product now has a “Compare” button. Click it on two products, then on Compare in the bar at the bottom.', 'wbw-product-compare' ) ),
			array( __( 'Choose the rows', 'wbw-product-compare' ), __( 'On the Fields tab, tick what the table shows and drag it into order. Add your own rows, such as “Warranty”.', 'wbw-product-compare' ) ),
			array( __( 'Fill in your own rows', 'wbw-product-compare' ), __( 'Edit a product and open Product data → Compare.', 'wbw-product-compare' ) ),
			array( __( 'Choose the look', 'wbw-product-compare' ), __( 'The Compare button, Comparison table and Mobile tabs set the layout, colours and sizes. The preview changes at once.', 'wbw-product-compare' ) ),
			array( __( 'Make rules', 'wbw-product-compare' ), __( 'On the Display rules tab, choose the pages, or allow only products of the same main category. Edit a product category to hide the button or to choose its attributes.', 'wbw-product-compare' ) ),
			array( __( 'Renew your key', 'wbw-product-compare' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the buttons and the comparison are off; everything you set is kept.', 'wbw-product-compare' ) ),
		);
		echo '<ol class="wbwpc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		$page = WBWPC_Options::page_url();
		if ( $page ) {
			echo '</ol><p><a class="button" href="' . esc_url( $page ) . '">' . esc_html__( 'Open the comparison page', 'wbw-product-compare' ) . '</a></p>';
		} else {
			echo '</ol><p><strong>' . esc_html__( 'The comparison page is missing or not published.', 'wbw-product-compare' ) . '</strong> ' . esc_html__( 'Shoppers use the popup, but cannot share a comparison.', 'wbw-product-compare' ) . '</p>';
		}
		echo '<h2>' . esc_html__( 'Shortcodes', 'wbw-product-compare' ) . '</h2>';
		foreach ( array(
			'[wbw_product_compare]'                             => __( 'The comparison of the visitor. It is on the page “Compare products” already.', 'wbw-product-compare' ),
			'[wbw_product_compare ids="12,15,18" layout="cards"]' => __( 'A table with products that you choose, for example in a blog post. The layouts are columns, rows and cards.', 'wbw-product-compare' ),
			'[wbw_product_compare_button id="12" style="both"]' => __( 'The button for the product with this number. Without id it uses the product of the page or card. Styles: icon, both, text.', 'wbw-product-compare' ),
			'[wbw_product_compare_count text="Compare"]'        => __( 'The number of chosen products, for example in your header.', 'wbw-product-compare' ),
		) as $code => $text ) {
			echo '<p>' . esc_html( $text ) . '</p><pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<p>' . esc_html__( 'In Elementor, use the widgets WBW Compare Table, WBW Compare Button and WBW Compare Counter.', 'wbw-product-compare' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-product-compare-plugin/">' . esc_html__( 'Full tutorial', 'wbw-product-compare' ) . '</a></p>';
	}
}
