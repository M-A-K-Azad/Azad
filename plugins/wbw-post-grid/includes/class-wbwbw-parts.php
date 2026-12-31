<?php
/**
 * The parts of a post as HTML. The cards and the single widgets use the same ones.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Parts {

	public static function icon( $name ) {
		$p = array(
			'prev'     => '<path d="M15 5l-7 7 7 7"/>',
			'next'     => '<path d="M9 5l7 7-7 7"/>',
			'arrow'    => '<path d="M4 12h15M13 6l6 6-6 6"/>',
			'close'    => '<path d="M5.5 5.5l13 13M18.5 5.5l-13 13"/>',
			'filter'   => '<path d="M4 7h16M7 12h10M10 17h4"/>',
			'search'   => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/>',
			'date'     => '<rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 10h16M8.5 3v4M15.5 3v4"/>',
			'modified' => '<path d="M20 12a8 8 0 1 1-2.6-5.9M20 3.5V8h-4.5"/>',
			'author'   => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/>',
			'cats'     => '<path d="M3.5 6.500a1.5 1.5 0 0 1 1.5-1.500h4l2 2.500h8a1.5 1.5 0 0 1 1.5 1.500v9a1.5 1.5 0 0 1-1.5 1.500H5a1.5 1.5 0 0 1-1.5-1.500z"/>',
			'tags'     => '<path d="M4 4h7.500l8.5 8.5-7.5 7.500L4 11.500z"/><path d="M8.2 8.200v.01"/>',
			'comments' => '<path d="M4 5h16v11.500H11l-4.5 4v-4H4z"/>',
			'time'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.2l3.5 2"/>',
		);
		return '<svg class="wbwbw-i" viewBox="0 0 24 24" aria-hidden="true">' . $p[ $name ] . '</svg>';
	}

	/** A tag from the list, so that a setting can never bring in another one. */
	public static function tag( $tag, $else = 'h3' ) {
		return in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $tag : $else;
	}

	public static function name( $p ) {
		$t = trim( wp_strip_all_tags( get_the_title( $p ) ) );
		return '' !== $t ? $t : __( '(no title)', 'wbw-post-grid' );
	}

	private static function target( $blank ) {
		return $blank ? ' target="_blank" rel="noopener"' : '';
	}

	/** @param int $max Letters at most, 0: all. */
	public static function title( $p, $tag = 'h3', $link = true, $max = 0, $blank = false ) {
		$tag = self::tag( $tag );
		$t   = self::name( $p );
		$raw = html_entity_decode( $t, ENT_QUOTES, 'UTF-8' );
		if ( $max > 0 && mb_strlen( $raw ) > $max ) {
			$t = esc_html( rtrim( mb_substr( $raw, 0, $max ) ) . '…' );
		} else {
			$t = esc_html( $raw );
		}
		return '<' . $tag . ' class="wbwbw-title">' . ( $link ? '<a href="' . esc_url( get_permalink( $p ) ) . '"' . self::target( $blank ) . '>' . $t . '</a>' : $t ) . '</' . $tag . '>';
	}

	/** Plain text of a post, without shortcodes and blocks that are no text. */
	public static function plain( $p ) {
		$t = strip_shortcodes( excerpt_remove_blocks( $p->post_content ) );
		$t = preg_replace( '#<(style|script|figcaption)\b[^>]*>.*?</\1>#is', ' ', $t );
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $t ) ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/** The excerpt, else the first words of the text. */
	public static function excerpt( $p, $words = 20, $own_only = false ) {
		if ( post_password_required( $p ) ) {
			return '';
		}
		$t = trim( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $p->post_excerpt ) ), ENT_QUOTES, 'UTF-8' ) );
		$t = '' === $t && ! $own_only ? self::plain( $p ) : $t;
		$t = $words > 0 ? wp_trim_words( $t, $words, '…' ) : $t;
		return '' === $t ? '' : '<div class="wbwbw-text"><p>' . esc_html( $t ) . '</p></div>';
	}

	public static function date( $p, $as = '', $own = '', $modified = false ) {
		$ts = (int) ( $modified ? get_post_modified_time( 'U', true, $p ) : get_post_time( 'U', true, $p ) );
		if ( 'ago' === $as ) {
			/* translators: %s: a time span such as "3 days" */
			$t = sprintf( __( '%s ago', 'wbw-post-grid' ), human_time_diff( $ts ) );
		} else {
			$t = wp_date( 'own' === $as && '' !== trim( (string) $own ) ? $own : get_option( 'date_format' ), $ts );
		}
		return '<time datetime="' . esc_attr( wp_date( 'c', $ts ) ) . '">' . esc_html( $t ) . '</time>';
	}

	/** Day and month as a small tile on the picture. */
	public static function tile( $p ) {
		$ts = (int) get_post_time( 'U', true, $p );
		return '<time class="wbwbw-tile" datetime="' . esc_attr( wp_date( 'c', $ts ) ) . '"><b>' . esc_html( wp_date( 'j', $ts ) ) . '</b>' . esc_html( wp_date( 'M', $ts ) ) . '</time>';
	}

	public static function author( $p, $link = true, $pic = 0, $before = '' ) {
		$id   = (int) $p->post_author;
		$name = get_the_author_meta( 'display_name', $id );
		if ( '' === (string) $name ) {
			return '';
		}
		$url  = $link ? get_author_posts_url( $id ) : '';
		$html = $url ? '<a href="' . esc_url( $url ) . '" rel="author">' . esc_html( $name ) . '</a>' : esc_html( $name );
		return '<span class="wbwbw-author">' . ( $pic ? get_avatar( $id, $pic * 2, '', '', array( 'width' => $pic, 'height' => $pic, 'loading' => 'lazy' ) ) : '' ) . '<span>' . ( '' !== $before ? esc_html( $before ) . ' ' : '' ) . $html . '</span></span>';
	}

	/** Terms of a post. $tax '': the main group of its post type. */
	public static function terms( $p, $tax = '', $link = true, $sep = ', ', $max = 0 ) {
		$tax = '' === $tax ? WBWBW_Data::main_tax( $p->post_type ) : $tax;
		if ( ! $tax || ! isset( WBWBW_Data::taxonomies()[ $tax ] ) ) {
			return '';
		}
		$out   = array();
		$terms = get_the_terms( $p->ID, $tax );
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$url   = $link ? get_term_link( $t ) : '';
			$name  = esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) );
			$out[] = $url && ! is_wp_error( $url ) ? '<a href="' . esc_url( $url ) . '" rel="tag">' . $name . '</a>' : '<span>' . $name . '</span>';
			if ( $max && count( $out ) >= $max ) {
				break;
			}
		}
		return implode( $sep, $out );
	}

	public static function minutes( $p, $speed = 200 ) {
		$t = self::plain( $p );
		$n = '' === $t ? 0 : count( preg_split( '/\s+/u', $t ) );
		return max( 1, (int) ceil( $n / max( 50, $speed ) ) );
	}

	public static function meta_items() {
		return array( 'date' => __( 'Date', 'wbw-post-grid' ), 'modified' => __( 'Last changed', 'wbw-post-grid' ), 'author' => __( 'Author', 'wbw-post-grid' ), 'cats' => __( 'Categories', 'wbw-post-grid' ), 'tags' => __( 'Tags', 'wbw-post-grid' ), 'comments' => __( 'Comments', 'wbw-post-grid' ), 'time' => __( 'Reading time', 'wbw-post-grid' ) );
	}

	/**
	 * Date, author and so on in one line.
	 *
	 * @param array $o which (list of meta_items), icons, links, date_as, date_own.
	 */
	public static function meta( $p, $o ) {
		$out  = '';
		$link = ! isset( $o['links'] ) || $o['links'];
		foreach ( (array) $o['which'] as $w ) {
			$h = '';
			if ( 'date' === $w || 'modified' === $w ) {
				$h = self::date( $p, $o['date_as'] ?? '', $o['date_own'] ?? '', 'modified' === $w );
			} elseif ( 'author' === $w ) {
				$h = self::author( $p, $link );
			} elseif ( 'cats' === $w ) {
				$h = self::terms( $p, '', $link );
			} elseif ( 'tags' === $w ) {
				$h = self::terms( $p, 'post_tag', $link );
			} elseif ( 'comments' === $w && ( comments_open( $p ) || $p->comment_count ) ) {
				/* translators: %s: number of comments */
				$t = esc_html( sprintf( _n( '%s comment', '%s comments', (int) $p->comment_count, 'wbw-post-grid' ), number_format_i18n( $p->comment_count ) ) );
				$h = $link ? '<a href="' . esc_url( get_comments_link( $p ) ) . '">' . $t . '</a>' : $t;
			} elseif ( 'time' === $w ) {
				/* translators: %s: number of minutes */
				$h = esc_html( sprintf( __( '%s min read', 'wbw-post-grid' ), number_format_i18n( self::minutes( $p ) ) ) );
			}
			$out .= $h ? '<span class="m-' . $w . '">' . ( ! empty( $o['icons'] ) ? self::icon( $w ) : '' ) . '<span>' . $h . '</span></span>' : '';
		}
		return $out ? '<div class="wbwbw-meta' . ( empty( $o['icons'] ) ? ' is-dots' : '' ) . '">' . $out . '</div>' : '';
	}

	public static function more( $p, $text = '', $look = 'link', $arrow = true, $blank = false ) {
		$text = '' !== trim( (string) $text ) ? $text : __( 'Read more', 'wbw-post-grid' );
		return '<div class="wbwbw-go"><a class="wbwbw-more is-' . sanitize_html_class( $look ) . '" href="' . esc_url( get_permalink( $p ) ) . '"' . self::target( $blank ) . '>' . esc_html( $text ) . '<span class="screen-reader-text">: ' . esc_html( self::name( $p ) ) . '</span>' . ( $arrow ? self::icon( 'arrow' ) : '' ) . '</a></div>';
	}

	/** Number of the picture of a post: the featured image, else, if wished, the first one in the text. */
	public static function image_id( $p, $first = false ) {
		$id = (int) get_post_thumbnail_id( $p );
		if ( ! $id && $first && preg_match( '/wp-image-(\d+)/', $p->post_content, $m ) && wp_attachment_is_image( (int) $m[1] ) ) {
			$id = (int) $m[1];
		}
		return $id;
	}

	/**
	 * @param array $o size, link, eager, blank, none ('tile': a coloured area with the first letter, 'first': first picture of the text, else the tile, 'hide': nothing).
	 */
	public static function image( $p, $o = array() ) {
		$o   += array( 'size' => 'medium_large', 'link' => true, 'eager' => false, 'blank' => false, 'none' => 'tile' );
		$id   = self::image_id( $p, 'first' === $o['none'] );
		$alt  = $id ? trim( wp_strip_all_tags( get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) : '';
		$atts = array( 'class' => 'wbwbw-img', 'loading' => $o['eager'] ? 'eager' : 'lazy', 'alt' => '' !== $alt ? $alt : ( $o['link'] ? '' : self::name( $p ) ) );
		if ( $o['eager'] ) {
			$atts['fetchpriority'] = 'high';
		}
		$html = $id ? wp_get_attachment_image( $id, $o['size'], false, $atts ) : '';
		if ( ! $html ) {
			if ( 'hide' === $o['none'] ) {
				return '';
			}
			$html = '<span class="wbwbw-nopic" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( html_entity_decode( self::name( $p ), ENT_QUOTES, 'UTF-8' ), 0, 1 ) ) ) . '</span>';
		}
		// The title beside it is the same link, so the picture is left out for keyboards and screen readers.
		return $o['link'] ? '<a class="wbwbw-pic" href="' . esc_url( get_permalink( $p ) ) . '"' . self::target( $o['blank'] ) . ' tabindex="-1" aria-hidden="true">' . $html . '</a>' : '<span class="wbwbw-pic">' . $html . '</span>';
	}

	/** A custom field as text, date, link or picture. */
	public static function field( $p, $key, $before = '', $as = 'text', $after = '' ) {
		$key = WBWBW_Data::open_field( $key );
		$v   = $key && ! post_password_required( $p ) ? get_post_meta( $p->ID, $key, true ) : '';
		if ( ! is_scalar( $v ) || '' === trim( (string) $v ) ) {
			return '';
		}
		$v = trim( (string) $v );
		if ( 'date' === $as ) {
			$ts = preg_match( '/^\d{8}$/', $v ) ? strtotime( substr( $v, 0, 4 ) . '-' . substr( $v, 4, 2 ) . '-' . substr( $v, 6 ) ) : ( ctype_digit( $v ) ? (int) $v : strtotime( $v ) );
			$h  = $ts ? esc_html( date_i18n( get_option( 'date_format' ), $ts ) ) : esc_html( $v );
		} elseif ( 'number' === $as && is_numeric( $v ) ) {
			$h = esc_html( number_format_i18n( (float) $v, strlen( rtrim( (string) strrchr( $v, '.' ), '0' ) ) > 1 ? 2 : 0 ) );
		} elseif ( 'link' === $as && esc_url( $v ) ) {
			$h = '<a href="' . esc_url( $v ) . '">' . esc_html( preg_replace( '#^https?://(www\.)?|/$#', '', $v ) ) . '</a>';
		} elseif ( 'image' === $as ) {
			$h = ctype_digit( $v ) ? wp_get_attachment_image( (int) $v, 'medium' ) : ( esc_url( $v ) ? '<img src="' . esc_url( $v ) . '" alt="" loading="lazy">' : '' );
		} else {
			$h = wp_kses_post( $v );
		}
		return $h ? '<div class="wbwbw-field">' . ( '' !== $before ? '<span class="wbwbw-lb">' . esc_html( $before ) . '</span> ' : '' ) . $h . ( '' !== $after ? ' ' . esc_html( $after ) : '' ) . '</div>' : '';
	}
}
