/* WBW Advanced Content */
(function () {
	'use strict';
	var T = window.wbwacData || {};
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
	var see = 'IntersectionObserver' in window;

	function $(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function up(e, s) { return e && e.closest ? e.closest(s) : null; }
	function editing() { return !!(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode()); }
	/* Elements of this widget, not of another one inside it. */
	function own(root, s) { return $(s, root).filter(function (e) { return up(e, '.wbwac') === root; }); }
	function kids(e, s) { return Array.prototype.filter.call(e.children, function (c) { return c.matches(s); }); }
	function store(k, v) {
		try {
			if (v === undefined) { return localStorage.getItem('wbwac-' + k); }
			localStorage.setItem('wbwac-' + k, v);
		} catch (e) { /* not allowed: works without */ }
		return null;
	}
	function changed() { window.dispatchEvent(new Event('resize')); }

	/* ---------------------------------------------------------------- accordion */
	function toggle(item, on) {
		var q = item.querySelector('.wbwac-q');
		item.classList.toggle('is-open', on);
		q.setAttribute('aria-expanded', on ? 'true' : 'false');
	}
	function open(item, on) {
		var acc = up(item, '.wbwac-acc');
		if (on && acc.hasAttribute('data-single')) {
			kids(item.parentNode, '.wbwac-item.is-open').forEach(function (i) { if (i !== item) { toggle(i, false); } });
		}
		toggle(item, on);
		if (on) { changed(); }
		all(up(item, '.wbwac'));
	}
	function all(root) {
		var b = own(root, '[data-all]')[0], a;
		if (!b) { return; }
		if (!b.dataset.a) { b.dataset.a = b.textContent; }
		a = own(root, '.wbwac-item').every(function (i) { return i.classList.contains('is-open'); });
		b.setAttribute('aria-pressed', a ? 'true' : 'false');
		b.textContent = a ? b.dataset.b : b.dataset.a;
	}
	function plain(s) { s = s.toLowerCase(); return s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s; }
	function find(input) {
		var root = up(input, '.wbwac'), words = plain(input.value).split(/\s+/).filter(Boolean), hit = 0;
		var top = $('.wbwac-acc', root).filter(function (a) { return up(a, '.wbwac') === root; })[0];
		if (words.length && !root.was) { root.was = own(root, '.wbwac-item.is-open'); }
		kids(top, '.wbwac-item').forEach(function (i) {
			var text = plain(i.textContent), ok = words.every(function (w) { return text.indexOf(w) > -1; });
			i.hidden = !ok;
			if (ok) { hit++; }
			if (words.length) { toggle(i, ok); }
			$('.wbwac-kids .wbwac-item', i).forEach(function (k) {
				var t = plain(k.textContent);
				if (words.length) { toggle(k, words.every(function (w) { return t.indexOf(w) > -1; })); }
			});
		});
		if (!words.length && root.was) {
			own(root, '.wbwac-item').forEach(function (i) { toggle(i, root.was.indexOf(i) > -1); });
			root.was = null;
		}
		own(root, '[data-nohit]')[0].hidden = hit > 0;
		all(root);
	}

	/* ---------------------------------------------------------------- tabs */
	function parts(t) {
		var nav = kids(t, '.wbwac-nav')[0], box = kids(t, '.wbwac-panels')[0];
		return { nav: nav, wraps: kids(box, '.wbwac-tabwrap'), tabs: kids(nav, '.wbwac-tab') };
	}
	function now(t) { return parts(t).wraps.findIndex(function (w) { return w.classList.contains('is-on'); }); }
	function show(t, i, focus) {
		var p = parts(t), sw, sel;
		if (!p.wraps[i] || now(t) === i) { if (focus && p.tabs[i]) { p.tabs[i].focus(); } return; }
		t.classList.add('is-live');
		p.wraps.forEach(function (w, n) {
			w.classList.toggle('is-on', n === i);
			kids(w, '.wbwac-tabhead')[0].setAttribute('aria-expanded', n === i ? 'true' : 'false');
		});
		p.tabs.forEach(function (b, n) {
			b.classList.toggle('is-on', n === i);
			b.setAttribute('aria-selected', n === i ? 'true' : 'false');
			if (n === i) { b.removeAttribute('tabindex'); } else { b.tabIndex = -1; }
		});
		if (p.tabs[i]) {
			if (focus) { p.tabs[i].focus(); }
			if (p.nav.scrollWidth > p.nav.clientWidth + 2) { p.nav.scrollBy({ left: p.tabs[i].getBoundingClientRect().left - p.nav.getBoundingClientRect().left - 30, behavior: calm ? 'auto' : 'smooth' }); }
		}
		sw = p.nav.querySelector('.wbwac-switch');
		if (sw) {
			sw.setAttribute('aria-checked', i ? 'true' : 'false');
			kids(p.nav, '.wbwac-side').forEach(function (b, n) { b.classList.toggle('is-on', n === i); });
		}
		sel = p.nav.querySelector('select');
		if (sel) { sel.value = i; }
		changed();
	}

	/* ---------------------------------------------------------------- reveal */
	function reveal(btn, on, quick) {
		var root = up(btn, '.wbwac'), cut = own(root, '.wbwac-cut')[0], h;
		if ((btn.getAttribute('aria-expanded') === 'true') === on) { return; }
		btn.setAttribute('aria-expanded', on ? 'true' : 'false');
		btn.querySelector('[data-m]').hidden = on;
		btn.querySelector('[data-l]').hidden = !on;
		h = cut.scrollHeight;
		clearTimeout(cut.t);
		if (on) {
			if (quick || calm) { cut.classList.add('is-all'); } else {
				cut.classList.add('is-moving');
				cut.style.maxHeight = h + 'px';
				cut.t = setTimeout(function () { cut.classList.remove('is-moving'); cut.classList.add('is-all'); cut.style.maxHeight = ''; }, 420);
			}
			if (btn.hasAttribute('data-once')) { btn.hidden = true; }
			changed();
		} else {
			cut.classList.remove('is-all', 'is-moving');
			cut.style.maxHeight = '';
			if (cut.getBoundingClientRect().top < 0) { cut.scrollIntoView({ block: 'center' }); }
		}
	}
	function short(root) {
		var cut = own(root, '.wbwac-cut')[0], btn = own(root, '.wbwac-rbtn')[0], fits;
		if (!cut || btn.getAttribute('aria-expanded') === 'true' || !cut.offsetWidth) { return; }
		cut.classList.remove('is-all');
		fits = cut.scrollHeight <= cut.clientHeight + 24;
		cut.classList.toggle('is-all', fits);
		btn.hidden = fits;
	}

	/* ---------------------------------------------------------------- slider */
	function slider(view) {
		var list = kids(view, '.wbwac-list')[0], ctl = kids(view, '.wbwac-ctl')[0], items = list.children;
		var dots = ctl.querySelector('[data-dots]'), stop = ctl.querySelector('[data-stop]');
		var wait = +view.dataset.auto * 1000, off = calm, over = false, seen = !see, timer;
		var rtl = getComputedStyle(list).direction === 'rtl';
		function edge(e) { var r = e.getBoundingClientRect(); return rtl ? -r.right : r.left; }
		function per() { return Math.max(1, Math.round(list.clientWidth / (items[0].offsetWidth || 1))); }
		function at() {
			var l = edge(list), best = 0, d = Infinity;
			Array.prototype.forEach.call(items, function (e, i) { var x = Math.abs(edge(e) - l); if (x < d - 1) { d = x; best = i; } });
			return best;
		}
		function last() { return Math.max(0, items.length - per()); }
		function to(i, soft) {
			var x = edge(items[Math.max(0, Math.min(last(), i))]) - edge(list);
			list.scrollBy({ left: rtl ? -x : x, behavior: calm || soft === false ? 'auto' : 'smooth' });
		}
		function step(d) { var i = at(); to(d > 0 ? (i >= last() ? 0 : i + 1) : (i <= 0 ? last() : i - 1)); }
		function draw() {
			var n = Math.ceil(items.length / per()), i, b, cur;
			if (!list.clientWidth) { return; }
			ctl.hidden = last() === 0;
			if (!dots) { return; }
			if (dots.children.length !== n) {
				dots.textContent = '';
				for (i = 0; i < n; i++) {
					b = document.createElement('button');
					b.type = 'button';
					b.dataset.page = i;
					b.setAttribute('aria-label', (T.page || '%d').replace('%d', i + 1));
					dots.appendChild(b);
				}
			}
			cur = at() >= last() ? n - 1 : Math.floor(at() / per());
			Array.prototype.forEach.call(dots.children, function (e, k) { if (k === cur) { e.setAttribute('aria-current', 'true'); } else { e.removeAttribute('aria-current'); } });
		}
		function sign() {
			if (!stop) { return; }
			stop.classList.toggle('is-off', off);
			stop.setAttribute('aria-label', (off ? T.play : T.pause) || '');
		}
		ctl.addEventListener('click', function (e) {
			var b = up(e.target, 'button');
			if (!b) { return; }
			if (b.dataset.go) { step(+b.dataset.go); } else if (b.dataset.page) { to(b.dataset.page * per()); } else { off = !off; sign(); }
		});
		list.addEventListener('scroll', function () { clearTimeout(timer); timer = setTimeout(draw, 90); }, { passive: true });
		window.addEventListener('resize', draw);
		view.addEventListener('mouseenter', function () { over = true; });
		view.addEventListener('mouseleave', function () { over = false; });
		if (see) { new IntersectionObserver(function (l) { seen = l[l.length - 1].isIntersecting; draw(); }).observe(view); }
		if (wait && !editing()) {
			setInterval(function () { if (!off && !over && seen && !document.hidden && document.contains(view) && !view.contains(document.activeElement)) { step(1); } }, wait);
		}
		sign();
		draw();
	}

	/* ---------------------------------------------------------------- numbers */
	function write(e, n) {
		var sep = e.dataset.sep.split('|'), p = Math.abs(n).toFixed(+e.dataset.dec).split('.');
		var minus = n < 0 && /[1-9]/.test(p.join(''));
		e.textContent = (minus ? '-' : '') + p[0].replace(/\B(?=(\d{3})+$)/g, sep[0]) + (p[1] ? sep[1] + p[1] : '');
	}
	function count(e) {
		var a = +e.dataset.from, b = +e.dataset.n, ms = +e.dataset.time, t0;
		if (!ms || a === b) { write(e, b); return; }
		function tick(t) {
			t0 = t0 || t;
			var k = Math.min(1, (t - t0) / ms), x = 1 - Math.pow(1 - k, 3);
			write(e, k < 1 ? a + (b - a) * x : b);
			if (k < 1) { requestAnimationFrame(tick); }
		}
		requestAnimationFrame(tick);
	}
	function fill(root) {
		if (calm || !see || editing()) { return; }
		root.classList.add('is-empty');
		own(root, '.wbwac-n').forEach(function (e) { if (+e.dataset.time) { write(e, +e.dataset.from); } });
		var o = new IntersectionObserver(function (l) {
			if (!l.some(function (x) { return x.isIntersecting; })) { return; }
			o.disconnect();
			root.offsetWidth; // eslint-disable-line no-unused-expressions -- begin at zero
			root.classList.remove('is-empty');
			own(root, '.wbwac-n').forEach(count);
		}, { threshold: 0.2 });
		o.observe(root);
	}

	/* ---------------------------------------------------------------- countdown */
	function countdown(root) {
		var d = root.dataset, end = d.end * 1000, box = own(root, '.wbwac-cd')[0], done = own(root, '[data-done]')[0], units = own(root, '.wbwac-u'), ed = editing(), timer, old;
		if (d.count === 'visitor') {
			old = ed ? 0 : +store('t' + d.key);
			if (old && old < Date.now() && 'again' in d) { old = 0; }
			end = old || Date.now() + d.for * 1000;
			if (!old && !ed) { store('t' + d.key, end); }
		}
		function over() {
			if (d.after === 'zero') { return; }
			box.hidden = !ed || d.after !== 'hide';
			if (done) { done.hidden = false; }
			changed();
		}
		function tick() {
			var left, over_;
			if (!document.contains(root)) { clearInterval(timer); return; }
			if (d.each) { while (end <= Date.now()) { end += d.each * 1000; } }
			if (d.count === 'visitor' && 'again' in d && end <= Date.now()) { end = Date.now() + d.for * 1000; if (!ed) { store('t' + d.key, end); } }
			left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
			over_ = !left;
			units.forEach(function (u) {
				var n = Math.floor(left / u.dataset.u), r = u.querySelector('.wbwac-r1'), num = u.querySelector('.wbwac-un'), w = u.querySelector('.wbwac-ul');
				left %= u.dataset.u;
				var t = 'two' in d && n < 10 ? '0' + n : '' + n;
				if (num.textContent !== t) { num.textContent = t; w.textContent = n === 1 ? u.dataset.one : u.dataset.many; if (r) { r.style.setProperty('--a', Math.min(1, n / u.dataset.max) * 100); } }
			});
			if (over_) { clearInterval(timer); over(); }
		}
		timer = setInterval(tick, 1000);
		tick();
	}

	/* ---------------------------------------------------------------- before and after */
	function compare(c) {
		var knob = c.querySelector('.wbwac-knob'), y = c.classList.contains('dir-y'), drag = false;
		function set(v) {
			v = Math.max(0, Math.min(100, v));
			c.style.setProperty('--at', v);
			knob.setAttribute('aria-valuenow', Math.round(v));
			knob.setAttribute('aria-valuetext', Math.round(v) + ' %');
			c.classList.toggle('no-1', v < 14);
			c.classList.toggle('no-2', v > 86);
		}
		function move(e) { var r = c.getBoundingClientRect(); set(y ? (e.clientY - r.top) / r.height * 100 : (e.clientX - r.left) / r.width * 100); }
		c.addEventListener('pointerdown', function (e) {
			if (e.button || (e.pointerType === 'touch' && y && !up(e.target, '.wbwac-knob'))) { return; }
			drag = true;
			c.setPointerCapture(e.pointerId);
			move(e);
			knob.focus({ preventScroll: true });
			e.preventDefault();
		});
		c.addEventListener('pointermove', function (e) { if (drag || (c.hasAttribute('data-mouse') && e.pointerType === 'mouse')) { move(e); } });
		['pointerup', 'pointercancel'].forEach(function (k) { c.addEventListener(k, function () { drag = false; }); });
		knob.addEventListener('keydown', function (e) {
			var v = +knob.getAttribute('aria-valuenow'), s = { ArrowLeft: -2, ArrowRight: 2, ArrowUp: y ? -2 : 2, ArrowDown: y ? 2 : -2, PageUp: 10, PageDown: -10 }[e.key];
			if (e.key === 'Home') { s = -100; }
			if (e.key === 'End') { s = 100; }
			if (s) { e.preventDefault(); set(v + s); }
		});
		set(+knob.getAttribute('aria-valuenow'));
	}

	/* ---------------------------------------------------------------- timeline */
	function grow(t) {
		var wait;
		function draw() {
			wait = 0;
			var r = kids(t, '.wbwac-tl')[0].getBoundingClientRect();
			t.style.setProperty('--fill', Math.max(0, Math.min(100, (window.innerHeight * 0.62 - r.top) / (r.height || 1) * 100)).toFixed(1));
		}
		function ask() { if (!wait) { wait = requestAnimationFrame(draw); } }
		window.addEventListener('scroll', ask, { passive: true });
		window.addEventListener('resize', ask);
		draw();
	}

	/* ---------------------------------------------------------------- when it comes into view */
	var come = see ? new IntersectionObserver(function (l) {
		var n = 0;
		l.forEach(function (x) {
			if (!x.isIntersecting) { return; }
			come.unobserve(x.target);
			x.target.style.setProperty('--n', n++);
			x.target.classList.remove('is-wait');
			x.target.classList.add('is-come');
		});
	}, { threshold: 0.12 }) : null;

	/* ---------------------------------------------------------------- links to one entry */
	function jump(hash) {
		var id, e, x, i, t;
		try { id = decodeURIComponent((hash || '').slice(1)); } catch (err) { return false; }
		e = id && document.getElementById(id);
		if (!e || !e.classList.contains('wbwac-panel')) { return false; }
		for (x = e; x; x = up(x.parentNode, '.wbwac-panel,.wbwac-cut')) {
			i = up(x, '.wbwac-item,.wbwac-tabwrap,.wbwac-rev');
			if (i.matches('.wbwac-item')) { open(i, true); } else if (i.matches('.wbwac-tabwrap')) {
				t = up(i, '.wbwac-tabs');
				show(t, parts(t).wraps.indexOf(i));
			} else { reveal(i.querySelector('.wbwac-rbtn'), true, true); }
		}
		i = up(e, '.wbwac-item') || up(e, '.wbwac-tabs');
		setTimeout(function () { var y = i.getBoundingClientRect().top + window.pageYOffset - 110; window.scrollTo({ top: Math.max(0, y), behavior: calm ? 'auto' : 'smooth' }); }, 340);
		return true;
	}

	/* ---------------------------------------------------------------- events for all widgets */
	document.addEventListener('click', function (e) {
		var b = up(e.target, '.wbwac button'), link = up(e.target, 'a[href*="#"]'), root, i, f, t;
		if (link && link.hash.length > 1 && link.pathname === location.pathname && link.host === location.host && jump(link.hash)) {
			e.preventDefault();
			if (history.pushState) { history.pushState(null, '', link.hash); }
			return;
		}
		f = up(e.target, '.wbwac-turn');
		if (f && !up(e.target, 'a') && !editing()) {
			i = !f.classList.contains('is-on');
			$('.wbwac-turn.is-on', up(f, '.wbwac')).forEach(function (o) { o.classList.remove('is-on'); o.querySelector('.wbwac-flipb').setAttribute('aria-expanded', 'false'); });
			f.classList.toggle('is-on', i);
			f.querySelector('.wbwac-flipb').setAttribute('aria-expanded', i ? 'true' : 'false');
			return;
		}
		if (!b) { return; }
		root = up(b, '.wbwac');
		if (b.matches('.wbwac-q')) { i = up(b, '.wbwac-item'); open(i, !i.classList.contains('is-open')); }
		if (b.matches('[data-all]')) {
			i = b.getAttribute('aria-pressed') !== 'true';
			own(root, '.wbwac-item').forEach(function (x) { toggle(x, i); });
			all(root);
			changed();
		}
		if (b.matches('.wbwac-tab')) { t = up(b, '.wbwac-tabs'); show(t, parts(t).tabs.indexOf(b)); }
		if (b.matches('.wbwac-side')) { show(up(b, '.wbwac-tabs'), +b.dataset.to); }
		if (b.matches('.wbwac-switch')) { t = up(b, '.wbwac-tabs'); show(t, now(t) ? 0 : 1); }
		if (b.matches('.wbwac-tabhead')) {
			t = up(b, '.wbwac-tabs');
			show(t, parts(t).wraps.indexOf(b.parentNode));
			if (b.getBoundingClientRect().top < 0) { b.scrollIntoView({ block: 'start' }); window.scrollBy(0, -90); }
		}
		if (b.matches('.wbwac-rbtn')) { reveal(b, b.getAttribute('aria-expanded') !== 'true'); }
		if (b.matches('[data-close]')) {
			if (root.dataset.key) { store('n' + root.dataset.key, Date.now() + root.dataset.days * 864e5); }
			root.hidden = true;
			root.style.display = 'none';
			changed();
		}
	});
	document.addEventListener('keydown', function (e) {
		var b = up(e.target, '.wbwac-tab'), f = up(e.target, '.wbwac-turn.is-on'), t, n, i, rtl;
		if (e.key === 'Escape' && f) { f.classList.remove('is-on'); f = f.querySelector('.wbwac-flipb'); f.setAttribute('aria-expanded', 'false'); f.focus(); }
		if (!b) { return; }
		t = up(b, '.wbwac-tabs');
		n = parts(t).tabs;
		rtl = getComputedStyle(t).direction === 'rtl' ? -1 : 1;
		i = { ArrowRight: rtl, ArrowLeft: -rtl, ArrowDown: 1, ArrowUp: -1 }[e.key];
		if (/^Arrow(Up|Down)$/.test(e.key) && b.parentNode.getAttribute('aria-orientation') !== 'vertical') { return; }
		if (i) { i = (n.indexOf(b) + i + n.length) % n.length; } else if (e.key === 'Home') { i = 0; } else if (e.key === 'End') { i = n.length - 1; } else { return; }
		e.preventDefault();
		show(t, i, true);
	});
	document.addEventListener('mouseover', function (e) {
		var b = up(e.target, '.wbwac-tabs[data-mouse]>.wbwac-nav>.wbwac-tab');
		if (b && window.matchMedia('(hover:hover)').matches) { b.click(); }
	});
	document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('.wbwac [data-find]')) { find(e.target); } });
	document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('.wbwac-select')) { show(up(e.target, '.wbwac-tabs'), +e.target.value); } });
	document.addEventListener('focusin', function (e) {
		var c = up(e.target, '.wbwac-cut:not(.is-all)');
		if (c) { reveal(own(up(c, '.wbwac'), '.wbwac-rbtn')[0], true, true); c.scrollTop = 0; }
	});
	window.addEventListener('hashchange', function () { jump(location.hash); });
	window.addEventListener('resize', function () { $('.wbwac').forEach(short); });

	/* ---------------------------------------------------------------- start */
	function init(where) {
		$('.wbwac', where).concat(where.matches && where.matches('.wbwac') ? [where] : []).forEach(function (r) {
			if (r.dataset.ready) { return; }
			r.dataset.ready = '1';
			if (r.dataset.key && r.dataset.days && !editing() && +store('n' + r.dataset.key) > Date.now()) { r.hidden = true; r.style.display = 'none'; return; }
			own(r, '.wbwac-view.is-slider').forEach(slider);
			own(r, '.wbwac-cmp').forEach(compare);
			own(r, '[data-grow]').forEach(grow);
			if (r.hasAttribute('data-fill')) { fill(r); }
			if (r.dataset.count) { countdown(r); }
			short(r);
			$('.wbwac-cut img', r).forEach(function (i) { i.addEventListener('load', function () { short(r); }); });
			all(r);
			if (/(^| )en-/.test(r.className) && come && !calm && !editing()) {
				own(r, '.wbwac-in').forEach(function (e) { e.classList.add('is-wait'); come.observe(e); });
			}
		});
	}
	function start() { init(document); if (location.hash) { jump(location.hash); } }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.addEventListener('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/widget', function (el) { init(el[0] || el); });
	});
})();
