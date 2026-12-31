/* WBW Header Footer Builder for Elementor */
( function () {
	'use strict';
	const D = window.wbwhfData || {}, root = document.documentElement;
	const $$ = ( s, el ) => Array.from( ( el || document ).querySelectorAll( s ) );
	const shown = el => el.getClientRects().length > 0;
	const bar = () => parseFloat( getComputedStyle( root ).getPropertyValue( '--wbwhf-bar' ) ) || 0;

	/* ---------------- sticky headers */
	const bars = $$( '.wbwhf-above,.wbwhf-header' );
	let last = 0, ticking = false;

	function measure() {
		let y = 0, fixed = 0;
		bars.forEach( el => {
			const inner = el.firstElementChild;
			el.style.height = '';
			el.w = { on: shown( el ) || el.classList.contains( 'is-over' ) && getComputedStyle( el ).display !== 'none' };
			if ( ! el.w.on ) {
				return;
			}
			const was = el.classList.contains( 'is-stuck' );
			el.classList.remove( 'is-stuck' );
			const over = el.classList.contains( 'is-over' );
			el.w.start = y;
			el.w.h = inner.offsetHeight;
			el.w.sticky = getComputedStyle( el ).position === 'sticky';
			el.w.over = over;
			if ( el.w.sticky ) {
				el.w.start -= fixed;
				el.style.setProperty( '--wbwhf-top', fixed + 'px' );
				fixed += el.classList.contains( 's-up' ) ? 0 : el.w.h;
			}
			y += over ? 0 : el.w.h;
			if ( was ) {
				el.classList.add( 'is-stuck' );
			}
		} );
		root.style.scrollPaddingTop = fixed ? fixed + bar() + 'px' : '';
		update();
	}

	function update() {
		ticking = false;
		const y = Math.max( 0, window.scrollY ), down = y > last;
		bars.forEach( el => {
			const w = el.w;
			if ( ! w || ! w.on || ! w.sticky ) {
				el.classList.remove( 'is-stuck' );
				return;
			}
			const was = el.classList.contains( 'is-stuck' ), stuck = y > w.start + ( was ? 0 : 6 );
			if ( stuck !== was ) {
				// The place of the header keeps its height, so the page does not jump when the header becomes smaller.
				el.style.height = stuck && ! w.over ? w.h + 'px' : '';
				el.classList.toggle( 'is-stuck', stuck );
			}
			if ( el.classList.contains( 's-up' ) && Math.abs( y - last ) > 4 ) {
				const hide = down && y > w.start + w.h && ! el.contains( document.activeElement ) && ! el.querySelector( '.is-on,.is-open' );
				el.style.top = hide ? -( el.firstElementChild.offsetHeight + 12 ) + 'px' : '';
			}
		} );
		if ( Math.abs( y - last ) > 4 ) {
			last = y;
		}
	}

	if ( bars.length ) {
		measure();
		window.addEventListener( 'scroll', () => {
			if ( ! ticking ) {
				ticking = true;
				requestAnimationFrame( update );
			}
		}, { passive: true } );
		let wait;
		const again = () => { clearTimeout( wait ); wait = setTimeout( measure, 120 ); };
		window.addEventListener( 'resize', again );
		window.addEventListener( 'load', measure );
		bars.forEach( el => el.addEventListener( 'focusin', () => { el.style.top = ''; } ) );
	}

	/* ---------------- short pages: the footer is at the bottom of the window */
	const ends = $$( '.wbwhf-before,.wbwhf-footer' ).filter( shown );
	function floor() {
		ends[ 0 ].style.marginTop = '';
		const gap = window.innerHeight - ends[ ends.length - 1 ].getBoundingClientRect().bottom - window.scrollY;
		if ( gap > 1 && window.scrollY < 1 ) {
			ends[ 0 ].style.marginTop = gap + 'px';
		}
	}
	if ( ends.length ) {
		floor();
		window.addEventListener( 'load', floor );
		window.addEventListener( 'resize', floor );
	}

	/* ---------------- menus */
	function setOpen( li, on ) {
		li.classList.toggle( 'is-open', on );
		const b = li.querySelector( ':scope > .wbwhf-more, :scope > button' );
		if ( b ) {
			b.setAttribute( 'aria-expanded', on );
		}
		if ( ! on ) {
			$$( '.is-open', li ).forEach( x => setOpen( x, false ) );
		}
	}

	/** Submenus that would leave the screen open to the other side; mega menus get their place and width. */
	function place( li ) {
		const mega = li.querySelector( ':scope > .wbwhf-mega' ), sub = li.querySelector( ':scope > .wbwhf-sub, :scope > .children' );
		const vw = root.clientWidth, box = li.getBoundingClientRect(), menu = li.closest( '.is-h' );
		if ( menu && li.parentElement.classList.contains( 'wbwhf-menu' ) && ! getComputedStyle( menu ).getPropertyValue( '--wbwhf-st' ).trim() ) {
			// Without a distance of the owner, submenus begin at the lower edge of the header's row.
			const edge = li.closest( '.e-parent,.elementor-top-section' );
			li.style.setProperty( '--wbwhf-st', edge ? Math.max( 0, Math.min( 60, edge.getBoundingClientRect().bottom - box.bottom ) ) + 'px' : '0px' );
		}
		if ( mega ) {
			let left = 0, width = vw;
			if ( ! li.classList.contains( 'mega-full' ) ) {
				let row = null;
				for ( let x = li.parentElement; x && ! x.classList.contains( 'wbwhf-in' ); x = x.parentElement ) {
					row = x.matches( '.e-con-inner,.elementor-container' ) ? x : row;
				}
				const r = ( row || li.closest( '.wbwhf-nav' ) ).getBoundingClientRect();
				left = Math.max( 10, r.left );
				width = Math.min( vw - 10, r.right ) - left;
				if ( li.classList.contains( 'mega-half' ) ) {
					const all = left + width;
					width = Math.max( Math.min( width, 320 ), width / 2 );
					left = Math.max( left, Math.min( box.left, all - width ) );
				}
			}
			mega.style.setProperty( '--ml', left - box.left + 'px' );
			mega.style.setProperty( '--mw', width + 'px' );
			mega.style.setProperty( '--mh', Math.max( 200, window.innerHeight - mega.getBoundingClientRect().top - 12 ) + 'px' );
		} else if ( sub ) {
			li.classList.remove( 'is-flip' );
			const r = sub.getBoundingClientRect();
			li.classList.toggle( 'is-flip', r.right > vw - 4 || r.left < 4 );
		}
	}

	function nav( el ) {
		if ( el.wbwhf ) {
			return;
		}
		el.wbwhf = true;
		const limit = +el.dataset.wbwhfNav, box = el.querySelector( '.wbwhf-box' ), tog = el.querySelector( '.wbwhf-tog' );
		const mq = window.matchMedia( '(max-width:' + ( limit || 0 ) + 'px)' );
		const panel = () => el.classList.contains( 'is-panel' ), on = () => el.classList.contains( 'is-on' );

		function show( open, back ) {
			if ( ! tog || open === on() ) {
				return;
			}
			const drop = el.classList.contains( 'p-drop' );
			if ( open ) {
				const t = el.closest( '.wbwhf-t' ), r = ( t ? t.firstElementChild : tog ).getBoundingClientRect();
				el.style.setProperty( '--pt', Math.max( 0, r.bottom ) + 'px' );
			}
			el.classList.toggle( 'is-on', open );
			el.closest( '.wbwhf-t' ) && el.closest( '.wbwhf-t' ).classList.toggle( 'is-front', open );
			tog.setAttribute( 'aria-expanded', open );
			root.classList.toggle( 'wbwhf-lock', open );
			if ( open && ! drop ) {
				setTimeout( () => { const x = el.querySelector( '.wbwhf-x' ); x && x.focus( { preventScroll: true } ); }, 60 );
			} else if ( ! open && back ) {
				tog.focus( { preventScroll: true } );
			}
			if ( ! open ) {
				$$( '.is-open', el ).forEach( li => setOpen( li, false ) );
			}
		}

		function mode() {
			const p = limit > 0 && ( limit > 9000 || mq.matches );
			if ( p !== panel() ) {
				show( false );
				$$( '.is-open', el ).forEach( li => setOpen( li, false ) );
				box.style.transition = 'none'; // No panel that slides away while the window gets smaller.
				el.classList.toggle( 'is-panel', p );
				void box.offsetWidth;
				box.style.transition = '';
			}
		}
		mode();
		el.classList.add( 'is-js' );
		mq.addEventListener ? mq.addEventListener( 'change', mode ) : mq.addListener( mode );

		$$( '.menu-item-has-children, .has-mega, .page_item_has_children', el ).forEach( li => {
			let wait;
			li.addEventListener( 'pointerenter', e => {
				clearTimeout( wait );
				if ( panel() || e.pointerType !== 'mouse' ) {
					return;
				}
				const others = Array.from( li.parentElement.children ).filter( x => x !== li && x.classList.contains( 'is-open' ) );
				// If a submenu is open, wait a moment: the mouse may only cross this item on the way to it.
				wait = setTimeout( () => {
					others.forEach( x => setOpen( x, false ) );
					li.mouse = true;
					setOpen( li, true );
					place( li );
				}, others.length ? 170 : 40 );
			} );
			li.addEventListener( 'pointerleave', e => {
				clearTimeout( wait );
				if ( ! panel() && e.pointerType === 'mouse' ) {
					wait = setTimeout( () => { li.mouse = false; setOpen( li, false ); }, 220 );
				}
			} );
		} );

		el.addEventListener( 'click', e => {
			const more = e.target.closest( '.wbwhf-more' ), a = e.target.closest( 'a' );
			if ( tog && tog.contains( e.target ) ) {
				show( ! on(), true );
				return;
			}
			if ( e.target.closest( '[data-wbwhf-close]' ) ) {
				show( false, true );
				return;
			}
			// An item without its own page only opens its submenu.
			const li = more ? more.parentElement : a && [ '#', null, '' ].includes( a.getAttribute( 'href' ) ) ? a.parentElement : null;
			if ( li && li.querySelector( ':scope > .wbwhf-more' ) ) {
				e.preventDefault();
				if ( li.mouse && e.detail ) {
					return; // The mouse opened it already.
				}
				const open = ! li.classList.contains( 'is-open' );
				if ( ! panel() ) {
					Array.from( li.parentElement.children ).forEach( x => x !== li && setOpen( x, false ) );
				}
				setOpen( li, open );
				if ( open && ! panel() ) {
					place( li );
				}
			} else if ( a && a.hash && panel() ) {
				show( false );
			}
		} );

		el.addEventListener( 'keydown', e => {
			if ( e.key === 'Escape' ) {
				const li = e.target.closest( '.is-open' );
				if ( li && li !== e.target.closest( '.wbwhf-box' ) ) {
					e.stopPropagation();
					setOpen( li, false );
					li.querySelector( ':scope > .wbwhf-more' ).focus();
				} else {
					show( false, true );
				}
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
			if ( ! panel() && e.relatedTarget && ! el.contains( e.relatedTarget ) ) {
				$$( '.is-open', el ).forEach( li => setOpen( li, false ) );
			}
		} );
	}

	/* ---------------- account menu */
	function drop( el ) {
		if ( el.wbwhf ) {
			return;
		}
		el.wbwhf = true;
		const b = el.querySelector( 'button' ), list = el.querySelector( 'ul' );
		const flip = () => { el.classList.remove( 'is-flip' ); el.classList.toggle( 'is-flip', list.getBoundingClientRect().left < 4 ); };
		el.addEventListener( 'mouseenter', () => { el.classList.remove( 'is-shut' ); flip(); } );
		el.addEventListener( 'mouseleave', () => { el.classList.remove( 'is-shut' ); setOpen( el, false ); } );
		b.addEventListener( 'click', () => {
			const open = ! el.classList.contains( 'is-open' );
			setOpen( el, open );
			el.classList.toggle( 'is-shut', ! open );
			flip();
		} );
		el.addEventListener( 'keydown', e => {
			if ( e.key === 'Escape' ) {
				setOpen( el, false );
				el.classList.add( 'is-shut' );
				b.focus();
			}
		} );
		el.addEventListener( 'focusout', e => { e.relatedTarget && ! el.contains( e.relatedTarget ) && setOpen( el, false ); } );
	}

	document.addEventListener( 'click', e => {
		$$( '.wbwhf-nav:not(.is-panel) .is-open, .wbwhf-acc.is-open' ).forEach( x => x.contains( e.target ) || setOpen( x, false ) );
		const drops = $$( '.wbwhf-nav.p-drop.is-on' );
		drops.forEach( x => x.contains( e.target ) || x.querySelector( '.wbwhf-tog' ).click() );
	} );

	/* ---------------- search */
	const plain = html => new DOMParser().parseFromString( html || '', 'text/html' ).body.textContent;

	function money( p ) {
		const unit = p.currency_minor_unit, n = ( parseInt( p.price, 10 ) / Math.pow( 10, unit ) ).toFixed( unit ).split( '.' );
		n[ 0 ] = n[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, p.currency_thousand_separator );
		return plain( p.currency_prefix ) + n.join( plain( p.currency_decimal_separator ) ) + plain( p.currency_suffix );
	}

	function live( form ) {
		if ( form.wbwhf ) {
			return;
		}
		form.wbwhf = true;
		const input = form.querySelector( 'input[type=search]' ), res = form.querySelector( '.wbwhf-res' ), say = form.querySelector( '.wbwhf-sr' );
		const n = form.dataset.wbwhfLive, type = form.dataset.type, shop = type === 'product' && D.store;
		let wait, ctrl, old = '';

		function draw( list ) {
			res.textContent = '';
			list.forEach( x => {
				const a = document.createElement( 'a' ), text = document.createElement( 'span' ), b = document.createElement( 'b' );
				a.href = shop ? x.permalink : x.url;
				if ( shop && x.images && x.images[ 0 ] ) {
					const i = new Image();
					i.src = x.images[ 0 ].thumbnail;
					i.alt = '';
					a.append( i );
				}
				b.textContent = plain( shop ? x.name : x.title );
				text.append( b );
				if ( shop && x.prices && x.prices.price !== '' ) {
					const s = document.createElement( 'small' );
					s.textContent = money( x.prices );
					text.append( s );
				}
				a.append( text );
				res.append( a );
			} );
			if ( list.length ) {
				const a = document.createElement( 'a' ), q = new URLSearchParams( new FormData( form ) );
				a.className = 'is-all';
				a.href = form.action + ( form.action.includes( '?' ) ? '&' : '?' ) + q;
				a.textContent = D.all;
				res.append( a );
			} else {
				const p = document.createElement( 'p' );
				p.textContent = D.none;
				res.append( p );
			}
			say.textContent = list.length ? D.found.replace( '%d', list.length ) : D.none;
			res.hidden = false;
		}

		function ask() {
			const q = input.value.trim();
			if ( q === old ) {
				return;
			}
			old = q;
			ctrl && ctrl.abort();
			if ( q.length < 2 ) {
				res.hidden = true;
				return;
			}
			ctrl = new AbortController();
			const url = new URL( shop ? D.store + 'products' : D.search, location.href );
			url.searchParams.set( 'search', q );
			url.searchParams.set( 'per_page', n );
			if ( ! shop ) {
				url.searchParams.set( 'type', 'post' );
				type && url.searchParams.set( 'subtype', type );
			}
			fetch( url, { signal: ctrl.signal } ).then( r => r.ok ? r.json() : Promise.reject() ).then( draw ).catch( e => { if ( ! e || e.name !== 'AbortError' ) { res.hidden = true; } } );
		}

		input.addEventListener( 'input', () => { clearTimeout( wait ); wait = setTimeout( ask, 220 ); } );
		input.addEventListener( 'focus', () => { if ( res.children.length && input.value.trim() === old && old.length > 1 ) { res.hidden = false; } } );
		form.addEventListener( 'focusout', e => { if ( e.relatedTarget && ! form.contains( e.relatedTarget ) ) { res.hidden = true; } } );
		document.addEventListener( 'click', e => { form.contains( e.target ) || ( res.hidden = true ); } );
		form.addEventListener( 'keydown', e => {
			const links = $$( 'a', res ), i = links.indexOf( document.activeElement );
			if ( e.key === 'Escape' && ! res.hidden ) {
				e.preventDefault();
				input.focus();
				res.hidden = true;
			} else if ( ! res.hidden && links.length && ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) ) {
				e.preventDefault();
				const to = i + ( e.key === 'ArrowDown' ? 1 : -1 );
				( to < 0 || i < 0 && e.key === 'ArrowUp' ? input : links[ Math.min( to, links.length - 1 ) ] ).focus();
			}
		} );
	}

	function dialog( b ) {
		if ( b.wbwhf ) {
			return;
		}
		b.wbwhf = true;
		const d = document.getElementById( b.dataset.wbwhfDialog );
		if ( ! d || ! d.showModal ) {
			return;
		}
		b.addEventListener( 'click', () => { d.showModal(); d.querySelector( 'input[type=search]' ).focus(); } );
		d.addEventListener( 'keydown', e => {
			if ( e.key === 'Escape' && ! e.defaultPrevented ) { // Browsers only empty the field at first.
				e.preventDefault();
				d.close();
			}
		} );
		d.addEventListener( 'click', e => { ( e.target === d && e.clientY > d.getBoundingClientRect().bottom || e.target.closest( '[data-wbwhf-shut]' ) ) && d.close(); } );
	}

	/* ---------------- cart */
	let carts = 0;
	function cart() {
		const all = $$( '[data-wbwhf-cart]' );
		if ( ! all.length || ! D.store ) {
			return;
		}
		const now = ++carts;
		fetch( D.store + 'cart', { credentials: 'same-origin', cache: 'no-store' } ).then( r => r.ok ? r.json() : Promise.reject() ).then( c => {
			if ( now !== carts ) {
				return;
			}
			const t = c.totals, tax = document.body.classList.contains( 'wbwhf-tax' );
			all.forEach( a => {
				a.dataset.name = a.dataset.name || a.getAttribute( 'aria-label' ) || '';
				a.dataset.name && a.setAttribute( 'aria-label', a.dataset.name + ': ' + c.items_count );
				const n = a.querySelector( '.wbwhf-n' ), s = a.querySelector( '.wbwhf-sum' );
				if ( n ) {
					n.textContent = c.items_count;
					n.dataset.n = c.items_count;
				}
				if ( s ) {
					s.textContent = money( Object.assign( {}, t, { price: String( ( +t.total_items ) + ( tax ? +t.total_items_tax : 0 ) ) } ) );
				}
			} );
		} ).catch( () => {} );
	}
	if ( document.querySelector( '[data-wbwhf-cart]' ) ) {
		// Pages from a cache can hold an old number.
		if ( /woocommerce_items_in_cart=/.test( document.cookie ) || document.querySelector( '.wbwhf-n:not([data-n="0"])' ) ) {
			cart();
		}
		let wait;
		const soon = () => { clearTimeout( wait ); wait = setTimeout( cart, 150 ); };
		[ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart', 'wc-blocks_store_sync_required' ].forEach( e => document.body.addEventListener( e, soon ) );
		window.addEventListener( 'pageshow', e => { e.persisted && cart(); } );
		window.addEventListener( 'load', () => {
			if ( window.jQuery ) {
				window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals updated_wc_div wc_fragments_refreshed', soon );
			}
			if ( window.wp && window.wp.data && window.wp.data.select( 'wc/store/cart' ) ) {
				let n = null;
				window.wp.data.subscribe( () => {
					const c = window.wp.data.select( 'wc/store/cart' ).getCartData(), k = c ? c.itemsCount + '|' + c.totals.total_items : n;
					if ( n !== null && k !== n ) {
						soon();
					}
					n = k;
				} );
			}
		} );
	}

	/* ---------------- start, also after a change in the Elementor editor */
	function start( el ) {
		$$( '[data-wbwhf-nav]', el ).forEach( nav );
		$$( '[data-wbwhf-drop]', el ).forEach( drop );
		$$( '[data-wbwhf-live]', el ).forEach( live );
		$$( '[data-wbwhf-dialog]', el ).forEach( dialog );
	}
	start();
	const hook = () => window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', s => start( s[ 0 ] ) );
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		hook();
	} else {
		window.addEventListener( 'elementor/frontend/init', hook );
	}
}() );
