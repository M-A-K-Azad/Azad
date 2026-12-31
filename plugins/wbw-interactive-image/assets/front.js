/* WBW Interactive Image: small windows, large windows, linked pictures, lists, lines, and dragging in the editor */
(function () {
	'use strict';
	var T = window.wbwiiData || {}, $ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }, timer = null, seen = {};
	function up(e, s) { return e && e.closest ? e.closest(s) : null; }
	function editing() { return !!document.body && document.body.classList.contains('elementor-editor-active'); }
	function tipOf(pt) { return pt._tip || (pt._tip = $('.wbwii-tip', pt)[0]) || null; }
	function dot(pt) { return pt.querySelector('.wbwii-dot'); }
	function phone() { return window.matchMedia('(max-width:767px)').matches; }
	function stay(pt) { return pt._stay || (pt.contains(document.activeElement) && document.activeElement.matches(':focus-visible')); }

	/* ---------------------------------------------------------------- small window */
	/* The wished side if there is room, else the side with the most room; then it is moved into the screen. */
	function place(pt) {
		var tip = tipOf(pt);
		if (!tip || !pt.classList.contains('is-open')) { return; }
		tip.style.top = tip.style.left = '0px';
		var d = dot(pt).getBoundingClientRect(), o = pt.getBoundingClientRect(), t = tip.getBoundingClientRect(), W = document.documentElement.clientWidth, H = window.innerHeight, g = parseFloat(getComputedStyle(tip).getPropertyValue('--ii-gap')) || 14, at = pt.dataset.at;
		var box = up(pt, '.wbwii-stage').getBoundingClientRect(), rtl = getComputedStyle(pt).direction === 'rtl';
		var room = { top: d.top - t.height - g, bottom: H - d.bottom - t.height - g, left: d.left - t.width - g, right: W - d.right - t.width - g };
		var other = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' }, order;
		if (at === 'auto') {
			order = d.top - box.top > box.height * 0.45 ? ['top', 'bottom'] : ['bottom', 'top'];
			order = order.concat(rtl ? ['left', 'right'] : ['right', 'left']);
		} else { order = [at, other[at]].concat(at === 'top' || at === 'bottom' ? ['right', 'left'] : ['top', 'bottom']); }
		var side = order.filter(function (s) { return room[s] >= 6; })[0];
		if (!side) { side = room.top > room.bottom ? 'top' : 'bottom'; }
		var x, y, cx = d.left + d.width / 2, cy = d.top + d.height / 2;
		if (side === 'top' || side === 'bottom') {
			x = Math.max(8, Math.min(W - t.width - 8, cx - t.width / 2));
			y = side === 'top' ? d.top - t.height - g : d.bottom + g;
			tip.style.setProperty('--a', Math.max(18, Math.min(t.width - 18, cx - x)) + 'px');
		} else {
			y = Math.max(8, Math.min(H - t.height - 8, cy - t.height / 2));
			y = Math.max(cy - t.height + 18, Math.min(cy - 18, y));
			x = side === 'left' ? d.left - t.width - g : d.right + g;
			tip.style.setProperty('--a', Math.max(18, Math.min(t.height - 18, cy - y)) + 'px');
		}
		tip.dataset.side = side;
		// t.left: where 0/0 is, also with a border around the point.
		tip.style.left = x - t.left + 'px';
		tip.style.top = y - t.top + 'px';
		return o;
	}
	function mark(root, i, on) {
		$('[data-row="' + i + '"]', root).forEach(function (r) { r.classList.toggle('is-on', on); });
	}
	function shut(pt, focus) {
		var d = dot(pt);
		if (!pt.classList.contains('is-open')) { return; }
		pt.classList.remove('is-open');
		pt._stay = false;
		if (d.hasAttribute('aria-expanded')) { d.setAttribute('aria-expanded', 'false'); }
		mark(up(pt, '.wbwii'), pt.dataset.i, false);
		if (focus) { d.focus({ preventScroll: true }); }
	}
	function shutAll(but) { $('.wbwii-pt.is-open').forEach(function (p) { if (p !== but) { shut(p); } }); }
	function open(pt, keep) {
		var root = up(pt, '.wbwii'), tip = tipOf(pt), d = dot(pt);
		clearTimeout(timer);
		if (!tip) { return; }
		shutAll(pt);
		if (keep) { pt._stay = true; }
		if (root.hasAttribute('data-sheet') && phone() && keep) { big(pt, true); return; }
		pt.classList.add('is-open');
		if (d.hasAttribute('aria-expanded')) { d.setAttribute('aria-expanded', 'true'); }
		mark(root, pt.dataset.i, true);
		place(pt);
		$('img', tip).forEach(function (i) { if (!i.complete) { i.addEventListener('load', function () { place(pt); }, { once: true }); } });
		if (editing()) { seen[root.dataset.id] = pt.dataset.i; }
	}

	/* ---------------------------------------------------------------- large window, and the bottom of the screen */
	function dialog(root) {
		var d = root._dlg, x;
		if (d) { return d; }
		d = document.createElement('dialog');
		x = document.createElement('button');
		x.type = 'button';
		x.className = 'wbwii-x';
		x.dataset.x = '';
		x.setAttribute('aria-label', T.close || 'Close');
		x.innerHTML = '<svg class="wbwii-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
		d.appendChild(x);
		root.appendChild(d);
		d.addEventListener('close', function () { back(d); });
		d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
		root._dlg = d;
		return d;
	}
	function back(d) {
		var pt = d._pt;
		if (!pt) { return; }
		d._pt = null;
		if (tipOf(pt)) { pt.appendChild(tipOf(pt)); }
		mark(up(pt, '.wbwii'), pt.dataset.i, false);
		pt._stay = false;
		if (!d._go) { dot(pt).focus({ preventScroll: true }); }
	}
	function big(pt, sheet) {
		var root = up(pt, '.wbwii'), d = dialog(root), tip = tipOf(pt), title;
		if (!tip || !d.showModal) { return; }
		shutAll();
		if (d._pt) { d._go = true; back(d); d._go = false; }
		d.className = sheet ? 'is-sheet' : 'is-big';
		title = tip.querySelector('.wbwii-title');
		d.setAttribute('aria-label', title ? title.textContent : dot(pt).textContent.trim());
		d.appendChild(tip);
		d._pt = pt;
		d.scrollTop = 0;
		if (!d.open) { d.showModal(); }
		mark(root, pt.dataset.i, true);
	}

	/* ---------------------------------------------------------------- points in order, linked pictures */
	function shown(pt) { return getComputedStyle(pt).display !== 'none'; }
	function step(pt, by) {
		var all = $('.wbwii-pt', up(pt, '.wbwii-stage')).filter(function (p) { return shown(p) && tipOf(p); }), to = all[(all.indexOf(pt) + by + all.length) % all.length], root = up(pt, '.wbwii'), d = root._dlg, b;
		if (d && d.open) { big(to, d.className === 'is-sheet'); b = tipOf(to).querySelector('[data-go="' + by + '"]'); if (b) { b.focus(); } return; }
		open(to, true);
		b = tipOf(to).querySelector('[data-go="' + by + '"]');
		if (b) { b.focus({ preventScroll: true }); }
		b = tipOf(to).getBoundingClientRect();
		if (b.top < 0 || b.bottom > window.innerHeight) { dot(to).scrollIntoView({ block: 'center', behavior: 'smooth' }); setTimeout(function () { place(to); }, 450); }
	}
	function scene(root, n, focus, dir) {
		var all = $('.wbwii-scene', root), to = all[n], old = all.filter(function (s) { return !s.hidden; })[0], tabs = $('[role=tab]', root);
		if (!to || to === old) { return; }
		shutAll();
		all.forEach(function (s) { s.hidden = s !== to; s.classList.remove('is-new'); });
		to.style.setProperty('--dir', dir || (all.indexOf(old) < n ? 1 : -1));
		void to.offsetWidth;
		to.classList.add('is-new');
		tabs.forEach(function (t, i) { t.setAttribute('aria-selected', i === n); t.tabIndex = i === n ? 0 : -1; });
		$('.wbwii-stage', to).forEach(fit);
		if (focus) { to.focus({ preventScroll: true }); }
	}

	/* ---------------------------------------------------------------- shape, points outside of a cut picture */
	/* Labels do not stand out of the picture. */
	function inside(p, box) {
		var d = dot(p), r, x;
		d.style.setProperty('--in', '0px');
		r = d.getBoundingClientRect();
		x = r.left < box.left + 4 ? box.left + 4 - r.left : r.right > box.right - 4 ? box.right - 4 - r.right : 0;
		if (x && r.width < box.width) { d.style.setProperty('--in', x + 'px'); }
	}
	function fit(st) {
		var img = st.querySelector('.wbwii-pic img'), box = st.getBoundingClientRect();
		if (st.hasAttribute('data-measure') && img && img.naturalWidth) {
			st.style.setProperty(st.classList.contains('has-phone') && phone() ? '--ii-rm' : '--ii-rd', (img.naturalWidth / img.naturalHeight).toFixed(4));
			box = st.getBoundingClientRect();
		}
		if (!box.width) { return; }
		if (!img) { return; }
		var over = img.getBoundingClientRect(), cut = over.width > box.width + 1 || over.height > box.height + 1;
		$('.wbwii-pt', st).forEach(function (p) {
			p.classList.remove('is-out');
			if (/s-(text|price)/.test(p.className)) { inside(p, box); }
			if (!cut) { return; }
			var r = p.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
			p.classList.toggle('is-out', x < box.left - 1 || x > box.right + 1 || y < box.top - 1 || y > box.bottom + 1);
		});
	}

	/* ---------------------------------------------------------------- labelled picture: lines */
	function lines(root) {
		var svg = root.querySelector('.wbwii-lines'), frame, box;
		if (!svg) { return; }
		svg.textContent = '';
		if (getComputedStyle(svg).display === 'none') { return; }
		frame = up(svg, '.wbwii-frame');
		box = frame.getBoundingClientRect();
		$('.wbwii-lab', frame).forEach(function (l) {
			var pt = frame.querySelector('.wbwii-pt[data-i="' + l.dataset.row + '"]');
			if (!pt || !shown(pt) || !shown(l)) { return; }
			var left = !!up(l, '.is-l'), d = dot(pt).getBoundingClientRect(), t = l.querySelector('.wbwii-title').getBoundingClientRect(), n = l.getBoundingClientRect(), p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
			var card = root.classList.contains('note-card'), x1 = (left ? n.right : n.left) - box.left + (card ? 0 : left ? 8 : -8), y1 = (card ? n.top + n.height / 2 : t.top + Math.min(t.height / 2, 14)) - box.top, x2 = d.left + d.width / 2 - box.left, y2 = d.top + d.height / 2 - box.top, len = Math.hypot(x2 - x1, y2 - y1) || 1, r = d.width / 2, mid;
			if (root.classList.contains('line-bend')) {
				mid = left ? Math.min(x1 + 26, x2 - r) : Math.max(x1 - 26, x2 + r);
				len = Math.hypot(x2 - mid, y2 - y1) || 1;
				p.setAttribute('d', 'M' + x1 + ' ' + y1 + 'H' + mid + 'L' + (x2 - (x2 - mid) / len * r) + ' ' + (y2 - (y2 - y1) / len * r));
			} else { p.setAttribute('d', 'M' + x1 + ' ' + y1 + 'L' + (x2 - (x2 - x1) / len * r) + ' ' + (y2 - (y2 - y1) / len * r)); }
			svg.appendChild(p);
		});
	}

	/* ---------------------------------------------------------------- cart */
	function add(id) {
		var f = new FormData();
		f.append('product_id', id);
		f.append('quantity', 1);
		return fetch(T.add, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			if (!r || r.error || !r.fragments) { throw r; }
			return r;
		});
	}
	function told(r, b) {
		if (window.jQuery) { window.jQuery(document.body).trigger('added_to_cart', [r.fragments, r.cart_hash, window.jQuery(b)]); } else {
			Object.keys(r.fragments).forEach(function (s) { $(s).forEach(function (o) { o.outerHTML = r.fragments[s]; }); });
		}
	}
	function buy(b, ids) {
		var t = b.querySelector('[data-t]'), old = b._old || (b._old = t.innerHTML), say = up(b, '.wbwii').querySelector('[data-say]'), last = null, bad = 0;
		if (b.getAttribute('aria-busy') === 'true') { return; }
		b.setAttribute('aria-busy', 'true');
		t.textContent = T.busy;
		ids.reduce(function (p, id) { return p.then(function () { return add(id).then(function (r) { last = r; }, function () { bad++; }); }); }, Promise.resolve()).then(function () {
			b.removeAttribute('aria-busy');
			if (last) { told(last, b); }
			t.textContent = bad ? T.fail : T.done;
			if (say) {
				say.textContent = bad ? T.fail : T.done + '. ';
				if (last && T.cart) { var a = document.createElement('a'); a.href = T.cart; a.textContent = T.toCart; say.appendChild(document.createTextNode(' ')); say.appendChild(a); }
			}
			clearTimeout(b._t);
			b._t = setTimeout(function () { t.innerHTML = old; }, 4000);
		});
	}

	/* ---------------------------------------------------------------- mouse, finger, keyboard */
	var kind = 'mouse';
	document.addEventListener('pointerdown', function (e) { kind = e.pointerType || 'mouse'; }, true);
	document.addEventListener('pointerover', function (e) {
		var pt = up(e.target, '.wbwii-pt'), row = up(e.target, '[data-row]'), root;
		if (e.pointerType === 'touch') { return; }
		if (pt) {
			root = up(pt, '.wbwii');
			clearTimeout(timer);
			if (up(pt, '.wbwii-notes')) { mark(root, pt.dataset.i, true); pt.classList.add('is-on'); return; }
			if (root.dataset.on === 'hover' && !pt.classList.contains('is-open') && !up(e.target, '.wbwii-tip') && !(root._dlg && root._dlg.open)) { open(pt); }
		} else if (row) {
			$('.wbwii-pt[data-i="' + row.dataset.row + '"]', up(row, '.wbwii')).forEach(function (p) { row.classList.add('is-on'); if (up(p, '.wbwii-notes')) { p.classList.add('is-on'); } else if (!p.classList.contains('is-open')) { p.classList.add('is-hint'); } });
		}
	});
	document.addEventListener('pointerout', function (e) {
		var pt = up(e.target, '.wbwii-pt'), row = up(e.target, '[data-row]'), to = e.relatedTarget;
		if (pt && !(to && pt.contains(to))) {
			if (up(pt, '.wbwii-notes')) { mark(up(pt, '.wbwii'), pt.dataset.i, false); pt.classList.remove('is-on'); } else if (e.pointerType !== 'touch' && pt.classList.contains('is-open') && !stay(pt)) {
				clearTimeout(timer);
				timer = setTimeout(function () { if (!pt.matches(':hover')) { shut(pt); } }, 180);
			}
		}
		if (row && !(to && row.contains(to))) {
			$('.wbwii-pt[data-i="' + row.dataset.row + '"]', up(row, '.wbwii')).forEach(function (p) { p.classList.remove('is-on', 'is-hint'); if (!p.classList.contains('is-open')) { row.classList.remove('is-on'); } });
		}
	});
	document.addEventListener('focusin', function (e) {
		var pt = up(e.target, '.wbwii-pt'), root = up(pt, '.wbwii');
		if (pt && root.dataset.on === 'hover' && e.target === dot(pt) && e.target.matches(':focus-visible') && !(root.hasAttribute('data-sheet') && phone())) { open(pt); }
		$('.wbwii-pt.is-open').forEach(function (p) { if (p !== pt && !p._stay && !p.matches(':hover')) { shut(p); } });
	});
	document.addEventListener('keydown', function (e) {
		var o, tab = up(e.target, '.wbwii [role=tab]'), all, n;
		if (e.key === 'Escape') {
			o = $('.wbwii-pt.is-open')[0];
			if (o) { shut(o, o.contains(document.activeElement)); }
		}
		if (tab) {
			all = $('[role=tab]', tab.parentNode);
			n = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
			if (n && getComputedStyle(tab).direction === 'rtl' && e.key.length > 9) { n = -n; }
			n = e.key === 'Home' ? 0 : e.key === 'End' ? all.length - 1 : n ? (all.indexOf(tab) + n + all.length) % all.length : -1;
			if (n > -1) { e.preventDefault(); scene(up(tab, '.wbwii'), n); all[n].focus(); }
		}
	});
	document.addEventListener('click', function (e) {
		var c = e.target, root = up(c, '.wbwii'), d = up(c, '.wbwii-dot'), pt = up(c, '.wbwii-pt'), dlg = up(c, '.wbwii dialog'), b, act, was;
		if (!pt && !dlg) { shutAll(); }
		if (!root) { return; }
		if (dlg && dlg._pt) { pt = dlg._pt; }
		if (up(c, '[data-x]')) { if (dlg) { dlg.close(); } else if (pt) { shut(pt, true); } return; }
		if ((b = up(c, '[data-go]')) && pt) { step(pt, +b.dataset.go); return; }
		if ((b = up(c, '[role=tab]'))) { scene(root, +b.dataset.scene); return; }
		if ((b = up(c, '[data-step]'))) {
			act = $('.wbwii-scene', root);
			was = act.indexOf(act.filter(function (s) { return !s.hidden; })[0]);
			scene(root, (was + +b.dataset.step + act.length) % act.length, false, +b.dataset.step);
			return;
		}
		if ((b = up(c, '[data-addall]')) && T.add) { buy(b, b.dataset.addall.split(',')); return; }
		if ((b = up(c, '[data-add]')) && T.add && !e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); if (!editing()) { buy(b, [b.dataset.add]); } return; }
		if (!d || !pt || up(pt, '.wbwii-notes')) { return; }
		act = pt.dataset.act;
		was = pt.classList.contains('is-open');
		if (editing()) { e.preventDefault(); if (pt._drag) { return; } open(pt, true); return; }
		if (act === 'link') { // With a finger, the first touch shows what is behind the link.
			if (kind === 'touch' && e.detail && tipOf(pt) && !was) { e.preventDefault(); open(pt, true); }
			return;
		}
		if (act === 'window') { big(pt); return; }
		if (act === 'scene') { scene(root, +pt.dataset.to - 1, true); return; }
		if (was && pt._stay) { shut(pt); } else { open(pt, true); }
	});
	var tick = 0;
	function again() {
		if (tick) { return; }
		tick = requestAnimationFrame(function () { tick = 0; $('.wbwii-pt.is-open').forEach(place); });
	}
	window.addEventListener('resize', again);

	/* ---------------------------------------------------------------- editor: drag points, double-click to add one */
	function edit(root) {
		var host = up(root, '.elementor-element'), top = window.parent, box, live = null;
		function group() { box = top.elementor && top.elementor.getContainer(host.dataset.id); return box && box.repeaters && box.repeaters.points; }
		function mode() { var m = top.elementor.channels.deviceMode.request('currentMode'); return m && m !== 'desktop' ? '_' + m : ''; }
		function where(e, st) {
			var r = $('.wbwii-pic img', st)[0].getBoundingClientRect(), f = function (n) { return Math.round(Math.max(0, Math.min(100, n)) * 10) / 10; };
			return { x: f((e.clientX - r.left) / r.width * 100), y: f((e.clientY - r.top) / r.height * 100) };
		}
		root.addEventListener('pointerdown', function (e) {
			var d = up(e.target, '.wbwii-dot'), pt = up(d, '.wbwii-pt');
			if (!pt || e.button) { return; }
			e.preventDefault();
			e.stopPropagation();
			pt._drag = false;
			live = { pt: pt, st: up(pt, '.wbwii-stage'), x: e.clientX, y: e.clientY };
			d.setPointerCapture(e.pointerId);
		});
		root.addEventListener('pointermove', function (e) {
			if (!live || (!live.on && Math.hypot(e.clientX - live.x, e.clientY - live.y) < 5)) { return; }
			live.on = live.pt._drag = true;
			shut(live.pt);
			live.to = where(e, live.st);
			live.pt.style.setProperty('--ii-x', live.to.x);
			live.pt.style.setProperty('--ii-y', live.to.y);
			lines(root);
		});
		root.addEventListener('pointerup', function () {
			var l = live, g, set = {}, s;
			live = null;
			if (!l || !l.on) { return; }
			g = group();
			if (!g || !g.children[+l.pt.dataset.i]) { return; }
			s = mode();
			set['x' + s] = { unit: '%', size: l.to.x, sizes: [] };
			set['y' + s] = { unit: '%', size: l.to.y, sizes: [] };
			top.$e.run('document/elements/settings', { container: g.children[+l.pt.dataset.i], settings: set, options: { external: true } });
			setTimeout(function () { l.pt._drag = false; }, 50);
		});
		root.addEventListener('dblclick', function (e) {
			var st = up(e.target, '.wbwii-stage'), pos, sc, model;
			if (!st || up(e.target, '.wbwii-pt') || !group()) { return; }
			pos = where(e, st);
			model = { title: T.newp || '', x: { unit: '%', size: pos.x, sizes: [] }, y: { unit: '%', size: pos.y, sizes: [] } };
			sc = up(st, '.wbwii-scene');
			if (sc) { model.scene = +sc.dataset.pic + 1; }
			top.$e.run('document/repeater/insert', { container: box, name: 'points', model: model });
		});
	}

	/* ---------------------------------------------------------------- start */
	var eye = 'IntersectionObserver' in window ? new IntersectionObserver(function (l) {
		l.forEach(function (x) { if (x.isIntersecting) { eye.unobserve(x.target); up(x.target, '.wbwii').classList.remove('is-wait'); up(x.target, '.wbwii').classList.add('is-in'); } });
	}, { threshold: 0.3 }) : null;
	var size = 'ResizeObserver' in window ? new ResizeObserver(function (l) {
		l.forEach(function (x) { var r = up(x.target, '.wbwii'); fit(x.target); if (r) { lines(r); } });
		again();
	}) : null;

	function init(root) {
		$('.wbwii', root).forEach(function (b) {
			var host = up(b, '.elementor-element'), first;
			if (b.dataset.ready) { return; }
			b.dataset.ready = '1';
			b.dataset.id = host ? host.dataset.id : '';
			$('.wbwii-stage', b).forEach(function (s) {
				fit(s);
				if (size) { size.observe(s); }
				$('.wbwii-pic img', s).forEach(function (i) { i.addEventListener('load', function () { fit(s); lines(b); }); });
			});
			lines(b);
			if (document.fonts && document.fonts.ready) { document.fonts.ready.then(function () { lines(b); }); }
			if (editing()) {
				edit(b);
				first = b.querySelector('.wbwii-pt[data-i="' + seen[b.dataset.id] + '"]');
				if (first && !up(b, '.wbwii-notes')) { open(first, true); }
				return;
			}
			if (/(^| )en-/.test(b.className) && eye && $('.wbwii-stage', b)[0]) { b.classList.add('is-wait'); eye.observe($('.wbwii-stage', b)[0]); }
			if (b.dataset.open) {
				first = $('.wbwii-stage', b).filter(function (s) { return s.offsetWidth; })[0];
				first = first && first.querySelector('.wbwii-pt[data-n="' + b.dataset.open + '"]');
				if (first && !(b.hasAttribute('data-sheet') && phone())) { setTimeout(function () { if (!$('.is-open', b).length) { open(first, true); } }, 300); }
			}
		});
	}
	function start() { init(document); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.addEventListener('elementor/frontend/init', function () {
		['image', 'scenes', 'look', 'notes'].forEach(function (k) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/wbwii_' + k + '.default', function (el) { init(el[0] || el); });
		});
	});
})();
