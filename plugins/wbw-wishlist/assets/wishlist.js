/* Marks the wishlist buttons, saves and removes products, and runs the wishlist page. No libraries. */
(function () {
	'use strict';
	var C = window.WBWWL, T = C.t, state = null, busy = {};

	/* ---- what is saved: asked from the server only when the cookie names a version that this tab does not know */
	function version() {
		var m = document.cookie.match(/(?:^|; )wbwwl_v=([^;]*)/);
		return m ? decodeURIComponent(m[1]) : '';
	}
	function empty() { return { nonce: '', user: false, lists: [], items: {} }; }
	function keep(s) {
		state = s;
		try { sessionStorage.setItem('wbwwl', JSON.stringify({ v: version(), s: s })); } catch (e) { /* private mode */ }
		mark();
	}
	function load() {
		var v = version(), old = null;
		if (!v) { state = empty(); mark(); return; }
		try { old = JSON.parse(sessionStorage.getItem('wbwwl')); } catch (e) { /* nothing kept */ }
		if (old && old.v === v && old.s) { state = old.s; mark(); return; }
		state = state || empty();
		mark();
		send('state', {}).catch(function () { /* the buttons still work */ });
	}

	function send(what, data, again) {
		var body = new URLSearchParams();
		body.set('do', what);
		body.set('nonce', state ? state.nonce : '');
		Object.keys(data).forEach(function (k) {
			if (data[k] && typeof data[k] === 'object') {
				Object.keys(data[k]).forEach(function (n) { body.set(k + '[' + n + ']', data[k][n]); });
			} else { body.set(k, data[k]); }
		});
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); }).then(function (r) {
			if (r.state) { keep(r.state); }
			if (r.retry && !again) { return send(what, data, true); }
			if (!r.ok) { throw r; }
			return r;
		});
	}
	function failed(r) {
		mark();
		toast(r && r.msg ? r.msg : T.error, r && r.login ? [r.login, T.login] : null, true);
	}

	/* ---- messages */
	var box, timer;
	function toast(text, link, bad) {
		if (!box) {
			box = document.createElement('div');
			box.className = 'wbwwl-toast';
			box.setAttribute('role', 'status');
			document.body.appendChild(box);
		}
		box.textContent = '';
		box.classList.toggle('is-bad', !!bad);
		var s = document.createElement('span');
		s.textContent = text;
		box.appendChild(s);
		if (link) {
			var a = document.createElement('a');
			a.href = link[0];
			a.textContent = link[1];
			box.appendChild(a);
		}
		box.classList.add('is-in');
		clearTimeout(timer);
		timer = setTimeout(function () { box.classList.remove('is-in'); }, 6000);
	}

	/* ---- buttons */
	function form(id) {
		return document.querySelector('form.variations_form[data-product_id="' + id + '"]');
	}
	function chosen(id) {
		var f = form(id), i = f && f.querySelector('input.variation_id, input[name="variation_id"]');
		return i ? parseInt(i.value, 10) || 0 : 0;
	}
	/* Rows of this product; on its own page only those of the chosen variation. */
	function rows(id) {
		var all = (state && state.items[id]) || [], v = chosen(id);
		return v ? all.filter(function (r) { return r[2] === v; }) : all;
	}
	function mark() {
		document.querySelectorAll('.wbwwl-btn[data-wbwwl]').forEach(function (b) {
			var on = rows(b.getAttribute('data-wbwwl')).length > 0, tx = b.querySelector('.wbwwl-tx');
			if (b.classList.contains('is-in') !== on) { b.classList.toggle('is-in', on); }
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
			if (tx) {
				var text = tx.getAttribute(on ? 'data-on' : 'data-off');
				if (tx.textContent !== text) { tx.textContent = text; }
			}
		});
		var n = parseInt(version(), 10) || 0;
		document.querySelectorAll('.wbwwl-num').forEach(function (e) {
			if (e.textContent !== String(n)) { e.textContent = n; }
			e.hidden = !n;
		});
	}
	function product(id) {
		var f = form(id), v = chosen(id), d = { product: id, variation: v, attributes: {}, qty: 1 }, q;
		if (v) {
			f.querySelectorAll('[name^="attribute_"]').forEach(function (e) {
				if (e.type !== 'radio' || e.checked) { d.attributes[e.name] = e.value; }
			});
		}
		if (document.body.classList.contains('postid-' + id)) {
			q = document.querySelector('form.cart input.qty, form.cart [name="quantity"]');
			if (q && q.value) { d.qty = q.value; }
		}
		return d;
	}
	function removeAll(list) {
		return list.reduce(function (p, r) { return p.then(function () { return send('remove', pageData({ item: r[0] })); }); }, Promise.resolve());
	}
	function click(b) {
		var id = b.getAttribute('data-wbwwl'), now = rows(id);
		if (busy[id] || id === '0') { return; }
		if (now.length && C.again === 'open') { location.href = C.page; return; }
		if (C.ask && state && state.user && state.lists.length > 1) { picker(id, b); return; }
		busy[id] = true;
		b.classList.toggle('is-in', !now.length);
		(now.length ? removeAll(now).then(function () { toast(T.removed); }) : send('add', pageData(product(id))).then(function (r) {
			if (C.after === 'open') { location.href = C.page; return; }
			toast(r.msg, [C.page, T.view]);
			b.classList.add('is-new');
			setTimeout(function () { b.classList.remove('is-new'); }, 500);
			refresh(r);
		})).catch(failed).then(function () { busy[id] = false; });
	}

	/* ---- dialogs */
	function dialog(title) {
		var d = document.createElement('dialog'), h = document.createElement('h2'), before = document.activeElement;
		d.className = 'wbwwl-dialog';
		h.textContent = title;
		h.id = 'wbwwl-dialog-t';
		d.setAttribute('aria-labelledby', h.id);
		d.appendChild(h);
		document.body.appendChild(d);
		d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
		d.addEventListener('close', function () { d.remove(); if (before && document.contains(before)) { before.focus(); } });
		return d;
	}
	function button(text, main) {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'button wbwwl-b' + (main ? '' : ' wbwwl-b2');
		b.textContent = text;
		return b;
	}
	/* One text field, or none for a yes/no question. */
	function ask(title, value, yes, then) {
		var d = dialog(title), f = document.createElement('form'), i = null, row = document.createElement('p'), ok = button(yes, true), no = button(T.cancel);
		if (value !== null) {
			i = document.createElement('input');
			i.type = 'text';
			i.maxLength = 80;
			i.required = true;
			i.value = value;
			i.setAttribute('aria-label', T.name);
			f.appendChild(i);
		}
		ok.type = 'submit';
		no.addEventListener('click', function () { d.close(); });
		f.addEventListener('submit', function (e) { e.preventDefault(); d.close(); then(i ? i.value : ''); });
		row.className = 'wbwwl-dialog-b';
		row.append(no, ok);
		f.appendChild(row);
		d.appendChild(f);
		d.showModal();
		(i || no).focus();
	}
	function picker(id, b) {
		var d = dialog(T.choose), box = document.createElement('div'), add = document.createElement('form'), i = document.createElement('input'), plus = button('+'), row = document.createElement('p'), done = button(T.done, true);
		box.className = 'wbwwl-choices';
		function draw() {
			box.textContent = '';
			state.lists.forEach(function (l) {
				var label = document.createElement('label'), c = document.createElement('input');
				c.type = 'checkbox';
				c.checked = rows(id).some(function (r) { return r[1] === l.id; });
				c.addEventListener('change', function () {
					var data = product(id), was = rows(id).filter(function (r) { return r[1] === l.id; });
					data.list = l.id;
					c.disabled = true;
					(c.checked ? send('add', pageData(data)) : removeAll(was)).then(function (r) { refresh(r); }).catch(function (r) { c.checked = !c.checked; failed(r); }).then(function () { c.disabled = false; });
				});
				label.append(c, document.createTextNode(' ' + l.name));
				box.appendChild(label);
			});
		}
		draw();
		i.type = 'text';
		i.maxLength = 80;
		i.placeholder = T.new;
		i.setAttribute('aria-label', T.new);
		plus.type = 'submit';
		plus.setAttribute('aria-label', T.new);
		add.className = 'wbwwl-add';
		add.append(i, plus);
		add.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!i.value.trim()) { return; }
			send('new', { value: i.value }).then(function () {
				var data = product(id);
				data.list = state.lists[state.lists.length - 1].id;
				i.value = '';
				return send('add', data);
			}).then(draw).catch(failed);
		});
		done.addEventListener('click', function () { d.close(); });
		row.className = 'wbwwl-dialog-b';
		row.appendChild(done);
		d.append(box, add, row);
		d.showModal();
		box.querySelector('input').focus();
		b.blur();
	}

	/* ---- the wishlist page */
	function page() { return document.querySelector('.wbwwl-page'); }
	function pageData(d) {
		var p = page(), h = p && p.querySelector('.wbwwl-head[data-list]');
		if (p) {
			d.page = 1;
			d.key = p.getAttribute('data-key');
			if (!d.open && h) { d.open = h.getAttribute('data-list'); }
		}
		return d;
	}
	function refresh(r) {
		var p = page(), box = p && p.querySelector('.wbwwl-in');
		if (!box || !r || typeof r.html !== 'string') { return; }
		var inside = box.contains(document.activeElement);
		box.innerHTML = r.html;
		layout();
		mark();
		if (inside) { box.tabIndex = -1; box.focus({ preventScroll: true }); }
	}
	function layout(name) {
		var p = page();
		if (!p) { return; }
		if (p.hasAttribute('data-switch')) {
			try {
				if (name) { localStorage.setItem('wbwwl_layout', name); }
				name = name || localStorage.getItem('wbwwl_layout');
			} catch (e) { /* private mode */ }
		}
		if (/^(table|grid|compact)$/.test(name || '')) {
			p.classList.remove('wbwwl-l-table', 'wbwwl-l-grid', 'wbwwl-l-compact');
			p.classList.add('wbwwl-l-' + name);
		}
		p.querySelectorAll('[data-do="layout"]').forEach(function (b) {
			b.setAttribute('aria-pressed', p.classList.contains('wbwwl-l-' + b.getAttribute('data-id')) ? 'true' : 'false');
		});
	}
	function cart(r) {
		var $ = window.jQuery;
		if ($) {
			$.each(r.fragments || {}, function (sel, html) { $(sel).replaceWith(html); });
			$(document.body).trigger('added_to_cart', [r.fragments, r.cart_hash, false]);
		}
		document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true, detail: { preserveCartData: false } }));
	}
	/* Sends one action of the page and shows the answer. */
	function act(what, data, el) {
		var p = page();
		if (el) { el.setAttribute('aria-busy', 'true'); }
		p.classList.add('is-busy');
		return send(what, pageData(data)).then(function (r) {
			refresh(r);
			if (r.cart) { cart(r); }
			if (r.msg) { toast(r.msg, r.cart ? [C.cart, T.cart] : null); }
			return r;
		}).catch(failed).then(function (r) {
			p.classList.remove('is-busy');
			if (el) { el.removeAttribute('aria-busy'); }
			return r;
		});
	}
	function ids(el) {
		var i = el.closest('[data-item]'), l = el.closest('[data-list]'), d = {};
		if (i) { d.item = i.getAttribute('data-item'); }
		if (l) { d.list = l.getAttribute('data-list'); }
		return d;
	}
	function pageClick(el, e) {
		var what = el.getAttribute('data-do'), d = ids(el);
		if (el.matches('select, input')) { return; }
		if (what === 'layout') { layout(el.getAttribute('data-id')); return; }
		if (what === 'open') {
			if (e.ctrlKey || e.metaKey || e.shiftKey) { return; }
			e.preventDefault();
			d.open = el.getAttribute('data-id');
			act('open', d).then(function (r) { if (r) { history.replaceState(null, '', el.href); } });
		} else if (what === 'new') {
			ask(T.new, '', T.save, function (v) { d.value = v; act('new', d); });
		} else if (what === 'rename') {
			ask(T.rename, el.getAttribute('data-name'), T.save, function (v) { d.value = v; act('rename', d); });
		} else if (what === 'delete') {
			ask(T.delete, null, T.del, function () { act('delete', d).then(function () { history.replaceState(null, '', location.pathname); }); });
		} else if (what === 'copy') {
			copy(el.parentNode.querySelector('input'));
		} else if (what === 'cart_all') {
			d.list = el.getAttribute('data-id');
			act(what, d, el);
		} else {
			act(what, d, el);
		}
	}
	function copy(i) {
		function old() { i.select(); document.execCommand('copy'); }
		(navigator.clipboard ? navigator.clipboard.writeText(i.value).catch(old) : Promise.resolve(old())).then(function () { toast(T.copied); });
	}

	/* ---- events */
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.wbwwl-btn[data-wbwwl]'), a = e.target.closest('.wbwwl-page [data-do]');
		if (b) { e.preventDefault(); e.stopPropagation(); click(b); } else if (a) { pageClick(a, e); }
	});
	document.addEventListener('change', function (e) {
		var el = e.target, what = el.closest && el.closest('.wbwwl-page') && el.getAttribute('data-do'), d;
		if (!what) { return; }
		d = ids(el);
		if (what === 'alert') {
			send('alert', { value: el.value, on: el.checked ? 1 : '' }).then(function (r) { toast(r.msg); }).catch(function (r) { el.checked = !el.checked; failed(r); });
		} else if (what === 'qty') {
			d.value = el.value = Math.max(1, parseInt(el.value, 10) || 1);
			send('qty', d).catch(failed);
		} else if (el.value) {
			d.value = el.value;
			act(what, d);
		}
	});
	if (window.jQuery) {
		window.jQuery(document).on('found_variation reset_data hide_variation', '.variations_form', function () { setTimeout(mark, 0); });
	}
	window.addEventListener('pageshow', function (e) { if (e.persisted) { load(); } });
	document.addEventListener('visibilitychange', function () { if (!document.hidden) { load(); } });
	/* Products that a filter or "load more" adds later. */
	var wait;
	new MutationObserver(function (list) {
		if (list.some(function (m) { return m.addedNodes.length; })) { clearTimeout(wait); wait = setTimeout(mark, 100); }
	}).observe(document.documentElement, { childList: true, subtree: true });

	window.wbwwlRefresh = load;
	function start() { layout(); load(); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
}());
