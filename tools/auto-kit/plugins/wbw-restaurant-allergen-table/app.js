/* Allergen Table: the filter hides dishes with the allergies a guest ticks, and counts what is left. */
( function () {
	'use strict';
	var text = ( window.WBWQQ && window.WBWQQ.text ) || {};
	var say = function ( f, a, b ) {
		return String( f || '' ).replace( '%1$s', a ).replace( '%2$s', b );
	};
	var words = function ( el, name ) {
		var v = el.getAttribute( name );
		return v ? v.split( ' ' ) : [];
	};
	var apply = function ( form ) {
		var box = form.closest( '.wbwqq' );
		if ( ! box ) {
			return;
		}
		var no = Array.prototype.map.call( form.querySelectorAll( 'input[name="wbwqq_no[]"]:checked' ), function ( i ) {
			return i.value;
		} );
		var tr = form.querySelector( 'input[name="wbwqq_tr"]' );
		var traces = tr && tr.checked;
		var rows = box.querySelectorAll( 'tr.wbwqq-row' );
		var shown = 0;
		Array.prototype.forEach.call( rows, function ( row ) {
			var out = false;
			if ( no.length ) {
				var has = words( row, 'data-has' ).concat( traces ? words( row, 'data-traces' ) : [] );
				out = 'ask' === row.getAttribute( 'data-state' ) || no.some( function ( a ) {
					return has.indexOf( a ) > -1;
				} );
			}
			row.hidden = out;
			shown += out ? 0 : 1;
		} );
		/* A part without dishes left is hidden too. */
		Array.prototype.forEach.call( box.querySelectorAll( 'tr[data-part]' ), function ( part ) {
			var next = part.nextElementSibling;
			var any = false;
			while ( next && ! next.hasAttribute( 'data-part' ) ) {
				any = any || ! next.hidden;
				next = next.nextElementSibling;
			}
			part.hidden = ! any;
		} );
		Array.prototype.forEach.call( box.querySelectorAll( '.wbwqq-matrix [data-a]' ), function ( cell ) {
			cell.classList.toggle( 'is-avoid', no.indexOf( cell.getAttribute( 'data-a' ) ) > -1 );
		} );
		var none = box.querySelector( '[data-none]' );
		if ( none ) {
			none.hidden = ! ( no.length && ! shown );
		}
		var count = form.querySelector( '.wbwqq-count' );
		if ( count ) {
			count.textContent = no.length ? say( text.shown, shown, rows.length ) : '';
		}
	};
	var start = function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.wbwqq form[data-filter]' ), function ( form ) {
			var b = form.querySelector( '[data-nojs]' );
			if ( b ) {
				b.hidden = true;
			}
			form.addEventListener( 'change', function () {
				apply( form );
			} );
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				apply( form );
			} );
			apply( form );
		} );
	};
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
	/* The name of a chosen menu dish on the edit screen. */
	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( ! t || 'wbwqq[dish]' !== t.name || ! t.options ) {
			return;
		}
		var name = document.querySelector( 'input[name="wbwqq[name]"]' );
		var opt = t.options[ t.selectedIndex ];
		if ( name && opt && t.value && '' === name.value.trim() ) {
			name.value = opt.text;
		}
	} );
}() );
