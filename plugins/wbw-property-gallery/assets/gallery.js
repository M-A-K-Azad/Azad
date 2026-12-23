/* WBW Property Gallery – layouts and lightbox (zoom, pinch, swipe, keyboard, fullscreen). No jQuery. */
(function () {
	'use strict';
	var T = (window.WBWPG && WBWPG.i18n) || {};
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function $(s, c) { return (c || document).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
	function svg(p) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>'; }
	var IC = {
		close: svg('<path d="M18 6L6 18M6 6l12 12"/>'),
		left: svg('<path d="M15 18l-6-6 6-6"/>'),
		right: svg('<path d="M9 18l6-6-6-6"/>'),
		zin: svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/>'),
		zout: svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8 11h6"/>'),
		full: svg('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>')
	};

	/* ------------------------------------------------------------ lightbox */
	var LB = null, items = [], cur = 0, z = { s: 1, x: 0, y: 0 }, lastFocus = null, zoomOn = true;

	function build() {
		LB = document.createElement('div');
		LB.className = 'wbwpg-lb';
		LB.setAttribute('role', 'dialog');
		LB.setAttribute('aria-modal', 'true');
		LB.setAttribute('aria-label', T.full || 'Gallery');
		LB.hidden = true;
		LB.innerHTML = '<div class="wbwpg-lb-top"><span class="wbwpg-lb-count"></span><span class="wbwpg-lb-tools">' +
			'<button type="button" class="wbwpg-lb-zoom" aria-label="' + (T.zoom || 'Zoom') + '">' + IC.zin + '</button>' +
			'<button type="button" class="wbwpg-lb-full" aria-label="' + (T.full || 'Fullscreen') + '">' + IC.full + '</button>' +
			'<button type="button" class="wbwpg-lb-close" aria-label="' + (T.close || 'Close') + '">' + IC.close + '</button></span></div>' +
			'<div class="wbwpg-lb-stage"></div>' +
			'<button type="button" class="wbwpg-lb-nav is-prev" aria-label="' + (T.prev || 'Previous') + '">' + IC.left + '</button>' +
			'<button type="button" class="wbwpg-lb-nav is-next" aria-label="' + (T.next || 'Next') + '">' + IC.right + '</button>' +
			'<div class="wbwpg-lb-cap" aria-live="polite"></div>';
		document.body.appendChild(LB);
		$('.wbwpg-lb-close', LB).addEventListener('click', close);
		$('.is-prev', LB).addEventListener('click', function () { go(cur - 1); });
		$('.is-next', LB).addEventListener('click', function () { go(cur + 1); });
		$('.wbwpg-lb-zoom', LB).addEventListener('click', function () { zoomTo(z.s > 1 ? 1 : 2.5); });
		$('.wbwpg-lb-full', LB).addEventListener('click', fullscreen);
		LB.addEventListener('click', function (e) { if (e.target === LB || e.target.classList.contains('wbwpg-lb-stage')) { close(); } });
		document.addEventListener('keydown', keys);
		gestures($('.wbwpg-lb-stage', LB));
	}

	function open(list, i, cfg) {
		if (!LB) { build(); }
		items = list; zoomOn = !cfg || cfg.zoom !== 0;
		lastFocus = document.activeElement;
		LB.hidden = false;
		LB.classList.toggle('is-single', items.length < 2);
		$('.wbwpg-lb-zoom', LB).hidden = !zoomOn;
		document.documentElement.classList.add('wbwpg-noscroll');
		go(i);
		requestAnimationFrame(function () { LB.classList.add('is-open'); $('.wbwpg-lb-close', LB).focus(); });
	}

	function close() {
		if (!LB || LB.hidden) { return; }
		if (document.fullscreenElement) { document.exitFullscreen(); }
		LB.classList.remove('is-open');
		$('.wbwpg-lb-stage', LB).innerHTML = '';
		LB.hidden = true;
		document.documentElement.classList.remove('wbwpg-noscroll');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	function fullscreen() {
		if (document.fullscreenElement) { document.exitFullscreen(); } else if (LB.requestFullscreen) { LB.requestFullscreen().catch(function () {}); }
	}

	function go(i) {
		var n = items.length;
		cur = (i + n) % n;
		var it = items[cur], st = $('.wbwpg-lb-stage', LB), h;
		z = { s: 1, x: 0, y: 0 };
		if (it.t === 'v') {
			h = it.embed ? '<div class="wbwpg-lb-video"><iframe src="' + it.embed + '" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="' + (it.cap || 'Video').replace(/"/g, '&quot;') + '"></iframe></div>'
				: '<div class="wbwpg-lb-video"><video src="' + it.file + '" controls autoplay playsinline></video></div>';
			st.innerHTML = h;
		} else {
			st.innerHTML = '<div class="wbwpg-lb-spin"></div><img class="wbwpg-lb-img" alt="" draggable="false">';
			var img = $('img', st);
			img.alt = it.alt || '';
			img.onload = function () { st.classList.add('is-loaded'); };
			st.classList.remove('is-loaded');
			img.src = it.src;
		}
		LB.classList.toggle('is-video', it.t === 'v');
		$('.wbwpg-lb-count', LB).textContent = n > 1 ? (cur + 1) + ' ' + (T.of || '/') + ' ' + n : '';
		$('.wbwpg-lb-cap', LB).textContent = it.cap || '';
		apply();
		[cur + 1, cur - 1].forEach(function (k) { var p = items[(k + n) % n]; if (p && p.t === 'i') { (new Image()).src = p.src; } });
	}

	function apply() {
		var img = LB && $('.wbwpg-lb-img', LB);
		if (!img) { return; }
		img.style.transform = 'translate(' + z.x + 'px,' + z.y + 'px) scale(' + z.s + ')';
		LB.classList.toggle('is-zoomed', z.s > 1);
		var b = $('.wbwpg-lb-zoom', LB);
		if (b) { b.innerHTML = z.s > 1 ? IC.zout : IC.zin; }
	}

	function clampPan() {
		var img = $('.wbwpg-lb-img', LB);
		if (!img) { return; }
		var mx = Math.max(0, (img.offsetWidth * z.s - img.offsetWidth) / 2), my = Math.max(0, (img.offsetHeight * z.s - img.offsetHeight) / 2);
		z.x = Math.max(-mx, Math.min(mx, z.x));
		z.y = Math.max(-my, Math.min(my, z.y));
	}

	function zoomTo(s, cx, cy) {
		if (!zoomOn || items[cur].t !== 'i') { return; }
		var img = $('.wbwpg-lb-img', LB), r = img.getBoundingClientRect();
		s = Math.max(1, Math.min(5, s));
		if (cx !== undefined) {
			// keep the point under the cursor in place
			var ox = cx - (r.left + r.width / 2), oy = cy - (r.top + r.height / 2), k = s / z.s;
			z.x = z.x - ox * (k - 1);
			z.y = z.y - oy * (k - 1);
		}
		z.s = s;
		if (s === 1) { z.x = 0; z.y = 0; }
		clampPan();
		apply();
	}

	function keys(e) {
		if (!LB || LB.hidden) { return; }
		var k = e.key;
		if (k === 'Escape') { close(); }
		else if (k === 'ArrowLeft') { go(cur - 1); }
		else if (k === 'ArrowRight') { go(cur + 1); }
		else if (k === '+' || k === '=') { zoomTo(z.s + 0.75); }
		else if (k === '-') { zoomTo(z.s - 0.75); }
		else if (k === 'f' || k === 'F') { fullscreen(); }
		else if (k === 'Tab') {
			var f = $$('button:not([hidden]), iframe, video', LB), a = document.activeElement;
			if (!f.length) { return; }
			if (e.shiftKey && a === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
			else if (!e.shiftKey && a === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
			return;
		} else { return; }
		e.preventDefault();
	}

	function gestures(st) {
		var pts = {}, start = null, pinch = null, lastTap = 0;
		st.addEventListener('wheel', function (e) {
			if (!$('.wbwpg-lb-img', st) || !zoomOn) { return; }
			e.preventDefault();
			zoomTo(z.s * (e.deltaY < 0 ? 1.2 : 1 / 1.2), e.clientX, e.clientY);
		}, { passive: false });
		st.addEventListener('dblclick', function (e) { if (e.target.classList.contains('wbwpg-lb-img')) { zoomTo(z.s > 1 ? 1 : 2.5, e.clientX, e.clientY); } });
		st.addEventListener('pointerdown', function (e) {
			if (!e.target.classList.contains('wbwpg-lb-img')) { return; }
			e.preventDefault();
			st.setPointerCapture(e.pointerId);
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			var ids = Object.keys(pts);
			if (ids.length === 2) {
				var a = pts[ids[0]], b = pts[ids[1]];
				pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), s: z.s };
				start = null;
			} else {
				start = { x: e.clientX, y: e.clientY, zx: z.x, zy: z.y, t: Date.now() };
				if (e.pointerType === 'touch' && Date.now() - lastTap < 300) { zoomTo(z.s > 1 ? 1 : 2.5, e.clientX, e.clientY); start = null; }
				lastTap = Date.now();
			}
		});
		st.addEventListener('pointermove', function (e) {
			if (!pts[e.pointerId]) { return; }
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			var ids = Object.keys(pts);
			if (pinch && ids.length === 2) {
				var a = pts[ids[0]], b = pts[ids[1]];
				zoomTo(pinch.s * Math.hypot(a.x - b.x, a.y - b.y) / pinch.d, (a.x + b.x) / 2, (a.y + b.y) / 2);
			} else if (start && z.s > 1) {
				z.x = start.zx + e.clientX - start.x;
				z.y = start.zy + e.clientY - start.y;
				clampPan();
				apply();
			} else if (start) {
				var img = $('.wbwpg-lb-img', st);
				if (img) { img.style.transform = 'translateX(' + (e.clientX - start.x) + 'px)'; }
			}
		});
		function up(e) {
			if (!pts[e.pointerId]) { return; }
			delete pts[e.pointerId];
			if (Object.keys(pts).length < 2) { pinch = null; }
			if (start && z.s === 1) {
				var dx = e.clientX - start.x, dy = e.clientY - start.y;
				if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { go(cur + (dx < 0 ? 1 : -1)); }
				else if (dy > 90 && Math.abs(dy) > Math.abs(dx)) { close(); }
				else { apply(); }
			}
			start = null;
		}
		st.addEventListener('pointerup', up);
		st.addEventListener('pointercancel', up);
	}

	/* ------------------------------------------------------------ layouts */
	function swipe(el, cb) {
		var sx = null, sy = 0;
		el.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') { sx = e.clientX; sy = e.clientY; } });
		el.addEventListener('pointerup', function (e) {
			if (sx === null) { return; }
			var dx = e.clientX - sx, dy = e.clientY - sy;
			sx = null;
			if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { cb(dx < 0 ? 1 : -1); el.dataset.swiped = '1'; setTimeout(function () { el.dataset.swiped = ''; }, 50); }
		});
	}

	function setup(g) {
		var cfg = {}, list = [];
		try { cfg = JSON.parse(g.getAttribute('data-wbwpg') || '{}'); list = JSON.parse(($('.wbwpg-data', g) || {}).textContent || '[]'); } catch (err) { return; }
		g.classList.add('is-ready');
		// A video thumbnail that cannot load shows the dark video background instead of a broken image.
		$$('.is-video img, .wbwpg-th img', g).forEach(function (i) {
			var off = function () { i.style.visibility = 'hidden'; };
			if (i.complete && !i.naturalWidth && i.getAttribute('src')) { off(); } else { i.addEventListener('error', off); }
		});

		g.addEventListener('click', function (e) {
			var t = e.target.closest('.wbwpg-tile');
			if (t && g.contains(t)) {
				if (!cfg.lb || t.closest('[data-swiped="1"]')) { if (cfg.lb) { e.preventDefault(); } return; }
				e.preventDefault();
				open(list, parseInt(t.getAttribute('data-i'), 10) || 0, cfg);
				return;
			}
			var all = e.target.closest('.wbwpg-all');
			if (all) { open(list, 0, cfg); }
		});

		// Big photo with thumbnails.
		var frames = $$('.wbwpg-frame', g);
		if (frames.length) {
			var at = 0, ths = $$('.wbwpg-th', g), count = $('.wbwpg-count b', g);
			var show = function (i) {
				at = (i + frames.length) % frames.length;
				frames.forEach(function (f, k) { f.hidden = k !== at; f.classList.toggle('is-active', k === at); });
				ths.forEach(function (b, k) { b.classList.toggle('is-active', k === at); b.setAttribute('aria-selected', k === at ? 'true' : 'false'); });
				if (count) { count.textContent = at + 1; }
				if (ths[at] && ths[at].scrollIntoView) { var s = ths[at].parentNode; s.scrollTo({ left: ths[at].offsetLeft - s.clientWidth / 2 + ths[at].clientWidth / 2, behavior: reduce ? 'auto' : 'smooth' }); }
			};
			ths.forEach(function (b) { b.addEventListener('click', function () { show(parseInt(b.getAttribute('data-go'), 10)); }); });
			$$('.wbwpg-nav', g).forEach(function (b) { b.addEventListener('click', function () { show(at + (b.classList.contains('is-next') ? 1 : -1)); }); });
			swipe($('.wbwpg-stage', g), function (d) { show(at + d); });
			g.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { if (e.target.closest('.wbwpg-stage,.wbwpg-strip')) { e.preventDefault(); show(at + (e.key === 'ArrowRight' ? 1 : -1)); } } });
		}

		// Slider and carousel.
		var track = $('.wbwpg-track', g);
		if (track) {
			var slides = $$('.wbwpg-slide', g), dots = $$('.wbwpg-dots button', g), cnt = $('.wbwpg-count b', g), timer = null, hover = false;
			var stepW = function () { return slides[1] ? slides[1].offsetLeft - slides[0].offsetLeft : (slides[0].offsetWidth || 1); };
			var index = function () { return Math.round(track.scrollLeft / stepW()); };
			var to = function (i) {
				var max = track.scrollWidth - track.clientWidth;
				if (i > index() && track.scrollLeft >= max - 2) { i = 0; } else if (i < 0) { i = slides.length - 1; } else if (i >= slides.length) { i = 0; }
				track.scrollTo({ left: Math.min(max, i * stepW()), behavior: reduce ? 'auto' : 'smooth' });
			};
			$$('.wbwpg-nav', g).forEach(function (b) {
				b.addEventListener('click', function () {
					var step = g.classList.contains('wbwpg-carousel') ? Math.max(1, Math.round(track.clientWidth / stepW())) : 1;
					to(index() + (b.classList.contains('is-next') ? step : -step));
				});
			});
			dots.forEach(function (d) { d.addEventListener('click', function () { to(parseInt(d.getAttribute('data-go'), 10)); }); });
			var raf = 0;
			track.addEventListener('scroll', function () {
				cancelAnimationFrame(raf);
				raf = requestAnimationFrame(function () {
					var i = index();
					if (cnt) { cnt.textContent = Math.min(slides.length, i + 1); }
					dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
					var max = track.scrollWidth - track.clientWidth;
					g.classList.toggle('at-start', track.scrollLeft < 4);
					g.classList.toggle('at-end', track.scrollLeft > max - 4);
				});
			}, { passive: true });
			track.dispatchEvent(new Event('scroll'));
			track.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); to(index() + (e.key === 'ArrowRight' ? 1 : -1)); } });
			if (cfg.auto > 0 && !reduce && slides.length > 1) {
				g.addEventListener('mouseenter', function () { hover = true; });
				g.addEventListener('mouseleave', function () { hover = false; });
				g.addEventListener('focusin', function () { hover = true; });
				g.addEventListener('focusout', function () { hover = false; });
				var vis = true;
				if ('IntersectionObserver' in window) { new IntersectionObserver(function (en) { vis = en[0].isIntersecting; }).observe(g); }
				timer = setInterval(function () { if (!hover && vis && !document.hidden && (!LB || LB.hidden)) { to(index() + 1); } }, Math.max(2, cfg.auto) * 1000);
			}
		}
	}

	/* ------------------------------------------------------------ before / after */
	function beforeAfter(f) {
		var r = $('.wbwpg-ba-range', f), box = $('.wbwpg-ba-box', f), drag = false;
		var set = function (v) { v = Math.max(0, Math.min(100, v)); r.value = v; f.style.setProperty('--pos', v + '%'); };
		r.addEventListener('input', function () { set(parseFloat(r.value)); });
		var at = function (e) { var b = box.getBoundingClientRect(); set((e.clientX - b.left) / b.width * 100); };
		box.addEventListener('pointerdown', function (e) { if (e.target === r) { return; } drag = true; box.setPointerCapture(e.pointerId); at(e); });
		box.addEventListener('pointermove', function (e) { if (drag) { at(e); } });
		box.addEventListener('pointerup', function () { drag = false; });
		box.addEventListener('pointercancel', function () { drag = false; });
	}

	function init(root) {
		$$('.wbwpg[data-wbwpg]:not(.is-ready)', root).forEach(setup);
		$$('.wbwpg-ba:not(.is-ready)', root).forEach(function (f) { f.classList.add('is-ready'); beforeAfter(f); });
	}
	window.wbwpgInit = init;
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(document); }); } else { init(document); }
})();
