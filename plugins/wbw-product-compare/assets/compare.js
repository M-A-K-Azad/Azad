/* WBW Product Compare: buttons, the bar with the chosen products, the popup and the comparison page. */
(function ($) {
	'use strict';
	var S = window.WBWPC, T = S && S.t;
	if (!S) { return; }
	function all(q, r) { return Array.prototype.slice.call((r || document).querySelectorAll(q)); }
	function el(html) { var d = document.createElement('div'); d.innerHTML = html; return d.firstElementChild; }
	function esc(s) { var d = document.createElement('i'); d.textContent = s; return d.innerHTML.replace(/"/g, '&quot;'); }
	function put(t) { var a = Array.prototype.slice.call(arguments, 1), i = 0; return t.replace(/%(?:\d\$)?[sd]/g, function () { return a[i++]; }); }

	/* ---- the comparison is a cookie: time.12_18-34 */
	function read() {
		var m = document.cookie.match(/(?:^|; )wbwpc=(\d+)\.([\d_-]*)/);
		return m ? { t: +m[1], ids: m[2] ? m[2].split('_') : [] } : { t: 0, ids: [] };
	}
	function ids() { return read().ids; }
	function write(list) {
		var old = read();
		if (old.ids.join('_') !== list.join('_')) {
			var t = Math.max(Math.floor(Date.now() / 1000), old.t + 1);
			document.cookie = 'wbwpc=' + t + '.' + list.join('_') + ';path=' + S.path + (S.dom ? ';domain=' + S.dom : '') + ';max-age=' + S.days * 86400 + ';SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
		}
		refresh();
	}

	/* Names and pictures for the bar, so it is there at once on the next page. */
	var KEEP = 'wbwpc-' + S.lang, known = {};
	try { known = JSON.parse(sessionStorage.getItem(KEEP)) || {}; } catch (e) { known = {}; }
	function learn(items) {
		(items || []).forEach(function (i) { known[i.k] = i; });
		try { sessionStorage.setItem(KEEP, JSON.stringify(known)); } catch (e) { /* private mode */ }
	}

	function send(data) {
		data.nonce = S.nonce;
		data.ids = data.ids === undefined ? ids().join('_') : data.ids;
		return new Promise(function (ok) {
			$.post(S.ajax, data).done(function (r) {
				if (!r || typeof r !== 'object') { r = { ok: false, msg: T.error }; }
				learn(r.items);
				ok(r);
			}).fail(function () { ok({ ok: false, msg: T.error, failed: true }); });
		});
	}
	/* One change after the other, so two quick clicks do not lose a product. */
	var line = Promise.resolve();
	function next(f) { line = line.then(f, f); return line; }

	/* ---- messages */
	var toast, live, timer;
	function say(text, bad, act) {
		if (!live) { live = el('<div class="wbwpc-live" role="status"></div>'); toast = el('<div class="wbwpc-toast"></div>'); }
		var home = dialog && dialog.open ? dialog : document.body;
		if (live.parentNode !== home) { home.appendChild(live); home.appendChild(toast); }
		live.textContent = '';
		setTimeout(function () { live.textContent = text; }, 50);
		clearTimeout(timer);
		if (!bad && !act && tray && !tray.hidden && home === document.body) { toast.classList.remove('is-in'); return; } /* The bar shows it already. */
		toast.innerHTML = '<span>' + esc(text) + '</span>';
		if (act) {
			var b = el('<button type="button" class="wbwpc-link">' + esc(act[0]) + '</button>');
			b.addEventListener('click', function () { toast.classList.remove('is-in'); act[1](); });
			toast.appendChild(b);
		}
		toast.classList.toggle('is-bad', !!bad);
		toast.classList.add('is-in');
		timer = setTimeout(function () { toast.classList.remove('is-in'); }, act ? 9000 : 5000);
	}

	/* ---- buttons */
	function mine(btn) {
		var k = btn.getAttribute('data-k') || btn.getAttribute('data-wbwpc');
		return ids().filter(function (i) { return i === k || (k.indexOf('-') < 0 && i.split('-')[0] === k); });
	}
	function mark() {
		var n = ids().length;
		all('.wbwpc-btn').forEach(function (b) {
			var on = mine(b).length > 0, t = b.querySelector('.wbwpc-tx');
			b.classList.toggle('is-in', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
			if (t) { t.textContent = t.getAttribute(on ? 'data-on' : 'data-off'); }
		});
		all('.wbwpc-num').forEach(function (x) { x.textContent = n; x.hidden = !n; });
	}
	function name(k) { return known[k] ? known[k].n : ''; }
	function add(btn, fresh) {
		var k = btn.getAttribute('data-k') || btn.getAttribute('data-wbwpc');
		btn.setAttribute('aria-busy', 'true');
		return next(function () {
			return send({ 'do': 'add', item: k, fresh: fresh ? 1 : '' }).then(function (r) {
				btn.removeAttribute('aria-busy');
				if (!r.ok) {
					say(r.msg, true, r.why === 'other' ? [T.fresh, function () { add(btn, true); }] : r.why === 'full' ? [T.view, open] : null);
					return;
				}
				var list = r.ids ? r.ids.split('_') : [];
				write(list);
				if (S.after === 'open' && list.length > 1) { open(); } else { say(r.msg, false, tray && !tray.hidden ? null : [T.view, open]); }
			});
		});
	}
	function drop(list) {
		next(function () {
			var gone = list.map(name).filter(Boolean).join(', ');
			write(ids().filter(function (i) { return list.indexOf(i) < 0; }));
			say(gone ? put(T.gone, gone) : T.cleared);
		});
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.wbwpc-btn');
		if (!b || b.getAttribute('data-wbwpc') === '0') { return; }
		e.preventDefault();
		e.stopPropagation(); /* Some themes make the whole card a link. */
		if (b.hasAttribute('aria-busy')) { return; }
		var now = mine(b);
		if (!now.length) { add(b); } else if (S.again === 'open') { open(); } else { drop(now); }
	}, true);

	/* The chosen variation is what gets compared. */
	function button(form) {
		var id = form.getAttribute('data-product_id'), box = form.closest('.wbwqv-product, div.product') || document;
		return all('.wbwpc-single .wbwpc-btn', box).filter(function (b) { return b.getAttribute('data-wbwpc') === id; });
	}
	$(document.body).on('found_variation', 'form.variations_form', function (e, v) {
		button(this).forEach(function (b) { b.setAttribute('data-k', b.getAttribute('data-wbwpc') + '-' + v.variation_id); });
		mark();
	}).on('reset_data', 'form.variations_form', function () {
		button(this).forEach(function (b) { b.removeAttribute('data-k'); });
		mark();
	});

	/* ---- bar or round button */
	var tray, round, phone = window.matchMedia('(max-width:640px)');
	function own() { return document.querySelector('.wbwpc-page[data-view=own]'); }
	function chosen() {
		if (S.tray === 'none') { return; }
		var list = ids(), kind = S.mTray === 'round' && phone.matches && S.tray === 'bar' ? 'right' : S.tray, page = all('.wbwpc-page[data-view=own]').some(function (p) { return !p.closest('.wbwpc-dialog'); }), off = !list.length || page;
		if (!tray) {
			tray = el('<div class="wbwpc-tray" role="region" hidden><ul></ul><span class="wbwpc-tray-of"></span><button type="button" class="button wbwpc-b" data-go></button><button type="button" class="wbwpc-link" data-all></button></div>');
			tray.setAttribute('aria-label', T.bar);
			tray.querySelector('[data-go]').textContent = T.go;
			tray.querySelector('[data-all]').textContent = T.clear;
			round = el('<button type="button" class="wbwpc-round" hidden>' + S.icon + '<span class="wbwpc-num"></span></button>');
			round.setAttribute('aria-label', T.view);
			document.body.appendChild(tray);
			document.body.appendChild(round);
			round.addEventListener('click', open);
			tray.addEventListener('click', function (e) {
				var x = e.target.closest('[data-rm]');
				if (x) { drop([x.getAttribute('data-rm')]); } else if (e.target.closest('[data-go]')) { open(); } else if (e.target.closest('[data-all]')) { drop(ids()); }
			});
		}
		if (list.some(function (k) { return !known[k]; }) && !chosen.asked) {
			chosen.asked = true;
			next(function () { return send({ 'do': 'list' }).then(function (r) { if (r.ok) { write(r.ids ? r.ids.split('_') : []); } }); });
		}
		round.className = 'wbwpc-round is-' + kind;
		round.hidden = off || kind === 'bar';
		round.querySelector('.wbwpc-num').textContent = list.length;
		tray.hidden = off || kind !== 'bar';
		var html = list.map(function (k) {
			var i = known[k];
			return i ? '<li><a href="' + esc(i.u) + '" title="' + esc(i.n) + '"><img src="' + esc(i.i) + '" alt="' + esc(i.n) + '"></a><button type="button" class="wbwpc-x" data-rm="' + k + '" aria-label="' + esc(put(T.remove, i.n)) + '">×</button></li>' : '';
		}).join('');
		if (tray.wbwpcHtml !== html) { tray.querySelector('ul').innerHTML = html; tray.wbwpcHtml = html; }
		tray.querySelector('.wbwpc-tray-of').textContent = S.limit ? put(T.of, list.length, S.max) : '';
		space();
	}
	/* The end of the page and the messages stay above the bar; the bar stays above the phone menu of Storefront. */
	function space() {
		var menu = document.querySelector('.storefront-handheld-footer-bar'), low = menu && getComputedStyle(menu).display !== 'none' ? menu.offsetHeight : 0, h = tray && !tray.hidden ? tray.offsetHeight : 0, s = document.documentElement.style;
		s.setProperty('--wbwpc-low', low + 'px');
		s.setProperty('--wbwpc-up', (h ? h + low : round && !round.hidden ? 70 + low : low) + 'px');
		document.body.style.paddingBottom = h ? h + low + 'px' : '';
	}

	/* ---- popup */
	var dialog, from;
	function open() {
		if (own() && !own().closest('.wbwpc-dialog')) { own().scrollIntoView({ block: 'start' }); return; }
		if (!S.popup || !window.HTMLDialogElement) { location.href = S.page; return; }
		if (!dialog) {
			dialog = el('<dialog class="wbwpc-dialog" aria-labelledby="wbwpc-dt"><div class="wbwpc-dialog-h"><h2 id="wbwpc-dt"></h2><button type="button" class="wbwpc-x" data-close>×</button></div><div class="wbwpc-page" data-view="own" data-ids="-" data-layout=""></div></dialog>');
			dialog.querySelector('h2').textContent = T.title;
			dialog.querySelector('[data-close]').setAttribute('aria-label', T.close);
			document.body.appendChild(dialog);
			dialog.addEventListener('click', function (e) {
				var r = dialog.getBoundingClientRect(), out = e.target === dialog && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom);
				if (out || e.target.closest('[data-close]')) { dialog.close(); }
			});
			dialog.addEventListener('close', function () {
				document.documentElement.style.overflow = '';
				if (from && from.isConnected) { from.focus(); }
				chosen();
			});
		}
		if (dialog.open) { return; }
		from = document.activeElement;
		dialog.querySelector('.wbwpc-page').innerHTML = '<p class="wbwpc-loading">' + esc(T.load) + '</p>';
		dialog.showModal();
		document.documentElement.style.overflow = 'hidden';
		load(dialog.querySelector('.wbwpc-page'));
	}
	$(document).on('click', '.wbwpc-count', function (e) {
		if (e.ctrlKey || e.metaKey || e.shiftKey || e.button || !S.popup) { return; }
		e.preventDefault();
		open();
	});

	/* ---- comparison */
	var state = {};
	try { state = JSON.parse(localStorage.getItem('wbwpc-view')) || {}; } catch (e) { state = {}; }
	function load(box) {
		var want = ids().join('_'), page = !box.closest('.wbwpc-dialog');
		box.classList.add('is-busy');
		return send({ 'do': 'table', table: 1, layout: box.getAttribute('data-layout'), page: page ? 1 : '' }).then(function (r) {
			box.classList.remove('is-busy');
			if (r.html === undefined) { if (!box.querySelector('.wbwpc-wrap')) { box.innerHTML = ''; } say(r.msg || T.error, true); return; }
			if (want !== ids().join('_')) { return load(box); }
			box.innerHTML = r.html;
			box.setAttribute('data-ids', r.ids);
			saved(r);
			write(r.ids ? r.ids.split('_') : []);
			dress(box);
		});
	}
	function saved(r) { if (r.mine !== undefined) { all('.wbwpc-mine').forEach(function (m) { m.innerHTML = r.mine; }); } }
	/* Switches as the shopper left them, and a scroll box only where the table is too wide. */
	function dress(box) {
		var w = box.querySelector('.wbwpc-wrap');
		if (!w) { return; }
		all('[data-sw]', box).forEach(function (i) {
			var k = i.getAttribute('data-sw');
			if (state[k] !== undefined) { i.checked = state[k]; }
			w.classList.toggle('is-' + k, i.checked);
		});
		var note = box.querySelector('.wbwpc-allsame'), f = all('.wbwpc-f', w).filter(function (x) { return !x.closest('thead'); });
		if (note) { note.hidden = !(w.classList.contains('is-only') && f.length && f.every(function (x) { return x.classList.contains('is-same') || x.classList.contains('wbwpc-f-cart'); })); }
		w.classList.remove('is-wide');
		var t = w.querySelector('table');
		w.classList.toggle('is-wide', !!t && (t.offsetWidth > w.clientWidth + 1 || (caged(w) && t.offsetHeight > window.innerHeight)));
		var bar = document.getElementById('wpadminbar');
		if (!box.closest('.wbwpc-dialog')) { w.style.setProperty('--wbwpc-top', (bar && getComputedStyle(bar).position === 'fixed' ? bar.offsetHeight : 0) + 'px'); }
	}
	/* Some themes cut off what sticks out of the page. Names cannot stay in view there, so the table gets its own box. */
	function caged(w) {
		if (w.closest('.wbwpc-dialog')) { return false; }
		for (var p = w.parentNode; p && p !== document.body; p = p.parentNode) { if (/auto|scroll|hidden/.test(getComputedStyle(p).overflow)) { return true; } }
		return false;
	}
	/* On the picture: below a badge, heart or other button that has the same corner. */
	function corners() {
		all('.wbwpc-p-left .wbwpc-btn, .wbwpc-p-right .wbwpc-btn').forEach(function (b) {
			var w = b.closest('.wbwpc'), card = w.closest('li, .product') || w.parentNode;
			w.style.marginTop = '';
			var me = b.getBoundingClientRect(), down = 0;
			if (!me.width) { return; }
			all('.wbwpb-b, .wbwwl-btn, .wbwqv-btn, .onsale, .wc-block-components-product-sale-badge, .ast-on-card-button', card).map(function (o) { return o.getBoundingClientRect(); }).sort(function (x, y) { return x.top - y.top; }).forEach(function (o) {
				if (o.width && o.height && o.left < me.right && o.right > me.left && o.top < me.bottom + down && o.bottom > me.top + down) { down = o.bottom - me.top + 6; }
			});
			if (down && down < 160) { w.style.marginTop = down + 'px'; }
		});
	}
	function refresh() {
		mark();
		chosen();
		var want = ids().join('_');
		all('.wbwpc-page[data-view=own]').forEach(function (p) {
			var d = p.closest('.wbwpc-dialog');
			if (p.getAttribute('data-ids') !== want && !p.classList.contains('is-busy') && (!d || d.open)) { load(p); }
		});
	}
	function toggle(box, q, b) {
		var p = box.querySelector(q), on = p.hidden;
		all('.wbwpc-share, .wbwpc-saving', box).forEach(function (x) { x.hidden = true; });
		all('[aria-expanded]', box).forEach(function (x) { x.setAttribute('aria-expanded', 'false'); });
		p.hidden = !on;
		b.setAttribute('aria-expanded', on ? 'true' : 'false');
		if (on) { var i = p.querySelector('input'); i.focus(); i.select(); }
	}
	function print(box) {
		var p = el('<div class="wbwpc-print"></div>');
		p.appendChild(box.querySelector('.wbwpc-wrap').cloneNode(true));
		document.body.appendChild(p);
		document.body.classList.add('wbwpc-printing');
		window.addEventListener('afterprint', function () { document.body.classList.remove('wbwpc-printing'); p.remove(); }, { once: true });
		window.print();
	}
	function copy(box) {
		var i = box.querySelector('.wbwpc-share input');
		i.select();
		function old() { var ok = false; try { ok = document.execCommand('copy'); } catch (e) { ok = false; } if (ok) { say(T.copied, false, null); } else { window.prompt(T.copy, i.value); } }
		if (navigator.clipboard) { navigator.clipboard.writeText(i.value).then(function () { say(T.copied); }, old); } else { old(); }
	}
	document.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('.wbwpc-page button, .wbwpc-mine button');
		if (!t) { return; }
		var box = t.closest('.wbwpc-page'), act = t.getAttribute('data-do');
		if (t.hasAttribute('data-rm')) { drop([t.getAttribute('data-rm')]);
		} else if (t.hasAttribute('data-src')) {
			var img = t.closest('.wbwpc-top').querySelector('.wbwpc-img');
			img.removeAttribute('srcset');
			img.src = t.getAttribute('data-src');
			all('button', t.parentNode).forEach(function (b) { b.setAttribute('aria-pressed', b === t ? 'true' : 'false'); });
		} else if (t.hasAttribute('data-open')) {
			write(t.getAttribute('data-open').split('_'));
			if (own()) { own().scrollIntoView({ block: 'start' }); }
		} else if (t.hasAttribute('data-del')) {
			next(function () { return send({ 'do': 'forget', id: t.getAttribute('data-del') }).then(function (r) { saved(r); say(r.msg, !r.ok); }); });
		} else if (act === 'share') { toggle(box, '.wbwpc-share', t);
		} else if (act === 'save') { toggle(box, '.wbwpc-saving', t);
		} else if (act === 'copy') { copy(box);
		} else if (act === 'print') { print(box);
		} else if (act === 'clear') { drop(ids());
		} else if (act === 'take') { write(box.getAttribute('data-ids').split('_')); location.href = S.page; }
	});
	document.addEventListener('submit', function (e) {
		if (!e.target.classList.contains('wbwpc-saving')) { return; }
		e.preventDefault();
		var form = e.target;
		next(function () {
			return send({ 'do': 'save', name: form.elements.name.value }).then(function (r) {
				saved(r);
				say(r.msg, !r.ok);
				if (r.ok) { form.hidden = true; form.elements.name.value = ''; all('[data-do=save]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); }); }
			});
		});
	});
	document.addEventListener('change', function (e) {
		var k = e.target.getAttribute && e.target.getAttribute('data-sw');
		if (!k) { return; }
		state[k] = e.target.checked;
		try { localStorage.setItem('wbwpc-view', JSON.stringify(state)); } catch (x) { /* private mode */ }
		all('.wbwpc-page').forEach(dress);
	});

	/* ---- start, and lists that change later */
	function start() {
		refresh();
		corners();
		window.addEventListener('load', corners);
		setTimeout(corners, 900); /* After other plugins have placed theirs. */
		all('.wbwpc-page').forEach(dress);
		var due;
		window.addEventListener('resize', function () { clearTimeout(due); due = setTimeout(function () { corners(); chosen(); all('.wbwpc-page').forEach(dress); }, 120); });
		window.addEventListener('pageshow', function (e) { if (e.persisted) { refresh(); } });
		window.addEventListener('focus', refresh); /* Changed in another tab. */
		if (window.MutationObserver) {
			var soon;
			new MutationObserver(function (l) {
				if (l.some(function (m) { return Array.prototype.some.call(m.addedNodes, function (n) { return n.nodeType === 1 && (n.matches('.wbwpc, .wbwpc-count') || n.querySelector('.wbwpc-btn, .wbwpc-count, .wbwpc-page')); }); })) { clearTimeout(soon); soon = setTimeout(function () { mark(); corners(); all('.wbwpc-page').forEach(dress); }, 60); }
			}).observe(document.body, { childList: true, subtree: true });
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.wbwpcRefresh = refresh;
})(jQuery);
