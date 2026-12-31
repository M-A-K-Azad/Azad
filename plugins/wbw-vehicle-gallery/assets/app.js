/* The gallery, its full-screen view with zoom, and the 360° view.
   Without JavaScript the pictures are links to the large files. */
(function () {
	'use strict';
	var W = window.WBWVG, T = W.text;
	var each = function (list, f) { [].forEach.call(list, f); };
	var fill = function (s, a, b) { return s.replace('%1$s', a).replace('%2$s', b).replace('%s', a).replace('%%', '%'); };
	var node = function (tag, cls, label, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (label) { e.setAttribute('aria-label', label); }
		if (text) { e.textContent = text; }
		if (tag === 'button') { e.type = 'button'; }
		return e;
	};

	/* ---- full screen ---- */
	function lightbox(root) {
		var box = node('dialog', 'wbwvg-box', T.view), wrap = node('div', 'wbwvg-box-in'), top = node('div', 'wbwvg-box-top'), view = node('div', 'wbwvg-view'), text = node('p', 'wbwvg-box-text');
		var count = node('span'), less = node('button', '', T.out, '\u2212'), more = node('button', '', T['in'], '+'), shut = node('button', '', T.close, '\u00d7');
		var prev = node('button', 'is-prev', T.prev, '\u2039'), next = node('button', 'is-next', T.next, '\u203a'), img = node('img');
		var list = [], at = 0, z = 1, x = 0, y = 0, fingers = {}, start = null, moved = false;
		count.setAttribute('aria-live', 'polite');
		top.append(count, less, more, shut);
		view.append(img, prev, next);
		wrap.append(top, view, text);
		box.append(wrap);
		root.append(box);

		function draw() {
			var mx = Math.max(0, (img.offsetWidth * z - view.clientWidth) / 2), my = Math.max(0, (img.offsetHeight * z - view.clientHeight) / 2);
			x = Math.min(mx, Math.max(-mx, x));
			y = Math.min(my, Math.max(-my, y));
			img.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + z + ')';
			img.classList.toggle('is-big', z > 1);
			less.disabled = z <= 1;
			more.disabled = z >= 5;
		}
		/* Zoom around one point, so that it stays below the finger. */
		function zoom(to, px, py) {
			var r = view.getBoundingClientRect(), cx = px == null ? 0 : px - r.left - r.width / 2, cy = py == null ? 0 : py - r.top - r.height / 2;
			to = Math.min(5, Math.max(1, to));
			x = cx - (cx - x) * to / z;
			y = cy - (cy - y) * to / z;
			z = to;
			draw();
		}
		function go(i) {
			at = (i + list.length) % list.length;
			var a = list[at];
			z = 1; x = 0; y = 0;
			img.src = a.href;
			img.alt = a.getAttribute('data-alt');
			text.textContent = a.getAttribute('data-caption');
			count.textContent = fill(T.of, at + 1, list.length);
			prev.hidden = next.hidden = list.length < 2;
			prev.style.display = next.style.display = list.length < 2 ? 'none' : '';
			draw();
		}
		less.onclick = function () { zoom(z / 1.5); };
		more.onclick = function () { zoom(z * 1.5); };
		shut.onclick = function () { box.close(); };
		prev.onclick = function () { go(at - 1); };
		next.onclick = function () { go(at + 1); };
		box.addEventListener('keydown', function (e) {
			var k = e.key;
			if (k === 'ArrowLeft') { go(at - 1); } else if (k === 'ArrowRight') { go(at + 1); } else if (k === '+' || k === '=') { zoom(z * 1.5); } else if (k === '-') { zoom(z / 1.5); } else { return; }
			e.preventDefault();
		});
		view.addEventListener('wheel', function (e) { e.preventDefault(); zoom(z * (e.deltaY < 0 ? 1.2 : 1 / 1.2), e.clientX, e.clientY); }, { passive: false });
		img.draggable = false;
		view.addEventListener('pointerdown', function (e) {
			if (e.target.closest('button') || (e.pointerType === 'mouse' && e.button)) { return; }
			view.setPointerCapture(e.pointerId);
			fingers[e.pointerId] = [e.clientX, e.clientY];
			moved = Object.keys(fingers).length > 1;
			start = { x: x, y: y, px: e.clientX, py: e.clientY, d: 0 };
		});
		view.addEventListener('pointermove', function (e) {
			if (!fingers[e.pointerId]) { return; }
			fingers[e.pointerId] = [e.clientX, e.clientY];
			var ids = Object.keys(fingers);
			if (ids.length > 1) {
				var a = fingers[ids[0]], b = fingers[ids[1]], d = Math.hypot(a[0] - b[0], a[1] - b[1]);
				if (start.d) { zoom(z * d / start.d, (a[0] + b[0]) / 2, (a[1] + b[1]) / 2); }
				start.d = d;
				return;
			}
			if (start.d) { return; }
			if (Math.hypot(e.clientX - start.px, e.clientY - start.py) > 8) { moved = true; }
			if (z > 1) { x = start.x + e.clientX - start.px; y = start.y + e.clientY - start.py; draw(); }
		});
		function up(e) {
			if (!fingers[e.pointerId]) { return; }
			delete fingers[e.pointerId];
			if (Object.keys(fingers).length || !start) { return; }
			var far = e.clientX - start.px;
			if (e.type === 'pointerup' && !start.d) {
				if (z === 1 && Math.abs(far) > 50 && list.length > 1) { go(at + (far < 0 ? 1 : -1)); }
				else if (!moved && document.elementFromPoint(e.clientX, e.clientY) === img) { if (z > 1) { zoom(1); } else { zoom(2.5, e.clientX, e.clientY); } }
			}
			start = null;
		}
		view.addEventListener('pointerup', up);
		view.addEventListener('pointercancel', up);
		window.addEventListener('resize', function () { if (box.open) { draw(); } });
		img.addEventListener('load', draw);
		box.addEventListener('close', function () { document.documentElement.style.overflow = ''; if (box.back) { box.back(at); } });
		return function (links, i, back) {
			list = links;
			box.back = back;
			document.documentElement.style.overflow = 'hidden';
			box.showModal();
			go(i);
			shut.focus();
		};
	}

	/* ---- pictures ---- */
	W.on('[data-wbwvg-photos]', function (root) {
		var large = root.querySelector('.wbwvg-large'), img = large.querySelector('img'), cap = root.querySelector('figcaption'), items = root.querySelectorAll('.wbwvg-thumbs li'), tabs = root.querySelector('.wbwvg-tabs'), open = null, now = 0;
		var shown = function () { return [].filter.call(items, function (li) { return !li.hidden; }).map(function (li) { return li.firstElementChild; }); };
		function pick(a) {
			each(items, function (li) { li.firstElementChild.removeAttribute('aria-current'); });
			a.setAttribute('aria-current', 'true');
			['srcset', 'sizes', 'width', 'height'].forEach(function (k) { img.removeAttribute(k); });
			img.src = a.getAttribute('data-large');
			img.alt = a.getAttribute('data-alt');
			large.href = a.href;
			cap.textContent = a.getAttribute('data-caption');
			cap.hidden = !cap.textContent;
			now = shown().indexOf(a);
		}
		each(items, function (li) {
			li.firstElementChild.addEventListener('click', function (e) {
				if (e.ctrlKey || e.metaKey || e.shiftKey) { return; }
				e.preventDefault();
				pick(this);
			});
		});
		if (tabs) {
			tabs.hidden = false;
			tabs.addEventListener('click', function (e) {
				var b = e.target.closest('button'), v = b && b.getAttribute('data-view');
				if (!b) { return; }
				each(tabs.children, function (c) { c.setAttribute('aria-pressed', String(c === b)); });
				each(items, function (li) { li.hidden = Boolean(v) && li.getAttribute('data-view') !== v; });
				pick(shown()[0]);
			});
		}
		if (!window.HTMLDialogElement) { return; }
		large.addEventListener('click', function (e) {
			if (e.ctrlKey || e.metaKey || e.shiftKey) { return; }
			e.preventDefault();
			open = open || lightbox(root);
			open(shown(), Math.max(0, now), function (i) { pick(shown()[i]); large.focus(); });
		});
	});

	/* ---- 360° ---- */
	W.on('[data-wbwvg-spin]', function (root) {
		var frames = JSON.parse(root.getAttribute('data-frames')), n = frames.length, area = root.querySelector('.wbwvg-turn'), img = area.querySelector('img'), start = root.querySelector('.wbwvg-start'), load = root.querySelector('.wbwvg-load');
		var steer = root.querySelector('.wbwvg-steer'), range = steer.querySelector('input'), tip = root.querySelector('.wbwvg-tip'), full = root.querySelector('.wbwvg-wide-view');
		var ready = [], at = 0, hold = null, timer = 0;
		start.hidden = false;

		function turn(i) {
			at = ((i % n) + n) % n;
			img.src = ready[at].src;
			range.value = at + 1;
			range.setAttribute('aria-valuetext', Math.round(at * 360 / n) + '\u00b0');
		}
		function stop() { clearInterval(timer); timer = 0; }
		function begin() {
			load.hidden = true;
			['srcset', 'sizes'].forEach(function (k) { img.removeAttribute(k); });
			root.classList.add('is-ready');
			steer.hidden = false;
			if (tip) { tip.hidden = false; }
			if (!document.fullscreenEnabled) { full.hidden = true; full.style.display = 'none'; }
			turn(0);
			range.focus({ preventScroll: true });
			if (root.getAttribute('data-auto') === '1' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				var left = n;
				timer = setInterval(function () { turn(at + 1); if (!--left) { stop(); } }, Math.max(50, Math.min(140, 3600 / n)));
			}
		}
		/* The pictures are loaded only when somebody wants to see them. */
		start.addEventListener('click', function () {
			var done = 0, bad = 0;
			start.hidden = true;
			load.hidden = false;
			load.textContent = fill(T.loading, 0);
			ready = frames.map(function (src) {
				var i = new Image(), end = function (e) {
					done++;
					if (e.type === 'error') { bad++; }
					load.textContent = fill(T.loading, Math.round(done * 100 / n));
					if (done < n) { return; }
					ready = ready.filter(function (r) { return r.naturalWidth; });
					n = ready.length;
					range.max = n;
					if (n < 2) { load.textContent = T.failed; return; }
					begin();
				};
				i.onload = i.onerror = end;
				i.src = src;
				return i;
			});
		});
		area.addEventListener('pointerdown', function (e) {
			if (!root.classList.contains('is-ready') || (e.pointerType === 'mouse' && e.button)) { return; }
			stop();
			hold = { x: e.clientX, at: at };
			area.setPointerCapture(e.pointerId);
			root.classList.add('is-held');
		});
		area.addEventListener('pointermove', function (e) {
			/* The whole width is one full turn. */
			if (hold) { turn(hold.at + Math.round((e.clientX - hold.x) / Math.max(200, area.clientWidth) * n)); }
		});
		each(['pointerup', 'pointercancel'], function (k) { area.addEventListener(k, function () { hold = null; root.classList.remove('is-held'); }); });
		area.addEventListener('dragstart', function (e) { e.preventDefault(); });
		range.addEventListener('input', function () { stop(); turn(range.value - 1); });
		each(steer.querySelectorAll('[data-step]'), function (b) { b.addEventListener('click', function () { stop(); turn(at + Number(b.getAttribute('data-step'))); }); });
		full.addEventListener('click', function () { if (document.fullscreenElement) { document.exitFullscreen(); } else { root.requestFullscreen().catch(function () {}); } });
		document.addEventListener('fullscreenchange', function () { full.setAttribute('aria-pressed', String(document.fullscreenElement === root)); });
	});
})();
