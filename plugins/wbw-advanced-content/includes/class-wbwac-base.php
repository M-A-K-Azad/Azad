<?php
/**
 * What the widgets share: texts, signs, templates, posts, columns, sliders and looks.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWAC_Base extends WBWAC_Widget {

	/** Templates that are being printed now, so that none contains itself. */
	private static $busy = array();

	/* ------------------------------------------------------------ texts */

	/** Texts may have simple formatting. */
	public static function inline( $t ) {
		$t = is_scalar( $t ) ? (string) $t : '';
		$t = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t );
		return wp_kses( $t, array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'small' => array(), 'sup' => array(), 'sub' => array(), 'br' => array(), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) );
	}

	/** Text inside a link or a button: no links in it. */
	protected static function plain( $t ) {
		return wp_kses( self::inline( $t ), array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'small' => array(), 'br' => array() ) );
	}

	protected static function str( $r, $k ) {
		return is_scalar( $r[ $k ] ?? null ) ? trim( (string) $r[ $k ] ) : '';
	}

	protected static function one_of( $v, $list, $default = '' ) {
		return is_string( $v ) && in_array( $v, $list, true ) ? $v : $default;
	}

	protected static function tag( $v, $default = 'h3' ) {
		return self::one_of( $v, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), $default );
	}

	/** <x class="…">text</x>, or nothing without a text. */
	protected static function el( $tag, $class, $html ) {
		return '' === $html ? '' : '<' . $tag . ' class="wbwac-' . $class . '">' . $html . '</' . $tag . '>';
	}

	protected static function icon( $v ) {
		if ( empty( $v['value'] ) ) {
			return '';
		}
		ob_start();
		\Elementor\Icons_Manager::render_icon( $v, array( 'aria-hidden' => 'true' ) );
		return (string) ob_get_clean();
	}

	protected static function picture( $m, $size = 'medium_large', $alt = null ) {
		$id = is_array( $m ) ? (int) ( $m['id'] ?? 0 ) : 0;
		$h  = $id ? wp_get_attachment_image( $id, $size, false, array( 'loading' => 'lazy' ) + ( null === $alt ? array() : array( 'alt' => $alt ) ) ) : '';
		return $h || empty( $m['url'] ) || ! is_string( $m['url'] ) ? $h : '<img src="' . esc_url( $m['url'] ) . '" alt="' . esc_attr( (string) $alt ) . '" loading="lazy">';
	}

	protected static function anchor( $l, $class, $inner, $more = '' ) {
		$url = is_array( $l ) && is_string( $l['url'] ?? null ) ? esc_url( trim( $l['url'] ) ) : '';
		if ( '' === $url ) {
			return '';
		}
		$rel = trim( ( ! empty( $l['is_external'] ) ? 'noopener ' : '' ) . ( ! empty( $l['nofollow'] ) ? 'nofollow' : '' ) );
		return '<a class="' . esc_attr( $class ) . '" href="' . $url . '"' . ( ! empty( $l['is_external'] ) ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' ) . $more . '>' . $inner . '</a>';
	}

	/** Button with the name of its box for screen readers. */
	protected static function button( $r, $name = '', $class = 'wbwac-btn' ) {
		$text = self::plain( self::str( $r, 'btn' ) );
		$name = wp_strip_all_tags( $name );
		return '' === $text ? '' : self::anchor( $r['link'] ?? array(), $class, '<span>' . $text . '</span>' . ( '' === $name ? '' : '<span class="wbwac-sr">: ' . esc_html( $name ) . '</span>' ) );
	}

	/** An Elementor template. */
	protected static function template( $id ) {
		$id = (int) $id;
		if ( ! $id || isset( self::$busy[ $id ] ) || 'publish' !== get_post_status( $id ) || 'elementor_library' !== get_post_type( $id ) || get_the_ID() === $id ) {
			return '';
		}
		self::$busy[ $id ] = 1;
		$html              = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id );
		unset( self::$busy[ $id ] );
		return (string) $html;
	}

	protected static function rich( $t ) {
		return '' === trim( (string) $t ) ? '' : do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $t ) ) ) );
	}

	/** Content of a panel: text or template. */
	protected static function body( $r ) {
		return 'tpl' === ( $r['what'] ?? '' ) ? self::template( $r['tpl'] ?? 0 ) : self::rich( $r['text'] ?? '' );
	}

	/* ------------------------------------------------------------ fields */

	/** Short form for fields of a repeater. */
	protected static function add( $r ) {
		return static function ( $id, $label, $type = C::TEXT, $more = array(), $wide = false ) use ( $r ) {
			$set = $more + array( 'label' => $label, 'type' => $type ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::SELECT2 ), true ) ? array( 'label_block' => true ) : array() ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::MEDIA, C::WYSIWYG ), true ) ? array( 'dynamic' => array( 'active' => true ) ) : array() );
			if ( $wide ) {
				$r->add_responsive_control( $id, $set );
			} else {
				$r->add_control( $id, $set );
			}
		};
	}

	protected function repeat( $id, $label, $r, $default, $title = 'title', $if = array() ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => $default, 'title_field' => '{{{ elementor.helpers.sanitize( ' . $title . ' || "…" ) }}}', 'condition' => $if ) ) );
	}

	protected static function body_fields( $a ) {
		$a( 'what', __( 'Content', 'wbw-advanced-content' ), C::SELECT, array( 'options' => array( '' => __( 'Text', 'wbw-advanced-content' ), 'tpl' => __( 'Elementor template', 'wbw-advanced-content' ) ), 'default' => '' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::WYSIWYG, array( 'condition' => array( 'what' => '' ), 'show_label' => false ) );
		$a( 'tpl', __( 'Template', 'wbw-advanced-content' ), C::SELECT2, array( 'options' => self::templates(), 'default' => '', 'condition' => array( 'what' => 'tpl' ), 'description' => __( 'Make it under Templates > Saved Templates. A template may contain these widgets too.', 'wbw-advanced-content' ) ) );
	}

	/** Icon, picture, number or letters in front of a title. Without $pic the entry already has a picture field of its own. */
	protected static function sign_fields( $a, $default = 'icon', $pic = true ) {
		$a( 'sign', __( 'Sign', 'wbw-advanced-content' ), C::SELECT, array( 'options' => array( 'icon' => __( 'Icon', 'wbw-advanced-content' ), 'image' => __( 'Picture', 'wbw-advanced-content' ), 'word' => __( 'Number or letters', 'wbw-advanced-content' ), 'none' => __( 'None', 'wbw-advanced-content' ) ), 'default' => $default ) );
		$a( 'icon', __( 'Icon', 'wbw-advanced-content' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false, 'condition' => array( 'sign' => 'icon' ) ) );
		if ( $pic ) {
			$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA, array( 'condition' => array( 'sign' => 'image' ) ) );
		}
		$a( 'word', __( 'Number or letters', 'wbw-advanced-content' ), C::TEXT, array( 'condition' => array( 'sign' => 'word' ), 'description' => __( 'Empty: 1, 2, 3 …', 'wbw-advanced-content' ) ) );
	}

	protected static function sign( $r, $n = 1 ) {
		switch ( $r['sign'] ?? '' ) {
			case 'icon':
				$in = self::icon( $r['icon'] ?? array() );
				break;
			case 'image':
				$in = self::picture( $r['image'] ?? array(), 'medium', '' );
				break;
			case 'word':
				$in = esc_html( '' === self::str( $r, 'word' ) ? (string) $n : self::str( $r, 'word' ) );
				break;
			default:
				$in = '';
		}
		return '' === $in ? '' : '<span class="wbwac-sign is-' . esc_attr( $r['sign'] ) . '" aria-hidden="true">' . $in . '</span>';
	}

	/* ------------------------------------------------------------ posts and categories */

	private static function types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $k => $t ) {
			if ( ! in_array( $k, array( 'attachment', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ), true ) ) {
				$out[ $k ] = $t->labels->name;
			}
		}
		return $out;
	}

	private static function taxes() {
		$out = array();
		foreach ( get_taxonomies( array( 'public' => true, 'hierarchical' => true ), 'objects' ) as $k => $t ) {
			$out[ $k ] = $t->labels->name . ' (' . $k . ')';
		}
		return $out;
	}

	private static function terms() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			$all = get_terms( array( 'taxonomy' => array_keys( self::taxes() ), 'hide_empty' => false, 'number' => 300 ) );
			foreach ( is_array( $all ) ? $all : array() as $t ) {
				$out[ $t->term_id ] = $t->name . ' (' . $t->taxonomy . ')';
			}
		}
		return $out;
	}

	/** Where the entries come from. */
	protected function source( $terms = true ) {
		$list = array( '' => __( 'Written here', 'wbw-advanced-content' ), 'posts' => __( 'Posts, pages or products', 'wbw-advanced-content' ) ) + ( $terms ? array( 'terms' => __( 'Categories with their newest posts', 'wbw-advanced-content' ) ) : array() );
		$any  = array( 'src!' => '' );
		$this->pick( 'src', __( 'Entries', 'wbw-advanced-content' ), $list );
		$this->pick( 'type', __( 'Kind', 'wbw-advanced-content' ), self::types(), 'post', array( 'src' => 'posts' ) );
		if ( $terms ) {
			$this->pick( 'tax', __( 'Kind of category', 'wbw-advanced-content' ), self::taxes(), 'category', array( 'src' => 'terms' ) );
		}
		$this->many( 'cats', __( 'Only these categories', 'wbw-advanced-content' ), self::terms(), array(), $any, __( 'Empty: all.', 'wbw-advanced-content' ) );
		$this->num( 'max', __( 'How many entries', 'wbw-advanced-content' ), 5, 1, 30, $any );
		if ( $terms ) {
			$this->num( 'per', __( 'Posts in each category', 'wbw-advanced-content' ), 4, 1, 20, array( 'src' => 'terms' ) );
		}
		$this->pick( 'order', __( 'Order', 'wbw-advanced-content' ), array( 'new' => __( 'Newest first', 'wbw-advanced-content' ), 'old' => __( 'Oldest first', 'wbw-advanced-content' ), 'title' => __( 'By title', 'wbw-advanced-content' ), 'menu' => __( 'Own order of the pages', 'wbw-advanced-content' ) ), 'new', array( 'src' => 'posts' ) );
		$this->pick( 'show', __( 'Text', 'wbw-advanced-content' ), array( 'excerpt' => __( 'Excerpt with a link', 'wbw-advanced-content' ), 'full' => __( 'Whole content', 'wbw-advanced-content' ) ), 'excerpt', array( 'src' => 'posts' ) );
		$this->yes( 'pic', __( 'Pictures', 'wbw-advanced-content' ), 'yes', $any );
	}

	private static function query( $s, $more = array() ) {
		$order = array( 'old' => array( 'date', 'ASC' ), 'title' => array( 'title', 'ASC' ), 'menu' => array( 'menu_order', 'ASC' ) )[ $s['order'] ?? '' ] ?? array( 'date', 'DESC' );
		$type  = self::one_of( $s['type'] ?? '', array_keys( self::types() ), 'post' );
		$args  = $more + array( 'post_type' => $type, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => max( 1, min( 30, (int) ( $s['max'] ?? 5 ) ) ), 'orderby' => $order[0], 'order' => $order[1], 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'post__not_in' => array_filter( array( get_the_ID() ) ) );
		$cats  = array_filter( array_map( 'absint', array_filter( (array) ( $s['cats'] ?? array() ), 'is_scalar' ) ) );
		if ( $cats && ! isset( $args['tax_query'] ) ) {
			$args['tax_query'] = array( 'relation' => 'OR' ); // phpcs:ignore WordPress.DB.SlowDBQuery -- the person who designs chose these categories.
			foreach ( $cats as $id ) {
				$t = get_term( $id );
				if ( $t && ! is_wp_error( $t ) ) {
					$args['tax_query'][] = array( 'taxonomy' => $t->taxonomy, 'terms' => $id );
				}
			}
		}
		return get_posts( $args + array( 'suppress_filters' => false ) );
	}

	private static function excerpt( $p, $words = 34 ) {
		$t = has_excerpt( $p ) ? $p->post_excerpt : strip_shortcodes( excerpt_remove_blocks( $p->post_content ) );
		return wp_trim_words( wp_strip_all_tags( $t ), $words );
	}

	/** Entries of a widget, wherever they come from: title, sub, body (HTML), link, image, icon, _id. */
	protected static function entries( $s, $key = 'items' ) {
		$src = $s['src'] ?? '';
		$out = array();
		if ( 'posts' === $src ) {
			foreach ( self::query( $s ) as $p ) {
				$img   = 'yes' === ( $s['pic'] ?? '' ) ? (int) get_post_thumbnail_id( $p ) : 0;
				$link  = array( 'url' => get_permalink( $p ) );
				$title = esc_html( get_the_title( $p ) );
				if ( 'full' === ( $s['show'] ?? '' ) ) {
					$html = self::whole( $p );
				} else {
					$html = '<p>' . esc_html( self::excerpt( $p ) ) . '</p><p>' . self::anchor( $link, 'wbwac-more', esc_html__( 'Read more', 'wbw-advanced-content' ) . '<span class="wbwac-sr">: ' . $title . '</span>' ) . '</p>';
				}
				$out[] = array( '_id' => 'p' . $p->ID, 'title' => $title, 'sub' => '', 'date' => get_the_date( '', $p ), 'html' => ( $img ? '<div class="wbwac-postpic">' . self::picture( array( 'id' => $img ), 'medium_large', '' ) . '</div>' : '' ) . '<div>' . $html . '</div>', 'text' => esc_html( self::excerpt( $p ) ), 'link' => $link, 'btn' => __( 'Read more', 'wbw-advanced-content' ), 'image' => $img ? array( 'id' => $img ) : array(), 'media' => (bool) $img );
			}
			return $out;
		}
		if ( 'terms' === $src ) {
			$tax  = self::one_of( $s['tax'] ?? '', array_keys( self::taxes() ), 'category' );
			$cats = array_filter( array_map( 'absint', array_filter( (array) ( $s['cats'] ?? array() ), 'is_scalar' ) ) );
			$all  = get_terms( array_filter( array( 'taxonomy' => $tax, 'include' => $cats, 'number' => max( 1, min( 30, (int) ( $s['max'] ?? 5 ) ) ), 'orderby' => $cats ? 'include' : 'count', 'order' => $cats ? 'ASC' : 'DESC' ) ) );
			$obj  = get_taxonomy( $tax );
			foreach ( is_array( $all ) ? $all : array() as $t ) {
				$html = '';
				foreach ( self::query( array( 'cats' => array() ) + $s, array( 'post_type' => $obj ? $obj->object_type : 'post', 'posts_per_page' => max( 1, min( 20, (int) ( $s['per'] ?? 4 ) ) ), 'orderby' => 'date', 'order' => 'DESC', 'tax_query' => array( array( 'taxonomy' => $tax, 'terms' => $t->term_id ) ) ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- the purpose of this source.
					$img   = 'yes' === ( $s['pic'] ?? '' ) ? (int) get_post_thumbnail_id( $p ) : 0;
					$html .= '<li>' . self::anchor( array( 'url' => get_permalink( $p ) ), 'wbwac-post', ( $img ? self::picture( array( 'id' => $img ), 'medium', '' ) : '' ) . '<b>' . esc_html( get_the_title( $p ) ) . '</b><small>' . esc_html( get_the_date( '', $p ) ) . '</small>' ) . '</li>';
				}
				if ( $html ) {
					$out[] = array( '_id' => 't' . $t->term_id, 'title' => esc_html( $t->name ), 'sub' => '', 'html' => '<ul class="wbwac-posts">' . $html . '</ul>' );
				}
			}
			return $out;
		}
		foreach ( is_array( $s[ $key ] ?? null ) ? $s[ $key ] : array() as $r ) {
			if ( is_array( $r ) ) {
				$out[] = $r;
			}
		}
		return $out;
	}

	/** Whole content of a post, also when it was made with Elementor. */
	private static function whole( $p ) {
		if ( isset( self::$busy[ $p->ID ] ) ) {
			return '';
		}
		self::$busy[ $p->ID ] = 1;
		$doc  = \Elementor\Plugin::$instance->documents->get( $p->ID );
		$html = $doc && $doc->is_built_with_elementor() ? \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $p->ID ) : do_shortcode( shortcode_unautop( wpautop( do_blocks( $p->post_content ) ) ) );
		unset( self::$busy[ $p->ID ] );
		return (string) $html;
	}

	/* ------------------------------------------------------------ look, columns, slider */

	protected static function looks() {
		return array( 'card' => __( 'Card with a shadow', 'wbw-advanced-content' ), 'line' => __( 'With a border', 'wbw-advanced-content' ), 'tint' => __( 'Light colour', 'wbw-advanced-content' ), 'fill' => __( 'Full colour', 'wbw-advanced-content' ), 'plain' => __( 'Without a box', 'wbw-advanced-content' ) );
	}

	protected function preset() {
		$this->pick( 'preset', __( 'Style preset', 'wbw-advanced-content' ), WBWAC_Styles::names(), '', array(), __( 'Colours for all widgets of your website. Make your own under Advanced Content > Style presets.', 'wbw-advanced-content' ) );
	}

	/** Movement when the widget comes into view, and under the mouse. */
	protected function motion( $hover = true ) {
		$this->pick( 'enter', __( 'When it comes into view', 'wbw-advanced-content' ), array( '' => __( 'No movement', 'wbw-advanced-content' ), 'fade' => __( 'Fade in', 'wbw-advanced-content' ), 'up' => __( 'From below', 'wbw-advanced-content' ), 'down' => __( 'From above', 'wbw-advanced-content' ), 'left' => __( 'From the left', 'wbw-advanced-content' ), 'right' => __( 'From the right', 'wbw-advanced-content' ), 'zoom' => __( 'Grow', 'wbw-advanced-content' ), 'turn' => __( 'Turn', 'wbw-advanced-content' ), 'blur' => __( 'Get sharp', 'wbw-advanced-content' ) ), '', array(), __( 'Visitors who have turned off movement on their device see none.', 'wbw-advanced-content' ) );
		$this->num( 'step', __( 'Time between two entries (ms)', 'wbw-advanced-content' ), 120, 0, 2000, array( 'enter!' => '' ) );
		$this->num( 'time', __( 'Length of the movement (ms)', 'wbw-advanced-content' ), 600, 100, 5000, array( 'enter!' => '' ) );
		if ( $hover ) {
			$this->pick( 'hover', __( 'Under the mouse', 'wbw-advanced-content' ), array( '' => __( 'Nothing', 'wbw-advanced-content' ), 'lift' => __( 'Lift', 'wbw-advanced-content' ), 'grow' => __( 'Grow', 'wbw-advanced-content' ), 'edge' => __( 'Coloured line', 'wbw-advanced-content' ), 'paint' => __( 'Fill with colour', 'wbw-advanced-content' ), 'shine' => __( 'Shine', 'wbw-advanced-content' ), 'sign' => __( 'Move the sign', 'wbw-advanced-content' ) ) );
		}
	}

	protected function columns( $cols = 3, $slider = true ) {
		$this->open( 'cols', __( 'Columns', 'wbw-advanced-content' ) );
		$n = array_combine( range( 1, 6 ), range( 1, 6 ) );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => $n, 'default' => (string) $cols, 'tablet_default' => (string) min( 2, $cols ), 'mobile_default' => '1', 'selectors' => array( '{{WRAPPER}} .wbwac-list' => '--cols: {{VALUE}};' ) ) );
		$this->size( 'gap', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-list', '--gap', 100 );
		if ( $slider ) {
			$on = array( 'view' => 'slider' );
			$this->pick( 'view', __( 'If there are more', 'wbw-advanced-content' ), array( '' => __( 'Next row', 'wbw-advanced-content' ), 'slider' => __( 'Slider', 'wbw-advanced-content' ) ) );
			$this->yes( 'arrows', __( 'Arrows', 'wbw-advanced-content' ), 'yes', $on );
			$this->yes( 'dots', __( 'Dots', 'wbw-advanced-content' ), 'yes', $on );
			$this->num( 'auto', __( 'Go on after … seconds', 'wbw-advanced-content' ), '', 0, 60, $on, __( 'Empty: only when visitors want it. With a number there is a button to stop it.', 'wbw-advanced-content' ) );
		}
		$this->end_controls_section();
	}

	protected function start( $s, $class = '', $more = '', $tag = 'div' ) {
		$preset = $s['preset'] ?? '';
		$enter  = self::one_of( $s['enter'] ?? '', array( 'fade', 'up', 'down', 'left', 'right', 'zoom', 'turn', 'blur' ) );
		$hover  = self::one_of( $s['hover'] ?? '', array( 'lift', 'grow', 'edge', 'paint', 'shine', 'sign' ) );
		$style  = $enter ? '--step:' . max( 0, min( 2000, (int) ( $s['step'] ?? 120 ) ) ) . 'ms;--time:' . max( 100, min( 5000, (int) ( $s['time'] ?? 600 ) ) ) . 'ms' : '';
		self::no_js();
		echo '<' . $tag . ' class="wbwac' . esc_attr( ( is_string( $preset ) && isset( WBWAC_Styles::own_and_ready()[ $preset ] ) ? ' is-' . $preset : '' ) . ( $enter ? ' en-' . $enter : '' ) . ( $hover ? ' ho-' . $hover : '' ) . ( $class ? ' ' . $class : '' ) ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . $more . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag and $more are made of fixed texts and escaped values.
	}

	/** Class of a box: how it looks. */
	protected static function surface( $look ) {
		$look = self::one_of( $look, array_keys( self::looks() ), 'card' );
		return 'wbwac-s l-' . $look;
	}

	protected function list_open( $s, $n ) {
		$slide = 'slider' === ( $s['view'] ?? '' ) && $n > 1;
		echo '<div class="wbwac-view' . ( $slide ? ' is-slider' : '' ) . '"' . ( $slide ? ' role="group" aria-roledescription="' . esc_attr__( 'Slider', 'wbw-advanced-content' ) . '" data-auto="' . max( 0, min( 60, (int) ( $s['auto'] ?? 0 ) ) ) . '"' : '' ) . '><div class="wbwac-list" role="list"' . ( $slide ? ' tabindex="0"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	protected function list_close( $s, $n ) {
		echo '</div>';
		if ( 'slider' === ( $s['view'] ?? '' ) && $n > 1 ) {
			echo '<div class="wbwac-ctl" hidden>';
			if ( 'yes' === ( $s['arrows'] ?? '' ) ) {
				echo '<button type="button" class="wbwac-arrow" data-go="-1" aria-label="' . esc_attr__( 'Back', 'wbw-advanced-content' ) . '">' . WBWAC_Icons::svg( 'chevron-left' ) . '</button><button type="button" class="wbwac-arrow" data-go="1" aria-label="' . esc_attr__( 'Next', 'wbw-advanced-content' ) . '">' . WBWAC_Icons::svg( 'chevron-right' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo ( 'yes' === ( $s['dots'] ?? '' ) ? '<div class="wbwac-dots" data-dots></div>' : '' ) . ( (int) ( $s['auto'] ?? 0 ) > 0 ? '<button type="button" class="wbwac-stop" data-stop aria-label="' . esc_attr__( 'Stop the movement', 'wbw-advanced-content' ) . '">' . WBWAC_Icons::svg( 'pause' ) . WBWAC_Icons::svg( 'play' ) . '</button>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}

	/** Opens one entry of a list. $n begins with 0. */
	protected static function item( $r, $n, $class ) {
		echo '<div role="listitem" class="' . esc_attr( $class ) . ' wbwac-in elementor-repeater-item-' . esc_attr( self::str( $r, '_id' ) ) . '" style="--n:' . (int) $n . self::own( $r ) . '">';
	}

	/** Text on an own colour is white or dark, whichever is easier to read. */
	protected static function own( $r ) {
		$c = is_string( $r['c1'] ?? null ) ? sanitize_hex_color( $r['c1'] ) : '';
		return $c ? ';--ac-on:' . WBWAC_Styles::on( $c ) . ';--ac-btnon:' . WBWAC_Styles::on( $c ) : '';
	}

	/* ------------------------------------------------------------ style sections */

	protected function surface_style( $id, $label, $sel ) {
		$this->open( 's_' . $id, $label, true );
		$this->back( $id . '_bg', $sel );
		$this->color( $id . '_c', __( 'Text', 'wbw-advanced-content' ), $sel, '--ink' );
		$this->border( $id . '_b', $sel );
		$this->box( $id . '_r', __( 'Round corners', 'wbw-advanced-content' ), $sel, 'border-radius' );
		$this->shadow( $id . '_s', $sel );
		$this->box( $id . '_p', __( 'Space inside', 'wbw-advanced-content' ), $sel );
		$this->end_controls_section();
	}

	protected function sign_style( $sel = '.wbwac-sign' ) {
		$this->open( 's_sign', __( 'Sign', 'wbw-advanced-content' ), true );
		$this->pick( 'shape', __( 'Shape', 'wbw-advanced-content' ), array( 'round' => __( 'Circle', 'wbw-advanced-content' ), 'square' => __( 'Square with round corners', 'wbw-advanced-content' ), 'ring' => __( 'Ring', 'wbw-advanced-content' ), 'none' => __( 'No shape', 'wbw-advanced-content' ) ), 'round' );
		$this->size( 'sg', __( 'Size', 'wbw-advanced-content' ), '.wbwac', '--sg', 200 );
		$this->size( 'si', __( 'Size of the icon', 'wbw-advanced-content' ), '.wbwac', '--si', 160 );
		$this->color( 'sg_c', __( 'Colour', 'wbw-advanced-content' ), $sel );
		$this->color( 'sg_b', __( 'Background', 'wbw-advanced-content' ), $sel, 'background' );
		$this->end_controls_section();
	}

	protected static function shape( $s ) {
		return ' sh-' . self::one_of( $s['shape'] ?? '', array( 'round', 'square', 'ring', 'none' ), 'round' );
	}

	/* ------------------------------------------------------------ other */

	/** Without JavaScript everything is open. */
	protected static function no_js() {
		static $done = false;
		if ( ! $done && ! self::editing() ) {
			$done = true;
			echo '<noscript><style>.wbwac-panel{display:block!important;visibility:visible!important;height:auto!important}.wbwac-panel>div{overflow:visible!important}.wbwac-nav,.wbwac-find,.wbwac-openall,.wbwac-rbtn,.wbwac-close{display:none!important}.wbwac-tabhead{display:block!important}.wbwac-cut{max-height:none!important;mask:none!important}</style></noscript>';
		}
	}

	protected static function uid( $w, $r, $i ) {
		$id = preg_replace( '/[^A-Za-z0-9_-]/', '', self::str( $r, 'anchor' ) );
		return '' === $id ? 'wbwac-' . $w->get_id() . '-' . $i : $id;
	}
}
