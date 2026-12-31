/* Menus as tabs and filters without a page load. Without JavaScript the links and the form do the same. */
(function () {
	'use strict';
	var W = window.WBWRM, all = function (box, q) { return [].slice.call(box.querySelectorAll(q)); };
	W.on('.wbwrm-menu', function (root) {
		var form = root.querySelector('[data-find]'), tabs = all(root, '[data-menus] a'), menus = all(root, '[data-menu]'), dishes = all(root, '[data-dish]');
		var now = 0, none = root.querySelector('[data-none]');
		if (!menus.length) { return; }
		function ticked(name) {
			return form ? all(form, '[data-' + name + ']:checked').map(function (c) { return c.getAttribute('data-' + name); }) : [];
		}
		function busy() { return form && (form.querySelector('[type=search]').value.trim() || form.querySelector(':checked')); }
		function show() {
			var words = form ? form.querySelector('[type=search]').value.toLowerCase().split(/\s+/).filter(Boolean) : [], diet = ticked('diet'), no = ticked('no'), wide = !!busy(), n = 0;
			dishes.forEach(function (d) {
				var text = d.getAttribute('data-words'), suits = d.getAttribute('data-diet').split(' '), has = d.getAttribute('data-has').split(' ');
				var fits = words.every(function (w) { return text.indexOf(w) > -1; }) && diet.every(function (k) { return suits.indexOf(k) > -1; }) && !no.some(function (k) { return has.indexOf(k) > -1; });
				d.hidden = !fits;
				if (fits) { n++; }
			});
			all(root, '[data-section]').forEach(function (s) { s.hidden = !s.querySelector('[data-dish]:not([hidden])'); });
			/* While someone searches, every menu with a match is shown. */
			menus.forEach(function (m, i) { m.hidden = !m.querySelector('[data-dish]:not([hidden])') || (tabs.length > 0 && !wide && i !== now); });
			tabs.forEach(function (t, i) { if (!wide && i === now) { t.setAttribute('aria-current', 'true'); } else { t.removeAttribute('aria-current'); } });
			root.classList.toggle('is-tabs', tabs.length > 0 && !wide);
			none.hidden = n > 0;
			if (form) {
				form.querySelector('[data-count]').textContent = (n === 1 ? W.text.one : W.text.many).replace('%s', W.format(n));
				form.querySelector('[data-clear]').hidden = !wide;
			}
		}
		function clear() {
			if (!form) { return; }
			form.querySelector('[type=search]').value = '';
			all(form, ':checked').forEach(function (c) { c.checked = false; });
		}
		tabs.forEach(function (t, i) {
			t.addEventListener('click', function (e) { e.preventDefault(); now = i; clear(); show(); });
		});
		if (form) {
			form.querySelector('[data-go]').hidden = true;
			form.addEventListener('input', show);
			form.addEventListener('submit', function (e) { e.preventDefault(); show(); });
			form.querySelector('[data-clear]').addEventListener('click', function (e) { e.preventDefault(); clear(); show(); form.querySelector('[type=search]').focus(); });
		}
		menus.forEach(function (m, i) { if (location.hash === '#' + m.id) { now = i; } });
		show();
	});
})();
