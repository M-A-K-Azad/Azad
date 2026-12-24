/* WBW Property Floor Plans – floor tabs and the zoom viewer. */
(function () {
	'use strict';
	var T = (window.WBWFP && WBWFP.i18n) || {};
	function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
	function svg(p) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>'; }

	/* tabs and thumbnails */
	function tabs(root) {
		var bs = $$('.wbwfp-nav [role="tab"]', root);
		function show(i, focus) {
			bs.forEach(function (b, k) {
				var on = k === i, p = document.getElementById(b.getAttribute('aria-controls'));
				b.setAttribute('aria-selected', on ? 'true' : 'false');
				b.tabIndex = on ? 0 : -1;
				if (p) { p.hidden = !on; }
			});
			if (focus) { bs[i].focus(); }
		}
		bs.forEach(function (b, i) {
			b.addEventListener('click', function () { show(i); });
			b.addEventListener('keydown', function (e) {
				var n = bs.length, j = null;
				if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { j = (i + 1) % n; }
				else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { j = (i - 1 + n) % n; }
				else if (e.key === 'Home') { j = 0; } else if (e.key === 'End') { j = n - 1; }
				if (j !== null) { e.preventDefault(); show(j, true); }
			});
		});
	}

	/* zoom viewer */
	var V = null, img, z = { s: 1, x: 0, y: 0 }, last = null;
	function build() {
		V = document.createElement('div');
		V.className = 'wbwfp-zv';
		V.hidden = true;
		V.setAttribute('role', 'dialog');
		V.setAttribute('aria-modal', 'true');
		V.innerHTML = '<div class="wbwfp-zv-bar"><span class="wbwfp-zv-title"></span><span class="wbwfp-zv-tools">' +
			'<button type="button" data-z="in" aria-label="' + (T.zoomIn || 'Zoom in') + '">' + svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/>') + '</button>' +
			'<button type="button" data-z="out" aria-label="' + (T.zoomOut || 'Zoom out') + '">' + svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8 11h6"/>') + '</button>' +
			'<button type="button" data-z="fit" aria-label="' + (T.reset || 'Fit') + '">' + svg('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>') + '</button>' +
			'<a class="wbwfp-zv-dl" download aria-label="' + (T.download || 'Download') + '">' + svg('<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>') + '</a>' +
			'<button type="button" data-z="close" aria-label="' + (T.close || 'Close') + '">' + svg('<path d="M18 6L6 18M6 6l12 12"/>') + '</button></span></div>' +
			'<div class="wbwfp-zv-stage"><img alt="" draggable="false"></div>';
		document.body.appendChild(V);
		img = V.querySelector('img');
		V.addEventListener('click', function (e) {
			var b = e.target.closest('[data-z]');
			if (b) { var k = b.getAttribute('data-z'); if (k === 'close') { close(); } else if (k === 'fit') { set(1); } else { set(z.s * (k === 'in' ? 1.5 : 1 / 1.5)); } }
			else if (e.target.classList.contains('wbwfp-zv-stage')) { close(); }
		});
		document.addEventListener('keydown', function (e) {
			if (V.hidden) { return; }
			if (e.key === 'Escape') { close(); } else if (e.key === '+' || e.key === '=') { set(z.s * 1.5); } else if (e.key === '-') { set(z.s / 1.5); } else if (e.key === '0') { set(1); }
			else if (e.key === 'Tab') { var f = $$('button,a', V), a = document.activeElement; if (e.shiftKey && a === f[0]) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && a === f[f.length - 1]) { e.preventDefault(); f[0].focus(); } }
		});
		var st = V.querySelector('.wbwfp-zv-stage'), pts = {}, start = null, pinch = null;
		st.addEventListener('wheel', function (e) { e.preventDefault(); set(z.s * (e.deltaY < 0 ? 1.2 : 1 / 1.2), e.clientX, e.clientY); }, { passive: false });
		img.addEventListener('dblclick', function (e) { set(z.s > 1 ? 1 : 2.5, e.clientX, e.clientY); });
		st.addEventListener('pointerdown', function (e) {
			if (e.target !== img) { return; }
			e.preventDefault(); st.setPointerCapture(e.pointerId);
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			var ids = Object.keys(pts);
			if (ids.length === 2) { var a = pts[ids[0]], b = pts[ids[1]]; pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), s: z.s }; start = null; }
			else { start = { x: e.clientX, y: e.clientY, zx: z.x, zy: z.y }; }
		});
		st.addEventListener('pointermove', function (e) {
			if (!pts[e.pointerId]) { return; }
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			var ids = Object.keys(pts);
			if (pinch && ids.length === 2) { var a = pts[ids[0]], b = pts[ids[1]]; set(pinch.s * Math.hypot(a.x - b.x, a.y - b.y) / pinch.d, (a.x + b.x) / 2, (a.y + b.y) / 2); }
			else if (start && z.s > 1) { z.x = start.zx + e.clientX - start.x; z.y = start.zy + e.clientY - start.y; apply(); }
		});
		function up(e) { delete pts[e.pointerId]; if (Object.keys(pts).length < 2) { pinch = null; } start = null; }
		st.addEventListener('pointerup', up);
		st.addEventListener('pointercancel', up);
	}
	function apply() {
		var mx = Math.max(0, img.offsetWidth * (z.s - 1) / 2), my = Math.max(0, img.offsetHeight * (z.s - 1) / 2);
		z.x = Math.max(-mx, Math.min(mx, z.x)); z.y = Math.max(-my, Math.min(my, z.y));
		img.style.transform = 'translate(' + z.x + 'px,' + z.y + 'px) scale(' + z.s + ')';
		V.classList.toggle('is-zoomed', z.s > 1);
	}
	function set(s, cx, cy) {
		s = Math.max(1, Math.min(6, s));
		if (cx !== undefined) { var r = img.getBoundingClientRect(), k = s / z.s; z.x -= (cx - (r.left + r.width / 2)) * (k - 1); z.y -= (cy - (r.top + r.height / 2)) * (k - 1); }
		z.s = s; if (s === 1) { z.x = 0; z.y = 0; }
		apply();
	}
	function open(src, title) {
		if (!V) { build(); }
		last = document.activeElement;
		z = { s: 1, x: 0, y: 0 };
		img.src = src; img.alt = title || '';
		V.querySelector('.wbwfp-zv-title').textContent = title || '';
		V.querySelector('.wbwfp-zv-dl').href = src;
		V.hidden = false; apply();
		document.documentElement.classList.add('wbwfp-noscroll');
		V.querySelector('[data-z="close"]').focus();
	}
	function close() {
		V.hidden = true;
		document.documentElement.classList.remove('wbwfp-noscroll');
		if (last && last.focus) { last.focus(); }
	}

	function init() {
		$$('.wbwfp:not(.is-ready)').forEach(function (root) {
			root.classList.add('is-ready');
			tabs(root);
			$$('.wbwfp-open', root).forEach(function (b) { b.addEventListener('click', function () { open(b.getAttribute('data-full'), b.getAttribute('data-title')); }); });
			// "View in 360°": opens the room in WBW Virtual Property Tour on this page.
			$$('.wbwfp-360', root).forEach(function (a) {
				a.addEventListener('click', function (e) {
					if (window.wbwvtOpen && window.wbwvtOpen(a.getAttribute('data-scene'))) { e.preventDefault(); }
				});
			});
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
