<?php
/**
 * Before and after, timeline, testimonials and team.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWAC_W_compare extends WBWAC_Base {

	const KEY = 'compare';

	protected function register_controls() {
		$ph = array( 'url' => \Elementor\Utils::get_placeholder_image_src() );
		$this->open( 'pics', __( 'Pictures', 'wbw-advanced-content' ) );
		$a = self::add( $this );
		$a( 'before', __( 'Before', 'wbw-advanced-content' ), C::MEDIA, array( 'default' => $ph ) );
		$a( 'after', __( 'After', 'wbw-advanced-content' ), C::MEDIA, array( 'default' => $ph, 'description' => __( 'Both pictures should have the same size.', 'wbw-advanced-content' ) ) );
		$this->text( 'l1', __( 'Label before', 'wbw-advanced-content' ), __( 'Before', 'wbw-advanced-content' ) );
		$this->text( 'l2', __( 'Label after', 'wbw-advanced-content' ), __( 'After', 'wbw-advanced-content' ) );
		$this->text( 'cap', __( 'Text below', 'wbw-advanced-content' ) );
		$this->end_controls_section();
		$this->open( 'act', __( 'How it works', 'wbw-advanced-content' ) );
		$this->pick( 'dir', __( 'Handle moves', 'wbw-advanced-content' ), array( 'x' => __( 'Left and right', 'wbw-advanced-content' ), 'y' => __( 'Up and down', 'wbw-advanced-content' ) ), 'x' );
		$this->num( 'at', __( 'Handle at first (0 to 100)', 'wbw-advanced-content' ), 50, 0, 100 );
		$this->yes( 'mouse', __( 'Follows the mouse without a click', 'wbw-advanced-content' ), '' );
		$this->pick( 'labels', __( 'Labels', 'wbw-advanced-content' ), array( '' => __( 'Always', 'wbw-advanced-content' ), 'hover' => __( 'Under the mouse', 'wbw-advanced-content' ), 'no' => __( 'Never', 'wbw-advanced-content' ) ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'knob', __( 'Handle', 'wbw-advanced-content' ), array( 'round' => __( 'Circle with arrows', 'wbw-advanced-content' ), 'pill' => __( 'Narrow', 'wbw-advanced-content' ), 'line' => __( 'Line only', 'wbw-advanced-content' ) ), 'round' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => array( '' => __( 'As the picture is', 'wbw-advanced-content' ), '1' => __( 'Square', 'wbw-advanced-content' ), '16/9' => '16:9', '4/3' => '4:3', '3/2' => '3:2', '3/4' => '3:4' ), 'default' => '', 'selectors' => array( '{{WRAPPER}} .wbwac-cmp' => '--ratio: {{VALUE}};' ) ) );
		$this->size( 'mw', __( 'Largest width', 'wbw-advanced-content' ), '.wbwac-cmpw', 'max-width', 1600, array(), array( 'px', '%' ) );
		$this->motion( false );
		$this->end_controls_section();
		$this->open( 's_k', __( 'Handle', 'wbw-advanced-content' ), true );
		$this->color( 'k_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-cmp', '--knob' );
		$this->color( 'k_i', __( 'Arrows', 'wbw-advanced-content' ), '.wbwac-cmp', '--knobi' );
		$this->size( 'k_s', __( 'Size', 'wbw-advanced-content' ), '.wbwac-cmp', '--ks', 120 );
		$this->size( 'k_l', __( 'Thickness of the line', 'wbw-advanced-content' ), '.wbwac-cmp', '--kl', 20 );
		$this->box( 'k_r', __( 'Round corners of the picture', 'wbw-advanced-content' ), '.wbwac-cmp', 'border-radius' );
		$this->end_controls_section();
		$this->text_style( 'la', __( 'Labels', 'wbw-advanced-content' ), '.wbwac-lab' );
		$this->text_style( 'ca', __( 'Text below', 'wbw-advanced-content' ), '.wbwac-cap' );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$x = self::picture( $s['before'] ?? array(), 'full' );
		$y = self::picture( $s['after'] ?? array(), 'full' );
		if ( '' === $x || '' === $y ) {
			self::note( __( 'Choose two pictures on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$at   = max( 0, min( 100, (int) ( $s['at'] ?? 50 ) ) );
		$dir  = 'y' === ( $s['dir'] ?? '' ) ? 'y' : 'x';
		$lab  = self::one_of( $s['labels'] ?? '', array( 'hover', 'no' ), 'on' );
		$tags = '';
		foreach ( 'no' === $lab ? array() : array( 'l1', 'l2' ) as $k ) {
			$tags .= '' === self::str( $s, $k ) ? '' : '<span class="wbwac-lab is-' . $k . '">' . self::plain( self::str( $s, $k ) ) . '</span>';
		}
		$name = array( wp_strip_all_tags( self::str( $s, 'l1' ) ), wp_strip_all_tags( self::str( $s, 'l2' ) ) );
		$this->start( $s );
		echo '<div class="wbwac-cmpw wbwac-in"><div class="wbwac-cmp dir-' . esc_attr( $dir . ' kn-' . self::one_of( $s['knob'] ?? '', array( 'round', 'pill', 'line' ), 'round' ) . ' la-' . $lab ) . '" style="--at:' . (int) $at . '"' . ( 'yes' === ( $s['mouse'] ?? '' ) ? ' data-mouse' : '' ) . '><div class="wbwac-c2">' . $y . '</div><div class="wbwac-c1">' . $x . '</div>' . $tags . '<div class="wbwac-knob" role="slider" tabindex="0" aria-orientation="' . ( 'x' === $dir ? 'horizontal' : 'vertical' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $at . '" aria-valuetext="' . (int) $at . ' %" aria-label="' . esc_attr( '' === $name[0] || '' === $name[1] ? __( 'Compare two pictures', 'wbw-advanced-content' ) : sprintf( /* translators: 1: label before, 2: label after */ __( 'Compare: %1$s and %2$s', 'wbw-advanced-content' ), $name[0], $name[1] ) ) . '"><i>' . WBWAC_Icons::svg( 'x' === $dir ? 'move-horizontal' : 'move-vertical' ) . '</i></div></div>' . self::el( 'div', 'cap', self::inline( self::str( $s, 'cap' ) ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
	}
}

