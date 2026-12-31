/* WBW Post Grid */
(function ($) {
	'use strict';
	var D = window.wbwbwData, calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches, rtl = document.documentElement.dir === 'rtl' || document.body.classList.contains('rtl');
	function all(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function el(tag, cls) { var e = document.createElement(tag); if (cls) { e.className = cls; } return e; }
	function icon(n) { return '<svg class="wbwbw-i" viewBox="0 0 24 24" aria-hidden="true"><path d="' + (n === 'pause' ? 'M8 5v14M16 5v14' : 'M8 5l11 7-11 7z') + '"/></svg>'; }
	function once(e, k) { k = 'wbwbw' + k; if (e[k]) { return false; } e[k] = true; return true; }

	/* carousel */
	function swipe(box) {
		var track = box.querySelector('.wbwbw-items'), o = JSON.parse(box.dataset.swipe), dots, timer, stopped = false, prev = box.querySelector('.is-prev'), next = box.querySelector('.is-next');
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
					for (var k = 0; k < n && n > 1; k++) { var x = el('button'); x.type = 'button'; x.dataset.i = k; x.setAttribute('aria-label', D.slide.replace('%d', k + 1)); dots.appendChild(x); }
					b = all('[data-i]', dots);
				}
				b.forEach(function (x, k) { if (k === i) { x.setAttribute('aria-current', 'true'); } else { x.removeAttribute('aria-current'); } });
			}
			if (!o.loop && prev) { prev.disabled = pos() < 4; next.disabled = pos() >= max() - 4; }
		}
		if (o.dots) {
			dots = el('div', 'wbwbw-dots');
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
			b.setAttribute('aria-label', D.pause);
			b.addEventListener('click', function () { stopped = !stopped; b.innerHTML = icon(stopped ? 'play' : 'pause'); b.setAttribute('aria-label', stopped ? D.play : D.pause); });
			if (!dots) { dots = el('div', 'wbwbw-dots'); box.appendChild(dots); }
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
		ul.wbwbwWatch = function () { all(':scope > li', ul).forEach(function (li) { ro.observe(li); }); };
		ul.wbwbwWatch();
	}

	/* filter, sorting and pages */
	var running;
	function load(href, how) {
		var lists = all('.wbwbw-list[data-live]');
		if (running) { running.abort(); }
		running = new AbortController();
		var mine = running;
		(how.only ? [how.only] : lists).forEach(function (l) { l.classList.add('is-busy'); });
		return fetch(href, { signal: mine.signal, credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw r; } return r.text(); }).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html');
			all('noscript', doc).forEach(function (n) { n.remove(); });
			if (how.only) {
				var a = how.only, b = doc.querySelector('.wbwbw-list[data-wbwbw="' + a.dataset.wbwbw + '"]');
				if (!b) { throw b; }
				if (how.more) {
					var ul = a.querySelector('.wbwbw-items'), nu = b.querySelector('.wbwbw-items'), pg = a.querySelector('.wbwbw-pager'), np = b.querySelector('.wbwbw-pager'), from;
					/* a magazine begins again with a large post */
					if (nu && a.classList.contains('l-magazine')) { ul = document.importNode(nu, true); a.insertBefore(ul, pg); from = all(':scope > li', ul); }
					else { from = nu ? all(':scope > li', nu).map(function (li) { return ul.appendChild(document.importNode(li, true)); }) : []; }
					if (np) { pg.replaceWith(document.importNode(np, true)); } else { pg.remove(); }
					a.classList.remove('is-busy');
					if (ul.wbwbwWatch) { ul.wbwbwWatch(); }
					if (how.focus && from.length) { var f = from[0].querySelector('.wbwbw-title a,a:not([tabindex="-1"]),button'); if (f) { f.focus({ preventScroll: true }); } }
				} else { swap(a, b); }
			} else {
				lists.forEach(function (l) { var x = doc.querySelector('.wbwbw-list[data-wbwbw="' + l.dataset.wbwbw + '"]'); if (x) { swap(l, x); } else { l.classList.remove('is-busy'); } });
				all('.wbwbw-filter').forEach(function (f) { var x = doc.querySelector('.wbwbw-filter[data-filter="' + f.dataset.filter + '"]'); if (x) { fresh(f, x); } });
				all('.wbwbw-bar').forEach(function (f) { var x = doc.querySelector('.wbwbw-bar[data-filter="' + f.dataset.filter + '"]'); if (x) { bar(f, x); } });
				all('.wbwbw-search [name=wbg_q]').forEach(function (i) { if (i !== document.activeElement) { i.value = new URL(href).searchParams.get('wbg_q') || ''; } });
			}
			if (how.push) { history.pushState({ wbwbw: 1 }, '', href); }
			start();
			$(document.body).trigger('post-load');
			status(D.list);
		}).catch(function (e) { if (!e || e.name !== 'AbortError') { location.href = href; } });
	}
	function swap(a, b) { b = document.importNode(b, true); a.replaceWith(b); return b; }
	function status(t) { var s = document.getElementById('wbwbw-status'); if (!s) { s = el('div', 'screen-reader-text'); s.id = 'wbwbw-status'; s.setAttribute('role', 'status'); document.body.appendChild(s); } s.textContent = ''; setTimeout(function () { s.textContent = t; }, 60); }
	/* new numbers in the filter; what the visitor opened and where the focus was stay */
	function fresh(f, x) {
		var form = f.querySelector('.wbwbw-form'), nf = document.importNode(x.querySelector('.wbwbw-form'), true), n = f.querySelector('.wbwbw-fn'), a = document.activeElement, key = form.contains(a) && a.name ? [a.name, a.type === 'checkbox' ? a.value : null, a.selectionStart] : null, body = form.querySelector('.wbwbw-fbody'), top = body.scrollTop;
		all('details', form).forEach(function (d) { var m = nf.querySelector('[data-g="' + d.dataset.g + '"]'); if (m) { m.open = d.open; if (d.querySelector('.is-all')) { grow(m.querySelector('.wbwbw-all')); } } });
		form.replaceWith(nf);
		nf.querySelector('.wbwbw-fbody').scrollTop = top;
		if (n) { var m = x.querySelector('.wbwbw-fn'); n.textContent = m.textContent; n.hidden = m.hidden; }
		if (key) {
			var t = all('[name]', nf).find(function (i) { return i.name === key[0] && (key[1] === null || i.value === key[1]); });
			if (t) { t.focus({ preventScroll: true }); if (key[2] !== null && key[2] !== undefined && t.setSelectionRange && t.type === 'search') { t.setSelectionRange(key[2], key[2]); } }
		}
	}
	/* a row of links: how far it was moved and where the focus was stay */
	function bar(f, x) {
		var u = f.querySelector('ul'), left = u ? u.scrollLeft : 0, links = all('a,select', f), at = links.indexOf(document.activeElement), word = at < 0 ? '' : links[at].textContent.replace(/[\d.,\s]+$/, ''), n = swap(f, x), u2 = n.querySelector('ul');
		if (u2) { u2.scrollLeft = left; }
		if (at > -1) { var t = all('a', n).find(function (a) { return a.textContent.replace(/[\d.,\s]+$/, '') === word; }) || n.querySelector('a,select'); if (t) { t.focus({ preventScroll: true }); } }
	}
	function grow(b) { if (b) { b.parentNode.querySelector('.wbwbw-opts').classList.add('is-all'); b.remove(); } }
	function address(form) {
		var u = new URL(location.href), got = {};
		Array.from(u.searchParams.keys()).forEach(function (k) { if (/^wbg_p_/.test(k)) { u.searchParams.delete(k); } });
		all('[name^="wbg_"]:not([type=hidden])', form).forEach(function (i) {
			var k = i.name.replace('[]', '');
			got[k] = got[k] || [];
			if (i.type === 'checkbox' ? i.checked : i.value !== '') { got[k].push(i.value); }
		});
		Array.from(u.searchParams.keys()).forEach(function (k) { if (got[k.replace(/\[.*$/, '')]) { u.searchParams.delete(k); } });
		Object.keys(got).forEach(function (k) { if (got[k].length) { u.searchParams.set(k, got[k].join(',')); } });
		u.hash = '';
		return u.href;
	}
	function filter(f) {
		var box = f.querySelector('.wbwbw-fbox'), btn = f.querySelector('.wbwbw-fopen'), kind = (f.className.match(/ p-(\w+)/) || [])[1], mq = window.matchMedia('(max-width: ' + (kind === 'tablet' ? 1024 : 767) + 'px)'), back, typing;
		function panel() { var on = kind === 'always' || (kind !== 'never' && mq.matches); f.classList.toggle('is-panel', on); if (!on) { shut(); } }
		function open() {
			back = el('div', 'wbwbw-back');
			back.addEventListener('click', shut);
			f.insertBefore(back, box);
			box.classList.add('is-open');
			box.setAttribute('role', 'dialog');
			box.setAttribute('aria-modal', 'true');
			box.setAttribute('aria-label', btn.textContent.trim());
			btn.setAttribute('aria-expanded', 'true');
			document.documentElement.classList.add('wbwbw-stop');
			setTimeout(function () { box.querySelector('.wbwbw-fclose').focus(); }, 60);
		}
		function shut() {
			if (!back) { return; }
			back.remove();
			back = null;
			box.classList.remove('is-open');
			['role', 'aria-modal', 'aria-label'].forEach(function (k) { box.removeAttribute(k); });
			btn.setAttribute('aria-expanded', 'false');
			document.documentElement.classList.remove('wbwbw-stop');
			btn.focus({ preventScroll: true });
		}
		function send() { load(address(f.querySelector('.wbwbw-form')), { push: true }); }
		if (btn) { btn.addEventListener('click', open); f.querySelector('.wbwbw-fclose').addEventListener('click', shut); mq.addEventListener('change', panel); }
		panel();
		f.addEventListener('keydown', function (e) {
			if (!back) { return; }
			if (e.key === 'Escape') { shut(); }
			if (e.key === 'Tab') { var l = all('a[href],button,input:not([type=hidden]),select,summary', box).filter(function (x) { return x.offsetParent; }), first = l[0], end = l[l.length - 1]; if (e.shiftKey && e.target === first) { e.preventDefault(); end.focus(); } else if (!e.shiftKey && e.target === end) { e.preventDefault(); first.focus(); } }
		});
		f.addEventListener('input', function (e) {
			if (e.target.type === 'search' && f.dataset.apply === 'now') { clearTimeout(typing); typing = setTimeout(send, 500); }
		});
		f.addEventListener('change', function (e) { if (f.dataset.apply === 'now' && e.target.type !== 'search') { send(); } });
		f.addEventListener('click', function (e) {
			var a = e.target.closest('.wbwbw-chip,.wbwbw-clear'), m = e.target.closest('.wbwbw-all');
			if (a) { e.preventDefault(); var u = new URL(a.href); Array.from(u.searchParams.keys()).forEach(function (k) { if (/^wbg_p_/.test(k)) { u.searchParams.delete(k); } }); load(u.href, { push: true }); }
			if (m) { grow(m); }
		});
		f.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(typing); if (f.dataset.apply !== 'now' || !back) { send(); } shut(); });
	}
	/* search filter */
	function search(f) {
		var i = f.querySelector('[name=wbg_q]'), t, was = i.value.trim();
		function send() { clearTimeout(t); if (i.value.trim() !== was) { was = i.value.trim(); load(address(f), { push: true }); } }
		f.addEventListener('focusin', function () { was = new URL(location.href).searchParams.get('wbg_q') || ''; });
		f.addEventListener('input', function () { if (f.dataset.now === '1') { clearTimeout(t); t = setTimeout(send, 450); } });
		f.addEventListener('submit', function (e) { if (document.querySelector('.wbwbw-list[data-live]')) { e.preventDefault(); send(); } });
	}
	document.addEventListener('change', function (e) { if (e.target.closest('.wbwbw-sort,.b-select')) { load(address(e.target.form), { push: true }); } });
	document.addEventListener('submit', function (e) { if (e.target.matches('.wbwbw-sort,.b-select')) { e.preventDefault(); } });
	document.addEventListener('click', function (e) {
		var a = e.target.closest('.wbwbw-pager a,.wbwbw-bar a'), l;
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
		e.preventDefault();
		l = a.closest('.wbwbw-list');
		if (!l) { load(a.href, { push: true }); return; }
		if (a.classList.contains('wbwbw-load')) { load(a.href, { only: l, more: true, focus: e.detail === 0 }); return; }
		load(a.href, { only: l, push: true }).then(function () { var n = document.querySelector('.wbwbw-list[data-wbwbw="' + l.dataset.wbwbw + '"]'); if (n && n.getBoundingClientRect().top < 0) { n.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); } });
	});
	window.addEventListener('popstate', function () { if (document.querySelector('.wbwbw-list[data-live],.wbwbw-list .wbwbw-pager') && !location.hash) { location.reload(); } });
	var far = 'IntersectionObserver' in window && new IntersectionObserver(function (x) { x.forEach(function (i) { var l = i.target.closest('.wbwbw-list'); if (i.isIntersecting && l && !l.classList.contains('is-busy')) { far.unobserve(i.target); load(i.target.querySelector('a').href, { only: l, more: true }); } }); }, { rootMargin: '300px' });

	function start(root) {
		all('[data-swipe]', root).forEach(function (e) { if (once(e, 's')) { swipe(e); } });
		all('.l-masonry>.wbwbw-items', root).forEach(function (e) { if (once(e, 'm')) { masonry(e); } });
		all('.wbwbw-search', root).forEach(function (e) { if (once(e, 'q')) { search(e); } });
		all('.wbwbw-filter', root).forEach(function (e) { if (once(e, 'l')) { filter(e); } });
		all('.wbwbw-pager[data-kind=scroll]', root).forEach(function (e) { if (far && once(e, 'o')) { far.observe(e); } });
	}
	$(function () { start(); });
	/* in the editor every widget is printed again after a change */
	$(window).on('elementor/frontend/init', function () { window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function (s) { if (s[0].querySelector('.wbwbw')) { start(s[0]); } }); });
})(jQuery);
