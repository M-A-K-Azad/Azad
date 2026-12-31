<?php
/**
 * Lists of posts. All nine widgets have the same settings and begin with different ones.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWBW_List extends WBWBW_Widget {

	/** What this widget begins with: source, layout, cols, count, listen and so on. */
	protected static function start() {
		return array();
	}

	private static function first( $key, $else ) {
		$x = static::start();
		return $x[ $key ] ?? $else;
	}

	protected static function sources() {
		return array(
			'all'     => __( 'All posts', 'wbw-post-grid' ),
			'current' => __( 'Posts of the archive page', 'wbw-post-grid' ),
			'related' => __( 'Related to the post of the page', 'wbw-post-grid' ),
			'popular' => __( 'Most discussed posts', 'wbw-post-grid' ),
			'sticky'  => __( 'Sticky posts', 'wbw-post-grid' ),
			'hand'    => __( 'Chosen by hand', 'wbw-post-grid' ),
		);
	}

	protected static function sizes() {
		$sizes = array();
		foreach ( get_intermediate_image_sizes() as $i ) {
			$sizes[ $i ] = $i;
		}
		return $sizes + array( 'full' => __( 'Full size', 'wbw-post-grid' ) );
	}

	protected function register_controls() {
		$this->query_controls();
		$this->layout_controls();
		$this->card_controls();
		$this->style_controls();
	}

	private function query_controls() {
		$narrow = array( 'source!' => 'hand' );
		$this->open( 'q', __( 'Which posts', 'wbw-post-grid' ) );
		$this->pick( 'source', __( 'Show', 'wbw-post-grid' ), self::sources(), self::first( 'source', 'all' ) );
		$this->many( 'types', __( 'Post types', 'wbw-post-grid' ), WBWBW_Data::types(), array( 'post' ), array( 'source' => array( 'all', 'popular', 'sticky', 'current' ) ), __( 'Also pages, products, projects and other types of your website.', 'wbw-post-grid' ) );
		$this->pick( 'alike', __( 'Related by', 'wbw-post-grid' ), array( 'both' => __( 'Categories and tags', 'wbw-post-grid' ), 'cat' => __( 'Categories', 'wbw-post-grid' ), 'tag' => __( 'Tags', 'wbw-post-grid' ) ), 'both', array( 'source' => 'related' ) );
		$this->find( 'pick', __( 'Posts', 'wbw-post-grid' ), 'post', array( 'source' => 'hand' ) );
		$this->num( 'count', __( 'Number of posts', 'wbw-post-grid' ), self::first( 'count', 6 ), 1, 100, array(), __( 'With pages: posts per page.', 'wbw-post-grid' ) );
		$this->pick( 'orderby', __( 'Order', 'wbw-post-grid' ), array( '' => __( 'Fitting', 'wbw-post-grid' ) ) + WBWBW_Data::orders() + array( 'modified' => __( 'Last changed first', 'wbw-post-grid' ), 'menu' => __( 'Order of the pages', 'wbw-post-grid' ), 'field' => __( 'By a custom field', 'wbw-post-grid' ), 'random' => __( 'By chance', 'wbw-post-grid' ) ) );
		$by = array( 'orderby' => 'field' );
		$this->text( 'order_key', __( 'Name of the field', 'wbw-post-grid' ), '', $by, __( 'Posts without this field are not shown.', 'wbw-post-grid' ) );
		$this->yes( 'order_num', __( 'It is a number', 'wbw-post-grid' ), '', $by );
		$this->pick( 'order_dir', __( 'Direction', 'wbw-post-grid' ), array( 'desc' => __( 'Largest first', 'wbw-post-grid' ), 'asc' => __( 'Smallest first', 'wbw-post-grid' ) ), 'desc', $by );
		$this->pick( 'sticky', __( 'Sticky posts', 'wbw-post-grid' ), array( '' => __( 'Like all others', 'wbw-post-grid' ), 'first' => __( 'Before all others', 'wbw-post-grid' ), 'not' => __( 'Leave out', 'wbw-post-grid' ) ), self::first( 'sticky', '' ), array( 'source!' => array( 'hand', 'sticky' ) ) );
		$this->find( 'cats', __( 'Only these categories', 'wbw-post-grid' ), 'cat', $narrow );
		$has = $narrow + array( 'cats!' => array() );
		$this->pick( 'cats_how', __( 'Posts must be in', 'wbw-post-grid' ), array( 'any' => __( 'one of them', 'wbw-post-grid' ), 'all' => __( 'all of them', 'wbw-post-grid' ) ), 'any', $has );
		$this->yes( 'kids', __( 'Also their subcategories', 'wbw-post-grid' ), 'yes', $has );
		$this->end_controls_section();

		$this->open( 'q2', __( 'More conditions', 'wbw-post-grid' ), false, $narrow );
		$this->find( 'tags', __( 'Only these tags', 'wbw-post-grid' ), 'tag' );
		$this->find( 'terms', __( 'Only these terms of any group', 'wbw-post-grid' ), 'term', array(), true, __( 'For other post types. Terms of the same group: one is enough.', 'wbw-post-grid' ) );
		$this->find( 'authors', __( 'Only these authors', 'wbw-post-grid' ), 'author' );
		$this->find( 'not_terms', __( 'Not these categories, tags or terms', 'wbw-post-grid' ), 'term' );
		$this->find( 'not', __( 'Not these posts', 'wbw-post-grid' ), 'post' );
		$this->find( 'not_authors', __( 'Not these authors', 'wbw-post-grid' ), 'author' );
		$this->yes( 'not_self', __( 'Leave out the post of the page', 'wbw-post-grid' ) );
		$this->yes( 'unique', __( 'Leave out what is shown above', 'wbw-post-grid' ), self::first( 'unique', '' ), array(), __( 'Posts that another WBW list on this page has shown already.', 'wbw-post-grid' ) );
		$this->num( 'days', __( 'Not older than (days)', 'wbw-post-grid' ), '', 0, 9999 );
		foreach ( array( 'from' => __( 'Published from', 'wbw-post-grid' ), 'to' => __( 'Published until', 'wbw-post-grid' ) ) as $k => $l ) {
			$this->add_control( $k, array( 'label' => $l, 'type' => C::DATE_TIME, 'picker_options' => array( 'enableTime' => false ), 'default' => '' ) );
		}
		$this->yes( 'only_pic', __( 'Only with featured image', 'wbw-post-grid' ), '' );
		$this->text( 'words', __( 'With these words', 'wbw-post-grid' ) );
		$r = new \Elementor\Repeater();
		$r->add_control( 'key', array( 'label' => __( 'Name of the field', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '' ) );
		$r->add_control( 'op', array( 'label' => __( 'Condition', 'wbw-post-grid' ), 'type' => C::SELECT, 'default' => 'is', 'options' => array( 'is' => __( 'is', 'wbw-post-grid' ), 'not' => __( 'is not', 'wbw-post-grid' ), 'more' => __( 'more than', 'wbw-post-grid' ), 'min' => __( 'at least', 'wbw-post-grid' ), 'less' => __( 'less than', 'wbw-post-grid' ), 'max' => __( 'at most', 'wbw-post-grid' ), 'has' => __( 'contains', 'wbw-post-grid' ), 'hasnot' => __( 'does not contain', 'wbw-post-grid' ), 'set' => __( 'is there', 'wbw-post-grid' ), 'unset' => __( 'is not there', 'wbw-post-grid' ) ) ) );
		$with = array( 'op!' => array( 'set', 'unset' ) );
		$r->add_control( 'value', array( 'label' => __( 'Value', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '', 'condition' => $with ) );
		$r->add_control( 'type', array( 'label' => __( 'Compare as', 'wbw-post-grid' ), 'type' => C::SELECT, 'default' => 'CHAR', 'options' => array( 'CHAR' => __( 'Text', 'wbw-post-grid' ), 'NUMERIC' => __( 'Number', 'wbw-post-grid' ), 'DATE' => __( 'Date', 'wbw-post-grid' ) ), 'condition' => $with, 'description' => __( 'For a date, the value “today” is the current day.', 'wbw-post-grid' ) ) );
		$this->add_control( 'where', array( 'label' => __( 'Conditions for custom fields', 'wbw-post-grid' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'default' => array(), 'title_field' => '{{{ key }}}', 'prevent_empty' => false ) );
		$this->pick( 'where_how', __( 'Of these conditions', 'wbw-post-grid' ), array( 'all' => __( 'all must fit', 'wbw-post-grid' ), 'any' => __( 'one is enough', 'wbw-post-grid' ) ), 'all', array( 'where!' => array() ) );
		$this->num( 'offset', __( 'Skip the first', 'wbw-post-grid' ), '', 0, 9999 );
		$this->end_controls_section();
	}

	private function layout_controls() {
		$swipe = array( 'layout' => array( 'carousel', 'slider' ) );
		$stand = array( 'layout' => array( 'grid', 'list', 'masonry', 'magazine' ) );
		$this->open( 'l', __( 'Layout', 'wbw-post-grid' ) );
		$this->text( 'head', __( 'Heading above', 'wbw-post-grid' ), self::first( 'head', '' ), array(), __( 'It is hidden together with the list when there are no posts.', 'wbw-post-grid' ) );
		$this->pick( 'layout', __( 'Layout', 'wbw-post-grid' ), array( 'grid' => __( 'Grid', 'wbw-post-grid' ), 'list' => __( 'List', 'wbw-post-grid' ), 'masonry' => __( 'Masonry', 'wbw-post-grid' ), 'magazine' => __( 'Magazine', 'wbw-post-grid' ), 'carousel' => __( 'Carousel', 'wbw-post-grid' ), 'slider' => __( 'Slider', 'wbw-post-grid' ) ), self::first( 'layout', 'grid' ) );
		$this->pick( 'mag', __( 'Arrangement', 'wbw-post-grid' ), array( 'side' => __( 'One large, small ones beside it', 'wbw-post-grid' ), 'top' => __( 'One large on top, small ones below', 'wbw-post-grid' ), 'hero' => __( 'Text on a large picture, small ones below', 'wbw-post-grid' ), 'tiles' => __( 'Tiles without gaps between sizes', 'wbw-post-grid' ), 'zig' => __( 'Picture left and right in turn', 'wbw-post-grid' ) ), self::first( 'mag', 'side' ), array( 'layout' => 'magazine' ) );
		$cols = self::first( 'cols', 3 );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-post-grid' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 10, 'step' => 0.1, 'default' => $cols, 'tablet_default' => min( $cols, 2 ), 'mobile_default' => 1, 'description' => __( 'In a carousel, 3.3 shows a part of the next post.', 'wbw-post-grid' ), 'selectors' => array( '{{WRAPPER}}' => '--wbwbw-cols: {{VALUE}};' ), 'conditions' => array( 'relation' => 'or', 'terms' => array( array( 'name' => 'layout', 'operator' => 'in', 'value' => array( 'grid', 'list', 'masonry', 'carousel' ) ), array( 'relation' => 'and', 'terms' => array( array( 'name' => 'layout', 'operator' => '==', 'value' => 'magazine' ), array( 'name' => 'mag', 'operator' => 'in', 'value' => array( 'top', 'hero' ) ) ) ) ) ) ) );
		$this->size( 'gap', __( 'Space between posts', 'wbw-post-grid' ), '', '--wbwbw-gap', 100 );
		$this->num( 'rows', __( 'Rows', 'wbw-post-grid' ), 1, 1, 4, array( 'layout' => 'carousel' ) );
		$this->yes( 'arrows', __( 'Arrows', 'wbw-post-grid' ), 'yes', $swipe );
		$this->pick( 'arrows_at', __( 'Place of the arrows', 'wbw-post-grid' ), array( 'side' => __( 'At the sides', 'wbw-post-grid' ), 'top' => __( 'Above, at the end', 'wbw-post-grid' ), 'below' => __( 'Below', 'wbw-post-grid' ) ), 'side', $swipe + array( 'arrows' => 'yes' ) );
		$this->yes( 'dots', __( 'Dots', 'wbw-post-grid' ), 'yes', $swipe );
		$this->yes( 'loop', __( 'Begin again after the last one', 'wbw-post-grid' ), 'yes', $swipe );
		$this->pick( 'step', __( 'One click moves', 'wbw-post-grid' ), array( 'page' => __( 'All visible posts', 'wbw-post-grid' ), 'one' => __( 'One post', 'wbw-post-grid' ) ), 'page', array( 'layout' => 'carousel' ) );
		$this->num( 'auto', __( 'Moves by itself every … seconds', 'wbw-post-grid' ), 0, 0, 60, $swipe, __( '0: never. It stops under the mouse, has a pause button, and never moves for visitors who asked their device for less motion.', 'wbw-post-grid' ) );
		$this->pick( 'pager', __( 'More posts', 'wbw-post-grid' ), array( '' => __( 'No pages', 'wbw-post-grid' ), 'numbers' => __( 'Page numbers', 'wbw-post-grid' ), 'prevnext' => __( 'Newer and older', 'wbw-post-grid' ), 'more' => __( 'Button “Load more”', 'wbw-post-grid' ), 'scroll' => __( 'While scrolling', 'wbw-post-grid' ) ), self::first( 'pager', '' ), $stand, __( 'All of them work without reloading the page.', 'wbw-post-grid' ) );
		$this->text( 'more', __( 'Text of the button', 'wbw-post-grid' ), __( 'Load more', 'wbw-post-grid' ), $stand + array( 'pager' => array( 'more', 'scroll' ) ) );
		$this->num( 'limit', __( 'At most on all pages', 'wbw-post-grid' ), '', 0, 99999, $stand + array( 'pager!' => '' ) );
		$this->yes( 'total', __( 'Show the number of posts', 'wbw-post-grid' ), '', $stand );
		$this->yes( 'sort', __( 'Visitors can sort', 'wbw-post-grid' ), '', $stand );
		$this->yes( 'listen', __( 'Changed by the filters', 'wbw-post-grid' ), self::first( 'listen', '' ), $stand, __( 'The filter widgets on the same page change this list. Needed for sorting too.', 'wbw-post-grid' ) );
		$this->text( 'none', __( 'Text when nothing is found', 'wbw-post-grid' ), self::first( 'none', __( 'No posts found.', 'wbw-post-grid' ) ), array(), __( 'Empty: the widget is hidden then.', 'wbw-post-grid' ) );
		$this->end_controls_section();
	}

	private function card_controls() {
		$own = array( 'card' => 'parts' );
		$mag = array( 'layout' => 'magazine' );
		$this->open( 'k', __( 'Card', 'wbw-post-grid' ) );
		$this->pick( 'card', __( 'Card', 'wbw-post-grid' ), array( 'parts' => __( 'Put together here', 'wbw-post-grid' ), 'template' => __( 'My Elementor template', 'wbw-post-grid' ) ), 'parts' );
		$this->pick( 'tpl', __( 'Template', 'wbw-post-grid' ), self::templates(), '', array( 'card' => 'template' ), __( 'Design a card with the single post widgets under Templates > Saved Templates, or begin with a ready-made one under Posts > Post Grid Widgets > Templates.', 'wbw-post-grid' ) );
		$this->pick( 'tpl_big', __( 'Template of the large post', 'wbw-post-grid' ), array( '' => __( 'The same', 'wbw-post-grid' ) ) + self::templates(), '', array( 'card' => 'template' ) + $mag );
		$this->pick( 'design', __( 'Design', 'wbw-post-grid' ), array( 'plain' => __( 'Plain', 'wbw-post-grid' ), 'line' => __( 'With border', 'wbw-post-grid' ), 'soft' => __( 'Shadow', 'wbw-post-grid' ), 'tint' => __( 'Tinted', 'wbw-post-grid' ), 'over' => __( 'Text on the picture', 'wbw-post-grid' ), 'box' => __( 'Text box over the edge of the picture', 'wbw-post-grid' ), 'news' => __( 'Newspaper, line on top', 'wbw-post-grid' ) ), self::first( 'design', 'plain' ), $own );
		$r = new \Elementor\Repeater();
		$r->add_control( 'p', array( 'label' => __( 'Part', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => WBWBW_Card::parts(), 'default' => 'title' ) );
		$r->add_control( 'words', array( 'label' => __( 'Number of words', 'wbw-post-grid' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 200, 'default' => 20, 'condition' => array( 'p' => 'text' ) ) );
		$r->add_control( 'meta', array( 'label' => __( 'Show', 'wbw-post-grid' ), 'type' => C::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => WBWBW_Parts::meta_items(), 'default' => array( 'date', 'author' ), 'condition' => array( 'p' => 'meta' ) ) );
		$r->add_control( 'icons', array( 'label' => __( 'Icons', 'wbw-post-grid' ), 'type' => C::SWITCHER, 'default' => '', 'condition' => array( 'p' => 'meta' ) ) );
		$r->add_control( 'tax', array( 'label' => __( 'Group', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Fitting', 'wbw-post-grid' ) ) + WBWBW_Data::taxonomies(), 'default' => '', 'condition' => array( 'p' => 'terms' ) ) );
		$r->add_control( 'look', array( 'label' => __( 'Looks like', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( 'plain' => __( 'Text', 'wbw-post-grid' ), 'chips' => __( 'Small buttons', 'wbw-post-grid' ) ), 'default' => 'plain', 'condition' => array( 'p' => 'terms' ) ) );
		$r->add_control( 'by_date', array( 'label' => __( 'Date below the name', 'wbw-post-grid' ), 'type' => C::SWITCHER, 'default' => 'yes', 'condition' => array( 'p' => 'author' ) ) );
		$r->add_control( 'btn', array( 'label' => __( 'Looks like', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( 'link' => __( 'Link', 'wbw-post-grid' ), 'button' => __( 'Button', 'wbw-post-grid' ), 'frame' => __( 'Button with border', 'wbw-post-grid' ) ), 'default' => 'link', 'condition' => array( 'p' => 'more' ) ) );
		$r->add_control( 'key', array( 'label' => __( 'Name of the field', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '', 'condition' => array( 'p' => 'field' ) ) );
		$r->add_control( 'as', array( 'label' => __( 'Show as', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => self::field_kinds(), 'default' => 'text', 'condition' => array( 'p' => 'field' ) ) );
		$r->add_control( 'label', array( 'label' => __( 'Text', 'wbw-post-grid' ), 'type' => C::TEXT, 'default' => '', 'description' => __( 'Of the button, or before the field.', 'wbw-post-grid' ), 'condition' => array( 'p' => array( 'field', 'more' ) ) ) );
		$r->add_control( 'only', array( 'label' => __( 'In a magazine', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'On all posts', 'wbw-post-grid' ), 'big' => __( 'Only on the large one', 'wbw-post-grid' ), 'small' => __( 'Only on the small ones', 'wbw-post-grid' ) ), 'default' => '' ) );
		$this->add_control(
			'parts',
			array(
				'label'       => __( 'Parts below the picture', 'wbw-post-grid' ),
				'type'        => C::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array_map(
					static function ( $p ) {
						return is_array( $p ) ? $p : array( 'p' => $p );
					},
					self::first( 'parts', array( 'terms', 'title', 'text', 'meta', 'more' ) )
				),
				'title_field' => '{{{ (' . wp_json_encode( WBWBW_Card::parts() ) . ')[p] }}}',
				'condition'   => $own,
			)
		);
		$this->pick( 'title_tag', __( 'HTML tag of the title', 'wbw-post-grid' ), self::tags(), 'h3', $own );
		$this->num( 'title_max', __( 'Letters of the title at most', 'wbw-post-grid' ), 0, 0, 300, $own, __( '0: the whole title.', 'wbw-post-grid' ) );
		$this->pick( 'date_as', __( 'Dates', 'wbw-post-grid' ), self::date_kinds(), '', $own );
		$this->text( 'date_own', __( 'Format', 'wbw-post-grid' ), 'j M Y', $own + array( 'date_as' => 'own' ) );
		$this->yes( 'links', __( 'Links', 'wbw-post-grid' ), 'yes', $own );
		$this->yes( 'whole', __( 'The whole card is a link', 'wbw-post-grid' ), '', $own + array( 'links' => 'yes' ) );
		$this->yes( 'blank', __( 'Open in a new tab', 'wbw-post-grid' ), '', $own + array( 'links' => 'yes' ) );
		$this->end_controls_section();

		$pic = array( 'pic' => 'yes' );
		$this->open( 'p', __( 'Picture', 'wbw-post-grid' ), false, $own );
		$this->yes( 'pic', __( 'Picture', 'wbw-post-grid' ), self::first( 'pic', 'yes' ) );
		$this->pick( 'pic_size', __( 'File size', 'wbw-post-grid' ), self::sizes(), self::first( 'pic_size', 'medium_large' ), $pic );
		$this->pick( 'pic_big', __( 'File size of the large post', 'wbw-post-grid' ), self::sizes(), 'large', $pic + $mag );
		$this->add_responsive_control( 'ratio', array( 'label' => __( 'Shape', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( '' => __( 'Default', 'wbw-post-grid' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '2/3' => '2:3', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '21/9' => '21:9', 'auto' => __( 'As it is', 'wbw-post-grid' ) ), 'default' => '', 'selectors' => array( '{{WRAPPER}}' => '--wbwbw-ratio: {{VALUE}};' ), 'condition' => $pic ) );
		$this->add_control( 'fit', array( 'label' => __( 'Picture', 'wbw-post-grid' ), 'type' => C::SELECT, 'options' => array( 'cover' => __( 'Fills the area', 'wbw-post-grid' ), 'contain' => __( 'Is shown completely', 'wbw-post-grid' ) ), 'default' => 'cover', 'selectors' => array( '{{WRAPPER}}' => '--wbwbw-fit: {{VALUE}};' ), 'condition' => $pic ) );
		$this->pick( 'pic_none', __( 'Posts without picture', 'wbw-post-grid' ), array( 'tile' => __( 'Coloured area with a letter', 'wbw-post-grid' ), 'first' => __( 'First picture of the text', 'wbw-post-grid' ), 'hide' => __( 'Nothing', 'wbw-post-grid' ) ), 'first', $pic );
		$this->yes( 'pic_cat', __( 'Category on the picture', 'wbw-post-grid' ), self::first( 'pic_cat', '' ), $pic );
		$this->yes( 'pic_date', __( 'Day and month on the picture', 'wbw-post-grid' ), self::first( 'pic_date', '' ), $pic );
		$this->yes( 'eager', __( 'Load the first pictures at once', 'wbw-post-grid' ), '', $pic, __( 'For a list at the top of a page.', 'wbw-post-grid' ) );
		$this->end_controls_section();

		$this->open( 'h', __( 'Under the mouse', 'wbw-post-grid' ), false, $own );
		$this->pick( 'hover', __( 'Picture', 'wbw-post-grid' ), array( '' => __( 'Nothing', 'wbw-post-grid' ), 'zoom' => __( 'Larger', 'wbw-post-grid' ), 'out' => __( 'Smaller', 'wbw-post-grid' ), 'turn' => __( 'Larger and turned', 'wbw-post-grid' ), 'pan' => __( 'Moves aside', 'wbw-post-grid' ), 'gray' => __( 'From grey to colour', 'wbw-post-grid' ), 'dark' => __( 'Darker', 'wbw-post-grid' ), 'shine' => __( 'Ray of light', 'wbw-post-grid' ) ), self::first( 'hover', 'zoom' ), $pic );
		$this->pick( 'move', __( 'Card', 'wbw-post-grid' ), array( '' => __( 'Nothing', 'wbw-post-grid' ), 'lift' => __( 'Rises', 'wbw-post-grid' ), 'deep' => __( 'Rises with shadow', 'wbw-post-grid' ), 'edge' => __( 'Border in the main colour', 'wbw-post-grid' ), 'bar' => __( 'Line grows below', 'wbw-post-grid' ) ), self::first( 'move', '' ) );
		$this->pick( 'line', __( 'Title', 'wbw-post-grid' ), array( '' => __( 'Main colour', 'wbw-post-grid' ), 'under' => __( 'Line grows below the words', 'wbw-post-grid' ), 'none' => __( 'Nothing', 'wbw-post-grid' ) ), '' );
		$this->yes( 'reveal', __( 'Excerpt appears only then', 'wbw-post-grid' ), '', array( 'design' => 'over' ), __( 'On touch screens it is always shown.', 'wbw-post-grid' ) );
		$this->end_controls_section();
	}

	private function style_controls() {
		$this->open( 's_card', __( 'Card', 'wbw-post-grid' ), true );
		$this->color( 'main', __( 'Main colour', 'wbw-post-grid' ), '', '--wbwbw-main' );
		$this->side( 'align', '.wbwbw-body', '--wbwbw-side' );
		$this->back( 'card_b', '.wbwbw-card' );
		$this->border( 'card_o', '.wbwbw-card' );
		$this->size( 'card_r', __( 'Round corners', 'wbw-post-grid' ), '.wbwbw-card', 'border-radius', 60 );
		$this->box( 'card_i', __( 'Space inside', 'wbw-post-grid' ), '.wbwbw-card' );
		$this->box( 'card_p', __( 'Space around the text', 'wbw-post-grid' ), '.wbwbw-body' );
		$this->size( 'card_g', __( 'Space between the parts', 'wbw-post-grid' ), '.wbwbw-body', 'gap', 40 );
		$this->shadow( 'card_s', '.wbwbw-card' );
		$this->shadow( 'card_h', '.wbwbw-card:hover', __( 'Shadow under the mouse', 'wbw-post-grid' ) );
		$this->size( 'pic_r', __( 'Round corners of the picture', 'wbw-post-grid' ), '.wbwbw-top|.wbwbw-pic', 'border-radius', 60 );
		$this->size( 'pic_w', __( 'Width of the picture', 'wbw-post-grid' ), '', '--wbwbw-picw', 800, array( 'layout' => array( 'list', 'slider', 'magazine' ) ), array( '%', 'px' ) );
		$this->size( 'min_h', __( 'Height of the large picture', 'wbw-post-grid' ), '', '--wbwbw-hero', 900, array( 'layout' => array( 'slider', 'magazine' ) ), array( 'px', 'vh' ) );
		$this->color( 'shade', __( 'Shade on the picture', 'wbw-post-grid' ), '', '--wbwbw-shade' );
		$this->end_controls_section();
		$this->text_style( 'headline', __( 'Heading above', 'wbw-post-grid' ), '.wbwbw-lh', array( 'head!' => '' ) );
		$this->open( 's_name', __( 'Title', 'wbw-post-grid' ), true );
		$this->color( 'name_c', __( 'Colour', 'wbw-post-grid' ), '.wbwbw-card .wbwbw-title|.wbwbw-card .wbwbw-title a' );
		$this->color( 'name_h', __( 'Under the mouse', 'wbw-post-grid' ), '.wbwbw-card .wbwbw-title a:hover' );
		$this->typo( 'name_t', '.wbwbw-card .wbwbw-title' );
		$this->typo( 'name_big', '.wbwbw-card.is-big .wbwbw-title', array( 'layout' => 'magazine' ), __( 'Text of the large post', 'wbw-post-grid' ) );
		$this->end_controls_section();
		$this->text_style( 'text', __( 'Excerpt', 'wbw-post-grid' ), '.wbwbw-card .wbwbw-text' );
		$this->text_style( 'small', __( 'Meta line and author', 'wbw-post-grid' ), '.wbwbw-card :is(.wbwbw-meta,.wbwbw-by,.wbwbw-field)|.wbwbw-card :is(.wbwbw-meta,.wbwbw-by) a' );
		$this->open( 's_terms', __( 'Categories', 'wbw-post-grid' ), true );
		$this->color( 'terms_c', __( 'Text', 'wbw-post-grid' ), '.wbwbw-card .wbwbw-terms|.wbwbw-card .wbwbw-terms :is(a,span)|.wbwbw-card .wbwbw-flag :is(a,span)' );
		$this->color( 'terms_b', __( 'Background', 'wbw-post-grid' ), '.wbwbw-card .is-chips :is(a,span)|.wbwbw-card .wbwbw-flag :is(a,span)', 'background' );
		$this->typo( 'terms_t', '.wbwbw-card :is(.wbwbw-terms,.wbwbw-flag)' );
		$this->end_controls_section();
		$this->button_style( 'btn', __( 'Read more', 'wbw-post-grid' ), '.wbwbw-card .wbwbw-more' );
		$this->open( 's_nav', __( 'Arrows, dots and pages', 'wbw-post-grid' ), true );
		$nav = '.wbwbw-arrow|.wbwbw-pager :is(a,span)';
		$this->color( 'nav_c', __( 'Text and arrows', 'wbw-post-grid' ), $nav );
		$this->color( 'nav_b', __( 'Background', 'wbw-post-grid' ), $nav, 'background' );
		$this->color( 'nav_on', __( 'Current page and dot', 'wbw-post-grid' ), '', '--wbwbw-now' );
		$this->size( 'nav_r', __( 'Round corners', 'wbw-post-grid' ), $nav, 'border-radius', 60 );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$id     = $this->get_id();
		$swipe  = in_array( $s['layout'], array( 'carousel', 'slider' ), true );
		$listen = ! $swipe && 'yes' === $s['listen'];
		$pager  = $swipe || 'random' === $s['orderby'] ? '' : $s['pager'];
		if ( 'template' === $s['card'] && ! $s['tpl'] ) {
			self::note( __( 'Choose a template for the card.', 'wbw-post-grid' ) );
			return;
		}
		if ( $swipe ) {
			$s['total'] = '';
		}
		list( $list, $found, $pages, $page ) = WBWBW_Data::posts( $s, $id, (bool) $pager, $listen );
		if ( ! $list && ! $listen && '' === $s['none'] ) {
			self::note( __( 'No posts found, so visitors do not see this widget.', 'wbw-post-grid' ) );
			return;
		}
		if ( '' !== $s['head'] ) {
			echo '<div class="wbwbw"><h2 class="wbwbw-lh">' . esc_html( $s['head'] ) . '</h2></div>';
		}
		$class = 'wbwbw wbwbw-list l-' . $s['layout'] . ( 'magazine' === $s['layout'] ? ' g-' . $s['mag'] : '' );
		if ( 'template' !== $s['card'] ) {
			$class .= ( $s['hover'] ? ' h-' . $s['hover'] : '' ) . ( $s['move'] ? ' v-' . $s['move'] : '' ) . ( $s['line'] ? ' u-' . $s['line'] : '' ) . ( 'yes' === $s['reveal'] ? ' is-reveal' : '' );
		}
		$class .= $swipe ? ' wbwbw-swipe a-' . $s['arrows_at'] : '';
		$cfg    = $swipe ? array( 'loop' => 'yes' === $s['loop'], 'step' => 'slider' === $s['layout'] ? 'page' : $s['step'], 'auto' => (float) $s['auto'], 'dots' => 'yes' === $s['dots'] ) : array();
		echo '<div class="' . esc_attr( $class ) . '" data-wbwbw="' . esc_attr( $id ) . '"' . ( $listen ? ' data-live' : '' ) . ( $cfg ? ' data-swipe="' . esc_attr( wp_json_encode( $cfg ) ) . '" role="region" aria-label="' . esc_attr( '' !== $s['head'] ? $s['head'] : __( 'Posts', 'wbw-post-grid' ) ) . '" style="--wbwbw-rows:' . ( 'slider' === $s['layout'] ? 1 : max( 1, (int) $s['rows'] ) ) . '"' : '' ) . '>';
		if ( ! $swipe && ( 'yes' === $s['total'] || ( $listen && 'yes' === $s['sort'] ) ) ) {
			echo '<div class="wbwbw-tool">';
			if ( 'yes' === $s['total'] ) {
				/* translators: %s: number of posts */
				echo '<span class="wbwbw-total">' . esc_html( sprintf( _n( '%s post', '%s posts', $found, 'wbw-post-grid' ), number_format_i18n( $found ) ) ) . '</span>';
			}
			if ( $listen && 'yes' === $s['sort'] ) {
				self::sorter();
			}
			echo '</div>';
		}
		if ( $swipe && 'yes' === $s['arrows'] && count( $list ) > 1 ) {
			echo '<div class="wbwbw-arrows"><button type="button" class="wbwbw-arrow is-prev" aria-label="' . esc_attr__( 'Back', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'prev' ) . '</button><button type="button" class="wbwbw-arrow is-next" aria-label="' . esc_attr__( 'Next', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'next' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $list ) {
			echo '<ul class="wbwbw-items"' . ( $swipe ? ' tabindex="0"' : ( 'magazine' === $s['layout'] ? ' style="--n:' . max( 1, count( $list ) - 1 ) . '"' : '' ) ) . '>';
			foreach ( $list as $i => $p ) {
				echo WBWBW_Card::html( $p, $s, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the parts.
			}
			echo '</ul>';
		} else {
			echo '<p class="wbwbw-none">' . esc_html( '' !== $s['none'] ? $s['none'] : __( 'No posts found.', 'wbw-post-grid' ) ) . '</p>';
		}
		if ( $pager && $pages > 1 && $page <= $pages ) {
			self::pager( $id, $pager, $page, $pages, $s['more'] );
		}
		echo '</div>';
	}

	/** The address of the page with other values. When a filter changes, all lists begin with page 1 again. */
	public static function link( $change, $keep_pages = false ) {
		$url = remove_query_arg( '_wpnonce' );
		if ( ! $keep_pages ) {
			foreach ( array_keys( $_GET ) as $k ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( 0 === strpos( (string) $k, 'wbg_p_' ) ) {
					$url = remove_query_arg( $k, $url );
				}
			}
		}
		foreach ( $change as $k => $v ) {
			$url = null === $v ? remove_query_arg( $k, $url ) : add_query_arg( $k, $v, $url );
		}
		return $url;
	}

	private static function sorter() {
		echo '<form class="wbwbw-sort" method="get">';
		self::keep( array( 'wbg_order' ) );
		self::order_select();
		echo '<noscript><button>' . esc_html__( 'Sort', 'wbw-post-grid' ) . '</button></noscript></form>';
	}

	public static function order_select() {
		$now = WBWBW_Data::request()['order'] ?? '';
		echo '<select name="wbg_order" aria-label="' . esc_attr__( 'Sort by', 'wbw-post-grid' ) . '"><option value="">' . esc_html__( 'Sort by', 'wbw-post-grid' ) . '</option>';
		foreach ( WBWBW_Data::orders() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $now, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}

	/** Hidden fields for the values of the address that a form would lose. */
	public static function keep( $not ) {
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$k = (string) $k;
			if ( in_array( $k, $not, true ) || 0 === strpos( $k, 'wbg_p_' ) || '_wpnonce' === $k ) {
				continue;
			}
			$v = is_array( $v ) ? implode( ',', array_filter( $v, 'is_string' ) ) : $v;
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( wp_unslash( $v ) ) . '">';
		}
	}

	private static function pager( $id, $kind, $page, $pages, $more ) {
		$k   = 'wbg_p_' . $id;
		$url = static function ( $n ) use ( $k ) {
			return self::link( array( $k => $n > 1 ? $n : null ), true );
		};
		if ( in_array( $kind, array( 'more', 'scroll' ), true ) ) {
			if ( $page < $pages ) {
				echo '<div class="wbwbw-pager is-more" data-kind="' . esc_attr( $kind ) . '"><a class="wbwbw-load" href="' . esc_url( $url( $page + 1 ) ) . '" rel="nofollow">' . esc_html( '' !== $more ? $more : __( 'Load more', 'wbw-post-grid' ) ) . '</a></div>';
			}
			return;
		}
		echo '<nav class="wbwbw-pager' . ( 'prevnext' === $kind ? ' is-two' : '' ) . '" aria-label="' . esc_attr__( 'Pages of posts', 'wbw-post-grid' ) . '">';
		if ( 'prevnext' === $kind ) {
			echo $page > 1 ? '<a href="' . esc_url( $url( $page - 1 ) ) . '" rel="nofollow">' . WBWBW_Parts::icon( 'prev' ) . esc_html__( 'Back', 'wbw-post-grid' ) . '</a>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $page < $pages ? '<a class="is-end" href="' . esc_url( $url( $page + 1 ) ) . '" rel="nofollow">' . esc_html__( 'More posts', 'wbw-post-grid' ) . WBWBW_Parts::icon( 'next' ) . '</a>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</nav>';
			return;
		}
		if ( $page > 1 ) {
			echo '<a href="' . esc_url( $url( $page - 1 ) ) . '" rel="nofollow" aria-label="' . esc_attr__( 'Page before', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'prev' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$last = 0;
		foreach ( array_unique( array( 1, $page - 1, $page, $page + 1, $pages ) ) as $n ) {
			if ( $n <= $last || $n > $pages ) {
				continue;
			}
			echo $last && $n - $last > 1 ? '<span class="is-gap">…</span>' : '';
			/* translators: %s: page number */
			echo $n === $page ? '<span aria-current="page">' . (int) $n . '</span>' : '<a href="' . esc_url( $url( $n ) ) . '" rel="nofollow" aria-label="' . esc_attr( sprintf( __( 'Page %s', 'wbw-post-grid' ), $n ) ) . '">' . (int) $n . '</a>';
			$last = $n;
		}
		if ( $page < $pages ) {
			echo '<a href="' . esc_url( $url( $page + 1 ) ) . '" rel="nofollow" aria-label="' . esc_attr__( 'Next page', 'wbw-post-grid' ) . '">' . WBWBW_Parts::icon( 'next' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</nav>';
	}
}

class WBWBW_W_grid extends WBWBW_List {
	const KEY = 'grid';
	protected static function start() {
		return array( 'listen' => 'yes', 'pager' => 'numbers', 'count' => 9 );
	}
}

class WBWBW_W_list extends WBWBW_List {
	const KEY = 'list';
	protected static function start() {
		return array( 'layout' => 'list', 'cols' => 1, 'count' => 5, 'design' => 'plain', 'listen' => 'yes', 'pager' => 'numbers', 'parts' => array( 'terms', 'title', array( 'p' => 'text', 'words' => 28 ), array( 'p' => 'meta', 'meta' => array( 'date', 'author', 'time' ), 'icons' => 'yes' ) ) );
	}
}

class WBWBW_W_cards extends WBWBW_List {
	const KEY = 'cards';
	protected static function start() {
		return array( 'design' => 'soft', 'listen' => 'yes', 'pager' => 'more', 'count' => 6, 'pic_date' => 'yes', 'pic_cat' => 'yes', 'move' => 'lift', 'parts' => array( 'title', array( 'p' => 'text', 'words' => 16 ), 'line', array( 'p' => 'author', 'by_date' => '' ) ) );
	}
}

class WBWBW_W_masonry extends WBWBW_List {
	const KEY = 'masonry';
	protected static function start() {
		return array( 'layout' => 'masonry', 'count' => 9, 'design' => 'line', 'listen' => 'yes', 'pager' => 'more', 'parts' => array( 'terms', 'title', array( 'p' => 'text', 'words' => 24 ), array( 'p' => 'meta', 'meta' => array( 'date', 'time' ) ) ) );
	}
}

class WBWBW_W_magazine extends WBWBW_List {
	const KEY = 'magazine';
	protected static function start() {
		return array( 'layout' => 'magazine', 'count' => 5, 'listen' => 'yes', 'parts' => array( 'terms', 'title', array( 'p' => 'text', 'words' => 32, 'only' => 'big' ), array( 'p' => 'meta', 'meta' => array( 'date', 'author' ), 'only' => 'big' ), array( 'p' => 'meta', 'meta' => array( 'date' ), 'only' => 'small' ) ) );
	}
}

class WBWBW_W_featured extends WBWBW_List {
	const KEY = 'featured';
	protected static function start() {
		return array( 'layout' => 'magazine', 'mag' => 'hero', 'count' => 1, 'sticky' => 'first', 'parts' => array( array( 'p' => 'terms', 'look' => 'chips' ), 'title', array( 'p' => 'text', 'words' => 28 ), array( 'p' => 'meta', 'meta' => array( 'date', 'author', 'time' ) ) ) );
	}
}

class WBWBW_W_carousel extends WBWBW_List {
	const KEY = 'carousel';
	protected static function start() {
		return array( 'layout' => 'carousel', 'count' => 9, 'design' => 'line', 'parts' => array( 'terms', 'title', array( 'p' => 'meta', 'meta' => array( 'date', 'time' ) ) ) );
	}
}

class WBWBW_W_slider extends WBWBW_List {
	const KEY = 'slider';
	protected static function start() {
		return array( 'layout' => 'slider', 'count' => 4, 'design' => 'tint', 'pic_size' => 'large', 'sticky' => 'first', 'parts' => array( 'terms', 'title', array( 'p' => 'text', 'words' => 30 ), array( 'p' => 'meta', 'meta' => array( 'date', 'author' ) ), array( 'p' => 'more', 'btn' => 'button' ) ) );
	}
}

class WBWBW_W_related extends WBWBW_List {
	const KEY = 'related';
	protected static function start() {
		return array( 'source' => 'related', 'count' => 3, 'none' => '', 'head' => __( 'You may also like', 'wbw-post-grid' ), 'parts' => array( 'title', array( 'p' => 'meta', 'meta' => array( 'date', 'time' ) ) ) );
	}
}
