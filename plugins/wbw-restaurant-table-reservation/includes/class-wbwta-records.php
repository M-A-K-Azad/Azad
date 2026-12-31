<?php
/**
 * The entries of this plugin: how they are stored, edited, listed, exported and imported.
 *
 * @package WBWTA
 */

defined( 'ABSPATH' ) || exit;

class WBWTA_Records {

	const MAX_ROWS = 2000;

	/** True while the plugin itself saves an entry. */
	private static $busy = false;
	private static $held = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_action( 'wp_loaded', array( __CLASS__, 'rules' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'deleted' ) );
		if ( ! is_admin() ) {
			return;
		}
		foreach ( array_keys( WBWTA_Plugin::types() ) as $type ) {
			add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'boxes' ) );
			add_action( 'save_post_' . $type, array( __CLASS__, 'save' ), 10, 2 );
			add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			add_filter( 'manage_edit-' . $type . '_sortable_columns', array( __CLASS__, 'sortable' ) );
		}
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'post_data' ), 10, 2 );
		add_action( 'edit_form_after_title', array( __CLASS__, 'heading' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'list_query' ) );
		add_filter( 'posts_search', array( __CLASS__, 'search' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'export_button' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_wbwta_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwta_import', array( __CLASS__, 'import' ) );
	}

	public static function type( $type ) {
		$all = WBWTA_Plugin::types();
		return isset( $all[ $type ] ) ? $all[ $type ] : null;
	}

	public static function register() {
		$first = key( WBWTA_Plugin::types() );
		foreach ( WBWTA_Plugin::types() as $type => $t ) {
			$public  = ! empty( $t['public'] );
			$one     = $t['one'];
			$many    = $t['many'];
			$cap     = $public ? 'edit_posts' : 'edit_others_posts';
			$support = array();
			foreach ( array( 'title' => empty( $t['title'] ), 'editor' => ! empty( $t['editor'] ), 'thumbnail' => ! empty( $t['picture'] ), 'excerpt' => ! empty( $t['excerpt'] ) ) as $s => $on ) {
				if ( $on ) {
					$support[] = $s;
				}
			}
			$args = array(
				'labels'              => array(
					'name'               => $many,
					'singular_name'      => $one,
					'menu_name'          => $type === $first ? WBWTA_Plugin::menu() : $many,
					'all_items'          => $many,
					/* translators: %s: kind of entry */
					'add_new'            => sprintf( __( 'Add: %s', 'wbw-restaurant-table-reservation' ), $one ),
					/* translators: %s: kind of entry */
					'add_new_item'       => sprintf( __( 'Add: %s', 'wbw-restaurant-table-reservation' ), $one ),
					/* translators: %s: kind of entry */
					'edit_item'          => sprintf( __( 'Edit: %s', 'wbw-restaurant-table-reservation' ), $one ),
					/* translators: %s: kind of entry */
					'view_item'          => sprintf( __( 'View: %s', 'wbw-restaurant-table-reservation' ), $one ),
					'search_items'       => __( 'Search', 'wbw-restaurant-table-reservation' ),
					'not_found'          => __( 'Nothing here yet.', 'wbw-restaurant-table-reservation' ),
					'not_found_in_trash' => __( 'Nothing in the bin.', 'wbw-restaurant-table-reservation' ),
				),
				'public'              => $public,
				'publicly_queryable'  => $public,
				'exclude_from_search' => ! $public,
				'show_ui'             => true,
				'show_in_menu'        => $type === $first ? true : 'edit.php?post_type=' . $first,
				'show_in_nav_menus'   => $public,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => $public ? array( 'slug' => WBWTA_Kit::opt( $t['base'] ), 'with_front' => false ) : false,
				'query_var'           => $public,
				'menu_icon'           => WBWTA_Plugin::icon(),
				'menu_position'       => 58,
				'supports'            => $support ? $support : false,
				'map_meta_cap'        => true,
				'can_export'          => true,
				'delete_with_user'    => ! empty( $t['owned'] ),
			);
			if ( ! $public ) {
				// Customer data: only editors and administrators.
				$args['capability_type'] = 'wbwta_entry';
				$args['map_meta_cap']    = false;
				$args['capabilities']    = array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'delete_others_posts', 'delete_published_posts', 'edit_published_posts' ), $cap );
				$args['capabilities']['create_posts'] = isset( $t['add'] ) && ! $t['add'] ? 'do_not_allow' : $cap;
			}
			register_post_type( $type, $args );
		}
	}

	/** Makes the addresses of public entries work, once after a change. */
	public static function rules() {
		$now = array( WBWTA_VERSION );
		foreach ( WBWTA_Plugin::types() as $type => $t ) {
			if ( ! empty( $t['public'] ) ) {
				$now[] = $type . '=' . WBWTA_Kit::opt( $t['base'] );
			}
		}
		if ( count( $now ) > 1 && get_option( 'wbwta_rules' ) !== implode( '|', $now ) ) {
			flush_rewrite_rules( false );
			update_option( 'wbwta_rules', implode( '|', $now ) );
		}
	}

	/* ------------------------------------------------------------ values */

	public static function get( $id, $key ) {
		$v = get_post_meta( $id, '_wbwta_' . $key, true );
		return null === $v ? '' : $v;
	}

	/** All values of an entry: key => value. */
	public static function all( $id ) {
		$t   = self::type( get_post_type( $id ) );
		$out = array();
		foreach ( $t ? $t['fields'] : array() as $key => $f ) {
			$out[ $key ] = self::get( $id, $key );
		}
		return $out;
	}

	public static function show( $id, $key ) {
		$t = self::type( get_post_type( $id ) );
		return $t && isset( $t['fields'][ $key ] ) ? WBWTA_Kit::show( $t['fields'][ $key ], self::get( $id, $key ) ) : '';
	}

	public static function set( $id, $key, $v ) {
		if ( '' === $v || array() === $v || null === $v ) {
			delete_post_meta( $id, '_wbwta_' . $key );
		} else {
			update_post_meta( $id, '_wbwta_' . $key, wp_slash( $v ) );
		}
	}

	/** Label => text of every filled field, for pages and e-mails. */
	public static function rows( $id, $keys = array(), $skip = array() ) {
		$t   = self::type( get_post_type( $id ) );
		$out = array();
		foreach ( $keys ? $keys : array_keys( $t['fields'] ) as $key ) {
			if ( isset( $t['fields'][ $key ] ) && ! in_array( $key, $skip, true ) && 'file' !== $t['fields'][ $key ]['type'] ) {
				$text = self::show( $id, $key );
				if ( '' !== $text ) {
					$out[ $t['fields'][ $key ]['label'] ] = $text;
				}
			}
		}
		return $out;
	}

	private static function make_title( $type, $values ) {
		$t = self::type( $type );
		if ( empty( $t['title'] ) ) {
			return null;
		}
		$part = array();
		foreach ( $t['title'] as $key ) {
			$text = isset( $values[ $key ] ) ? WBWTA_Kit::show( $t['fields'][ $key ], $values[ $key ] ) : '';
			if ( '' !== $text ) {
				$part[] = 'year' === $t['fields'][ $key ]['type'] ? $values[ $key ] : $text;
			}
		}
		return mb_substr( implode( isset( $t['glue'] ) ? $t['glue'] : ' ', $part ), 0, 180 );
	}

	/** Adds an entry with values that are already clean. */
	public static function add( $type, $values, $post = array() ) {
		$title      = self::make_title( $type, $values );
		self::$busy = true;
		$id         = wp_insert_post(
			wp_slash(
				$post + array(
					'post_type'   => $type,
					'post_status' => 'publish',
					'post_title'  => null === $title ? ( isset( $values['post_title'] ) ? $values['post_title'] : '' ) : $title,
				)
			),
			true
		);
		self::$busy = false;
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		unset( $values['post_title'] );
		foreach ( $values as $key => $v ) {
			self::set( $id, $key, $v );
		}
		do_action( 'wbwta_added', $id, $type, $values );
		return $id;
	}

	/** Changes some values of an entry. Plugins listen to wbwta_changed. */
	public static function change( $id, $values ) {
		$type = get_post_type( $id );
		$t    = self::type( $type );
		$old  = self::all( $id );
		foreach ( $values as $key => $v ) {
			if ( isset( $t['fields'][ $key ] ) ) {
				self::set( $id, $key, $v );
			}
		}
		$title = self::make_title( $type, array_merge( $old, $values ) );
		if ( null !== $title && get_post( $id )->post_title !== $title ) {
			self::$busy = true;
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $title ) ) );
			self::$busy = false;
		}
		do_action( 'wbwta_changed', $id, $type, array_merge( $old, $values ), $old );
	}

	public static function pictures( $id ) {
		$ids   = wp_parse_id_list( get_post_meta( $id, '_wbwta_gallery', true ) );
		$thumb = (int) get_post_thumbnail_id( $id );
		if ( $thumb ) {
			array_unshift( $ids, $thumb );
		}
		return array_values( array_unique( array_filter( $ids, 'wp_attachment_is_image' ) ) );
	}

	/** Files that a customer sent go with the entry. */
	public static function deleted( $id ) {
		$t = self::type( get_post_type( $id ) );
		if ( ! $t || ! class_exists( 'WBWTA_Forms' ) ) {
			return;
		}
		foreach ( $t['fields'] as $key => $f ) {
			if ( 'file' === $f['type'] ) {
				WBWTA_Forms::remove_files( self::get( $id, $key ) );
			}
		}
	}

	/* ------------------------------------------------------------ edit screen */

	private static function ours( $screen = null ) {
		$screen = $screen ? $screen : get_current_screen();
		return $screen && self::type( $screen->post_type ) ? self::type( $screen->post_type ) : null;
	}

	public static function assets( $hook ) {
		$t = self::ours();
		if ( ! $t ) {
			return;
		}
		wp_enqueue_style( 'wbwta-admin', WBWTA_URL . 'assets/admin.css', array(), WBWTA_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			if ( ! empty( $t['gallery'] ) || ! empty( $t['picture'] ) ) {
				wp_enqueue_media();
			}
			wp_enqueue_script( 'wbwta-edit', WBWTA_URL . 'assets/edit.js', array( 'jquery', 'jquery-ui-sortable' ), WBWTA_VERSION, true );
			wp_localize_script(
				'wbwta-edit',
				'WBWTA_EDIT',
				array(
					'choose' => __( 'Choose pictures', 'wbw-restaurant-table-reservation' ),
					'use'    => __( 'Add pictures', 'wbw-restaurant-table-reservation' ),
					'remove' => __( 'Remove picture', 'wbw-restaurant-table-reservation' ),
					'left'   => __( 'Move left', 'wbw-restaurant-table-reservation' ),
				)
			);
		}
	}

	public static function boxes( $post ) {
		$t = self::type( $post->post_type );
		add_meta_box( 'wbwta-fields', empty( $t['box'] ) ? __( 'Details', 'wbw-restaurant-table-reservation' ) : $t['box'], array( __CLASS__, 'fields_box' ), $post->post_type, 'normal', 'high' );
		if ( ! empty( $t['gallery'] ) ) {
			add_meta_box( 'wbwta-gallery', __( 'More pictures', 'wbw-restaurant-table-reservation' ), array( __CLASS__, 'gallery_box' ), $post->post_type, 'normal', 'high' );
		}
		if ( method_exists( 'WBWTA_Plugin', 'boxes' ) ) {
			WBWTA_Plugin::boxes( $post );
		}
	}

	public static function heading( $post ) {
		$t = self::type( $post->post_type );
		if ( ! $t ) {
			return;
		}
		if ( ! empty( $t['title'] ) ) {
			$title = 'auto-draft' === $post->post_status ? '' : $post->post_title;
			echo '<p class="wbwta-name">' . esc_html( $title ? $title : __( 'The name is made from the details below.', 'wbw-restaurant-table-reservation' ) ) . '</p>';
			if ( ! empty( $t['public'] ) && 'publish' === $post->post_status ) {
				echo '<p>' . esc_html__( 'Address:', 'wbw-restaurant-table-reservation' ) . ' <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( urldecode( get_permalink( $post ) ) ) . '</a></p>';
			}
		}
		if ( ! empty( $t['editor'] ) ) {
			echo '<h2 class="wbwta-desc">' . esc_html__( 'Description (optional)', 'wbw-restaurant-table-reservation' ) . '</h2>';
		}
	}

	public static function fields_box( $post ) {
		$t   = self::type( $post->post_type );
		$new = 'auto-draft' === $post->post_status;
		wp_nonce_field( 'wbwta_save', 'wbwta_nonce' );
		echo empty( $t['intro'] ) ? '' : '<p>' . esc_html( $t['intro'] ) . '</p>';
		$groups = isset( $t['groups'] ) ? $t['groups'] : array( '' => '' );
		foreach ( $groups as $group => $label ) {
			$out = '';
			foreach ( $t['fields'] as $key => $f ) {
				if ( ( isset( $f['group'] ) ? $f['group'] : '' ) !== (string) $group ) {
					continue;
				}
				$v = $new && isset( $f['default'] ) ? $f['default'] : self::get( $post->ID, $key );
				if ( 'file' === $f['type'] ) {
					$links = class_exists( 'WBWTA_Forms' ) ? WBWTA_Forms::file_links( $post->ID, $key ) : '';
					$out  .= $links ? '<div class="wbwta-f wbwta-wide"><strong>' . esc_html( $f['label'] ) . '</strong>' . $links . '</div>' : '';
					continue;
				}
				if ( ! empty( $f['suggest'] ) && true === $f['suggest'] ) {
					$f['suggest'] = self::used( $post->post_type, $key );
				}
				$f['required'] = false === ( isset( $f['required'] ) ? $f['required'] : false ) ? false : true;
				$out          .= str_replace( ' required aria-required="true"', ' aria-required="true"', WBWTA_Kit::field( $key, $f, $v ) );
			}
			if ( $out ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWTA_Kit::field().
				echo '<fieldset class="wbwta-set">' . ( $label ? '<legend>' . esc_html( $label ) . '</legend>' : '' ) . '<div class="wbwta-grid">' . $out . '</div></fieldset>';
			}
		}
	}

	/** Texts used before, so that one word is not typed in three ways. */
	public static function used( $type, $key ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one small query.
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish' AND m.meta_value <> '' ORDER BY m.meta_value LIMIT 500", '_wbwta_' . $key, $type ) );
	}

	public static function gallery_box( $post ) {
		$ids = array_filter( wp_parse_id_list( get_post_meta( $post->ID, '_wbwta_gallery', true ) ), 'wp_attachment_is_image' );
		echo '<p>' . esc_html__( 'Choose the main picture on the right. The pictures here follow it. Drag them, or use the arrows, to change the order.', 'wbw-restaurant-table-reservation' ) . '</p>';
		echo '<input type="hidden" name="wbwta_gallery" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul class="wbwta-thumbs">';
		foreach ( $ids as $id ) {
			echo '<li data-id="' . esc_attr( $id ) . '">' . wp_get_attachment_image( $id, 'thumbnail' ) . '</li>';
		}
		echo '</ul><p><button type="button" class="button wbwta-pick">' . esc_html__( 'Add pictures', 'wbw-restaurant-table-reservation' ) . '</button></p>';
	}

	/* ------------------------------------------------------------ saving */

	private static function typed( $id ) {
		if ( ! isset( $_POST['wbwta_nonce'], $_POST['wbwta'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! is_array( $_POST['wbwta'] ) ) {
			return null;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwta_nonce'] ) ), 'wbwta_save' ) || ! current_user_can( 'edit_post', $id ) || wp_doing_ajax() ) {
			return null;
		}
		return wp_unslash( $_POST['wbwta'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WBWTA_Kit::clean() checks every field.
	}

	/** Checks what was typed. A value that cannot be used is left out and named. */
	private static function sort_out( $type, $in, $id ) {
		$values = array();
		$bad    = array();
		$empty  = array();
		foreach ( self::type( $type )['fields'] as $key => $f ) {
			if ( 'file' === $f['type'] ) {
				continue;
			}
			$raw = isset( $in[ $key ] ) ? $in[ $key ] : ( in_array( $f['type'], array( 'check', 'checks' ), true ) ? 0 : null );
			$v   = null === $raw ? self::get( $id, $key ) : WBWTA_Kit::clean( $f, $raw );
			if ( is_wp_error( $v ) ) {
				$bad[] = $f['label'] . ' (' . rtrim( $v->get_error_message(), '.' ) . ')';
				$v     = self::get( $id, $key );
			}
			$values[ $key ] = $v;
			if ( ! empty( $f['required'] ) && ( '' === $v || array() === $v ) ) {
				$empty[] = $f['label'];
			}
		}
		return array( $values, $bad, $empty );
	}

	/** The name, before WordPress stores the entry. */
	public static function post_data( $data, $post ) {
		$id = isset( $post['ID'] ) ? (int) $post['ID'] : 0;
		$t  = self::type( $data['post_type'] );
		if ( ! $t || ! $id || self::$busy ) {
			return $data;
		}
		$in = self::typed( $id );
		if ( null === $in ) {
			return $data;
		}
		list( $values, , $empty ) = self::sort_out( $data['post_type'], $in, $id );
		$title                    = self::make_title( $data['post_type'], $values );
		$old                      = get_post( $id );
		$new                      = $old && '' === $old->post_name;
		if ( null !== $title ) {
			$data['post_title'] = wp_slash( $title );
		}
		if ( $empty && in_array( $data['post_status'], array( 'publish', 'future', 'private', 'pending' ), true ) ) {
			$data['post_status'] = 'draft';
			$data['post_name']   = $new ? '' : $data['post_name'];
			self::$held          = $empty;
		} elseif ( null !== $title && $title && $new && ! in_array( $data['post_status'], array( 'draft', 'pending', 'auto-draft', 'trash' ), true ) ) {
			$data['post_name'] = wp_unique_post_slug( sanitize_title( $title ), $id, $data['post_status'], $data['post_type'], 0 );
		}
		return $data;
	}

	public static function save( $id, $post ) {
		if ( self::$busy || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
			return;
		}
		$in = self::typed( $id );
		if ( null === $in ) {
			return;
		}
		$t = self::type( $post->post_type );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in typed().
		if ( ! empty( $t['gallery'] ) ) {
			$gallery = isset( $_POST['wbwta_gallery'] ) && is_string( $_POST['wbwta_gallery'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['wbwta_gallery'] ) ) ) : array();
			$gallery = array_slice( array_filter( $gallery, 'wp_attachment_is_image' ), 0, 100 );
			self::set( $id, 'gallery', implode( ',', $gallery ) );
		}
		// phpcs:enable
		$old                    = self::all( $id );
		list( $values, $bad, )  = self::sort_out( $post->post_type, $in, $id );
		foreach ( $values as $key => $v ) {
			self::set( $id, $key, $v );
		}
		$notes = array( 'bad' => $bad, 'draft' => self::$held );
		if ( method_exists( 'WBWTA_Plugin', 'saved' ) ) {
			$more = WBWTA_Plugin::saved( $id, $post->post_type, $values, $old );
			if ( $more ) {
				$notes['more'] = $more;
			}
		}
		if ( 'publish' === $post->post_status ) {
			do_action( 'wbwta_changed', $id, $post->post_type, $values, $old );
		}
		if ( array_filter( $notes ) ) {
			set_transient( 'wbwta_notes_' . get_current_user_id(), $notes, 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notices() {
		if ( ! self::ours() ) {
			return;
		}
		$key   = 'wbwta_notes_' . get_current_user_id();
		$notes = get_transient( $key );
		if ( ! is_array( $notes ) ) {
			return;
		}
		delete_transient( $key );
		if ( ! empty( $notes['draft'] ) ) {
			/* translators: %s: names of fields */
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Saved as a draft.', 'wbw-restaurant-table-reservation' ) . '</strong> ' . esc_html( sprintf( __( 'These details are needed first: %s.', 'wbw-restaurant-table-reservation' ), implode( ', ', $notes['draft'] ) ) ) . '</p></div>';
		}
		if ( ! empty( $notes['bad'] ) ) {
			/* translators: %s: names of fields */
			echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'These values could not be used, so nothing was changed there: %s.', 'wbw-restaurant-table-reservation' ), implode( ', ', $notes['bad'] ) ) ) . '</p></div>';
		}
		if ( ! empty( $notes['more'] ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $notes['more'] ) . '</p></div>';
		}
	}

	public static function messages( $messages ) {
		$id = get_the_ID();
		foreach ( WBWTA_Plugin::types() as $type => $t ) {
			$view              = ! empty( $t['public'] ) && $id && 'publish' === get_post_status( $id ) ? ' <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'View it', 'wbw-restaurant-table-reservation' ) . '</a>' : '';
			$messages[ $type ] = array_fill( 1, 10, esc_html__( 'Saved.', 'wbw-restaurant-table-reservation' ) . $view );
		}
		return $messages;
	}

	/* ------------------------------------------------------------ list */

	public static function columns( $columns ) {
		$t    = self::ours();
		$list = array( 'cb' => isset( $columns['cb'] ) ? $columns['cb'] : '' );
		if ( ! $t ) {
			return $columns;
		}
		if ( ! empty( $t['picture'] ) ) {
			$list['wbwta_picture'] = __( 'Picture', 'wbw-restaurant-table-reservation' );
		}
		$list['title'] = $t['one'];
		foreach ( $t['fields'] as $key => $f ) {
			if ( ! empty( $f['column'] ) ) {
				$list[ 'wbwta_f_' . $key ] = true === $f['column'] ? $f['label'] : $f['column'];
			}
		}
		foreach ( isset( $t['columns'] ) ? $t['columns'] : array() as $key => $label ) {
			$list[ 'wbwta_x_' . $key ] = $label;
		}
		$list['date'] = isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'wbw-restaurant-table-reservation' );
		return $list;
	}

	public static function column( $column, $id ) {
		if ( 'wbwta_picture' === $column ) {
			$p = self::pictures( $id );
			echo $p ? wp_get_attachment_image( $p[0], array( 80, 60 ), false, array( 'alt' => '' ) ) : '<span class="dashicons ' . esc_attr( WBWTA_Plugin::icon() ) . '" aria-hidden="true"></span>';
		} elseif ( 0 === strpos( $column, 'wbwta_f_' ) ) {
			$key  = substr( $column, 8 );
			$text = self::show( $id, $key );
			$tone = 'status' === $key ? ' class="wbwta-state is-' . esc_attr( self::get( $id, $key ) ) . '"' : '';
			echo '<span' . $tone . '>' . esc_html( '' === $text ? '—' : $text ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		} elseif ( 0 === strpos( $column, 'wbwta_x_' ) && method_exists( 'WBWTA_Plugin', 'column' ) ) {
			echo WBWTA_Plugin::column( substr( $column, 8 ), $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		}
	}

	public static function sortable( $columns ) {
		$t = self::ours();
		foreach ( $t ? $t['fields'] : array() as $key => $f ) {
			if ( ! empty( $f['column'] ) && in_array( $f['type'], array( 'number', 'whole', 'money', 'year', 'date' ), true ) ) {
				$columns[ 'wbwta_f_' . $key ] = 'wbwta_f_' . $key;
			}
		}
		return $columns;
	}

	public static function filters( $type ) {
		$t = self::type( $type );
		foreach ( $t ? $t['fields'] : array() as $key => $f ) {
			if ( empty( $f['filter'] ) ) {
				continue;
			}
			$name = 'wbwta_by_' . $key;
			$list = 'choice' === $f['type'] ? $f['options'] : ( 'post' === $f['type'] ? WBWTA_Kit::posts( $f['post_type'] ) : ( 'user' === $f['type'] ? WBWTA_Kit::staff() : array_combine( self::used( $type, $key ), self::used( $type, $key ) ) ) );
			echo '<label class="screen-reader-text" for="' . esc_attr( $name ) . '">' . esc_html( $f['label'] ) . '</label><select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $f['label'] ) . ': ' . esc_html__( 'all', 'wbw-restaurant-table-reservation' ) . '</option>';
			foreach ( $list as $v => $text ) {
				echo '<option value="' . esc_attr( $v ) . '"' . selected( WBWTA_Kit::get( $name ), (string) $v, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>';
		}
	}

	private static function filter_query( $type ) {
		$meta = array();
		foreach ( self::type( $type )['fields'] as $key => $f ) {
			$v = empty( $f['filter'] ) ? '' : WBWTA_Kit::get( 'wbwta_by_' . $key );
			if ( '' !== $v ) {
				$meta[] = array( 'key' => '_wbwta_' . $key, 'value' => $v );
			}
		}
		return $meta;
	}

	public static function list_query( $q ) {
		$type = $q->get( 'post_type' );
		if ( ! $q->is_main_query() || ! is_string( $type ) || ! self::type( $type ) ) {
			return;
		}
		$meta = self::filter_query( $type );
		$by   = (string) $q->get( 'orderby' );
		if ( 0 === strpos( $by, 'wbwta_f_' ) ) {
			$key                 = substr( $by, 8 );
			$f                   = self::type( $type )['fields'];
			$kind                = isset( $f[ $key ] ) && 'date' === $f[ $key ]['type'] ? 'CHAR' : 'NUMERIC';
			$meta['wbwta_sort']  = array( 'relation' => 'OR', 'wbwta_v' => array( 'key' => '_wbwta_' . $key, 'type' => $kind, 'compare' => 'EXISTS' ), array( 'key' => '_wbwta_' . $key, 'compare' => 'NOT EXISTS' ) );
			$q->set( 'orderby', 'wbwta_v' );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
	}

	/** The search of the list also looks in the details. */
	public static function search( $sql, $q ) {
		$type = $q->get( 'post_type' );
		$s    = trim( (string) $q->get( 's' ) );
		if ( ! $sql || '' === $s || ! is_string( $type ) || ! self::type( $type ) || ( ! $q->is_main_query() && ! $q->get( 'wbwta_deep' ) ) ) {
			return $sql;
		}
		return self::search_sql( $s );
	}

	/** Every word must be in the name, the text or one of the details. */
	public static function search_sql( $s ) {
		global $wpdb;
		$sql = '';
		foreach ( array_slice( preg_split( '/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY ), 0, 8 ) as $word ) {
			$like = '%' . $wpdb->esc_like( $word ) . '%';
			$sql .= $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} wq WHERE wq.post_id = {$wpdb->posts}.ID AND SUBSTR(wq.meta_key, 1, 7) = '_wbwta_' AND wq.meta_value LIKE %s))", $like, $like, $like );
		}
		return $sql;
	}

	public static function row_actions( $actions, $post ) {
		$t = self::type( $post->post_type );
		if ( $t ) {
			unset( $actions['inline hide-if-no-js'] );
			if ( empty( $t['public'] ) ) {
				unset( $actions['view'] );
			}
			if ( method_exists( 'WBWTA_Plugin', 'row_actions' ) && 'trash' !== $post->post_status ) {
				$actions = WBWTA_Plugin::row_actions( $actions, $post );
			}
		}
		return $actions;
	}

	/* ------------------------------------------------------------ CSV */

	private static function csv_types() {
		return array_filter(
			WBWTA_Plugin::types(),
			static function ( $t ) {
				return ! empty( $t['csv'] );
			}
		);
	}

	public static function export_button( $where ) {
		$t = self::ours();
		if ( 'top' !== $where || ! $t || empty( $t['csv'] ) ) {
			return;
		}
		$type = get_current_screen()->post_type;
		$args = array( 'action' => 'wbwta_export', 'type' => $type, 's' => rawurlencode( WBWTA_Kit::get( 's' ) ) );
		foreach ( $t['fields'] as $key => $f ) {
			if ( ! empty( $f['filter'] ) && '' !== WBWTA_Kit::get( 'wbwta_by_' . $key ) ) {
				$args[ 'wbwta_by_' . $key ] = rawurlencode( WBWTA_Kit::get( 'wbwta_by_' . $key ) );
			}
		}
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'wbwta_export' ) ) . '">' . esc_html__( 'Export CSV', 'wbw-restaurant-table-reservation' ) . '</a></div>';
	}

	/** A cell that a spreadsheet does not run as a formula. */
	private static function cell( $v ) {
		$v = is_array( $v ) ? implode( ' | ', $v ) : (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) && ! preg_match( '/^[+\-]?[\d\s().,]+$/D', $v ) ? "'" . $v : $v;
	}

	public static function send_csv( $name, $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name . '-' . WBWTA_Kit::today() . '.csv' ) . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $row ), ',', '"', '' );
		}
		exit;
	}

	private static function csv_heads( $t ) {
		$heads = array( 'id' );
		if ( empty( $t['title'] ) ) {
			$heads[] = 'title';
		}
		foreach ( $t['fields'] as $key => $f ) {
			if ( 'file' !== $f['type'] ) {
				$heads[] = $key;
			}
		}
		if ( ! empty( $t['editor'] ) ) {
			$heads[] = 'description';
		}
		return $heads;
	}

	public static function export() {
		check_admin_referer( 'wbwta_export' );
		$type = isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : '';
		$t    = self::type( $type );
		if ( ! $t || empty( $t['csv'] ) || ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-table-reservation' ), 403 );
		}
		$heads = self::csv_heads( $t );
		$rows  = array( empty( $t['public'] ) ? array_merge( $heads, array( 'added' ) ) : $heads );
		if ( empty( $_GET['blank'] ) ) {
			$ids = get_posts( array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => false, 'wbwta_deep' => 1, 's' => WBWTA_Kit::get( 's' ), 'meta_query' => self::filter_query( $type ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( $ids as $id ) {
				$row = array();
				foreach ( $heads as $key ) {
					if ( 'id' === $key ) {
						$row[] = $id;
					} elseif ( 'title' === $key && empty( $t['title'] ) ) {
						$row[] = WBWTA_Kit::name( $id );
					} elseif ( 'description' === $key && ! isset( $t['fields'][ $key ] ) ) {
						$row[] = get_post( $id )->post_content;
					} else {
						$f     = $t['fields'][ $key ];
						$v     = self::get( $id, $key );
						$row[] = in_array( $f['type'], array( 'choice', 'post', 'user', 'check' ), true ) || isset( $f['say'] ) ? WBWTA_Kit::show( $f, $v ) : $v;
					}
				}
				if ( empty( $t['public'] ) ) {
					$row[] = get_post_time( 'Y-m-d H:i', false, $id );
				}
				$rows[] = $row;
			}
		}
		self::send_csv( sanitize_title( $t['many'] ), $rows );
	}

	public static function menu() {
		$types = array_filter(
			self::csv_types(),
			static function ( $t ) {
				return 'both' === $t['csv'];
			}
		);
		if ( $types ) {
			add_submenu_page( 'edit.php?post_type=' . key( WBWTA_Plugin::types() ), __( 'Import / Export', 'wbw-restaurant-table-reservation' ), __( 'Import / Export', 'wbw-restaurant-table-reservation' ), 'edit_others_posts', 'wbwta-csv', array( __CLASS__, 'csv_page' ) );
		}
	}

	public static function csv_page() {
		$report = get_transient( 'wbwta_report_' . get_current_user_id() );
		echo '<div class="wrap"><h1>' . esc_html__( 'Import / Export', 'wbw-restaurant-table-reservation' ) . '</h1>';
		if ( is_array( $report ) ) {
			delete_transient( 'wbwta_report_' . get_current_user_id() );
			echo '<div class="notice notice-' . ( $report['lines'] ? 'warning' : 'success' ) . ' wbwta-report"><p><strong>' . esc_html( $report['text'] ) . '</strong></p>';
			if ( $report['lines'] ) {
				echo '<ul class="wbwta-lines"><li>' . implode( '</li><li>', array_map( 'esc_html', $report['lines'] ) ) . '</li></ul>';
			}
			echo '</div>';
		}
		foreach ( self::csv_types() as $type => $t ) {
			if ( 'both' !== $t['csv'] ) {
				continue;
			}
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=wbwta_export&type=' . $type ), 'wbwta_export' );
			echo '<h2>' . esc_html( $t['many'] ) . '</h2><div class="wbwta-two"><div class="wbwta-panel"><h3>' . esc_html__( 'Import', 'wbw-restaurant-table-reservation' ) . '</h3><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbwta_import"><input type="hidden" name="type" value="' . esc_attr( $type ) . '">';
			wp_nonce_field( 'wbwta_import' );
			echo '<p><label for="wbwta-file-' . esc_attr( $type ) . '">' . esc_html__( 'CSV file (UTF-8)', 'wbw-restaurant-table-reservation' ) . '</label><br><input type="file" id="wbwta-file-' . esc_attr( $type ) . '" name="wbwta_file" accept=".csv,text/csv" required></p>';
			echo '<p><label><input type="checkbox" name="check" value="1" checked> ' . esc_html__( 'Only check the file, change nothing', 'wbw-restaurant-table-reservation' ) . '</label></p>';
			echo '<p><button class="button button-primary">' . esc_html__( 'Upload', 'wbw-restaurant-table-reservation' ) . '</button></p>';
			/* translators: %s: number of lines */
			echo '<p class="description">' . esc_html( sprintf( __( 'Up to %s lines in one file. A line with the id of an existing entry changes that entry; empty cells leave a value as it is. Other lines are added.', 'wbw-restaurant-table-reservation' ), number_format_i18n( self::MAX_ROWS ) ) ) . '</p></form></div>';
			echo '<div class="wbwta-panel"><h3>' . esc_html__( 'Export', 'wbw-restaurant-table-reservation' ) . '</h3><p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Download everything', 'wbw-restaurant-table-reservation' ) . '</a> <a class="button" href="' . esc_url( $url . '&blank=1' ) . '">' . esc_html__( 'Empty template', 'wbw-restaurant-table-reservation' ) . '</a></p><p>' . esc_html__( 'Columns:', 'wbw-restaurant-table-reservation' ) . '</p><table class="widefat striped"><tbody>';
			foreach ( $t['fields'] as $key => $f ) {
				if ( 'file' !== $f['type'] ) {
					$note = in_array( $f['type'], array( 'choice', 'checks' ), true ) ? implode( ' / ', array_slice( $f['options'], 0, 12 ) ) : '';
					echo '<tr><td><code>' . esc_html( $key ) . '</code>' . ( empty( $f['required'] ) ? '' : ' *' ) . '</td><td>' . esc_html( $f['label'] . ( $note ? ': ' . $note : '' ) ) . '</td></tr>';
				}
			}
			echo '</tbody></table></div></div>';
		}
		echo '</div>';
	}

	public static function import() {
		$type = isset( $_POST['type'] ) ? sanitize_key( $_POST['type'] ) : '';
		check_admin_referer( 'wbwta_import' );
		$t = self::type( $type );
		if ( ! $t || 'both' !== $t['csv'] || ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-table-reservation' ), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a path made by PHP.
		$file   = isset( $_FILES['wbwta_file']['tmp_name'], $_FILES['wbwta_file']['error'] ) && UPLOAD_ERR_OK === (int) $_FILES['wbwta_file']['error'] ? $_FILES['wbwta_file']['tmp_name'] : '';
		$report = $file && is_uploaded_file( $file ) ? self::read( $type, $file, ! empty( $_POST['check'] ) ) : array( 'text' => __( 'The file did not arrive. Choose a CSV file and try again.', 'wbw-restaurant-table-reservation' ), 'lines' => array( '—' ) );
		set_transient( 'wbwta_report_' . get_current_user_id(), $report, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . key( WBWTA_Plugin::types() ) . '&page=wbwta-csv' ) );
		exit;
	}

	/** The lines of a CSV file as heads and rows, whichever separator it uses. */
	public static function parse( $file ) {
		$raw = (string) file_get_contents( $file, false, null, 0, 8 * MB_IN_BYTES ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( 0 === strpos( $raw, "\xEF\xBB\xBF" ) ) {
			$raw = substr( $raw, 3 );
		}
		if ( '' === trim( $raw ) || false !== strpos( $raw, "\0" ) || ! wp_check_invalid_utf8( $raw ) ) {
			return null;
		}
		$line = strtok( $raw, "\r\n" );
		$sep  = substr_count( $line, ';' ) > substr_count( $line, ',' ) ? ';' : ( substr_count( $line, "\t" ) > substr_count( $line, ',' ) ? "\t" : ',' );
		$h    = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $h, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rewind( $h );
		$rows = array();
		while ( false !== ( $row = fgetcsv( $h, 0, $sep, '"', '' ) ) && count( $rows ) <= self::MAX_ROWS + 1 ) { // phpcs:ignore
			$rows[] = array_map( 'strval', $row );
		}
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$heads = array_map(
			static function ( $c ) {
				return str_replace( array( ' ', '-' ), '_', strtolower( trim( $c ) ) );
			},
			(array) array_shift( $rows )
		);
		return array( $heads, $rows );
	}

	public static function read( $type, $file, $check ) {
		$t      = self::type( $type );
		$parsed = self::parse( $file );
		$known  = self::csv_heads( $t );
		if ( ! $parsed || ! array_intersect( $parsed[0], array_diff( $known, array( 'id' ) ) ) ) {
			return array( 'text' => __( 'No known columns were found. Save the file as CSV UTF-8 and use the column names of the template.', 'wbw-restaurant-table-reservation' ), 'lines' => array( '—' ) );
		}
		list( $heads, $rows ) = $parsed;
		$added                = 0;
		$changed              = 0;
		$lines                = array();
		$unknown              = array_diff( array_filter( $heads ), $known, array( 'added' ) );
		if ( $unknown ) {
			/* translators: %s: names of columns */
			$lines[] = sprintf( __( 'Columns that are not used: %s', 'wbw-restaurant-table-reservation' ), implode( ', ', array_slice( $unknown, 0, 10 ) ) );
		}
		wp_defer_term_counting( true );
		foreach ( $rows as $i => $row ) {
			if ( $i >= self::MAX_ROWS ) {
				/* translators: %s: number of lines */
				$lines[] = sprintf( __( 'Only the first %s lines were read. Import the rest in another file.', 'wbw-restaurant-table-reservation' ), number_format_i18n( self::MAX_ROWS ) );
				break;
			}
			if ( '' === trim( implode( '', $row ) ) ) {
				continue;
			}
			$in     = array_combine( $heads, array_slice( array_pad( $row, count( $heads ), '' ), 0, count( $heads ) ) );
			$id     = isset( $in['id'] ) && ctype_digit( $in['id'] ) && get_post_type( (int) $in['id'] ) === $type ? (int) $in['id'] : 0;
			$values = array();
			$wrong  = array();
			foreach ( $t['fields'] as $key => $f ) {
				$raw = isset( $in[ $key ] ) ? trim( $in[ $key ] ) : '';
				$raw = preg_replace( "/^'(?=[=+\-@])/", '', $raw );
				if ( '' === $raw || 'file' === $f['type'] ) {
					if ( ! empty( $f['required'] ) && ! $id ) {
						/* translators: %s: name of the field */
						$wrong[] = sprintf( __( '%s is missing', 'wbw-restaurant-table-reservation' ), $f['label'] );
					} elseif ( ! $id && isset( $f['default'] ) ) {
						$values[ $key ] = $f['default'];
					}
					continue;
				}
				if ( 'check' === $f['type'] ) {
					$raw = in_array( strtolower( $raw ), array( '1', 'yes', 'true', 'x', strtolower( __( 'Yes', 'wbw-restaurant-table-reservation' ) ) ), true );
				} elseif ( 'checks' === $f['type'] ) {
					// Keys or the words that people see, in any letter case.
					$list = array();
					foreach ( array_filter( array_map( 'trim', explode( '|', $raw ) ), 'strlen' ) as $word ) {
						foreach ( $f['options'] as $option => $text ) {
							if ( 0 === strcasecmp( (string) $option, $word ) || 0 === strcasecmp( (string) $text, $word ) ) {
								$list[] = (string) $option;
								continue 2;
							}
						}
						/* translators: 1: name of the field, 2: word in the file */
						$wrong[] = sprintf( __( '%1$s: “%2$s” is not known', 'wbw-restaurant-table-reservation' ), $f['label'], $word );
					}
					$raw = $list;
				} elseif ( 'post' === $f['type'] && ! ctype_digit( $raw ) ) {
					$name = $raw;
					$raw  = (string) array_search( $raw, WBWTA_Kit::posts( $f['post_type'] ), true );
					if ( '' === $raw ) {
						/* translators: 1: name of the field, 2: word in the file */
						$wrong[] = sprintf( __( '%1$s: “%2$s” is not known', 'wbw-restaurant-table-reservation' ), $f['label'], $name );
					}
				} elseif ( 'lines' === $f['type'] ) {
					$raw = str_replace( ' | ', "\n", $raw );
				}
				$v = WBWTA_Kit::clean( $f, $raw );
				if ( is_wp_error( $v ) ) {
					$wrong[] = $f['label'] . ': ' . $v->get_error_message();
				} else {
					$values[ $key ] = $v;
				}
			}
			$post = array();
			if ( empty( $t['title'] ) ) {
				$title = isset( $in['title'] ) ? sanitize_text_field( $in['title'] ) : '';
				if ( '' === $title && ! $id ) {
					$wrong[] = __( 'title is missing', 'wbw-restaurant-table-reservation' );
				}
				if ( '' !== $title ) {
					$post['post_title'] = $title;
				}
			}
			if ( ! empty( $t['editor'] ) && ! empty( $in['description'] ) ) {
				$post['post_content'] = wp_kses_post( $in['description'] );
			}
			if ( $wrong ) {
				/* translators: 1: number of the line, 2: what is wrong */
				$lines[] = sprintf( __( 'Line %1$s was left out: %2$s', 'wbw-restaurant-table-reservation' ), number_format_i18n( $i + 2 ), implode( '; ', $wrong ) );
				continue;
			}
			if ( $id ) {
				++$changed;
				if ( ! $check ) {
					if ( $post ) {
						self::$busy = true;
						wp_update_post( wp_slash( array( 'ID' => $id ) + $post ) );
						self::$busy = false;
					}
					self::change( $id, $values );
				}
			} else {
				++$added;
				if ( ! $check ) {
					self::add( $type, $values, $post );
				}
			}
		}
		wp_defer_term_counting( false );
		/* translators: 1: number of new entries, 2: number of changed entries */
		$text = $check ? __( 'Only checked, nothing was changed. Would be added: %1$s. Would be changed: %2$s.', 'wbw-restaurant-table-reservation' ) : __( 'Added: %1$s. Changed: %2$s.', 'wbw-restaurant-table-reservation' );
		return array( 'text' => sprintf( $text, number_format_i18n( $added ), number_format_i18n( $changed ) ), 'lines' => $lines, 'added' => $added, 'changed' => $changed );
	}
}
