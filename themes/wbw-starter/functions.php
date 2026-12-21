<?php
/**
 * WBW Starter functions.
 *
 * Core theme features always work. Extras (breadcrumbs, related posts, author
 * box, share buttons, custom accent colour, sticky header) need the free
 * monthly key from webbuilderwordpress.com.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WBW_STARTER_VERSION', '1.1.0' );

require_once get_template_directory() . '/inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => 'wbw-starter',
		'name' => 'WBW Starter Theme',
		'type' => 'theme',
	)
);

require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/extras.php';

function wbw_starter_pro() {
	return WBW_License_Client::is_active( 'wbw-starter' );
}

function wbw_starter_setup() {
	load_theme_textdomain( 'wbw-starter', get_template_directory() . '/languages' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 104, 'width' => 400, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'wbw-starter' ),
			'footer'  => __( 'Footer menu', 'wbw-starter' ),
		)
	);
	set_post_thumbnail_size( 1200, 675, true );
	add_image_size( 'wbw-card', 600, 338, true );
}
add_action( 'after_setup_theme', 'wbw_starter_setup' );

function wbw_starter_content_width() {
	$GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'wbw_starter_content_width', 0 );

function wbw_starter_widgets() {
	$areas = array(
		'sidebar-1'      => array( __( 'Sidebar', 'wbw-starter' ), __( 'Right sidebar on posts and archives.', 'wbw-starter' ) ),
		'before-content' => array( __( 'Before post content', 'wbw-starter' ), __( 'Shown above the post text. Good for an ad unit.', 'wbw-starter' ) ),
		'after-content'  => array( __( 'After post content', 'wbw-starter' ), __( 'Shown below the post text. Good for an ad unit or newsletter.', 'wbw-starter' ) ),
		'footer-1'       => array( __( 'Footer column 1', 'wbw-starter' ), '' ),
		'footer-2'       => array( __( 'Footer column 2', 'wbw-starter' ), '' ),
		'footer-3'       => array( __( 'Footer column 3', 'wbw-starter' ), '' ),
	);
	foreach ( $areas as $id => $a ) {
		register_sidebar(
			array(
				'id'            => $id,
				'name'          => $a[0],
				'description'   => $a[1],
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'wbw_starter_widgets' );

function wbw_starter_assets() {
	wp_enqueue_style( 'wbw-starter', get_template_directory_uri() . '/style.css', array(), WBW_STARTER_VERSION );
	wp_enqueue_script( 'wbw-starter', get_template_directory_uri() . '/assets/main.js', array(), WBW_STARTER_VERSION, true );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
	if ( wbw_starter_pro() ) {
		$accent = sanitize_hex_color( get_theme_mod( 'wbw_accent', '#2753d7' ) );
		if ( $accent ) {
			wp_add_inline_style( 'wbw-starter', ':root{--wbw-accent:' . $accent . '}' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'wbw_starter_assets' );

function wbw_starter_body_classes( $classes ) {
	if ( ! is_active_sidebar( 'sidebar-1' ) || is_page_template( 'page-full.php' ) || ( 'none' === get_theme_mod( 'wbw_layout', 'right' ) ) ) {
		$classes[] = 'no-sidebar';
	}
	return $classes;
}
add_filter( 'body_class', 'wbw_starter_body_classes' );

function wbw_starter_excerpt_length() {
	return 28;
}
add_filter( 'excerpt_length', 'wbw_starter_excerpt_length' );

function wbw_starter_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'wbw_starter_excerpt_more' );

/**
 * Post meta line.
 */
function wbw_starter_posted_on() {
	$parts = array( '<time datetime="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . esc_html( get_the_date() ) . '</time>' );
	if ( get_the_author() ) {
		$parts[] = esc_html( get_the_author() );
	}
	$cats = get_the_category_list( ', ' );
	if ( $cats ) {
		$parts[] = $cats;
	}
	echo '<div class="entry-meta">' . implode( ' · ', $parts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Article JSON-LD for better search results.
 */
function wbw_starter_schema() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$data = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'BlogPosting',
		'headline'      => wp_strip_all_tags( get_the_title() ),
		'datePublished' => get_the_date( DATE_W3C ),
		'dateModified'  => get_the_modified_date( DATE_W3C ),
		'author'        => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', get_post_field( 'post_author' ) ) ),
		'publisher'     => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
		'mainEntityOfPage' => get_permalink(),
	);
	if ( has_post_thumbnail() ) {
		$data['image'] = get_the_post_thumbnail_url( null, 'full' );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
}
add_action( 'wp_head', 'wbw_starter_schema' );
