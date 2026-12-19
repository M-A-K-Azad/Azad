/* WBW Header Builder – front end (no jQuery, ~3 KB). */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
	}

	ready(function () {
		// Themes without wp_body_open(): move the header from the footer to the top of the page.
		var late = document.getElementById('wbwhb-late');
		if (late && !document.getElementById('wbwhb')) {
			document.body.insertBefore(late.content.cloneNode(true), document.body.firstChild);
			late.parentNode.removeChild(late);
		}

		var header = document.getElementById('wbwhb');
		if (!header) { return; }
		var root = document.documentElement;

		/* Sticky: remember how tall the top bar really is, so only the top bar scrolls away. */
		var top = header.querySelector('.wbwhb-top');
		function measure() {
			if (top) { header.style.setProperty('--wbwhb-top-real', top.offsetHeight + 'px'); }
		}
		measure();
		window.addEventListener('resize', measure, { passive: true });

		var scrolled = false;
		function onScroll() {
			var s = window.scrollY > 10;
			if (s !== scrolled) { scrolled = s; header.classList.toggle('is-scrolled', s); }
		}
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();

		/* Announcement: repeat short messages so the loop never shows a gap. */
		Array.prototype.forEach.call(header.querySelectorAll('.wbwhb-ann:not(.wbwhb-ann--static)'), function (ann) {
			var sets = ann.querySelectorAll('.wbwhb-ann-set');
			if (sets.length !== 2) { return; }
			var original = sets[0].innerHTML, guard = 0;
			while (sets[0].scrollWidth < ann.clientWidth && guard++ < 8) {
				sets[0].insertAdjacentHTML('beforeend', original);
				sets[1].insertAdjacentHTML('beforeend', original);
			}
		});

		/* Open / close panels (drawer, search). */
		var lastFocus = null;
		function open(panel, trigger) {
			lastFocus = trigger;
			panel.hidden = false;
			root.classList.add('wbwhb-lock');
			if (trigger) { trigger.setAttribute('aria-expanded', 'true'); }
			var f = panel.querySelector('input[type=search]') || panel.querySelector('button, a');
			if (f) { setTimeout(function () { f.focus(); }, 30); }
		}
		function close(panel) {
			panel.hidden = true;
			root.classList.remove('wbwhb-lock');
			if (lastFocus) { lastFocus.setAttribute('aria-expanded', 'false'); lastFocus.focus(); lastFocus = null; }
		}

		var drawer = document.getElementById('wbwhb-drawer');
		var search = document.getElementById('wbwhb-search');

		document.addEventListener('click', function (e) {
			var t = e.target;
			var burger = t.closest('.wbwhb-burger');
			if (burger && drawer) { e.preventDefault(); open(drawer, burger); return; }
			var sb = t.closest('.wbwhb-search-btn');
			if (sb && search) { e.preventDefault(); open(search, sb); return; }
			if (t.closest('[data-wbwhb-close]') || t === search) {
				var p = t.closest('.wbwhb-drawer, .wbwhb-search-ov');
				if (p) { close(p); }
				return;
			}
			var cats = t.closest('.wbwhb-cats-btn');
			Array.prototype.forEach.call(document.querySelectorAll('.wbwhb-cats.is-open'), function (c) {
				if (!cats || c !== cats.parentNode) { c.classList.remove('is-open'); c.firstChild.setAttribute('aria-expanded', 'false'); }
			});
			if (cats) {
				var box = cats.parentNode, on = !box.classList.contains('is-open');
				box.classList.toggle('is-open', on);
				cats.setAttribute('aria-expanded', on ? 'true' : 'false');
			}
		});

		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape') { return; }
			[drawer, search].forEach(function (p) { if (p && !p.hidden) { close(p); } });
		});

		/* Drawer sub-menus: add a toggle button next to every parent item. */
		if (drawer) {
			var chev = '<svg class="wbwhb-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
			Array.prototype.forEach.call(drawer.querySelectorAll('.wbwhb-dmenu li'), function (li) {
				var sub = li.querySelector(':scope > ul');
				if (!sub) { return; }
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'wbwhb-sub-toggle';
				b.setAttribute('aria-expanded', 'false');
				b.setAttribute('aria-label', 'Open sub-menu');
				b.innerHTML = chev;
				b.addEventListener('click', function () {
					var on = li.classList.toggle('is-open');
					b.setAttribute('aria-expanded', on ? 'true' : 'false');
				});
				li.insertBefore(b, sub);
			});
		}
	});
})();
