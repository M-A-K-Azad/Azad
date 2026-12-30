<?php
/**
 * The parts of one product. They show the product of the page, of the card, or a chosen one.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

/** A widget that prints one part. The child class says which one in part(). */
abstract class WBWEW_One extends WBWEW_Widget {

	abstract protected function part( $p, $s );

	/** What the person who designs reads when the product does not have this part. */
	protected function missing() {
		return __( 'This product has nothing to show here, so visitors do not see this widget.', 'wbw-woocommerce-widgets' );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->the_product( $s );
		if ( ! $p ) {
			return;
		}
		$html = WBWEW_Data::with(
			$p,
			function ( $p ) use ( $s ) {
				return (string) $this->part( $p, $s );
			}
		);
		if ( '' === trim( $html ) ) {
			self::note( $this->missing() );
			return;
		}
		echo '<div class="wbwew wbwew-one w-' . esc_attr( static::KEY ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the parts.
	}

	/** First section with the choice of the product. */
	protected function begin() {
		$this->open( 'c', WBWEW_Options::widget( static::KEY )[0] );
		$this->product_control();
	}
}

class WBWEW_W_image extends WBWEW_One {
	const KEY = 'image';
	protected function register_controls() {
		$this->begin();
		$sizes = array( 'woocommerce_single' => __( 'Like the product page', 'wbw-woocommerce-widgets' ), 'woocommerce_thumbnail' => __( 'Like the shop', 'wbw-woocommerce-widgets' ), 'full' => __( 'Full size', 'wbw-woocommerce-widgets' ) );
		foreach ( get_intermediate_image_sizes() as $i ) {
			$sizes += array( $i => $i );
		}
		$this->pick( 'file', __( 'File size', 'wbw-woocommerce-widgets' ), $sizes, 'woocommerce_single' );
		$this->yes( 'link', __( 'Link to the product', 'wbw-woocommerce-widgets' ), '' );
		$this->pick( 'hover', __( 'Under the mouse', 'wbw-woocommerce-widgets' ), array( '' => __( 'Nothing', 'wbw-woocommerce-widgets' ), 'zoom' => __( 'Larger', 'wbw-woocommerce-widgets' ), 'second' => __( 'Second picture', 'wbw-woocommerce-widgets' ) ), '' );
		$this->badge_controls( 'badges', array() );
		$this->end_controls_section();
		$this->open( 's', __( 'Picture', 'wbw-woocommerce-widgets' ), true );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( '' => __( 'As it is', 'wbw-woocommerce-widgets' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '2/3' => '2:3', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9' ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-ratio: {{VALUE}};' ) ) );
		$this->add_control( 'fit', array( 'label' => __( 'Picture', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( 'cover' => __( 'Fills the area', 'wbw-woocommerce-widgets' ), 'contain' => __( 'Is shown completely', 'wbw-woocommerce-widgets' ) ), 'default' => 'cover', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-fit: {{VALUE}};' ) ) );
		$this->border( 'o', '.wbwew-pic' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-pic', 'border-radius', 100 );
		$this->shadow( 'sh', '.wbwew-pic' );
		$this->end_controls_section();
		$this->badge_style();
	}
	protected function part( $p, $s ) {
		return '<div class="wbwew-top' . ( 'zoom' === $s['hover'] ? ' h-zoom' : '' ) . '">' . WBWEW_Parts::image( $p, $s['file'], 'second' === $s['hover'], 'yes' === $s['link'] ) . WBWEW_Parts::badges( $p, array( 'which' => $s['badges'], 'sale' => $s['badge_sale'], 'days' => $s['badge_days'], 'few' => $s['badge_few'], 'own' => $s['badge_own'], 'shape' => $s['badge_shape'] ), 'is-over' ) . '</div>';
	}
}

class WBWEW_W_gallery extends WBWEW_One {
	const KEY = 'gallery';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'look', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'below' => __( 'Small pictures below', 'wbw-woocommerce-widgets' ), 'side' => __( 'Small pictures at the side', 'wbw-woocommerce-widgets' ), 'dots' => __( 'Dots', 'wbw-woocommerce-widgets' ), 'grid' => __( 'All pictures as a grid', 'wbw-woocommerce-widgets' ) ), 'below' );
		$this->yes( 'arrows', __( 'Arrows', 'wbw-woocommerce-widgets' ), 'yes', array( 'look!' => 'grid' ) );
		$this->yes( 'zoom', __( 'Larger under the mouse', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'large', __( 'A click opens the large picture', 'wbw-woocommerce-widgets' ) );
		$this->num( 'cols', __( 'Small pictures side by side', 'wbw-woocommerce-widgets' ), 5, 2, 10, array( 'look' => 'below' ) );
		$this->badge_controls( 'badges', array( 'sale', 'out' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Pictures', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Default', 'wbw-woocommerce-widgets' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', '3/2' => '3:2' ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-ratio: {{VALUE}};' ) ) );
		$this->add_control( 'fit', array( 'label' => __( 'Picture', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( 'cover' => __( 'Fills the area', 'wbw-woocommerce-widgets' ), 'contain' => __( 'Is shown completely', 'wbw-woocommerce-widgets' ) ), 'default' => 'cover', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-fit: {{VALUE}};' ) ) );
		$this->color( 'b', __( 'Background', 'wbw-woocommerce-widgets' ), '.wbwew-gpic', 'background' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-gpic|.wbwew-gthumbs button', 'border-radius', 60 );
		$this->size( 'gap', __( 'Space between', 'wbw-woocommerce-widgets' ), '', '--wbwew-gap', 60 );
		$this->end_controls_section();
		$this->badge_style();
	}
	protected function part( $p, $s ) {
		$ids = array_values( array_unique( array_filter( array_merge( array( (int) $p->get_image_id() ), $p->get_gallery_image_ids() ) ) ) );
		$big = '';
		$min = '';
		$n   = 0;
		foreach ( $ids as $id ) {
			$full = wp_get_attachment_image_src( $id, 'full' );
			if ( ! $full ) {
				continue;
			}
			$alt = trim( wp_strip_all_tags( get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
			$alt = $alt ? $alt : wp_strip_all_tags( $p->get_name() );
			$img = wp_get_attachment_image( $id, 'woocommerce_single', false, array( 'class' => 'wbwew-img', 'loading' => $n ? 'lazy' : 'eager', 'alt' => $alt ) );
			$big .= '<li data-id="' . $id . '">' . ( 'yes' === $s['large'] ? '<a class="wbwew-gpic" href="' . esc_url( $full[0] ) . '" data-w="' . (int) $full[1] . '" data-h="' . (int) $full[2] . '">' . $img . '</a>' : '<span class="wbwew-gpic" data-full="' . esc_url( $full[0] ) . '">' . $img . '</span>' ) . '</li>';
			/* translators: %d: number of the picture */
			$min .= '<li><button type="button" aria-label="' . esc_attr( sprintf( __( 'Picture %d', 'wbw-woocommerce-widgets' ), $n + 1 ) ) . '"' . ( $n ? '' : ' aria-current="true"' ) . '>' . ( 'dots' === $s['look'] ? '' : wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ) ) . '</button></li>';
			++$n;
		}
		if ( ! $n ) {
			$big = '<li><span class="wbwew-gpic">' . wc_placeholder_img( 'woocommerce_single', array( 'class' => 'wbwew-img' ) ) . '</span></li>';
		}
		$grid = 'grid' === $s['look'];
		return '<div class="wbwew-gal g-' . esc_attr( $s['look'] ) . ( 'yes' === $s['zoom'] ? ' is-zoom' : '' ) . '" data-gallery="' . (int) $p->get_id() . '" style="--wbwew-thumbs:' . max( 2, (int) $s['cols'] ) . '"><div class="wbwew-gmain">'
			. WBWEW_Parts::badges( $p, array( 'which' => $s['badges'], 'sale' => $s['badge_sale'], 'days' => $s['badge_days'], 'few' => $s['badge_few'], 'own' => $s['badge_own'], 'shape' => $s['badge_shape'] ), 'is-over' )
			. '<ul class="wbwew-gbig"' . ( $grid || $n < 2 ? '' : ' tabindex="0" aria-label="' . esc_attr__( 'Pictures of the product', 'wbw-woocommerce-widgets' ) . '"' ) . '>' . $big . '</ul>'
			. ( ! $grid && $n > 1 && 'yes' === $s['arrows'] ? '<button type="button" class="wbwew-arrow is-prev" aria-label="' . esc_attr__( 'Picture before', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'prev' ) . '</button><button type="button" class="wbwew-arrow is-next" aria-label="' . esc_attr__( 'Next picture', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'next' ) . '</button>' : '' )
			. '</div>' . ( ! $grid && $n > 1 ? '<ul class="wbwew-gthumbs">' . $min . '</ul>' : '' ) . '</div>';
	}
}

class WBWEW_W_title extends WBWEW_One {
	const KEY = 'title';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'tag', __( 'HTML tag', 'wbw-woocommerce-widgets' ), self::tags(), 'h1', array(), __( 'H1 for a product page, H3 for a card.', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'link', __( 'Link to the product', 'wbw-woocommerce-widgets' ), '' );
		$this->end_controls_section();
		$this->open( 's', __( 'Name', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-title' );
		$this->color( 'c', __( 'Colour', 'wbw-woocommerce-widgets' ), '.wbwew-title|.wbwew-title a' );
		$this->color( 'h', __( 'Colour under the mouse', 'wbw-woocommerce-widgets' ), '.wbwew-title a:hover', 'color', array( 'link' => 'yes' ) );
		$this->typo( 't', '.wbwew-title' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		return WBWEW_Parts::title( $p, $s['tag'], 'yes' === $s['link'] );
	}
}

class WBWEW_W_price extends WBWEW_One {
	const KEY = 'price';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'save', __( 'Show what is saved', 'wbw-woocommerce-widgets' ), array( '' => __( 'No', 'wbw-woocommerce-widgets' ), 'percent' => __( 'In percent', 'wbw-woocommerce-widgets' ), 'amount' => __( 'As amount', 'wbw-woocommerce-widgets' ) ), 'percent' );
		$this->end_controls_section();
		$this->open( 's', __( 'Price', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-price' );
		$this->color( 'c', __( 'Price', 'wbw-woocommerce-widgets' ), '.wbwew-price' );
		$this->typo( 't', '.wbwew-price' );
		$this->color( 'sale', __( 'Sale price', 'wbw-woocommerce-widgets' ), '.wbwew-price ins' );
		$this->color( 'old', __( 'Old price', 'wbw-woocommerce-widgets' ), '.wbwew-price del' );
		$this->color( 'save_c', __( 'What is saved', 'wbw-woocommerce-widgets' ), '.wbwew-save' );
		$this->color( 'save_b', __( 'Background of what is saved', 'wbw-woocommerce-widgets' ), '.wbwew-save', 'background' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		return WBWEW_Parts::price( $p, $s['save'] );
	}
}

class WBWEW_W_rating extends WBWEW_One {
	const KEY = 'rating';
	protected function register_controls() {
		$this->begin();
		$this->yes( 'num', __( 'Number of reviews', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'link', __( 'Link to the reviews', 'wbw-woocommerce-widgets' ), 'yes', array( 'num' => 'yes' ) );
		$this->text( 'none', __( 'Text without reviews', 'wbw-woocommerce-widgets' ), '', array(), __( 'Empty: nothing is shown.', 'wbw-woocommerce-widgets' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Rating', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-rating', 'justify-content' );
		$this->color( 'star', __( 'Stars', 'wbw-woocommerce-widgets' ), '', '--wbwew-star' );
		$this->size( 'size', __( 'Size of the stars', 'wbw-woocommerce-widgets' ), '.wbwew-stars', 'font-size', 60 );
		$this->color( 'c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-rating|.wbwew-rating a' );
		$this->typo( 't', '.wbwew-rating' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		return WBWEW_Parts::rating( $p, 'yes' === $s['num'], 'yes' === $s['link'], $s['none'] );
	}
}

class WBWEW_W_desc extends WBWEW_One {
	const KEY = 'desc';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'which', __( 'Text', 'wbw-woocommerce-widgets' ), array( 'short' => __( 'Short description', 'wbw-woocommerce-widgets' ), 'long' => __( 'Long description', 'wbw-woocommerce-widgets' ) ), 'short' );
		$this->num( 'words', __( 'Cut after … words', 'wbw-woocommerce-widgets' ), '', 0, 1000, array(), __( 'Empty: the whole text with its formatting.', 'wbw-woocommerce-widgets' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Text', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-text' );
		$this->color( 'c', __( 'Colour', 'wbw-woocommerce-widgets' ), '.wbwew-text' );
		$this->typo( 't', '.wbwew-text' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		if ( (int) $s['words'] > 0 ) {
			$t = 'long' === $s['which'] ? $p->get_description() : $p->get_short_description();
			$t = trim( wp_strip_all_tags( strip_shortcodes( $t ) ) );
			return '' === $t ? '' : '<div class="wbwew-text"><p>' . esc_html( wp_trim_words( $t, (int) $s['words'] ) ) . '</p></div>';
		}
		if ( 'long' === $s['which'] ) {
			$t = self::content();
		} else {
			$t = apply_filters( 'woocommerce_short_description', get_post_field( 'post_excerpt', $p->get_id() ) );
		}
		return '' === trim( $t ) ? '' : '<div class="wbwew-text">' . $t . '</div>';
	}
	/** The description, also when it was made with Elementor or blocks. */
	public static function content() {
		static $deep = 0;
		if ( $deep ) {
			return '';
		}
		++$deep;
		ob_start();
		the_content();
		$t = ob_get_clean();
		--$deep;
		return $t;
	}
}

class WBWEW_W_info extends WBWEW_One {
	const KEY = 'info';
	protected function register_controls() {
		$this->begin();
		$this->many( 'which', __( 'Show', 'wbw-woocommerce-widgets' ), array( 'sku' => __( 'SKU', 'wbw-woocommerce-widgets' ), 'cat' => __( 'Categories', 'wbw-woocommerce-widgets' ), 'tag' => __( 'Tags', 'wbw-woocommerce-widgets' ), 'brand' => __( 'Brand', 'wbw-woocommerce-widgets' ), 'weight' => __( 'Weight', 'wbw-woocommerce-widgets' ), 'size' => __( 'Size', 'wbw-woocommerce-widgets' ) ), array( 'sku', 'cat', 'tag', 'brand' ) );
		$this->yes( 'links', __( 'Links to categories', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'look', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'v' => __( 'Below each other', 'wbw-woocommerce-widgets' ), 'h' => __( 'Beside each other', 'wbw-woocommerce-widgets' ) ), 'v' );
		$this->text( 'field', __( 'Custom field', 'wbw-woocommerce-widgets' ), '', array(), __( 'Name of a field of the product, for example “material”.', 'wbw-woocommerce-widgets' ) );
		$this->text( 'field_label', __( 'Text before it', 'wbw-woocommerce-widgets' ), '', array( 'field!' => '' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Text', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-info' );
		$this->color( 'lb', __( 'Labels', 'wbw-woocommerce-widgets' ), '.wbwew-lb' );
		$this->color( 'l', __( 'Links', 'wbw-woocommerce-widgets' ), '.wbwew-info a' );
		$this->typo( 't', '.wbwew-info' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		$html = WBWEW_Parts::info( $p, $s['which'], 'yes' === $s['links'] ) . WBWEW_Parts::field( $p, (string) $s['field'], (string) $s['field_label'] );
		return $html ? '<div class="i-' . esc_attr( $s['look'] ) . '">' . $html . '</div>' : '';
	}
}

class WBWEW_W_stock extends WBWEW_One {
	const KEY = 'stock';
	protected function register_controls() {
		$this->begin();
		$this->num( 'few', __( '“Only … left” from how many pieces', 'wbw-woocommerce-widgets' ), 5, 0, 9999, array(), __( 'Works for products whose stock WooCommerce counts.', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'bar', __( 'Bar with the pieces left', 'wbw-woocommerce-widgets' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Stock', 'wbw-woocommerce-widgets' ), true );
		$this->typo( 't', '.wbwew-stock' );
		foreach ( array( 'in' => __( 'In stock', 'wbw-woocommerce-widgets' ), 'few' => __( 'Only a few left', 'wbw-woocommerce-widgets' ), 'out' => __( 'Sold out', 'wbw-woocommerce-widgets' ), 'back' => __( 'On backorder', 'wbw-woocommerce-widgets' ) ) as $k => $l ) {
			$this->color( 'c_' . $k, $l, '.wbwew-stock.is-' . $k, '--wbwew-sc' );
		}
		$this->color( 'bar_c', __( 'Bar', 'wbw-woocommerce-widgets' ), '.wbwew-bar i', 'background', array( 'bar' => 'yes' ) );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		return WBWEW_Parts::stock( $p, 'yes' === $s['bar'], (int) $s['few'] );
	}
}

class WBWEW_W_badge extends WBWEW_One {
	const KEY = 'badge';
	protected function register_controls() {
		$this->begin();
		$this->badge_controls( 'badges', array( 'sale', 'new', 'out' ) );
		$this->end_controls_section();
		$this->badge_style();
	}
	protected function part( $p, $s ) {
		return WBWEW_Parts::badges( $p, array( 'which' => $s['badges'], 'sale' => $s['badge_sale'], 'days' => $s['badge_days'], 'few' => $s['badge_few'], 'own' => $s['badge_own'], 'shape' => $s['badge_shape'] ) );
	}
}

class WBWEW_W_countdown extends WBWEW_One {
	const KEY = 'countdown';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'to', __( 'Counts to', 'wbw-woocommerce-widgets' ), array( 'sale' => __( 'End of the sale in WooCommerce', 'wbw-woocommerce-widgets' ), 'date' => __( 'My own date', 'wbw-woocommerce-widgets' ) ), 'sale', array(), __( 'The end of a sale is set in the product, under “Schedule” beside the sale price.', 'wbw-woocommerce-widgets' ) );
		$this->add_control( 'date', array( 'label' => __( 'Date and time', 'wbw-woocommerce-widgets' ), 'type' => C::DATE_TIME, 'default' => '', 'condition' => array( 'to' => 'date' ), 'description' => __( 'In the time zone of your website.', 'wbw-woocommerce-widgets' ) ) );
		$this->text( 'label', __( 'Text before it', 'wbw-woocommerce-widgets' ), __( 'Sale ends in', 'wbw-woocommerce-widgets' ) );
		$this->text( 'after', __( 'Text when it is over', 'wbw-woocommerce-widgets' ), '', array(), __( 'Empty: the countdown disappears.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'look', __( 'Design', 'wbw-woocommerce-widgets' ), array( 'boxes' => __( 'Boxes', 'wbw-woocommerce-widgets' ), 'line' => __( 'In one line', 'wbw-woocommerce-widgets' ), 'dark' => __( 'Dark boxes', 'wbw-woocommerce-widgets' ) ), 'boxes' );
		$this->end_controls_section();
		$this->open( 's', __( 'Countdown', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-count', 'justify-content' );
		$this->color( 'c', __( 'Numbers', 'wbw-woocommerce-widgets' ), '.wbwew-cd b' );
		$this->typo( 't', '.wbwew-cd b', array(), __( 'Numbers', 'wbw-woocommerce-widgets' ) );
		$this->color( 'b', __( 'Background of the boxes', 'wbw-woocommerce-widgets' ), '.wbwew-cd', 'background' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-cd', 'border-radius', 60 );
		$this->color( 'lc', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-cl|.wbwew-cd small' );
		$this->end_controls_section();
	}
	protected function missing() {
		return __( 'The sale of this product has no end date, so visitors do not see the countdown. Set one in the product under “Schedule”.', 'wbw-woocommerce-widgets' );
	}
	protected function part( $p, $s ) {
		if ( 'date' === $s['to'] ) {
			$d   = $s['date'] ? date_create( $s['date'], wp_timezone() ) : false;
			$end = $d ? $d->getTimestamp() : 0;
		} else {
			$end = WBWEW_Data::sale_end( $p );
		}
		return $end ? WBWEW_Parts::countdown( $end, $s['label'], $s['after'], $s['look'] ) : '';
	}
}

abstract class WBWEW_Cart extends WBWEW_One {
	public function get_script_depends() {
		return array( 'wbwew', 'wc-add-to-cart-variation' );
	}
	protected function cart_style() {
		$this->button_style( 'btn', __( 'Button', 'wbw-woocommerce-widgets' ), '.single_add_to_cart_button' );
		$this->open( 's_q', __( 'Quantity and options', 'wbw-woocommerce-widgets' ), true );
		$this->size( 'q_h', __( 'Height', 'wbw-woocommerce-widgets' ), '.quantity .qty|.cart .button', 'min-height', 90 );
		$this->size( 'q_w', __( 'Width of the quantity', 'wbw-woocommerce-widgets' ), '.quantity .qty', 'width', 200 );
		$this->color( 'q_c', __( 'Text', 'wbw-woocommerce-widgets' ), '.quantity .qty|.variations label|.variations select' );
		$this->size( 'q_r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.quantity .qty|.variations select', 'border-radius', 60 );
		$this->end_controls_section();
	}
	protected function missing() {
		return __( 'This product cannot be bought right now, so visitors do not see a button.', 'wbw-woocommerce-widgets' );
	}
	/** The form of WooCommerce, with everything other plugins add to it. */
	protected function form( $p, $s ) {
		$hide = 'yes' !== $s['stock'];
		if ( $hide ) {
			add_filter( 'woocommerce_get_stock_html', '__return_empty_string', 99 );
		}
		ob_start();
		do_action( 'woocommerce_' . $p->get_type() . '_add_to_cart' );
		$html = ob_get_clean();
		if ( $hide ) {
			remove_filter( 'woocommerce_get_stock_html', '__return_empty_string', 99 );
		}
		return str_replace( 'single_add_to_cart_button button alt', 'single_add_to_cart_button button', $html ); // Without the colour that WooCommerce gives to “alt” buttons.
	}
	protected function stock_control( $if = array() ) {
		$this->yes( 'stock', __( 'Stock text of WooCommerce', 'wbw-woocommerce-widgets' ), 'yes', $if );
	}
}

class WBWEW_W_cart extends WBWEW_Cart {
	const KEY = 'cart';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'form', __( 'Show', 'wbw-woocommerce-widgets' ), array( 'form' => __( 'Form with quantity and options', 'wbw-woocommerce-widgets' ), 'button' => __( 'Only a button, for cards', 'wbw-woocommerce-widgets' ) ), 'form' );
		$this->stock_control( array( 'form' => 'form' ) );
		$this->yes( 'full', __( 'Full width button', 'wbw-woocommerce-widgets' ), '' );
		$this->end_controls_section();
		$this->button_style( 'btn', __( 'Button', 'wbw-woocommerce-widgets' ), '.single_add_to_cart_button|.wbwew-buy .button' );
		$this->open( 's_q', __( 'Alignment', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-buy' );
		$this->end_controls_section();
	}
	public function get_script_depends() {
		return array( 'wbwew', 'wc-add-to-cart', 'wc-add-to-cart-variation' );
	}
	protected function part( $p, $s ) {
		$html = 'button' === $s['form'] ? WBWEW_Parts::button() : $this->form( $p, $s );
		return trim( $html ) && 'yes' === $s['full'] ? '<div class="is-full">' . $html . '</div>' : $html;
	}
}

class WBWEW_W_cartplus extends WBWEW_Cart {
	const KEY = 'cartplus';
	protected function register_controls() {
		$this->begin();
		$this->yes( 'ajax', __( 'Without reloading the page', 'wbw-woocommerce-widgets' ) );
		$this->stock_control();
		$this->yes( 'pm', __( 'Plus and minus', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'buy', __( 'Second button to the checkout', 'wbw-woocommerce-widgets' ) );
		$this->text( 'buy_text', __( 'Text of the second button', 'wbw-woocommerce-widgets' ), __( 'Buy now', 'wbw-woocommerce-widgets' ), array( 'buy' => 'yes' ) );
		$this->pick( 'bar', __( 'Bar while scrolling', 'wbw-woocommerce-widgets' ), array( '' => __( 'No', 'wbw-woocommerce-widgets' ), 'bottom' => __( 'Bottom', 'wbw-woocommerce-widgets' ), 'top' => __( 'Top', 'wbw-woocommerce-widgets' ), 'phone' => __( 'Bottom, only on phones', 'wbw-woocommerce-widgets' ) ), 'bottom', array(), __( 'Appears when the button is no longer in view.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'look', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'row' => __( 'Beside each other', 'wbw-woocommerce-widgets' ), 'wide' => __( 'Full width buttons', 'wbw-woocommerce-widgets' ) ), 'row' );
		$this->end_controls_section();
		$this->open( 's_m', __( 'Main colour', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->end_controls_section();
		$this->cart_style();
		$this->button_style( 'buyb', __( 'Second button', 'wbw-woocommerce-widgets' ), '.wbwew-now', array( 'buy' => 'yes' ) );
	}
	protected function part( $p, $s ) {
		$text = '' !== $s['buy_text'] ? $s['buy_text'] : __( 'Buy now', 'wbw-woocommerce-widgets' );
		$add  = static function () use ( $text, $p ) {
			echo '<button type="submit" class="wbwew-now button" name="wbwew_buy" value="1">' . esc_html( $text ) . '</button>';
			if ( $p->is_type( 'simple' ) ) { // Its number is only in the first button, which is not sent with the second one.
				echo '<input type="hidden" name="add-to-cart" value="' . (int) $p->get_id() . '">';
			}
		};
		$buy = 'yes' === $s['buy'] && ! $p->is_type( 'external' );
		if ( $buy ) {
			add_action( 'woocommerce_after_add_to_cart_button', $add, 1 );
		}
		$form = $this->form( $p, $s );
		if ( $buy ) {
			remove_action( 'woocommerce_after_add_to_cart_button', $add, 1 );
		}
		if ( '' === trim( $form ) ) {
			return '';
		}
		$bar = '';
		if ( $s['bar'] && ( $p->is_in_stock() || $p->is_type( 'variable' ) ) && $p->is_purchasable() ) {
			$bar = '<div class="wbwew-sticky b-' . esc_attr( $s['bar'] ) . '" hidden><div class="wbwew-sin">' . WBWEW_Parts::image( $p, 'woocommerce_gallery_thumbnail', false, false ) . '<div class="wbwew-stx"><strong>' . esc_html( wp_strip_all_tags( $p->get_name() ) ) . '</strong>' . WBWEW_Parts::price( $p ) . '</div><button type="button" class="wbwew-sgo">' . esc_html( $p->is_type( array( 'variable', 'grouped' ) ) ? __( 'Choose options', 'wbw-woocommerce-widgets' ) : $p->single_add_to_cart_text() ) . '</button></div></div>';
		}
		return '<div class="wbwew-plus k-' . esc_attr( $s['look'] ) . '" data-ajax="' . ( 'yes' === $s['ajax'] && ! $p->is_type( 'external' ) ? 1 : 0 ) . '" data-pm="' . ( 'yes' === $s['pm'] ? 1 : 0 ) . '">' . $form . '<div class="wbwew-say" role="status"></div></div>' . $bar;
	}
}

class WBWEW_W_tabs extends WBWEW_One {
	const KEY = 'tabs';
	public function get_script_depends() {
		return array( 'wbwew', 'wc-single-product' );
	}
	protected function register_controls() {
		$this->begin();
		$this->pick( 'look', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'tabs' => __( 'Tabs', 'wbw-woocommerce-widgets' ), 'side' => __( 'Tabs at the side', 'wbw-woocommerce-widgets' ), 'acc' => __( 'Accordion', 'wbw-woocommerce-widgets' ), 'open' => __( 'Everything open', 'wbw-woocommerce-widgets' ) ), 'tabs', array(), __( 'On phones, tabs become an accordion.', 'wbw-woocommerce-widgets' ) );
		$this->many( 'hide', __( 'Leave out', 'wbw-woocommerce-widgets' ), array( 'description' => __( 'Description', 'wbw-woocommerce-widgets' ), 'additional_information' => __( 'Details', 'wbw-woocommerce-widgets' ), 'reviews' => __( 'Reviews', 'wbw-woocommerce-widgets' ), 'rest' => __( 'Tabs of other plugins', 'wbw-woocommerce-widgets' ) ) );
		$r = new \Elementor\Repeater();
		$r->add_control( 'title', array( 'label' => __( 'Title', 'wbw-woocommerce-widgets' ), 'type' => C::TEXT, 'default' => __( 'Shipping', 'wbw-woocommerce-widgets' ), 'label_block' => true ) );
		$r->add_control( 'text', array( 'label' => __( 'Text', 'wbw-woocommerce-widgets' ), 'type' => C::WYSIWYG, 'default' => '' ) );
		$r->add_control( 'tpl', array( 'label' => __( 'Or an Elementor template', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => self::templates(), 'default' => '' ) );
		$this->add_control( 'more', array( 'label' => __( 'Your own tabs', 'wbw-woocommerce-widgets' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => array(), 'title_field' => '{{{ title }}}', 'prevent_empty' => false ) );
		$this->yes( 'heads', __( 'Headings inside the tabs', 'wbw-woocommerce-widgets' ), '' );
		$this->end_controls_section();
		$this->open( 's', __( 'Titles', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->typo( 't', '.wbwew-thead' );
		$this->color( 'c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-thead' );
		$this->color( 'on', __( 'Open tab', 'wbw-woocommerce-widgets' ), '.wbwew-thead[aria-selected=true]|.wbwew-thead[aria-expanded=true]' );
		$this->end_controls_section();
		$this->open( 's2', __( 'Content', 'wbw-woocommerce-widgets' ), true );
		$this->typo( 'pt', '.wbwew-panel' );
		$this->color( 'pc', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-panel' );
		$this->color( 'pb', __( 'Background', 'wbw-woocommerce-widgets' ), '.wbwew-panel', 'background' );
		$this->box( 'pp', __( 'Space inside', 'wbw-woocommerce-widgets' ), '.wbwew-panel' );
		$this->end_controls_section();
	}
	protected function part( $p, $s ) {
		global $withcomments;
		$old          = $withcomments;
		$withcomments = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the reviews also on templates; put back below.
		$hide         = (array) $s['hide'];
		$list         = array();
		foreach ( (array) apply_filters( 'woocommerce_product_tabs', array() ) as $key => $tab ) {
			$own = in_array( $key, array( 'description', 'additional_information', 'reviews' ), true );
			if ( empty( $tab['callback'] ) || ! is_callable( $tab['callback'] ) || in_array( $own ? $key : 'rest', $hide, true ) ) {
				continue;
			}
			ob_start();
			if ( 'description' === $key ) {
				echo WBWEW_W_desc::content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the content of the product.
			} else {
				call_user_func( $tab['callback'], $key, $tab );
			}
			$html = trim( ob_get_clean() );
			if ( $html ) {
				$list[ sanitize_html_class( $key, 't' . count( $list ) ) ] = array( wp_strip_all_tags( $tab['title'] ), $html );
			}
		}
		foreach ( (array) $s['more'] as $i => $m ) {
			$html = ! empty( $m['tpl'] ) ? WBWEW_Card::template( $m['tpl'] ) : ( '' !== trim( (string) $m['text'] ) ? $this->parse_text_editor( $m['text'] ) : '' );
			if ( $html ) {
				$list[ 'own' . $i ] = array( $m['title'], $html );
			}
		}
		$withcomments = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( ! $list ) {
			return '';
		}
		$out = '';
		foreach ( $list as $key => $t ) {
			$id   = 'wbwew-t' . $this->get_id() . '-' . $key;
			$out .= '<div class="wbwew-tab" data-tab="' . esc_attr( $key ) . '"><h2 class="wbwew-th"><button type="button" class="wbwew-thead" id="' . esc_attr( $id ) . '" aria-controls="' . esc_attr( $id ) . 'p">' . esc_html( html_entity_decode( $t[0], ENT_QUOTES, 'UTF-8' ) ) . '</button></h2><div class="wbwew-panel woocommerce-Tabs-panel--' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . 'p" aria-labelledby="' . esc_attr( $id ) . '">' . $t[1] . '</div></div>';
		}
		return '<div class="wbwew-tabs t-' . esc_attr( $s['look'] ) . ( 'yes' === $s['heads'] ? '' : ' no-heads' ) . '" data-tabs="' . esc_attr( $s['look'] ) . '">' . $out . '</div>';
	}
}

class WBWEW_W_fbt extends WBWEW_One {
	const KEY = 'fbt';
	protected function register_controls() {
		$this->begin();
		$this->pick( 'from', __( 'Which products', 'wbw-woocommerce-widgets' ), array( 'orders' => __( 'From your orders', 'wbw-woocommerce-widgets' ), 'upsell' => __( 'Upsells of the product', 'wbw-woocommerce-widgets' ), 'cross' => __( 'Cross-sells of the product', 'wbw-woocommerce-widgets' ), 'hand' => __( 'Chosen by hand', 'wbw-woocommerce-widgets' ) ), 'orders', array(), __( 'From your orders: products that were bought in the same orders. If there are none, cross-sells and upsells are shown.', 'wbw-woocommerce-widgets' ) );
		$this->find( 'pick', __( 'Products', 'wbw-woocommerce-widgets' ), 'product', array( 'from' => 'hand' ) );
		$this->num( 'n', __( 'Number of further products', 'wbw-woocommerce-widgets' ), 2, 1, 6 );
		$this->text( 'title', __( 'Heading', 'wbw-woocommerce-widgets' ), __( 'Frequently bought together', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'tag', __( 'HTML tag', 'wbw-woocommerce-widgets' ), self::tags(), 'h2' );
		/* translators: %d: number of products. Keep it. */
		$this->text( 'btn', __( 'Text of the button', 'wbw-woocommerce-widgets' ), __( 'Add %d products to the cart', 'wbw-woocommerce-widgets' ), array(), __( '%d becomes the number of products.', 'wbw-woocommerce-widgets' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Box', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->back( 'b', '.wbwew-fbt' );
		$this->border( 'o', '.wbwew-fbt' );
		$this->size( 'r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-fbt', 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-woocommerce-widgets' ), '.wbwew-fbt' );
		$this->end_controls_section();
		$this->text_style( 'h', __( 'Heading', 'wbw-woocommerce-widgets' ), '.wbwew-fh' );
		$this->button_style( 'go', __( 'Button', 'wbw-woocommerce-widgets' ), '.wbwew-fgo' );
	}
	protected function missing() {
		return __( 'No other products were bought together with this one yet, so visitors do not see this widget. Choose products by hand, or upsells.', 'wbw-woocommerce-widgets' );
	}
	/** Can this be put into the cart here? Variations as number, name and price. */
	private static function choices( $p ) {
		if ( ! WBWEW_Data::visible( $p ) || ! $p->is_purchasable() || ! $p->is_in_stock() ) {
			return array();
		}
		if ( $p->is_type( 'simple' ) ) {
			return array( array( $p->get_id(), '', (float) wc_get_price_to_display( $p ) ) );
		}
		$out = array();
		if ( $p->is_type( 'variable' ) ) {
			foreach ( array_slice( $p->get_visible_children(), 0, 60 ) as $id ) {
				$v = wc_get_product( $id );
				if ( $v && 'publish' === $v->get_status() && $v->is_purchasable() && $v->is_in_stock() && ! in_array( '', $v->get_variation_attributes(), true ) ) {
					$out[] = array( $id, wp_strip_all_tags( wc_get_formatted_variation( $v, true, false ) ), (float) wc_get_price_to_display( $v ) );
				}
			}
		}
		return $out;
	}
	protected function part( $p, $s ) {
		$from = $s['from'];
		$ids  = 'hand' === $from ? array_map( 'absint', (array) $s['pick'] ) : ( 'upsell' === $from ? $p->get_upsell_ids() : ( 'cross' === $from ? $p->get_cross_sell_ids() : WBWEW_Data::bought( $p->get_id() ) ) );
		if ( 'orders' === $from && ! $ids ) {
			$ids = array_merge( $p->get_cross_sell_ids(), $p->get_upsell_ids() );
		}
		$list = array();
		foreach ( array_unique( array_diff( array_filter( $ids ), array( $p->get_id() ) ) ) as $id ) {
			$x = wc_get_product( $id );
			$c = $x && 'hidden' !== $x->get_catalog_visibility() ? self::choices( $x ) : array();
			if ( $c ) {
				$list[] = array( $x, $c );
			}
			if ( count( $list ) >= max( 1, (int) $s['n'] ) ) {
				break;
			}
		}
		$mine = self::choices( $p );
		if ( ! $list || ! $mine ) {
			return '';
		}
		array_unshift( $list, array( $p, $mine ) );
		$pics = '';
		$rows = '';
		$sum  = 0;
		foreach ( $list as $i => $x ) {
			list( $q, $c ) = $x;
			$sum  += $c[0][2];
			$name  = wp_strip_all_tags( $q->get_name() );
			$pics .= '<li data-i="' . $i . '">' . WBWEW_Parts::image( $q, 'woocommerce_thumbnail', false, (bool) $i ) . '</li>';
			$sel   = '';
			if ( $q->is_type( 'variable' ) ) {
				foreach ( $c as $v ) {
					$sel .= '<option value="' . (int) $v[0] . '" data-price="' . esc_attr( $v[2] ) . '">' . esc_html( html_entity_decode( $v[1], ENT_QUOTES, 'UTF-8' ) ) . '</option>';
				}
				/* translators: %s: name of a product */
				$sel = '<select aria-label="' . esc_attr( sprintf( __( 'Option of %s', 'wbw-woocommerce-widgets' ), $name ) ) . '">' . $sel . '</select>';
			}
			$rows .= '<li data-i="' . $i . '"><label><input type="checkbox" checked value="' . (int) $c[0][0] . '" data-price="' . esc_attr( $c[0][2] ) . '"><span>' . ( $i ? '' : '<b>' . esc_html__( 'This product:', 'wbw-woocommerce-widgets' ) . '</b> ' ) . esc_html( $name ) . '</span></label>' . $sel . '<span class="wbwew-fp">' . wp_kses_post( wc_price( $c[0][2] ) ) . '</span></li>';
		}
		$btn = '' !== $s['btn'] ? $s['btn'] : __( 'Add %d products to the cart', 'wbw-woocommerce-widgets' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- see above.
		$tag = WBWEW_Parts::tag( $s['tag'], 'h2' );
		return '<div class="wbwew-fbt" data-btn="' . esc_attr( $btn ) . '">' . ( '' !== $s['title'] ? '<' . $tag . ' class="wbwew-fh">' . esc_html( $s['title'] ) . '</' . $tag . '>' : '' ) . '<div class="wbwew-fin"><ul class="wbwew-fpics">' . $pics . '</ul><div class="wbwew-fbuy"><ul class="wbwew-frows">' . $rows . '</ul><p class="wbwew-fsum">' . esc_html__( 'Together:', 'wbw-woocommerce-widgets' ) . ' <strong>' . wp_kses_post( wc_price( $sum ) ) . '</strong></p><button type="button" class="wbwew-fgo">' . esc_html( str_replace( '%d', number_format_i18n( count( $list ) ), $btn ) ) . '</button><div class="wbwew-say" role="status"></div></div></div></div>';
	}
}

/** Buttons and swatches of the sister plugins. */
abstract class WBWEW_Sister extends WBWEW_One {
	const STYLES = true;
	protected function register_controls() {
		$this->begin();
		if ( static::STYLES ) {
			$this->pick( 'style', __( 'Show', 'wbw-woocommerce-widgets' ), array( 'both' => __( 'Icon and text', 'wbw-woocommerce-widgets' ), 'icon' => __( 'Only the icon', 'wbw-woocommerce-widgets' ), 'text' => __( 'Only the text', 'wbw-woocommerce-widgets' ) ), 'both' );
		}
		/* translators: %s: name of a plugin */
		$this->add_control( 'about', array( 'type' => C::RAW_HTML, 'raw' => esc_html( sprintf( __( 'Colours, icon and texts are set once for the whole store, in the settings of the free plugin %s.', 'wbw-woocommerce-widgets' ), WBWEW_Parts::sister( static::KEY )['name'] ) ), 'content_classes' => 'elementor-descriptor' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Alignment', 'wbw-woocommerce-widgets' ), true );
		$this->side( 'side', '.wbwew-sis', 'justify-content' );
		$this->end_controls_section();
	}
	protected function render() {
		$x = WBWEW_Parts::sister( static::KEY );
		if ( ! $x['on'] ) {
			/* translators: %s: name of a plugin */
			self::note( sprintf( __( 'This widget needs the free plugin %s, active and with its key.', 'wbw-woocommerce-widgets' ), $x['name'] ), $x['url'], __( 'Get it', 'wbw-woocommerce-widgets' ) );
			return;
		}
		parent::render();
	}
	protected function missing() {
		/* translators: %s: name of a plugin */
		return sprintf( __( '%s shows nothing for this product, for example because it has no variations or is left out in its settings.', 'wbw-woocommerce-widgets' ), WBWEW_Parts::sister( static::KEY )['name'] );
	}
	protected function part( $p, $s ) {
		$html = WBWEW_Parts::from_sister( static::KEY, $p, $s['style'] ?? 'both' );
		return trim( $html ) ? '<div class="wbwew-sis">' . $html . '</div>' : '';
	}
}

class WBWEW_W_swatches extends WBWEW_Sister {
	const KEY    = 'swatches';
	const STYLES = false;
}

class WBWEW_W_quick extends WBWEW_Sister {
	const KEY = 'quick';
}

class WBWEW_W_wish extends WBWEW_Sister {
	const KEY = 'wish';
}

class WBWEW_W_compare extends WBWEW_Sister {
	const KEY = 'compare';
}
