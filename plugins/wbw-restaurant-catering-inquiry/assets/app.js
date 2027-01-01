/* Catering Inquiry: the address only for delivery, and a live estimate from the package, the guests and the service. */
( function () {
	'use strict';
	var W = window.WBWCI || {};
	var text = W.text || {};
	var say = function ( f, list ) {
		var s = String( f || '' );
		list.forEach( function ( v, i ) {
			s = s.replace( '%' + ( i + 1 ) + '$s', v );
		} );
		return s;
	};
	var json = function ( v, empty ) {
		try {
			return v ? JSON.parse( v ) : empty;
		} catch ( e ) {
			return empty;
		}
	};
	W.on( '.wbwci-ask form', function ( f ) {
		var root = f.closest( '.wbwci' );
		var packs = json( root && root.getAttribute( 'data-packs' ), {} );
		var fees = json( root && root.getAttribute( 'data-fees' ), [ 0, 0, 0 ] );
		var show = root && '1' === root.getAttribute( 'data-est' );
		var service = f.querySelector( '[data-k="service"]' );
		var pack = f.querySelector( '[data-k="package"]' );
		var guests = f.querySelector( '[data-k="guests"]' );
		var where = f.querySelector( '[data-field="address"]' );
		var box = f.querySelector( '[data-estimate]' );
		var run = function () {
			var s = service ? service.value : '';
			var away = 'delivery' === s || 'staffed' === s;
			if ( where ) {
				where.hidden = ! away;
			}
			if ( ! box || ! show ) {
				return;
			}
			var p = pack && packs[ pack.value ];
			var n = guests ? Math.round( W.number( guests.value ) ) : NaN;
			if ( ! p || ! ( n > 0 ) ) {
				box.hidden = true;
				return;
			}
			var lines = [ [ say( text.each, [ W.format( n ), W.money( p[ 0 ] ), p[ 1 ] ] ), p[ 0 ] * n ] ];
			if ( away && fees[ 0 ] > 0 ) {
				lines.push( [ text.delivery, fees[ 0 ] ] );
			}
			if ( 'staffed' === s && fees[ 1 ] > 0 ) {
				lines.push( [ text.staff, fees[ 1 ] ] );
			}
			var total = lines.reduce( function ( a, l ) {
				return a + l[ 1 ];
			}, 0 );
			if ( fees[ 2 ] > total ) {
				lines.push( [ text.least, fees[ 2 ] - total ] );
				total = fees[ 2 ];
			}
			var warn = '';
			if ( p[ 2 ] && n < p[ 2 ] ) {
				warn = say( text.min, [ p[ 1 ], W.format( p[ 2 ] ) ] );
			} else if ( p[ 3 ] && n > p[ 3 ] ) {
				warn = say( text.max, [ p[ 1 ], W.format( p[ 3 ] ) ] );
			}
			box.querySelector( '.wbwci-est-head' ).innerHTML = '';
			var head = box.querySelector( '.wbwci-est-head' );
			var strong = document.createElement( 'strong' );
			strong.textContent = W.money( total );
			head.appendChild( document.createTextNode( ( text.total || '' ) + ': ' ) );
			head.appendChild( strong );
			var ul = box.querySelector( '.wbwci-est-lines' );
			ul.innerHTML = '';
			lines.forEach( function ( l ) {
				var li = document.createElement( 'li' );
				var a = document.createElement( 'span' );
				var b = document.createElement( 'span' );
				a.textContent = l[ 0 ];
				b.textContent = W.money( l[ 1 ] );
				li.appendChild( a );
				li.appendChild( b );
				ul.appendChild( li );
			} );
			if ( warn ) {
				var w = document.createElement( 'li' );
				w.className = 'is-warn';
				w.textContent = warn;
				ul.appendChild( w );
			}
			box.hidden = false;
		};
		[ service, pack, guests ].forEach( function ( el ) {
			if ( el ) {
				el.addEventListener( 'change', run );
				el.addEventListener( 'input', run );
			}
		} );
		run();
	} );
} )();
