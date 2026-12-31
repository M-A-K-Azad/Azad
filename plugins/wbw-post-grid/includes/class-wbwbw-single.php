<?php
/**
 * Parts of one post, for cards and post pages designed in Elementor.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWBW_One extends WBWBW_Widget {

	/** Opens the box, prints the HTML of a part, closes it. */
	protected static function out( $html, $class = '' ) {
		if ( '' !== $html ) {
			echo '<div class="wbwbw wbwbw-one ' . esc_attr( $class ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWBW_Parts.
		}
	}

	/** Style of a simple text: alignment, colour, letters. */
	protected function plain_style( $sel, $links = false ) {
		$this->open( 's', __( 'Style', 'wbw-post-grid' ), true );
		$this->side( 'align', '.wbwbw-one' );
		$this->color( 'c', __( 'Colour', 'wbw-post-grid' ), $sel );
		if ( $links ) {
			$this->color( 'cl', __( 'Links', 'wbw-post-grid' ), '.wbwbw-one a' );
			$this->color( 'ch', __( 'Links under the mouse', 'wbw-post-grid' ), '.wbwbw-one a:hover' );
		}
		$this->typo( 't', explode( '|', $sel )[0] );
		$this->end_controls_section();
	}
}

class WBWBW_W_image extends WBWBW_One {
	const KEY = 'image';
	protected function register_controls() {
		$sizes = array();
		foreach ( get_intermediate_image_sizes() as $i ) {
			$sizes[ $i ] = $i;
		}
		$this->open( 'c', __( 'Picture', 'wbw-post-grid' ) );
		$this->post_control();
		$this->pick( 'file', __( 'File size', 'wbw-post-grid' ), $sizes + array( 'full' => __( 'Full size', 'wbw-post-grid' ) ), 'large' );
		$this->yes( 'link', __( 'Link to the post', 'wbw-post-grid' ), '' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'As it is', 'wbw-post-grid' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '21/9' => '21:9' ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwbw-ratio: {{VALUE}};' ) ) );
		$this->pick( 'none', __( 'Without picture', 'wbw-post-grid' ), array( 'hide' => __( 'Nothing', 'wbw-post-grid' ), 'first' => __( 'First picture of the text', 'wbw-post-grid' ), 'tile' => __( 'Coloured area with a letter', 'wbw-post-grid' ) ), 'hide' );
		$this->pick( 'hover', __( 'Under the mouse', 'wbw-post-grid' ), array( '' => __( 'Nothing', 'wbw-post-grid' ), 'zoom' => __( 'Larger', 'wbw-post-grid' ), 'out' => __( 'Smaller', 'wbw-post-grid' ), 'turn' => __( 'Larger and turned', 'wbw-post-grid' ), 'gray' => __( 'From grey to colour', 'wbw-post-grid' ), 'dark' => __( 'Darker', 'wbw-post-grid' ), 'shine' => __( 'Ray of light', 'wbw-post-grid' ) ), '' );
		$this->yes( 'cat', __( 'Category on the picture', 'wbw-post-grid' ), '' );
		$this->yes( 'tile', __( 'Day and month on the picture', 'wbw-post-grid' ), '' );
		$this->yes( 'caption', __( 'Caption', 'wbw-post-grid' ), '' );
		$this->yes( 'eager', __( 'Load at once', 'wbw-post-grid' ), '', array(), __( 'For a picture at the top of a page.', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Style', 'wbw-post-grid' ), true );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), '.wbwbw-top', 'border-radius', 100 );
		$this->border( 'o', '.wbwbw-top' );
		$this->shadow( 'sh', '.wbwbw-top' );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		if ( ! $p ) {
			return;
		}
		$pic = WBWBW_Parts::image( $p, array( 'size' => $s['file'], 'link' => 'yes' === $s['link'], 'eager' => 'yes' === $s['eager'], 'none' => $s['none'] ) );
		if ( ! $pic ) {
			self::note( __( 'This post has no featured image, so nothing is shown.', 'wbw-post-grid' ) );
			return;
		}
		$cat = 'yes' === $s['cat'] ? WBWBW_Parts::terms( $p, '', true, '', 1 ) : '';
		$cap = 'yes' === $s['caption'] ? wp_get_attachment_caption( WBWBW_Parts::image_id( $p, 'first' === $s['none'] ) ) : '';
		self::out( '<div class="wbwbw-top wbwbw-card">' . $pic . ( $cat ? '<div class="wbwbw-flag">' . $cat . '</div>' : '' ) . ( 'yes' === $s['tile'] ? WBWBW_Parts::tile( $p ) : '' ) . '</div>' . ( $cap ? '<p class="wbwbw-cap">' . wp_kses_post( $cap ) . '</p>' : '' ), 'wbwbw-pictured' . ( $s['hover'] ? ' h-' . $s['hover'] : '' ) );
	}
}

class WBWBW_W_title extends WBWBW_One {
	const KEY = 'title';
	protected function register_controls() {
		$this->open( 'c', __( 'Title', 'wbw-post-grid' ) );
		$this->post_control();
		$this->pick( 'tag', __( 'HTML tag', 'wbw-post-grid' ), self::tags(), 'h1' );
		$this->yes( 'link', __( 'Link to the post', 'wbw-post-grid' ), '' );
		$this->num( 'max', __( 'Letters at most', 'wbw-post-grid' ), 0, 0, 300, array(), __( '0: the whole title.', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-title|.wbwbw-title a' );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		if ( $p ) {
			self::out( WBWBW_Parts::title( $p, $s['tag'], 'yes' === $s['link'], (int) $s['max'] ) );
		}
	}
}

class WBWBW_W_excerpt extends WBWBW_One {
	const KEY = 'excerpt';
	protected function register_controls() {
		$this->open( 'c', __( 'Excerpt', 'wbw-post-grid' ) );
		$this->post_control();
		$this->num( 'words', __( 'Number of words', 'wbw-post-grid' ), 30, 1, 300 );
		$this->yes( 'own', __( 'Only excerpts written by hand', 'wbw-post-grid' ), '' );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-text' );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		if ( $p ) {
			self::out( WBWBW_Parts::excerpt( $p, max( 1, (int) $s['words'] ), 'yes' === $s['own'] ) );
		}
	}
}

class WBWBW_W_content extends WBWBW_One {
	const KEY = 'content';

	/** Posts whose text is being printed, so that a text can never contain itself. */
	private static $open = array();

	protected function register_controls() {
		$this->open( 'c', __( 'Content', 'wbw-post-grid' ) );
		$this->add_control( 'about', array( 'type' => C::RAW_HTML, 'raw' => esc_html__( 'The whole text of the post of the page. For a template that you use under Posts > Post Grid Widgets > Post pages.', 'wbw-post-grid' ), 'content_classes' => 'elementor-descriptor' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Style', 'wbw-post-grid' ), true );
		$this->color( 'c', __( 'Text', 'wbw-post-grid' ), '.wbwbw-content' );
		$this->color( 'cl', __( 'Links', 'wbw-post-grid' ), '.wbwbw-content a' );
		$this->typo( 't', '.wbwbw-content' );
		$this->color( 'ch', __( 'Headings', 'wbw-post-grid' ), '.wbwbw-content :is(h1,h2,h3,h4,h5,h6)' );
		$this->typo( 'th', '.wbwbw-content :is(h2,h3,h4)', array(), __( 'Headings', 'wbw-post-grid' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$p   = $this->the_post( array() );
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		if ( ! $p || isset( self::$open[ $p->ID ] ) || ( $doc && $doc->get_main_id() === $p->ID ) ) {
			return;
		}
		self::$open[ $p->ID ] = 1;
		$html = WBWBW_Data::with(
			$p,
			static function ( $p ) {
				$front = \Elementor\Plugin::$instance->frontend;
				$own   = \Elementor\Plugin::$instance->documents->get( $p->ID );
				if ( $own && $own->is_built_with_elementor() ) {
					return $front->get_builder_content( $p->ID, true );
				}
				$has = has_filter( 'the_content', array( $front, 'apply_builder_in_content' ) );
				if ( false !== $has ) {
					remove_filter( 'the_content', array( $front, 'apply_builder_in_content' ), $has );
				}
				$html = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- of WordPress.
				if ( false !== $has ) {
					add_filter( 'the_content', array( $front, 'apply_builder_in_content' ), $has );
				}
				return $html . wp_link_pages( array( 'echo' => 0 ) );
			}
		);
		unset( self::$open[ $p->ID ] );
		self::out( '<div class="wbwbw-content entry-content">' . $html . '</div>' );
	}
}

class WBWBW_W_date extends WBWBW_One {
	const KEY = 'date';
	protected function register_controls() {
		$this->open( 'c', __( 'Date', 'wbw-post-grid' ) );
		$this->post_control();
		$this->pick( 'which', __( 'Date', 'wbw-post-grid' ), array( '' => __( 'Published', 'wbw-post-grid' ), 'modified' => __( 'Last changed', 'wbw-post-grid' ) ) );
		$this->pick( 'as', __( 'Looks like', 'wbw-post-grid' ), self::date_kinds() );
		$this->text( 'own', __( 'Format', 'wbw-post-grid' ), 'j M Y', array( 'as' => 'own' ), __( 'Such as j F Y. Empty: like the website.', 'wbw-post-grid' ) );
		$this->text( 'before', __( 'Text before it', 'wbw-post-grid' ) );
		$this->yes( 'icon', __( 'Icon', 'wbw-post-grid' ), '' );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-meta' );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		if ( $p ) {
			$mod = 'modified' === $s['which'];
			self::out( '<div class="wbwbw-meta"><span>' . ( 'yes' === $s['icon'] ? WBWBW_Parts::icon( $mod ? 'modified' : 'date' ) : '' ) . '<span>' . ( '' !== $s['before'] ? esc_html( $s['before'] ) . ' ' : '' ) . WBWBW_Parts::date( $p, $s['as'], $s['own'], $mod ) . '</span></span></div>' );
		}
	}
}

class WBWBW_W_author extends WBWBW_One {
	const KEY = 'author';
	protected function register_controls() {
		$this->open( 'c', __( 'Author', 'wbw-post-grid' ) );
		$this->post_control();
		$this->yes( 'pic', __( 'Picture', 'wbw-post-grid' ) );
		$this->num( 'size', __( 'Size of the picture', 'wbw-post-grid' ), 36, 16, 160, array( 'pic' => 'yes' ) );
		$this->text( 'before', __( 'Text before the name', 'wbw-post-grid' ), __( 'By', 'wbw-post-grid' ) );
		$this->yes( 'link', __( 'Link to the posts of the author', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-by', true );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		$a = $p ? WBWBW_Parts::author( $p, 'yes' === $s['link'], 'yes' === $s['pic'] ? max( 16, (int) $s['size'] ) : 0, $s['before'] ) : '';
		self::out( $a ? '<div class="wbwbw-by">' . $a . '</div>' : '' );
	}
}

class WBWBW_W_cats extends WBWBW_One {
	const KEY = 'cats';
	protected function register_controls() {
		$this->open( 'c', __( 'Categories', 'wbw-post-grid' ) );
		$this->post_control();
		$this->pick( 'tax', __( 'Group', 'wbw-post-grid' ), array( '' => __( 'Fitting', 'wbw-post-grid' ) ) + WBWBW_Data::taxonomies() );
		$this->pick( 'look', __( 'Looks like', 'wbw-post-grid' ), array( 'plain' => __( 'Text', 'wbw-post-grid' ), 'chips' => __( 'Small buttons', 'wbw-post-grid' ) ), 'chips' );
		$this->text( 'before', __( 'Text before it', 'wbw-post-grid' ) );
		$this->num( 'max', __( 'Number at most', 'wbw-post-grid' ), 0, 0, 50, array(), __( '0: all.', 'wbw-post-grid' ) );
		$this->yes( 'link', __( 'Links', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$sel = '.wbwbw-terms :is(a,span)';
		$this->open( 's', __( 'Style', 'wbw-post-grid' ), true );
		$this->side( 'align', '.wbwbw-terms' );
		$this->color( 'c', __( 'Text', 'wbw-post-grid' ), '.wbwbw-terms|' . $sel );
		$this->color( 'b', __( 'Background', 'wbw-post-grid' ), $sel, 'background', array( 'look' => 'chips' ) );
		$this->color( 'hc', __( 'Text under the mouse', 'wbw-post-grid' ), '.wbwbw-terms a:hover' );
		$this->color( 'hb', __( 'Background under the mouse', 'wbw-post-grid' ), '.wbwbw-terms a:hover', 'background', array( 'look' => 'chips' ) );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), $sel, 'border-radius', 60, array( 'look' => 'chips' ) );
		$this->typo( 't', '.wbwbw-terms' );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		$t = $p ? WBWBW_Parts::terms( $p, $s['tax'], 'yes' === $s['link'], 'chips' === $s['look'] ? ' ' : ', ', (int) $s['max'] ) : '';
		if ( $p && ! $t ) {
			self::note( __( 'This post has no terms of this group, so nothing is shown.', 'wbw-post-grid' ) );
		}
		self::out( $t ? '<div class="wbwbw-terms is-' . sanitize_html_class( $s['look'] ) . '">' . ( '' !== $s['before'] ? '<b class="wbwbw-lb">' . esc_html( $s['before'] ) . '</b> ' : '' ) . $t . '</div>' : '' );
	}
}

class WBWBW_W_meta extends WBWBW_One {
	const KEY = 'meta';
	protected function register_controls() {
		$this->open( 'c', __( 'Meta line', 'wbw-post-grid' ) );
		$this->post_control();
		$this->many( 'which', __( 'Show', 'wbw-post-grid' ), WBWBW_Parts::meta_items(), array( 'date', 'author', 'comments', 'time' ) );
		$this->yes( 'icons', __( 'Icons', 'wbw-post-grid' ) );
		$this->yes( 'link', __( 'Links', 'wbw-post-grid' ) );
		$this->pick( 'date_as', __( 'Dates', 'wbw-post-grid' ), self::date_kinds() );
		$this->text( 'date_own', __( 'Format', 'wbw-post-grid' ), 'j M Y', array( 'date_as' => 'own' ) );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-meta', true );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		self::out( $p ? WBWBW_Parts::meta( $p, array( 'which' => $s['which'], 'icons' => 'yes' === $s['icons'], 'links' => 'yes' === $s['link'], 'date_as' => $s['date_as'], 'date_own' => $s['date_own'] ) ) : '' );
	}
}

class WBWBW_W_more extends WBWBW_One {
	const KEY = 'more';
	protected function register_controls() {
		$this->open( 'c', __( 'Read more', 'wbw-post-grid' ) );
		$this->post_control();
		$this->text( 'text', __( 'Text', 'wbw-post-grid' ), __( 'Read more', 'wbw-post-grid' ) );
		$this->pick( 'look', __( 'Looks like', 'wbw-post-grid' ), array( 'link' => __( 'Link', 'wbw-post-grid' ), 'button' => __( 'Button', 'wbw-post-grid' ), 'frame' => __( 'Button with border', 'wbw-post-grid' ) ), 'button' );
		$this->yes( 'arrow', __( 'Arrow', 'wbw-post-grid' ) );
		$this->yes( 'full', __( 'Full width', 'wbw-post-grid' ), '' );
		$this->yes( 'blank', __( 'Open in a new tab', 'wbw-post-grid' ), '' );
		$this->end_controls_section();
		$this->open( 's', __( 'Alignment', 'wbw-post-grid' ), true );
		$this->side( 'align', '.wbwbw-one' );
		$this->end_controls_section();
		$this->button_style( 'btn', __( 'Button', 'wbw-post-grid' ), '.wbwbw-more' );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		self::out( $p ? WBWBW_Parts::more( $p, $s['text'], $s['look'], 'yes' === $s['arrow'], 'yes' === $s['blank'] ) : '', 'yes' === $s['full'] ? 'is-full' : '' );
	}
}

class WBWBW_W_field extends WBWBW_One {
	const KEY = 'field';
	protected function register_controls() {
		$this->open( 'c', __( 'Custom field', 'wbw-post-grid' ) );
		$this->post_control();
		$this->text( 'key', __( 'Name of the field', 'wbw-post-grid' ), '', array(), __( 'Such as the field name in ACF. Names that begin with an underscore are private and are not shown.', 'wbw-post-grid' ) );
		$this->pick( 'as', __( 'Show as', 'wbw-post-grid' ), self::field_kinds(), 'text' );
		$this->text( 'before', __( 'Text before it', 'wbw-post-grid' ) );
		$this->text( 'after', __( 'Text after it', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-field', true );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		$f = $p ? WBWBW_Parts::field( $p, $s['key'], $s['before'], $s['as'], $s['after'] ) : '';
		if ( $p && ! $f ) {
			self::note( __( 'This post has no such field, or it is empty, so nothing is shown.', 'wbw-post-grid' ) );
		}
		self::out( $f );
	}
}

class WBWBW_W_authorbox extends WBWBW_One {
	const KEY = 'authorbox';
	protected function register_controls() {
		$this->open( 'c', __( 'Author box', 'wbw-post-grid' ) );
		$this->post_control();
		$this->num( 'size', __( 'Size of the picture', 'wbw-post-grid' ), 84, 0, 240, array(), __( '0: no picture.', 'wbw-post-grid' ) );
		$this->text( 'before', __( 'Text above the name', 'wbw-post-grid' ), __( 'Written by', 'wbw-post-grid' ) );
		$this->pick( 'tag', __( 'HTML tag of the name', 'wbw-post-grid' ), self::tags(), 'h3' );
		$this->yes( 'bio', __( 'Biography', 'wbw-post-grid' ), 'yes', array(), __( 'From Users > Profile.', 'wbw-post-grid' ) );
		$this->yes( 'site', __( 'Link to the website of the author', 'wbw-post-grid' ), '' );
		$this->text( 'all', __( 'Link to the posts of the author', 'wbw-post-grid' ), __( 'All posts', 'wbw-post-grid' ), array(), __( 'Empty: no link.', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Box', 'wbw-post-grid' ), true );
		$this->back( 'b', '.wbwbw-abox' );
		$this->border( 'o', '.wbwbw-abox' );
		$this->size( 'r', __( 'Round corners', 'wbw-post-grid' ), '.wbwbw-abox', 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-post-grid' ), '.wbwbw-abox' );
		$this->end_controls_section();
		$this->text_style( 'name', __( 'Name', 'wbw-post-grid' ), '.wbwbw-title' );
		$this->text_style( 'bio_s', __( 'Biography', 'wbw-post-grid' ), '.wbwbw-text' );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( $s );
		$u = $p ? get_userdata( $p->post_author ) : null;
		if ( ! $u ) {
			return;
		}
		$n    = (int) $s['size'];
		$tag  = WBWBW_Parts::tag( $s['tag'] );
		$bio  = 'yes' === $s['bio'] ? trim( (string) get_the_author_meta( 'description', $u->ID ) ) : '';
		$html = ( '' !== $s['before'] ? '<div class="wbwbw-over">' . esc_html( $s['before'] ) . '</div>' : '' ) . '<' . $tag . ' class="wbwbw-title">' . esc_html( $u->display_name ) . '</' . $tag . '>' . ( $bio ? '<div class="wbwbw-text">' . wp_kses_post( wpautop( $bio ) ) . '</div>' : '' );
		$link = ( '' !== $s['all'] ? '<a href="' . esc_url( get_author_posts_url( $u->ID ) ) . '">' . esc_html( $s['all'] ) . '</a>' : '' ) . ( 'yes' === $s['site'] && $u->user_url ? '<a href="' . esc_url( $u->user_url ) . '" rel="noopener">' . esc_html__( 'Website', 'wbw-post-grid' ) . '</a>' : '' );
		self::out( '<div class="wbwbw-abox">' . ( $n ? get_avatar( $u->ID, $n * 2, '', '', array( 'width' => $n, 'height' => $n, 'loading' => 'lazy' ) ) : '' ) . '<div>' . $html . ( $link ? '<p class="wbwbw-alinks">' . $link . '</p>' : '' ) . '</div></div>' );
	}
}

class WBWBW_W_nav extends WBWBW_One {
	const KEY = 'nav';
	protected function register_controls() {
		$this->open( 'c', __( 'Navigation', 'wbw-post-grid' ) );
		$this->yes( 'same', __( 'Only in the same category', 'wbw-post-grid' ), '' );
		$this->yes( 'pic', __( 'Pictures', 'wbw-post-grid' ) );
		$this->text( 'prev', __( 'Text for the post before', 'wbw-post-grid' ), __( 'Post before', 'wbw-post-grid' ) );
		$this->text( 'next', __( 'Text for the next post', 'wbw-post-grid' ), __( 'Next post', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->plain_style( '.wbwbw-nav', true );
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_post( array() );
		if ( ! $p ) {
			return;
		}
		$tax  = 'yes' === $s['same'] ? WBWBW_Data::main_tax( $p->post_type ) : '';
		$html = WBWBW_Data::with(
			$p,
			static function () use ( $s, $tax ) {
				$out = '';
				foreach ( array( 'prev' => true, 'next' => false ) as $k => $before ) {
					$o = $tax ? get_adjacent_post( true, '', $before, $tax ) : get_adjacent_post( false, '', $before );
					if ( $o instanceof WP_Post ) {
						$pic  = 'yes' === $s['pic'] && has_post_thumbnail( $o ) ? get_the_post_thumbnail( $o, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
						$out .= '<a class="is-' . $k . '" rel="' . $k . '" href="' . esc_url( get_permalink( $o ) ) . '">' . $pic . '<span><small>' . esc_html( $s[ $k ] ) . '</small><b>' . esc_html( html_entity_decode( WBWBW_Parts::name( $o ), ENT_QUOTES, 'UTF-8' ) ) . '</b></span></a>';
					}
				}
				return $out;
			}
		);
		self::out( $html ? '<nav class="wbwbw-nav" aria-label="' . esc_attr__( 'Other posts', 'wbw-post-grid' ) . '">' . $html . '</nav>' : '' );
	}
}

class WBWBW_W_comments extends WBWBW_One {
	const KEY = 'comments';
	protected function register_controls() {
		$this->open( 'c', __( 'Comments', 'wbw-post-grid' ) );
		$this->add_control( 'about', array( 'type' => C::RAW_HTML, 'raw' => esc_html__( 'The comments and the comment form look like in your theme. They appear on the page of a post, not while you design.', 'wbw-post-grid' ), 'content_classes' => 'elementor-descriptor' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$p = $this->the_post( array() );
		if ( WBWBW_Data::editing() || ! is_singular() || ! $p || get_queried_object_id() !== $p->ID ) {
			self::note( __( 'Here visitors see the comments and the comment form of your theme.', 'wbw-post-grid' ) );
			return;
		}
		if ( ! comments_open( $p ) && ! get_comments_number( $p ) ) {
			return;
		}
		echo '<div class="wbwbw wbwbw-comments">';
		comments_template();
		echo '</div>';
	}
}
