/* WBW WooCommerce Widgets */
(function ($) {
	'use strict';
	var D = window.wbwewData, T = D.t, calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches, rtl = document.documentElement.dir === 'rtl' || document.body.classList.contains('rtl');
	function all(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text) { e.textContent = text; } return e; }
	function icon(n) {
		var p = { pause: 'M8 5v14M16 5v14', play: 'M8 5l11 7-11 7z', prev: 'M15 5l-7 7 7 7', next: 'M9 5l7 7-7 7', close: 'M5.5 5.5l13 13M18.5 5.5l-13 13' }[n];
		return '<svg class="wbwew-i" viewBox="0 0 24 24" aria-hidden="true"><path d="' + p + '"/></svg>';
	}
	function url(name) { return D.ajax.toString().replace('%%endpoint%%', name); }
	function money(n) {
		var m = D.money, s = Math.abs(n).toFixed(m[2]).split('.');
		s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, m[4]);
		return m[1].replace('%1$s', m[0]).replace('%2$s', s.join(m[3]));
	}
	function once(e, k) { k = 'wbwew' + k; if (e[k]) { return false; } e[k] = true; return true; }

	/* carousel */
	function swipe(box) {
		var track = box.querySelector('.wbwew-items'), o = JSON.parse(box.dataset.swipe), dots, timer, stopped = false, prev = box.querySelector('.is-prev'), next = box.querySelector('.is-next');
		if (!track) { return; }
		function pos() { return Math.abs(track.scrollLeft); }
		function max() { return track.scrollWidth - track.clientWidth; }
		function one() { var c = track.children, w = track.clientWidth; for (var i = 1; i < c.length; i++) { var d = Math.abs(c[i].offsetLeft - c[0].offsetLeft); if (d > 4) { return d; } } return w; }
		function step() { return o.step === 'one' ? one() : Math.max(1, Math.floor((track.clientWidth + 2) / one())) * one(); }
		function pages() { return max() < 4 ? 1 : Math.ceil((max() - 4) / step()) + 1; }
		function now() { return pos() >= max() - 4 ? pages() - 1 : Math.round(pos() / step()); }
		function go(x) { track.scrollTo({ left: (rtl ? -1 : 1) * Math.max(0, Math.min(max(), x)), behavior: calm ? 'auto' : 'smooth' }); }
		function move(d) {
			if (d > 0 && pos() >= max() - 4) { return o.loop ? go(0) : null; }
			if (d < 0 && pos() < 4) { return o.loop ? go(max()) : null; }
			go(d > 0 ? (Math.floor((pos() + 4) / step()) + 1) * step() : (Math.ceil((pos() - 4) / step()) - 1) * step());
		}
		function paint() {
			var n = pages(), i = now();
			box.classList.toggle('is-short', n < 2);
			if (dots) {
				var b = all('[data-i]', dots);
				if (b.length !== n) {
					b.forEach(function (x) { x.remove(); });
					for (var k = 0; k < n && n > 1; k++) { var x = el('button'); x.type = 'button'; x.dataset.i = k; x.setAttribute('aria-label', T.slide.replace('%d', k + 1)); dots.appendChild(x); }
					b = all('[data-i]', dots);
				}
				b.forEach(function (x, k) { if (k === i) { x.setAttribute('aria-current', 'true'); } else { x.removeAttribute('aria-current'); } });
			}
			if (!o.loop && prev) { prev.disabled = pos() < 4; next.disabled = pos() >= max() - 4; }
		}
		if (o.dots) {
			dots = el('div', 'wbwew-dots');
			box.appendChild(dots);
			dots.addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) { go(b.dataset.i * step()); } });
		}
		if (prev) { prev.addEventListener('click', function () { move(-1); }); next.addEventListener('click', function () { move(1); }); }
		track.addEventListener('scroll', function () { requestAnimationFrame(paint); }, { passive: true });
		new ResizeObserver(paint).observe(track);
		paint();
		if (o.auto > 0 && !calm) {
			var hold = false, seen = false, b = el('button', 'is-play');
			b.type = 'button';
			b.innerHTML = icon('pause');
			b.setAttribute('aria-label', T.pause);
			b.addEventListener('click', function () { stopped = !stopped; b.innerHTML = icon(stopped ? 'play' : 'pause'); b.setAttribute('aria-label', stopped ? T.play : T.pause); });
			if (!dots) { dots = el('div', 'wbwew-dots'); box.appendChild(dots); }
			dots.insertBefore(b, dots.firstChild);
			['mouseenter', 'focusin', 'touchstart'].forEach(function (n) { box.addEventListener(n, function () { hold = true; }, { passive: true }); });
			['mouseleave', 'focusout'].forEach(function (n) { box.addEventListener(n, function () { hold = false; }); });
			box.addEventListener('touchend', function () { setTimeout(function () { hold = false; }, 4000); }, { passive: true });
			new IntersectionObserver(function (x) { seen = x[0].isIntersecting; }).observe(box);
			timer = setInterval(function () { if (!box.isConnected) { clearInterval(timer); } else if (!hold && !stopped && seen && !document.hidden) { move(1); } }, Math.max(1, o.auto) * 1000);
		}
	}

	/* masonry: how many small rows each card needs */
	function masonry(ul) {
		function fit() {
			var gap = parseFloat(getComputedStyle(ul).columnGap) || 0;
			ul.classList.add('is-on');
			all(':scope > li', ul).forEach(function (li) { li.style.gridRowEnd = 'span ' + Math.ceil((li.offsetHeight + gap) / 2); });
		}
		var ro = new ResizeObserver(function () { requestAnimationFrame(fit); });
		ro.observe(ul);
		ul.wbwewWatch = function () { all(':scope > li', ul).forEach(function (li) { ro.observe(li); }); };
		ul.wbwewWatch();
	}

	/* countdowns: one clock for all */
	var clocks = [];
	function tick() {
		var now = Date.now() / 1000;
		clocks = clocks.filter(function (c) {
			if (!c.isConnected) { return false; }
			var left = Math.floor(c.dataset.end - now), v;
			if (left <= 0) {
				if (c.dataset.after) { c.className = 'wbwew-count is-over'; c.textContent = c.dataset.after; } else { c.remove(); }
				return false;
			}
			v = { d: Math.floor(left / 86400), h: Math.floor(left % 86400 / 3600), m: Math.floor(left % 3600 / 60), s: left % 60 };
			all('[data-u]', c).forEach(function (b) { var t = String(v[b.dataset.u]).padStart(2, '0'); if (b.textContent !== t) { b.textContent = t; } });
			return true;
		});
	}
	setInterval(tick, 1000);

	/* gallery */
	function gallery(g) {
		var big = g.querySelector('.wbwew-gbig'), thumbs = all('.wbwew-gthumbs button', g), grid = g.classList.contains('g-grid');
		function now() { return big.clientWidth ? Math.round(Math.abs(big.scrollLeft) / big.clientWidth) : 0; }
		function go(i, jump) { var n = big.children.length; i = (i + n) % n; big.scrollTo({ left: (rtl ? -1 : 1) * i * big.clientWidth, behavior: calm || jump ? 'auto' : 'smooth' }); }
		function paint() { var i = now(); thumbs.forEach(function (b, k) { if (k === i) { b.setAttribute('aria-current', 'true'); } else { b.removeAttribute('aria-current'); } }); }
		thumbs.forEach(function (b, i) { b.addEventListener('click', function () { go(i); }); });
		all('.wbwew-gmain>.wbwew-arrow', g).forEach(function (b) { b.addEventListener('click', function () { go(now() + (b.classList.contains('is-next') ? 1 : -1)); }); });
		if (!grid) { big.addEventListener('scroll', function () { requestAnimationFrame(paint); }, { passive: true }); }
		g.addEventListener('mousemove', function (e) {
			var p = e.target.closest('.wbwew-gpic'), r;
			if (!p || !g.classList.contains('is-zoom')) { return; }
			r = p.getBoundingClientRect();
			p.classList.add('is-in');
			p.style.setProperty('--x', (e.clientX - r.left) / r.width * 100 + '%');
			p.style.setProperty('--y', (e.clientY - r.top) / r.height * 100 + '%');
		});
		g.addEventListener('mouseout', function (e) { var p = e.target.closest('.wbwew-gpic'); if (p && !p.contains(e.relatedTarget)) { p.classList.remove('is-in'); } });
		big.addEventListener('click', function (e) {
			var a = e.target.closest('a.wbwew-gpic');
			if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); e.stopPropagation(); large(all('a.wbwew-gpic', big), a); }
		});
		/* a chosen variation shows its own picture */
		var first = big.querySelector('.wbwew-gpic'), img = first && first.querySelector('img'), old = img && { src: img.getAttribute('src'), srcset: img.getAttribute('srcset'), sizes: img.getAttribute('sizes'), href: first.getAttribute('href') };
		function put(o) { ['src', 'srcset', 'sizes'].forEach(function (k) { if (o[k]) { img.setAttribute(k, o[k]); } else { img.removeAttribute(k); } }); if (first.href) { first.setAttribute('href', o.href); } }
		$(document.body).on('found_variation.wbwew', 'form.variations_form', function (e, v) {
			if (!img || String($(this).data('product_id')) !== g.dataset.gallery || !v.image || !v.image.src) { return; }
			var li = all(':scope > li', big).findIndex(function (x) { return x.dataset.id === String(v.image_id); });
			put(old);
			if (li < 0) { put({ src: v.image.src, srcset: v.image.srcset, sizes: v.image.sizes, href: v.image.full_src }); }
			if (!grid) { go(Math.max(0, li), true); }
		}).on('reset_image.wbwew', 'form.variations_form', function () {
			if (img && String($(this).data('product_id')) === g.dataset.gallery) { put(old); }
		});
	}
	function large(list, a) {
		var d = el('dialog', 'wbwew-zoomer'), i = list.indexOf(a), img = el('img'), p = el('p'), many = list.length > 1, x0;
		function show(n) {
			i = (n + list.length) % list.length;
			img.src = list[i].href;
			img.alt = list[i].querySelector('img').alt;
			p.textContent = many ? (i + 1) + ' / ' + list.length : '';
		}
		function btn(cls, name, label, f) { var b = el('button', cls); b.type = 'button'; b.innerHTML = icon(name); b.setAttribute('aria-label', label); b.addEventListener('click', f); d.appendChild(b); return b; }
		d.appendChild(img);
		btn('z-close', 'close', T.close, function () { d.close(); });
		if (many) { btn('z-prev', 'prev', T.prev, function () { show(i - 1); }); btn('z-next', 'next', T.next, function () { show(i + 1); }); }
		d.appendChild(p);
		d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
		d.addEventListener('keydown', function (e) { if (many && e.key === 'ArrowRight') { show(i + 1); } else if (many && e.key === 'ArrowLeft') { show(i - 1); } });
		d.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		d.addEventListener('touchend', function (e) { var m = e.changedTouches[0].clientX - x0; if (many && Math.abs(m) > 50) { show(i + (m < 0 ? 1 : -1)); } }, { passive: true });
		d.addEventListener('close', function () { document.documentElement.classList.remove('wbwew-stop'); d.remove(); a.focus(); });
		show(i);
		document.body.appendChild(d);
		document.documentElement.classList.add('wbwew-stop');
		d.showModal();
	}

	/* tabs: tabs on wide screens, an accordion on phones */
	function tabs(box) {
		var kind = box.dataset.tabs, tab = all(':scope > .wbwew-tab', box), wide = window.matchMedia('(min-width: 768px)'), heads, hold, open = 0;
		tab.forEach(function (t) { t.b = t.querySelector('.wbwew-thead'); t.p = t.querySelector('.wbwew-panel'); t.h = t.querySelector('.wbwew-th'); });
		function show(i, close) {
			var on = heads || !(close && !tab[i].p.hidden);
			open = i;
			tab.forEach(function (t, k) {
				var me = k === i ? on : heads ? false : !t.p.hidden;
				t.p.hidden = !me;
				if (heads) { t.b.setAttribute('aria-selected', me); t.b.tabIndex = me ? 0 : -1; } else { t.b.setAttribute('aria-expanded', me); }
			});
		}
		function build() {
			if (kind === 'open') { tab.forEach(function (t) { t.b.disabled = true; }); return; }
			var want = kind !== 'acc' && wide.matches;
			if (want && !heads) {
				heads = el('div', 'wbwew-heads');
				heads.setAttribute('role', 'tablist');
				if (kind === 'side') { heads.setAttribute('aria-orientation', 'vertical'); }
				box.insertBefore(heads, box.firstChild);
				if (!hold) { hold = el('div', 'wbwew-hold'); }
				box.appendChild(hold);
				tab.forEach(function (t) { t.b.removeAttribute('aria-expanded'); t.b.setAttribute('role', 'tab'); t.p.setAttribute('role', 'tabpanel'); heads.appendChild(t.b); t.h.hidden = true; hold.appendChild(t); });
			} else if (!want && heads) {
				tab.forEach(function (t) { t.h.hidden = false; t.h.appendChild(t.b); t.b.removeAttribute('role'); t.b.removeAttribute('aria-selected'); t.b.tabIndex = 0; t.p.removeAttribute('role'); box.appendChild(t); });
				heads.remove();
				hold.remove();
				heads = null;
			}
			box.classList.toggle('is-tabs', !!heads);
			tab.forEach(function (t, k) { t.p.hidden = k !== open; });
			show(open);
		}
		tab.forEach(function (t, i) {
			t.b.addEventListener('click', function () { show(i, true); });
			t.b.addEventListener('keydown', function (e) {
				var k = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1, ArrowDown: 1, ArrowUp: -1 }[e.key];
				if (heads && (k || e.key === 'Home' || e.key === 'End')) { e.preventDefault(); k = e.key === 'Home' ? 0 : e.key === 'End' ? tab.length - 1 : (i + k + tab.length) % tab.length; show(k); tab[k].b.focus(); }
			});
		});
		build();
		wide.addEventListener('change', build);
		function reviews() {
			var i = tab.findIndex(function (t) { return t.dataset.tab === 'reviews'; });
			if (i >= 0 && (/^#(reviews|comment|tab-reviews|respond)/.test(location.hash))) { show(i); setTimeout(function () { (document.getElementById(location.hash.slice(1)) || tab[i].p).scrollIntoView({ block: 'center' }); }, 60); }
		}
		window.addEventListener('hashchange', reviews);
		document.addEventListener('click', function (e) { var a = e.target.closest('a[href$="#reviews"]'); if (a && a.pathname === location.pathname && location.hash === '#reviews') { reviews(); } });
		reviews();
	}

	/* what the cart answers */
	function answer(say, r, btn) {
		var bad = !r || !r.done;
		say.className = 'wbwew-say' + (bad ? ' is-bad' : '');
		say.textContent = r && r.errors && r.errors.length ? r.errors.join(' ') : bad ? T.error : T.added;
		if (!bad && D.cart) { var a = el('a', '', T.view); a.href = D.cart; say.appendChild(a); }
		if (!bad) { $(document.body).trigger('added_to_cart', [r.fragments, r.cart_hash, $(btn).clone()]); $(document.body).trigger('wc_fragment_refresh'); }
	}
	function send(name, data) { return fetch(url(name), { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }

	/* add to cart with plus and minus, without reloading, and the bar */
	function plus(box) {
		var form = box.querySelector('form.cart'), say = box.querySelector('.wbwew-say'), bar = box.parentNode.querySelector('.wbwew-sticky'), btn;
		if (!form) { return; }
		btn = form.querySelector('.single_add_to_cart_button');
		if (box.dataset.pm === '1') {
			all('.quantity', form).forEach(function (q) {
				var i = q.querySelector('input.qty');
				if (!i || i.type === 'hidden' || i.readOnly || q.querySelector('button,.minus,.plus,[class*=minus]')) { return; }
				q.classList.add('is-pm');
				[-1, 1].forEach(function (d) {
					var b = el('button', 'wbwew-pm', d < 0 ? '−' : '+');
					b.type = 'button';
					b.setAttribute('aria-label', d < 0 ? T.minus : T.plus);
					b.addEventListener('click', function () {
						var s = parseFloat(i.step) || 1, lo = i.min === '' ? 0 : parseFloat(i.min), hi = i.max === '' ? Infinity : parseFloat(i.max), v = parseFloat(i.value) || 0;
						i.value = +Math.min(hi, Math.max(lo, v + d * s)).toFixed(4);
						$(i).trigger('change');
					});
					q[d < 0 ? 'prepend' : 'append'](b);
				});
			});
		}
		form.addEventListener('submit', function (e) {
			var by = e.submitter, data;
			if (by && by.classList.contains('wbwew-now')) {
				if (btn && btn.classList.contains('disabled')) { e.preventDefault(); e.stopPropagation(); btn.click(); }
				return;
			}
			if (box.dataset.ajax !== '1' || e.defaultPrevented || !btn || btn.classList.contains('disabled')) { return; }
			e.preventDefault();
			data = new FormData(form);
			if (btn.name) { data.set(btn.name, btn.value); }
			btn.classList.add('is-busy');
			send('wbwew_form', data).then(function (r) { answer(say, r, btn); }, function () { answer(say, null, btn); }).then(function () { btn.classList.remove('is-busy'); });
		});
		if (bar && btn) {
			document.body.appendChild(bar);
			bar.style.setProperty('--wbwew-main', getComputedStyle(box).getPropertyValue('--c'));
			new IntersectionObserver(function (x) { var last = x[x.length - 1]; bar.hidden = last.isIntersecting || last.boundingClientRect.top > 0; }).observe(form); // the form, because WBW Smart Cart hides the button itself
			bar.querySelector('.wbwew-sgo').addEventListener('click', function () {
				if (btn.classList.contains('disabled') || form.classList.contains('grouped_form')) { form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' }); var f = form.querySelector('select,input:not([type=hidden])'); if (f) { f.focus({ preventScroll: true }); } } else { btn.click(); }
			});
		}
	}

	/* bought together */
	function fbt(box) {
		var rows = all('.wbwew-frows li', box), go = box.querySelector('.wbwew-fgo'), say = box.querySelector('.wbwew-say'), sum = box.querySelector('.wbwew-fsum strong');
		function paint() {
			var n = 0, s = 0;
			rows.forEach(function (li, i) {
				var c = li.querySelector('input'), v = li.querySelector('select'), p = parseFloat(v ? v.selectedOptions[0].dataset.price : c.dataset.price);
				if (v) { c.value = v.value; li.querySelector('.wbwew-fp').textContent = money(p); }
				if (c.checked) { n++; s += p; }
				all('.wbwew-fpics li', box)[i].classList.toggle('is-off', !c.checked);
			});
			sum.textContent = money(s);
			go.textContent = box.dataset.btn.replace('%d', n);
			go.disabled = !n;
		}
		box.addEventListener('change', paint);
		go.addEventListener('click', function () {
			var data = new FormData();
			rows.forEach(function (li) { var c = li.querySelector('input'); if (c.checked) { data.append('items[]', c.value); } });
			go.classList.add('is-busy');
			send('wbwew_add', data).then(function (r) { answer(say, r, go); }, function () { answer(say, null, go); }).then(function () { go.classList.remove('is-busy'); });
		});
		paint();
	}

	/* search while typing */
	function search(box) {
		var n = +box.dataset.n, input = box.querySelector('input[type=search]'), list = box.querySelector('.wbwew-found'), cat = box.querySelector('select'), say = box.querySelector('[role=status]'), wait, last = '', stop, now = -1;
		if (cat) { cat.form.addEventListener('submit', function () { if (!cat.value) { cat.disabled = true; setTimeout(function () { cat.disabled = false; }, 500); } }); }
		if (!n || !list) { return; }
		function shut() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); now = -1; }
		function mark(i) {
			var a = all('a', list);
			if (!a.length) { return; }
			now = (i + a.length) % a.length;
			a.forEach(function (x, k) { x.classList.toggle('is-now', k === now); x.setAttribute('aria-selected', k === now); });
			input.setAttribute('aria-activedescendant', a[now].id);
			a[now].scrollIntoView({ block: 'nearest' });
		}
		function text(html) { var d = new DOMParser().parseFromString(html || '', 'text/html'); return d.body.textContent; }
		function price(p) {
			var u = Math.pow(10, p.currency_minor_unit), r = p.price_range;
			function f(v) { var s = (v / u).toFixed(p.currency_minor_unit).split('.'); s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, p.currency_thousand_separator); return p.currency_prefix + s.join(p.currency_decimal_separator) + p.currency_suffix; }
			return r && r.min_amount !== r.max_amount ? f(r.min_amount) + ' – ' + f(r.max_amount) : p.price ? f(p.price) : '';
		}
		function draw(items, q) {
			list.textContent = '';
			items.slice(0, n).forEach(function (p, i) {
				var a = el('a'), t = el('span', '', text(p.name)), im;
				a.href = p.permalink;
				a.id = list.id + '-' + i;
				a.setAttribute('role', 'option');
				a.tabIndex = -1;
				if (p.images && p.images[0]) { im = el('img'); im.src = p.images[0].thumbnail || p.images[0].src; im.alt = ''; im.width = im.height = 50; a.appendChild(im); }
				if (p.categories && p.categories[0]) { t.appendChild(el('small', '', text(p.categories[0].name))); }
				a.appendChild(t);
				if (p.prices) { a.appendChild(el('span', 'is-price', price(p.prices))); }
				list.appendChild(a);
			});
			if (!items.length) { list.appendChild(el('p', '', T.none)); } else if (items.length > n) {
				var m = el('a', 'is-more', T.more), f = new URLSearchParams(new FormData(input.form));
				f.set('s', q);
				if (!f.get('product_cat')) { f.delete('product_cat'); }
				m.href = input.form.action + (input.form.action.indexOf('?') < 0 ? '?' : '&') + f;
				m.id = list.id + '-more';
				m.setAttribute('role', 'option');
				m.tabIndex = -1;
				list.appendChild(m);
			}
			list.hidden = false;
			input.setAttribute('aria-expanded', 'true');
			say.textContent = items.length ? T.found.replace('%d', Math.min(n, items.length)) : T.none;
			now = -1;
		}
		function ask() {
			var q = input.value.trim(), u, id = cat && cat.value ? cat.selectedOptions[0].dataset.id : '';
			if (q.length < 2) { last = ''; shut(); return; }
			if (q + id === last) { list.hidden = false; return; }
			last = q + id;
			if (stop) { stop.abort(); }
			stop = new AbortController();
			u = new URL(D.store);
			u.searchParams.set('search', q);
			u.searchParams.set('per_page', n + 1);
			u.searchParams.set('catalog_visibility', 'search');
			if (id) { u.searchParams.set('category', id); }
			fetch(u, { signal: stop.signal }).then(function (r) { if (!r.ok) { throw r; } return r.json(); }).then(function (l) { draw(l, q); }).catch(function (e) { if (e.name !== 'AbortError') { last = ''; shut(); } });
		}
		input.addEventListener('input', function () { clearTimeout(wait); wait = setTimeout(ask, 250); });
		input.addEventListener('focus', function () { if (input.value.trim().length > 1) { ask(); } });
		if (cat) { cat.addEventListener('change', ask); }
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); shut(); } else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !list.hidden) { e.preventDefault(); mark(e.key === 'ArrowDown' ? now + 1 : now < 0 ? -1 : now - 1); } else if (e.key === 'Enter' && now >= 0 && !list.hidden) { e.preventDefault(); all('a', list)[now].click(); }
		});
		document.addEventListener('click', function (e) { if (!box.contains(e.target)) { shut(); } });
		box.addEventListener('focusout', function (e) { if (e.relatedTarget && !box.contains(e.relatedTarget)) { shut(); } });
	}

	/* filter, sorting and pages */
	var running;
	function load(href, how) {
		var lists = all('.wbwew-list[data-live]');
		if (running) { running.abort(); }
		running = new AbortController();
		var mine = running;
		(how.only ? [how.only] : lists).forEach(function (l) { l.classList.add('is-busy'); });
		return fetch(href, { signal: mine.signal, credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw r; } return r.text(); }).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html');
			all('noscript', doc).forEach(function (n) { n.remove(); });
			if (how.only) {
				var a = how.only, b = doc.querySelector('.wbwew-list[data-wbwew="' + a.dataset.wbwew + '"]');
				if (!b) { throw b; }
				if (how.more) {
					var ul = a.querySelector('.wbwew-items'), from = all(':scope > .wbwew-items > li', b), pg = a.querySelector('.wbwew-pager'), np = b.querySelector('.wbwew-pager');
					from.forEach(function (li) { ul.appendChild(document.importNode(li, true)); });
					if (np) { pg.replaceWith(document.importNode(np, true)); } else { pg.remove(); }
					a.classList.remove('is-busy');
					if (ul.wbwewWatch) { ul.wbwewWatch(); }
					if (how.focus && from.length) { var f = ul.children[ul.children.length - from.length].querySelector('.wbwew-title a,a:not([tabindex="-1"]),button'); if (f) { f.focus({ preventScroll: true }); } }
				} else { swap(a, b); }
			} else {
				lists.forEach(function (l) { var x = doc.querySelector('.wbwew-list[data-wbwew="' + l.dataset.wbwew + '"]'); if (x) { swap(l, x); } else { l.classList.remove('is-busy'); } });
				all('.wbwew-filter').forEach(function (f) { var x = doc.querySelector('.wbwew-filter[data-filter="' + f.dataset.filter + '"]'); if (x) { fresh(f, x); } });
			}
			if (how.push) { history.pushState({ wbwew: 1 }, '', href); }
			start();
			$(document.body).trigger('post-load');
			status(T.list);
		}).catch(function (e) { if (!e || e.name !== 'AbortError') { location.href = href; } });
	}
	function swap(a, b) { b = document.importNode(b, true); a.replaceWith(b); return b; }
	function status(t) { var s = document.getElementById('wbwew-status'); if (!s) { s = el('div', 'screen-reader-text'); s.id = 'wbwew-status'; s.setAttribute('role', 'status'); document.body.appendChild(s); } s.textContent = ''; setTimeout(function () { s.textContent = t; }, 60); }
	/* new numbers in the filter; what the visitor opened and where the focus was stay */
	function fresh(f, x) {
		var form = f.querySelector('.wbwew-form'), nf = document.importNode(x.querySelector('.wbwew-form'), true), n = f.querySelector('.wbwew-fn'), a = document.activeElement, key = form.contains(a) && a.name ? [a.name, a.type === 'checkbox' || a.type === 'radio' ? a.value : null, a.selectionStart] : null, body = form.querySelector('.wbwew-fbody'), top = body.scrollTop;
		all('details', form).forEach(function (d) { var m = nf.querySelector('[data-g="' + d.dataset.g + '"]'); if (m) { m.open = d.open; if (d.querySelector('.is-all')) { grow(m.querySelector('.wbwew-all')); } } });
		form.replaceWith(nf);
		nf.querySelector('.wbwew-fbody').scrollTop = top;
		if (n) { var m = x.querySelector('.wbwew-fn'); n.textContent = m.textContent; n.hidden = m.hidden; }
		if (key) {
			var t = all('[name]', nf).find(function (i) { return i.name === key[0] && (key[1] === null || i.value === key[1]); });
			if (t) { t.focus({ preventScroll: true }); if (key[2] !== null && key[2] !== undefined && t.setSelectionRange && t.type === 'search') { t.setSelectionRange(key[2], key[2]); } }
		}
	}
	function grow(b) { if (b) { b.parentNode.querySelector('.wbwew-opts').classList.add('is-all'); b.remove(); } }
	function address(form) {
		var u = new URL(location.href), got = {};
		Array.from(u.searchParams.keys()).forEach(function (k) { if (/^ww_p_/.test(k)) { u.searchParams.delete(k); } });
		all('[name^="ww_"]', form).forEach(function (i) {
			var k = i.name.replace('[]', '');
			got[k] = got[k] || [];
			if ((i.type === 'checkbox' || i.type === 'radio') ? i.checked : i.value !== '') { got[k].push(i.value); }
		});
		Array.from(u.searchParams.keys()).forEach(function (k) { if (got[k.replace(/\[.*$/, '')]) { u.searchParams.delete(k); } });
		Object.keys(got).forEach(function (k) { if (got[k].length) { u.searchParams.set(k, got[k].join(',')); } });
		u.hash = '';
		return u.href;
	}
	function filter(f) {
		var box = f.querySelector('.wbwew-fbox'), btn = f.querySelector('.wbwew-fopen'), kind = (f.className.match(/ p-(\w+)/) || [])[1], mq = window.matchMedia('(max-width: ' + (kind === 'tablet' ? 1024 : 767) + 'px)'), back, typing;
		function panel() { var on = kind === 'always' || (kind !== 'never' && mq.matches); f.classList.toggle('is-panel', on); if (!on) { shut(); } }
		function open() {
			back = el('div', 'wbwew-back');
			back.addEventListener('click', shut);
			f.insertBefore(back, box);
			box.classList.add('is-open');
			box.setAttribute('role', 'dialog');
			box.setAttribute('aria-modal', 'true');
			box.setAttribute('aria-label', btn.textContent.trim());
			btn.setAttribute('aria-expanded', 'true');
			document.documentElement.classList.add('wbwew-stop');
			setTimeout(function () { box.querySelector('.wbwew-fclose').focus(); }, 60);
		}
		function shut() {
			if (!back) { return; }
			back.remove();
			back = null;
			box.classList.remove('is-open');
			['role', 'aria-modal', 'aria-label'].forEach(function (k) { box.removeAttribute(k); });
			btn.setAttribute('aria-expanded', 'false');
			document.documentElement.classList.remove('wbwew-stop');
			btn.focus({ preventScroll: true });
		}
		function send() { load(address(f.querySelector('.wbwew-form')), { push: true }); }
		function rail(r) {
			var lo = r.querySelector('.r-lo'), hi = r.querySelector('.r-hi'), a = +lo.min, w = +lo.max - a || 1;
			r.style.setProperty('--a', (lo.value - a) / w * 100 + '%');
			r.style.setProperty('--b', 100 - (hi.value - a) / w * 100 + '%');
		}
		if (btn) { btn.addEventListener('click', open); f.querySelector('.wbwew-fclose').addEventListener('click', shut); mq.addEventListener('change', panel); }
		panel();
		f.addEventListener('keydown', function (e) {
			if (!back) { return; }
			if (e.key === 'Escape') { shut(); }
			if (e.key === 'Tab') { var l = all('a[href],button,input:not([type=hidden]),select,summary', box).filter(function (x) { return x.offsetParent; }), first = l[0], end = l[l.length - 1]; if (e.shiftKey && e.target === first) { e.preventDefault(); end.focus(); } else if (!e.shiftKey && e.target === end) { e.preventDefault(); first.focus(); } }
		});
		f.addEventListener('input', function (e) {
			var r = e.target.closest('.wbwew-range'), g;
			if (r) {
				var lo = r.querySelector('.r-lo'), hi = r.querySelector('.r-hi');
				if (+lo.value > +hi.value) { if (e.target === lo) { lo.value = hi.value; } else { hi.value = lo.value; } }
				g = r.closest('.wbwew-gin');
				g.querySelector('[name=ww_min]').value = lo.value === lo.min ? '' : lo.value;
				g.querySelector('[name=ww_max]').value = hi.value === hi.max ? '' : hi.value;
				rail(r);
			}
			if (e.target.type === 'search' && f.dataset.apply === 'now') { clearTimeout(typing); typing = setTimeout(send, 500); }
		});
		f.addEventListener('change', function (e) { if (f.dataset.apply === 'now' && e.target.type !== 'search') { send(); } });
		f.addEventListener('click', function (e) {
			var a = e.target.closest('.wbwew-chip,.wbwew-clear'), m = e.target.closest('.wbwew-all'), r = e.target.closest('input[type=radio]');
			if (a) { e.preventDefault(); var u = new URL(a.href); Array.from(u.searchParams.keys()).forEach(function (k) { if (/^ww_p_/.test(k)) { u.searchParams.delete(k); } }); load(u.href, { push: true }); }
			if (m) { grow(m); }
			if (r) { if (r.hasAttribute('checked')) { r.checked = false; r.removeAttribute('checked'); if (f.dataset.apply === 'now') { send(); } } }
		});
		f.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(typing); if (f.dataset.apply !== 'now' || !back) { send(); } shut(); });
		f.wbwewRail = function () { all('.wbwew-range', f).forEach(rail); };
	}
	document.addEventListener('change', function (e) { if (e.target.name === 'ww_order' && e.target.closest('.wbwew-sort')) { load(address(e.target.form), { push: true }); } });
	document.addEventListener('submit', function (e) { if (e.target.matches('.wbwew-sort')) { e.preventDefault(); } });
	document.addEventListener('click', function (e) {
		var a = e.target.closest('.wbwew-pager a'), l;
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
		e.preventDefault();
		l = a.closest('.wbwew-list');
		if (a.classList.contains('wbwew-load')) { load(a.href, { only: l, more: true, focus: e.detail === 0 }); return; }
		load(a.href, { only: l, push: true }).then(function () { var n = document.querySelector('.wbwew-list[data-wbwew="' + l.dataset.wbwew + '"]'); if (n && n.getBoundingClientRect().top < 0) { n.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); } });
	});
	window.addEventListener('popstate', function () { if (document.querySelector('.wbwew-list[data-live],.wbwew-list .wbwew-pager') && !location.hash) { location.reload(); } });
	var far = 'IntersectionObserver' in window && new IntersectionObserver(function (x) { x.forEach(function (i) { var l = i.target.closest('.wbwew-list'); if (i.isIntersecting && l && !l.classList.contains('is-busy')) { far.unobserve(i.target); load(i.target.querySelector('a').href, { only: l, more: true }); } }); }, { rootMargin: '300px' });

	function start(root) {
		all('[data-swipe]', root).forEach(function (e) { if (once(e, 's')) { swipe(e); } });
		all('.l-masonry>.wbwew-items', root).forEach(function (e) { if (once(e, 'm')) { masonry(e); } });
		all('.wbwew-count[data-end]', root).forEach(function (e) { if (once(e, 'c')) { clocks.push(e); } });
		all('.wbwew-gal', root).forEach(function (e) { if (once(e, 'g')) { gallery(e); } });
		all('.wbwew-tabs', root).forEach(function (e) { if (once(e, 't')) { tabs(e); } });
		all('.wbwew-plus', root).forEach(function (e) { if (once(e, 'p')) { plus(e); } });
		all('.wbwew-fbt', root).forEach(function (e) { if (once(e, 'f')) { fbt(e); } });
		all('.wbwew-search', root).forEach(function (e) { if (once(e, 'q')) { search(e); } });
		all('.wbwew-filter', root).forEach(function (e) { if (once(e, 'l')) { filter(e); } e.wbwewRail(); });
		all('.wbwew-pager[data-kind=scroll]', root).forEach(function (e) { if (far && once(e, 'o')) { far.observe(e); } });
		tick();
	}
	$(function () { start(); });
	/* in the editor every widget is printed again after a change */
	$(window).on('elementor/frontend/init', function () { window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function (s) { if (s[0].querySelector('.wbwew')) { start(s[0]); if (window.elementorFrontend.isEditMode()) { all('form.variations_form', s[0]).forEach(function (f) { if ($.fn.wc_variation_form) { $(f).wc_variation_form(); } }); } } }); });
})(jQuery);
