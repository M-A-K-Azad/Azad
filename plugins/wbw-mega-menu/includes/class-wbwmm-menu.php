<?php
/**
 * Menus: what this plugin adds to the items of WordPress menus, who sees them, and the walker that prints them.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Menu {

	const META = '_wbwmm_item';

	public static function init() {
		// Block themes have no screen Appearance > Menus of their own.
		if ( ! current_theme_supports( 'menus' ) ) {
			add_theme_support( 'menus' );
		}
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'hint' ), 10, 2 );
	}

	/** In Appearance > Menus: the way to the settings of an item. */
	public static function hint( $id, $item ) {
		if ( current_user_can( 'manage_options' ) ) {
			echo '<p class="description description-wide"><a href="' . esc_url( admin_url( 'themes.php?page=wbwmm&item=' . (int) $id . '#menus' ) ) . '">' . esc_html__( 'WBW Mega Menu: icon, badge and drop-down of this item', 'wbw-mega-menu' ) . '</a></p>';
		}
	}

	/** Allowed values; the first one is the standard. */
	public static function choices() {
		return array(
			'type'  => array( 'sub', 'cols', 'tpl', 'products', 'cats' ),
			'width' => array( 'box', 'full', 'half', 'own' ),
			'phone' => array( 'same', 'sub', 'tpl', 'none' ),
			'who'   => array( 'all', 'in', 'out', 'roles' ),
			'dev'   => array( 'all', 'menu', 'panel' ),
			'src'   => array( 'new', 'featured', 'sale', 'best' ),
		);
	}

	public static function defaults() {
		return array( 'icon' => '', 'img' => 0, 'notext' => 0, 'badge' => '', 'color' => '#dc2626', 'desc' => '', 'type' => 'sub', 'cols' => 4, 'tpl' => 0, 'width' => 'box', 'px' => 700, 'bg' => 0, 'phone' => 'same', 'ptpl' => 0, 'src' => 'new', 'cat' => 0, 'n' => 4, 'who' => 'all', 'roles' => array(), 'dev' => 'all', 'from' => '', 'to' => '' );
	}

	public static function item( $id ) {
		$m = get_post_meta( $id, self::META, true );
		return ( is_array( $m ) ? $m : array() ) + self::defaults();
	}

	/** Cleans the settings of an item. Only what differs from the standard is kept. */
	public static function clean( $r ) {
		$d    = self::defaults();
		$c    = $d;
		$text = static function ( $k ) use ( $r ) {
			return is_scalar( $r[ $k ] ?? null ) ? (string) $r[ $k ] : '';
		};
		foreach ( self::choices() as $k => $all ) {
			$c[ $k ] = in_array( $text( $k ), $all, true ) ? $text( $k ) : $d[ $k ];
		}
		$c['icon']   = isset( WBWMM_Icons::all()[ $text( 'icon' ) ] ) ? $text( 'icon' ) : '';
		$c['badge']  = mb_substr( sanitize_text_field( $text( 'badge' ) ), 0, 30 );
		$c['desc']   = mb_substr( sanitize_text_field( $text( 'desc' ) ), 0, 200 );
		$c['color']  = sanitize_hex_color( $text( 'color' ) ) ? sanitize_hex_color( $text( 'color' ) ) : $d['color'];
		$c['notext'] = empty( $r['notext'] ) ? 0 : 1;
		foreach ( array( 'img', 'bg', 'cat' ) as $k ) {
			$c[ $k ] = absint( $text( $k ) );
		}
		foreach ( array( 'tpl', 'ptpl' ) as $k ) {
			$c[ $k ] = 'elementor_library' === get_post_type( absint( $text( $k ) ) ) ? absint( $text( $k ) ) : 0;
		}
		$c['cols']  = min( 6, max( 1, absint( $text( 'cols' ) ) ) );
		$c['n']     = min( 12, max( 1, absint( $text( 'n' ) ) ) );
		$c['px']    = min( 1600, max( 200, absint( $text( 'px' ) ) ) );
		$c['roles'] = array_values( array_intersect( array_keys( wp_roles()->roles ), array_filter( (array) ( $r['roles'] ?? array() ), 'is_string' ) ) );
		foreach ( array( 'from', 'to' ) as $k ) {
			$c[ $k ] = preg_match( '/^\d{4}-\d\d-\d\d$/', $text( $k ) ) ? $text( $k ) : '';
		}
		return array_filter(
			$c,
			static function ( $v, $k ) use ( $d ) {
				return $v !== $d[ $k ];
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	public static function save( $id, $raw ) {
		$m = self::clean( $raw );
		if ( $m ) {
			update_post_meta( $id, self::META, wp_slash( $m ) );
		} else {
			delete_post_meta( $id, self::META );
		}
	}

	/** May this visitor see the item today? */
	public static function visible( $m ) {
		$today = current_time( 'Y-m-d' );
		if ( ( $m['from'] && $today < $m['from'] ) || ( $m['to'] && $today > $m['to'] ) ) {
			return false;
		}
		switch ( $m['who'] ) {
			case 'in':
				return is_user_logged_in();
			case 'out':
				return ! is_user_logged_in();
			case 'roles':
				return (bool) array_intersect( $m['roles'], wp_get_current_user()->roles );
		}
		return true;
	}

	/** Takes out items that this visitor must not see, together with everything below them. */
	public static function filter( $items ) {
		$gone = array();
		$out  = array();
		foreach ( $items as $k => $i ) {
			if ( isset( $gone[ (int) $i->menu_item_parent ] ) || ! self::visible( self::item( $i->ID ) ) ) {
				$gone[ $i->ID ] = 1;
			} else {
				$out[ $k ] = $i;
			}
		}
		return $out;
	}

	/** White or black letters, whichever can be read better on a colour. */
	public static function ink( $hex ) {
		$c = array_map( 'hexdec', str_split( ltrim( 4 === strlen( $hex ) ? $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex, '#' ), 2 ) );
		return ( $c[0] * 299 + $c[1] * 587 + $c[2] * 114 ) / 1000 > 150 ? '#111' : '#fff';
	}

	public static function badge( $text, $color ) {
		return '' === trim( $text ) ? '' : '<span class="wbwmm-badge" style="background:' . esc_attr( $color ) . ';color:' . esc_attr( self::ink( $color ) ) . '">' . esc_html( $text ) . '</span>';
	}

	/** The main menu of the website: by its place in the theme, else the largest one. */
	public static function guess() {
		$places = (array) get_nav_menu_locations();
		$best   = false;
		foreach ( wp_get_nav_menus() as $m ) {
			$where = implode( ' ', array_keys( array_map( 'intval', $places ), (int) $m->term_id, true ) );
			$rank  = $m->count + ( preg_match( '/primary|main|header|menu-1/i', $where ) ? 1000 : 0 ) - ( false !== stripos( $where . $m->name, 'foot' ) ? 500 : 0 );
			if ( ! $best || $rank > $best[1] ) {
				$best = array( $m, $rank );
			}
		}
		return $best ? $best[0] : false;
	}

	/**
	 * Themes such as Astra put their own arrows and buttons into every menu. While our menu is made, these
	 * functions of the theme are left out. Functions of plugins, for example translations, stay.
	 *
	 * @return array Hook => filters to put back.
	 */
	private static function theme_off() {
		global $wp_filter;
		$saved = array();
		$root  = wp_normalize_path( get_theme_root() );
		foreach ( array( 'nav_menu_item_title', 'walker_nav_menu_start_el', 'wp_nav_menu_items', 'nav_menu_link_attributes', 'nav_menu_css_class', 'wp_nav_menu_objects', 'wp_nav_menu_args' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}
			$saved[ $hook ] = clone $wp_filter[ $hook ];
			foreach ( $saved[ $hook ]->callbacks as $priority => $list ) {
				foreach ( $list as $one ) {
					$f = $one['function'];
					try {
						$r = is_array( $f ) ? new ReflectionMethod( $f[0], $f[1] ) : ( is_string( $f ) && strpos( $f, '::' ) ? new ReflectionMethod( ...explode( '::', $f ) ) : new ReflectionFunction( $f ) );
					} catch ( Throwable $e ) {
						continue;
					}
					if ( $r->getFileName() && 0 === strpos( wp_normalize_path( $r->getFileName() ), $root . '/' ) ) {
						remove_filter( $hook, $f, $priority );
					}
				}
			}
		}
		return $saved;
	}

	/** The list of a menu, or the pages of the website when there is no menu yet. */
	public static function html( $menu, $depth = 0, $class = 'wbwmm-menu', $plain = false ) {
		$menu = $menu ? wp_get_nav_menu_object( $menu ) : false;
		$menu = $menu ? $menu : self::guess();
		if ( ! $menu ) {
			$list = wp_list_pages( array( 'title_li' => '', 'echo' => false, 'depth' => 1, 'number' => 6 ) );
			return $list ? '<ul class="' . $class . '">' . $list . '</ul>' : '';
		}
		$saved = self::theme_off();
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter' ), 5 );
		$walker = new WBWMM_Walker( $plain );
		$html   = (string) wp_nav_menu( array( 'menu' => $menu->term_id, 'container' => false, 'menu_class' => $class, 'menu_id' => '', 'echo' => false, 'fallback_cb' => '__return_empty_string', 'depth' => (int) $depth, 'items_wrap' => '<ul class="%2$s">%3$s</ul>', 'walker' => $walker ) );
		remove_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter' ), 5 );
		foreach ( $saved as $hook => $filters ) {
			$GLOBALS['wp_filter'][ $hook ] = $filters; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was.
		}
		return $html;
	}
}

class WBWMM_Walker extends Walker_Nav_Menu {

	/** @var bool Without mega menus: for a list of links inside a mega menu. */
	private $plain;

	public function __construct( $plain = false ) {
		$this->plain = $plain;
	}

	public function display_element( $element, &$children, $max_depth, $depth, $args, &$output ) {
		if ( ! $element ) {
			return;
		}
		$m    = WBWMM_Menu::item( $element->ID );
		$mega = '';
		if ( 0 === (int) $depth && ! $this->plain && 'sub' !== $m['type'] && 1 !== (int) $max_depth ) {
			$kids = ! empty( $children[ $element->ID ] );
			$sub  = '';
			if ( $kids && ( 'cols' === $m['type'] || 'sub' === $m['phone'] ) ) {
				$sub = $this->branch( $element, $children, $max_depth, $args );
			}
			if ( 'cols' === $m['type'] ) {
				$mega = $sub ? '<div class="wbwmm-cols" style="--n:' . (int) $m['cols'] . '">' . $sub . '</div>' : '';
			} else {
				$mega = WBWMM_Blocks::mega( $m );
			}
			if ( $mega ) {
				$style = $m['bg'] && wp_get_attachment_image_url( $m['bg'], 'large' ) ? ' style="background-image:url(' . esc_url( wp_get_attachment_image_url( $m['bg'], 'large' ) ) . ')"' : '';
				$phone = $m['phone'];
				$other = 'sub' === $phone ? $sub : ( 'tpl' === $phone ? WBWMM_Blocks::template( $m['ptpl'] ) : '' );
				$phone = 'none' === $phone || $other ? $phone : 'same';
				$mega  = '<div class="wbwmm-mega' . ( $style ? ' has-bg' : '' ) . ( 'same' === $phone ? '' : ' not-p' ) . '"' . $style . '>' . $mega . '</div>' . ( $other && 'same' !== $phone ? '<div class="wbwmm-mega only-p">' . $other . '</div>' : '' );
				$element->wbwmm_class = 'has-mega mega-' . $m['width'] . ' is-' . $m['type'] . ( 'none' === $phone ? ' no-p' : '' );
				$element->wbwmm_px    = 'own' === $m['width'] ? (int) $m['px'] : 0;
				self::drop( $children, $element->ID ); // The mega menu takes the place of the submenu.
			}
		}
		$element->wbwmm_mega = $mega;
		$element->wbwmm      = $m;
		parent::display_element( $element, $children, $max_depth, $depth, $args, $output );
	}

	/** Takes out everything below an item. What is left would be printed by WordPress at the end of the menu. */
	private static function drop( &$children, $id ) {
		$kids = $children[ $id ] ?? array();
		unset( $children[ $id ] );
		foreach ( $kids as $k ) {
			self::drop( $children, $k->ID );
		}
	}

	/** Everything below an item, as lists. */
	private function branch( $element, $children, $max_depth, $args ) {
		$walker = new self( true );
		$out    = '';
		foreach ( $children[ $element->ID ] as $child ) {
			$walker->display_element( clone $child, $children, $max_depth, 1, $args, $out );
		}
		return '<ul class="wbwmm-tree">' . $out . '</ul>';
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="wbwmm-sub sub-menu">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$args = clone $args;
		$m    = $item->wbwmm;
		$item->classes = (array) $item->classes;
		if ( ! empty( $item->wbwmm_class ) ) {
			$item->classes = array_merge( $item->classes, explode( ' ', $item->wbwmm_class ) );
		}
		if ( 'all' !== $m['dev'] ) {
			$item->classes[] = 'dev-' . $m['dev'];
		}
		$icon = $m['img'] ? wp_get_attachment_image( $m['img'], 'thumbnail', false, array( 'class' => 'wbwmm-pic', 'alt' => $m['notext'] ? wp_strip_all_tags( $item->title ) : '', 'loading' => 'eager' ) ) : '';
		$icon = $icon ? $icon : WBWMM_Icons::svg( $m['icon'] );
		if ( $icon ) {
			$item->classes[] = 'has-icon';
		}
		$hide = $m['notext'] && $icon;
		$desc = '' !== $m['desc'] ? $m['desc'] : ( isset( $item->description ) ? trim( wp_strip_all_tags( $item->description ) ) : '' );
		$desc = $desc ? '<span class="wbwmm-desc">' . esc_html( $desc ) . '</span>' : '';

		$args->link_before = ( isset( $args->link_before ) ? $args->link_before : '' ) . $icon . '<span class="wbwmm-tx' . ( $hide ? ' wbwmm-sr' : '' ) . '"><span class="wbwmm-t">';
		$args->link_after  = '</span>' . WBWMM_Menu::badge( $m['badge'], $m['color'] ) . $desc . '</span>' . ( isset( $args->link_after ) ? $args->link_after : '' );
		parent::start_el( $output, $item, $depth, $args, $id );
		$mega = empty( $item->wbwmm_mega ) ? '' : $item->wbwmm_mega;
		if ( $mega || ( $this->has_children && ! $this->plain ) ) {
			/* translators: %s: name of a menu item */
			$output .= '<button type="button" class="wbwmm-more" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Submenu of %s', 'wbw-mega-menu' ), wp_strip_all_tags( $item->title ) ) ) . '">' . WBWMM_Icons::svg( 'chevron-down' ) . '</button>';
		}
		$output .= ! empty( $item->wbwmm_px ) ? preg_replace( '/ class=/', ' data-px="' . (int) $item->wbwmm_px . '" class=', $mega, 1 ) : $mega;
	}
}
