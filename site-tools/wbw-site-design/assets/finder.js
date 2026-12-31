/* Plugin finder: filters the cards of [wbw_product_finder] while the visitor types. */
( function () {
	'use strict';
	function plain( s ) {
		return ' ' + s.toLowerCase().replace( /[^\p{L}\p{N}]+/gu, ' ' ).trim();
	}
	document.querySelectorAll( '.wbwsd-finder' ).forEach( function ( root ) {
		var input = root.querySelector( 'input[type=search]' );
		var chips = [].slice.call( root.querySelectorAll( '[data-cat]' ) );
		var out = root.querySelector( '.wbwsd-finder__count' );
		var none = root.querySelector( '.wbwsd-finder__none' );
		var cards = [].slice.call( root.querySelectorAll( '.wbwsd-card' ) ).map( function ( el ) {
			return { el: el, cat: el.dataset.category || '', text: plain( el.dataset.find || el.textContent ) };
		} );
		var cat = '';
		root.querySelector( '.wbwsd-finder__bar' ).hidden = false;

		function run() {
			var words = plain( input.value ).trim().split( ' ' ).filter( function ( w ) {
				return w && ! /^(free|plugins?|wordpress|wbw|for|and|the|a|of)$/.test( w );
			} ).map( function ( w ) {
				return w.length > 3 ? w.replace( /([^s])s$/, '$1' ) : w;
			} );
			var n = 0;
			cards.forEach( function ( c ) {
				var show = ( ! cat || c.cat === cat ) && words.every( function ( w ) {
					return c.text.indexOf( w.length > 3 ? w : ' ' + w ) > -1;
				} );
				c.el.hidden = ! show;
				n += show ? 1 : 0;
			} );
			chips.forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', String( b.dataset.cat === cat ) );
			} );
			out.textContent = 1 === n ? '1 plugin' : n + ' plugins';
			none.hidden = n > 0;
		}

		chips.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				cat = b.dataset.cat;
				run();
			} );
		} );
		input.addEventListener( 'input', run );
		root.querySelector( '[data-clear]' ).addEventListener( 'click', function () {
			input.value = '';
			cat = '';
			run();
			input.focus();
		} );
		var asked = new URLSearchParams( location.search ).get( 'category' );
		if ( chips.some( function ( b ) { return b.dataset.cat === asked; } ) ) {
			cat = asked;
		}
		run();
	} );
} )();
