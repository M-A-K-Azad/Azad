/* WBW Side Cart: shows WooCommerce's own cart on every page. All sums and checks are made on the server. */
(function ($) {
	'use strict';
	var S = window.WBWFLC, T = S.t, root, box, inner, msg, toastBox, state = null, shown = false, opener, pushed = false, closing = 0;
	var chain = Promise.resolve(), waiting = 0, own = false, typed = {}, openParts = {}, lazy = false, known = null, due = 0, late = 0;
	var phone = window.matchMedia('(max-width: 767px)'), still = window.matchMedia('(prefers-reduced-motion: reduce)');

	function one(sel, from) { return (from || document).querySelector(sel); }
	function all(sel, from) { return Array.prototype.slice.call((from || document).querySelectorAll(sel)); }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function say(name, detail) { document.dispatchEvent(new CustomEvent('wbwflc:' + name, { detail: detail })); }
	function cookie(name) { var m = new RegExp('(?:^|; )' + name + '=([^;]*)').exec(document.cookie); return m ? decodeURIComponent(m[1]) : ''; }
	/* The side cart is there on this page and for this kind of device. */
	function active() { return S.drawer && root && (S.device === 'all' || (S.device === 'phone') === phone.matches); }

	/* ---------------------------------------------------------------- remembered cart: no request while nothing changed */

	function keep() { try { sessionStorage.setItem('wbwflc', JSON.stringify({ v: S.v, at: Date.now(), state: state })); } catch (e) { /* private mode */ } }
	function kept() {
		try {
			var k = JSON.parse(sessionStorage.getItem('wbwflc'));
			return k && k.v === S.v && Date.now() - k.at < 6e5 && k.state && k.state.hash === cookie('woocommerce_cart_hash') ? k.state : null;
		} catch (e) { return null; }
	}

	/* ---------------------------------------------------------------- showing */

	function plain(html) { var d = el('div'); d.innerHTML = html; return d.textContent.trim(); }

	function numbers() {
		var n = state ? state.count : 0, shownN = n > 999 ? '999+' : String(+(+n).toFixed(2));
		all('[data-wbwflc-n]').forEach(function (e) { e.textContent = shownN; e.hidden = !n; });
		all('[data-wbwflc-sum]').forEach(function (e) { e.innerHTML = n ? state.sum : ''; });
		all('[data-wbwflc-hn]').forEach(function (e) { e.textContent = n ? '(' + shownN + ')' : ''; });
		all('[data-wbwflc=open]').forEach(function (a) { var tx = one('.wbwflc-lb', a); a.setAttribute('aria-label', (tx ? tx.textContent + ' – ' : '') + T.label.replace('%s', shownN) + (n && one('[data-wbwflc-sum]', a) ? ', ' + plain(state.sum) : '')); });
		all('.wbwflc-fab').forEach(function (f) {
			var on = S.fab === 'always' || n > 0;
			if (S.from > 0 && (!state || state.value < S.from)) { on = false; }
			f.classList.toggle('is-on', on);
			f.classList.toggle('is-filled', n > 0);
		});
	}

	/* Puts the new contents in place without losing the focus, the scroll position or open parts. */
	function paint(next) {
		state = next;
		keep();
		numbers();
		if (!inner) { return; }
		var sc = one('.wbwflc-scroll', inner), top = sc ? sc.scrollTop : 0, rl = one('.wbwflc-recs ul', inner), left = rl ? rl.scrollLeft : 0, a = document.activeElement, back = null, focus = inner.contains(a) ? a : null;
		if (focus) {
			var li = focus.closest('[data-key]'), what = focus.getAttribute('data-do');
			back = { key: li && li.getAttribute('data-key'), what: what, id: focus.getAttribute('data-id'), code: focus.getAttribute('data-code'), input: focus.matches('.wbwflc-qty input'), name: focus.name, value: focus.value, form: focus.closest('[data-form]') && focus.closest('[data-form]').getAttribute('data-form') };
		}
		var code = one('[name=code]', inner), note = one('[name=note]', inner), codeText = code ? code.value : '', noteText = note && note.value !== note.defaultValue ? note.value : null;
		$(inner).html(next.html); /* runs the scripts of shortcodes, as on a page */
		all('details[data-open]', inner).forEach(function (d) {
			var k = d.getAttribute('data-open');
			if (k in openParts) { d.open = openParts[k]; }
			d.addEventListener('toggle', function () { openParts[k] = d.open; });
		});
		if (codeText && (code = one('[name=code]', inner))) { code.value = codeText; }
		if (noteText !== null && (note = one('[name=note]', inner))) { note.value = noteText; }
		sc = one('.wbwflc-scroll', inner); if (sc) { sc.scrollTop = top; }
		rl = one('.wbwflc-recs ul', inner); if (rl) { rl.scrollLeft = left; }
		if (back) {
			var row = back.key ? one('[data-key="' + back.key + '"]', inner) : null, to = null;
			if (row) { to = back.input ? one('.wbwflc-qty input', row) : one('[data-do="' + back.what + '"]:not(:disabled)', row) || one('.wbwflc-qty input', row); }
			if (!to && back.form) { to = one('[data-form="' + back.form + '"] [name]', inner); }
			if (!to && back.id) { to = one('[data-id="' + back.id + '"]', inner); }
			(to || box).focus({ preventScroll: true });
			if (to && back.input) { to.select(); }
		}
		say('updated', state);
	}

	function message(text, bad, undo) {
		if (!msg) { return; }
		clearTimeout(late);
		msg.replaceChildren();
		msg.className = 'wbwflc-msg' + (text ? ' is-on' : '') + (bad ? ' is-bad' : '');
		if (!text) { return; }
		msg.appendChild(el('span', '', text));
		if (undo) { var b = el('button', '', T.undo); b.type = 'button'; b.addEventListener('click', function () { message(''); send('undo', { key: undo }); box.focus({ preventScroll: true }); }); msg.appendChild(b); }
		late = setTimeout(function () { if (msg.contains(document.activeElement) || msg.matches(':hover')) { late = setTimeout(message, 6000, ''); } else { message(''); } }, bad ? 9000 : 7000);
	}

	function toast(text, item, bad) {
		if (!toastBox) { return; }
		clearTimeout(toastBox.wbwflcT);
		toastBox.replaceChildren();
		var row = item && state && one('[data-key="' + item + '"] .wbwflc-pic img', inner), p = el('p', '', text), l = el('div', 'wbwflc-tl'), x = el('button', 'wbwflc-tx', '×'), body = el('div', 'wbwflc-tb');
		if (row) { var pic = row.cloneNode(); pic.removeAttribute('loading'); toastBox.appendChild(pic); }
		body.appendChild(p);
		if (!bad) {
			var a = el('a', '', T.open), b = el('a', 'is-main', T.pay);
			a.href = S.cart; b.href = S.pay;
			a.addEventListener('click', function (e) { if (active() && !e.ctrlKey && !e.metaKey) { e.preventDefault(); hideToast(); open(a); } });
			l.appendChild(a); l.appendChild(b); body.appendChild(l);
		}
		toastBox.appendChild(body);
		x.type = 'button'; x.setAttribute('aria-label', T.close); x.addEventListener('click', hideToast);
		toastBox.appendChild(x);
		toastBox.classList.toggle('is-bad', !!bad);
		toastBox.classList.add('is-in');
		(function wait() { toastBox.wbwflcT = setTimeout(function () { if (toastBox.matches(':hover') || toastBox.contains(document.activeElement)) { wait(); } else { hideToast(); } }, S.time * 1000); })();
	}
	function hideToast() { if (toastBox) { clearTimeout(toastBox.wbwflcT); toastBox.classList.remove('is-in'); } }

	/* ---------------------------------------------------------------- talking to the store: one change after the other */

	function ask(data) {
		return fetch(S.url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-WBWFLC': '1' } }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); });
	}
	function pack(what, data) { var f = new FormData(); f.append('do', what); Object.keys(data || {}).forEach(function (k) { f.append(k, data[k]); }); return f; }

	function send(what, data) {
		waiting++;
		if (box) { box.classList.add('is-busy'); box.setAttribute('aria-busy', 'true'); }
		function done() { waiting--; if (!waiting && box) { box.classList.remove('is-busy'); box.removeAttribute('aria-busy'); } }
		var job = chain.then(function () { return ask(data instanceof FormData ? data : pack(what, data)); }).then(function (r) { done(); return r; }, function (e) { done(); throw e; });
		chain = job.catch(function () {});
		return job.then(function (r) {
			if (!r.state) { throw new Error('answer'); }
			var last = waiting < 1 && !Object.keys(typed).length;
			if (last) { paint(r.state); } else { state = r.state; numbers(); }
			if (what !== 'get') { message(r.msg, !r.ok, r.undo); share(what, r); }
			return r;
		}).catch(function (e) {
			if (what === 'get') { return null; }
			if (state) { paint(state); }
			if (shown) { message(T.fail, true); } else { toast(T.fail, '', true); }
			throw e;
		});
	}
	function load() { return send('get'); }

	/* Tells the theme's small cart, WooCommerce's blocks and the cart and checkout pages about a change made here. */
	function share(what, r) {
		if (!r.fragments) { return; }
		own = true;
		var hash = r.state.hash, f = r.fragments;
		if (what === 'remove') {
			if (!window.wc_add_to_cart_params) { swap(f); }
			$(document.body).trigger('removed_from_cart', [f, hash, $('<a>')]);
		} else if (what === 'add' || what === 'form') {
			if (!window.wc_add_to_cart_params) { swap(f); }
			$(document.body).trigger('added_to_cart', [f, hash, $('<a>')]);
		} else {
			swap(f);
			var P = window.wc_cart_fragments_params;
			if (P) { try { sessionStorage.setItem(P.fragment_name, JSON.stringify(f)); sessionStorage.setItem(P.cart_hash_key, hash); localStorage.setItem(P.cart_hash_key, hash); } catch (e) { /* private mode */ } }
			$(document.body).trigger('wc_fragments_refreshed');
		}
		if (one('.woocommerce-cart-form, .cart-empty') && what !== 'add' && what !== 'form') { $(document.body).trigger('wc_update_cart'); }
		if (one('form.checkout')) { $(document.body).trigger('update_checkout'); }
		document.body.dispatchEvent(new CustomEvent('wc-blocks_removed_from_cart', { bubbles: true }));
		window.dispatchEvent(new CustomEvent('wc-blocks_store_sync_required', { detail: { type: 'from_@wordpress/data' } }));
		own = false;
	}
	function swap(f) { $.each(f, function (key, html) { try { $(key).replaceWith(html); } catch (e) { /* not a selector */ } }); }

	/* ---------------------------------------------------------------- something was added elsewhere on the page */

	function news(before) {
		var hit = '';
		if (state) { Object.keys(state.items).forEach(function (k) { if (!before || !before[k] || before[k][0] < state.items[k][0]) { hit = k; } }); }
		return hit;
	}
	/* Several events tell about the same product: they are collected for a moment. */
	function added(ready, button) {
		if (!known) { known = { items: state ? state.items : {} }; }
		if (ready) { known.state = ready; }
		if (button) { known.button = button; }
		clearTimeout(due);
		due = setTimeout(function () {
			var k = known, from = k.items;
			known = null;
			if (k.state) { paint(k.state); done(); } else { load().then(done); }
			function done() { arrive(news(from), k.button); }
		}, 60);
	}
	function arrive(key, button) {
		say('added', { key: key });
		if (!active()) { return; }
		if (S.after === 'open') { if (shown) { flash(key); } else { open(button && document.contains(button) ? button : null, key); } return; }
		wiggle(button);
		if (S.after === 'notice') { toast(key ? T.added.replace('{product}', state.items[key][1]) : T.change, key); }
	}
	function flash(key) {
		var row = key && one('[data-key="' + key + '"]', inner);
		if (row) { row.classList.add('is-new'); if (row.scrollIntoView) { row.scrollIntoView({ block: 'nearest' }); } }
	}
	function wiggle(button) {
		var f = one('.wbwflc-fab.is-on');
		if (!f || still.matches || S.anim === 'none') { return; }
		if (S.anim !== 'fly') { f.classList.remove('do-' + S.anim); void f.offsetWidth; f.classList.add('do-' + S.anim); return; }
		var card = button && button.closest('li.product, .wc-block-grid__product, .wc-block-product, .product, .wp-block-post'), img = card && all('img', card).filter(function (i) { return i.offsetWidth > 40; })[0];
		if (!img || !img.animate) { return; }
		var a = img.getBoundingClientRect(), b = f.getBoundingClientRect(), c = img.cloneNode();
		c.removeAttribute('id'); c.className = 'wbwflc-fly'; c.alt = '';
		c.style.cssText = 'left:' + a.left + 'px;top:' + a.top + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
		document.body.appendChild(c);
		c.animate([{ transform: 'none', opacity: 1 }, { transform: 'translate(' + (b.left + b.width / 2 - a.left - a.width / 2) + 'px,' + (b.top + b.height / 2 - a.top - a.height / 2) + 'px) scale(.12)', opacity: 0.6 }], { duration: 750, easing: 'cubic-bezier(.5,-.1,.6,1)' }).onfinish = function () { c.remove(); f.classList.remove('do-pulse'); void f.offsetWidth; f.classList.add('do-pulse'); };
	}

	/* ---------------------------------------------------------------- open and close */

	function modal() { return S.layout !== 'drop' || phone.matches; }
	function open(from, key) {
		if (!active()) { return false; }
		clearTimeout(closing);
		if (!shown) {
			opener = from || document.activeElement;
			root.classList.toggle('is-modal', modal());
			one('.wbwflc-box', root).setAttribute('aria-modal', modal() ? 'true' : 'false');
			if (modal()) {
				var gap = window.innerWidth - document.documentElement.clientWidth;
				document.documentElement.classList.add('wbwflc-lock');
				if (gap > 0) { document.body.style.paddingRight = gap + 'px'; }
			}
			root.hidden = false;
			void root.offsetWidth;
			root.classList.add('is-in');
			shown = true;
			hideToast();
			if (phone.matches && S.back && !pushed) { pushed = true; history.pushState({ wbwflc: 1 }, ''); }
			box.focus({ preventScroll: true });
			say('open');
		}
		flash(key);
		if (!state) { load(); } else if (!state.count && S.lazy && !lazy) { lazy = true; load(); }
		return true;
	}
	function close(quiet) {
		if (!shown) { return; }
		shown = false;
		save();
		root.classList.remove('is-in');
		document.documentElement.classList.remove('wbwflc-lock');
		document.body.style.paddingRight = '';
		box.style.transform = '';
		closing = setTimeout(function () { root.hidden = true; message(''); }, still.matches ? 0 : S.speed);
		if (opener && opener.focus && document.contains(opener) && opener !== document.body) { opener.focus({ preventScroll: true }); } else if (document.activeElement) { document.activeElement.blur(); }
		if (pushed && quiet !== true) { pushed = false; history.back(); }
		pushed = false;
		say('close');
	}
	window.addEventListener('popstate', function () { if (shown && pushed) { close(true); } });

	/* ---------------------------------------------------------------- changes in the side cart */

	function flushQty() { Object.keys(typed).forEach(function (k) { clearTimeout(typed[k].t); typed[k].go(); }); }
	function quantity(li, value, soon) {
		var key = li.getAttribute('data-key'), was = typed[key];
		if (was) { clearTimeout(was.t); }
		function go() { delete typed[key]; send(value > 0 ? 'qty' : 'remove', value > 0 ? { key: key, qty: value } : { key: key }).catch(function () {}); }
		typed[key] = { go: go, t: setTimeout(go, soon ? 0 : 420) };
	}
	function step(li, by) {
		var input = one('.wbwflc-qty input', li), s = parseFloat(input.step) || 1, min = parseFloat(input.getAttribute('data-min')) || 1, max = input.max === '' ? Infinity : parseFloat(input.max), now = parseFloat(input.value) || 0, v = +(now + by * s).toFixed(6);
		if (by > 0) { v = Math.min(max, Math.max(min, v)); } else if (v < min) { v = 0; }
		if (v === now) { return; }
		if (!v) { li.classList.add('is-going'); }
		input.value = v;
		one('[data-do=more]', li).disabled = v >= max;
		quantity(li, v, !v);
	}
	/* A note that was typed but not saved is kept when the shopper leaves. */
	function save() {
		var n = inner && one('[name=note]', inner);
		if (n && n.value.trim() !== n.defaultValue.trim()) { n.defaultValue = n.value; return send('note', { note: n.value }).catch(function () {}); }
		return null;
	}

	function onClick(e) {
		var b = e.target.closest('[data-do]'), li = e.target.closest('[data-key]'), a = e.target.closest('.wbwflc-foot a.wbwflc-btn');
		if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
			/* Last changes first, then to the next page. */
			flushQty(); save();
			if (waiting) { e.preventDefault(); a.classList.add('is-wait'); chain.then(function () { window.location.href = a.href; }); }
			return;
		}
		if (!b) { return; }
		var what = b.getAttribute('data-do');
		if (what === 'close') { close(); } else if (what === 'less') { step(li, -1); } else if (what === 'more') { step(li, 1); } else if (what === 'remove') {
			li.classList.add('is-going');
			quantity(li, 0, true);
		} else if (what === 'clear') { if (window.confirm(T.clear)) { send('clear').catch(function () {}); }
		} else if (what === 'coupon' || what === 'uncoupon') { b.disabled = true; send(what, { code: b.getAttribute('data-code') }).catch(function () {});
		} else if (what === 'add') {
			b.disabled = true; b.classList.add('is-wait');
			var before = state ? state.items : {};
			send('add', { id: b.getAttribute('data-id') }).then(function (r) { if (r.ok) { flash(news(before)); one('.wbwflc-scroll', inner).scrollTop = 0; } }).catch(function () {});
		}
	}
	function onChange(e) {
		var i = e.target;
		if (!i.matches('.wbwflc-qty input')) { return; }
		var li = i.closest('[data-key]'), v = parseFloat(i.value), min = parseFloat(i.getAttribute('data-min')) || 1, max = i.max === '' ? Infinity : parseFloat(i.max), s = parseFloat(i.step) || 1;
		if (isNaN(v) || v < 0) { i.value = i.defaultValue; return; }
		if (v > 0) { v = Math.max(min, Math.min(max, +(Math.round((v - min) / s) * s + min).toFixed(6))); }
		i.value = v;
		quantity(li, v, true);
	}
	function onSubmit(e) {
		var f = e.target.closest('[data-form]');
		if (!f) { return; }
		e.preventDefault();
		if (f.getAttribute('data-form') === 'note') { one('[name=note]', f).defaultValue = one('[name=note]', f).value; send('note', { note: one('[name=note]', f).value }).catch(function () {}); return; }
		send('coupon', { code: one('[name=code]', f).value }).then(function (r) {
			var c = one('[name=code]', inner);
			if (r.ok) { if (c) { c.value = ''; } } else if (c) { c.setAttribute('aria-invalid', 'true'); c.focus(); c.select(); }
		}).catch(function () {});
	}

	/* ---------------------------------------------------------------- keys and fingers */

	/* Before the scripts of other popups, so that only the topmost one reacts. */
	window.addEventListener('keydown', function (e) {
		if (!shown || one('dialog[open]')) { return; }
		if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); close(); return; }
		if (e.key !== 'Tab' || !modal()) { return; }
		var l = all('a[href], button, input, select, textarea, summary, [tabindex="0"]', box).filter(function (x) { return !x.disabled && x.tabIndex > -1 && x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden'; }), f = l[0], z = l[l.length - 1], a = document.activeElement;
		e.stopImmediatePropagation();
		if (!l.length) { e.preventDefault(); } else if (!box.contains(a)) { e.preventDefault(); f.focus(); } else if (e.shiftKey && (a === f || a === box)) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && a === z) { e.preventDefault(); f.focus(); }
	}, true);

	function fingers() {
		var x, y, on = false, dir = 0, moved = 0;
		function side() { var c = root.classList; return c.contains('wbwflc-m-sheet') ? 0 : c.contains('wbwflc-s-left') ? -1 : 1; }
		box.addEventListener('touchstart', function (e) {
			on = phone.matches && S.swipe && e.touches.length === 1 && !e.target.closest('input, textarea, .wbwflc-recs ul');
			if (!on) { return; }
			x = e.touches[0].clientX; y = e.touches[0].clientY; dir = 0; moved = 0;
			var sc = one('.wbwflc-scroll', inner);
			if (!side() && sc && sc.contains(e.target) && sc.scrollTop > 0) { on = false; }
		}, { passive: true });
		box.addEventListener('touchmove', function (e) {
			if (!on) { return; }
			var dx = e.touches[0].clientX - x, dy = e.touches[0].clientY - y, s = side();
			if (!dir) {
				if (Math.max(Math.abs(dx), Math.abs(dy)) < 12) { return; }
				if (s ? Math.abs(dx) < Math.abs(dy) * 1.3 || dx * s < 0 : dy < Math.abs(dx)) { on = false; return; }
				dir = 1; box.classList.add('is-drag');
			}
			moved = Math.max(0, s ? dx * s : dy);
			box.style.transform = s ? 'translateX(' + moved * s + 'px)' : 'translateY(' + moved + 'px)';
		}, { passive: true });
		function end() {
			box.classList.remove('is-drag');
			if (!on || !dir) { return; }
			on = false;
			if (moved > 90) { close(); } else { box.style.transform = ''; }
		}
		box.addEventListener('touchend', end, { passive: true });
		box.addEventListener('touchcancel', end, { passive: true });
	}

	/* ---------------------------------------------------------------- the rest of the page */

	function samePage(a, url) { try { var u = new URL(a.href, location.href), v = new URL(url, location.href); return u.origin === v.origin && u.pathname.replace(/\/$/, '') === v.pathname.replace(/\/$/, '') && u.search === v.search; } catch (e) { return false; } }

	document.addEventListener('click', function (e) {
		if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !e.target.closest) { return; }
		if (shown && !modal() && !root.contains(e.target) && !e.target.closest('[data-wbwflc=open]')) { close(); }
		var a = e.target.closest('[data-wbwflc=open], a[href$="#wbw-side-cart"]');
		if (!a && S.links) {
			a = e.target.closest('a[href]');
			if (a && (!samePage(a, S.cart) || a.closest('.wbwflc-root, .wbwflc-toast, .elementor-editor-active') || a.hash)) { a = null; }
		}
		if (!a || !active()) { return; }
		e.preventDefault();
		e.stopImmediatePropagation();
		if (shown) { close(); } else { open(a); }
	}, true);
	document.addEventListener('keydown', function (e) {
		if (e.key === ' ' && e.target.matches && e.target.matches('[data-wbwflc=open]')) { e.preventDefault(); e.target.click(); }
	});

	/* Product pages: after all other scripts, and only for the usual cart button. */
	document.addEventListener('submit', function (e) {
		var f = e.target, b = e.submitter || one('.single_add_to_cart_button', f);
		if (!S.ajax || !active() || e.defaultPrevented || !f.matches('form.cart') || (f.getAttribute('method') || '').toLowerCase() !== 'post' || !b || !b.classList.contains('single_add_to_cart_button') || b.classList.contains('disabled')) { return; }
		var data = new FormData(f), id = data.get('add-to-cart') || (b.name === 'add-to-cart' ? b.value : '');
		if (!id) { return; }
		e.preventDefault();
		if (b.classList.contains('loading')) { return; }
		data.delete('add-to-cart');
		data.append('do', 'form');
		data.append('wbwflc_add', id);
		var before = state ? state.items : {};
		b.classList.add('loading'); b.setAttribute('aria-busy', 'true');
		send('form', data).then(function (r) {
			if (r.ok) { b.classList.add('added'); arrive(news(before), b); if (r.msg) { message(r.msg, true); } } else { toast(r.msg || T.fail, '', true); }
		}).catch(function () {}).then(function () { b.classList.remove('loading'); b.removeAttribute('aria-busy'); });
	});

	function check() {
		if (own) { return; }
		var hash = cookie('woocommerce_cart_hash');
		if (!cookie('woocommerce_items_in_cart')) { if (state && state.count) { load(); } } else if (!state || state.hash !== hash) { load(); }
	}

	/* Other fixed buttons and bars of WBW plugins may stand in the same corner. The button moves above them. */
	var OTHERS = '.wbwcb-launch,.wbwcb-bar,.wbwai-fab,.wbwew-sticky,.wbwpc-tray,.wbwpc-round,.wbwaf-open.is-fix,.wbwtoc-top';
	function lift() {
		all('.wbwflc-fab.is-on').forEach(function (f) {
			f.style.marginBottom = '';
			var r = f.getBoundingClientRect(), up = 0, i, moved = true;
			if (r.top + r.height / 2 < window.innerHeight * 0.6) { return; } /* at the top or in the middle */
			var list = all(OTHERS).map(function (e) {
				var c = window.getComputedStyle(e);
				return c.visibility === 'hidden' || c.opacity === '0' ? null : e.getBoundingClientRect();
			}).filter(function (b) { return b && b.width && b.height && b.left < r.right + 4 && b.right > r.left - 4; });
			for (i = 0; moved && i < 6; i++) {
				moved = false;
				list.forEach(function (b) {
					if (b.top < r.bottom - up + 4 && b.bottom > r.top - up - 4) { up = r.bottom - b.top + 14; moved = true; }
				});
			}
			if (up && r.top - up > 0) { f.style.marginBottom = up + 'px'; }
		});
	}
	function lifts() {
		var wait = 0;
		function soon() { if (!wait) { wait = setTimeout(function () { wait = 0; lift(); }, 200); } }
		lift();
		[600, 2000].forEach(function (t) { setTimeout(lift, t); });
		window.addEventListener('resize', soon);
		window.addEventListener('scroll', soon, { passive: true });
		document.addEventListener('click', soon);
	}

	function start() {
		root = document.getElementById('wbwflc');
		toastBox = one('.wbwflc-toast');
		if (root) {
			box = one('.wbwflc-box', root); inner = one('.wbwflc-in', root); msg = one('.wbwflc-msg', root);
			document.body.appendChild(root); /* out of containers that would hold it */
			root.addEventListener('click', onClick);
			root.addEventListener('change', onChange);
			root.addEventListener('submit', onSubmit);
			root.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('.wbwflc-qty input')) { e.preventDefault(); e.target.blur(); e.target.focus(); } });
			fingers();
		}
		var old = kept();
		if (!cookie('woocommerce_items_in_cart')) { state = { html: inner ? inner.innerHTML : '', count: 0, sum: '', value: 0, items: {}, hash: '' }; numbers(); } else if (old) { paint(old); } else { numbers(); load(); }
		if (S.added && S.after !== 'none') {
			if (state && state.count) { arrive('', null); } else { load().then(function () { arrive('', null); }); }
		}
		if (location.hash === '#wbw-side-cart') { open(); }

		$(document.body).on('added_to_cart', function (e, fragments, hash, $b) {
			if (own) { return; }
			var ready = null;
			try { ready = fragments && fragments['wbwflc-state'] ? JSON.parse(fragments['wbwflc-state']) : null; } catch (x) { /* loads instead */ }
			added(ready, $b && $b[0] && document.contains($b[0]) ? $b[0] : null);
		}).on('removed_from_cart', function () { if (!own) { load(); }
		}).on('wc_fragments_refreshed updated_wc_div updated_cart_totals wc_cart_emptied applied_coupon removed_coupon updated_checkout', check);
		document.body.addEventListener('wc-blocks_added_to_cart', function () { if (!own) { added(); } });
		document.body.addEventListener('wc-blocks_removed_from_cart', function () { if (!own) { load(); } });
		window.addEventListener('wc-blocks_store_sync_required', function () { if (!own && !known) { clearTimeout(start.t); start.t = setTimeout(function () { if (!known) { load(); } }, 400); } });
		lifts();
		window.addEventListener('pageshow', function (e) { if (e.persisted) { check(); } });
		document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
		phone.addEventListener('change', function () { if (shown) { close(); } });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }

	window.wbwflcOpen = function () { return open(); };
	window.wbwflcClose = function () { close(); };
	window.wbwflcRefresh = function () { return load(); };
})(jQuery);
