/* WBW Mega Menu */
( function () {
	'use strict';
	const root = document.documentElement;
	const $$ = ( s, el ) => Array.from( ( el || document ).querySelectorAll( s ) );
	const shown = el => el.getClientRects().length > 0;
	const adminBar = () => { const b = document.getElementById( 'wpadminbar' ); return b && getComputedStyle( b ).position === 'fixed' ? b.offsetHeight : 0; };
	const DROP = ':scope > .wbwmm-sub, :scope > .children, :scope > .wbwmm-mega';
	const outer = el => { let x = null; for ( let e = el; e; e = e.parentElement ) { if ( e.matches( '.e-con,.elementor-top-section' ) ) { x = e; } } return x; };
	let veil = null;

	/* ---------------- one menu */
	function setOpen( li, on ) {
		if ( on === li.classList.contains( 'is-open' ) ) {
			return;
		}
		li.classList.toggle( 'is-open', on );
		const b = li.querySelector( ':scope > .wbwmm-more' );
		b && b.setAttribute( 'aria-expanded', on );
		if ( ! on ) {
			$$( '.is-open', li ).forEach( x => setOpen( x, false ) );
		}
		const nav = li.closest( '.wbwmm-nav' );
		nav.wbwmmShade && nav.wbwmmShade();
	}

	/** Drop-downs that would leave the screen open to the other side; mega menus get their place and width. */
	function place( li, nav ) {
		const megas = $$( ':scope > .wbwmm-mega', li ), sub = li.querySelector( ':scope > .wbwmm-sub, :scope > .children' );
		const vw = root.clientWidth, box = li.getBoundingClientRect(), row = nav.classList.contains( 'is-h' );
		megas.forEach( mega => {
			let left, width;
			const px = +mega.dataset.px || 0, r = ( outer( nav.parentElement ) && ( outer( nav.parentElement ).querySelector( ':scope > .e-con-inner, :scope > .elementor-container' ) || outer( nav.parentElement ) ) || nav ).getBoundingClientRect();
			let from = Math.max( 10, r.left ), to = Math.min( vw - 10, r.right );
			if ( to - from < 640 ) { // The menu stands in a narrow column.
				from = Math.max( 10, Math.min( from, ( vw - 1140 ) / 2 ) );
				to = Math.min( vw - 10, Math.max( to, from + 1140 ) );
			}
			if ( ! row ) {
				const right = vw - box.right - 10 > box.left - 10;
				width = Math.min( px || ( li.classList.contains( 'mega-half' ) ? 420 : 760 ), right ? vw - box.right - 10 : box.left - 10 );
				left = right ? box.right : box.left - width;
				mega.style.setProperty( '--mt', '0px' );
			} else if ( li.classList.contains( 'mega-full' ) ) {
				left = 0;
				width = vw;
			} else if ( px || li.classList.contains( 'mega-half' ) ) {
				width = Math.min( px || Math.max( 320, ( to - from ) / 2 ), vw - 20 );
				const at = getComputedStyle( nav ).direction === 'rtl' ? box.right - width : box.left;
				left = Math.max( 10, Math.min( at, Math.max( to, box.right ) - width ) );
			} else {
				left = from;
				width = to - from;
			}
			mega.style.setProperty( '--ml', left - box.left + 'px' );
			mega.style.setProperty( '--mw', width + 'px' );
			mega.style.setProperty( '--mh', Math.max( 220, window.innerHeight - ( row ? box.bottom : box.top ) - ( parseFloat( getComputedStyle( nav ).getPropertyValue( '--wbwmm-st' ) ) || 0 ) - 12 ) + 'px' );
			if ( ! row ) { // Beside a column: up, if there is no room below.
				const h = mega.offsetHeight, room = window.innerHeight - box.top - 12;
				if ( mega.scrollHeight > room ) {
					const up = Math.min( box.top - 10, mega.scrollHeight - room );
					mega.style.setProperty( '--mt', -Math.max( 0, up ) + 'px' );
					mega.style.setProperty( '--mh', room + Math.max( 0, up ) + 'px' );
				}
				void h;
			}
		} );
		if ( sub ) {
			li.classList.remove( 'is-flip' );
			sub.style.animation = 'none';
			const r = sub.getBoundingClientRect();
			sub.style.animation = '';
			li.classList.toggle( 'is-flip', r.right > vw - 4 || r.left < 4 );
		}
	}

	function nav( el ) {
		if ( el.wbwmm ) {
			return;
		}
		el.wbwmm = true;
		const o = JSON.parse( el.dataset.wbwmm ), box = el.querySelector( '.wbwmm-box' ), tog = el.querySelector( '.wbwmm-tog' );
		const mq = window.matchMedia( '(max-width:' + ( o.limit || 0 ) + 'px)' );
		const panel = () => el.classList.contains( 'is-panel' ), on = () => el.classList.contains( 'is-on' ), acc = () => panel() || o.acc;
		const tops = [];

		/** The rows around an open menu come to the front, so that no other part of the page covers it. */
		function front( yes ) {
			if ( yes && ! tops.length ) {
				for ( let e = el.parentElement; e && e !== document.body; e = e.parentElement ) {
					const c = getComputedStyle( e );
					if ( e.matches( '.e-con.e-parent,.elementor-top-section,header,.wbwmm-bar' ) || c.position !== 'static' && c.zIndex !== 'auto' || c.transform !== 'none' ) {
						tops.push( e );
						e.classList.add( 'wbwmm-front' );
						e.classList.toggle( 'is-high', on() );
					}
				}
			} else if ( ! yes ) {
				tops.splice( 0 ).forEach( e => e.classList.remove( 'wbwmm-front', 'is-high' ) );
			}
		}

		el.wbwmmShade = () => {
			const open = ! panel() && !! el.querySelector( '.wbwmm-menu > .is-open' );
			front( open && ! o.acc || on() );
			if ( o.shade && open && ! veil ) {
				veil = document.body.appendChild( Object.assign( document.createElement( 'div' ), { className: 'wbwmm-veil' } ) );
			} else if ( veil && ! document.querySelector( '.wbwmm-nav:not(.is-panel) .wbwmm-menu > .is-open' ) ) {
				veil.remove();
				veil = null;
			}
		};

		function show( open, back ) {
			if ( ! tog || open === on() ) {
				return;
			}
			const drop = o.drop = el.classList.contains( 'p-drop' );
			if ( open ) {
				const row = outer( el.parentElement ), r = tog.getBoundingClientRect(), b = row ? row.getBoundingClientRect() : r;
				el.style.setProperty( '--pt', Math.max( 0, b.height < 200 && b.bottom >= r.bottom ? b.bottom : r.bottom + 6 ) + 'px' );
				el.style.setProperty( '--bar', adminBar() + 'px' );
			}
			el.classList.toggle( 'is-on', open );
			tog.setAttribute( 'aria-expanded', open );
			front( open );
			root.classList.toggle( 'wbwmm-lock', open );
			if ( open && ! drop ) {
				setTimeout( () => { const x = el.querySelector( '.wbwmm-x' ); x && x.focus( { preventScroll: true } ); }, 60 );
			} else if ( ! open && back ) {
				tog.focus( { preventScroll: true } );
			}
			if ( ! open ) {
				$$( '.is-open', el ).forEach( li => setOpen( li, false ) );
			}
		}

		function mode() {
			const p = o.limit > 0 && ( o.limit > 9000 || mq.matches );
			if ( p !== panel() ) {
				show( false );
				$$( '.is-open', el ).forEach( li => setOpen( li, false ) );
				box.style.transition = 'none'; // No panel that slides away while the window gets smaller.
				el.classList.toggle( 'is-panel', p );
				el.classList.toggle( 'is-acc', acc() );
				void box.offsetWidth;
				box.style.transition = '';
			}
		}
		mode();
		box.classList.add( 'is-ok' );
		el.classList.add( 'is-js' );
		mq.addEventListener ? mq.addEventListener( 'change', mode ) : mq.addListener( mode );

		if ( o.acc ) { // The branch of the current page is open.
			$$( '.wbwmm-menu .current-menu-ancestor', el ).forEach( li => li.querySelector( DROP ) && setOpen( li, true ) );
		}

		$$( 'li', el ).forEach( li => {
			if ( ! li.querySelector( DROP ) || li.closest( '.wbwmm-mega' ) && ! li.parentElement.closest( '.wbwmm-nav .wbwmm-mega .wbwmm-nav' ) || li.closest( '.wbwmm-nav' ) !== el ) {
				return;
			}
			if ( o.on === 'click' && li.parentElement.classList.contains( 'wbwmm-menu' ) ) {
				return;
			}
			let wait;
			li.addEventListener( 'pointerenter', e => {
				clearTimeout( wait );
				if ( acc() || e.pointerType !== 'mouse' ) {
					return;
				}
				const others = Array.from( li.parentElement.children ).filter( x => x !== li && x.classList.contains( 'is-open' ) );
				// If a submenu is open, wait a moment: the mouse may only cross this item on the way to it.
				wait = setTimeout( () => {
					others.forEach( x => setOpen( x, false ) );
					li.mouse = true;
					setOpen( li, true );
					place( li, el );
				}, others.length ? 170 : 40 );
			} );
			li.addEventListener( 'pointerleave', e => {
				clearTimeout( wait );
				if ( ! acc() && e.pointerType === 'mouse' ) {
					wait = setTimeout( () => { li.mouse = false; setOpen( li, false ); }, 240 );
				}
			} );
		} );

		el.addEventListener( 'click', e => {
			if ( e.target.closest( '.wbwmm-nav' ) !== el ) {
				return;
			}
			const more = e.target.closest( '.wbwmm-more' ), a = e.target.closest( 'a' );
			if ( tog && tog.contains( e.target ) ) {
				show( ! on(), true );
				return;
			}
			if ( e.target.closest( '[data-close]' ) ) {
				show( false, true );
				return;
			}
			const own = a && a.parentElement.querySelector( ':scope > .wbwmm-more' );
			// An item without its own page only opens its submenu. So does the first click when menus open with a click.
			const li = more ? more.parentElement : own && ( [ '#', null, '' ].includes( a.getAttribute( 'href' ) ) || o.on === 'click' && ! acc() && a.parentElement.parentElement.classList.contains( 'wbwmm-menu' ) && ! a.parentElement.classList.contains( 'is-open' ) ) ? a.parentElement : null;
			if ( li && ! ( panel() && li.classList.contains( 'no-p' ) ) ) {
				e.preventDefault();
				if ( li.mouse && e.detail ) {
					return; // The mouse opened it already.
				}
				const open = ! li.classList.contains( 'is-open' );
				if ( ! acc() || o.one ) {
					Array.from( li.parentElement.children ).forEach( x => x !== li && setOpen( x, false ) );
				}
				setOpen( li, open );
				if ( open && ! acc() ) {
					place( li, el );
				}
			} else if ( a && a.hash && panel() ) {
				show( false );
			}
		} );

		el.addEventListener( 'keydown', e => {
			const top = e.target.closest( '.wbwmm-menu > li' );
			if ( e.key === 'Escape' ) {
				const li = ! acc() && e.target.closest( '.wbwmm-nav .is-open' );
				if ( li && li.querySelector( ':scope > .wbwmm-more' ) ) {
					e.stopPropagation();
					setOpen( li, false );
					li.mouse = false;
					li.querySelector( ':scope > .wbwmm-more' ).focus();
				} else {
					show( false, true );
				}
			} else if ( [ 'ArrowRight', 'ArrowLeft', 'ArrowDown' ].includes( e.key ) && top && ! acc() && el.classList.contains( 'is-h' ) && e.target.parentElement === top ) {
				if ( e.key === 'ArrowDown' ) {
					if ( ! top.querySelector( DROP ) ) {
						return;
					}
					Array.from( top.parentElement.children ).forEach( x => x !== top && setOpen( x, false ) );
					setOpen( top, true );
					place( top, el );
					const f = $$( 'a[href]', $$( DROP, top ).find( shown ) || top ).filter( shown )[ 0 ];
					f && f.focus();
				} else {
					const step = ( e.key === 'ArrowRight' ) === ( getComputedStyle( el ).direction !== 'rtl' ) ? 1 : -1;
					const list = $$( '.wbwmm-menu > li > a', el ).filter( shown ), i = list.indexOf( top.querySelector( ':scope > a' ) );
					list[ ( i + step + list.length ) % list.length ].focus();
				}
				e.preventDefault();
			} else if ( e.key === 'Tab' && on() ) {
				// The focus stays in the open panel.
				const f = $$( 'a[href],button,input,select,textarea,[tabindex="0"]', box ).filter( shown );
				if ( el.classList.contains( 'p-drop' ) ) {
					f.unshift( tog );
				}
				const first = f[ 0 ], end = f[ f.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					end.focus();
				} else if ( ! e.shiftKey && document.activeElement === end ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );
		el.addEventListener( 'focusout', e => {
			if ( ! acc() && e.relatedTarget ) {
				$$( '.is-open', el ).forEach( li => li.contains( e.relatedTarget ) || setOpen( li, false ) );
			}
		} );
		o.sticky && ! document.body.classList.contains( 'elementor-editor-active' ) && stick( el, o );
	}

	/* ---------------- the row of the menu stays at the top */
	function stick( el, o ) {
		const row = outer( el );
		if ( ! row || row.wbwmmStick ) {
			return;
		}
		row.wbwmmStick = true;
		const gap = document.createElement( 'div' );
		let start = 0, last = 0, stuck = false, wait = false, bg = '';
		const solid = () => {
			for ( let e = row; e; e = e.parentElement ) {
				const c = getComputedStyle( e ).backgroundColor;
				if ( c && ! /rgba\(.*, 0\)|transparent/.test( c ) ) {
					return c;
				}
			}
			return '#fff';
		};
		const fits = () => o.son === '' || ( window.innerWidth > 1024 ) === ( o.son === 'big' );
		function set( yes ) {
			if ( yes === stuck ) {
				return;
			}
			stuck = yes;
			if ( yes ) {
				bg = bg || o.sbg || ( getComputedStyle( row ).backgroundImage === 'none' ? solid() : '' );
				gap.style.height = row.offsetHeight + 'px';
				row.before( gap );
				bg && ( row.style.backgroundColor = bg );
			} else {
				gap.remove();
				row.style.backgroundColor = '';
				row.classList.remove( 'is-shy' );
			}
			row.style.setProperty( '--wbwmm-top', adminBar() + 'px' );
			row.classList.toggle( 'wbwmm-stuck', yes );
		}
		function run() {
			wait = false;
			const y = Math.max( 0, window.scrollY ), at = ( stuck ? gap : row ).getBoundingClientRect().top + y - adminBar();
			start = at;
			set( fits() && y > start + ( o.sticky === 'up' && ! stuck ? row.offsetHeight : 0 ) );
			if ( stuck && o.sticky === 'up' && Math.abs( y - last ) > 4 ) {
				row.classList.toggle( 'is-shy', y > last && ! row.querySelector( '.is-open,.is-on' ) && ! row.contains( document.activeElement ) );
			}
			if ( Math.abs( y - last ) > 4 ) {
				last = y;
			}
		}
		const ask = () => { if ( ! wait ) { wait = true; requestAnimationFrame( run ); } };
		window.addEventListener( 'scroll', ask, { passive: true } );
		window.addEventListener( 'resize', () => { stuck && ( gap.style.height = row.offsetHeight + 'px' ); ask(); } );
		row.addEventListener( 'focusin', () => row.classList.remove( 'is-shy' ) );
		run();
	}

	document.addEventListener( 'click', e => {
		$$( '.wbwmm-nav:not(.is-acc) .is-open' ).forEach( x => x.contains( e.target ) || setOpen( x, false ) );
		$$( '.wbwmm-nav.p-drop.is-on' ).forEach( x => x.contains( e.target ) || x.querySelector( '.wbwmm-tog' ).click() );
	} );

	const all = el => $$( '.wbwmm-nav', el ).forEach( nav );
	all();
	document.readyState === 'loading' && document.addEventListener( 'DOMContentLoaded', () => all() );
	window.addEventListener( 'elementor/frontend/init', () => {
		[ 'nav', 'side' ].forEach( k => window.elementorFrontend.hooks.addAction( 'frontend/element_ready/wbwmm_' + k + '.default', s => all( s[ 0 ] ) ) );
	} );
} )();
