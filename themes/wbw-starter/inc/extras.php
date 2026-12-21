<?php
/**
 * Extra features (active with the free monthly key).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wbw_starter_breadcrumbs() {
	if ( ! wbw_starter_feature( 'wbw_breadcrumbs' ) || is_front_page() ) {
		return;
	}
	$items = array( '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'wbw-starter' ) . '</a>' );
	if ( is_singular( 'post' ) ) {
		$cats = get_the_category();
		if ( $cats ) {
			$items[] = '<a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>';
		}
		$items[] = '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $anc ) {
			$items[] = '<a href="' . esc_url( get_permalink( $anc ) ) . '">' . esc_html( get_the_title( $anc ) ) . '</a>';
		}
		$items[] = '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_archive() ) {
		$items[] = '<span>' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</span>';
	} elseif ( is_search() ) {
		$items[] = '<span>' . esc_html__( 'Search', 'wbw-starter' ) . '</span>';
	}
	echo '<nav class="wbw-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'wbw-starter' ) . '">' . implode( ' › ', $items ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function wbw_starter_share() {
	if ( ! wbw_starter_feature( 'wbw_share' ) ) {
		return;
	}
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( wp_strip_all_tags( get_the_title() ) );
	$links = array(
		'fb' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'x'  => array( 'X', 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title ),
		'li' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url ),
		'wa' => array( 'WhatsApp', 'https://wa.me/?text=' . $title . '%20' . $url ),
	);
	echo '<div class="wbw-share">';
	foreach ( $links as $class => $l ) {
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $l[1] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $l[0] ) . '</a>';
	}
	echo '</div>';
}

function wbw_starter_author_box() {
	if ( ! wbw_starter_feature( 'wbw_author' ) ) {
		return;
	}
	$id = get_the_author_meta( 'ID' );
	echo '<div class="wbw-author-box">' . get_avatar( $id, 72 ) . '<div><strong>' . esc_html( get_the_author() ) . '</strong>';
	$bio = get_the_author_meta( 'description' );
	if ( $bio ) {
		echo '<p>' . esc_html( $bio ) . '</p>';
	}
	echo '<a href="' . esc_url( get_author_posts_url( $id ) ) . '">' . esc_html__( 'More posts', 'wbw-starter' ) . ' →</a></div></div>';
}

function wbw_starter_related() {
	if ( ! wbw_starter_feature( 'wbw_related' ) ) {
		return;
	}
	$cats = wp_get_post_categories( get_the_ID() );
	$q    = new WP_Query(
		array(
			'category__in'        => $cats,
			'post__not_in'        => array( get_the_ID() ),
			'posts_per_page'      => 3,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $q->have_posts() ) {
		return;
	}
	echo '<section class="wbw-related"><h2>' . esc_html__( 'Related posts', 'wbw-starter' ) . '</h2><div class="wbw-related-grid">';
	while ( $q->have_posts() ) {
		$q->the_post();
		echo '<a href="' . esc_url( get_permalink() ) . '">';
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( 'wbw-card' );
		}
		echo '<span>' . esc_html( get_the_title() ) . '</span></a>';
	}
	echo '</div></section>';
	wp_reset_postdata();
}
