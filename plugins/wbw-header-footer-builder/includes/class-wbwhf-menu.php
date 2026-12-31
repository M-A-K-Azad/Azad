<?php
/**
 * Menus: a badge and a mega menu for the items of WordPress menus, and the walker that prints them.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Menu {

	const META = '_wbwhf_item';

	public static function init() {
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'fields' ), 10, 2 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function item( $id ) {
		$m = get_post_meta( $id, self::META, true );
		return ( is_array( $m ) ? $m : array() ) + array( 'badge' => '', 'color' => '#dc2626', 'mega' => 0, 'width' => 'box' );
	}

	public static function fields( $id, $item ) {
		$m    = self::item( $id );
		$name = 'wbwhf_item[' . (int) $id . ']';
		$tpl  = WBWHF_Templates::all( 'block' );
		?>
		<fieldset class="description description-wide wbwhf-item" style="margin:10px 0;padding:8px 10px;border:1px solid #c3c4c7">
			<legend style="padding:0 4px"><strong><?php esc_html_e( 'WBW Menu widget', 'wbw-header-footer-builder' ); ?></strong></legend>
			<p style="margin:0 0 8px"><label><?php esc_html_e( 'Badge (for example New)', 'wbw-header-footer-builder' ); ?><br>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[badge]" value="<?php echo esc_attr( $m['badge'] ); ?>" maxlength="30"></label>
				<label><span class="screen-reader-text"><?php esc_html_e( 'Colour of the badge', 'wbw-header-footer-builder' ); ?></span><input type="color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $m['color'] ); ?>" style="height:30px;vertical-align:bottom"></label></p>
			<p style="margin:0"><label><?php esc_html_e( 'Mega menu: show this block below the item (only items of the first level)', 'wbw-header-footer-builder' ); ?><br>
				<select name="<?php echo esc_attr( $name ); ?>[mega]"><option value="0"><?php esc_html_e( 'None', 'wbw-header-footer-builder' ); ?></option>
				<?php foreach ( $tpl as $t ) : ?>
					<option value="<?php echo (int) $t['id']; ?>" <?php selected( $m['mega'], $t['id'] ); ?>><?php echo esc_html( $t['title'] ); ?></option>
				<?php endforeach; ?>
				</select></label>
				<label><span class="screen-reader-text"><?php esc_html_e( 'Width of the mega menu', 'wbw-header-footer-builder' ); ?></span><select name="<?php echo esc_attr( $name ); ?>[width]">
				<?php foreach ( array( 'box' => __( 'As wide as the header content', 'wbw-header-footer-builder' ), 'full' => __( 'As wide as the screen', 'wbw-header-footer-builder' ), 'half' => __( 'Half as wide', 'wbw-header-footer-builder' ) ) as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['width'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
				</select></label></p>
			<?php if ( ! $tpl ) : ?>
				<p class="description" style="margin:6px 0 0"><?php esc_html_e( 'To make a mega menu, first add a template of the type “Block” under Header & Footer.', 'wbw-header-footer-builder' ); ?></p>
			<?php endif; ?>
		</fieldset>
		<?php
	}

	public static function save( $menu_id, $id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress has checked the nonce of the menu screen; saves from elsewhere have no such field.
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['wbwhf_item'][ $id ] ) || ! is_array( $_POST['wbwhf_item'][ $id ] ) ) {
			return;
		}
		$r = wp_unslash( $_POST['wbwhf_item'][ $id ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		$m = array(
			'badge' => isset( $r['badge'] ) ? mb_substr( sanitize_text_field( $r['badge'] ), 0, 30 ) : '',
			'color' => isset( $r['color'] ) && sanitize_hex_color( $r['color'] ) ? sanitize_hex_color( $r['color'] ) : '#dc2626',
			'mega'  => isset( $r['mega'] ) ? absint( $r['mega'] ) : 0,
			'width' => isset( $r['width'] ) && in_array( $r['width'], array( 'box', 'full', 'half' ), true ) ? $r['width'] : 'box',
		);
		if ( '' === $m['badge'] && ! $m['mega'] ) {
			delete_post_meta( $id, self::META );
		} else {
			update_post_meta( $id, self::META, wp_slash( $m ) );
		}
	}

	public static function arrow() {
		return '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4"/></svg>';
	}

	/** White or black letters, whichever can be read better on a colour. */
	public static function ink( $hex ) {
		$c = array_map( 'hexdec', str_split( ltrim( 4 === strlen( $hex ) ? $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex, '#' ), 2 ) );
		return ( $c[0] * 299 + $c[1] * 587 + $c[2] * 114 ) / 1000 > 150 ? '#111' : '#fff';
	}

	/**
	 * The main menu of the website (or the one for the footer): by its place in the theme, else by name or size.
	 *
	 * @return WP_Term|false
	 */
	public static function guess( $footer = false ) {
		$all    = wp_get_nav_menus();
		$best   = false;
		$places = (array) get_nav_menu_locations();
		foreach ( $all as $m ) {
			$where = implode( ' ', array_keys( array_map( 'intval', $places ), (int) $m->term_id, true ) );
			$foot  = false !== stripos( $where . ' ' . $m->name, 'foot' );
			if ( $footer !== $foot || ! $m->count ) {
				continue;
			}
			$rank = $m->count + ( preg_match( '/primary|main|header|menu-1|wbwhf/i', $where ) ? 1000 : 0 );
			if ( ! $best || $rank > $best[1] ) {
				$best = array( $m, $rank );
			}
		}
		if ( $best ) {
			return $best[0];
		}
		return ! $footer && $all ? $all[0] : false;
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
		foreach ( array( 'nav_menu_item_title', 'walker_nav_menu_start_el', 'wp_nav_menu_items' ) as $hook ) {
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
	public static function html( $menu, $depth ) {
		$menu = $menu ? wp_get_nav_menu_object( $menu ) : false;
		if ( ! $menu ) {
			$menu = self::guess();
		}
		if ( ! $menu ) {
			$list = wp_list_pages( array( 'title_li' => '', 'echo' => false, 'depth' => 1, 'number' => 6 ) );
			return $list ? '<ul class="wbwhf-menu">' . $list . '</ul>' : '';
		}
		$saved = self::theme_off();
		$html  = (string) wp_nav_menu( array( 'menu' => $menu->term_id, 'container' => false, 'menu_class' => 'wbwhf-menu', 'menu_id' => '', 'echo' => false, 'fallback_cb' => '__return_empty_string', 'depth' => (int) $depth, 'items_wrap' => '<ul class="%2$s">%3$s</ul>', 'walker' => new WBWHF_Walker() ) );
		foreach ( $saved as $hook => $filters ) {
			$GLOBALS['wp_filter'][ $hook ] = $filters; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was.
		}
		return $html;
	}
}

class WBWHF_Walker extends Walker_Nav_Menu {

	/** @var array Ids of the mega menus that are being printed, so a mega menu never contains itself. */
	private static $open = array();

	public function display_element( $element, &$children, $max_depth, $depth, $args, &$output ) {
		if ( $element && 0 === (int) $depth ) {
			$m  = WBWHF_Menu::item( $element->ID );
			$id = (int) $m['mega'];
			$t  = $id && ! isset( self::$open[ $id ] ) ? WBWHF_Templates::get( $id ) : null;
			if ( $t && 'block' === $t['type'] ) {
				unset( $children[ $element->ID ] ); // The block takes the place of the submenu.
				self::$open[ $id ]     = true;
				$element->wbwhf_mega  = WBWHF_Front::design( $id );
				$element->wbwhf_width = $m['width'];
				unset( self::$open[ $id ] );
			}
		}
		parent::display_element( $element, $children, $max_depth, $depth, $args, $output );
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="wbwhf-sub sub-menu">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$m     = WBWHF_Menu::item( $item->ID );
		$mega  = empty( $item->wbwhf_mega ) ? '' : $item->wbwhf_mega;
		$after = isset( $args->link_after ) ? $args->link_after : '';
		if ( $mega ) {
			$item->classes[] = 'has-mega';
			$item->classes[] = 'mega-' . $item->wbwhf_width;
		}
		if ( '' !== $m['badge'] ) {
			$args->link_after = $after . '<span class="wbwhf-badge" style="background:' . esc_attr( $m['color'] ) . ';color:' . esc_attr( WBWHF_Menu::ink( $m['color'] ) ) . '">' . esc_html( $m['badge'] ) . '</span>';
		}
		parent::start_el( $output, $item, $depth, $args, $id );
		$args->link_after = $after;
		if ( $mega || $this->has_children ) {
			/* translators: %s: name of a menu item */
			$output .= '<button type="button" class="wbwhf-more" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Submenu of %s', 'wbw-header-footer-builder' ), wp_strip_all_tags( $item->title ) ) ) . '">' . WBWHF_Menu::arrow() . '</button>';
		}
		if ( $mega ) {
			$output .= '<div class="wbwhf-mega">' . $mega . '</div>';
		}
	}
}
