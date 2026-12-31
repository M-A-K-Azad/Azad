/* Daily Specials: "Over for today" when the time has passed, and the name of a chosen dish on the edit screen. */
( function () {
	'use strict';
	var over = function () {
		var now = Date.now() / 1000;
		Array.prototype.forEach.call( document.querySelectorAll( '.wbwqq [data-end]' ), function ( el ) {
			if ( Number( el.getAttribute( 'data-end' ) ) > now ) {
				return;
			}
			if ( el.hasAttribute( 'data-hide' ) ) {
				var box = el.closest( '.wbwqq' );
				( box || el ).hidden = true;
				return;
			}
			el.classList.add( 'is-over' );
			var badge = el.querySelector( '[data-over]' );
			if ( badge ) {
				badge.hidden = false;
			}
		} );
	};
	over();
	setInterval( over, 60000 );
	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( ! t || ! t.name || 'wbwqq[dish]' !== t.name || ! t.options ) {
			return;
		}
		var name = document.querySelector( 'input[name="wbwqq[name]"]' );
		var opt = t.options[ t.selectedIndex ];
		if ( name && opt && t.value && '' === name.value.trim() ) {
			name.value = opt.text;
		}
	} );
}() );
