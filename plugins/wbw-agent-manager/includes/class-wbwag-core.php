<?php
/**
 * Agents and agencies: post types, profile fields, the property → agent link and the data
 * other WBW plugins read (agent contact on property pages, cards and enquiries).
 *
 * @package WBWAgentManager
 */

defined( 'ABSPATH' ) || exit;

class WBWAG_Core {

	const AGENT    = 'wbw_agent';
	const AGENCY   = 'wbw_agency';
	const OPTION   = 'wbwag_settings';
	const PROP_KEY = '_wbw_agent_id';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'wbw_pm_property_data', array( __CLASS__, 'property_data' ), 10, 2 );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'auto_assign' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'forget' ) );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'agents_page'    => 0,
			'agencies_page'  => 0,
			'columns'        => 4,
			'per_page'       => 12,
			'profile_props'  => 6,
			'use_profile'    => 1,
			'search'         => 1,
			'show_count'     => 1,
			'agent_slug'     => 'agent',
			'agency_slug'    => 'agency',
			'accent'         => '#0e7c66',
			'verified_label' => __( 'Verified', 'wbw-agent-manager' ),
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/* ------------------------------------------------------------ fields */

	/** Profile fields of an agent. Bio = the post content, photo = the featured image. */
	public static function agent_fields() {
		return apply_filters(
			'wbwag_agent_fields',
			array(
				'title'      => array( 'label' => __( 'Designation', 'wbw-agent-manager' ), 'type' => 'text', 'help' => __( 'For example Senior Property Consultant.', 'wbw-agent-manager' ) ),
				'agency'     => array( 'label' => __( 'Agency', 'wbw-agent-manager' ), 'type' => 'agency' ),
				'phone'      => array( 'label' => __( 'Phone', 'wbw-agent-manager' ), 'type' => 'text' ),
				'whatsapp'   => array( 'label' => __( 'WhatsApp number', 'wbw-agent-manager' ), 'type' => 'text', 'help' => __( 'With country code, for example 8801712345678. Empty = the phone number.', 'wbw-agent-manager' ) ),
				'email'      => array( 'label' => __( 'Email', 'wbw-agent-manager' ), 'type' => 'email', 'help' => __( 'Enquiries for this agent\'s properties can go here.', 'wbw-agent-manager' ) ),
				'license'    => array( 'label' => __( 'Licence / registration no.', 'wbw-agent-manager' ), 'type' => 'text' ),
				'experience' => array( 'label' => __( 'Years of experience', 'wbw-agent-manager' ), 'type' => 'number' ),
				'languages'  => array( 'label' => __( 'Languages', 'wbw-agent-manager' ), 'type' => 'text', 'help' => __( 'For example English, Bangla.', 'wbw-agent-manager' ) ),
				'areas'      => array( 'label' => __( 'Service areas', 'wbw-agent-manager' ), 'type' => 'text', 'help' => __( 'For example Gulshan, Banani, Dhanmondi.', 'wbw-agent-manager' ) ),
				'website'    => array( 'label' => __( 'Website', 'wbw-agent-manager' ), 'type' => 'url' ),
				'facebook'   => array( 'label' => __( 'Facebook', 'wbw-agent-manager' ), 'type' => 'url' ),
				'linkedin'   => array( 'label' => __( 'LinkedIn', 'wbw-agent-manager' ), 'type' => 'url' ),
				'user'       => array( 'label' => __( 'WordPress user', 'wbw-agent-manager' ), 'type' => 'user', 'help' => __( 'Optional. Properties this user adds are assigned to this agent automatically.', 'wbw-agent-manager' ) ),
				'verified'   => array( 'label' => __( 'Verified agent', 'wbw-agent-manager' ), 'type' => 'bool', 'help' => __( 'Only tick this after you have checked the agent\'s identity and licence.', 'wbw-agent-manager' ) ),
			)
		);
	}

	/** Profile fields of an agency. Description = the post content, logo = the featured image. */
	public static function agency_fields() {
		return apply_filters(
			'wbwag_agency_fields',
			array(
				'address'  => array( 'label' => __( 'Office address', 'wbw-agent-manager' ), 'type' => 'text' ),
				'phone'    => array( 'label' => __( 'Phone', 'wbw-agent-manager' ), 'type' => 'text' ),
				'whatsapp' => array( 'label' => __( 'WhatsApp number', 'wbw-agent-manager' ), 'type' => 'text' ),
				'email'    => array( 'label' => __( 'Email', 'wbw-agent-manager' ), 'type' => 'email' ),
				'website'  => array( 'label' => __( 'Website', 'wbw-agent-manager' ), 'type' => 'url' ),
				'license'  => array( 'label' => __( 'Trade licence / registration no.', 'wbw-agent-manager' ), 'type' => 'text' ),
				'founded'  => array( 'label' => __( 'Founded (year)', 'wbw-agent-manager' ), 'type' => 'number' ),
				'facebook' => array( 'label' => __( 'Facebook', 'wbw-agent-manager' ), 'type' => 'url' ),
				'verified' => array( 'label' => __( 'Verified agency', 'wbw-agent-manager' ), 'type' => 'bool', 'help' => __( 'Only tick this after you have checked the agency\'s documents.', 'wbw-agent-manager' ) ),
			)
		);
	}

	public static function meta( $id, $key ) {
		return get_post_meta( $id, '_wbwag_' . $key, true );
	}

	/* ------------------------------------------------------------ register */

	public static function register() {
		$o = self::options();
		register_post_type(
			self::AGENT,
			array(
				'labels'          => array(
					'name'               => __( 'Agents', 'wbw-agent-manager' ),
					'singular_name'      => __( 'Agent', 'wbw-agent-manager' ),
					'add_new'            => __( 'Add Agent', 'wbw-agent-manager' ),
					'add_new_item'       => __( 'Add New Agent', 'wbw-agent-manager' ),
					'edit_item'          => __( 'Edit Agent', 'wbw-agent-manager' ),
					'new_item'           => __( 'New Agent', 'wbw-agent-manager' ),
					'view_item'          => __( 'View Agent', 'wbw-agent-manager' ),
					'search_items'       => __( 'Search Agents', 'wbw-agent-manager' ),
					'not_found'          => __( 'No agents found.', 'wbw-agent-manager' ),
					'not_found_in_trash' => __( 'No agents found in Trash.', 'wbw-agent-manager' ),
					'all_items'          => __( 'Agents', 'wbw-agent-manager' ),
					'featured_image'     => __( 'Agent photo', 'wbw-agent-manager' ),
					'set_featured_image' => __( 'Set agent photo', 'wbw-agent-manager' ),
					'remove_featured_image' => __( 'Remove agent photo', 'wbw-agent-manager' ),
					'use_featured_image' => __( 'Use as agent photo', 'wbw-agent-manager' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'show_in_menu'    => post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property' : true,
				'menu_icon'       => 'dashicons-businessperson',
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'has_archive'     => false,
				'rewrite'         => array( 'slug' => sanitize_title( $o['agent_slug'] ? $o['agent_slug'] : 'agent' ), 'with_front' => false ),
				'capability_type' => 'post',
			)
		);
		register_post_type(
			self::AGENCY,
			array(
				'labels'          => array(
					'name'               => __( 'Agencies', 'wbw-agent-manager' ),
					'singular_name'      => __( 'Agency', 'wbw-agent-manager' ),
					'add_new'            => __( 'Add Agency', 'wbw-agent-manager' ),
					'add_new_item'       => __( 'Add New Agency', 'wbw-agent-manager' ),
					'edit_item'          => __( 'Edit Agency', 'wbw-agent-manager' ),
					'new_item'           => __( 'New Agency', 'wbw-agent-manager' ),
					'view_item'          => __( 'View Agency', 'wbw-agent-manager' ),
					'search_items'       => __( 'Search Agencies', 'wbw-agent-manager' ),
					'not_found'          => __( 'No agencies found.', 'wbw-agent-manager' ),
					'not_found_in_trash' => __( 'No agencies found in Trash.', 'wbw-agent-manager' ),
					'all_items'          => __( 'Agencies', 'wbw-agent-manager' ),
					'featured_image'     => __( 'Agency logo', 'wbw-agent-manager' ),
					'set_featured_image' => __( 'Set agency logo', 'wbw-agent-manager' ),
					'remove_featured_image' => __( 'Remove agency logo', 'wbw-agent-manager' ),
					'use_featured_image' => __( 'Use as agency logo', 'wbw-agent-manager' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'show_in_menu'    => post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property' : true,
				'menu_icon'       => 'dashicons-building',
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'has_archive'     => false,
				'rewrite'         => array( 'slug' => sanitize_title( $o['agency_slug'] ? $o['agency_slug'] : 'agency' ), 'with_front' => false ),
				'capability_type' => 'post',
			)
		);
		register_post_meta(
			'wbw_property',
			self::PROP_KEY,
			array(
				'type'          => 'integer',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/** Agent / agency addresses work right after the key is activated or the slugs change. */
	public static function maybe_flush() {
		$o   = self::options();
		$sig = WBWAG_VERSION . '|' . $o['agent_slug'] . '|' . $o['agency_slug'];
		if ( get_option( 'wbwag_rewrite' ) !== $sig ) {
			flush_rewrite_rules( false );
			update_option( 'wbwag_rewrite', $sig, false );
		}
	}

	/* ------------------------------------------------------------ data */

	public static function is_live( $id, $type ) {
		return $id && get_post_type( $id ) === $type && 'publish' === get_post_status( $id );
	}

	/** Everything about one agent, ready to display. */
	public static function agent( $id ) {
		$id = absint( $id );
		if ( ! $id || self::AGENT !== get_post_type( $id ) ) {
			return null;
		}
		$post = get_post( $id );
		$a    = array(
			'id'       => $id,
			'name'     => get_the_title( $post ),
			'url'      => get_permalink( $post ),
			'photo'    => (int) get_post_thumbnail_id( $post ),
			'bio'      => $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 ),
			'live'     => 'publish' === $post->post_status,
		);
		foreach ( self::agent_fields() as $key => $f ) {
			$a[ $key ] = self::meta( $id, $key );
		}
		$a['verified']    = (bool) $a['verified'];
		$a['agency']      = absint( $a['agency'] );
		$a['agency_name'] = $a['agency'] && self::is_live( $a['agency'], self::AGENCY ) ? get_the_title( $a['agency'] ) : '';
		$a['agency_url']  = $a['agency_name'] ? get_permalink( $a['agency'] ) : '';
		$a['count']       = self::property_count( $id );
		return apply_filters( 'wbwag_agent_data', $a, $id );
	}

	public static function agency( $id ) {
		$id = absint( $id );
		if ( ! $id || self::AGENCY !== get_post_type( $id ) ) {
			return null;
		}
		$post = get_post( $id );
		$a    = array(
			'id'   => $id,
			'name' => get_the_title( $post ),
			'url'  => get_permalink( $post ),
			'logo' => (int) get_post_thumbnail_id( $post ),
			'bio'  => $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 ),
			'live' => 'publish' === $post->post_status,
		);
		foreach ( self::agency_fields() as $key => $f ) {
			$a[ $key ] = self::meta( $id, $key );
		}
		$a['verified'] = (bool) $a['verified'];
		$a['agents']   = self::agency_agents( $id );
		return apply_filters( 'wbwag_agency_data', $a, $id );
	}

	/** Published agent IDs of an agency. */
	public static function agency_agents( $agency_id ) {
		return get_posts(
			array(
				'post_type'      => self::AGENT,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_key'       => '_wbwag_agency', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (int) $agency_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/** The agent a property is assigned to (0 = none). */
	public static function property_agent( $property_id ) {
		return absint( get_post_meta( $property_id, self::PROP_KEY, true ) );
	}

	/** Published property IDs of one or more agents. */
	public static function agent_property_ids( $agent_ids, $limit = -1 ) {
		$agent_ids = array_filter( array_map( 'absint', (array) $agent_ids ) );
		if ( ! $agent_ids ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'      => 'wbw_property',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => self::PROP_KEY,
						'value'   => $agent_ids,
						'compare' => 'IN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
	}

	public static function property_count( $agent_id ) {
		$key = 'wbwag_count_' . (int) $agent_id;
		$n   = wp_cache_get( $key, 'wbwag' );
		if ( false === $n ) {
			$q = new WP_Query(
				array(
					'post_type'      => 'wbw_property',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => false,
					'meta_query'     => array( array( 'key' => self::PROP_KEY, 'value' => (int) $agent_id, 'type' => 'NUMERIC' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$n = (int) $q->found_posts;
			wp_cache_set( $key, $n, 'wbwag', 300 );
		}
		return (int) $n;
	}

	/**
	 * The assigned agent's profile becomes the contact on the property page, cards and
	 * enquiries (WBW Property Details Pro, Listings, Inquiry Manager read these keys).
	 */
	public static function property_data( $data, $id ) {
		$agent_id = self::property_agent( $id );
		if ( ! $agent_id || ! self::is_live( $agent_id, self::AGENT ) ) {
			return $data;
		}
		$a                   = self::agent( $agent_id );
		$data['agent_id']    = $agent_id;
		$data['agent_url']   = $a['url'];
		$data['agent_verified'] = $a['verified'];
		$data['agency_id']   = $a['agency_name'] ? $a['agency'] : 0;
		$data['agency_name'] = $a['agency_name'];
		$data['agency_url']  = $a['agency_url'];
		if ( self::options()['use_profile'] ) {
			$data['agent_name']     = $a['name'];
			$data['agent_title']    = $a['title'] ? $a['title'] : $a['agency_name'];
			$data['agent_photo']    = $a['photo'] ? $a['photo'] : $data['agent_photo'];
			$data['agent_phone']    = $a['phone'] ? $a['phone'] : $data['agent_phone'];
			$data['agent_whatsapp'] = $a['whatsapp'] ? $a['whatsapp'] : $data['agent_whatsapp'];
			$data['agent_email']    = $a['email'] ? $a['email'] : $data['agent_email'];
		}
		return $data;
	}

	/** Agent ID linked to a WordPress user (0 = none). */
	public static function agent_for_user( $user_id ) {
		if ( ! $user_id ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'      => self::AGENT,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wbwag_user', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (int) $user_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/** A property added by a user who is linked to an agent is assigned to that agent. */
	public static function auto_assign( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'auto-draft' === $post->post_status || self::property_agent( $post_id ) ) {
			return;
		}
		$agent = self::agent_for_user( (int) $post->post_author );
		if ( $agent ) {
			update_post_meta( $post_id, self::PROP_KEY, $agent );
		}
	}

	/** Deleting an agent removes the link from its properties. */
	public static function forget( $post_id ) {
		if ( self::AGENT !== get_post_type( $post_id ) ) {
			return;
		}
		delete_metadata( 'post', 0, self::PROP_KEY, (int) $post_id, true );
	}
}

/** Public helper for other plugins: the agent profile data or null. */
function wbw_ag_get_agent( $id ) {
	return class_exists( 'WBWAG_Core' ) ? WBWAG_Core::agent( $id ) : null;
}
