<?php
/**
 * Dynamic content: parts of the post inside the normal widgets of Elementor.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

trait WBWBW_Tag {

	public function get_name() {
		return 'wbwbw-' . static::NAME;
	}

	public function get_title() {
		$t = array( 'title' => __( 'Post title', 'wbw-post-grid' ), 'excerpt' => __( 'Post excerpt', 'wbw-post-grid' ), 'date' => __( 'Post date', 'wbw-post-grid' ), 'author' => __( 'Post author', 'wbw-post-grid' ), 'terms' => __( 'Post categories or tags', 'wbw-post-grid' ), 'field' => __( 'Post custom field', 'wbw-post-grid' ), 'link' => __( 'Post link', 'wbw-post-grid' ), 'image' => __( 'Post image', 'wbw-post-grid' ) );
		return 'WBW ' . $t[ static::NAME ];
	}

	public function get_group() {
		return 'wbwbw';
	}

	public function get_categories() {
		return array( static::KIND );
	}
}

class WBWBW_Tag_Title extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'title';
	const KIND = 'text';
	public function render() {
		$p = WBWBW_Data::post();
		echo $p ? esc_html( html_entity_decode( WBWBW_Parts::name( $p ), ENT_QUOTES, 'UTF-8' ) ) : '';
	}
}

class WBWBW_Tag_Excerpt extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'excerpt';
	const KIND = 'text';
	protected function register_controls() {
		$this->add_control( 'words', array( 'label' => __( 'Number of words', 'wbw-post-grid' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 300, 'default' => 25 ) );
	}
	public function render() {
		$p = WBWBW_Data::post();
		echo $p ? esc_html( wp_strip_all_tags( html_entity_decode( WBWBW_Parts::excerpt( $p, (int) $this->get_settings( 'words' ) ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
	}
}

class WBWBW_Tag_Date extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'date';
	const KIND = 'text';
	protected function register_controls() {
		$this->add_control( 'which', array( 'label' => __( 'Date', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Published', 'wbw-post-grid' ), 'modified' => __( 'Last changed', 'wbw-post-grid' ) ), 'default' => '' ) );
		$this->add_control( 'own', array( 'label' => __( 'Format', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '', 'description' => __( 'Such as j F Y. Empty: like the website.', 'wbw-post-grid' ) ) );
	}
	public function render() {
		$p = WBWBW_Data::post();
		echo $p ? esc_html( wp_strip_all_tags( html_entity_decode( WBWBW_Parts::date( $p, 'own', $this->get_settings( 'own' ), 'modified' === $this->get_settings( 'which' ) ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
	}
}

class WBWBW_Tag_Author extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'author';
	const KIND = 'text';
	public function render() {
		$p = WBWBW_Data::post();
		echo $p ? esc_html( get_the_author_meta( 'display_name', $p->post_author ) ) : '';
	}
}

class WBWBW_Tag_Terms extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'terms';
	const KIND = 'text';
	protected function register_controls() {
		$this->add_control( 'tax', array( 'label' => __( 'Group', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Fitting', 'wbw-post-grid' ) ) + WBWBW_Data::taxonomies(), 'default' => '' ) );
	}
	public function render() {
		$p = WBWBW_Data::post();
		echo $p ? wp_kses_post( WBWBW_Parts::terms( $p, (string) $this->get_settings( 'tax' ), false ) ) : '';
	}
}

class WBWBW_Tag_Field extends \Elementor\Core\DynamicTags\Tag {
	use WBWBW_Tag;
	const NAME = 'field';
	const KIND = 'text';
	protected function register_controls() {
		$this->add_control( 'key', array( 'label' => __( 'Name of the field', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '' ) );
	}
	public function render() {
		$p   = WBWBW_Data::post();
		$key = WBWBW_Data::open_field( $this->get_settings( 'key' ) );
		$v   = $p && $key ? get_post_meta( $p->ID, $key, true ) : '';
		echo is_scalar( $v ) ? wp_kses_post( (string) $v ) : '';
	}
}

class WBWBW_Tag_Link extends \Elementor\Core\DynamicTags\Data_Tag {
	use WBWBW_Tag;
	const NAME = 'link';
	const KIND = 'url';
	public function get_value( array $options = array() ) {
		$p = WBWBW_Data::post();
		return $p ? get_permalink( $p ) : '';
	}
}

class WBWBW_Tag_Image extends \Elementor\Core\DynamicTags\Data_Tag {
	use WBWBW_Tag;
	const NAME = 'image';
	const KIND = 'image';
	public function get_value( array $options = array() ) {
		$p  = WBWBW_Data::post();
		$id = $p ? WBWBW_Parts::image_id( $p, true ) : 0;
		return $id ? array( 'id' => $id, 'url' => wp_get_attachment_image_url( $id, 'full' ) ) : array();
	}
}
