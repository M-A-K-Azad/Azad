<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Options {

	const OPTION = 'wbwflc_options';

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), multi (choices, several), pages, cats, menu, number (min, max), color, text (hint: the standard text), html, lines, image, css.
	 */
	public static function schema() {
		return array(
			'enabled'      => array( 'general', 'check', 1, __( 'Use the side cart in my store', 'wbw-side-cart' ) ),
			'after'        => array( 'general', 'select', 'open', __( 'After a product is added', 'wbw-side-cart' ), array( 'choices' => array( 'open' => __( 'Open the side cart', 'wbw-side-cart' ), 'notice' => __( 'Show a short notice', 'wbw-side-cart' ), 'none' => __( 'Only change the number on the button', 'wbw-side-cart' ) ) ) ),
			'ajax'         => array( 'general', 'check', 1, __( 'On product pages, add to the cart without reloading the page', 'wbw-side-cart' ) ),
			'links'        => array( 'general', 'check', 0, __( 'Cart links of my theme open the side cart', 'wbw-side-cart' ), array( 'help' => __( 'For the cart icon in your header and any other link to the cart page. In block themes, the Mini-Cart keeps its own drawer.', 'wbw-side-cart' ) ) ),
			'menu'         => array( 'general', 'menu', '', __( 'Cart button at the end of a menu', 'wbw-side-cart' ), array( 'help' => __( 'In block themes, use the shortcode [wbw_side_cart] instead.', 'wbw-side-cart' ) ) ),
			'counts'       => array( 'general', 'select', 'pieces', __( 'The number shows', 'wbw-side-cart' ), array( 'choices' => array( 'pieces' => __( 'All pieces', 'wbw-side-cart' ), 'products' => __( 'Different products', 'wbw-side-cart' ) ) ) ),

			'fab'          => array( 'button', 'select', 'always', __( 'Floating cart button', 'wbw-side-cart' ), array( 'choices' => array( 'always' => __( 'Always', 'wbw-side-cart' ), 'filled' => __( 'Only when there is something in the cart', 'wbw-side-cart' ), 'never' => __( 'Never', 'wbw-side-cart' ) ) ) ),
			'place'        => array( 'button', 'select', 'br', __( 'Place', 'wbw-side-cart' ), array( 'choices' => array( 'br' => __( 'Bottom right', 'wbw-side-cart' ), 'bl' => __( 'Bottom left', 'wbw-side-cart' ), 'mr' => __( 'Middle right', 'wbw-side-cart' ), 'ml' => __( 'Middle left', 'wbw-side-cart' ), 'tr' => __( 'Top right', 'wbw-side-cart' ), 'tl' => __( 'Top left', 'wbw-side-cart' ) ) ) ),
			'x'            => array( 'button', 'number', 24, __( 'Distance from the side (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 300, 'var' => '--wbwflc-x', 'unit' => 'px' ) ),
			'y'            => array( 'button', 'number', 24, __( 'Distance from the top or bottom (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 500, 'var' => '--wbwflc-y', 'unit' => 'px' ) ),
			'icon'         => array( 'button', 'select', 'cart', __( 'Icon', 'wbw-side-cart' ), array( 'choices' => array( 'cart' => __( 'Cart', 'wbw-side-cart' ), 'bag' => __( 'Bag', 'wbw-side-cart' ), 'basket' => __( 'Basket', 'wbw-side-cart' ), 'trolley' => __( 'Trolley', 'wbw-side-cart' ), 'box' => __( 'Box', 'wbw-side-cart' ) ) ) ),
			'icon_img'     => array( 'button', 'image', 0, __( 'Own icon', 'wbw-side-cart' ) ),
			'shape'        => array( 'button', 'select', 'round', __( 'Shape', 'wbw-side-cart' ), array( 'choices' => array( 'round' => __( 'Round', 'wbw-side-cart' ), 'soft' => __( 'Square with soft corners', 'wbw-side-cart' ), 'pill' => __( 'Wide, with rounded ends', 'wbw-side-cart' ), 'tab' => __( 'Tab at the edge of the screen', 'wbw-side-cart' ) ) ) ),
			'size'         => array( 'button', 'number', 62, __( 'Size (px)', 'wbw-side-cart' ), array( 'min' => 36, 'max' => 120, 'var' => '--wbwflc-s', 'unit' => 'px' ) ),
			'isize'        => array( 'button', 'number', 28, __( 'Icon size (px)', 'wbw-side-cart' ), array( 'min' => 12, 'max' => 80, 'var' => '--wbwflc-i', 'unit' => 'px' ) ),
			'count'        => array( 'button', 'check', 1, __( 'Show the number of products', 'wbw-side-cart' ) ),
			'sum'          => array( 'button', 'check', 1, __( 'Show the subtotal', 'wbw-side-cart' ) ),
			'label'        => array( 'button', 'text', '', __( 'Text on the button', 'wbw-side-cart' ), array( 'hint' => '', 'help' => __( 'Empty: no text.', 'wbw-side-cart' ) ) ),
			'anim_add'     => array( 'button', 'select', 'bounce', __( 'When a product is added, the button', 'wbw-side-cart' ), array( 'choices' => array( 'none' => __( 'Stays still', 'wbw-side-cart' ), 'bounce' => __( 'Jumps', 'wbw-side-cart' ), 'shake' => __( 'Shakes', 'wbw-side-cart' ), 'pulse' => __( 'Pulses', 'wbw-side-cart' ), 'fly' => __( 'Catches the product picture', 'wbw-side-cart' ) ) ) ),
			'c_fab'        => array( 'button', 'color', '#111827', __( 'Button', 'wbw-side-cart' ), array( 'var' => '--wbwflc-fb' ) ),
			'c_fab_t'      => array( 'button', 'color', '#ffffff', __( 'Icon and text', 'wbw-side-cart' ), array( 'var' => '--wbwflc-ft' ) ),
			'c_badge'      => array( 'button', 'color', '#0f766e', __( 'Background of the number', 'wbw-side-cart' ), array( 'var' => '--wbwflc-nb' ) ),
			'c_badge_t'    => array( 'button', 'color', '#ffffff', __( 'Number', 'wbw-side-cart' ), array( 'var' => '--wbwflc-nt' ) ),

			'layout'       => array( 'design', 'select', 'panel', __( 'Layout', 'wbw-side-cart' ), array( 'choices' => array( 'panel' => __( 'Panel at the side', 'wbw-side-cart' ), 'sheet' => __( 'Sheet from the bottom', 'wbw-side-cart' ), 'popup' => __( 'Popup in the middle', 'wbw-side-cart' ), 'drop' => __( 'Small window in the corner', 'wbw-side-cart' ) ) ) ),
			'side'         => array( 'design', 'select', 'right', __( 'Side', 'wbw-side-cart' ), array( 'choices' => array( 'right' => __( 'Right', 'wbw-side-cart' ), 'left' => __( 'Left', 'wbw-side-cart' ) ), 'help' => __( 'For the panel and the small window.', 'wbw-side-cart' ) ) ),
			'width'        => array( 'design', 'number', 430, __( 'Width (px)', 'wbw-side-cart' ), array( 'min' => 280, 'max' => 1200, 'var' => '--wbwflc-w', 'unit' => 'px', 'help' => __( 'The sheet always has the full width of the screen.', 'wbw-side-cart' ) ) ),
			'items'        => array( 'design', 'select', 'list', __( 'Products', 'wbw-side-cart' ), array( 'choices' => array( 'list' => __( 'Picture on the left', 'wbw-side-cart' ), 'compact' => __( 'Small rows', 'wbw-side-cart' ), 'cards' => __( 'Cards with a border', 'wbw-side-cart' ), 'big' => __( 'Two next to each other, large pictures', 'wbw-side-cart' ) ) ) ),
			'pic'          => array( 'design', 'number', 84, __( 'Picture size (px)', 'wbw-side-cart' ), array( 'min' => 36, 'max' => 200, 'var' => '--wbwflc-p', 'unit' => 'px' ) ),
			'fit'          => array( 'design', 'select', 'cover', __( 'Pictures', 'wbw-side-cart' ), array( 'choices' => array( 'cover' => __( 'Fill the square', 'wbw-side-cart' ), 'contain' => __( 'Show the whole picture', 'wbw-side-cart' ) ) ) ),
			'stepper'      => array( 'design', 'select', 'joined', __( 'Quantity buttons', 'wbw-side-cart' ), array( 'choices' => array( 'joined' => __( 'Joined box', 'wbw-side-cart' ), 'round' => __( 'Round buttons', 'wbw-side-cart' ), 'square' => __( 'Separate boxes', 'wbw-side-cart' ), 'plain' => __( 'Without borders', 'wbw-side-cart' ), 'side' => __( 'Arrows beside the number', 'wbw-side-cart' ) ) ) ),
			'btns'         => array( 'design', 'select', 'stack', __( 'Buttons', 'wbw-side-cart' ), array( 'choices' => array( 'stack' => __( 'Below each other', 'wbw-side-cart' ), 'row' => __( 'Next to each other', 'wbw-side-cart' ) ) ) ),
			'radius'       => array( 'design', 'number', 0, __( 'Corners of the side cart (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwflc-r', 'unit' => 'px' ) ),
			'bradius'      => array( 'design', 'number', 8, __( 'Corners of buttons and pictures (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwflc-br', 'unit' => 'px' ) ),
			'family'       => array( 'design', 'select', 'theme', __( 'Font', 'wbw-side-cart' ), array( 'choices' => array( 'theme' => __( 'As in my theme', 'wbw-side-cart' ), 'system' => __( 'Plain (font of the device)', 'wbw-side-cart' ), 'serif' => __( 'With serifs', 'wbw-side-cart' ) ) ) ),
			'f_title'      => array( 'design', 'number', 21, __( 'Title size (px)', 'wbw-side-cart' ), array( 'min' => 14, 'max' => 40, 'var' => '--wbwflc-f1', 'unit' => 'px' ) ),
			'f_text'       => array( 'design', 'number', 15, __( 'Text size (px)', 'wbw-side-cart' ), array( 'min' => 12, 'max' => 24, 'var' => '--wbwflc-f2', 'unit' => 'px' ) ),
			'weight'       => array( 'design', 'select', '600', __( 'Product names', 'wbw-side-cart' ), array( 'choices' => array( '400' => __( 'Normal', 'wbw-side-cart' ), '600' => __( 'Semi-bold', 'wbw-side-cart' ), '700' => __( 'Bold', 'wbw-side-cart' ) ), 'var' => '--wbwflc-fw' ) ),
			'c_bg'         => array( 'design', 'color', '#ffffff', __( 'Background', 'wbw-side-cart' ), array( 'var' => '--wbwflc-bg' ) ),
			'c_text'       => array( 'design', 'color', '#1f2937', __( 'Text', 'wbw-side-cart' ), array( 'var' => '--wbwflc-tx' ) ),
			'c_soft'       => array( 'design', 'color', '#5b6472', __( 'Small text', 'wbw-side-cart' ), array( 'var' => '--wbwflc-sf' ) ),
			'c_line'       => array( 'design', 'color', '#e5e7eb', __( 'Lines', 'wbw-side-cart' ), array( 'var' => '--wbwflc-ln' ) ),
			'c_head'       => array( 'design', 'color', '#ffffff', __( 'Background of the title', 'wbw-side-cart' ), array( 'var' => '--wbwflc-hb' ) ),
			'c_head_t'     => array( 'design', 'color', '#1f2937', __( 'Title', 'wbw-side-cart' ), array( 'var' => '--wbwflc-ht' ) ),
			'c_btn'        => array( 'design', 'color', '#111827', __( 'Main button', 'wbw-side-cart' ), array( 'var' => '--wbwflc-b1' ) ),
			'c_btn_t'      => array( 'design', 'color', '#ffffff', __( 'Text on the main button', 'wbw-side-cart' ), array( 'var' => '--wbwflc-t1' ) ),
			'c_btn2'       => array( 'design', 'color', '#eef0f3', __( 'Other buttons', 'wbw-side-cart' ), array( 'var' => '--wbwflc-b2' ) ),
			'c_btn2_t'     => array( 'design', 'color', '#1f2937', __( 'Text on other buttons', 'wbw-side-cart' ), array( 'var' => '--wbwflc-t2' ) ),
			'c_acc'        => array( 'design', 'color', '#0f766e', __( 'Highlights, such as savings', 'wbw-side-cart' ), array( 'var' => '--wbwflc-ac' ) ),
			'c_back'       => array( 'design', 'color', '#0b1220', __( 'Colour over the page', 'wbw-side-cart' ), array( 'var' => '--wbwflc-bk' ) ),
			'dim'          => array( 'design', 'number', 55, __( 'Strength of that colour (%)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 95, 'var' => '--wbwflc-bo', 'unit' => '%' ) ),

			's_pic'        => array( 'content', 'check', 1, __( 'Picture', 'wbw-side-cart' ) ),
			's_link'       => array( 'content', 'check', 1, __( 'Link names and pictures to the product page', 'wbw-side-cart' ) ),
			's_meta'       => array( 'content', 'check', 1, __( 'Chosen variation and other details', 'wbw-side-cart' ) ),
			's_price'      => array( 'content', 'check', 1, __( 'Price of one piece', 'wbw-side-cart' ) ),
			's_total'      => array( 'content', 'check', 1, __( 'Price of the row', 'wbw-side-cart' ) ),
			's_save'       => array( 'content', 'check', 1, __( 'What the shopper saves', 'wbw-side-cart' ) ),
			's_low'        => array( 'content', 'check', 1, __( '“Only 2 left” when stock is low', 'wbw-side-cart' ) ),
			's_qty'        => array( 'content', 'check', 1, __( 'Buttons to change the quantity', 'wbw-side-cart' ) ),
			's_remove'     => array( 'content', 'check', 1, __( 'Button to remove a product', 'wbw-side-cart' ) ),
			's_undo'       => array( 'content', 'check', 1, __( 'Offer to undo after a product is removed', 'wbw-side-cart' ) ),
			's_clear'      => array( 'content', 'check', 0, __( 'Link to empty the whole cart', 'wbw-side-cart' ) ),
			'coupon'       => array( 'content', 'check', 1, __( 'Coupon field', 'wbw-side-cart' ), array( 'help' => __( 'Shown while coupons are on in WooCommerce → Settings → General.', 'wbw-side-cart' ) ) ),
			'offers'       => array( 'content', 'text', '', __( 'Coupon codes to suggest', 'wbw-side-cart' ), array( 'hint' => __( 'WELCOME10, SUMMER', 'wbw-side-cart' ), 'help' => __( 'Shoppers use them with one click. Codes that are not valid for the cart are not shown.', 'wbw-side-cart' ) ) ),
			'note'         => array( 'content', 'check', 1, __( 'Note to the order', 'wbw-side-cart' ), array( 'help' => __( 'The text is in the order, where WooCommerce shows the note of the customer.', 'wbw-side-cart' ) ) ),
			'sums'         => array( 'content', 'select', 'short', __( 'Amounts', 'wbw-side-cart' ), array( 'choices' => array( 'short' => __( 'Subtotal and discounts', 'wbw-side-cart' ), 'full' => __( 'Subtotal, discounts, shipping, taxes and total', 'wbw-side-cart' ) ) ) ),
			'b_go'         => array( 'content', 'check', 1, __( 'Button: checkout', 'wbw-side-cart' ) ),
			'b_cart'       => array( 'content', 'check', 1, __( 'Button: cart page', 'wbw-side-cart' ) ),
			'b_shop'       => array( 'content', 'check', 1, __( 'Button: continue shopping', 'wbw-side-cart' ) ),
			'shop_to'      => array( 'content', 'select', 'close', __( 'Continue shopping', 'wbw-side-cart' ), array( 'choices' => array( 'close' => __( 'Closes the side cart', 'wbw-side-cart' ), 'shop' => __( 'Opens the shop page', 'wbw-side-cart' ) ) ) ),
			't_title'      => array( 'content', 'text', '', __( 'Title', 'wbw-side-cart' ), array( 'hint' => __( 'Your cart', 'wbw-side-cart' ) ) ),
			't_go'         => array( 'content', 'text', '', __( 'Checkout button', 'wbw-side-cart' ), array( 'hint' => __( 'Checkout', 'wbw-side-cart' ) ) ),
			't_cart'       => array( 'content', 'text', '', __( 'Cart page button', 'wbw-side-cart' ), array( 'hint' => __( 'View cart', 'wbw-side-cart' ) ) ),
			't_shop'       => array( 'content', 'text', '', __( 'Continue shopping button', 'wbw-side-cart' ), array( 'hint' => __( 'Continue shopping', 'wbw-side-cart' ) ) ),
			't_foot'       => array( 'content', 'text', '', __( 'Line below the amounts', 'wbw-side-cart' ), array( 'hint' => __( 'Shipping and taxes are calculated at checkout.', 'wbw-side-cart' ) ) ),
			't_empty'      => array( 'content', 'text', '', __( 'Empty cart: heading', 'wbw-side-cart' ), array( 'hint' => __( 'Your cart is empty', 'wbw-side-cart' ) ) ),
			't_empty2'     => array( 'content', 'text', '', __( 'Empty cart: text', 'wbw-side-cart' ), array( 'hint' => __( 'Find something you like in our shop.', 'wbw-side-cart' ) ) ),
			't_toshop'     => array( 'content', 'text', '', __( 'Empty cart: button', 'wbw-side-cart' ), array( 'hint' => __( 'Go to the shop', 'wbw-side-cart' ) ) ),
			'own_top'      => array( 'content', 'html', '', __( 'Own content at the top', 'wbw-side-cart' ), array( 'help' => __( 'Text, simple HTML and shortcodes, for example of an Elementor template.', 'wbw-side-cart' ) ) ),
			'own_foot'     => array( 'content', 'html', '', __( 'Own content below the buttons', 'wbw-side-cart' ), array( 'help' => __( 'For example your return policy or payment logos.', 'wbw-side-cart' ) ) ),
			'own_empty'    => array( 'content', 'html', '', __( 'Own content in the empty cart', 'wbw-side-cart' ) ),

			'goal'         => array( 'offers', 'select', 'wc', __( 'Free shipping bar', 'wbw-side-cart' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-side-cart' ), 'wc' => __( 'Use the amount from my shipping settings', 'wbw-side-cart' ), 'own' => __( 'Use my own amount', 'wbw-side-cart' ) ), 'help' => __( 'The first choice finds the free shipping method for the address of the shopper in WooCommerce → Settings → Shipping, with its minimum amount.', 'wbw-side-cart' ) ) ),
			'goal_own'     => array( 'offers', 'number', 50, __( 'Own amount', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 1000000, 'help' => __( 'This only changes the bar. Set up the free shipping itself in WooCommerce.', 'wbw-side-cart' ) ) ),
			'goal_place'   => array( 'offers', 'select', 'top', __( 'Place', 'wbw-side-cart' ), array( 'choices' => array( 'top' => __( 'Above the products', 'wbw-side-cart' ), 'foot' => __( 'Above the buttons', 'wbw-side-cart' ) ) ) ),
			't_goal'       => array( 'offers', 'text', '', __( 'Text', 'wbw-side-cart' ), array( 'hint' => __( 'Only {amount} more for free shipping', 'wbw-side-cart' ), 'help' => __( '{amount} is what is still missing.', 'wbw-side-cart' ) ) ),
			't_goal_ok'    => array( 'offers', 'text', '', __( 'Text when it is reached', 'wbw-side-cart' ), array( 'hint' => __( 'You get free shipping!', 'wbw-side-cart' ) ) ),
			'c_goal'       => array( 'offers', 'color', '#0f766e', __( 'Bar', 'wbw-side-cart' ), array( 'var' => '--wbwflc-gb' ) ),
			'c_goal_bg'    => array( 'offers', 'color', '#e5e7eb', __( 'Background of the bar', 'wbw-side-cart' ), array( 'var' => '--wbwflc-gg' ) ),
			'recs'         => array( 'offers', 'select', 'cross', __( 'Product suggestions', 'wbw-side-cart' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-side-cart' ), 'cross' => __( 'Cross-sells chosen on the products', 'wbw-side-cart' ), 'bought' => __( 'Often bought together, from your orders', 'wbw-side-cart' ), 'upsell' => __( 'Upsells chosen on the products', 'wbw-side-cart' ), 'related' => __( 'Related products', 'wbw-side-cart' ), 'popular' => __( 'Best sellers', 'wbw-side-cart' ) ), 'help' => __( 'Choose cross-sells and upsells on each product, in the Linked Products tab.', 'wbw-side-cart' ) ) ),
			'recs_fill'    => array( 'offers', 'check', 1, __( 'When there are too few, add related products', 'wbw-side-cart' ) ),
			'recs_n'       => array( 'offers', 'number', 6, __( 'How many', 'wbw-side-cart' ), array( 'min' => 1, 'max' => 20 ) ),
			'recs_look'    => array( 'offers', 'select', 'slide', __( 'Show them', 'wbw-side-cart' ), array( 'choices' => array( 'slide' => __( 'Next to each other, to swipe', 'wbw-side-cart' ), 'list' => __( 'Below each other', 'wbw-side-cart' ) ) ) ),
			'recs_empty'   => array( 'offers', 'check', 1, __( 'Show best sellers in the empty cart', 'wbw-side-cart' ) ),
			't_recs'       => array( 'offers', 'text', '', __( 'Heading', 'wbw-side-cart' ), array( 'hint' => __( 'You may also like', 'wbw-side-cart' ) ) ),

			'anim'         => array( 'motion', 'select', 'slide', __( 'The side cart opens with', 'wbw-side-cart' ), array( 'choices' => array( 'none' => __( 'No animation', 'wbw-side-cart' ), 'slide' => __( 'Slide in', 'wbw-side-cart' ), 'spring' => __( 'Slide in with a small bounce', 'wbw-side-cart' ), 'fade' => __( 'Fade', 'wbw-side-cart' ), 'zoom' => __( 'Zoom', 'wbw-side-cart' ) ), 'help' => __( 'Visitors who prefer less motion on their device see none.', 'wbw-side-cart' ) ) ),
			'speed'        => array( 'motion', 'number', 300, __( 'Speed (thousandths of a second)', 'wbw-side-cart' ), array( 'min' => 50, 'max' => 1500, 'var' => '--wbwflc-ms', 'unit' => 'ms' ) ),
			'cascade'      => array( 'motion', 'check', 0, __( 'Products appear one after the other', 'wbw-side-cart' ) ),
			't_added'      => array( 'motion', 'text', '', __( 'Notice after a product is added', 'wbw-side-cart' ), array( 'hint' => __( '{product} was added to your cart.', 'wbw-side-cart' ), 'help' => __( 'For “Show a short notice” on the General tab. {product} is the name.', 'wbw-side-cart' ) ) ),
			'n_place'      => array( 'motion', 'select', 'top', __( 'Place of the notice', 'wbw-side-cart' ), array( 'choices' => array( 'top' => __( 'Top right', 'wbw-side-cart' ), 'topleft' => __( 'Top left', 'wbw-side-cart' ), 'mid' => __( 'Top centre', 'wbw-side-cart' ), 'bottom' => __( 'Bottom centre', 'wbw-side-cart' ) ) ) ),
			'n_time'       => array( 'motion', 'number', 5, __( 'Show the notice for (seconds)', 'wbw-side-cart' ), array( 'min' => 2, 'max' => 30 ) ),

			'm_layout'     => array( 'mobile', 'select', 'full', __( 'Side cart on phones', 'wbw-side-cart' ), array( 'choices' => array( 'full' => __( 'Full screen', 'wbw-side-cart' ), 'panel' => __( 'Panel at the side', 'wbw-side-cart' ), 'sheet' => __( 'Comes up from the bottom', 'wbw-side-cart' ) ) ) ),
			'm_fab'        => array( 'mobile', 'select', 'same', __( 'Cart button on phones', 'wbw-side-cart' ), array( 'choices' => array( 'same' => __( 'As on computers', 'wbw-side-cart' ), 'bar' => __( 'Bar at the bottom of the screen', 'wbw-side-cart' ), 'hide' => __( 'Hidden', 'wbw-side-cart' ) ) ) ),
			'm_place'      => array( 'mobile', 'select', 'br', __( 'Place', 'wbw-side-cart' ), array( 'choices' => array( 'br' => __( 'Bottom right', 'wbw-side-cart' ), 'bl' => __( 'Bottom left', 'wbw-side-cart' ), 'mr' => __( 'Middle right', 'wbw-side-cart' ), 'ml' => __( 'Middle left', 'wbw-side-cart' ), 'tr' => __( 'Top right', 'wbw-side-cart' ), 'tl' => __( 'Top left', 'wbw-side-cart' ) ) ) ),
			'm_x'          => array( 'mobile', 'number', 16, __( 'Distance from the side (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 150, 'var' => '--wbwflc-mx', 'unit' => 'px' ) ),
			'm_y'          => array( 'mobile', 'number', 16, __( 'Distance from the top or bottom (px)', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 400, 'var' => '--wbwflc-my', 'unit' => 'px', 'help' => __( 'Make it larger when your theme has a bar at the bottom.', 'wbw-side-cart' ) ) ),
			'm_size'       => array( 'mobile', 'number', 56, __( 'Button size (px)', 'wbw-side-cart' ), array( 'min' => 36, 'max' => 100, 'var' => '--wbwflc-mz', 'unit' => 'px' ) ),
			'm_pic'        => array( 'mobile', 'number', 76, __( 'Picture size (px)', 'wbw-side-cart' ), array( 'min' => 36, 'max' => 160, 'var' => '--wbwflc-mp', 'unit' => 'px' ) ),
			'm_text'       => array( 'mobile', 'number', 15, __( 'Text size (px)', 'wbw-side-cart' ), array( 'min' => 12, 'max' => 24, 'var' => '--wbwflc-mf', 'unit' => 'px' ) ),
			'm_swipe'      => array( 'mobile', 'check', 1, __( 'Swipe to close', 'wbw-side-cart' ) ),
			'm_back'       => array( 'mobile', 'check', 1, __( 'The Back button of the phone closes the side cart', 'wbw-side-cart' ) ),

			'hide_on'      => array( 'rules', 'multi', array( 'cart', 'checkout' ), __( 'Hide on', 'wbw-side-cart' ), array( 'choices' => array( 'home' => __( 'Home page', 'wbw-side-cart' ), 'shop' => __( 'Shop page', 'wbw-side-cart' ), 'cat' => __( 'Product categories, tags and brands', 'wbw-side-cart' ), 'product' => __( 'Product pages', 'wbw-side-cart' ), 'cart' => __( 'Cart page', 'wbw-side-cart' ), 'checkout' => __( 'Checkout and thank-you page', 'wbw-side-cart' ), 'account' => __( 'Account pages', 'wbw-side-cart' ), 'blog' => __( 'Blog', 'wbw-side-cart' ), 'page' => __( 'Other pages', 'wbw-side-cart' ) ) ) ),
			'hide_pages'   => array( 'rules', 'pages', array(), __( 'Hide on these pages', 'wbw-side-cart' ) ),
			'hide_urls'    => array( 'rules', 'lines', '', __( 'Hide when the address contains', 'wbw-side-cart' ), array( 'help' => __( 'One part of an address per line, for example /landing/.', 'wbw-side-cart' ) ) ),
			'only_urls'    => array( 'rules', 'lines', '', __( 'Show only when the address contains', 'wbw-side-cart' ), array( 'help' => __( 'Empty: everywhere, except for the pages above.', 'wbw-side-cart' ) ) ),
			'hide_cats'    => array( 'rules', 'cats', array(), __( 'Hide for products and pages of these categories', 'wbw-side-cart' ) ),
			'users'        => array( 'rules', 'select', 'all', __( 'Visitors', 'wbw-side-cart' ), array( 'choices' => array( 'all' => __( 'Everybody', 'wbw-side-cart' ), 'guest' => __( 'Only visitors without an account', 'wbw-side-cart' ), 'user' => __( 'Only customers with an account', 'wbw-side-cart' ) ) ) ),
			'device'       => array( 'rules', 'select', 'all', __( 'Devices', 'wbw-side-cart' ), array( 'choices' => array( 'all' => __( 'All', 'wbw-side-cart' ), 'desk' => __( 'Only computers and tablets', 'wbw-side-cart' ), 'phone' => __( 'Only phones', 'wbw-side-cart' ) ) ) ),
			'from'         => array( 'rules', 'number', 0, __( 'Show the floating button from a cart value of', 'wbw-side-cart' ), array( 'min' => 0, 'max' => 1000000 ) ),

			'z'            => array( 'advanced', 'number', 999990, __( 'Layer (z-index)', 'wbw-side-cart' ), array( 'min' => 1, 'max' => 2147483000, 'var' => '--wbwflc-z', 'unit' => '', 'help' => __( 'Make it larger when something of your theme lies on top of the side cart.', 'wbw-side-cart' ) ) ),
			'css'          => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-side-cart' ), array( 'help' => __( 'Only administrators can change it.', 'wbw-side-cart' ) ) ),
			'delete_data'  => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all settings and the license key', 'wbw-side-cart' ) ),
		);
	}

	public static function defaults() {
		return array_map(
			static function ( $f ) {
				return $f[2];
			},
			self::schema()
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			$defaults    = self::defaults();
			self::$cache = array_intersect_key( ( is_array( $saved ) ? $saved : array() ) + $defaults, $defaults );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		return self::all()[ $key ];
	}

	/** The owner's text, or the standard one in the language of the page. */
	public static function text( $key ) {
		$own = self::get( $key );
		return '' !== $own ? $own : self::schema()[ $key ][4]['hint'];
	}

	public static function flush() {
		self::$cache = null;
	}

	/** Checks every value. Used for the form, for imports and for anything else that saves the option. */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		$was = get_option( self::OPTION, array() );
		foreach ( self::schema() as $key => $f ) {
			$extra = isset( $f[4] ) ? $f[4] : array();
			$list  = isset( $in[ $key ] ) && is_array( $in[ $key ] ) ? array_filter( $in[ $key ], 'is_scalar' ) : array();
			$v     = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? $in[ $key ] : null;
			switch ( $f[1] ) {
				case 'check':
					$out[ $key ] = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$out[ $key ] = is_numeric( $v ) ? min( $extra['max'], max( $extra['min'], (int) round( (float) $v ) ) ) : $f[2];
					break;
				case 'image':
					$out[ $key ] = null !== $v && wp_attachment_is_image( absint( $v ) ) ? absint( $v ) : 0;
					break;
				case 'select':
					$out[ $key ] = null !== $v && isset( $extra['choices'][ $v ] ) ? (string) $v : $f[2];
					break;
				case 'color':
					$c           = null === $v ? '' : sanitize_hex_color( trim( (string) $v ) );
					$out[ $key ] = $c ? $c : $f[2];
					break;
				case 'text':
					$out[ $key ] = null === $v ? '' : sanitize_text_field( (string) $v );
					break;
				case 'multi':
					$out[ $key ] = array_values( array_intersect( array_keys( $extra['choices'] ), array_map( 'strval', $list ) ) );
					break;
				case 'pages':
				case 'cats':
					$out[ $key ] = array_values( array_unique( array_filter( array_map( 'absint', $list ) ) ) );
					break;
				case 'menu':
					$out[ $key ] = null === $v ? '' : sanitize_key( (string) $v );
					break;
				case 'html':
					$out[ $key ] = null === $v ? '' : trim( wp_kses_post( (string) $v ) );
					break;
				case 'lines':
					$out[ $key ] = null === $v ? '' : implode( "\n", array_unique( array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( (string) $v ) ) ) ) ) );
					break;
				case 'css':
					// No tags, so the text cannot leave the style element. Shop managers keep the administrator's text.
					$out[ $key ] = current_user_can( 'manage_options' ) || ! did_action( 'admin_init' )
						? ( null === $v ? '' : trim( str_replace( '<', '', wp_strip_all_tags( (string) $v ) ) ) )
						: ( is_array( $was ) && isset( $was[ $key ] ) ? $was[ $key ] : '' );
					break;
			}
		}
		self::flush();
		return $out;
	}

	/** The CSS variables, the colours that otherwise come from the theme, and the owner's own CSS. */
	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		return ':root{' . $css . '}' . $o['css'];
	}
}
