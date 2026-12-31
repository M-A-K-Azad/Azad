<?php
/**
 * Customizer: Appearance → Customize → WBW Starter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wbw_starter_customize( $wp_customize ) {
	$pro_note = wbw_starter_pro() ? '' : ' ' . __( '(needs the free monthly key)', 'wbw-starter' );

	$wp_customize->add_section(
		'wbw_starter',
		array(
			'title'       => __( 'WBW Starter', 'wbw-starter' ),
			'priority'    => 30,
			'description' => wbw_starter_pro()
				? __( 'Your free key is active. All features are on.', 'wbw-starter' )
				: __( 'Some options need the free monthly key: Settings → WBW Licenses.', 'wbw-starter' ),
		)
	);

	$wp_customize->add_setting( 'wbw_accent', array( 'default' => '#2753d7', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'wbw_accent', array( 'label' => __( 'Accent colour', 'wbw-starter' ) . $pro_note, 'section' => 'wbw_starter' ) ) );

	$wp_customize->add_setting( 'wbw_layout', array( 'default' => 'right', 'sanitize_callback' => 'wbw_starter_sanitize_layout' ) );
	$wp_customize->add_control( 'wbw_layout', array( 'label' => __( 'Sidebar', 'wbw-starter' ), 'section' => 'wbw_starter', 'type' => 'select', 'choices' => array( 'right' => __( 'Right sidebar', 'wbw-starter' ), 'none' => __( 'No sidebar', 'wbw-starter' ) ) ) );

	$toggles = array(
		'wbw_sticky'      => __( 'Sticky header', 'wbw-starter' ),
		'wbw_breadcrumbs' => __( 'Breadcrumbs', 'wbw-starter' ),
		'wbw_share'       => __( 'Share buttons', 'wbw-starter' ),
		'wbw_author'      => __( 'Author box', 'wbw-starter' ),
		'wbw_related'     => __( 'Related posts', 'wbw-starter' ),
	);
	foreach ( $toggles as $id => $label ) {
		$wp_customize->add_setting( $id, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$wp_customize->add_control( $id, array( 'label' => $label . $pro_note, 'section' => 'wbw_starter', 'type' => 'checkbox' ) );
	}

	$wp_customize->add_setting( 'wbw_footer_text', array( 'default' => '', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'wbw_footer_text', array( 'label' => __( 'Footer text', 'wbw-starter' ), 'section' => 'wbw_starter', 'type' => 'textarea' ) );
}
add_action( 'customize_register', 'wbw_starter_customize' );

function wbw_starter_sanitize_layout( $v ) {
	return in_array( $v, array( 'right', 'none' ), true ) ? $v : 'right';
}

/**
 * Is an extra feature on? (enabled in Customizer AND free key active)
 */
function wbw_starter_feature( $id ) {
	return wbw_starter_pro() && get_theme_mod( $id, true );
}
