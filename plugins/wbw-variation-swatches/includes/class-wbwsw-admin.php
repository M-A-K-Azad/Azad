<?php
/**
 * Swatch fields for attributes, their terms, product categories and products.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Admin {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'term_hooks' ) );
		// Products → Attributes.
		add_action( 'woocommerce_after_add_attribute_fields', array( __CLASS__, 'attribute_add' ) );
		add_action( 'woocommerce_after_edit_attribute_fields', array( __CLASS__, 'attribute_edit' ) );
		add_action( 'woocommerce_attribute_added', array( __CLASS__, 'attribute_save' ), 10, 2 );
		add_action( 'woocommerce_attribute_updated', array( __CLASS__, 'attribute_save' ), 10, 3 );
		add_action( 'woocommerce_attribute_deleted', array( __CLASS__, 'attribute_deleted' ), 10, 2 );
		// Product.
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
	}

	public static function assets() {
		$screen = get_current_screen();
		$tax    = $screen && $screen->taxonomy && 0 === strpos( $screen->taxonomy, 'pa_' );
		if ( ! $screen || ( ! $tax && 'product' !== $screen->id ) ) {
			return;
		}
		self::enqueue();
	}

	public static function enqueue() {
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwsw-admin', WBWSW_URL . 'assets/admin.css', array(), WBWSW_VERSION );
		wp_enqueue_script( 'wbwsw-admin', WBWSW_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWSW_VERSION, true );
		wp_localize_script(
			'wbwsw-admin',
			'WBWSW_ADMIN',
			array(
				'choose' => __( 'Choose a picture', 'wbw-variation-swatches' ),
				'use'    => __( 'Use', 'wbw-variation-swatches' ),
				'remove' => __( 'Remove this picture', 'wbw-variation-swatches' ),
				'reset'  => __( 'Put every setting back to its original value? Your swatch colours, images and license key are kept.', 'wbw-variation-swatches' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function type_select( $name, $id, $now, $first = '' ) {
		$html = '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '">';
		foreach ( WBWSW_Options::types() as $v => $label ) {
			$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( '' === $v && $first ? $first : $label ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function color_field( $name, $value, $label ) {
		return '<input type="text" class="wbwsw-color" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" aria-label="' . esc_attr( $label ) . '">';
	}

	private static function image_field( $name, $id ) {
		$id = $id && wp_attachment_is_image( $id ) ? (int) $id : 0;
		return '<span class="wbwsw-pic"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . ( $id ? $id : '' ) . '"><span class="wbwsw-pic-v">' . ( $id ? wp_get_attachment_image( $id, array( 60, 60 ), false, array( 'alt' => '' ) ) : '' ) . '</span><button type="button" class="button wbwsw-pic-add">' . esc_html__( 'Choose a picture', 'wbw-variation-swatches' ) . '</button> <button type="button" class="button-link wbwsw-pic-x"' . ( $id ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'wbw-variation-swatches' ) . '</button></span>';
	}

	/* ------------------------------------------------------------ attributes */

	private static function attribute_help() {
		return __( 'Automatic: colour when the terms have colours, image when they have pictures, else a label. A product can have its own choice.', 'wbw-variation-swatches' );
	}

	public static function attribute_add() {
		wp_nonce_field( 'wbwsw_attribute', 'wbwsw_nonce', false );
		echo '<div class="form-field"><label for="wbwsw_type">' . esc_html__( 'Swatch type', 'wbw-variation-swatches' ) . '</label>' . self::type_select( 'wbwsw_type', 'wbwsw_type', '' ) . '<p class="description">' . esc_html( self::attribute_help() ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in type_select().
	}

	public static function attribute_edit() {
		$a = wc_get_attribute( isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $a ) {
			return;
		}
		echo '<tr class="form-field"><th scope="row"><label for="wbwsw_type">' . esc_html__( 'Swatch type', 'wbw-variation-swatches' ) . '</label></th><td>';
		wp_nonce_field( 'wbwsw_attribute', 'wbwsw_nonce', false );
		echo self::type_select( 'wbwsw_type', 'wbwsw_type', WBWSW_Options::attribute_type( preg_replace( '/^pa_/', '', $a->slug ) ) ) . '<p class="description">' . esc_html( self::attribute_help() ) . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in type_select().
	}

	public static function attribute_save( $id, $data, $old = '' ) {
		$name = isset( $data['attribute_name'] ) ? $data['attribute_name'] : '';
		if ( ! $name ) {
			return;
		}
		if ( isset( $_POST['wbwsw_type'], $_POST['wbwsw_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['wbwsw_nonce'] ), 'wbwsw_attribute' ) && current_user_can( 'manage_product_terms' ) ) {
			WBWSW_Options::save_attribute_type( $name, sanitize_key( $_POST['wbwsw_type'] ), $old );
		} elseif ( $old && $old !== $name ) {
			WBWSW_Options::save_attribute_type( $name, WBWSW_Options::attribute_type( $old ), $old );
		}
	}

	public static function attribute_deleted( $id, $name ) {
		WBWSW_Options::save_attribute_type( $name, '' );
	}

	/* ------------------------------------------------------------ terms and categories */

	public static function term_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $tax ) {
			add_action( $tax . '_add_form_fields', array( __CLASS__, 'term_add' ) );
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_edit' ) );
			add_action( 'created_' . $tax, array( __CLASS__, 'term_save' ) );
			add_action( 'edited_' . $tax, array( __CLASS__, 'term_save' ) );
			add_filter( 'manage_edit-' . $tax . '_columns', array( __CLASS__, 'column' ) );
			add_filter( 'manage_' . $tax . '_custom_column', array( __CLASS__, 'column_value' ), 10, 3 );
		}
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'cat_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'cat_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'cat_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'cat_save' ) );
	}

	private static function term_fields( $id ) {
		return array(
			array( __( 'Swatch colour', 'wbw-variation-swatches' ), self::color_field( 'wbwsw_color', $id ? get_term_meta( $id, 'wbwsw_color', true ) : '', __( 'Swatch colour', 'wbw-variation-swatches' ) ), '' ),
			array( __( 'Second colour', 'wbw-variation-swatches' ), self::color_field( 'wbwsw_color2', $id ? get_term_meta( $id, 'wbwsw_color2', true ) : '', __( 'Second colour', 'wbw-variation-swatches' ) ), __( 'For two-colour products. Leave empty for one colour.', 'wbw-variation-swatches' ) ),
			array( __( 'Swatch picture', 'wbw-variation-swatches' ), self::image_field( 'wbwsw_image', $id ? get_term_meta( $id, 'wbwsw_image', true ) : 0 ), __( 'For image swatches and tooltips.', 'wbw-variation-swatches' ) ),
		);
	}

	public static function term_add() {
		wp_nonce_field( 'wbwsw_term', 'wbwsw_nonce', false );
		foreach ( self::term_fields( 0 ) as $f ) {
			echo '<div class="form-field"><label>' . esc_html( $f[0] ) . '</label>' . $f[1] . '<p>' . esc_html( $f[2] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fields are escaped where they are made.
		}
	}

	public static function term_edit( $term ) {
		foreach ( self::term_fields( $term->term_id ) as $i => $f ) {
			echo '<tr class="form-field"><th scope="row">' . esc_html( $f[0] ) . '</th><td>';
			if ( ! $i ) {
				wp_nonce_field( 'wbwsw_term', 'wbwsw_nonce', false );
			}
			echo $f[1] . '<p class="description">' . esc_html( $f[2] ) . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above.
		}
	}

	private static function may_save_term( $id ) {
		return isset( $_POST['wbwsw_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['wbwsw_nonce'] ), 'wbwsw_term' ) && current_user_can( 'edit_term', $id );
	}

	private static function set_term( $id, $key, $value ) {
		if ( $value ) {
			update_term_meta( $id, $key, $value );
		} else {
			delete_term_meta( $id, $key );
		}
	}

	public static function term_save( $id ) {
		if ( ! self::may_save_term( $id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in may_save_term().
		foreach ( array( 'wbwsw_color', 'wbwsw_color2' ) as $key ) {
			self::set_term( $id, $key, isset( $_POST[ $key ] ) ? sanitize_hex_color( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '' );
		}
		$image = isset( $_POST['wbwsw_image'] ) ? absint( $_POST['wbwsw_image'] ) : 0;
		// phpcs:enable
		self::set_term( $id, 'wbwsw_image', $image && wp_attachment_is_image( $image ) ? $image : 0 );
	}

	public static function column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$out['wbwsw'] = __( 'Swatch', 'wbw-variation-swatches' );
			}
			$out[ $key ] = $label;
		}
		return $out;
	}

	public static function column_value( $html, $column, $id ) {
		if ( 'wbwsw' !== $column ) {
			return $html;
		}
		$image = (int) get_term_meta( $id, 'wbwsw_image', true );
		$a     = sanitize_hex_color( (string) get_term_meta( $id, 'wbwsw_color', true ) );
		$b     = sanitize_hex_color( (string) get_term_meta( $id, 'wbwsw_color2', true ) );
		$out   = $a ? '<span class="wbwsw-dot" style="background:linear-gradient(135deg,' . esc_attr( $a ) . ' 50%,' . esc_attr( $b ? $b : $a ) . ' 50%)"></span>' : '';
		$out  .= $image ? wp_get_attachment_image( $image, array( 34, 34 ), false, array( 'alt' => '', 'class' => 'wbwsw-dot' ) ) : '';
		return $out ? $out : '—';
	}

	private static function show_select( $now ) {
		$html = '<select name="wbwsw_show" id="wbwsw_show">';
		foreach ( array( '' => __( 'As in the general settings', 'wbw-variation-swatches' ), 'yes' => __( 'Show swatches', 'wbw-variation-swatches' ), 'no' => __( 'Show normal dropdowns', 'wbw-variation-swatches' ) ) as $v => $label ) {
			$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	public static function cat_add() {
		wp_nonce_field( 'wbwsw_term', 'wbwsw_nonce', false );
		echo '<div class="form-field"><label for="wbwsw_show">' . esc_html__( 'Variation swatches', 'wbw-variation-swatches' ) . '</label>' . self::show_select( '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in show_select().
	}

	public static function cat_edit( $term ) {
		echo '<tr class="form-field"><th scope="row"><label for="wbwsw_show">' . esc_html__( 'Variation swatches', 'wbw-variation-swatches' ) . '</label></th><td>';
		wp_nonce_field( 'wbwsw_term', 'wbwsw_nonce', false );
		echo self::show_select( get_term_meta( $term->term_id, WBWSW_Data::CAT, true ) ) . '<p class="description">' . esc_html__( 'For the products of this category. A product can have its own choice.', 'wbw-variation-swatches' ) . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above.
	}

	public static function cat_save( $id ) {
		if ( self::may_save_term( $id ) && isset( $_POST['wbwsw_show'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in may_save_term().
			$v = sanitize_key( $_POST['wbwsw_show'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::set_term( $id, WBWSW_Data::CAT, in_array( $v, array( 'yes', 'no' ), true ) ? $v : '' );
		}
	}

	/* ------------------------------------------------------------ product */

	public static function tab( $tabs ) {
		$tabs['wbwsw'] = array(
			'label'    => __( 'Swatches', 'wbw-variation-swatches' ),
			'target'   => 'wbwsw_panel',
			'class'    => array( 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	public static function panel() {
		global $product_object;
		$meta = WBWSW_Data::product_meta( $product_object ? $product_object->get_id() : 0 );
		echo '<div id="wbwsw_panel" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		wp_nonce_field( 'wbwsw_product', 'wbwsw_product_nonce', false );
		echo '<p class="form-field"><label for="wbwsw_show">' . esc_html__( 'This product', 'wbw-variation-swatches' ) . '</label>' . self::show_select( $meta['show'] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in show_select().
		$any = false;
		foreach ( $product_object ? $product_object->get_attributes() : array() as $key => $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_variation() ) {
				continue;
			}
			$any  = true;
			$own  = isset( $meta['attrs'][ $key ] ) ? $meta['attrs'][ $key ] : array();
			$base = 'wbwsw_attr[' . $key . ']';
			$id   = 'wbwsw_type_' . $key;
			echo '<div class="options_group wbwsw-attr"><p class="form-field"><label for="' . esc_attr( $id ) . '">' . esc_html( wc_attribute_label( $attribute->get_name() ) ) . '</label>' . self::type_select( $base . '[type]', $id, isset( $own['type'] ) ? $own['type'] : '', $attribute->is_taxonomy() ? __( 'As in Products → Attributes', 'wbw-variation-swatches' ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in type_select().
			echo '<details' . ( empty( $own['options'] ) ? '' : ' open' ) . '><summary>' . esc_html( $attribute->is_taxonomy() ? __( 'Other colours or pictures for this product only', 'wbw-variation-swatches' ) : __( 'Colours and pictures', 'wbw-variation-swatches' ) ) . '</summary><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-variation-swatches' ) . '</th><th scope="col">' . esc_html__( 'Colour', 'wbw-variation-swatches' ) . '</th><th scope="col">' . esc_html__( 'Second colour', 'wbw-variation-swatches' ) . '</th><th scope="col">' . esc_html__( 'Picture', 'wbw-variation-swatches' ) . '</th></tr></thead><tbody>';
			$options = array();
			if ( $attribute->is_taxonomy() ) {
				foreach ( (array) $attribute->get_terms() as $term ) {
					$options[ $term->slug ] = $term->name;
				}
			} else {
				foreach ( $attribute->get_options() as $o ) {
					$options[ $o ] = $o;
				}
			}
			$n = 0;
			foreach ( $options as $value => $name ) {
				$o = isset( $own['options'][ $value ] ) ? $own['options'][ $value ] : array();
				$f = $base . '[options][' . $n++ . ']';
				echo '<tr><td><input type="hidden" name="' . esc_attr( $f ) . '[value]" value="' . esc_attr( $value ) . '">' . esc_html( $name ) . '</td><td>' . self::color_field( $f . '[color]', isset( $o['color'] ) ? $o['color'] : '', $name ) . '</td><td>' . self::color_field( $f . '[color2]', isset( $o['color2'] ) ? $o['color2'] : '', $name ) . '</td><td>' . self::image_field( $f . '[image]', isset( $o['image'] ) ? $o['image'] : 0 ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fields are escaped where they are made.
			}
			echo '</tbody></table></details></div>';
		}
		if ( ! $any ) {
			echo '<p>' . esc_html__( 'Add attributes under Attributes, tick “Used for variations” and save the product. Their swatches appear here.', 'wbw-variation-swatches' ) . '</p>';
		}
		echo '</div>';
	}

	public static function save_product( $product ) {
		if ( ! isset( $_POST['wbwsw_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwsw_product_nonce'] ), 'wbwsw_product' ) || ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		$show = isset( $_POST['wbwsw_show'] ) ? sanitize_key( $_POST['wbwsw_show'] ) : '';
		$in   = isset( $_POST['wbwsw_attr'] ) && is_array( $_POST['wbwsw_attr'] ) ? wp_unslash( $_POST['wbwsw_attr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is checked below.
		$out  = array( 'show' => in_array( $show, array( 'yes', 'no' ), true ) ? $show : '', 'attrs' => array() );
		foreach ( $in as $key => $a ) {
			if ( ! is_array( $a ) ) {
				continue;
			}
			$row = array_filter( array( 'type' => WBWSW_Options::clean_type( isset( $a['type'] ) ? $a['type'] : '' ) ) );
			foreach ( isset( $a['options'] ) && is_array( $a['options'] ) ? $a['options'] : array() as $o ) {
				if ( ! is_array( $o ) || ! isset( $o['value'] ) || ! is_string( $o['value'] ) ) {
					continue;
				}
				$image = isset( $o['image'] ) && is_string( $o['image'] ) ? absint( $o['image'] ) : 0;
				$mine  = array_filter(
					array(
						'color'  => isset( $o['color'] ) && is_string( $o['color'] ) ? sanitize_hex_color( $o['color'] ) : '',
						'color2' => isset( $o['color2'] ) && is_string( $o['color2'] ) ? sanitize_hex_color( $o['color2'] ) : '',
						'image'  => $image && wp_attachment_is_image( $image ) ? $image : 0,
					)
				);
				if ( $mine ) {
					$row['options'][ wc_clean( $o['value'] ) ] = $mine;
				}
			}
			if ( $row ) {
				$out['attrs'][ sanitize_title( $key ) ] = $row;
			}
		}
		if ( $out['show'] || $out['attrs'] ) {
			$product->update_meta_data( WBWSW_Data::META, $out );
		} else {
			$product->delete_meta_data( WBWSW_Data::META );
		}
	}
}
