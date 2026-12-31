/* WBW Size Chart: popups, tabs, units and the chosen size. No jQuery needed. */
(function () {
	'use strict';
	var S = window.WBWSZ || { attrs: [], yours: '' }, KEY = 'wbwsz_unit', touch = null;

	function all(sel, from) { return Array.prototype.slice.call((from || document).querySelectorAll(sel)); }
	function saved(v) { try { if (v) { localStorage.setItem(KEY, v); } return localStorage.getItem(KEY); } catch (e) { return null; } }
	/* The region of the browser's language, such as GB in en-GB. */
	function region() {
		var list = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || ''], m, i;
		for (i = 0; i < list.length; i++) { m = /[-_]([A-Za-z]{2})\b/.exec(list[i].replace(/[-_][A-Za-z]{4}\b/, '')); if (m) { return m[1].toUpperCase(); } }
		return '';
	}

	function unit(c, u) {
		c.classList.toggle('is-met', u === 'met');
		c.classList.toggle('is-imp', u === 'imp');
		all('[data-unit]', c).forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-unit') === u ? 'true' : 'false'); });
	}
	function tab(b, focus) {
		all('[role=tab]', b.parentNode).forEach(function (t) {
			var on = t === b, panel = document.getElementById(t.getAttribute('aria-controls'));
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.tabIndex = on ? 0 : -1;
			if (panel) { panel.hidden = !on; }
		});
		if (focus) { b.focus(); }
		if (b.scrollIntoView && b.parentNode.scrollWidth > b.parentNode.clientWidth) { b.parentNode.scrollLeft = b.offsetLeft - b.parentNode.offsetLeft - 20; }
		scrolls(b.closest('.wbwsz-c'));
	}
	/* Tables wider than the screen can be moved with the arrow keys. */
	function scrolls(c) {
		all('.wbwsz-scroll', c).forEach(function (s) {
			if (s.scrollWidth > s.clientWidth + 1) {
				s.tabIndex = 0;
				s.setAttribute('role', 'region');
				s.setAttribute('aria-label', (s.querySelector('caption') || s).textContent);
			} else { s.removeAttribute('tabindex'); s.removeAttribute('role'); s.removeAttribute('aria-label'); }
		});
	}
	function ready(c) {
		if (c.wbwsz) { return; }
		c.wbwsz = 1;
		if (c.hasAttribute('data-start')) {
			var u = saved(), r = region();
			if (u === 'met' || u === 'imp') { unit(c, u); } else if (c.getAttribute('data-start') === 'auto' && /^(US|LR|MM)$/.test(r)) { unit(c, 'imp'); }
		}
		if (c.hasAttribute('data-country')) {
			var land = region();
			all('.wbwsz-tabs', c).forEach(function (l) {
				var hit = land && all('[data-lands]', l).filter(function (t) { return (' ' + t.getAttribute('data-lands') + ' ').indexOf(' ' + land + ' ') > -1; })[0];
				if (hit) { tab(hit); }
			});
		}
		scrolls(c);
	}

	/* ---- the size chosen in the product form */
	function words(s) { return String(s).toLowerCase().split(/[\/,|()]|\s[-–]\s/).map(function (w) { return w.trim(); }).filter(Boolean); }
	function chosen(form) {
		var out = [];
		all('select[name^="attribute_"]', form).forEach(function (s) {
			var row = s.closest('tr'), label = row && row.querySelector('label'), name = s.name.replace(/^attribute_(pa_)?/, '').replace(/[-_]/g, ' ').toLowerCase(), text = label ? label.textContent.trim().toLowerCase() : '';
			if (s.value && (S.attrs.indexOf(name) > -1 || S.attrs.indexOf(text) > -1)) {
				out.push(s.value.toLowerCase());
				if (s.selectedIndex > -1) { out.push(s.options[s.selectedIndex].text.trim().toLowerCase()); }
			}
		});
		return out;
	}
	function mark(c, sizes) {
		if (!c.hasAttribute('data-mark')) { return; }
		all('tbody tr', c).forEach(function (tr) {
			var th = tr.firstElementChild, old = th.querySelector('.wbwsz-yours'), cell = th.getAttribute('data-size') || '';
			var on = sizes.length > 0 && sizes.some(function (s) { return s === cell.toLowerCase() || words(cell).indexOf(s) > -1; });
			tr.classList.toggle('is-mine', on);
			if (on && !old) { old = document.createElement('span'); old.className = 'wbwsz-yours wbwsz-sr'; old.textContent = ' (' + S.yours + ')'; th.appendChild(old); }
			if (!on && old) { old.remove(); }
		});
	}
	function form(near) {
		var box = near && near.closest('form.cart, .wbwqv-root, .product');
		return (box && (box.matches('form') ? box : box.querySelector('form.variations_form'))) || document.querySelector('form.variations_form');
	}

	/* ---- popup */
	function open(b) {
		var d = document.getElementById(b.getAttribute('data-wbwsz')), root = document.documentElement;
		if (!d || d.open) { return; }
		all('.wbwsz-c', d).forEach(ready);
		var gap = window.innerWidth - root.clientWidth, f = form(b), pad = document.body.style.paddingRight;
		all('.wbwsz-c', d).forEach(function (c) { mark(c, f ? chosen(f) : []); });
		if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); d.classList.add('is-old'); }
		root.classList.add('wbwsz-lock');
		if (gap > 0) { document.body.style.paddingRight = gap + 'px'; }
		d.wbwszPad = pad;
		d.querySelector('.wbwsz-in').focus({ preventScroll: true });
		d.querySelector('.wbwsz-rest').scrollTop = 0;
		all('.wbwsz-c', d).forEach(scrolls);
		d.wbwszFrom = b;
		if (!d.wbwszSet) {
			d.wbwszSet = 1;
			d.addEventListener('close', function () { closed(d); });
			/* Escape closes this popup only, not a quick view behind it. */
			d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); if (!d.showModal) { close(d); } } });
			d.addEventListener('click', function (e) { if (e.target === d) { close(d); } });
			swipe(d);
		}
	}
	function close(d) { if (d.close) { d.close(); } else { d.removeAttribute('open'); closed(d); } }
	function closed(d) {
		if (!document.querySelector('dialog.wbwsz-box[open]')) { document.documentElement.classList.remove('wbwsz-lock'); document.body.style.paddingRight = d.wbwszPad || ''; }
		if (d.wbwszFrom && d.wbwszFrom.isConnected) { d.wbwszFrom.focus({ preventScroll: true }); }
	}
	/* On phones the sheet can be pulled down by its heading. */
	function swipe(d) {
		var head = d.querySelector('.wbwsz-head'), box = d.querySelector('.wbwsz-in');
		head.addEventListener('touchstart', function (e) { touch = window.innerWidth < 768 && d.classList.contains('wbwsz-m-sheet') ? e.touches[0].clientY : null; }, { passive: true });
		head.addEventListener('touchmove', function (e) { if (touch !== null) { box.style.transform = 'translateY(' + Math.max(0, e.touches[0].clientY - touch) + 'px)'; } }, { passive: true });
		['touchend', 'touchcancel'].forEach(function (n) { head.addEventListener(n, function (e) {
			if (touch === null) { return; }
			var far = e.changedTouches[0].clientY - touch;
			touch = null;
			box.style.transform = '';
			if (n === 'touchend' && far > 90) { close(d); }
		}); });
	}

	document.addEventListener('click', function (e) {
		var t = e.target.closest ? e.target.closest('[data-wbwsz], .wbwsz-close, .wbwsz-c [role=tab], .wbwsz-c [data-unit]') : null;
		if (!t) { return; }
		if (t.hasAttribute('data-wbwsz')) { e.preventDefault(); open(t); } else if (t.classList.contains('wbwsz-close')) { var d = t.closest('dialog'); if (d) { close(d); } } else if (t.getAttribute('role') === 'tab') { tab(t); } else {
			var u = t.getAttribute('data-unit');
			saved(u);
			all('.wbwsz-c[data-start]').forEach(function (c) { ready(c); unit(c, u); scrolls(c); });
		}
	});
	document.addEventListener('keydown', function (e) {
		var t = e.target;
		if (!t.matches || !t.matches('.wbwsz-c [role=tab]')) { return; }
		var list = all('[role=tab]', t.parentNode), i = list.indexOf(t), back = getComputedStyle(t).direction === 'rtl' ? 'ArrowRight' : 'ArrowLeft', go = back === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft';
		i = e.key === go ? i + 1 : e.key === back ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? list.length - 1 : null;
		if (i === null) { return; }
		e.preventDefault();
		tab(list[(i + list.length) % list.length], true);
	});
	document.addEventListener('mouseover', function (e) {
		var cell = e.target.closest ? e.target.closest('.wbwsz-cross .wbwsz-table th, .wbwsz-cross .wbwsz-table td') : null;
		all('.wbwsz-table .is-col').forEach(function (x) { x.classList.remove('is-col'); });
		if (cell && cell.cellIndex > 0) { all('tr', cell.closest('table')).forEach(function (tr) { if (tr.cells[cell.cellIndex]) { tr.cells[cell.cellIndex].classList.add('is-col'); } }); }
	});
	/* Charts that are open on the page follow the form at once. */
	function follow(f) { var s = f ? chosen(f) : []; all('.wbwsz-open .wbwsz-c').forEach(function (c) { mark(c, s); }); }
	document.addEventListener('change', function (e) { var f = e.target.closest && e.target.closest('form.variations_form'); if (f) { follow(f); } });
	if (window.jQuery) { window.jQuery(document).on('woocommerce_variation_has_changed reset_data found_variation', 'form.variations_form', function () { follow(this); }); }
	window.addEventListener('resize', function () { all('.wbwsz-c').forEach(scrolls); });

	function start() { all('.wbwsz-open .wbwsz-c, dialog[open] .wbwsz-c').forEach(ready); follow(document.querySelector('form.variations_form')); }
	/* A product tab is hidden at first, so its width is measured when it is opened. */
	document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.wc-tabs, .wp-block-accordion')) { setTimeout(function () { all('.wbwsz-open .wbwsz-c').forEach(scrolls); }, 60); } });
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.wbwszRefresh = start;
}());
