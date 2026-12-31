<?php
/**
 * WooCommerce → Product Badges.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Settings {

	const PAGE  = 'wbwpb-settings';
	const GROUP = 'wbwpb_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpb_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_wbwpb_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwpb_import', array( __CLASS__, 'import' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPB_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Product Badges', 'wbw-product-badges' ), __( 'Product Badges', 'wbw-product-badges' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-product-badges' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWPB_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWPB_Options', 'sanitize' ) ) );
		register_setting( self::GROUP, WBWPB_Badges::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWPB_Badges', 'sanitize' ) ) );
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		wp_enqueue_style( 'wbwpb', WBWPB_URL . 'assets/badges.css', array(), WBWPB_VERSION );
		wp_add_inline_style( 'wbwpb', WBWPB_Options::css() );
		wp_enqueue_style( 'wbwpb-admin', WBWPB_URL . 'assets/admin.css', array( 'woocommerce_admin_styles' ), WBWPB_VERSION );
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwpb-admin', WBWPB_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wc-enhanced-select' ), WBWPB_VERSION, true );
		$data  = WBWPB_Badges::data();
		$names = array();
		$pics  = array();
		foreach ( array_merge( $data['badges'], $data['designs'] ) as $b ) {
			foreach ( array_merge( $b['ids'], $b['ids_not'] ) as $id ) {
				$p            = wc_get_product( $id );
				$names[ $id ] = $p ? wp_strip_all_tags( $p->get_formatted_name() ) : '#' . $id;
			}
			if ( $b['image'] ) {
				$pics[ $b['image'] ] = (string) wp_get_attachment_image_url( $b['image'], 'medium' );
			}
		}
		$ready = array();
		foreach ( WBWPB_Badges::designs() as $id => $d ) {
			$ready[] = array( 'id' => $id ) + $d + WBWPB_Badges::defaults();
		}
		wp_localize_script(
			'wbwpb-admin',
			'WBWPB_ADMIN',
			array(
				'json' => wp_json_encode( // As one text, so numbers stay numbers.
					array(
						'badges'   => $data['badges'],
						'designs'  => $data['designs'],
						'ready'    => $ready,
						'defaults' => WBWPB_Badges::defaults(),
						'vars'     => WBWPB_Badges::vars(),
						'hints'    => WBWPB_Badges::hints(),
						'kinds'    => WBWPB_Badges::kinds(),
						'places'   => WBWPB_Badges::places(),
						'names'    => (object) $names,
						'pics'     => (object) $pics,
						'swap'     => array( '{percent}' => '20', '{amount}' => WBWPB_Rules::money( 6 ), '{upto}' => __( 'Up to', 'wbw-product-badges' ), '{stock}' => '3', '{sold}' => '48', '{price}' => WBWPB_Rules::money( 24 ) ),
						't'        => array(
							'choose'  => __( 'Choose a picture', 'wbw-product-badges' ),
							'use'     => __( 'Use this picture', 'wbw-product-badges' ),
							'reset'   => __( 'Delete your badges and settings and start again with the original ones? Your choices for single products are kept.', 'wbw-product-badges' ),
							'del'     => __( 'Delete this badge?', 'wbw-product-badges' ),
							'delD'    => __( 'Delete this design?', 'wbw-product-badges' ),
							'copy'    => __( 'copy', 'wbw-product-badges' ),
							'none'    => __( 'No badges yet. Add your first one.', 'wbw-product-badges' ),
							'saved'   => __( 'Kept as your design. Save changes to store it.', 'wbw-product-badges' ),
							'nopic'   => __( 'Choose a picture. Until then the text is shown.', 'wbw-product-badges' ),
							'dates'   => __( 'The end is before the beginning, so this badge is never shown.', 'wbw-product-badges' ),
							'over'    => __( 'This badge has ended.', 'wbw-product-badges' ),
							'weak'    => __( 'The text is hard to read on this background. Choose a darker or lighter colour.', 'wbw-product-badges' ),
							'onoff'   => __( 'On or off', 'wbw-product-badges' ),
							'up'      => __( 'Move up', 'wbw-product-badges' ),
							'down'    => __( 'Move down', 'wbw-product-badges' ),
							'edit'    => __( 'Edit', 'wbw-product-badges' ),
							'nowsite' => current_datetime()->format( 'Y-m-d\TH:i' ),
						),
					)
				),
			)
		);
	}

	/* ------------------------------------------------------------ tools */

	public static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-product-badges' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function back( $note, $tab = 'advanced' ) {
		wp_safe_redirect( self::url( array( 'wbwpb_note' => $note ) ) . '#' . $tab );
		exit;
	}

	public static function reset() {
		self::check( 'wbwpb_reset' );
		delete_option( WBWPB_Options::OPTION );
		delete_option( WBWPB_Badges::OPTION );
		self::back( 'reset', 'badges' );
	}

	public static function export() {
		self::check( 'wbwpb_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-product-badges-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWPB_SLUG, 'version' => WBWPB_VERSION, 'site' => home_url(), 'options' => WBWPB_Options::all() ) + WBWPB_Badges::data(), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		self::check( 'wbwpb_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['options'] ) || WBWPB_SLUG !== $data['plugin'] || ! is_array( $data['options'] ) ) {
			self::back( 'bad' );
		}
		update_option( WBWPB_Options::OPTION, WBWPB_Options::sanitize( $data['options'] + WBWPB_Options::all() ) );
		$off = false;
		if ( isset( $data['badges'] ) && is_array( $data['badges'] ) ) {
			if ( ! isset( $data['site'] ) || home_url() !== $data['site'] ) {
				// Numbers of categories, products and pictures mean something else in another store.
				foreach ( array( 'badges', 'designs' ) as $list ) {
					foreach ( isset( $data[ $list ] ) && is_array( $data[ $list ] ) ? $data[ $list ] : array() as $n => $b ) {
						foreach ( array( 'cats', 'cats_not', 'tags', 'ids', 'ids_not', 'image' ) as $key ) {
							if ( is_array( $b ) && ! empty( $b[ $key ] ) ) {
								$data[ $list ][ $n ][ $key ] = 'image' === $key ? 0 : array();
								$data[ $list ][ $n ]['on']   = 0;
								$off                         = true;
							}
						}
					}
				}
			}
			update_option( WBWPB_Badges::OPTION, WBWPB_Badges::sanitize( $data ) );
		}
		self::back( $off ? 'partly' : 'imported', $off ? 'badges' : 'advanced' );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'badges'   => __( 'Badges', 'wbw-product-badges' ),
			'general'  => __( 'General', 'wbw-product-badges' ),
			'advanced' => __( 'Advanced', 'wbw-product-badges' ),
			'how-to'   => __( 'How to Use', 'wbw-product-badges' ),
		);
	}

	/**
	 * @param string $scope option (saved by its name) or badge (read by assets/admin.js, which saves all badges as one text).
	 */
	private static function field( $key, $f, $now, $scope ) {
		$id    = 'wbwpb_' . $scope . '_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" ' . ( 'option' === $scope ? 'name="' . esc_attr( WBWPB_Options::OPTION . '[' . $key . ']' ) . '" data-key' : 'data-b' ) . '="' . esc_attr( $key ) . '"' . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		$row   = '<tr' . ( isset( $extra['if'] ) ? ' data-if="' . esc_attr( $extra['if'] ) . '"' : '' ) . '>';
		if ( 'check' === $f[1] ) {
			return $row . '<td colspan="2" class="wbwpb-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		$html = $row . '<th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[3] ) . '</label></th><td>';
		switch ( $f[1] ) {
			case 'select':
				$html .= '<select' . $data . '>';
				foreach ( $extra['choices'] as $v => $label ) {
					$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $now, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
				}
				$html .= '</select>';
				break;
			case 'number':
				$html .= '<input type="number" class="small-text" min="' . (int) $extra['min'] . '" max="' . (int) $extra['max'] . '" value="' . (int) $now . '"' . $data . '>';
				break;
			case 'price':
				$html .= '<input type="number" class="small-text" min="0" step="any" value=""' . $data . '>';
				break;
			case 'color':
				$html .= '<input type="text" class="wbwpb-color" value="' . esc_attr( $f[2] ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
				break;
			case 'image':
				$html .= '<div class="wbwpb-pickimg"><input type="hidden" value="0"' . $data . '><img alt="" src="" hidden><button type="button" class="button wbwpb-pick">' . esc_html__( 'Choose picture', 'wbw-product-badges' ) . '</button> <button type="button" class="button-link wbwpb-unpick" hidden>' . esc_html__( 'Remove', 'wbw-product-badges' ) . '</button></div>';
				break;
			case 'date':
				$html .= '<input type="datetime-local" value=""' . $data . '>';
				break;
			case 'terms':
				$html .= '<select multiple class="wc-enhanced-select" data-placeholder="' . esc_attr__( 'Search…', 'wbw-product-badges' ) . '" style="width:100%"' . $data . '>' . self::terms( $extra['tax'] ) . '</select>';
				break;
			case 'products':
				$html .= '<select multiple class="wc-product-search" data-action="woocommerce_json_search_products" data-placeholder="' . esc_attr__( 'Search for a product…', 'wbw-product-badges' ) . '" style="width:100%"' . $data . '></select>';
				break;
			case 'text':
				$html .= '<input type="text" class="regular-text" maxlength="120" value=""' . $data . '>';
				break;
			default:
				$html .= '<textarea class="large-text code" rows="6"' . ( current_user_can( 'manage_options' ) ? '' : ' readonly' ) . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	/** Options with the whole path of a category, such as Clothing › Shirts. */
	private static function terms( $tax ) {
		static $made = array();
		if ( ! isset( $made[ $tax ] ) ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
			$by    = array();
			foreach ( is_array( $terms ) ? $terms : array() as $t ) {
				$by[ $t->term_id ] = $t;
			}
			$list = array();
			foreach ( $by as $id => $t ) {
				$name = $t->name;
				for ( $up = $t->parent, $i = 0; $up && isset( $by[ $up ] ) && $i < 20; $i++ ) {
					$name = $by[ $up ]->name . ' › ' . $name;
					$up   = $by[ $up ]->parent;
				}
				$list[ $id ] = wp_specialchars_decode( $name, ENT_QUOTES );
			}
			natcasesort( $list );
			$made[ $tax ] = '';
			foreach ( $list as $id => $name ) {
				$made[ $tax ] .= '<option value="' . (int) $id . '">' . esc_html( $name ) . '</option>';
			}
		}
		return $made[ $tax ];
	}

	/** The list, the fields of the chosen badge; the preview stands beside them. */
	private static function designer() {
		?>
		<div class="wbwpb-top"><h2><?php esc_html_e( 'Your badges', 'wbw-product-badges' ); ?></h2><button type="button" class="button button-primary wbwpb-add" aria-expanded="false" aria-controls="wbwpb-gallery"><?php esc_html_e( 'Add a badge', 'wbw-product-badges' ); ?></button></div>
		<div id="wbwpb-gallery" class="wbwpb-gallery" hidden><p><?php esc_html_e( 'Start with a design. You can change everything.', 'wbw-product-badges' ); ?></p><div class="wbwpb-cards"></div></div>
		<p class="description"><?php esc_html_e( 'The badges higher in the list go first. Drag a row, or use its arrows.', 'wbw-product-badges' ); ?></p>
		<ul class="wbwpb-list" aria-label="<?php esc_attr_e( 'Your badges', 'wbw-product-badges' ); ?>"></ul>
		<noscript><p><?php esc_html_e( 'The designer needs JavaScript.', 'wbw-product-badges' ); ?></p></noscript>
		<div class="wbwpb-edit" hidden>
			<div class="wbwpb-top"><h2 class="wbwpb-edit-t"></h2><span><button type="button" class="button wbwpb-copy"><?php esc_html_e( 'Copy', 'wbw-product-badges' ); ?></button> <button type="button" class="button wbwpb-keep"><?php esc_html_e( 'Keep as my design', 'wbw-product-badges' ); ?></button> <button type="button" class="button-link button-link-delete wbwpb-del"><?php esc_html_e( 'Delete', 'wbw-product-badges' ); ?></button></span></div>
			<div class="wbwpb-note" role="status"></div>
			<?php
			foreach ( WBWPB_Badges::groups() as $group => $label ) {
				echo '<details data-g="' . esc_attr( $group ) . '"' . ( 'what' === $group ? ' open' : '' ) . '><summary>' . esc_html( $label ) . '</summary><table class="form-table" role="presentation">';
				foreach ( WBWPB_Badges::schema() as $key => $f ) {
					if ( $group === $f[0] ) {
						echo self::field( $key, $f, $f[2], 'badge' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
					}
				}
				echo '</table></details>';
			}
			?>
		</div>
		<?php
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o     = WBWPB_Options::all();
		$note  = isset( $_GET['wbwpb_note'] ) ? sanitize_key( $_GET['wbwpb_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'reset'    => array( 'success', __( 'All badges and settings are back to their original values.', 'wbw-product-badges' ) ),
			'imported' => array( 'success', __( 'The badges and settings were imported.', 'wbw-product-badges' ) ),
			'partly'   => array( 'warning', __( 'The badges were imported. Those with their own picture, or with rules for categories, tags or products, are off: choose these again for this store and turn them on.', 'wbw-product-badges' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Product Badges. Nothing was changed.', 'wbw-product-badges' ) ),
		);
		?>
		<div class="wrap wbwpb-admin">
			<hr class="wp-header-end">
			<div class="wbwpb-hero">
				<div class="wbwpb-logo">WBW</div>
				<div class="wbwpb-hero-t">
					<h1><?php esc_html_e( 'WBW Product Badges', 'wbw-product-badges' ); ?> <span class="wbwpb-ver">v<?php echo esc_html( WBWPB_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Sale, new, low stock and your own badges on product pictures.', 'wbw-product-badges' ); ?></p>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="wbwpb-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-product-badges' ); ?></a>
				<?php endif; ?>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $notes[ $note ] ) && ! isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-<?php echo esc_attr( $notes[ $note ][0] ); ?> inline"><p><?php echo esc_html( $notes[ $note ][1] ); ?></p></div>
			<?php endif; ?>
			<nav class="wbwpb-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-product-badges' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwpb-body">
				<div class="wbwpb-col">
					<form method="post" action="options.php" id="wbwpb-form">
						<?php
						settings_fields( self::GROUP );
						// Filled by the script. Empty, for example without JavaScript, changes nothing.
						echo '<input type="hidden" name="' . esc_attr( WBWPB_Badges::OPTION ) . '" id="wbwpb-json" value="">';
						foreach ( self::tabs() as $tab => $label ) {
							if ( 'how-to' === $tab ) {
								continue;
							}
							if ( 'badges' === $tab ) {
								echo '<section data-panel="badges">';
								self::designer();
								echo '</section>';
								continue;
							}
							echo '<section data-panel="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation">';
							foreach ( WBWPB_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ], 'option' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwpb-save"><?php submit_button( __( 'Save changes', 'wbw-product-badges' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwpb-tools">
						<h2><?php esc_html_e( 'Export and import', 'wbw-product-badges' ); ?></h2>
						<p><?php esc_html_e( 'Your badges, designs and settings as one file, for example for another store.', 'wbw-product-badges' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwpb_export"><?php wp_nonce_field( 'wbwpb_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-product-badges' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwpb_import"><?php wp_nonce_field( 'wbwpb_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-product-badges' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-product-badges' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-product-badges' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwpb-reset"><input type="hidden" name="action" value="wbwpb_reset"><?php wp_nonce_field( 'wbwpb_reset' ); ?><button class="button"><?php esc_html_e( 'Reset badges and settings', 'wbw-product-badges' ); ?></button></form>
					</section>
					<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>
				<aside class="wbwpb-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-product-badges' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-product-badges' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Changes at once. Save to use it in your store.', 'wbw-product-badges' ); ?></p>
					<?php self::preview(); ?>
				</aside>
			</div>
		</div>
		<?php
	}

	/** The real badges on example pictures, drawn with the CSS of the store. */
	private static function preview() {
		?>
		<div class="wbwpb-tools2">
			<span role="group" aria-label="<?php esc_attr_e( 'Size', 'wbw-product-badges' ); ?>"><button type="button" class="button is-on" data-size="desk" aria-pressed="true"><?php esc_html_e( 'Computer', 'wbw-product-badges' ); ?></button><button type="button" class="button" data-size="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'wbw-product-badges' ); ?></button></span>
			<label><input type="checkbox" class="wbwpb-solo"> <?php esc_html_e( 'Only this badge', 'wbw-product-badges' ); ?></label>
			<label><?php esc_html_e( 'Picture', 'wbw-product-badges' ); ?> <select class="wbwpb-back"><option value="light"><?php esc_html_e( 'Light', 'wbw-product-badges' ); ?></option><option value="dark"><?php esc_html_e( 'Dark', 'wbw-product-badges' ); ?></option><option value="busy"><?php esc_html_e( 'Colourful', 'wbw-product-badges' ); ?></option></select></label>
		</div>
		<div class="wbwpb-demo"><div class="wbwpb-demo-pic is-light"><svg viewBox="0 0 100 100" aria-hidden="true"><path d="M31 26 44 20q6 8 12 0l13 6 17 15-9 11-9-6v36H32V46l-9 6-9-11z"/></svg><div class="wbwpb wbwpb-over is-set"></div></div><p><strong><?php esc_html_e( 'Everyday T-shirt', 'wbw-product-badges' ); ?></strong><br><?php echo wp_kses_post( '<del>' . wc_price( 30 ) . '</del> <ins>' . wc_price( 24 ) . '</ins>' ); ?></p></div>
		<p class="description"><?php esc_html_e( 'The preview shows every badge that is on, as if the product met all its conditions. In your store each product shows only the badges that fit it.', 'wbw-product-badges' ); ?></p>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Look at your shop', 'wbw-product-badges' ), __( 'Badges for discounts, new products, low stock and sold-out products are on from the start.', 'wbw-product-badges' ) ),
			array( __( 'Change a badge', 'wbw-product-badges' ), __( 'On the Badges tab, click a badge. Choose its text, shape, colours and letters. Drag it on the preview picture to another place.', 'wbw-product-badges' ) ),
			array( __( 'Add your own', 'wbw-product-badges' ), __( 'Click “Add a badge”, choose a design and change it. “Keep as my design” puts yours among the designs.', 'wbw-product-badges' ) ),
			array( __( 'Set rules and dates', 'wbw-product-badges' ), __( 'Limit a badge to categories, tags, products, prices, discounts, stock or visitors, and give it a beginning and an end.', 'wbw-product-badges' ) ),
			array( __( 'Decide what goes first', 'wbw-product-badges' ), __( 'Badges higher in the list go first. The General tab sets how many one product can have and where badges are shown.', 'wbw-product-badges' ) ),
			array( __( 'Make exceptions', 'wbw-product-badges' ), __( 'Edit a product and open Product data → Badges: write a badge for this product alone, or show none.', 'wbw-product-badges' ) ),
			array( __( 'Renew your key', 'wbw-product-badges' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the badges are off; everything you made is kept.', 'wbw-product-badges' ) ),
		);
		echo '<ol class="wbwpb-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Words that become numbers', 'wbw-product-badges' ) . '</h2><table class="widefat striped wbwpb-words"><tbody>';
		foreach ( array(
			'{percent}' => __( 'The discount in percent, from the regular price and the price now: 20', 'wbw-product-badges' ),
			'{amount}'  => __( 'The discount in money', 'wbw-product-badges' ),
			'{upto}'    => __( '“Up to”, only when the discount is not the same for all variations', 'wbw-product-badges' ),
			'{stock}'   => __( 'How many are left. Without a stock quantity on the product, the badge is not shown.', 'wbw-product-badges' ),
			'{sold}'    => __( 'How many were sold', 'wbw-product-badges' ),
			'{price}'   => __( 'The price now', 'wbw-product-badges' ),
		) as $word => $text ) {
			echo '<tr><td><code>' . esc_html( $word ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Shortcode', 'wbw-product-badges' ) . '</h2>';
		echo '<p>' . esc_html__( 'The badges of the product with this number, in a row. Without id it uses the product of the page or card.', 'wbw-product-badges' ) . '</p><pre>[wbw_product_badges id="12"]</pre>';
		echo '<p>' . esc_html__( 'In Elementor, use the widget WBW Product Badges.', 'wbw-product-badges' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-product-badges-plugin/">' . esc_html__( 'Full tutorial', 'wbw-product-badges' ) . '</a></p>';
	}
}
