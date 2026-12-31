<?php
/**
 * The widgets: interactive image, linked pictures, shop the look, labelled picture.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWII_W_image extends WBWII_Base {

	const KEY = 'image';

	protected function register_controls() {
		$this->open( 'img', __( 'Picture', 'wbw-interactive-image' ) );
		$this->add_control( 'image', array( 'label' => __( 'Picture', 'wbw-interactive-image' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ), 'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ) );
		$this->add_control( 'phone', array( 'label' => __( 'Another picture for phones', 'wbw-interactive-image' ), 'type' => C::MEDIA, 'description' => __( 'Set the places of the points for phones too, in the phone view.', 'wbw-interactive-image' ) ) );
		$this->text( 'alt', __( 'Description of the picture', 'wbw-interactive-image' ), '', array(), __( 'For people who cannot see it. Empty: from the media library.', 'wbw-interactive-image' ) );
		$this->shape_controls();
		$this->text( 'cap', __( 'Text below the picture', 'wbw-interactive-image' ) );
		$this->end_controls_section();
		$this->open( 'pts', __( 'Points', 'wbw-interactive-image' ) );
		$this->points_control( 'image', array( self::pt( __( 'First point', 'wbw-interactive-image' ), 30, 40, array( 'text' => __( 'Drag the point to its place and write something about it.', 'wbw-interactive-image' ) ) ), self::pt( __( 'Second point', 'wbw-interactive-image' ), 65, 60, array( 'text' => __( 'A point can also show a product or open a link.', 'wbw-interactive-image' ) ) ) ) );
		$this->end_controls_section();
		$this->look_controls();
		$this->act_controls();
		$this->image_style();
		$this->point_style();
		$this->tip_style();
		$this->text_style( 'cap', __( 'Text below the picture', 'wbw-interactive-image' ), '.wbwii-cap', array( 'cap!' => '' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		self::no_js();
		$this->start( $s );
		$this->stage(
			$s['image'] ?? array(),
			$s['phone'] ?? array(),
			$s,
			function () use ( $s ) {
				$this->all_points( self::points( $s ), $s );
			},
			(string) ( $s['alt'] ?? '' )
		);
		if ( '' !== trim( (string) ( $s['cap'] ?? '' ) ) ) {
			echo '<div class="wbwii-cap">' . self::inline( $s['cap'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		}
		echo '</div>';
	}
}

class WBWII_W_scenes extends WBWII_Base {

	const KEY = 'scenes';

	protected function register_controls() {
		$this->open( 'img', __( 'Pictures', 'wbw-interactive-image' ) );
		$r = new \Elementor\Repeater();
		$a = self::add( $r );
		$a( 'name', __( 'Name', 'wbw-interactive-image' ), C::TEXT, array( 'default' => __( 'My picture', 'wbw-interactive-image' ) ) );
		$a( 'image', __( 'Picture', 'wbw-interactive-image' ), C::MEDIA, array( 'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ) );
		$a( 'phone', __( 'Another picture for phones', 'wbw-interactive-image' ), C::MEDIA );
		$a( 'alt', __( 'Description of the picture', 'wbw-interactive-image' ), C::TEXT, array( 'description' => __( 'For people who cannot see it. Empty: from the media library.', 'wbw-interactive-image' ) ) );
		$this->add_control( 'scenes', array( 'label' => __( 'Pictures', 'wbw-interactive-image' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => array( array( 'name' => __( 'Living room', 'wbw-interactive-image' ) ), array( 'name' => __( 'Kitchen', 'wbw-interactive-image' ) ) ), 'title_field' => '{{{ elementor.helpers.sanitize( name ) }}}' ) );
		$this->shape_controls();
		$this->num( 'ed', __( 'Show in the editor: picture number', 'wbw-interactive-image' ), 1, 1, 30, array(), __( 'Only while you design, so that you can place its points.', 'wbw-interactive-image' ) );
		$this->end_controls_section();
		$this->open( 'pts', __( 'Points', 'wbw-interactive-image' ) );
		$this->points_control( 'scenes', array( self::pt( __( 'To the kitchen', 'wbw-interactive-image' ), 75, 55, array( 'scene' => 1, 'act' => 'scene', 'to' => 2 ) ), self::pt( __( 'Back to the living room', 'wbw-interactive-image' ), 25, 55, array( 'scene' => 2, 'act' => 'scene', 'to' => 1 ) ) ) );
		$this->end_controls_section();
		$this->open( 'nav', __( 'Choice of the picture', 'wbw-interactive-image' ) );
		$this->pick( 'nav', __( 'Shown as', 'wbw-interactive-image' ), array( 'names' => __( 'Names', 'wbw-interactive-image' ), 'thumbs' => __( 'Small pictures', 'wbw-interactive-image' ), 'dots' => __( 'Dots', 'wbw-interactive-image' ), '' => __( 'Nothing, only points lead on', 'wbw-interactive-image' ) ), 'names' );
		$this->pick( 'nav_at', __( 'Place', 'wbw-interactive-image' ), array( 'top' => __( 'Above the picture', 'wbw-interactive-image' ), 'bottom' => __( 'Below the picture', 'wbw-interactive-image' ), 'in' => __( 'On the picture', 'wbw-interactive-image' ) ), 'top', array( 'nav!' => '' ) );
		$this->yes( 'arrows', __( 'Arrows on the picture', 'wbw-interactive-image' ), '' );
		$this->pick( 'fade', __( 'Change', 'wbw-interactive-image' ), array( 'fade' => __( 'Fade', 'wbw-interactive-image' ), 'zoom' => __( 'Zoom in', 'wbw-interactive-image' ), 'slide' => __( 'Slide', 'wbw-interactive-image' ), 'no' => __( 'At once', 'wbw-interactive-image' ) ), 'fade' );
		$this->text( 'nav_name', __( 'Name for screen readers', 'wbw-interactive-image' ), __( 'Pictures', 'wbw-interactive-image' ) );
		$this->end_controls_section();
		$this->look_controls( 'icon' );
		$this->act_controls();
		$this->image_style();
		$this->point_style();
		$this->tip_style();
		$this->open( 's_nav', __( 'Choice of the picture', 'wbw-interactive-image' ), true, array( 'nav!' => '' ) );
		$this->side( 'n_side', '.wbwii-nav', '--ii-navside' );
		$this->typo( 'n_t', '.wbwii-nav button' );
		$this->color( 'n_c', __( 'Text', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navink' );
		$this->color( 'n_b', __( 'Background', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navbg' );
		$this->color( 'n_oc', __( 'Chosen: text', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navonink' );
		$this->color( 'n_ob', __( 'Chosen: background', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navon' );
		$this->size( 'n_w', __( 'Width of the small pictures', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navw', 240, array( 'nav' => 'thumbs' ) );
		$this->size( 'n_gap', __( 'Distance from the picture', 'wbw-interactive-image' ), '.wbwii-nav', '--ii-navgap', 60 );
		$this->end_controls_section();
	}

	private function nav( $all, $s, $now ) {
		$look = $s['nav'] ?? '';
		if ( ! in_array( $look, array( 'names', 'thumbs', 'dots' ), true ) || count( $all ) < 2 ) {
			return;
		}
		echo '<div class="wbwii-nav is-' . esc_attr( $look ) . '" role="tablist" aria-label="' . esc_attr( $s['nav_name'] ?? '' ) . '">';
		foreach ( $all as $i => $x ) {
			$name = '' === trim( (string) ( $x['name'] ?? '' ) ) ? sprintf( /* translators: %d: number */ __( 'Picture %d', 'wbw-interactive-image' ), $i + 1 ) : wp_strip_all_tags( $x['name'] );
			$id   = 'wbwii-' . $this->get_id() . '-s' . $i;
			echo '<button type="button" role="tab" id="' . esc_attr( $id ) . 't" aria-controls="' . esc_attr( $id ) . '" aria-selected="' . ( $i === $now ? 'true' : 'false' ) . '"' . ( $i === $now ? '' : ' tabindex="-1"' ) . ' data-scene="' . (int) $i . '">';
			if ( 'thumbs' === $look ) {
				echo self::picture( $x['image'] ?? array(), 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			}
			echo '<span' . ( 'dots' === $look ? ' class="wbwii-sr"' : '' ) . '>' . esc_html( $name ) . '</span></button>';
		}
		echo '</div>';
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$all = array_values( is_array( $s['scenes'] ?? null ) ? $s['scenes'] : array() );
		if ( ! $all ) {
			self::note( __( 'Add a picture.', 'wbw-interactive-image' ) );
			return;
		}
		$now = self::editing() ? max( 0, min( count( $all ) - 1, (int) ( $s['ed'] ?? 1 ) - 1 ) ) : 0;
		$at  = in_array( $s['nav_at'] ?? '', array( 'bottom', 'in' ), true ) ? $s['nav_at'] : 'top';
		$ch  = in_array( $s['fade'] ?? '', array( 'zoom', 'slide', 'no' ), true ) ? $s['fade'] : 'fade';
		$tab = '' !== ( $s['nav'] ?? '' ) && count( $all ) > 1;
		self::no_js();
		$this->start( $s, 'wbwii-scenes ch-' . $ch . ' nav-' . $at );
		if ( 'top' === $at ) {
			$this->nav( $all, $s, $now );
		}
		echo '<div class="wbwii-show">';
		foreach ( $all as $i => $x ) {
			$id   = 'wbwii-' . $this->get_id() . '-s' . $i;
			$name = wp_strip_all_tags( (string) ( $x['name'] ?? '' ) );
			echo '<div class="wbwii-scene" id="' . esc_attr( $id ) . '"' . ( $tab ? ' role="tabpanel" aria-labelledby="' . esc_attr( $id ) . 't"' : ' role="group" aria-label="' . esc_attr( $name ) . '"' ) . ' data-pic="' . (int) $i . '"' . ( $i === $now ? '' : ' hidden' ) . ' tabindex="-1">';
			$this->stage(
				$x['image'] ?? array(),
				$x['phone'] ?? array(),
				$s,
				function () use ( $s, $i ) {
					$this->all_points(
						self::points(
							$s,
							static function ( $p ) use ( $i ) {
								return (int) ( $p['scene'] ?? 1 ) === $i + 1;
							}
						),
						$s
					);
				},
				(string) ( $x['alt'] ?? '' )
			);
			echo '</div>';
		}
		if ( 'yes' === ( $s['arrows'] ?? '' ) && count( $all ) > 1 ) {
			echo '<button type="button" class="wbwii-arrow is-prev" data-step="-1" aria-label="' . esc_attr__( 'Previous picture', 'wbw-interactive-image' ) . '">' . WBWII_Icons::svg( 'chevron-left' ) . '</button><button type="button" class="wbwii-arrow is-next" data-step="1" aria-label="' . esc_attr__( 'Next picture', 'wbw-interactive-image' ) . '">' . WBWII_Icons::svg( 'chevron-right' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( 'in' === $at ) {
			$this->nav( $all, $s, $now );
		}
		echo '</div>';
		if ( 'bottom' === $at ) {
			$this->nav( $all, $s, $now );
		}
		echo '</div>';
	}
}

