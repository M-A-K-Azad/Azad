/* WBW Quick View: opens products in a popup. Variations stay in the hands of WooCommerce's own script. */
(function ($) {
	'use strict';
	var S = window.WBWQV, T = S.t, root, box, scroll, wait, msg, bar, opener, list = [], now = 0, token = 0, cache = {}, busy = false, pushed = false, closing = 0, shown = false, watcher, restY;
	var phone = window.matchMedia('(max-width: 767px)'), still = window.matchMedia('(prefers-reduced-motion: reduce)');

	function one(sel, from) { return (from || document).querySelector(sel); }
	function all(sel, from) { return Array.prototype.slice.call((from || document).querySelectorAll(sel)); }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function icon(d) { var s = el('span'); s.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + d + '"/></svg>'; return s.firstChild; }
	function say(name, detail) { $(document.body).trigger(name, detail); }

	/* ---------------------------------------------------------------- buttons on pictures */

	function inside(a, b) { return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top; }
	/* Themes build their cards differently, so the button is laid over the picture where it really is. */
	function place(over) {
		var card = over.closest('.wbwqv-pic, li.product, .wc-block-grid__product, .product') || over.parentNode, base = over.offsetParent;
		var img = all('img', card).filter(function (i) { return !over.contains(i) && i.offsetWidth > 40; })[0];
		if (!img || !base) { return; }
		var a = img.getBoundingClientRect(), b = base.getBoundingClientRect(), s = over.style, btn = one('.wbwqv-btn', over);
		s.left = (a.left - b.left - base.clientLeft) + 'px'; s.top = (a.top - b.top - base.clientTop) + 'px'; s.width = a.width + 'px'; s.height = a.height + 'px';
		btn.style.marginTop = '';
		if (/wbwqv-p-(left|right)/.test(over.className)) {
			/* Below a sale badge or a heart in the same corner. */
			var r = btn.getBoundingClientRect(), down = 0;
			all('.onsale, .wc-block-components-product-sale-badge, .wbwwl-btn, .ast-on-card-button', card.closest('li') || card).forEach(function (o) {
				var q = o.getBoundingClientRect();
				if (q.width && inside(r, q)) { down = Math.max(down, q.bottom - r.top + 8); }
			});
			if (down) { btn.style.marginTop = down + 'px'; }
		}
		over.classList.add('is-set');
		if (!over.wbwqvSeen && window.ResizeObserver) { over.wbwqvSeen = new ResizeObserver(function () { place(over); }); over.wbwqvSeen.observe(img); over.wbwqvSeen.observe(base); }
	}
	function refresh() { all('.wbwqv-over').forEach(place); }

	/* ---------------------------------------------------------------- loading */

	function load(id) {
		if (!cache[id]) {
			cache[id] = fetch(S.url + (S.url.indexOf('?') < 0 ? '?' : '&') + 'wbwqv=' + id, { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) { throw new Error(r.status); }
				return r.json();
			}).then(function (d) {
				if (!d.ok) { throw new Error('gone'); }
				return d;
			});
			cache[id].catch(function () { delete cache[id]; });
		}
		return cache[id];
	}

	function build() {
		var holder = el('div');
		holder.innerHTML = S.shell;
		root = holder.firstElementChild;
		root.hidden = true;
		document.body.appendChild(root);
		box = one('.wbwqv-box', root); scroll = one('.wbwqv-scroll', root); wait = one('.wbwqv-wait', root); msg = one('.wbwqv-msg', root); bar = one('.wbwqv-bar', root);
		root.addEventListener('click', onClick);
		root.addEventListener('click', onBuy, true);
		root.addEventListener('submit', onSubmit, true);
		root.addEventListener('keydown', onTabs);
		one('button', bar).addEventListener('click', function () {
			var b = buyButton();
			if (!b) { return; }
			if (b.classList.contains('disabled') || b.disabled || one('.wbwqv-cart[data-type=grouped]', scroll)) { one('.wbwqv-cart', scroll).scrollIntoView({ behavior: still.matches ? 'auto' : 'smooth', block: 'center' }); } else { b.click(); }
		});
		swipe();
		scroll.addEventListener('scroll', beside, { passive: true });
		scroll.addEventListener('load', beside, true);
		window.addEventListener('resize', beside);
	}

	function mode() { if (root) { root.classList.toggle('is-phone', phone.matches); } }

	function open(id, from) {
		if (!root) { build(); }
		mode();
		clearTimeout(closing);
		if (!shown) {
			opener = from || document.activeElement;
			var gap = window.innerWidth - document.documentElement.clientWidth;
			document.documentElement.classList.add('wbwqv-lock');
			if (gap > 0) { document.body.style.paddingRight = gap + 'px'; }
			root.hidden = false;
			void root.offsetWidth;
			root.classList.add('is-in');
			shown = true;
			if (phone.matches && S.mBack && !pushed) { pushed = true; history.pushState({ wbwqv: 1 }, ''); }
		}
		show(id);
		root.focus({ preventScroll: true });
	}

	function show(id) {
		var mine = ++token;
		now = id;
		note();
		bar.hidden = true;
		scroll.classList.add('is-old');
		if (!scroll.firstChild) { wait.hidden = false; }
		var slow = setTimeout(function () { if (mine === token) { wait.hidden = false; } }, 180);
		arrows();
		load(id).then(function (d) {
			clearTimeout(slow);
			if (mine !== token || !shown) { return; }
			fill(d);
		}, function () {
			clearTimeout(slow);
			if (mine !== token || !shown) { return; }
			wait.hidden = true;
			var p = el('div', 'wbwqv-error'), again = el('button', 'button', T.retry), src = one('[data-wbwqv="' + id + '"]'), a;
			p.appendChild(el('p', '', T.error));
			again.type = 'button';
			again.addEventListener('click', function () { show(id); });
			p.appendChild(again);
			if (src && src.href) { a = el('a', '', T.open); a.href = src.href; p.appendChild(a); }
			scroll.replaceChildren(p);
			scroll.classList.remove('is-old');
		});
	}

	function fill(d) {
		stop();
		wait.hidden = true;
		$(scroll).html(d.html); /* runs the scripts of add-ons, as on a page */
		scroll.classList.remove('is-old');
		scroll.scrollTop = 0;
		root.setAttribute('aria-label', d.name);
		gallery();
		steppers();
		if (S.preload && list.length > 1) {
			var i = list.indexOf(now);
			if (i > -1) { load(list[(i + 1) % list.length]).catch(function () {}); }
		}
		var $forms = $(scroll).find('.variations_form');
		$forms.on('found_variation', function (e, v) { stockLine(!!(v && v.availability_html)); }).on('reset_data', function () { stockLine(false); });
		$forms.each(function () { $(this).wc_variation_form(); });
		watch();
		beside();
		if (window.wbwwlRefresh && one('.wbwwl-btn', scroll)) { window.wbwwlRefresh(); }
		if (window.wbwswRefresh) { window.wbwswRefresh(); }
		say('wbwqv_opened', [scroll, d.id]);
		document.dispatchEvent(new CustomEvent('wbwqv:open', { detail: { id: d.id, element: scroll } }));
	}

	/* On phones the arrows stay beside the picture and go away with it. */
	function beside() {
		var pic = one('.wbwqv-stage', scroll), on = phone.matches && pic && pic.offsetHeight;
		all('.wbwqv-nav', root).forEach(function (n) {
			n.style.top = on ? box.offsetTop + pic.offsetTop + pic.offsetHeight / 2 - 18 + 'px' : '';
			n.style.bottom = on ? 'auto' : '';
			n.classList.toggle('is-away', !!on && scroll.scrollTop > pic.offsetHeight / 2);
		});
	}

	/* The chosen variation has its own stock text. */
	function stockLine(off) { var l = one('.wbwqv-stock', scroll); if (l) { l.hidden = off; } }

	function stop() {
		if (watcher) { watcher.disconnect(); watcher = null; }
	}

	function close(keep) {
		if (!shown) { return; }
		shown = false;
		token++;
		stop();
		root.classList.remove('is-in');
		document.documentElement.classList.remove('wbwqv-lock');
		document.body.style.paddingRight = '';
		closing = setTimeout(function () { root.hidden = true; scroll.replaceChildren(); note(); bar.hidden = true; }, still.matches ? 0 : S.speed);
		if (opener && opener.focus && document.contains(opener)) { opener.focus({ preventScroll: true }); }
		if (pushed && !keep) { pushed = false; history.back(); }
		pushed = false;
		say('wbwqv_closed');
	}
	window.addEventListener('popstate', function () { if (shown && pushed) { pushed = false; close(); } });

	/* ---------------------------------------------------------------- next and previous */

	function collect() {
		list = [];
		all('.wbwqv-btn[data-wbwqv]').forEach(function (b) {
			var id = +b.getAttribute('data-wbwqv');
			if (id && list.indexOf(id) < 0 && !b.closest('.wbwqv-root')) { list.push(id); }
		});
	}
	function arrows() {
		var i = list.indexOf(now), on = S.nav && list.length > 1;
		all('.wbwqv-nav', root).forEach(function (b) {
			b.hidden = !on;
			var next = b.getAttribute('data-do') === 'next', at = i < 0 ? 0 : (i + (next ? 1 : -1) + list.length) % list.length;
			b.title = T.of.replace('%1$d', at + 1).replace('%2$d', list.length);
		});
	}
	function go(step) {
		if (!S.nav || list.length < 2 || busy) { return; }
		var i = list.indexOf(now);
		show(i < 0 ? list[0] : list[(i + step + list.length) % list.length]);
	}

	/* ---------------------------------------------------------------- pictures */

	function gallery() {
		var gal = one('.wbwqv-gal', scroll);
		if (!gal) { return; }
		var own = JSON.parse(gal.getAttribute('data-pics')), pics = own, at = 0, stage = one('.wbwqv-stage', gal), img = one('.wbwqv-img', gal), thumbs = null, zoomed = false;

		function paint(n) {
			var p = pics[(n + pics.length) % pics.length];
			at = (n + pics.length) % pics.length;
			zoom(false);
			img.srcset = p.srcset || '';
			if (!p.srcset) { img.removeAttribute('srcset'); }
			/* keeps the space free while the picture loads */
			if (p.w && p.h) { img.width = p.w; img.height = p.h; } else { img.removeAttribute('width'); img.removeAttribute('height'); }
			img.src = p.src;
			img.alt = p.alt || '';
			if (thumbs) { all('button', thumbs).forEach(function (b, i) { if (i === at) { b.setAttribute('aria-current', 'true'); if (thumbs.scrollTo) { thumbs.scrollTo({ left: b.offsetLeft - thumbs.clientWidth / 2 + 30, top: b.offsetTop - thumbs.clientHeight / 2 + 30 }); } } else { b.removeAttribute('aria-current'); } }); }
		}
		function set(next) {
			pics = next;
			all('.wbwqv-thumbs, .wbwqv-ar', gal).forEach(function (e) { e.remove(); });
			thumbs = null;
			gal.classList.toggle('has-more', pics.length > 1);
			if (pics.length > 1) {
				[['prev', T.prevPic, 'M15 5l-7 7 7 7', -1], ['next', T.nextPic, 'M9 5l7 7-7 7', 1]].forEach(function (a) {
					var b = el('button', 'wbwqv-ar wbwqv-ar-' + a[0]);
					b.type = 'button'; b.setAttribute('aria-label', a[1]); b.appendChild(icon(a[2]));
					b.addEventListener('click', function (e) { e.stopPropagation(); paint(at + a[3]); });
					stage.appendChild(b);
				});
				if (!root.classList.contains('wbwqv-th-none')) {
					thumbs = el('div', 'wbwqv-thumbs');
					pics.forEach(function (p, i) {
						var b = el('button'), t = el('img');
						b.type = 'button'; b.setAttribute('aria-label', T.pic.replace('%d', i + 1));
						t.src = p.thumb || p.src; t.alt = '';
						b.appendChild(t);
						b.addEventListener('click', function () { paint(i); });
						thumbs.appendChild(b);
					});
					gal.appendChild(thumbs);
				}
			}
			paint(0);
		}

		function move(e) {
			var r = stage.getBoundingClientRect();
			img.style.transformOrigin = Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)) + '% ' + Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)) + '%';
		}
		function zoom(on, e) {
			var full = pics[at].full;
			if (on && !full) { return; }
			zoomed = on;
			stage.classList.toggle('is-zoom', on);
			if (on) {
				move(e);
				if (img.getAttribute('src') !== full) { var pre = new Image(), n = at; pre.onload = function () { if (zoomed && at === n) { img.removeAttribute('srcset'); img.src = full; } }; pre.src = full; }
			} else { img.style.transformOrigin = ''; }
		}
		if (S.zoom !== 'none') {
			stage.classList.add('can-zoom');
			stage.addEventListener('pointermove', function (e) {
				if (zoomed) { move(e); } else if (S.zoom === 'hover' && e.pointerType === 'mouse' && !e.target.closest('button')) { zoom(true, e); }
			});
			stage.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') { zoom(false); } });
			stage.addEventListener('click', function (e) { if (!e.target.closest('button') && !stage.wbwqvSwiped && (S.zoom === 'click' || e.pointerType === 'touch')) { zoom(!zoomed, e); } stage.wbwqvSwiped = false; });
		}
		stage.wbwqvStep = function (n) { if (!zoomed && pics.length > 1) { stage.wbwqvSwiped = true; paint(at + n); } };
		stage.wbwqvZoomed = function () { return zoomed; };

		/* A variation can bring one picture, or several (WooCommerce, or WBW Variation Swatches). */
		function fromHtml(html) {
			return all('.woocommerce-product-gallery__image', new DOMParser().parseFromString(html, 'text/html')).map(function (d) {
				var i = one('img', d), a = one('a', d), get = function (n) { return (i && i.getAttribute(n)) || ''; };
				return { src: get('src'), srcset: get('srcset'), full: get('data-large_image') || (a ? a.getAttribute('href') : ''), thumb: d.getAttribute('data-thumb') || '', alt: get('alt'), w: +get('width') || 0, h: +get('height') || 0 };
			}).filter(function (p) { return p.src; });
		}
		function variation(v) {
			var html = v && (v.gallery_images_html || v.wbwsw_gallery), many = html ? fromHtml(html) : [], i = v && v.image, k;
			if (many.length > 1) { set(many); return; }
			if (pics !== own) { set(own); }
			if (!i || !i.src) { paint(0); return; }
			for (k = 0; k < own.length; k++) { if (own[k].full === i.full_src || own[k].src === i.src) { paint(k); return; } }
			set([{ src: i.src, srcset: i.srcset || '', full: i.full_src || '', thumb: i.gallery_thumbnail_src || i.thumb_src || '', alt: i.alt || '', w: +i.src_w || 0, h: +i.src_h || 0 }].concat(own));
		}
		$(scroll).find('.variations_form').on('found_variation', function (e, v) { variation(v); }).on('reset_image', function () { if (pics !== own) { set(own); } });
		set(own);
	}

	/* ---------------------------------------------------------------- quantity */

	function steppers() {
		all('.quantity', scroll).forEach(function (q) {
			var input = one('input.qty', q);
			if (!input || input.type === 'hidden' || q.querySelector('button, a, .plus, .minus') || (q.parentNode.classList && q.parentNode.classList.contains('buttons_added'))) { return; }
			q.classList.add('wbwqv-q');
			[[T.less, '−', -1], [T.more, '+', 1]].forEach(function (a) {
				var b = el('button', 'wbwqv-s', a[1]);
				b.type = 'button'; b.setAttribute('aria-label', a[0]);
				b.addEventListener('click', function () {
					var step = parseFloat(input.step) || 1, min = input.min === '' ? 0 : parseFloat(input.min), max = input.max === '' ? Infinity : parseFloat(input.max);
					var v = Math.min(max, Math.max(min, (parseFloat(input.value) || 0) + a[2] * step));
					input.value = +v.toFixed(6);
					$(input).trigger('change');
				});
				if (a[2] < 0) { q.insertBefore(b, input); } else { q.appendChild(b); }
			});
		});
	}

	/* ---------------------------------------------------------------- cart */

	function buyButton() { return one('.wbwqv-cart form.cart .single_add_to_cart_button', scroll); }

	function note(text, bad, links) {
		msg.replaceChildren();
		msg.hidden = !text;
		msg.classList.toggle('is-bad', !!bad);
		if (!text) { return; }
		msg.appendChild(el('span', '', text));
		(links || []).forEach(function (l) { var a = el('a', '', l[0]); a.href = l[1]; msg.appendChild(a); });
	}

	function mine(form) {
		return S.cartAjax && form && form.classList.contains('cart') && (form.getAttribute('method') || '').toLowerCase() === 'post' && one('.wbwqv-cart', scroll).getAttribute('data-type') !== 'external';
	}
	/* Before the scripts of themes and other plugins, so that a product is never added twice. */
	function onBuy(e) {
		var b = e.target.closest('.single_add_to_cart_button'), form = b && b.closest('form');
		if (!b || !mine(form)) { return; }
		if (b.classList.contains('disabled')) { return; } /* WooCommerce says what is missing */
		if (form.checkValidity && !form.checkValidity()) { return; } /* the browser says what is missing */
		e.preventDefault();
		e.stopImmediatePropagation();
		buy(form, b);
	}
	function onSubmit(e) {
		if (!mine(e.target)) { return; }
		e.preventDefault();
		e.stopImmediatePropagation();
		var b = one('.single_add_to_cart_button', e.target);
		if (b && !b.classList.contains('disabled')) { buy(e.target, b); }
	}
	function buy(form, button) {
		if (busy) { return; }
		busy = true;
		var data = new FormData(form), id = data.get('add-to-cart') || (button.name === 'add-to-cart' ? button.value : now), $b = $(button), mineNow = now;
		data.delete('add-to-cart');
		data.set('wbwqv_add', id);
		note();
		$b.addClass('loading').attr('aria-busy', 'true');
		one('button', bar).classList.add('loading');
		fetch(S.cartAjax, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			if (!r.ok) { if (mineNow === now) { note(r.message || T.failed, true); } return; }
			if (S.after === 'cart' || S.after === 'checkout') { window.location.href = S[S.after]; return; }
			if (!window.wc_add_to_cart_params) {
				/* Without WooCommerce's list script nobody else refreshes the small cart. */
				$.each(r.fragments || {}, function (key, html) { $(key).replaceWith(html); });
				document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true, detail: { preserveCartData: false } }));
			}
			say('added_to_cart', [r.fragments, r.cart_hash, $b]);
			if (S.after === 'close') { close(); return; }
			if (shown) { note(r.message ? T.added + ' ' + r.message : T.added, false, [[T.cart, S.cart], [T.checkout, S.checkout]]); }
		}).catch(function () { note(T.failed, true); }).then(function () {
			busy = false;
			$b.removeClass('loading').removeAttr('aria-busy');
			one('button', bar).classList.remove('loading');
		});
	}

	/* On phones the button stays in view while the real one is further down or up. */
	function watch() {
		var b = buyButton(), price = one('.wbwqv-price', scroll), form = b && b.closest('form'), first = price ? price.innerHTML : '', text = one('span', bar), go = one('button', bar);
		if (!b || !S.mBar || !phone.matches || !window.IntersectionObserver) { return; }
		function paint() {
			var off = b.classList.contains('disabled') || b.disabled;
			go.textContent = off || one('.wbwqv-cart[data-type=grouped]', scroll) ? T.options : b.textContent.trim();
		}
		text.innerHTML = first;
		paint();
		$(form).on('found_variation', function (e, v) { text.innerHTML = v.price_html || first; setTimeout(paint, 0); }).on('reset_data hide_variation show_variation', function () { setTimeout(paint, 0); });
		$(form).on('reset_data', function () { text.innerHTML = first; });
		watcher = new IntersectionObserver(function (l) { bar.hidden = l[l.length - 1].intersectionRatio > 0.9 || !shown; }, { root: scroll, threshold: [0, 0.9, 0.95] });
		watcher.observe(b);
	}

	/* ---------------------------------------------------------------- clicks, keys, fingers */

	function onClick(e) {
		var a = e.target.closest('[data-do]'), t = e.target.closest('[role=tab]'), m = e.target.closest('a[data-more]');
		if (a) {
			switch (a.getAttribute('data-do')) {
				case 'close': close(); break;
				case 'next': go(1); break;
				case 'prev': go(-1); break;
			}
		} else if (t) { tab(t); } else if (m && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
			e.preventDefault();
			show(+m.getAttribute('data-wbwqv'));
			root.focus({ preventScroll: true });
		}
	}
	function tab(t) {
		all('[role=tab]', t.parentNode).forEach(function (o) {
			var on = o === t;
			o.setAttribute('aria-selected', on ? 'true' : 'false');
			o.tabIndex = on ? 0 : -1;
			one('#' + o.getAttribute('aria-controls'), scroll).hidden = !on;
		});
	}
	function onTabs(e) {
		var t = e.target.closest('[role=tab]'), l, n;
		if (!t || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) { return; }
		e.preventDefault(); e.stopPropagation();
		l = all('[role=tab]', t.parentNode);
		n = l[(l.indexOf(t) + (e.key === 'ArrowRight' ? 1 : -1) + l.length) % l.length];
		tab(n); n.focus();
	}
	document.addEventListener('keydown', function (e) {
		if (!shown || e.defaultPrevented || one('dialog[open]')) { return; }
		if (e.key === 'Escape') { close(); return; }
		if (e.key === 'Tab') {
			var l = all('a[href], button, input, select, textarea, [tabindex="0"]', root).filter(function (x) { return !x.disabled && x.tabIndex > -1 && x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden'; });
			var f = l[0], z = l[l.length - 1], a = document.activeElement;
			if (!l.length) { e.preventDefault(); return; }
			if (!root.contains(a)) { if (a === document.body) { e.preventDefault(); f.focus(); } } else if (e.shiftKey && (a === f || a === root)) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && a === z) { e.preventDefault(); f.focus(); }
			return;
		}
		if ((e.key === 'ArrowRight' || e.key === 'ArrowLeft') && !e.altKey && !e.ctrlKey && !e.metaKey && !e.target.closest('input, select, textarea, [role=radio], [role=tab], [contenteditable]')) {
			var step = e.key === 'ArrowRight' ? 1 : -1;
			go(getComputedStyle(root).direction === 'rtl' ? -step : step);
		}
	});

	function swipe() {
		var x, y, on;
		root.addEventListener('touchstart', function (e) { on = e.touches.length === 1 && !e.target.closest('input, select, .wbwqv-thumbs, .wbwqv-tablist, .wbwqv-more ul'); if (on) { x = e.touches[0].clientX; y = e.touches[0].clientY; } }, { passive: true });
		root.addEventListener('touchend', function (e) {
			if (!on) { return; }
			on = false;
			var dx = e.changedTouches[0].clientX - x, dy = e.changedTouches[0].clientY - y, stage = e.target.closest('.wbwqv-stage'), step = dx < 0 ? 1 : -1;
			if (stage && stage.wbwqvZoomed && stage.wbwqvZoomed()) { return; }
			if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy) * 1.8) { return; }
			if (getComputedStyle(root).direction === 'rtl') { step = -step; }
			if (stage && one('.has-more', scroll)) { stage.wbwqvStep(step); } else if (S.mSwipe) { go(step); }
		}, { passive: true });
	}

	function wanted(target) {
		var b = target.closest('.wbwqv-btn[data-wbwqv]'), a, card;
		if (b) { return b; }
		a = target.closest('a[href*="#wbwqv-"]');
		if (a && /#wbwqv-\d+$/.test(a.href)) { return a; }
		if (S.picClick && target.closest('img, .wbwqv-pic, .wbwqv-over') && (a = target.closest('a, .wbwqv-over')) && !target.closest('.wbwqv-root')) {
			card = a.closest('.wbwqv-pic, li.product, .wc-block-grid__product');
			return card && one('.wbwqv-btn[data-wbwqv]', card);
		}
		return null;
	}
	function idOf(b) { return +(b.getAttribute('data-wbwqv') || (/#wbwqv-(\d+)$/.exec(b.href) || [])[1] || 0); }

	document.addEventListener('click', function (e) {
		if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !e.target.closest) { return; }
		var b = wanted(e.target), id = b && idOf(b);
		if (!id) { return; }
		if (phone.matches && S.mButton !== 'popup' && b.classList.contains('wbwqv-btn')) {
			if (e.target.closest('.wbwqv-btn')) { e.stopImmediatePropagation(); } /* the link itself opens the page */
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		collect();
		open(id, b);
	}, true);
	document.addEventListener('keydown', function (e) {
		if (e.key === ' ' && e.target.classList && e.target.classList.contains('wbwqv-btn')) { e.preventDefault(); e.target.click(); }
	});
	if (S.preload) {
		document.addEventListener('mouseover', function (e) {
			var b = e.target.closest && e.target.closest('.wbwqv-btn[data-wbwqv]');
			clearTimeout(restY);
			if (b && idOf(b)) { restY = setTimeout(function () { load(idOf(b)).catch(function () {}); }, 120); }
		});
	}
	phone.addEventListener('change', mode);

	/* Lists that change later: filters, endless scrolling, blocks. */
	var due;
	function later() { clearTimeout(due); due = setTimeout(refresh, 60); }
	function start() {
		refresh();
		window.addEventListener('load', refresh);
		window.addEventListener('resize', later);
		if (window.MutationObserver) {
			new MutationObserver(function (l) {
				if (l.some(function (m) { return Array.prototype.some.call(m.addedNodes, function (n) { return n.nodeType === 1 && !(root && root.contains(n)) && (n.matches('.wbwqv-over') || n.querySelector('.wbwqv-over')); }); })) { later(); }
			}).observe(document.body, { childList: true, subtree: true });
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	/* Prices and stock can change after a purchase or in a page kept by the browser. */
	$(document.body).on('added_to_cart removed_from_cart', function () { cache = {}; });

	window.wbwqvRefresh = refresh;
	window.wbwqvOpen = function (id) { collect(); open(+id); };
	window.wbwqvClose = function () { close(); };
})(jQuery);
