<?php
/**
 * Header & Footer in the dashboard: the list of templates, their rules, settings and help.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Admin {

	const PAGE = 'wbwhf';
	const CAP  = 'edit_theme_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWHF_FILE ), array( __CLASS__, 'links' ) );
		foreach ( array( 'new', 'save', 'do', 'export', 'import', 'options' ) as $a ) {
			add_action( 'admin_post_wbwhf_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
		add_action( 'wp_ajax_wbwhf_find', array( __CLASS__, 'find' ) );
		add_action( 'wp_ajax_wbwhf_order', array( __CLASS__, 'order' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent' ) );
	}

	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_menu_page( __( 'Header & Footer', 'wbw-header-footer-builder' ), __( 'Header & Footer', 'wbw-header-footer-builder' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ), 'dashicons-align-wide', 58.6 );
	}

	/** The WordPress screen of a template belongs to our menu. */
	public static function parent( $file ) {
		$screen = get_current_screen();
		return $screen && WBWHF_Templates::TYPE === $screen->post_type ? self::PAGE : $file;
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Templates', 'wbw-header-footer-builder' ) . '</a>' );
		}
		return $links;
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wbwhf-admin', WBWHF_URL . 'assets/admin.css', array(), WBWHF_VERSION );
		wp_enqueue_script( 'wbwhf-admin', WBWHF_URL . 'assets/admin.js', array(), WBWHF_VERSION, true );
		wp_localize_script(
			'wbwhf-admin',
			'wbwhfAdmin',
			array(
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( 'wbwhf_ajax' ),
				'none'   => __( 'Nothing found', 'wbw-header-footer-builder' ),
				'fail'   => __( 'This did not work. Reload the page and try again.', 'wbw-header-footer-builder' ),
				'remove' => __( 'Remove', 'wbw-header-footer-builder' ),
				'delete' => __( 'Delete this template for good? This cannot be undone.', 'wbw-header-footer-builder' ),
				'copied' => __( 'Copied', 'wbw-header-footer-builder' ),
				'leave'  => __( 'You have changes that are not saved.', 'wbw-header-footer-builder' ),
			)
		);
	}

	/* ------------------------------------------------------------ actions */

	private static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-header-footer-builder' ), 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( $note, $args = array(), $tab = '' ) {
		wp_safe_redirect( self::url( array( 'wbwhf_note' => $note ) + $args ) . ( $tab ? '#' . $tab : '' ) );
		exit;
	}

	public static function post_new() {
		self::check( 'wbwhf_new' );
		$key  = isset( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : '';
		$all  = WBWHF_Designs::all();
		$type = isset( $_POST['type'] ) ? sanitize_key( $_POST['type'] ) : 'header';
		if ( isset( $all[ $key ] ) ) {
			$id = WBWHF_Templates::create( $all[ $key ][1], array( 'type' => $all[ $key ][0] ) + $all[ $key ][2] + WBWHF_Templates::defaults(), WBWHF_Designs::elements( $key ) );
		} else {
			$types = WBWHF_Templates::types();
			$type  = isset( $types[ $type ] ) ? $type : 'header';
			$id    = WBWHF_Templates::create( $types[ $type ], array( 'type' => $type ) + WBWHF_Templates::defaults() );
		}
		if ( ! $id ) {
			self::back( 'failed' );
		}
		self::back( 'made', array( 'edit' => $id ) );
	}

	public static function post_save() {
		self::check( 'wbwhf_save' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! WBWHF_Templates::get( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			self::back( 'failed' );
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		wp_update_post( array( 'ID' => $id, 'post_title' => wp_slash( $title ), 'post_status' => 'publish' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WBWHF_Templates::clean().
		$raw = isset( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array();
		WBWHF_Templates::save( $id, $raw );
		if ( ! empty( $_POST['design'] ) ) {
			wp_safe_redirect( WBWHF_Front::edit_url( $id ) );
			exit;
		}
		$t = WBWHF_Templates::get( $id );
		self::back( $t['on'] && ! $t['in'] && 'block' !== $t['type'] ? 'nowhere' : 'saved', array( 'edit' => $id ) );
	}

	/** Small actions of the list. */
	public static function post_do() {
		self::check( 'wbwhf_do' );
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$t  = WBWHF_Templates::get( $id );
		if ( ! $t || ! current_user_can( 'edit_post', $id ) ) {
			self::back( 'failed' );
		}
		switch ( $do ) {
			case 'on':
			case 'off':
				$t['on'] = 'on' === $do ? 1 : 0;
				WBWHF_Templates::save( $id, $t );
				self::back( 'on' === $do && ! $t['in'] && 'block' !== $t['type'] ? 'nowhere' : $do );
				break;
			case 'copy':
				$t['on'] = 0;
				/* translators: %s: name of a template */
				$new = WBWHF_Templates::create( sprintf( __( '%s (copy)', 'wbw-header-footer-builder' ), $t['title'] ), $t, WBWHF_Templates::elements( $id ) );
				self::back( $new ? 'copied' : 'failed', $new ? array( 'edit' => $new ) : array() );
				break;
			case 'delete':
				self::back( wp_delete_post( $id, true ) ? 'deleted' : 'failed' );
		}
		self::back( 'failed' );
	}

	public static function order() {
		check_ajax_referer( 'wbwhf_ajax' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) ) : array();
		foreach ( array_values( $ids ) as $n => $id ) {
			if ( WBWHF_Templates::get( $id ) ) {
				wp_update_post( array( 'ID' => $id, 'menu_order' => $n ) );
			}
		}
		WBWHF_Templates::flush();
		wp_send_json_success();
	}

	/** Pages, posts, products and terms for the rules. */
	public static function find() {
		check_ajax_referer( 'wbwhf_ajax' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( $_POST['kind'] ) : '';
		$q    = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$out  = array();
		if ( in_array( $kind, array( 'post', 'child' ), true ) ) {
			$types = 'child' === $kind ? array( 'page' ) : array_keys( WBWHF_Rules::post_types() );
			$args  = array( 'post_type' => $types, 'post_status' => array( 'publish', 'private', 'draft' ), 'numberposts' => 20, 'orderby' => '' === $q ? 'date' : 'relevance', 's' => $q, 'search_columns' => array( 'post_title' ), 'suppress_filters' => false );
			foreach ( get_posts( $args ) as $p ) {
				$name  = get_post_type_object( $p->post_type )->labels->singular_name;
				$out[] = array( 'v' => $kind . ':' . $p->ID, 't' => WBWHF_Rules::label( $kind . ':' . $p->ID ), 'k' => $name );
			}
		} elseif ( in_array( $kind, array( 'term', 'in' ), true ) ) {
			$terms = get_terms( array( 'taxonomy' => array_keys( WBWHF_Rules::taxonomies() ), 'hide_empty' => false, 'number' => 20, 'search' => $q ) );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$out[] = array( 'v' => $kind . ':' . $term->term_id, 't' => WBWHF_Rules::label( $kind . ':' . $term->term_id ), 'k' => get_taxonomy( $term->taxonomy )->labels->singular_name );
			}
		}
		wp_send_json_success( $out );
	}

	public static function post_export() {
		self::check( 'wbwhf_export' );
		$one = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$out = array( 'plugin' => WBWHF_SLUG, 'version' => WBWHF_VERSION, 'site' => home_url( '/' ), 'templates' => array() );
		foreach ( WBWHF_Templates::all() as $id => $t ) {
			if ( ! $one || $one === $id ) {
				$set = array_intersect_key( $t, WBWHF_Templates::defaults() );
				$out['templates'][] = array( 'title' => $t['title'], 'settings' => $set, 'elements' => WBWHF_Templates::elements( $id ) );
			}
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbw-header-footer-' . wp_date( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function post_import() {
		self::check( 'wbwhf_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a path made by PHP.
		$file = isset( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && $_FILES['file']['size'] < 8 * MB_IN_BYTES ? $_FILES['file']['tmp_name'] : '';
		$data = $file ? json_decode( file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload.
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['templates'] ) || WBWHF_SLUG !== $data['plugin'] || ! is_array( $data['templates'] ) || ! $data['templates'] ) {
			self::back( 'bad', array(), 'settings' );
		}
		$same = isset( $data['site'] ) && home_url( '/' ) === $data['site'];
		$n    = 0;
		foreach ( array_reverse( array_slice( $data['templates'], 0, 200 ) ) as $t ) {
			if ( ! is_array( $t ) || ! isset( $t['title'], $t['settings'], $t['elements'] ) || ! is_string( $t['title'] ) || ! is_array( $t['settings'] ) || ! is_array( $t['elements'] ) ) {
				continue;
			}
			$set = array( 'on' => 0 ) + $t['settings'];
			if ( ! $same ) { // Numbers of pages and categories mean something else on another website.
				foreach ( array( 'in', 'out' ) as $k ) {
					$set[ $k ] = array_filter(
						isset( $set[ $k ] ) ? (array) $set[ $k ] : array(),
						static function ( $r ) {
							return is_string( $r ) && ! preg_match( '/^(post|child|term|in):/', $r );
						}
					);
				}
			}
			$n += WBWHF_Templates::create( sanitize_text_field( $t['title'] ), $set, $t['elements'] ) ? 1 : 0;
		}
		self::back( $n ? 'imported' : 'bad', array(), $n ? '' : 'settings' );
	}

	public static function post_options() {
		self::check( 'wbwhf_options' );
		$raw = isset( $_POST['o'] ) ? (array) wp_unslash( $_POST['o'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		$out = array( 'canvas' => empty( $raw['canvas'] ) ? 0 : 1, 'delete_data' => empty( $raw['delete_data'] ) ? 0 : 1 );
		foreach ( array( 'hide_header', 'hide_footer' ) as $k ) {
			$out[ $k ] = isset( $raw[ $k ] ) && is_string( $raw[ $k ] ) ? mb_substr( str_replace( array( '{', '}', '<', ';', '@' ), '', sanitize_text_field( $raw[ $k ] ) ), 0, 500 ) : '';
		}
		update_option( 'wbwhf_options', $out );
		self::back( 'options', array(), 'settings' );
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwhf_note'] ) ? sanitize_key( $_GET['wbwhf_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$list = array(
			'made'     => array( 'success', __( 'Your template is ready. Choose where it is shown, turn it on and save. Then design it in Elementor.', 'wbw-header-footer-builder' ) ),
			'saved'    => array( 'success', __( 'The template was saved.', 'wbw-header-footer-builder' ) ),
			'nowhere'  => array( 'warning', __( 'The template is on, but it is not shown yet: choose the pages under “Show on”.', 'wbw-header-footer-builder' ) ),
			'on'       => array( 'success', __( 'The template is on.', 'wbw-header-footer-builder' ) ),
			'off'      => array( 'success', __( 'The template is off.', 'wbw-header-footer-builder' ) ),
			'copied'   => array( 'success', __( 'This is the copy. It is off until you turn it on.', 'wbw-header-footer-builder' ) ),
			'deleted'  => array( 'success', __( 'The template was deleted.', 'wbw-header-footer-builder' ) ),
			'imported' => array( 'success', __( 'The templates were added. They are off: check where they are shown and turn them on.', 'wbw-header-footer-builder' ) ),
			'options'  => array( 'success', __( 'The settings were saved.', 'wbw-header-footer-builder' ) ),
			'bad'      => array( 'error', __( 'This is not an export file of WBW Header Footer Builder. Nothing was changed.', 'wbw-header-footer-builder' ) ),
			'failed'   => array( 'error', __( 'The template could not be saved or found. Try again.', 'wbw-header-footer-builder' ) ),
		);
		if ( isset( $list[ $note ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $list[ $note ][0] ) . ' inline"><p>' . esc_html( $list[ $note ][1] ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them.', 'wbw-header-footer-builder' ) . '</p></div>';
		}
	}

	private static function hero( $title ) {
		?>
		<hr class="wp-header-end">
		<div class="wbwhf-hero">
			<div class="wbwhf-logo">WBW</div>
			<div class="wbwhf-hero-t">
				<h1><?php echo esc_html( $title ); ?> <span class="wbwhf-ver">v<?php echo esc_html( WBWHF_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Headers and footers you design with Elementor.', 'wbw-header-footer-builder' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwhf-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-header-footer-builder' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$t  = $id ? WBWHF_Templates::get( $id ) : null;
		echo '<div class="wrap wbwhf-admin">';
		if ( $t ) {
			self::hero( $t['title'] );
			self::editor( $t );
			echo '</div>';
			return;
		}
		self::hero( __( 'WBW Header Footer Builder', 'wbw-header-footer-builder' ) );
		$tabs = array( 'templates' => __( 'Templates', 'wbw-header-footer-builder' ), 'new' => __( 'Add new', 'wbw-header-footer-builder' ), 'settings' => __( 'Settings', 'wbw-header-footer-builder' ), 'how-to' => __( 'How to use', 'wbw-header-footer-builder' ) );
		echo '<nav class="wbwhf-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-header-footer-builder' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwhf-body">';
		echo '<section data-panel="templates">';
		self::listing();
		echo '</section><section data-panel="new" hidden>';
		self::designs();
		echo '</section><section data-panel="settings" hidden>';
		self::settings();
		echo '</section><section data-panel="how-to" hidden>';
		self::how_to();
		echo '</section></div></div>';
	}

	private static function act( $do, $id, $label, $class = 'button-link' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( 'delete' === $do ? ' data-ask' : '' ) . '><input type="hidden" name="action" value="' . ( 'export' === $do ? 'wbwhf_export' : 'wbwhf_do' ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( 'export' === $do ? 'wbwhf_export' : 'wbwhf_do', '_wpnonce', false );
		echo '<button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	private static function where( $t ) {
		if ( 'block' === $t['type'] ) {
			return '<code>[wbw_template id="' . (int) $t['id'] . '"]</code>';
		}
		if ( ! $t['in'] ) {
			return '<em>' . esc_html__( 'No pages chosen', 'wbw-header-footer-builder' ) . '</em>';
		}
		$text = implode( ', ', array_map( array( 'WBWHF_Rules', 'label' ), $t['in'] ) );
		if ( $t['out'] ) {
			/* translators: %s: list of pages */
			$text .= '. ' . sprintf( __( 'Not on: %s', 'wbw-header-footer-builder' ), implode( ', ', array_map( array( 'WBWHF_Rules', 'label' ), $t['out'] ) ) );
		}
		return esc_html( $text );
	}

	private static function extras( $t ) {
		$out = array();
		if ( 'block' === $t['type'] ) {
			return '';
		}
		if ( $t['who'] ) {
			$out[] = implode( ', ', array_intersect_key( self::people(), array_flip( $t['who'] ) ) );
		}
		if ( count( $t['dev'] ) < 3 ) {
			$out[] = implode( ', ', array_intersect_key( WBWHF_Templates::devices(), array_flip( $t['dev'] ) ) );
		}
		if ( $t['from'] || $t['to'] ) {
			$f     = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
			$day   = static function ( $v ) use ( $f ) {
				return $v ? wp_date( $f, ( new DateTimeImmutable( $v, wp_timezone() ) )->getTimestamp() ) : '…';
			};
			$out[] = $day( $t['from'] ) . ' – ' . $day( $t['to'] );
		}
		if ( 'header' === $t['type'] && $t['over'] ) {
			$out[] = __( 'Transparent', 'wbw-header-footer-builder' );
		}
		if ( $t['sticky'] && in_array( $t['type'], array( 'header', 'above' ), true ) ) {
			$out[] = __( 'Sticky', 'wbw-header-footer-builder' );
		}
		return $out ? '<span class="wbwhf-tags"><span>' . implode( '</span><span>', array_map( 'esc_html', $out ) ) . '</span></span>' : '';
	}

	private static function listing() {
		$all   = WBWHF_Templates::all();
		$types = WBWHF_Templates::types();
		if ( ! $all ) {
			echo '<div class="wbwhf-empty"><h2>' . esc_html__( 'Your theme shows its own header and footer', 'wbw-header-footer-builder' ) . '</h2><p>' . esc_html__( 'Start with a ready-made design and change it in Elementor. Nothing of your theme is deleted: turn a template off and the theme’s header is back.', 'wbw-header-footer-builder' ) . '</p><p><a class="button button-primary button-hero" href="#new">' . esc_html__( 'Add your first template', 'wbw-header-footer-builder' ) . '</a></p></div>';
			return;
		}
		echo '<div class="wbwhf-top"><p>' . esc_html__( 'The template with the most exact rule is shown on a page. If two rules are equally exact, the upper template of this list is used.', 'wbw-header-footer-builder' ) . '</p><a class="button button-primary" href="#new">' . esc_html__( 'Add new', 'wbw-header-footer-builder' ) . '</a></div><p class="wbwhf-say" role="status"></p><ul class="wbwhf-list">';
		foreach ( $all as $id => $t ) {
			$url = self::url( array( 'edit' => $id ) );
			echo '<li data-id="' . (int) $id . '" class="' . ( $t['on'] || 'block' === $t['type'] ? '' : 'is-off' ) . '"><div class="wbwhf-shot"><iframe loading="lazy" tabindex="-1" title="' . esc_attr( $t['title'] ) . '" src="' . esc_url( self::shot( $id ) ) . '"></iframe><a href="' . esc_url( WBWHF_Front::edit_url( $id ) ) . '" tabindex="-1" aria-hidden="true"></a></div>';
			echo '<div class="wbwhf-info"><span class="wbwhf-kind k-' . esc_attr( $t['type'] ) . '">' . esc_html( $types[ $t['type'] ] ) . '</span><h3><a href="' . esc_url( $url ) . '">' . esc_html( $t['title'] ) . '</a></h3><p>' . self::where( $t ) . '</p>' . self::extras( $t ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in where() and extras().
			echo '<div class="wbwhf-acts"><div class="wbwhf-main">';
			if ( 'block' !== $t['type'] ) {
				self::act( $t['on'] ? 'off' : 'on', $id, $t['on'] ? __( 'On', 'wbw-header-footer-builder' ) : __( 'Off', 'wbw-header-footer-builder' ), 'wbwhf-switch' . ( $t['on'] ? ' is-on' : '' ) );
			}
			echo '<a class="button button-primary" href="' . esc_url( WBWHF_Front::edit_url( $id ) ) . '">' . esc_html__( 'Design in Elementor', 'wbw-header-footer-builder' ) . '</a><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Rules', 'wbw-header-footer-builder' ) . '</a></div><div class="wbwhf-more">';
			self::act( 'copy', $id, __( 'Copy', 'wbw-header-footer-builder' ) );
			self::act( 'export', $id, __( 'Export', 'wbw-header-footer-builder' ) );
			self::act( 'delete', $id, __( 'Delete', 'wbw-header-footer-builder' ), 'button-link is-del' );
			/* translators: %s: name of a template */
			echo '<button type="button" class="wbwhf-mv" data-mv="-1" aria-label="' . esc_attr( sprintf( __( 'Move %s up', 'wbw-header-footer-builder' ), $t['title'] ) ) . '">↑</button><button type="button" class="wbwhf-mv" data-mv="1" aria-label="' . esc_attr( sprintf( __( 'Move %s down', 'wbw-header-footer-builder' ), $t['title'] ) ) . '">↓</button></div></div></li>';
		}
		echo '</ul>';
	}

	/** The page of a template, for the small picture in the list. */
	private static function shot( $id ) {
		return add_query_arg( array( 'post_type' => WBWHF_Templates::TYPE, 'p' => (int) $id, 'wbwhf_shot' => 1 ), home_url( '/' ) );
	}

	private static function designs() {
		$types = WBWHF_Templates::types();
		$help  = array(
			'header' => __( 'Takes the place of your theme’s header.', 'wbw-header-footer-builder' ),
			'above'  => __( 'A thin bar at the very top, above any header.', 'wbw-header-footer-builder' ),
			'footer' => __( 'Takes the place of your theme’s footer.', 'wbw-header-footer-builder' ),
			'before' => __( 'Between the page and the footer.', 'wbw-header-footer-builder' ),
			'block'  => __( 'For mega menus, the phone menu, or anywhere with a shortcode.', 'wbw-header-footer-builder' ),
		);
		echo '<h2>' . esc_html__( 'What do you want to add?', 'wbw-header-footer-builder' ) . '</h2><p>' . esc_html__( 'The designs use your own logo and menu. You can change everything in Elementor.', 'wbw-header-footer-builder' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwhf-new"><input type="hidden" name="action" value="wbwhf_new">';
		wp_nonce_field( 'wbwhf_new' );
		foreach ( $types as $type => $label ) {
			echo '<fieldset><legend>' . esc_html( $label ) . '</legend><p>' . esc_html( $help[ $type ] ) . '</p><div class="wbwhf-grid">';
			foreach ( WBWHF_Designs::all() as $key => $d ) {
				if ( $type === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWHF_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="200"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '<button name="type" value="' . esc_attr( $type ) . '" class="is-blank"><i aria-hidden="true">+</i><span>' . esc_html__( 'Empty template', 'wbw-header-footer-builder' ) . '</span></button></div></fieldset>';
		}
		echo '</form>';
	}

	private static function people() {
		$out = array( 'out' => __( 'Visitors who are not logged in', 'wbw-header-footer-builder' ), 'in' => __( 'Everyone who is logged in', 'wbw-header-footer-builder' ) );
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$out[ 'role-' . sanitize_key( $key ) ] = translate_user_role( $name );
		}
		return $out;
	}

	private static function rules( $key, $title, $help, $list ) {
		echo '<div class="wbwhf-rules" data-rules="' . esc_attr( $key ) . '"><h3 id="wbwhf-l-' . esc_attr( $key ) . '">' . esc_html( $title ) . '</h3><p class="description">' . esc_html( $help ) . '</p><ul class="wbwhf-chips">';
		foreach ( $list as $r ) {
			$label = WBWHF_Rules::label( $r );
			/* translators: %s: name of a page */
			echo '<li><input type="hidden" name="t[' . esc_attr( $key ) . '][]" value="' . esc_attr( $r ) . '"><span>' . esc_html( $label ) . '</span><button type="button" aria-label="' . esc_attr( __( 'Remove', 'wbw-header-footer-builder' ) . ' ' . $label ) . '">×</button></li>';
		}
		echo '</ul><select aria-labelledby="wbwhf-l-' . esc_attr( $key ) . '"><option value="">' . esc_html__( 'Add pages…', 'wbw-header-footer-builder' ) . '</option><optgroup label="' . esc_attr__( 'Look for', 'wbw-header-footer-builder' ) . '">';
		foreach ( WBWHF_Rules::finders() as $v => $l ) {
			echo '<option value="find:' . esc_attr( $v ) . '">' . esc_html( $l ) . '</option>';
		}
		echo '</optgroup>';
		foreach ( WBWHF_Rules::choices() as $group => $items ) {
			echo '<optgroup label="' . esc_attr( $group ) . '">';
			foreach ( $items as $v => $l ) {
				echo '<option value="' . esc_attr( $v ) . '">' . esc_html( $l ) . '</option>';
			}
			echo '</optgroup>';
		}
		echo '</select><div class="wbwhf-find" hidden><input type="search" placeholder="' . esc_attr__( 'Type a name…', 'wbw-header-footer-builder' ) . '" aria-label="' . esc_attr__( 'Name', 'wbw-header-footer-builder' ) . '" autocomplete="off"><ul></ul></div></div>';
	}

	private static function checks( $name, $all, $now ) {
		foreach ( $all as $v => $l ) {
			echo '<label><input type="checkbox" name="t[' . esc_attr( $name ) . '][]" value="' . esc_attr( $v ) . '"' . checked( in_array( $v, $now, true ), true, false ) . '> ' . esc_html( $l ) . '</label>';
		}
	}

	private static function editor( $t ) {
		$n = 'block' === $t['type'];
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwhf-body is-editor" id="wbwhf-form">
			<input type="hidden" name="action" value="wbwhf_save"><input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>">
			<?php wp_nonce_field( 'wbwhf_save' ); ?>
			<p><a href="<?php echo esc_url( self::url() ); ?>">← <?php esc_html_e( 'All templates', 'wbw-header-footer-builder' ); ?></a></p>
			<div class="wbwhf-shot is-big"><iframe tabindex="-1" title="<?php echo esc_attr( $t['title'] ); ?>" src="<?php echo esc_url( self::shot( $t['id'] ) ); ?>"></iframe></div>
			<div class="wbwhf-line">
				<label><?php esc_html_e( 'Name', 'wbw-header-footer-builder' ); ?><input type="text" name="title" value="<?php echo esc_attr( $t['title'] ); ?>" class="regular-text"></label>
				<label><?php esc_html_e( 'Kind', 'wbw-header-footer-builder' ); ?><select name="t[type]" id="wbwhf-type">
				<?php foreach ( WBWHF_Templates::types() as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $t['type'] ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
				</select></label>
				<label class="wbwhf-onoff" data-for="header above footer before"><input type="checkbox" name="t[on]" value="1" <?php checked( $t['on'] ); ?>> <?php esc_html_e( 'Turned on', 'wbw-header-footer-builder' ); ?></label>
			</div>
			<div data-for="block"<?php echo $n ? '' : ' hidden'; ?>>
				<h2><?php esc_html_e( 'Use this block', 'wbw-header-footer-builder' ); ?></h2>
				<p><?php esc_html_e( 'As a mega menu: open Appearance > Menus, open an item of the first level and choose this block. In the phone menu: choose it in the WBW Menu widget. In Elementor: use the WBW Template widget. Anywhere else, use this shortcode:', 'wbw-header-footer-builder' ); ?></p>
				<p><code id="wbwhf-code">[wbw_template id="<?php echo (int) $t['id']; ?>"]</code> <button type="button" class="button" data-copy="wbwhf-code"><?php esc_html_e( 'Copy', 'wbw-header-footer-builder' ); ?></button></p>
			</div>
			<div data-for="header above footer before"<?php echo $n ? ' hidden' : ''; ?>>
				<h2><?php esc_html_e( 'Where', 'wbw-header-footer-builder' ); ?></h2>
				<div class="wbwhf-two">
				<?php
				self::rules( 'in', __( 'Show on', 'wbw-header-footer-builder' ), __( 'Choose at least one, for example “The whole website”.', 'wbw-header-footer-builder' ), $t['in'] );
				self::rules( 'out', __( 'But not on', 'wbw-header-footer-builder' ), __( 'Exceptions. These pages use another template or your theme.', 'wbw-header-footer-builder' ), $t['out'] );
				?>
				</div>
				<h2><?php esc_html_e( 'For whom, on which devices and when', 'wbw-header-footer-builder' ); ?></h2>
				<div class="wbwhf-two">
					<fieldset><legend><?php esc_html_e( 'For whom', 'wbw-header-footer-builder' ); ?></legend><p class="description"><?php esc_html_e( 'Choose nothing to show it to everyone.', 'wbw-header-footer-builder' ); ?></p><div class="wbwhf-checks"><?php self::checks( 'who', self::people(), $t['who'] ); ?></div></fieldset>
					<div>
						<fieldset><legend><?php esc_html_e( 'Devices', 'wbw-header-footer-builder' ); ?></legend><p class="description"><?php esc_html_e( 'You can make one header for computers and another one for phones.', 'wbw-header-footer-builder' ); ?></p><div class="wbwhf-checks is-row"><?php self::checks( 'dev', WBWHF_Templates::devices(), $t['dev'] ); ?></div></fieldset>
						<fieldset><legend><?php esc_html_e( 'Dates', 'wbw-header-footer-builder' ); ?></legend><p class="description">
						<?php
						/* translators: %s: time zone of the website */
						echo esc_html( sprintf( __( 'For example for a sale. Empty: always. Time zone: %s.', 'wbw-header-footer-builder' ), wp_timezone_string() ) );
						?>
						</p><div class="wbwhf-line"><label><?php esc_html_e( 'From', 'wbw-header-footer-builder' ); ?><input type="datetime-local" name="t[from]" value="<?php echo esc_attr( $t['from'] ); ?>"></label><label><?php esc_html_e( 'Until', 'wbw-header-footer-builder' ); ?><input type="datetime-local" name="t[to]" value="<?php echo esc_attr( $t['to'] ); ?>"></label></div></fieldset>
					</div>
				</div>
			</div>
			<div data-for="header above"<?php echo in_array( $t['type'], array( 'header', 'above' ), true ) ? '' : ' hidden'; ?>>
				<h2><?php esc_html_e( 'Behaviour', 'wbw-header-footer-builder' ); ?></h2>
				<p data-for="header"<?php echo 'header' === $t['type'] ? '' : ' hidden'; ?>><label><input type="checkbox" name="t[over]" value="1" <?php checked( $t['over'] ); ?>> <strong><?php esc_html_e( 'Transparent', 'wbw-header-footer-builder' ); ?></strong>: <?php esc_html_e( 'the page begins behind the header. Leave the background in Elementor empty.', 'wbw-header-footer-builder' ); ?></label></p>
				<div class="wbwhf-line">
					<label><?php esc_html_e( 'When scrolling', 'wbw-header-footer-builder' ); ?><select name="t[sticky]" id="wbwhf-sticky">
					<?php foreach ( array( '' => __( 'Scrolls away with the page', 'wbw-header-footer-builder' ), 'always' => __( 'Sticky: always at the top', 'wbw-header-footer-builder' ), 'up' => __( 'Sticky: comes back when scrolling up', 'wbw-header-footer-builder' ) ) as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $t['sticky'] ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
					</select></label>
				</div>
				<div data-sticky<?php echo $t['sticky'] ? '' : ' hidden'; ?>>
					<fieldset><legend><?php esc_html_e( 'Sticky on', 'wbw-header-footer-builder' ); ?></legend><div class="wbwhf-checks is-row"><?php self::checks( 'sdev', WBWHF_Templates::devices(), $t['sdev'] ); ?></div></fieldset>
					<h3><?php esc_html_e( 'Look while it is sticky', 'wbw-header-footer-builder' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Empty fields change nothing.', 'wbw-header-footer-builder' ); ?></p>
					<div class="wbwhf-line">
					<?php foreach ( array( 'sbg' => array( __( 'Background', 'wbw-header-footer-builder' ), '#ffffff' ), 'stext' => array( __( 'Text of logo, menu and icons', 'wbw-header-footer-builder' ), '#111827' ) ) as $k => $f ) : ?>
						<label class="wbwhf-col"><?php echo esc_html( $f[0] ); ?><span><input type="color" value="<?php echo esc_attr( preg_match( '/^#[0-9a-f]{6}$/', $t[ $k ] ) ? $t[ $k ] : $f[1] ); ?>" tabindex="-1" aria-hidden="true"><input type="text" name="t[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $t[ $k ] ); ?>" placeholder="<?php echo esc_attr( $f[1] ); ?>" maxlength="9"></span></label>
					<?php endforeach; ?>
						<label><?php esc_html_e( 'Space above and below (px)', 'wbw-header-footer-builder' ); ?><input type="number" name="t[spad]" value="<?php echo esc_attr( $t['spad'] ); ?>" min="0" max="80"></label>
						<label><?php esc_html_e( 'Width of the logo (px)', 'wbw-header-footer-builder' ); ?><input type="number" name="t[slogo]" value="<?php echo esc_attr( $t['slogo'] ); ?>" min="0" max="600"></label>
						<label class="wbwhf-onoff"><input type="checkbox" name="t[shadow]" value="1" <?php checked( $t['shadow'] ); ?>> <?php esc_html_e( 'Shadow', 'wbw-header-footer-builder' ); ?></label>
					</div>
				</div>
				<details><summary><?php esc_html_e( 'If something covers the header', 'wbw-header-footer-builder' ); ?></summary><p><label><?php esc_html_e( 'Layer (z-index), normally 1000', 'wbw-header-footer-builder' ); ?> <input type="number" name="t[z]" value="<?php echo (int) $t['z']; ?>" min="1" max="99990"></label></p></details>
			</div>
			<div class="wbwhf-save"><button class="button button-primary button-large"><?php esc_html_e( 'Save', 'wbw-header-footer-builder' ); ?></button> <button class="button button-large" name="design" value="1"><?php esc_html_e( 'Save and design in Elementor', 'wbw-header-footer-builder' ); ?></button></div>
		</form>
		<?php
	}

	private static function settings() {
		$o = WBWHF_Front::options();
		$p = admin_url( 'admin-post.php' );
		?>
		<form method="post" action="<?php echo esc_url( $p ); ?>"><input type="hidden" name="action" value="wbwhf_options"><?php wp_nonce_field( 'wbwhf_options' ); ?>
			<h2><?php esc_html_e( 'If you still see the header or footer of your theme', 'wbw-header-footer-builder' ); ?></h2>
			<p><?php esc_html_e( 'Most themes work without this. If yours shows two headers, write the CSS class or id of the old one here, for example .my-header or #top. Separate several with commas. They are hidden only on pages where one of your templates takes their place.', 'wbw-header-footer-builder' ); ?></p>
			<div class="wbwhf-line"><label><?php esc_html_e( 'Also hide with my header', 'wbw-header-footer-builder' ); ?><input type="text" name="o[hide_header]" value="<?php echo esc_attr( $o['hide_header'] ); ?>" class="regular-text"></label><label><?php esc_html_e( 'Also hide with my footer', 'wbw-header-footer-builder' ); ?><input type="text" name="o[hide_footer]" value="<?php echo esc_attr( $o['hide_footer'] ); ?>" class="regular-text"></label></div>
			<h2><?php esc_html_e( 'More', 'wbw-header-footer-builder' ); ?></h2>
			<p><label><input type="checkbox" name="o[canvas]" value="1" <?php checked( $o['canvas'] ); ?>> <?php esc_html_e( 'Also show my templates on pages with the layout “Elementor Canvas” (normally these pages are empty on purpose)', 'wbw-header-footer-builder' ); ?></label></p>
			<p><label><input type="checkbox" name="o[delete_data]" value="1" <?php checked( $o['delete_data'] ); ?>> <?php esc_html_e( 'Delete all templates and settings when I delete the plugin', 'wbw-header-footer-builder' ); ?></label></p>
			<p><button class="button button-primary"><?php esc_html_e( 'Save settings', 'wbw-header-footer-builder' ); ?></button></p>
		</form>
		<h2><?php esc_html_e( 'Export and import', 'wbw-header-footer-builder' ); ?></h2>
		<p><?php esc_html_e( 'All templates as one file, for example for another website. An import adds templates and never replaces yours. Pictures stay on the old website: choose them again in Elementor.', 'wbw-header-footer-builder' ); ?></p>
		<div class="wbwhf-tools"><form method="post" action="<?php echo esc_url( $p ); ?>"><input type="hidden" name="action" value="wbwhf_export"><?php wp_nonce_field( 'wbwhf_export' ); ?><button class="button"><?php esc_html_e( 'Download export file', 'wbw-header-footer-builder' ); ?></button></form>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $p ); ?>"><input type="hidden" name="action" value="wbwhf_import"><?php wp_nonce_field( 'wbwhf_import' ); ?><input type="file" name="file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Export file', 'wbw-header-footer-builder' ); ?>"> <button class="button"><?php esc_html_e( 'Import', 'wbw-header-footer-builder' ); ?></button></form></div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set your logo and menu', 'wbw-header-footer-builder' ), __( 'The designs use the logo of your website and the menus under Appearance > Menus.', 'wbw-header-footer-builder' ) ),
			array( __( 'Add a header', 'wbw-header-footer-builder' ), __( 'Open “Add new” and click a design. It is off, so your visitors see nothing yet.', 'wbw-header-footer-builder' ) ),
			array( __( 'Choose where it is shown', 'wbw-header-footer-builder' ), __( 'Under “Show on” choose “The whole website”, check “Turned on” and save.', 'wbw-header-footer-builder' ) ),
			array( __( 'Design it', 'wbw-header-footer-builder' ), __( 'Click “Design in Elementor”. The group “WBW Header & Footer” has the logo, menu, search, cart, account and copyright widgets. All other Elementor widgets work too.', 'wbw-header-footer-builder' ) ),
			array( __( 'Add another header', 'wbw-header-footer-builder' ), __( 'For example a transparent one for “Home page”. The more exact rule wins, so the other header stays on all other pages.', 'wbw-header-footer-builder' ) ),
			array( __( 'Make a mega menu', 'wbw-header-footer-builder' ), __( 'Add a “Block”, then choose it in an item of your menu under Appearance > Menus. There you can also give an item a badge.', 'wbw-header-footer-builder' ) ),
			array( __( 'Check it on a phone', 'wbw-header-footer-builder' ), __( 'In the menu widget, choose from which width the menu button is shown and what it opens.', 'wbw-header-footer-builder' ) ),
			array( __( 'Find the right template', 'wbw-header-footer-builder' ), __( 'Look at any page of your website: “Header & Footer” in the bar at the top names the templates of this page.', 'wbw-header-footer-builder' ) ),
		);
		echo '<h2>' . esc_html__( 'How to use', 'wbw-header-footer-builder' ) . '</h2><ol class="wbwhf-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><p><a href="https://webbuilderwordpress.com/wbw-header-footer-builder-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Full tutorial with pictures', 'wbw-header-footer-builder' ) . '</a></p>';
	}
}
