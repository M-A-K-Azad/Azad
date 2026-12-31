<?php
/**
 * Galleries of vehicles: pictures by view, a full-screen view, and a 360° view made of many pictures.
 *
 * @package WBWVG
 */

defined( 'ABSPATH' ) || exit;

class WBWVG_Plugin {

	const GALLERY = 'wbwvg_gallery';
	const FEWEST  = 8;

	public static function menu() {
		return __( 'Vehicle Galleries', 'wbw-vehicle-gallery' );
	}

	public static function icon() {
		return 'dashicons-format-gallery';
	}

	public static function about() {
		return __( 'Pictures of vehicles by view, with full screen, zoom and a 360° view.', 'wbw-vehicle-gallery' );
	}

	public static function colours() {
		return array( '#6d28d9', __( 'Studio Violet', 'wbw-vehicle-gallery' ) );
	}

	private static function views() {
		return array(
			'front'    => __( 'Front', 'wbw-vehicle-gallery' ),
			'side'     => __( 'Side', 'wbw-vehicle-gallery' ),
			'rear'     => __( 'Rear', 'wbw-vehicle-gallery' ),
			'interior' => __( 'Interior', 'wbw-vehicle-gallery' ),
			'more'     => __( 'More pictures', 'wbw-vehicle-gallery' ),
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
				'one'     => __( 'Gallery', 'wbw-vehicle-gallery' ),
				'many'    => __( 'Galleries', 'wbw-vehicle-gallery' ),
				'title'   => array( 'name' ),
				'columns' => array( 'count' => __( 'Pictures', 'wbw-vehicle-gallery' ), 'code' => __( 'Shortcode', 'wbw-vehicle-gallery' ) ),
				'fields'  => array(
					'name'    => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-vehicle-gallery' ), 'required' => true, 'max' => 150, 'help' => __( 'For example 2022 Sample Comet. Shown as the title, and used as the text for screen readers when a picture has none.', 'wbw-vehicle-gallery' ), 'wide' => true ),
					'reverse' => array( 'type' => 'check', 'label' => __( '360° view: direction', 'wbw-vehicle-gallery' ), 'text' => __( 'Turn the other way', 'wbw-vehicle-gallery' ), 'help' => __( 'Tick this when the vehicle turns against the movement of the finger.', 'wbw-vehicle-gallery' ) ),
					'spin'    => array( 'type' => 'check', 'label' => __( '360° view: start', 'wbw-vehicle-gallery' ), 'text' => __( 'Turn once by itself when it opens', 'wbw-vehicle-gallery' ), 'default' => 1 ),
				),
			),
		);
		return $types;
	}

	private static function ids( $id, $key ) {
		return array_values( array_filter( wp_parse_id_list( get_post_meta( $id, '_wbwvg_p_' . $key, true ) ), 'wp_attachment_is_image' ) );
	}

	public static function boxes( $post ) {
		add_meta_box( 'wbwvg-pics', __( 'Pictures', 'wbw-vehicle-gallery' ), array( __CLASS__, 'pictures_box' ), $post->post_type, 'normal', 'high' );
		add_meta_box( 'wbwvg-spin', __( '360° view', 'wbw-vehicle-gallery' ), array( __CLASS__, 'spin_box' ), $post->post_type, 'normal', 'high' );
		wp_enqueue_media();
	}

	private static function picker( $id, $key, $label ) {
		$ids = self::ids( $id, $key );
		$out = '<div class="wbwvg-picker"><h3>' . esc_html( $label ) . '</h3><input type="hidden" name="wbwvg_p[' . esc_attr( $key ) . ']" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul class="wbwvg-thumbs">';
		foreach ( $ids as $one ) {
			$out .= '<li data-id="' . esc_attr( $one ) . '" data-name="' . esc_attr( wp_basename( (string) get_attached_file( $one ) ) ) . '">' . wp_get_attachment_image( $one, 'thumbnail' ) . '</li>';
		}
		return $out . '</ul><p><button type="button" class="button wbwvg-pick">' . esc_html__( 'Add pictures', 'wbw-vehicle-gallery' ) . '</button> <button type="button" class="button wbwvg-by-name">' . esc_html__( 'Sort by file name', 'wbw-vehicle-gallery' ) . '</button> <button type="button" class="button wbwvg-none">' . esc_html__( 'Remove all', 'wbw-vehicle-gallery' ) . '</button></p></div>';
	}

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in picker().
	public static function pictures_box( $post ) {
		echo '<p>' . esc_html__( 'Drag pictures, or use the arrows, to change the order. Text for screen readers and the caption come from the Media Library.', 'wbw-vehicle-gallery' ) . '</p>';
		foreach ( self::views() as $key => $label ) {
			echo self::picker( $post->ID, $key, $label );
		}
	}

	public static function spin_box( $post ) {
		/* translators: %d: lowest number of pictures */
		echo '<p>' . esc_html( sprintf( __( 'A real 360° view needs a series of photos that go once around the vehicle, all from the same height and distance: at least %d, better 24 or 36. One photo, or a few photos of different sides, cannot be turned into a 360° view.', 'wbw-vehicle-gallery' ), self::FEWEST ) ) . '</p><p>' . esc_html__( 'Number the files in the order of the turn (01.jpg, 02.jpg, …), upload all of them together, and press “Sort by file name”. All pictures should have the same size, about 1200 pixels wide.', 'wbw-vehicle-gallery' ) . '</p>';
		echo self::picker( $post->ID, 'spin', __( 'Photos around the vehicle', 'wbw-vehicle-gallery' ) );
	}
	// phpcs:enable

	/** Runs after the nonce and the rights were checked. */
	public static function saved( $id ) {
		$in = isset( $_POST['wbwvg_p'] ) && is_array( $_POST['wbwvg_p'] ) ? wp_unslash( $_POST['wbwvg_p'] ) : array(); // phpcs:ignore WordPress.Security -- checked before; only numbers are kept.
		foreach ( array_merge( array_keys( self::views() ), array( 'spin' ) ) as $key ) {
			if ( isset( $in[ $key ] ) && is_string( $in[ $key ] ) ) {
				$ids = array_slice( array_filter( wp_parse_id_list( $in[ $key ] ), 'wp_attachment_is_image' ), 0, 200 );
				WBWVG_Records::set( $id, 'p_' . $key, implode( ',', $ids ) );
			}
		}
		$n = count( self::ids( $id, 'spin' ) );
		if ( $n && $n < self::FEWEST ) {
			/* translators: 1: number of pictures, 2: lowest number */
			return sprintf( __( 'The 360° view has only %1$d pictures, so it is not shown. It needs at least %2$d.', 'wbw-vehicle-gallery' ), $n, self::FEWEST );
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
				'label'  => __( 'Gallery', 'wbw-vehicle-gallery' ),
				'fields' => array(
					'names'    => array( 'type' => 'check', 'label' => __( 'Title', 'wbw-vehicle-gallery' ), 'text' => __( 'Show the name of the vehicle above the gallery', 'wbw-vehicle-gallery' ), 'default' => 1 ),
					'captions' => array( 'type' => 'check', 'label' => __( 'Captions', 'wbw-vehicle-gallery' ), 'text' => __( 'Show the captions of the Media Library', 'wbw-vehicle-gallery' ), 'default' => 1 ),
					'tabs'     => array( 'type' => 'check', 'label' => __( 'Views', 'wbw-vehicle-gallery' ), 'text' => __( 'Show buttons for front, side, rear and interior', 'wbw-vehicle-gallery' ), 'default' => 1 ),
					'shape'    => array( 'type' => 'choice', 'label' => __( 'Shape of the large picture', 'wbw-vehicle-gallery' ), 'empty' => false, 'default' => '4 / 3', 'options' => array( '4 / 3' => '4:3', '3 / 2' => '3:2', '16 / 9' => '16:9', '1 / 1' => '1:1' ) ),
					'first'    => array( 'type' => 'choice', 'label' => __( 'Shown first', 'wbw-vehicle-gallery' ), 'empty' => false, 'default' => 'photos', 'options' => array( 'photos' => __( 'Pictures', 'wbw-vehicle-gallery' ), 'spin' => __( '360° view', 'wbw-vehicle-gallery' ) ) ),
					'hint'     => array( 'type' => 'text', 'label' => __( 'Text below the 360° view', 'wbw-vehicle-gallery' ), 'class' => 'regular-text', 'default' => __( 'Drag to turn the vehicle', 'wbw-vehicle-gallery' ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_gallery' => array(
				'title'    => __( 'WBW Vehicle Gallery', 'wbw-vehicle-gallery' ),
				'about'    => __( 'The pictures and the 360° view of one vehicle.', 'wbw-vehicle-gallery' ),
				'icon'     => 'format-gallery',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_gallery id="12"]', '[wbw_vehicle_gallery id="12" show="360" title="none"]' ),
				'atts'     => array(
					'id'    => array( __( 'Gallery', 'wbw-vehicle-gallery' ), __( 'Which vehicle is shown.', 'wbw-vehicle-gallery' ), is_admin() ? WBWVG_Kit::posts( self::GALLERY ) : array() ),
					'show'  => array( __( 'Show', 'wbw-vehicle-gallery' ), __( 'Everything, only the pictures, or only the 360° view.', 'wbw-vehicle-gallery' ), array( 'all' => __( 'Everything', 'wbw-vehicle-gallery' ), 'photos' => __( 'Pictures', 'wbw-vehicle-gallery' ), '360' => __( '360° view', 'wbw-vehicle-gallery' ) ) ),
					'title' => array( __( 'Title', 'wbw-vehicle-gallery' ), __( 'Type none to hide it.', 'wbw-vehicle-gallery' ) ),
				),
			),
		);
	}

	public static function js_text() {
		return array(
			'close'   => __( 'Close', 'wbw-vehicle-gallery' ),
			'prev'    => __( 'Previous picture', 'wbw-vehicle-gallery' ),
			'next'    => __( 'Next picture', 'wbw-vehicle-gallery' ),
			'in'      => __( 'Zoom in', 'wbw-vehicle-gallery' ),
			'out'     => __( 'Zoom out', 'wbw-vehicle-gallery' ),
			'view'    => __( 'Pictures in full screen', 'wbw-vehicle-gallery' ),
			/* translators: 1: number of the picture, 2: number of pictures */
			'of'      => __( '%1$s of %2$s', 'wbw-vehicle-gallery' ),
			/* translators: %s: percent of the pictures that are ready */
			'loading' => __( 'Loading %s%%', 'wbw-vehicle-gallery' ),
			'failed'  => __( 'The pictures could not be loaded.', 'wbw-vehicle-gallery' ),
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
			return WBWVG_Kit::hint( __( 'Choose a gallery: create it under Vehicle Galleries and use its number, for example [wbw_vehicle_gallery id="12"].', 'wbw-vehicle-gallery' ) );
		}
		$name   = WBWVG_Kit::name( $id );
		$frames = 'photos' === $atts['show'] ? array() : self::ids( $id, 'spin' );
		$spin   = count( $frames ) >= self::FEWEST ? self::spin( $id, $frames, $name ) : '';
		$photos = '360' === $atts['show'] ? '' : self::photos( $id, $name );
		if ( ! $spin && ! $photos ) {
			return WBWVG_Kit::hint( __( 'This gallery has no pictures yet, or too few for a 360° view.', 'wbw-vehicle-gallery' ) );
		}
		$out = WBWVG_Kit::open( 'wbwvg-show' ) . WBWVG_Kit::title( $atts['title'], WBWVG_Kit::opt( 'names' ) ? $name : '' );
		return $out . ( 'spin' === WBWVG_Kit::opt( 'first' ) ? $spin . $photos : $photos . $spin ) . WBWVG_Kit::close();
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
			return WBWVG_Kit::opt( 'captions' ) ? trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $image ) ) ) : '';
		};
		$first   = $all[0][0];
		$full    = self::src( $first, 'full' );
		$out     = '<div class="wbwvg-photos" data-wbwvg-photos style="--shape:' . esc_attr( WBWVG_Kit::opt( 'shape' ) ) . '">';
		if ( WBWVG_Kit::opt( 'tabs' ) && count( $tabs ) > 1 ) {
			$out .= '<div class="wbwvg-tabs" role="group" aria-label="' . esc_attr__( 'Views', 'wbw-vehicle-gallery' ) . '" hidden><button type="button" aria-pressed="true" data-view="">' . esc_html__( 'All', 'wbw-vehicle-gallery' ) . '</button>';
			foreach ( $tabs as $view => $label ) {
				$out .= '<button type="button" aria-pressed="false" data-view="' . esc_attr( $view ) . '">' . esc_html( $label ) . '</button>';
			}
			$out .= '</div>';
		}
		$out .= '<figure class="wbwvg-stage"><a href="' . esc_url( $full[0] ) . '" class="wbwvg-large" aria-label="' . esc_attr__( 'Open in full screen', 'wbw-vehicle-gallery' ) . '">' . wp_get_attachment_image( $first, 'large', false, array( 'alt' => self::alt( $first, $name, $all[0][2] ), 'loading' => 'eager' ) ) . '</a><figcaption' . ( $caption( $first ) ? '' : ' hidden' ) . '>' . esc_html( $caption( $first ) ) . '</figcaption></figure>';
		$out .= '<ul class="wbwvg-thumbs" role="list"' . ( count( $all ) > 1 ? '' : ' hidden' ) . '>';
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
		if ( WBWVG_Records::get( $id, 'reverse' ) ) {
			$list = array_merge( array( $list[0] ), array_reverse( array_slice( $list, 1 ) ) );
		}
		/* translators: %s: name of the vehicle */
		$label = sprintf( __( '%s: 360° view', 'wbw-vehicle-gallery' ), $name );
		$size  = self::src( $frames[0], 'large' );
		$out   = '<section class="wbwvg-spin" data-wbwvg-spin data-auto="' . ( WBWVG_Records::get( $id, 'spin' ) ? 1 : 0 ) . '" data-frames="' . esc_attr( wp_json_encode( $list ) ) . '" aria-label="' . esc_attr( $label ) . '"><div class="wbwvg-turn">' . wp_get_attachment_image( $frames[0], 'large', false, array( 'alt' => $label, 'loading' => 'lazy', 'draggable' => 'false', 'sizes' => $size[1] ? '(max-width: ' . (int) $size[1] . 'px) 100vw, ' . (int) $size[1] . 'px' : '100vw' ) );
		$out  .= '<button type="button" class="wbwvg-btn wbwvg-start" hidden>' . esc_html__( 'Start 360° view', 'wbw-vehicle-gallery' ) . '</button><span class="wbwvg-load" role="status" hidden></span></div>';
		$out  .= '<div class="wbwvg-steer" hidden><button type="button" class="wbwvg-btn is-quiet" data-step="-1" aria-label="' . esc_attr__( 'Turn left', 'wbw-vehicle-gallery' ) . '">←</button><input type="range" min="1" max="' . count( $list ) . '" value="1" aria-label="' . esc_attr__( 'Angle', 'wbw-vehicle-gallery' ) . '"><button type="button" class="wbwvg-btn is-quiet" data-step="1" aria-label="' . esc_attr__( 'Turn right', 'wbw-vehicle-gallery' ) . '">→</button><button type="button" class="wbwvg-btn is-quiet wbwvg-wide-view" aria-pressed="false">' . esc_html__( 'Full screen', 'wbw-vehicle-gallery' ) . '</button></div>';
		$hint  = (string) WBWVG_Kit::opt( 'hint' );
		return $out . ( $hint ? '<p class="wbwvg-tip" hidden>' . esc_html( $hint ) . '</p>' : '' ) . '<noscript><p>' . esc_html__( 'Switch on JavaScript to turn the vehicle.', 'wbw-vehicle-gallery' ) . '</p></noscript></section>';
	}

	public static function preview() {
		$one = get_posts( array( 'post_type' => self::GALLERY, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		$out = $one ? self::show( array( 'id' => (string) $one[0] ) ) : '';
		return $out ? $out : WBWVG_Kit::open( 'wbwvg-show' ) . '<h2 class="wbwvg-title">' . esc_html__( 'Your vehicle', 'wbw-vehicle-gallery' ) . '</h2><div class="wbwvg-pic">' . WBWVG_Kit::car() . '</div><p><span class="wbwvg-btn">' . esc_html__( 'Start 360° view', 'wbw-vehicle-gallery' ) . '</span></p>' . WBWVG_Kit::close();
	}

	public static function steps() {
		return array(
			array( __( 'Create a gallery', 'wbw-vehicle-gallery' ), __( 'Vehicle Galleries → Add: Gallery. Type the name of the vehicle and add pictures to front, side, rear and interior.', 'wbw-vehicle-gallery' ) ),
			array( __( 'Take the photos for the 360° view (optional)', 'wbw-vehicle-gallery' ), __( 'Go around the vehicle and take 24 or 36 photos with the same distance, height and light. One photo is not enough for a 360° view.', 'wbw-vehicle-gallery' ) ),
			array( __( 'Upload the series', 'wbw-vehicle-gallery' ), __( 'In the box “360° view”, add all photos together and press “Sort by file name”.', 'wbw-vehicle-gallery' ) ),
			array( __( 'Show it on a page', 'wbw-vehicle-gallery' ), __( 'Add the “WBW Vehicle Gallery” block and choose the gallery, or copy the shortcode from the list of galleries.', 'wbw-vehicle-gallery' ) ),
			array( __( 'Add captions', 'wbw-vehicle-gallery' ), __( 'Media → Library: the caption of a picture is shown below it, and the alternative text is read by screen readers.', 'wbw-vehicle-gallery' ) ),
		);
	}
}
