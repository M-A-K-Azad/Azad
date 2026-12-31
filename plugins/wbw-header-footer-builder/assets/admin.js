/* WBW Header Footer Builder: dashboard */
( function () {
	'use strict';
	const D = window.wbwhfAdmin, $$ = ( s, el ) => Array.from( ( el || document ).querySelectorAll( s ) );

	/* Tabs */
	const panels = $$( '.wbwhf-admin [data-panel]' );
	function tab() {
		if ( ! panels.length ) {
			return;
		}
		const want = location.hash.slice( 1 ), on = panels.some( p => p.dataset.panel === want ) ? want : panels[ 0 ].dataset.panel;
		panels.forEach( p => { p.hidden = p.dataset.panel !== on; } );
		$$( '.wbwhf-navtabs a' ).forEach( a => {
			const is = a.hash === '#' + on;
			a.classList.toggle( 'is-active', is );
			is ? a.setAttribute( 'aria-current', 'true' ) : a.removeAttribute( 'aria-current' );
		} );
		window.scrollTo( 0, 0 );
	}
	window.addEventListener( 'hashchange', tab );
	tab();

	const post = data => fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( Object.assign( { _ajax_nonce: D.nonce }, data ) ) } ).then( r => r.json() ).then( r => r.success ? r.data : Promise.reject() );

	/* List */
	$$( 'form[data-ask]' ).forEach( f => f.addEventListener( 'submit', e => { window.confirm( D.delete ) || e.preventDefault(); } ) );
	$$( '.wbwhf-mv' ).forEach( b => b.addEventListener( 'click', () => {
		const li = b.closest( 'li' ), up = b.dataset.mv === '-1', to = up ? li.previousElementSibling : li.nextElementSibling;
		if ( ! to ) {
			return;
		}
		up ? to.before( li ) : to.after( li );
		b.focus();
		post( { action: 'wbwhf_order', ids: $$( '.wbwhf-list>li' ).map( x => x.dataset.id ).join() } ).catch( () => { document.querySelector( '.wbwhf-say' ).textContent = D.fail; } );
	} ) );

	/* Preview of the template in the editor */
	const big = document.querySelector( '.wbwhf-shot.is-big' );
	if ( big ) {
		const size = () => big.style.setProperty( '--s', big.clientWidth / 1280 );
		size();
		window.addEventListener( 'resize', size );
		const f = big.querySelector( 'iframe' );
		const fit = () => {
			try {
				const t = f.contentDocument.querySelector( '.elementor' );
				big.style.height = t ? Math.min( 360, Math.max( 40, t.getBoundingClientRect().height * big.clientWidth / 1280 ) ) + 'px' : '';
			} catch ( e ) {}
		};
		f.addEventListener( 'load', fit );
		fit();
	}

	/* Rules */
	const form = document.getElementById( 'wbwhf-form' );
	if ( ! form ) {
		return;
	}
	let changed = false;
	const touch = () => { changed = true; };
	form.addEventListener( 'input', touch );
	form.addEventListener( 'submit', () => { changed = false; } );
	window.addEventListener( 'beforeunload', e => { if ( changed ) { e.preventDefault(); e.returnValue = D.leave; } } );

	$$( '.wbwhf-rules' ).forEach( box => {
		const key = box.dataset.rules, chips = box.querySelector( '.wbwhf-chips' ), sel = box.querySelector( 'select' ), find = box.querySelector( '.wbwhf-find' ), input = find.querySelector( 'input' ), list = find.querySelector( 'ul' );
		let kind = '', wait, no = 0;

		function add( value, label ) {
			if ( ! $$( 'input', chips ).some( i => i.value === value ) ) {
				const li = document.createElement( 'li' ), i = document.createElement( 'input' ), s = document.createElement( 'span' ), b = document.createElement( 'button' );
				i.type = 'hidden';
				i.name = 't[' + key + '][]';
				i.value = value;
				s.textContent = label;
				b.type = 'button';
				b.textContent = '×';
				b.setAttribute( 'aria-label', D.remove + ' ' + label );
				li.append( i, s, b );
				chips.append( li );
				touch();
			}
		}
		function look() {
			const me = ++no;
			post( { action: 'wbwhf_find', kind: kind, q: input.value.trim() } ).then( all => {
				if ( me !== no ) {
					return;
				}
				list.textContent = '';
				all.forEach( x => {
					const li = document.createElement( 'li' ), b = document.createElement( 'button' ), s = document.createElement( 'span' ), k = document.createElement( 'small' );
					b.type = 'button';
					s.textContent = x.t;
					k.textContent = x.k;
					b.append( s, k );
					b.addEventListener( 'click', () => { add( x.v, x.t ); find.hidden = true; sel.focus(); } );
					li.append( b );
					list.append( li );
				} );
				if ( ! all.length ) {
					const p = document.createElement( 'p' );
					p.textContent = D.none;
					list.append( p );
				}
			} ).catch( () => { list.textContent = D.fail; } );
		}
		sel.addEventListener( 'change', () => {
			const v = sel.value, label = sel.selectedOptions[ 0 ].textContent;
			sel.value = '';
			find.hidden = ! v.startsWith( 'find:' );
			if ( ! find.hidden ) {
				kind = v.slice( 5 );
				input.value = '';
				list.textContent = '';
				input.focus();
				look();
			} else if ( v ) {
				add( v, label );
			}
		} );
		input.addEventListener( 'input', e => { e.stopPropagation(); clearTimeout( wait ); wait = setTimeout( look, 250 ); } );
		input.addEventListener( 'keydown', e => { if ( e.key === 'Enter' ) { e.preventDefault(); } if ( e.key === 'Escape' ) { find.hidden = true; sel.focus(); } } );
		chips.addEventListener( 'click', e => {
			const b = e.target.closest( 'button' );
			if ( b ) {
				b.parentElement.remove();
				touch();
				sel.focus();
			}
		} );
	} );

	/* Fields that fit the kind of template */
	const type = document.getElementById( 'wbwhf-type' ), sticky = document.getElementById( 'wbwhf-sticky' );
	const fields = () => {
		$$( '[data-for]', form ).forEach( x => { x.hidden = ! x.dataset.for.split( ' ' ).includes( type.value ); } );
		form.querySelector( '[data-sticky]' ).hidden = ! sticky.value;
	};
	type.addEventListener( 'change', fields );
	sticky.addEventListener( 'change', fields );
	fields();
	$$( '.wbwhf-col' ).forEach( l => {
		const c = l.querySelector( '[type=color]' ), t = l.querySelector( '[type=text]' );
		c.addEventListener( 'input', () => { t.value = c.value; } );
		t.addEventListener( 'input', () => { if ( /^#[0-9a-f]{6}$/i.test( t.value ) ) { c.value = t.value; } } );
	} );
	$$( '[data-copy]' ).forEach( b => b.addEventListener( 'click', () => {
		const old = b.textContent, el = document.getElementById( b.dataset.copy ), done = () => { b.textContent = D.copied; setTimeout( () => { b.textContent = old; }, 1500 ); };
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( el.textContent ).then( done );
		} else {
			const r = document.createRange();
			r.selectNodeContents( el );
			window.getSelection().removeAllRanges();
			window.getSelection().addRange( r );
			document.execCommand( 'copy' );
			done();
		}
	} ) );
}() );
