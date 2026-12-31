/* WBW Advanced Forms */
( function () {
	'use strict';
	const D = window.wbwafData || {}, T = D.t || {};
	const $ = ( s, el ) => el.querySelector( s );
	const $$ = ( s, el ) => Array.from( el.querySelectorAll( s ) );
	const say = ( t, n ) => ( t || '' ).replace( '%s', n );
	const noCount = navigator.globalPrivacyControl || navigator.doNotTrack === '1';

	let pressed = false;
	addEventListener( 'pointerdown', () => { pressed = true; }, true );
	[ 'pointerup', 'pointercancel' ].forEach( n => addEventListener( n, () => { pressed = false; }, true ) );

	/* ---------------- answers and conditions */
	function value( f ) {
		const type = f.dataset.type;
		if ( type === 'checks' ) {
			return $$( 'input:checked', f ).map( i => i.value );
		}
		if ( type === 'radio' || type === 'rating' || type === 'accept' ) {
			const i = $( 'input:checked', f );
			return i ? i.value : '';
		}
		if ( type === 'file' ) {
			return Array.from( $( 'input', f ).files ).map( x => x.name ).join( ', ' );
		}
		if ( f.type === 'hidden' ) {
			return f.value;
		}
		const el = $( '.wbwaf-in, input', f );
		return ! el ? '' : ( el.multiple ? Array.from( el.selectedOptions ).map( o => o.value ) : el.value.trim() );
	}
	function test( r, all ) {
		const want = r[ 2 ].toLowerCase();
		const list = [].concat( all[ r[ 0 ] ] === undefined ? '' : all[ r[ 0 ] ] ).map( v => String( v ).toLowerCase() ).filter( v => v !== '' );
		switch ( r[ 1 ] ) {
			case 'not': return ! list.includes( want );
			case 'has': return want !== '' && list.join( '\n' ).includes( want );
			case 'filled': return list.length > 0;
			case 'empty': return ! list.length;
			case 'more': return list.length > 0 && parseFloat( list[ 0 ] ) > parseFloat( want );
			case 'less': return list.length > 0 && parseFloat( list[ 0 ] ) < parseFloat( want );
		}
		return list.includes( want );
	}

	/* ---------------- checks, the same as on the server */
	const day = v => new Date( v + 'T00:00' ).toLocaleDateString();
	function check( f ) {
		const d = f.dataset, type = d.type, v = value( f ), el = $( '.wbwaf-in, input', f );
		if ( ! el || type === 'info' || type === 'cap' ) {
			return '';
		}
		const need = !! $( '[required],[aria-required=true]', f ) || ( type === 'checks' && !! $( '.wbwaf-l i', f ) );
		const out = ( t, n ) => d.error || say( t, n );
		if ( Array.isArray( v ) ) {
			return ! v.length ? ( need ? out( T.choose ) : '' ) : +d.min && v.length < +d.min ? out( T.few, d.min ) : +d.max && v.length > +d.max ? out( T.many, d.max ) : '';
		}
		if ( el.validity && el.validity.badInput ) {
			return out( type === 'date' ? T.date : type === 'time' ? T.time : T.number );
		}
		if ( v === '' ) {
			return ! need ? '' : out( type === 'accept' ? T.accept : [ 'select', 'radio', 'rating' ].includes( type ) ? T.choose : T.need );
		}
		switch ( type ) {
			case 'email':
				return /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/.test( v ) ? '' : out( T.email );
			case 'url':
				return /^https?:\/\/[^\s.]+\.\S+$/i.test( v ) ? '' : out( T.url );
			case 'number':
				return el.min !== '' && +v < +el.min ? out( T.min, el.min ) : el.max !== '' && +v > +el.max ? out( T.max, el.max ) : '';
			case 'date':
				return el.min && v < el.min ? out( T.from, day( el.min ) ) : el.max && v > el.max ? out( T.till, day( el.max ) ) : d.off && d.off.split( ',' ).includes( String( new Date( v + 'T12:00' ).getDay() ) ) ? out( T.day ) : '';
			case 'time':
				return el.min && v < el.min ? out( T.from, el.min ) : el.max && v > el.max ? out( T.till, el.max ) : '';
			case 'file': {
				const files = Array.from( el.files ), ext = d.ext.split( ',' );
				return files.length > +d.max ? out( T.files, d.max ) : files.some( x => ! ext.includes( x.name.split( '.' ).pop().toLowerCase() ) ) ? out( T.file ) : files.some( x => x.size > d.mb * 1048576 ) ? out( T.big, d.mb ) : '';
			}
		}
		if ( type === 'tel' && ! /^[\d\s+()./-]{5,30}$/.test( v ) ) {
			return out( T.tel );
		}
		if ( type === 'text' || type === 'textarea' || type === 'tel' ) {
			const n = Array.from( v ).length;
			if ( +d.min && n < +d.min ) {
				return out( T.short, d.min );
			}
			if ( +d.max && n > +d.max ) {
				return out( T.long, d.max );
			}
			if ( d.pattern ) {
				try {
					return new RegExp( '^(?:' + d.pattern + ')$', 'u' ).test( v ) ? '' : out( T.pattern );
				} catch ( e ) {}
			}
		}
		return '';
	}
	function mark( f, text ) {
		const p = $( '.wbwaf-err', f );
		if ( p ) {
			p.textContent = text;
			p.hidden = ! text;
		}
		f.classList.toggle( 'is-wrong', !! text );
		$$( 'input,select,textarea', f ).forEach( i => text ? i.setAttribute( 'aria-invalid', 'true' ) : i.removeAttribute( 'aria-invalid' ) );
	}

	/* ---------------- CAPTCHA, loaded only when somebody begins with the form */
	let capJob = null;
	function capApi() {
		const c = D.cap;
		capJob = capJob || new Promise( ( ok, no ) => {
			const s = document.createElement( 'script' );
			s.src = c.src;
			s.async = true;
			s.onerror = no;
			s.onload = () => {
				const wait = n => {
					const a = window[ { turnstile: 'turnstile', hcaptcha: 'hcaptcha', recaptcha: 'grecaptcha' }[ c.kind ] ];
					return a && a.render ? ok( a ) : n ? setTimeout( wait, 100, n - 1 ) : no();
				};
				wait( 80 );
			};
			document.head.append( s );
		} );
		return capJob;
	}

	/* ---------------- one form */
	function start( form ) {
		if ( form.wbwaf ) {
			return;
		}
		form.wbwaf = true;
		const C = JSON.parse( form.dataset.wbwaf ), id = form.elements.form.value;
		const fields = $$( '[data-key]', form ).filter( f => f.form !== form || f.type === 'hidden' );
		const steps = $$( '.wbwaf-step', form ), msg = form.lastElementChild.matches( '.wbwaf-msg' ) ? form.lastElementChild : $( '.wbwaf-msg', form );
		const back = $( '.wbwaf-back', form ), next = $( '.wbwaf-next', form ), send = $( '.wbwaf-send', form ), capBox = $( '.wbwaf-cap', form );
		let now = 0, begun = false, done = false, last = '', cap = null, busy = false;
		form.noValidate = true;

		const stat = ( what, field ) => {
			if ( ! C.stats || ! D.stats || noCount || ! navigator.sendBeacon ) {
				return;
			}
			const b = new FormData();
			Object.entries( { action: 'wbwaf_stat', what, form: id, post: form.elements.post.value, field: field || '' } ).forEach( x => b.append( ...x ) );
			navigator.sendBeacon( D.ajax, b );
		};

		/* conditions */
		const live = () => steps.filter( s => ! s.wbwafOff );
		function rules() {
			const all = {};
			fields.forEach( f => { all[ f.dataset.key ] = value( f ); } );
			let on = null;
			for ( let round = 0; round < 6; round++ ) {
				const see = {}, set = new Set();
				Object.keys( all ).forEach( k => { if ( ! on || on.has( k ) ) { see[ k ] = all[ k ]; } } );
				const pass = k => {
					const r = C.rules[ k ];
					if ( ! r ) {
						return true;
					}
					const hits = r.r.filter( x => test( x, see ) ).length;
					return ( r.any ? hits > 0 : hits === r.r.length ) === !! r.show;
				};
				steps.forEach( s => { if ( pass( s.dataset.step ) ) { set.add( s ); } } );
				fields.forEach( f => {
					const s = f.closest( '.wbwaf-step' );
					if ( ( ! s || set.has( s ) ) && pass( f.dataset.key ) ) {
						set.add( f.dataset.key );
					}
				} );
				const same = on && on.size === set.size && [ ...set ].every( x => on.has( x ) );
				on = set;
				if ( same ) {
					break;
				}
			}
			steps.forEach( s => { s.wbwafOff = ! on.has( s ); } );
			fields.forEach( f => {
				if ( f.type !== 'hidden' ) {
					const own = ! C.rules[ f.dataset.key ] || on.has( f.dataset.key ) || ( f.closest( '.wbwaf-step' ) || {} ).wbwafOff;
					f.hidden = ! own;
					f.wbwafOff = ! on.has( f.dataset.key );
				}
			} );
			steps.length && view();
		}

		/* steps */
		function view() {
			const l = live();
			now = Math.max( 0, Math.min( now, l.length - 1 ) );
			steps.forEach( s => { s.hidden = s !== l[ now ]; s.removeAttribute( 'data-later' ); } );
			back.hidden = now === 0;
			next.hidden = now >= l.length - 1;
			send.hidden = ! next.hidden;
			const t = $( '.wbwaf-stept', form ), bar = $( '.wbwaf-bar i', form );
			if ( t ) {
				t.textContent = ( T.step || '' ).replace( '%1$s', now + 1 ).replace( '%2$s', l.length );
			}
			if ( bar ) {
				bar.style.width = 100 * ( now + 1 ) / l.length + '%';
			}
			$$( '.wbwaf-prog li', form ).forEach( li => {
				const i = l.findIndex( s => s.dataset.step === li.dataset.for );
				li.hidden = i < 0;
				li.classList.toggle( 'is-on', i === now );
				li.classList.toggle( 'is-done', i > -1 && i < now );
				const b = $( 'b', li );
				if ( b.textContent && i > -1 ) {
					b.textContent = i + 1;
				}
			} );
		}
		function go( n ) {
			now = n;
			view();
			const s = live()[ now ];
			$( 'legend', s ).focus( { preventScroll: true } );
			if ( form.getBoundingClientRect().top < 0 ) {
				form.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } );
			}
		}

		/* checking */
		const list = part => fields.filter( f => f.type !== 'hidden' && ! f.wbwafOff && ( ! part || part.contains( f ) ) );
		function ok( part ) {
			let first = null;
			list( part ).forEach( f => {
				const e = check( f );
				if ( f.dataset.type !== 'cap' || ! f.classList.contains( 'is-wrong' ) ) {
					mark( f, e );
				}
				first = first || ( e && f );
			} );
			first && focus( first );
			return ! first;
		}
		function focus( f ) {
			const s = f.closest( '.wbwaf-step' );
			if ( s && live().indexOf( s ) !== now && live().includes( s ) ) {
				now = live().indexOf( s );
				view();
			}
			const el = $( 'input:not([type=hidden]),select,textarea', f );
			el ? el.focus() : f.scrollIntoView( { block: 'center' } );
		}
		function tell( text, good ) {
			msg.textContent = text;
			msg.className = 'wbwaf-msg ' + ( good ? 'is-ok' : 'is-bad' );
			msg.hidden = ! text;
		}

		form.addEventListener( 'input', e => {
			const f = e.target.closest( '[data-key]' );
			if ( ! begun ) {
				begun = true;
				stat( 'start' );
			}
			if ( f ) {
				last = f.dataset.key[ 0 ] === '_' ? last : f.dataset.key;
				f.classList.toggle( 'has-v', String( value( f ) ) !== '' );
				f.classList.contains( 'is-wrong' ) && mark( f, check( f ) );
				const r = $( 'output', f );
				if ( r ) {
					r.textContent = ( e.target.value + ' ' + ( e.target.dataset.unit || '' ) ).trim();
				}
			}
			rules();
		} );
		form.addEventListener( 'change', e => {
			const f = e.target.closest( '[data-key]' );
			if ( f && e.target.type === 'file' ) {
				const ul = $( '.wbwaf-files', f );
				ul.textContent = '';
				Array.from( e.target.files ).forEach( x => {
					const li = document.createElement( 'li' );
					li.textContent = x.name + ' (' + ( x.size / 1048576 < 0.1 ? Math.ceil( x.size / 1024 ) + ' KB' : ( x.size / 1048576 ).toFixed( 1 ) + ' MB' ) + ')';
					ul.append( li );
				} );
				mark( f, check( f ) );
			}
		} );
		form.addEventListener( 'focusout', e => {
			const f = e.target.closest( '[data-key]' );
			if ( f && f.form !== form && ! f.contains( e.relatedTarget ) && ! [ 'cap', 'file' ].includes( f.dataset.type ) && String( value( f ) ) !== '' ) {
				// A message moves what is below it. While the mouse is pressed, wait, else the click would miss its target.
				const show = () => mark( f, check( f ) );
				pressed ? addEventListener( 'pointerup', () => setTimeout( show, 60 ), { once: true } ) : show();
			}
		} );
		$$( '.wbwaf-drop', form ).forEach( d => {
			[ 'dragenter', 'dragover' ].forEach( n => d.addEventListener( n, () => d.classList.add( 'is-over' ) ) );
			[ 'dragleave', 'drop' ].forEach( n => d.addEventListener( n, () => d.classList.remove( 'is-over' ) ) );
		} );
		if ( steps.length ) {
			next.addEventListener( 'click', () => ok( live()[ now ] ) && go( now + 1 ) );
			back.addEventListener( 'click', () => go( now - 1 ) );
		}

		/* CAPTCHA */
		if ( capBox && D.cap ) {
			form.addEventListener( 'focusin', () => capApi().then( a => { if ( cap === null ) { cap = a.render( capBox, { sitekey: D.cap.site } ); } } ).catch( () => mark( capBox.closest( '[data-key]' ), T.human ) ), { once: true } );
		}
		const capAgain = () => cap !== null && capApi().then( a => a.reset( cap ) );

		form.addEventListener( 'submit', e => {
			e.preventDefault();
			if ( busy ) {
				return;
			}
			if ( steps.length && now < live().length - 1 ) { // Enter in a field of an earlier step.
				next.click();
				return;
			}
			tell( '' );
			if ( ! ok() ) {
				tell( C.check || T.check );
				return;
			}
			const body = new FormData( form );
			fields.forEach( f => { // Hidden fields are not sent.
				if ( f.wbwafOff ) {
					$$( '[name]', f ).forEach( i => body.delete( i.name ) );
				}
			} );
			body.append( 'js', '1' );
			busy = true;
			const label = $( 'span', send ), old = label.textContent;
			label.textContent = C.sending || old;
			send.setAttribute( 'aria-disabled', 'true' );
			form.setAttribute( 'aria-busy', 'true' );
			const end = () => { busy = false; label.textContent = old; send.removeAttribute( 'aria-disabled' ); form.removeAttribute( 'aria-busy' ); };
			fetch( D.ajax, { method: 'POST', body, credentials: 'same-origin' } ).then( r => r.json() ).then( r => {
				if ( ! r.ok ) {
					end();
					capAgain();
					tell( r.msg );
					let first = null;
					fields.forEach( f => {
						const x = ( r.errors || {} )[ f.dataset.key ];
						if ( x && f.type !== 'hidden' ) {
							mark( f, x );
							first = first || f;
						}
					} );
					first ? focus( first ) : msg.focus();
					return;
				}
				done = true;
				form.dispatchEvent( new CustomEvent( 'wbwaf:sent', { bubbles: true, detail: { form: id } } ) );
				if ( r.go ) {
					location.href = r.go;
					return;
				}
				end();
				tell( r.msg, true );
				if ( C.after === 'stay' ) {
					form.reset();
					capAgain();
					begun = done = false;
					last = '';
					now = 0;
					$$( '.wbwaf-files', form ).forEach( u => { u.textContent = ''; } );
					$$( 'output', form ).forEach( o => { const i = o.previousElementSibling; o.textContent = ( i.value + ' ' + ( i.dataset.unit || '' ) ).trim(); } );
					fields.forEach( f => f.type !== 'hidden' && ( mark( f, '' ), f.classList.toggle( 'has-v', String( value( f ) ) !== '' ) ) );
					rules();
				} else {
					Array.from( form.children ).forEach( c => { c.hidden = c !== msg; } );
					form.classList.add( 'is-done' );
				}
				msg.focus( { preventScroll: true } );
				msg.scrollIntoView( { block: 'nearest' } );
			} ).catch( () => { end(); capAgain(); tell( C.failed || T.failed ); msg.focus(); } );
		} );

		/* numbers for the owner */
		if ( 'IntersectionObserver' in window ) {
			const o = new IntersectionObserver( x => { if ( x.some( y => y.isIntersecting ) ) { o.disconnect(); stat( 'view' ); } } );
			o.observe( form );
		}
		let gone = false;
		addEventListener( 'pagehide', () => { if ( begun && ! done && last && ! gone ) { gone = true; stat( 'left', last ); } } );
		fields.forEach( f => f.type !== 'hidden' && f.classList.toggle( 'has-v', String( value( f ) ) !== '' ) );
		rules();
	}

	/* ---------------- windows */
	function win( w ) {
		if ( w.wbwaf || ! w.showModal ) {
			return;
		}
		w.wbwaf = true;
		const auto = w.dataset.auto ? JSON.parse( w.dataset.auto ) : null, key = 'wbwaf-' + w.id;
		const open = () => { if ( ! w.open ) { w.showModal(); document.documentElement.classList.add( 'wbwaf-lock' ); } };
		document.addEventListener( 'click', e => {
			const b = e.target.closest( '[aria-controls="' + w.id + '"],a[href="#' + w.id + '"]' );
			if ( b ) {
				e.preventDefault();
				open();
			}
		} );
		$( '.wbwaf-x', w ).addEventListener( 'click', () => w.close() );
		w.addEventListener( 'mousedown', e => { if ( e.target === w ) { const r = w.getBoundingClientRect(); if ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) { w.close(); } } } );
		w.addEventListener( 'close', () => document.documentElement.classList.remove( 'wbwaf-lock' ) );
		if ( ! auto ) {
			return;
		}
		let seen = 0;
		try { seen = +localStorage.getItem( key ) || 0; } catch ( e ) {}
		if ( auto.days && Date.now() - seen < auto.days * 864e5 ) {
			return;
		}
		const pop = () => {
			if ( document.querySelector( 'dialog[open]' ) ) {
				return;
			}
			off();
			try { localStorage.setItem( key, Date.now() ); } catch ( e ) {}
			open();
		};
		const roll = () => { const h = document.documentElement; if ( ( scrollY + innerHeight / 2 ) > h.scrollHeight / 2 ) { pop(); } };
		const leave = e => { if ( ! e.relatedTarget && e.clientY < 10 ) { pop(); } };
		const off = () => { removeEventListener( 'scroll', roll ); document.removeEventListener( 'mouseout', leave ); };
		if ( auto.how === 'time' ) {
			setTimeout( pop, auto.sec * 1000 );
		} else if ( auto.how === 'scroll' ) {
			addEventListener( 'scroll', roll, { passive: true } );
		} else {
			document.addEventListener( 'mouseout', leave );
		}
	}

	function run( el ) {
		if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
			return;
		}
		$$( 'form.wbwaf', el ).forEach( start );
		$$( 'dialog.wbwaf-win', el ).forEach( win );
	}
	run( document );
	addEventListener( 'elementor/popup/show', () => run( document ) );
	document.addEventListener( 'wbwaf:scan', () => run( document ) );
}() );
