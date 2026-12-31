/* WBW Header Builder – front end (no jQuery, ~5 KB). */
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
		/* See-through header on the home page: let the page start underneath it. */
		var transparent = header.classList.contains('wbwhb--transparent');
		function overlay() {
			if (transparent) { header.style.marginBottom = -header.offsetHeight + 'px'; }
		}
		measure();
		overlay();
		window.addEventListener('resize', function () { measure(); overlay(); }, { passive: true });

		/* Scroll state; the "smart" sticky mode hides the header going down and shows it going up. */
		var smart = header.getAttribute('data-sticky') === 'smart';
		var scrolled = false, lastY = window.scrollY, hidden = false;
		function onScroll() {
			var y = window.scrollY, s = y > 10;
			if (s !== scrolled) { scrolled = s; header.classList.toggle('is-scrolled', s); }
			if (smart) {
				var hide = y > header.offsetHeight + 40 && y > lastY && !root.classList.contains('wbwhb-lock') && !header.querySelector('.is-open');
				if (y < lastY - 4 || y <= header.offsetHeight) { hide = false; } else if (!hide && Math.abs(y - lastY) < 4) { hide = hidden; }
				if (hide !== hidden) { hidden = hide; header.classList.toggle('is-hidden', hide); }
			}
			lastY = y;
		}
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();

		/* Top bar close button: remembered until the bar's content changes. */
		var closeTop = header.querySelector('.wbwhb-top-close');
		if (closeTop) {
			var topKey = 'wbwhb-top-' + closeTop.getAttribute('data-key');
			try { if (localStorage.getItem(topKey)) { header.classList.add('wbwhb--top-closed'); } } catch (err) {}
			closeTop.addEventListener('click', function () {
				header.classList.add('wbwhb--top-closed');
				try { localStorage.setItem(topKey, '1'); } catch (err) {}
				measure();
				overlay();
			});
		}

		/* Countdown timers. */
		var timers = header.querySelectorAll('.wbwhb-cd[data-end]');
		if (timers.length) {
			var tick = function () {
				var now = Date.now() / 1000;
				Array.prototype.forEach.call(timers, function (el) {
					var left = Math.max(0, Math.floor(parseInt(el.getAttribute('data-end'), 10) - now));
					if (!left && !el.closest('body.wbwhb-pv')) {
						var item = el.closest('.wbwhb-item');
						if (item && item.parentNode) { item.parentNode.removeChild(item); }
						return;
					}
					var v = { d: Math.floor(left / 86400), h: Math.floor(left % 86400 / 3600), m: Math.floor(left % 3600 / 60), s: left % 60 };
					Array.prototype.forEach.call(el.querySelectorAll('b[data-u]'), function (b) {
						var n = v[b.getAttribute('data-u')];
						b.textContent = n < 10 ? '0' + n : String(n);
					});
				});
			};
			tick();
			setInterval(tick, 1000);
		}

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
			var f = panel.querySelector('input[type=search], input[type=text]') || panel.querySelector('button, a');
			if (f) { setTimeout(function () { f.focus(); }, 30); }
		}
		function close(panel) {
			panel.hidden = true;
			root.classList.remove('wbwhb-lock');
			if (lastFocus) { lastFocus.setAttribute('aria-expanded', 'false'); lastFocus.focus(); lastFocus = null; }
		}

		var drawer = document.getElementById('wbwhb-drawer');
		var search = document.getElementById('wbwhb-search');
		var login = document.getElementById('wbwhb-login');

		document.addEventListener('click', function (e) {
			var t = e.target;
			var burger = t.closest('.wbwhb-burger');
			if (burger && drawer) { e.preventDefault(); open(drawer, burger); return; }
			var sb = t.closest('.wbwhb-search-btn');
			if (sb && search) { e.preventDefault(); open(search, sb); return; }
			var lg = t.closest('[data-wbwhb-login]');
			if (lg && login) {
				e.preventDefault();
				if (drawer && !drawer.hidden) { close(drawer); }
				open(login, lg);
				return;
			}
			if (t.closest('[data-wbwhb-close]') || t === search) {
				var p = t.closest('.wbwhb-drawer, .wbwhb-search-ov, .wbwhb-login');
				if (p) { close(p); }
				return;
			}
			var cats = t.closest('.wbwhb-cats-btn, .wbwhb-dd-btn');
			Array.prototype.forEach.call(document.querySelectorAll('.wbwhb-cats.is-open, .wbwhb-dd.is-open'), function (c) {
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
			[drawer, search, login].forEach(function (p) { if (p && !p.hidden) { close(p); } });
			Array.prototype.forEach.call(document.querySelectorAll('.wbwhb-cats.is-open, .wbwhb-dd.is-open'), function (c) { c.classList.remove('is-open'); c.firstChild.setAttribute('aria-expanded', 'false'); });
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
