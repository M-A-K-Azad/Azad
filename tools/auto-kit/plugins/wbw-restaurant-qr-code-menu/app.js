/* QR Code Menu: print, copy and choose codes on the dashboard pages. */
( function () {
	'use strict';
	var text = window.wbwqqQR || { copied: 'Copied', copy: 'Copy' };
	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target.closest( '[data-print],[data-copy],[data-all],[data-none]' ) : null;
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-print' ) ) {
			e.preventDefault();
			window.print();
		} else if ( t.hasAttribute( 'data-copy' ) ) {
			var input = document.getElementById( t.getAttribute( 'data-copy' ) );
			if ( ! input ) {
				return;
			}
			var done = function () {
				t.textContent = text.copied;
				setTimeout( function () {
					t.textContent = text.copy;
				}, 1600 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( input.value ).then( done );
			} else {
				input.select();
				try {
					document.execCommand( 'copy' );
					done();
				} catch ( err ) {}
			}
		} else {
			var on = t.hasAttribute( 'data-all' );
			var box = t.closest( '[data-codes]' );
			Array.prototype.forEach.call( box ? box.querySelectorAll( 'input[type=checkbox]' ) : [], function ( c ) {
				c.checked = on;
			} );
		}
	} );
}() );
