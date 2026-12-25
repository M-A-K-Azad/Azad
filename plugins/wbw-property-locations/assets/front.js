/* WBW Property Locations – location search: filters the cards on the page and suggests any location. */
(function () {
	'use strict';
	var cfg = window.wbwloc || {};
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

	document.querySelectorAll('.wbwloc-search').forEach(function (box) {
		var input = box.querySelector('input'), list = box.querySelector('.wbwloc-suggest');
		var wrap = box.closest('.wbwloc'), filter = box.hasAttribute('data-filter');
		var timer, ctrl, active = -1;

		function hide() { list.hidden = true; list.innerHTML = ''; active = -1; input.setAttribute('aria-expanded', 'false'); }
		function filterCards(q) {
			if (!filter || !wrap) { return; }
			var shown = 0;
			wrap.querySelectorAll('.wbwloc-card, .wbwloc-tree li').forEach(function (el) {
				var ok = !q || (el.getAttribute('data-name') || '').indexOf(q) > -1 || (el.matches('li') && el.querySelector('li[data-name*="' + q.replace(/"/g, '') + '"]'));
				el.style.display = ok ? '' : 'none';
				if (ok) { shown++; }
			});
			var none = wrap.querySelector('.wbwloc-nomatch');
			if (none) { none.hidden = shown > 0; }
		}
		function render(items) {
			if (!items.length) { list.innerHTML = '<li class="none">' + esc(cfg.none) + '</li>'; }
			else {
				list.innerHTML = items.map(function (it, i) {
					return '<li role="option"><a id="' + input.id + '-o' + i + '" href="' + esc(it.url) + '"><span><strong>' + esc(it.name) + '</strong><small>' + esc([it.level, it.path].filter(Boolean).join(' · ')) + '</small></span><em>' + esc(it.count === 1 && cfg.prop1 ? cfg.prop1 : (cfg.props || '%s').replace('%s', it.count)) + '</em></a></li>';
				}).join('');
			}
			list.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}
		function move(dir) {
			var links = list.querySelectorAll('a');
			if (!links.length) { return; }
			active = (active + dir + links.length) % links.length;
			links.forEach(function (a, i) { a.setAttribute('aria-selected', i === active ? 'true' : 'false'); });
			input.setAttribute('aria-activedescendant', links[active].id);
		}

		input.addEventListener('input', function () {
			var q = input.value.trim().toLowerCase();
			filterCards(q);
			clearTimeout(timer);
			if (q.length < 2 || !cfg.rest) { hide(); return; }
			timer = setTimeout(function () {
				if (ctrl) { ctrl.abort(); }
				ctrl = window.AbortController ? new AbortController() : null;
				fetch(cfg.rest + (cfg.rest.indexOf('?') > -1 ? '&' : '?') + 'q=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {})
					.then(function (r) { return r.json(); })
					.then(function (d) { if (Array.isArray(d)) { render(d); } })
					.catch(function () {});
			}, 200);
		});
		input.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
			else if (e.key === 'Enter') {
				var links = list.querySelectorAll('a');
				var go = links[active >= 0 ? active : 0];
				if (go && !list.hidden) { e.preventDefault(); window.location.href = go.href; }
			} else if (e.key === 'Escape') { hide(); }
		});
		document.addEventListener('click', function (e) { if (!box.contains(e.target)) { hide(); } });
	});
})();