class WBWII_W_look extends WBWII_Base {

	const KEY = 'look';

	protected function register_controls() {
		$this->open( 'img', __( 'Picture', 'wbw-interactive-image' ) );
		$this->add_control( 'image', array( 'label' => __( 'Picture', 'wbw-interactive-image' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ), 'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ) );
		$this->add_control( 'phone', array( 'label' => __( 'Another picture for phones', 'wbw-interactive-image' ), 'type' => C::MEDIA ) );
		$this->text( 'alt', __( 'Description of the picture', 'wbw-interactive-image' ), '', array(), __( 'For people who cannot see it. Empty: from the media library.', 'wbw-interactive-image' ) );
		$this->shape_controls();
		$this->end_controls_section();
		$this->open( 'pts', __( 'Products', 'wbw-interactive-image' ) );
		$this->points_control( 'look', array( self::pt( __( 'First product', 'wbw-interactive-image' ), 30, 45, array( 'price' => '$49' ) ), self::pt( __( 'Second product', 'wbw-interactive-image' ), 65, 65, array( 'price' => '$25' ) ) ) );
		$this->end_controls_section();
		$this->open( 'list', __( 'List', 'wbw-interactive-image' ) );
		$this->text( 'head', __( 'Title', 'wbw-interactive-image' ), __( 'In this picture', 'wbw-interactive-image' ) );
		$this->pick( 'tag', __( 'HTML tag of the title', 'wbw-interactive-image' ), self::tags(), 'h2' );
		$this->pick( 'place', __( 'Place', 'wbw-interactive-image' ), array( 'right' => __( 'Right of the picture', 'wbw-interactive-image' ), 'left' => __( 'Left of the picture', 'wbw-interactive-image' ), 'below' => __( 'Below the picture', 'wbw-interactive-image' ) ), 'right' );
		$this->yes( 'l_img', __( 'Small pictures', 'wbw-interactive-image' ) );
		$this->yes( 'l_num', __( 'Numbers', 'wbw-interactive-image' ), '' );
		$this->yes( 'l_text', __( 'Texts', 'wbw-interactive-image' ), '' );
		$this->yes( 'l_btn', __( 'Buttons', 'wbw-interactive-image' ) );
		$this->yes( 'all', __( 'One button for all products', 'wbw-interactive-image' ), 'yes', array(), __( 'For WooCommerce products that need no choice, such as a size. It also shows the sum.', 'wbw-interactive-image' ) );
		$this->text( 'all_t', __( 'Text of this button', 'wbw-interactive-image' ), __( 'Add all to the cart', 'wbw-interactive-image' ), array( 'all' => 'yes' ) );
		$this->text( 'all_s', __( 'Word before the sum', 'wbw-interactive-image' ), __( 'Together', 'wbw-interactive-image' ), array( 'all' => 'yes' ) );
		$this->end_controls_section();
		$this->look_controls( 'number', '' );
		$this->act_controls();
		$this->image_style();
		$this->point_style();
		$this->tip_style();
		$this->open( 's_list', __( 'List', 'wbw-interactive-image' ), true );
		$this->size( 'l_w', __( 'Width of the list', 'wbw-interactive-image' ), '.wbwii-look', '--ii-lw', 700, array( 'place!' => 'below' ), array( 'px', '%' ) );
		$this->size( 'l_gap', __( 'Distance from the picture', 'wbw-interactive-image' ), '.wbwii-look', '--ii-lgap', 100 );
		$this->size( 'l_row', __( 'Space between the rows', 'wbw-interactive-image' ), '.wbwii-look', '--ii-lrow', 60 );
		$this->size( 'l_iw', __( 'Width of the small pictures', 'wbw-interactive-image' ), '.wbwii-look', '--ii-liw', 200 );
		$this->color( 'l_line', __( 'Lines', 'wbw-interactive-image' ), '.wbwii-look', '--ii-line' );
		$this->color( 'l_on', __( 'Background of the chosen row', 'wbw-interactive-image' ), '.wbwii-look', '--ii-lon' );
		$this->end_controls_section();
		$this->text_style( 'l_head', __( 'Title of the list', 'wbw-interactive-image' ), '.wbwii-lhead' );
		$this->text_style( 'l_title', __( 'Names in the list', 'wbw-interactive-image' ), '.wbwii-list .wbwii-title|.wbwii-list .wbwii-title a' );
		$this->text_style( 'l_price', __( 'Prices in the list', 'wbw-interactive-image' ), '.wbwii-list .wbwii-price' );
		$this->button_style( 'l_b', __( 'Buttons in the list', 'wbw-interactive-image' ), '.wbwii-list .wbwii-btn' );
		$this->button_style( 'l_all', __( 'Button for all', 'wbw-interactive-image' ), '.wbwii-all .wbwii-btn' );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$list = self::points( $s );
		$at   = in_array( $s['place'] ?? '', array( 'left', 'below' ), true ) ? $s['place'] : 'right';
		self::no_js();
		$this->start( $s, 'wbwii-look at-' . $at );
		$this->stage(
			$s['image'] ?? array(),
			$s['phone'] ?? array(),
			$s,
			function () use ( $s, $list ) {
				$this->all_points( $list, $s );
			},
			(string) ( $s['alt'] ?? '' )
		);
		if ( ! $list ) {
			echo '</div>';
			return;
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where the parts are made.
		echo '<div class="wbwii-side">';
		if ( '' !== trim( (string) ( $s['head'] ?? '' ) ) ) {
			$tag = isset( self::tags()[ $s['tag'] ?? '' ] ) ? $s['tag'] : 'h2';
			echo '<' . $tag . ' class="wbwii-lhead">' . self::inline( $s['head'] ) . '</' . $tag . '>';
		}
		echo '<ul class="wbwii-list">';
		$n   = 0;
		$sum = 0;
		$ids = array();
		foreach ( $list as $i => $p ) {
			$d = self::data( $p );
			++$n;
			if ( $d['product'] && '' !== $d['product']['cart'] ) {
				$sum  += $d['product']['sum'];
				$ids[] = $d['product']['id'];
			}
			$name = '' === $d['title'] ? sprintf( /* translators: %d: number */ __( 'Point %d', 'wbw-interactive-image' ), $n ) : self::plain( $d['title'] );
			$pic  = 'yes' === ( $s['l_img'] ?? '' ) ? self::picture( $d['image'], 'thumbnail' ) : '';
			echo '<li data-row="' . (int) $i . '">' . ( 'yes' === ( $s['l_num'] ?? '' ) ? '<span class="wbwii-num">' . (int) $n . '</span>' : '' ) . ( $pic ? '<div class="wbwii-lpic">' . $pic . '</div>' : '' );
			echo '<div class="wbwii-ltext"><div class="wbwii-title">' . ( '' === $d['link']['url'] ? $name : self::anchor( $d['link'], '', $name ) ) . '</div>';
			echo '' === $d['price'] ? '' : '<div class="wbwii-price">' . $d['price'] . '</div>';
			echo 'yes' === ( $s['l_text'] ?? '' ) && '' !== $d['text'] ? '<div class="wbwii-text">' . nl2br( self::inline( $d['text'] ) ) . '</div>' : '';
			echo '</div>' . ( 'yes' === ( $s['l_btn'] ?? '' ) ? self::button( $d ) : '' ) . '</li>';
		}
		echo '</ul>';
		if ( 'yes' === ( $s['all'] ?? '' ) && count( $ids ) > 1 && '' !== trim( (string) ( $s['all_t'] ?? '' ) ) ) {
			echo '<div class="wbwii-all"><div class="wbwii-sum">' . esc_html( $s['all_s'] ?? '' ) . ' <strong>' . wp_kses_post( WBWII_Products::money( $sum ) ) . '</strong>' . ( count( $ids ) < $n ? ' <small>' . esc_html( sprintf( /* translators: 1: number of products, 2: number of all products */ __( '%1$d of %2$d products', 'wbw-interactive-image' ), count( $ids ), $n ) ) . '</small>' : '' ) . '</div><button type="button" class="wbwii-btn" data-addall="' . esc_attr( implode( ',', $ids ) ) . '"><span data-t>' . self::plain( $s['all_t'] ) . '</span></button></div>';
		}
		echo '<p class="wbwii-say" role="status" data-say></p></div></div>';
		// phpcs:enable
	}
}

class WBWII_W_notes extends WBWII_Base {

	const KEY = 'notes';

	protected function register_controls() {
		$this->open( 'img', __( 'Picture', 'wbw-interactive-image' ) );
		$this->add_control( 'image', array( 'label' => __( 'Picture', 'wbw-interactive-image' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ), 'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ) );
		$this->text( 'alt', __( 'Description of the picture', 'wbw-interactive-image' ), '', array(), __( 'For people who cannot see it. Empty: from the media library.', 'wbw-interactive-image' ) );
		$this->shape_controls();
		$this->end_controls_section();
		$this->open( 'pts', __( 'Labels', 'wbw-interactive-image' ) );
		$this->points_control( 'notes', array( self::pt( __( 'First part', 'wbw-interactive-image' ), 30, 30, array( 'text' => __( 'What it is good for', 'wbw-interactive-image' ) ) ), self::pt( __( 'Second part', 'wbw-interactive-image' ), 70, 45, array( 'text' => __( 'What it is made of', 'wbw-interactive-image' ) ) ), self::pt( __( 'Third part', 'wbw-interactive-image' ), 35, 70 ) ) );
		$this->end_controls_section();
		$this->open( 'look', __( 'Look', 'wbw-interactive-image' ) );
		$this->preset();
		$this->pick( 'line', __( 'Line', 'wbw-interactive-image' ), array( 'solid' => __( 'Straight', 'wbw-interactive-image' ), 'dash' => __( 'Dashed', 'wbw-interactive-image' ), 'bend' => __( 'With a corner', 'wbw-interactive-image' ), 'none' => __( 'None, only numbers', 'wbw-interactive-image' ) ), 'solid' );
		$this->yes( 'num', __( 'Numbers also on computers', 'wbw-interactive-image' ), '', array( 'line!' => 'none' ), __( 'Phones always show numbers, because the labels stand below the picture there.', 'wbw-interactive-image' ) );
		$this->pick( 'nlook', __( 'Labels', 'wbw-interactive-image' ), array( 'plain' => __( 'Text only', 'wbw-interactive-image' ), 'card' => __( 'Cards', 'wbw-interactive-image' ) ), 'plain' );
		$this->pick( 'enter', __( 'When the picture comes into view', 'wbw-interactive-image' ), array( '' => __( 'Everything is there at once', 'wbw-interactive-image' ), 'pop' => __( 'Points pop up one after another', 'wbw-interactive-image' ), 'fade' => __( 'Points fade in one after another', 'wbw-interactive-image' ) ) );
		$this->pick( 'tag', __( 'HTML tag of the names', 'wbw-interactive-image' ), self::tags(), 'h3' );
		$this->end_controls_section();
		$this->image_style();
		$this->open( 's_note', __( 'Points and lines', 'wbw-interactive-image' ), true );
		$this->size( 'p_s', __( 'Size of the points', 'wbw-interactive-image' ), '.wbwii-pts', '--ii-size', 60 );
		$this->color( 'p_c', __( 'Points', 'wbw-interactive-image' ), '.wbwii', '--ii-acc' );
		$this->color( 'p_n', __( 'Numbers', 'wbw-interactive-image' ), '.wbwii', '--ii-on' );
		$this->color( 'l_c', __( 'Lines', 'wbw-interactive-image' ), '.wbwii', '--ii-line' );
		$this->size( 'l_s', __( 'Thickness of the lines', 'wbw-interactive-image' ), '.wbwii', '--ii-lines', 8 );
		$this->size( 'col', __( 'Width of the labels', 'wbw-interactive-image' ), '.wbwii-notes', '--ii-col', 420, array(), array( 'px', '%' ) );
		$this->size( 'col_g', __( 'Distance from the picture', 'wbw-interactive-image' ), '.wbwii-notes', '--ii-colgap', 140 );
		$this->end_controls_section();
		$this->text_style( 'title', __( 'Names', 'wbw-interactive-image' ), '.wbwii-title' );
		$this->text_style( 'text', __( 'Texts', 'wbw-interactive-image' ), '.wbwii-text' );
		$this->open( 's_card', __( 'Cards', 'wbw-interactive-image' ), true, array( 'nlook' => 'card' ) );
		$this->color( 'k_b', __( 'Background', 'wbw-interactive-image' ), '.wbwii-notes', '--ii-bg' );
		$this->box( 'k_p', __( 'Space inside', 'wbw-interactive-image' ), '.wbwii-lab' );
		$this->size( 'k_r', __( 'Round corners', 'wbw-interactive-image' ), '.wbwii-notes', '--ii-r', 40 );
		$this->border( 'k_o', '.wbwii-lab' );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$cols = array( 'l' => array(), 'r' => array() );
		$list = self::points( $s );
		$n    = 0;
		foreach ( $list as $i => $p ) {
			$x              = (float) ( $p['x']['size'] ?? 50 );
			$c              = in_array( $p['col'] ?? '', array( 'l', 'r' ), true ) ? $p['col'] : ( $x < 50 ? 'l' : 'r' );
			$cols[ $c ][ $i ] = array( 'n' => ++$n, 'y' => (float) ( $p['y']['size'] ?? 50 ) );
		}
		$line = in_array( $s['line'] ?? '', array( 'dash', 'bend', 'none' ), true ) ? $s['line'] : 'solid';
		$this->start( $s, 'wbwii-notes line-' . $line . ( 'yes' === ( $s['num'] ?? '' ) || 'none' === $line ? ' has-num' : '' ) . ' note-' . ( 'card' === ( $s['nlook'] ?? '' ) ? 'card' : 'plain' ) . ( $cols['l'] ? '' : ' no-l' ) . ( $cols['r'] ? '' : ' no-r' ) );
		$tag = isset( self::tags()[ $s['tag'] ?? '' ] ) ? $s['tag'] : 'h3';
		echo '<div class="wbwii-frame">';
		$this->stage(
			$s['image'] ?? array(),
			array(),
			$s,
			static function () use ( $list ) {
				$n = 0;
				foreach ( $list as $i => $p ) {
					echo '<div class="wbwii-pt s-note elementor-repeater-item-' . esc_attr( $p['_id'] ?? '' ) . ( in_array( $p['hide'] ?? '', array( 'm', 'd' ), true ) ? ' hide-' . esc_attr( $p['hide'] ) : '' ) . '" data-i="' . (int) $i . '" style="--n:' . (int) ++$n . '"><span class="wbwii-dot" aria-hidden="true"><b>' . (int) $n . '</b></span></div>';
				}
			},
			(string) ( $s['alt'] ?? '' )
		);
		foreach ( $cols as $c => $notes ) {
			if ( ! $notes ) {
				continue;
			}
			uasort( $notes, static function ( $a, $b ) { // From top to bottom, so that lines do not cross.
				return $a['y'] <=> $b['y'];
			} );
			echo '<ul class="wbwii-col is-' . esc_attr( $c ) . '">';
			foreach ( $notes as $i => $v ) {
				$d = self::data( $list[ $i ] );
				$t = self::plain( '' === $d['title'] ? sprintf( /* translators: %d: number */ __( 'Part %d', 'wbw-interactive-image' ), $v['n'] ) : $d['title'] );
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where the parts are made.
				echo '<li class="wbwii-lab elementor-repeater-item-' . esc_attr( $list[ $i ]['_id'] ?? '' ) . ( in_array( $list[ $i ]['hide'] ?? '', array( 'm', 'd' ), true ) ? ' hide-' . esc_attr( $list[ $i ]['hide'] ) : '' ) . '" data-row="' . (int) $i . '" style="order:' . (int) $v['n'] . '"><span class="wbwii-num" aria-hidden="true">' . (int) $v['n'] . '</span><div><' . $tag . ' class="wbwii-title">' . ( '' === $d['link']['url'] ? $t : self::anchor( $d['link'], '', $t ) ) . '</' . $tag . '>' . ( '' === $d['text'] ? '' : '<div class="wbwii-text">' . nl2br( self::inline( $d['text'] ) ) . '</div>' ) . '</div></li>';
				// phpcs:enable
			}
			echo '</ul>';
		}
		echo '<svg class="wbwii-lines" aria-hidden="true"></svg></div></div>';
	}
}
