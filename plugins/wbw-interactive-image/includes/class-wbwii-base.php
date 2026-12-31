<?php
/**
 * What the widgets share: the picture, the points on it, and the small windows.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWII_Base extends WBWII_Widget {

	/** Texts may have simple formatting. */
	public static function inline( $t ) {
		$t = is_scalar( $t ) ? (string) $t : '';
		$t = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t );
		return wp_kses( $t, array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'small' => array(), 'sup' => array(), 'sub' => array(), 'br' => array(), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) );
	}

	protected static function add( $r ) {
		return static function ( $id, $label, $type = C::TEXT, $more = array(), $wide = false ) use ( $r ) {
			$set = $more + array( 'label' => $label, 'type' => $type ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::SELECT2 ), true ) ? array( 'label_block' => true ) : array() ) + ( in_array( $type, array( C::TEXT, C::TEXTAREA, C::URL, C::MEDIA ), true ) ? array( 'dynamic' => array( 'active' => true ) ) : array() );
			if ( $wide ) {
				$r->add_responsive_control( $id, $set );
			} else {
				$r->add_control( $id, $set );
			}
		};
	}

	/* ------------------------------------------------------------ choices */

	public static function signs() {
		return array( 'dot' => __( 'Dot', 'wbw-interactive-image' ), 'ring' => __( 'Ring', 'wbw-interactive-image' ), 'plus' => __( 'Plus', 'wbw-interactive-image' ), 'number' => __( 'Number', 'wbw-interactive-image' ), 'icon' => __( 'Icon', 'wbw-interactive-image' ), 'thumb' => __( 'Small picture', 'wbw-interactive-image' ), 'text' => __( 'Label with the title', 'wbw-interactive-image' ), 'price' => __( 'Label with the price', 'wbw-interactive-image' ), 'area' => __( 'Frame around an area', 'wbw-interactive-image' ) );
	}

	protected static function sides() {
		return array( 'auto' => __( 'Automatic', 'wbw-interactive-image' ), 'top' => __( 'Above', 'wbw-interactive-image' ), 'bottom' => __( 'Below', 'wbw-interactive-image' ), 'left' => __( 'Left', 'wbw-interactive-image' ), 'right' => __( 'Right', 'wbw-interactive-image' ) );
	}

	/* ------------------------------------------------------------ controls */

	/** Shape and focus of the picture. The points move with it, so they always stay on the same thing. */
	protected function shape_controls() {
		$shape = array( '' => __( 'As the picture is', 'wbw-interactive-image' ), '1' => __( 'Square', 'wbw-interactive-image' ), '1.3333' => '4:3', '1.5' => '3:2', '1.7778' => '16:9', '2.3333' => '21:9', '0.75' => '3:4', '0.6667' => '2:3', '0.5625' => '9:16' );
		$this->add_responsive_control( 'shape', array( 'label' => __( 'Shape', 'wbw-interactive-image' ), 'type' => C::SELECT, 'options' => $shape, 'default' => '', 'selectors' => array( '{{WRAPPER}} .wbwii-stage' => '--ii-f: {{VALUE}};' ), 'description' => __( 'The picture is cut, and the points stay on their place in the picture. Points outside are hidden.', 'wbw-interactive-image' ) ) );
		foreach ( array( 'fx' => __( 'Visible part: left to right', 'wbw-interactive-image' ), 'fy' => __( 'Visible part: top to bottom', 'wbw-interactive-image' ) ) as $k => $label ) {
			$this->add_responsive_control( $k, array( 'label' => $label, 'type' => C::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 100 ) ), 'selectors' => array( '{{WRAPPER}} .wbwii-stage' => '--ii-' . $k . ': {{SIZE}};' ), 'condition' => array( 'shape!' => '' ) ) );
		}
		$this->pick( 'px', __( 'File size', 'wbw-interactive-image' ), array( 'full' => __( 'Full size', 'wbw-interactive-image' ), 'large' => __( 'Large', 'wbw-interactive-image' ), 'medium_large' => __( 'Medium', 'wbw-interactive-image' ) ), 'full', array(), __( 'Browsers load a smaller copy on small screens.', 'wbw-interactive-image' ) );
		$this->yes( 'first', __( 'The picture is at the top of the page', 'wbw-interactive-image' ), '', array(), __( 'It is then loaded at once instead of when it comes into view.', 'wbw-interactive-image' ) );
	}

	/** Fields of one point. */
	protected function points_control( $kind, $default ) {
		$r    = new \Elementor\Repeater();
		$a    = self::add( $r );
		$item = '{{WRAPPER}} {{CURRENT_ITEM}}';
		$own  = array( 'what' => '' );
		$r->start_controls_tabs( 'pt' );
		$r->start_controls_tab( 'pt1', array( 'label' => __( 'Content', 'wbw-interactive-image' ) ) );
		if ( 'scenes' === $kind ) {
			$a( 'scene', __( 'On picture number', 'wbw-interactive-image' ), C::NUMBER, array( 'min' => 1, 'max' => 30, 'default' => 1 ) );
		}
		if ( 'notes' !== $kind ) {
			$a( 'what', __( 'Shows', 'wbw-interactive-image' ), C::SELECT, array( 'options' => array( '' => __( 'My own text', 'wbw-interactive-image' ), 'product' => __( 'WooCommerce product', 'wbw-interactive-image' ) ), 'default' => '' ) );
			$a( 'product', __( 'Product', 'wbw-interactive-image' ), C::SELECT2, array( 'options' => WBWII_Products::names(), 'condition' => array( 'what' => 'product' ), 'description' => WBWII_Products::woo() ? __( 'Name, price, picture and link follow the product. What you write below counts more.', 'wbw-interactive-image' ) : __( 'WooCommerce is not active.', 'wbw-interactive-image' ) ) );
		}
		$a( 'title', __( 'Title', 'wbw-interactive-image' ), C::TEXT );
		$a( 'text', __( 'Text', 'wbw-interactive-image' ), C::TEXTAREA, array( 'rows' => 4 ) );
		if ( 'notes' !== $kind ) {
			$a( 'kick', __( 'Small line above the title', 'wbw-interactive-image' ), C::TEXT );
			$a( 'image', __( 'Picture', 'wbw-interactive-image' ), C::MEDIA );
			$a( 'price', __( 'Price', 'wbw-interactive-image' ), C::TEXT, array( 'condition' => $own ) );
		}
		$a( 'link', __( 'Link', 'wbw-interactive-image' ), C::URL, array( 'placeholder' => 'https://' ) );
		if ( 'notes' !== $kind ) {
			$a( 'btn', __( 'Button', 'wbw-interactive-image' ), C::TEXT, array( 'placeholder' => __( 'Read more', 'wbw-interactive-image' ), 'description' => __( 'Needs a link. Without a text here, a product has its own button.', 'wbw-interactive-image' ) ) );
			$acts = array( '' => __( 'Open the small window', 'wbw-interactive-image' ), 'link' => __( 'Go to the link at once', 'wbw-interactive-image' ), 'window' => __( 'Open a large window', 'wbw-interactive-image' ) );
			if ( 'scenes' === $kind ) {
				$acts['scene'] = __( 'Show another picture', 'wbw-interactive-image' );
			}
			$a( 'act', __( 'A click on the point', 'wbw-interactive-image' ), C::SELECT, array( 'options' => $acts, 'default' => '', 'separator' => 'before' ) );
			$a( 'more', __( 'Text of the large window', 'wbw-interactive-image' ), C::WYSIWYG, array( 'condition' => array( 'act' => 'window' ) ) );
			$a( 'tpl', __( 'Or a template', 'wbw-interactive-image' ), C::SELECT2, array( 'options' => self::templates(), 'default' => '', 'condition' => array( 'act' => 'window' ) ) );
			if ( 'scenes' === $kind ) {
				$a( 'to', __( 'Go to picture number', 'wbw-interactive-image' ), C::NUMBER, array( 'min' => 1, 'max' => 30, 'default' => 2, 'condition' => array( 'act' => 'scene' ) ) );
			}
		}
		$r->end_controls_tab();

		$r->start_controls_tab( 'pt2', array( 'label' => __( 'Place', 'wbw-interactive-image' ) ) );
		foreach ( array( 'x' => __( 'From the left', 'wbw-interactive-image' ), 'y' => __( 'From the top', 'wbw-interactive-image' ) ) as $k => $label ) {
			$a( $k, $label, C::SLIDER, array( 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 0.1 ) ), 'default' => array( 'unit' => '%', 'size' => 50 ), 'selectors' => array( $item => '--ii-' . $k . ': {{SIZE}};' ) ), true );
		}
		$a( 'drag', '', C::RAW_HTML, array( 'raw' => esc_html( __( 'You can also drag the point in the preview. For phones, choose the phone view first and drag it there: this place counts only for phones.', 'wbw-interactive-image' ) ), 'content_classes' => 'elementor-descriptor' ) );
		if ( 'notes' === $kind ) {
			$a( 'col', __( 'Label', 'wbw-interactive-image' ), C::SELECT, array( 'options' => array( '' => __( 'On the nearer side', 'wbw-interactive-image' ), 'l' => __( 'Left', 'wbw-interactive-image' ), 'r' => __( 'Right', 'wbw-interactive-image' ) ), 'default' => '' ) );
		} else {
			$a( 'side', __( 'Small window', 'wbw-interactive-image' ), C::SELECT, array( 'options' => array( '' => __( 'As in the whole picture', 'wbw-interactive-image' ) ) + self::sides(), 'default' => '' ) );
		}
		$a( 'hide', __( 'Hide on', 'wbw-interactive-image' ), C::SELECT, array( 'options' => array( '' => __( 'Never', 'wbw-interactive-image' ), 'm' => __( 'Phones', 'wbw-interactive-image' ), 'd' => __( 'Computers and tablets', 'wbw-interactive-image' ) ), 'default' => '' ) );
		$r->end_controls_tab();

		$r->start_controls_tab( 'pt3', array( 'label' => __( 'Look', 'wbw-interactive-image' ) ) );
		if ( 'notes' !== $kind ) {
			$a( 'sign', __( 'Sign', 'wbw-interactive-image' ), C::SELECT, array( 'options' => array( '' => __( 'As in the whole picture', 'wbw-interactive-image' ) ) + self::signs(), 'default' => '' ) );
			$a( 'icon', __( 'Icon', 'wbw-interactive-image' ), C::ICONS, array( 'skin' => 'inline', 'label_block' => false, 'description' => __( 'For the signs “Icon” and “Label”.', 'wbw-interactive-image' ) ) );
			$a( 'label', __( 'Text of the label', 'wbw-interactive-image' ), C::TEXT, array( 'description' => __( 'Empty: the title or the price.', 'wbw-interactive-image' ) ) );
			foreach ( array( 'w' => __( 'Width of the frame', 'wbw-interactive-image' ), 'h' => __( 'Height of the frame', 'wbw-interactive-image' ) ) as $k => $label ) {
				$a( $k, $label, C::SLIDER, array( 'size_units' => array( '%' ), 'range' => array( '%' => array( 'min' => 1, 'max' => 100, 'step' => 0.1 ) ), 'default' => array( 'unit' => '%', 'size' => 20 ), 'selectors' => array( $item => '--ii-' . $k . ': {{SIZE}};' ), 'condition' => array( 'sign' => 'area' ) ), true );
			}
		}
		$a( 'c1', __( 'Colour of the point', 'wbw-interactive-image' ), C::COLOR, array( 'selectors' => array( $item => '--ii-acc: {{VALUE}};' ) ) );
		$a( 'c2', __( 'Sign on it', 'wbw-interactive-image' ), C::COLOR, array( 'selectors' => array( $item => '--ii-on: {{VALUE}};' ) ) );
		if ( 'notes' !== $kind ) {
			$a( 'c3', __( 'Background of the window', 'wbw-interactive-image' ), C::COLOR, array( 'selectors' => array( $item . ' .wbwii-tip' => '--ii-bg: {{VALUE}};' ) ) );
			$a( 'c4', __( 'Text of the window', 'wbw-interactive-image' ), C::COLOR, array( 'selectors' => array( $item . ' .wbwii-tip' => '--ii-ink: {{VALUE}}; --ii-soft: {{VALUE}};' ) ) );
			$a( 'big', __( 'Size in %', 'wbw-interactive-image' ), C::NUMBER, array( 'min' => 40, 'max' => 400, 'placeholder' => 100, 'selectors' => array( $item => '--ii-big: {{VALUE}};' ) ) );
		}
		$r->end_controls_tab();
		$r->end_controls_tabs();
		$this->add_control( 'points', array( 'label' => __( 'Points', 'wbw-interactive-image' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => $default, 'title_field' => '{{{ elementor.helpers.sanitize( title || ( product ? "#" + product : "…" ) ) }}}', 'description' => __( 'Double-click on the picture to add a point there.', 'wbw-interactive-image' ) ) );
	}

	/** How the points and windows behave. */
	protected function act_controls() {
		$this->open( 'act', __( 'Small windows', 'wbw-interactive-image' ) );
		$this->pick( 'on', __( 'They open', 'wbw-interactive-image' ), array( 'hover' => __( 'Under the mouse, or with a tap', 'wbw-interactive-image' ), 'click' => __( 'With a click', 'wbw-interactive-image' ) ), 'hover' );
		$this->pick( 'at', __( 'Place', 'wbw-interactive-image' ), self::sides(), 'auto', array(), __( 'If there is no room, another side is used.', 'wbw-interactive-image' ) );
		$this->pick( 'lay', __( 'Layout', 'wbw-interactive-image' ), array( 'card' => __( 'Picture above the text', 'wbw-interactive-image' ), 'side' => __( 'Picture next to the text', 'wbw-interactive-image' ), 'full' => __( 'Text on the picture', 'wbw-interactive-image' ), 'mini' => __( 'Title only, in one line', 'wbw-interactive-image' ) ), 'card' );
		$this->yes( 'sheet', __( 'On phones at the bottom of the screen', 'wbw-interactive-image' ), '' );
		$this->yes( 'x', __( 'Button to close', 'wbw-interactive-image' ), '' );
		$this->yes( 'tour', __( 'Buttons for the next and the previous point', 'wbw-interactive-image' ), '', array(), __( 'Leads visitors through the picture like a tour.', 'wbw-interactive-image' ) );
		$this->num( 'open', __( 'Open at first: point number', 'wbw-interactive-image' ), '', 0, 99 );
		$this->yes( 'arrow', __( 'Arrow to the point', 'wbw-interactive-image' ) );
		$this->end_controls_section();
	}

	protected function look_controls( $sign = 'plus', $anim = 'ping' ) {
		$this->open( 'look', __( 'Look of the points', 'wbw-interactive-image' ) );
		$this->preset();
		$this->pick( 'sign', __( 'Sign', 'wbw-interactive-image' ), self::signs(), $sign );
		$this->add_control( 'icon', array( 'label' => __( 'Icon', 'wbw-interactive-image' ), 'type' => C::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => array( 'sign' => array( 'icon', 'text', 'price' ) ) ) );
		$this->pick( 'anim', __( 'Movement', 'wbw-interactive-image' ), array( '' => __( 'None', 'wbw-interactive-image' ), 'ping' => __( 'Waves', 'wbw-interactive-image' ), 'pulse' => __( 'Grow and shrink', 'wbw-interactive-image' ), 'glow' => __( 'Glow', 'wbw-interactive-image' ), 'jump' => __( 'Jump', 'wbw-interactive-image' ), 'blink' => __( 'Fade in and out', 'wbw-interactive-image' ) ), $anim );
		$this->pick( 'times', __( 'How long', 'wbw-interactive-image' ), array( 'always' => __( 'Always', 'wbw-interactive-image' ), 'three' => __( 'Three times', 'wbw-interactive-image' ), 'hover' => __( 'When the mouse is over the picture', 'wbw-interactive-image' ) ), 'always', array( 'anim!' => '' ), __( 'Visitors who have turned off movement on their device see none.', 'wbw-interactive-image' ) );
		$this->pick( 'enter', __( 'When the picture comes into view', 'wbw-interactive-image' ), array( '' => __( 'Points are there at once', 'wbw-interactive-image' ), 'pop' => __( 'Points pop up one after another', 'wbw-interactive-image' ), 'drop' => __( 'Points fall down one after another', 'wbw-interactive-image' ), 'fade' => __( 'Points fade in one after another', 'wbw-interactive-image' ) ) );
		$this->end_controls_section();
	}

	protected function preset() {
		$this->pick( 'preset', __( 'Style preset', 'wbw-interactive-image' ), WBWII_Styles::names(), '', array(), __( 'Colours for all pictures of your website. Make your own under Interactive Images > Style presets.', 'wbw-interactive-image' ) );
	}

	protected function image_style() {
		$this->open( 's_img', __( 'Picture', 'wbw-interactive-image' ), true );
		$this->size( 'i_w', __( 'Largest width', 'wbw-interactive-image' ), '.wbwii-stage', 'max-width', 1600, array(), array( 'px', '%', 'vh' ) );
		$this->side( 'i_side', '', '--ii-side' );
		$this->box( 'i_r', __( 'Round corners', 'wbw-interactive-image' ), '.wbwii-stage', 'border-radius' );
		$this->border( 'i_o', '.wbwii-stage' );
		$this->shadow( 'i_s', '.wbwii-stage' );
		$this->color( 'i_c', __( 'Colour over the picture', 'wbw-interactive-image' ), '.wbwii-pic::after', 'background' );
		$this->add_control( 'i_co', array( 'label' => __( 'Strength of this colour', 'wbw-interactive-image' ), 'type' => C::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ), 'default' => array( 'size' => 0.3 ), 'selectors' => array( '{{WRAPPER}} .wbwii-pic::after' => 'opacity: {{SIZE}};' ), 'condition' => array( 'i_c!' => '' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Css_Filter::get_type(), array( 'name' => 'i_f', 'selector' => '{{WRAPPER}} .wbwii-pic img' ) );
		$this->end_controls_section();
	}

	protected function point_style() {
		$this->open( 's_pt', __( 'Points', 'wbw-interactive-image' ), true );
		$this->size( 'p_s', __( 'Size', 'wbw-interactive-image' ), '.wbwii-pts', '--ii-size', 90 );
		$this->color( 'p_c', __( 'Colour', 'wbw-interactive-image' ), '.wbwii-pt', '--ii-acc' );
		$this->color( 'p_n', __( 'Sign', 'wbw-interactive-image' ), '.wbwii-pt', '--ii-on' );
		$this->color( 'p_hc', __( 'Colour when open', 'wbw-interactive-image' ), '.wbwii-pt.is-open .wbwii-dot|.wbwii-dot:hover', '--ii-acc' );
		$this->color( 'p_hn', __( 'Sign when open', 'wbw-interactive-image' ), '.wbwii-pt.is-open .wbwii-dot|.wbwii-dot:hover', '--ii-on' );
		$this->size( 'p_r', __( 'Round corners', 'wbw-interactive-image' ), '.wbwii-dot', '--ii-dotr', 60 );
		$this->border( 'p_o', '.wbwii-dot' );
		$this->shadow( 'p_sh', '.wbwii-dot' );
		$this->typo( 'p_t', '.wbwii-dot', array(), __( 'Font of numbers and labels', 'wbw-interactive-image' ) );
		$this->end_controls_section();
	}

	protected function tip_style() {
		$this->open( 's_tip', __( 'Small windows', 'wbw-interactive-image' ), true );
		$this->size( 't_w', __( 'Width', 'wbw-interactive-image' ), '.wbwii-tip', '--ii-w1', 560 );
		$this->back( 't_b', '.wbwii-tip' );
		$this->color( 't_a', __( 'Arrow', 'wbw-interactive-image' ), '.wbwii-tip', '--ii-arrow' );
		$this->box( 't_p', __( 'Space inside', 'wbw-interactive-image' ), '.wbwii-in' );
		$this->size( 't_r', __( 'Round corners', 'wbw-interactive-image' ), '.wbwii-tip', '--ii-r', 60 );
		$this->border( 't_o', '.wbwii-tip' );
		$this->shadow( 't_s', '.wbwii-tip' );
		$this->size( 't_gap', __( 'Distance from the point', 'wbw-interactive-image' ), '.wbwii-tip', '--ii-gap', 60 );
		$this->add_responsive_control( 't_al', array( 'label' => __( 'Alignment', 'wbw-interactive-image' ), 'type' => C::CHOOSE, 'options' => array( 'start' => array( 'title' => __( 'Start', 'wbw-interactive-image' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-interactive-image' ), 'icon' => 'eicon-text-align-center' ) ), 'selectors' => array( '{{WRAPPER}} .wbwii-in' => 'text-align: {{VALUE}}; --ii-al: {{VALUE}};' ) ) );
		$this->size( 't_ih', __( 'Height of the picture', 'wbw-interactive-image' ), '.wbwii-tip', '--ii-ih', 400 );
		$this->end_controls_section();
		$this->text_style( 'kick', __( 'Small line', 'wbw-interactive-image' ), '.wbwii-kick' );
		$this->text_style( 'title', __( 'Title', 'wbw-interactive-image' ), '.wbwii-title' );
		$this->text_style( 'text', __( 'Text', 'wbw-interactive-image' ), '.wbwii-text' );
		$this->text_style( 'price', __( 'Price', 'wbw-interactive-image' ), '.wbwii-price' );
		$this->button_style( 'btn', __( 'Button', 'wbw-interactive-image' ), '.wbwii-btn' );
	}

	/* ------------------------------------------------------------ output */

	protected function start( $s, $class = '', $more = '' ) {
		$preset = $s['preset'] ?? '';
		$anim   = in_array( $s['anim'] ?? '', array( 'ping', 'pulse', 'glow', 'jump', 'blink' ), true ) ? ' an-' . $s['anim'] . ' for-' . ( in_array( $s['times'] ?? '', array( 'three', 'hover' ), true ) ? $s['times'] : 'always' ) : '';
		$enter  = in_array( $s['enter'] ?? '', array( 'pop', 'drop', 'fade' ), true ) ? ' en-' . $s['enter'] : '';
		echo '<div class="wbwii' . esc_attr( ( isset( WBWII_Styles::own_and_ready()[ $preset ] ) ? ' is-' . $preset : '' ) . $anim . $enter . ( 'yes' === ( $s['arrow'] ?? 'yes' ) ? '' : ' no-arrow' ) . ( $class ? ' ' . $class : '' ) ) . '" data-on="' . ( 'click' === ( $s['on'] ?? '' ) ? 'click' : 'hover' ) . '"' . ( 'yes' === ( $s['sheet'] ?? '' ) ? ' data-sheet' : '' ) . ( (int) ( $s['open'] ?? 0 ) ? ' data-open="' . (int) $s['open'] . '"' : '' ) . $more . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $more is made of fixed texts and escaped values.
	}

	private static function ratio( $id ) {
		$m = $id ? wp_get_attachment_metadata( $id ) : array();
		return is_array( $m ) && ! empty( $m['width'] ) && ! empty( $m['height'] ) ? round( $m['width'] / $m['height'], 4 ) : 0;
	}

	/** The picture with its points. $phone: another picture for phones. */
	protected function stage( $img, $phone, $s, $points, $alt = '' ) {
		$url = is_array( $img ) ? (string) ( $img['url'] ?? '' ) : '';
		$id  = is_array( $img ) ? (int) ( $img['id'] ?? 0 ) : 0;
		if ( '' === $url && ! $id ) {
			self::note( __( 'Choose a picture.', 'wbw-interactive-image' ) );
			return;
		}
		$px   = in_array( $s['px'] ?? '', array( 'large', 'medium_large' ), true ) ? $s['px'] : 'full';
		$load = 'yes' === ( $s['first'] ?? '' ) ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );
		$html = '';
		if ( $id ) {
			$html = wp_get_attachment_image( $id, $px, false, $load + ( '' === $alt ? array() : array( 'alt' => $alt ) ) );
		}
		if ( ! $html ) {
			$html = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . $load['loading'] . '">';
		}
		$r  = self::ratio( $id );
		$rm = 0;
		$pu = is_array( $phone ) ? (string) ( $phone['url'] ?? '' ) : '';
		if ( '' !== $pu ) {
			$pid  = (int) ( $phone['id'] ?? 0 );
			$rm   = self::ratio( $pid );
			$set  = $pid ? wp_get_attachment_image_srcset( $pid, 'large' ) : '';
			$html = '<picture><source media="(max-width:767px)" srcset="' . esc_attr( $set ? $set : esc_url( $pu ) ) . '" sizes="100vw">' . $html . '</picture>';
		}
		$style = ( $r ? '--ii-rd:' . $r . ';' : '' ) . ( $rm ? '--ii-rm:' . $rm . ';' : '' );
		echo '<div class="wbwii-stage' . ( '' !== $pu ? ' has-phone' : '' ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ( $r && ( '' === $pu || $rm ) ? '' : ' data-measure' ) . '><div class="wbwii-pic">' . $html . '</div><div class="wbwii-pts">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		$points();
		echo '</div></div>';
	}

	/** A point with what comes from its product. Null: there is nothing to show. */
	protected static function data( $p ) {
		$d    = array( 'title' => trim( (string) ( $p['title'] ?? '' ) ), 'text' => trim( (string) ( $p['text'] ?? '' ) ), 'kick' => trim( (string) ( $p['kick'] ?? '' ) ), 'price' => '', 'image' => $p['image'] ?? array(), 'link' => is_array( $p['link'] ?? null ) ? $p['link'] : array(), 'btn' => trim( (string) ( $p['btn'] ?? '' ) ), 'product' => null );
		$ownp = trim( (string) ( $p['price'] ?? '' ) );
		$d['price'] = '' === $ownp ? '' : esc_html( $ownp );
		if ( 'product' === ( $p['what'] ?? '' ) ) {
			$x = WBWII_Products::get( $p['product'] ?? 0 );
			if ( ! $x ) {
				return null;
			}
			$d['product'] = $x;
			$d['price']   = wp_kses_post( $x['price'] );
			$d['title']   = '' === $d['title'] ? $x['title'] : $d['title'];
			$d['text']    = '' === $d['text'] ? $x['text'] : $d['text'];
			if ( empty( $d['image']['url'] ) && empty( $d['image']['id'] ) ) {
				$d['image'] = array( 'id' => $x['image'], 'url' => '' );
			}
			if ( empty( $d['link']['url'] ) ) {
				$d['link'] = array( 'url' => $x['url'] );
				$d['auto'] = true;
			}
		}
		$d['link']['url'] = (string) ( $d['link']['url'] ?? '' );
		return $d;
	}

	protected static function picture( $m, $size = 'medium', $class = '' ) {
		$id = is_array( $m ) ? (int) ( $m['id'] ?? 0 ) : 0;
		$h  = $id ? wp_get_attachment_image( $id, $size, false, array( 'class' => $class, 'loading' => 'lazy', 'alt' => '' ) ) : '';
		return $h || empty( $m['url'] ) ? $h : '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $m['url'] ) . '" alt="" loading="lazy">';
	}

	protected static function anchor( $l, $class, $inner, $more = '' ) {
		$rel = trim( ( ! empty( $l['is_external'] ) ? 'noopener ' : '' ) . ( ! empty( $l['nofollow'] ) ? 'nofollow' : '' ) );
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $l['url'] ) . '"' . ( ! empty( $l['is_external'] ) ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' ) . $more . '>' . $inner . '</a>';
	}

	/** Button of a point: own link, cart, or the page of the product. */
	protected static function button( $d ) {
		$x = $d['product'];
		if ( $x && ! empty( $d['auto'] ) ) {
			if ( $x['gone'] ) {
				return '<span class="wbwii-gone">' . esc_html__( 'Sold out', 'wbw-interactive-image' ) . '</span>';
			}
			$text = '' === $d['btn'] ? esc_html( $x['btn'] ) : self::plain( $d['btn'] );
			$sr   = '<span class="wbwii-sr">: ' . esc_html( $d['title'] ) . '</span>';
			return '' === $x['cart'] ? self::anchor( array( 'url' => $x['url'] ), 'wbwii-btn', $text . $sr ) : self::anchor( array( 'url' => $x['cart'], 'nofollow' => 1 ), 'wbwii-btn', '<span data-t>' . $text . '</span>' . $sr, ' data-add="' . (int) $x['id'] . '"' );
		}
		return '' === $d['btn'] || '' === $d['link']['url'] ? '' : self::anchor( $d['link'], 'wbwii-btn', self::plain( $d['btn'] ) );
	}

	/** Text inside a link: no links in it. */
	protected static function plain( $t ) {
		return wp_kses( self::inline( $t ), array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'small' => array(), 'br' => array() ) );
	}

	/** One point with its small window. $i: place in the settings, $n: number that visitors see. */
	protected function point( $p, $s, $i, $n, $of ) {
		$d = self::data( $p );
		if ( ! $d ) {
			return;
		}
		$sign = isset( self::signs()[ $p['sign'] ?? '' ] ) ? $p['sign'] : ( isset( self::signs()[ $s['sign'] ?? '' ] ) ? $s['sign'] : 'plus' );
		if ( ( 'thumb' === $sign && ! self::picture( $d['image'] ) ) || ( 'price' === $sign && '' === $d['price'] && '' === trim( (string) ( $p['label'] ?? '' ) ) ) ) {
			$sign = 'plus';
		}
		$act  = in_array( $p['act'] ?? '', array( 'link', 'window', 'scene' ), true ) ? $p['act'] : '';
		$act  = 'link' === $act && '' === $d['link']['url'] ? '' : $act;
		$side = $p['side'] ?? '';
		$side = isset( self::sides()[ $side ] ) ? $side : ( isset( self::sides()[ $s['at'] ?? '' ] ) ? $s['at'] : 'auto' );
		$lay  = in_array( $s['lay'] ?? '', array( 'side', 'full', 'mini' ), true ) ? $s['lay'] : 'card';
		$name = '' === $d['title'] ? sprintf( /* translators: %d: number */ __( 'Point %d', 'wbw-interactive-image' ), $n ) : wp_strip_all_tags( $d['title'] );
		$id   = 'wbwii-' . $this->get_id() . '-' . $i;
		$pic  = 'mini' === $lay ? '' : self::picture( $d['image'], 'medium_large' );
		$btn  = 'mini' === $lay ? '' : self::button( $d );
		$more = '';
		if ( 'window' === $act ) {
			$more = ! empty( $p['tpl'] ) && 'publish' === get_post_status( (int) $p['tpl'] ) ? \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( (int) $p['tpl'] ) : wp_kses_post( wpautop( do_shortcode( (string) ( $p['more'] ?? '' ) ) ) );
		}
		$has = '' !== $d['title'] || '' !== $d['text'] || '' !== $d['price'] || '' !== $d['kick'] || $pic || $btn || $more;

		// The sign.
		$label = trim( (string) ( $p['label'] ?? '' ) );
		$icon  = ! empty( $p['icon']['value'] ) ? $p['icon'] : ( $s['icon'] ?? array() );
		$svg   = '';
		if ( in_array( $sign, array( 'icon', 'text', 'price' ), true ) && ! empty( $icon['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			$svg = ob_get_clean();
		}
		$in = array( 'dot' => '', 'ring' => '', 'plus' => WBWII_Icons::svg( 'plus' ), 'number' => (string) $n, 'icon' => $svg ? $svg : WBWII_Icons::svg( 'info' ), 'thumb' => self::picture( $d['image'], 'thumbnail' ), 'text' => $svg . '<span>' . ( '' === $label ? esc_html( $name ) : self::plain( $label ) ) . '</span>', 'price' => $svg . '<span>' . ( '' === $label ? wp_kses( $d['price'], array( 'span' => array( 'class' => true ), 'bdi' => array(), 'del' => array(), 'ins' => array() ) ) : self::plain( $label ) ) . '</span>', 'area' => '' === $label ? '' : '<span>' . self::plain( $label ) . '</span>' )[ $sign ];
		$in = '<span class="wbwii-sign" aria-hidden="true">' . $in . '</span><span class="wbwii-sr">' . esc_html( $name ) . '</span>';

		echo '<div class="wbwii-pt elementor-repeater-item-' . esc_attr( $p['_id'] ?? '' ) . ' s-' . esc_attr( $sign ) . ( in_array( $p['hide'] ?? '', array( 'm', 'd' ), true ) ? ' hide-' . esc_attr( $p['hide'] ) : '' ) . '" data-i="' . (int) $i . '" data-n="' . (int) $n . '" data-at="' . esc_attr( $side ) . '"' . ( $act ? ' data-act="' . esc_attr( $act ) . '"' : '' ) . ( 'scene' === $act ? ' data-to="' . (int) ( $p['to'] ?? 0 ) . '"' : '' ) . ' style="--n:' . (int) $n . '">';
		if ( 'link' === $act ) {
			echo self::anchor( $d['link'], 'wbwii-dot', $in, $has && 'mini' !== $lay ? ' aria-describedby="' . esc_attr( $id ) . '"' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		} else {
			echo '<button type="button" class="wbwii-dot"' . ( 'window' === $act ? ' aria-haspopup="dialog"' : ( $has && 'scene' !== $act ? ' aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"' : '' ) ) . '>' . $in . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		if ( $has ) {
			echo '<div class="wbwii-tip is-' . esc_attr( $lay ) . ( $pic ? ' has-pic' : '' ) . '" id="' . esc_attr( $id ) . '">';
			if ( 'yes' === ( $s['x'] ?? '' ) ) {
				echo '<button type="button" class="wbwii-x" data-x aria-label="' . esc_attr__( 'Close', 'wbw-interactive-image' ) . '">' . WBWII_Icons::svg( 'x' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			$this->content( $d, $pic, $btn, $more );
			if ( 'yes' === ( $s['tour'] ?? '' ) && $of > 1 ) {
				echo '<div class="wbwii-tour"><button type="button" data-go="-1" aria-label="' . esc_attr__( 'Previous point', 'wbw-interactive-image' ) . '">' . WBWII_Icons::svg( 'chevron-left' ) . '</button><span>' . (int) $n . ' / ' . (int) $of . '</span><button type="button" data-go="1" aria-label="' . esc_attr__( 'Next point', 'wbw-interactive-image' ) . '">' . WBWII_Icons::svg( 'chevron-right' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		}
		echo '</div>';
	}

	private function content( $d, $pic, $btn, $more ) {
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where the parts are made.
		echo $pic ? '<div class="wbwii-media">' . $pic . '</div>' : '';
		if ( '' !== $d['kick'] . $d['title'] . $d['text'] . $d['price'] . $btn ) {
			echo '<div class="wbwii-in">';
			echo '' === $d['kick'] ? '' : '<div class="wbwii-kick">' . self::inline( $d['kick'] ) . '</div>';
			echo '' === $d['title'] ? '' : '<div class="wbwii-title">' . self::inline( $d['title'] ) . '</div>';
			echo '' === $d['price'] ? '' : '<div class="wbwii-price">' . $d['price'] . '</div>';
			echo '' === $d['text'] ? '' : '<div class="wbwii-text">' . nl2br( self::inline( $d['text'] ) ) . '</div>';
			echo '' === $btn ? '' : '<div class="wbwii-act">' . $btn . '</div>';
			echo '</div>';
		}
		echo '' === $more ? '' : '<div class="wbwii-more">' . $more . '</div>';
		// phpcs:enable
	}

	/** Points with their place in the settings; those without a product are left out. */
	protected static function points( $s, $filter = null ) {
		$out = array();
		foreach ( is_array( $s['points'] ?? null ) ? $s['points'] : array() as $i => $p ) {
			if ( ( ! $filter || $filter( $p ) ) && self::data( $p ) ) {
				$out[ $i ] = $p;
			}
		}
		return $out;
	}

	protected function all_points( $list, $s ) {
		$n = 0;
		foreach ( $list as $i => $p ) {
			$this->point( $p, $s, $i, ++$n, count( $list ) );
		}
		if ( ! $list ) {
			self::note( __( 'Double-click on the picture to add a point.', 'wbw-interactive-image' ) );
		}
	}

	/** Without JavaScript the windows open with a click or the keyboard, and all pictures are shown. */
	protected static function no_js() {
		static $done = false;
		if ( ! $done && ! self::editing() ) {
			$done = true;
			echo '<noscript><style>.wbwii-pt:is(:focus-within,:hover)>.wbwii-tip{display:block!important;top:24px;left:0}.wbwii-scene[hidden]{display:block!important}.wbwii-nav,.wbwii-tour,.wbwii-x,[data-addall]{display:none!important}</style></noscript>';
		}
	}

	protected static function pt( $title, $x, $y, $more = array() ) {
		return $more + array( 'title' => $title, 'x' => array( 'unit' => '%', 'size' => $x ), 'y' => array( 'unit' => '%', 'size' => $y ) );
	}
}
