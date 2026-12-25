<?php
/** Elementor widgets for the parts that change by themselves: products, categories, posts, search, cart. @package Borno_Store_Design */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

abstract class BSD_Widget_Base extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'borno' );
	}

	/** Stock, prices and posts change, so Elementor must not cache the output. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function start( $label = 'Content' ) {
		$this->start_controls_section( 'content', array( 'label' => $label ) );
	}

	protected function number( $key, $label, $default, $max = 24 ) {
		$this->add_control( $key, array( 'label' => $label, 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => $max, 'default' => $default ) );
	}
}

class BSD_Widget_Search extends BSD_Widget_Base {
	public function get_name() { return 'bsd-search'; }
	public function get_title() { return 'Borno: Product search'; }
	public function get_icon() { return 'eicon-search'; }

	protected function render() {
		// Borno Orbit Search moves its own bar to just after an element with this class. The form below is used without it.
		?>
		<div class="bsd-search">
			<span class="elementor-location-header bsd-search-slot" hidden></span>
			<form class="bsd-search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="post_type" value="product">
				<input type="search" name="s" placeholder="খাতা, কলম, কাগজ খুঁজুন" aria-label="পণ্য খুঁজুন">
				<button type="submit" aria-label="খুঁজুন"><?php echo bsd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</form>
		</div>
		<?php
	}
}

class BSD_Widget_Tools extends BSD_Widget_Base {
	public function get_name() { return 'bsd-tools'; }
	public function get_title() { return 'Borno: Account, cart and menu button'; }
	public function get_icon() { return 'eicon-cart'; }

	protected function render() {
		echo '<div class="bsd-tools"><a class="bsd-tool" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . bsd_icon( 'user' ) . '<span>অ্যাকাউন্ট</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( is_cart() || is_checkout() ) {
			// WooCommerce hides its cart button on these pages.
			echo '<a class="bsd-tool" href="' . esc_url( wc_get_cart_url() ) . '">' . bsd_icon( 'cart' ) . '<span>কার্ট</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<div class="bsd-tool bsd-cart">' . do_blocks( '<!-- wp:woocommerce/mini-cart {"hasHiddenPrice":true} /-->' ) . '<span aria-hidden="true">কার্ট</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<button type="button" class="bsd-tool bsd-menu-button" aria-expanded="false" aria-controls="bsd-menu">' . bsd_icon( 'menu' ) . '<span>মেনু</span></button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class BSD_Widget_Menu extends BSD_Widget_Base {
	public function get_name() { return 'bsd-menu'; }
	public function get_title() { return 'Borno: Menu'; }
	public function get_icon() { return 'eicon-nav-menu'; }

	protected function register_controls() {
		$this->start( 'Menu' );
		$item = new Repeater();
		$item->add_control( 'label', array( 'label' => 'Text', 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$item->add_control( 'link', array( 'label' => 'Link', 'type' => Controls_Manager::URL ) );
		$this->add_control( 'items', array( 'label' => 'Links', 'type' => Controls_Manager::REPEATER, 'fields' => $item->get_controls(), 'title_field' => '{{{ label }}}' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$here = untrailingslashit( strtok( ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ), '?' ) );
		echo '<nav id="bsd-menu" class="bsd-menu" aria-label="প্রধান মেনু"><ul>';
		foreach ( (array) $this->get_settings_for_display( 'items' ) as $item ) {
			$url = isset( $item['link']['url'] ) ? $item['link']['url'] : '';
			if ( '' === $url || '' === $item['label'] ) {
				continue;
			}
			$full = 0 === strpos( $url, '/' ) ? home_url( $url ) : $url;
			echo '<li><a href="' . esc_url( $full ) . '"' . ( ! is_search() && untrailingslashit( $full ) === $here ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] ) . '</a></li>';
		}
		echo '</ul></nav>';
	}
}

class BSD_Widget_Products extends BSD_Widget_Base {
	public function get_name() { return 'bsd-products'; }
	public function get_title() { return 'Borno: Products'; }
	public function get_icon() { return 'eicon-products'; }

	protected function register_controls() {
		$this->start( 'Products' );
		$this->add_control( 'layout', array( 'label' => 'Layout', 'type' => Controls_Manager::SELECT, 'default' => 'grid', 'options' => array( 'grid' => 'Grid, 4 columns (2 on phones)', 'photos' => 'Three photos with prices' ) ) );
		$this->number( 'count', 'How many', 8 );
		$this->add_control( 'orderby', array( 'label' => 'Show', 'type' => Controls_Manager::SELECT, 'default' => 'popularity', 'options' => array( 'popularity' => 'Best sellers first', 'date' => 'Newest first', 'title' => 'By name' ) ) );
		$this->add_control( 'sale', array( 'label' => 'Only products on sale', 'type' => Controls_Manager::SWITCHER ) );
		$this->add_control( 'ids', array( 'label' => 'Or choose products by ID', 'description' => 'For example: 402, 391, 447', 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->end_controls_section();
	}

	private function products( $s ) {
		$photos = 'photos' === $s['layout'];
		$args   = array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => $photos ? 3 : max( 1, (int) $s['count'] ) );
		$ids    = wp_parse_id_list( isset( $s['ids'] ) ? $s['ids'] : '' );
		if ( $ids ) {
			$found = array_filter( array_map( 'wc_get_product', $ids ), static function ( $p ) { return $p && $p->is_visible(); } );
			if ( ! $photos || count( $found ) >= 3 ) {
				return $photos ? array_slice( $found, 0, 3 ) : $found;
			}
		}
		if ( 'yes' === $s['sale'] ) {
			$args['include'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
		}
		if ( 'popularity' === $s['orderby'] ) {
			$args += array( 'orderby' => array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ), 'meta_key' => 'total_sales' ); // phpcs:ignore WordPress.DB.SlowDBQuery
		} else {
			$args += array( 'orderby' => $s['orderby'], 'order' => 'title' === $s['orderby'] ? 'ASC' : 'DESC' );
		}
		return wc_get_products( $args );
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$products = $this->products( $s );
		if ( ! $products ) {
			return;
		}
		if ( 'photos' === $s['layout'] ) {
			echo '<div class="bsd-photos">';
			foreach ( array_values( $products ) as $i => $p ) {
				echo '<a href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 0 === $i ? 'large' : 'woocommerce_single', array( 'loading' => 'eager', 'fetchpriority' => 0 === $i ? 'high' : 'auto' ) ) . '<span class="bsd-photo-text"><span>' . esc_html( $p->get_name() ) . '</span><b>' . wp_kses_post( wc_price( wc_get_price_to_display( $p ) ) ) . '</b></span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
			return;
		}
		echo '<div class="woocommerce bsd-products"><ul class="products columns-4">';
		$before = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		foreach ( $products as $p ) {
			$GLOBALS['post'] = get_post( $p->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $GLOBALS['post'] );
			wc_get_template_part( 'content', 'product' );
		}
		$GLOBALS['post'] = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $before ) {
			setup_postdata( $before );
		}
		echo '</ul></div>';
	}
}

class BSD_Widget_Categories extends BSD_Widget_Base {
	public function get_name() { return 'bsd-categories'; }
	public function get_title() { return 'Borno: Product categories'; }
	public function get_icon() { return 'eicon-product-categories'; }

	protected function register_controls() {
		$this->start( 'Categories' );
		$this->number( 'count', 'How many', 8 );
		$this->add_control( 'empty', array( 'label' => 'Show empty categories', 'type' => Controls_Manager::SWITCHER ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'orderby' => 'count', 'order' => 'DESC', 'number' => max( 1, (int) $s['count'] ), 'hide_empty' => 'yes' !== $s['empty'], 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return;
		}
		echo '<ul class="bsd-cats">';
		foreach ( $terms as $t ) {
			$img = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$pic = $img ? wp_get_attachment_image( $img, 'woocommerce_single', false, array( 'alt' => '', 'sizes' => '(max-width: 767px) 46vw, 290px' ) ) : wc_placeholder_img();
			echo '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . $pic . '<span class="bsd-cat-name">' . esc_html( $t->name ) . '</span><span class="bsd-cat-count">' . esc_html( bsd_digits( $t->count ) ) . 'টি পণ্য</span></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ul>';
	}
}

class BSD_Widget_Posts extends BSD_Widget_Base {
	public function get_name() { return 'bsd-posts'; }
	public function get_title() { return 'Borno: Blog posts'; }
	public function get_icon() { return 'eicon-post-list'; }

	protected function register_controls() {
		$this->start( 'Blog posts' );
		$this->number( 'count', 'How many', 4 );
		$this->end_controls_section();
	}

	protected function render() {
		$posts = get_posts( array( 'numberposts' => max( 1, (int) $this->get_settings_for_display( 'count' ) ) ) );
		if ( ! $posts ) {
			return;
		}
		echo '<ul class="bsd-posts">';
		foreach ( $posts as $post ) {
			$cats = get_the_category( $post->ID );
			echo '<li><a class="bsd-post-pic" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '', 'sizes' => '(max-width: 767px) 46vw, 290px' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<p class="bsd-post-meta">' . ( $cats ? '<a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>' : '' ) . '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( bsd_date( $post ) ) . '</time></p>';
			echo '<h3><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3></li>';
		}
		echo '</ul>';
	}
}

class BSD_Widget_Topics extends BSD_Widget_Base {
	public function get_name() { return 'bsd-topics'; }
	public function get_title() { return 'Borno: Blog topics'; }
	public function get_icon() { return 'eicon-tags'; }

	protected function register_controls() {
		$this->start( 'Topics' );
		$this->number( 'count', 'How many', 9 );
		$this->end_controls_section();
	}

	protected function render() {
		echo bsd_topics( max( 1, (int) $this->get_settings_for_display( 'count' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class BSD_Widget_Newsletter extends BSD_Widget_Base {
	public function get_name() { return 'bsd-newsletter'; }
	public function get_title() { return 'Borno: Newsletter form'; }
	public function get_icon() { return 'eicon-email-field'; }

	protected function register_controls() {
		$this->start( 'Newsletter' );
		$this->add_control( 'placeholder', array( 'label' => 'Text in the email box', 'type' => Controls_Manager::TEXT, 'default' => 'আপনার ইমেইল লিখুন' ) );
		$this->add_control( 'button', array( 'label' => 'Button', 'type' => Controls_Manager::TEXT, 'default' => 'সাবস্ক্রাইব করুন' ) );
		$this->add_control( 'success', array( 'label' => 'Message after signing up', 'type' => Controls_Manager::TEXTAREA, 'default' => 'ধন্যবাদ! ইমেইলে পাঠানো লিংকে ক্লিক করে সাবস্ক্রিপশন নিশ্চিত করুন।' ) );
		$this->end_controls_section();
	}

	protected function render() {
		if ( ! shortcode_exists( 'jetpack_subscription_form' ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p class="bsd-admin-note">Turn on Newsletter in Jetpack to show the form. Only you can see this message.</p>';
			}
			return;
		}
		$s = $this->get_settings_for_display();
		echo '<div class="bsd-newsletter">' . jetpack_do_subscription_form( // phpcs:ignore WordPress.Security.EscapeOutput
			array(
				'title'                  => '',
				'subscribe_text'         => '',
				'subscribe_placeholder'  => $s['placeholder'],
				'subscribe_button'       => $s['button'],
				'success_message'        => $s['success'],
				'show_subscribers_total' => false,
			)
		) . '</div>';
	}
}