class WBWAC_W_timeline extends WBWAC_Base {

	const KEY = 'timeline';

	protected function register_controls() {
		$this->open( 'items', __( 'Events', 'wbw-advanced-content' ) );
		$this->source( false );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'date', __( 'Date or time', 'wbw-advanced-content' ) );
		$a( 'title', __( 'Title', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::WYSIWYG );
		$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'btn', __( 'Button', 'wbw-advanced-content' ), C::TEXT, array( 'description' => __( 'Needs a link.', 'wbw-advanced-content' ) ) );
		self::sign_fields( $a, 'none', false );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$one = static function ( $d, $t, $x ) {
			return array( 'date' => $d, 'title' => $t, 'text' => '<p>' . $x . '</p>' );
		};
		$this->repeat( 'items', __( 'Events', 'wbw-advanced-content' ), $r, array( $one( '2019', __( 'The idea', 'wbw-advanced-content' ), __( 'Two friends, one table and a lot of coffee.', 'wbw-advanced-content' ) ), $one( '2021', __( 'The first shop', 'wbw-advanced-content' ), __( 'We open our door in a small side street.', 'wbw-advanced-content' ) ), $one( '2024', __( 'More room', 'wbw-advanced-content' ), __( 'We move into the old bakery next door.', 'wbw-advanced-content' ) ) ), 'title', array( 'src' => '' ) );
		$this->pick( 'tag', __( 'Titles are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'lay', __( 'Layout', 'wbw-advanced-content' ), array( 'turn' => __( 'Line in the middle', 'wbw-advanced-content' ), 'start' => __( 'Line at the beginning', 'wbw-advanced-content' ), 'end' => __( 'Line at the end', 'wbw-advanced-content' ), 'row' => __( 'Next to each other', 'wbw-advanced-content' ) ), 'turn', array(), __( 'On phones the line is always at the beginning.', 'wbw-advanced-content' ) );
		$this->pick( 'look', __( 'Boxes', 'wbw-advanced-content' ), self::looks(), 'card' );
		$this->pick( 'when', __( 'Date', 'wbw-advanced-content' ), array( 'in' => __( 'In the box', 'wbw-advanced-content' ), 'side' => __( 'On the other side of the line', 'wbw-advanced-content' ) ), 'in', array( 'lay' => 'turn' ) );
		$this->yes( 'grow', __( 'The line fills while visitors scroll', 'wbw-advanced-content' ), 'yes', array( 'lay!' => 'row' ) );
		$this->yes( 'tip', __( 'Boxes point to the line', 'wbw-advanced-content' ) );
		$this->motion();
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-tbox' );
		$this->open( 's_l', __( 'Line', 'wbw-advanced-content' ), true );
		$this->color( 'l_c', __( 'Colour', 'wbw-advanced-content' ), '.wbwac-time', '--rest' );
		$this->color( 'l_f', __( 'Filled part', 'wbw-advanced-content' ), '.wbwac-time', '--done' );
		$this->size( 'l_w', __( 'Thickness', 'wbw-advanced-content' ), '.wbwac-time', '--lw', 20 );
		$this->size( 'gap', __( 'Space between', 'wbw-advanced-content' ), '.wbwac-time', '--gap', 120 );
		$this->size( 'cw', __( 'Width of a box', 'wbw-advanced-content' ), '.wbwac-time', '--cw', 600, array( 'lay' => 'row' ) );
		$this->end_controls_section();
		$this->sign_style();
		$this->text_style( 'da', __( 'Date', 'wbw-advanced-content' ), '.wbwac-date' );
		$this->text_style( 'ti', __( 'Titles', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->button_style( 'b', __( 'Button', 'wbw-advanced-content' ), '.wbwac-btn' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( $s );
		if ( ! $all ) {
			self::note( __( 'There is nothing to show yet.', 'wbw-advanced-content' ) );
			return;
		}
		$lay  = self::one_of( $s['lay'] ?? '', array( 'turn', 'start', 'end', 'row' ), 'turn' );
		$tag  = self::tag( $s['tag'] ?? '' );
		$side = 'turn' === $lay && 'side' === ( $s['when'] ?? '' );
		$own  = '' === ( $s['src'] ?? '' );
		$this->start( $s, trim( self::shape( $s ) ) );
		echo '<div class="wbwac-time t-' . esc_attr( $lay . ( $side ? ' has-side' : '' ) . ( 'yes' === ( $s['tip'] ?? '' ) ? ' has-tip' : '' ) ) . '" role="list"' . ( 'row' === $lay ? ' tabindex="0"' : ( 'yes' === ( $s['grow'] ?? '' ) ? ' data-grow' : '' ) ) . '><i class="wbwac-tl" aria-hidden="true"><b></b></i>';
		foreach ( $all as $i => $r ) {
			$title = self::inline( self::str( $r, 'title' ) );
			$date  = self::el( 'div', 'date', self::inline( self::str( $r, 'date' ) ) );
			$sign  = self::sign( $r, $i + 1 );
			$text  = $own ? self::rich( $r['text'] ?? '' ) : ( 'full' === ( $s['show'] ?? '' ) ? $r['html'] : '<p>' . $r['text'] . '</p>' );
			self::item( $r, $i, 'wbwac-ev' );
			echo '<div class="wbwac-dot">' . ( $sign ? $sign : '<span class="wbwac-pt"></span>' ) . '</div>' . ( $side ? $date : '' ) . '<div class="wbwac-tbox ' . esc_attr( self::surface( $s['look'] ?? '' ) ) . '">' . self::el( 'div', 'tpic', $own || 'full' !== ( $s['show'] ?? '' ) ? self::picture( $r['image'] ?? array(), 'medium_large', $own ? null : '' ) : '' ) . ( $side ? '' : $date ) . self::el( $tag, 't', $title ) . self::el( 'div', 'x', $text ) . ( $own || 'full' !== ( $s['show'] ?? '' ) ? self::button( $r, $title ) : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		echo '</div></div>';
	}
}

class WBWAC_W_quotes extends WBWAC_Base {

	const KEY = 'quotes';

	protected function register_controls() {
		$this->open( 'items', __( 'Testimonials', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'text', __( 'What the person says', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 6 ) );
		$a( 'title', __( 'Name', 'wbw-advanced-content' ) );
		$a( 'role', __( 'Role or town', 'wbw-advanced-content' ) );
		$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'stars', __( 'Stars (0 to 5)', 'wbw-advanced-content' ), C::NUMBER, array( 'min' => 0, 'max' => 5, 'step' => 0.5, 'default' => 5, 'description' => __( '0 or empty: no stars.', 'wbw-advanced-content' ) ) );
		$a( 'logo', __( 'Logo', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'link', __( 'Link', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$one = array( 'text' => __( 'Write here what a real customer has said about you.', 'wbw-advanced-content' ), 'title' => __( 'Name', 'wbw-advanced-content' ), 'role' => __( 'Town or company', 'wbw-advanced-content' ) );
		$this->repeat( 'items', __( 'Testimonials', 'wbw-advanced-content' ), $r, array( $one, $one, $one ) );
		$this->end_controls_section();
		$this->columns();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'card' );
		$this->pick( 'lay', __( 'Layout', 'wbw-advanced-content' ), array( 'base' => __( 'Person below the text', 'wbw-advanced-content' ), 'top' => __( 'Person above the text', 'wbw-advanced-content' ), 'big' => __( 'Large text in the middle', 'wbw-advanced-content' ), 'bubble' => __( 'Speech bubble', 'wbw-advanced-content' ) ), 'base' );
		$this->yes( 'mark', __( 'Quotation marks', 'wbw-advanced-content' ) );
		$this->yes( 'even', __( 'All the same height', 'wbw-advanced-content' ) );
		$this->side( 'side', '.wbwac-quote', '--side' );
		$this->motion();
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-qb' );
		$this->text_style( 'tx', __( 'Text', 'wbw-advanced-content' ), '.wbwac-say' );
		$this->text_style( 'na', __( 'Names', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'ro', __( 'Role', 'wbw-advanced-content' ), '.wbwac-role' );
		$this->open( 's_p', __( 'Picture, stars and marks', 'wbw-advanced-content' ), true );
		$this->size( 'p_s', __( 'Size of the picture', 'wbw-advanced-content' ), '.wbwac-who', '--ps', 200 );
		$this->size( 'p_r', __( 'Round corners of the picture', 'wbw-advanced-content' ), '.wbwac-face2 img', 'border-radius', 100 );
		$this->color( 'st_c', __( 'Stars', 'wbw-advanced-content' ), '.wbwac-stars', '--star' );
		$this->size( 'st_s', __( 'Size of the stars', 'wbw-advanced-content' ), '.wbwac-stars', 'font-size', 60 );
		$this->color( 'qm_c', __( 'Quotation marks', 'wbw-advanced-content' ), '.wbwac-qm' );
		$this->end_controls_section();
	}

	protected static function stars( $n ) {
		$n = is_numeric( $n ) ? max( 0, min( 5, round( (float) $n * 2 ) / 2 ) ) : 0;
		if ( ! $n ) {
			return '';
		}
		$row = str_repeat( WBWAC_Icons::svg( 'star' ), 5 );
		return '<div class="wbwac-stars" role="img" aria-label="' . esc_attr( sprintf( /* translators: %s: number of stars */ __( '%s out of 5 stars', 'wbw-advanced-content' ), number_format_i18n( $n, floor( $n ) === $n ? 0 : 1 ) ) ) . '"><span>' . $row . '</span><span style="width:' . ( $n * 20 ) . '%">' . $row . '</span></div>';
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a testimonial on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$lay = self::one_of( $s['lay'] ?? '', array( 'base', 'top', 'big', 'bubble' ), 'base' );
		$this->start( $s, 'q-' . $lay . ( 'yes' === ( $s['even'] ?? '' ) ? ' is-even' : '' ) );
		$this->list_open( $s, count( $all ) );
		foreach ( $all as $i => $r ) {
			$name = self::plain( self::str( $r, 'title' ) );
			$link = self::anchor( $r['link'] ?? array(), 'wbwac-hl', $name );
			$pic  = self::picture( $r['image'] ?? array(), 'thumbnail', '' );
			$who  = '<figcaption class="wbwac-who">' . self::el( 'span', 'face2', $pic ) . '<span class="wbwac-wt">' . self::el( 'span', 't', $link && $name ? $link : $name ) . self::el( 'span', 'role', self::inline( self::str( $r, 'role' ) ) ) . '</span>' . self::el( 'span', 'logo', self::picture( $r['logo'] ?? array(), 'medium' ) ) . '</figcaption>';
			$who  = '' === $name && '' === $pic && '' === self::str( $r, 'role' ) && ! self::picture( $r['logo'] ?? array() ) ? '' : $who;
			$say  = ( 'yes' === ( $s['mark'] ?? '' ) ? '<span class="wbwac-qm" aria-hidden="true">“</span>' : '' ) . self::stars( $r['stars'] ?? 0 ) . '<blockquote class="wbwac-say">' . wpautop( self::inline( self::str( $r, 'text' ) ) ) . '</blockquote>';
			self::item( $r, $i, 'wbwac-quote' );
			$box = 'wbwac-qb ' . self::surface( $s['look'] ?? '' );
			echo 'bubble' === $lay ? '<figure class="wbwac-fig"><div class="' . esc_attr( $box ) . '">' . $say . '</div>' . $who . '</figure></div>' : '<figure class="wbwac-fig ' . esc_attr( $box ) . '">' . ( 'top' === $lay ? $who . $say : $say . $who ) . '</figure></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( $s, count( $all ) );
		echo '</div>';
	}
}

class WBWAC_W_team extends WBWAC_Base {

	const KEY = 'team';

	protected function register_controls() {
		$ph = array( 'url' => \Elementor\Utils::get_placeholder_image_src() );
		$this->open( 'items', __( 'People', 'wbw-advanced-content' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'image', __( 'Picture', 'wbw-advanced-content' ), C::MEDIA );
		$a( 'title', __( 'Name', 'wbw-advanced-content' ) );
		$a( 'role', __( 'Role', 'wbw-advanced-content' ) );
		$a( 'text', __( 'Text', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4 ) );
		$a( 'links', __( 'Links', 'wbw-advanced-content' ), C::TEXTAREA, array( 'rows' => 4, 'description' => __( 'One per line: mail address, phone number or web address. The icon is found automatically, for example for LinkedIn, Instagram or YouTube.', 'wbw-advanced-content' ) ) );
		$a( 'link', __( 'Page of the person', 'wbw-advanced-content' ), C::URL, array( 'placeholder' => 'https://' ) );
		$a( 'c1', __( 'Own colour', 'wbw-advanced-content' ), C::COLOR, array( 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--ac-acc: {{VALUE}};' ) ) );
		$one = array( 'image' => $ph, 'title' => __( 'Name', 'wbw-advanced-content' ), 'role' => __( 'Role', 'wbw-advanced-content' ), 'links' => 'mail@example.com' );
		$this->repeat( 'items', __( 'People', 'wbw-advanced-content' ), $r, array( $one, $one, $one ) );
		$this->pick( 'tag', __( 'Names are', 'wbw-advanced-content' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->columns();
		$this->open( 'look', __( 'Look', 'wbw-advanced-content' ) );
		$this->preset();
		$this->pick( 'lay', __( 'Layout', 'wbw-advanced-content' ), array( 'card' => __( 'Picture above', 'wbw-advanced-content' ), 'round' => __( 'Round picture', 'wbw-advanced-content' ), 'side' => __( 'Picture next to the text', 'wbw-advanced-content' ), 'over' => __( 'Text on the picture', 'wbw-advanced-content' ), 'hover' => __( 'Text on the picture, under the mouse', 'wbw-advanced-content' ) ), 'card' );
		$this->pick( 'look', __( 'Box', 'wbw-advanced-content' ), self::looks(), 'card' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape of the picture', 'wbw-advanced-content' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Square', 'wbw-advanced-content' ), '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', 'auto' => __( 'As it is', 'wbw-advanced-content' ) ), 'default' => '', 'selectors' => array( '{{WRAPPER}} .wbwac-pic' => '--ratio: {{VALUE}};' ), 'condition' => array( 'lay!' => 'round' ) ) );
		$this->pick( 'zoom', __( 'Picture under the mouse', 'wbw-advanced-content' ), array( '' => __( 'Nothing', 'wbw-advanced-content' ), 'in' => __( 'Closer', 'wbw-advanced-content' ), 'grey' => __( 'From grey to colour', 'wbw-advanced-content' ) ), 'in' );
		$this->side( 'side', '.wbwac-box', '--side' );
		$this->motion();
		$this->end_controls_section();
		$this->surface_style( 'bx', __( 'Boxes', 'wbw-advanced-content' ), '.wbwac-box' );
		$this->text_style( 'na', __( 'Names', 'wbw-advanced-content' ), '.wbwac-t' );
		$this->text_style( 'ro', __( 'Role', 'wbw-advanced-content' ), '.wbwac-role' );
		$this->text_style( 'tx', __( 'Texts', 'wbw-advanced-content' ), '.wbwac-x' );
		$this->open( 's_p', __( 'Picture and links', 'wbw-advanced-content' ), true );
		$this->size( 'p_s', __( 'Size of round pictures', 'wbw-advanced-content' ), '.wbwac-list', '--ps', 400 );
		$this->box( 'p_r', __( 'Round corners', 'wbw-advanced-content' ), '.wbwac-pic', 'border-radius' );
		$this->color( 'li_c', __( 'Links', 'wbw-advanced-content' ), '.wbwac-soc a' );
		$this->color( 'li_b', __( 'Background of the links', 'wbw-advanced-content' ), '.wbwac-soc a', 'background' );
		$this->size( 'li_s', __( 'Size of the links', 'wbw-advanced-content' ), '.wbwac-soc', 'font-size', 40 );
		$this->end_controls_section();
	}

	/** Icon, address and name for one line of the links. */
	public static function link( $l ) {
		$l = trim( $l );
		if ( is_email( $l ) ) {
			return array( 'mail', 'mailto:' . antispambot( $l ), __( 'Mail', 'wbw-advanced-content' ) );
		}
		if ( preg_match( '/^\+?[\d\s().\/-]{5,}$/', $l ) ) {
			return array( 'phone', 'tel:' . preg_replace( '/[^\d+]/', '', $l ), __( 'Phone', 'wbw-advanced-content' ) );
		}
		$url = esc_url_raw( preg_match( '#^https?://#i', $l ) ? $l : ( preg_match( '#^[\w-]+(\.[\w-]+)+([/?\#].*)?$#', $l ) ? 'https://' . $l : '' ), array( 'http', 'https' ) );
		$h   = $url ? preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) ) : '';
		if ( '' === $h ) {
			return null;
		}
		foreach ( array( 'facebook.com' => array( 'facebook', 'Facebook' ), 'instagram.com' => array( 'instagram', 'Instagram' ), 'linkedin.com' => array( 'linkedin', 'LinkedIn' ), 'twitter.com' => array( 'twitter', 'Twitter' ), 'x.com' => array( 'x', 'X' ), 'youtube.com' => array( 'youtube', 'YouTube' ), 'github.com' => array( 'github', 'GitHub' ) ) as $d => $x ) {
			if ( $h === $d || substr( $h, -strlen( $d ) - 1 ) === '.' . $d ) {
				return array( $x[0], $url, $x[1] );
			}
		}
		return array( 'globe', $url, $h );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = self::entries( array( 'src' => '' ) + $s );
		if ( ! $all ) {
			self::note( __( 'Add a person on the left.', 'wbw-advanced-content' ) );
			return;
		}
		$tag  = self::tag( $s['tag'] ?? '' );
		$lay  = self::one_of( $s['lay'] ?? '', array( 'card', 'round', 'side', 'over', 'hover' ), 'card' );
		$over = in_array( $lay, array( 'over', 'hover' ), true );
		$this->start( $s, 'wbwac-team tm-' . $lay . ' pic-' . ( $over ? 'back' : ( 'side' === $lay ? 'start' : 'top' ) ) . ' z-' . self::one_of( $s['zoom'] ?? '', array( 'in', 'grey' ), 'no' ) );
		$this->list_open( $s, count( $all ) );
		foreach ( $all as $i => $r ) {
			$name = self::plain( self::str( $r, 'title' ) );
			$link = self::anchor( $r['link'] ?? array(), 'wbwac-hl', $name );
			$pic  = self::picture( $r['image'] ?? array(), 'large', '' );
			$soc  = '';
			foreach ( array_slice( explode( "\n", self::str( $r, 'links' ) ), 0, 8 ) as $l ) {
				$x = self::link( $l );
				if ( $x ) {
					$soc .= '<li><a href="' . ( 'mail' === $x[0] ? esc_attr( $x[1] ) : esc_url( $x[1], array( 'http', 'https', 'tel' ) ) ) . '"' . ( 0 === strpos( $x[1], 'http' ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . WBWAC_Icons::svg( $x[0] ) . '<span class="wbwac-sr">' . esc_html( $x[2] . ': ' . wp_strip_all_tags( $name ) ) . '</span></a></li>';
				}
			}
			self::item( $r, $i, 'wbwac-box ' . self::surface( $over ? 'card' : ( $s['look'] ?? '' ) ) . ( $pic ? ' has-pic' : '' ) );
			echo self::el( 'div', 'pic', $pic ) . '<div class="wbwac-in2">' . self::el( $tag, 't', $link && $name ? $link : $name ) . self::el( 'div', 'role', self::inline( self::str( $r, 'role' ) ) ) . self::el( 'div', 'x', self::inline( nl2br( self::str( $r, 'text' ) ) ) ) . self::el( 'ul', 'soc', $soc ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in each part.
		}
		$this->list_close( $s, count( $all ) );
		echo '</div>';
	}
}
