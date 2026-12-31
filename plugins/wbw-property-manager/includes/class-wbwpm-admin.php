<?php
/**
 * Property editor: tabbed details box, gallery picker, admin columns,
 * quick featured toggle and duplicate action.
 *
 * @package WBWPropertyManager
 */

defined( 'ABSPATH' ) || exit;

class WBWPM_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . WBWPM_Data::POST_TYPE, array( __CLASS__, 'boxes' ) );
		// The classic screen keeps the description and the property tabs on one simple page for beginners.
		add_filter(
			'use_block_editor_for_post_type',
			static function ( $use, $type ) {
				return WBWPM_Data::POST_TYPE === $type ? (bool) apply_filters( 'wbw_pm_block_editor', false ) : $use;
			},
			10,
			2
		);
		add_action( 'save_post_' . WBWPM_Data::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . WBWPM_Data::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . WBWPM_Data::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'manage_edit-' . WBWPM_Data::POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'sort_query' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_wbwpm_duplicate', array( __CLASS__, 'duplicate' ) );
		add_action( 'wp_ajax_wbwpm_toggle_featured', array( __CLASS__, 'toggle_featured' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . WBWPM_Data::POST_TYPE, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . WBWPM_Data::POST_TYPE, array( __CLASS__, 'handle_bulk' ), 10, 3 );
	}

	/** Bulk editing: featured, verified and status for many properties at once. */
	public static function bulk_actions( $actions ) {
		$actions['wbwpm_feature']   = __( 'Mark as featured', 'wbw-property-manager' );
		$actions['wbwpm_unfeature'] = __( 'Remove featured', 'wbw-property-manager' );
		$actions['wbwpm_verify']    = __( 'Mark as verified', 'wbw-property-manager' );
		$actions['wbwpm_unverify']  = __( 'Remove verified', 'wbw-property-manager' );
		$statuses = get_terms( array( 'taxonomy' => 'wbw_property_status', 'hide_empty' => false ) );
		if ( ! is_wp_error( $statuses ) ) {
			foreach ( $statuses as $t ) {
				/* translators: %s: status name */
				$actions[ 'wbwpm_status_' . $t->term_id ] = sprintf( __( 'Set status: %s', 'wbw-property-manager' ), $t->name );
			}
		}
		return $actions;
	}

	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'wbwpm_' ) ) {
			return $redirect;
		}
		$done = 0;
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( 'wbwpm_feature' === $action || 'wbwpm_verify' === $action ) {
				update_post_meta( $id, 'wbwpm_feature' === $action ? '_wbw_featured' : '_wbw_verified', '1' );
			} elseif ( 'wbwpm_unfeature' === $action || 'wbwpm_unverify' === $action ) {
				delete_post_meta( $id, 'wbwpm_unfeature' === $action ? '_wbw_featured' : '_wbw_verified' );
			} elseif ( 0 === strpos( $action, 'wbwpm_status_' ) ) {
				wp_set_object_terms( $id, array( (int) substr( $action, 13 ) ), 'wbw_property_status' );
			}
			++$done;
		}
		return add_query_arg( 'wbwpm_bulk', $done, $redirect );
	}

	public static function title_placeholder( $text, $post ) {
		return WBWPM_Data::POST_TYPE === $post->post_type ? __( 'Property title, e.g. 3 Bed Apartment in Gulshan', 'wbw-property-manager' ) : $text;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || WBWPM_Data::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'wbwpm-admin', WBWPM_URL . 'assets/admin.css', array(), WBWPM_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'wbwpm-metabox', WBWPM_URL . 'assets/metabox.js', array( 'jquery', 'jquery-ui-sortable' ), WBWPM_VERSION, true );
			wp_localize_script(
				'wbwpm-metabox',
				'WBWPM',
				array(
					'pick'   => __( 'Choose images', 'wbw-property-manager' ),
					'use'    => __( 'Use these images', 'wbw-property-manager' ),
					'pick1'  => __( 'Choose file', 'wbw-property-manager' ),
					'remove' => __( 'Remove', 'wbw-property-manager' ),
				)
			);
		}
		if ( 'edit.php' === $hook ) {
			wp_enqueue_script( 'wbwpm-list', WBWPM_URL . 'assets/list.js', array( 'jquery' ), WBWPM_VERSION, true );
			wp_localize_script( 'wbwpm-list', 'WBWPM', array( 'nonce' => wp_create_nonce( 'wbwpm_featured' ) ) );
		}
	}

	public static function boxes() {
		add_meta_box( 'wbwpm-details', __( 'Property Details', 'wbw-property-manager' ), array( __CLASS__, 'render' ), WBWPM_Data::POST_TYPE, 'normal', 'high' );
	}

	public static function groups() {
		return array(
			'details'  => array( __( 'Details', 'wbw-property-manager' ), 'dashicons-clipboard' ),
			'location' => array( __( 'Location', 'wbw-property-manager' ), 'dashicons-location' ),
			'media'    => array( __( 'Gallery & Media', 'wbw-property-manager' ), 'dashicons-format-gallery' ),
			'contact'  => array( __( 'Agent / Contact', 'wbw-property-manager' ), 'dashicons-businessperson' ),
			'listing'  => array( __( 'Listing', 'wbw-property-manager' ), 'dashicons-star-filled' ),
		);
	}

	public static function render( $post ) {
		wp_nonce_field( 'wbwpm_save', 'wbwpm_nonce' );
		$fields = WBWPM_Data::fields();
		$o      = WBWPM_Data::options();
		echo '<div class="wbwpm-box"><nav class="wbwpm-box-tabs">';
		$first = true;
		foreach ( self::groups() as $g => $l ) {
			printf( '<a href="#" data-tab="%1$s" class="%2$s"><span class="dashicons %3$s"></span> %4$s</a>', esc_attr( $g ), $first ? 'is-active' : '', esc_attr( $l[1] ), esc_html( $l[0] ) );
			$first = false;
		}
		echo '</nav><div class="wbwpm-box-body">';
		$first = true;
		foreach ( self::groups() as $g => $l ) {
			echo '<div class="wbwpm-box-panel' . ( $first ? ' is-active' : '' ) . '" data-panel="' . esc_attr( $g ) . '"><div class="wbwpm-grid">';
			$first = false;
			if ( 'location' === $g ) {
				echo '<p class="wbwpm-full description">' . esc_html__( 'Pick the Division / District / Area in the "Locations" box on the right. Add latitude and longitude to show the property on a map.', 'wbw-property-manager' ) . '</p>';
			}
			foreach ( $fields as $key => $f ) {
				if ( $g !== $f['group'] ) {
					continue;
				}
				self::field( $post->ID, $key, $f, $o );
			}
			if ( 'location' === $g ) {
				echo '<p class="wbwpm-full"><a class="button" target="_blank" rel="noopener" href="https://www.openstreetmap.org/">' . esc_html__( 'Find coordinates on OpenStreetMap', 'wbw-property-manager' ) . '</a> <span class="description">' . esc_html__( 'Right-click the place → "Show address" shows the latitude and longitude.', 'wbw-property-manager' ) . '</span></p>';
			}
			echo '</div></div>';
		}
		echo '</div></div>';
	}

	private static function field( $post_id, $key, $f, $o ) {
		$name  = 'wbwpm[' . $key . ']';
		$value = get_post_meta( $post_id, '_wbw_' . $key, true );
		$id    = 'wbwpm_' . $key;
		$wide  = in_array( $f['type'], array( 'textarea', 'ids' ), true ) ? ' wbwpm-full' : '';
		echo '<div class="wbwpm-field' . esc_attr( $wide ) . '">';
		if ( 'bool' !== $f['type'] ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] );
			if ( 'price' === $key ) {
				echo ' <small>(' . esc_html( $o['currency'] ) . ')</small>';
			}
			echo '</label>';
		}
		switch ( $f['type'] ) {
			case 'select':
				if ( '' === (string) $value && 'size_unit' === $key ) {
					$value = $o['area_unit'];
				}
				if ( '' === (string) $value && 'land_unit' === $key ) {
					$value = $o['land_unit'];
				}
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '" ' . selected( (string) $value, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'textarea':
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'bool':
				echo '<label class="wbwpm-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, '1', false ) . '> <span>' . esc_html( $f['label'] ) . '</span></label>';
				break;
			case 'ids':
				$ids = WBWPM_Data::ids( $value );
				echo '<div class="wbwpm-gallery" data-multiple="1"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul class="wbwpm-thumbs">';
				foreach ( $ids as $aid ) {
					echo '<li data-id="' . esc_attr( $aid ) . '">' . wp_get_attachment_image( $aid, 'thumbnail' ) . '<button type="button" class="wbwpm-x" aria-label="' . esc_attr__( 'Remove', 'wbw-property-manager' ) . '">×</button></li>';
				}
				echo '</ul><button type="button" class="button wbwpm-pick">' . esc_html__( 'Add images', 'wbw-property-manager' ) . '</button> <span class="description">' . esc_html__( 'Drag to reorder.', 'wbw-property-manager' ) . '</span></div>';
				break;
			case 'media':
				$aid = absint( $value );
				echo '<div class="wbwpm-gallery wbwpm-single"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $aid ? $aid : '' ) . '"><ul class="wbwpm-thumbs">';
				if ( $aid ) {
					$img = wp_attachment_is_image( $aid ) ? wp_get_attachment_image( $aid, 'thumbnail' ) : '<span class="wbwpm-file">' . esc_html( basename( (string) get_attached_file( $aid ) ) ) . '</span>';
					echo '<li data-id="' . esc_attr( $aid ) . '">' . $img . '<button type="button" class="wbwpm-x" aria-label="' . esc_attr__( 'Remove', 'wbw-property-manager' ) . '">×</button></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</ul><button type="button" class="button wbwpm-pick">' . esc_html__( 'Choose file', 'wbw-property-manager' ) . '</button></div>';
				break;
			default:
				$type = in_array( $f['type'], array( 'number', 'url', 'email', 'date' ), true ) ? $f['type'] : 'text';
				$step = 'number' === $type ? ' step="any" min="0"' : '';
				echo '<input type="' . esc_attr( $type ) . '"' . $step . ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div>';
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwpm_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwpm_nonce'] ) ), 'wbwpm_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['wbwpm'] ) && is_array( $_POST['wbwpm'] ) ? wp_unslash( $_POST['wbwpm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		foreach ( WBWPM_Data::fields() as $key => $f ) {
			if ( 'hidden' === $f['group'] ) {
				continue;
			}
			$raw = isset( $in[ $key ] ) ? $in[ $key ] : '';
			$val = self::sanitize( $raw, $f );
			if ( '' === $val ) {
				delete_post_meta( $post_id, '_wbw_' . $key );
			} else {
				update_post_meta( $post_id, '_wbw_' . $key, $val );
			}
		}
		if ( 'publish' === $post->post_status ) {
			delete_post_meta( $post_id, '_wbw_expired' );
		}
		// New listings get the default expiry from Settings.
		$days = (int) WBWPM_Data::opt( 'expire_days' );
		if ( $days > 0 && '' === (string) get_post_meta( $post_id, '_wbw_expires', true ) && empty( $in['expires'] ) && ! get_post_meta( $post_id, '_wbw_expiry_set', true ) ) {
			update_post_meta( $post_id, '_wbw_expires', gmdate( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) );
			update_post_meta( $post_id, '_wbw_expiry_set', 1 );
		}
	}

	public static function sanitize( $raw, $f ) {
		$raw = is_array( $raw ) ? '' : (string) $raw;
		switch ( $f['type'] ) {
			case 'number':
				$raw = str_replace( array( ',', ' ' ), '', $raw );
				return is_numeric( $raw ) ? (string) ( 0 + $raw ) : '';
			case 'url':
				return esc_url_raw( trim( $raw ) );
			case 'email':
				return sanitize_email( $raw );
			case 'textarea':
				return sanitize_textarea_field( $raw );
			case 'bool':
				return $raw ? '1' : '';
			case 'ids':
				return implode( ',', WBWPM_Data::ids( $raw ) );
			case 'media':
				return absint( $raw ) ? (string) absint( $raw ) : '';
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
			case 'select':
				return isset( $f['options'][ $raw ] ) ? $raw : '';
			default:
				return sanitize_text_field( $raw );
		}
	}

	/* ------------------------------------------------------------ list table */

	public static function columns( $cols ) {
		$new = array();
		// Status and purpose show in their own columns; author and the status taxonomy column only crowd the title.
		unset( $cols['author'], $cols['taxonomy-wbw_property_status'] );
		foreach ( $cols as $k => $v ) {
			if ( 'title' === $k ) {
				$new['wbwpm_thumb'] = '<span class="screen-reader-text">' . esc_html__( 'Image', 'wbw-property-manager' ) . '</span>';
			}
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['wbwpm_code']     = __( 'ID', 'wbw-property-manager' );
				$new['wbwpm_price']    = __( 'Price', 'wbw-property-manager' );
				$new['wbwpm_status']   = __( 'Status', 'wbw-property-manager' );
				$new['wbwpm_featured'] = '<span class="dashicons dashicons-star-filled" title="' . esc_attr__( 'Featured', 'wbw-property-manager' ) . '"></span>';
				$new['wbwpm_views']    = __( 'Views', 'wbw-property-manager' );
			}
		}
		return $new;
	}

	public static function column( $col, $id ) {
		switch ( $col ) {
			case 'wbwpm_thumb':
				echo get_the_post_thumbnail( $id, array( 60, 60 ) ) ?: '<span class="wbwpm-noimg dashicons dashicons-admin-home"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'wbwpm_code':
				echo '<code>' . esc_html( get_post_meta( $id, '_wbw_code', true ) ) . '</code>';
				break;
			case 'wbwpm_price':
				echo esc_html( WBWPM_Data::format_price( $id ) );
				break;
			case 'wbwpm_status':
				$t = get_the_terms( $id, 'wbw_property_status' );
				echo $t && ! is_wp_error( $t ) ? '<span class="wbwpm-tag wbwpm-tag-' . esc_attr( $t[0]->slug ) . '">' . esc_html( $t[0]->name ) . '</span>' : '—';
				if ( get_post_meta( $id, '_wbw_expired', true ) ) {
					echo ' <span class="wbwpm-tag wbwpm-tag-sold">' . esc_html__( 'Expired', 'wbw-property-manager' ) . '</span>';
				}
				break;
			case 'wbwpm_featured':
				$on = (bool) get_post_meta( $id, '_wbw_featured', true );
				printf( '<a href="#" class="wbwpm-star%1$s" data-id="%2$d" title="%3$s"><span class="dashicons dashicons-star-%4$s"></span></a>', $on ? ' is-on' : '', (int) $id, esc_attr__( 'Click to feature / unfeature', 'wbw-property-manager' ), $on ? 'filled' : 'empty' );
				break;
			case 'wbwpm_views':
				echo (int) get_post_meta( $id, '_wbw_views', true );
				break;
		}
	}

	public static function sortable( $cols ) {
		$cols['wbwpm_price'] = 'wbwpm_price';
		$cols['wbwpm_views'] = 'wbwpm_views';
		$cols['wbwpm_code']  = 'wbwpm_code';
		return $cols;
	}

	public static function sort_query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || WBWPM_Data::POST_TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$map = array( 'wbwpm_price' => '_wbw_price', 'wbwpm_views' => '_wbw_views', 'wbwpm_code' => '_wbw_code' );
		$by  = $q->get( 'orderby' );
		if ( isset( $map[ $by ] ) ) {
			$q->set( 'meta_key', $map[ $by ] );
			$q->set( 'orderby', 'wbwpm_code' === $by ? 'meta_value' : 'meta_value_num' );
		}
	}

	public static function toggle_featured() {
		check_ajax_referer( 'wbwpm_featured', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
		$on = ! get_post_meta( $id, '_wbw_featured', true );
		if ( $on ) {
			update_post_meta( $id, '_wbw_featured', '1' );
		} else {
			delete_post_meta( $id, '_wbw_featured' );
		}
		wp_send_json_success( array( 'on' => $on ) );
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWPM_Data::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_posts' ) ) {
			return $actions;
		}
		$url                  = wp_nonce_url( admin_url( 'admin-post.php?action=wbwpm_duplicate&post=' . $post->ID ), 'wbwpm_duplicate_' . $post->ID );
		$label                = wbwpm_licensed() ? __( 'Duplicate', 'wbw-property-manager' ) : __( 'Duplicate (needs free key)', 'wbw-property-manager' );
		$actions['wbwpm_dup'] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'wbwpm_duplicate_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-property-manager' ) );
		}
		if ( ! wbwpm_licensed() ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE . '&wbwpm_msg=locked' ) );
			exit;
		}
		$new = self::copy_property( $id );
		wp_safe_redirect( $new ? admin_url( 'post.php?action=edit&post=' . $new ) : admin_url( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE ) );
		exit;
	}

	public static function copy_property( $id ) {
		$p = get_post( $id );
		if ( ! $p ) {
			return 0;
		}
		$new = wp_insert_post(
			array(
				'post_type'    => $p->post_type,
				'post_title'   => $p->post_title . ' ' . __( '(copy)', 'wbw-property-manager' ),
				'post_content' => $p->post_content,
				'post_excerpt' => $p->post_excerpt,
				'post_status'  => 'draft',
				'post_author'  => get_current_user_id(),
			)
		);
		if ( ! $new || is_wp_error( $new ) ) {
			return 0;
		}
		foreach ( get_post_meta( $id ) as $k => $vals ) {
			if ( in_array( $k, array( '_wbw_code', '_wbw_views', '_edit_lock', '_edit_last' ), true ) ) {
				continue;
			}
			foreach ( $vals as $v ) {
				add_post_meta( $new, $k, maybe_unserialize( $v ) );
			}
		}
		foreach ( array_keys( WBWPM_Data::taxonomies() ) as $tax ) {
			wp_set_object_terms( $new, wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) ), $tax );
		}
		return $new;
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || WBWPM_Data::POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( isset( $_GET['wbwpm_bulk'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %d: number of properties */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '%d properties updated.', 'wbw-property-manager' ), absint( $_GET['wbwpm_bulk'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_GET['wbwpm_msg'] ) && 'locked' === $_GET['wbwpm_msg'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Duplicating, CSV import / export and automatic expiry need the free WBW key.', 'wbw-property-manager' ) . ' <a href="' . esc_url( WBW_License_Client::renew_url( WBWPM_SLUG ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get free key →', 'wbw-property-manager' ) . '</a></p></div>';
		}
	}
}
