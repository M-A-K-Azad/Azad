<?php
/**
 * WooCommerce → Side Cart.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Settings {

	const PAGE  = 'wbwflc-settings';
	const GROUP = 'wbwflc_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwflc_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwflc_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwflc_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFLC_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Side Cart', 'wbw-side-cart' ), __( 'Side Cart', 'wbw-side-cart' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-side-cart' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWFLC_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWFLC_Options', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwflc-admin', WBWFLC_URL . 'assets/admin.css', array(), WBWFLC_VERSION );
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwflc-admin', WBWFLC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWFLC_VERSION, true );
		wp_localize_script(
			'wbwflc-admin',
			'WBWFLC_ADMIN',
			array(
				'icons'  => WBWFLC_Front::paths(),
				'choose' => __( 'Choose an icon', 'wbw-side-cart' ),
				'use'    => __( 'Use this picture', 'wbw-side-cart' ),
				'reset'  => __( 'Put all settings back to their original values?', 'wbw-side-cart' ),
				'page'   => self::preview(),
			)
		);
	}

	/* ------------------------------------------------------------ tools */

	public static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-side-cart' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function back( $note, $tab = 'advanced' ) {
		wp_safe_redirect( self::url( array( 'wbwflc_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwflc_reset' );
		delete_option( WBWFLC_Options::OPTION );
		self::back( 'reset' );
	}

	public static function export() {
		self::check( 'wbwflc_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-side-cart-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWFLC_SLUG, 'version' => WBWFLC_VERSION, 'options' => WBWFLC_Options::all() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwflc_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWFLC_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWFLC_Options::OPTION, WBWFLC_Options::sanitize( $data['options'] + WBWFLC_Options::all() ) );
		self::back( 'imported' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'general'  => __( 'General', 'wbw-side-cart' ),
			'button'   => __( 'Cart button', 'wbw-side-cart' ),
			'design'   => __( 'Design', 'wbw-side-cart' ),
			'content'  => __( 'Content', 'wbw-side-cart' ),
			'offers'   => __( 'Free shipping and suggestions', 'wbw-side-cart' ),
			'motion'   => __( 'Animation and notice', 'wbw-side-cart' ),
			'mobile'   => __( 'Mobile', 'wbw-side-cart' ),
			'rules'    => __( 'Display rules', 'wbw-side-cart' ),
			'advanced' => __( 'Advanced', 'wbw-side-cart' ),
			'how-to'   => __( 'How to Use', 'wbw-side-cart' ),
		);
	}

	/** Ready-made designs: they only fill in the fields, so everything can still be changed. */
	private static function presets() {
		$base = array( 'c_bg' => '#ffffff', 'c_text' => '#1f2937', 'c_soft' => '#5b6472', 'c_line' => '#e5e7eb', 'c_head' => '#ffffff', 'c_head_t' => '#1f2937', 'c_btn' => '#111827', 'c_btn_t' => '#ffffff', 'c_btn2' => '#eef0f3', 'c_btn2_t' => '#1f2937', 'c_acc' => '#0f766e', 'c_fab' => '#111827', 'c_fab_t' => '#ffffff', 'c_badge' => '#0f766e', 'c_badge_t' => '#ffffff', 'c_goal' => '#0f766e', 'c_goal_bg' => '#e5e7eb', 'layout' => 'panel', 'items' => 'list', 'stepper' => 'joined', 'btns' => 'stack', 'radius' => 0, 'bradius' => 8, 'width' => 430 );
		return array(
			array( __( 'Clear', 'wbw-side-cart' ), $base ),
			array( __( 'Night', 'wbw-side-cart' ), array( 'c_bg' => '#111827', 'c_text' => '#f3f4f6', 'c_soft' => '#b6bdc9', 'c_line' => '#374151', 'c_head' => '#0b1220', 'c_head_t' => '#ffffff', 'c_btn' => '#2dd4bf', 'c_btn_t' => '#06231f', 'c_btn2' => '#374151', 'c_btn2_t' => '#ffffff', 'c_acc' => '#5eead4', 'c_fab' => '#0b1220', 'c_badge' => '#2dd4bf', 'c_badge_t' => '#06231f', 'c_goal' => '#2dd4bf', 'c_goal_bg' => '#374151' ) + $base ),
			array( __( 'Cards', 'wbw-side-cart' ), array( 'c_head' => '#1d4ed8', 'c_head_t' => '#ffffff', 'c_btn' => '#1d4ed8', 'c_acc' => '#1d4ed8', 'c_fab' => '#1d4ed8', 'c_badge' => '#facc15', 'c_badge_t' => '#1f2937', 'c_goal' => '#1d4ed8', 'c_line' => '#dbe1ea', 'c_btn2' => '#e6edfb', 'c_btn2_t' => '#1e3a8a', 'items' => 'cards', 'stepper' => 'round', 'radius' => 18, 'bradius' => 12 ) + $base ),
			array( __( 'Gallery', 'wbw-side-cart' ), array( 'c_text' => '#292524', 'c_soft' => '#6b625c', 'c_line' => '#e7e0d8', 'c_bg' => '#fffdf9', 'c_head' => '#fffdf9', 'c_head_t' => '#292524', 'c_btn' => '#9a3412', 'c_acc' => '#9a3412', 'c_fab' => '#9a3412', 'c_badge' => '#292524', 'c_goal' => '#9a3412', 'c_goal_bg' => '#ece4da', 'c_btn2' => '#f1eae1', 'c_btn2_t' => '#292524', 'items' => 'big', 'stepper' => 'plain', 'bradius' => 4, 'width' => 480 ) + $base ),
			array( __( 'Small window', 'wbw-side-cart' ), array( 'layout' => 'drop', 'items' => 'compact', 'stepper' => 'plain', 'btns' => 'row', 'radius' => 16, 'width' => 400 ) + $base ),
		);
	}

	private static function field( $key, $f, $now ) {
		$name  = WBWFLC_Options::OPTION . '[' . $key . ']';
		$id    = 'wbwflc_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '"' . ( isset( $extra['var'] ) ? ' data-var="' . esc_attr( $extra['var'] ) . '" data-unit="' . esc_attr( isset( $extra['unit'] ) ? $extra['unit'] : '' ) . '"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		if ( 'check' === $f[1] ) {
			return '<tr><td colspan="2" class="wbwflc-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		if ( in_array( $f[1], array( 'multi', 'pages', 'cats' ), true ) ) {
			return self::boxes( $key, $f, $now, $name, $help );
		}
		if ( 'menu' === $f[1] ) {
			$f[1]             = 'select';
			$extra['choices'] = array( '' => __( 'Nowhere', 'wbw-side-cart' ) ) + get_registered_nav_menus();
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
			$html .= '<input type="text" class="wbwflc-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
		} elseif ( 'image' === $f[1] ) {
			$src   = $now ? wp_get_attachment_image_url( $now, 'thumbnail' ) : '';
			$html .= '<div class="wbwflc-pickimg"><input type="hidden" value="' . (int) $now . '"' . $data . '><img alt="" src="' . esc_url( (string) $src ) . '"' . ( $src ? '' : ' hidden' ) . '><button type="button" class="button wbwflc-pick">' . esc_html__( 'Choose picture', 'wbw-side-cart' ) . '</button> <button type="button" class="button-link wbwflc-unpick"' . ( $src ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'wbw-side-cart' ) . '</button></div>';
		} elseif ( 'text' === $f[1] ) {
			$html .= '<input type="text" class="regular-text" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( $extra['hint'] ) . '"' . $data . '>';
		} elseif ( 'html' === $f[1] || 'lines' === $f[1] ) {
			$html .= '<textarea class="large-text' . ( 'lines' === $f[1] ? ' code' : '' ) . '" rows="3"' . $data . '>' . esc_textarea( $now ) . '</textarea>';
		} else {
			$html .= '<textarea class="large-text code" rows="6"' . ( current_user_can( 'manage_options' ) ? '' : ' readonly' ) . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	/** Several choices as tick boxes. */
	private static function boxes( $key, $f, $now, $name, $help ) {
		$list = isset( $f[4]['choices'] ) ? $f[4]['choices'] : array();
		if ( 'pages' === $f[1] ) {
			foreach ( get_pages( array( 'post_status' => 'publish', 'number' => 500 ) ) as $page ) {
				$list[ $page->ID ] = '' !== $page->post_title ? $page->post_title : '#' . $page->ID;
			}
		} elseif ( 'cats' === $f[1] ) {
			$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 1000 ) );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$list[ $term->term_id ] = str_repeat( '— ', count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ) ) . $term->name;
			}
		}
		// A page that is a draft now stays chosen.
		foreach ( 'multi' === $f[1] ? array() : array_diff( $now, array_keys( $list ) ) as $id ) {
			$title       = 'pages' === $f[1] ? get_the_title( $id ) : '';
			$list[ $id ] = $title ? $title : '#' . $id;
		}
		$html = '<tr><th scope="row" id="wbwflc_' . esc_attr( $key ) . '_l">' . esc_html( $f[3] ) . '</th><td><div class="wbwflc-boxes" role="group" aria-labelledby="wbwflc_' . esc_attr( $key ) . '_l"' . ( $list ? ' tabindex="0"' : '' ) . '>';
		foreach ( $list as $v => $label ) {
			$html .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '"' . checked( in_array( (string) $v, array_map( 'strval', $now ), true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		return $html . '</div>' . $help . '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWFLC_Options::all();
		$note  = isset( $_GET['wbwflc_note'] ) ? sanitize_key( $_GET['wbwflc_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-side-cart' ) ),
			'imported' => array( 'success', __( 'The settings were imported.', 'wbw-side-cart' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Side Cart. Nothing was changed.', 'wbw-side-cart' ) ),
		);
		?>
		<div class="wrap wbwflc-admin">
			<hr class="wp-header-end">
			<div class="wbwflc-hero">
				<div class="wbwflc-logo">WBW</div>
				<div class="wbwflc-hero-t">
					<h1><?php esc_html_e( 'WBW Side Cart', 'wbw-side-cart' ); ?> <span class="wbwflc-ver">v<?php echo esc_html( WBWFLC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'The cart comes to the shopper, on every page.', 'wbw-side-cart' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwflc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-side-cart' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwflc-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-side-cart' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwflc-body">
				<div class="wbwflc-col">
					<form method="post" action="options.php" id="wbwflc-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '">';
							if ( 'general' === $tab && 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
								echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'WooCommerce sends shoppers to the cart page after a product is added, so the side cart does not open there. Switch this off in WooCommerce → Settings → Products.', 'wbw-side-cart' ) . '</p></div>';
							}
							if ( 'design' === $tab ) {
								echo '<p class="wbwflc-presets"><strong>' . esc_html__( 'Ready-made designs', 'wbw-side-cart' ) . '</strong>';
								foreach ( self::presets() as $p ) {
									echo ' <button type="button" class="button" data-preset="' . esc_attr( wp_json_encode( $p[1] ) ) . '"><i style="background:linear-gradient(90deg,' . esc_attr( $p[1]['c_bg'] . ' 50%,' . $p[1]['c_btn'] . ' 50%' ) . ')"></i>' . esc_html( $p[0] ) . '</button>';
								}
								echo '</p>';
							}
							echo '<table class="form-table" role="presentation">';
							foreach ( WBWFLC_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwflc-save"><?php submit_button( __( 'Save changes', 'wbw-side-cart' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwflc-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-side-cart' ); ?></h2>
						<p><?php esc_html_e( 'All settings as one file, for example for another store.', 'wbw-side-cart' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwflc_export"><?php wp_nonce_field( 'wbwflc_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-side-cart' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwflc_import"><?php wp_nonce_field( 'wbwflc_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-side-cart' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-side-cart' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-side-cart' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwflc-reset"><input type="hidden" name="action" value="wbwflc_reset"><?php wp_nonce_field( 'wbwflc_reset' ); ?><button class="button"><?php esc_html_e( 'Reset all settings', 'wbw-side-cart' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwflc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-side-cart' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-side-cart' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-side-cart' ); ?></p>
					<div class="wbwflc-stagebox"><iframe class="wbwflc-stage" title="<?php esc_attr_e( 'Preview', 'wbw-side-cart' ); ?>" tabindex="-1"></iframe></div>
					<p><button type="button" class="button wbwflc-play"><?php esc_html_e( 'Play the animation', 'wbw-side-cart' ); ?></button> <button type="button" class="button wbwflc-turn" aria-pressed="false"><?php esc_html_e( 'Show the empty cart', 'wbw-side-cart' ); ?></button></p>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function picture( $a, $b, $path ) {
		return '<img alt="" src="data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="' . $a . '" d="M0 0h100v100H0z"/><path fill="' . $b . '" d="' . $path . '"/></svg>' ) . '">'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- a drawing.
	}

	/** Example contents with everything on: the script hides what is switched off. */
	private static function example() {
		$shirt = self::picture( '#dbe7e4', '#0f766e', 'M34 26 44 21q6 6 12 0l10 5 14 13-9 10-6-5v36H35V44l-6 5-9-10z' );
		$mug   = self::picture( '#f3e6d8', '#b45309', 'M26 32h38v6h5q13 0 13 14T69 66h-6q-3 8-10 8H37q-11 0-11-13zM64 45v14h4q6 0 6-7t-6-7z' );
		$bag   = self::picture( '#e2e5f1', '#4338ca', 'M28 38h10v-5q0-13 12-13t12 13v5h10l5 44H23zM44 38h12v-5q0-7-6-7t-6 7z' );
		$row   = array( 'class' => '', 'url' => '#', 'meta' => '', 'save' => '', 'cut' => 0, 'low' => '', 'bad' => '', 'fixed' => false, 'min' => 1, 'max' => 0, 'step' => 1, 'remove' => true );
		$item  = static function ( $key, $name, $img, $price, $qty, $more = array() ) use ( $row ) {
			return $more + array( 'key' => $key, 'name' => '<a href="#">' . esc_html( $name ) . '</a>', 'plain' => $name, 'img' => $img, 'price' => wc_price( $price ), 'total' => wc_price( $price * $qty ), 'qty' => $qty, 'shown' => $qty ) + $row;
		};
		$rec   = static function ( $id, $name, $img, $price ) {
			return array( 'id' => $id, 'name' => $name, 'url' => '#', 'img' => $img, 'price' => wc_price( $price ), 'add' => true );
		};
		return array(
			'items'  => array(
				$item( 'a', __( 'Everyday T-shirt', 'wbw-side-cart' ), $shirt, 24, 1, array( 'meta' => '<dl class="variation"><dt>' . esc_html__( 'Size:', 'wbw-side-cart' ) . '</dt><dd><p>M</p></dd></dl>', 'save' => wc_price( 6 ) ) ),
				$item( 'b', __( 'Stoneware mug', 'wbw-side-cart' ), $mug, 9, 2, array( 'low' => '3' ) ),
			),
			'empty'  => false,
			'sums'   => array(
				array( 'label' => __( 'Subtotal', 'wbw-side-cart' ), 'value' => wc_price( 42 ), 'class' => 'is-main' ),
				array( 'label' => __( 'You save on sale prices', 'wbw-side-cart' ), 'value' => wc_price( 6 ), 'class' => 'is-save' ),
			),
			'goal'   => array( 'done' => false, 'percent' => 84, 'left' => wc_price( 8 ) ),
			'recs'   => array( $rec( 1, __( 'Weekend bag', 'wbw-side-cart' ), $bag, 39 ), $rec( 2, __( 'Stoneware mug', 'wbw-side-cart' ), $mug, 9 ), $rec( 3, __( 'Everyday T-shirt', 'wbw-side-cart' ), $shirt, 24 ) ),
			'coupon' => true,
			'offers' => array(),
			'note'   => '',
			'bad'    => false,
		);
	}

	/** A small page of its own with the real button and the real side cart, so the preview looks like the store. */
	private static function preview() {
		// Every part is in the page, whatever is saved; the script shows or hides it.
		$all = static function ( $o ) {
			$o = is_array( $o ) ? $o : array();
			foreach ( WBWFLC_Options::schema() as $key => $f ) {
				if ( 'content' === $f[0] && 'check' === $f[1] ) {
					$o[ $key ] = 1;
				}
			}
			return array( 'goal_place' => 'top', 'sums' => 'short', 'recs_look' => 'slide', 'btns' => 'stack', 'shop_to' => 'close', 'count' => 1, 'sum' => 1, 'own_top' => '', 'own_foot' => '', 'own_empty' => '' ) + $o;
		};
		add_filter( 'option_' . WBWFLC_Options::OPTION, $all );
		add_filter( 'default_option_' . WBWFLC_Options::OPTION, $all );
		WBWFLC_Options::flush();
		$data  = self::example();
		$full  = WBWFLC_Cart::html( $data );
		$empty = WBWFLC_Cart::html( array( 'items' => array(), 'sums' => array(), 'goal' => null, 'empty' => true ) + $data );
		$fab   = WBWFLC_Front::fab();
		remove_filter( 'option_' . WBWFLC_Options::OPTION, $all );
		remove_filter( 'default_option_' . WBWFLC_Options::OPTION, $all );
		WBWFLC_Options::flush();
		$fab  = str_replace( array( 'wbwflc-fab ', ' hidden>0<', 'data-wbwflc-sum></span>' ), array( 'wbwflc-fab is-on is-filled ', '>3<', 'data-wbwflc-sum>' . wc_price( 42 ) . '</span>' ), $fab );
		$ink  = '<i style="width:%s;height:%s;background:%s"></i>';
		$card = '<div>' . sprintf( $ink, '100%', '170px', '#dfe4ea' ) . sprintf( $ink, '70%', '14px', '#c9d0d9' ) . sprintf( $ink, '35%', '14px', '#dfe4ea' ) . '</div>';
		$css  = 'html,body{margin:0;height:100%;overflow:hidden;font-family:system-ui,sans-serif;background:#fff}.pg{padding:28px 34px;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:26px}.pg i{display:block;margin-bottom:10px;border-radius:6px}@media(max-width:700px){.pg{grid-template-columns:1fr 1fr;padding:18px;gap:16px}}.wbwflc-dv-desk,.wbwflc-dv-phone{display:flex!important}';
		return '<!doctype html><html dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="' . esc_url( WBWFLC_URL . 'assets/side-cart.css?ver=' . WBWFLC_VERSION ) . '"><style>' . WBWFLC_Options::css() . $css . '</style></head><body inert><div class="pg">' . str_repeat( $card, 12 ) . '</div>' . $fab
			. '<div id="wbwflc" class="wbwflc-root is-modal is-in ' . esc_attr( WBWFLC_Front::classes() ) . '">' . WBWFLC_Front::frame( '<div data-full style="display:contents">' . $full . '</div><div data-none style="display:none">' . $empty . '</div>' ) . '</div></body></html>';
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Put a product in the cart', 'wbw-side-cart' ), __( 'Open your shop and click “Add to cart”. The side cart opens. The round button in the corner opens it again.', 'wbw-side-cart' ) ),
			array( __( 'Choose the look', 'wbw-side-cart' ), __( 'On the Design tab, start with a ready-made design. Then change the layout, colours and sizes. The preview changes at once.', 'wbw-side-cart' ) ),
			array( __( 'Set up free shipping', 'wbw-side-cart' ), __( 'Add “Free shipping” with a minimum amount in WooCommerce → Settings → Shipping. The bar then shows how much is missing.', 'wbw-side-cart' ) ),
			array( __( 'Suggest products', 'wbw-side-cart' ), __( 'Choose cross-sells on your products, in the Linked Products tab, or let the plugin use your orders.', 'wbw-side-cart' ) ),
			array( __( 'Check it on a phone', 'wbw-side-cart' ), __( 'The Mobile tab has its own layout, button and sizes.', 'wbw-side-cart' ) ),
			array( __( 'Renew your key', 'wbw-side-cart' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the side cart is off and your store uses its normal cart; all settings are kept.', 'wbw-side-cart' ) ),
		);
		echo '<ol class="wbwflc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-side-cart' ) . '</h2>';
		foreach ( array(
			'[wbw_side_cart]'                               => __( 'A cart button with the number of products, for example for your header.', 'wbw-side-cart' ),
			'[wbw_side_cart icon="bag" text="Cart" sum="yes"]' => __( 'With icon="cart", "bag", "basket", "trolley", "box" or "none", your own text, count="no" and the subtotal.', 'wbw-side-cart' ),
			'#wbw-side-cart'                                => __( 'As the address of any link, button or menu item: it opens the side cart.', 'wbw-side-cart' ),
		) as $code => $text ) {
			echo '<p>' . esc_html( $text ) . '</p><pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<p>' . esc_html__( 'In Elementor, use the widget WBW Side Cart.', 'wbw-side-cart' ) . '</p><p>' . esc_html__( 'Developers can copy templates/wbw-side-cart-content.php of this plugin to the folder wbw-side-cart in the theme and change it there.', 'wbw-side-cart' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-side-cart-plugin/">' . esc_html__( 'Full tutorial', 'wbw-side-cart' ) . '</a></p>';
	}
}
