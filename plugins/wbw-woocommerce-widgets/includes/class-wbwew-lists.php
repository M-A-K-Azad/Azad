<?php
/**
 * Lists of products. All twelve widgets have the same settings and begin with different ones.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWEW_List extends WBWEW_Widget {

	/** What this widget begins with: source, layout, cols, count, listen and so on. */
	protected static function start() {
		return array();
	}

	private static function first( $key, $else ) {
		$x = static::start();
		return $x[ $key ] ?? $else;
	}

	public function get_script_depends() {
		return array( 'wbwew', 'wc-add-to-cart' );
	}

	protected static function sources() {
		return array(
			'all'      => __( 'All products', 'wbw-woocommerce-widgets' ),
			'current'  => __( 'Category of the page', 'wbw-woocommerce-widgets' ),
			'featured' => __( 'Featured products', 'wbw-woocommerce-widgets' ),
			'recent'   => __( 'Newest products', 'wbw-woocommerce-widgets' ),
			'best'     => __( 'Most sold products', 'wbw-woocommerce-widgets' ),
			'top'      => __( 'Best rated products', 'wbw-woocommerce-widgets' ),
			'sale'     => __( 'Products on sale', 'wbw-woocommerce-widgets' ),
			'hand'     => __( 'Chosen by hand', 'wbw-woocommerce-widgets' ),
			'related'  => __( 'Related to the product of the page', 'wbw-woocommerce-widgets' ),
			'upsell'   => __( 'Upsells of the product of the page', 'wbw-woocommerce-widgets' ),
			'cross'    => __( 'Cross-sells of the product or cart', 'wbw-woocommerce-widgets' ),
			'bought'   => __( 'Often bought with the product of the page', 'wbw-woocommerce-widgets' ),
		);
	}

	protected function register_controls() {
		$swipe  = array( 'layout' => array( 'carousel', 'slider' ) );
		$stand  = array( 'layout' => array( 'grid', 'list', 'masonry' ) );
		$own    = array( 'card' => 'parts' );
		$narrow = array( 'source!' => 'hand' );

		$this->open( 'q', __( 'Which products', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'source', __( 'Show', 'wbw-woocommerce-widgets' ), self::sources(), self::first( 'source', 'all' ) );
		$this->find( 'pick', __( 'Products', 'wbw-woocommerce-widgets' ), 'product', array( 'source' => 'hand' ) );
		$this->num( 'count', __( 'Number of products', 'wbw-woocommerce-widgets' ), self::first( 'count', 8 ), 1, 200, array(), __( 'With pages: products per page.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'orderby', __( 'Order', 'wbw-woocommerce-widgets' ), array( '' => __( 'Fitting', 'wbw-woocommerce-widgets' ) ) + WBWEW_Data::orders() + array( 'modified' => __( 'Last changed first', 'wbw-woocommerce-widgets' ), 'random' => __( 'By chance', 'wbw-woocommerce-widgets' ) ) );
		$this->find( 'cats', __( 'Only these categories', 'wbw-woocommerce-widgets' ), 'cat', $narrow );
		$this->pick( 'cats_how', __( 'Products must be in', 'wbw-woocommerce-widgets' ), array( 'any' => __( 'one of them', 'wbw-woocommerce-widgets' ), 'all' => __( 'all of them', 'wbw-woocommerce-widgets' ) ), 'any', $narrow + array( 'cats!' => array() ) );
		$this->end_controls_section();

		$this->open( 'q2', __( 'More conditions', 'wbw-woocommerce-widgets' ), false, $narrow );
		$this->find( 'tags', __( 'Only these tags', 'wbw-woocommerce-widgets' ), 'tag' );
		if ( taxonomy_exists( 'product_brand' ) ) {
			$this->find( 'brands', __( 'Only these brands', 'wbw-woocommerce-widgets' ), 'brand' );
		}
		$this->find( 'terms', __( 'Only with these attributes', 'wbw-woocommerce-widgets' ), 'attribute', array(), true, __( 'For example “Color: Red”. Values of the same attribute: one is enough.', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'only_sale', __( 'Only on sale', 'wbw-woocommerce-widgets' ), '' );
		$this->yes( 'only_featured', __( 'Only featured', 'wbw-woocommerce-widgets' ), '' );
		$this->yes( 'only_stock', __( 'Only in stock', 'wbw-woocommerce-widgets' ), '' );
		$this->num( 'pmin', __( 'Price from', 'wbw-woocommerce-widgets' ), '', 0, 99999999 );
		$this->num( 'pmax', __( 'Price to', 'wbw-woocommerce-widgets' ), '', 0, 99999999 );
		$this->num( 'prate', __( 'At least this many stars', 'wbw-woocommerce-widgets' ), '', 0, 5 );
		$this->num( 'days', __( 'Not older than (days)', 'wbw-woocommerce-widgets' ), '', 0, 9999 );
		$this->find( 'not_cats', __( 'Not these categories', 'wbw-woocommerce-widgets' ), 'cat' );
		$this->find( 'not', __( 'Not these products', 'wbw-woocommerce-widgets' ), 'product' );
		$this->yes( 'not_self', __( 'Leave out the product of the page', 'wbw-woocommerce-widgets' ) );
		$this->num( 'offset', __( 'Skip the first', 'wbw-woocommerce-widgets' ), '', 0, 9999 );
		$this->end_controls_section();

		$this->open( 'l', __( 'Layout', 'wbw-woocommerce-widgets' ) );
		$this->text( 'head', __( 'Heading above', 'wbw-woocommerce-widgets' ), '', array(), __( 'It is hidden together with the list when there are no products.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'layout', __( 'Layout', 'wbw-woocommerce-widgets' ), array( 'grid' => __( 'Grid', 'wbw-woocommerce-widgets' ), 'list' => __( 'List', 'wbw-woocommerce-widgets' ), 'masonry' => __( 'Masonry', 'wbw-woocommerce-widgets' ), 'carousel' => __( 'Carousel', 'wbw-woocommerce-widgets' ), 'slider' => __( 'Slider', 'wbw-woocommerce-widgets' ) ), self::first( 'layout', 'grid' ) );
		$cols = self::first( 'cols', 4 );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-woocommerce-widgets' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 10, 'step' => 0.1, 'default' => $cols, 'tablet_default' => min( $cols, 3 ), 'mobile_default' => min( $cols, 2 ), 'description' => __( 'In a carousel, 3.3 shows a part of the next product.', 'wbw-woocommerce-widgets' ), 'selectors' => array( '{{WRAPPER}}' => '--wbwew-cols: {{VALUE}};' ), 'condition' => array( 'layout!' => 'slider' ) ) );
		$this->size( 'gap', __( 'Space between products', 'wbw-woocommerce-widgets' ), '', '--wbwew-gap', 80 );
		$this->num( 'rows', __( 'Rows', 'wbw-woocommerce-widgets' ), 1, 1, 4, array( 'layout' => 'carousel' ) );
		$this->yes( 'arrows', __( 'Arrows', 'wbw-woocommerce-widgets' ), 'yes', $swipe );
		$this->pick( 'arrows_at', __( 'Place of the arrows', 'wbw-woocommerce-widgets' ), array( 'side' => __( 'At the sides', 'wbw-woocommerce-widgets' ), 'top' => __( 'Above, at the end', 'wbw-woocommerce-widgets' ), 'below' => __( 'Below', 'wbw-woocommerce-widgets' ) ), 'side', $swipe + array( 'arrows' => 'yes' ) );
		$this->yes( 'dots', __( 'Dots', 'wbw-woocommerce-widgets' ), 'yes', $swipe );
		$this->yes( 'loop', __( 'Begin again after the last one', 'wbw-woocommerce-widgets' ), 'yes', $swipe );
		$this->pick( 'step', __( 'One click moves', 'wbw-woocommerce-widgets' ), array( 'page' => __( 'All visible products', 'wbw-woocommerce-widgets' ), 'one' => __( 'One product', 'wbw-woocommerce-widgets' ) ), 'page', array( 'layout' => 'carousel' ) );
		$this->num( 'auto', __( 'Moves by itself every … seconds', 'wbw-woocommerce-widgets' ), 0, 0, 60, $swipe, __( '0: never. It stops under the mouse, has a pause button, and never moves for visitors who asked their device for less motion.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'pager', __( 'More products', 'wbw-woocommerce-widgets' ), array( '' => __( 'No pages', 'wbw-woocommerce-widgets' ), 'numbers' => __( 'Page numbers', 'wbw-woocommerce-widgets' ), 'more' => __( 'Button “Load more”', 'wbw-woocommerce-widgets' ), 'scroll' => __( 'While scrolling', 'wbw-woocommerce-widgets' ) ), self::first( 'pager', '' ), $stand );
		$this->text( 'more', __( 'Text of the button', 'wbw-woocommerce-widgets' ), __( 'Load more', 'wbw-woocommerce-widgets' ), $stand + array( 'pager' => array( 'more', 'scroll' ) ) );
		$this->num( 'limit', __( 'At most on all pages', 'wbw-woocommerce-widgets' ), '', 0, 99999, $stand + array( 'pager!' => '' ) );
		$this->yes( 'total', __( 'Show the number of products', 'wbw-woocommerce-widgets' ), '', $stand );
		$this->yes( 'sort', __( 'Visitors can sort', 'wbw-woocommerce-widgets' ), '', $stand );
		$this->yes( 'listen', __( 'Changed by the Product Filter', 'wbw-woocommerce-widgets' ), self::first( 'listen', '' ), $stand, __( 'The widget “Product Filter” on the same page changes this list. Needed for sorting too.', 'wbw-woocommerce-widgets' ) );
		$this->text( 'none', __( 'Text when nothing is found', 'wbw-woocommerce-widgets' ), self::first( 'none', __( 'No products found.', 'wbw-woocommerce-widgets' ) ), array(), __( 'Empty: the widget is hidden then.', 'wbw-woocommerce-widgets' ) );
		$this->end_controls_section();

		$this->open( 'k', __( 'Card', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'card', __( 'Card', 'wbw-woocommerce-widgets' ), array( 'parts' => __( 'Put together here', 'wbw-woocommerce-widgets' ), 'template' => __( 'My Elementor template', 'wbw-woocommerce-widgets' ) ), 'parts' );
		$this->pick( 'tpl', __( 'Template', 'wbw-woocommerce-widgets' ), self::templates(), '', array( 'card' => 'template' ), __( 'Design a card with the single product widgets under Templates → Saved Templates, or begin with a ready-made one under WooCommerce → Elementor Widgets → Templates.', 'wbw-woocommerce-widgets' ) );
		$this->pick( 'design', __( 'Design', 'wbw-woocommerce-widgets' ), array( 'plain' => __( 'Plain', 'wbw-woocommerce-widgets' ), 'line' => __( 'With border', 'wbw-woocommerce-widgets' ), 'soft' => __( 'Shadow', 'wbw-woocommerce-widgets' ), 'tint' => __( 'Tinted', 'wbw-woocommerce-widgets' ), 'over' => __( 'Text on the picture', 'wbw-woocommerce-widgets' ) ), self::first( 'design', 'plain' ), $own );
		$r = new \Elementor\Repeater();
		$r->add_control( 'p', array( 'label' => __( 'Part', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => WBWEW_Card::parts(), 'default' => 'title' ) );
		$r->add_control( 'save', array( 'label' => __( 'Show what is saved', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( '' => __( 'No', 'wbw-woocommerce-widgets' ), 'percent' => __( 'In percent', 'wbw-woocommerce-widgets' ), 'amount' => __( 'As amount', 'wbw-woocommerce-widgets' ) ), 'default' => '', 'condition' => array( 'p' => 'price' ) ) );
		$r->add_control( 'num', array( 'label' => __( 'Number of reviews', 'wbw-woocommerce-widgets' ), 'type' => C::SWITCHER, 'default' => '', 'condition' => array( 'p' => 'rating' ) ) );
		$r->add_control( 'words', array( 'label' => __( 'Number of words', 'wbw-woocommerce-widgets' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 200, 'default' => 18, 'condition' => array( 'p' => 'text' ) ) );
		$r->add_control( 'bar', array( 'label' => __( 'Bar with the pieces left', 'wbw-woocommerce-widgets' ), 'type' => C::SWITCHER, 'default' => '', 'condition' => array( 'p' => 'stock' ) ) );
		$r->add_control( 'key', array( 'label' => __( 'Name of the field', 'wbw-woocommerce-widgets' ), 'type' => C::TEXT, 'default' => '', 'condition' => array( 'p' => 'field' ) ) );
		$r->add_control( 'label', array( 'label' => __( 'Text before it', 'wbw-woocommerce-widgets' ), 'type' => C::TEXT, 'default' => '', 'condition' => array( 'p' => array( 'field', 'countdown' ) ) ) );
		$names = wp_json_encode( WBWEW_Card::parts() );
		$this->add_control(
			'parts',
			array(
				'label'       => __( 'Parts below the picture', 'wbw-woocommerce-widgets' ),
				'type'        => C::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array_map(
					static function ( $p ) {
						return is_array( $p ) ? $p : array( 'p' => $p );
					},
					self::first( 'parts', array( 'cat', 'title', 'rating', array( 'p' => 'price' ), 'button' ) )
				),
				'title_field' => '{{{ (' . $names . ')[p] }}}',
				'condition'   => $own,
			)
		);
		$this->pick( 'title_tag', __( 'HTML tag of the name', 'wbw-woocommerce-widgets' ), self::tags(), 'h3', $own );
		$this->end_controls_section();

		$this->open( 'p', __( 'Picture', 'wbw-woocommerce-widgets' ), false, $own );
		$pic = array( 'pic' => 'yes' );
		$this->yes( 'pic', __( 'Picture', 'wbw-woocommerce-widgets' ) );
		$sizes = array();
		foreach ( get_intermediate_image_sizes() as $i ) {
			$sizes[ $i ] = $i;
		}
		$this->pick( 'pic_size', __( 'File size', 'wbw-woocommerce-widgets' ), array( 'woocommerce_thumbnail' => __( 'Like the shop', 'wbw-woocommerce-widgets' ) ) + $sizes + array( 'full' => __( 'Full size', 'wbw-woocommerce-widgets' ) ), self::first( 'pic_size', 'woocommerce_thumbnail' ), $pic );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Default', 'wbw-woocommerce-widgets' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '2/3' => '2:3', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', 'auto' => __( 'As it is', 'wbw-woocommerce-widgets' ) ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-ratio: {{VALUE}};' ), 'condition' => $pic ) );
		$this->add_control( 'fit', array( 'label' => __( 'Picture', 'wbw-woocommerce-widgets' ), 'type' => C::SELECT, 'options' => array( 'cover' => __( 'Fills the area', 'wbw-woocommerce-widgets' ), 'contain' => __( 'Is shown completely', 'wbw-woocommerce-widgets' ) ), 'default' => 'cover', 'selectors' => array( '{{WRAPPER}}' => '--wbwew-fit: {{VALUE}};' ), 'condition' => $pic ) );
		$this->pick( 'hover', __( 'Under the mouse', 'wbw-woocommerce-widgets' ), array( '' => __( 'Nothing', 'wbw-woocommerce-widgets' ), 'zoom' => __( 'Larger', 'wbw-woocommerce-widgets' ), 'second' => __( 'Second picture', 'wbw-woocommerce-widgets' ) ), 'zoom', $pic );
		$this->many( 'over', __( 'Buttons on the picture', 'wbw-woocommerce-widgets' ), array( 'quick' => __( 'Quick view', 'wbw-woocommerce-widgets' ), 'wish' => __( 'Wishlist', 'wbw-woocommerce-widgets' ), 'compare' => __( 'Compare', 'wbw-woocommerce-widgets' ) ), array( 'quick', 'wish', 'compare' ), array(), __( 'Shown when the free plugins WBW Quick View, WBW Wishlist and WBW Product Compare are active.', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'over_hover', __( 'Buttons only under the mouse', 'wbw-woocommerce-widgets' ), '', $pic );
		$this->yes( 'eager', __( 'Load the first pictures at once', 'wbw-woocommerce-widgets' ), '', $pic, __( 'For a list at the top of a page.', 'wbw-woocommerce-widgets' ) );
		$this->badge_controls( 'badges', array( 'sale', 'out' ) );
		$this->end_controls_section();

		$this->open( 's_card', __( 'Card', 'wbw-woocommerce-widgets' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-woocommerce-widgets' ), '', '--wbwew-main' );
		$this->side( 'align', '.wbwew-body', '--wbwew-side' );
		$this->back( 'card_b', '.wbwew-card' );
		$this->border( 'card_o', '.wbwew-card' );
		$this->size( 'card_r', __( 'Round corners', 'wbw-woocommerce-widgets' ), '.wbwew-card', 'border-radius', 60 );
		$this->box( 'card_p', __( 'Space around the text', 'wbw-woocommerce-widgets' ), '.wbwew-body' );
		$this->size( 'card_g', __( 'Space between the parts', 'wbw-woocommerce-widgets' ), '.wbwew-body', 'gap', 40 );
		$this->shadow( 'card_s', '.wbwew-card' );
		$this->shadow( 'card_h', '.wbwew-card:hover', __( 'Shadow under the mouse', 'wbw-woocommerce-widgets' ) );
		$this->yes( 'lift', __( 'Rises under the mouse', 'wbw-woocommerce-widgets' ), '' );
		$this->size( 'pic_r', __( 'Round corners of the picture', 'wbw-woocommerce-widgets' ), '.wbwew-top|.wbwew-pic', 'border-radius', 60 );
		$this->color( 'pic_b', __( 'Background of the picture', 'wbw-woocommerce-widgets' ), '.wbwew-pic', 'background' );
		$this->size( 'pic_w', __( 'Width of the picture', 'wbw-woocommerce-widgets' ), '', '--wbwew-picw', 700, array( 'layout' => array( 'list', 'slider' ) ), array( '%', 'px' ) );
		$this->end_controls_section();
		$this->text_style( 'headline', __( 'Heading above', 'wbw-woocommerce-widgets' ), '.wbwew-lh', array( 'head!' => '' ) );
		$this->text_style( 'name', __( 'Name', 'wbw-woocommerce-widgets' ), '.wbwew-title|.wbwew-title a' );
		$this->text_style( 'price', __( 'Price', 'wbw-woocommerce-widgets' ), '.wbwew-price' );
		$this->text_style( 'small', __( 'Other texts', 'wbw-woocommerce-widgets' ), '.wbwew-body :is(.wbwew-text,.wbwew-terms,.wbwew-info,.wbwew-field,.wbwew-stock)|.wbwew-body .wbwew-terms a' );
		$this->button_style( 'btn', __( 'Add to cart button', 'wbw-woocommerce-widgets' ), '.wbwew-buy .button' );
		$this->badge_style();
		$this->open( 's_nav', __( 'Arrows, dots and pages', 'wbw-woocommerce-widgets' ), true );
		$nav = '.wbwew-arrow|.wbwew-pager :is(a,span,button)';
		$this->color( 'nav_c', __( 'Text and arrows', 'wbw-woocommerce-widgets' ), $nav );
		$this->color( 'nav_b', __( 'Background', 'wbw-woocommerce-widgets' ), $nav, 'background' );
		$this->color( 'nav_on', __( 'Current page and dot', 'wbw-woocommerce-widgets' ), '', '--wbwew-now' );
		$this->size( 'nav_r', __( 'Round corners', 'wbw-woocommerce-widgets' ), $nav, 'border-radius', 60 );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$id     = $this->get_id();
		$swipe  = in_array( $s['layout'], array( 'carousel', 'slider' ), true );
		$listen = ! $swipe && 'yes' === $s['listen'];
		$pager  = $swipe || 'random' === $s['orderby'] ? '' : $s['pager'];
		if ( 'template' === $s['card'] && ! $s['tpl'] ) {
			self::note( __( 'Choose a template for the card.', 'wbw-woocommerce-widgets' ) );
			return;
		}
		list( $list, $found, $pages, $page ) = WBWEW_Data::products( $s, $id, (bool) $pager, $listen );
		if ( ! $list && ! $listen && '' === $s['none'] ) {
			self::note( __( 'No products found, so visitors do not see this widget.', 'wbw-woocommerce-widgets' ) );
			return;
		}
		if ( '' !== $s['head'] ) {
			echo '<div class="wbwew"><h2 class="wbwew-lh">' . esc_html( $s['head'] ) . '</h2></div>';
		}
		$own   = 'template' !== $s['card'];
		$class = 'wbwew wbwew-list l-' . $s['layout'] . ( $own ? ' d-' . $s['design'] . ( $s['hover'] ? ' h-' . $s['hover'] : '' ) . ( 'yes' === $s['over_hover'] ? ' acts-hover' : '' ) : '' ) . ( 'yes' === $s['lift'] ? ' is-lift' : '' ) . ( $swipe ? ' wbwew-swipe a-' . $s['arrows_at'] : '' );
		$cfg   = $swipe ? array( 'loop' => 'yes' === $s['loop'], 'step' => 'slider' === $s['layout'] ? 'page' : $s['step'], 'auto' => (float) $s['auto'], 'dots' => 'yes' === $s['dots'] ) : array();
		echo '<div class="' . esc_attr( $class ) . '" data-wbwew="' . esc_attr( $id ) . '"' . ( $listen ? ' data-live' : '' ) . ( $cfg ? ' data-swipe="' . esc_attr( wp_json_encode( $cfg ) ) . '"' : '' ) . ( $swipe ? ' role="region" aria-label="' . esc_attr( self::sources()[ $s['source'] ] ?? __( 'Products', 'wbw-woocommerce-widgets' ) ) . '" style="--wbwew-rows:' . ( 'slider' === $s['layout'] ? 1 : max( 1, (int) $s['rows'] ) ) . '"' : '' ) . '>';
		if ( ! $swipe && ( 'yes' === $s['total'] || ( $listen && 'yes' === $s['sort'] ) ) ) {
			echo '<div class="wbwew-tool">';
			if ( 'yes' === $s['total'] ) {
				/* translators: %s: number of products */
				echo '<span class="wbwew-total">' . esc_html( sprintf( _n( '%s product', '%s products', $found, 'wbw-woocommerce-widgets' ), number_format_i18n( $found ) ) ) . '</span>';
			}
			if ( $listen && 'yes' === $s['sort'] ) {
				self::sorter( $s );
			}
			echo '</div>';
		}
		if ( $swipe && 'yes' === $s['arrows'] && count( $list ) > 1 ) {
			echo '<div class="wbwew-arrows"><button type="button" class="wbwew-arrow is-prev" aria-label="' . esc_attr__( 'Back', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'prev' ) . '</button><button type="button" class="wbwew-arrow is-next" aria-label="' . esc_attr__( 'Next', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'next' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $list ) {
			echo '<ul class="wbwew-items"' . ( $swipe ? ' tabindex="0"' : '' ) . '>';
			foreach ( $list as $i => $p ) {
				echo WBWEW_Card::html( $p, $s, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the parts.
			}
			echo '</ul>';
		} else {
			echo '<p class="wbwew-none">' . esc_html( '' !== $s['none'] ? $s['none'] : __( 'No products found.', 'wbw-woocommerce-widgets' ) ) . '</p>';
		}
		if ( $pager && $pages > 1 && $page <= $pages ) {
			self::pager( $id, $pager, $page, $pages, $s['more'] );
		}
		echo '</div>';
	}

	/** The address of the page with other values. Only what is in the address already is kept. */
	public static function link( $change ) {
		$url = remove_query_arg( array( 'add-to-cart', 'added-to-cart', '_wpnonce' ) );
		foreach ( $change as $k => $v ) {
			$url = null === $v ? remove_query_arg( $k, $url ) : add_query_arg( $k, $v, $url );
		}
		return $url;
	}

	private static function sorter( $s ) {
		$req = WBWEW_Data::request();
		$now = $req['order'] ?? '';
		echo '<form class="wbwew-sort" method="get">';
		self::keep( array( 'ww_order' ) );
		echo '<select name="ww_order" aria-label="' . esc_attr__( 'Sort by', 'wbw-woocommerce-widgets' ) . '"><option value="">' . esc_html__( 'Sort by', 'wbw-woocommerce-widgets' ) . '</option>';
		foreach ( WBWEW_Data::orders() as $k => $l ) {
			if ( 'menu' !== $k ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $now, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
		}
		echo '</select><noscript><button>' . esc_html__( 'Sort', 'wbw-woocommerce-widgets' ) . '</button></noscript></form>';
	}

	/** Hidden fields for the values of the address that a form would lose. */
	public static function keep( $not ) {
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$base = is_string( $k ) ? preg_replace( '/\[.*$/', '', $k ) : '';
			if ( is_string( $v ) && $base && ! in_array( $base, $not, true ) && 0 !== strpos( $base, 'ww_p_' ) && 0 !== strpos( $base, 'add-to-cart' ) ) {
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( wp_unslash( $v ) ) . '">';
			}
		}
	}

	private static function pager( $id, $kind, $page, $pages, $more ) {
		$k   = 'ww_p_' . $id;
		$url = static function ( $n ) use ( $k ) {
			return self::link( array( $k => $n > 1 ? $n : null ) );
		};
		if ( 'numbers' !== $kind ) {
			if ( $page < $pages ) {
				echo '<div class="wbwew-pager is-more" data-kind="' . esc_attr( $kind ) . '"><a class="wbwew-load" href="' . esc_url( $url( $page + 1 ) ) . '" rel="nofollow">' . esc_html( '' !== $more ? $more : __( 'Load more', 'wbw-woocommerce-widgets' ) ) . '</a></div>';
			}
			return;
		}
		echo '<nav class="wbwew-pager" aria-label="' . esc_attr__( 'Pages of products', 'wbw-woocommerce-widgets' ) . '">';
		if ( $page > 1 ) {
			echo '<a href="' . esc_url( $url( $page - 1 ) ) . '" rel="nofollow" aria-label="' . esc_attr__( 'Page before', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'prev' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$last = 0;
		for ( $n = 1; $n <= $pages; $n++ ) {
			if ( 1 !== $n && $pages !== $n && abs( $n - $page ) > 1 ) {
				continue;
			}
			echo $last && $n - $last > 1 ? '<span class="is-gap">…</span>' : '';
			/* translators: %s: page number */
			echo $n === $page ? '<span aria-current="page">' . (int) $n . '</span>' : '<a href="' . esc_url( $url( $n ) ) . '" rel="nofollow" aria-label="' . esc_attr( sprintf( __( 'Page %s', 'wbw-woocommerce-widgets' ), $n ) ) . '">' . (int) $n . '</a>';
			$last = $n;
		}
		if ( $page < $pages ) {
			echo '<a href="' . esc_url( $url( $page + 1 ) ) . '" rel="nofollow" aria-label="' . esc_attr__( 'Next page', 'wbw-woocommerce-widgets' ) . '">' . WBWEW_Parts::icon( 'next' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</nav>';
	}
}

class WBWEW_W_grid extends WBWEW_List {
	const KEY = 'grid';
	protected static function start() {
		return array( 'listen' => 'yes', 'pager' => 'numbers', 'count' => 12 );
	}
}

class WBWEW_W_list extends WBWEW_List {
	const KEY = 'list';
	protected static function start() {
		return array( 'layout' => 'list', 'cols' => 1, 'count' => 6, 'design' => 'line', 'listen' => 'yes', 'pager' => 'more', 'parts' => array( 'cat', 'title', 'rating', 'text', array( 'p' => 'price' ), 'button' ) );
	}
}

class WBWEW_W_carousel extends WBWEW_List {
	const KEY = 'carousel';
	protected static function start() {
		return array( 'layout' => 'carousel', 'count' => 12 );
	}
}

class WBWEW_W_slider extends WBWEW_List {
	const KEY = 'slider';
	protected static function start() {
		return array( 'layout' => 'slider', 'count' => 4, 'design' => 'tint', 'source' => 'featured', 'pic_size' => 'woocommerce_single', 'parts' => array( 'cat', 'title', 'text', array( 'p' => 'price', 'save' => 'percent' ), 'countdown', 'button' ) );
	}
}

class WBWEW_W_masonry extends WBWEW_List {
	const KEY = 'masonry';
	protected static function start() {
		return array( 'layout' => 'masonry', 'count' => 12, 'design' => 'soft', 'listen' => 'yes', 'pager' => 'more', 'pic_size' => 'medium_large' );
	}
}

class WBWEW_W_featured extends WBWEW_List {
	const KEY = 'featured';
	protected static function start() {
		return array( 'source' => 'featured', 'count' => 4 );
	}
}

class WBWEW_W_recent extends WBWEW_List {
	const KEY = 'recent';
	protected static function start() {
		return array( 'source' => 'recent' );
	}
}

class WBWEW_W_best extends WBWEW_List {
	const KEY = 'best';
	protected static function start() {
		return array( 'source' => 'best' );
	}
}

class WBWEW_W_sale extends WBWEW_List {
	const KEY = 'sale';
	protected static function start() {
		return array( 'source' => 'sale', 'parts' => array( 'cat', 'title', array( 'p' => 'price', 'save' => 'percent' ), 'countdown', 'button' ) );
	}
}

class WBWEW_W_related extends WBWEW_List {
	const KEY = 'related';
	protected static function start() {
		return array( 'source' => 'related', 'count' => 4, 'none' => '' );
	}
}

class WBWEW_W_upsell extends WBWEW_List {
	const KEY = 'upsell';
	protected static function start() {
		return array( 'source' => 'upsell', 'count' => 4, 'none' => '' );
	}
}

class WBWEW_W_cross extends WBWEW_List {
	const KEY = 'cross';
	protected static function start() {
		return array( 'source' => 'cross', 'count' => 4, 'none' => '' );
	}
}
