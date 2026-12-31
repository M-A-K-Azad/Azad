<?php
/**
 * WooCommerce → Size Charts: the list, the chart editor and the settings.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Settings {

	const PAGE  = 'wbwsz-settings';
	const GROUP = 'wbwsz_group';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'save', 'do', 'reset', 'export', 'import' ) as $what ) {
			add_action( 'admin_post_wbwsz_' . $what, array( __CLASS__, 'post_' . $what ) );
		}
		add_action( 'wp_ajax_wbwsz_preview', array( __CLASS__, 'preview' ) );
		add_action( 'wp_ajax_wbwsz_order', array( __CLASS__, 'order' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWSZ_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap() {
		return 'manage_woocommerce';
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'WBW Size Chart', 'wbw-size-chart' ), __( 'Size Charts', 'wbw-size-chart' ), self::cap(), self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Size charts', 'wbw-size-chart' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( self::GROUP, WBWSZ_Options::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( 'WBWSZ_Options', 'sanitize' ) ) );
	}

	/** The chart of the editor: its number, 'new', or null on the other pages. */
	private static function editing() {
		$id = isset( $_GET['chart'] ) ? sanitize_key( $_GET['chart'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 'new' === $id ? 'new' : ( WBWSZ_Charts::get( absint( $id ) ) ? absint( $id ) : null );
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwsz-admin', WBWSZ_URL . 'assets/admin.css', array( 'woocommerce_admin_styles', 'wp-color-picker' ), WBWSZ_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'wbwsz-admin', WBWSZ_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wc-enhanced-select' ), WBWSZ_VERSION, true );
		$id      = self::editing();
		$chart   = $id && 'new' !== $id ? WBWSZ_Charts::get( $id ) : null;
		$figures = array();
		foreach ( WBWSZ_Figures::all() as $key => $f ) {
			$figures[ $key ] = array_map( static function ( $m ) { return array( 't' => $m[3], 'x' => $m[4] ); }, $f[2] );
		}
		$units = array( '' => __( 'Text', 'wbw-size-chart' ) );
		foreach ( WBWSZ_Charts::units() as $key => $u ) {
			$units[ $key ] = $u[0];
		}
		$data = array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'wbwsz_ajax' ),
			'chart'     => $chart,
			'templates' => 'new' === $id ? WBWSZ_Templates::all() : array(),
			'icons'     => array( 'ruler' => WBWSZ_Figures::icon( 'ruler' ), 'table' => WBWSZ_Figures::icon( 'table' ) ),
			'figures'   => $figures,
			'units'     => $units,
			'countries' => $id ? WC()->countries->get_countries() : (object) array(),
			'designs'   => array_map( static function ( $d ) { return $d[1]; }, WBWSZ_Options::designs() ),
			'defaults'  => WBWSZ_Options::defaults(),
			't'         => array(
				'choose'   => __( 'Choose a picture', 'wbw-size-chart' ),
				'use'      => __( 'Use this picture', 'wbw-size-chart' ),
				'reset'    => __( 'Set all settings back to their original values? Your charts are kept.', 'wbw-size-chart' ),
				'del'      => __( 'Delete this size chart? This cannot be undone.', 'wbw-size-chart' ),
				'delT'     => __( 'Delete this table?', 'wbw-size-chart' ),
				/* translators: %d: number of a table */
				'table'    => __( 'Table %d', 'wbw-size-chart' ),
				'head'     => __( 'Heading', 'wbw-size-chart' ),
				'unit'     => __( 'Unit of this column', 'wbw-size-chart' ),
				'left'     => __( 'Move column left', 'wbw-size-chart' ),
				'right'    => __( 'Move column right', 'wbw-size-chart' ),
				'delC'     => __( 'Delete column', 'wbw-size-chart' ),
				'up'       => __( 'Move up', 'wbw-size-chart' ),
				'down'     => __( 'Move down', 'wbw-size-chart' ),
				'delR'     => __( 'Delete row', 'wbw-size-chart' ),
				/* translators: 1: row, 2: column */
				'cell'     => __( 'Row %1$d, column %2$d', 'wbw-size-chart' ),
				'title'    => __( 'Title', 'wbw-size-chart' ),
				'text'     => __( 'Instruction', 'wbw-size-chart' ),
				'delS'     => __( 'Delete step', 'wbw-size-chart' ),
				'norule'   => __( 'No product is chosen yet, so this chart is not shown on product pages. Choose categories, tags, brands or products under “Where is it shown?”.', 'wbw-size-chart' ),
				'steps'    => __( 'Replace your steps with the usual ones for this drawing?', 'wbw-size-chart' ),
				'badcsv'   => __( 'This file could not be read as a table.', 'wbw-size-chart' ),
				'fail'     => __( 'The preview could not be loaded. Your entries are still here.', 'wbw-size-chart' ),
				'order'    => __( 'The order could not be saved. Reload the page and try again.', 'wbw-size-chart' ),
			),
		);
		if ( $chart ) {
			$data['pics'] = array( 'image' => (string) wp_get_attachment_image_url( $chart['image'], 'medium' ), 'fig_image' => (string) wp_get_attachment_image_url( $chart['fig_image'], 'medium' ) );
		}
		wp_localize_script( 'wbwsz-admin', 'WBWSZ_ADMIN', array( 'json' => wp_json_encode( $data ) ) ); // As one text, so numbers stay numbers.
	}

	/* ------------------------------------------------------------ actions */

	private static function check( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-size-chart' ), 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( $note, $tab = 'charts', $args = array() ) {
		wp_safe_redirect( self::url( array( 'wbwsz_note' => $note ) + $args ) . ( $args ? '' : '#' . $tab ) );
		exit;
	}

	/** A JSON text from a form. */
	private static function json( $key ) {
		$v = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? json_decode( wp_unslash( $_POST[ $key ] ), true ) : null; // phpcs:ignore WordPress.Security -- nonce checked by the caller, values cleaned in WBWSZ_Charts::clean().
		return is_array( $v ) ? $v : null;
	}

	public static function post_save() {
		self::check( 'wbwsz_save' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		$data = self::json( 'data' );
		if ( null === $data || ( $id && ! WBWSZ_Charts::get( $id ) ) ) {
			self::back( 'failed' );
		}
		$id = WBWSZ_Charts::save( $id, isset( $data['title'] ) ? $data['title'] : '', ! empty( $data['on'] ), $data );
		self::back( $id ? 'saved' : 'failed', 'charts', $id ? array( 'chart' => $id ) : array() );
	}

	/** Links of the list: on, off, copy, delete. */
	public static function post_do() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		self::check( 'wbwsz_do_' . $id );
		$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$c  = WBWSZ_Charts::get( $id );
		if ( ! $c ) {
			self::back( 'failed' );
		}
		if ( 'delete' === $do ) {
			WBWSZ_Charts::delete( $id );
			self::back( 'deleted' );
		}
		if ( 'copy' === $do ) {
			/* translators: %s: title of a size chart */
			$new = WBWSZ_Charts::save( 0, sprintf( __( '%s (copy)', 'wbw-size-chart' ), $c['title'] ), 0, $c );
			self::back( $new ? 'copied' : 'failed', 'charts', $new ? array( 'chart' => $new ) : array() );
		}
		WBWSZ_Charts::save( $id, $c['title'], 'on' === $do, $c );
		self::back( 'on' === $do ? 'on' : 'off' );
	}

	public static function order() {
		check_ajax_referer( 'wbwsz_ajax', 'nonce' );
		if ( ! current_user_can( self::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'absint', $_POST['ids'] ) : array();
		foreach ( array_values( $ids ) as $i => $id ) {
			$c = WBWSZ_Charts::get( $id );
			if ( $c && $c['order'] !== $i + 1 ) {
				wp_update_post( array( 'ID' => $id, 'menu_order' => $i + 1 ) );
			}
		}
		wp_send_json_success();
	}

	public static function post_reset() {
		self::check( 'wbwsz_reset' );
		delete_option( WBWSZ_Options::OPTION );
		self::back( 'reset', 'advanced' );
	}

	public static function post_export() {
		self::check( 'wbwsz_export' );
		$only   = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$charts = $only ? array_filter( array( WBWSZ_Charts::get( $only ) ) ) : array_values( WBWSZ_Charts::all() );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-size-chart-' . ( $only ? $only . '-' : '' ) . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( array( 'plugin' => WBWSZ_SLUG, 'version' => WBWSZ_VERSION, 'site' => home_url(), 'charts' => $charts ) + ( $only ? array() : array( 'options' => WBWSZ_Options::all() ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/** Adds the charts of a file; charts that are already here stay as they are. */
	public static function post_import() {
		self::check( 'wbwsz_import' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the path comes from PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && filesize( $_FILES['file']['tmp_name'] ) < 5 * MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['charts'] ) || WBWSZ_SLUG !== $data['plugin'] || ! is_array( $data['charts'] ) ) {
			self::back( 'bad', 'advanced' );
		}
		if ( ! empty( $_POST['settings'] ) && isset( $data['options'] ) && is_array( $data['options'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_option( WBWSZ_Options::OPTION, WBWSZ_Options::sanitize( $data['options'] + WBWSZ_Options::all() ) );
		}
		$same = isset( $data['site'] ) && home_url() === $data['site'];
		$off  = false;
		foreach ( $data['charts'] as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$on = ! empty( $c['on'] );
			if ( ! $same ) { // Numbers of categories, products and pictures mean something else in another store.
				foreach ( array( 'cats', 'tags', 'brands', 'ids', 'cats_not', 'ids_not', 'image', 'fig_image' ) as $key ) {
					if ( ! empty( $c[ $key ] ) ) {
						unset( $c[ $key ] );
						$on  = false;
						$off = true;
					}
				}
			}
			WBWSZ_Charts::save( 0, isset( $c['title'] ) ? $c['title'] : '', $on, $c );
		}
		self::back( $off ? 'partly' : 'imported' );
	}

	/** The page inside the preview frame, made with the code of the store. */
	public static function preview() {
		check_ajax_referer( 'wbwsz_ajax', 'nonce' );
		if ( ! current_user_can( self::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( isset( $_POST[ WBWSZ_Options::OPTION ] ) && is_array( $_POST[ WBWSZ_Options::OPTION ] ) ) {
			WBWSZ_Options::pretend( WBWSZ_Options::sanitize( wp_unslash( $_POST[ WBWSZ_Options::OPTION ] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- that is what sanitize() does.
		}
		if ( 'auto' === WBWSZ_Options::get( 'start' ) ) { // The owner sees the numbers as typed.
			WBWSZ_Options::pretend( array( 'start' => 'own' ) + WBWSZ_Options::all() );
		}
		$data = self::json( 'data' );
		if ( null !== $data ) {
			$chart = array( 'id' => 0, 'title' => isset( $data['title'] ) && is_string( $data['title'] ) && '' !== trim( $data['title'] ) ? sanitize_text_field( $data['title'] ) : __( 'Size chart', 'wbw-size-chart' ) ) + WBWSZ_Charts::clean( $data );
		} else {
			$charts = array_filter( WBWSZ_Charts::all(), array( 'WBWSZ_Charts', 'filled' ) );
			$chart  = $charts ? reset( $charts ) : array( 'title' => WBWSZ_Templates::all()[0]['name'] ) + WBWSZ_Templates::all()[0]['chart'];
		}
		$open = isset( $_POST['open'] ) ? absint( $_POST['open'] ) : 0;
		$css  = WBWSZ_URL . 'assets/size-chart.css?ver=' . WBWSZ_VERSION;
		$text = '' !== $chart['button'] ? $chart['button'] : WBWSZ_Options::text( 't_button' );
		$html = '<!doctype html><html ' . get_language_attributes() . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="' . esc_url( $css ) . '"><style>' . WBWSZ_Options::css() . 'body{margin:0;background:#fff;color:#1f2937;font:16px/1.6 system-ui,sans-serif}.demo{display:grid;grid-template-columns:1fr 1fr;gap:40px;max-width:1000px;margin:auto;padding:40px}.demo svg.p{width:100%;border-radius:12px;background:#eef1f5;fill:#94a3b8}.demo h1{margin:0;font-size:32px;line-height:1.2}.demo .s{display:inline-block;margin:6px 6px 0 0;padding:8px 15px;border:1px solid #cbd5e1;border-radius:6px}.demo .b{display:inline-block;margin-top:14px;padding:12px 26px;border-radius:6px;background:#1f2937;color:#fff}.veil{position:fixed;inset:0;background:#000;opacity:var(--wbwsz-v)}.wbwsz-box{z-index:3}.is-button .veil,.is-button .wbwsz-box{display:none}@media(max-width:767px){.demo{grid-template-columns:1fr;gap:20px;padding:20px}}</style></head><body>';
		$html .= '<div class="demo"><svg class="p" viewBox="0 0 100 100" aria-hidden="true"><path d="M31 26 44 20q6 8 12 0l13 6 17 15-9 11-9-6v36H32V46l-9 6-9-11z"/></svg><div><h1>' . esc_html__( 'Everyday T-shirt', 'wbw-size-chart' ) . '</h1><p>' . wp_kses_post( wc_price( 24 ) ) . '</p><div><strong>' . esc_html__( 'Size', 'wbw-size-chart' ) . '</strong><br><span class="s">S</span><span class="s">M</span><span class="s">L</span><span class="s">XL</span></div><div class="wbwsz-btns">' . WBWSZ_View::button( 'demo', $text ) . '</div><span class="b">' . esc_html__( 'Add to cart', 'wbw-size-chart' ) . '</span></div></div><div class="veil"></div>';
		$html .= str_replace( '<dialog ', '<dialog open ', WBWSZ_View::dialog( 'demo', array( $chart ), $open ) );
		$html .= '<script src="' . esc_url( WBWSZ_URL . 'assets/size-chart.js?ver=' . WBWSZ_VERSION ) . '"></script></body></html>'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- a separate document.
		wp_send_json_success( $html );
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'charts'   => __( 'Size charts', 'wbw-size-chart' ),
			'general'  => __( 'General', 'wbw-size-chart' ),
			'design'   => __( 'Design', 'wbw-size-chart' ),
			'advanced' => __( 'Advanced', 'wbw-size-chart' ),
			'how-to'   => __( 'How to Use', 'wbw-size-chart' ),
		);
	}

	private static function field( $key, $f, $now ) {
		$id    = 'wbwsz_' . $key;
		$extra = isset( $f[4] ) ? $f[4] : array();
		$help  = isset( $extra['help'] ) ? '<p class="description" id="' . esc_attr( $id ) . '_h">' . esc_html( $extra['help'] ) . '</p>' : '';
		$data  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( WBWSZ_Options::OPTION . '[' . $key . ']' ) . '" data-key="' . esc_attr( $key ) . '"' . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '_h"' : '' );
		$row   = isset( $extra['group'] ) ? '<tr class="wbwsz-group"><td colspan="2"><h2>' . esc_html( $extra['group'] ) . '</h2></td></tr>' : '';
		if ( 'check' === $f[1] ) {
			return $row . '<tr><td colspan="2" class="wbwsz-ck"><label><input type="checkbox" value="1"' . $data . checked( $now, 1, false ) . '> ' . esc_html( $f[3] ) . '</label>' . $help . '</td></tr>';
		}
		$html = $row . '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[3] ) . '</label></th><td>';
		switch ( $f[1] ) {
			case 'select':
				$html .= self::select( $data, $extra['choices'], $now );
				break;
			case 'number':
				$html .= '<input type="number" class="small-text" min="' . (int) $extra['min'] . '" max="' . (int) $extra['max'] . '" value="' . (int) $now . '"' . $data . '>';
				break;
			case 'color':
				$html .= '<input type="text" class="wbwsz-color" value="' . esc_attr( $now ) . '" data-default-color="' . esc_attr( $f[2] ) . '"' . $data . '>';
				break;
			case 'text':
				$html .= '<input type="text" class="regular-text" maxlength="200" value="' . esc_attr( $now ) . '" placeholder="' . esc_attr( isset( $extra['hint'] ) ? $extra['hint'] : '' ) . '"' . $data . '>';
				break;
			default:
				$html .= '<textarea class="large-text code" rows="6"' . ( current_user_can( 'manage_options' ) ? '' : ' readonly' ) . $data . '>' . esc_textarea( $now ) . '</textarea>';
		}
		return $html . $help . '</td></tr>';
	}

	private static function select( $data, $choices, $now = '' ) {
		$html = '<select' . $data . '>';
		foreach ( $choices as $v => $label ) {
			$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $now, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	/** Options with the whole path of a category, such as Clothing › Shirts. */
	private static function terms( $tax, $chosen ) {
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
		$html = '';
		foreach ( $list as $id => $name ) {
			$html .= '<option value="' . (int) $id . '"' . selected( in_array( $id, $chosen, true ), true, false ) . '>' . esc_html( $name ) . '</option>';
		}
		return $html;
	}

	/** Where a chart is shown, in words. */
	private static function where( $c ) {
		if ( 'all' === $c['who'] ) {
			$text = __( 'All products', 'wbw-size-chart' );
		} elseif ( 'manual' === $c['who'] ) {
			return __( 'Only where I choose it', 'wbw-size-chart' );
		} else {
			$parts = array();
			foreach ( array( 'cats' => 'product_cat', 'tags' => 'product_tag', 'brands' => 'product_brand' ) as $key => $tax ) {
				$names = array();
				foreach ( $c[ $key ] as $id ) {
					$t = get_term( $id, $tax );
					if ( $t && ! is_wp_error( $t ) ) {
						$names[] = wp_specialchars_decode( $t->name, ENT_QUOTES );
					}
				}
				if ( $names ) {
					$parts[] = implode( ', ', array_slice( $names, 0, 4 ) ) . ( count( $names ) > 4 ? ' …' : '' );
				}
			}
			if ( $c['ids'] ) {
				/* translators: %d: number of products */
				$parts[] = sprintf( _n( '%d product', '%d products', count( $c['ids'] ), 'wbw-size-chart' ), count( $c['ids'] ) );
			}
			if ( ! $parts ) {
				return __( 'No products chosen yet', 'wbw-size-chart' );
			}
			$text = implode( ' · ', $parts );
		}
		return $text . ( $c['cats_not'] || $c['ids_not'] ? ' ' . __( '(with exceptions)', 'wbw-size-chart' ) : '' );
	}

	private static function act( $do, $id ) {
		return wp_nonce_url( add_query_arg( array( 'action' => 'wbwsz_do', 'do' => $do, 'id' => $id ), admin_url( 'admin-post.php' ) ), 'wbwsz_do_' . $id );
	}

	private static function charts() {
		$all = WBWSZ_Charts::all();
		echo '<div class="wbwsz-top"><h2>' . esc_html__( 'Your size charts', 'wbw-size-chart' ) . '</h2><a class="button button-primary" href="' . esc_url( self::url( array( 'chart' => 'new' ) ) ) . '">' . esc_html__( 'Add a size chart', 'wbw-size-chart' ) . '</a></div>';
		if ( ! $all ) {
			echo '<div class="wbwsz-empty">' . WBWSZ_Figures::icon( 'ruler' ) . '<h3>' . esc_html__( 'No size charts yet', 'wbw-size-chart' ) . '</h3><p>' . esc_html__( 'Start with a ready-made chart for clothing, shoes, gloves, hats or rings, or with an empty table.', 'wbw-size-chart' ) . '</p><a class="button button-primary button-large" href="' . esc_url( self::url( array( 'chart' => 'new' ) ) ) . '">' . esc_html__( 'Make your first chart', 'wbw-size-chart' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the icon is the plugin's own.
			return;
		}
		echo '<p class="description">' . esc_html__( 'When several charts fit a product, the ones higher in the list come first. Drag a row, or use its arrows.', 'wbw-size-chart' ) . '</p>';
		if ( count( $all ) > 8 ) {
			echo '<p><input type="search" class="regular-text wbwsz-find" placeholder="' . esc_attr__( 'Search charts…', 'wbw-size-chart' ) . '" aria-label="' . esc_attr__( 'Search charts', 'wbw-size-chart' ) . '"></p>';
		}
		echo '<table class="widefat wbwsz-list"><thead><tr><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Order', 'wbw-size-chart' ) . '</span></th><th scope="col">' . esc_html__( 'Title', 'wbw-size-chart' ) . '</th><th scope="col">' . esc_html__( 'Shown on', 'wbw-size-chart' ) . '</th><th scope="col">' . esc_html__( 'Shortcode', 'wbw-size-chart' ) . '</th><th scope="col">' . esc_html__( 'Status', 'wbw-size-chart' ) . '</th></tr></thead><tbody>';
		foreach ( $all as $c ) {
			$edit = self::url( array( 'chart' => $c['id'] ) );
			echo '<tr data-id="' . (int) $c['id'] . '"' . ( $c['on'] ? '' : ' class="is-off"' ) . '><td class="wbwsz-mv"><button type="button" data-go="up" aria-label="' . esc_attr__( 'Move up', 'wbw-size-chart' ) . '">↑</button><button type="button" data-go="down" aria-label="' . esc_attr__( 'Move down', 'wbw-size-chart' ) . '">↓</button></td>';
			echo '<td><a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( $c['title'] ) . '</a><div class="wbwsz-acts"><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'wbw-size-chart' ) . '</a> <a href="' . esc_url( self::act( 'copy', $c['id'] ) ) . '">' . esc_html__( 'Duplicate', 'wbw-size-chart' ) . '</a> <a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwsz_export', 'id' => $c['id'] ), admin_url( 'admin-post.php' ) ), 'wbwsz_export' ) ) . '">' . esc_html__( 'Export', 'wbw-size-chart' ) . '</a> <a class="is-del" href="' . esc_url( self::act( 'delete', $c['id'] ) ) . '">' . esc_html__( 'Delete', 'wbw-size-chart' ) . '</a></div></td>';
			echo '<td>' . esc_html( self::where( $c ) ) . '</td><td><code>[wbw_size_chart id="' . (int) $c['id'] . '"]</code></td>';
			echo '<td><a class="wbwsz-state" href="' . esc_url( self::act( $c['on'] ? 'off' : 'on', $c['id'] ) ) . '" aria-label="' . esc_attr( ( $c['on'] ? __( 'Turn off', 'wbw-size-chart' ) : __( 'Turn on', 'wbw-size-chart' ) ) . ': ' . $c['title'] ) . '">' . ( $c['on'] ? esc_html__( 'On', 'wbw-size-chart' ) : esc_html__( 'Off', 'wbw-size-chart' ) ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function hero( $title ) {
		?>
		<hr class="wp-header-end">
		<div class="wbwsz-hero">
			<div class="wbwsz-logo">WBW</div>
			<div class="wbwsz-hero-t">
				<h1><?php echo esc_html( $title ); ?> <span class="wbwsz-ver">v<?php echo esc_html( WBWSZ_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Size guides your shoppers can read on every screen.', 'wbw-size-chart' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwsz-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-size-chart' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		settings_errors();
		$note  = isset( $_GET['wbwsz_note'] ) && ! isset( $_GET['settings-updated'] ) ? sanitize_key( $_GET['wbwsz_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notes = array(
			'saved'    => array( 'success', __( 'The size chart was saved.', 'wbw-size-chart' ) ),
			'copied'   => array( 'success', __( 'This is the copy. It is off until you turn it on.', 'wbw-size-chart' ) ),
			'deleted'  => array( 'success', __( 'The size chart was deleted.', 'wbw-size-chart' ) ),
			'on'       => array( 'success', __( 'The size chart is on.', 'wbw-size-chart' ) ),
			'off'      => array( 'success', __( 'The size chart is off.', 'wbw-size-chart' ) ),
			'reset'    => array( 'success', __( 'All settings are back to their original values.', 'wbw-size-chart' ) ),
			'imported' => array( 'success', __( 'The size charts were added to your list.', 'wbw-size-chart' ) ),
			'partly'   => array( 'warning', __( 'The size charts were added. Those with their own pictures or with rules for categories, tags, brands or products are off: choose these again for this store and turn them on.', 'wbw-size-chart' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Size Chart. Nothing was changed.', 'wbw-size-chart' ) ),
			'failed'   => array( 'error', __( 'The size chart could not be saved or found. Try again.', 'wbw-size-chart' ) ),
		);
		if ( isset( $notes[ $note ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $notes[ $note ][0] ) . ' inline"><p>' . esc_html( $notes[ $note ][1] ) . '</p></div>';
		}
	}

	private static function stage( $design ) {
		?>
		<aside class="wbwsz-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-size-chart' ); ?>">
			<h2><?php esc_html_e( 'Preview', 'wbw-size-chart' ); ?></h2>
			<div class="wbwsz-tools2">
				<span role="group" aria-label="<?php esc_attr_e( 'Size', 'wbw-size-chart' ); ?>"><button type="button" class="button is-on" data-size="desk" aria-pressed="true"><?php esc_html_e( 'Computer', 'wbw-size-chart' ); ?></button><button type="button" class="button" data-size="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'wbw-size-chart' ); ?></button></span>
				<span role="group" aria-label="<?php esc_attr_e( 'Part', 'wbw-size-chart' ); ?>"><button type="button" class="button is-on" data-part="popup" aria-pressed="true"><?php esc_html_e( 'Popup', 'wbw-size-chart' ); ?></button><button type="button" class="button" data-part="button" aria-pressed="false"><?php esc_html_e( 'Button', 'wbw-size-chart' ); ?></button></span>
			</div>
			<div class="wbwsz-stagebox"><iframe class="wbwsz-stage" sandbox="allow-scripts" title="<?php esc_attr_e( 'Preview', 'wbw-size-chart' ); ?>"></iframe></div>
			<p class="wbwsz-fail" role="status"></p>
			<p class="description"><?php echo $design ? esc_html__( 'Changes at once, with your first chart. Save to use it in your store.', 'wbw-size-chart' ) : esc_html__( 'Changes while you type. Save to use it in your store.', 'wbw-size-chart' ); ?></p>
		</aside>
		<?php
	}

	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$id = self::editing();
		echo '<div class="wrap wbwsz-admin">';
		if ( $id ) {
			self::editor( $id );
			echo '</div>';
			return;
		}
		$o = WBWSZ_Options::all();
		self::hero( __( 'WBW Size Chart', 'wbw-size-chart' ) );
		?>
			<nav class="wbwsz-navtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-size-chart' ); ?>">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="wbwsz-body">
				<div class="wbwsz-col">
					<section data-panel="charts"><?php self::charts(); ?></section>
					<form method="post" action="options.php" id="wbwsz-form">
						<?php
						settings_fields( self::GROUP );
						foreach ( array( 'general', 'design', 'advanced' ) as $tab ) {
							echo '<section data-panel="' . esc_attr( $tab ) . '" hidden>';
							if ( 'design' === $tab ) {
								echo '<div class="wbwsz-designs" role="group" aria-label="' . esc_attr__( 'Ready-made designs', 'wbw-size-chart' ) . '"><span>' . esc_html__( 'Ready-made designs', 'wbw-size-chart' ) . '</span>';
								foreach ( WBWSZ_Options::designs() as $key => $d ) {
									$look = $d[1] + WBWSZ_Options::defaults();
									echo '<button type="button" class="button" data-design="' . esc_attr( $key ) . '"><i style="background:linear-gradient(' . esc_attr( $look['c_head'] ) . ' 50%,' . esc_attr( $look['c_stripe'] ) . ' 50%)"></i>' . esc_html( $d[0] ) . '</button>';
								}
								echo '</div>';
							}
							echo '<table class="form-table" role="presentation">';
							foreach ( WBWSZ_Options::schema() as $key => $f ) {
								if ( $tab === $f[0] ) {
									echo self::field( $key, $f, $o[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
								}
							}
							echo '</table></section>';
						}
						?>
						<div class="wbwsz-save" hidden><?php submit_button( __( 'Save changes', 'wbw-size-chart' ), 'primary large', 'submit', false ); ?></div>
					</form>
					<section data-panel="advanced" class="wbwsz-tools" hidden>
						<h2><?php esc_html_e( 'Export and import', 'wbw-size-chart' ); ?></h2>
						<p><?php esc_html_e( 'All size charts and settings as one file, for example for another store. An import adds charts and never replaces yours.', 'wbw-size-chart' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwsz_export"><?php wp_nonce_field( 'wbwsz_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-size-chart' ); ?></button></form>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="wbwsz_import"><?php wp_nonce_field( 'wbwsz_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-size-chart' ); ?>"> <label><input type="checkbox" name="settings" value="1"> <?php esc_html_e( 'Also use the settings of the file', 'wbw-size-chart' ); ?></label> <button class="button"><?php esc_html_e( 'Import', 'wbw-size-chart' ); ?></button></form>
						<h2><?php esc_html_e( 'Reset', 'wbw-size-chart' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwsz-reset"><input type="hidden" name="action" value="wbwsz_reset"><?php wp_nonce_field( 'wbwsz_reset' ); ?><button class="button"><?php esc_html_e( 'Reset settings', 'wbw-size-chart' ); ?></button></form>
					</section>
					<section data-panel="how-to" hidden><?php self::how_to(); ?></section>
				</div>
				<?php self::stage( true ); ?>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ editor */

	private static function editor( $id ) {
		$new = 'new' === $id;
		$c   = $new ? array( 'id' => 0, 'title' => '', 'on' => 1 ) + WBWSZ_Charts::defaults() : WBWSZ_Charts::get( $id );
		self::hero( $new ? __( 'New size chart', 'wbw-size-chart' ) : __( 'Edit size chart', 'wbw-size-chart' ) );
		$pic = static function ( $key ) {
			return '<div class="wbwsz-pickimg" data-pic="' . $key . '"><img alt="" src="" hidden><button type="button" class="button">' . esc_html__( 'Choose picture', 'wbw-size-chart' ) . '</button> <button type="button" class="button-link wbwsz-unpick" hidden>' . esc_html__( 'Remove', 'wbw-size-chart' ) . '</button></div>';
		};
		$figures = array( '' => __( 'None', 'wbw-size-chart' ) );
		foreach ( WBWSZ_Figures::all() as $key => $f ) {
			$figures[ $key ] = $f[0];
		}
		$figures['own'] = __( 'My own picture', 'wbw-size-chart' );
		$same           = array( '' => __( 'As in the settings', 'wbw-size-chart' ) );
		$multi          = static function ( $key, $label, $options, $class = 'wc-enhanced-select', $more = '' ) {
			return '<tr><th scope="row"><label for="wbwsz-' . $key . '">' . esc_html( $label ) . '</label></th><td><select multiple id="wbwsz-' . $key . '" data-c="' . $key . '" class="' . $class . '" style="width:100%" data-placeholder="' . esc_attr__( 'Search…', 'wbw-size-chart' ) . '"' . $more . '>' . $options . '</select></td></tr>';
		};
		$products = static function ( $ids ) {
			$html = '';
			foreach ( $ids as $one ) {
				$p     = wc_get_product( $one );
				$html .= '<option value="' . (int) $one . '" selected>' . esc_html( $p ? wp_strip_all_tags( $p->get_formatted_name() ) : '#' . $one ) . '</option>';
			}
			return $html;
		};
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the helpers above escape their texts.
		?>
		<p class="wbwsz-back"><a href="<?php echo esc_url( self::url() ); ?>">← <?php esc_html_e( 'All size charts', 'wbw-size-chart' ); ?></a></p>
		<noscript><p><?php esc_html_e( 'The editor needs JavaScript.', 'wbw-size-chart' ); ?></p></noscript>
		<?php if ( $new ) : ?>
		<div class="wbwsz-start"><h2><?php esc_html_e( 'What do you want to start with?', 'wbw-size-chart' ); ?></h2><p><?php esc_html_e( 'You can change everything. The ready-made numbers are common values: compare them with your own products before you publish.', 'wbw-size-chart' ); ?></p><div class="wbwsz-cards"></div></div>
		<?php endif; ?>
		<div class="wbwsz-body is-editor"<?php echo $new ? ' hidden' : ''; ?>>
			<form class="wbwsz-col" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwsz-chart">
				<input type="hidden" name="action" value="wbwsz_save"><input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>"><input type="hidden" name="data" value="">
				<?php wp_nonce_field( 'wbwsz_save' ); ?>
				<div class="wbwsz-titlerow"><p><label for="wbwsz-title"><?php esc_html_e( 'Title', 'wbw-size-chart' ); ?></label><input type="text" id="wbwsz-title" data-c="title" maxlength="200" value="<?php echo esc_attr( $c['title'] ); ?>"></p><label class="wbwsz-on"><input type="checkbox" data-c="on" <?php checked( $c['on'], 1 ); ?>> <?php esc_html_e( 'Shown in my store', 'wbw-size-chart' ); ?></label></div>
				<div class="wbwsz-warn" role="status"></div>

				<details open><summary><?php esc_html_e( 'Tables', 'wbw-size-chart' ); ?></summary><div class="wbwsz-pad">
					<div class="wbwsz-ttabs"><div class="wbwsz-tlist" role="tablist" aria-label="<?php esc_attr_e( 'Tables', 'wbw-size-chart' ); ?>"></div><button type="button" class="button wbwsz-addt">+ <?php esc_html_e( 'Add table', 'wbw-size-chart' ); ?></button></div>
					<div class="wbwsz-table1">
						<p class="wbwsz-two"><span><label for="wbwsz-tname"><?php esc_html_e( 'Name of this table', 'wbw-size-chart' ); ?></label><input type="text" id="wbwsz-tname" maxlength="200"></span><span><label for="wbwsz-tland"><?php esc_html_e( 'Open first for shoppers from', 'wbw-size-chart' ); ?></label><select id="wbwsz-tland" multiple class="wc-enhanced-select" style="width:100%" data-placeholder="<?php esc_attr_e( 'Any country', 'wbw-size-chart' ); ?>"></select></span></p>
						<div class="wbwsz-gridbox"></div>
						<p class="wbwsz-gridbtns"><button type="button" class="button wbwsz-addr">+ <?php esc_html_e( 'Row', 'wbw-size-chart' ); ?></button> <button type="button" class="button wbwsz-addc">+ <?php esc_html_e( 'Column', 'wbw-size-chart' ); ?></button> <button type="button" class="button wbwsz-turn"><?php esc_html_e( 'Swap rows and columns', 'wbw-size-chart' ); ?></button> <button type="button" class="button wbwsz-csvin"><?php esc_html_e( 'Import CSV', 'wbw-size-chart' ); ?></button> <button type="button" class="button wbwsz-csvout"><?php esc_html_e( 'Export CSV', 'wbw-size-chart' ); ?></button><input type="file" accept=".csv,.tsv,.txt,text/csv" hidden class="wbwsz-csvfile"> <button type="button" class="button-link button-link-delete wbwsz-delt"><?php esc_html_e( 'Delete table', 'wbw-size-chart' ); ?></button></p>
						<p class="description"><?php esc_html_e( 'Copy cells in Excel or Google Sheets and paste them into a cell here. Choose the unit of a column to let shoppers switch between cm and inches; choose “Text” for sizes such as M or 38.', 'wbw-size-chart' ); ?></p>
						<p><label for="wbwsz-tnote"><?php esc_html_e( 'Note below this table', 'wbw-size-chart' ); ?></label><textarea id="wbwsz-tnote" rows="2" class="large-text"></textarea></p>
					</div>
				</div></details>

				<details><summary><?php esc_html_e( 'How to measure', 'wbw-size-chart' ); ?></summary><div class="wbwsz-pad">
					<p class="wbwsz-two"><span><label for="wbwsz-figure"><?php esc_html_e( 'Drawing', 'wbw-size-chart' ); ?></label><?php echo self::select( ' id="wbwsz-figure" data-c="figure"', $figures, $c['figure'] ); ?></span></p>
					<div class="wbwsz-figown"><?php echo $pic( 'fig_image' ); ?></div>
					<p class="description"><?php esc_html_e( 'The letters in the drawing belong to the steps: A is the first step.', 'wbw-size-chart' ); ?></p>
					<ol class="wbwsz-steps1"></ol><button type="button" class="button wbwsz-adds">+ <?php esc_html_e( 'Add step', 'wbw-size-chart' ); ?></button>
				</div></details>

				<details><summary><?php esc_html_e( 'Text and picture', 'wbw-size-chart' ); ?></summary><div class="wbwsz-pad">
					<p><label for="wbwsz-intro"><?php esc_html_e( 'Text above the table', 'wbw-size-chart' ); ?></label><textarea id="wbwsz-intro" data-c="intro" rows="3" class="large-text"><?php echo esc_textarea( $c['intro'] ); ?></textarea><span class="description"><?php esc_html_e( 'Simple HTML such as links and bold text is allowed.', 'wbw-size-chart' ); ?></span></p>
					<p><strong><?php esc_html_e( 'Picture, for example a size guide of the maker', 'wbw-size-chart' ); ?></strong></p>
					<?php echo $pic( 'image' ); ?>
					<p><label for="wbwsz-ipos"><?php esc_html_e( 'Place of the picture', 'wbw-size-chart' ); ?></label><?php echo self::select( ' id="wbwsz-ipos" data-c="image_pos"', array( 'top' => __( 'Above the table', 'wbw-size-chart' ), 'bottom' => __( 'Below the table', 'wbw-size-chart' ) ), $c['image_pos'] ); ?></p>
				</div></details>

				<details open><summary><?php esc_html_e( 'Where is it shown?', 'wbw-size-chart' ); ?></summary><div class="wbwsz-pad">
					<p><label for="wbwsz-who"><?php esc_html_e( 'Products', 'wbw-size-chart' ); ?></label><?php echo self::select( ' id="wbwsz-who" data-c="who"', array( 'rules' => __( 'Chosen categories, tags, brands or products', 'wbw-size-chart' ), 'all' => __( 'All products', 'wbw-size-chart' ), 'manual' => __( 'Only where I choose it: in a product, by shortcode or in Elementor', 'wbw-size-chart' ) ), $c['who'] ); ?></p>
					<table class="form-table wbwsz-rules" role="presentation">
						<?php
						echo '<tbody data-who="rules">' . $multi( 'cats', __( 'Categories, with those below them', 'wbw-size-chart' ), self::terms( 'product_cat', $c['cats'] ) ) . $multi( 'tags', __( 'Tags', 'wbw-size-chart' ), self::terms( 'product_tag', $c['tags'] ) );
						if ( taxonomy_exists( 'product_brand' ) ) {
							echo $multi( 'brands', __( 'Brands', 'wbw-size-chart' ), self::terms( 'product_brand', $c['brands'] ) );
						}
						echo $multi( 'ids', __( 'Products', 'wbw-size-chart' ), $products( $c['ids'] ), 'wc-product-search', ' data-action="woocommerce_json_search_products"' ) . '</tbody><tbody data-who="rules all">';
						echo $multi( 'cats_not', __( 'Not in these categories', 'wbw-size-chart' ), self::terms( 'product_cat', $c['cats_not'] ) ) . $multi( 'ids_not', __( 'Not for these products', 'wbw-size-chart' ), $products( $c['ids_not'] ), 'wc-product-search', ' data-action="woocommerce_json_search_products"' ) . '</tbody>';
						?>
					</table>
				</div></details>

				<details><summary><?php esc_html_e( 'Button and popup of this chart', 'wbw-size-chart' ); ?></summary><div class="wbwsz-pad">
					<p><label for="wbwsz-button"><?php esc_html_e( 'Text of the button', 'wbw-size-chart' ); ?></label><input type="text" id="wbwsz-button" class="regular-text" data-c="button" maxlength="200" value="<?php echo esc_attr( $c['button'] ); ?>" placeholder="<?php echo esc_attr( WBWSZ_Options::text( 't_button' ) ); ?>"></p>
					<p><label for="wbwsz-place"><?php esc_html_e( 'Place on the product page', 'wbw-size-chart' ); ?></label><?php echo self::select( ' id="wbwsz-place" data-c="place"', $same + WBWSZ_Options::places(), $c['place'] ); ?></p>
					<p><label for="wbwsz-layout"><?php esc_html_e( 'Popup on computers', 'wbw-size-chart' ); ?></label><?php echo self::select( ' id="wbwsz-layout" data-c="layout"', $same + WBWSZ_Options::layouts(), $c['layout'] ); ?></p>
				</div></details>
				<div class="wbwsz-save is-stuck"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save size chart', 'wbw-size-chart' ); ?></button> <?php if ( ! $new ) : ?><code>[wbw_size_chart id="<?php echo (int) $c['id']; ?>"]</code><?php endif; ?></div>
			</form>
			<?php self::stage( false ); ?>
		</div>
		<?php
		// phpcs:enable
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Make a chart', 'wbw-size-chart' ), __( 'On the tab Size charts, click “Add a size chart” and choose a ready-made one.', 'wbw-size-chart' ) ),
			array( __( 'Enter your numbers', 'wbw-size-chart' ), __( 'Click a cell and type. You can also paste cells from Excel or Google Sheets, or import a CSV file.', 'wbw-size-chart' ) ),
			array( __( 'Choose the units', 'wbw-size-chart' ), __( 'Below the heading of a column, choose cm, mm, in, kg or lb. Shoppers can then switch, and the other unit is calculated.', 'wbw-size-chart' ) ),
			array( __( 'Explain how to measure', 'wbw-size-chart' ), __( 'Choose a drawing, or your own picture. The steps are filled in for you and you can change them.', 'wbw-size-chart' ) ),
			array( __( 'Choose the products', 'wbw-size-chart' ), __( 'Under “Where is it shown?”, choose categories, tags, brands or single products, and exceptions.', 'wbw-size-chart' ) ),
			array( __( 'Add country sizes', 'wbw-size-chart' ), __( 'Add one table for each country and choose “Open first for shoppers from”. Shoppers see the tables as tabs.', 'wbw-size-chart' ) ),
			array( __( 'Set place and design', 'wbw-size-chart' ), __( 'The tab General sets the place on the product page, the tab Design the button, popup and table.', 'wbw-size-chart' ) ),
			array( __( 'Make exceptions', 'wbw-size-chart' ), __( 'Edit a product and open Product data → Size chart: choose other charts for this product, or none.', 'wbw-size-chart' ) ),
			array( __( 'Renew your key', 'wbw-size-chart' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key no charts are shown; everything you made is kept.', 'wbw-size-chart' ) ),
		);
		echo '<ol class="wbwsz-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-size-chart' ) . '</h2><table class="widefat striped wbwsz-words"><tbody>';
		foreach ( array(
			'[wbw_size_chart]'                       => __( 'The charts of the product on this page', 'wbw-size-chart' ),
			'[wbw_size_chart id="12"]'               => __( 'A button that opens this chart, on any page', 'wbw-size-chart' ),
			'[wbw_size_chart id="12,15" text="Sizes"]' => __( 'Several charts in one popup, with your own text on the button', 'wbw-size-chart' ),
			'[wbw_size_chart id="12" show="open"]'   => __( 'The chart open on the page. Add title="no" to leave out the title.', 'wbw-size-chart' ),
			'[wbw_size_chart product="34"]'          => __( 'The charts of the product with this number', 'wbw-size-chart' ),
		) as $code => $text ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table><p>' . esc_html__( 'In Elementor, use the widget WBW Size Chart.', 'wbw-size-chart' ) . '</p><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-size-chart-plugin/">' . esc_html__( 'Full tutorial', 'wbw-size-chart' ) . '</a></p>';
	}
}
