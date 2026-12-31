<?php
/**
 * Icon boxes, info boxes, flip boxes, heading, notice and divider.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWAC_W_icons extends WBWAC_Base {

	const KEY = 'icons';

	protected function register_controls() {
		$fa = static function ( $i ) {
			return array( 'value' => 'fas fa-' . $i, 'library' => 'fa-solid' );
		};
		$this->open( 'items', __( 'Boxes', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		self::sign_fields( $a );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4 ) );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'btn', __( 'Button', 'wbw-advanced-content' ), C::TEXT, array( 'description' => __( 'Empty: the whole box is the link.', 'wbw-advanced-content' ) ) );
		$a( 'badge', __( 'Badge', 'wbw-advanced-content' ) );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$this->repeat( 'items', __( 'Boxes', 'wbw-advanced-content' ), $r, array( array( 'icon' => $fa( 'truck' ), 'title' => __( 'Fast delivery', 'wbw-advanced-content' ), 'text' => __( 'What you order today is on its way tomorrow.', 'wbw-advanced-content' ) ), array( 'icon' => $fa( 'shield-alt' ), 'title' => __( 'Safe payment', 'wbw-advanced-content' ), 'text' => __( 'Pay the way you like, with every common method.', 'wbw-advanced-content' ) ), array( 'icon' => $fa( 'comments' ), 'title' => __( 'Real people', 'wbw-advanced-content' ), 'text' => __( 'Ask us anything, and a person answers you.', 'wbw-advanced-content' ) ) ) );
		$this->pick( 'tag', __( 'Titles are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->columns();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'card' );
		$this->pick( 'at', __( 'Sign', 'wbw-advanced-content' ), array( 'top' => __( 'Above', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ), 'end' => __( 'At the end', 'wbw-advanced-content' ), 'line' => __( 'Next to the title', 'wbw-advanced-content' ) ), 'top' );
		$this->side( 'side', '.wbwac-box', '--side' );
		$this->motion();
		$this->end_controls_section();
		$this->box_style();
		$this->sign_style();
	}

	protected function box_style() {
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-box' );
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->button_style( 'b', __( 'Button', 'wbw-advanced-content' ), '.wbwac-btn' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a box on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$tag = self::tag( $s['tag'] ?? '' );
		$this->start( $s, trim( 'at-' . self::one_of( $s['at'] ?? '', array( 'top', 'start', 'end', 'line' ), 'top' ) . self::shape( $s ) ) );
		$this->list_open( $s, count( $all ) );
		foreach ( $all as $i => $r ) {
			$title = self::inline( self::str( $r, 'title' ) );
			$btn   = self::button( $r, $title );
			$whole = '' === $btn && '' !== self::anchor( $r['link'] ?? array(), '', '' );
			$name  = $whole ? self::anchor( $r['link'], 'wbwac-all', '' === $title ? esc_html( $r['link']['url'] ) : self::plain( self::str( $r, 'title' ) ) ) : $title;
			$sign  = self::sign( $r, $i + 1 );
			$line  = 'line' === ( $s['at'] ?? '' );
			self::item( $r, $i, 'wbwac-box ' . self::surface( $s['look'] ?? '' ) . ( $whole ? ' is-link' : '' ) );
			echo self::el( 'span', 'badge', self::plain( self::str( $r, 'badge' ) ) ) . ( $line ? '<div class="wbwac-top">' : '' ) . $sign . ( $line ? self::el( $tag, 't', $name ) . '</div>' : '' ) . '<div class="wbwac-in2">' . ( $line ? '' : self::el( $tag, 't', $name ) ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) . $btn . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( $s, count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_info extends WBWAC_W_icons {

	const KEY = 'info';

	protected function register_controls() {
		$ph = array( 'url' => \Elementor\Utils::get_placeholder_image_src() );
		$this->open( 'items', __( 'Boxes', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'kick', __( 'Small line above the title', 'wbw-advanced-content' ) );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4 ) );
		$a( 'list', __( 'List', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4, 'description' => __( 'One entry per line, each with a tick.', 'wbw-advanced-content' ) ) );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'btn', __( 'Button', 'wbw-advanced-content' ), C::TEXT, array( 'description' => __( 'Empty: the whole box is the link.', 'wbw-advanced-content' ) ) );
		$a( 'badge', __( 'Badge', 'wbw-advanced-content' ) );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}}; --ac-btn: {{VALUE}};' ) ) );
		$this->repeat( 'items', __( 'Boxes', 'wbw-advanced-content' ), $r, array( array( 'image' => $ph, 'title' => __( 'First service', 'wbw-advanced-content' ), 'text' => __( 'Say in one or two sentences what this is about.', 'wbw-advanced-content' ), 'btn' => __( 'Read more', 'wbw-advanced-content' ), 'link' => array( 'url' => '#' ) ), array( 'image' => $ph, 'title' => __( 'Second service', 'wbw-advanced-content' ), 'text' => __( 'Say in one or two sentences what this is about.', 'wbw-advanced-content' ), 'btn' => __( 'Read more', 'wbw-advanced-content' ), 'link' => array( 'url' => '#' ) ) ) );
		$this->pick( 'tag', __( 'Titles are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->columns( 2 );
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'card' );
		$this->pick( 'at', __( 'Picture', 'wbw-advanced-content' ), array( 'top' => __( 'Above', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ), 'end' => __( 'At the end', 'wbw-advanced-content' ), 'turn' => __( 'By turns left and right', 'wbw-advanced-content' ), 'back' => __( 'Behind the text', 'wbw-advanced-content' ) ), 'top' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape of the picture', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => array( '' => '3:2', '1' => __( 'Square', 'wbw-advanced-content' ), '16/9' => '16:9', '4/3' => '4:3', '3/4' => '3:4', 'auto' => __( 'As it is', 'wbw-advanced-content' ) ), 'default' => '', 'selectors' => array( '{{WRAPPER}} .wbwac-pic' => '--ratio: {{VALUE}};' ) ) );
		$this->pick( 'zoom', __( 'Picture under the mouse', 'wbw-advanced-content' ), array( '' => __( 'Nothing', 'wbw-advanced-content' ), 'in' => __( 'Closer', 'wbw-advanced-content' ), 'grey' => __( 'From grey to colour', 'wbw-advanced-content' ) ), 'in' );
		$this->side( 'side', '.wbwac-box', '--side' );
		$this->motion();
		$this->end_controls_section();
		$this->box_style();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a box on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$tag = self::tag( $s['tag'] ?? '' );
		$this->start( $s, 'wbwac-info pic-' . self::one_of( $s['at'] ?? '', array( 'top', 'start', 'end', 'turn', 'back' ), 'top' ) . ' z-' . self::one_of( $s['zoom'] ?? '', array( 'in', 'grey' ), 'no' ) );
		$this->list_open( $s, count( $all ) );
		foreach ( $all as $i => $r ) {
			$title = self::inline( self::str( $r, 'title' ) );
			$btn   = self::button( $r, $title );
			$whole = '' === $btn && '' !== self::anchor( $r['link'] ?? array(), '', '' );
			$name  = $whole ? self::anchor( $r['link'], 'wbwac-all', '' === $title ? esc_html( $r['link']['url'] ) : self::plain( self::str( $r, 'title' ) ) ) : $title;
			$pic   = self::picture( $r['image'] ?? array(), 'large' );
			$list  = '';
			foreach ( array_filter( array_map( 'trim', explode( "\n", self::str( $r, 'list' ) ) ), 'strlen' ) as $l ) {
				$list .= '<li>' . WBWAC_Icons::svg( 'check' ) . '<span>' . self::inline( $l ) . '</span></li>';
			}
			self::item( $r, $i, 'wbwac-box ' . self::surface( $s['look'] ?? '' ) . ( $whole ? ' is-link' : '' ) . ( $pic ? ' has-pic' : '' ) );
			echo self::el( 'span', 'badge', self::plain( self::str( $r, 'badge' ) ) ) . self::el( 'div', 'pic', $pic ) . '<div class="wbwac-in2">' . self::el( 'span', 'kick', self::inline( self::str( $r, 'kick' ) ) ) . self::el( $tag, 't', $name ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) . self::el( 'ul', 'ticks', $list ) . $btn . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( $s, count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_flip extends WBWAC_Base {

	const KEY = 'flip';

	protected function register_controls() {
		$fa = static function ( $i ) {
			return array( 'value' => 'fas fa-' . $i, 'library' => 'fa-solid' );
		};
		$this->open( 'items', __( 'Boxes', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$r->start_controls_tabs( 'fb' );
		$r->start_controls_tab( 'fb1', array( 'label' => __( 'Front', 'wbw-advanced-content' ) ) );
		self::sign_fields( $a );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 3 ) );
		$a( 'bg', __( 'Picture behind it', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'c1', __( 'Background', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .is-front' => '--bg: {{VALUE}};' ) ) );
		$a( 'c2', __( 'Text', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .is-front' => '--ink: {{VALUE}}; --soft: {{VALUE}};' ) ) );
		$r->end_controls_tab();
		$r->start_controls_tab( 'fb2', array( 'label' => __( 'Back', 'wbw-advanced-content' ) ) );
		$a( 'title2', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text2', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4 ) );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'btn', __( 'Button', 'wbw-advanced-content' ), C::TEXT, array( 'default' => __( 'Read more', 'wbw-advanced-content' ), 'description' => __( 'Needs a link.', 'wbw-advanced-content' ) ) );
		$a( 'bg2', __( 'Picture behind it', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'c3', __( 'Background', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .is-back' => '--bg: {{VALUE}};' ) ) );
		$a( 'c4', __( 'Text', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .is-back' => '--ink: {{VALUE}}; --soft: {{VALUE}};' ) ) );
		$r->end_controls_tab();
		$r->end_controls_tabs();
		$one = static function ( $icon, $title, $text ) use ( $fa ) {
			return array( 'icon' => $fa( $icon ), 'title' => $title, 'text' => __( 'Point here', 'wbw-advanced-content' ), 'title2' => $title, 'text2' => $text, 'link' => array( 'url' => '#' ) );
		};
		$this->repeat( 'items', __( 'Boxes', 'wbw-advanced-content' ), $r, array( $one( 'leaf', __( 'Natural', 'wbw-advanced-content' ), __( 'Made from what grows again.', 'wbw-advanced-content' ) ), $one( 'recycle', __( 'Used again', 'wbw-advanced-content' ), __( 'Every box finds a second life.', 'wbw-advanced-content' ) ), $one( 'heart', __( 'Made by hand', 'wbw-advanced-content' ), __( 'Every piece is a little different.', 'wbw-advanced-content' ) ) ) );
		$this->pick( 'tag', __( 'Titles are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->columns();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'how', __( 'Change', 'wbw-advanced-content' ), array( 'x' => __( 'Turn to the side', 'wbw-advanced-content' ), 'y' => __( 'Turn upwards', 'wbw-advanced-content' ), 'slide' => __( 'Slide up', 'wbw-advanced-content' ), 'fade' => __( 'Fade', 'wbw-advanced-content' ), 'zoom' => __( 'Grow', 'wbw-advanced-content' ) ), 'x' );
		$this->pick( 'on', __( 'It turns', 'wbw-advanced-content' ), array( 'hover' => __( 'Under the mouse, or with a tap', 'wbw-advanced-content' ), 'click' => __( 'With a click', 'wbw-advanced-content' ) ), 'hover' );
		$this->size( 'high', __( 'Height', 'wbw-advanced-content' ), '.wbwac-list', '--high', 700 );
		$this->pick( 'front', __( 'Front', 'wbw-advanced-content' ), array( 'card' => __( 'Light', 'wbw-advanced-content' ), 'fill' => __( 'Full colour', 'wbw-advanced-content' ) ), 'card' );
		$this->pick( 'back', __( 'Back', 'wbw-advanced-content' ), array( 'fill' => __( 'Full colour', 'wbw-advanced-content' ), 'card' => __( 'Light', 'wbw-advanced-content' ) ), 'fill' );
		$this->motion( false );
		$this->end_controls_section();
		$this->surface_style( 'fr', __( 'Front', 'wbw-advanced-content' ), '.is-front' );
		$this->surface_style( 'ba', __( 'Back', 'wbw-advanced-content' ), '.is-back' );
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->button_style( 'b', __( 'Button', 'wbw-advanced-content' ), '.wbwac-btn' );
		$this->sign_style();
	}

	private static function face( $side, $look, $m, $html, $more = '' ) {
		$pic = self::picture( $m, 'large', '' );
		return '<div class="wbwac-face is-' . $side . ' ' . esc_attr( self::surface( $look ) ) . ( $pic ? ' has-bg' : '' ) . '"' . $more . '>' . self::el( 'div', 'bg', $pic ) . '<div class="wbwac-in2">' . $html . '</div></div>';
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a box on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$tag = self::tag( $s['tag'] ?? '' );
		$this->start( $s, 'fx-' . self::one_of( $s['how'] ?? '', array( 'x', 'y', 'slide', 'fade', 'zoom' ), 'x' ) . self::shape( $s ) );
		$this->list_open( $s, count( $all ) );
		foreach ( $all as $i => $r ) {
			$name = '' === self::str( $r, 'title' ) ? self::str( $r, 'title2' ) : self::str( $r, 'title' );
			self::item( $r, $i, 'wbwac-flip' );
			echo '<div class="wbwac-turn" data-flip="' . ( 'click' === ( $s['on'] ?? '' ) ? 'click' : 'hover' ) . '"><button type="button" class="wbwac-flipb" aria-expanded="false"><span class="wbwac-sr">' . esc_html( sprintf( /* translators: %s: title of the box */ __( 'Show the back: %s', 'wbw-advanced-content' ), wp_strip_all_tags( $name ) ) ) . '</span></button>' . self::face( 'front', $s['front'] ?? 'card', $r['bg'] ?? array(), self::sign( $r, $i + 1 ) . self::el( $tag, 't', self::inline( self::str( $r, 'title' ) ) ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) ) . self::face( 'back', $s['back'] ?? 'fill', $r['bg2'] ?? array(), self::el( 'div', 't', self::inline( self::str( $r, 'title2' ) ) ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text2' ) ) ) ) . self::button( $r, $name ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( $s, count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_head extends WBWAC_Base {

	const KEY = 'head';

	protected function register_controls() {
		$this->open( 'text', __( 'Heading', 'wbw-advanced-content' ) );
		$a = self::add( $this );
		$a( 'title', __( 'Heading', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 3, 'default' => __( 'Good things need **a little time**', 'wbw-advanced-content' ), 'description' => __( 'Words between two stars are highlighted: **like this**', 'wbw-advanced-content' ) ) );
		$this->pick( 'tag', __( 'The heading is', 'wbw-advanced-content' ), self::tags(), 'h2' );
		$this->text( 'kick', __( 'Small line above', 'wbw-advanced-content' ), __( 'Our idea', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text below', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4 ) );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		self::sign_fields( $a, 'none' );
		$this->text( 'back', __( 'Large pale word behind it', 'wbw-advanced-content' ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'mark', __( 'Highlighted words', 'wbw-advanced-content' ), array( 'color' => __( 'Colour', 'wbw-advanced-content' ), 'marker' => __( 'Marker pen', 'wbw-advanced-content' ), 'under' => __( 'Line below', 'wbw-advanced-content' ), 'wave' => __( 'Wave below', 'wbw-advanced-content' ), 'box' => __( 'Box', 'wbw-advanced-content' ), 'grad' => __( 'Colours that change', 'wbw-advanced-content' ), 'outline' => __( 'Outline', 'wbw-advanced-content' ) ), 'color' );
		$this->pick( 'at', __( 'Sign', 'wbw-advanced-content' ), array( 'top' => __( 'Above', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ), 'end' => __( 'At the end', 'wbw-advanced-content' ) ), 'top' );
		$this->pick( 'line', __( 'Line', 'wbw-advanced-content' ), array( '' => __( 'None', 'wbw-advanced-content' ), 'below' => __( 'Below the heading', 'wbw-advanced-content' ), 'sides' => __( 'On both sides', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ), 'kick' => __( 'Next to the small line', 'wbw-advanced-content' ) ) );
		$this->side( 'side', '.wbwac-head', '--side' );
		$this->motion( false );
		$this->end_controls_section();
		$this->text_style( 'ti', __( 'Heading', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->open( 's_m', __( 'Highlighted words', 'wbw-advanced-content' ), true );
		$this->color( 'm_c', __( 'Text', 'wbw-advanced-content' ), '.wbwac-t strong' );
		$this->color( 'm_a', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-t strong', '--acc' );
		$this->color( 'm_b', __( 'Second colour', 'wbw-advanced-content' ), '.wbwac-t strong', '--acc2' );
		$this->typo( 'm_t', '.wbwac-t strong' );
		$this->end_controls_section();
		$this->text_style( 'ki', __( 'Small line above', 'wbw-advanced-content' ), '.wbwac-kick' );
		$this->text_style( 'tx', __( 'Text', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->open( 's_l', __( 'Line', 'wbw-advanced-content' ), true, array( 'line!' => '' ) );
		$this->color( 'l_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-head', '--linec' );
		$this->size( 'l_w', __( 'Length', 'wbw-advanced-content' ), '.wbwac-head', '--linew', 400 );
		$this->size( 'l_h', __( 'Thickness', 'wbw-advanced-content' ), '.wbwac-head', '--lineh', 20 );
		$this->end_controls_section();
		$this->text_style( 'bk', __( 'Word behind it', 'wbw-advanced-content' ), '.wbwac-behind', array( 'back!' => '' ) );
		$this->sign_style();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$t = self::str( $s, 'title' );
		if ( '' === $t ) {
			self::note( __( 'Write a heading on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$line  = self::one_of( $s['line'] ?? '', array( 'below', 'sides', 'start', 'kick' ), 'no' );
		$title = self::anchor( $s['link'] ?? array(), 'wbwac-hl', self::plain( nl2br( $t ) ) );
		$title = '' === $title ? self::inline( nl2br( $t ) ) : $title;
		$this->start( $s, 'wbwac-hw' . self::shape( $s ) );
		echo '<div class="wbwac-head wbwac-in at-' . esc_attr( self::one_of( $s['at'] ?? '', array( 'top', 'start', 'end' ), 'top' ) . ' li-' . $line . ' mk-' . self::one_of( $s['mark'] ?? '', array( 'color', 'marker', 'under', 'wave', 'box', 'grad', 'outline' ), 'color' ) ) . '">' . ( '' === self::str( $s, 'back' ) ? '' : '<span class="wbwac-behind" aria-hidden="true">' . esc_html( self::str( $s, 'back' ) ) . '</span>' ) . self::sign( $s ) . '<div class="wbwac-in2">' . self::el( 'span', 'kick', self::inline( self::str( $s, 'kick' ) ) ) . self::el( self::tag( $s['tag'] ?? '', 'h2' ), 't', '<span>' . $title . '</span>' ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $s, 'text' ) ) ) ) . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
	}
}

class WBWAC_W_notice extends WBWAC_Base {

	const KEY = 'notice';

	public static function kinds() {
		return array( 'info' => array( __( 'Information', 'wbw-advanced-content' ), 'info' ), 'good' => array( __( 'Success', 'wbw-advanced-content' ), 'circle-check' ), 'warn' => array( __( 'Warning', 'wbw-advanced-content' ), 'triangle-alert' ), 'bad' => array( __( 'Error', 'wbw-advanced-content' ), 'circle-x' ), 'tip' => array( __( 'Tip', 'wbw-advanced-content' ), 'lightbulb' ), 'own' => array( __( 'Colour of the style', 'wbw-advanced-content' ), 'info' ) );
	}

	protected function register_controls() {
		$this->open( 'text', __( 'Notice', 'wbw-advanced-content' ) );
		$this->pick( 'kind', __( 'Kind', 'wbw-advanced-content' ), wp_list_pluck( self::kinds(), 0 ), 'info' );
		$this->text( 'title', __( 'Title', 'wbw-advanced-content' ), __( 'Good to know', 'wbw-advanced-content' ) );
		$a = self::add( $this );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4, 'default' => __( 'We are closed on public holidays. Orders are sent on the next working day.', 'wbw-advanced-content' ) ) );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$this->text( 'btn', __( 'Button', 'wbw-advanced-content' ), '', array(), __( 'Needs a link.', 'wbw-advanced-content' ) );
		$this->yes( 'ic', __( 'Icon', 'wbw-advanced-content' ) );
		$a( 'icon', __( 'Another icon', 'wbw-advanced-content' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false, 'condition' => array( 'ic' => 'yes' ) ) );
		$this->end_controls_section();
		$this->open( 'act', __( 'Close and dates', 'wbw-advanced-content' ) );
		$this->yes( 'close', __( 'Visitors can close it', 'wbw-advanced-content' ), '' );
		$this->num( 'days', __( 'Then hide it for … days', 'wbw-advanced-content' ), 7, 0, 365, array( 'close' => 'yes' ), __( '0: it is there again on the next page. If you change the text, everybody sees it again.', 'wbw-advanced-content' ) );
		$a( 'from', __( 'Show from', 'wbw-advanced-content' ), C::DATE_TIME, array( 'description' => __( 'In the time zone of your website. If your website uses a page cache, it can appear or go a little later.', 'wbw-advanced-content' ) ) );
		$a( 'to', __( 'Show until', 'wbw-advanced-content' ), C::DATE_TIME );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Style', 'wbw-advanced-content' ), array( 'soft' => __( 'Light colour', 'wbw-advanced-content' ), 'edge' => __( 'Coloured line', 'wbw-advanced-content' ), 'line' => __( 'With a border', 'wbw-advanced-content' ), 'fill' => __( 'Full colour', 'wbw-advanced-content' ), 'top' => __( 'Coloured bar above', 'wbw-advanced-content' ) ), 'soft' );
		$this->motion( false );
		$this->end_controls_section();
		$this->open( 's_n', __( 'Notice', 'wbw-advanced-content' ), true );
		$this->color( 'n_a', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-notice', '--nc' );
		$this->color( 'n_b', __( 'Background', 'wbw-advanced-content' ), '.wbwac-notice', 'background' );
		$this->size( 'n_r', __( 'Round corners', 'wbw-advanced-content' ), '.wbwac-notice', 'border-radius', 60 );
		$this->box( 'n_p', __( 'Space inside', 'wbw-advanced-content' ), '.wbwac-notice' );
		$this->size( 'n_i', __( 'Size of the icon', 'wbw-advanced-content' ), '.wbwac-ni', 'font-size', 80 );
		$this->end_controls_section();
		$this->text_style( 'ti', __( 'Title', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Text', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->button_style( 'b', __( 'Button', 'wbw-advanced-content' ), '.wbwac-btn' );
	}

	/** Whether today is between two dates in the time zone of the website. */
	public static function in_time( $from, $to, $now = null ) {
		$now = null === $now ? time() : $now;
		foreach ( array( array( $from, 1 ), array( $to, -1 ) ) as $x ) {
			if ( is_string( $x[0] ) && '' !== trim( $x[0] ) ) {
				$d = date_create( $x[0], wp_timezone() );
				if ( $d && ( $now - $d->getTimestamp() ) * $x[1] < 0 ) {
					return false;
				}
			}
		}
		return true;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$kind = isset( self::kinds()[ $s['kind'] ?? '' ] ) ? $s['kind'] : 'info';
		$t    = self::str( $s, 'title' );
		$x    = self::str( $s, 'text' );
		if ( '' === $t && '' === $x ) {
			self::note( __( 'Write a text on the left.', 'wbw-advanced-content' ) );
			return;
		}
		if ( ! self::in_time( $s['from'] ?? '', $s['to'] ?? '' ) ) {
			self::note( __( 'This notice is hidden now because of its dates.', 'wbw-advanced-content' ) );
			if ( ! self::editing() ) {
				return;
			}
		}
		$icon  = self::icon( $s['icon'] ?? array() );
		$close = 'yes' === ( $s['close'] ?? '' );
		$key   = $close && (int) ( $s['days'] ?? 0 ) > 0 ? ' data-key="' . esc_attr( $this->get_id() . substr( md5( $t . $x ), 0, 6 ) ) . '" data-days="' . min( 365, (int) $s['days'] ) . '"' : '';
		$this->start( $s, 'wbwac-nw', $key );
		echo '<div class="wbwac-notice wbwac-in n-' . esc_attr( $kind . ' v-' . self::one_of( $s['look'] ?? '', array( 'soft', 'edge', 'line', 'fill', 'top' ), 'soft' ) ) . '" role="note">' . ( 'yes' === ( $s['ic'] ?? '' ) ? '<span class="wbwac-ni" aria-hidden="true">' . ( $icon ? $icon : WBWAC_Icons::svg( self::kinds()[ $kind ][1] ) ) . '</span>' : '' ) . '<div class="wbwac-in2">' . ( in_array( $kind, array( 'warn', 'bad' ), true ) ? '<span class="wbwac-sr">' . esc_html( self::kinds()[ $kind ][0] ) . ': </span>' : '' ) . self::el( 'div', 't', self::inline( $t ) ) . self::el( 'div', 'x', self::inline( nl2br( $x ) ) ) . '</div>' . self::button( $s ) . ( $close ? '<button type="button" class="wbwac-close" data-close aria-label="' . esc_attr__( 'Close this notice', 'wbw-advanced-content' ) . '">' . WBWAC_Icons::svg( 'x' ) . '</button>' : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
	}
}

class WBWAC_W_divider extends WBWAC_Base {

	const KEY = 'divider';

	protected function register_controls() {
		$this->open( 'text', __( 'Divider', 'wbw-advanced-content' ) );
		$this->pick( 'line', __( 'Line', 'wbw-advanced-content' ), array( 'solid' => __( 'Line', 'wbw-advanced-content' ), 'dashed' => __( 'Dashes', 'wbw-advanced-content' ), 'dotted' => __( 'Dots', 'wbw-advanced-content' ), 'double' => __( 'Two lines', 'wbw-advanced-content' ), 'grad' => __( 'Fades out', 'wbw-advanced-content' ), 'zig' => __( 'Zigzag', 'wbw-advanced-content' ), 'wave' => __( 'Wave', 'wbw-advanced-content' ), 'slash' => __( 'Stripes', 'wbw-advanced-content' ), 'space' => __( 'No line', 'wbw-advanced-content' ) ), 'solid' );
		$a = self::add( $this );
		$a( 'sign', __( 'In the line', 'wbw-advanced-content' ), C::SELECT, array( 'options' => array( 'none' => __( 'Nothing', 'wbw-advanced-content' ), 'text' => __( 'Text', 'wbw-advanced-content' ), 'icon' => __( 'Icon', 'wbw-advanced-content' ), 'image' => __( 'Picture', 'wbw-advanced-content' ) ), 'default' => 'none' ) );
		$this->text( 'title', __( 'Text', 'wbw-advanced-content' ), __( 'or', 'wbw-advanced-content' ), array( 'sign' => 'text' ) );
		$a( 'icon', __( 'Icon', 'wbw-advanced-content' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false, 'default' => array( 'value' => 'fas fa-star', 'library' => 'fa-solid' ), 'condition' => array( 'sign' => 'icon' ) ) );
		$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA, array( 'condition' => array( 'sign' => 'image' ) ) );
		$this->pick( 'at', __( 'Place', 'wbw-advanced-content' ), array( 'center' => __( 'In the middle', 'wbw-advanced-content' ), 'start' => __( 'At the beginning', 'wbw-advanced-content' ), 'end' => __( 'At the end', 'wbw-advanced-content' ) ), 'center', array( 'sign!' => 'none' ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->size( 'w', __( 'Width', 'wbw-advanced-content' ), '.wbwac-div', 'width', 1600, array(), array( '%', 'px' ) );
		$this->size( 'h', __( 'Thickness', 'wbw-advanced-content' ), '.wbwac-div', '--h', 40 );
		$this->size( 'sp', __( 'Space above and below', 'wbw-advanced-content' ), '.wbwac-div', 'padding-block', 200 );
		$this->size( 'g', __( 'Space around the sign', 'wbw-advanced-content' ), '.wbwac-div', 'gap', 100, array( 'sign!' => 'none' ) );
		$this->pick( 'side', __( 'Alignment', 'wbw-advanced-content' ), array( '' => __( 'Centre', 'wbw-advanced-content' ), 'start' => __( 'Start', 'wbw-advanced-content' ), 'end' => __( 'End', 'wbw-advanced-content' ) ) );
		$this->color( 'c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-div', '--acc' );
		$this->motion( false );
		$this->end_controls_section();
		$this->text_style( 'ti', __( 'Text', 'wbw-advanced-content' ), '.wbwac-t', array( 'sign' => 'text' ) );
		$this->open( 's_i', __( 'Icon or picture', 'wbw-advanced-content' ), true, array( 'sign' => array( 'icon', 'image' ) ) );
		$this->size( 'i_s', __( 'Size', 'wbw-advanced-content' ), '.wbwac-dsign', 'font-size', 200 );
		$this->color( 'i_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-dsign' );
		$this->end_controls_section();
	}

	protected function render() {
		$s  = $this->get_settings_for_display();
		$in = '';
		switch ( $s['sign'] ?? '' ) {
			case 'text':
				$in = self::el( 'span', 't', self::inline( self::str( $s, 'title' ) ) );
				break;
			case 'icon':
				$in = self::el( 'span', 'dsign', self::icon( $s['icon'] ?? array() ) );
				break;
			case 'image':
				$in = self::el( 'span', 'dsign', self::picture( $s['image'] ?? array(), 'medium', '' ) );
		}
		$this->start( $s );
		echo '<div class="wbwac-div wbwac-in d-' . esc_attr( self::one_of( $s['line'] ?? '', array( 'solid', 'dashed', 'dotted', 'double', 'grad', 'zig', 'wave', 'slash', 'space' ), 'solid' ) . ( $in ? ' p-' . self::one_of( $s['at'] ?? '', array( 'center', 'start', 'end' ), 'center' ) : '' ) . ' a-' . self::one_of( $s['side'] ?? '', array( 'start', 'end' ), 'center' ) ) . '"' . ( 'text' === ( $s['sign'] ?? '' ) ? '' : ' role="separator"' ) . '><i></i>' . ( $in ? $in . '<i></i>' : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
	}
}
