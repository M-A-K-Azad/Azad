<?php
/**
 * Built-in icon library for the orbit. Every icon is a small, colourful 24×24 SVG.
 * Store owners can also upload their own images (PNG, JPG, WebP, GIF, SVG).
 */
defined( 'ABSPATH' ) || exit;

function wbwos_icon_library() {
	return array(
		/* Stationery (the original set) */
		'pen'         => array( 'Pen', 'Stationery', '<path d="M16.5 3.5l4 4L8 20l-5 1 1-5z" fill="#4361ee"/><path d="M14.5 5.5l4 4" stroke="#fff" stroke-width="1.6"/>' ),
		'pencil'      => array( 'Pencil', 'Stationery', '<path d="M4 20l1.2-4.6L16 4.6a2 2 0 012.8 0l.6.6a2 2 0 010 2.8L8.6 18.8z" fill="#ffb703"/><path d="M4 20l1.2-4.6 3.4 3.4z" fill="#f4c9a0"/><path d="M4 20l.6-2.3 1.7 1.7z" fill="#23305e"/>' ),
		'eraser'      => array( 'Eraser', 'Stationery', '<rect x="3" y="9" width="18" height="9" rx="2.5" transform="rotate(-30 12 13)" fill="#ff5d73"/><rect x="3" y="9" width="8" height="9" rx="2.5" transform="rotate(-30 12 13)" fill="#ffd6dc"/>' ),
		'sharpener'   => array( 'Sharpener', 'Stationery', '<path d="M3 8l15-3 3 6-3 8H5a2 2 0 01-2-2z" fill="#2ec4b6"/><circle cx="9.5" cy="13" r="2.6" fill="#fff"/>' ),
		'clip'        => array( 'Paper clip', 'Stationery', '<path d="M15 7v9a4 4 0 01-8 0V6a2.6 2.6 0 015.2 0v9.5a1.2 1.2 0 01-2.4 0V8" fill="none" stroke="#7b8498" stroke-width="1.8" stroke-linecap="round"/>' ),
		'highlighter' => array( 'Highlighter', 'Stationery', '<path d="M14 3l7 7-6 6-7-7z" fill="#f9e44a"/><path d="M8 9l7 7-3 3H7l-3 0 2.5-2.5z" fill="#23305e"/>' ),
		'clipboard'   => array( 'Clipboard', 'Stationery', '<rect x="5" y="4" width="14" height="17" rx="2.2" fill="#a06cd5"/><rect x="7.5" y="7" width="9" height="12" rx="1" fill="#fff"/><rect x="9" y="2.5" width="6" height="4" rx="1.2" fill="#23305e"/>' ),
		'notebook'    => array( 'Notebook', 'Stationery', '<rect x="5" y="3" width="14" height="18" rx="2" fill="#4361ee"/><rect x="5" y="3" width="3.5" height="18" rx="1.2" fill="#23305e" opacity=".45"/><rect x="10.5" y="7" width="6" height="1.8" rx=".9" fill="#fff"/><rect x="10.5" y="10.5" width="4" height="1.6" rx=".8" fill="#fff" opacity=".7"/>' ),
		'ruler'       => array( 'Ruler', 'Stationery', '<rect x="2" y="8" width="20" height="8" rx="1.6" transform="rotate(-20 12 12)" fill="#ffb703"/><path d="M6 10.6l.7 2M9 9.5l.5 1.4M12 8.4l.7 2M15 7.3l.5 1.4M18 6.2l.7 2" stroke="#7c4a03" stroke-width="1.2" stroke-linecap="round" transform="rotate(0)"/>' ),
		'scissors'    => array( 'Scissors', 'Stationery', '<circle cx="6.5" cy="17.5" r="3" fill="none" stroke="#ff5d73" stroke-width="2"/><circle cx="17.5" cy="17.5" r="3" fill="none" stroke="#ff5d73" stroke-width="2"/><path d="M8.5 15.5L18 3M15.5 15.5L6 3" stroke="#7b8498" stroke-width="2" stroke-linecap="round"/>' ),

		/* Shopping */
		'cart'        => array( 'Cart', 'Shopping', '<path d="M2 3h3l2.6 12.2a2 2 0 002 1.6h8.2a2 2 0 002-1.5L21.5 8H6" fill="none" stroke="#2f6bff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.5" cy="20.5" r="1.6" fill="#ff5d73"/><circle cx="17.5" cy="20.5" r="1.6" fill="#ff5d73"/>' ),
		'bag'         => array( 'Shopping bag', 'Shopping', '<path d="M5 8h14l-1.2 12.2a1.6 1.6 0 01-1.6 1.4H7.8a1.6 1.6 0 01-1.6-1.4z" fill="#ff9500"/><path d="M9 10V6.5a3 3 0 016 0V10" fill="none" stroke="#23305e" stroke-width="1.8" stroke-linecap="round"/>' ),
		'gift'        => array( 'Gift', 'Shopping', '<rect x="3.5" y="9" width="17" height="12" rx="1.6" fill="#ff5d73"/><rect x="2.5" y="6.5" width="19" height="4" rx="1.2" fill="#ff8fa0"/><rect x="10.8" y="6.5" width="2.4" height="14.5" fill="#ffb703"/><path d="M12 6.5C10 3 7 3.5 7.5 5.5S12 6.5 12 6.5zm0 0c2-3.5 5-3 4.5-1S12 6.5 12 6.5z" fill="#ffb703"/>' ),
		'tag'         => array( 'Price tag', 'Shopping', '<path d="M3 12.6V4a1 1 0 011-1h8.6l8.7 8.7a1.6 1.6 0 010 2.3l-7.3 7.3a1.6 1.6 0 01-2.3 0z" fill="#2ec4b6"/><circle cx="7.5" cy="7.5" r="1.8" fill="#fff"/>' ),
		'percent'     => array( 'Sale', 'Shopping', '<circle cx="12" cy="12" r="10" fill="#ff3d71"/><path d="M8 16l8-8" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="8.6" cy="8.6" r="1.7" fill="#fff"/><circle cx="15.4" cy="15.4" r="1.7" fill="#fff"/>' ),
		'truck'       => array( 'Delivery', 'Shopping', '<rect x="1.5" y="6" width="12" height="10" rx="1.4" fill="#4361ee"/><path d="M13.5 9h4.2l3.3 3.6V16h-7.5z" fill="#7b9bff"/><circle cx="6" cy="17.5" r="2.2" fill="#23305e"/><circle cx="17" cy="17.5" r="2.2" fill="#23305e"/>' ),
		'star'        => array( 'Star', 'Shopping', '<path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" fill="#ffb703"/>' ),
		'heart'       => array( 'Heart', 'Shopping', '<path d="M12 21s-8.5-5.2-8.5-11.2A4.8 4.8 0 0112 6.6a4.8 4.8 0 018.5 3.2C20.5 15.8 12 21 12 21z" fill="#ff3d71"/>' ),

		/* Fashion & beauty */
		'shirt'       => array( 'T-shirt', 'Fashion', '<path d="M8 3l4 2 4-2 5 3.5-2.5 4-2.5-1.3V21H8V9.2L5.5 10.5 3 6.5z" fill="#4361ee"/>' ),
		'dress'       => array( 'Dress', 'Fashion', '<path d="M9 2h6l-1 5 5 14H5l5-14z" fill="#ff5d73"/><path d="M10 7h4" stroke="#fff" stroke-width="1.4"/>' ),
		'shoe'        => array( 'Shoe', 'Fashion', '<path d="M2 16.5V11l4-1 3 3 6 1.5c3 .8 7 1.6 7 3.5V19H3a1 1 0 01-1-1z" fill="#2ec4b6"/><path d="M2 19h20" stroke="#23305e" stroke-width="1.6"/>' ),
		'watch'       => array( 'Watch', 'Fashion', '<rect x="8.5" y="1.5" width="7" height="5" rx="1" fill="#23305e"/><rect x="8.5" y="17.5" width="7" height="5" rx="1" fill="#23305e"/><circle cx="12" cy="12" r="6.5" fill="#ffb703"/><circle cx="12" cy="12" r="4.8" fill="#fff"/><path d="M12 9.5V12l1.8 1.2" stroke="#23305e" stroke-width="1.4" stroke-linecap="round"/>' ),
		'lipstick'    => array( 'Lipstick', 'Fashion', '<rect x="8" y="12" width="8" height="10" rx="1.4" fill="#a06cd5"/><rect x="9" y="9" width="6" height="4" fill="#d9c3f0"/><path d="M9.5 9V4.5L14.5 2v7z" fill="#ff3d71"/>' ),
		'diamond'     => array( 'Jewellery', 'Fashion', '<path d="M6 3h12l4 6-10 12L2 9z" fill="#7bdff2"/><path d="M2 9h20M8 3l4 18 4-18" stroke="#4aa8c0" stroke-width="1.2" fill="none"/>' ),

		/* Electronics */
		'phone'       => array( 'Mobile', 'Electronics', '<rect x="6" y="2" width="12" height="20" rx="2.6" fill="#23305e"/><rect x="7.6" y="4.5" width="8.8" height="13.5" rx="1" fill="#7b9bff"/><circle cx="12" cy="20" r=".9" fill="#fff"/>' ),
		'laptop'      => array( 'Laptop', 'Electronics', '<rect x="4" y="4" width="16" height="11" rx="1.6" fill="#23305e"/><rect x="5.6" y="5.6" width="12.8" height="7.8" rx=".6" fill="#2ec4b6"/><path d="M1.5 17h21l-1.2 2.4a1 1 0 01-.9.6H3.6a1 1 0 01-.9-.6z" fill="#7b8498"/>' ),
		'headphones'  => array( 'Headphones', 'Electronics', '<path d="M4 15v-3a8 8 0 0116 0v3" fill="none" stroke="#23305e" stroke-width="2"/><rect x="2.5" y="13" width="5" height="8" rx="2" fill="#ff5d73"/><rect x="16.5" y="13" width="5" height="8" rx="2" fill="#ff5d73"/>' ),
		'camera'      => array( 'Camera', 'Electronics', '<path d="M3 8a2 2 0 012-2h2.5L9 3.5h6L16.5 6H19a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z" fill="#4361ee"/><circle cx="12" cy="13" r="4.2" fill="#fff"/><circle cx="12" cy="13" r="2.4" fill="#23305e"/>' ),
		'bulb'        => array( 'Light bulb', 'Electronics', '<path d="M12 2a7 7 0 00-4 12.7V17h8v-2.3A7 7 0 0012 2z" fill="#ffd60a"/><rect x="8.5" y="18" width="7" height="2" rx="1" fill="#7b8498"/><rect x="9.5" y="20.5" width="5" height="1.8" rx=".9" fill="#7b8498"/>' ),

		/* Food */
		'coffee'      => array( 'Coffee', 'Food', '<path d="M4 9h13v6a5 5 0 01-5 5H9a5 5 0 01-5-5z" fill="#a0522d"/><path d="M17 10.5h1.5a2.5 2.5 0 010 5H17" fill="none" stroke="#a0522d" stroke-width="2"/><path d="M8 3c-1 1.5 1 2 0 4M12 3c-1 1.5 1 2 0 4" stroke="#7b8498" stroke-width="1.4" stroke-linecap="round" fill="none"/>' ),
		'pizza'       => array( 'Pizza', 'Food', '<path d="M12 22L2.5 6.5a14 14 0 0119 0z" fill="#ffb703"/><path d="M2.5 6.5a14 14 0 0119 0l-1.4 2.4a11.5 11.5 0 00-16.2 0z" fill="#d97706"/><circle cx="10" cy="11" r="1.6" fill="#ff3d71"/><circle cx="14" cy="14" r="1.6" fill="#ff3d71"/><circle cx="12.5" cy="9.5" r="1.1" fill="#ff3d71"/>' ),
		'burger'      => array( 'Burger', 'Food', '<path d="M3 10a9 6 0 0118 0z" fill="#f4a261"/><rect x="2.5" y="11" width="19" height="2.2" rx="1.1" fill="#2a9d8f"/><rect x="3" y="13.6" width="18" height="2.6" rx="1.2" fill="#8b4513"/><path d="M3 17h18a3 3 0 01-3 3H6a3 3 0 01-3-3z" fill="#f4a261"/>' ),
		'cake'        => array( 'Cake', 'Food', '<rect x="3" y="11" width="18" height="10" rx="2" fill="#ff8fa0"/><path d="M3 14c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0" stroke="#fff" stroke-width="1.6" fill="none"/><rect x="11" y="5" width="2" height="6" fill="#4361ee"/><path d="M12 1.8c1.2 1.4 1.2 2.6 0 3.2-1.2-.6-1.2-1.8 0-3.2z" fill="#ffb703"/>' ),
		'apple'       => array( 'Fruit', 'Food', '<path d="M12 7c-2-1.5-7-1.3-7 4.5C5 17 8.5 21.5 12 20c3.5 1.5 7-3 7-8.5C19 5.7 14 5.5 12 7z" fill="#ef4444"/><path d="M12 7c0-2 1-4 3-4.5" stroke="#166534" stroke-width="1.6" fill="none"/>' ),
		'leaf'        => array( 'Organic', 'Food', '<path d="M20 4C9 4 4 9 4 16c0 1.4.3 2.7.8 4C7 13 12 10 16 9c-4 2-8 6-9.6 11.4C8 21 9.4 21 11 21c7 0 9-8 9-17z" fill="#22c55e"/>' ),

		/* Home, health & services */
		'home'        => array( 'Home', 'Services', '<path d="M3 11l9-8 9 8v9a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1z" fill="#4361ee"/><rect x="10" y="15" width="4" height="6" fill="#ffb703"/>' ),
		'sofa'        => array( 'Furniture', 'Services', '<rect x="4" y="7" width="16" height="7" rx="2" fill="#a06cd5"/><rect x="2" y="11" width="4" height="7" rx="1.6" fill="#7c3aed"/><rect x="18" y="11" width="4" height="7" rx="1.6" fill="#7c3aed"/><rect x="5" y="13" width="14" height="5" rx="1" fill="#c4a5f5"/>' ),
		'plant'       => array( 'Plant', 'Services', '<path d="M7 14h10l-1.4 7.2a1 1 0 01-1 .8H9.4a1 1 0 01-1-.8z" fill="#d97706"/><path d="M12 14V8M12 9c-3 0-5-2-5-5 3 0 5 2 5 5zm0 1c0-3 2-5 5-5 0 3-2 5-5 5z" fill="#22c55e" stroke="#16a34a" stroke-width="1"/>' ),
		'pill'        => array( 'Pharmacy', 'Services', '<rect x="2" y="8" width="20" height="8" rx="4" transform="rotate(-40 12 12)" fill="#2ec4b6"/><path d="M12 12L8.2 7.4a4 4 0 00-5.6 5.6L6.5 17.6z" transform="rotate(0)" fill="#ff5d73"/>' ),
		'dumbbell'    => array( 'Fitness', 'Services', '<rect x="7" y="10.8" width="10" height="2.4" fill="#7b8498"/><rect x="3" y="7" width="4" height="10" rx="1.2" fill="#23305e"/><rect x="17" y="7" width="4" height="10" rx="1.2" fill="#23305e"/><rect x="1" y="9" width="2" height="6" rx=".8" fill="#ff5d73"/><rect x="21" y="9" width="2" height="6" rx=".8" fill="#ff5d73"/>' ),
		'paw'         => array( 'Pet', 'Services', '<ellipse cx="12" cy="16" rx="5" ry="4.2" fill="#a0522d"/><circle cx="6" cy="10" r="2.2" fill="#a0522d"/><circle cx="18" cy="10" r="2.2" fill="#a0522d"/><circle cx="9.5" cy="6" r="2.2" fill="#a0522d"/><circle cx="14.5" cy="6" r="2.2" fill="#a0522d"/>' ),
		'car'         => array( 'Car', 'Services', '<path d="M3 13l2-5.5A2 2 0 016.9 6h10.2a2 2 0 011.9 1.5L21 13v5a1 1 0 01-1 1H4a1 1 0 01-1-1z" fill="#ef4444"/><path d="M5.5 12l1.4-4h10.2l1.4 4z" fill="#bfdbfe"/><circle cx="7" cy="17.5" r="2" fill="#23305e"/><circle cx="17" cy="17.5" r="2" fill="#23305e"/>' ),
		'plane'       => array( 'Travel', 'Services', '<path d="M21 3L3 10.5l6.5 2.5L12 20l3-6.5L21 3z" fill="#4361ee"/><path d="M9.5 13L21 3l-6 10.5" fill="#7b9bff"/>' ),
		'book'        => array( 'Book', 'Services', '<path d="M3 5c3-1.5 6-1.5 9 0v15c-3-1.5-6-1.5-9 0z" fill="#4361ee"/><path d="M21 5c-3-1.5-6-1.5-9 0v15c3-1.5 6-1.5 9 0z" fill="#7b9bff"/>' ),
		'music'       => array( 'Music', 'Services', '<path d="M9 18V5l11-2v13" fill="none" stroke="#a06cd5" stroke-width="2"/><circle cx="6.5" cy="18" r="2.8" fill="#a06cd5"/><circle cx="17.5" cy="16" r="2.8" fill="#a06cd5"/>' ),
		'football'    => array( 'Sports', 'Services', '<circle cx="12" cy="12" r="10" fill="#fff" stroke="#23305e" stroke-width="1.6"/><path d="M12 7.5l3.8 2.8-1.5 4.5H9.7l-1.5-4.5z" fill="#23305e"/>' ),
	);
}

/** Default orbit (the original 7 stationery icons). */
function wbwos_default_icons() {
	$out = array();
	foreach ( array( 'pen', 'eraser', 'highlighter', 'clip', 'pencil', 'sharpener', 'clipboard' ) as $id ) {
		$out[] = array(
			'type'  => 'builtin',
			'value' => $id,
		);
	}
	return $out;
}

/** Inline <svg> markup for a library icon (used in admin and on the site). */
function wbwos_icon_svg( $id, $class = '' ) {
	$lib = wbwos_icon_library();
	if ( ! isset( $lib[ $id ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $lib[ $id ][2] . '</svg>';
}
