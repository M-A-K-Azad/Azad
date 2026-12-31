<?php
/**
 * Galleries of vehicles: pictures by view, a full-screen view, and a 360° view made of many pictures.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const GALLERY = 'wbwqq_gallery';
	const FEWEST  = 8;

	public static function menu() {
		return __( 'Vehicle Galleries', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-format-gallery';
	}

	public static function about() {
		return __( 'Pictures of vehicles by view, with full screen, zoom and a 360° view.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#6d28d9', __( 'Studio Violet', 'wbw-qq-slug' ) );
	}

	private static function views() {
		return array(
			'front'    => __( 'Front', 'wbw-qq-slug' ),
			'side'     => __( 'Side', 'wbw-qq-slug' ),
			'rear'     => __( 'Rear', 'wbw-qq-slug' ),
			'interior' => __( 'Interior', 'wbw-qq-slug' ),
			'more'     => __( 'More pictures', 'wbw-qq-slug' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::GALLERY => array(
				'one'     => __( 'Gallery', 'wbw-qq-slug' ),
				'many'    => __( 'Galleries', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'columns' => array( 'count' => __( 'Pictures', 'wbw-qq-slug' ), 'code' => __( 'Shortcode', 'wbw-qq-slug' ) ),
				'fields'  => array(
					'name'    => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'required' => true, 'max' => 150, 'help' => __( 'For example 2022 Sample Comet. Shown as the title, and used as the text for screen readers when a picture has none.', 'wbw-qq-slug' ), 'wide' => true ),
					'reverse' => array( 'type' => 'check', 'label' => __( '360° view: direction', 'wbw-qq-slug' ), 'text' => __( 'Turn the other way', 'wbw-qq-slug' ), 'help' => __( 'Tick this when the vehicle turns against the movement of the finger.', 'wbw-qq-slug' ) ),
					'spin'    => array( 'type' => 'check', 'label' => __( '360° view: start', 'wbw-qq-slug' ), 'text' => __( 'Turn once by itself when it opens', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
		);
		return $types;
	}

	private static function ids( $id, $key ) {
		return array_values( array_filter( wp_parse_id_list( get_post_meta( $id, '_wbwqq_p_' . $key, true ) ), 'wp_attachment_is_image' ) );
	}

	public static function boxes( $post ) {
		add_meta_box( 'wbwqq-pics', __( 'Pictures', 'wbw-qq-slug' ), array( __CLASS__, 'pictures_box' ), $post->post_type, 'normal', 'high' );
		add_meta_box( 'wbwqq-spin', __( '360° view', 'wbw-qq-slug' ), array( __CLASS__, 'spin_box' ), $post->post_type, 'normal', 'high' );
		wp_enqueue_media();
	}

	private static function picker( $id, $key, $label ) {
		$ids = self::ids( $id, $key );
		$out = '<div class="wbwqq-picker"><h3>' . esc_html( $label ) . '</h3><input type="hidden" name="wbwqq_p[' . esc_attr( $key ) . ']" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul class="wbwqq-thumbs">';
		foreach ( $ids as $one ) {
			$out .= '<li data-id="' . esc_attr( $one ) . '" data-name="' . esc_attr( wp_basename( (string) get_attached_file( $one ) ) ) . '">' . wp_get_attachment_image( $one, 'thumbnail' ) . '</li>';
		}
		return $out . '</ul><p><button type="button" class="button wbwqq-pick">' . esc_html__( 'Add pictures', 'wbw-qq-slug' ) . '</button> <button type="button" class="button wbwqq-by-name">' . esc_html__( 'Sort by file name', 'wbw-qq-slug' ) . '</button> <button type="button" class="button wbwqq-none">' . esc_html__( 'Remove all', 'wbw-qq-slug' ) . '</button></p></div>';
	}

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in picker().
	public static function pictures_box( $post ) {
		echo '<p>' . esc_html__( 'Drag pictures, or use the arrows, to change the order. Text for screen readers and the caption come from the Media Library.', 'wbw-qq-slug' ) . '</p>';
		foreach ( self::views() as $key => $label ) {
			echo self::picker( $post->ID, $key, $label );
		}
	}

	public static function spin_box( $post ) {
		/* translators: %d: lowest number of pictures */
		echo '<p>' . esc_html( sprintf( __( 'A real 360° view needs a series of photos that go once around the vehicle, all from the same height and distance: at least %d, better 24 or 36. One photo, or a few photos of different sides, cannot be turned into a 360° view.', 'wbw-qq-slug' ), self::FEWEST ) ) . '</p><p>' . esc_html__( 'Number the files in the order of the turn (01.jpg, 02.jpg, …), upload all of them together, and press “Sort by file name”. All pictures should have the same size, about 1200 pixels wide.', 'wbw-qq-slug' ) . '</p>';
		echo self::picker( $post->ID, 'spin', __( 'Photos around the vehicle', 'wbw-qq-slug' ) );
	}
	// phpcs:enable

	/** Runs after the nonce and the rights were checked. */
	public static function saved( $id ) {
		$in = isset( $_POST['wbwqq_p'] ) && is_array( $_POST['wbwqq_p'] ) ? wp_unslash( $_POST['wbwqq_p'] ) : array(); // phpcs:ignore WordPress.Security -- checked before; only numbers are kept.
		foreach ( array_merge( array_keys( self::views() ), array( 'spin' ) ) as $key ) {
			if ( isset( $in[ $key ] ) && is_string( $in[ $key ] ) ) {
				$ids = array_slice( array_filter( wp_parse_id_list( $in[ $key ] ), 'wp_attachment_is_image' ), 0, 200 );
				WBWQQ_Records::set( $id, 'p_' . $key, implode( ',', $ids ) );
			}
		}
		$n = count( self::ids( $id, 'spin' ) );
		if ( $n && $n < self::FEWEST ) {
			/* translators: 1: number of pictures, 2: lowest number */
			return sprintf( __( 'The 360° view has only %1$d pictures, so it is not shown. It needs at least %2$d.', 'wbw-qq-slug' ), $n, self::FEWEST );
		}
		return '';
	}

	public static function column( $key, $id ) {
		if ( 'code' === $key ) {
			return '<code>[wbw_vehicle_gallery id="' . (int) $id . '"]</code>';
		}
		$n = 0;
		foreach ( array_keys( self::views() ) as $view ) {
			$n += count( self::ids( $id, $view ) );
		}
		$spin = count( self::ids( $id, 'spin' ) );
		return esc_html( number_format_i18n( $n ) . ( $spin ? ' + 360°: ' . number_format_i18n( $spin ) : '' ) );
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Gallery', 'wbw-qq-slug' ),
				'fields' => array(
					'names'    => array( 'type' => 'check', 'label' => __( 'Title', 'wbw-qq-slug' ), 'text' => __( 'Show the name of the vehicle above the gallery', 'wbw-qq-slug' ), 'default' => 1 ),
					'captions' => array( 'type' => 'check', 'label' => __( 'Captions', 'wbw-qq-slug' ), 'text' => __( 'Show the captions of the Media Library', 'wbw-qq-slug' ), 'default' => 1 ),
					'tabs'     => array( 'type' => 'check', 'label' => __( 'Views', 'wbw-qq-slug' ), 'text' => __( 'Show buttons for front, side, rear and interior', 'wbw-qq-slug' ), 'default' => 1 ),
					'shape'    => array( 'type' => 'choice', 'label' => __( 'Shape of the large picture', 'wbw-qq-slug' ), 'empty' => false, 'default' => '4 / 3', 'options' => array( '4 / 3' => '4:3', '3 / 2' => '3:2', '16 / 9' => '16:9', '1 / 1' => '1:1' ) ),
					'first'    => array( 'type' => 'choice', 'label' => __( 'Shown first', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'photos', 'options' => array( 'photos' => __( 'Pictures', 'wbw-qq-slug' ), 'spin' => __( '360° view', 'wbw-qq-slug' ) ) ),
					'hint'     => array( 'type' => 'text', 'label' => __( 'Text below the 360° view', 'wbw-qq-slug' ), 'class' => 'regular-text', 'default' => __( 'Drag to turn the vehicle', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_gallery' => array(
				'title'    => __( 'WBW Vehicle Gallery', 'wbw-qq-slug' ),
				'about'    => __( 'The pictures and the 360° view of one vehicle.', 'wbw-qq-slug' ),
				'icon'     => 'format-gallery',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_gallery id="12"]', '[wbw_vehicle_gallery id="12" show="360" title="none"]' ),
				'atts'     => array(
					'id'    => array( __( 'Gallery', 'wbw-qq-slug' ), __( 'Which vehicle is shown.', 'wbw-qq-slug' ), is_admin() ? WBWQQ_Kit::posts( self::GALLERY ) : array() ),
					'show'  => array( __( 'Show', 'wbw-qq-slug' ), __( 'Everything, only the pictures, or only the 360° view.', 'wbw-qq-slug' ), array( 'all' => __( 'Everything', 'wbw-qq-slug' ), 'photos' => __( 'Pictures', 'wbw-qq-slug' ), '360' => __( '360° view', 'wbw-qq-slug' ) ) ),
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function js_text() {
		return array(
			'close'   => __( 'Close', 'wbw-qq-slug' ),
			'prev'    => __( 'Previous picture', 'wbw-qq-slug' ),
			'next'    => __( 'Next picture', 'wbw-qq-slug' ),
			'in'      => __( 'Zoom in', 'wbw-qq-slug' ),
			'out'     => __( 'Zoom out', 'wbw-qq-slug' ),
			'view'    => __( 'Pictures in full screen', 'wbw-qq-slug' ),
			/* translators: 1: number of the picture, 2: number of pictures */
			'of'      => __( '%1$s of %2$s', 'wbw-qq-slug' ),
			/* translators: %s: percent of the pictures that are ready */
			'loading' => __( 'Loading %s%%', 'wbw-qq-slug' ),
			'failed'  => __( 'The pictures could not be loaded.', 'wbw-qq-slug' ),
		);
	}

	private static function alt( $image, $name, $view = '' ) {
		$text = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
		return '' !== $text ? $text : $name . ( $view ? ', ' . $view : '' );
	}

	private static function src( $image, $size ) {
		$s = wp_get_attachment_image_src( $image, $size );
		return $s ? $s : array( wp_get_attachment_url( $image ), 0, 0 );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'id' => '', 'show' => 'all', 'title' => '' );
		$id   = absint( $atts['id'] );
		if ( self::GALLERY !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return WBWQQ_Kit::hint( __( 'Choose a gallery: create it under Vehicle Galleries and use its number, for example [wbw_vehicle_gallery id="12"].', 'wbw-qq-slug' ) );
		}
		$name   = WBWQQ_Kit::name( $id );
		$frames = 'photos' === $atts['show'] ? array() : self::ids( $id, 'spin' );
		$spin   = count( $frames ) >= self::FEWEST ? self::spin( $id, $frames, $name ) : '';
		$photos = '360' === $atts['show'] ? '' : self::photos( $id, $name );
		if ( ! $spin && ! $photos ) {
			return WBWQQ_Kit::hint( __( 'This gallery has no pictures yet, or too few for a 360° view.', 'wbw-qq-slug' ) );
		}
		$out = WBWQQ_Kit::open( 'wbwqq-show' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'names' ) ? $name : '' );
		return $out . ( 'spin' === WBWQQ_Kit::opt( 'first' ) ? $spin . $photos : $photos . $spin ) . WBWQQ_Kit::close();
	}

	private static function photos( $id, $name ) {
		$all  = array();
		$tabs = array();
		foreach ( self::views() as $view => $label ) {
			foreach ( self::ids( $id, $view ) as $image ) {
				$all[]         = array( $image, $view, $label );
				$tabs[ $view ] = $label;
			}
		}
		if ( ! $all ) {
			return '';
		}
		$caption = static function ( $image ) {
			return WBWQQ_Kit::opt( 'captions' ) ? trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $image ) ) ) : '';
		};
		$first   = $all[0][0];
		$full    = self::src( $first, 'full' );
		$out     = '<div class="wbwqq-photos" data-wbwqq-photos style="--shape:' . esc_attr( WBWQQ_Kit::opt( 'shape' ) ) . '">';
		if ( WBWQQ_Kit::opt( 'tabs' ) && count( $tabs ) > 1 ) {
			$out .= '<div class="wbwqq-tabs" role="group" aria-label="' . esc_attr__( 'Views', 'wbw-qq-slug' ) . '" hidden><button type="button" aria-pressed="true" data-view="">' . esc_html__( 'All', 'wbw-qq-slug' ) . '</button>';
			foreach ( $tabs as $view => $label ) {
				$out .= '<button type="button" aria-pressed="false" data-view="' . esc_attr( $view ) . '">' . esc_html( $label ) . '</button>';
			}
			$out .= '</div>';
		}
		$out .= '<figure class="wbwqq-stage"><a href="' . esc_url( $full[0] ) . '" class="wbwqq-large" aria-label="' . esc_attr__( 'Open in full screen', 'wbw-qq-slug' ) . '">' . wp_get_attachment_image( $first, 'large', false, array( 'alt' => self::alt( $first, $name, $all[0][2] ), 'loading' => 'eager' ) ) . '</a><figcaption' . ( $caption( $first ) ? '' : ' hidden' ) . '>' . esc_html( $caption( $first ) ) . '</figcaption></figure>';
		$out .= '<ul class="wbwqq-thumbs" role="list"' . ( count( $all ) > 1 ? '' : ' hidden' ) . '>';
		foreach ( $all as $i => $p ) {
			$large = self::src( $p[0], 'large' );
			$full  = self::src( $p[0], 'full' );
			$alt   = self::alt( $p[0], $name, $p[2] );
			$out  .= '<li data-view="' . esc_attr( $p[1] ) . '"><a href="' . esc_url( $full[0] ) . '" data-large="' . esc_url( $large[0] ) . '" data-alt="' . esc_attr( $alt ) . '" data-caption="' . esc_attr( $caption( $p[0] ) ) . '" aria-label="' . esc_attr( ( $i + 1 ) . ': ' . $alt ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '>' . wp_get_attachment_image( $p[0], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</a></li>';
		}
		return $out . '</ul></div>';
	}

	private static function spin( $id, $frames, $name ) {
		$list = array();
		foreach ( $frames as $image ) {
			$list[] = self::src( $image, 'large' )[0];
		}
		if ( WBWQQ_Records::get( $id, 'reverse' ) ) {
			$list = array_merge( array( $list[0] ), array_reverse( array_slice( $list, 1 ) ) );
		}
		/* translators: %s: name of the vehicle */
		$label = sprintf( __( '%s: 360° view', 'wbw-qq-slug' ), $name );
		$size  = self::src( $frames[0], 'large' );
		$out   = '<section class="wbwqq-spin" data-wbwqq-spin data-auto="' . ( WBWQQ_Records::get( $id, 'spin' ) ? 1 : 0 ) . '" data-frames="' . esc_attr( wp_json_encode( $list ) ) . '" aria-label="' . esc_attr( $label ) . '"><div class="wbwqq-turn">' . wp_get_attachment_image( $frames[0], 'large', false, array( 'alt' => $label, 'loading' => 'lazy', 'draggable' => 'false', 'sizes' => $size[1] ? '(max-width: ' . (int) $size[1] . 'px) 100vw, ' . (int) $size[1] . 'px' : '100vw' ) );
		$out  .= '<button type="button" class="wbwqq-btn wbwqq-start" hidden>' . esc_html__( 'Start 360° view', 'wbw-qq-slug' ) . '</button><span class="wbwqq-load" role="status" hidden></span></div>';
		$out  .= '<div class="wbwqq-steer" hidden><button type="button" class="wbwqq-btn is-quiet" data-step="-1" aria-label="' . esc_attr__( 'Turn left', 'wbw-qq-slug' ) . '">←</button><input type="range" min="1" max="' . count( $list ) . '" value="1" aria-label="' . esc_attr__( 'Angle', 'wbw-qq-slug' ) . '"><button type="button" class="wbwqq-btn is-quiet" data-step="1" aria-label="' . esc_attr__( 'Turn right', 'wbw-qq-slug' ) . '">→</button><button type="button" class="wbwqq-btn is-quiet wbwqq-wide-view" aria-pressed="false">' . esc_html__( 'Full screen', 'wbw-qq-slug' ) . '</button></div>';
		$hint  = (string) WBWQQ_Kit::opt( 'hint' );
		return $out . ( $hint ? '<p class="wbwqq-tip" hidden>' . esc_html( $hint ) . '</p>' : '' ) . '<noscript><p>' . esc_html__( 'Switch on JavaScript to turn the vehicle.', 'wbw-qq-slug' ) . '</p></noscript></section>';
	}

	public static function preview() {
		$one = get_posts( array( 'post_type' => self::GALLERY, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		$out = $one ? self::show( array( 'id' => (string) $one[0] ) ) : '';
		return $out ? $out : WBWQQ_Kit::open( 'wbwqq-show' ) . '<h2 class="wbwqq-title">' . esc_html__( 'Your vehicle', 'wbw-qq-slug' ) . '</h2><div class="wbwqq-pic">' . WBWQQ_Kit::car() . '</div><p><span class="wbwqq-btn">' . esc_html__( 'Start 360° view', 'wbw-qq-slug' ) . '</span></p>' . WBWQQ_Kit::close();
	}

	public static function steps() {
		return array(
			array( __( 'Create a gallery', 'wbw-qq-slug' ), __( 'Vehicle Galleries → Add: Gallery. Type the name of the vehicle and add pictures to front, side, rear and interior.', 'wbw-qq-slug' ) ),
			array( __( 'Take the photos for the 360° view (optional)', 'wbw-qq-slug' ), __( 'Go around the vehicle and take 24 or 36 photos with the same distance, height and light. One photo is not enough for a 360° view.', 'wbw-qq-slug' ) ),
			array( __( 'Upload the series', 'wbw-qq-slug' ), __( 'In the box “360° view”, add all photos together and press “Sort by file name”.', 'wbw-qq-slug' ) ),
			array( __( 'Show it on a page', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Gallery” block and choose the gallery, or copy the shortcode from the list of galleries.', 'wbw-qq-slug' ) ),
			array( __( 'Add captions', 'wbw-qq-slug' ), __( 'Media → Library: the caption of a picture is shown below it, and the alternative text is read by screen readers.', 'wbw-qq-slug' ) ),
		);
	}
}
