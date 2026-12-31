/* WBW License Manager – searchable product picker and copy button. No dependencies. */
( function () {
	'use strict';

	function norm( s ) {
		return ( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	}

	document.querySelectorAll( '.wbwlm-picker' ).forEach( function ( picker ) {
		var input = picker.querySelector( '.wbwlm-search' );
		var select = picker.querySelector( 'select' );
		var empty = picker.querySelector( '.wbwlm-noresults' );
		if ( ! input || ! select ) {
			return;
		}
		input.hidden = false;

		// Cache the full list once: [{label, options:[{value,text}]}] (label null = no group).
		var placeholder = select.querySelector( 'option[value=""]' );
		var groups = [];
		Array.prototype.forEach.call( select.children, function ( el ) {
			if ( 'OPTGROUP' === el.tagName ) {
				groups.push( {
					label: el.label,
					options: Array.prototype.map.call( el.children, function ( o ) {
						return { value: o.value, text: o.textContent };
					} ),
				} );
			}
		} );

		function render( q ) {
			var current = select.value;
			var words = norm( q ).split( /\s+/ ).filter( Boolean );
			var matches = 0;
			var rows = 0;
			select.innerHTML = '';
			if ( placeholder ) {
				select.appendChild( placeholder );
			}
			groups.forEach( function ( g ) {
				var hits = g.options.filter( function ( o ) {
					var hay = norm( o.text + ' ' + o.value + ' ' + g.label );
					return words.every( function ( w ) {
						return hay.indexOf( w ) !== -1;
					} );
				} );
				if ( ! hits.length ) {
					return;
				}
				var og = document.createElement( 'optgroup' );
				og.label = g.label;
				hits.forEach( function ( o ) {
					var opt = document.createElement( 'option' );
					opt.value = o.value;
					opt.textContent = o.text;
					if ( o.value === current ) {
						opt.selected = true;
					}
					og.appendChild( opt );
				} );
				select.appendChild( og );
				matches += hits.length;
				rows += hits.length + 1;
			} );
			if ( empty ) {
				empty.hidden = matches > 0;
			}
			if ( words.length && matches ) {
				select.size = Math.min( rows + 1, 9 );
				picker.classList.add( 'is-open' );
				if ( 1 === matches ) {
					select.querySelector( 'optgroup option' ).selected = true;
				}
			} else {
				select.size = 0;
				picker.classList.remove( 'is-open' );
			}
		}

		input.addEventListener( 'input', function () {
			render( input.value );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowDown' === e.key && picker.classList.contains( 'is-open' ) ) {
				e.preventDefault();
				select.focus();
				if ( select.selectedIndex < 1 && select.options.length > 1 ) {
					select.selectedIndex = 1;
				}
			} else if ( 'Enter' === e.key ) {
				e.preventDefault();
				if ( select.value ) {
					close();
				}
			}
		} );
		function close() {
			select.size = 0;
			picker.classList.remove( 'is-open' );
			var opt = select.options[ select.selectedIndex ];
			if ( opt && opt.value ) {
				input.value = opt.textContent;
			}
		}
		select.addEventListener( 'change', function () {
			if ( picker.classList.contains( 'is-open' ) ) {
				close();
			}
		} );
		select.addEventListener( 'click', function () {
			if ( picker.classList.contains( 'is-open' ) && select.value ) {
				close();
			}
		} );
		select.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && picker.classList.contains( 'is-open' ) ) {
				e.preventDefault();
				close();
			}
		} );
		input.addEventListener( 'focus', function () {
			if ( select.value && input.value ) {
				input.select();
			}
		} );

		if ( select.value ) {
			var sel = select.options[ select.selectedIndex ];
			input.value = sel ? sel.textContent : '';
		}
	} );

	document.querySelectorAll( '.wbwlm-copy' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var el = document.getElementById( btn.getAttribute( 'data-copy' ) );
			if ( ! el ) {
				return;
			}
			var text = el.textContent.trim();
			var done = function () {
				var old = btn.textContent;
				btn.textContent = '✓ Copied';
				setTimeout( function () {
					btn.textContent = old;
				}, 1800 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done );
			} else {
				var r = document.createRange();
				r.selectNodeContents( el );
				var s = window.getSelection();
				s.removeAllRanges();
				s.addRange( r );
				document.execCommand( 'copy' );
				done();
			}
		} );
	} );
} )();
