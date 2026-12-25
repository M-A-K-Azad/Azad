<?php
/**
 * The Elementor layouts: containers with Elementor's own heading, text, button, image, icon box and icon list
 * widgets, plus this plugin's widgets for live content.
 *
 * @package Borno_Store_Design
 */

defined( 'ABSPATH' ) || exit;

class BSD_Layouts {

	const KEYS  = array( 'home', 'header', 'footer', 'blog' );
	const BLUE  = '#12419B';
	const DARK  = '#0B2A66';
	const INK   = '#1C2433';
	const MUTED = '#525E75';
	const WASH  = '#F2F6FC';
	const SUN   = '#FFC72C';

	private static $n = 0;
	private static $key = '';

	public static function id( $key ) {
		$ids = (array) get_option( 'bsd_layouts', array() );
		$id  = isset( $ids[ $key ] ) ? (int) $ids[ $key ] : 0;
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/** Creates the layouts. A layout edited in Elementor is never replaced. */
	public static function install() {
		$titles = array(
			'home'   => 'হোম',
			'header' => 'Borno Header',
			'footer' => 'Borno Footer',
			'blog'   => 'Borno Blog Intro',
		);
		$ids    = (array) get_option( 'bsd_layouts', array() );
		foreach ( self::KEYS as $key ) {
			self::$n   = 0;
			self::$key = $key;
			$json      = wp_json_encode( call_user_func( array( __CLASS__, $key ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$id        = self::id( $key );
			if ( $id && md5( (string) get_post_meta( $id, '_elementor_data', true ) ) !== get_post_meta( $id, '_bsd_hash', true ) ) {
				continue;
			}
			if ( ! $id ) {
				$id = wp_insert_post(
					array(
						'post_type'      => 'home' === $key ? 'page' : 'elementor_library',
						'post_status'    => 'publish',
						'post_title'     => $titles[ $key ],
						'post_name'      => 'home' === $key ? 'home-new-design' : 'borno-' . $key,
						'comment_status' => 'closed',
					)
				);
				if ( ! $id || is_wp_error( $id ) ) {
					return false;
				}
				if ( 'home' === $key ) {
					update_post_meta( $id, '_wp_page_template', 'page-no-title' );
				} else {
					wp_set_object_terms( $id, 'container', 'elementor_library_type' );
				}
			}
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'home' === $key ? 'wp-page' : 'container' );
			update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
			update_post_meta( $id, '_elementor_data', wp_slash( $json ) );
			update_post_meta( $id, '_bsd_hash', md5( (string) get_post_meta( $id, '_elementor_data', true ) ) );
			delete_post_meta( $id, '_elementor_css' );
			delete_post_meta( $id, '_elementor_element_cache' );
			$ids[ $key ] = $id;
			update_option( 'bsd_layouts', $ids );
		}
		return true;
	}

	/* ---------- Building blocks ---------- */

	private static function el( $type, $settings, $children, $widget = '' ) {
		$el = array(
			'id'       => substr( md5( self::$key . ( ++self::$n ) ), 0, 7 ),
			'elType'   => $type,
			'settings' => $settings ? $settings : new stdClass(),
			'elements' => $children,
			'isInner'  => false,
		);
		if ( $widget ) {
			$el['widgetType'] = $widget;
		}
		return $el;
	}

	private static function box( $settings, $children ) {
		return self::el( 'container', $settings + array( 'flex_gap' => self::gap( 0 ), 'padding' => self::pad( 0, 0 ) ), $children );
	}

	private static function w( $widget, $settings = array() ) {
		return self::el( 'widget', $settings, array(), $widget );
	}

	private static function px( $n, $unit = 'px' ) {
		return array( 'unit' => $unit, 'size' => $n, 'sizes' => array() );
	}

	private static function gap( $row, $col = null ) {
		$col = null === $col ? $row : $col;
		return array( 'unit' => 'px', 'size' => $row, 'row' => (string) $row, 'column' => (string) $col, 'isLinked' => $row === $col );
	}

	private static function pad( $y, $x, $bottom = null ) {
		return array( 'unit' => 'px', 'top' => (string) $y, 'right' => (string) $x, 'bottom' => (string) ( null === $bottom ? $y : $bottom ), 'left' => (string) $x, 'isLinked' => false );
	}

	private static function round( $r ) {
		return array( 'unit' => 'px', 'top' => (string) $r, 'right' => (string) $r, 'bottom' => (string) $r, 'left' => (string) $r, 'isLinked' => true );
	}

	/** Font size on desktop and phone, weight and line height, as Elementor's typography controls. */
	private static function type( $desk, $phone, $weight, $line, $prefix = 'typography' ) {
		return array(
			$prefix . '_typography'       => 'custom',
			$prefix . '_font_size'        => self::px( $desk ),
			$prefix . '_font_size_tablet' => self::px( (int) round( ( $desk + $phone ) / 2 ) ),
			$prefix . '_font_size_mobile' => self::px( $phone ),
			$prefix . '_font_weight'      => (string) $weight,
			$prefix . '_line_height'      => self::px( $line, 'em' ),
		);
	}

	private static function link( $path ) {
		return array( 'url' => 0 === strpos( $path, '/' ) ? home_url( $path ) : $path, 'is_external' => '', 'nofollow' => '' );
	}

	private static function heading( $text, $tag, $type, $color = self::DARK, $more = array() ) {
		return self::w( 'heading', $more + array( 'title' => $text, 'header_size' => $tag, 'title_color' => $color ) + $type );
	}

	private static function text( $text, $size = 17, $phone = 16, $color = self::MUTED, $more = array() ) {
		return self::w( 'text-editor', $more + array( 'editor' => '<p>' . $text . '</p>', 'text_color' => $color ) + self::type( $size, $phone, 400, 1.7 ) );
	}

	private static function button( $text, $path, $bg, $color, $border = '' ) {
		$s = array(
			'text'                          => $text,
			'link'                          => self::link( $path ),
			'background_color'              => $bg,
			'button_text_color'             => $color,
			'button_background_hover_color' => self::DARK,
			'hover_color'                   => '#FFFFFF',
			'border_radius'                 => self::round( 8 ),
			'text_padding'                  => self::pad( 15, 26 ),
			'text_padding_mobile'           => self::pad( 14, 20 ),
		) + self::type( 17, 16, 600, 1.2 );
		if ( $border ) {
			$s += array( 'border_border' => 'solid', 'border_width' => self::round( 1 ), 'border_color' => $border );
		}
		return self::w( 'button', $s );
	}

	/** A page section: full width, content at most 1240px wide. */
	private static function section( $settings, $children ) {
		return self::box(
			$settings + array(
				'content_width'  => 'boxed',
				'boxed_width'    => self::px( 1240 ),
				'flex_direction' => 'column',
				'padding'        => self::pad( 72, 24 ),
				'padding_mobile' => self::pad( 44, 16 ),
				'flex_gap'       => self::gap( 28 ),
			),
			$children
		);
	}

	/** Section title on the left, link to everything on the right. */
	private static function title_row( $title, $link_text, $path ) {
		return self::box(
			array( 'content_width' => 'full', 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_justify_content' => 'space-between', 'flex_align_items' => 'flex-end', 'flex_gap' => self::gap( 16 ), 'flex_wrap' => 'nowrap', 'flex_wrap_mobile' => 'nowrap', 'css_classes' => 'bsd-title-row' ),
			array(
				self::heading( $title, 'h2', self::type( 34, 25, 700, 1.3 ) ),
				self::w( 'heading', array( 'title' => $link_text, 'header_size' => 'p', 'link' => self::link( $path ), 'title_color' => self::BLUE, '_css_classes' => 'bsd-more' ) + self::type( 17, 15, 600, 1.4 ) ),
			)
		);
	}

	/* ---------- Layouts ---------- */

	public static function home() {
		$half = array( 'content_width' => 'full', 'width' => self::px( 50, '%' ), 'width_mobile' => self::px( 100, '%' ), 'flex_direction' => 'column' );
		$info = static function ( $icon, $title, $text ) {
			return self::w(
				'icon-box',
				array(
					'selected_icon'    => array( 'value' => 'fas fa-' . $icon, 'library' => 'fa-solid' ),
					'title_text'       => $title,
					'description_text' => $text,
					'title_size'       => 'h3',
					'position'         => 'block-start',
					'text_align'       => 'start',
					'primary_color'    => self::BLUE,
					'icon_size'        => self::px( 26 ),
					'icon_space'       => self::px( 12 ),
					'title_color'      => self::DARK,
					'description_color' => self::MUTED,
				) + self::type( 19, 17, 700, 1.4, 'title_typography' ) + self::type( 16, 15, 400, 1.65, 'description_typography' )
			);
		};

		return array(
			// A page from a ruled exercise book: the text sits on the lines. The line pitch is set in store.css.
			self::box(
				array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1240 ), 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_align_items' => 'center', 'flex_gap' => self::gap( 48 ), 'flex_gap_mobile' => self::gap( 26 ), 'padding' => self::pad( 0, 24 ), 'padding_mobile' => self::pad( 0, 16 ), 'css_classes' => 'bsd-khata' ),
				array(
					self::box(
						array( 'css_classes' => 'bsd-khata-text' ) + $half,
						array(
							self::heading( 'খাতা, কলম, কাগজ<br>সব এক ঠিকানায়', 'h1', self::type( 60, 36, 700, 1.333 ), self::DARK, array( '_css_classes' => 'bsd-khata-title' ) ),
							self::text( 'স্কুল, অফিস ও ব্যবসার স্টেশনারি কিনুন খুচরা বা পাইকারি।', 21, 17, self::INK, array( '_css_classes' => 'bsd-khata-lead' ) ),
							self::box(
								array( 'content_width' => 'full', 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_wrap' => 'wrap', 'flex_gap' => self::gap( 12 ), 'css_classes' => 'bsd-khata-buttons' ),
								array(
									self::button( 'কেনাকাটা করুন', '/shop/', self::BLUE, '#FFFFFF' ),
									self::button( 'পাইকারি নিবন্ধন', '/wholesale-client-registration/', '#FFFFFF', self::BLUE, self::BLUE ),
								)
							),
						)
					),
					self::box( $half, array( self::w( 'bsd-products', array( 'layout' => 'photos', 'ids' => '451, 402, 391' ) ) ) ),
				)
			),
			self::section(
				array( 'html_tag' => 'section' ),
				array(
					self::title_row( 'ক্যাটাগরি থেকে বেছে নিন', 'সব ক্যাটাগরি', '/product-categories/' ),
					self::w( 'bsd-categories', array( 'count' => 8 ) ),
				)
			),
			self::section(
				array( 'html_tag' => 'section', 'background_background' => 'classic', 'background_color' => self::WASH ),
				array(
					self::title_row( 'জনপ্রিয় পণ্য', 'সব পণ্য', '/shop/' ),
					self::w( 'bsd-products', array( 'layout' => 'grid', 'count' => 8, 'orderby' => 'popularity' ) ),
				)
			),
			self::section(
				array( 'html_tag' => 'section', 'padding' => self::pad( 56, 24 ), 'padding_mobile' => self::pad( 40, 16 ), 'background_background' => 'classic', 'background_color' => self::DARK, 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_justify_content' => 'space-between', 'flex_align_items' => 'center', 'flex_align_items_mobile' => 'flex-start', 'flex_gap' => self::gap( 32 ), 'flex_gap_mobile' => self::gap( 20 ) ),
				array(
					self::box(
						array( 'content_width' => 'full', 'width' => self::px( 66, '%' ), 'width_mobile' => self::px( 100, '%' ), 'flex_direction' => 'column', 'flex_gap' => self::gap( 8 ) ),
						array(
							self::heading( 'বেশি পরিমাণে কিনছেন?', 'h2', self::type( 34, 25, 700, 1.3 ), '#FFFFFF' ),
							self::text( 'স্কুল, অফিস, লাইব্রেরি ও দোকানের জন্য পাইকারি কেনাকাটার সুবিধা আছে। একবার নিবন্ধন করুন।', 18, 16, '#D9E4F7' ),
						)
					),
					self::button( 'পাইকারি নিবন্ধন করুন', '/wholesale-client-registration/', self::SUN, self::DARK ),
				)
			),
			self::section(
				array( 'html_tag' => 'section' ),
				array(
					self::title_row( 'পড়াশোনা ও চাকরির লেখা', 'সব লেখা', '/blog/' ),
					self::w( 'bsd-posts', array( 'count' => 4 ) ),
				)
			),
			self::section(
				array( 'html_tag' => 'section', 'padding' => self::pad( 0, 24, 72 ), 'padding_mobile' => self::pad( 0, 16, 44 ) ),
				array(
					self::box(
						array( 'content_width' => 'full', 'container_type' => 'grid', 'grid_columns_grid' => self::px( 4, 'fr' ), 'grid_columns_grid_tablet' => self::px( 2, 'fr' ), 'grid_columns_grid_mobile' => self::px( 2, 'fr' ), 'grid_rows_grid' => self::px( 1, 'fr' ), 'grid_gaps' => self::gap( 32 ), 'grid_gaps_mobile' => self::gap( 24, 16 ), 'css_classes' => 'bsd-info' ),
						array(
							$info( 'hand-holding-usd', 'ক্যাশ অন ডেলিভারি', 'পণ্য হাতে পেয়ে দাম দিতে পারবেন।' ),
							$info( 'truck', 'ডেলিভারি', 'চেকআউটে ঠিকানা দিলে ডেলিভারি খরচ দেখা যাবে।' ),
							$info( 'undo-alt', 'ফেরত ও রিফান্ড', 'নিয়মগুলো আমাদের রিফান্ড নীতিমালায় দেওয়া আছে।' ),
							$info( 'phone-alt', 'সহায়তা', 'অর্ডার বা পণ্য নিয়ে প্রশ্নে কল করুন +8801721674213।' ),
						)
					),
				)
			),
		);
	}

	public static function header() {
		$logo = (int) get_theme_mod( 'custom_logo' );
		$item = static function ( $label, $path ) {
			return array( '_id' => substr( md5( $path ), 0, 7 ), 'label' => $label, 'link' => self::link( $path ) );
		};
		return array(
			self::box(
				array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1240 ), 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_wrap' => 'nowrap', 'flex_wrap_mobile' => 'wrap', 'flex_justify_content' => 'space-between', 'flex_align_items' => 'center', 'flex_gap' => self::gap( 32 ), 'flex_gap_mobile' => self::gap( 10 ), 'padding' => self::pad( 14, 24 ), 'padding_mobile' => self::pad( 10, 16 ), 'css_classes' => 'bsd-top' ),
				array(
					self::w( 'image', array( 'image' => array( 'id' => $logo, 'url' => (string) wp_get_attachment_image_url( $logo, 'full' ), 'alt' => 'বর্ণ স্টেশনারি' ), 'image_size' => 'medium_large', 'link_to' => 'custom', 'link' => self::link( '/' ), 'align' => 'start', '_css_classes' => 'bsd-logo' ) ),
					self::w( 'bsd-search', array( '_css_classes' => 'bsd-search-cell' ) ),
					self::w( 'bsd-tools', array( '_css_classes' => 'bsd-tools-cell' ) ),
				)
			),
			self::box(
				array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1240 ), 'flex_direction' => 'row', 'padding' => self::pad( 0, 24 ), 'padding_mobile' => self::pad( 0, 16 ), 'css_classes' => 'bsd-nav-row' ),
				array(
					self::w(
						'bsd-menu',
						array(
							'items' => array(
								$item( 'হোম', '/' ),
								$item( 'সব পণ্য', '/shop/' ),
								$item( 'ক্যাটাগরি', '/product-categories/' ),
								$item( 'পাইকারি', '/wholesale-client-registration/' ),
								$item( 'ব্লগ', '/blog/' ),
								$item( 'আমাদের সম্পর্কে', '/about-us/' ),
								$item( 'যোগাযোগ', '/contact-us/' ),
							),
						)
					),
				)
			),
		);
	}

	public static function footer() {
		$logo = (int) get_theme_mod( 'custom_logo' );
		$list = static function ( $title, $links ) {
			$items = array();
			foreach ( $links as $text => $path ) {
				$items[] = array( '_id' => substr( md5( $title . $text ), 0, 7 ), 'text' => $text, 'link' => $path ? self::link( $path ) : array( 'url' => '' ), 'selected_icon' => array( 'value' => '', 'library' => '' ) );
			}
			return self::box(
				array( 'content_width' => 'full', 'flex_direction' => 'column', 'flex_gap' => self::gap( 12 ) ),
				array(
					self::heading( $title, 'h2', self::type( 18, 17, 700, 1.4 ) ),
					self::w( 'icon-list', array( 'icon_list' => $items, 'space_between' => self::px( 10 ), 'text_color' => self::INK, 'text_color_hover' => self::BLUE ) + self::type( 16, 15, 400, 1.5, 'icon_typography' ) ),
				)
			);
		};
		$topic = static function ( $slug ) {
			$t = get_category_by_slug( $slug );
			return $t ? str_replace( home_url(), '', get_category_link( $t ) ) : '/blog/';
		};
		return array(
			self::box(
				array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1240 ), 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_align_items' => 'center', 'flex_align_items_mobile' => 'stretch', 'flex_justify_content' => 'space-between', 'flex_gap' => self::gap( 40 ), 'flex_gap_mobile' => self::gap( 20 ), 'padding' => self::pad( 44, 24 ), 'padding_mobile' => self::pad( 36, 16 ), 'background_background' => 'classic', 'background_color' => self::BLUE ),
				array(
					self::box(
						array( 'content_width' => 'full', 'width' => self::px( 48, '%' ), 'width_mobile' => self::px( 100, '%' ), 'flex_direction' => 'column', 'flex_gap' => self::gap( 6 ) ),
						array(
							self::heading( 'নতুন লেখা ইমেইলে পান', 'h2', self::type( 28, 23, 700, 1.35 ), '#FFFFFF' ),
							self::text( 'পড়াশোনা, পরীক্ষা ও চাকরির প্রস্তুতি নিয়ে নতুন লেখা প্রকাশ হলেই জানাব।', 17, 16, '#DCE7FA' ),
						)
					),
					self::box(
						array( 'content_width' => 'full', 'width' => self::px( 44, '%' ), 'width_mobile' => self::px( 100, '%' ) ),
						array( self::w( 'bsd-newsletter', array( 'placeholder' => 'আপনার ইমেইল লিখুন', 'button' => 'সাবস্ক্রাইব করুন' ) ) )
					),
				)
			),
			self::box(
				array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1240 ), 'flex_direction' => 'column', 'flex_gap' => self::gap( 36 ), 'padding' => self::pad( 52, 24, 28 ), 'padding_mobile' => self::pad( 36, 16, 24 ), 'background_background' => 'classic', 'background_color' => self::WASH ),
				array(
					self::box(
						array( 'content_width' => 'full', 'container_type' => 'grid', 'grid_columns_grid' => self::px( 4, 'fr' ), 'grid_columns_grid_tablet' => self::px( 2, 'fr' ), 'grid_columns_grid_mobile' => self::px( 2, 'fr' ), 'grid_rows_grid' => self::px( 1, 'fr' ), 'grid_gaps' => self::gap( 32 ), 'grid_gaps_mobile' => self::gap( 28, 16 ), 'css_classes' => 'bsd-links' ),
						array(
							$list( 'কেনাকাটা', array( 'সব পণ্য' => '/shop/', 'ক্যাটাগরি' => '/product-categories/', 'পাইকারি নিবন্ধন' => '/wholesale-client-registration/', 'আমার অ্যাকাউন্ট' => '/my-account/' ) ),
							$list( 'ব্লগ', array( 'এসএসসি' => $topic( 'ssc' ), 'এইচএসসি' => $topic( 'hsc' ), 'চাকরি' => $topic( 'job' ), 'ভর্তি' => $topic( 'admission' ) ) ),
							$list( 'তথ্য ও নীতিমালা', array( 'আমাদের সম্পর্কে' => '/about-us/', 'ফেরত ও রিফান্ড' => '/refund_returns/', 'গোপনীয়তা নীতি' => '/privacy-policy/', 'শর্তাবলি' => '/terms-and-conditions/', 'দায়মুক্তি' => '/disclaimer/' ) ),
							$list( 'যোগাযোগ', array( '+8801721674213' => 'tel:+8801721674213', 'ইমেইল করুন' => 'mailto:bornostationery.store@gmail.com', 'বসিলা, মোহাম্মদপুর, ঢাকা' => '', 'মেসেজ পাঠান' => '/contact-us/' ) ),
						)
					),
					self::box(
						array( 'content_width' => 'full', 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_justify_content' => 'space-between', 'flex_align_items' => 'center', 'flex_gap' => self::gap( 16 ), 'css_classes' => 'bsd-foot-end' ),
						array(
							self::w( 'image', array( 'image' => array( 'id' => $logo, 'url' => (string) wp_get_attachment_image_url( $logo, 'full' ), 'alt' => 'বর্ণ স্টেশনারি' ), 'image_size' => 'medium_large', 'link_to' => 'custom', 'link' => self::link( '/' ), 'align' => 'start', '_css_classes' => 'bsd-logo' ) ),
							self::text( '© ' . bsd_digits( gmdate( 'Y' ) ) . ' বর্ণ স্টেশনারি', 15, 14 ),
						)
					),
				)
			),
		);
	}

	public static function blog() {
		return array(
			self::section(
				array( 'padding' => self::pad( 48, 24, 40 ), 'padding_mobile' => self::pad( 32, 16, 28 ), 'flex_gap' => self::gap( 10 ), 'background_background' => 'classic', 'background_color' => self::WASH ),
				array(
					self::heading( 'শিক্ষা ও চাকরির তথ্য', 'h1', self::type( 42, 30, 700, 1.3 ) ),
					self::text( 'পড়াশোনা, পরীক্ষা, ভর্তি ও চাকরির প্রস্তুতি নিয়ে সহজ ভাষায় দরকারি লেখা।', 18, 16 ),
					self::w( 'bsd-topics', array( 'count' => 9 ) ),
				)
			),
		);
	}
}
