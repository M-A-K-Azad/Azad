/**
 * WBW Code Snippet - front-end behaviour.
 * 1) Highlights every snippet with the bundled Prism.
 * 2) Wires up the one-click copy button.
 */
( function () {
	'use strict';

	function fallbackCopy( text ) {
		return new Promise( function ( resolve, reject ) {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.top = '-1000px';
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' ) ? resolve() : reject();
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( ta );
		} );
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text ).catch( function () {
				return fallbackCopy( text );
			} );
		}
		return fallbackCopy( text );
	}

	function setupCopy( wrap, raw ) {
		var btn = wrap.querySelector( '.wbwcs-copy' );
		if ( ! btn ) {
			return;
		}
		var label = btn.querySelector( '.wbwcs-copy-text' );
		var copyLabel = wrap.getAttribute( 'data-copy-label' ) || 'Copy';
		var copiedLabel = wrap.getAttribute( 'data-copied-label' ) || 'Copied!';
		var timer;

		btn.addEventListener( 'click', function () {
			copyText( raw ).then( function () {
				btn.classList.add( 'is-copied' );
				if ( label ) {
					label.textContent = copiedLabel;
				}
				clearTimeout( timer );
				timer = setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					if ( label ) {
						label.textContent = copyLabel;
					}
				}, 2000 );
			} );
		} );
	}

	function init( root ) {
		var wraps = ( root || document ).querySelectorAll( '.wbwcs-wrap:not([data-wbwcs-ready])' );
		Array.prototype.forEach.call( wraps, function ( wrap ) {
			var code = wrap.querySelector( 'pre code' );
			if ( ! code ) {
				return;
			}
			wrap.setAttribute( 'data-wbwcs-ready', '1' );

			// Grab the clean source BEFORE Prism adds markup, so "copy" never includes line numbers.
			var raw = code.textContent;

			if ( window.Prism ) {
				window.Prism.highlightElement( code );
			}
			setupCopy( wrap, raw );
		} );
	}

	function boot() {
		init( document );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	// Elementor (editor preview + live re-render when settings change).
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'wbwcs_code_snippet', 'pcs_code_snippet' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					init( $scope && $scope[ 0 ] ? $scope[ 0 ] : document );
				} );
			} );
		}
	} );

	window.WBWCSInit = init;
} )();
