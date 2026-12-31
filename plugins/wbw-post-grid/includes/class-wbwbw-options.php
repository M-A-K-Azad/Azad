<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Options {

	const KEY = 'wbwbw_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'lists'  => array(
				'title' => __( 'Lists of posts', 'wbw-post-grid' ),
				'items' => array(
					'grid'     => array( __( 'Post Grid', 'wbw-post-grid' ), __( 'Any posts side by side, with pages, sorting and filters.', 'wbw-post-grid' ), 'eicon-posts-grid' ),
					'list'     => array( __( 'Post List', 'wbw-post-grid' ), __( 'One post per row, picture beside the text.', 'wbw-post-grid' ), 'eicon-post-list' ),
					'cards'    => array( __( 'Post Cards', 'wbw-post-grid' ), __( 'Cards with shadow, a date on the picture and the author below.', 'wbw-post-grid' ), 'eicon-info-box' ),
					'masonry'  => array( __( 'Post Masonry Grid', 'wbw-post-grid' ), __( 'Pictures in their own height, without gaps.', 'wbw-post-grid' ), 'eicon-posts-masonry' ),
					'magazine' => array( __( 'Magazine Layout', 'wbw-post-grid' ), __( 'One large post and several small ones, in five arrangements.', 'wbw-post-grid' ), 'eicon-posts-group' ),
					'featured' => array( __( 'Featured Post', 'wbw-post-grid' ), __( 'One post, large, with the text on the picture.', 'wbw-post-grid' ), 'eicon-featured-image' ),
					'carousel' => array( __( 'Post Carousel', 'wbw-post-grid' ), __( 'Several posts to swipe, in one or more rows.', 'wbw-post-grid' ), 'eicon-posts-carousel' ),
					'slider'   => array( __( 'Post Slider', 'wbw-post-grid' ), __( 'One large post at a time.', 'wbw-post-grid' ), 'eicon-post-slider' ),
					'related'  => array( __( 'Related Posts', 'wbw-post-grid' ), __( 'Posts with the same categories or tags as the post of the page.', 'wbw-post-grid' ), 'eicon-product-related' ),
				),
			),
			'filter' => array(
				'title' => __( 'Filters', 'wbw-post-grid' ),
				'items' => array(
					'fcat'    => array( __( 'Category Filter', 'wbw-post-grid' ), __( 'Categories as buttons, tabs or drop-down. Changes the lists of the page without reloading it.', 'wbw-post-grid' ), 'eicon-folder-o' ),
					'ftag'    => array( __( 'Tag Filter', 'wbw-post-grid' ), __( 'The same with tags.', 'wbw-post-grid' ), 'eicon-tags' ),
					'fsearch' => array( __( 'Search Filter', 'wbw-post-grid' ), __( 'The list changes while the visitor types.', 'wbw-post-grid' ), 'eicon-search' ),
					'filter'  => array( __( 'Filter Panel', 'wbw-post-grid' ), __( 'Categories, tags, authors, months, search and sorting together.', 'wbw-post-grid' ), 'eicon-filter' ),
				),
			),
			'single' => array(
				'title' => __( 'Parts of one post', 'wbw-post-grid' ),
				'items' => array(
					'image'     => array( __( 'Post Image', 'wbw-post-grid' ), __( 'The featured image.', 'wbw-post-grid' ), 'eicon-image' ),
					'title'     => array( __( 'Post Title', 'wbw-post-grid' ), __( 'The title, with or without link.', 'wbw-post-grid' ), 'eicon-post-title' ),
					'excerpt'   => array( __( 'Post Excerpt', 'wbw-post-grid' ), __( 'The excerpt or the first words of the text.', 'wbw-post-grid' ), 'eicon-post-excerpt' ),
					'content'   => array( __( 'Post Content', 'wbw-post-grid' ), __( 'The whole text, for your own post page.', 'wbw-post-grid' ), 'eicon-post-content' ),
					'date'      => array( __( 'Post Date', 'wbw-post-grid' ), __( 'Published or last changed.', 'wbw-post-grid' ), 'eicon-date' ),
					'author'    => array( __( 'Post Author', 'wbw-post-grid' ), __( 'Name and picture of the author.', 'wbw-post-grid' ), 'eicon-person' ),
					'cats'      => array( __( 'Post Categories', 'wbw-post-grid' ), __( 'Categories, tags or any other group.', 'wbw-post-grid' ), 'eicon-product-categories' ),
					'meta'      => array( __( 'Post Meta', 'wbw-post-grid' ), __( 'Date, author, categories, comments and reading time in one line.', 'wbw-post-grid' ), 'eicon-post-info' ),
					'more'      => array( __( 'Post Read More', 'wbw-post-grid' ), __( 'The button to the post.', 'wbw-post-grid' ), 'eicon-button' ),
					'field'     => array( __( 'Post Custom Field', 'wbw-post-grid' ), __( 'Shows a custom field, also from ACF.', 'wbw-post-grid' ), 'eicon-custom' ),
					'authorbox' => array( __( 'Author Box', 'wbw-post-grid' ), __( 'Picture, name and biography of the author.', 'wbw-post-grid' ), 'eicon-user-circle-o' ),
					'nav'       => array( __( 'Post Navigation', 'wbw-post-grid' ), __( 'The post before and the next post.', 'wbw-post-grid' ), 'eicon-post-navigation' ),
					'comments'  => array( __( 'Post Comments', 'wbw-post-grid' ), __( 'Comments and comment form of your theme, for your own post page.', 'wbw-post-grid' ), 'eicon-comments' ),
				),
			),
		);
	}

	/** One entry of the list above: name, text, icon. */
	public static function widget( $key ) {
		foreach ( self::widgets() as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return array( $key, '', 'eicon-posts-grid' );
	}

	public static function keys() {
		$out = array();
		foreach ( self::widgets() as $group ) {
			$out = array_merge( $out, array_keys( $group['items'] ) );
		}
		return $out;
	}

	public static function defaults() {
		return array( 'off' => array(), 'main' => '#b4320a', 'pages' => array(), 'delete_data' => 0 );
	}

	public static function get( $key = '' ) {
		$o = get_option( self::KEY, array() );
		$o = ( is_array( $o ) ? $o : array() ) + self::defaults();
		return '' === $key ? $o : $o[ $key ];
	}

	public static function save( $new ) {
		update_option( self::KEY, self::clean( $new + self::get() ) );
	}

	public static function clean( $raw ) {
		$c       = self::defaults();
		$strings = static function ( $v ) {
			return array_filter( is_array( $v ) ? $v : array(), 'is_scalar' );
		};
		$c['off']  = array_values( array_intersect( self::keys(), $strings( $raw['off'] ?? array() ) ) );
		$main      = is_string( $raw['main'] ?? null ) ? sanitize_hex_color( $raw['main'] ) : '';
		$c['main'] = $main ? $main : $c['main'];
		$c['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		foreach ( is_array( $raw['pages'] ?? null ) ? $raw['pages'] : array() as $row ) {
			$tpl  = is_array( $row ) && is_scalar( $row['tpl'] ?? null ) ? absint( $row['tpl'] ) : 0;
			$type = is_array( $row ) && is_string( $row['type'] ?? null ) ? sanitize_key( $row['type'] ) : '';
			if ( $tpl && 'elementor_library' === get_post_type( $tpl ) && isset( WBWBW_Data::page_types()[ $type ] ) ) {
				$c['pages'][] = array( 'tpl' => $tpl, 'type' => $type, 'cats' => 'post' === $type ? array_values( array_filter( array_map( 'absint', $strings( $row['cats'] ?? array() ) ) ) ) : array() );
			}
		}
		return $c;
	}
}
