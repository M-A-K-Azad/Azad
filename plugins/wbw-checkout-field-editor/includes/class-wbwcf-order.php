<?php
/**
 * The answers in an order: saved with their labels, so an order stays readable when the fields change later.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Order {

	/** All answers: list of id, label, type, value (as text), raw, section, files, email, order. */
	const META = '_wbwcf_items';

	public static function init() {
		if ( wbwcf_licensed() ) {
			add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ), 20 );
			add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'done' ) );
		}
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email' ), 15, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'page' ), 5 );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ), 30, 2 );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'edit' ), 60 );
		if ( wbwcf_licensed() ) {
			foreach ( array( 'manage_edit-shop_order_columns', 'manage_woocommerce_page_wc-orders_columns' ) as $hook ) {
				add_filter( $hook, array( __CLASS__, 'columns' ), 30 );
			}
			add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	public static function items( $order ) {
		$list = $order->get_meta( self::META );
		$list = is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
		// Answers from the checkout block. WooCommerce shows them itself while the block is in use, and only then.
		$block = array();
		foreach ( class_exists( 'WBWCF_Block', false ) && ! WBWCF_Block::$on ? $order->get_meta_data() : array() as $m ) {
			$m = $m->get_data();
			if ( preg_match( '#^_wc_(other|billing|shipping)/wbwcf/([a-z0-9_]+)$#', $m['key'], $x ) && is_scalar( $m['value'] ) && '' !== (string) $m['value'] ) {
				$block[ $x[2] ] = (string) $m['value'];
			}
		}
		$flat = $block ? WBWCF_Fields::flat() : array();
		foreach ( array_diff_key( $block, array_flip( array_column( $list, 'id' ) ) ) as $id => $v ) {
			$list[] = isset( $flat[ $id ] ) ? self::item( $flat[ $id ], $v, '' ) : array( 'id' => $id, 'label' => $id, 'type' => 'text', 'value' => $v, 'raw' => $v, 'section' => '', 'email' => 1, 'order' => 1 );
		}
		return $list;
	}

	public static function answer( $order, $id ) {
		foreach ( self::items( $order ) as $i ) {
			if ( $i['id'] === $id ) {
				return $i['value'];
			}
		}
		return self::block_answer( $order, $id );
	}

	private static function block_answer( $order, $id ) {
		$f = WBWCF_Fields::flat();
		foreach ( array( 'other', 'billing', 'shipping' ) as $k ) {
			$v = $order->get_meta( '_wc_' . $k . '/wbwcf/' . $id );
			if ( is_scalar( $v ) && '' !== (string) $v ) {
				return isset( $f[ $id ] ) ? WBWCF_Rules::text( $f[ $id ], (string) $v ) : (string) $v;
			}
		}
		return '';
	}

	/** One line of an order from a field and its answer. */
	private static function item( $f, $v, $section ) {
		$item = array(
			'id'      => $f['id'],
			'label'   => wp_strip_all_tags( $f['label'] ),
			'type'    => $f['type'],
			'value'   => WBWCF_Rules::text( $f, $v ),
			'raw'     => is_array( $v ) ? implode( ',', $v ) : $v,
			'section' => $section,
			'email'   => $f['show']['email'],
			'order'   => $f['show']['order'],
		);
		if ( 'file' === $f['type'] ) {
			$item['files'] = array_values( array_filter( array_map( array( 'WBWCF_Files', 'info' ), (array) $v ) ) );
			$item['value'] = implode( ', ', array_column( $item['files'], 'name' ) );
		}
		return $item;
	}

	/** Puts a list of answers into the order, and each one under its own name for exports and other plugins. */
	private static function put( $order, $items ) {
		$order->update_meta_data( self::META, $items );
		foreach ( $items as $i ) {
			$order->update_meta_data( '_wbwcf_' . $i['id'], $i['value'] );
		}
	}

	public static function save( $order ) {
		$state = WBWCF_Rules::state( WBWCF_Rules::post() );
		$items = array();
		foreach ( WBWCF_Fields::all() as $s ) {
			foreach ( $s['fields'] as $f ) {
				$id = $f['id'];
				if ( $f['core'] || empty( $state['vis'][ $id ] ) || in_array( $state['val'][ $id ], array( '', array() ), true ) ) {
					continue;
				}
				$items[] = self::item( $f, $state['val'][ $id ], $s['core'] ? '' : $s['title'] );
			}
		}
		// After a failed payment WooCommerce uses the same order again; what is not answered now must not stay.
		foreach ( self::items( $order ) as $old ) {
			$order->delete_meta_data( '_wbwcf_' . $old['id'] );
		}
		if ( $items ) {
			self::put( $order, $items );
		} else {
			$order->delete_meta_data( self::META );
		}
	}

	/** The order has a number now: its files are kept, and the customer's answers for next time. */
	public static function done( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$fields = WBWCF_Fields::flat();
		$keep   = array();
		foreach ( self::items( $order ) as $i ) {
			foreach ( isset( $i['files'] ) ? $i['files'] : array() as $x ) {
				WBWCF_Files::claim( $x['token'], $order_id );
			}
			if ( ! empty( $fields[ $i['id'] ]['keep'] ) && 'file' !== $i['type'] ) {
				$keep[ $i['id'] ] = 'checks' === $i['type'] ? explode( ',', $i['raw'] ) : $i['raw'];
			}
		}
		$user = $order->get_customer_id();
		if ( $user && $keep ) {
			$old = get_user_meta( $user, WBWCF_Rules::SESSION, true );
			update_user_meta( $user, WBWCF_Rules::SESSION, $keep + ( is_array( $old ) ? $old : array() ) );
		}
	}

	/* ------------------------------------------------------------ emails and pages */

	/** Answers in groups by section title. */
	private static function groups( $order, $where ) {
		$out = array();
		foreach ( self::items( $order ) as $i ) {
			if ( ! empty( $i[ $where ] ) && '' !== $i['value'] ) {
				$out[ $i['section'] ][] = $i;
			}
		}
		return $out;
	}

	private static function value( $order, $i, $link = true ) {
		if ( ! empty( $i['files'] ) ) {
			$out = array();
			foreach ( $i['files'] as $x ) {
				$out[] = $link ? '<a href="' . esc_url( WBWCF_Files::url( $order, $x['token'] ) ) . '">' . esc_html( $x['name'] ) . '</a>' : esc_html( $x['name'] );
			}
			return implode( '<br>', $out );
		}
		if ( 'color' === $i['type'] ) {
			return '<span style="display:inline-block;width:14px;height:14px;border:1px solid #999;vertical-align:-2px;background:' . esc_attr( $i['value'] ) . '"></span> ' . esc_html( $i['value'] );
		}
		return nl2br( esc_html( $i['value'] ) );
	}

	public static function email( $order, $to_admin = false, $plain = false ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		foreach ( self::groups( $order, 'email' ) as $title => $items ) {
			$title = '' !== (string) $title ? $title : WBWCF_Options::text( 'title' );
			if ( $plain ) {
				echo "\n" . esc_html( wc_strtoupper( $title ) ) . "\n\n";
				foreach ( $items as $i ) {
					echo esc_html( $i['label'] ) . ': ';
					if ( empty( $i['files'] ) ) {
						echo esc_html( $i['value'] ) . "\n";
					} else {
						foreach ( $i['files'] as $x ) {
							echo esc_html( $x['name'] ) . ' ' . esc_url_raw( WBWCF_Files::url( $order, $x['token'] ) ) . "\n";
						}
					}
				}
				continue;
			}
			echo '<h2>' . esc_html( $title ) . '</h2><div style="margin-bottom:40px"><table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%">';
			foreach ( $items as $i ) {
				echo '<tr><th class="td" scope="row" style="text-align:' . ( is_rtl() ? 'right' : 'left' ) . ';width:40%">' . esc_html( $i['label'] ) . '</th><td class="td" style="text-align:' . ( is_rtl() ? 'right' : 'left' ) . '">' . self::value( $order, $i ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in value().
			}
			echo '</table></div>';
		}
	}

	/** "Thank you" page and My account. */
	public static function page( $order ) {
		foreach ( self::groups( $order, 'order' ) as $title => $items ) {
			echo '<section class="wbwcf-answers"><h2 class="woocommerce-column__title">' . esc_html( '' !== (string) $title ? $title : WBWCF_Options::text( 'title' ) ) . '</h2><table class="woocommerce-table shop_table wbwcf-table"><tbody>';
			foreach ( $items as $i ) {
				echo '<tr><th scope="row">' . esc_html( $i['label'] ) . '</th><td>' . self::value( $order, $i ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</tbody></table></section>';
		}
	}

	/* ------------------------------------------------------------ the order in the dashboard */

	public static function box( $screen, $thing = null ) {
		$order = $thing instanceof WC_Order ? $thing : ( $thing instanceof WP_Post && 'shop_order' === $thing->post_type ? wc_get_order( $thing->ID ) : null );
		if ( ! $order || ( ! self::items( $order ) && ! self::own() ) ) {
			return;
		}
		add_meta_box( 'wbwcf', __( 'Checkout answers', 'wbw-checkout-field-editor' ), array( __CLASS__, 'show' ), $screen, 'normal', 'high' );
	}

	/** Fields that can be filled in by hand. Without a key only what the order has already. */
	private static function own() {
		return wbwcf_licensed() ? array_filter(
			WBWCF_Fields::flat(),
			static function ( $f ) {
				return ! $f['core'] && $f['on'] && 'file' !== $f['type'] && ! WBWCF_Fields::is_show( $f['type'] );
			}
		) : array();
	}

	public static function show( $thing ) {
		$order = $thing instanceof WC_Order ? $thing : wc_get_order( $thing->ID );
		if ( ! $order ) {
			return;
		}
		$own   = self::own();
		$items = array_column( self::items( $order ), null, 'id' );
		wp_nonce_field( 'wbwcf_order', 'wbwcf_nonce' );
		echo '<style>.wbwcf-o{width:100%;border-collapse:collapse}.wbwcf-o th{width:32%;padding:7px 12px 7px 0;text-align:start;vertical-align:top;font-weight:600}.wbwcf-o td{padding:5px 0;overflow-wrap:anywhere}.wbwcf-o input[type=text],.wbwcf-o select,.wbwcf-o textarea{width:100%;max-width:480px}.wbwcf-o label{display:inline-block;margin:0 14px 4px 0}</style><table class="wbwcf-o">';
		foreach ( $items + $own as $id => $x ) {
			$i    = isset( $items[ $id ] ) ? $items[ $id ] : null;
			$f    = isset( $own[ $id ] ) && ( ! $i || $i['type'] === $own[ $id ]['type'] ) ? $own[ $id ] : null;
			$name = 'wbwcf_order[' . $id . ']';
			$now  = $i ? $i['raw'] : '';
			echo '<tr><th scope="row">' . esc_html( $i ? $i['label'] : wp_strip_all_tags( $f['label'] ) ) . '</th><td>';
			if ( ! $f ) {
				echo self::value( $order, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} elseif ( in_array( $f['type'], array( 'select', 'radio' ), true ) ) {
				$known = array_column( $f['opts'], 'l', 'v' );
				echo '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $f['label'] ) . '"><option value="">–</option>';
				if ( '' !== $now && ! isset( $known[ $now ] ) ) { // A choice that no longer exists.
					echo '<option value="' . esc_attr( $now ) . '" selected>' . esc_html( $i['value'] ) . '</option>';
				}
				foreach ( $known as $v => $l ) {
					echo '<option value="' . esc_attr( $v ) . '"' . selected( $now, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'checks' === $f['type'] ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
				foreach ( $f['opts'] as $o ) {
					echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $o['v'] ) . '"' . checked( in_array( $o['v'], explode( ',', $now ), true ), true, false ) . '> ' . esc_html( $o['l'] ) . '</label>';
				}
			} elseif ( 'checkbox' === $f['type'] ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value=""><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $now, '1', false ) . '> ' . esc_html__( 'Yes', 'wbw-checkout-field-editor' ) . '</label>';
			} elseif ( 'textarea' === $f['type'] ) {
				echo '<textarea rows="3" name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $f['label'] ) . '">' . esc_textarea( $now ) . '</textarea>';
			} elseif ( 'hidden' === $f['type'] ) {
				echo esc_html( $i ? $i['value'] : '–' );
			} else {
				$t = in_array( $f['type'], array( 'date', 'time' ), true ) ? $f['type'] : 'text';
				echo '<input type="' . esc_attr( $t ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $now ) . '" aria-label="' . esc_attr( $f['label'] ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</table>';
		if ( $own ) {
			echo '<p class="description">' . esc_html__( 'You can change the answers here. Click “Update” to save them; extra prices of the order stay as they are.', 'wbw-checkout-field-editor' ) . '</p>';
		}
	}

	public static function edit( $order_id ) {
		if ( ! wbwcf_licensed() || ! isset( $_POST['wbwcf_nonce'], $_POST['wbwcf_order'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwcf_nonce'] ), 'wbwcf_order' ) || ! is_array( $_POST['wbwcf_order'] ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		$in    = wp_unslash( $_POST['wbwcf_order'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned by its type below.
		$own   = self::own();
		$items = array_column( self::items( $order ), null, 'id' );
		$was   = $items;
		$secs  = array_column( WBWCF_Fields::all(), null, 'id' );
		foreach ( $in as $id => $raw ) {
			if ( ! isset( $own[ $id ] ) || 'hidden' === $own[ $id ]['type'] ) {
				continue;
			}
			$f   = $own[ $id ];
			$old = isset( $items[ $id ] ) ? $items[ $id ]['raw'] : '';
			$v   = WBWCF_Rules::clean( $f, $raw );
			$new = is_array( $v ) ? implode( ',', $v ) : $v;
			if ( str_replace( "\r\n", "\n", $new ) === str_replace( "\r\n", "\n", $old ) || ( is_string( $raw ) && $raw === $old ) ) {
				continue; // Unchanged, or a choice that no longer exists.
			}
			if ( '' === $new ) {
				unset( $items[ $id ] );
				$order->delete_meta_data( '_wbwcf_' . $id );
			} else {
				$items[ $id ] = self::item( $f, $v, isset( $items[ $id ] ) ? $items[ $id ]['section'] : ( $secs[ $f['sec'] ]['core'] ? '' : $secs[ $f['sec'] ]['title'] ) );
			}
		}
		if ( $items !== $was ) {
			self::put( $order, array_values( $items ) );
			$order->save();
		}
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( ! $f['core'] && $f['show']['list'] ) {
				$new[ 'wbwcf_' . $id ] = wp_strip_all_tags( $f['label'] );
			}
		}
		$at = array_search( 'order_total', array_keys( $cols ), true );
		return false === $at ? $cols + $new : array_slice( $cols, 0, $at, true ) + $new + array_slice( $cols, $at, null, true );
	}

	public static function column( $col, $order ) {
		if ( 0 !== strpos( $col, 'wbwcf_' ) ) {
			return;
		}
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		foreach ( $order ? self::items( $order ) : array() as $i ) {
			if ( 'wbwcf_' . $i['id'] === $col ) {
				echo self::value( $order, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				return;
			}
		}
		$v = $order ? self::block_answer( $order, substr( $col, 6 ) ) : '';
		echo esc_html( '' !== $v ? $v : '–' );
	}
}
